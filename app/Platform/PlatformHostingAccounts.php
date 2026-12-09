<?php

namespace App\Platform;

use App\Hosting\HostingAccounts;
use App\Hosting\Plan as HostingPlan;
use App\Hosting\Site;
use App\Hosting\SiteOwner;
use App\Platform\Models\Customer;
use Illuminate\Contracts\Auth\Authenticatable;

/**
 * Comptes de l'essai hébergé = comptes clients de la plateforme (garde « customer »).
 * Remplace App\Hosting\LocalHostingAccounts quand la plateforme est active : l'essai
 * « Essayer GeniusPress » se lance depuis l'espace client /compte.
 */
class PlatformHostingAccounts implements HostingAccounts
{
    public const PREFIX = 'customer:';

    public function __construct(private PlatformAccounts $accounts) {}

    public function accountId(Authenticatable $user): string
    {
        return self::PREFIX.$user->getAuthIdentifier();
    }

    public function trialRefusal(Authenticatable $user): ?string
    {
        if (! $user instanceof Customer) {
            return __('Créez un compte GeniusPress ou connectez-vous pour lancer votre essai.');
        }
        if (! $user->isActive()) {
            return __('Ce compte est suspendu. Contactez-nous.');
        }
        if (EmailVerification::required() && $user->email_verified_at === null) {
            return __('Confirmez d’abord votre adresse e-mail : le lien est dans votre e-mail de bienvenue, et « Mon espace » permet d’en recevoir un autre.');
        }
        // Sites gratuits sans limite : ni offre d'essai, ni « essai déjà utilisé ».
        if (config('hosting.unlimited')) {
            return null;
        }
        if ($user->trial_used_at !== null) {
            return __('Vous avez déjà utilisé votre essai gratuit.');
        }
        if ($this->accounts->trialPlan() === null) {
            return __('Aucune offre d’essai n’est disponible pour le moment.');
        }

        return null;
    }

    public function paidSites(Authenticatable $user): ?int
    {
        $limits = $user instanceof Customer ? PlanLimits::forCustomer($user) : null;

        return $limits === null ? null : (int) ($limits['sites'] ?? 0);
    }

    /**
     * Offre payée en cours du client (limites de la console), sinon l'essai : durée de l'offre
     * d'essai de la plateforme, quotas de config/hosting.php sauf ceux précisés dans l'offre.
     */
    public function trialPlan(Authenticatable $user): HostingPlan
    {
        if ($user instanceof Customer && ($paid = PlanLimits::hostingPlan($user))) {
            return $paid;
        }
        if (config('hosting.unlimited')) {
            return $this->withCredits($user, HostingPlan::free());
        }
        $plan = $this->accounts->trialPlan();
        $overrides = array_intersect_key((array) ($plan?->features ?? []), array_flip(HostingPlan::LIMITS));
        if ($plan?->trial_days) {
            $overrides['days'] = (int) $plan->trial_days;
        }

        return $this->withCredits($user, HostingPlan::trial($overrides));
    }

    private function withCredits(Authenticatable $user, HostingPlan $plan): HostingPlan
    {
        return $user instanceof Customer ? new HostingPlan($plan->code, $plan->kind, $plan->days, PlanLimits::withCredits($user, $plan->limits)) : $plan;
    }

    public function owner(string $accountId): ?SiteOwner
    {
        $customer = self::customer($accountId);

        // Jamais l'empreinte du mot de passe du client : un autre administrateur de son site pourrait la lire
        // (sauvegarde) et chercher le mot de passe de son compte. Il entre dans son site en un clic depuis son espace.
        return $customer ? new SiteOwner($accountId, $customer->name, $customer->email, null, $customer->locale, $customer->country) : null;
    }

    /**
     * Site hébergé = site connecté au compte de son client : une licence à son adresse (l'ancienne
     * est révoquée), et l'IA passe par le relais de la plateforme sur les crédits du client.
     */
    public function aiLicense(Site $site): ?string
    {
        $customer = self::customer($site->account_id);
        if (! config('geniuspress.platform.enabled') || ! $customer) {
            return null;
        }
        $keys = app(LicenseKeys::class);
        $this->releaseAiLicense($site);

        return $keys->issue($customer, $site->name ?: $site->slug, $site->url())['key'];
    }

    public function releaseAiLicense(Site $site): void
    {
        $customer = self::customer($site->account_id);
        if (! $customer || ! $site->slug) {
            return;
        }
        $keys = app(LicenseKeys::class);
        $customer->licenses()->where('status', 'active')->where('site_url', $site->url())->get()->each(fn ($license) => $keys->revoke($license));
    }

    public function upgradeUrl(Site $site): ?string
    {
        return route('platform.customer.plans');
    }

    /** Client d'un identifiant de compte « customer:{id} ». */
    public static function customer(?string $accountId): ?Customer
    {
        if (! is_string($accountId) || ! str_starts_with($accountId, self::PREFIX)) {
            return null;
        }

        return Customer::query()->find((int) substr($accountId, strlen(self::PREFIX)));
    }

    /**
     * Clients de plusieurs comptes d'hébergement d'un coup (listes de la console).
     *
     * @param  list<?string>  $accountIds
     * @return \Illuminate\Support\Collection<string, Customer> par identifiant de compte
     */
    public static function customers(array $accountIds): \Illuminate\Support\Collection
    {
        $ids = collect($accountIds)->filter(fn ($a) => is_string($a) && str_starts_with($a, self::PREFIX))
            ->map(fn ($a) => (int) substr($a, strlen(self::PREFIX)))->unique()->values();

        return $ids->isEmpty() ? collect() : Customer::query()->whereKey($ids)->get()->keyBy(fn (Customer $c) => self::PREFIX.$c->id);
    }
}
