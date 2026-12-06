<?php

namespace App\Commerce;

use App\Commerce\Models\Product;
use App\Commerce\Models\Purchase;
use App\Commerce\Models\ShopLog;
use App\Commerce\Models\Stock as StockRow;
use App\Commerce\Models\StockMovement;
use App\Commerce\Models\SupplierReturn;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Retour de marchandise au fournisseur : quantités reprises sur les lignes reçues d'un achat,
 * sortie du stock du magasin de réception (coût moyen recalculé), avoir fournisseur qui réduit
 * le reste dû de l'achat ; si l'achat était déjà payé, le fournisseur nous doit la différence.
 */
final class SupplierReturns
{
    /** @param  array<int, float>  $quantities  ligne d'achat → quantité rendue (unité de la ligne) */
    public static function create(Purchase $purchase, array $quantities, User $user, ?string $reason = null): SupplierReturn
    {
        return DB::transaction(function () use ($purchase, $quantities, $user, $reason) {
            $purchase = Purchase::query()->lockForUpdate()->findOrFail($purchase->id);
            if (! $purchase->canReturn()) {
                throw new StockException(__('Seul un achat reçu (même en partie) peut faire l’objet d’un retour.'));
            }
            $rows = [];
            foreach ($purchase->lines()->lockForUpdate()->get() as $line) {
                $qty = round(min((float) ($quantities[$line->id] ?? 0), $line->returnable()), 3);
                if ($qty > 0) {
                    $rows[] = [$line, $qty];
                }
            }
            if ($rows === []) {
                throw new StockException(__('Indiquez au moins une quantité à rendre.'));
            }
            // Contrôle du stock du magasin avant toute écriture.
            $needs = [];
            foreach ($rows as [$line, $qty]) {
                $needs[$line->product_id] = ($needs[$line->product_id] ?? 0) + round($qty * (float) $line->factor, 3);
            }
            foreach ($needs as $productId => $base) {
                $product = Product::withTrashed()->find($productId);
                $available = (float) (StockRow::query()->where(['product_id' => $productId, 'location_id' => $purchase->location_id])->lockForUpdate()->value('quantity') ?? 0);
                if ($product?->track_stock && $available + 0.0005 < $base) {
                    throw new StockException(__('Stock insuffisant pour « :product » : :available disponible(s).', ['product' => $product->name, 'available' => Money::quantity($available)]));
                }
            }

            $return = SupplierReturn::create([
                'number' => Sequence::next('supplier_return'), 'purchase_id' => $purchase->id, 'supplier_id' => $purchase->supplier_id,
                'location_id' => $purchase->location_id, 'reason' => $reason, 'user_id' => $user->id,
            ]);
            $subtotal = $tax = 0.0;
            foreach ($rows as [$line, $qty]) {
                $total = Money::round($qty * (float) $line->unit_cost);
                $subtotal += $total;
                $tax += $total * (float) $line->tax_rate / 100;
                $return->lines()->create([
                    'purchase_line_id' => $line->id, 'product_id' => $line->product_id, 'label' => $line->label, 'factor' => $line->factor,
                    'quantity' => $qty, 'unit_cost' => $line->unit_cost, 'tax_rate' => $line->tax_rate, 'total' => $total,
                ]);
                $line->update(['returned_quantity' => round((float) $line->returned_quantity + $qty, 3)]);

                $product = Product::withTrashed()->lockForUpdate()->findOrFail($line->product_id);
                if ($product->track_stock) {
                    $base = round($qty * (float) $line->factor, 3);
                    $unitCost = (float) $line->factor > 0 ? (float) $line->unit_cost / (float) $line->factor : (float) $line->unit_cost;
                    // Coût moyen sans la marchandise rendue : (stock × coût − rendu × coût d'achat) / stock restant.
                    $onHand = (float) StockRow::query()->where('product_id', $product->id)->sum('quantity');
                    $left = $onHand - $base;
                    if ($left > 0.0005) {
                        $product->cost_price = max(0, round(($onHand * (float) $product->cost_price - $base * $unitCost) / $left, 4));
                        $product->saveQuietly();
                    }
                    // Les lots reçus par cet achat sortent en premier.
                    $lots = StockMovement::query()->where(['product_id' => $product->id, 'source_type' => 'purchase', 'source_id' => $purchase->id, 'type' => StockMovement::PURCHASE])
                        ->whereNotNull('lot_id')->orderBy('id')->pluck('lot_id')->unique()->values()->all();
                    Stock::move($product, $purchase->location_id, -$base, StockMovement::SUPPLIER_RETURN, $return, $unitCost, null, null, $lots ? ['ids' => $lots] : null);
                    Serials::returnToSupplier($product, $purchase, (int) round($base));
                }
            }
            $subtotal = Money::round($subtotal);
            $tax = Money::round($tax);
            $return->update(['subtotal' => $subtotal, 'tax_total' => $tax, 'total' => Money::round($subtotal + $tax)]);
            $purchase->update(['returned_total' => Money::round((float) $purchase->returned_total + (float) $return->total)]);
            ShopLog::record('purchase.returned', $purchase, ['return' => $return->number, 'total' => (float) $return->total]);

            return $return->refresh();
        });
    }
}
