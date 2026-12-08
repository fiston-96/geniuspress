<?php

namespace App\Platform;

use App\Models\Page;

/**
 * Pages légales de la vitrine (website/legal.php). Tant que les conditions générales ne sont pas
 * publiées, l'inscription et le paiement ne demandent pas de les accepter.
 */
final class Legal
{
    /** Adresse de chaque page par langue : les mêmes que dans website/site.php. */
    public const SLUGS = [
        'terms' => ['fr' => 'conditions-generales', 'en' => 'terms'],
        'refunds' => ['fr' => 'remboursements', 'en' => 'refunds'],
        'legal' => ['fr' => 'mentions-legales', 'en' => 'legal-notice'],
        'privacy' => ['fr' => 'confidentialite', 'en' => 'privacy'],
    ];

    /** Adresse de la page publiée, dans la langue de l'interface ou à défaut en français ; null si elle n'existe pas. */
    public static function url(string $key): ?string
    {
        $locale = app()->getLocale() === 'en' ? 'en' : 'fr';
        foreach (array_unique([$locale, 'fr']) as $l) {
            if ($page = Page::query()->published()->where(['slug' => self::SLUGS[$key][$l], 'locale' => $l])->first()) {
                return $page->url();
            }
        }

        return null;
    }

    /** Le client doit accepter les conditions (elles sont publiées). */
    public static function required(): bool
    {
        return self::url('terms') !== null;
    }
}
