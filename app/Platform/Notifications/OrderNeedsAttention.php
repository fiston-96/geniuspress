<?php

namespace App\Platform\Notifications;

use App\Notifications\Notice;
use App\Platform\Models\Order;

/** Argent reçu ou livraison qui demande une décision : aux exploitants, cloche + e-mail. */
class OrderNeedsAttention extends Notice
{
    /** @param  'delivery'|'duplicate'|'canceled'|'mismatch'  $reason */
    public function __construct(private Order $order, private string $reason) {}

    public function title(): array
    {
        return [match ($this->reason) {
            'delivery' => 'Commande payée mais non livrée : :number',
            'duplicate' => 'Commande payée deux fois : :number',
            'canceled' => 'Paiement reçu pour une commande annulée : :number',
            default => 'Montant encaissé différent de la commande :number',
        }, ['number' => $this->order->number]];
    }

    public function body(): ?array
    {
        return $this->reason === 'delivery'
            ? ['Client : :name. Corrigez la cause affichée dans la commande, puis relancez la livraison.', ['name' => (string) $this->order->customer?->name]]
            : ['Client : :name. Ouvrez la commande pour accepter ce paiement ou enregistrer son remboursement.', ['name' => (string) $this->order->customer?->name]];
    }

    public function url(): ?string
    {
        return route('console.orders.show', $this->order);
    }

    public function icon(): string
    {
        return 'payment';
    }

    public function mail(object $notifiable): bool
    {
        return true;
    }
}
