<?php

namespace App\Commerce\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Quantité d'un produit dans un magasin ; modifiée seulement par App\Commerce\Stock. */
#[Fillable(['product_id', 'location_id', 'quantity'])]
class Stock extends Model
{
    use UsesShopConnection;

    protected $table = 'shop_stocks';

    protected function casts(): array
    {
        return ['quantity' => 'decimal:3'];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class)->withTrashed();
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }
}
