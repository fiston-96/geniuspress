<?php

namespace App\Platform\Notifications;

use App\Notifications\Notice;
use App\Platform\EmailVerification;
use Illuminate\Notifications\Messages\MailMessage;

/** Bienvenue (compte client créé, par mot de passe ou avec Google). */
class CustomerWelcome extends Notice
{
    public function title(): array
    {
        return ['Bienvenue sur GeniusPress', []];
    }

    public function body(): ?array
    {
        return ['Créez votre site en un clic depuis votre espace : builder, modèles et assistant IA compris.', []];
    }

    public function url(): ?string
    {
        return route('platform.customer.dashboard');
    }

    public function actionText(): string
    {
        return 'Ouvrir mon espace';
    }

    public function icon(): string
    {
        return 'sparkles';
    }

    public function mail(object $notifiable): bool
    {
        return true;
    }

    /** Un seul e-mail à l'inscription : le bouton y confirme l'adresse si elle ne l'est pas encore. */
    public function toMail(object $notifiable): MailMessage
    {
        if ($notifiable->email_verified_at) {
            return parent::toMail($notifiable);
        }
        [$title, $params] = $this->title();
        [$body, $bodyParams] = $this->body();

        return (new MailMessage)->subject(__($title, $params))->greeting(__('Bonjour :name,', ['name' => $notifiable->name]))
            ->line(__($body, $bodyParams))
            ->line(__('Confirmez d’abord votre adresse e-mail : un clic suffit.'))
            ->action(__('Confirmer mon adresse'), EmailVerification::url($notifiable))
            ->line(__('Ce lien est valable :days jours. Si vous n’avez pas créé de compte, ignorez cet e-mail.', ['days' => EmailVerification::DAYS]));
    }
}
