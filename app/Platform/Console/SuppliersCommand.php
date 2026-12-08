<?php

namespace App\Platform\Console;

use App\Models\Setting;
use App\Platform\Money;
use App\Platform\Notifications\SupplierBalanceLow;
use App\Platform\Notifications\SupplierPackagesUnknown;
use App\Platform\PlatformException;
use App\Platform\PlatformNotifier;
use App\Platform\Suppliers\Lws\LwsCatalog;
use App\Platform\Suppliers\Lws\LwsClient;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;

/**
 * Fournisseurs de la plateforme (LWS) :
 *
 *   php artisan geniuspress:suppliers balance   solde prépayé ; alerte aux exploitants sous le seuil (une fois par jour)
 *   php artisan geniuspress:suppliers sync      coûts d'achat des extensions et des offres « lws » ; alerte si des formules sont introuvables (une fois par semaine)
 *   php artisan geniuspress:suppliers domains   échéances réelles des domaines et hébergements LWS, renouvellement automatique LWS coupé
 */
class SuppliersCommand extends Command
{
    protected $signature = 'geniuspress:suppliers {action : balance, sync, domains ou rates}';

    protected $description = 'Solde et prix d’achat chez les fournisseurs (LWS)';

    public function handle(LwsClient $client, LwsCatalog $catalog): int
    {
        // Taux de change officiels du jour (si activés dans la console) : indépendants de LWS.
        if ($this->argument('action') === 'rates') {
            return $this->rates();
        }
        if (! $client->configured()) {
            $this->info(__('La connexion à LWS n’est pas configurée (console → Fournisseurs).'));

            return self::SUCCESS;
        }
        try {
            return match ($this->argument('action')) {
                'balance' => $this->balance($catalog),
                'sync' => $this->sync($catalog),
                'domains' => $this->domains(),
                default => $this->invalid(),
            };
        } catch (PlatformException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }
    }

    private function balance(LwsCatalog $catalog): int
    {
        $balance = $catalog->balance();
        $this->info(__('Solde LWS : :amount', ['amount' => Money::format($balance, 'EUR')]));
        $threshold = Money::parse((string) Setting::read('platform_lws_low_balance', '20'), 'EUR');
        if ($balance < $threshold && Cache::add('platform-lws-low-balance', true, now()->addDay())) {
            PlatformNotifier::admins(new SupplierBalanceLow('lws', $balance, 'EUR'));
        }

        return self::SUCCESS;
    }

    private function sync(LwsCatalog $catalog): int
    {
        $done = $catalog->sync();
        $this->info(__('Coûts LWS mis à jour : :tlds extension(s), :plans offre(s).', ['tlds' => $done['tlds'], 'plans' => $done['plans']]));
        $warning = LwsCatalog::warning($done);
        if ($warning === null) {
            return self::SUCCESS;
        }
        $this->warn($warning);
        // Synchronisation de la nuit : personne devant l'écran, donc les exploitants sont prévenus.
        if (Cache::add('platform-lws-unknown:'.md5(implode('|', $done['unknown'])), true, now()->addDays(7))) {
            PlatformNotifier::admins(new SupplierPackagesUnknown($done['unknown']));
        }

        return self::FAILURE;
    }

    private function rates(): int
    {
        if (! \App\Platform\Suppliers\ExchangeRates::auto()) {
            $this->info(__('Taux de change automatiques désactivés (console → Fournisseurs).'));

            return self::SUCCESS;
        }
        try {
            $count = app(\App\Platform\Suppliers\ExchangeRates::class)->refresh();
        } catch (PlatformException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }
        $this->info(__('Taux de change mis à jour : :count devise(s).', ['count' => $count]));

        return self::SUCCESS;
    }

    private function domains(): int
    {
        $done = app(\App\Platform\Suppliers\Lws\LwsAccounts::class)->syncAll();
        $this->info(__('Suivi LWS : :synced élément(s) à jour, :missing achat(s) introuvable(s).', $done));

        return self::SUCCESS;
    }

    private function invalid(): int
    {
        $this->error(__('Action inconnue. Actions : balance, sync, domains.'));

        return self::FAILURE;
    }
}
