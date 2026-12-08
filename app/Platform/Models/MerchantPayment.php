<?php

namespace App\Platform\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Vente d'une boutique payée sur le compte CinetPay de GeniusPress (App\Platform\Merchants\MerchantPayments). */
#[Fillable(['merchant_id', 'license_id', 'reference', 'order_key', 'order_number', 'country', 'amount', 'fee', 'currency', 'status', 'refunded', 'buyer_name', 'buyer_email', 'checkout_url', 'notify_url', 'checked_at', 'paid_at'])]
class MerchantPayment extends Model
{
    protected $table = 'platform_merchant_payments';

    protected function casts(): array
    {
        return ['amount' => 'integer', 'fee' => 'integer', 'refunded' => 'integer', 'checked_at' => 'datetime', 'paid_at' => 'datetime'];
    }

    /** Reste remboursable à l'acheteur. */
    public function refundable(): int
    {
        return $this->status === 'succeeded' ? max(0, $this->amount - $this->refunded) : 0;
    }

    public function merchant(): BelongsTo
    {
        return $this->belongsTo(Merchant::class);
    }

    public function license(): BelongsTo
    {
        return $this->belongsTo(License::class);
    }
}
