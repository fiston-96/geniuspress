<?php

namespace App\Commerce\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Conditionnement d'un produit (« Carton de 24 », « Sac de 25 kg ») : « quantity » unités de
 * base, un code-barres et un prix propres. Le stock reste compté en unités de base.
 */
#[Fillable(['product_id', 'name', 'quantity', 'barcode', 'sale_price', 'is_purchase_default', 'is_sale_default'])]
class Packaging extends Model
{
    protected $table = 'shop_packagings';

    protected function casts(): array
    {
        return [
            'quantity' => 'decimal:3',
            'sale_price' => 'decimal:2',
            'is_purchase_default' => 'boolean',
            'is_sale_default' => 'boolean',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class)->withTrashed();
    }

    /** Prix de vente : le sien, sinon quantité × prix unitaire du produit. */
    public function price(): float
    {
        return $this->sale_price !== null ? (float) $this->sale_price : round((float) $this->quantity * (float) $this->product->sale_price, 2);
    }
}
