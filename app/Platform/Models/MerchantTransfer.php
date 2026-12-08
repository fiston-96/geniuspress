<?php

namespace App\Platform\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Argent qui sort du compte CinetPay de GeniusPress : reversement au marchand ou remboursement d'un acheteur. */
#[Fillable(['merchant_id', 'merchant_payment_id', 'type', 'amount', 'currency', 'destination', 'reason', 'status', 'gateway_reference', 'gateway_transaction', 'transfer_reference', 'note', 'operator_id', 'processed_at'])]
class MerchantTransfer extends Model
{
    public const PAYOUT = 'payout';

    public const REFUND = 'refund';

    protected $table = 'platform_merchant_transfers';

    protected $attributes = ['status' => 'requested'];

    protected function casts(): array
    {
        return ['amount' => 'integer', 'destination' => 'encrypted:array', 'processed_at' => 'datetime'];
    }

    public function typeLabel(): string
    {
        return $this->type === self::REFUND ? __('Remboursement') : __('Reversement');
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            'requested' => __('Demandé'),
            'sending' => __('Envoi en cours'),
            'paid' => __('Envoyé'),
            'rejected' => __('Refusé'),
            default => $this->status,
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
