<?php

namespace App\Commerce\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Ligne d'un document de vente : libellé, conditionnement et facteur figés, montants calculés par le serveur. */
#[Fillable(['sale_id', 'product_id', 'packaging_id', 'source_line_id', 'label', 'factor', 'quantity', 'returned_quantity', 'unit_price', 'discount', 'points_discount', 'tax_rate', 'tax', 'total', 'unit_cost', 'serials'])]
class SaleLine extends Model
{
    public $timestamps = false;

    protected $table = 'shop_sale_lines';

    protected function casts(): array
    {
        return [
            'serials' => 'array', 'factor' => 'float', 'quantity' => 'float', 'returned_quantity' => 'float', 'unit_price' => 'decimal:2',
            'discount' => 'decimal:2', 'points_discount' => 'decimal:2', 'tax_rate' => 'decimal:2', 'tax' => 'decimal:2', 'total' => 'decimal:2', 'unit_cost' => 'float',
        ];
    }

    /** Quantité encore remboursable par avoir. */
    public function returnable(): float
    {
        return max(0, round($this->quantity - $this->returned_quantity, 3));
    }

    public function sale(): BelongsTo
    {
        return $this->belongsTo(Sale::class);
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
