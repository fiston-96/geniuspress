<?php

namespace App\Commerce\Models;

use App\Commerce\Commerce;
use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Dépense payée depuis un compte. Le montant, la date et le compte ne changent plus une fois
 * enregistrés : une erreur s'annule (écriture inverse) puis se ressaisit.
 */
#[Fillable(['number', 'expense_category_id', 'account_id', 'location_id', 'register_session_id', 'label', 'payee', 'amount', 'currency', 'foreign_amount', 'rate', 'spent_at', 'reference', 'note', 'attachment', 'attachment_name', 'user_id', 'cancelled_at', 'cancelled_by'])]
class Expense extends Model
{
    protected $table = 'shop_expenses';

    protected $hidden = ['attachment'];

    protected function casts(): array
    {
        return ['amount' => 'decimal:2', 'foreign_amount' => 'decimal:2', 'spent_at' => 'date', 'cancelled_at' => 'datetime', 'location_id' => 'integer'];
    }

    public function isCancelled(): bool
    {
        return $this->cancelled_at !== null;
    }

    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        return $query->when(Commerce::locationOf($user), fn ($q, $id) => $q->where('location_id', $id));
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(ExpenseCategory::class, 'expense_category_id');
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    public function session(): BelongsTo
    {
        return $this->belongsTo(RegisterSession::class, 'register_session_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
