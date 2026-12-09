<?php

namespace App\Notifications;

use App\Commerce\Commerce;
use App\Commerce\Models\Sale;
use App\Commerce\Money;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Facture, devis, avoir ou ticket envoyé au client par e-mail (il n'a pas de compte) : un lien signé,
 * valable 60 jours, ouvre le document à imprimer ou enregistrer en PDF depuis le navigateur.
 */
class ShopDocument extends Notification
{
    use Queueable;

    public function __construct(public readonly Sale $sale, public readonly string $url, public readonly ?string $message = null) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $shop = Commerce::identity();
        $s = $this->sale;
        $subject = match ($s->type) {
            Sale::QUOTE => __('Devis :number — :shop', ['number' => $s->number, 'shop' => $shop['name']]),
            Sale::CREDIT_NOTE => __('Avoir :number — :shop', ['number' => $s->number, 'shop' => $shop['name']]),
            Sale::TICKET => __('Ticket :number — :shop', ['number' => $s->number, 'shop' => $shop['name']]),
            default => __('Facture :number — :shop', ['number' => $s->number, 'shop' => $shop['name']]),
        };
        $mail = (new MailMessage)->subject($subject)->greeting(__('Bonjour :name,', ['name' => $s->customer?->name ?? $s->customer_name ?? '']));
        if ($this->message) {
            $mail->line($this->message);
        }
        $mail->line(__('Montant : :amount.', ['amount' => Money::format($s->total)]));
        if ($s->isSale() && $s->due() > 0) {
            $mail->line(__('Reste à payer : :amount.', ['amount' => Money::format($s->due())])
                .($s->due_at ? ' '.__('Échéance : :date.', ['date' => $s->due_at->format('d/m/Y')]) : ''));
        }
        if ($s->type === Sale::QUOTE && $s->due_at) {
            $mail->line(__('Devis valable jusqu’au :date.', ['date' => $s->due_at->format('d/m/Y')]));
        }
        $mail->action(__('Voir le document'), $this->url)
            ->line(__('Ce lien reste valable 60 jours ; vous pouvez imprimer le document ou l’enregistrer en PDF.'));
        if ($shop['phone'] ?? null) {
            $mail->line(__('Pour toute question : :phone.', ['phone' => $shop['phone']]));
        }

        return $mail->salutation($shop['name']);
    }
}
