<?php

namespace App\Platform\Suppliers;

use App\Models\Setting;
use App\Platform\Money;
use App\Platform\PlatformException;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Taux de change automatiques : cours officiels du jour (banques centrales, via l'API publique
 * Frankfurter, sans clé), plus une marge de change réglée dans la console. Ils remplacent chaque
 * jour les taux saisis à la main (1 EUR = x devise, App\Platform\Suppliers\SupplierPricing).
 *
 * La marge s'applique aux devises de paiement des clients, pas à la devise de la plateforme
 * (dollar) : les coûts des fournisseurs (en euros) restent convertis au cours réel, et un client
 * qui paie une offre en dollars dans sa devise locale paie le cours officiel plus la marge.
 */
final class ExchangeRates
{
    public const SOURCE = 'https://api.frankfurter.dev/v2/rates';

    public const DEFAULT_MARGIN = 2.0;

    public static function auto(): bool
    {
        return (bool) Setting::read('platform_fx_auto', false);
    }

    public static function margin(): float
    {
        return (float) Setting::read('platform_fx_margin', self::DEFAULT_MARGIN);
    }

    /** Cours officiels de la dernière mise à jour (sans marge) : [devise => taux]. */
    public static function official(): array
    {
        return (array) Setting::read('platform_fx_official', []);
    }

    /** Date du cours officiel et heure de la dernière mise à jour, ou null. */
    public static function lastUpdate(): ?array
    {
        $at = Setting::read('platform_fx_updated_at');

        return $at ? ['date' => (string) Setting::read('platform_fx_date'), 'at' => \Illuminate\Support\Carbon::parse($at)] : null;
    }

    /**
     * Lit les cours du jour, ajoute la marge et enregistre les taux utilisés partout.
     * Une devise absente de la réponse garde son taux précédent.
     *
     * @return int nombre de devises mises à jour
     *
     * @throws PlatformException message affichable
     */
    public function refresh(): int
    {
        $currencies = array_values(array_diff(Money::CURRENCIES, ['EUR']));
        try {
            $response = Http::timeout(15)->acceptJson()->get(self::SOURCE, ['base' => 'EUR', 'quotes' => implode(',', $currencies)]);
        } catch (Throwable) {
            throw new PlatformException(__('Le service des taux de change ne répond pas. Les taux actuels sont gardés.'));
        }
        $rows = $response->successful() ? $response->json() : null;
        if (! is_array($rows)) {
            throw new PlatformException(__('Le service des taux de change ne répond pas. Les taux actuels sont gardés.'));
        }

        $official = [];
        $date = null;
        foreach ($rows as $row) {
            $quote = is_array($row) ? strtoupper((string) ($row['quote'] ?? '')) : '';
            $rate = is_array($row) ? ($row['rate'] ?? null) : null;
            if (in_array($quote, $currencies, true) && is_numeric($rate) && (float) $rate > 0) {
                $official[$quote] = (float) $rate;
                $date ??= is_string($row['date'] ?? null) ? $row['date'] : null;
            }
        }
        if (! $official) {
            throw new PlatformException(__('Le service des taux de change ne répond pas. Les taux actuels sont gardés.'));
        }

        $platform = strtoupper((string) config('geniuspress.platform.currency', 'USD'));
        $factor = 1 + max(0, min(20, self::margin())) / 100;
        $rates = (array) Setting::read('platform_supplier_rates', []);
        foreach ($official as $currency => $rate) {
            $rates[$currency] = self::format($currency === $platform ? $rate : $rate * $factor);
        }
        Setting::write([
            'platform_supplier_rates' => $rates,
            'platform_fx_official' => array_map(fn ($r) => self::format($r), $official),
            'platform_fx_date' => $date,
            'platform_fx_updated_at' => now()->toIso8601String(),
        ]);

        return count($official);
    }

    /** Taux enregistré en texte, sans zéros inutiles (« 1.0863 », « 2534.75 »). */
    private static function format(float $rate): string
    {
        return rtrim(rtrim(number_format($rate, 6, '.', ''), '0'), '.');
    }
}
