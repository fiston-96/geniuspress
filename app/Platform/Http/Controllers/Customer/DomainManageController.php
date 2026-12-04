<?php

namespace App\Platform\Http\Controllers\Customer;

use App\Platform\Domains\DomainService;
use App\Platform\Domains\ManagesZone;
use App\Platform\Models\Domain;
use App\Platform\PlatformException;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Gestion d'un domaine par son propriétaire, dans l'espace client : zone DNS (A, AAAA, CNAME, MX,
 * TXT, SRV, CAA), serveurs de noms, redirection et verrou de transfert. Le registraire (LWS) n'est
 * jamais nommé : tout passe par DomainService::zoneFor et forCustomer.
 */
class DomainManageController extends CustomerController
{
    private const HOST = '[a-z0-9]([a-z0-9-]{0,61}[a-z0-9])?(\.[a-z0-9]([a-z0-9-]{0,61}[a-z0-9])?)+\.?';

    public function show(Request $request, Domain $domain)
    {
        $this->own($request, $domain);
        $records = $details = [];
        $error = null;
        try {
            $zone = DomainService::zoneFor($domain);
            $records = DomainService::forCustomer(fn () => $zone->records($domain->name));
            $details = DomainService::forCustomer(fn () => $zone->details($domain->name));
            $defaults = $zone->defaultNameservers();
        } catch (PlatformException $e) {
            $error = $e->getMessage();
        }
        usort($records, fn ($a, $b) => [array_search($a['type'], ManagesZone::TYPES) ?: 99, $a['name']] <=> [array_search($b['type'], ManagesZone::TYPES) ?: 99, $b['name']]);

        return view('platform.customer.domain', [
            'domain' => $domain,
            'records' => $records,
            'details' => $details,
            'defaults' => $defaults ?? [],
            'error' => $error,
            'serverIp' => (string) config('geniuspress.platform.server_ip'),
            'types' => ManagesZone::TYPES,
            'ttls' => ManagesZone::TTLS,
        ]);
    }

    public function storeRecord(Request $request, Domain $domain)
    {
        return $this->act($request, $domain, fn (ManagesZone $zone) => $zone->addRecord($domain->name, $this->record($request)), __('Enregistrement ajouté. Il peut mettre jusqu’à quelques heures à être visible partout.'));
    }

    public function updateRecord(Request $request, Domain $domain, string $record)
    {
        return $this->act($request, $domain, function (ManagesZone $zone) use ($request, $domain, $record) {
            $this->existing($zone, $domain, $record);
            $zone->updateRecord($domain->name, $record, $this->record($request));
        }, __('Enregistrement modifié.'));
    }

    public function destroyRecord(Request $request, Domain $domain, string $record)
    {
        return $this->act($request, $domain, function (ManagesZone $zone) use ($domain, $record) {
            $this->existing($zone, $domain, $record);
            $zone->deleteRecord($domain->name, $record);
        }, __('Enregistrement supprimé.'));
    }

    public function nameservers(Request $request, Domain $domain)
    {
        if ($request->boolean('defaults')) {
            return $this->act($request, $domain, fn (ManagesZone $zone) => $zone->setNameservers($domain->name, $zone->defaultNameservers()),
                __('Serveurs de noms par défaut demandés : le changement prend quelques minutes, puis la zone DNS ci-dessus s’applique.'));
        }
        $data = $request->validate([
            'ns' => ['required', 'array', 'max:4'],
            'ns.*' => ['nullable', 'string', 'max:190', 'regex:/^'.self::HOST.'$/i'],
        ], ['ns.*.regex' => __('Serveur de noms invalide : un nom comme « ns1.exemple.com ».')]);
        $list = array_values(array_unique(array_filter(array_map(fn ($ns) => strtolower(rtrim(trim((string) $ns), '.')), $data['ns']))));
        if (count($list) < 2) {
            throw ValidationException::withMessages(['ns' => __('Indiquez au moins deux serveurs de noms différents.')]);
        }

        return $this->act($request, $domain, fn (ManagesZone $zone) => $zone->setNameservers($domain->name, $list),
            __('Serveurs de noms demandés : le changement prend quelques minutes. Avec d’autres serveurs, la zone DNS se gère chez eux.'));
    }

    public function redirect(Request $request, Domain $domain)
    {
        if ($request->isMethod('DELETE')) {
            return $this->act($request, $domain, function (ManagesZone $zone) use ($domain) {
                $zone->setRedirect($domain->name, null, null);
                $domain->update(['redirect_type' => null, 'redirect_url' => null]);
            }, __('Redirection retirée.'));
        }
        $data = $request->validate([
            'type' => ['required', Rule::in([301, 302])],
            'url' => ['required', 'url:http,https', 'max:500'],
        ]);
        if (in_array(strtolower((string) parse_url($data['url'], PHP_URL_HOST)), [$domain->name, 'www.'.$domain->name], true)) {
            throw ValidationException::withMessages(['url' => __('Le domaine ne peut pas se rediriger vers lui-même.')]);
        }

        return $this->act($request, $domain, function (ManagesZone $zone) use ($domain, $data) {
            $zone->setRedirect($domain->name, (int) $data['type'], $data['url']);
            $domain->update(['redirect_type' => (int) $data['type'], 'redirect_url' => $data['url']]);
        }, __('Redirection enregistrée.'));
    }

    public function lock(Request $request, Domain $domain)
    {
        $locked = $request->boolean('locked');

        return $this->act($request, $domain, fn (ManagesZone $zone) => $zone->setTransferLock($domain->name, $locked),
            $locked ? __('Verrou de transfert activé : personne ne peut transférer ce domaine ailleurs.') : __('Verrou de transfert retiré : vous pouvez transférer ce domaine avec son code de transfert.'));
    }

    /** Action sur la zone du domaine du client, avec un message clair si le registraire refuse. */
    private function act(Request $request, Domain $domain, callable $action, string $done)
    {
        $this->own($request, $domain);
        try {
            $zone = DomainService::zoneFor($domain);
            DomainService::forCustomer(fn () => $action($zone));
        } catch (PlatformException $e) {
            return back()->withErrors(['domain' => $e->getMessage()])->withInput();
        }

        return back()->with('status', $done);
    }

    private function existing(ManagesZone $zone, Domain $domain, string $id): void
    {
        abort_unless(collect($zone->records($domain->name))->contains('id', $id), 404);
    }

    /** @return array{type: string, name: string, value: string, ttl: int} */
    private function record(Request $request): array
    {
        $data = $request->validate([
            'type' => ['required', Rule::in(ManagesZone::TYPES)],
            'name' => ['required', 'string', 'max:190', 'regex:/^(@|\*|(\*\.)?[a-z0-9_]([a-z0-9_-]{0,61}[a-z0-9_])?(\.[a-z0-9_]([a-z0-9_-]{0,61}[a-z0-9_])?)*)$/i'],
            'value' => ['required', 'string', 'max:1000'],
            'ttl' => ['required', 'integer', Rule::in(ManagesZone::TTLS)],
        ], ['name.regex' => __('Nom invalide : « @ » pour le domaine lui-même, ou un sous-domaine comme « www » ou « mail ».')]);
        $type = $data['type'];
        $name = strtolower($data['name']);
        $value = trim(preg_replace('/\s+/', ' ', $data['value']));
        $host = '/^'.self::HOST.'$/i';
        $valid = match ($type) {
            'A' => (bool) filter_var($value, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4),
            'AAAA' => (bool) filter_var($value, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6),
            'CNAME' => (bool) preg_match($host, $value),
            'MX' => (bool) preg_match('/^(\d{1,5} )?'.self::HOST.'$/i', $value),
            'TXT' => $value !== '' && ! str_contains($value, "\n"),
            'SRV' => (bool) preg_match('/^\d{1,5} \d{1,5} \d{1,5} '.self::HOST.'$/i', $value),
            'CAA' => (bool) preg_match('/^\d{1,3} (issue|issuewild|iodef) "?[^"]{1,250}"?$/i', $value),
        };
        if (! $valid) {
            throw ValidationException::withMessages(['value' => match ($type) {
                'A' => __('Pour un enregistrement A, la valeur est une adresse IPv4 (ex. 192.0.2.1).'),
                'AAAA' => __('Pour un enregistrement AAAA, la valeur est une adresse IPv6.'),
                'CNAME' => __('Pour un CNAME, la valeur est un nom d’hôte (ex. site.exemple.com).'),
                'MX' => __('Pour un MX, indiquez la priorité puis le serveur (ex. « 10 mail.exemple.com »).'),
                'SRV' => __('Pour un SRV : priorité, poids, port, cible (ex. « 10 5 5060 sip.exemple.com »).'),
                'CAA' => __('Pour un CAA : drapeau, propriété, valeur (ex. « 0 issue letsencrypt.org »).'),
                default => __('Valeur invalide.'),
            }]);
        }
        if ($type === 'CNAME' && $name === '@') {
            throw ValidationException::withMessages(['name' => __('Un CNAME ne peut pas porter sur le domaine lui-même (@) : utilisez un enregistrement A.')]);
        }

        return ['type' => $type, 'name' => $name, 'value' => $value, 'ttl' => (int) $data['ttl']];
    }
}
