<?php

namespace App\Platform\Domains;

/**
 * Relie un domaine à un hébergement cPanel : site (@, www) et messagerie (mail, MX) vers
 * l'adresse IP du compte. Les autres enregistrements (TXT, SRV, CAA, sous-domaines) sont gardés.
 */
class HostingDns
{
    public const TTL = 3600;

    /**
     * Enregistrements à créer, pour les afficher quand le domaine est géré ailleurs.
     *
     * @return list<array{type: string, name: string, value: string}>
     */
    public static function records(string $domain, string $ip): array
    {
        return [
            ['type' => 'A', 'name' => '@', 'value' => $ip],
            ['type' => 'A', 'name' => 'www', 'value' => $ip],
            ['type' => 'A', 'name' => 'mail', 'value' => $ip],
            ['type' => 'MX', 'name' => '@', 'value' => '0 mail.'.$domain],
        ];
    }

    public static function apply(ManagesZone $zone, string $domain, string $ip): void
    {
        $wanted = self::records($domain, $ip);
        $names = array_unique(array_map(fn ($r) => $r['name'], $wanted));
        foreach ($zone->records($domain) as $record) {
            $name = strtolower(rtrim($record['name'], '.'));
            $name = $name === '' || $name === $domain ? '@' : $name;
            $replaced = (in_array($record['type'], ['A', 'AAAA', 'CNAME'], true) && in_array($name, ['@', 'www', 'mail'], true))
                || ($record['type'] === 'MX' && $name === '@');
            if ($replaced && in_array($name, $names, true)) {
                $zone->deleteRecord($domain, $record['id']);
            }
        }
        foreach ($wanted as $record) {
            $zone->addRecord($domain, $record + ['ttl' => self::TTL]);
        }
    }
}
