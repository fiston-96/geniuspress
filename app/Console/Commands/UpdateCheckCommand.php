<?php

namespace App\Console\Commands;

use App\Updates\Updates;
use Illuminate\Console\Command;
use RuntimeException;

/** Recherche quotidienne d'une nouvelle version (App\Updates\Updates). */
class UpdateCheckCommand extends Command
{
    protected $signature = 'geniuspress:update-check';

    protected $description = 'Cherche une nouvelle version de GeniusPress et prévient les administrateurs';

    public function handle(Updates $updates): int
    {
        try {
            $release = $updates->checkAndNotify();
        } catch (RuntimeException $e) {
            // Serveur injoignable : nouvel essai demain, sans déranger personne.
            $this->warn($e->getMessage());

            return self::SUCCESS;
        }
        $this->info($release ? 'Version disponible : '.$release->version : 'GeniusPress '.Updates::current().' : à jour.');

        return self::SUCCESS;
    }
}
