<?php

namespace App\Platform\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/** Offre de la plateforme : hébergement, option ou pack de crédits IA. */
#[Fillable(['slug', 'kind', 'name', 'description', 'price', 'currency', 'period', 'trial_days', 'ai_credits', 'features', 'active', 'sort', 'provider', 'provider_ref', 'cost', 'cost_currency', 'needs_domain'])]
class Plan extends Model
{
    protected $table = 'platform_plans';

    public const KINDS = ['hosting', 'option', 'ai_credits', 'web_hosting', 'mail', 'storage'];
    public const PERIODS = ['month', 'year', 'once'];

    /**
     * Offres partenaires : livrées par un fournisseur (API LWS), par le serveur revendeur cPanel
     * (« whm » : compte cPanel créé automatiquement) ou par l'équipe (« manual »).
     */
    public const SUPPLIER_KINDS = ['web_hosting', 'mail', 'storage'];
    public const PROVIDERS = ['lws', 'whm', 'manual'];

    protected function casts(): array
    {
        return [
            'name' => 'array',
            'description' => 'array',
            'features' => 'array',
            'active' => 'boolean',
            'price' => 'integer',
            'ai_credits' => 'integer',
            'trial_days' => 'integer',
            'cost' => 'integer',
            'needs_domain' => 'boolean',
        ];
    }

    public function label(?string $locale = null): string
    {
        $locale ??= app()->getLocale();

        return (string) ($this->name[$locale] ?? $this->name['fr'] ?? $this->slug);
    }

    public function summary(?string $locale = null): string
    {
        $locale ??= app()->getLocale();

        return (string) ($this->description[$locale] ?? $this->description['fr'] ?? '');
    }

    /**
     * Points forts affichés, dans la langue demandée : « features » est soit une liste (ancien
     * format, même texte partout), soit {fr: [...], en: [...]}. Les clés de limites d'hébergement
     * (pages, posts…) éventuellement présentes ne sont jamais des points forts.
     *
     * @return list<string>
     */
    public function featureList(?string $locale = null): array
    {
        $locale ??= app()->getLocale();
        $features = (array) $this->features;
        if (isset($features['fr']) || isset($features['en'])) {
            $list = (array) ($features[$locale] ?? $features['fr'] ?? $features['en'] ?? []);
        } else {
            $list = array_filter($features, fn ($v, $k) => is_int($k), ARRAY_FILTER_USE_BOTH);
        }

        return array_values(array_filter(array_map(fn ($v) => is_string($v) ? trim($v) : '', $list), fn ($v) => $v !== ''));
    }

    /** Prix à l'unité (mail pro : par boîte) : le client choisit la quantité. */
    public function perUnit(): bool
    {
        return $this->kind === 'mail';
    }

    /** « par an », « par mois », « par boîte, par mois »… */
    public function periodLabel(): string
    {
        return $this->perUnit() && $this->period === 'month' ? __('par boîte, par mois')
            : ($this->perUnit() && $this->period === 'year' ? __('par boîte, par an') : \App\Platform\Labels::period($this->period));
    }

    /** Fin de la période commencée à $from. null pour un achat unique. */
    public function periodEnd(\DateTimeInterface $from): ?\Illuminate\Support\Carbon
    {
        $from = \Illuminate\Support\Carbon::instance($from);

        return match ($this->period) {
            'month' => $from->copy()->addMonthNoOverflow(),
            'year' => $from->copy()->addYearNoOverflow(),
            default => null,
        };
    }

    /** Début de la période qui finit à $end (remboursement). */
    public function periodStart(\DateTimeInterface $end): \Illuminate\Support\Carbon
    {
        $end = \Illuminate\Support\Carbon::instance($end);

        return match ($this->period) {
            'month' => $end->copy()->subMonthNoOverflow(),
            'year' => $end->copy()->subYearNoOverflow(),
            default => $end->copy(),
        };
    }

    public function subscriptions(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Subscription::class);
    }

    /** Offre livrée par un fournisseur ou par l'équipe (et non par GeniusPress lui-même). */
    public function isSupplied(): bool
    {
        return in_array($this->kind, self::SUPPLIER_KINDS, true) && $this->provider !== null;
    }

    public function scopeActive($query)
    {
        return $query->where('active', true);
    }
}
