<?php

namespace App\Commerce\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Ligne d'achat : quantité dans l'unité de la ligne (conditionnement), « factor » unités de base chacune. */
#[Fillable(['purchase_id', 'product_id', 'packaging_id', 'label', 'factor', 'quantity', 'received_quantity', 'returned_quantity', 'unit_cost', 'tax_rate', 'total'])]
class PurchaseLine extends Model
{
    protected $table = 'shop_purchase_lines';

    protected function casts(): array
    {
        return [
            'factor' => 'decimal:3', 'quantity' => 'decimal:3', 'received_quantity' => 'decimal:3', 'returned_quantity' => 'decimal:3',
            'unit_cost' => 'decimal:2', 'tax_rate' => 'decimal:2', 'total' => 'decimal:2',
        ];
    }

    public function remaining(): float
    {
        return max(0, round((float) $this->quantity - (float) $this->received_quantity, 3));
    }

    /** Quantité reçue qui peut encore être rendue au fournisseur. */
    public function returnable(): float
    {
        return max(0, round((float) $this->received_quantity - (float) $this->returned_quantity, 3));
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class)->withTrashed();
    }

    public function packaging(): BelongsTo
    {
        return $this->belongsTo(Packaging::class);
    }
}
