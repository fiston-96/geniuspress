<?php

namespace App\Notifications;

/** Alerte aux exploitants : une double authentification a été retirée par le lien reçu par e-mail. */
class TwoFactorReset extends Notice
{
    public function __construct(private string $name, private string $email) {}

    public function title(): array
    {
        return ['Double authentification réinitialisée par e-mail : :name', ['name' => $this->name]];
    }

    public function body(): ?array
    {
        return [':email a retiré sa double authentification avec le lien « téléphone perdu ». Si ce n’est pas prévu, désactivez ce compte dans la console.', ['email' => $this->email]];
    }

    public function icon(): string
    {
        return 'shield';
    }

    public function mail(object $notifiable): bool
    {
        return true;
    }
}
