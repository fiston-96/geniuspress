<?php

namespace App\Platform\Http\Controllers\Console;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Platform\Models\Plan;
use App\Platform\Models\Service;
use App\Platform\Models\TldPrice;
use App\Platform\Money;
use App\Platform\PlatformException;
use App\Platform\Suppliers\ExchangeRates;
use App\Platform\Suppliers\Lws\LwsCatalog;
use App\Platform\Suppliers\Lws\LwsClient;
use App\Platform\Suppliers\ServiceDesk;
use App\Platform\Suppliers\SupplierPricing;
use App\Platform\Suppliers\Whm\WhmAccounts;
use App\Platform\Suppliers\Whm\WhmClient;
use App\Platform\Suppliers\Whm\WhmException;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Crypt;

/**
 * Fournisseurs (LWS) : connexion à l'API (clé chiffrée, mode test), solde prépayé,
 * marge et taux de change, coûts et marges des extensions et des offres partenaires,
 * file de livraison des services à créer ou renouveler à la main.
 */
class SupplierController extends Controller
{
    public function index(LwsClient $client, SupplierPricing $pricing, WhmClient $whm)
    {
        return view('platform.admin.suppliers', [
            'client' => $client,
            'whm' => $whm,
            'whmTokenHint' => Setting::read('platform_whm_token_hint'),
            'keyHint' => Setting::read('platform_lws_key_hint'),
            'registrar' => \App\Platform\Domains\DomainService::active(),
            'registrarOpen' => $this->registrarOpen(),
            'lowBalance' => (string) Setting::read('platform_lws_low_balance', '20'),
            'pricing' => $pricing,
            'currencies' => array_values(array_diff(Money::CURRENCIES, ['EUR'])),
            'tlds' => TldPrice::query()->orderBy('tld')->get(),
            'plans' => Plan::query()->whereIn('kind', Plan::SUPPLIER_KINDS)->orderBy('kind')->orderBy('sort')->get(),
            'queue' => Service::query()->with(['customer', 'plan', 'order'])->whereNotNull('pending_action')->orderBy('updated_at')->get(),
            'recent' => Service::query()->with(['customer', 'plan'])->whereNull('pending_action')->latest('updated_at')->limit(20)->get(),
        ]);
    }

    public function settings(Request $request)
    {
        $data = $request->validate([
            'lws_login' => ['nullable', 'string', 'regex:/^\d{1,12}$/'],
            'lws_key' => ['nullable', 'string', 'max:200'],
            'lws_key_remove' => ['sometimes', 'boolean'],
            'lws_test' => ['sometimes', 'boolean'],
            'low_balance' => ['required', 'string', 'regex:/^\d{1,6}([.,]\d{1,2})?$/'],
            'markup' => ['required', 'string', 'regex:/^\d{1,3}([.,]\d{1,2})?$/'],
            'rates' => ['array'],
            'rates.*' => ['nullable', 'string', 'regex:/^\d{1,9}([.,]\d{1,6})?$/'],
            'fx_auto' => ['sometimes', 'boolean'],
            'fx_margin' => ['nullable', 'string', 'regex:/^\d{1,2}([.,]\d{1,2})?$/'],
            'registrar' => ['nullable', \Illuminate\Validation\Rule::in(array_keys(\App\Platform\Domains\DomainService::REGISTRARS))],
        ]);
        $values = [
            'platform_domain_registrar' => $data['registrar'] ?? \App\Platform\Domains\DomainService::active(),
            'platform_lws_login' => $data['lws_login'] ?? null,
            'platform_lws_test' => $request->boolean('lws_test'),
            'platform_lws_low_balance' => str_replace(',', '.', $data['low_balance']),
            'platform_supplier_markup' => str_replace(',', '.', $data['markup']),
            'platform_supplier_rates' => collect($data['rates'] ?? [])
                ->filter(fn ($rate, $currency) => in_array($currency, Money::CURRENCIES, true) && $rate !== null && $rate !== '')
                ->map(fn ($rate) => str_replace(',', '.', $rate))->all(),
        ];
        // Clé jamais réaffichée : un champ vide garde la clé enregistrée.
        $key = trim((string) ($data['lws_key'] ?? ''));
        if ($key !== '') {
            $values['platform_lws_key'] = Crypt::encryptString($key);
            $values['platform_lws_key_hint'] = '…'.substr($key, -4);
        } elseif ($request->boolean('lws_key_remove')) {
            $values['platform_lws_key'] = null;
            $values['platform_lws_key_hint'] = null;
        }
        // Taux automatiques : marge de change (0 à 20 %) ; les taux saisis restent ceux du jour tant qu'ils sont activés.
        $values['platform_fx_auto'] = $request->boolean('fx_auto');
        $values['platform_fx_margin'] = (string) min(20, (float) str_replace(',', '.', (string) ($data['fx_margin'] ?? ExchangeRates::DEFAULT_MARGIN)));
        if ($values['platform_fx_auto']) {
            unset($values['platform_supplier_rates']);
        }
        Setting::write($values);

        if ($values['platform_fx_auto']) {
            try {
                app(ExchangeRates::class)->refresh();
            } catch (PlatformException $e) {
                return back()->with('status', __('Réglages des fournisseurs enregistrés.'))->withErrors(['rates' => $e->getMessage()]);
            }
        }

        return back()->with('status', __('Réglages des fournisseurs enregistrés.'));
    }

    /** Taux officiels du jour, tout de suite (sans attendre la mise à jour de 6 h 30). */
    public function rates(ExchangeRates $rates)
    {
        try {
            $count = $rates->refresh();
        } catch (PlatformException $e) {
            return back()->withErrors(['rates' => $e->getMessage()]);
        }

        return back()->with('status', __('Taux de change mis à jour : :count devise(s).', ['count' => $count]));
    }

    /** Essai de connexion : lecture du solde prépayé. */
    public function test(LwsCatalog $catalog)
    {
        try {
            $balance = $catalog->balance();
        } catch (PlatformException $e) {
            return back()->withErrors(['lws' => $e->getMessage()]);
        }

        return back()->with('status', __('Connexion à LWS réussie. Solde prépayé : :amount.', ['amount' => Money::format($balance, 'EUR')]));
    }

    public function sync(LwsCatalog $catalog)
    {
        try {
            $done = $catalog->sync();
        } catch (PlatformException $e) {
            return back()->withErrors(['lws' => $e->getMessage()]);
        }

        $warning = LwsCatalog::warning($done);

        return back()->with('status', __('Coûts LWS mis à jour : :tlds extension(s), :plans offre(s).', ['tlds' => $done['tlds'], 'plans' => $done['plans']]))
            ->with('warnings', $warning ? [$warning] : null);
    }

    /** Offres partenaires conseillées (hébergement web, mail pro, stockage), d'après le catalogue LWS. */
    public function importOffers(Request $request, SupplierPricing $pricing)
    {
        $done = \App\Platform\Suppliers\Lws\LwsOffers::import($pricing, $request->boolean('reprice'));

        return back()->with('status', __('Offres partenaires : :created créée(s), :updated mise(s) à jour. Vérifiez les prix dans Offres.', $done));
    }

    /** Disponibilité d'un domaine chez LWS (lecture seule, fonctionne aussi en mode test). */
    public function checkDomain(Request $request, \App\Platform\Suppliers\Lws\LwsRegistrar $lws)
    {
        $domain = strtolower(trim((string) $request->validate(['domain' => ['required', 'string', 'max:190', 'regex:/^[a-z0-9-]+(\.[a-z0-9-]+)+$/i']])['domain']));
        try {
            $free = $lws->check([$domain])[$domain] ?? false;
        } catch (PlatformException $e) {
            return back()->withErrors(['lws' => $e->getMessage()]);
        }

        return back()->with('status', $free ? __('LWS : :domain est disponible.', ['domain' => $domain]) : __('LWS : :domain n’est pas disponible.', ['domain' => $domain]));
    }

    /** Échéances réelles des domaines et hébergements LWS (sinon fait chaque nuit). */
    public function syncDomains(\App\Platform\Suppliers\Lws\LwsAccounts $accounts)
    {
        try {
            $done = $accounts->syncAll();
        } catch (PlatformException $e) {
            return back()->withErrors(['lws' => $e->getMessage()]);
        }

        return back()->with('status', __('Suivi LWS : :synced élément(s) à jour, :missing achat(s) introuvable(s).', $done));
    }

    /** La vente de domaines est-elle ouverte aux clients avec le registraire choisi ? Sinon, pourquoi. */
    private function registrarOpen(): ?string
    {
        try {
            app(\App\Platform\Domains\DomainService::class)->registrar();

            return null;
        } catch (PlatformException) {
            return \App\Platform\Domains\DomainService::active() === 'lws'
                ? __('Fermée : connexion LWS absente, ou mode test (les achats seraient simulés alors que le client paie).')
                : __('Fermée : choisissez LWS pour vendre des domaines.');
        }
    }

    /** Prix conseillés (coût + marge) appliqués aux extensions dont le coût est connu. */
    public function applyTldPrices(SupplierPricing $pricing)
    {
        $count = 0;
        foreach (TldPrice::query()->whereNotNull('cost_register')->get() as $tld) {
            $register = $pricing->suggested($tld->cost_register, $tld->cost_currency, $tld->currency);
            $renew = $pricing->suggested($tld->cost_renew, $tld->cost_currency, $tld->currency);
            if ($register !== null && $renew !== null) {
                $tld->update(['register_price' => $register, 'renew_price' => $renew]);
                $count++;
            }
        }

        return back()->with('status', trans_choice('{0} Aucune extension mise à jour : réglez les taux de change.|{1} Prix conseillé appliqué à 1 extension.|[2,*] Prix conseillés appliqués à :count extensions.', $count));
    }

    /** Serveur revendeur cPanel (WHM) : adresse, port, identifiant revendeur, jeton (chiffré, jamais réaffiché). */
    public function whm(Request $request)
    {
        $data = $request->validate([
            'whm_host' => ['nullable', 'string', 'max:190', 'regex:/^[a-z0-9]([a-z0-9-]{0,61}[a-z0-9])?(\.[a-z0-9]([a-z0-9-]{0,61}[a-z0-9])?)+$/i'],
            'whm_port' => ['nullable', 'integer', 'min:1', 'max:65535'],
            'whm_user' => ['nullable', 'string', 'max:32', 'regex:/^[a-z][a-z0-9_-]{0,31}$/i'],
            'whm_token' => ['nullable', 'string', 'max:200', 'regex:/^[A-Za-z0-9]+$/'],
            'whm_token_remove' => ['sometimes', 'boolean'],
        ], [
            'whm_host.regex' => __('Adresse du serveur invalide : le nom seul, sans https:// ni port (ex. serveur.exemple.com).'),
            'whm_token.regex' => __('Jeton invalide : lettres et chiffres seulement, tel que WHM l’affiche.'),
        ]);
        $values = [
            'platform_whm_host' => strtolower(trim((string) ($data['whm_host'] ?? ''))) ?: null,
            'platform_whm_port' => (int) ($data['whm_port'] ?? 0) ?: WhmClient::DEFAULT_PORT,
            'platform_whm_user' => trim((string) ($data['whm_user'] ?? '')) ?: null,
        ];
        $token = trim((string) ($data['whm_token'] ?? ''));
        if ($token !== '') {
            $values['platform_whm_token'] = Crypt::encryptString($token);
            $values['platform_whm_token_hint'] = '…'.substr($token, -4);
        } elseif ($request->boolean('whm_token_remove')) {
            $values['platform_whm_token'] = null;
            $values['platform_whm_token_hint'] = null;
        }
        Setting::write($values);
        \Illuminate\Support\Facades\Cache::forget('whm-packages');

        return back()->with('status', __('Réglages du serveur cPanel enregistrés.'));
    }

    /** Essai de connexion au serveur cPanel : lecture des formules du revendeur. */
    public function whmTest(WhmAccounts $accounts)
    {
        try {
            $packages = $accounts->packages(fresh: true);
        } catch (WhmException $e) {
            return back()->withErrors(['whm' => $e->getMessage()]);
        }

        return back()->with('status', trans_choice('Connexion au serveur cPanel réussie : :count formule disponible.|Connexion au serveur cPanel réussie : :count formules disponibles.', count($packages), ['count' => count($packages)]));
    }

    /** Relance de la création d'un compte cPanel resté dans la file de livraison. */
    public function provision(Service $service, ServiceDesk $desk)
    {
        try {
            $desk->provisionCpanel($service);
        } catch (WhmException $e) {
            $service->update(['error' => mb_substr($e->getMessage(), 0, 255)]);

            return back()->withErrors(['whm' => $e->getMessage()]);
        }

        return back()->with('status', __('Compte cPanel créé : le client est prévenu et peut l’ouvrir depuis son espace.'));
    }

    /** Suspension ou réactivation manuelle d'un compte cPanel. */
    public function suspend(Request $request, Service $service, ServiceDesk $desk)
    {
        $suspend = $request->boolean('suspended');
        try {
            $desk->setSuspended($service, $suspend);
        } catch (WhmException $e) {
            return back()->withErrors(['whm' => $e->getMessage()]);
        }

        return back()->with('status', $suspend ? __('Compte cPanel suspendu.') : __('Compte cPanel réactivé.'));
    }

    public function done(Request $request, Service $service, ServiceDesk $desk)
    {
        $data = $request->validate([
            'note' => ['nullable', 'string', 'max:1000'],
            'expires_at' => ['nullable', 'date'],
        ]);
        $desk->markDone($service, ($data['note'] ?? '') !== '' ? $data['note'] : null, isset($data['expires_at']) ? Carbon::parse($data['expires_at'])->endOfDay() : null);

        return back()->with('status', __('Service marqué comme livré : le client est prévenu.'));
    }

    public function fail(Request $request, Service $service, ServiceDesk $desk)
    {
        $data = $request->validate(['reason' => ['required', 'string', 'max:255']]);
        $desk->markFailed($service, $data['reason']);

        return back()->with('status', __('Service marqué en échec : le client est prévenu. Pensez au remboursement.'));
    }
}
