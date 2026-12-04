<?php

namespace App\Platform\Domains;

/**
 * Registraire qui laisse le client gérer lui-même son domaine depuis l'espace client :
 * zone DNS, serveurs de noms, redirection et verrou de transfert.
 * Les erreurs sont des PlatformException (message affichable) ou des exceptions du
 * fournisseur, que DomainService::forCustomer transforme en message pour le client.
 */
interface ManagesZone
{
    /** Types d'enregistrements que le client peut gérer. */
    public const TYPES = ['A', 'AAAA', 'CNAME', 'MX', 'TXT', 'SRV', 'CAA'];

    /** Durées de vie acceptées (secondes). */
    public const TTLS = [900, 1800, 3600, 7200, 21600, 43200, 86400];

    /** @return list<array{id: string, type: string, name: string, value: string, ttl: int}> */
    public function records(string $domain): array;

    /** @param array{type: string, name: string, value: string, ttl: int} $record */
    public function addRecord(string $domain, array $record): void;

    /** @param array{type: string, name: string, value: string, ttl: int} $record */
    public function updateRecord(string $domain, string $id, array $record): void;

    public function deleteRecord(string $domain, string $id): void;

    /** @return array{nameservers: list<string>, transfer_lock: bool} */
    public function details(string $domain): array;

    /** @param list<string> $nameservers 2 à 4 serveurs de noms */
    public function setNameservers(string $domain, array $nameservers): void;

    /** Serveurs de noms par défaut du registraire (pour revenir à la zone gérée ici). */
    public function defaultNameservers(): array;

    /** Redirection 301 ou 302 de tout le domaine vers une adresse ; null la retire. */
    public function setRedirect(string $domain, ?int $type, ?string $url): void;

    public function setTransferLock(string $domain, bool $locked): void;
}
