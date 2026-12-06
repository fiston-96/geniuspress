<?php

namespace App\Commerce\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Prix d'un produit (ou d'un conditionnement) dans un tarif, à partir d'une quantité. */
#[Fillable(['price_list_id', 'product_id', 'packaging_id', 'min_quantity', 'price'])]
class PriceListItem extends Model
{
    public $timestamps = false;

    protected $table = 'shop_price_list_items';

    protected static function booted(): void
    {
        static::saved(fn () => \App\Commerce\Pricing::flush());
        static::deleted(fn () => \App\Commerce\Pricing::flush());
    }

    protected function casts(): array
    {
        return ['min_quantity' => 'decimal:3', 'price' => 'decimal:2'];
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
