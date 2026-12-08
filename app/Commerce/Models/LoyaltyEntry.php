<?php

namespace App\Commerce\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Écriture de points d'un client (journal immuable, écrit seulement par App\Commerce\Loyalty). */
#[Fillable(['customer_id', 'kind', 'points', 'amount', 'sale_id', 'label', 'user_id'])]
class LoyaltyEntry extends Model
{
    public const EARN = 'earn';             // gagnés par une vente
    public const USE = 'use';               // utilisés en remise
    public const EARN_BACK = 'earn_back';   // gains repris par un avoir
    public const USE_BACK = 'use_back';     // points utilisés rendus par un avoir
    public const ADJUSTMENT = 'adjustment'; // correction d'un gérant

    public const UPDATED_AT = null;

    protected $table = 'shop_loyalty_entries';

    protected function casts(): array
    {
        return ['points' => 'integer', 'amount' => 'decimal:2'];
    }

    public static function kindLabels(): array
    {
        return [
            self::EARN => __('Points gagnés'), self::USE => __('Points utilisés'), self::EARN_BACK => __('Points repris (avoir)'),
            self::USE_BACK => __('Points rendus (avoir)'), self::ADJUSTMENT => __('Correction des points'),
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function sale(): BelongsTo
    {
        return $this->belongsTo(Sale::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
