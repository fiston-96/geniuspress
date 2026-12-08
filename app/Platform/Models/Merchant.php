<?php

namespace App\Platform\Models;

use App\Platform\Payments\CinetPayClient;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Client de la plateforme dont les boutiques encaissent sur le compte CinetPay de GeniusPress.
 * Le statut ne change que par App\Platform\Merchants\Merchants.
 */
#[Fillable(['kind', 'legal_name', 'trade_name', 'registration_number', 'tax_number', 'representative', 'address', 'city', 'country', 'phone', 'website', 'activity', 'activity_description', 'monthly_volume', 'collect_country', 'payout'])]
#[Hidden(['payout', 'payout_pending'])]
class Merchant extends Model
{
    public const DRAFT = 'draft';

    public const SUBMITTED = 'submitted';

    public const CHANGES = 'changes'; // complément demandé

    public const APPROVED = 'approved';

    public const REFUSED = 'refused';

    public const SUSPENDED = 'suspended';

    protected $table = 'platform_merchants';

    protected $attributes = ['status' => self::DRAFT];

    protected function casts(): array
    {
        return ['payout' => 'encrypted:array', 'payout_pending' => 'encrypted:array', 'rate_bps' => 'integer', 'hold_days' => 'integer', 'submitted_at' => 'datetime', 'reviewed_at' => 'datetime'];
    }

    public static function statusLabels(): array
    {
        return [
            self::DRAFT => __('À compléter'), self::SUBMITTED => __('En examen'), self::CHANGES => __('Complément demandé'),
            self::APPROVED => __('Accepté'), self::REFUSED => __('Refusé'), self::SUSPENDED => __('Suspendu'),
        ];
    }

    public function statusLabel(): string
    {
        return self::statusLabels()[$this->status] ?? $this->status;
    }

    /** Le client peut encore modifier sa demande. */
    public function isEditable(): bool
    {
        return in_array($this->status, [self::DRAFT, self::CHANGES], true);
    }

    public function isApproved(): bool
    {
        return $this->status === self::APPROVED;
    }

    /** Déjà accepté un jour : il a un solde et un historique. */
    public function hasAccount(): bool
    {
        return in_array($this->status, [self::APPROVED, self::SUSPENDED], true);
    }

    public function currency(): ?string
    {
        return CinetPayClient::COUNTRIES[$this->collect_country] ?? null;
    }

    public function displayName(): string
    {
        return $this->trade_name ?: ($this->legal_name ?: (string) $this->customer?->name);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(Operator::class, 'reviewed_by');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(MerchantDocument::class)->orderBy('id');
    }

    public function contracts(): HasMany
    {
        return $this->hasMany(MerchantContract::class)->latest('id');
    }

    public function events(): HasMany
    {
        return $this->hasMany(MerchantEvent::class)->latest('id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(MerchantPayment::class)->latest('id');
    }

    public function transfers(): HasMany
    {
        return $this->hasMany(MerchantTransfer::class)->latest('id');
    }

    public function entries(): HasMany
    {
        return $this->hasMany(MerchantEntry::class)->latest('id');
    }
}
