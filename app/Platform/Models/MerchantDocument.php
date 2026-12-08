<?php

namespace App\Platform\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Pièce du dossier d'un marchand : fichier chiffré sur le disque privé, jamais servi par une adresse publique. */
#[Fillable(['merchant_id', 'type', 'name', 'path', 'mime', 'size', 'sha256'])]
class MerchantDocument extends Model
{
    protected $table = 'platform_merchant_documents';

    protected function casts(): array
    {
        return ['size' => 'integer'];
    }

    public function merchant(): BelongsTo
    {
        return $this->belongsTo(Merchant::class);
    }
}
