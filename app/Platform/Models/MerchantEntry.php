<?php

namespace App\Platform\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Écriture du grand livre d'un marchand (immuable, signée), écrite seulement par App\Platform\Merchants\MerchantLedger. */
#[Fillable(['merchant_id', 'currency', 'amount', 'kind', 'unique_key', 'merchant_payment_id', 'merchant_transfer_id', 'note', 'operator_id', 'available_at'])]
class MerchantEntry extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'platform_merchant_entries';

    protected function casts(): array
    {
        return ['amount' => 'integer', 'available_at' => 'datetime'];
    }

    protected static function booted(): void
    {
        static::updating(fn () => throw new \LogicException('Le grand livre des marchands est immuable : passez une écriture inverse.'));
        static::deleting(fn () => throw new \LogicException('Le grand livre des marchands est immuable : passez une écriture inverse.'));
    }

    public function label(): string
    {
        return match ($this->kind) {
            'payment' => __('Vente encaissée'),
            'fee' => __('Commission'),
            'refund' => __('Remboursement'),
            'payout' => __('Reversement'),
            'reversal' => __('Annulation d’un envoi'),
            'adjustment' => __('Correction'),
            default => $this->kind,
        };
    }

    public function merchant(): BelongsTo
    {
        return $this->belongsTo(Merchant::class);
    }

    public function payment(): BelongsTo
    {
        return $this->belongsTo(MerchantPayment::class, 'merchant_payment_id');
    }

    public function operator(): BelongsTo
    {
        return $this->belongsTo(Operator::class);
    }
}
