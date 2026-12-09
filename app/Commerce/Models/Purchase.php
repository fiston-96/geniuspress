<?php

namespace App\Commerce\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Achat fournisseur : brouillon → commandé → reçu (en partie ou en totalité) ; ou annulé. */
#[Fillable(['number', 'supplier_id', 'location_id', 'status', 'ordered_at', 'expected_at', 'due_at', 'subtotal', 'tax_total', 'total', 'paid_total', 'returned_total', 'unreceived_total', 'closed_at', 'supplier_reference', 'note', 'user_id', 'received_at'])]
class Purchase extends Model
{
    public const DRAFT = 'draft';
    public const ORDERED = 'ordered';
    public const PARTIAL = 'partial';
    public const RECEIVED = 'received';
    public const CANCELLED = 'cancelled';
    public const STATUSES = [self::DRAFT, self::ORDERED, self::PARTIAL, self::RECEIVED, self::CANCELLED];

    protected $table = 'shop_purchases';

    protected function casts(): array
    {
        return [
            'ordered_at' => 'date', 'expected_at' => 'date', 'due_at' => 'date', 'received_at' => 'datetime',
            'subtotal' => 'decimal:2', 'tax_total' => 'decimal:2', 'total' => 'decimal:2', 'paid_total' => 'decimal:2', 'returned_total' => 'decimal:2', 'unreceived_total' => 'decimal:2', 'closed_at' => 'datetime',
        ];
    }

    public static function statusLabels(): array
    {
        return [
            self::DRAFT => __('Brouillon'), self::ORDERED => __('Commandé'), self::PARTIAL => __('Reçu en partie'),
            self::RECEIVED => __('Reçu'), self::CANCELLED => __('Annulé'),
        ];
    }

    /** Lignes modifiables tant que rien n'est reçu. */
    public function isEditable(): bool
    {
        return in_array($this->status, [self::DRAFT, self::ORDERED], true);
    }

    public function canReceive(): bool
    {
        return in_array($this->status, [self::DRAFT, self::ORDERED, self::PARTIAL], true);
    }

    /** Reste dû au fournisseur (négatif : il nous doit un remboursement, après un retour déjà payé). */
    public function due(): float
    {
        return round((float) $this->total - (float) $this->returned_total - (float) $this->unreceived_total - (float) $this->paid_total, 2);
    }

    /** Montant dû une fois les retours et la part jamais livrée retirés. */
    public function netTotal(): float
    {
        return round((float) $this->total - (float) $this->returned_total - (float) $this->unreceived_total, 2);
    }

    /** Livré en partie : le reste peut être abandonné (le fournisseur ne livrera plus). */
    public function canClose(): bool
    {
        return $this->status === self::PARTIAL;
    }

    /** Retour possible : quelque chose a été reçu et n'a pas encore été rendu. */
    public function canReturn(): bool
    {
        return in_array($this->status, [self::PARTIAL, self::RECEIVED], true);
    }

    public function returns(): HasMany
    {
        return $this->hasMany(SupplierReturn::class)->orderBy('id');
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function lines(): HasMany
    {
        return $this->hasMany(PurchaseLine::class)->orderBy('id');
    }
}
