<?php

namespace App\Commerce;

use App\Commerce\Models\Location;
use App\Commerce\Models\Unit;
use App\Hosting\CurrentSite;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

/**
 * Boutique et gestion commerciale (docs/developpeurs/commerce.md) : activation, réglages,
 * rôles boutique et droits. Un administrateur du site a tous les droits ; les autres ont
 * ceux de leur rôle boutique (users.shop_role).
 */
final class Commerce
{
    public const MANAGER = 'manager';
    public const CASHIER = 'cashier';
    public const STOCK = 'stock';
    public const ACCOUNTANT = 'accountant';
    public const ROLES = [self::MANAGER, self::CASHIER, self::STOCK, self::ACCOUNTANT];

    /** Droit → rôles boutique qui l'ont. */
    public const ABILITIES = [
        'shop.manage' => [self::MANAGER],
        'shop.catalog' => [self::MANAGER, self::STOCK],
        'shop.stock' => [self::MANAGER, self::STOCK],
        'shop.purchases' => [self::MANAGER, self::STOCK, self::ACCOUNTANT],
        'shop.suppliers' => [self::MANAGER, self::STOCK, self::ACCOUNTANT],
        'shop.pos' => [self::MANAGER, self::CASHIER],
        'shop.sales' => [self::MANAGER, self::CASHIER, self::ACCOUNTANT],
        'shop.finance' => [self::MANAGER, self::ACCOUNTANT],
        'shop.reports' => [self::MANAGER, self::ACCOUNTANT],
        'shop.refunds' => [self::MANAGER, self::ACCOUNTANT], // avoirs, annulations, remboursements
    ];

    /** Devises proposées (code ISO → décimales affichées). */
    public const CURRENCIES = ['USD' => 2, 'EUR' => 2, 'CDF' => 0, 'XOF' => 0, 'XAF' => 0, 'GNF' => 0, 'RWF' => 0, 'BIF' => 0, 'KES' => 2, 'UGX' => 0, 'TZS' => 0, 'NGN' => 2, 'GHS' => 2, 'MAD' => 2, 'TND' => 3, 'DZD' => 2, 'CAD' => 2, 'CHF' => 2, 'GBP' => 2, 'ZAR' => 2];

    /** La boutique peut-elle être utilisée sur ce site ? (site hébergé : selon son offre) */
    public static function available(): bool
    {
        $site = app(CurrentSite::class);
        if (! $site->isHosted()) {
            return true;
        }
        $limit = $site->limit('commerce');

        return $limit === null || $limit > 0;
    }

    public static function enabled(): bool
    {
        return self::available() && (bool) Setting::read('commerce_enabled', false);
    }

    /** Active la boutique : un magasin et les unités de base sont créés la première fois. */
    public static function enable(): void
    {
        Setting::write(['commerce_enabled' => true]);
        if (! Location::query()->exists()) {
            Location::create(['name' => __('Magasin principal'), 'type' => Location::STORE]);
        }
        if (! Unit::query()->exists()) {
            foreach (Unit::defaults() as $unit) {
                Unit::create($unit);
            }
        }
    }

    public static function currency(): string
    {
        $code = (string) Setting::read('shop_currency', 'USD');

        return array_key_exists($code, self::CURRENCIES) ? $code : 'USD';
    }

    /** Prix de vente affichés taxes comprises (sinon hors taxe, la taxe s'ajoute). */
    public static function pricesIncludeTax(): bool
    {
        return (bool) Setting::read('shop_prices_include_tax', true);
    }

    /** Vendre un produit dont le stock du magasin est insuffisant (stock négatif). */
    public static function allowNegativeStock(): bool
    {
        return (bool) Setting::read('shop_negative_stock', false);
    }

    /** Remise maximale (%) sans droit de gérant. */
    public static function maxDiscount(): float
    {
        return max(0, min(100, (float) Setting::read('shop_max_discount', 10)));
    }

    /** Délai de paiement par défaut d'une facture, en jours. */
    public static function dueDays(): int
    {
        return max(0, min(365, (int) Setting::read('shop_due_days', 30)));
    }

    /** Identité commerciale imprimée sur les tickets, factures et relevés. */
    public static function identity(): array
    {
        return [
            'name' => (string) (Setting::read('shop_name') ?: Setting::read('site_name', config('app.name'))),
            'address' => Setting::read('shop_address'), 'phone' => Setting::read('shop_phone'),
            'tax_id' => Setting::read('shop_tax_id'), 'footer' => Setting::read('shop_footer'),
        ];
    }

    /** Taux de taxe nommés : [['name' => 'TVA 16 %', 'rate' => 16.0], …]. */
    public static function taxes(): array
    {
        return array_values(array_filter((array) Setting::read('shop_taxes', []), fn ($t) => is_array($t) && isset($t['name'], $t['rate'])));
    }

    public static function roleLabels(): array
    {
        return [
            self::MANAGER => __('Gérant'), self::CASHIER => __('Caissier'),
            self::STOCK => __('Magasinier'), self::ACCOUNTANT => __('Comptable'),
        ];
    }

    public static function roleHelp(): array
    {
        return [
            self::MANAGER => __('Toute la boutique : catalogue, stock, achats, caisse, finances, rapports et réglages.'),
            self::CASHIER => __('La caisse de son magasin, ses ventes et les clients.'),
            self::STOCK => __('Produits, stock, transferts, inventaires et réceptions d’achats.'),
            self::ACCOUNTANT => __('Factures, achats, fournisseurs, finances et rapports.'),
        ];
    }

    public static function can(User $user, string $ability): bool
    {
        if (! self::enabled()) {
            return false;
        }

        return $user->isAdmin() || in_array($user->shop_role, self::ABILITIES[$ability] ?? [], true);
    }

    /** L'utilisateur a-t-il accès à au moins une partie de la boutique ? */
    public static function canAccess(User $user): bool
    {
        return self::enabled() && ($user->isAdmin() || in_array($user->shop_role, self::ROLES, true));
    }

    /** Magasin imposé à l'utilisateur (null : tous). */
    public static function locationOf(User $user): ?int
    {
        return $user->isAdmin() || $user->shop_role === self::MANAGER ? null : $user->shop_location_id;
    }

    public static function registerGates(): void
    {
        foreach (array_keys(self::ABILITIES) as $ability) {
            Gate::define($ability, fn (User $user) => self::can($user, $ability));
        }
        Gate::define('shop', fn (User $user) => self::canAccess($user));
    }
}
