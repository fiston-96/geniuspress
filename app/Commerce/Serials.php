<?php

namespace App\Commerce;

use App\Commerce\Models\Product;
use App\Commerce\Models\Purchase;
use App\Commerce\Models\SaleLine;
use App\Commerce\Models\Serial;

/**
 * Numéros de série (option « serials ») : saisis à la réception (facultatif) et à la vente
 * (obligatoire : un numéro par unité), retrouvés depuis la vente (garantie, service après-vente).
 * Un numéro est unique par produit. Un numéro vendu sans avoir été reçu est créé à la vente.
 */
final class Serials
{
    public static function tracked(?Product $product): bool
    {
        return $product !== null && $product->track_serials && Commerce::feature('serials');
    }

    /** Liste saisie (tableau, ou texte une ligne / une virgule par numéro) → numéros distincts. */
    public static function normalize(array|string|null $serials): array
    {
        $list = is_array($serials) ? $serials : preg_split('/[\r\n,;]+/', (string) $serials);

        return array_values(array_unique(array_filter(array_map(fn ($s) => mb_substr(trim((string) $s), 0, 100), $list), fn ($s) => $s !== '')));
    }

    /** Réception d'un achat : numéros entrés en stock (au plus la quantité reçue). */
    public static function receive(Product $product, Purchase $purchase, array|string $serials, float $quantity): void
    {
        $serials = self::normalize($serials);
        if (! self::tracked($product) || ! $serials) {
            return;
        }
        if (count($serials) > (int) round($quantity)) {
            throw new StockException(__('« :product » : :count numéros de série pour :quantity unités reçues.', ['product' => $product->name, 'count' => count($serials), 'quantity' => Money::quantity($quantity)]));
        }
        foreach ($serials as $number) {
            $serial = Serial::query()->where(['product_id' => $product->id, 'serial' => $number])->lockForUpdate()->first();
            if ($serial?->status === Serial::IN_STOCK) {
                throw new StockException(__('Le numéro de série :serial de « :product » est déjà en stock.', ['serial' => $number, 'product' => $product->name]));
            }
            $values = ['status' => Serial::IN_STOCK, 'location_id' => $purchase->location_id, 'purchase_id' => $purchase->id, 'sale_line_id' => null];
            $serial ? $serial->update($values) : Serial::create(['product_id' => $product->id, 'serial' => $number] + $values);
        }
    }

    /** Vente validée : un numéro par unité vendue, marqué « vendu » et rattaché à la ligne. */
    public static function sell(SaleLine $line, int $locationId): void
    {
        $product = $line->product;
        if (! self::tracked($product)) {
            return;
        }
        $serials = self::normalize($line->serials ?? []);
        $needed = (int) round($line->quantity * $line->factor);
        if (count($serials) !== $needed) {
            throw new SaleException(__('« :product » : saisissez :count numéro(s) de série (:given saisi(s)).', ['product' => $product->name, 'count' => $needed, 'given' => count($serials)]));
        }
        foreach ($serials as $number) {
            $serial = Serial::query()->where(['product_id' => $product->id, 'serial' => $number])->lockForUpdate()->first();
            if ($serial?->status === Serial::SOLD) {
                throw new SaleException(__('Le numéro de série :serial de « :product » est déjà vendu.', ['serial' => $number, 'product' => $product->name]));
            }
            $values = ['status' => Serial::SOLD, 'location_id' => null, 'sale_line_id' => $line->id];
            $serial ? $serial->update($values) : Serial::create(['product_id' => $product->id, 'serial' => $number, 'purchase_id' => null] + $values);
        }
    }

    /** Avoir avec retour en stock : les numéros vendus par la ligne reviennent en stock. */
    public static function restore(SaleLine $line, int $count, int $locationId): void
    {
        if (! self::tracked($line->product) || $count <= 0) {
            return;
        }
        Serial::query()->where(['sale_line_id' => $line->id, 'status' => Serial::SOLD])->orderBy('id')->limit($count)->get()
            ->each(fn (Serial $s) => $s->update(['status' => Serial::IN_STOCK, 'location_id' => $locationId]));
    }

    /** Transfert : les premiers numéros en stock au départ passent au magasin d'arrivée. */
    public static function transfer(Product $product, int $from, int $to, int $count): void
    {
        if (! self::tracked($product) || $count <= 0) {
            return;
        }
        Serial::query()->where(['product_id' => $product->id, 'location_id' => $from, 'status' => Serial::IN_STOCK])->orderBy('id')->limit($count)->get()
            ->each(fn (Serial $s) => $s->update(['location_id' => $to]));
    }

    /** Retour fournisseur : les numéros encore en stock reçus par cet achat sont marqués « rendus ». */
    public static function returnToSupplier(Product $product, Purchase $purchase, int $count): void
    {
        if (! self::tracked($product) || $count <= 0) {
            return;
        }
        Serial::query()->where(['product_id' => $product->id, 'purchase_id' => $purchase->id, 'status' => Serial::IN_STOCK])
            ->orderBy('id')->limit($count)->get()
            ->each(fn (Serial $s) => $s->update(['status' => Serial::RETURNED, 'location_id' => null]));
    }
}
