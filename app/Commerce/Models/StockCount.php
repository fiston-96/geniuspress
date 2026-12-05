<?php

namespace App\Commerce\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Inventaire d'un magasin : quantités comptées → ajustements de stock à la validation. */
#[Fillable(['number', 'location_id', 'status', 'note', 'user_id', 'done_at'])]
class StockCount extends Model
{
    public const DRAFT = 'draft';
    public const DONE = 'done';

    /** État connu du modèle dès sa création (la valeur par défaut de la base n'est pas relue). */
    protected $attributes = ['status' => self::DRAFT];

    protected $table = 'shop_counts';

    protected function casts(): array
    {
        return ['done_at' => 'datetime'];
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function lines(): HasMany
    {
        return $this->hasMany(StockCountLine::class, 'count_id')->orderBy('id');
    }
}
