<?php

namespace App\Platform\Deploy;

/**
 * Le serveur de GeniusPress n'appelle que des adresses publiques pour le compte d'un client :
 * jamais une adresse privée, locale ou réservée (le serveur lui-même, son réseau interne…).
 */
final class PublicAddress
{
    /** Valeur de remplacement pour les tests (adresse fixe, sans requête DNS). */
    public static ?string $fake = null;

    /** Adresse IPv4 publique de l'hôte, ou exception en français. */
    public static function resolve(string $host): string
    {
        $host = strtolower(trim($host));
        if (! preg_match('/^[a-z0-9]([a-z0-9-]{0,61}[a-z0-9])?(\.[a-z0-9]([a-z0-9-]{0,61}[a-z0-9])?)+$/', $host) && ! filter_var($host, FILTER_VALIDATE_IP)) {
            throw new DeployException(__('Adresse invalide : :host', ['host' => mb_substr($host, 0, 100)]));
        }
        $ip = self::$fake ?? (filter_var($host, FILTER_VALIDATE_IP) ? $host : gethostbyname($host));
        if (! self::isPublic($ip)) {
            throw new DeployException(__('L’adresse :host ne mène pas à un serveur public sur Internet.', ['host' => $host]));
        }

        return $ip;
    }

    /** Adresse vers laquelle pointe un nom de domaine aujourd'hui (DNS), sans contrôle. */
    public static function lookup(string $host): string
    {
        return self::$fake ?? gethostbyname($host);
    }

    public static function isPublic(string $ip): bool
    {
        return (bool) filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4 | FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE);
    }
}
