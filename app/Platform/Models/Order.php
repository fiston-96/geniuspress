<?php

namespace App\Platform\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['number', 'customer_id', 'status', 'total', 'currency', 'paid_at', 'processed_at', 'canceled_at', 'cancel_reason', 'refunded'])]
class Order extends Model
{
    protected $table = 'platform_orders';

    protected function casts(): array
    {
        return ['paid_at' => 'datetime', 'processed_at' => 'datetime', 'canceled_at' => 'datetime', 'terms_accepted_at' => 'datetime', 'total' => 'integer', 'refunded' => 'integer'];
    }

    public function getRouteKeyName(): string
    {
        return 'number';
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function refunds(): HasMany
    {
        return $this->hasMany(Refund::class);
    }

    /** À traiter : argent reçu à examiner, ou commande payée non livrée. */
    public function scopeNeedingAttention(Builder $query): Builder
    {
        return $query->where(fn ($q) => $q->whereHas('payments', fn ($p) => $p->whereIn('review', Payment::TO_REVIEW))
            ->orWhere(fn ($p) => $p->where('status', 'paid')->whereHas('items', fn ($i) => $i->whereNull('fulfilled_at')->whereNotNull('error'))));
    }

    public function isPaid(): bool
    {
        return $this->status === 'paid';
    }

    /** Payée un jour, même remboursée depuis : sa facture reste consultable. */
    public function wasPaid(): bool
    {
        return in_array($this->status, ['paid', 'refunded'], true);
    }

    /** Paiement qui a réglé la commande (pas un encaissement en trop). */
    public function settledBy(): ?Payment
    {
        return $this->payments()->where('status', 'succeeded')->whereNull('review')->latest('id')->first();
    }

    /** « failed » : une ligne non livrée ; « preparing » : service préparé par l'équipe ; sinon « delivered ». */
    public function deliveryState(): string
    {
        if ($this->items()->whereNull('fulfilled_at')->exists()) {
            return 'failed';
        }

        return Service::query()->where('order_id', $this->id)->whereNotNull('pending_action')->exists() ? 'preparing' : 'delivered';
    }
}
