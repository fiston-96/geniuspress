<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Platform\Client\PlatformClient;
use App\Platform\LicenseKeys;
use App\Platform\SiteConnections;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Throwable;

/**
 * « Connecter mon compte GeniusPress » (administrateurs) : le site, même installé en local,
 * se relie au compte client par e-mail ou Google, et l'IA consomme les crédits de ce compte.
 * Voir App\Platform\SiteConnections pour le déroulé (état + secret gardé par le site).
 */
class PlatformConnectController extends Controller
{
    private const SESSION = 'gp_platform_connect';

    public function connect(Request $request, PlatformClient $client)
    {
        abort_if(config('geniuspress.platform.enabled'), 404);
        $state = Str::random(40);
        $verifier = Str::random(64);
        $request->session()->put(self::SESSION, ['state' => $state, 'verifier' => $verifier]);

        return redirect()->away($client->url('compte/connecter-un-site').'?'.http_build_query([
            'name' => (string) Setting::read('site_name') ?: config('app.name'),
            'site' => url('/'),
            'return' => route('admin.platform.callback'),
            'state' => $state,
            'challenge' => hash('sha256', $verifier),
        ]));
    }

    public function callback(Request $request, PlatformClient $client)
    {
        $saved = $request->session()->pull(self::SESSION);
        $back = redirect()->to(route('admin.settings.edit').'#ia');
        if (! is_array($saved) || ! is_string($request->query('state')) || ! hash_equals($saved['state'], $request->query('state'))) {
            return $back->withErrors(['platform' => __('La connexion a expiré. Cliquez de nouveau sur « Connecter mon compte GeniusPress ».')]);
        }
        if ($request->query('error') || ! is_string($request->query('code'))) {
            return $back->withErrors(['platform' => __('Connexion annulée : le site n’a pas été relié à votre compte.')]);
        }

        try {
            $response = Http::acceptJson()->timeout(20)->post($client->url('api/platform/v1/connect/token'), [
                'code' => $request->query('code'),
                'verifier' => $saved['verifier'],
            ]);
        } catch (Throwable) {
            return $back->withErrors(['platform' => __('La plateforme GeniusPress est injoignable. Vérifiez la connexion Internet du serveur, puis réessayez.')]);
        }
        $key = (string) $response->json('key');
        if (! $response->successful() || ! preg_match(LicenseKeys::PATTERN, $key)) {
            return $back->withErrors(['platform' => (string) ($response->json('message') ?: __('La connexion a échoué. Réessayez.'))]);
        }

        Setting::write([
            'gp_license_key' => Crypt::encryptString($key),
            'gp_license_key_hint' => '…'.substr($key, -4),
            'gp_account_email' => mb_substr((string) $response->json('account.email'), 0, 190),
            'gp_account_name' => mb_substr((string) $response->json('account.name'), 0, 120),
        ]);
        Cache::forget(self::ACCOUNT_CACHE);

        return $back->with('status', __('Site connecté au compte GeniusPress :email : l’assistant IA utilise désormais vos crédits.', ['email' => $response->json('account.email')]));
    }

    public function disconnect(PlatformClient $client)
    {
        if ($client->isConfigured()) {
            // La clé est révoquée sur la plateforme ; si elle est injoignable, la clé est tout de même oubliée ici.
            rescue(fn () => $client->request(10)->delete('license'), report: false);
        }
        Setting::write(['gp_license_key' => null, 'gp_license_key_hint' => null, 'gp_account_email' => null, 'gp_account_name' => null]);
        Cache::forget(self::ACCOUNT_CACHE);

        return redirect()->to(route('admin.settings.edit').'#ia')->with('status', __('Site déconnecté du compte GeniusPress.'));
    }

    public const ACCOUNT_CACHE = 'gp-platform-account';

    /** Compte relié (nom, solde, offre) pour les réglages, gardé 5 minutes ; null si non relié ou injoignable. */
    public static function account(): ?array
    {
        $client = app(PlatformClient::class);
        if (! $client->isConfigured()) {
            return null;
        }

        return Cache::remember(self::ACCOUNT_CACHE, now()->addMinutes(5), fn () => $client->account() ?? []) ?: null;
    }
}
