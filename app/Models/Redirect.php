<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * Redirection 301 d'une ancienne adresse du site vers la nouvelle. Créée automatiquement quand une
 * page ou un article en ligne change d'adresse (Concerns\RecordsRedirects), ou à la main
 * (Marketing → Redirections). Servie seulement quand aucune page ne répond à l'adresse.
 */
#[Fillable(['from_path', 'to_path', 'automatic'])]
class Redirect extends Model
{
    protected function casts(): array
    {
        return ['automatic' => 'boolean', 'last_hit_at' => 'datetime'];
    }

    /** Chemin normalisé : « /a/b », sans domaine, sans « / » final, sans paramètres. */
    public static function normalize(?string $path): string
    {
        $path = (string) parse_url(trim((string) $path), PHP_URL_PATH);

        return '/'.trim(rawurldecode($path), '/');
    }

    /**
     * Enregistre « ancienne → nouvelle » : les redirections qui menaient à l'ancienne adresse mènent
     * maintenant à la nouvelle (pas de chaîne), et la nouvelle adresse n'est plus redirigée.
     */
    public static function record(string $from, string $to, bool $automatic = true): void
    {
        $from = self::normalize($from);
        $to = self::normalize($to);
        if ($from === $to || $from === '/') {
            return;
        }
        static::query()->where('to_path', $from)->update(['to_path' => $to]);
        static::query()->where('from_path', $to)->delete();
        static::query()->updateOrCreate(['from_path' => $from], ['to_path' => $to, 'automatic' => $automatic]);
        static::query()->whereColumn('from_path', 'to_path')->delete();
    }

    /** Redirection de l'adresse demandée (comptée), ou null. */
    public static function match(string $path): ?self
    {
        $redirect = static::query()->where('from_path', self::normalize($path))->first();
        $redirect?->forceFill(['hits' => $redirect->hits + 1, 'last_hit_at' => now()])->saveQuietly();

        return $redirect;
    }
}
