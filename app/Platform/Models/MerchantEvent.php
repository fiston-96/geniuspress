<?php

namespace App\Platform\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Journal du dossier d'un marchand : envois, décisions, consultation des pièces. */
#[Fillable(['merchant_id', 'operator_id', 'kind', 'note', 'ip'])]
class MerchantEvent extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'platform_merchant_events';

    public function label(): string
    {
        return match ($this->kind) {
            'submitted' => __('Demande envoyée'),
            'contract' => __('Contrat accepté'),
            'changes' => __('Complément demandé'),
            'approved' => __('Demande acceptée'),
            'refused' => __('Demande refusée'),
            'suspended' => __('Encaissement suspendu'),
            'resumed' => __('Encaissement rétabli'),
            'document_viewed' => __('Pièce consultée'),
            'documents_purged' => __('Pièces supprimées'),
            'payout_asked' => __('Nouveau compte de reversement demandé'),
            'payout_accepted' => __('Compte de reversement validé'),
            'payout_refused' => __('Compte de reversement refusé'),
            default => $this->kind,
        };
    }

    public function merchant(): BelongsTo
    {
        return $this->belongsTo(Merchant::class);
    }

    public function operator(): BelongsTo
    {
        return $this->belongsTo(Operator::class);
    }
}
