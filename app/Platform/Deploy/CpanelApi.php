<?php

namespace App\Platform\Deploy;

/**
 * API UAPI d'un compte cPanel : https://api.docs.cpanel.net/cpanel/introduction/
 * Deux accès : par WHM pour les comptes que GeniusPress a créés (WhmCpanelApi), par le
 * jeton d'API que le client a créé dans son cPanel chez un autre hébergeur (TokenCpanelApi).
 */
interface CpanelApi
{
    /**
     * Appelle Module::fonction et renvoie le champ « data » de la réponse.
     *
     * @throws DeployException refus, erreur ou serveur injoignable (message en français)
     */
    public function uapi(string $module, string $function, array $params = []): mixed;
}
