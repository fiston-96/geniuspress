<?php

namespace App\Templates;

use App\Commerce\Commerce;
use App\Commerce\Variants;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

/**
 * Boutique d'exemple d'un modèle du catalogue, le temps d'une requête de sa démonstration :
 * ses produits (shop.json de l'archive) sont mis dans une base SQLite en mémoire, lue par les
 * modèles de la boutique publique (UsesShopConnection). Le vrai code de la boutique (catalogue,
 * fiche, panier) s'exécute donc tel quel, sans jamais toucher aux produits du site.
 */
final class DemoShop
{
    private const CONNECTION = 'catalog_demo';

    private const DISK = 'catalog-demo';

    private static ?string $template = null;

    /** Articles de la démonstration (widgets d'articles des gabarits), voir SiteContext::$library. */
    public static ?Collection $library = null;

    public static function active(): bool
    {
        return self::$template !== null;
    }

    public static function template(): ?string
    {
        return self::$template;
    }

    public static function connection(): ?string
    {
        return self::$template !== null ? self::CONNECTION : null;
    }

    /** Réglages de la boutique dans la démonstration (remplacent ceux du site). */
    public static function settings(?array $shop): array
    {
        // Sans boutique dans le modèle : fermée, même si celle du site est ouverte.
        $off = ['commerce_enabled' => (bool) $shop, 'shop_gateways' => [], 'shop_features' => [], 'shop_online' => ['enabled' => false]];
        if (! $shop) {
            return $off;
        }

        return [
            'shop_currency' => $shop['currency'] ?? 'EUR', 'shop_prices_include_tax' => true, 'shop_negative_stock' => false,
            'shop_online' => self::online($shop) + ['enabled' => true, 'location_id' => 1, 'pickup_locations' => [1]],
        ] + $off;
    }

    /** Réglage `shop_online` d'une boutique d'exemple (sans magasin : il dépend du site). */
    public static function online(array $shop): array
    {
        return [
            'pickup' => ! empty($shop['pickup']), 'delivery' => ! empty($shop['delivery_methods']),
            'delivery_methods' => array_values((array) ($shop['delivery_methods'] ?? [])),
            'cod' => true, 'manual' => false, 'manual_instructions' => '', 'min_order' => 0, 'per_page' => 12, 'show_out_of_stock' => true, 'favorites' => true,
        ] + array_intersect_key((array) ($shop['look'] ?? []), array_flip(['style', 'ratio', 'radius']));
    }

    /**
     * @param  array  $shop  boutique du modèle dans la langue affichée (TemplateBuilder, shop.json)
     * @param  array  $media  media.json de l'archive
     */
    public static function start(string $template, array $shop, array $media): void
    {
        config([
            'database.connections.'.self::CONNECTION => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '', 'foreign_key_constraints' => false],
            'filesystems.disks.'.self::DISK => ['driver' => 'local', 'root' => storage_path('app'), 'url' => url('/catalogue/'.$template.'/media')],
        ]);
        DB::purge(self::CONNECTION);
        Storage::forgetDisk(self::DISK);
        self::schema();
        self::fill($shop, $media);
        self::$template = $template;
    }

    public static function stop(): void
    {
        if (self::$template !== null) {
            self::$template = null;
            DB::purge(self::CONNECTION);
            Storage::forgetDisk(self::DISK);
        }
        self::$library = null;
    }

    /** Tables lues par la boutique publique, avec les seules colonnes utiles. */
    private static function schema(): void
    {
        $schema = Schema::connection(self::CONNECTION);
        $schema->create('media', function (Blueprint $t) {
            $t->id();
            $t->string('disk');
            $t->string('path');
            $t->string('original_name')->nullable();
            $t->string('alt')->nullable();
            $t->timestamps();
        });
        $schema->create('shop_units', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('symbol');
            $t->integer('decimals')->default(0);
            $t->timestamps();
        });
        $schema->create('shop_locations', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('type');
            $t->string('address')->nullable();
            $t->string('phone')->nullable();
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });
        $schema->create('shop_categories', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('parent_id')->nullable();
            $t->string('name');
            $t->string('slug');
            $t->text('description')->nullable();
            $t->unsignedBigInteger('media_id')->nullable();
            $t->integer('position')->default(0);
            $t->timestamps();
        });
        $schema->create('shop_products', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('category_id')->nullable();
            $t->unsignedBigInteger('unit_id')->nullable();
            $t->unsignedBigInteger('parent_id')->nullable();
            $t->unsignedBigInteger('media_id')->nullable();
            $t->string('name');
            $t->string('slug');
            $t->string('sku')->nullable();
            $t->string('barcode')->nullable();
            $t->text('description')->nullable();
            $t->decimal('sale_price', 12, 2)->default(0);
            $t->decimal('compare_price', 12, 2)->nullable();
            $t->decimal('tax_rate', 5, 2)->default(0);
            $t->boolean('track_stock')->default(false);
            $t->boolean('is_active')->default(true);
            $t->boolean('online')->default(true);
            $t->boolean('featured')->default(false);
            $t->text('gallery')->nullable();
            $t->text('variant_options')->nullable();
            $t->text('variant_values')->nullable();
            $t->timestamps();
            $t->softDeletes();
        });
        $schema->create('shop_stocks', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('product_id');
            $t->unsignedBigInteger('location_id');
            $t->decimal('quantity', 12, 3)->default(0);
        });
        // Toujours vide : on ne commande pas dans une démonstration.
        $schema->create('shop_orders', function (Blueprint $t) {
            $t->id();
            $t->string('token');
            $t->string('status')->default('new');
            $t->unsignedBigInteger('location_id')->nullable();
            $t->unsignedBigInteger('sale_id')->nullable();
        });
        $schema->create('shop_order_lines', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('order_id');
            $t->unsignedBigInteger('product_id')->nullable();
            $t->decimal('quantity', 12, 3)->default(0);
        });
    }

    private static function fill(array $shop, array $media): void
    {
        $db = DB::connection(self::CONNECTION);
        $db->table('media')->insert(array_map(fn ($m) => [
            'id' => (int) $m['id'], 'disk' => self::DISK, 'path' => basename((string) $m['file']), 'original_name' => basename((string) $m['file']), 'alt' => $m['alt'] ?? null,
        ], array_values($media)));
        $db->table('shop_units')->insert(['id' => 1, 'name' => __('Pièce'), 'symbol' => __('pce'), 'decimals' => 0]);
        $db->table('shop_locations')->insert(['id' => 1, 'name' => $shop['pickup']['name'] ?? __('Magasin principal'), 'type' => 'store', 'address' => $shop['pickup']['address'] ?? null, 'is_active' => true]);
        foreach ((array) ($shop['categories'] ?? []) as $i => $c) {
            $db->table('shop_categories')->insert(['position' => $i] + array_intersect_key($c, array_flip(['id', 'name', 'slug', 'description', 'media_id'])));
        }
        foreach ((array) ($shop['products'] ?? []) as $p) {
            $options = (array) ($p['options'] ?? []);
            $row = [
                'category_id' => $p['category_id'] ?? null, 'unit_id' => 1, 'description' => $p['description'] ?? null, 'sale_price' => $p['price'],
                'is_active' => true, 'online' => true, 'track_stock' => false, 'media_id' => $p['media_id'] ?? null,
            ];
            $db->table('shop_products')->insert($row + [
                'id' => $p['id'], 'name' => $p['name'], 'slug' => $p['slug'], 'sku' => $p['sku'] ?? null, 'compare_price' => $p['compare_price'] ?? null,
                'featured' => ! empty($p['featured']), 'gallery' => json_encode($p['gallery'] ?? []), 'variant_options' => $options ? json_encode($options, JSON_UNESCAPED_UNICODE) : null,
            ]);
            // Variantes : mêmes combinaisons et mêmes noms que sur un vrai site (App\Commerce\Variants).
            foreach ($options ? Variants::combinations($options) : [] as $i => $values) {
                $db->table('shop_products')->insert(['sale_price' => self::variantPrice($p, $values)] + $row + [
                    'id' => $p['id'] * 1000 + $i, 'parent_id' => $p['id'], 'name' => Variants::name($p['name'], $values), 'slug' => $p['slug'].'-'.($i + 1),
                    'sku' => isset($p['sku']) ? $p['sku'].'-'.($i + 1) : null, 'variant_values' => json_encode($values, JSON_UNESCAPED_UNICODE),
                ]);
            }
        }
    }

    /** Prix d'une variante : « prices » du produit par valeur(s) (« 1 kg »), sinon celui du modèle. */
    public static function variantPrice(array $product, array $values): float
    {
        return (float) ($product['prices'][implode(' / ', $values)] ?? $product['price']);
    }

    public static function validCurrency(mixed $code): ?string
    {
        return is_string($code) && array_key_exists($code, Commerce::CURRENCIES) ? $code : null;
    }
}
