<?php

/**
 * Démonstrations des en-têtes et pieds de page de la bibliothèque de thème (ThemeLibrary),
 * pour l'audit responsive : une archive par modèle de thème, copiée d'un modèle de site
 * (dist/catalog/v1/{base}.zip) avec ce gabarit ajouté, servie sur /catalogue/zz-theme-{id}.
 *
 *   php scripts/responsive/theme-demos.php [modèle-de-base] [--clean]
 *
 * Écrit seulement dans le dossier du catalogue construit (dist/, non versionné) ; --clean les retire.
 */

use App\Templates\ThemeLibrary;

require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$dir = config('geniuspress.catalog.path');
foreach (glob($dir.'/zz-theme-*.zip') as $old) {
    unlink($old);
}
if (in_array('--clean', $argv, true)) {
    exit(0);
}
$base = $argv[1] ?? 'ong-horizon';
$source = $dir.'/'.$base.'.zip';
if (! is_file($source)) {
    fwrite(STDERR, "Modèle introuvable : {$source}\n");
    exit(1);
}

$count = 0;
foreach (['fr', 'en'] as $lang) {
    foreach (ThemeLibrary::all($lang) as $item) {
        if (! in_array($item['type'], ['header', 'footer'], true)) {
            continue;
        }
        $file = $dir.'/zz-theme-'.$item['id'].'.zip';
        if (! is_file($file)) {
            copy($source, $file);
        }
        $zip = new ZipArchive;
        $zip->open($file);
        $layouts = json_decode($zip->getFromName('layouts.json'), true) ?: [];
        $layouts[] = ['id' => 900 + count($layouts), 'name' => $item['name'], 'type' => $item['type'], 'content' => $item['content'], 'locale' => $lang,
            'status' => 'published', 'priority' => 10, 'conditions' => [['mode' => 'include', 'target' => 'all']]];
        $zip->addFromString('layouts.json', json_encode($layouts, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        $zip->close();
        $count++;
    }
}
echo "{$count} gabarit(s) ajouté(s).\n";
