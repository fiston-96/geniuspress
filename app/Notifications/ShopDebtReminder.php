<?php

namespace App\Notifications;

use App\Commerce\Commerce;
use App\Commerce\Models\Customer;
use App\Commerce\Models\Sale;
use App\Commerce\Money;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Collection;

/** Relance d'un client de la boutique : documents non soldés et total dû (e-mail seulement, le client n'a pas de compte). */
class ShopDebtReminder extends Notification
{
    use Queueable;

    /** @param  Collection<int, Sale>  $sales */
    public function __construct(public readonly Customer $customer, public readonly Collection $sales, public readonly float $balance) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $shop = Commerce::identity();
        $mail = (new MailMessage)
            ->subject(__('Rappel de paiement — :shop', ['shop' => $shop['name']]))
            ->greeting(__('Bonjour :name,', ['name' => $this->customer->name]))
            ->line(__('Sauf erreur de notre part, les documents suivants ne sont pas encore réglés :'));
        foreach ($this->sales as $sale) {
            $mail->line(__(':number du :date : reste :due', [
                'number' => $sale->number, 'date' => $sale->issued_at?->format('d/m/Y'), 'due' => Money::format($sale->due()),
            ]).($sale->isOverdue() ? ' ('.__('échue le :date', ['date' => $sale->due_at->format('d/m/Y')]).')' : ''));
        }
        $mail->line(__('Total dû : :amount.', ['amount' => Money::format(max(0, $this->balance))]))
            ->line(__('Merci de régulariser dès que possible. Si vous avez déjà payé, ne tenez pas compte de ce message.'));
        if ($shop['phone']) {
            $mail->line(__('Pour toute question : :phone.', ['phone' => $shop['phone']]));
        }

        return $mail->salutation($shop['name']);
    }
}
