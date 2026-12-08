<?php

namespace App\Platform\Notifications;

use App\Platform\EmailVerification;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Lien de confirmation de l'adresse, redemandé par le client (e-mail seulement). */
class ConfirmEmail extends Notification
{
    use Queueable;

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)->subject(__('Confirmez votre adresse e-mail'))->greeting(__('Bonjour :name,', ['name' => $notifiable->name]))
            ->line(__('Un clic suffit pour confirmer que cette adresse est bien la vôtre.'))
            ->action(__('Confirmer mon adresse'), EmailVerification::url($notifiable))
            ->line(__('Ce lien est valable :days jours. Si vous n’avez pas créé de compte, ignorez cet e-mail.', ['days' => EmailVerification::DAYS]));
    }
}
