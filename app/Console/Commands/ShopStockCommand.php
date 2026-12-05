<?php

namespace App\Console\Commands;

use App\Commerce\Stock;
use Illuminate\Console\Command;

/**
 * Contrôle du stock de la boutique : la quantité de chaque produit dans chaque magasin
 * (shop_stocks) doit égaler la somme de son journal de mouvements. Ne corrige rien.
 */
class ShopStockCommand extends Command
{
    protected $signature = 'geniuspress:shop-stock {--check : Compare le stock au journal des mouvements}';

    protected $description = 'Vérifie que le stock de la boutique correspond au journal des mouvements';

    public function handle(): int
    {
        $issues = Stock::check();
        if ($issues === []) {
            $this->info('Stock conforme au journal des mouvements.');

            return self::SUCCESS;
        }
        $this->table(['Produit', 'Magasin', 'Stock', 'Journal'], array_map(fn ($i) => [$i['product_id'], $i['location_id'], $i['stock'], $i['journal']], $issues));
        $this->error(count($issues).' écart(s) entre le stock et le journal.');

        return self::FAILURE;
    }
}
