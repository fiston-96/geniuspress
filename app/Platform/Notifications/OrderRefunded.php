<?php

namespace App\Platform\Notifications;

use App\Notifications\Notice;
use App\Platform\Invoices\Invoices;
use App\Platform\Models\Refund;
use App\Platform\Money;
use Illuminate\Notifications\Messages\MailMessage;

/** Remboursement envoyé : au client, cloche + e-mail (avoir joint si la commande avait une facture). */
class OrderRefunded extends Notice
{
    public function __construct(private Refund $refund) {}

    public function title(): array
    {
        return ['Remboursement de :amount, commande :number', ['amount' => Money::format($this->refund->amount, $this->refund->currency), 'number' => $this->refund->order->number]];
    }

    public function body(): ?array
    {
        return ['Motif : :reason. Référence : :reference.', ['reason' => $this->refund->reason, 'reference' => $this->refund->reference]];
    }

    public function url(): ?string
    {
        return route('platform.customer.orders.show', $this->refund->order);
    }

    public function icon(): string
    {
        return 'payment';
    }

    public function mail(object $notifiable): bool
    {
        return true;
    }

    public function toMail(object $notifiable): MailMessage
    {
        $mail = parent::toMail($notifiable);
        if ($this->refund->number && ($document = rescue(fn () => Invoices::creditNoteDocument($this->refund)))) {
            $mail->line(__('Votre justificatif est joint à cet e-mail.'))->attachData($document['pdf'], $document['name'], ['mime' => 'application/pdf']);
        }

        return $mail;
    }

    public function sms(object $notifiable): ?string
    {
        return $this->smsFromTitle();
    }
}
