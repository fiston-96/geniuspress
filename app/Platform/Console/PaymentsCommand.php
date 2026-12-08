<?php

namespace App\Platform\Console;

use App\Platform\Checkout;
use Illuminate\Console\Command;

/** Commandes de la plateforme : paiements en attente revérifiés, livraisons interrompues reprises (toutes les 10 minutes). */
class PaymentsCommand extends Command
{
    protected $signature = 'geniuspress:payments';

    protected $description = 'Revérifie les paiements en attente, reprend les commandes payées interrompues, annule celles jamais payées';

    public function handle(Checkout $checkout): int
    {
        $done = $checkout->recheck();
        $this->info(__('Paiements confirmés : :confirmed. Commandes reprises : :resumed. Commandes annulées : :canceled.', $done));

        return self::SUCCESS;
    }
}
