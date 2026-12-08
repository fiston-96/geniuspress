<?php

namespace App\Platform\Suppliers;

use App\Platform\Models\Order;
use App\Platform\Models\OrderItem;
use App\Platform\Models\Plan;
use App\Platform\Models\Service;
use App\Platform\Notifications\Ended;
use App\Platform\Notifications\ServiceDelivered;
use App\Platform\Notifications\ServiceToDeliver;
use App\Platform\PlatformNotifier;
use App\Platform\Suppliers\Lws\LwsHosting;
use App\Platform\Suppliers\Whm\WhmAccounts;
use App\Platform\Suppliers\Whm\WhmException;
use Illuminate\Support\Carbon;

/**
 * Livraison des offres partenaires payées (hébergement web, mail pro, stockage).
 *
 * - Hébergement web « lws » : acheté tout de suite par l'API LWS, au nom du client.
 * - Le reste (mail pro, stockage, offres « manual ») : l'API LWS ne les propose pas ;
 *   le service attend dans la file de livraison de la console (pending_action) et les
 *   exploitants sont prévenus. Le client voit « en préparation » jusqu'à la livraison.
 *
 * - Hébergement « whm » (serveur revendeur cPanel) : compte cPanel créé tout de suite, que le
 *   client ouvre en un clic depuis son espace ; suspendu à l'échéance, réactivé au renouvellement.
 *   Serveur pas encore configuré ou en panne : le service attend dans la file de livraison.
 *
 * Renouvellement : le service désigné par la commande (bouton « Renouveler »), ou un nouvel achat de
 * la même offre pour le même domaine. Des boîtes mail achetées en plus font un service à part
 * (renouvellement chez le fournisseur fait par l'équipe, depuis la file de livraison ;
 * automatique pour « whm »).
 */
class ServiceDesk
{
    public function __construct(private LwsHosting $lws, private WhmAccounts $whm) {}

    public function deliver(Order $order, OrderItem $item, Plan $plan): Service
    {
        $customer = $order->customer;
        $domain = $item->meta['domain'] ?? null;
        $cpanel = $plan->provider === 'whm';
        $existing = match (true) {
            ! empty($item->meta['service_id']) => Service::query()->where('customer_id', $customer->id)->findOrFail($item->meta['service_id']),
            $plan->perUnit() => null,
            default => Service::query()->where(['customer_id' => $customer->id, 'plan_id' => $plan->id, 'domain' => $domain])
                ->whereIn('status', $cpanel ? ['pending', 'active', 'expired'] : ['pending', 'active'])->latest('id')->first(),
        };
        $automatic = $plan->provider === 'lws' && $plan->kind === 'web_hosting';

        if ($existing && $cpanel) {
            return $this->renewCpanel($existing, $plan, $order);
        }
        if ($existing) {
            // Renouvellement toujours fait par l'équipe : chez LWS, renouveler un hébergement renouvelle
            // aussi son domaine s'il y a été acheté, ce que le client n'a pas forcément payé ici.
            $from = $existing->expires_at && $existing->expires_at->isFuture() ? $existing->expires_at : now();
            $existing->update(['expires_at' => $plan->periodEnd($from), 'order_id' => $order->id, 'pending_action' => $existing->pending_action ?? 'renew', 'reminded_days' => null]
                + ($existing->status === 'expired' ? ['status' => 'active'] : []));
            PlatformNotifier::admins(new ServiceToDeliver($existing));

            return $existing;
        }

        $service = new Service([
            'customer_id' => $customer->id, 'plan_id' => $plan->id, 'order_id' => $order->id,
            'kind' => $plan->kind, 'provider' => $plan->provider, 'provider_ref' => $plan->provider_ref,
            'domain' => $domain, 'quantity' => max(1, (int) ($item->meta['quantity'] ?? 1)),
            'request' => trim((($item->meta['quantity'] ?? 1) > 1 ? __('Nombre de boîtes : :count', ['count' => $item->meta['quantity']])."\n" : '').($item->meta['request'] ?? '')) ?: null,
            'expires_at' => $plan->periodEnd(now()),
        ]);
        $service->setRelation('customer', $customer);
        if ($cpanel) {
            $this->createCpanel($service);
        } elseif ($automatic) {
            // Acheté avant d'enregistrer le service : un échec ne laisse rien derrière lui et la ligne de commande peut être relancée.
            $this->lws->buy($service, $plan->period === 'year' ? 12 : 1);
            $service->fill(['status' => 'active', 'delivered_at' => now()])->save();
            PlatformNotifier::send($customer, new ServiceDelivered($service));
        } else {
            $service->fill(['status' => 'pending', 'pending_action' => 'create'])->save();
            PlatformNotifier::admins(new ServiceToDeliver($service));
        }

        return $service;
    }

    /**
     * Compte cPanel créé sur le serveur revendeur. Serveur pas configuré ou refus : le service
     * attend dans la file de livraison (l'équipe relance la création depuis la console).
     */
    private function createCpanel(Service $service): void
    {
        if (! $this->whm->configured()) {
            $service->fill(['status' => 'pending', 'pending_action' => 'create'])->save();
            PlatformNotifier::admins(new ServiceToDeliver($service));

            return;
        }
        try {
            $account = $this->whm->create($service);
        } catch (WhmException $e) {
            report($e);
            $service->fill(['status' => 'pending', 'pending_action' => 'create', 'error' => mb_substr($e->getMessage(), 0, 255)])->save();
            PlatformNotifier::admins(new ServiceToDeliver($service));

            return;
        }
        $service->fill(['status' => 'active', 'account' => $account['account'], 'server_ip' => $account['ip'], 'delivered_at' => now(), 'error' => null])->save();
        PlatformNotifier::send($service->customer, new ServiceDelivered($service));
    }

    /** Création du compte cPanel relancée depuis la console (file de livraison). */
    public function provisionCpanel(Service $service): void
    {
        if ($service->provider !== 'whm' || $service->account) {
            throw new WhmException(__('Ce service n’attend pas de compte cPanel.'));
        }
        $account = $this->whm->create($service);
        $service->update(['status' => 'active', 'pending_action' => null, 'account' => $account['account'], 'server_ip' => $account['ip'], 'delivered_at' => now(), 'error' => null]);
        PlatformNotifier::send($service->customer, new ServiceDelivered($service));
    }

    /** Renouvellement payé d'un compte cPanel : échéance prolongée, compte réactivé s'il était suspendu. */
    private function renewCpanel(Service $service, Plan $plan, Order $order): Service
    {
        $from = $service->expires_at && $service->expires_at->isFuture() ? $service->expires_at : now();
        $service->update(['expires_at' => $plan->periodEnd($from), 'order_id' => $order->id, 'reminded_days' => null]);
        if (! $service->account) {
            return $service; // encore dans la file de livraison : l'équipe crée le compte.
        }
        if ($service->suspended_at || $service->status === 'expired') {
            try {
                $this->whm->unsuspend($service);
                $service->update(['status' => 'active', 'suspended_at' => null, 'pending_action' => null, 'error' => null]);
                PlatformNotifier::send($service->customer, new ServiceDelivered($service));
            } catch (WhmException $e) {
                report($e);
                $service->update(['pending_action' => 'renew', 'error' => mb_substr($e->getMessage(), 0, 255)]);
                PlatformNotifier::admins(new ServiceToDeliver($service));
            }
        }

        return $service;
    }

    /**
     * Comptes cPanel arrivés à échéance : suspendus sur le serveur (site et e-mails coupés,
     * données gardées) jusqu'au renouvellement. Relancé à chaque passage tant que la suspension échoue.
     */
    public function suspendExpired(): int
    {
        $count = 0;
        $services = Service::query()->where('provider', 'whm')->whereNotNull('account')->whereNull('suspended_at')
            ->whereIn('status', ['active', 'expired'])->where('expires_at', '<', now())->get();
        foreach ($services as $service) {
            try {
                $this->whm->suspend($service, __('Échéance dépassée : renouvelez depuis votre espace GeniusPress.'));
            } catch (WhmException $e) {
                report($e);

                continue;
            }
            $service->update(['status' => 'expired', 'suspended_at' => now()]);
            PlatformNotifier::send($service->customer, new Ended($service));
            $count++;
        }

        return $count;
    }

    /** Suspension ou réactivation manuelle d'un compte cPanel par l'exploitant. */
    public function setSuspended(Service $service, bool $suspended): void
    {
        if (! $service->account || $service->provider !== 'whm') {
            throw new WhmException(__('Ce service n’a pas de compte cPanel.'));
        }
        if ($suspended) {
            $this->whm->suspend($service, __('Suspendu par l’équipe GeniusPress.'));
            $service->update(['suspended_at' => now()]);
        } else {
            $this->whm->unsuspend($service);
            $service->update(['suspended_at' => null] + ($service->expires_at?->isFuture() ? ['status' => 'active'] : []));
        }
    }

    /** L'équipe a fait le travail chez le fournisseur : service livré (ou renouvelé), client prévenu. */
    public function markDone(Service $service, ?string $note, ?Carbon $expiresAt = null): void
    {
        $first = $service->pending_action === 'create';
        $service->update(array_filter([
            'status' => 'active',
            'pending_action' => null,
            'error' => null,
            'note' => $note,
            'delivered_at' => $service->delivered_at ?? now(),
            'expires_at' => $expiresAt,
        ], fn ($v, $k) => $v !== null || in_array($k, ['pending_action', 'error'], true), ARRAY_FILTER_USE_BOTH));
        if ($first || $note) {
            PlatformNotifier::send($service->customer, new ServiceDelivered($service));
        }
    }

    /**
     * Commande remboursée : une période de moins. Plus rien de payé : service arrêté, compte cPanel
     * suspendu (données gardées) ; chez un autre fournisseur, l'équipe l'arrête elle-même.
     */
    public function takeBack(Service $service, Plan $plan): void
    {
        $end = $service->expires_at ? $plan->periodStart($service->expires_at) : now();
        if ($end->gt(now()->addDay())) {
            $service->update(['expires_at' => $end]);

            return;
        }
        $service->update(['status' => 'canceled', 'pending_action' => null, 'expires_at' => now()]);
        if ($service->provider === 'whm' && $service->account && ! $service->suspended_at) {
            try {
                $this->whm->suspend($service, __('Suspendu par l’équipe GeniusPress.'));
                $service->update(['suspended_at' => now()]);
            } catch (WhmException $e) {
                report($e);
                $service->update(['error' => mb_substr($e->getMessage(), 0, 255)]);
            }
        }
    }

    /** Livraison impossible : le client est prévenu ; le remboursement s'enregistre dans la commande. */
    public function markFailed(Service $service, string $reason): void
    {
        $service->update(['status' => 'failed', 'pending_action' => null, 'error' => mb_substr($reason, 0, 255), 'note' => $reason]);
        PlatformNotifier::send($service->customer, new ServiceDelivered($service));
    }
}
