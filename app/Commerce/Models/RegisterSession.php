<?php

namespace App\Commerce\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Session de caisse : ouverture avec un fond, clôture avec le montant compté et l'écart. */
#[Fillable(['register_id', 'user_id', 'opened_at', 'opening_cash', 'closed_at', 'closed_by', 'expected_cash', 'counted_cash', 'difference', 'note', 'foreign_currency', 'opening_foreign', 'expected_foreign', 'counted_foreign', 'difference_foreign'])]
class RegisterSession extends Model
{
    protected $table = 'shop_register_sessions';

    protected function casts(): array
    {
        return [
            'opened_at' => 'datetime', 'closed_at' => 'datetime', 'opening_cash' => 'decimal:2',
            'expected_cash' => 'decimal:2', 'counted_cash' => 'decimal:2', 'difference' => 'decimal:2',
        ];
    }

    public function isOpen(): bool
    {
        return $this->closed_at === null;
    }

    public function register(): BelongsTo
    {
        return $this->belongsTo(Register::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function closer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'closed_by');
    }

    public function sales(): HasMany
    {
        return $this->hasMany(Sale::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }
}
