<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Téléphone perdu : lien pour réinitialiser la double authentification de la console (30 minutes, une fois). */
class TwoFactorRecoveryLink extends Notification
{
    use Queueable;

    public function __construct(public readonly string $url) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(__('Réinitialiser votre double authentification'))
            ->greeting(__('Bonjour :name,', ['name' => $notifiable->name]))
            ->line(__('Vous avez indiqué avoir perdu le téléphone qui donne vos codes de connexion à la console GeniusPress. Ce lien retire la double authentification de votre compte ; vous la configurerez de nouveau juste après, avec votre mot de passe.'))
            ->action(__('Réinitialiser la double authentification'), $this->url)
            ->line(__('Ce lien est valable 30 minutes et ne sert qu’une fois.'))
            ->line(__('Si vous n’avez rien demandé, quelqu’un connaît votre mot de passe : changez-le tout de suite avec « Mot de passe oublié ».'));
    }
}
