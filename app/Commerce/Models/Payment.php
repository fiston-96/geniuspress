<?php

namespace App\Commerce\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Règlement : encaissement d'un client (in) ou paiement d'un fournisseur / remboursement (out).
 * Jamais supprimé : une erreur s'annule (cancelled_at), ce qui recalcule le document lié.
 */
#[Fillable(['direction', 'method', 'amount', 'sale_id', 'purchase_id', 'customer_id', 'supplier_id', 'register_session_id', 'account_id', 'user_id', 'reference', 'note', 'paid_at', 'cancelled_at', 'cancelled_by', 'currency', 'foreign_amount', 'rate', 'cash_main', 'cash_foreign'])]
class Payment extends Model
{
    public const IN = 'in';
    public const OUT = 'out';

    public const CASH = 'cash';
    public const METHODS = [self::CASH, 'mobile_money', 'card', 'transfer', 'cheque', 'other'];

    protected $table = 'shop_payments';

    protected function casts(): array
    {
        return ['amount' => 'decimal:2', 'paid_at' => 'datetime', 'cancelled_at' => 'datetime'];
    }

    public static function methodLabels(): array
    {
        return [
            self::CASH => __('Espèces'), 'mobile_money' => __('Mobile Money'), 'card' => __('Carte bancaire'),
            'transfer' => __('Virement'), 'cheque' => __('Chèque'), 'other' => __('Autre'),
        ];
    }

    public function isCancelled(): bool
    {
        return $this->cancelled_at !== null;
    }

    public function sessionClosed(): bool
    {
        return $this->register_session_id !== null
            && RegisterSession::query()->whereKey($this->register_session_id)->whereNotNull('closed_at')->exists();
    }

    public function session(): BelongsTo
    {
        return $this->belongsTo(RegisterSession::class, 'register_session_id');
    }

    public function sale(): BelongsTo
    {
        return $this->belongsTo(Sale::class);
    }

    public function purchase(): BelongsTo
    {
        return $this->belongsTo(Purchase::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
