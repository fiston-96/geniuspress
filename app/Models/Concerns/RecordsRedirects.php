<?php

namespace App\Models\Concerns;

use App\Models\Redirect;

/**
 * Page ou article en ligne dont l'adresse change (adresse, langue, page d'accueil) : l'ancienne
 * adresse redirige vers la nouvelle (301), pour les liens déjà partagés et les moteurs de recherche.
 */
trait RecordsRedirects
{
    public static function bootRecordsRedirects(): void
    {
        static::updated(function ($model) {
            if (! $model->wasChanged(['slug', 'locale', 'is_home']) || $model->getOriginal('status') !== 'published') {
                return;
            }
            $old = $model->newFromBuilder($model->getRawOriginal());
            rescue(fn () => Redirect::record($old->url(), $model->url()), report: true);
        });
    }
}
