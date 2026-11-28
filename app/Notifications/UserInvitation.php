<?php

namespace App\Notifications;

use App\Models\Setting;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Invitation à rejoindre l'administration d'un site : la personne choisit elle-même son mot de passe. */
class UserInvitation extends Notification
{
    use Queueable;

    public function __construct(public readonly string $url, public readonly string $inviter, public readonly string $role) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $site = (string) Setting::read('site_name');

        return (new MailMessage)
            ->subject(__('Invitation à rejoindre :site', ['site' => $site]))
            ->greeting(__('Bonjour :name,', ['name' => $notifiable->name]))
            ->line(__(':inviter vous invite à rejoindre l’administration du site :site, en tant que :role.', ['inviter' => $this->inviter, 'site' => $site, 'role' => mb_strtolower($this->role)]))
            ->action(__('Choisir mon mot de passe'), $this->url)
            ->line(__('Ce lien est valable 60 minutes. Ensuite, utilisez « Mot de passe oublié ? » sur la page de connexion avec votre adresse :email.', ['email' => $notifiable->email]));
    }
}
