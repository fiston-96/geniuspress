<?php

namespace App\Commerce;

use App\Commerce\Models\Customer;
use App\Commerce\Models\Packaging;
use App\Commerce\Models\PriceList;
use App\Commerce\Models\Product;

/**
 * Prix de vente d'une ligne selon le tarif du client (option « price_lists ») : prix fixé pour le
 * produit, son conditionnement ou son modèle (variantes), au plus grand palier de quantité atteint ;
 * sinon la remise du tarif sur le prix du catalogue ; sans tarif, le prix du catalogue.
 * Miroir côté caisse : resources/js/pos/pricing.js.
 */
final class Pricing
{
    /** Tarifs déjà chargés pendant la requête (dans le conteneur : rien ne survit d'une requête à l'autre). */
    private static function cache(): \ArrayObject
    {
        if (! app()->bound('commerce.price_lists')) {
            app()->instance('commerce.price_lists', new \ArrayObject);
        }

        return app('commerce.price_lists');
    }

    public static function flush(): void
    {
        app()->forgetInstance('commerce.price_lists');
    }

    /** Tarif du client (actif), sinon le tarif par défaut ; null sans l'option. */
    public static function listFor(?Customer $customer): ?PriceList
    {
        if (! Commerce::feature('price_lists')) {
            return null;
        }
        $id = $customer?->price_list_id;
        $key = $id ?? 0;
        $cache = self::cache();
        if (! $cache->offsetExists($key)) {
            $cache[$key] = ($id ? PriceList::query()->with('items')->where('is_active', true)->find($id) : null)
                ?? PriceList::query()->with('items')->where('is_active', true)->where('is_default', true)->first();
        }

        return $cache[$key];
    }

    public static function catalog(Product $product, ?Packaging $packaging): float
    {
        return $packaging ? $packaging->price() : (float) $product->sale_price;
    }

    /** $quantity : dans l'unité de la ligne (conditionnement compris). */
    public static function price(Product $product, ?Packaging $packaging, float $quantity, ?PriceList $list): float
    {
        $catalog = self::catalog($product, $packaging);
        if (! $list) {
            return $catalog;
        }
        $item = $list->items
            ->filter(fn ($i) => (int) $i->product_id === $product->id && ($i->packaging_id ? (int) $i->packaging_id === $packaging?->id : ! $packaging))
            ->concat($product->parent_id && ! $packaging ? $list->items->filter(fn ($i) => (int) $i->product_id === (int) $product->parent_id && ! $i->packaging_id) : [])
            ->filter(fn ($i) => (float) $i->min_quantity <= $quantity + 0.0005)
            ->sortByDesc(fn ($i) => [(int) $i->product_id === $product->id ? 1 : 0, (float) $i->min_quantity])
            ->first();
        if ($item) {
            return (float) $item->price;
        }
        if ((float) $list->discount > 0) {
            return Money::round($catalog * (1 - (float) $list->discount / 100));
        }

        return $catalog;
    }

    /** Données d'un tarif pour la caisse (pricing.js). */
    public static function forClient(?PriceList $list): ?array
    {
        return $list ? [
            'id' => $list->id, 'name' => $list->name, 'discount' => (float) $list->discount,
            'items' => $list->items->map(fn ($i) => ['product_id' => (int) $i->product_id, 'packaging_id' => $i->packaging_id ? (int) $i->packaging_id : null, 'min_quantity' => (float) $i->min_quantity, 'price' => (float) $i->price])->values()->all(),
        ] : null;
    }
}
