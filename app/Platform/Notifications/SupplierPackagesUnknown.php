<?php

namespace App\Platform\Notifications;

use App\Notifications\Notice;

/** Formules d'hébergement absentes des prix du fournisseur : le coût des offres ne suit plus ses tarifs. */
class SupplierPackagesUnknown extends Notice
{
    /** @param  list<string>  $names */
    public function __construct(private array $names) {}

    public function title(): array
    {
        return ['Prix LWS introuvables : :names', ['names' => implode(', ', $this->names)]];
    }

    public function body(): ?array
    {
        return ['Le coût de ces offres n’est plus mis à jour. Vérifiez le nom de la formule dans chaque offre et les tarifs dans l’espace LWS.', []];
    }

    public function url(): ?string
    {
        return route('console.suppliers.index');
    }

    public function icon(): string
    {
        return 'payment';
    }

    public function mail(object $notifiable): bool
    {
        return true;
    }
}
