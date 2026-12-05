<?php

namespace App\Commerce;

use App\Commerce\Models\Payment;
use App\Commerce\Models\Register;
use App\Commerce\Models\RegisterSession;
use App\Commerce\Models\Sale;
use App\Commerce\Models\ShopLog;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Sessions de caisse : ouverture avec un fond, clôture avec le montant compté. Espèces attendues
 * = fond + espèces encaissées − espèces rendues ou remboursées pendant la session.
 */
final class Registers
{
    public static function open(Register $register, User $user, float $openingCash): RegisterSession
    {
        return DB::transaction(function () use ($register, $user, $openingCash) {
            $register = Register::query()->lockForUpdate()->findOrFail($register->id);
            if (! $register->is_active) {
                throw new SaleException(__('Cette caisse est désactivée.'));
            }
            if ($register->openSession()->exists()) {
                throw new SaleException(__('Cette caisse est déjà ouverte.'));
            }

            return RegisterSession::create([
                'register_id' => $register->id, 'user_id' => $user->id, 'opened_at' => now(), 'opening_cash' => Money::round(max(0, $openingCash)),
            ]);
        });
    }

    /**
     * Session ouverte que l'utilisateur peut utiliser : la sienne, ou celle d'une caisse de son
     * magasin s'il est rattaché à un magasin (caisse partagée). Sans magasin attitré, seulement la sienne.
     */
    public static function current(User $user): ?RegisterSession
    {
        $location = Commerce::locationOf($user);

        return RegisterSession::query()->whereNull('closed_at')->with('register.location')
            ->whereHas('register', fn ($q) => $q->where('is_active', true)->when($location, fn ($q2, $id) => $q2->where('location_id', $id)))
            ->when(! $location, fn ($q) => $q->where('user_id', $user->id))
            ->orderByRaw('user_id = ? desc', [$user->id])->latest('id')->first();
    }

    public static function expectedCash(RegisterSession $session): float
    {
        $cash = Payment::query()->where('register_session_id', $session->id)->where('method', Payment::CASH)->whereNull('cancelled_at')
            ->selectRaw("COALESCE(SUM(CASE WHEN direction = 'out' THEN -amount ELSE amount END), 0) as v")->value('v');

        return Money::round((float) $session->opening_cash + (float) $cash);
    }

    /**
     * Rapport de session (rapport « Z » à la clôture) : ventes, avoirs, encaissements par mode.
     *
     * @return array<string, mixed>
     */
    public static function summary(RegisterSession $session): array
    {
        $sales = Sale::query()->where('register_session_id', $session->id)->where('status', Sale::VALIDATED);
        $byMethod = Payment::query()->where('register_session_id', $session->id)->whereNull('cancelled_at')
            ->selectRaw("method, SUM(CASE WHEN direction = 'in' THEN amount ELSE 0 END) as received, SUM(CASE WHEN direction = 'out' THEN amount ELSE 0 END) as paid_out")
            ->groupBy('method')->get()->keyBy('method');

        return [
            'sales_count' => (clone $sales)->whereIn('type', [Sale::TICKET, Sale::INVOICE])->count(),
            'sales_total' => (float) (clone $sales)->whereIn('type', [Sale::TICKET, Sale::INVOICE])->sum('total'),
            'credit_total' => (float) (clone $sales)->where('type', Sale::CREDIT_NOTE)->sum('total'),
            'discount_total' => (float) (clone $sales)->whereIn('type', [Sale::TICKET, Sale::INVOICE])->sum('discount_total'),
            'tax_total' => (float) (clone $sales)->whereIn('type', [Sale::TICKET, Sale::INVOICE])->sum('tax_total'),
            'unpaid_total' => (float) (clone $sales)->whereIn('type', [Sale::TICKET, Sale::INVOICE])->get()->sum(fn (Sale $s) => $s->due()),
            'methods' => collect(Payment::METHODS)->mapWithKeys(fn ($m) => [$m => [
                'received' => (float) ($byMethod[$m]->received ?? 0), 'paid_out' => (float) ($byMethod[$m]->paid_out ?? 0),
            ]])->filter(fn ($v) => $v['received'] > 0 || $v['paid_out'] > 0)->all(),
            'expected_cash' => $session->isOpen() ? self::expectedCash($session) : (float) $session->expected_cash,
        ];
    }

    public static function close(RegisterSession $session, float $counted, User $user, ?string $note = null): RegisterSession
    {
        return DB::transaction(function () use ($session, $counted, $user, $note) {
            $session = RegisterSession::query()->lockForUpdate()->findOrFail($session->id);
            if (! $session->isOpen()) {
                throw new SaleException(__('Cette session de caisse est déjà clôturée.'));
            }
            $expected = self::expectedCash($session);
            $counted = Money::round(max(0, $counted));
            $session->update([
                'closed_at' => now(), 'closed_by' => $user->id, 'expected_cash' => $expected, 'counted_cash' => $counted,
                'difference' => Money::round($counted - $expected), 'note' => $note,
            ]);
            ShopLog::record('register.closed', $session, ['expected' => $expected, 'counted' => $counted, 'difference' => Money::round($counted - $expected)]);

            return $session;
        });
    }
}
