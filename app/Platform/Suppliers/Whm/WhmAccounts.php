<?php

namespace App\Platform\Suppliers\Whm;

use App\Platform\Models\Service;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * Comptes cPanel des clients sur le serveur revendeur (WHM) : création après paiement,
 * ouverture de cPanel ou du webmail sans mot de passe (create_user_session), suspension à
 * l'échéance et réactivation au renouvellement. Le mot de passe du compte n'est jamais gardé :
 * le client entre toujours par son espace GeniusPress.
 */
class WhmAccounts
{
    /** Services d'accès en un clic : cPanel et webmail. */
    public const SERVICES = ['cpanel' => 'cpaneld', 'webmail' => 'webmaild'];

    public function __construct(private WhmClient $client) {}

    public function configured(): bool
    {
        return $this->client->configured();
    }

    /**
     * Crée le compte cPanel du service (formule WHM = provider_ref) et renvoie son identifiant et son IP.
     *
     * @return array{account: string, ip: ?string}
     */
    public function create(Service $service): array
    {
        $domain = strtolower(trim((string) $service->domain));
        if ($domain === '') {
            throw new WhmException(__('Aucun nom de domaine pour ce service : un compte cPanel en exige un.'));
        }
        $email = (string) $service->customer?->email;
        $last = null;
        foreach (self::usernames($domain) as $username) {
            try {
                $data = $this->client->call('createacct', array_filter([
                    'username' => $username,
                    'domain' => $domain,
                    'plan' => (string) $service->provider_ref,
                    'contactemail' => $email,
                    // Mot de passe fort jamais gardé ni montré : l'accès se fait par session à usage unique.
                    'password' => Str::password(24),
                    'language' => $service->customer?->locale === 'en' ? 'en' : 'fr',
                ], fn ($v) => $v !== ''));

                return ['account' => $username, 'ip' => is_string($data['ip'] ?? null) ? $data['ip'] : null];
            } catch (WhmException $e) {
                // Identifiant déjà pris sur le serveur : on essaie le suivant ; toute autre erreur remonte.
                if (! preg_match('/(already|exist|taken|reserved|in use|déjà)/i', $e->getMessage())) {
                    throw $e;
                }
                $last = $e;
            }
        }

        throw $last ?? new WhmException(__('Impossible de trouver un identifiant cPanel libre.'));
    }

    /**
     * Identifiants cPanel essayés pour un domaine : lettres et chiffres, 16 caractères au plus,
     * commençant par une lettre (jamais par « test »).
     *
     * @return list<string>
     */
    public static function usernames(string $domain): array
    {
        $base = preg_replace('/[^a-z0-9]/', '', strtolower(Str::ascii(explode('.', $domain)[0])));
        if ($base === '' || ! ctype_alpha($base[0]) || str_starts_with($base, 'test')) {
            $base = 'gp'.$base;
        }
        $base = substr($base, 0, 8);
        $short = substr($base, 0, 6);

        return array_values(array_unique([$base, $short.random_int(10, 99), $short.random_int(10, 99), 'gp'.Str::lower(Str::random(6))]));
    }

    /** Adresse à usage unique qui ouvre cPanel ou le webmail du compte, sans mot de passe. */
    public function session(Service $service, string $target = 'cpanel'): string
    {
        return $this->sessionFor((string) $service->account, $target);
    }

    /** Même chose pour un compte du serveur désigné par son identifiant (console). */
    public function sessionFor(string $user, string $target = 'cpanel'): string
    {
        $data = $this->client->call('create_user_session', ['user' => $user, 'service' => self::SERVICES[$target] ?? 'cpaneld']);
        $url = (string) ($data['url'] ?? '');
        if (! str_starts_with($url, 'https://')) {
            throw new WhmException(__('Le serveur cPanel n’a pas renvoyé d’adresse de connexion.'));
        }

        return $url;
    }

    public function suspend(Service $service, string $reason): void
    {
        $this->client->call('suspendacct', ['user' => (string) $service->account, 'reason' => mb_substr($reason, 0, 200)]);
    }

    public function unsuspend(Service $service): void
    {
        $this->client->call('unsuspendacct', ['user' => (string) $service->account]);
    }

    /**
     * Formules (packages) du revendeur, pour choisir celle d'une offre. Gardées dix minutes.
     *
     * @return list<string>
     */
    public function packages(bool $fresh = false): array
    {
        if ($fresh) {
            Cache::forget('whm-packages');
        }

        return Cache::remember('whm-packages', now()->addMinutes(10), function () {
            $packages = $this->client->call('listpkgs')['pkg'] ?? [];

            return array_values(array_filter(array_map(fn ($p) => is_array($p) ? (string) ($p['name'] ?? '') : '', (array) $packages)));
        });
    }

    /**
     * Tous les comptes du revendeur avec leur espace disque (Mo), pour la console. Gardés dix minutes.
     *
     * @return array<string, array{user: string, domain: string, used: float, limit: ?float, suspended: bool, package: string, created: ?string}>
     */
    public function accounts(bool $fresh = false): array
    {
        if ($fresh) {
            Cache::forget('whm-accounts');
        }

        return Cache::remember('whm-accounts', now()->addMinutes(10), function () {
            $mb = fn ($v) => is_numeric(rtrim((string) $v, 'M')) ? (float) rtrim((string) $v, 'M') : null;
            $list = [];
            foreach ((array) ($this->client->call('listaccts')['acct'] ?? []) as $a) {
                if (! is_array($a) || ($a['user'] ?? '') === '') {
                    continue;
                }
                $list[(string) $a['user']] = [
                    'user' => (string) $a['user'],
                    'domain' => (string) ($a['domain'] ?? ''),
                    'used' => $mb($a['diskused'] ?? 0) ?? 0.0,
                    'limit' => $mb($a['disklimit'] ?? null),
                    'suspended' => (bool) ($a['suspended'] ?? false),
                    'package' => (string) ($a['plan'] ?? ''),
                    'created' => isset($a['unix_startdate']) ? date('Y-m-d', (int) $a['unix_startdate']) : null,
                ];
            }
            ksort($list);

            return $list;
        });
    }

    /**
     * Comptes créés par le revendeur et nombre permis par son contrat (null : sans limite).
     *
     * @return array{used: int, limit: ?int}
     */
    public function capacity(): array
    {
        $counts = (array) ($this->client->call('acctcounts')['reseller'] ?? []);
        if (! isset($counts['active'])) {
            throw new WhmException(__('Le serveur cPanel n’a pas renvoyé le nombre de comptes.'));
        }
        $limit = $counts['limit'] ?? null;

        return ['used' => (int) $counts['active'] + (int) ($counts['suspended'] ?? 0), 'limit' => is_numeric($limit) && $limit > 0 ? (int) $limit : null];
    }

    /** Change la formule (package) d'un compte : espace, boîtes e-mail, bases… */
    public function changePackage(string $user, string $package): void
    {
        $this->client->call('changepackage', ['user' => $user, 'pkg' => $package]);
        Cache::forget('whm-accounts');
    }

    /**
     * Espace disque du compte (Mo), pour l'espace client. Null si le serveur ne répond pas.
     *
     * @return array{used: float, limit: ?float}|null
     */
    public function usage(Service $service): ?array
    {
        return Cache::remember('whm-usage:'.$service->id, now()->addMinutes(30), function () use ($service) {
            try {
                $account = $this->client->call('accountsummary', ['user' => (string) $service->account])['acct'][0] ?? null;
            } catch (WhmException $e) {
                report($e);

                return null;
            }
            if (! is_array($account)) {
                return null;
            }
            $mb = fn ($v) => is_numeric(rtrim((string) $v, 'M')) ? (float) rtrim((string) $v, 'M') : null;

            return ['used' => $mb($account['diskused'] ?? 0) ?? 0.0, 'limit' => $mb($account['disklimit'] ?? null)];
        });
    }
}
