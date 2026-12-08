<?php

namespace App\Commerce\Models;

use App\Commerce\Money;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Code promo de la boutique en ligne (App\Commerce\Online\Coupons). */
#[Fillable(['code', 'kind', 'value', 'min_total', 'category_id', 'starts_at', 'ends_at', 'max_uses', 'max_per_customer', 'is_active'])]
class Coupon extends Model
{
    public const PERCENT = 'percent';

    public const AMOUNT = 'amount';

    public const SHIPPING = 'shipping';

    public const KINDS = [self::PERCENT, self::AMOUNT, self::SHIPPING];

    protected $table = 'shop_coupons';

    protected function casts(): array
    {
        return ['value' => 'decimal:2', 'min_total' => 'decimal:2', 'starts_at' => 'date', 'ends_at' => 'date', 'is_active' => 'boolean', 'max_uses' => 'integer', 'max_per_customer' => 'integer'];
    }

    public static function kindLabels(): array
    {
        return [self::PERCENT => __('Pourcentage'), self::AMOUNT => __('Montant'), self::SHIPPING => __('Livraison offerte')];
    }

    /** Actif aujourd'hui (les limites d'utilisation sont vérifiées à part). */
    public function scopeRunning(Builder $query): Builder
    {
        $today = today()->toDateString();

        return $query->where('is_active', true)->where(fn ($q) => $q->whereNull('starts_at')->orWhereDate('starts_at', '<=', $today))
            ->where(fn ($q) => $q->whereNull('ends_at')->orWhereDate('ends_at', '>=', $today));
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /** Utilisations : commandes passées avec ce code et pas annulées. */
    public function uses(?int $customerId = null): int
    {
        return $this->orders()->where('status', '!=', Order::CANCELLED)->when($customerId, fn ($q, $id) => $q->where('customer_id', $id))->count();
    }

    public function advantage(): string
    {
        return match ($this->kind) {
            self::PERCENT => '−'.rtrim(rtrim(number_format((float) $this->value, 2, ',', ''), '0'), ',').' %',
            self::AMOUNT => '−'.Money::format($this->value),
            default => __('Livraison offerte'),
        };
    }
}
