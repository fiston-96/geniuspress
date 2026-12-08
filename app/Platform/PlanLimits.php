<?php

namespace App\Platform;

use App\Hosting\Plan as HostingPlan;
use App\Hosting\Site;
use App\Hosting\SiteProvisioner;
use App\Platform\Models\Customer;
use App\Platform\Models\Plan;
use App\Platform\Models\Subscription;
use Throwable;

/**
 * Limites des offres d'hébergement, réglées dans la console : nombre de sites, pages, articles,
 * médias (Mo), demandes IA, domaine personnalisé. Rangées dans « features » de l'offre (clés
 * à côté des points forts fr/en) ; une limite absente = illimitée.
 *
 * Un client abonné (période payée en cours) a les limites de ses offres d'hébergement :
 * nombres additionnés pour les sites, la plus large pour le reste. Elles sont appliquées à
 * ses sites hébergés à chaque paiement (sync) et à chaque nouveau site.
 */
final class PlanLimits
{
    public const NUMERIC = ['sites', 'pages', 'posts', 'media_mb', 'ai_requests'];

    public const FLAGS = ['custom_domain', 'commerce'];

    /** Jours de grâce après l'échéance avant que le site passe en lecture seule. */
    public const GRACE_DAYS = 3;

    public static function labels(): array
    {
        return [
            'sites' => __('Sites'),
            'pages' => __('Pages par site'),
            'posts' => __('Articles par site'),
            'media_mb' => __('Médias par site (Mo)'),
            'ai_requests' => __('Demandes IA par site'),
            'custom_domain' => __('Domaine personnalisé'),
            'commerce' => __('Boutique et gestion commerciale'),
        ];
    }

    /** @return array{sites: ?int, pages: ?int, posts: ?int, media_mb: ?int, ai_requests: ?int, custom_domain: bool, commerce: bool} */
    public static function of(Plan $plan): array
    {
        $f = (array) $plan->features;
        $out = [];
        foreach (self::NUMERIC as $key) {
            $out[$key] = isset($f[$key]) && is_numeric($f[$key]) ? max(0, (int) $f[$key]) : null;
        }
        $out['custom_domain'] = ! array_key_exists('custom_domain', $f) || (bool) $f['custom_domain'];
        // Boutique : seulement dans les offres qui la comprennent.
        $out['commerce'] = (bool) ($f['commerce'] ?? false);

        return $out;
    }

    /** Valeurs du formulaire de la console (« » = illimité), prêtes à ranger dans « features ». */
    public static function fromInput(array $input): array
    {
        $out = [];
        foreach (self::NUMERIC as $key) {
            $value = trim((string) ($input[$key] ?? ''));
            if ($value !== '' && ctype_digit($value)) {
                // Une offre d'hébergement comprend au moins un site.
                $out[$key] = min(1_000_000, $key === 'sites' ? max(1, (int) $value) : (int) $value);
            }
        }
        $out['custom_domain'] = ! empty($input['custom_domain']);
        $out['commerce'] = ! empty($input['commerce']);

        return $out;
    }

    /** Contenu permis dans chaque site : « 15 pages · 50 articles · 500 Mo de médias ». */
    public static function content(Plan $plan): string
    {
        $l = self::of($plan);
        $count = fn (int $v, string $key) => trans_choice($key, $v, ['count' => number_format($v, 0, ',', ' ')]);

        return implode(' · ', [
            $l['pages'] === null ? __('pages illimitées') : $count($l['pages'], ':count page|:count pages'),
            $l['posts'] === null ? __('articles illimités') : $count($l['posts'], ':count article|:count articles'),
            $l['media_mb'] === null ? __('médias illimités') : __(':count Mo de médias', ['count' => number_format($l['media_mb'], 0, ',', ' ')]),
        ]);
    }

    /** Résumé lisible : « 3 sites · 200 pages · 1 000 Mo · domaine personnalisé ». */
    public static function summary(Plan $plan): string
    {
        $l = self::of($plan);
        $count = fn (int $v, string $key) => trans_choice($key, $v, ['count' => number_format($v, 0, ',', ' ')]);

        return implode(' · ', array_filter([
            $l['sites'] === null ? __('sites illimités') : $count($l['sites'], ':count site|:count sites'),
            self::content($plan),
            $l['ai_requests'] === null ? null : __(':count demandes IA', ['count' => number_format($l['ai_requests'], 0, ',', ' ')]),
            $l['custom_domain'] ? __('domaine personnalisé') : null,
            $l['commerce'] ? __('boutique') : null,
        ]));
    }

    /** Abonnements d'hébergement payés et en cours du client (pas les essais). */
    public static function paidSubscriptions(Customer $customer)
    {
        return $customer->subscriptions()->with('plan')
            ->whereHas('plan', fn ($q) => $q->where('kind', 'hosting'))
            ->whereIn('status', ['active', 'canceled'])->get()
            ->filter(fn (Subscription $s) => $s->isActive())->values();
    }

    /** Limites du client abonné, ou null s'il n'a pas d'offre d'hébergement payée en cours. */
    public static function forCustomer(Customer $customer): ?array
    {
        $plans = self::paidSubscriptions($customer)->map(fn (Subscription $s) => self::of($s->plan));
        if ($plans->isEmpty()) {
            return null;
        }
        $out = [];
        foreach (self::NUMERIC as $key) {
            $values = $plans->pluck($key);
            $out[$key] = $values->contains(null) ? null : ($key === 'sites' ? (int) $values->sum() : (int) $values->max());
        }
        $out['custom_domain'] = $plans->contains(fn ($l) => $l['custom_domain']);
        $out['commerce'] = $plans->contains(fn ($l) => $l['commerce']);

        return $out;
    }

    /** Offre appliquée aux sites hébergés du client abonné (durée : jusqu'à l'échéance + grâce), ou null. */
    public static function hostingPlan(Customer $customer): ?HostingPlan
    {
        $subscriptions = self::paidSubscriptions($customer);
        $limits = self::forCustomer($customer);
        if (! $limits) {
            return null;
        }
        $last = $subscriptions->filter->current_period_end->sortByDesc->current_period_end->first();
        $end = $last?->current_period_end;
        $days = $end ? (int) ceil(now()->diffInSeconds($end) / 86400) + self::GRACE_DAYS : null;

        return new HostingPlan('paid:'.$subscriptions->first()->plan->slug, 'paid', $days, self::withCredits($customer, [
            'pages' => $limits['pages'],
            'posts' => $limits['posts'],
            'media_mb' => $limits['media_mb'],
            'ai_requests' => $limits['ai_requests'],
            // Jetons : pas de plafond propre aux offres payantes (l'IA consomme les crédits du compte).
            'ai_tokens' => null,
            'commerce' => $limits['commerce'] ? null : 0,
            'ai_end' => $end?->getTimestamp(),
            'ai_months' => $last ? ($last->plan->period === 'year' ? 12 : 1) : null,
        ]));
    }

    /**
     * Un client qui a acheté un pack de crédits IA n'a plus de quota de demandes : le relais compte
     * chaque appel et s'arrête quand son solde est épuisé.
     */
    public static function withCredits(Customer $customer, array $limits): array
    {
        $bought = $customer->creditTransactions()->where('kind', 'purchase')->exists();

        return $bought ? ['ai_requests' => null, 'ai_tokens' => null] + $limits : $limits;
    }

    /** Pack de crédits IA acheté : quota levé sur les sites que le client a déjà. */
    public static function liftAi(Customer $customer): void
    {
        if (! config('hosting.enabled')) {
            return;
        }
        Site::query()->where('account_id', PlatformHostingAccounts::PREFIX.$customer->id)
            ->whereIn('status', [Site::STATUS_PROVISIONING, ...Site::LIVE])->get()
            ->each(fn (Site $site) => rescue(fn () => app(SiteProvisioner::class)->setLimits($site, self::withCredits($customer, []))));
    }

    /**
     * Applique l'offre du client à ses sites hébergés (les plus anciens d'abord, dans la limite
     * de sites de l'offre) : quotas, date de fin, site réactivé s'il était terminé.
     */
    public static function sync(Customer $customer): int
    {
        if (! config('hosting.enabled') || ! ($plan = self::hostingPlan($customer))) {
            return 0;
        }
        $limit = self::forCustomer($customer)['sites'];
        $sites = Site::query()->where('account_id', PlatformHostingAccounts::PREFIX.$customer->id)
            // Un site suspendu par l'équipe le reste : seuls les sites actifs ou terminés suivent l'offre.
            ->whereIn('status', [Site::STATUS_ACTIVE, Site::STATUS_EXPIRED])->oldest('id')->get();
        $done = 0;
        foreach ($limit === null ? $sites : $sites->take($limit) as $site) {
            try {
                app(SiteProvisioner::class)->convert($site, $plan);
                $done++;
            } catch (Throwable $e) {
                report($e);
            }
        }

        return $done;
    }
}
