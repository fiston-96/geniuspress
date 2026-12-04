<?php

namespace App\Platform\Domains;

use App\Platform\Models\Domain;
use App\Platform\PlatformException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * Registraire de test : aucun appel réseau. Règles déterministes : un nom est
 * pris s'il est déjà enregistré sur la plateforme, s'il fait partie des noms
 * réservés ou s'il contient « pris » ou « taken ». Un nom contenant « echec »
 * fait échouer l'enregistrement (pour tester la reprise).
 */
class SandboxRegistrar implements DomainRegistrar, ManagesDns, ManagesZone
{
    public const RESERVED = ['google', 'facebook', 'geniuspress', 'example', 'exemple'];

    public function name(): string
    {
        return 'sandbox';
    }

    /** Zones DNS modifiées (pour les tests) : domaine → adresse IP. */
    public static array $pointed = [];

    public function contactFields(): array
    {
        return [];
    }

    public function maxRenewYears(): int
    {
        return 10;
    }

    public function pointTo(string $domain, string $ip): void
    {
        self::$pointed[$domain] = $ip;
    }

    public function sendAuthCode(string $domain): void {}

    // ─── Gestion du domaine (zone gardée en cache, aucun appel réseau) ───

    private function zone(string $domain): array
    {
        return \Illuminate\Support\Facades\Cache::get('sandbox-zone:'.$domain, [
            'records' => [['id' => '1', 'type' => 'A', 'name' => '@', 'value' => '192.0.2.10', 'ttl' => 3600]],
            'nameservers' => ['ns1.geniuspress.test', 'ns2.geniuspress.test'],
            'transfer_lock' => true, 'next' => 2,
        ]);
    }

    private function save(string $domain, array $zone): void
    {
        \Illuminate\Support\Facades\Cache::forever('sandbox-zone:'.$domain, $zone);
    }

    public function records(string $domain): array
    {
        return array_values($this->zone($domain)['records']);
    }

    public function addRecord(string $domain, array $record): void
    {
        $zone = $this->zone($domain);
        $zone['records'][] = ['id' => (string) $zone['next']++] + $record;
        $this->save($domain, $zone);
    }

    public function updateRecord(string $domain, string $id, array $record): void
    {
        $zone = $this->zone($domain);
        $zone['records'] = array_map(fn ($r) => $r['id'] === $id ? ['id' => $id] + $record : $r, $zone['records']);
        $this->save($domain, $zone);
    }

    public function deleteRecord(string $domain, string $id): void
    {
        $zone = $this->zone($domain);
        $zone['records'] = array_values(array_filter($zone['records'], fn ($r) => $r['id'] !== $id));
        $this->save($domain, $zone);
    }

    public function details(string $domain): array
    {
        $zone = $this->zone($domain);

        return ['nameservers' => $zone['nameservers'], 'transfer_lock' => $zone['transfer_lock']];
    }

    public function setNameservers(string $domain, array $nameservers): void
    {
        $zone = $this->zone($domain);
        $zone['nameservers'] = array_values($nameservers);
        $this->save($domain, $zone);
    }

    public function defaultNameservers(): array
    {
        return ['ns1.geniuspress.test', 'ns2.geniuspress.test'];
    }

    public function setRedirect(string $domain, ?int $type, ?string $url): void {}

    public function setTransferLock(string $domain, bool $locked): void
    {
        $zone = $this->zone($domain);
        $zone['transfer_lock'] = $locked;
        $this->save($domain, $zone);
    }

    public function check(array $domains): array
    {
        $taken = Domain::query()->whereIn('name', $domains)->where('status', 'active')->pluck('name')->all();
        $out = [];
        foreach ($domains as $domain) {
            $label = Str::before($domain, '.');
            $out[$domain] = ! in_array($domain, $taken, true)
                && ! in_array($label, self::RESERVED, true)
                && ! str_contains($label, 'pris') && ! str_contains($label, 'taken');
        }

        return $out;
    }

    public function register(string $domain, int $years, array $contact): array
    {
        if (str_contains($domain, 'echec')) {
            throw new PlatformException(__('Le registraire a refusé l’enregistrement du domaine.'));
        }

        return ['reference' => 'SBX-'.Str::upper(Str::random(10)), 'expires_at' => now()->addYears($years)];
    }

    public function renew(string $domain, int $years, \DateTimeInterface $currentExpiry, ?string $reference): array
    {
        $from = Carbon::instance($currentExpiry)->isPast() ? now() : Carbon::instance($currentExpiry);

        return ['expires_at' => $from->copy()->addYears($years)];
    }
}
