<?php

namespace App\Platform\Deploy;

/**
 * Paquet de GeniusPress téléchargé par l'installateur : le plus récent de
 * dist/geniuspress-{version}.zip (« php artisan geniuspress:package »), comme
 * /telecharger/geniuspress.zip. Réglable pour les tests (geniuspress.platform.deploy_package).
 */
final class Package
{
    public static function path(): ?string
    {
        $configured = config('geniuspress.platform.deploy_package');
        if (is_string($configured) && $configured !== '') {
            return is_file($configured) ? $configured : null;
        }

        return collect(glob(base_path('dist/geniuspress-*.zip')) ?: [])
            ->filter(fn ($f) => preg_match('/geniuspress-(\d+\.\d+\.\d+)\.zip$/', $f))
            ->sortBy(fn ($f) => preg_replace('/.*geniuspress-(\d+\.\d+\.\d+)\.zip$/', '$1', $f), SORT_NATURAL)
            ->last();
    }
}
