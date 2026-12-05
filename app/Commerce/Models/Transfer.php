<?php

namespace App\Commerce\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Transfert de marchandise entre deux magasins ou dépôts. */
#[Fillable(['number', 'from_location_id', 'to_location_id', 'status', 'note', 'user_id', 'done_at'])]
class Transfer extends Model
{
    public const DRAFT = 'draft';
    public const DONE = 'done';
    public const CANCELLED = 'cancelled';

    /** État connu du modèle dès sa création (la valeur par défaut de la base n'est pas relue). */
    protected $attributes = ['status' => self::DRAFT];

    protected $table = 'shop_transfers';

    protected function casts(): array
    {
        return ['done_at' => 'datetime'];
    }

    public function from(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'from_location_id');
    }

    public function to(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'to_location_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function lines(): HasMany
    {
        return $this->hasMany(TransferLine::class)->orderBy('id');
    }
}
