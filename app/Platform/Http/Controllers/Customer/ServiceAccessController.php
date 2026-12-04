<?php

namespace App\Platform\Http\Controllers\Customer;

use App\Platform\Domains\DomainService;
use App\Platform\Domains\HostingDns;
use App\Platform\Models\Domain;
use App\Platform\Models\Service;
use App\Platform\PlatformException;
use App\Platform\Suppliers\Whm\WhmAccounts;
use App\Platform\Suppliers\Whm\WhmException;
use Illuminate\Http\Request;

/**
 * Accès du client à son hébergement cPanel : cPanel et webmail ouverts en un clic (session
 * à usage unique, sans mot de passe), et domaine relié automatiquement à l'hébergement.
 * Le serveur et le fournisseur ne sont jamais nommés : erreurs montrées en termes neutres.
 */
class ServiceAccessController extends CustomerController
{
    public function open(Request $request, Service $service, string $target, WhmAccounts $accounts)
    {
        $this->own($request, $service);
        abort_unless($service->hasCpanel(), 404);
        try {
            $url = $accounts->session($service, $target);
        } catch (WhmException $e) {
            report($e);

            return back()->withErrors(['service' => __('Votre hébergement est momentanément inaccessible. Réessayez dans quelques minutes.')]);
        }

        return redirect()->away($url);
    }

    /** Site et e-mails du domaine (géré dans l'espace client) dirigés vers l'hébergement. */
    public function pointDomain(Request $request, Service $service)
    {
        $this->own($request, $service);
        abort_unless($service->hasCpanel() && $service->server_ip, 404);
        $domain = Domain::query()->where('customer_id', $service->customer_id)->where('name', $service->domain)->where('status', 'active')->first();
        if (! $domain) {
            return back()->withErrors(['service' => __('Ce domaine n’est pas géré dans votre espace : ajoutez les enregistrements indiqués chez son gestionnaire.')]);
        }
        if ($domain->site_slug) {
            return back()->withErrors(['service' => __('Ce domaine affiche votre site GeniusPress : débranchez-le d’abord dans Domaines.')]);
        }
        try {
            $zone = DomainService::zoneFor($domain);
            DomainService::forCustomer(fn () => HostingDns::apply($zone, $domain->name, (string) $service->server_ip));
        } catch (PlatformException $e) {
            return back()->withErrors(['service' => $e->getMessage()]);
        }

        return back()->with('status', __('Domaine relié à votre hébergement : le site et les e-mails y arrivent d’ici quelques heures au plus.'));
    }
}
