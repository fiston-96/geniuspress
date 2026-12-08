<?php

namespace App\Platform;

use App\Hosting\Site;
use App\Hosting\SiteProvisioner;
use App\Platform\Ai\CreditAccount;
use App\Platform\Invoices\Invoices;
use App\Platform\Models\Entitlement;
use App\Platform\Models\Operator;
use App\Platform\Models\Order;
use App\Platform\Models\Payment;
use App\Platform\Models\Plan;
use App\Platform\Models\ReferralCommission;
use App\Platform\Models\Refund;
use App\Platform\Models\Service;
use App\Platform\Notifications\OrderRefunded;
use App\Platform\Referrals\Referrals;
use App\Platform\Referrals\Wallet;
use App\Platform\Suppliers\ServiceDesk;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Décisions de l'exploitant sur une commande : annulation, règlement reçu autrement, remboursement.
 *
 * L'argent d'un remboursement est envoyé par l'exploitant chez le prestataire ou par Mobile Money ;
 * il en note ici la référence. Exception : une commande payée avec le solde d'affiliation est
 * remboursée tout de suite sur ce solde.
 */
class Refunds
{
    public function __construct(private Checkout $checkout, private OrderFulfiller $fulfiller, private Wallet $wallet, private Referrals $referrals) {}

    /** Annule une commande en attente, après avoir vérifié qu'aucun paiement n'a abouti entre-temps. */
    public function cancel(Order $order, string $reason): void
    {
        foreach ($order->payments()->where('status', 'pending')->get() as $payment) {
            $this->checkout->confirm($payment); // prestataire muet : on n'annule pas à l'aveugle
        }
        $done = Order::query()->whereKey($order->id)->where('status', 'pending')
            ->update(['status' => 'canceled', 'canceled_at' => now(), 'cancel_reason' => mb_substr($reason, 0, 255)]);
        if (! $done) {
            throw new PlatformException(__('Cette commande n’est plus en attente de paiement.'));
        }
    }

    /** Règlement reçu hors du site (virement, espèces, dépôt Mobile Money) : la commande est payée et livrée. */
    public function payManually(Order $order, string $reference): void
    {
        $paid = DB::transaction(function () use ($order, $reference) {
            $locked = Order::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();
            if (! in_array($locked->status, ['pending', 'canceled'], true)) {
                throw new PlatformException(__('Cette commande n’est plus en attente de paiement.'));
            }
            $payment = Payment::create([
                'order_id' => $locked->id, 'gateway' => 'manual', 'method' => 'manual', 'reference' => 'GPX-'.Str::upper(Str::random(16)),
                'gateway_reference' => mb_substr($reference, 0, 100), 'status' => 'succeeded', 'amount' => $locked->total, 'currency' => $locked->currency,
            ]);

            return $this->fulfiller->settle($payment, force: true);
        });
        if ($paid) {
            $this->fulfiller->finish($paid);
        }
    }

    /** L'exploitant accepte un paiement mis à examiner (commande annulée, montant différent) : la commande est livrée. */
    public function accept(Payment $payment): void
    {
        if (! in_array($payment->review, ['canceled', 'mismatch'], true) || $payment->order->wasPaid()) {
            throw new PlatformException(__('Ce paiement ne peut plus régler la commande : enregistrez son remboursement.'));
        }
        $this->fulfiller->paid($payment, force: true);
    }

    /** Ce qui peut encore être remboursé, dans la devise de la commande. */
    public function refundable(Order $order): int
    {
        return $order->wasPaid() ? max(0, $order->total - $order->refunded) : 0;
    }

    /**
     * Enregistre un remboursement de la commande. Remboursée en entier, elle perd sa commission
     * d'affiliation. $stop : ce qu'elle a livré est repris.
     */
    public function refund(Order $order, int $amount, string $reference, string $reason, Operator $operator, bool $stop): Refund
    {
        $refund = DB::transaction(function () use ($order, $amount, $reference, $reason, $operator) {
            $locked = Order::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();
            if ($amount <= 0 || $amount > $this->refundable($locked)) {
                throw new PlatformException(__('Montant du remboursement invalide : au plus :amount.', ['amount' => Money::format($this->refundable($locked), $locked->currency)]));
            }
            $payment = $locked->settledBy();
            if ($payment?->gateway === 'wallet') {
                $reference = 'remb-'.$locked->number;
                $this->wallet->credit($locked->customer, $amount, $locked->currency, 'refund', __('Remboursement de la commande :number', ['number' => $locked->number]), $reference, $operator->id);
            }
            if ($reference === '') {
                throw new PlatformException(__('Indiquez la référence du remboursement envoyé au client.'));
            }
            $total = $locked->refunded + $amount;
            $refund = Refund::create([
                'order_id' => $locked->id, 'payment_id' => $payment?->id, 'amount' => $amount, 'currency' => $locked->currency,
                'reference' => mb_substr($reference, 0, 120), 'reason' => mb_substr($reason, 0, 255), 'operator_id' => $operator->id,
            ] + Invoices::creditNote($locked, $amount));
            $locked->update(['refunded' => $total, 'status' => $total >= $locked->total ? 'refunded' : $locked->status]);

            return $refund;
        });
        $order->refresh();

        if ($order->status === 'refunded' && ($commission = ReferralCommission::query()->where('order_id', $order->id)->first())) {
            $this->referrals->cancel($commission, __('Commande :number remboursée', ['number' => $order->number]), $operator);
        }
        if ($stop) {
            $this->takeBack($order, $operator);
        }
        PlatformNotifier::send($order->customer, new OrderRefunded($refund));

        return $refund;
    }

    /**
     * Argent reçu en trop (doublon, commande annulée, montant différent) rendu au client : la commande
     * ne change pas. $amount : somme réellement encaissée, quand elle diffère de celle demandée.
     */
    public function refundExtra(Payment $payment, string $reference, Operator $operator, ?int $amount = null): Refund
    {
        $refund = DB::transaction(function () use ($payment, $reference, $operator, $amount) {
            $locked = Payment::query()->whereKey($payment->id)->lockForUpdate()->firstOrFail();
            if (! $locked->needsReview()) {
                throw new PlatformException(__('Ce paiement a déjà été réglé.'));
            }
            $reason = match ($locked->review) {
                'duplicate' => __('Commande payée deux fois'),
                'canceled' => __('Paiement reçu pour une commande annulée'),
                default => __('Montant encaissé différent de la commande'),
            };
            $refund = Refund::create([
                'order_id' => $locked->order_id, 'payment_id' => $locked->id, 'extra' => true, 'amount' => $locked->review === 'mismatch' && $amount ? $amount : $locked->amount, 'currency' => $locked->currency,
                'reference' => mb_substr($reference, 0, 120), 'reason' => $reason, 'operator_id' => $operator->id,
            ]);
            $locked->update(['review' => 'settled']);

            return $refund;
        });
        PlatformNotifier::send($payment->order->customer, new OrderRefunded($refund));

        return $refund;
    }

    /** Reprend ce que la commande a livré. Un nom de domaine enregistré reste au client. */
    private function takeBack(Order $order, Operator $operator): void
    {
        foreach ($order->items()->whereNotNull('fulfilled_at')->get() as $item) {
            if (! empty($item->meta['taken_back'])) {
                continue; // déjà repris par un remboursement précédent
            }
            $item->update(['meta' => ['taken_back' => true] + (array) $item->meta]);
            if ($item->kind === 'template') {
                Entitlement::query()->where(['order_id' => $order->id, 'reference' => $item->reference])->delete();
            }
            if ($item->kind !== 'plan' || ! ($plan = Plan::query()->find($item->meta['plan_id'] ?? 0))) {
                continue;
            }
            if (! $plan->isSupplied()) {
                $this->takeBackPlan($order, $plan, $operator);
                continue;
            }
            // Un renouvellement rattache le service à la dernière commande : à défaut, on le retrouve par l'offre et le domaine.
            $services = Service::query()->where(['customer_id' => $order->customer_id, 'plan_id' => $plan->id]);
            $service = ! empty($item->meta['service_id']) ? $services->find($item->meta['service_id'])
                : ((clone $services)->where('order_id', $order->id)->first() ?? $services->where('domain', $item->meta['domain'] ?? null)->whereIn('status', ['pending', 'active'])->oldest('id')->first());
            if ($service) {
                app(ServiceDesk::class)->takeBack($service, $plan);
            }
        }
    }

    /** Crédits IA de la commande retirés, une période d'abonnement de moins (terminé s'il n'en reste plus). */
    private function takeBackPlan(Order $order, Plan $plan, Operator $operator): void
    {
        $customer = $order->customer;
        if ($plan->ai_credits > 0) {
            app(CreditAccount::class)->adjust($customer, -$plan->ai_credits, __('Commande :number remboursée', ['number' => $order->number]), $operator->id);
        }
        $subscription = $customer->subscriptions()->where('plan_id', $plan->id)->whereIn('status', ['active', 'canceled'])->latest('id')->first();
        if (! $subscription?->current_period_end) {
            return;
        }
        $end = $plan->periodStart($subscription->current_period_end);
        $subscription->update($end->lte(now()->addDay()) ? ['current_period_end' => now(), 'status' => 'expired'] : ['current_period_end' => $end]);
        if ($plan->kind !== 'hosting' || ! config('hosting.enabled')) {
            return;
        }
        if (PlanLimits::hostingPlan($customer)) {
            PlanLimits::sync($customer);

            return;
        }
        // Plus d'offre : les sites passent en lecture seule, leurs données sont gardées.
        Site::query()->where('account_id', PlatformHostingAccounts::PREFIX.$customer->id)->where('kind', 'paid')->where('status', Site::STATUS_ACTIVE)->get()
            ->each(fn (Site $site) => rescue(function () use ($site) {
                $site->forceFill(['expires_at' => now()])->save();
                app(SiteProvisioner::class)->expire($site);
            }));
    }
}
