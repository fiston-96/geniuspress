<?php

namespace App\Platform\Deploy;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

/**
 * UAPI d'un compte cPanel chez un autre hébergeur, avec le jeton d'API créé par le client
 * (cPanel → Sécurité → Gérer les clés API) : https://{hôte}:2083/execute/{Module}/{fonction},
 * en-tête « Authorization: cpanel {utilisateur}:{jeton} ». Jamais de mot de passe.
 * L'hôte est vérifié avant chaque appel (adresse publique seulement, PublicAddress).
 */
class TokenCpanelApi implements CpanelApi
{
    public const PORT = 2083;

    public function __construct(private string $host, private string $user, private string $token) {}

    public function uapi(string $module, string $function, array $params = []): mixed
    {
        $ip = PublicAddress::resolve($this->host);
        $url = 'https://'.$this->host.':'.self::PORT.'/execute/'.rawurlencode($module).'/'.rawurlencode($function);

        try {
            // Appel fixé sur l'adresse vérifiée : un DNS qui change entre-temps ne mène pas au réseau interne.
            $response = Http::withHeaders(['Authorization' => 'cpanel '.$this->user.':'.$this->token])
                ->withOptions(['curl' => [CURLOPT_RESOLVE => [$this->host.':'.self::PORT.':'.$ip]], 'allow_redirects' => false])
                ->acceptJson()->asForm()->timeout(60)->post($url, $params);
        } catch (ConnectionException) {
            throw new DeployException(__('Votre cPanel ne répond pas à l’adresse :host (port 2083). Vérifiez l’adresse de connexion à cPanel, puis réessayez.', ['host' => $this->host]));
        }
        if (in_array($response->status(), [401, 403], true)) {
            throw new DeployException(__('Votre cPanel a refusé la clé d’API : vérifiez l’identifiant cPanel et la clé (cPanel → Sécurité → Gérer les clés API), puis réessayez.'));
        }
        $json = $response->json();
        if (! $response->successful() || ! is_array($json)) {
            throw new DeployException(__('Votre cPanel rencontre un problème (:status). Réessayez dans quelques minutes.', ['status' => $response->status()]));
        }
        if ((int) ($json['status'] ?? 0) !== 1) {
            throw new DeployException(__('Votre hébergement a refusé l’opération : :reason', ['reason' => WhmCpanelApi::reason($json, $module.'::'.$function)]));
        }

        return $json['data'] ?? null;
    }
}
