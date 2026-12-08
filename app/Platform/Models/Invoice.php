<?php

namespace App\Platform\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/** Facture émise : jamais modifiée ni supprimée (App\Platform\Invoices\Invoices). */
class Invoice extends Model
{
    protected $table = 'platform_invoices';

    protected $guarded = ['id'];

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Une facture émise ne se modifie pas.'));
        static::deleting(fn () => throw new LogicException('Une facture émise ne se supprime pas.'));
    }

    protected function casts(): array
    {
        return ['data' => 'array', 'issued_at' => 'datetime', 'total' => 'integer'];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
}
