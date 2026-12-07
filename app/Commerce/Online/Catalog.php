<?php

namespace App\Commerce\Online;

use App\Commerce\Commerce;
use App\Commerce\Models\Category;
use App\Commerce\Models\Order;
use App\Commerce\Models\OrderLine;
use App\Commerce\Models\Product;
use App\Commerce\Money;
use App\Commerce\Pricing;
use App\Models\Media;
use App\Site\Permalinks;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Catalogue de la boutique en ligne : produits visibles (actifs, « en ligne », hors variantes,
 * qui s'affichent dans la fiche de leur modèle), prix, images, disponibilité.
 * Disponible = stock du magasin moins les quantités réservées par les commandes ouvertes.
 */
final class Catalog
{
    /** Produits affichés dans les listes (les variantes sont regroupées sous leur modèle). */
    public static function query(): Builder
    {
        return Product::query()->active()->where('online', true)->whereNull('parent_id')
            ->with(['media', 'unit', 'variants' => fn ($q) => $q->active()->where('online', true)]);
    }

    /** Catégories qui ont au moins un produit en ligne. */
    public static function categories(): Collection
    {
        return Category::query()->whereHas('products', fn ($q) => $q->active()->where('online', true)->whereNull('parent_id'))
            ->orderBy('position')->orderBy('name')->get();
    }

    /** Produit (ou variante) vendable en ligne, par identifiant. */
    public static function sellable(int $id): ?Product
    {
        $product = Product::query()->active()->where('online', true)->with(['parent', 'media'])->find($id);
        if (! $product || $product->isModel()) {
            return null;
        }
        if ($product->parent_id && (! $product->parent || ! $product->parent->is_active || ! $product->parent->online)) {
            return null;
        }

        return $product;
    }

    /** Quantités réservées par les commandes ouvertes, par produit, pour un magasin. */
    public static function reserved(array $productIds, int $locationId): array
    {
        if (! $productIds) {
            return [];
        }

        return OrderLine::query()->whereIn('product_id', $productIds)
            ->whereHas('order', fn ($q) => $q->reserving()->where('location_id', $locationId))
            ->selectRaw('product_id, SUM(quantity) as total')->groupBy('product_id')->pluck('total', 'product_id')
            ->map(fn ($v) => (float) $v)->all();
    }

    /**
     * Quantité qu'on peut encore commander (null = illimitée : service ou stock négatif permis).
     * $ignoreOrder : commande dont les réservations ne comptent pas (elle est en train d'être facturée).
     */
    public static function available(Product $product, ?int $locationId = null, ?Order $ignoreOrder = null): ?float
    {
        if (! $product->track_stock || Commerce::allowNegativeStock()) {
            return null;
        }
        $locationId ??= Storefront::locationId();
        if (! $locationId) {
            return 0.0;
        }
        $stock = (float) \App\Commerce\Models\Stock::query()->where(['product_id' => $product->id, 'location_id' => $locationId])->value('quantity');
        $reserved = self::reserved([$product->id], $locationId)[$product->id] ?? 0.0;
        if ($ignoreOrder) {
            $reserved -= (float) $ignoreOrder->lines->where('product_id', $product->id)->sum('quantity');
        }

        return max(0.0, round($stock - $reserved, 3));
    }

    /** En stock (pour un modèle : au moins une de ses variantes). */
    public static function inStock(Product $product): bool
    {
        if ($product->isModel()) {
            return $product->variants->contains(fn (Product $v) => self::inStock($v));
        }
        $available = self::available($product);

        return $available === null || $available > 0.0005;
    }

    /** Prix affiché (catalogue, unité de base) ; pour un modèle, le plus bas de ses variantes. */
    public static function price(Product $product): float
    {
        if ($product->isModel()) {
            $prices = $product->variants->map(fn (Product $v) => Pricing::catalog($v, null));

            return (float) ($prices->min() ?? 0);
        }

        return Pricing::catalog($product, null);
    }

    /** Le prix varie selon la variante (« À partir de »). */
    public static function priceVaries(Product $product): bool
    {
        return $product->isModel() && $product->variants->map(fn (Product $v) => Pricing::catalog($v, null))->unique()->count() > 1;
    }

    /**
     * Prix barré à côté de $price, ou null. Celui du modèle vaut pour ses variantes tant
     * qu'elles ont toutes le même prix ; sinon chaque variante donne le sien.
     */
    public static function compare(Product $product, float $price, ?Product $variant = null): ?float
    {
        $compare = (float) ($variant?->compare_price ?: (self::priceVaries($product) ? 0 : $product->compare_price));

        return $compare > $price + 0.004 ? $compare : null;
    }

    /** Image principale (celle du modèle pour une variante sans image). */
    public static function image(Product $product): ?string
    {
        return $product->media?->url ?? ($product->parent_id ? $product->parent?->media?->url : null);
    }

    /** Images de la fiche : principale puis galerie. */
    public static function images(Product $product): array
    {
        $ids = array_values(array_filter(array_map('intval', (array) $product->gallery)));
        $gallery = $ids ? Media::on($product->getConnectionName())->whereIn('id', $ids)->get()->sortBy(fn ($m) => array_search($m->id, $ids))->pluck('url')->all() : [];

        return array_values(array_unique(array_filter(array_merge([self::image($product)], $gallery))));
    }

    /** Données d'une carte produit (widgets, catalogue). */
    public static function card(Product $product): array
    {
        $price = self::price($product);
        $compare = self::compare($product, $price);

        return [
            'id' => $product->id,
            'name' => $product->name,
            'url' => Permalinks::product($product),
            'image' => self::image($product),
            'price' => Money::format($price),
            'price_value' => $price,
            'from' => self::priceVaries($product),
            'compare' => $compare ? Money::format($compare) : null,
            'in_stock' => self::inStock($product),
            'has_variants' => $product->isModel(),
            'featured' => (bool) $product->featured,
            'category' => $product->category?->name,
            'excerpt' => \Illuminate\Support\Str::limit(trim(strip_tags((string) $product->description)), 140),
        ];
    }

    /**
     * Liste filtrée et triée pour la page boutique et la grille de produits.
     * $sort : recent | price_asc | price_desc | name.
     */
    public static function listing(?Category $category = null, ?string $search = null, string $sort = 'recent'): Builder
    {
        $query = self::query()->with('category');
        if ($category) {
            $ids = Category::query()->where('parent_id', $category->id)->pluck('id')->push($category->id)->all();
            $query->whereIn('category_id', $ids);
        }
        $search = trim((string) $search);
        if ($search !== '') {
            $like = '%'.str_replace(['%', '_'], ['\%', '\_'], mb_substr($search, 0, 80)).'%';
            $query->where(fn ($q) => $q->where('name', 'like', $like)->orWhere('description', 'like', $like)->orWhere('sku', $search));
        }

        return match ($sort) {
            'price_asc' => $query->orderBy('sale_price')->orderBy('id'),
            'price_desc' => $query->orderByDesc('sale_price')->orderByDesc('id'),
            'name' => $query->orderBy('name'),
            default => $query->orderByDesc('featured')->orderByDesc('id'),
        };
    }
}
