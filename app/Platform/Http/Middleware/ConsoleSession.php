<?php

namespace App\Platform\Http\Middleware;

use App\Platform\ConsoleHost;
use Closure;
use Illuminate\Cookie\CookieJar;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Session propre à la console servie sur son sous-domaine (GP_CONSOLE_DOMAIN).
 *
 * Placé en tête du groupe « web », avant le chiffrement des cookies et la session :
 * sur le sous-domaine de la console, le cookie de session porte un autre nom
 * (« …_console ») et n'a pas d'attribut Domain (cookie limité à ce seul hôte), même si
 * SESSION_DOMAIN était réglé par erreur sur « .geniuspress.site ». Aucun cookie n'est donc
 * partagé avec /compte, /admin ni les sites hébergés. Réglages rétablis après la requête.
 */
class ConsoleSession
{
    public function handle(Request $request, Closure $next): Response
    {
        if (ConsoleHost::domain() === null || ! ConsoleHost::matches($request)) {
            return $next($request);
        }

        $session = config('session');
        $cookies = app('cookie');
        // La session déjà créée (processus qui sert plusieurs requêtes) garde son nom : on le change aussi.
        $store = app('session')->driver();
        config(['session.cookie' => $session['cookie'].'_console', 'session.domain' => null]);
        $store->setName($session['cookie'].'_console');
        $this->cookieDefaults($cookies, $session['path'] ?? '/', null, $session);

        try {
            return $next($request);
        } finally {
            config(['session.cookie' => $session['cookie'], 'session.domain' => $session['domain']]);
            $store->setName($session['cookie']);
            $this->cookieDefaults($cookies, $session['path'] ?? '/', $session['domain'], $session);
        }
    }

    private function cookieDefaults(CookieJar $cookies, string $path, ?string $domain, array $session): void
    {
        $cookies->setDefaultPathAndDomain($path, $domain, $session['secure'] ?? false, $session['same_site'] ?? null);
    }
}
