<?php

namespace App\Console\Commands;

use App\Backup\Backups;
use Illuminate\Console\Command;

/**
 * Sauvegarde complète du site (base de données et fichiers).
 *
 *   php artisan geniuspress:backup                      → sauvegarde maintenant
 *   php artisan geniuspress:backup --auto               → seulement si la sauvegarde automatique est due (planificateur)
 *   php artisan geniuspress:backup --restore=NOM --force → restaure une sauvegarde
 *
 * Sur la plateforme commerciale (GP_PLATFORM=true), la commande travaille sur la sauvegarde « serveur » :
 * clients, exploitants et argent compris, dans storage/app/backups-platform, que l'administration du
 * site ne voit pas. Les sauvegardes automatiques (--auto) restent celles du site.
 */
class BackupCommand extends Command
{
    protected $signature = 'geniuspress:backup
        {--auto : Seulement si la sauvegarde automatique est due (réglage du site)}
        {--restore= : Nom ou chemin de la sauvegarde à restaurer}
        {--force : --restore : sans confirmation}';

    protected $description = 'Crée ou restaure une sauvegarde complète du site';

    public function handle(Backups $backups): int
    {
        $server = config('geniuspress.platform.enabled') ? $backups->withPlatform() : $backups;

        if ($restore = $this->option('restore')) {
            $path = $server->path(basename((string) $restore)) ?? (is_file((string) $restore) ? (string) $restore : null);
            if (! $path) {
                $this->error(__('Sauvegarde introuvable : :name', ['name' => $restore]));

                return self::FAILURE;
            }
            if (! $this->option('force') && ! $this->confirm(__('Remplacer le contenu actuel par cette sauvegarde ?'))) {
                return self::FAILURE;
            }
            $result = $server->restore($path);
            $this->info(__('Site restauré : :rows enregistrements et :files fichiers. Une copie de l’état précédent a été gardée : :safety', [
                'rows' => $result['rows'], 'files' => $result['files'], 'safety' => $result['safety'],
            ]));

            return self::SUCCESS;
        }

        $name = $this->option('auto') ? $backups->runScheduled() : $server->create();
        $this->info($name ? __('Sauvegarde créée : :name', ['name' => $name]) : __('Aucune sauvegarde automatique due.'));

        return self::SUCCESS;
    }
}
