<?php

namespace App\Commerce\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Unité de base d'un produit (pièce, kg, litre…) ; « decimals » = chiffres après la virgule permis. */
#[Fillable(['name', 'symbol', 'decimals'])]
class Unit extends Model
{
    use UsesShopConnection;

    protected $table = 'shop_units';

    protected function casts(): array
    {
        return ['decimals' => 'integer'];
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    /** Unités créées à l'activation de la boutique. */
    public static function defaults(): array
    {
        return [
            ['name' => __('Pièce'), 'symbol' => __('pce'), 'decimals' => 0],
            ['name' => __('Kilogramme'), 'symbol' => 'kg', 'decimals' => 3],
            ['name' => __('Litre'), 'symbol' => 'L', 'decimals' => 3],
            ['name' => __('Mètre'), 'symbol' => 'm', 'decimals' => 2],
        ];
    }
}
