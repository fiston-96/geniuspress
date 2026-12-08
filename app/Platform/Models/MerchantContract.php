<?php

namespace App\Platform\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Contrat accepté par un marchand : texte exact et conditions, jamais modifié. */
#[Fillable(['merchant_id', 'hash', 'locale', 'text', 'rate_bps', 'hold_days', 'name', 'ip'])]
class MerchantContract extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'platform_merchant_contracts';

    protected function casts(): array
    {
        return ['rate_bps' => 'integer', 'hold_days' => 'integer'];
    }

    protected static function booted(): void
    {
        static::updating(fn () => throw new \LogicException('Un contrat accepté ne se modifie pas.'));
        static::deleting(fn () => throw new \LogicException('Un contrat accepté ne se modifie pas.'));
    }

    public function merchant(): BelongsTo
    {
        return $this->belongsTo(Merchant::class);
    }
}
