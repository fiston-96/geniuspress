<?php

namespace App\Commerce\Online;

use App\Commerce\Models\Category;
use App\Commerce\Models\Coupon;
use App\Commerce\Money;
use App\Commerce\Sales;
use App\Templates\DemoShop;

/**
 * Code promo du panier, gardé en session et revérifié à chaque affichage puis à la commande. La
 * remise est répartie sur les lignes concernées, au prorata, avant le calcul des taxes : la facture
 * tirée de la commande retrouve exactement les mêmes montants.
 */
final class Coupons
{
    private const KEY = 'shop_coupon';

    public static function normalize(?string $code): string
    {
        return mb_strtoupper(trim((string) $code));
    }

    /** Le champ « code promo » n'apparaît que si un code est en cours. */
    public static function offered(): bool
    {
        return ! DemoShop::active() && Coupon::query()->running()->exists();
    }

    /** Applique un code saisi par le visiteur. @throws CartException */
    public static function apply(string $code): Coupon
    {
        $coupon = self::offered() ? self::find($code) : null;
        if (! $coupon) {
            throw new CartException(__('Ce code promo n’existe pas ou n’est plus valable.'));
        }
        $summary = Cart::summary(false);
        if (! self::concerned($coupon, $summary['lines'])) {
            throw new CartException(__('Aucun produit de votre panier n’est concerné par ce code promo.'));
        }
        if ($problem = self::minimum($coupon, $summary['subtotal'])) {
            throw new CartException($problem);
        }
        session([self::KEY => $coupon->code]);

        return $coupon;
    }

    public static function forget(): void
    {
        session()->forget(self::KEY);
    }

    /**
     * Remise du code en cours sur les lignes du panier (mises à jour).
     *
     * @return array{code: ?string, label: ?string, coupon: ?Coupon, discount: float, free_shipping: bool, problem: ?string}
     */
    public static function discount(array &$lines, float $subtotal, bool $inclusive): array
    {
        $none = ['code' => null, 'label' => null, 'coupon' => null, 'discount' => 0.0, 'free_shipping' => false, 'problem' => null];
        $code = DemoShop::active() ? null : session(self::KEY);
        if (! is_string($code) || $code === '' || ! $lines) {
            return $none;
        }
        $coupon = self::find($code);
        if (! $coupon) {
            self::forget();

            return ['problem' => __('Le code promo :code n’est plus valable : il a été retiré.', ['code' => $code])] + $none;
        }
        // Panier devenu trop petit ou sans produit concerné : le code attend, sans effet.
        $keys = self::concerned($coupon, $lines);
        $problem = $keys ? self::minimum($coupon, $subtotal) : __('Aucun produit de votre panier n’est concerné par ce code promo.');
        if ($problem) {
            return ['code' => $coupon->code, 'problem' => $problem] + $none;
        }
        $discount = $coupon->kind === Coupon::SHIPPING ? 0.0 : self::spread($coupon, $lines, $keys, $inclusive);

        return ['code' => $coupon->code, 'label' => $coupon->advantage(), 'coupon' => $coupon, 'discount' => $discount, 'free_shipping' => $coupon->kind === Coupon::SHIPPING, 'problem' => null];
    }

    /** Limites relues sous verrou, au moment de la commande. @throws CartException */
    public static function reserve(Coupon $coupon, int $customerId): void
    {
        $coupon = Coupon::query()->running()->lockForUpdate()->find($coupon->id);
        if (! $coupon || ($coupon->max_uses !== null && $coupon->uses() >= $coupon->max_uses)) {
            throw new CartException(__('Ce code promo n’existe pas ou n’est plus valable.'));
        }
        if ($coupon->max_per_customer !== null && $coupon->uses($customerId) >= $coupon->max_per_customer) {
            throw new CartException(__('Vous avez déjà utilisé ce code promo : retirez-le du panier pour commander.'));
        }
    }

    private static function find(string $code): ?Coupon
    {
        $coupon = Coupon::query()->running()->where('code', self::normalize($code))->first();

        return $coupon && ($coupon->max_uses === null || $coupon->uses() < $coupon->max_uses) ? $coupon : null;
    }

    private static function minimum(Coupon $coupon, float $subtotal): ?string
    {
        return (float) $coupon->min_total > $subtotal + 0.004 ? __('Le code :code s’applique dès :amount d’achat.', ['code' => $coupon->code, 'amount' => Money::format($coupon->min_total)]) : null;
    }

    /** Lignes auxquelles le code s'applique (catégorie et ses sous-catégories ; celle du modèle pour une variante). */
    private static function concerned(Coupon $coupon, array $lines): array
    {
        if (! $coupon->category_id) {
            return array_keys($lines);
        }
        $categories = Category::query()->where('parent_id', $coupon->category_id)->pluck('id')->push($coupon->category_id)->map(fn ($id) => (int) $id)->all();

        return array_keys(array_filter($lines, fn ($l) => in_array((int) ($l['product']->category_id ?: $l['product']->parent?->category_id), $categories, true)));
    }

    /** Répartit la remise et recalcule les lignes ; renvoie la baisse du total, taxes comprises. */
    private static function spread(Coupon $coupon, array &$lines, array $keys, bool $inclusive): float
    {
        $base = array_map(fn ($k) => Money::round($lines[$k]['quantity'] * $lines[$k]['unit_price']), $keys);
        $sum = array_sum($base);
        if ($sum <= 0) {
            return 0.0;
        }
        if ($coupon->kind === Coupon::PERCENT) {
            $total = Money::round($sum * min(100, (float) $coupon->value) / 100);
        } else {
            // Montant promis taxes comprises : ramené à la base des prix s'ils sont hors taxe.
            $gross = array_sum(array_map(fn ($k) => $lines[$k]['total'], $keys));
            $total = Money::round(min((float) $coupon->value, $gross) * ($gross > 0 ? $sum / $gross : 1));
        }
        $total = min($total, Money::round($sum));
        $left = $total;
        $saved = 0.0;
        foreach ($keys as $i => $k) {
            $share = min($i === array_key_last($keys) ? $left : Money::round($total * $base[$i] / $sum), $base[$i], $left);
            $left = Money::round($left - $share);
            $amounts = Sales::amounts($lines[$k]['quantity'], $lines[$k]['unit_price'], $share, $lines[$k]['tax_rate'], $inclusive);
            $saved += $lines[$k]['total'] - $amounts['total'];
            $lines[$k] = ['discount' => $share, 'tax' => $amounts['tax'], 'net' => $amounts['total']] + $lines[$k];
        }

        return Money::round($saved);
    }
}
