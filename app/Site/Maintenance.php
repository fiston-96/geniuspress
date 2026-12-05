<?php

namespace App\Site;

use App\Models\Page;
use App\Models\Setting;
use Symfony\Component\HttpFoundation\Response;

/**
 * Mode maintenance (« Bientôt disponible ») : les visiteurs voient une page d'attente
 * (code 503, à réessayer plus tard), les personnes connectées voient le site normalement.
 * Page d'attente : une page du site choisie dans les réglages, sinon un écran simple.
 */
final class Maintenance
{
    public static function active(): bool
    {
        return (bool) Setting::read('maintenance_enabled', false);
    }

    public static function respond(SiteResponder $responder, string $locale): Response
    {
        $page = ($id = (int) Setting::read('maintenance_page', 0)) ? Page::query()->published()->find($id) : null;
        $response = $page && ! $page->isProtected()
            ? $responder->respond(SiteContext::forPage($page), 503)
            : response()->view('public.maintenance', [
                'locale' => $locale,
                'settings' => Setting::publicValues(),
                'title' => trim((string) Setting::read('maintenance_title', '')) ?: __('Bientôt disponible', [], $locale),
                'message' => trim((string) Setting::read('maintenance_message', '')) ?: __('Notre site est en préparation. Revenez très bientôt !', [], $locale),
            ], 503);
        $response->headers->set('Retry-After', '3600');
        $response->headers->set('Cache-Control', 'no-store');

        return $response;
    }
}
