<?php

namespace App\Commerce\Models;

use App\Commerce\Loyalty;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Client de la boutique. Solde (ce qu'il doit) = ventes validées − avoirs − règlements reçus
 * + remboursements : positif = dette, négatif = avance. Jamais dans un export de site.
 */
#[Fillable(['name', 'phone', 'email', 'address', 'tax_id', 'credit_limit', 'price_list_id', 'note', 'is_active'])]
class Customer extends Model
{
    protected $table = 'shop_customers';

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'credit_limit' => 'decimal:2'];
    }

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        $term = trim((string) $term);

        return $term === '' ? $query : $query->where(fn ($w) => $w->where('name', 'like', "%{$term}%")
            ->orWhere('phone', 'like', "%{$term}%")->orWhere('email', 'like', "%{$term}%")
            // Carte de fidélité scannée : code exact seulement.
            ->when(Loyalty::active() ? Loyalty::parse($term) : null, fn ($q, $code) => $q->orWhere('card_code', $code)));
    }

    public function priceList(): BelongsTo
    {
        return $this->belongsTo(PriceList::class);
    }

    public function sales(): HasMany
    {
        return $this->hasMany(Sale::class)->latest('id');
    }

    /** Écritures de points (option « fidélité »), de la plus récente à la plus ancienne. */
    public function loyaltyEntries(): HasMany
    {
        return $this->hasMany(LoyaltyEntry::class)->latest('id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class)->latest('id');
    }

    /** Solde du client (positif : il doit ; négatif : il a une avance). */
    public function balance(): float
    {
        return self::balances([$this->id])[$this->id] ?? 0.0;
    }

    /**
     * Soldes de plusieurs clients en deux requêtes.
     *
     * @param  array<int>  $ids
     * @return array<int, float>
     */
    public static function balances(array $ids): array
    {
        if ($ids === []) {
            return [];
        }
        $sales = Sale::query()->whereIn('customer_id', $ids)->where('status', Sale::VALIDATED)
            ->whereIn('type', [Sale::TICKET, Sale::INVOICE, Sale::CREDIT_NOTE])
            ->selectRaw("customer_id, SUM(CASE WHEN type = 'credit_note' THEN -total ELSE total END) as amount")
            ->groupBy('customer_id')->pluck('amount', 'customer_id');
        $payments = Payment::query()->whereIn('customer_id', $ids)->whereNull('cancelled_at')
            ->selectRaw("customer_id, SUM(CASE WHEN direction = 'out' THEN amount ELSE -amount END) as amount")
            ->groupBy('customer_id')->pluck('amount', 'customer_id');
        $out = [];
        foreach ($ids as $id) {
            $out[$id] = round((float) ($sales[$id] ?? 0) + (float) ($payments[$id] ?? 0), 2);
        }

        return $out;
    }
}
