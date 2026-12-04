<?php

namespace App\Platform\Suppliers\Whm;

use App\Models\Setting;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * API WHM (cPanel) du serveur revendeur : https://{hôte}:2087/json-api/{fonction}?api.version=1.
 *
 * Authentification par jeton d'API (WHM → Gérer les jetons d'API) : en-tête
 * « Authorization: whm {revendeur}:{jeton} ». Réponses { metadata: { result, reason }, data }.
 * Hôte, port, revendeur et jeton (chiffré) sont réglés dans la console (Fournisseurs).
 * Tant qu'ils ne le sont pas, rien n'est appelé : les offres « whm » vont dans la file « À livrer ».
 * Aucun appel réel dans les tests (Http::fake).
 */
class WhmClient
{
    public const DEFAULT_PORT = 2087;

    public function configured(): bool
    {
        return $this->host() !== '' && $this->user() !== '' && $this->token() !== '';
    }

    public function host(): string
    {
        return strtolower(trim((string) Setting::read('platform_whm_host')));
    }

    public function port(): int
    {
        return (int) (Setting::read('platform_whm_port') ?: self::DEFAULT_PORT);
    }

    public function user(): string
    {
        return trim((string) Setting::read('platform_whm_user'));
    }

    private function token(): string
    {
        $stored = Setting::read('platform_whm_token');
        if (! $stored) {
            return '';
        }
        try {
            return Crypt::decryptString((string) $stored);
        } catch (Throwable) {
            return '';
        }
    }

    /**
     * Appelle une fonction de l'API WHM et renvoie « data ».
     *
     * @param  bool  $post  paramètres envoyés en POST (contenu long : fichier déposé dans un compte…)
     *
     * @throws WhmException refus du serveur, accès refusé ou serveur injoignable
     */
    public function call(string $function, array $params = [], bool $post = false): array
    {
        if (! $this->configured()) {
            throw new WhmException(__('Le serveur cPanel n’est pas configuré (console → Fournisseurs).'));
        }
        $url = 'https://'.$this->host().':'.$this->port().'/json-api/'.rawurlencode($function);

        try {
            $request = Http::withHeaders(['Authorization' => 'whm '.$this->user().':'.$this->token()])->acceptJson()->timeout(60);
            $response = $post
                ? $request->asForm()->post($url.'?api.version=1', $params)
                : $request->get($url, ['api.version' => 1] + $params);
        } catch (ConnectionException) {
            throw new WhmException(__('Le serveur cPanel ne répond pas pour le moment. Réessayez dans quelques minutes.'));
        }

        if (in_array($response->status(), [401, 403], true)) {
            throw new WhmException(__('Le serveur cPanel a refusé l’accès : vérifiez l’identifiant revendeur et le jeton d’API.'), $response->status());
        }
        $json = $response->json();
        if (! $response->successful() || ! is_array($json)) {
            throw new WhmException(__('Le serveur cPanel rencontre un problème (:status). Réessayez plus tard.', ['status' => $response->status()]), $response->status());
        }
        $metadata = (array) ($json['metadata'] ?? []);
        if ((int) ($metadata['result'] ?? 0) !== 1) {
            $reason = trim(strip_tags((string) ($metadata['reason'] ?? '')));

            throw new WhmException(__('Le serveur cPanel a refusé la demande : :reason', ['reason' => mb_substr($reason !== '' ? $reason : $function, 0, 200)]));
        }

        return (array) ($json['data'] ?? []);
    }
}
