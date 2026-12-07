<?php

namespace App\Commerce\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Magasin (point de vente) ou dépôt : chacun a son stock. */
#[Fillable(['name', 'type', 'address', 'phone', 'is_active'])]
class Location extends Model
{
    use UsesShopConnection;

    public const STORE = 'store';
    public const WAREHOUSE = 'warehouse';
    public const TYPES = [self::STORE, self::WAREHOUSE];

    protected $table = 'shop_locations';

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public static function typeLabels(): array
    {
        return [self::STORE => __('Magasin'), self::WAREHOUSE => __('Dépôt')];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function stocks(): HasMany
    {
        return $this->hasMany(Stock::class);
    }
}
