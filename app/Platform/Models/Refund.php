<?php

namespace App\Platform\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/** Remboursement enregistré, avec son avoir si la commande avait une facture : jamais modifié ni supprimé. */
class Refund extends Model
{
    protected $table = 'platform_refunds';

    protected $guarded = ['id'];

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Un remboursement enregistré ne se modifie pas.'));
        static::deleting(fn () => throw new LogicException('Un remboursement enregistré ne se supprime pas.'));
    }

    protected function casts(): array
    {
        return ['data' => 'array', 'amount' => 'integer', 'extra' => 'boolean'];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }

    public function operator(): BelongsTo
    {
        return $this->belongsTo(Operator::class);
    }
}
