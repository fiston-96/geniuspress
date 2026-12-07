<?php

namespace App\Commerce\Online;

use App\Commerce\Commerce;
use App\Commerce\Models\Product;
use App\Commerce\Money;
use App\Commerce\Sales;
use App\Templates\DemoShop;

/**
 * Panier du visiteur, gardé en session : [identifiant du produit => quantité].
 * lines() relit les produits : prix et disponibilité toujours ceux du moment.
 */
final class Cart
{
    private const KEY = 'shop_cart';

    public const MAX_LINES = 50;

    public const MAX_QUANTITY = 999;

    /** Panier à part pour chaque démonstration de modèle : ses produits ne sont pas ceux du site. */
    private static function key(): string
    {
        return self::KEY.(DemoShop::active() ? '_demo_'.DemoShop::template() : '');
    }

    /** @return array<int, float> */
    public static function items(): array
    {
        $items = session(self::key(), []);

        return is_array($items) ? array_filter(array_map('floatval', $items), fn ($q) => $q > 0) : [];
    }

    private static function store(array $items): void
    {
        session([self::key() => $items]);
    }

    /** Ajoute une quantité ; renvoie la quantité finale dans le panier (limitée au disponible). */
    public static function add(Product $product, float $quantity): float
    {
        $items = self::items();
        if (! isset($items[$product->id]) && count($items) >= self::MAX_LINES) {
            throw new CartException(__('Votre panier est plein.'));
        }

        return self::set($product, ($items[$product->id] ?? 0) + $quantity);
    }

    /** Fixe la quantité (0 retire la ligne) ; renvoie la quantité retenue. */
    public static function set(Product $product, float $quantity): float
    {
        $items = self::items();
        $quantity = self::clean($product, $quantity);
        if ($quantity <= 0) {
            unset($items[$product->id]);
            self::store($items);

            return 0.0;
        }
        $available = Catalog::available($product);
        if ($available !== null && $quantity > $available + 0.0005) {
            if ($available <= 0.0005) {
                throw new CartException(__('« :name » n’est plus disponible.', ['name' => $product->name]));
            }
            $quantity = $available;
        }
        $items[$product->id] = $quantity;
        self::store($items);

        return $quantity;
    }

    public static function remove(int $productId): void
    {
        $items = self::items();
        unset($items[$productId]);
        self::store($items);
    }

    public static function clear(): void
    {
        session()->forget(self::key());
    }

    /** Nombre d'articles (pour le compteur du widget Panier). */
    public static function count(): int
    {
        return (int) ceil(array_sum(self::items()));
    }

    /** Quantité arrondie aux décimales de l'unité du produit, entre 0 et le maximum. */
    private static function clean(Product $product, float $quantity): float
    {
        $decimals = (int) ($product->unit?->decimals ?? 0);

        return max(0, min(self::MAX_QUANTITY, round($quantity, $decimals)));
    }

    /**
     * Lignes calculées : produits encore vendables, prix du moment, quantités limitées au
     * disponible. Les produits retirés de la vente sont enlevés du panier.
     *
     * @return array{lines: array<int, array>, subtotal: float, tax: float, count: int, changed: bool}
     */
    public static function summary(): array
    {
        $items = self::items();
        $inclusive = Commerce::pricesIncludeTax();
        $lines = [];
        $changed = false;
        $subtotal = $tax = 0.0;
        foreach ($items as $id => $quantity) {
            $product = Catalog::sellable((int) $id);
            if (! $product) {
                unset($items[$id]);
                $changed = true;

                continue;
            }
            $available = Catalog::available($product);
            if ($available !== null && $quantity > $available + 0.0005) {
                $changed = true;
                if ($available <= 0.0005) {
                    unset($items[$id]);

                    continue;
                }
                $quantity = $items[$id] = $available;
            }
            $price = Catalog::price($product);
            $amounts = Sales::amounts($quantity, $price, 0, (float) $product->tax_rate, $inclusive);
            $lines[] = [
                'product' => $product,
                'id' => $product->id,
                'name' => $product->name,
                'image' => Catalog::image($product),
                'url' => \App\Site\Permalinks::product($product),
                'quantity' => $quantity,
                'decimals' => (int) ($product->unit?->decimals ?? 0),
                'max' => $available,
                'unit_price' => $price,
                'tax_rate' => (float) $product->tax_rate,
                'tax' => $amounts['tax'],
                'total' => $amounts['total'],
            ];
            $subtotal += $amounts['total'];
            $tax += $amounts['tax'];
        }
        if ($changed) {
            self::store($items);
        }

        return [
            'lines' => $lines,
            'subtotal' => Money::round($subtotal),
            'tax' => Money::round($tax),
            'inclusive' => $inclusive,
            'count' => (int) ceil(array_sum(array_column($lines, 'quantity'))),
            'changed' => $changed,
        ];
    }
}
