<?php

namespace App\Commerce\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/** Catégorie de produits (arborescence). */
#[Fillable(['parent_id', 'name', 'slug', 'description', 'media_id', 'position', 'commission_rate'])]
class Category extends Model
{
    use UsesShopConnection;

    protected $table = 'shop_categories';

    protected static function booted(): void
    {
        static::saving(function (Category $category) {
            $category->slug = self::uniqueSlug($category->slug ?: $category->name, $category->id);
        });
    }

    public static function uniqueSlug(string $source, ?int $ignore = null): string
    {
        $base = Str::limit(Str::slug($source), 120, '') ?: 'categorie';
        $slug = $base;
        for ($i = 2; static::query()->where('slug', $slug)->when($ignore, fn ($q) => $q->whereKeyNot($ignore))->exists(); $i++) {
            $slug = $base.'-'.$i;
        }

        return $slug;
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('position')->orderBy('name');
    }

    public function media(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Media::class);
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    /** Nom avec ses parents (« Boissons › Jus »). */
    public function path(): string
    {
        $names = [$this->name];
        $seen = [$this->id];
        for ($p = $this->parent; $p && ! in_array($p->id, $seen, true); $p = $p->parent) {
            array_unshift($names, $p->name);
            $seen[] = $p->id;
        }

        return implode(' › ', $names);
    }
}
