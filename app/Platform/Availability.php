<?php

namespace App\Platform;

use App\Models\Setting;
use App\Platform\Domains\DomainService;
use App\Platform\Models\Customer;
use App\Platform\Models\Order;
use App\Platform\Models\Plan;
use App\Platform\Models\Service;
use App\Platform\Models\TemplatePrice;
use App\Platform\Models\TldPrice;
use App\Platform\Payments\CinetPayClient;
use App\Platform\Payments\CinetPayGateway;
use App\Platform\Payments\MonerailsGateway;
use App\Platform\Payments\PaymentManager;
use App\Platform\Suppliers\Lws\LwsCatalog;
use App\Platform\Suppliers\Lws\LwsClient;
use App\Platform\Suppliers\SupplierPricing;
use App\Platform\Suppliers\Whm\WhmAccounts;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Throwable;

/**
 * Ce que la plateforme peut vraiment livrer. Une offre en vente dont la livraison automatique
 * échouerait (solde prépayé vide, serveur plein, fournisseur non connecté) n'est ni affichée ni
 * vendue : un client ne doit jamais payer un service qu'on ne peut pas lui donner.
 *
 * L'état des fournisseurs est relevé chaque heure (geniuspress:availability) et gardé dans un
 * réglage privé : aucune page ne les attend. Il est relu en direct au moment de payer.
 * Sans effet en développement et dans les tests (paiements simulés).
 */
class Availability
{
    private const KEY = 'platform_supply';

    /** Au-delà, l'état gardé ne prouve plus rien. */
    private const MAX_AGE_HOURS = 24;

    /** Les coûts du fournisseur sont hors taxes : marge gardée sur le solde. */
    private const TAX = 1.2;

    public function __construct(private LwsClient $lws, private LwsCatalog $catalog, private WhmAccounts $whm) {}

    public static function enforced(): bool
    {
        return ! PaymentManager::sandboxAllowed();
    }

    /** Raison pour laquelle l'offre ne peut pas être livrée (pour l'exploitant), ou null si elle peut l'être. */
    public function reason(Plan $plan): ?string
    {
        if (! self::enforced()) {
            return null;
        }
        if ($plan->kind === 'hosting') {
            return config('hosting.enabled') ? null : __('L’hébergement des sites n’est pas activé.');
        }

        return match (self::supplier($plan)) {
            'lws' => $this->lwsReason($plan),
            'whm' => $this->whmReason($plan),
            default => null, // livrée par l'équipe, ou par GeniusPress lui-même
        };
    }

    /** @param  Collection<int, Plan>  $plans */
    public function sellable(Collection $plans): Collection
    {
        return $plans->filter(fn (Plan $plan) => $this->reason($plan) === null)->values();
    }

    /**
     * Dernière vérification avant de vendre, auprès du fournisseur. Le renouvellement d'un service
     * existant passe toujours : il n'occupe pas de nouvelle place.
     */
    public function assertSellable(Customer $customer, Plan $plan, ?string $domain = null): void
    {
        if (! self::enforced() || $this->renews($customer, $plan, $domain)) {
            return;
        }
        $errors = ($supplier = self::supplier($plan)) ? $this->refresh([$supplier]) : [];
        if ($errors || $this->reason($plan) !== null) {
            throw new PlatformException(__('Cette offre n’est pas livrable pour le moment. Réessayez plus tard ou écrivez-nous.'));
        }
    }

    /** Même vérification pour une commande payée plus tard que sa création. */
    public function assertPayable(Order $order): void
    {
        if (! self::enforced()) {
            return;
        }
        foreach ($order->items()->where('kind', 'plan')->get() as $item) {
            if (! empty($item->meta['service_id'])) {
                continue; // renouvellement d'un service existant
            }
            if ($plan = Plan::query()->find($item->meta['plan_id'] ?? 0)) {
                $this->assertSellable($order->customer, $plan, $item->meta['domain'] ?? null);
            }
        }
    }

    /**
     * Relève l'état des fournisseurs. Un fournisseur muet garde son dernier état connu.
     *
     * @param  list<string>  $suppliers
     * @return array<string, string> erreurs par fournisseur
     */
    public function refresh(array $suppliers = ['lws', 'whm']): array
    {
        $errors = [];
        foreach ($suppliers as $name) {
            try {
                $state = match (true) {
                    $name === 'lws' && $this->lws->configured() => ['balance' => $this->catalog->balance()],
                    $name === 'whm' && $this->whm->configured() => ['packages' => $this->whm->packages(fresh: true)] + $this->whm->capacity(),
                    default => null,
                };
            } catch (Throwable $e) {
                if (! $e instanceof PlatformException) {
                    report($e);
                }
                $errors[$name] = $e->getMessage();

                continue;
            }
            $supply = (array) Setting::read(self::KEY, []);
            $supply[$name] = $state === null ? null : $state + ['at' => now()->toIso8601String()];
            Setting::write([self::KEY => $supply]);
        }

        return $errors;
    }

    private function lwsReason(Plan $plan): ?string
    {
        if (! $this->lws->configured() || $this->lws->testMode()) {
            return __('Fournisseur non connecté ou en mode test.');
        }
        if (! $plan->cost) {
            return __('Coût d’achat inconnu.');
        }
        if (! ($state = $this->state('lws'))) {
            return __('Livraison jamais vérifiée, ou vérification trop ancienne.');
        }
        $cost = (int) ceil($plan->cost * self::TAX);

        return $state['balance'] >= $cost ? null : __('Solde prépayé insuffisant : :balance pour un achat de :cost.', [
            'balance' => Money::format((int) $state['balance'], 'EUR'), 'cost' => Money::format($cost, 'EUR'),
        ]);
    }

    private function whmReason(Plan $plan): ?string
    {
        if (! $this->whm->configured()) {
            return __('Serveur cPanel non connecté.');
        }
        if (! ($state = $this->state('whm'))) {
            return __('Livraison jamais vérifiée, ou vérification trop ancienne.');
        }
        // Le serveur ne liste plus une formule dès qu'elle dépasse l'espace restant du revendeur.
        if (! in_array($plan->provider_ref, $state['packages'] ?? [], true)) {
            return __('Formule « :name » absente du serveur ou trop grande pour l’espace restant.', ['name' => $plan->provider_ref]);
        }

        return $state['limit'] === null || $state['used'] < $state['limit'] ? null
            : __('Plus de place sur le serveur : :used comptes sur :limit.', ['used' => $state['used'], 'limit' => $state['limit']]);
    }

    private function state(string $supplier): ?array
    {
        $state = ((array) Setting::read(self::KEY, []))[$supplier] ?? null;

        return is_array($state) && Carbon::parse($state['at'])->gt(now()->subHours(self::MAX_AGE_HOURS)) ? $state : null;
    }

    /** Fournisseur qui livre l'offre automatiquement, sinon null. */
    private static function supplier(Plan $plan): ?string
    {
        return $plan->kind === 'web_hosting' && in_array($plan->provider, ['lws', 'whm'], true) ? $plan->provider : null;
    }

    private function renews(Customer $customer, Plan $plan, ?string $domain): bool
    {
        return $plan->isSupplied() && Service::query()->where(['customer_id' => $customer->id, 'plan_id' => $plan->id, 'domain' => $domain])
            ->whereIn('status', $plan->provider === 'whm' ? ['pending', 'active', 'expired'] : ['pending', 'active'])->exists();
    }

    /** Vente de noms de domaine ouverte : registraire utilisable et au moins une extension à prix fixé. */
    public static function domains(): bool
    {
        if (! TldPrice::query()->where('active', true)->exists()) {
            return false;
        }
        try {
            app(DomainService::class)->registrar();

            return true;
        } catch (PlatformException) {
            return false;
        }
    }

    /**
     * Pays où un client peut payer : opérateurs ouverts et taux de change connu.
     *
     * @return list<string>
     */
    public static function countries(): array
    {
        $countries = CinetPayGateway::enabled() ? array_keys(CinetPayClient::countries()) : [];
        $gateway = rescue(fn () => app(PaymentManager::class)->gateway(), null, false);
        if ($gateway instanceof MonerailsGateway) {
            $pricing = app(SupplierPricing::class);
            $currency = (string) config('geniuspress.platform.currency');
            foreach (MonerailsGateway::COUNTRIES as $country => $local) {
                if ($gateway->operatorsFor($country) && ($local === $currency || $pricing->convert(1000, $currency, $local))) {
                    $countries[] = $country;
                }
            }
        }

        return array_values(array_unique($countries));
    }

    /** Un client peut vraiment payer : au moins un pays ouvert chez un prestataire réel. */
    public static function salesOpen(): bool
    {
        return self::countries() !== [];
    }

    /**
     * Faits annoncés par la vitrine, relus à chaque construction (website/showcase.php).
     * Les prestataires simulés ne comptent pas : rien n'est annoncé qui ne marche vraiment.
     *
     * @return array{cards: bool, countries: int, domains: bool, cinetpay: bool, hosted_shop: bool, paid_templates: int, sales: bool, kinds: list<string>, web_start: bool}
     */
    public static function facts(): array
    {
        $fact = fn (callable $read, mixed $default) => rescue($read, $default, false);
        // Ventes en pause : aucune offre n'est présentée, seul l'essai gratuit reste annoncé.
        $sales = $fact(fn () => self::salesOpen(), false);
        $plans = $sales ? $fact(fn () => app(self::class)->sellable(Plan::query()->active()->get()), collect()) : collect();

        return [
            'sales' => $sales,
            'kinds' => $plans->pluck('kind')->unique()->values()->all(),
            // « Web Start » : hébergement cPanel ouvert en un clic, avec installation du site GeniusPress.
            'web_start' => $plans->contains(fn (Plan $p) => $p->kind === 'web_hosting' && $p->provider === 'whm'),
            'cards' => $fact(fn () => ($g = app(PaymentManager::class)->gateway())->name() !== 'sandbox' && in_array('card', $g->methods(), true), false),
            'countries' => $fact(fn () => count(self::countries()), 0),
            'domains' => $fact(fn () => DomainService::active() !== 'sandbox' && self::domains(), false),
            'cinetpay' => $fact(fn () => CinetPayGateway::enabled(), false),
            'hosted_shop' => $fact(fn () => Plan::query()->active()->where('kind', 'hosting')->get()->contains(fn (Plan $p) => PlanLimits::of($p)['commerce']), false),
            'paid_templates' => $fact(fn () => TemplatePrice::query()->where('active', true)
                ->whereIn('template_id', array_keys(require base_path('templates/catalog.php')))->count(), 0),
        ];
    }
}
