<?php

namespace App\Commerce\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Fournisseur. Montant dû = achats reçus non réglés, moins les retours. */
#[Fillable(['name', 'contact_name', 'phone', 'email', 'address', 'tax_id', 'note', 'is_active'])]
class Supplier extends Model
{
    protected $table = 'shop_suppliers';

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function purchases(): HasMany
    {
        return $this->hasMany(Purchase::class)->latest('id');
    }

    public function balance(): float
    {
        return (float) $this->purchases()->whereIn('status', [Purchase::PARTIAL, Purchase::RECEIVED])->selectRaw('COALESCE(SUM(total - returned_total - unreceived_total - paid_total), 0) as due')->value('due');
    }
}
