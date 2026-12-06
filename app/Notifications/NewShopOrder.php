<?php

namespace App\Notifications;

use App\Commerce\Models\Order;
use App\Commerce\Money;

/** Nouvelle commande sur la boutique en ligne (cloche et e-mail des gérants). */
class NewShopOrder extends Notice
{
    public function __construct(private Order $order) {}

    public function title(): array
    {
        return ['Nouvelle commande :number (:total)', ['number' => $this->order->number, 'total' => Money::format($this->order->total, $this->order->currency)]];
    }

    public function body(): ?array
    {
        return [':name · :count article(s)', ['name' => $this->order->name, 'count' => Money::quantity($this->order->lines()->sum('quantity'))]];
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

    public function actionText(): string
    {
        return __('Voir la commande');
    }
}
