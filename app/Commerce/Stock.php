<?php

namespace App\Commerce;

use App\Commerce\Models\Location;
use App\Commerce\Models\Lot;
use App\Commerce\Models\Product;
use App\Commerce\Models\Purchase;
use App\Commerce\Models\ShopLog;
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
     * (service) n'est pas mouvementé. Retour : le (premier) mouvement, ou null.
     *
     * Lots (option « lots », produit suivi par lot) : $lot = ['number' => …, 'expires_at' => …]
     * pour une entrée, ou ['ids' => [lots à prendre d'abord]] ; sinon une entrée va au lot sans
     * numéro et une sortie prend les lots qui périment le plus tôt (FEFO), un mouvement par lot.
     */
    public static function move(Product $product, int $locationId, float $quantity, string $type, ?Model $source = null, ?float $unitCost = null, ?string $note = null, ?int $userId = null, ?array $lot = null): ?StockMovement
    {
        return self::moveAll($product, $locationId, $quantity, $type, $source, $unitCost, $note, $userId, $lot)[0] ?? null;
    }

    /** Comme move(), avec tous les mouvements écrits (un par lot touché). */
    public static function moveAll(Product $product, int $locationId, float $quantity, string $type, ?Model $source = null, ?float $unitCost = null, ?string $note = null, ?int $userId = null, ?array $lot = null): array
    {
        $quantity = round($quantity, 3);
        if ($product->isModel()) {
            throw new StockException(__('« :name » a des variantes : le stock se gère par variante.', ['name' => $product->name]));
        }
        if (! $product->track_stock || $quantity == 0.0) {
            return [];
        }

        return DB::transaction(function () use ($product, $locationId, $quantity, $type, $source, $unitCost, $note, $userId, $lot) {
            $row = StockRow::query()->where(['product_id' => $product->id, 'location_id' => $locationId])->lockForUpdate()->first()
                ?? StockRow::create(['product_id' => $product->id, 'location_id' => $locationId, 'quantity' => 0]);
            $before = (float) $row->quantity;
            $row->update(['quantity' => round($before + $quantity, 3)]);
            $write = function (float $qty, ?int $lotId, float $balance) use ($product, $locationId, $type, $source, $unitCost, $note, $userId) {
                return StockMovement::create([
                    'product_id' => $product->id, 'location_id' => $locationId, 'lot_id' => $lotId, 'type' => $type,
                    'quantity' => $qty, 'balance' => $balance, 'unit_cost' => $unitCost ?? (float) $product->cost_price,
                    'source_type' => $source ? self::sourceType($source) : null, 'source_id' => $source?->getKey(),
                    'user_id' => $userId ?? auth()->id(), 'note' => $note,
                ]);
            };
            if (! Lots::tracked($product)) {
                return [$write($quantity, null, round($before + $quantity, 3))];
            }
            $movements = [];
            $balance = $before;
            foreach (Lots::split($product, $locationId, $quantity, $before, $lot) as [$lotId, $qty]) {
                $balance = round($balance + $qty, 3);
                $movements[] = $write($qty, $lotId, $balance);
            }

            return $movements;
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
     * @param  array<int, array{number?: ?string, expires_at?: ?string}>  $lots  ligne → lot reçu
     * @param  array<int, array<int, string>>  $serials  ligne → numéros de série reçus
     */
    public static function receive(Purchase $purchase, array $received, array $lots = [], array $serials = []): void
    {
        if (! $purchase->canReceive()) {
            throw new StockException(__('Cet achat ne peut plus être réceptionné.'));
        }
        DB::transaction(function () use ($purchase, $received, $lots, $serials) {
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
                    self::move($product, $purchase->location_id, $base, StockMovement::PURCHASE, $purchase, $unitCost, null, null, $lots[$line->id] ?? null);
                    Serials::receive($product, $purchase, $serials[$line->id] ?? [], $base);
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

    /**
     * Clôture un achat livré en partie : le reste ne viendra pas. Sa valeur (hors taxe + taxe, comme
     * un retour) est retirée de la dette envers le fournisseur ; le stock ne bouge pas. Rend ce montant.
     */
    public static function closePurchase(Purchase $purchase): float
    {
        return DB::transaction(function () use ($purchase) {
            $purchase = Purchase::query()->lockForUpdate()->findOrFail($purchase->id);
            if (! $purchase->canClose()) {
                throw new StockException(__('Seul un achat livré en partie peut être clôturé.'));
            }
            $subtotal = $tax = 0.0;
            foreach ($purchase->lines()->get() as $line) {
                $total = Money::round($line->remaining() * (float) $line->unit_cost);
                $subtotal += $total;
                $tax += $total * (float) $line->tax_rate / 100;
            }
            $value = Money::round(Money::round($subtotal) + Money::round($tax));
            $purchase->update(['status' => Purchase::RECEIVED, 'closed_at' => now(), 'unreceived_total' => $value]);
            ShopLog::record('purchase.closed', $purchase, ['unreceived' => $value]);

            return $value;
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
                // Chaque lot sorti entre sous le même numéro et la même date dans le magasin d'arrivée.
                foreach (self::moveAll($line->product, $transfer->from_location_id, -(float) $line->quantity, StockMovement::TRANSFER_OUT, $transfer) as $out) {
                    $from = $out->lot_id ? Lot::query()->find($out->lot_id) : null;
                    self::move($line->product, $transfer->to_location_id, -(float) $out->quantity, StockMovement::TRANSFER_IN, $transfer, null, null, null,
                        $from ? ['number' => $from->number, 'expires_at' => $from->expires_at?->toDateString()] : null);
                }
                Serials::transfer($line->product, $transfer->from_location_id, $transfer->to_location_id, (int) round((float) $line->quantity));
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
                // Boutique ouverte pendant l'inventaire : ventes et réceptions faites après le comptage
                // de la ligne s'ajoutent au chiffre compté (elles ne sont pas effacées).
                $since = $line->counted_at ?? $count->created_at;
                $after = $since ? (float) StockMovement::query()->where(['product_id' => $line->product_id, 'location_id' => $count->location_id])
                    ->where('created_at', '>', $since)->sum('quantity') : 0.0;
                $target = round((float) $line->counted + $after, 3);
                $line->update(['expected' => round($current - $after, 3)]);
                if (self::set($line->product, $count->location_id, $target, StockMovement::ADJUSTMENT, $count, __('Inventaire :number', ['number' => $count->number]))) {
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
        // Lots : leur somme égale le stock du magasin, et chaque lot égale ses mouvements.
        if (Commerce::feature('lots')) {
            $tracked = Product::query()->where('track_lots', true)->pluck('id');
            $lotSums = Lot::query()->whereIn('product_id', $tracked)->selectRaw('product_id, location_id, SUM(quantity) as total')->groupBy('product_id', 'location_id')->get()
                ->keyBy(fn ($r) => $r->product_id.'-'.$r->location_id);
            foreach (StockRow::query()->whereIn('product_id', $tracked)->get() as $row) {
                $lots = round((float) ($lotSums[$row->product_id.'-'.$row->location_id]->total ?? 0), 3);
                if ($lotSums->has($row->product_id.'-'.$row->location_id) && abs($lots - (float) $row->quantity) > 0.0005) {
                    $issues[] = ['product_id' => $row->product_id, 'location_id' => $row->location_id, 'stock' => (float) $row->quantity, 'lots' => $lots];
                }
            }
            $byLot = StockMovement::query()->whereNotNull('lot_id')->selectRaw('lot_id, SUM(quantity) as total')->groupBy('lot_id')->pluck('total', 'lot_id');
            foreach (Lot::query()->whereIn('id', $byLot->keys())->get() as $lot) {
                // Le lot sans numéro reçoit aussi le stock d'avant l'activation (sans mouvement) : seul un lot numéroté est contrôlé.
                if ($lot->number !== null && abs(round((float) $byLot[$lot->id], 3) - (float) $lot->quantity) > 0.0005) {
                    $issues[] = ['product_id' => $lot->product_id, 'location_id' => $lot->location_id, 'lot_id' => $lot->id, 'stock' => (float) $lot->quantity, 'journal' => round((float) $byLot[$lot->id], 3)];
                }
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
            $source instanceof Models\SupplierReturn => 'supplier_return',
            default => class_basename($source),
        };
    }
}
