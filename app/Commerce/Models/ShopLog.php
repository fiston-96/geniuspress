<?php

namespace App\Commerce\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Journal des actions sensibles de la boutique (avoir, annulation, remise forcée…). Jamais modifié. */
#[Fillable(['user_id', 'action', 'subject_type', 'subject_id', 'data'])]
class ShopLog extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'shop_logs';

    protected function casts(): array
    {
        return ['data' => 'array'];
    }

    public static function record(string $action, ?Model $subject = null, array $data = []): self
    {
        return self::create([
            'user_id' => auth()->id(), 'action' => $action,
            'subject_type' => $subject ? class_basename($subject) : null, 'subject_id' => $subject?->getKey(),
            'data' => $data ?: null,
        ]);
    }

    public static function actionLabels(): array
    {
        return [
            'sale.validated' => __('Vente validée'), 'sale.credit_note' => __('Avoir émis'), 'sale.cancelled' => __('Document annulé'),
            'sale.discount_forced' => __('Remise au-delà du plafond'), 'sale.price_changed' => __('Prix modifié'),
            'sale.credit_forced' => __('Plafond de crédit dépassé'), 'payment.cancelled' => __('Règlement annulé'),
            'expense.cancelled' => __('Dépense annulée'), 'account.adjusted' => __('Solde d’un compte corrigé'), 'account.cancelled' => __('Opération de compte annulée'),
            'loyalty.adjusted' => __('Points de fidélité corrigés'), 'loyalty.renewed' => __('Carte de fidélité remplacée'),
            'register.closed' => __('Caisse clôturée'), 'sale.offline' => __('Vendu hors ligne'), 'sale.offline_stock' => __('Vendu hors ligne sans stock suffisant'),
            'sale.offline_total' => __('Vendu hors ligne : total recalculé'),
            'order.confirmed' => __('Commande en ligne confirmée'), 'order.paid' => __('Commande en ligne payée'),
            'order.status' => __('Commande en ligne : statut changé'), 'order.cancelled' => __('Commande en ligne annulée'),
            'order.expired' => __('Commande en ligne impayée annulée'), 'order.extra_payment' => __('Paiement à rembourser reçu'),
            'customer.refund' => __('Avance remboursée au client'), 'sale.credit_applied' => __('Avoir imputé sur d’autres dettes'),
            'sale.sent' => __('Document envoyé par e-mail'), 'purchase.returned' => __('Retour au fournisseur'), 'purchase.closed' => __('Achat clôturé sans le reste'),
            'stock.adjusted' => __('Stock ajusté à la main'), 'stock.counted' => __('Inventaire validé'),
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
