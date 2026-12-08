<?php

namespace App\Platform\Http\Controllers\Customer;

use App\Hosting\HostingException;
use App\Hosting\Site;
use App\Hosting\SiteProvisioner;
use App\Hosting\Trials;
use App\Platform\Domains\DnsLookup;
use App\Platform\Domains\DomainService;
use App\Platform\Models\ExternalDomain;
use App\Platform\PlanLimits;
use App\Platform\PlatformException;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Domaine acheté ailleurs, affiché sur un site hébergé du client. Le client règle lui-même la zone
 * DNS ; le branchement attend la preuve de propriété (TXT propre à son compte) et l'adresse du
 * serveur (A). Le certificat HTTPS est ensuite créé par scripts/hosting/certificats-essais.sh.
 */
class ExternalDomainController extends CustomerController
{
    private const MAX = 20;

    /** Relier un domaine demande des sites hébergés et l'adresse IP publique du serveur. */
    public static function enabled(): bool
    {
        return config('hosting.enabled') && filter_var(config('geniuspress.platform.server_ip'), FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) !== false;
    }

    public function store(Request $request)
    {
        abort_unless(self::enabled(), 404);
        $input = $request->validate(['external_domain' => ['required', 'string', 'max:190']])['external_domain'];
        $customer = $this->customer($request);
        try {
            [$label, $tld] = DomainService::parse($input);
            $platform = strtolower((string) config('hosting.domain'));
            $name = $label.'.'.$tld;
            if ($tld === null || ! preg_match('/^([a-z0-9]([a-z0-9-]*[a-z0-9])?\.)+[a-z]{2,63}$/', $name) || $name === $platform || str_ends_with($name, '.'.$platform)) {
                throw new PlatformException(__('Indiquez le nom de domaine complet, avec son extension (ex. monassociation.org).'));
            }
            if (ExternalDomain::query()->where(['customer_id' => $customer->id, 'name' => $name])->exists() || $customer->domains()->where('name', $name)->exists()) {
                throw new PlatformException(__('Vous avez déjà ajouté ce domaine.'));
            }
            if (ExternalDomain::query()->where('customer_id', $customer->id)->count() >= self::MAX) {
                throw new PlatformException(__('Vous ne pouvez pas ajouter plus de :count domaines.', ['count' => self::MAX]));
            }
        } catch (PlatformException $e) {
            return back()->withInput()->withErrors(['external_domain' => $e->getMessage()]);
        }
        ExternalDomain::create(['customer_id' => $customer->id, 'name' => $name, 'token' => Str::lower(Str::random(32))]);

        return back()->with('status', __('Domaine ajouté : il reste à régler ses enregistrements DNS.'));
    }

    public function connect(Request $request, ExternalDomain $external, Trials $trials, SiteProvisioner $provisioner, DnsLookup $dns)
    {
        $this->own($request, $external);
        abort_unless(self::enabled(), 404);
        $customer = $this->customer($request);
        $slug = $request->validate(['site' => ['required', 'string', Rule::in($trials->sitesFor($customer)->pluck('slug')->all())]])['site'];
        $site = $trials->siteOf($customer, $slug);
        $ip = (string) config('geniuspress.platform.server_ip');
        try {
            if (! $site || ! $site->isLive()) {
                throw new PlatformException(__('Ce domaine ne peut pas être branché sur ce site pour le moment.'));
            }
            if (($limits = PlanLimits::forCustomer($customer)) !== null && ! $limits['custom_domain']) {
                throw new PlatformException(__('Votre offre ne comprend pas de domaine personnalisé.'));
            }
            // Revérifié à chaque branchement : un domaine revendu change de mains.
            if (! in_array($external->proof(), array_map('trim', $dns->txt($external->proofName())), true)) {
                throw new PlatformException(__('L’enregistrement TXT « :name » n’est pas encore visible. Vérifiez-le chez le gestionnaire du domaine, puis réessayez : un changement DNS peut prendre quelques heures.', ['name' => $external->proofName()]));
            }
            if (! in_array($ip, $dns->a($external->name), true)) {
                throw new PlatformException(__('Le domaine ne mène pas encore à notre serveur : l’enregistrement A de « :name » doit valoir :ip. Un changement DNS peut prendre quelques heures.', ['name' => $external->name, 'ip' => $ip]));
            }
            $previous = $external->site_slug ? $trials->siteOf($customer, $external->site_slug) : null;
            if ($previous && $previous->id !== $site->id) {
                $this->release($external, $previous, $provisioner);
            }
            foreach (self::hosts($external) as $host) {
                $provisioner->addHost($site, $host);
            }
        } catch (PlatformException|HostingException $e) {
            return back()->withErrors(['external_domain' => $e->getMessage()]);
        }
        $external->update(['site_slug' => $site->slug, 'verified_at' => now()]);

        return back()->with('status', __(':domain est branché sur « :site ». Comptez de quelques minutes à quelques heures pour que l’adresse et son certificat HTTPS soient prêts partout.', ['domain' => $external->name, 'site' => $site->name]));
    }

    public function destroy(Request $request, ExternalDomain $external, Trials $trials, SiteProvisioner $provisioner)
    {
        $this->own($request, $external);
        if ($external->site_slug && ($site = $trials->siteOf($this->customer($request), $external->site_slug))) {
            $this->release($external, $site, $provisioner);
        }
        $external->delete();

        return back()->with('status', __('Domaine retiré de votre espace.'));
    }

    private function release(ExternalDomain $external, Site $site, SiteProvisioner $provisioner): void
    {
        foreach (self::hosts($external) as $host) {
            $provisioner->removeHost($site, $host);
        }
    }

    /** @return list<string> */
    private static function hosts(ExternalDomain $external): array
    {
        return [$external->name, 'www.'.$external->name];
    }
}
