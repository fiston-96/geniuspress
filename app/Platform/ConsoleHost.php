<?php

namespace App\Platform;

use App\Hosting\HostedBootstrap;
use Illuminate\Http\Request;

/**
 * Adresse de la console d'exploitation.
 *
 * Sans GP_CONSOLE_DOMAIN, la console est servie sous /console sur le domaine principal.
 * Avec GP_CONSOLE_DOMAIN=console.geniuspress.site, elle est servie à la racine de ce
 * sous-domaine (mêmes noms de routes « console.* »), avec sa propre session, et les
 * anciennes adresses /console/… y redirigent. Voir docs/developpeurs/plateforme-commerciale.md.
 */
final class ConsoleHost
{
    /** Sous-domaine de la console (« console.geniuspress.site »), ou null : console sous /console. */
    public static function domain(): ?string
    {
        $domain = trim((string) config('geniuspress.platform.console_domain'));
        // Tolère une adresse complète (« https://console.geniuspress.site/ ») dans le .env.
        $domain = preg_replace('#^[a-z][a-z0-9+.-]*://#i', '', $domain);
        $domain = rtrim((string) $domain, '/');

        return $domain === '' ? null : HostedBootstrap::normalizeHost($domain);
    }

    /** La requête vise-t-elle la console (son sous-domaine, ou /console sans sous-domaine) ? */
    public static function matches(Request $request): bool
    {
        $domain = self::domain();

        return $domain !== null
            ? strtolower($request->getHost()) === $domain
            : $request->is('console', 'console/*');
    }
}
