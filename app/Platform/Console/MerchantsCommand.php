<?php

namespace App\Platform\Console;

use App\Platform\Merchants\MerchantPayments;
use App\Platform\Merchants\Merchants;
use App\Platform\Merchants\MerchantTransfers;
use Illuminate\Console\Command;

/** Marchands : paiements restés en attente, envois en cours et pièces à supprimer (toutes les 10 minutes). */
class MerchantsCommand extends Command
{
    protected $signature = 'geniuspress:merchants';

    protected $description = 'Vérifie les paiements et envois en attente des marchands, supprime les pièces des anciennes demandes refusées';

    public function handle(MerchantPayments $payments, MerchantTransfers $transfers, Merchants $merchants): int
    {
        $confirmed = $payments->checkPending();
        $transfers->checkSending();
        $purged = $merchants->purge();
        $this->info(__('Paiements confirmés : :confirmed. Dossiers nettoyés : :purged.', ['confirmed' => $confirmed, 'purged' => $purged]));

        return self::SUCCESS;
    }
}
