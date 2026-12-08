<?php

namespace App\Platform\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Tentative de paiement d'une commande auprès d'un prestataire. */
#[Fillable(['order_id', 'gateway', 'method', 'operator', 'phone', 'reference', 'gateway_reference', 'status', 'amount', 'currency', 'failure', 'country', 'original_amount', 'original_currency', 'awaiting', 'review', 'checked_at'])]
class Payment extends Model
{
    protected $table = 'platform_payments';

    /** Argent reçu qui demande une décision de l'exploitant (« settled » : réglé). */
    public const TO_REVIEW = ['duplicate', 'canceled', 'mismatch'];

    protected function casts(): array
    {
        return ['amount' => 'integer', 'original_amount' => 'integer', 'checked_at' => 'datetime'];
    }

    public function getRouteKeyName(): string
    {
        return 'reference';
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function needsReview(): bool
    {
        return in_array($this->review, self::TO_REVIEW, true);
    }

    public static function toReview(): \Illuminate\Database\Eloquent\Builder
    {
        return self::query()->whereIn('review', self::TO_REVIEW);
    }
}
