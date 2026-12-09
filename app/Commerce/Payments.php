<?php

namespace App\Commerce;

use App\Commerce\Models\Account;
use App\Commerce\Models\Customer;
use App\Commerce\Models\Payment;
use App\Commerce\Models\Purchase;
use App\Commerce\Models\RegisterSession;
use App\Commerce\Models\Sale;
use App\Commerce\Models\ShopLog;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Règlements : encaissement d'une vente (total, partiel), règlement d'un client imputé sur ses
 * dettes les plus anciennes (le reste devient une avance), remboursement d'un avoir, paiement
 * d'un fournisseur, annulation d'un règlement saisi par erreur. Chaque règlement entre dans le
 * journal d'un compte financier (Accounts::post) : celui choisi, sinon celui de son mode.
 */
final class Payments
{
    /** $extra : seconde devise (currency, foreign_amount, rate) et effets sur le tiroir (cash_main, cash_foreign). */
    public static function forSale(Sale $sale, float $amount, string $method, ?User $user, ?RegisterSession $session = null, ?string $reference = null, ?string $note = null, $paidAt = null, array $extra = [], ?Account $account = null): Payment
    {
        return DB::transaction(function () use ($sale, $amount, $method, $user, $session, $reference, $note, $paidAt, $extra, $account) {
            $sale = Sale::query()->lockForUpdate()->findOrFail($sale->id);
            self::check($amount, $method);
            if (! $sale->isSale()) {
                throw new SaleException(__('Seuls un ticket ou une facture validés peuvent être réglés.'));
            }
            $amount = Money::round($amount);
            if ($amount > $sale->due() + 0.004) {
                throw new SaleException(__('Le règlement (:amount) dépasse le reste à payer (:due).', ['amount' => Money::format($amount), 'due' => Money::format($sale->due())]));
            }
            $payment = Payment::create([
                'direction' => Payment::IN, 'method' => $method, 'amount' => $amount, 'sale_id' => $sale->id, 'customer_id' => $sale->customer_id,
                'register_session_id' => $session?->id, 'user_id' => $user?->id, 'reference' => $reference, 'note' => $note, 'paid_at' => $paidAt ?? now(),
            ] + array_intersect_key($extra, array_flip(['currency', 'foreign_amount', 'rate', 'cash_main', 'cash_foreign'])));
            Accounts::post($payment, self::chosen($account, $session));
            $sale->update(['paid_total' => Money::round((float) $sale->paid_total + $amount)]);
            Online\Orders::settledBySale($sale);

            return $payment;
        });
    }

    /**
     * Règlement reçu dans une devise (option « double devise ») : rend [montant dans la devise de la
     * boutique, détails pour forSale/fromCustomer, session de caisse]. Seconde devise : convertie au taux
     * du jour ; en espèces, elle entre dans le tiroir de cette devise si la session en a un, sinon dans
     * le compte d'espèces de cette devise (pas dans le tiroir de la devise principale).
     */
    public static function inCurrency(float $amount, ?string $currency, string $method, ?RegisterSession $session): array
    {
        if (! $currency || $currency === Commerce::currency()) {
            return [Money::round($amount), [], $session];
        }
        $second = Commerce::secondCurrency();
        if ($currency !== $second) {
            throw new SaleException(__('Cette devise n’est pas acceptée (option « double devise » et taux du jour à régler).'));
        }
        $rate = Commerce::exchangeRate();
        $foreign = Money::round($amount, $second);
        $extra = ['currency' => $second, 'foreign_amount' => $foreign, 'rate' => $rate];
        if ($method === Payment::CASH) {
            if ($session && $session->foreign_currency === $second) {
                $extra += ['cash_main' => 0.0, 'cash_foreign' => $foreign];
            } else {
                $session = null;
            }
        }

        return [Money::round($foreign / $rate), $extra, $session];
    }

    /** Règlement d'un client sans document précis : imputé sur ses dettes, de la plus ancienne à la plus récente. */
    public static function fromCustomer(Customer $customer, float $amount, string $method, ?User $user, ?RegisterSession $session = null, ?string $reference = null, ?string $note = null, ?Account $account = null, array $extra = []): Payment
    {
        self::check($amount, $method);

        return DB::transaction(function () use ($customer, $amount, $method, $user, $session, $reference, $note, $account, $extra) {
            $payment = Payment::create([
                'direction' => Payment::IN, 'method' => $method, 'amount' => Money::round($amount), 'customer_id' => $customer->id,
                'register_session_id' => $session?->id, 'user_id' => $user?->id, 'reference' => $reference, 'note' => $note, 'paid_at' => now(),
            ] + array_intersect_key($extra, array_flip(['currency', 'foreign_amount', 'rate', 'cash_main', 'cash_foreign'])));
            Accounts::post($payment, self::chosen($account, $session));
            self::allocate($customer);

            return $payment;
        });
    }

    /**
     * Impute les règlements non affectés (avances) d'un client sur ses ventes non soldées, les plus
     * anciennes d'abord. Un règlement plus grand qu'une dette est scindé ; le total ne change pas.
     */
    public static function allocate(Customer $customer): void
    {
        DB::transaction(function () use ($customer) {
            $free = Payment::query()->where('customer_id', $customer->id)->whereNull('sale_id')->where('direction', Payment::IN)
                ->whereNull('cancelled_at')->orderBy('id')->lockForUpdate()->get();
            // Avances déjà remboursées (refundAdvance) : les plus anciennes, elles ne s'imputent plus sur rien.
            $refunded = Money::round((float) Payment::query()->where('customer_id', $customer->id)->whereNull('sale_id')
                ->where('direction', Payment::OUT)->whereNull('cancelled_at')->sum('amount'));
            $free = $free->map(function (Payment $payment) use (&$refunded) {
                if ($refunded <= 0.004) {
                    return $payment;
                }
                if ((float) $payment->amount <= $refunded + 0.004) {
                    $refunded = Money::round($refunded - (float) $payment->amount);

                    return null;
                }
                // Avance remboursée en partie : la part remboursée reste à part, le reste peut servir.
                $rest = $payment->replicate()->fill(['amount' => Money::round((float) $payment->amount - $refunded)]);
                $payment->update(['amount' => $refunded]);
                $rest->save();
                $refunded = 0;

                return $rest;
            })->filter()->values();
            $validated = Sale::query()->where('customer_id', $customer->id)->where('status', Sale::VALIDATED)
                ->whereIn('type', [Sale::TICKET, Sale::INVOICE])->orderBy('issued_at')->orderBy('id')->lockForUpdate()->get();
            $sales = $validated->filter(fn (Sale $s) => $s->due() > 0)->values();
            // Avoir sur une vente déjà payée : le trop-perçu resté sur cette vente paie les dettes suivantes
            // (le solde du client le compte déjà). Seulement ce qu'il faut ; le reste reste remboursable.
            $needed = Money::round($sales->sum(fn (Sale $s) => $s->due()) - $free->sum(fn (Payment $p) => (float) $p->amount));
            foreach ($validated as $source) {
                if ($needed <= 0.004) {
                    break;
                }
                $part = Money::round(min(Sales::refundable($source), $needed));
                if ($part <= 0.004) {
                    continue;
                }
                $needed = Money::round($needed - $part);
                $source->paid_total = Money::round((float) $source->paid_total - $part);
                $source->save();
                foreach (Payment::query()->where('sale_id', $source->id)->where('direction', Payment::IN)->whereNull('cancelled_at')->orderByDesc('id')->lockForUpdate()->get() as $payment) {
                    $take = Money::round(min($part, (float) $payment->amount));
                    if ($take >= (float) $payment->amount - 0.004) {
                        $payment->update(['sale_id' => null]);
                        $free->push($payment);
                    } else {
                        $payment->update(['amount' => Money::round((float) $payment->amount - $take)]);
                        $moved = $payment->replicate()->fill(['amount' => $take, 'sale_id' => null]);
                        $moved->save();
                        $free->push($moved);
                    }
                    $part = Money::round($part - $take);
                    if ($part <= 0.004) {
                        break;
                    }
                }
                ShopLog::record('sale.credit_applied', $source, ['customer' => $customer->name]);
            }
            if ($free->isEmpty() || $sales->isEmpty()) {
                return;
            }
            foreach ($free as $payment) {
                foreach ($sales as $sale) {
                    $left = (float) $payment->amount;
                    if ($left <= 0) {
                        break;
                    }
                    $take = Money::round(min($left, $sale->due()));
                    if ($take <= 0) {
                        continue;
                    }
                    if ($take >= $left - 0.004) {
                        $payment->update(['sale_id' => $sale->id]);
                    } else {
                        $payment->update(['amount' => Money::round($left - $take)]);
                        $payment->replicate()->fill(['amount' => $take, 'sale_id' => $sale->id])->save();
                    }
                    $sale->paid_total = Money::round((float) $sale->paid_total + $take);
                    $sale->save();
                    Online\Orders::settledBySale($sale);
                    if ($payment->sale_id) {
                        break;
                    }
                }
            }
        });
    }

    /**
     * Rembourse l'avance d'un client (argent reçu sans dette en face : commande annulée après paiement,
     * paiement en double, acompte non utilisé). Ne dépasse jamais l'avance ; l'argent remboursé ne
     * sera plus imputé sur une vente (allocate).
     */
    public static function refundAdvance(Customer $customer, float $amount, string $method, User $user, ?RegisterSession $session = null, ?string $reference = null, ?Account $account = null): Payment
    {
        self::check($amount, $method);

        return DB::transaction(function () use ($customer, $amount, $method, $user, $session, $reference, $account) {
            $customer = Customer::query()->lockForUpdate()->findOrFail($customer->id);
            $amount = Money::round($amount);
            $max = self::refundableAdvance($customer);
            if ($amount > $max + 0.004) {
                throw new SaleException(__('Le remboursement (:amount) dépasse l’avance remboursable ici (:advance). L’argent rendu par un avoir se rembourse depuis la vente.', ['amount' => Money::format($amount), 'advance' => Money::format($max)]));
            }
            $payment = Payment::create([
                'direction' => Payment::OUT, 'method' => $method, 'amount' => $amount, 'customer_id' => $customer->id,
                'register_session_id' => $session?->id, 'user_id' => $user->id, 'reference' => $reference,
                'note' => __('Remboursement de l’avance du client'), 'paid_at' => now(),
            ]);
            Accounts::post($payment, self::chosen($account, $session));
            \App\Commerce\Models\ShopLog::record('customer.refund', $customer, ['amount' => $amount, 'method' => $method]);

            return $payment;
        });
    }

    /**
     * Avance remboursable depuis la fiche client : l'argent reçu sans dette en face (règlements non
     * imputés, moins ce qui en a déjà été rendu), dans la limite de l'avance du client.
     */
    public static function refundableAdvance(Customer $customer): float
    {
        $free = (float) Payment::query()->where('customer_id', $customer->id)->whereNull('sale_id')->whereNull('cancelled_at')
            ->selectRaw("COALESCE(SUM(CASE WHEN direction = 'in' THEN amount ELSE -amount END), 0) as v")->value('v');

        return max(0.0, Money::round(min($free, -$customer->balance())));
    }

    /**
     * Rend le trop-perçu d'une vente (après un avoir ou une annulation) : remboursement imputé sur son
     * dernier avoir, jamais plus que Sales::refundable.
     */
    public static function refundSale(Sale $sale, float $amount, string $method, User $user, ?RegisterSession $session = null, ?string $reference = null): Payment
    {
        return DB::transaction(function () use ($sale, $amount, $method, $user, $session, $reference) {
            $sale = Sale::query()->lockForUpdate()->findOrFail($sale->id);
            $refundable = Sales::refundable($sale);
            $credit = $sale->children()->where('type', Sale::CREDIT_NOTE)->where('status', Sale::VALIDATED)->latest('id')->first();
            if (! $credit || $refundable <= 0) {
                throw new SaleException(__('Rien à rembourser sur cette vente.'));
            }
            if (Money::round($amount) > $refundable + 0.004) {
                throw new SaleException(__('Le remboursement (:amount) dépasse le trop-perçu (:due).', ['amount' => Money::format($amount), 'due' => Money::format($refundable)]));
            }

            return self::refund($credit, $amount, $method, $user, $session, $reference);
        });
    }

    /** Remboursement d'un avoir au client (sortie d'argent). */
    public static function refund(Sale $creditNote, float $amount, string $method, User $user, ?RegisterSession $session = null, ?string $reference = null): Payment
    {
        self::check($amount, $method);

        return DB::transaction(function () use ($creditNote, $amount, $method, $user, $session, $reference) {
            $payment = Payment::create([
                'direction' => Payment::OUT, 'method' => $method, 'amount' => Money::round($amount), 'sale_id' => $creditNote->id,
                'customer_id' => $creditNote->customer_id, 'register_session_id' => $session?->id, 'user_id' => $user->id,
                'reference' => $reference, 'note' => __('Remboursement de l’avoir :number', ['number' => $creditNote->number]), 'paid_at' => now(),
            ]);
            Accounts::post($payment);

            return $payment;
        });
    }

    /** Paiement d'un fournisseur sur un achat (acompte avant réception compris). */
    public static function toSupplier(Purchase $purchase, float $amount, string $method, User $user, ?string $reference = null, ?string $note = null, ?Account $account = null): Payment
    {
        self::check($amount, $method);

        return DB::transaction(function () use ($purchase, $amount, $method, $user, $reference, $note, $account) {
            $purchase = Purchase::query()->lockForUpdate()->findOrFail($purchase->id);
            if ($purchase->status === Purchase::CANCELLED) {
                throw new SaleException(__('Un achat annulé ne se règle pas.'));
            }
            $due = Money::round($purchase->due());
            $amount = Money::round($amount);
            if ($amount > $due + 0.004) {
                throw new SaleException(__('Le règlement (:amount) dépasse le reste à payer (:due).', ['amount' => Money::format($amount), 'due' => Money::format($due)]));
            }
            $payment = Payment::create([
                'direction' => Payment::OUT, 'method' => $method, 'amount' => $amount, 'purchase_id' => $purchase->id, 'supplier_id' => $purchase->supplier_id,
                'user_id' => $user->id, 'reference' => $reference, 'note' => $note, 'paid_at' => now(),
            ]);
            Accounts::post($payment, $account);
            $purchase->update(['paid_total' => Money::round((float) $purchase->paid_total + $amount)]);

            return $payment;
        });
    }

    /**
     * Remboursement reçu d'un fournisseur (entrée d'argent) : après un retour sur un achat déjà
     * payé, dans la limite de ce qu'il nous doit.
     */
    public static function fromSupplier(Purchase $purchase, float $amount, string $method, User $user, ?string $reference = null, ?Account $account = null): Payment
    {
        self::check($amount, $method);

        return DB::transaction(function () use ($purchase, $amount, $method, $user, $reference, $account) {
            $purchase = Purchase::query()->lockForUpdate()->findOrFail($purchase->id);
            $owed = Money::round(-$purchase->due());
            $amount = Money::round($amount);
            if ($amount > $owed + 0.004) {
                throw new SaleException(__('Le remboursement (:amount) dépasse ce que le fournisseur doit (:due).', ['amount' => Money::format($amount), 'due' => Money::format(max(0, $owed))]));
            }
            $payment = Payment::create([
                'direction' => Payment::IN, 'method' => $method, 'amount' => $amount, 'purchase_id' => $purchase->id, 'supplier_id' => $purchase->supplier_id,
                'user_id' => $user->id, 'reference' => $reference, 'note' => __('Remboursement du fournisseur'), 'paid_at' => now(),
            ]);
            Accounts::post($payment, $account);
            $purchase->update(['paid_total' => Money::round((float) $purchase->paid_total - $amount)]);

            return $payment;
        });
    }

    /** Annule un règlement saisi par erreur : le document lié retrouve son reste à payer. */
    public static function cancel(Payment $payment, User $user): void
    {
        DB::transaction(function () use ($payment, $user) {
            $payment = Payment::query()->lockForUpdate()->findOrFail($payment->id);
            if ($payment->isCancelled()) {
                return;
            }
            if ($payment->register_session_id && $payment->method === Payment::CASH && $payment->sessionClosed()) {
                throw new SaleException(__('Ce règlement en espèces appartient à une caisse clôturée : il ne peut plus être annulé.'));
            }
            Accounts::reverse($payment, $user);
            $payment->update(['cancelled_at' => now(), 'cancelled_by' => $user->id]);
            if ($payment->direction === Payment::IN && $payment->sale_id) {
                $sale = Sale::query()->lockForUpdate()->find($payment->sale_id);
                $sale?->update(['paid_total' => max(0, Money::round((float) $sale->paid_total - (float) $payment->amount))]);
            }
            if ($payment->purchase_id) {
                $purchase = Purchase::query()->lockForUpdate()->find($payment->purchase_id);
                // Paiement au fournisseur (sortie) : le payé diminue ; remboursement reçu (entrée) : il remonte.
                $sign = $payment->direction === Payment::IN ? 1 : -1;
                $purchase?->update(['paid_total' => max(0, Money::round((float) $purchase->paid_total + $sign * (float) $payment->amount))]);
            }
            ShopLog::record('payment.cancelled', $payment, ['amount' => (float) $payment->amount, 'method' => $payment->method, 'sale_id' => $payment->sale_id, 'purchase_id' => $payment->purchase_id]);
        });
    }

    /** Espèces reçues dans un tiroir ouvert : elles vont au compte de la caisse, quel que soit le choix. */
    private static function chosen(?Account $account, ?RegisterSession $session): ?Account
    {
        return $session ? null : $account;
    }

    private static function check(float $amount, string $method): void
    {
        if ($amount <= 0) {
            throw new SaleException(__('Le montant doit être supérieur à zéro.'));
        }
        if (! in_array($method, Payment::METHODS, true)) {
            throw new SaleException(__('Mode de règlement inconnu.'));
        }
    }
}
