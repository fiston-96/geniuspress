<?php

namespace App\Commerce\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/** Caisse d'un magasin. Une seule session ouverte à la fois. */
#[Fillable(['location_id', 'name', 'is_active'])]
class Register extends Model
{
    protected $table = 'shop_registers';

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    public function sessions(): HasMany
    {
        return $this->hasMany(RegisterSession::class)->latest('id');
    }

    public function openSession(): HasOne
    {
        return $this->hasOne(RegisterSession::class)->whereNull('closed_at')->latestOfMany();
    }
}
