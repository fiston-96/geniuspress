<?php

namespace App\Commerce\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Numéro de série d'un produit : en stock (magasin), vendu (ligne de vente) ou rendu au fournisseur. */
#[Fillable(['product_id', 'serial', 'status', 'location_id', 'purchase_id', 'sale_line_id'])]
class Serial extends Model
{
    public const IN_STOCK = 'in_stock';
    public const SOLD = 'sold';
    public const RETURNED = 'returned';

    protected $table = 'shop_serials';

    public static function statusLabels(): array
    {
        return [self::IN_STOCK => __('En stock'), self::SOLD => __('Vendu'), self::RETURNED => __('Rendu au fournisseur')];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class)->withTrashed();
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    public function purchase(): BelongsTo
    {
        return $this->belongsTo(Purchase::class);
    }

    public function saleLine(): BelongsTo
    {
        return $this->belongsTo(SaleLine::class);
    }
}
