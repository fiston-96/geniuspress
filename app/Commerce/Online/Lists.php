<?php

namespace App\Commerce\Online;

use App\Commerce\Models\Product;
use App\Templates\DemoShop;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cookie;

/**
 * Favoris et comparaison du visiteur : identifiants de produits gardés dans un cookie chiffré
 * (six mois), sans compte et sans rien écrire en base. Un cookie à part pour chaque démonstration.
 */
final class Lists
{
    public const FAVORITES = 'favorites';

    public const COMPARE = 'compare';

    public const MAX = [self::FAVORITES => 60, self::COMPARE => 4];

    /** Icônes (Lucide « heart » et « arrow-left-right »). */
    public const ICONS = [
        self::FAVORITES => '<path d="M19 14c1.49-1.46 3-3.21 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.76 0-3 .5-4.5 2-1.5-1.5-2.74-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4.05 3 5.5l7 7Z"/>',
        self::COMPARE => '<path d="M8 3 4 7l4 4"/><path d="M4 7h16"/><path d="m16 21 4-4-4-4"/><path d="M20 17H4"/>',
    ];

    private const MINUTES = 60 * 24 * 180;

    public static function enabled(string $list): bool
    {
        return Storefront::open() && Storefront::config()[$list];
    }

    /** @return array<int, int> identifiants, du plus ancien au plus récent */
    public static function ids(string $list): array
    {
        $ids = self::all()[$list] ?? [];

        return is_array($ids) ? array_slice(array_values(array_unique(array_filter(array_map('intval', $ids)))), 0, self::MAX[$list]) : [];
    }

    public static function has(string $list, int $id): bool
    {
        return in_array($id, self::ids($list), true);
    }

    /** Ajoute le produit, ou le retire s'il y est déjà ; renvoie vrai s'il vient d'être ajouté. */
    public static function toggle(string $list, Product $product): bool
    {
        $ids = self::ids($list);
        $added = ! in_array($product->id, $ids, true);
        if ($added && count($ids) >= self::MAX[$list]) {
            throw new CartException($list === self::COMPARE
                ? __('Vous comparez déjà :max produits : retirez-en un pour en ajouter un autre.', ['max' => self::MAX[$list]])
                : __('Votre liste de favoris est pleine.'));
        }
        self::store($list, $added ? [...$ids, $product->id] : array_values(array_diff($ids, [$product->id])));

        return $added;
    }

    /** Retire un produit, même s'il n'est plus en vente. */
    public static function remove(string $list, int $id): void
    {
        self::store($list, array_values(array_diff(self::ids($list), [$id])));
    }

    /** Produits encore en vente, dans l'ordre d'ajout (favoris : les derniers d'abord). */
    public static function products(string $list): Collection
    {
        $ids = self::ids($list);
        $products = $ids ? Catalog::query()->with('category')->whereIn('id', $ids)->get()->sortBy(fn ($p) => array_search($p->id, $ids, true))->values() : collect();

        return $list === self::FAVORITES ? $products->reverse()->values() : $products;
    }

    private static function cookie(): string
    {
        return 'gp_shop_lists'.(DemoShop::active() ? '_'.md5((string) DemoShop::template()) : '');
    }

    private static function all(): array
    {
        // Valeur changée pendant cette requête, sinon celle du navigateur.
        $value = request()->attributes->get(self::cookie()) ?? json_decode((string) request()->cookie(self::cookie()), true);

        return is_array($value) ? $value : [];
    }

    private static function store(string $list, array $ids): void
    {
        $all = [$list => $ids] + self::all();
        request()->attributes->set(self::cookie(), $all);
        Cookie::queue(Cookie::make(self::cookie(), json_encode(array_intersect_key($all, self::MAX)), self::MINUTES, null, null, null, true, false, 'lax'));
    }
}
