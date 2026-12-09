<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Newsletter : lot suivant des campagnes en cours (reprend aussi un envoi interrompu).
\Illuminate\Support\Facades\Schedule::command('geniuspress:newsletter-send')->everyMinute()->withoutOverlapping(20);

// Sauvegarde automatique (réglage du site : chaque jour, chaque semaine ou jamais) ; la commande décide si elle est due.
// Une fois par heure, mais pas à une minute précise : sans cron, les tâches ne partent qu'au passage d'un visiteur.
\Illuminate\Support\Facades\Schedule::command('geniuspress:backup --auto')->everyMinute()->withoutOverlapping(120)
    ->when(fn () => \Illuminate\Support\Facades\Cache::add('gp-tick-backup', 1, 3540));

// Nouvelle version de GeniusPress : une recherche par jour.
\Illuminate\Support\Facades\Schedule::command('geniuspress:update-check')->everyMinute()
    ->when(fn () => \Illuminate\Support\Facades\Cache::add('gp-tick-update', 1, 86100));

// Boutique en ligne : commandes impayées après le délai annulées (stock libéré), une fois par heure.
\Illuminate\Support\Facades\Schedule::command('geniuspress:shop-orders')->everyMinute()->withoutOverlapping(30)
    ->when(fn () => \Illuminate\Support\Facades\Cache::add('gp-tick-shop-orders', 1, 3540));
