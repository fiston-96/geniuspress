<?php

namespace App\Transfer;

use App\Commerce\Commerce;
use App\Commerce\Models\Category;
use App\Commerce\Models\Location;
use App\Commerce\Models\OrderLine;
use App\Commerce\Models\Product;
use App\Commerce\Models\PurchaseLine;
use App\Commerce\Models\SaleLine;
use App\Commerce\Models\StockCountLine;
use App\Commerce\Models\StockMovement;
use App\Commerce\Models\TransferLine;
use App\Commerce\Models\Unit;
use App\Commerce\Online\Storefront;
use App\Commerce\Variants;
use App\Models\Setting;
use App\Templates\DemoShop;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Boutique d'un modèle de site (shop.json de l'archive, construit par TemplateBuilder) : produits
 * de démonstration, catégories et réglages de la vente en ligne. Les produits n'ont qu'une langue :
 * celle du site. Ils ne suivent pas le stock (rien dans le journal), pour se supprimer d'un clic.
 *
 * La boutique d'un marchand n'est jamais touchée : dès qu'il a ses propres produits, rien n'est
 * ajouté et les widgets du modèle montrent les siens.
 */
final class ShopImporter
{
    /** Produits et catégories de démonstration encore en place : {products: [], categories: [], at: horodatage}. */
    public const DEMO = 'shop_demo';

    private const MAX_PRODUCTS = 300;

    /** Réglages de widgets qui portent un numéro de produit ou de catégorie. */
    private const WIDGETS = ['product-grid', 'product-card', 'buy-button'];

    /**
     * @param  array<int, int>  $mediaIds  anciens numéros de médias → nouveaux
     * @param  list<string>|null  $locales  langues importées (null : toutes)
     * @return array{products: array<int, int>, categories: array<int, int>, slugs: array<string, array<string, string>>, fallback: ?int}|null
     */
    public static function import(array $data, array $mediaIds, string $siteLocale, ?array $locales, array &$report): ?array
    {
        $shops = array_filter((array) ($data['locales'] ?? []), 'is_array');
        $usable = $locales === null ? $shops : array_intersect_key($shops, array_flip($locales));
        $shop = $usable[$siteLocale] ?? reset($usable);
        if (! $shop || empty($shop['products'])) {
            return null;
        }
        $map = ['products' => [], 'categories' => [], 'slugs' => [], 'fallback' => null];
        if (! Commerce::available()) {
            $report['warnings'][] = __('La boutique en ligne n’est pas comprise dans l’offre de ce site : les pages du modèle sont installées sans ses produits.');

            return $map;
        }
        if (Product::withTrashed()->exists() && ! self::clear(true)) {
            $map['fallback'] = Product::query()->active()->where('online', true)->whereNull('parent_id')->latest('id')->value('id');
            $report['warnings'][] = __('Vos produits sont gardés : les produits de démonstration du modèle n’ont pas été ajoutés.');

            return $map;
        }

        Commerce::enable();
        $categories = self::categories((array) ($shop['categories'] ?? []), $mediaIds, $map);
        $products = self::products($shop, $mediaIds, $map);
        self::settings($shop, $products);
        self::slugs($shops, $map);
        Setting::write([self::DEMO => ['products' => $products->pluck('id')->all(), 'categories' => $categories, 'at' => now()->timestamp]]);
        $report['products'] = $products->count();

        return $map;
    }

    private static function text(mixed $value, int $max): ?string
    {
        $value = is_string($value) ? trim(strip_tags($value)) : '';

        return $value === '' ? null : Str::limit($value, $max, '');
    }

    /** @return list<int> */
    private static function categories(array $rows, array $mediaIds, array &$map): array
    {
        $ids = [];
        foreach (array_slice(array_values($rows), 0, 100) as $i => $row) {
            if (! is_array($row) || ! ($name = self::text($row['name'] ?? null, 120))) {
                continue;
            }
            $category = Category::create([
                'name' => $name, 'slug' => Str::slug((string) ($row['slug'] ?? $name)), 'description' => self::text($row['description'] ?? null, 1000),
                'media_id' => $mediaIds[(int) ($row['media_id'] ?? 0)] ?? null, 'position' => $i,
            ]);
            $ids[] = $map['categories'][(int) ($row['id'] ?? 0)] = $category->id;
        }

        return $ids;
    }

    /** @return Collection<int, Product> */
    private static function products(array $shop, array $mediaIds, array &$map): Collection
    {
        $unit = Unit::query()->where('decimals', 0)->orderBy('id')->value('id') ?? Unit::query()->orderBy('id')->value('id');
        $price = fn ($v) => is_numeric($v) ? round(max(0, min(99999999, (float) $v)), 2) : null;
        $products = collect();
        foreach (array_slice(array_values((array) $shop['products']), 0, self::MAX_PRODUCTS) as $row) {
            if (! is_array($row) || ! ($name = self::text($row['name'] ?? null, 160)) || $price($row['price'] ?? null) === null) {
                continue;
            }
            $product = Product::create([
                'name' => $name, 'slug' => Str::slug((string) ($row['slug'] ?? $name)), 'unit_id' => $unit, 'sku' => self::text($row['sku'] ?? null, 60),
                'category_id' => $map['categories'][(int) ($row['category_id'] ?? 0)] ?? null, 'description' => self::text($row['description'] ?? null, 5000),
                'media_id' => $mediaIds[(int) ($row['media_id'] ?? 0)] ?? null, 'sale_price' => $price($row['price']), 'compare_price' => $price($row['compare_price'] ?? null),
                'gallery' => array_values(array_filter(array_map(fn ($id) => $mediaIds[(int) $id] ?? null, (array) ($row['gallery'] ?? [])))),
                'tax_rate' => 0, 'track_stock' => false, 'is_active' => true, 'online' => true, 'featured' => ! empty($row['featured']),
            ])->refresh(); // valeurs par défaut de la base, recopiées sur les variantes
            try {
                $options = Variants::parseOptions((array) ($row['options'] ?? []));
            } catch (\InvalidArgumentException) {
                $options = [];
            }
            if ($options) {
                Variants::sync($product, $options);
                foreach ($product->variants()->get() as $variant) {
                    $own = $price(DemoShop::variantPrice($row, (array) $variant->variant_values));
                    if ($own !== null && abs($own - (float) $variant->sale_price) > 0.004) {
                        $variant->update(['sale_price' => $own]);
                    }
                }
            }
            $map['products'][(int) ($row['id'] ?? 0)] = $product->id;
            $products->push($product);
        }

        return $products;
    }

    /** Devise, livraison et variantes : seulement ce que le marchand n'a pas déjà réglé. */
    private static function settings(array $shop, Collection $products): void
    {
        $values = [];
        if (! Setting::read('shop_currency') && ($currency = DemoShop::validCurrency($shop['currency'] ?? null))) {
            $values['shop_currency'] = $currency;
        }
        if ($products->contains(fn (Product $p) => $p->isModel()) && ! Commerce::feature('variants')) {
            $values['shop_features'] = [...(array) Setting::read('shop_features', []), 'variants'];
        }
        if (! Setting::read('shop_online')) {
            $location = Location::query()->active()->orderBy('id')->value('id');
            $values['shop_online'] = Storefront::sanitize(array_filter(DemoShop::online($shop), fn ($v) => $v !== null) + ['enabled' => true, 'location_id' => $location, 'pickup_locations' => [$location]]);
        }
        Setting::write($values);
    }

    /** Adresses des catégories et produits écrites dans les pages, dans chaque langue → celles créées. */
    private static function slugs(array $shops, array &$map): void
    {
        $real = [
            'categories' => Category::query()->whereIn('id', $map['categories'])->pluck('slug', 'id'),
            'products' => Product::query()->whereIn('id', $map['products'])->pluck('slug', 'id'),
        ];
        foreach ($shops as $shop) {
            foreach ($real as $kind => $slugs) {
                foreach ((array) ($shop[$kind] ?? []) as $row) {
                    $id = $map[$kind][(int) ($row['id'] ?? 0)] ?? null;
                    if ($id && isset($slugs[$id]) && is_string($row['slug'] ?? null)) {
                        $map['slugs'][$kind][$row['slug']] = $slugs[$id];
                    }
                }
            }
        }
    }

    /** Numéros de produits et adresses de catégories dans un contenu (pages, gabarits, menus). */
    public static function remap(mixed $value, ?array $map): mixed
    {
        if ($map === null) {
            return $value;
        }
        if (is_string($value)) {
            return preg_replace_callback('#^((?:/[a-z]{2})?/(?:boutique|shop)/)((?:categorie|category)/)?([a-z0-9-]+)$#', function ($m) use ($map) {
                $slug = $map['slugs'][$m[2] !== '' ? 'categories' : 'products'][$m[3]] ?? null;

                // Sans les produits du modèle, ces adresses n'existent pas : la boutique à la place.
                return $slug ? $m[1].$m[2].$slug : rtrim($m[1], '/');
            }, $value);
        }
        if (! is_array($value)) {
            return $value;
        }
        if (in_array($value['type'] ?? null, self::WIDGETS, true) && is_array($value['settings'] ?? null)) {
            $value['settings'] = self::widget($value['settings'], $map);
        }

        return array_map(fn ($v) => is_array($v) || (is_string($v) && str_starts_with($v, '/')) ? self::remap($v, $map) : $v, $value);
    }

    private static function widget(array $s, array $map): array
    {
        if (isset($s['product'])) {
            $s['product'] = $map['products'][(int) $s['product']] ?? $map['fallback'];
        }
        if (isset($s['category'])) {
            $s['category'] = $map['categories'][(int) $s['category']] ?? null;
            $s['source'] = $s['category'] ? ($s['source'] ?? 'category') : 'latest';
        }
        if (isset($s['products'])) {
            $s['products'] = array_values(array_filter(array_map(fn ($p) => ['id' => $map['products'][(int) ($p['id'] ?? 0)] ?? null], (array) $s['products']), fn ($p) => $p['id']));
            $s['source'] = $s['products'] ? ($s['source'] ?? 'selected') : 'latest';
        }

        return array_filter($s, fn ($v) => $v !== null && $v !== []);
    }

    /**
     * Produits de démonstration jamais modifiés, ni vendus, ni mis en stock (avec leurs variantes).
     *
     * @return list<int>
     */
    public static function removable(): array
    {
        $demo = (array) Setting::read(self::DEMO, []);
        $ids = array_map('intval', (array) ($demo['products'] ?? []));
        if (! $ids) {
            return [];
        }
        $all = Product::withTrashed()->where(fn ($q) => $q->whereIn('id', $ids)->orWhereIn('parent_id', $ids))->get(['id', 'parent_id', 'updated_at']);
        $used = collect([OrderLine::class, SaleLine::class, PurchaseLine::class, TransferLine::class, StockCountLine::class, StockMovement::class])
            ->flatMap(fn ($model) => $model::query()->whereIn('product_id', $all->pluck('id'))->distinct()->pluck('product_id'))->flip();
        // Un produit que le marchand a repris à son compte (nom, prix, photo…) n'est plus une démonstration.
        $kept = $all->filter(fn ($p) => isset($used[$p->id]) || $p->updated_at?->timestamp > (int) ($demo['at'] ?? 0))->map(fn ($p) => $p->parent_id ?? $p->id)->unique()->flip();

        return $all->reject(fn ($p) => isset($kept[$p->parent_id ?? $p->id]))->pluck('id')->all();
    }

    /**
     * Retire les produits de démonstration et leurs catégories vides. $all : seulement si la boutique
     * ne contient rien d'autre (installation d'un autre modèle) ; renvoie alors si elle est vide.
     */
    public static function clear(bool $all = false): bool
    {
        $ids = self::removable();
        if ($all && Product::withTrashed()->whereNotIn('id', $ids)->exists()) {
            return false;
        }
        $demo = (array) Setting::read(self::DEMO, []);
        Product::withTrashed()->whereIn('id', $ids)->whereNotNull('parent_id')->get()->each->forceDelete();
        Product::withTrashed()->whereIn('id', $ids)->get()->each->forceDelete();
        Category::query()->whereIn('id', (array) ($demo['categories'] ?? []))->whereDoesntHave('children')
            ->whereNotIn('id', Product::withTrashed()->whereNotNull('category_id')->select('category_id'))->get()->each->delete();
        Setting::write([self::DEMO => []]);

        return true;
    }
}
