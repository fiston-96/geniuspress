<?php

namespace App\Commerce\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Tarif (détail, demi-gros, gros…) : prix fixés par produit et par quantité, sinon une remise en %
 * sur le prix du catalogue. Attribué à des clients ; le tarif « par défaut » vaut pour les autres.
 */
#[Fillable(['name', 'discount', 'is_default', 'is_active'])]
class PriceList extends Model
{
    protected $table = 'shop_price_lists';

    protected static function booted(): void
    {
        static::saved(fn () => \App\Commerce\Pricing::flush());
        static::deleted(fn () => \App\Commerce\Pricing::flush());
    }

    protected function casts(): array
    {
        return ['discount' => 'decimal:2', 'is_default' => 'boolean', 'is_active' => 'boolean'];
    }

    public function items(): HasMany
    {
        return $this->hasMany(PriceListItem::class)->orderBy('product_id')->orderBy('min_quantity');
    }

    public function customers(): HasMany
    {
        return $this->hasMany(Customer::class);
    }
}
