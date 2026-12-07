<?php

namespace App\Commerce\Models;

use App\Models\Media;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

/**
 * Produit (ou service, sans suivi de stock). Prix de vente par unité de base ; coût moyen
 * pondéré recalculé à chaque réception (App\Commerce\Stock). Conditionnements : packagings().
 */
#[Fillable(['category_id', 'unit_id', 'name', 'slug', 'sku', 'barcode', 'description', 'media_id', 'sale_price', 'tax_rate', 'track_stock', 'min_stock', 'is_active', 'online', 'featured', 'compare_price', 'gallery', 'parent_id', 'variant_options', 'variant_values', 'track_lots', 'track_serials'])]
class Product extends Model
{
    use SoftDeletes;
    use UsesShopConnection;

    protected $table = 'shop_products';

    protected function casts(): array
    {
        return [
            'sale_price' => 'decimal:2',
            'cost_price' => 'decimal:4',
            'tax_rate' => 'decimal:2',
            'min_stock' => 'decimal:3',
            'track_stock' => 'boolean',
            'is_active' => 'boolean',
            'online' => 'boolean',
            'featured' => 'boolean',
            'compare_price' => 'decimal:2',
            'gallery' => 'array',
            'variant_options' => 'array',
            'variant_values' => 'array',
            'track_lots' => 'boolean',
            'track_serials' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (Product $product) {
            if (! $product->slug || $product->isDirty('slug')) {
                $product->slug = self::uniqueSlug($product->slug ?: $product->name, $product->id);
            }
        });
    }

    public static function uniqueSlug(string $source, ?int $ignore = null): string
    {
        $base = Str::limit(Str::slug($source), 180, '') ?: 'produit';
        $slug = $base;
        for ($i = 2; static::withTrashed()->where('slug', $slug)->when($ignore, fn ($q) => $q->whereKeyNot($ignore))->exists(); $i++) {
            $slug = $base.'-'.$i;
        }

        return $slug;
    }

    /** Vendables et stockables : tout sauf les modèles à variantes. */
    public function scopeSellable(Builder $query): Builder
    {
        return $query->whereNull('variant_options');
    }

    /** Modèle à variantes (« T-shirt ») : ni vendu ni stocké, ses variantes le sont. */
    public function isModel(): bool
    {
        return ! empty($this->variant_options);
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function variants(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('id');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /** Recherche par nom, référence ou code-barres (produit ou conditionnement). */
    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        $term = trim((string) $term);
        if ($term === '') {
            return $query;
        }
        $like = '%'.str_replace(['%', '_'], ['\%', '\_'], $term).'%';

        return $query->where(fn ($q) => $q->where('name', 'like', $like)->orWhere('sku', $term)->orWhere('barcode', $term)
            ->orWhereHas('packagings', fn ($p) => $p->where('barcode', $term)));
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    public function media(): BelongsTo
    {
        return $this->belongsTo(Media::class);
    }

    public function packagings(): HasMany
    {
        return $this->hasMany(Packaging::class)->orderBy('quantity');
    }

    public function stocks(): HasMany
    {
        return $this->hasMany(Stock::class);
    }

    public function movements(): HasMany
    {
        return $this->hasMany(StockMovement::class)->latest('id');
    }

    /** Stock total, ou d'un magasin. */
    public function stockAt(?int $locationId = null): float
    {
        $stocks = $this->relationLoaded('stocks') ? $this->stocks : $this->stocks()->get();

        return (float) ($locationId ? $stocks->where('location_id', $locationId)->sum('quantity') : $stocks->sum('quantity'));
    }

    public function isLow(?float $quantity = null): bool
    {
        return $this->track_stock && $this->min_stock !== null && ($quantity ?? $this->stockAt()) <= (float) $this->min_stock;
    }
}
