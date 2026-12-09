<?php

namespace App\Commerce\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['count_id', 'product_id', 'expected', 'counted', 'counted_at'])]
class StockCountLine extends Model
{
    public $timestamps = false;

    protected $table = 'shop_count_lines';

    protected function casts(): array
    {
        return ['expected' => 'decimal:3', 'counted' => 'decimal:3', 'counted_at' => 'datetime'];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class)->withTrashed();
    }
}
