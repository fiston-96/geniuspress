<?php

namespace App\Platform;

use App\Platform\Domains\DomainService;
use App\Platform\Models\Domain;
use App\Platform\Models\Entitlement;
use App\Platform\Models\Order;
use App\Platform\Models\OrderItem;
use App\Platform\Models\Payment;
use App\Platform\Models\Plan;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Livraison d'une commande payée. Idempotente : la commande ne passe à « payée »
 * qu'une fois (verrou sur sa ligne) et chaque ligne n'est livrée qu'une fois
 * (fulfilled_at). Une ligne en échec (registraire indisponible…) garde son
 * erreur et peut être relancée depuis l'administration.
 */
class OrderFulfiller
{
    public function __construct(private PlatformAccounts $accounts, private DomainService $domains) {}

    /** Paiement réussi : commande payée, puis livrée. */
    public function paid(Payment $payment, bool $force = false): void
    {
        if ($order = $this->settle($payment, $force)) {
            $this->finish($order);
        }
    }

    /**
     * Le paiement et la commande changent d'état ensemble, ou pas du tout. Renvoie la commande qui
     * vient d'être payée. De l'argent reçu qui ne la règle pas (déjà payée, annulée, montant
     * différent) n'est jamais ignoré : il est mis à examiner et les exploitants sont prévenus.
     * $force : l'exploitant accepte ce paiement malgré tout.
     */
    public function settle(Payment $payment, bool $force = false): ?Order
    {
        [$order, $review] = DB::transaction(function () use ($payment, $force) {
            $order = Order::query()->whereKey($payment->order_id)->lockForUpdate()->firstOrFail();
            $locked = Payment::query()->whereKey($payment->id)->lockForUpdate()->firstOrFail();
            // Montant payé : le total de la commande, ou sa conversion en devise locale (Mobile Money).
            $matches = ($locked->amount === $order->total && $locked->currency === $order->currency)
                || ($locked->original_amount === $order->total && $locked->original_currency === $order->currency);
            $other = $order->payments()->whereKeyNot($locked->id)->where('status', 'succeeded')->whereNull('review')->exists();
            $review = match (true) {
                $locked->review !== null && ! $force => $locked->review, // déjà signalé
                $order->wasPaid() => $other ? 'duplicate' : null,
                $force => null,
                $order->status === 'canceled' => 'canceled',
                ! $matches => 'mismatch',
                default => null,
            };
            $new = $review !== null && $locked->review !== $review;
            $locked->update(['status' => 'succeeded', 'failure' => null, 'review' => $review]);
            if ($review !== null || $order->wasPaid()) {
                return [$new ? $order : null, $review];
            }
            $order->update(['status' => 'paid', 'paid_at' => now(), 'canceled_at' => null, 'cancel_reason' => null]);

            return [$order, null];
        });
        $payment->refresh();
        if ($review !== null) {
            if ($order) {
                PlatformNotifier::admins(new Notifications\OrderNeedsAttention($order, $review));
            }

            return null;
        }

        return $order;
    }

    /** Suites d'une commande payée : livraison, facture, commission d'affiliation, messages. */
    public function finish(Order $order): void
    {
        $this->deliver($order);
        rescue(fn () => Invoices\Invoices::issue($order)); // sinon, à la première consultation
        // Affiliation : commission si c'est la première commande payée d'un client apporté.
        rescue(fn () => app(Referrals\Referrals::class)->onOrderPaid($order));
        $order->update(['processed_at' => now()]);

        PlatformNotifier::send($order->customer, new Notifications\OrderPaid($order));
        PlatformNotifier::admins(new Notifications\OrderPaid($order, forAdmin: true));
        if ($order->deliveryState() === 'failed') {
            PlatformNotifier::admins(new Notifications\OrderNeedsAttention($order, 'delivery'));
        }
    }

    /**
     * Reprise après un arrêt du serveur entre le paiement et la livraison. Un achat commencé chez un
     * fournisseur a pu aboutir : il n'est jamais refait sans contrôle de l'exploitant.
     */
    public function resume(Order $order): void
    {
        foreach ($order->items()->whereNull('fulfilled_at')->whereNull('error')->whereNotNull('started_at')->get() as $item) {
            if (self::external($item)) {
                $item->update(['error' => __('Livraison interrompue : vérifiez chez le fournisseur si l’achat a été fait avant de la relancer.')]);
            }
        }
        $this->finish($order);
    }

    /** Ligne livrée par un achat ou une création hors de GeniusPress. */
    private static function external(OrderItem $item): bool
    {
        return in_array($item->kind, ['domain_register', 'domain_renew'], true)
            || ($item->kind === 'plan' && Plan::query()->find($item->meta['plan_id'] ?? 0)?->isSupplied());
    }

    /**
     * Livre les lignes pas encore livrées d'une commande payée. Les lignes en échec ne sont
     * retentées que sur demande de l'exploitant ($retry).
     */
    public function deliver(Order $order, bool $retry = false): void
    {
        if (! $order->isPaid()) {
            return;
        }
        foreach ($order->items()->whereNull('fulfilled_at')->when(! $retry, fn ($q) => $q->whereNull('error'))->pluck('id') as $id) {
            OrderItem::query()->whereKey($id)->update(['started_at' => now()]);
            DB::transaction(function () use ($id, $order) {
                $item = OrderItem::query()->whereKey($id)->lockForUpdate()->first();
                if (! $item || $item->fulfilled_at) {
                    return;
                }
                try {
                    $this->deliverItem($order, $item);
                    $item->update(['fulfilled_at' => now(), 'error' => null]);
                } catch (PlatformException $e) {
                    $item->update(['error' => mb_substr($e->getMessage(), 0, 255)]);
                } catch (Throwable $e) {
                    report($e);
                    $item->update(['error' => __('Livraison impossible pour le moment.')]);
                }
            });
        }
    }

    /** Offre GeniusPress (abonnement, crédits IA) ou offre partenaire (livrée par le fournisseur ou l'équipe). */
    private function deliverPlan(Order $order, OrderItem $item, Plan $plan): void
    {
        if ($plan->isSupplied()) {
            app(Suppliers\ServiceDesk::class)->deliver($order, $item, $plan);

            return;
        }
        $this->accounts->activatePlan($order->customer, $plan, $order);
    }

    private function deliverItem(Order $order, OrderItem $item): void
    {
        $customer = $order->customer;
        match ($item->kind) {
            'plan' => $this->deliverPlan($order, $item, Plan::query()->findOrFail($item->meta['plan_id'] ?? 0)),
            'template' => Entitlement::firstOrCreate(
                ['customer_id' => $customer->id, 'kind' => 'template', 'reference' => $item->reference],
                ['order_id' => $order->id],
            ),
            'domain_register' => $this->domains->register($customer, $item->reference, (int) ($item->meta['years'] ?? 1)),
            'domain_renew' => $this->domains->renew(Domain::query()->where('customer_id', $customer->id)->findOrFail($item->meta['domain_id'] ?? 0), (int) ($item->meta['years'] ?? 1)),
            default => throw new PlatformException(__('Type d’achat inconnu.')),
        };
    }
}
