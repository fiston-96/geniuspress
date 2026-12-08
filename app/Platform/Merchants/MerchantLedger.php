<?php

namespace App\Platform\Merchants;

use App\Platform\Models\Merchant;
use App\Platform\Models\MerchantEntry;
use App\Platform\Models\MerchantPayment;
use App\Platform\Models\MerchantTransfer;
use App\Platform\Models\Operator;
use App\Platform\PlatformException;
use Illuminate\Support\Facades\DB;

/**
 * Grand livre des marchands : ce que GeniusPress doit à chacun, par devise. Écritures immuables et
 * signées, une seule par événement (unique_key) ; une vente devient disponible à la fin du délai du
 * contrat. Solde = somme, disponible = somme des écritures échues. Tout passe sous verrou du marchand.
 */
final class MerchantLedger
{
    /** @return array<string, array{total: int, available: int}> par devise */
    public function balances(Merchant $merchant): array
    {
        return MerchantEntry::query()->where('merchant_id', $merchant->id)->groupBy('currency')
            ->selectRaw('currency, sum(amount) as total, sum(case when available_at <= ? then amount else 0 end) as available', [now()])
            ->get()->mapWithKeys(fn ($r) => [$r->currency => ['total' => (int) $r->total, 'available' => (int) $r->available]])->all();
    }

    /** @return array{total: int, available: int} */
    public function balance(Merchant $merchant, string $currency): array
    {
        return $this->balances($merchant)[$currency] ?? ['total' => 0, 'available' => 0];
    }

    /** Exécute $work avec le marchand verrouillé : ses mouvements passent l'un après l'autre. */
    public function locked(Merchant $merchant, callable $work): mixed
    {
        return DB::transaction(fn () => $work(Merchant::query()->whereKey($merchant->id)->lockForUpdate()->firstOrFail()));
    }

    /** Vente confirmée par CinetPay : montant, puis commission, disponibles ensemble après le délai. */
    public function sale(MerchantPayment $payment, int $holdDays): void
    {
        $available = now()->addDays($holdDays);
        $common = ['merchant_id' => $payment->merchant_id, 'currency' => $payment->currency, 'merchant_payment_id' => $payment->id, 'available_at' => $available];
        MerchantEntry::create($common + ['kind' => 'payment', 'amount' => $payment->amount, 'unique_key' => 'payment:'.$payment->reference]);
        if ($payment->fee > 0) {
            MerchantEntry::create($common + ['kind' => 'fee', 'amount' => -$payment->fee, 'unique_key' => 'fee:'.$payment->reference]);
        }
    }

    /** Argent réservé dès la demande d'un reversement ou d'un remboursement. */
    public function debit(MerchantTransfer $transfer): void
    {
        MerchantEntry::create([
            'merchant_id' => $transfer->merchant_id, 'currency' => $transfer->currency, 'kind' => $transfer->type, 'amount' => -$transfer->amount,
            'unique_key' => 'transfer:'.$transfer->id, 'merchant_transfer_id' => $transfer->id, 'merchant_payment_id' => $transfer->merchant_payment_id, 'available_at' => now(),
        ]);
    }

    /** Envoi refusé : le montant revient au solde, aux mêmes conditions de disponibilité. */
    public function reverse(MerchantTransfer $transfer, ?Operator $operator): void
    {
        MerchantEntry::create([
            'merchant_id' => $transfer->merchant_id, 'currency' => $transfer->currency, 'kind' => 'reversal', 'amount' => $transfer->amount, 'operator_id' => $operator?->id,
            'unique_key' => 'reversal:'.$transfer->id, 'merchant_transfer_id' => $transfer->id, 'merchant_payment_id' => $transfer->merchant_payment_id, 'available_at' => now(),
        ]);
    }

    /** Correction d'un exploitant (litige, frais, geste commercial), toujours motivée. */
    public function adjust(Merchant $merchant, int $amount, string $note, Operator $operator, string $key): MerchantEntry
    {
        $currency = $merchant->currency();
        if ($amount === 0 || $currency === null) {
            throw new PlatformException(__('Indiquez un montant différent de zéro.'));
        }

        return $this->locked($merchant, fn () => MerchantEntry::query()->where('unique_key', 'adjustment:'.$key)->first() ?? MerchantEntry::create([
            'merchant_id' => $merchant->id, 'currency' => $currency, 'kind' => 'adjustment', 'amount' => $amount, 'note' => mb_substr($note, 0, 255),
            'operator_id' => $operator->id, 'unique_key' => 'adjustment:'.$key, 'available_at' => now(),
        ]));
    }

    /** Total dû à tous les marchands, par devise (console). */
    public function owed(): array
    {
        return MerchantEntry::query()->groupBy('currency')->selectRaw('currency, sum(amount) as total')->pluck('total', 'currency')->map(fn ($v) => (int) $v)->all();
    }
}
