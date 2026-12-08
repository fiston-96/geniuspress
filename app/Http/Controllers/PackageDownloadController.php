<?php

namespace App\Http\Controllers;

/**
 * Téléchargement du paquet prêt à l'emploi (/telecharger/geniuspress.zip) : la version la plus
 * récente de dist/geniuspress-{version}.zip, fabriquée par « php artisan geniuspress:package ».
 * Décompressé chez un hébergeur ou sous WAMP, XAMPP, Laragon, MAMP, il s'installe depuis le
 * navigateur, sans ligne de commande.
 *
 * Mises à jour en un clic : /telecharger/version.json donne la fiche signée de la dernière version
 * publiée (dist/geniuspress-{version}.json), /telecharger/geniuspress-{version}.zip son paquet.
 */
class PackageDownloadController extends Controller
{
    public function __invoke()
    {
        $latest = $this->latest('zip');
        abort_unless($latest, 404);

        return $this->send($latest);
    }

    public function release()
    {
        $manifest = $this->latest('json');
        abort_unless($manifest && is_file(substr($manifest, 0, -5).'.zip'), 404);

        return response((string) file_get_contents($manifest), 200, ['Content-Type' => 'application/json', 'Cache-Control' => 'public, max-age=600']);
    }

    public function version(string $version)
    {
        $path = $this->directory().'/geniuspress-'.$version.'.zip';
        abort_unless(is_file($path) && is_file(substr($path, 0, -4).'.json'), 404);

        return $this->send($path);
    }

    private function send(string $path)
    {
        return response()->download($path, basename($path), [
            'Content-Type' => 'application/zip',
            'Cache-Control' => 'public, max-age=3600',
        ]);
    }

    private function latest(string $extension): ?string
    {
        $pattern = '/geniuspress-(\d+\.\d+\.\d+)\.'.$extension.'$/';

        return collect(glob($this->directory().'/geniuspress-*.'.$extension) ?: [])
            ->filter(fn ($f) => preg_match($pattern, $f))
            ->sort(fn ($a, $b) => version_compare(preg_replace('/.*'.substr($pattern, 1, -1).'/', '$1', $a), preg_replace('/.*'.substr($pattern, 1, -1).'/', '$1', $b)))
            ->last();
    }

    private function directory(): string
    {
        return rtrim((string) config('geniuspress.updates.releases'), '/\\');
    }
}
