<?php

namespace App\Site;

use App\Models\Setting;

/**
 * Codes de suivi externes (Google Analytics, pixel publicitaire…) : jamais chargés avant que le
 * visiteur les accepte dans la bannière de consentement. Sans code de suivi, pas de bannière : les
 * statistiques intégrées (App\Site\Analytics) n'utilisent aucun cookie.
 */
final class Consent
{
    /** Identifiant Google Analytics 4 (« G-XXXXXXX »). */
    public const GA_PATTERN = '/^G-[A-Z0-9]{4,20}$/';

    /** HTML à charger après acceptation, ou chaîne vide s'il n'y a rien à charger. */
    public static function scripts(): string
    {
        $html = '';
        $ga = (string) Setting::read('tracking_ga', '');
        if (preg_match(self::GA_PATTERN, $ga)) {
            $html .= '<script async src="https://www.googletagmanager.com/gtag/js?id='.$ga.'"></script>'
                ."<script>window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments);}gtag('js',new Date());gtag('config','".$ga."');</script>";
        }

        return $html.trim((string) Setting::read('tracking_code', ''));
    }

    public static function needed(): bool
    {
        return self::scripts() !== '';
    }
}
