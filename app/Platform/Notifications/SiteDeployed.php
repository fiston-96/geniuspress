<?php

namespace App\Platform\Notifications;

use App\Notifications\Notice;
use App\Platform\Models\Deployment;

/** Site installé sur l'hébergement du client : cloche + e-mail (sans le lien de mot de passe). */
class SiteDeployed extends Notice
{
    public function __construct(private Deployment $deployment) {}

    public function title(): array
    {
        return ['Votre site est installé sur :domain', ['domain' => $this->deployment->domain]];
    }

    public function body(): ?array
    {
        return ['Administration : :url/admin. Pour vous connecter, ouvrez la page de l’installation dans votre espace, ou utilisez « Mot de passe oublié » avec l’adresse :email.', [
            'url' => $this->deployment->siteUrl(), 'email' => $this->deployment->customer?->email,
        ]];
    }

    public function url(): ?string
    {
        return route('platform.customer.deployments.show', $this->deployment);
    }

    public function icon(): string
    {
        return 'site';
    }

    public function mail(object $notifiable): bool
    {
        return true;
    }
}
