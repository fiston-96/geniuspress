<?php

namespace App\Commerce\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/** Ligne d'un retour fournisseur, dans l'unité de la ligne d'achat. */
#[Fillable(['supplier_return_id', 'purchase_line_id', 'product_id', 'label', 'factor', 'quantity', 'unit_cost', 'tax_rate', 'total'])]
class SupplierReturnLine extends Model
{
    public $timestamps = false;

    protected $table = 'shop_supplier_return_lines';

    protected function casts(): array
    {
        return ['factor' => 'decimal:3', 'quantity' => 'decimal:3', 'unit_cost' => 'decimal:2', 'tax_rate' => 'decimal:2', 'total' => 'decimal:2'];
    }
}
