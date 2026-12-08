<?php

namespace App\Commerce;

use App\Commerce\Models\Account;
use App\Commerce\Models\ExpenseCategory;
use App\Commerce\Models\Payment;
use App\Commerce\Models\RegisterSession;
use App\Commerce\Models\ShopLog;
use App\Commerce\Models\Transaction;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Comptes financiers : seule porte d'écriture de leur journal (shop_transactions). Chaque
 * règlement, dépense, virement ou écart de caisse y écrit une ligne signée ; rien n'y est modifié
 * ni supprimé, une annulation écrit l'inverse. Le solde d'un compte est la somme de son journal.
 */
final class Accounts
{
    /** Comptes créés d'office : code → [type, modes de règlement reçus]. */
    private const DEFAULTS = [
        'cash' => [Account::CASH, ['cash']],
        'bank' => [Account::BANK, ['card', 'transfer', 'cheque', 'other']],
        'mobile_money' => [Account::MOBILE, ['mobile_money']],
    ];

    /**
     * Crée les comptes et catégories de départ une seule fois ; les règlements déjà enregistrés
     * (boutique ouverte avant la phase 3) entrent alors dans le journal.
     */
    public static function ensure(): void
    {
        if (Account::query()->exists()) {
            return;
        }
        DB::transaction(function () {
            $names = ['cash' => __('Caisse'), 'bank' => __('Banque'), 'mobile_money' => __('Mobile Money')];
            $created = 0;
            foreach (self::DEFAULTS as $code => [$type, $methods]) {
                // Deux demandes en même temps : le code unique laisse passer une seule création.
                $created += DB::table('shop_accounts')->insertOrIgnore([
                    'code' => $code, 'name' => $names[$code], 'type' => $type, 'methods' => json_encode($methods),
                    'is_active' => true, 'created_at' => now(), 'updated_at' => now(),
                ]);
            }
            if ($created === 0) {
                return;
            }
            if (! ExpenseCategory::query()->exists()) {
                foreach (ExpenseCategory::defaults() as $name) {
                    ExpenseCategory::create(['name' => $name]);
                }
            }
            Payment::query()->whereNull('account_id')->whereNull('cancelled_at')->eachById(fn (Payment $p) => self::write($p));
        });
    }

    /** Compte qui reçoit un mode de règlement : celui du magasin, sinon le compte commun. */
    public static function for(string $method, ?int $locationId = null): Account
    {
        $main = Account::query()->active()->orderBy('id')->get()->reject(fn (Account $a) => $a->isForeign());

        return self::pick($main, $method, $locationId)
            ?? $main->first(fn (Account $a) => $a->location_id === null)
            ?? Account::query()->where('code', 'cash')->firstOrFail();
    }

    /** Compte en seconde devise ; pour les espèces, il est créé au premier besoin. */
    public static function foreign(string $method, string $currency, ?int $locationId = null): ?Account
    {
        $accounts = Account::query()->active()->where('currency', $currency)->orderBy('id')->get();
        $account = self::pick($accounts, $method, $locationId);
        if ($account || $method !== Payment::CASH) {
            return $account;
        }

        return Account::query()->firstOrCreate(['code' => 'cash_'.$currency], [
            'name' => __('Caisse :currency', ['currency' => $currency]), 'type' => Account::CASH, 'currency' => $currency, 'methods' => [Payment::CASH],
        ]);
    }

    private static function pick(Collection $accounts, string $method, ?int $locationId): ?Account
    {
        $accounts = $accounts->filter(fn (Account $a) => in_array($method, (array) $a->methods, true));

        return ($locationId ? $accounts->firstWhere('location_id', $locationId) : null) ?? $accounts->first(fn (Account $a) => $a->location_id === null);
    }

    /** Écrit un nouveau règlement dans le compte choisi, ou dans celui de son mode de règlement. */
    public static function post(Payment $payment, ?Account $account = null): void
    {
        self::ensure();
        // Comptes créés à l'instant : ce règlement vient d'être repris avec les anciens.
        if (Payment::query()->whereKey($payment->id)->whereNotNull('account_id')->exists()) {
            $payment->refresh();

            return;
        }
        self::write($payment, $account);
    }

    private static function write(Payment $payment, ?Account $account = null): void
    {
        $payment->loadMissing(['sale', 'purchase', 'session.register', 'user']);
        $location = $payment->session?->register?->location_id ?? $payment->sale?->location_id ?? $payment->purchase?->location_id
            ?? ($payment->user ? Commerce::locationOf($payment->user) : null);
        $sign = $payment->direction === Payment::IN ? 1 : -1;
        $amount = (float) $payment->amount;
        $entries = [];
        if ($payment->method === Payment::CASH && $payment->cash_main !== null) {
            // Double devise : chaque tiroir a son compte ; la valeur totale reste le montant réglé.
            $main = (float) $payment->cash_main;
            $foreign = (float) $payment->cash_foreign;
            $currency = $payment->currency ?? $payment->session?->foreign_currency;
            if (abs($foreign) < 0.005 || ! $currency) {
                $entries[] = [self::for(Payment::CASH, $location), $main, $amount];
            } else {
                if (abs($main) >= 0.005) {
                    $entries[] = [self::for(Payment::CASH, $location), $main, $main];
                }
                $entries[] = [self::foreign(Payment::CASH, $currency, $location), $foreign, $amount - $main];
            }
        } elseif (! $account && $payment->currency && $payment->foreign_amount !== null && ($other = self::foreign($payment->method, $payment->currency, $location))) {
            $entries[] = [$other, $sign * (float) $payment->foreign_amount, $sign * $amount];
        } else {
            $entries[] = [$account ?? self::for($payment->method, $location), $sign * $amount, $sign * $amount];
        }
        foreach ($entries as [$to, $delta, $value]) {
            self::record($to, Transaction::PAYMENT, $delta, $value, [
                'payment_id' => $payment->id, 'reference' => $payment->reference, 'user_id' => $payment->user_id, 'happened_at' => $payment->paid_at ?? now(),
            ]);
        }
        $payment->forceFill(['account_id' => $entries[0][0]->id])->saveQuietly();
    }

    /** Règlement annulé : écriture inverse, là où l'argent était entré ou sorti. */
    public static function reverse(Payment $payment, ?User $user): void
    {
        self::ensure();
        $payment->refresh();
        $entries = Transaction::query()->where('payment_id', $payment->id)->whereNull('reverses_id')->with('account')->get();
        $common = ['payment_id' => $payment->id, 'label' => __('Annulation'), 'reference' => $payment->reference, 'user_id' => $user?->id, 'happened_at' => now()];
        if ($payment->currency !== null || $payment->cash_main !== null) {
            foreach ($entries as $entry) {
                self::record($entry->account, Transaction::PAYMENT, -(float) $entry->amount, -(float) $entry->value, $common + ['reverses_id' => $entry->id]);
            }

            return;
        }
        // Un règlement réparti sur plusieurs factures est scindé : seule la part annulée est rendue.
        if ($account = Account::query()->find($payment->account_id)) {
            $delta = ($payment->direction === Payment::IN ? -1 : 1) * (float) $payment->amount;
            self::record($account, Transaction::PAYMENT, $delta, $delta, $common + ['reverses_id' => $entries->first()?->id]);
        }
    }

    /** Écriture du journal. $amount : signé, devise du compte ; $value : signé, devise de la boutique. */
    public static function record(Account $account, string $kind, float $amount, float $value, array $extra = []): Transaction
    {
        return Transaction::create($extra + [
            'account_id' => $account->id, 'kind' => $kind, 'amount' => Money::round($amount, $account->currencyCode()), 'value' => Money::round($value),
            'happened_at' => now(),
        ]);
    }

    /** Valeur d'un montant du compte dans la devise de la boutique, au taux du jour. */
    public static function toMain(Account $account, float $amount): float
    {
        return $account->isForeign() ? Money::round($amount / self::rate($account)) : Money::round($amount);
    }

    public static function rate(Account $account): float
    {
        $rate = self::knownRate($account);
        if ($rate <= 0) {
            throw new FinanceException(__('Aucun taux de change pour :currency : indiquez la seconde devise et son taux dans les réglages de la boutique.', ['currency' => $account->currency]));
        }

        return $rate;
    }

    /** Taux du jour du compte, ou 0 si sa devise n'est plus la seconde devise de la boutique. */
    private static function knownRate(Account $account): float
    {
        if (! $account->isForeign()) {
            return 1.0;
        }

        return $account->currency === Setting::read('shop_second_currency') ? Commerce::exchangeRate() : 0.0;
    }

    /** Apport, retrait du propriétaire ou autre recette. */
    public static function operate(Account $account, string $kind, float $amount, User $user, ?string $label = null, ?string $reference = null, $date = null): Transaction
    {
        if (! in_array($kind, [Transaction::DEPOSIT, Transaction::WITHDRAWAL, Transaction::INCOME], true)) {
            throw new FinanceException(__('Opération inconnue.'));
        }
        self::check($account, $amount);
        $delta = $kind === Transaction::WITHDRAWAL ? -$amount : $amount;

        return self::record($account, $kind, $delta, self::toMain($account, $delta), ['label' => $label, 'reference' => $reference, 'user_id' => $user->id, 'happened_at' => $date ?? now()]);
    }

    /** Aligne le solde du compte sur le montant réellement constaté (relevé de banque, caisse recomptée). */
    public static function adjust(Account $account, float $counted, User $user, ?string $label = null): Transaction
    {
        return DB::transaction(function () use ($account, $counted, $user, $label) {
            $account = Account::query()->lockForUpdate()->findOrFail($account->id);
            $delta = Money::round($counted - $account->balance(), $account->currencyCode());
            if (abs($delta) < 0.005) {
                throw new FinanceException(__('Le solde du compte est déjà égal à ce montant.'));
            }
            // Premier montant saisi sur un compte vide : c'est son solde de départ.
            $kind = $account->transactions()->exists() ? Transaction::ADJUSTMENT : Transaction::OPENING;
            $entry = self::record($account, $kind, $delta, self::toMain($account, $delta), ['label' => $label, 'user_id' => $user->id]);
            if ($kind === Transaction::ADJUSTMENT) {
                ShopLog::record('account.adjusted', $account, ['account' => $account->name, 'counted' => $counted, 'difference' => $delta]);
            }

            return $entry;
        });
    }

    /**
     * Virement entre deux comptes : deux écritures liées. Devises différentes : montant reçu saisi,
     * sinon converti au taux du jour. $session et $drawer : tiroir d'une caisse ouverte et son compte.
     *
     * @return array{0: Transaction, 1: Transaction}
     */
    public static function transfer(Account $from, Account $to, float $amount, User $user, ?float $received = null, ?string $label = null, ?string $reference = null, $date = null, ?RegisterSession $session = null, ?Account $drawer = null): array
    {
        if ($from->id === $to->id) {
            throw new FinanceException(__('Choisissez deux comptes différents.'));
        }
        self::check($from, $amount);
        self::check($to, $amount);
        if ($from->currencyCode() === $to->currencyCode()) {
            $received = $amount;
        } elseif (! $received || $received <= 0) {
            $received = Money::round(self::toMain($from, $amount) * self::rate($to), $to->currencyCode());
        }
        // La valeur du virement est celle du côté tenu dans la devise de la boutique.
        $value = ! $from->isForeign() ? $amount : (! $to->isForeign() ? $received : self::toMain($from, $amount));

        return DB::transaction(function () use ($from, $to, $amount, $received, $value, $user, $label, $reference, $date, $session, $drawer) {
            if ($session) {
                self::lockOpen($session);
            }
            $common = ['group_id' => (string) Str::uuid(), 'reference' => $reference, 'user_id' => $user->id, 'happened_at' => $date ?? now()];
            $inDrawer = fn (Account $a) => ['register_session_id' => $session && $drawer?->id === $a->id ? $session->id : null];

            return [
                self::record($from, Transaction::TRANSFER, -$amount, -$value, $common + $inDrawer($from) + ['label' => $label ?? __('Vers :account', ['account' => $to->name])]),
                self::record($to, Transaction::TRANSFER, $received, $value, $common + $inDrawer($to) + ['label' => $label ?? __('Depuis :account', ['account' => $from->name])]),
            ];
        });
    }

    /** Annule une opération saisie à la main (les deux côtés d'un virement). */
    public static function cancel(Transaction $transaction, User $user): void
    {
        DB::transaction(function () use ($transaction, $user) {
            $entries = Transaction::query()->when($transaction->group_id, fn ($q, $g) => $q->where('group_id', $g), fn ($q) => $q->whereKey($transaction->id))
                ->whereNull('reverses_id')->lockForUpdate()->get()->load(['account', 'reversals', 'session']);
            if ($entries->isEmpty() || $entries->contains(fn (Transaction $e) => ! $e->canCancel())) {
                throw new FinanceException(__('Cette opération ne peut pas être annulée.'));
            }
            if ($entries->contains(fn (Transaction $e) => $e->session && ! $e->session->isOpen())) {
                throw new FinanceException(__('Cette opération appartient à une caisse clôturée : elle ne peut plus être annulée.'));
            }
            foreach ($entries as $entry) {
                self::record($entry->account, $entry->kind, -(float) $entry->amount, -(float) $entry->value, [
                    'reverses_id' => $entry->id, 'group_id' => $entry->group_id, 'register_session_id' => $entry->register_session_id,
                    'label' => __('Annulation'), 'reference' => $entry->reference, 'user_id' => $user->id,
                ]);
            }
            ShopLog::record('account.cancelled', $transaction->account, ['kind' => $transaction->kind, 'amount' => (float) $transaction->amount]);
        });
    }

    /** Verrouille la session pendant qu'on touche à son tiroir : elle ne peut pas être clôturée entre-temps. */
    public static function lockOpen(RegisterSession $session): void
    {
        if (! RegisterSession::query()->lockForUpdate()->findOrFail($session->id)->isOpen()) {
            throw new FinanceException(__('Cette session de caisse est clôturée.'));
        }
    }

    /** Compte du tiroir d'une session : devise de la boutique, ou seconde devise. */
    public static function drawer(RegisterSession $session, bool $foreign = false): Account
    {
        self::ensure();
        $location = $session->register?->location_id;

        return $foreign && $session->foreign_currency ? self::foreign(Payment::CASH, $session->foreign_currency, $location) : self::for(Payment::CASH, $location);
    }

    /** Écart constaté à la clôture : le compte suit les espèces réellement comptées. */
    public static function closing(RegisterSession $session, User $user): void
    {
        foreach ([[false, (float) $session->difference], [true, (float) $session->difference_foreign]] as [$foreign, $difference]) {
            if (abs($difference) < 0.005) {
                continue;
            }
            $account = self::drawer($session, $foreign);
            // Taux retiré des réglages entre-temps : la clôture ne doit pas échouer pour autant.
            $rate = self::knownRate($account);
            self::record($account, Transaction::DIFFERENCE, $difference, $rate > 0 ? $difference / $rate : 0.0, [
                'register_session_id' => $session->id, 'user_id' => $user->id, 'label' => $session->register?->name, 'happened_at' => $session->closed_at,
            ]);
        }
    }

    /** Entrées et sorties du tiroir hors ventes : dépenses, remises en banque, ajouts de monnaie. */
    public static function drawerEntries(RegisterSession $session): Builder
    {
        return Transaction::query()->where('register_session_id', $session->id)->whereNotIn('kind', [Transaction::PAYMENT, Transaction::DIFFERENCE]);
    }

    public static function drawerTotal(RegisterSession $session, bool $foreign = false): float
    {
        return (float) self::drawerEntries($session)->whereHas('account', fn ($q) => $foreign
            ? $q->where('currency', $session->foreign_currency)
            : $q->where(fn ($w) => $w->whereNull('currency')->orWhere('currency', Commerce::currency())))->sum('amount');
    }

    /**
     * Soldes des comptes visibles et total dans la devise de la boutique (taux du jour).
     *
     * @return array{accounts: Collection, total: float, unrated: bool}
     */
    public static function balances(User $user): array
    {
        self::ensure();
        $accounts = Account::query()->visibleTo($user)->with('location')->withSum('transactions as balance', 'amount')->orderByDesc('is_active')->orderBy('id')->get();
        $unrated = false;
        $total = 0.0;
        foreach ($accounts as $account) {
            $rate = self::knownRate($account);
            $total += $rate > 0 ? (float) $account->balance / $rate : 0.0;
            $unrated = $unrated || ($rate <= 0 && abs((float) $account->balance) > 0);
        }

        return ['accounts' => $accounts, 'total' => Money::round($total), 'unrated' => $unrated];
    }

    /** Modes de règlement qui n'auraient plus de compte commun si ce compte était réglé ainsi. */
    public static function uncovered(Account $account, array $methods, bool $active, ?int $locationId): array
    {
        $covered = Account::query()->active()->whereNull('location_id')->whereKeyNot($account->id)->get()->reject(fn (Account $a) => $a->isForeign())
            ->flatMap(fn (Account $a) => (array) $a->methods);
        if ($active && $locationId === null && ! $account->isForeign()) {
            $covered = $covered->merge($methods);
        }

        return array_values(array_diff(Payment::METHODS, $covered->all()));
    }

    private static function check(Account $account, float $amount): void
    {
        if ($amount <= 0) {
            throw new FinanceException(__('Le montant doit être supérieur à zéro.'));
        }
        if (! $account->is_active) {
            throw new FinanceException(__('Ce compte est désactivé.'));
        }
    }
}
