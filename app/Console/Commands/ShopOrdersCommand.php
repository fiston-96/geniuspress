<?php

namespace App\Console\Commands;

use App\Commerce\Commerce;
use App\Commerce\Online\Orders;
use Illuminate\Console\Command;

/**
 * Boutique en ligne : annule les commandes à payer en ligne restées impayées après le délai choisi
 * (leur stock redevient disponible), après avoir revérifié leur paiement auprès de la passerelle.
 */
class ShopOrdersCommand extends Command
{
    protected $signature = 'geniuspress:shop-orders';

    protected $description = 'Libère le stock des commandes en ligne restées impayées';

    public function handle(): int
    {
        if (! Commerce::enabled()) {
            return self::SUCCESS;
        }
        $count = Orders::expireUnpaid();
        $this->info(trans_choice(':count commande impayée annulée.|:count commandes impayées annulées.', $count, ['count' => $count]));

        return self::SUCCESS;
    }
}
