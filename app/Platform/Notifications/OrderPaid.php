<?php

namespace App\Platform\Notifications;

use App\Notifications\Notice;
use App\Platform\Invoices\Invoices;
use App\Platform\Models\Order;
use App\Platform\Money;
use Illuminate\Notifications\Messages\MailMessage;

/** Paiement confirmé : au client (e-mail + cloche) ; aux administrateurs de la plateforme (cloche). */
class OrderPaid extends Notice
{
    public function __construct(private Order $order, private bool $forAdmin = false) {}

    public function title(): array
    {
        return $this->forAdmin
            ? ['Commande payée : :number (:amount)', ['number' => $this->order->number, 'amount' => Money::format($this->order->total, $this->order->currency)]]
            : ['Paiement reçu : commande :number', ['number' => $this->order->number]];
    }

    public function body(): ?array
    {
        return $this->forAdmin
            ? ['Client : :name', ['name' => (string) $this->order->customer?->name]]
            : [match ($this->order->deliveryState()) {
                'failed' => 'Merci ! Montant : :amount. Nous finalisons votre commande et vous prévenons dès qu’elle est prête.',
                'preparing' => 'Merci ! Montant : :amount. Notre équipe prépare votre service et vous prévient dès qu’il est prêt.',
                default => 'Merci ! Montant : :amount. Votre commande est livrée.',
            }, ['amount' => Money::format($this->order->total, $this->order->currency)]];
    }

    public function url(): ?string
    {
        return $this->forAdmin ? route('console.orders.show', $this->order) : route('platform.customer.orders.show', $this->order);
    }

    public function icon(): string
    {
        return 'payment';
    }

    public function mail(object $notifiable): bool
    {
        return ! $this->forAdmin;
    }

    /** Facture (ou reçu) en pièce jointe ; un document impossible à produire ne retient pas l'e-mail. */
    public function toMail(object $notifiable): MailMessage
    {
        $mail = parent::toMail($notifiable);
        if (! $this->forAdmin && ($document = rescue(fn () => Invoices::document($this->order)))) {
            $mail->line(__('Votre justificatif est joint à cet e-mail.'))->attachData($document['pdf'], $document['name'], ['mime' => 'application/pdf']);
        }

        return $mail;
    }

    /** SMS (message important), en plus de la cloche et de l'e-mail. */
    public function sms(object $notifiable): ?string
    {
        return $this->forAdmin ? null : $this->smsFromTitle();
    }
}
