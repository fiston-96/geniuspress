<?php

namespace App\Platform\Suppliers\Lws;

use App\Platform\Models\Plan;
use App\Platform\Models\TldPrice;

/**
 * Prix d'achat chez LWS (tarifs publics en euros HT) et solde du compte prépayé.
 * La synchronisation met à jour les coûts des extensions et des offres « lws » déjà
 * créées dans la console : les prix de vente restent ceux de l'exploitant.
 */
class LwsCatalog
{
    public function __construct(private LwsClient $client) {}

    /** Solde prépayé, en centimes d'euro. */
    public function balance(): int
    {
        return self::cents($this->client->get('/contact/0/credit'));
    }

    /**
     * Extensions vendues par LWS.
     *
     * @return array<string, array{register: int, renew: int, transfer: int}> « fr » → coûts en centimes d'euro
     */
    public function tlds(): array
    {
        $out = [];
        foreach ((array) $this->client->get('/domain/0/tlds') as $row) {
            $tld = ltrim(strtolower((string) ($row['tld'] ?? '')), '.');
            if ($tld === '') {
                continue;
            }
            $offer = (float) ($row['price_purchase_offer'] ?? 0);
            $out[$tld] = [
                'register' => self::cents($offer > 0 ? $offer : ($row['price_purchase'] ?? 0)),
                'renew' => self::cents($row['price_renew'] ?? 0),
                'transfer' => self::cents($row['price_transfer'] ?? 0),
            ];
        }
        ksort($out);

        return $out;
    }

    /**
     * Formules d'hébergement LWS et leur prix. L'API a deux formats :
     * - constaté le 8 décembre 2026 : { "prices_by_year": { "Perso": 47.88 } }, prix à l'année ;
     * - avant (et encore dans sa documentation) : { "LWS Perso": 1.99 }, prix au mois.
     * Une valeur illisible ou nulle est ignorée : elle ne doit jamais devenir un coût.
     *
     * @return array<string, array{month: int, year: int}> nom donné par LWS → centimes d'euro
     */
    public function packages(): array
    {
        $data = (array) $this->client->get('/hosting/0/priceall');
        $yearly = is_array($data['prices_by_year'] ?? null);
        $out = [];
        foreach ($yearly ? $data['prices_by_year'] : $data as $name => $price) {
            if (! is_numeric($price) || $price <= 0) {
                continue;
            }
            $cents = self::cents($price);
            $out[(string) $name] = $yearly
                ? ['month' => (int) round($cents / 12), 'year' => $cents]
                : ['month' => $cents, 'year' => $cents * 12];
        }

        return $out;
    }

    /**
     * Prix d'une formule d'après le nom enregistré dans l'offre : nom exact d'abord, sinon le même
     * nom sans le préfixe « LWS » ni la casse (« LWS Perso » = « Perso »).
     *
     * @param  array<string, array{month: int, year: int}>  $packages
     * @return array{month: int, year: int}|null
     */
    private static function find(array $packages, string $ref): ?array
    {
        if (isset($packages[$ref])) {
            return $packages[$ref];
        }
        $short = fn (string $name) => mb_strtolower((string) preg_replace('/^LWS\s+/i', '', trim($name)));
        foreach ($packages as $name => $prices) {
            if ($short((string) $name) === $short($ref)) {
                return $prices;
            }
        }

        return null;
    }

    /**
     * Coûts mis à jour dans les extensions et les offres « lws ». « unknown » : formules des offres
     * d'hébergement web absentes des prix LWS, dont le coût n'a pas pu être mis à jour (le mail pro
     * et le stockage ne sont pas dans l'API : leur absence est normale).
     *
     * @return array{tlds: int, plans: int, unknown: list<string>}
     */
    public function sync(): array
    {
        $tlds = $this->tlds();
        $updatedTlds = 0;
        foreach (TldPrice::query()->get() as $price) {
            if (isset($tlds[$price->tld])) {
                $price->update(['cost_register' => $tlds[$price->tld]['register'], 'cost_renew' => $tlds[$price->tld]['renew'], 'cost_currency' => 'EUR']);
                $updatedTlds++;
            }
        }

        $packages = $this->packages();
        $updatedPlans = 0;
        $unknown = [];
        foreach (Plan::query()->where('provider', 'lws')->whereNotNull('provider_ref')->get() as $plan) {
            if ($prices = self::find($packages, $plan->provider_ref)) {
                $plan->update(['cost' => $prices[$plan->period === 'year' ? 'year' : 'month'], 'cost_currency' => 'EUR']);
                $updatedPlans++;
            } elseif ($plan->kind === 'web_hosting') {
                $unknown[] = $plan->provider_ref;
            }
        }

        return ['tlds' => $updatedTlds, 'plans' => $updatedPlans, 'unknown' => array_values(array_unique($unknown))];
    }

    /**
     * Avertissement pour l'exploitant quand des formules n'ont pas été reconnues, sinon null.
     *
     * @param  array{tlds: int, plans: int, unknown: list<string>}  $done  résultat de sync()
     */
    public static function warning(array $done): ?string
    {
        return $done['unknown'] === [] ? null : __('Formules d’hébergement introuvables dans les prix LWS : :names. Le coût de ces offres n’a pas été mis à jour.', ['names' => implode(', ', $done['unknown'])]);
    }

    public static function cents(mixed $euros): int
    {
        return (int) round((float) $euros * 100);
    }
}
