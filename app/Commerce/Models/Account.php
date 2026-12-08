<?php

namespace App\Commerce\Models;

use App\Commerce\Commerce;
use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;

/** Compte financier (caisse, banque, Mobile Money) : son solde est la somme de son journal. */
#[Fillable(['code', 'name', 'type', 'currency', 'location_id', 'methods', 'number', 'note', 'is_active'])]
class Account extends Model
{
    public const CASH = 'cash';
    public const BANK = 'bank';
    public const MOBILE = 'mobile_money';
    public const OTHER = 'other';
    public const TYPES = [self::CASH, self::BANK, self::MOBILE, self::OTHER];

    protected $table = 'shop_accounts';

    protected $attributes = ['is_active' => true];

    protected function casts(): array
    {
        return ['methods' => 'array', 'is_active' => 'boolean', 'location_id' => 'integer'];
    }

    public static function typeLabels(): array
    {
        return [self::CASH => __('Caisse'), self::BANK => __('Banque'), self::MOBILE => __('Mobile Money'), self::OTHER => __('Autre')];
    }

    public static function icons(): array
    {
        return [self::CASH => 'banknote', self::BANK => 'landmark', self::MOBILE => 'smartphone', self::OTHER => 'wallet'];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /** Comptes qu'un utilisateur peut utiliser : ceux de son magasin et les comptes communs. */
    public function scopeUsableBy(Builder $query, User $user): Builder
    {
        $location = Commerce::locationOf($user);

        return $query->when($location, fn ($q, $id) => $q->where(fn ($w) => $w->where('location_id', $id)->orWhereNull('location_id')));
    }

    /** Solde et journal : un utilisateur rattaché à un magasin ne voit que les comptes de ce magasin. */
    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        return $query->when(Commerce::locationOf($user), fn ($q, $id) => $q->where('location_id', $id));
    }

    /** Comptes proposés dans un formulaire de règlement ; aucun choix sans le droit « finances ». */
    public static function choices(User $user): Collection
    {
        return $user->can('shop.finance')
            ? self::query()->active()->usableBy($user)->orderBy('id')->get()->reject(fn (self $a) => $a->isForeign())->values()
            : new Collection;
    }

    /** Règle du champ facultatif « account_id » : vide, le compte dépend du mode de règlement. */
    public static function choiceRules(User $user): array
    {
        return ['account_id' => ['nullable', 'integer', Rule::in(self::choices($user)->pluck('id')->all())]];
    }

    public function isForeign(): bool
    {
        return $this->currency !== null && $this->currency !== Commerce::currency();
    }

    public function currencyCode(): string
    {
        return $this->currency ?? Commerce::currency();
    }

    public function balance(): float
    {
        return round((float) $this->transactions()->sum('amount'), 2);
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }
}
