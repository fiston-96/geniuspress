<?php

namespace App\Platform\Website;

use App\Builder\Icons;
use App\Builder\RenderContext;
use App\Builder\Widgets\Widget;
use App\Platform\Availability;
use App\Platform\Labels;
use App\Platform\Models\Plan;
use App\Platform\Models\TldPrice;
use App\Platform\Money;
use App\Platform\PlanLimits;

/**
 * Offres de la plateforme, lues en direct (vitrine geniuspress.site) : les offres en vente
 * des types choisis, avec leur prix réglé dans la console, et les prix des noms de domaine.
 * Déclaré seulement quand la plateforme est activée (PlatformServiceProvider).
 */
class OffersWidget extends Widget
{
    public const TYPE = 'platform-offers';

    public function type(): string
    {
        return self::TYPE;
    }

    public function label(): string
    {
        return __('Offres de la plateforme');
    }

    public function rules(): array
    {
        return [
            // Types d'offres affichés, séparés par des virgules (hosting, web_hosting, mail, storage, ai_credits, option).
            'kinds' => 'string:120',
            // « offers » : offres rangées par catégorie ; « domains » : recherche de domaine et prix par extension.
            'part' => 'enum:offers,domains',
            'show_domains' => 'bool',
            'button_text' => 'string:60',
            'empty_text' => 'string:200',
        ];
    }

    public function translatable(): array
    {
        return ['button_text', 'empty_text'];
    }

    public function render(array $s, string $id, RenderContext $ctx): string
    {
        // Textes, prix et noms des offres dans la langue de la page (pas celle de l'interface).
        $previous = app()->getLocale();
        app()->setLocale($ctx->site?->locale ?? $previous);
        // Mise en page des catégories, déclarée par le widget (pas de feuille de style à recompiler).
        $ctx->rule($id, ['display' => 'flex', 'flex-direction' => 'column', 'gap' => '56px'], false, ' .gp-offers-groups');
        $ctx->rule($id, ['margin' => '0', 'font-size' => '1.6rem'], false, ' .gp-offers-group__title');
        $ctx->rule($id, ['margin' => '6px 0 22px', 'max-width' => '720px', 'color' => 'var(--gp-color-doux, #57534e)'], false, ' .gp-offers-group__intro');
        // Recherche de nom de domaine : champ et bouton sur une ligne (empilés sur mobile), résultats en liste.
        $ctx->rule($id, ['display' => 'flex', 'flex-wrap' => 'wrap', 'gap' => '10px', 'max-width' => '720px', 'margin' => '0 0 14px'], false, ' .gp-domain-search');
        $ctx->rule($id, ['flex' => '1 1 260px', 'min-width' => '0', 'padding' => '12px 16px', 'font-size' => '1rem', 'border' => '1px solid var(--gp-line, rgba(15, 23, 42, .18))', 'border-radius' => '12px', 'background' => '#fff', 'color' => 'inherit'], false, ' .gp-domain-search__input');
        $ctx->rule($id, ['list-style' => 'none', 'margin' => '0 0 26px', 'padding' => '0', 'max-width' => '720px', 'border' => '1px solid var(--gp-line, rgba(15, 23, 42, .1))', 'border-radius' => '14px', 'overflow' => 'hidden', 'background' => '#fff'], false, ' .gp-domain-search__results');
        $ctx->rule($id, ['display' => 'flex', 'flex-wrap' => 'wrap', 'align-items' => 'center', 'justify-content' => 'space-between', 'gap' => '8px 16px', 'padding' => '12px 16px', 'border-top' => '1px solid var(--gp-line, rgba(15, 23, 42, .08))'], false, ' .gp-domain-search__results li');
        $ctx->rule($id, ['border-top' => '0'], false, ' .gp-domain-search__results li:first-child');
        $ctx->rule($id, ['font-weight' => '600', 'overflow-wrap' => 'anywhere'], false, ' .gp-domain-search__name');
        $ctx->rule($id, ['display' => 'flex', 'align-items' => 'center', 'gap' => '12px', 'margin-left' => 'auto'], false, ' .gp-domain-search__side');
        $ctx->rule($id, ['color' => 'var(--gp-color-doux, #57534e)'], false, ' .gp-domain-search__taken');
        $ctx->rule($id, ['margin' => '0 0 26px', 'color' => '#b91c1c'], false, ' .gp-domain-search__error');
        // Dans le bandeau de recherche de domaine : champ et résultats sur toute la largeur.
        $ctx->rule($id, ['max-width' => 'none', 'margin' => '0'], false, ' .gp-domainfinder .gp-domain-search');
        $ctx->rule($id, ['max-width' => 'none', 'margin' => '14px 0 0'], false, ' .gp-domainfinder .gp-domain-search__results');
        $ctx->rule($id, ['margin' => '14px 0 0'], false, ' .gp-domainfinder .gp-domain-search__error');
        try {
            return ($s['part'] ?? 'offers') === 'domains' ? $this->domainFinder() : $this->offers($s);
        } finally {
            app()->setLocale($previous);
        }
    }

    private function offers(array $s): string
    {
        $kinds = array_values(array_intersect(array_map('trim', explode(',', (string) ($s['kinds'] ?? 'web_hosting,mail,storage'))), Plan::KINDS));
        $plans = $kinds ? Plan::query()->active()->whereIn('kind', $kinds)->orderByRaw($this->kindOrder($kinds))->orderBy('sort')->orderBy('price')->get() : collect();
        $plans = app(Availability::class)->sellable($plans);
        $button = (string) ($s['button_text'] ?? __('Commander'));

        // Une catégorie par type d'offre, dans l'ordre demandé ; les domaines après le site GeniusPress.
        $groups = [];
        foreach ($kinds as $kind) {
            $group = $plans->where('kind', $kind)->values();
            // Trois offres ou plus : celle du milieu est mise en avant (bandeau foncé).
            $featured = $group->count() >= 3 ? intdiv($group->count() - 1, 2) : -1;
            $cards = $group->map(fn (Plan $plan, int $i) => $this->planCard($plan, $button, $i === $featured))->all();
            // Site GeniusPress gratuit (sites sans limite) : en tête de sa catégorie.
            if ($kind === 'hosting' && config('hosting.enabled') && config('hosting.unlimited')) {
                array_unshift($cards, $this->freeCard());
            }
            if ($cards) {
                $groups[$kind] = $cards;
            }
            if ($kind === 'hosting' && ! empty($s['show_domains']) && ($domains = $this->domainsCard($button)) !== null) {
                $groups['domains'] = [$domains];
            }
        }
        if (! isset($groups['domains']) && ! empty($s['show_domains']) && ($domains = $this->domainsCard($button)) !== null) {
            $groups = ['domains' => [$domains]] + $groups;
        }
        if (! $groups) {
            return '<p class="gp-offers__empty">'.e((string) ($s['empty_text'] ?? __('Les offres arrivent très bientôt.'))).'</p>';
        }
        if (count($groups) === 1) {
            return (isset($groups['domains']) ? $this->searchForm() : '').'<div class="gp-offers" id="offres-'.e((string) key($groups)).'">'.implode('', reset($groups)).'</div>';
        }

        $html = '<div class="gp-offers-groups">';
        foreach ($groups as $kind => $cards) {
            [$title, $intro] = $this->groupText($kind);
            $html .= '<section class="gp-offers-group" id="offres-'.e($kind).'"><h3 class="gp-offers-group__title">'.e($title).'</h3>'
                .'<p class="gp-offers-group__intro">'.e($intro).'</p>'.($kind === 'domains' ? $this->searchForm() : '').'<div class="gp-offers">'.implode('', $cards).'</div></section>';
        }

        return $html.'</div>';
    }

    /** @return array{0: string, 1: string} titre et introduction d'une catégorie */
    private function groupText(string $kind): array
    {
        return match ($kind) {
            'hosting' => [__('Votre site GeniusPress'), __('Créez votre site avec l’éditeur visuel, les modèles et l’assistant IA, publié sur votre adresse .geniuspress.site.')],
            'domains' => [__('Noms de domaine'), __('Votre propre adresse sur internet, enregistrée à votre nom et branchée sur votre site en un clic.')],
            'web_hosting' => [__('Hébergement web'), __('Un hébergement complet sur votre nom de domaine, avec vos adresses e-mail, pour WordPress ou tout autre logiciel.')],
            'mail' => [__('Mail pro'), __('Des adresses professionnelles à votre nom de domaine, sur ordinateur et téléphone. Prix par boîte.')],
            'storage' => [__('Stockage en ligne'), __('Un espace partagé et sécurisé pour les documents, photos et sauvegardes de votre équipe.')],
            default => [Labels::kind($kind), ''],
        };
    }

    /** Site GeniusPress gratuit sur un sous-domaine de la plateforme. */
    private function freeCard(): string
    {
        $domain = (string) config('hosting.domain');

        return $this->card(__('Gratuit'), __('Site GeniusPress'), '<span class="gp-price__value">'.e(__('Gratuit')).'</span>', __('sans carte bancaire'),
            __('Tout pour créer et publier votre site, sans rien installer.'), [
                __('Adresse votre-site.:domain', ['domain' => $domain]),
                __('Éditeur visuel par glisser-déposer'),
                __('Modèles prêts par secteur d’activité'),
                __('Assistant IA pour rédiger vos pages'),
                __('Site en plusieurs langues'),
                __('Certificat HTTPS inclus'),
            ], __('Créer mon site'), '/compte/inscription');
    }

    private function planCard(Plan $plan, string $button, bool $featured = false): string
    {
        $features = $plan->featureList();
        // Limites réelles de l'offre de site, toujours affichées : pages, articles, médias.
        if ($plan->kind === 'hosting') {
            array_unshift($features, ucfirst(PlanLimits::content($plan)));
        }
        if ($plan->trial_days > 0) {
            array_unshift($features, __(':days jours d’essai gratuit', ['days' => $plan->trial_days]));
        }
        if ($plan->ai_credits > 0) {
            array_unshift($features, __(':amount de crédits IA', ['amount' => Money::micros($plan->ai_credits)]));
        }

        // Offre annuelle (hors prix par boîte) : l'équivalent mensuel aide à comparer.
        $note = $plan->period === 'year' && ! $plan->perUnit() && $plan->price > 0
            ? __('soit :amount par mois', ['amount' => Money::short((int) round($plan->price / 12), $plan->currency)]) : null;

        // Ventes en pause : une offre avec essai mène à l'essai gratuit, pas à un paiement impossible.
        $trial = $plan->kind === 'hosting' && $plan->trial_days > 0 && Availability::enforced() && ! Availability::salesOpen();

        return $this->card(Labels::kind($plan->kind), $plan->label(), $this->amount($plan->price, $plan->currency), $plan->periodLabel(),
            $plan->summary(), $features, $trial ? __('Essayer gratuitement') : $button, $trial ? '/compte/inscription' : '/compte/offres#'.$plan->kind, null, $note, true, $featured);
    }

    private function domainsCard(string $button): ?string
    {
        $tlds = TldPrice::query()->where('active', true)->orderBy('register_price')->limit(8)->get();
        if ($tlds->isEmpty() || ! Availability::domains()) {
            return null;
        }
        $cheapest = $tlds->first();
        $lines = $tlds->sortBy('tld')->map(fn (TldPrice $tld) => '.'.$tld->tld.' · '.__(':price par an', ['price' => Money::short($tld->register_price, $tld->currency)]))->values()->all();

        return $this->card(__('Nom de domaine'), __('Votre adresse sur internet'), $this->amount($cheapest->register_price, $cheapest->currency), __('par an'),
            __('Enregistré à votre nom, branché sur votre site en un clic.'), $lines, $button, '/compte/domaines', __('dès'), null, true);
    }

    /**
     * Bandeau « Trouvez votre nom de domaine » : recherche de disponibilité puis prix de chaque
     * extension. Rien n'est affiché tant qu'aucune extension n'a de prix (vente non ouverte).
     */
    private function domainFinder(): string
    {
        $tlds = TldPrice::query()->where('active', true)->orderBy('register_price')->limit(9)->get();
        if ($tlds->isEmpty() || ! Availability::domains()) {
            return '';
        }
        $prices = $tlds->map(fn (TldPrice $tld) => '<li><span class="gp-domainfinder__tld">.'.e($tld->tld).'</span>'
            .'<span class="gp-domainfinder__price">'.e(Money::short($tld->register_price, $tld->currency)).'</span></li>')->implode('');

        return '<div class="gp-domainfinder" id="domaine">'
            .'<p class="gp-domainfinder__title">'.e(__('Trouvez votre nom de domaine.')).'</p>'
            .$this->searchForm()
            .'<p class="gp-domainfinder__label">'.e(__('Prix des domaines, par an')).'</p>'
            .'<ul class="gp-domainfinder__prices">'.$prices.'</ul>'
            .'</div>';
    }

    /**
     * Recherche de disponibilité (site.js, [data-gp-domain-search]) : résultats sans quitter la page,
     * puis achat dans l'espace client. Sans JavaScript, le formulaire mène à l'espace client.
     */
    private function searchForm(): string
    {
        $texts = [
            'data-gp-domain-search' => route('platform.domains.search'),
            'data-buy' => __('Acheter'),
            'data-taken' => __('Déjà pris'),
            'data-per-year' => __(':price par an'),
            'data-loading' => __('Vérification…'),
            'data-error' => __('La vérification est indisponible pour le moment. Réessayez dans quelques minutes.'),
        ];
        $attributes = implode(' ', array_map(fn ($key, $value) => $key.'="'.e($value).'"', array_keys($texts), $texts));

        return '<form class="gp-domain-search" method="get" action="'.e(route('platform.customer.domains')).'" role="search" '.$attributes.'>'
            .'<input class="gp-domain-search__input" name="q" required maxlength="120" autocomplete="off" spellcheck="false" placeholder="monassociation.org" aria-label="'.e(__('Nom de domaine')).'">'
            .'<button class="gp-btn gp-btn-md" type="submit">'.e(__('Vérifier la disponibilité')).'</button>'
            .'</form><div class="gp-domain-search__output" aria-live="polite"></div>';
    }

    /** Prix en HTML : symbole, grand nombre, centimes en exposant seulement s'il y en a (« $63 », « $1.30 »). */
    private function amount(int $amount, string $currency): string
    {
        $p = Money::parts($amount, $currency);
        $symbol = '<span class="gp-price__symbol">'.e($p['symbol']).'</span>';
        $number = '<span class="gp-price__value">'.e($p['int']).'</span>'
            .($p['cents'] !== null ? '<span class="gp-price__cents">'.e($p['separator'].$p['cents']).'</span>' : '');

        return $p['before'] ? $symbol.$number : $number.$symbol;
    }

    /**
     * Carte d'offre. $price : HTML déjà échappé (voir amount()). $typeBadge : l'étiquette ne fait que
     * répéter le type d'offre, masquée quand les offres sont rangées sous le titre de leur catégorie.
     *
     * @param  list<string>  $features
     */
    private function card(string $badge, string $title, string $price, string $period, string $summary, array $features, string $button, string $url, ?string $prefix = null, ?string $note = null, bool $typeBadge = false, bool $featured = false): string
    {
        // En-tête en bandeau (nom de l'offre, type), puis prix, description, avantages ligne à ligne et bouton pleine largeur.
        $html = '<div class="gp-price gp-offers__card'.($featured ? ' is-featured' : '').'">';
        $html .= '<div class="gp-offers__head"><h3 class="gp-price__title">'.e($title).'</h3>'
            .'<p class="gp-offers__kind'.($typeBadge ? ' gp-offers__kind--type' : '').'">'.e($badge).'</p>'
            .($featured ? '<span class="gp-offers__flag">'.e(__('Recommandé')).'</span>' : '').'</div>';
        $html .= '<div class="gp-offers__body">';
        $html .= '<div class="gp-offers__pricing">'
            .($prefix ? '<span class="gp-price__from">'.e($prefix).'</span>' : '')
            .'<p class="gp-price__amount">'.$price.'<span class="gp-price__period">'.e($period).'</span></p>'
            .($note ? '<span class="gp-price__note">'.e($note).'</span>' : '')
            .'</div>';
        if ($summary !== '') {
            $html .= '<p class="gp-price__desc">'.e($summary).'</p>';
        }
        if ($features) {
            $html .= '<ul class="gp-price__features">';
            foreach ($features as $feature) {
                $html .= '<li class="is-in">'.Icons::svg('lucide:check').'<span>'.e((string) $feature).'</span></li>';
            }
            $html .= '</ul>';
        }

        return $html.'<a class="gp-btn gp-btn-md gp-price__btn" href="'.e($url).'">'.e($button).Icons::svg('lucide:arrow-right').'</a></div></div>';
    }

    /** Ordre des types tel qu'indiqué dans le réglage « kinds » (valeurs vérifiées contre Plan::KINDS). */
    private function kindOrder(array $kinds): string
    {
        $cases = array_map(fn ($kind, $i) => "WHEN '{$kind}' THEN {$i}", $kinds, array_keys($kinds));

        return 'CASE kind '.implode(' ', $cases).' ELSE 99 END';
    }
}
