<?php

namespace App\Commerce\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Écriture d'un compte (journal immuable) : montant signé dans la devise du compte et sa valeur
 * dans la devise de la boutique. Une erreur se corrige par une écriture inverse (reverses_id).
 */
#[Fillable(['account_id', 'kind', 'amount', 'value', 'payment_id', 'expense_id', 'register_session_id', 'group_id', 'reverses_id', 'label', 'reference', 'user_id', 'happened_at'])]
class Transaction extends Model
{
    public const PAYMENT = 'payment';
    public const EXPENSE = 'expense';
    public const TRANSFER = 'transfer';
    public const DEPOSIT = 'deposit';
    public const WITHDRAWAL = 'withdrawal';
    public const INCOME = 'income';
    public const DIFFERENCE = 'difference';
    public const ADJUSTMENT = 'adjustment';
    public const OPENING = 'opening';
    public const KINDS = [self::PAYMENT, self::EXPENSE, self::TRANSFER, self::DEPOSIT, self::WITHDRAWAL, self::INCOME, self::DIFFERENCE, self::ADJUSTMENT, self::OPENING];

    /** Opérations saisies à la main, annulables depuis le journal du compte. */
    public const MANUAL = [self::TRANSFER, self::DEPOSIT, self::WITHDRAWAL, self::INCOME, self::ADJUSTMENT];

    public const UPDATED_AT = null;

    protected $table = 'shop_transactions';

    protected function casts(): array
    {
        return ['amount' => 'decimal:2', 'value' => 'decimal:2', 'happened_at' => 'datetime'];
    }

    public static function kindLabels(): array
    {
        return [
            self::PAYMENT => __('Règlement'), self::EXPENSE => __('Dépense'), self::TRANSFER => __('Virement interne'),
            self::DEPOSIT => __('Apport'), self::WITHDRAWAL => __('Retrait du propriétaire'), self::INCOME => __('Autre recette'),
            self::DIFFERENCE => __('Écart de caisse'), self::ADJUSTMENT => __('Correction du solde'), self::OPENING => __('Solde de départ'),
        ];
    }

    public function isReversed(): bool
    {
        return $this->reversals->isNotEmpty();
    }

    public function canCancel(): bool
    {
        return in_array($this->kind, self::MANUAL, true) && $this->reverses_id === null && ! $this->isReversed();
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }

    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }

    public function expense(): BelongsTo
    {
        return $this->belongsTo(Expense::class);
    }

    public function session(): BelongsTo
    {
        return $this->belongsTo(RegisterSession::class, 'register_session_id');
    }

    public function reversals(): HasMany
    {
        return $this->hasMany(self::class, 'reverses_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
