<?php

namespace App\Commerce\Online;

/** Passerelle sans clé à saisir : l'encaissement est ouvert par GeniusPress après examen de la demande du marchand. */
interface ManagedGateway extends Gateway
{
    /** Encaissement ouvert pour cette boutique (dernier état connu). */
    public function available(): bool;

    /** Les paiements « réussissent » sans argent réel. */
    public function testing(): bool;

    /**
     * Ce que le marchand doit faire, pour l'écran des réglages.
     *
     * @return array{status: string, message: string, url: ?string, action: ?string}
     */
    public function progress(): array;
}
