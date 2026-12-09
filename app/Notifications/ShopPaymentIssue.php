<?php

namespace App\Notifications;

use App\Commerce\Models\Order;
use App\Commerce\Money;

/**
 * Argent reçu pour une commande en ligne qui ne peut pas suivre son cours normal (annulée, déjà réglée,
 * article plus en stock) : il est gardé au crédit du client et le gérant est prévenu, jamais ignoré.
 */
class ShopPaymentIssue extends Notice
{
    public function __construct(private Order $order, private string $reason) {}

    public function title(): array
    {
        return ['Paiement à traiter : commande :number (:total)', ['number' => $this->order->number, 'total' => Money::format($this->order->total, $this->order->currency)]];
    }

    public function body(): ?array
    {
        return [$this->reason, ['number' => $this->order->number]];
    }

    public function url(): ?string
    {
        return route('admin.shop.orders.show', $this->order);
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
