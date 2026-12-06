<?php

namespace App\Commerce\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Mouvement de stock (journal immuable) : quantité signée, stock après, document d'origine. */
#[Fillable(['product_id', 'location_id', 'lot_id', 'type', 'quantity', 'balance', 'unit_cost', 'source_type', 'source_id', 'user_id', 'note'])]
class StockMovement extends Model
{
    public const INITIAL = 'initial';
    public const PURCHASE = 'purchase';
    public const SALE = 'sale';
    public const RETURN = 'return';
    public const ADJUSTMENT = 'adjustment';
    public const TRANSFER_OUT = 'transfer_out';
    public const TRANSFER_IN = 'transfer_in';
    public const LOSS = 'loss';

    public const SUPPLIER_RETURN = 'supplier_return';
    public const TYPES = [self::INITIAL, self::PURCHASE, self::SALE, self::RETURN, self::ADJUSTMENT, self::TRANSFER_OUT, self::TRANSFER_IN, self::LOSS, self::SUPPLIER_RETURN];

    public const UPDATED_AT = null;

    protected $table = 'shop_stock_movements';

    protected function casts(): array
    {
        return ['quantity' => 'decimal:3', 'balance' => 'decimal:3', 'unit_cost' => 'decimal:4'];
    }

    public static function typeLabels(): array
    {
        return [
            self::INITIAL => __('Stock initial'), self::PURCHASE => __('Réception d’achat'), self::SALE => __('Vente'),
            self::RETURN => __('Retour'), self::ADJUSTMENT => __('Ajustement'), self::TRANSFER_OUT => __('Transfert sortant'),
            self::TRANSFER_IN => __('Transfert entrant'), self::LOSS => __('Perte ou casse'),
            self::SUPPLIER_RETURN => __('Retour fournisseur'),
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class)->withTrashed();
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
