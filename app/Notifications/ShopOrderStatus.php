<?php

namespace App\Notifications;

use App\Commerce\Commerce;
use App\Commerce\Models\Order;
use App\Commerce\Money;
use App\Commerce\Online\Storefront;
use App\Site\Permalinks;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * E-mail au client d'une commande en ligne (il n'a pas de compte) : commande reçue, payée,
 * confirmée, prête ou expédiée, terminée, annulée. Lien de suivi dans chaque message.
 */
class ShopOrderStatus extends Notification
{
    use Queueable;

    public function __construct(public readonly Order $order, public readonly string $kind) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $shop = Commerce::identity();
        $o = $this->order;
        $subjects = [
            'placed' => __('Commande :number reçue — :shop', ['number' => $o->number, 'shop' => $shop['name']]),
            'paid' => __('Paiement reçu pour la commande :number', ['number' => $o->number]),
            Order::CONFIRMED => __('Commande :number confirmée', ['number' => $o->number]),
            Order::READY => $o->delivery === Order::PICKUP ? __('Commande :number prête à retirer', ['number' => $o->number]) : __('Commande :number expédiée', ['number' => $o->number]),
            Order::COMPLETED => __('Commande :number terminée', ['number' => $o->number]),
            Order::CANCELLED => __('Commande :number annulée', ['number' => $o->number]),
        ];
        $mail = (new MailMessage)->subject($subjects[$this->kind] ?? $o->number)->greeting(__('Bonjour :name,', ['name' => $o->name]));

        match ($this->kind) {
            'placed' => $mail->line(__('Merci pour votre commande ! Nous l’avons bien reçue.')),
            'paid' => $mail->line(__('Nous avons bien reçu votre paiement de :amount.', ['amount' => Money::format($o->total, $o->currency)])),
            Order::CONFIRMED => $mail->line(__('Votre commande est confirmée : nous la préparons.')),
            Order::READY => $mail->line($o->delivery === Order::PICKUP
                ? __('Votre commande vous attend à :place.', ['place' => $o->delivery_method])
                : __('Votre commande est en route (:method).', ['method' => $o->delivery_method])),
            Order::COMPLETED => $mail->line(__('Votre commande est terminée. Merci de votre confiance !')),
            Order::CANCELLED => $mail->line(__('Votre commande a été annulée. Pour toute question, contactez-nous.')),
            default => null,
        };

        if ($this->kind === 'placed') {
            foreach ($o->lines as $line) {
                $mail->line(Money::quantity($line->quantity).' × '.$line->label.' : '.Money::format($line->total, $o->currency));
            }
            if ((float) $o->discount_total > 0) {
                $mail->line(__('Remise déjà déduite (code :code) : :amount', ['code' => $o->coupon_code, 'amount' => Money::format($o->discount_total, $o->currency)]));
            }
            if ((float) $o->shipping_fee > 0) {
                $mail->line(__('Livraison : :method', ['method' => $o->delivery_method]).' : '.Money::format($o->shipping_fee, $o->currency));
            }
            $mail->line(__('Total : :amount.', ['amount' => Money::format($o->total, $o->currency)]));
            if ($o->payment_method === 'manual' && ! $o->isPaid()) {
                $mail->line(__('Pour payer :'))->line(Storefront::config()['manual_instructions'])
                    ->line(__('Indiquez le numéro :number comme référence.', ['number' => $o->number]));
            } elseif ($o->payment_method === 'cod' && ! $o->isPaid()) {
                $mail->line($o->delivery === Order::PICKUP ? __('Vous paierez au retrait.') : __('Vous paierez à la livraison.'));
            }
        }
        $mail->action(__('Suivre ma commande'), Permalinks::order($o));
        if ($shop['phone']) {
            $mail->line(__('Pour toute question : :phone.', ['phone' => $shop['phone']]));
        }

        return $mail->salutation($shop['name']);
    }
}
