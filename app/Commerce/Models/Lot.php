<?php

namespace App\Commerce\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Lot d'un produit dans un magasin (option « lots ») : numéro, date de péremption, quantité.
 * Le lot sans numéro ni date porte le stock entré sans lot. Écrit seulement par App\Commerce\Stock.
 */
#[Fillable(['product_id', 'location_id', 'number', 'expires_at', 'quantity'])]
class Lot extends Model
{
    protected $table = 'shop_lots';

    protected function casts(): array
    {
        return ['expires_at' => 'date', 'quantity' => 'decimal:3'];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class)->withTrashed();
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    public function isExpired(): bool
    {
        return $this->expires_at !== null && $this->expires_at->lt(today());
    }

    public function label(): string
    {
        $parts = array_filter([$this->number, $this->expires_at ? __('exp. :date', ['date' => $this->expires_at->format('d/m/Y')]) : null]);

        return $parts ? implode(' · ', $parts) : __('Sans lot');
    }
}
