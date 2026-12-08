<?php

namespace App\Platform\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Service partenaire d'un client (hébergement web, mail pro, stockage), acheté chez un
 * fournisseur. « pending_action » (create, renew) : travail à faire par l'équipe dans
 * l'espace du fournisseur, listé dans la console (file de livraison).
 * Fournisseur « whm » : compte cPanel créé sur le serveur revendeur (account = identifiant cPanel).
 */
#[Fillable(['customer_id', 'plan_id', 'order_id', 'kind', 'provider', 'provider_ref', 'domain', 'account', 'server_ip', 'request', 'status', 'pending_action', 'error', 'note', 'delivered_at', 'expires_at', 'synced_at', 'reminded_days', 'suspended_at', 'quantity'])]
class Service extends Model
{
    protected $table = 'platform_services';

    protected function casts(): array
    {
        return ['delivered_at' => 'datetime', 'expires_at' => 'datetime', 'synced_at' => 'datetime', 'suspended_at' => 'datetime', 'reminded_days' => 'integer', 'quantity' => 'integer'];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /** Renouvelable même si l'offre n'est plus en vente ; jamais un compte suspendu par l'équipe. */
    public function renewable(): bool
    {
        return in_array($this->plan?->period, ['month', 'year'], true)
            && (($this->status === 'active' && ! $this->suspended_at) || $this->status === 'expired');
    }

    /** Échéance proche ou passée : le bouton « Renouveler » est affiché. */
    public function renewalDue(): bool
    {
        return $this->renewable() && $this->pending_action !== 'renew' && $this->expires_at?->lt(now()->addDays(30));
    }

    /** Compte cPanel livré par WHM, que le client ouvre en un clic depuis son espace. */
    public function hasCpanel(): bool
    {
        return $this->provider === 'whm' && $this->account !== null && $this->status === 'active';
    }

    public function label(): string
    {
        return ($this->plan?->label() ?? \App\Platform\Labels::kind($this->kind)).($this->domain ? ' · '.$this->domain : '');
    }
}
