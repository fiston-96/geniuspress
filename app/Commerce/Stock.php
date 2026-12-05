<?php

namespace App\Commerce;

use App\Commerce\Models\Location;
use App\Commerce\Models\Product;
use App\Commerce\Models\Purchase;
use App\Commerce\Models\Stock as StockRow;
use App\Commerce\Models\StockCount;
use App\Commerce\Models\StockMovement;
use App\Commerce\Models\Transfer;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * Seule porte d'écriture du stock : chaque changement de quantité écrit un mouvement
 * (journal immuable) et met à jour shop_stocks dans la même transaction, ligne verrouillée.
 * Quantités en unités de base du produit.
 */
final class Stock
{
    /**
     * Ajoute (quantité positive) ou retire (négative) du stock. Un produit sans suivi de stock
     * (service) n'est pas mouvementé. Retour : le mouvement, ou null.
     */
    public static function move(Product $product, int $locationId, float $quantity, string $type, ?Model $source = null, ?float $unitCost = null, ?string $note = null, ?int $userId = null): ?StockMovement
    {
        $quantity = round($quantity, 3);
        if (! $product->track_stock || $quantity == 0.0) {
            return null;
        }

        return DB::transaction(function () use ($product, $locationId, $quantity, $type, $source, $unitCost, $note, $userId) {
            $row = StockRow::query()->where(['product_id' => $product->id, 'location_id' => $locationId])->lockForUpdate()->first()
                ?? StockRow::create(['product_id' => $product->id, 'location_id' => $locationId, 'quantity' => 0]);
            $balance = round((float) $row->quantity + $quantity, 3);
            $row->update(['quantity' => $balance]);

            return StockMovement::create([
                'product_id' => $product->id, 'location_id' => $locationId, 'type' => $type,
                'quantity' => $quantity, 'balance' => $balance, 'unit_cost' => $unitCost ?? (float) $product->cost_price,
                'source_type' => $source ? self::sourceType($source) : null, 'source_id' => $source?->getKey(),
                'user_id' => $userId ?? auth()->id(), 'note' => $note,
            ]);
        });
    }

    /** Fixe le stock d'un magasin à une quantité (ajustement ou stock initial). */
    public static function set(Product $product, int $locationId, float $quantity, string $type = StockMovement::ADJUSTMENT, ?Model $source = null, ?string $note = null): ?StockMovement
    {
        return DB::transaction(function () use ($product, $locationId, $quantity, $type, $source, $note) {
            $current = (float) (StockRow::query()->where(['product_id' => $product->id, 'location_id' => $locationId])->lockForUpdate()->value('quantity') ?? 0);

            return self::move($product, $locationId, round($quantity, 3) - $current, $type, $source, null, $note);
        });
    }

    /**
     * Réception d'un achat : quantités reçues par ligne (unité de la ligne). Entrée en stock en
     * unités de base, coût moyen pondéré du produit recalculé, statut de l'achat mis à jour.
     *
     * @param  array<int, float>  $received  identifiant de ligne → quantité reçue maintenant
     */
    public static function receive(Purchase $purchase, array $received): void
    {
        if (! $purchase->canReceive()) {
            throw new StockException(__('Cet achat ne peut plus être réceptionné.'));
        }
        DB::transaction(function () use ($purchase, $received) {
            $any = false;
            foreach ($purchase->lines()->lockForUpdate()->get() as $line) {
                $qty = round(min((float) ($received[$line->id] ?? 0), $line->remaining()), 3);
                if ($qty <= 0) {
                    continue;
                }
                $any = true;
                $product = Product::withTrashed()->lockForUpdate()->findOrFail($line->product_id);
                $base = round($qty * (float) $line->factor, 3);
                $unitCost = (float) $line->factor > 0 ? (float) $line->unit_cost / (float) $line->factor : (float) $line->unit_cost;
                if ($product->track_stock) {
                    // Coût moyen pondéré : (stock × coût actuel + entrée × coût d'achat) / nouveau stock.
                    $onHand = max(0, (float) StockRow::query()->where('product_id', $product->id)->sum('quantity'));
                    $total = $onHand + $base;
                    $product->cost_price = $total > 0 ? round(($onHand * (float) $product->cost_price + $base * $unitCost) / $total, 4) : $unitCost;
                    $product->saveQuietly();
                    self::move($product, $purchase->location_id, $base, StockMovement::PURCHASE, $purchase, $unitCost);
                }
                $line->update(['received_quantity' => round((float) $line->received_quantity + $qty, 3)]);
            }
            if (! $any) {
                throw new StockException(__('Indiquez au moins une quantité reçue.'));
            }
            $complete = $purchase->lines()->get()->every(fn ($l) => $l->remaining() <= 0);
            $purchase->update(['status' => $complete ? Purchase::RECEIVED : Purchase::PARTIAL, 'received_at' => now()]);
        });
    }

    /** Valide un transfert : sortie du magasin d'origine, entrée dans le magasin de destination. */
    public static function transfer(Transfer $transfer): void
    {
        if ($transfer->status !== Transfer::DRAFT) {
            throw new StockException(__('Ce transfert est déjà validé ou annulé.'));
        }
        DB::transaction(function () use ($transfer) {
            foreach ($transfer->lines()->with('product')->get() as $line) {
                $available = (float) (StockRow::query()->where(['product_id' => $line->product_id, 'location_id' => $transfer->from_location_id])->lockForUpdate()->value('quantity') ?? 0);
                if ($line->product->track_stock && $available < (float) $line->quantity) {
                    throw new StockException(__('Stock insuffisant pour « :product » : :available disponible(s).', ['product' => $line->product->name, 'available' => Money::quantity($available)]));
                }
                self::move($line->product, $transfer->from_location_id, -(float) $line->quantity, StockMovement::TRANSFER_OUT, $transfer);
                self::move($line->product, $transfer->to_location_id, (float) $line->quantity, StockMovement::TRANSFER_IN, $transfer);
            }
            $transfer->update(['status' => Transfer::DONE, 'done_at' => now()]);
        });
    }

    /** Valide un inventaire : chaque quantité comptée devient le stock du magasin (ajustement). */
    public static function applyCount(StockCount $count): int
    {
        if ($count->status !== StockCount::DRAFT) {
            throw new StockException(__('Cet inventaire est déjà validé.'));
        }

        return DB::transaction(function () use ($count) {
            $changed = 0;
            foreach ($count->lines()->with('product')->get() as $line) {
                if ($line->counted === null) {
                    continue;
                }
                $current = (float) (StockRow::query()->where(['product_id' => $line->product_id, 'location_id' => $count->location_id])->value('quantity') ?? 0);
                $line->update(['expected' => $current]);
                if (self::set($line->product, $count->location_id, (float) $line->counted, StockMovement::ADJUSTMENT, $count, __('Inventaire :number', ['number' => $count->number]))) {
                    $changed++;
                }
            }
            $count->update(['status' => StockCount::DONE, 'done_at' => now()]);

            return $changed;
        });
    }

    /** Stock recalculé depuis le journal, comparé à shop_stocks : liste des écarts. */
    public static function check(): array
    {
        $journal = StockMovement::query()->selectRaw('product_id, location_id, SUM(quantity) as total')->groupBy('product_id', 'location_id')->get()
            ->keyBy(fn ($r) => $r->product_id.'-'.$r->location_id);
        $issues = [];
        foreach (StockRow::query()->get() as $row) {
            $expected = round((float) ($journal[$row->product_id.'-'.$row->location_id]->total ?? 0), 3);
            if (abs($expected - (float) $row->quantity) > 0.0005) {
                $issues[] = ['product_id' => $row->product_id, 'location_id' => $row->location_id, 'stock' => (float) $row->quantity, 'journal' => $expected];
            }
        }

        return $issues;
    }

    private static function sourceType(Model $source): string
    {
        return match (true) {
            $source instanceof Purchase => 'purchase',
            $source instanceof Transfer => 'transfer',
            $source instanceof StockCount => 'count',
            $source instanceof Location => 'location',
            $source instanceof Models\Sale => 'sale',
            default => class_basename($source),
        };
    }
}
