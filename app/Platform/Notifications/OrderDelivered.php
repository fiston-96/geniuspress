<?php

namespace App\Platform\Notifications;

use App\Notifications\Notice;
use App\Platform\Models\Order;

/** Commande livrée après un premier échec : au client, qui attendait cette nouvelle. */
class OrderDelivered extends Notice
{
    public function __construct(private Order $order) {}

    public function title(): array
    {
        return ['Votre commande :number est prête', ['number' => $this->order->number]];
    }

    public function url(): ?string
    {
        return route('platform.customer.orders.show', $this->order);
    }

    public function icon(): string
    {
        return 'site';
    }

    public function mail(object $notifiable): bool
    {
        return true;
    }
}
