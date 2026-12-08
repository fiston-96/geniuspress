<?php

namespace App\Commerce\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Commande passée sur le site (App\Commerce\Online\Orders). Prix, taxes et frais figés au moment
 * de la commande ; une commande confirmée devient une facture validée (sale_id).
 */
class Order extends Model
{
    use UsesShopConnection;

    public const NEW = 'new';

    public const CONFIRMED = 'confirmed';

    public const READY = 'ready';

    public const COMPLETED = 'completed';

    public const CANCELLED = 'cancelled';

    public const STATUSES = [self::NEW, self::CONFIRMED, self::READY, self::COMPLETED, self::CANCELLED];

    public const UNPAID = 'unpaid';

    public const PAID = 'paid';

    public const REFUNDED = 'refunded';

    public const DELIVERY = 'delivery';

    public const PICKUP = 'pickup';

    protected $table = 'shop_orders';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'prices_include_tax' => 'boolean',
            'subtotal' => 'decimal:2',
            'discount_total' => 'decimal:2',
            'tax_total' => 'decimal:2',
            'shipping_fee' => 'decimal:2',
            'total' => 'decimal:2',
            'payment_data' => 'array',
            'paid_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    public static function statusLabels(): array
    {
        return [
            self::NEW => __('Nouvelle'),
            self::CONFIRMED => __('Confirmée'),
            self::READY => __('Prête ou expédiée'),
            self::COMPLETED => __('Terminée'),
            self::CANCELLED => __('Annulée'),
        ];
    }

    public function statusLabel(): string
    {
        return self::statusLabels()[$this->status] ?? $this->status;
    }

    /** Ouverte : ni terminée ni annulée. */
    public function isOpen(): bool
    {
        return in_array($this->status, [self::NEW, self::CONFIRMED, self::READY], true);
    }

    public function isPaid(): bool
    {
        return $this->payment_status === self::PAID;
    }

    /** Une demande de paiement attend la validation du client sur son téléphone. */
    public function paymentPending(): bool
    {
        return ! $this->isPaid() && ($this->payment_data['state'] ?? null) === 'pending';
    }

    /** Commandes dont le stock est encore réservé : ouvertes et pas encore facturées. */
    public function scopeReserving(Builder $query): Builder
    {
        return $query->whereIn('status', [self::NEW, self::CONFIRMED, self::READY])->whereNull('sale_id');
    }

    public function lines(): HasMany
    {
        return $this->hasMany(OrderLine::class)->orderBy('id');
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function sale(): BelongsTo
    {
        return $this->belongsTo(Sale::class);
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }
}
