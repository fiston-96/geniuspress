<?php

namespace App\Commerce\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Catégorie de dépenses (loyer, transport, salaires…). Désactivée plutôt que supprimée. */
#[Fillable(['name', 'is_active'])]
class ExpenseCategory extends Model
{
    protected $table = 'shop_expense_categories';

    protected $attributes = ['is_active' => true];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    /** Catégories de départ, modifiables par le marchand. */
    public static function defaults(): array
    {
        return [__('Loyer'), __('Salaires'), __('Transport'), __('Électricité et eau'), __('Téléphone et internet'), __('Fournitures'), __('Entretien et réparations'), __('Impôts et taxes'), __('Frais bancaires'), __('Divers')];
    }

    public function expenses(): HasMany
    {
        return $this->hasMany(Expense::class);
    }
}
