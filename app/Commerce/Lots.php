<?php

namespace App\Commerce;

use App\Commerce\Models\Lot;
use App\Commerce\Models\Product;
use App\Commerce\Models\Stock as StockRow;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Lots et péremption (option « lots ») : répartition d'un mouvement de stock entre les lots
 * d'un magasin. Appelé seulement par App\Commerce\Stock, dans sa transaction.
 * Sortie FEFO : le lot qui périme le plus tôt d'abord, les lots périmés et le stock sans lot
 * en dernier (un lot périmé se sort en perte depuis l'écran des lots).
 */
final class Lots
{
    public static function tracked(?Product $product): bool
    {
        return $product !== null && $product->track_lots && $product->track_stock && Commerce::feature('lots');
    }

    /**
     * @return array<int, array{0: int, 1: float}>  [identifiant du lot, quantité signée]
     */
    public static function split(Product $product, int $locationId, float $quantity, float $before, ?array $lot): array
    {
        $lots = Lot::query()->where(['product_id' => $product->id, 'location_id' => $locationId])->lockForUpdate()->get();
        self::reconcile($product, $locationId, $before, $lots);
        $lots = Lot::query()->where(['product_id' => $product->id, 'location_id' => $locationId])->get();
        $preferred = array_values(array_filter(array_map('intval', (array) ($lot['ids'] ?? []))));

        if ($quantity > 0) {
            $target = $preferred ? $lots->firstWhere('id', $preferred[0]) : null;
            $target ??= self::find($product, $locationId, $lot['number'] ?? null, $lot['expires_at'] ?? null, $lots);
            $target->update(['quantity' => round((float) $target->quantity + $quantity, 3)]);

            return [[$target->id, $quantity]];
        }

        $remaining = round(-$quantity, 3);
        $parts = [];
        foreach (self::order($lots, $preferred) as $candidate) {
            if ($remaining <= 0.0005) {
                break;
            }
            $take = round(min($remaining, (float) $candidate->quantity), 3);
            if ($take <= 0) {
                continue;
            }
            $candidate->update(['quantity' => round((float) $candidate->quantity - $take, 3)]);
            $parts[] = [$candidate->id, -$take];
            $remaining = round($remaining - $take, 3);
        }
        if ($remaining > 0.0005) {
            // Stock négatif autorisé : le manque est porté par le lot sans numéro.
            $none = self::find($product, $locationId, null, null, $lots);
            $none->update(['quantity' => round((float) $none->quantity - $remaining, 3)]);
            $parts[] = [$none->id, -$remaining];
        }

        return $parts;
    }

    /** Stock entré avant le suivi par lot (ou pendant une pause) : porté par le lot sans numéro. */
    public static function reconcile(Product $product, int $locationId, ?float $stock = null, ?Collection $lots = null): void
    {
        $lots ??= Lot::query()->where(['product_id' => $product->id, 'location_id' => $locationId])->lockForUpdate()->get();
        $stock ??= (float) (StockRow::query()->where(['product_id' => $product->id, 'location_id' => $locationId])->value('quantity') ?? 0);
        $diff = round($stock - (float) $lots->sum('quantity'), 3);
        if (abs($diff) > 0.0005) {
            $none = self::find($product, $locationId, null, null, $lots);
            $none->update(['quantity' => round((float) $none->quantity + $diff, 3)]);
        }
    }

    /** Tous les magasins d'un produit (activation du suivi par lot). */
    public static function reconcileProduct(Product $product): void
    {
        if (! self::tracked($product)) {
            return;
        }
        foreach (StockRow::query()->where('product_id', $product->id)->pluck('location_id') as $locationId) {
            self::reconcile($product, (int) $locationId);
        }
    }

    /** Ordre de sortie : lots demandés, puis FEFO (non périmés), puis périmés, puis sans date. */
    private static function order(Collection $lots, array $preferred): Collection
    {
        $today = today();

        return $lots->filter(fn (Lot $l) => (float) $l->quantity > 0)->sortBy(fn (Lot $l) => [
            in_array($l->id, $preferred, true) ? array_search($l->id, $preferred, true) : 999,
            $l->expires_at === null ? 2 : ($l->expires_at->lt($today) ? 1 : 0),
            $l->expires_at?->format('Ymd') ?? '99999999',
            $l->id,
        ])->values();
    }

    private static function find(Product $product, int $locationId, ?string $number, ?string $expires, Collection $lots): Lot
    {
        $number = trim((string) $number) !== '' ? mb_substr(trim((string) $number), 0, 60) : null;
        $date = $expires ? Carbon::parse($expires)->startOfDay() : null;
        $found = $lots->first(fn (Lot $l) => $l->number === $number && ($l->expires_at?->toDateString() === $date?->toDateString()));

        return $found ?? Lot::create(['product_id' => $product->id, 'location_id' => $locationId, 'number' => $number, 'expires_at' => $date, 'quantity' => 0]);
    }

    /** Lots en stock périmés ou qui périment dans les $days prochains jours. */
    public static function expiring(?int $days = null, ?int $locationId = null)
    {
        $days ??= Commerce::expiryDays();

        return Lot::query()->where('quantity', '>', 0)->whereNotNull('expires_at')
            ->whereDate('expires_at', '<=', today()->addDays($days))
            ->whereHas('product', fn ($q) => $q->where('track_lots', true))
            ->when($locationId, fn ($q, $id) => $q->where('location_id', $id));
    }
}
