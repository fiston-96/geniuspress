<?php

namespace App\Commerce\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Document de vente : ticket de caisse, facture, devis ou avoir. Brouillon modifiable ;
 * validé, il reçoit son numéro et n'est plus modifié (on fait un avoir).
 */
#[Fillable(['uuid', 'type', 'status', 'number', 'offline_ref', 'customer_id', 'customer_name', 'location_id', 'register_session_id', 'parent_id', 'user_id', 'issued_at', 'due_at', 'prices_include_tax', 'subtotal', 'discount_total', 'tax_total', 'total', 'paid_total', 'credited_total', 'cost_total', 'restocked', 'note'])]
class Sale extends Model
{
    public const TICKET = 'ticket';
    public const INVOICE = 'invoice';
    public const QUOTE = 'quote';
    public const CREDIT_NOTE = 'credit_note';
    public const TYPES = [self::TICKET, self::INVOICE, self::QUOTE, self::CREDIT_NOTE];

    public const DRAFT = 'draft';
    public const VALIDATED = 'validated';
    public const CONVERTED = 'converted';
    public const CANCELLED = 'cancelled';

    protected $table = 'shop_sales';

    protected $attributes = ['status' => self::DRAFT];

    protected function casts(): array
    {
        return [
            'issued_at' => 'datetime', 'due_at' => 'date', 'prices_include_tax' => 'boolean', 'restocked' => 'boolean',
            'subtotal' => 'decimal:2', 'discount_total' => 'decimal:2', 'tax_total' => 'decimal:2', 'total' => 'decimal:2',
            'paid_total' => 'decimal:2', 'credited_total' => 'decimal:2', 'cost_total' => 'decimal:2',
        ];
    }

    public static function typeLabels(): array
    {
        return [self::TICKET => __('Ticket'), self::INVOICE => __('Facture'), self::QUOTE => __('Devis'), self::CREDIT_NOTE => __('Avoir')];
    }

    public static function statusLabels(): array
    {
        return [self::DRAFT => __('Brouillon'), self::VALIDATED => __('Validé'), self::CONVERTED => __('Transformé en facture'), self::CANCELLED => __('Annulé')];
    }

    public function isDraft(): bool
    {
        return $this->status === self::DRAFT;
    }

    /** Vente qui compte dans le chiffre et la dette du client (ticket ou facture validés). */
    public function isSale(): bool
    {
        return in_array($this->type, [self::TICKET, self::INVOICE], true) && $this->status === self::VALIDATED;
    }

    /** Reste à payer sur ce document (avoirs déduits). */
    public function due(): float
    {
        return $this->isSale() ? max(0, round((float) $this->total - (float) $this->paid_total - (float) $this->credited_total, 2)) : 0.0;
    }

    public function isOverdue(): bool
    {
        return $this->due() > 0 && $this->due_at !== null && $this->due_at->isPast() && ! $this->due_at->isToday();
    }

    /** Payée, en partie, ou pas du tout. */
    public function paymentState(): string
    {
        if (! $this->isSale()) {
            return '';
        }
        if ($this->due() <= 0) {
            return (float) $this->credited_total >= (float) $this->total && (float) $this->total > 0 ? 'credited' : 'paid';
        }

        return (float) $this->paid_total > 0 || (float) $this->credited_total > 0 ? 'partial' : 'unpaid';
    }

    public static function paymentLabels(): array
    {
        return ['paid' => __('Payée'), 'partial' => __('Payée en partie'), 'unpaid' => __('Non payée'), 'credited' => __('Annulée par avoir')];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('id');
    }

    public function session(): BelongsTo
    {
        return $this->belongsTo(RegisterSession::class, 'register_session_id');
    }

    public function lines(): HasMany
    {
        return $this->hasMany(SaleLine::class)->orderBy('id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class)->orderBy('id');
    }
}
