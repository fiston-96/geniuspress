<?php

namespace App\Support;

/**
 * Certificats racine pour les appels HTTPS (catalogue des modèles, plateforme, IA, Google).
 *
 * Sous Windows, PHP lancé par Apache (WAMP, XAMPP, Laragon…) n'a souvent aucun fichier de
 * certificats (curl.cainfo vide dans phpForApache.ini) : chaque appel HTTPS échoue alors
 * avec « SSL certificate problem » (erreur cURL 60). On utilise dans ce cas le magasin de
 * certificats de Windows, sans rien télécharger ni désactiver la vérification.
 */
final class TrustedCertificates
{
    private static ?array $options = null;

    /** Options cURL à ajouter à chaque requête ([] si PHP sait déjà vérifier les certificats). */
    public static function curlOptions(): array
    {
        return self::$options ??= self::detect(PHP_OS_FAMILY, ini_get('curl.cainfo') ?: null, ini_get('openssl.cafile') ?: null);
    }

    /** @internal Exposé pour les tests. */
    public static function detect(string $os, ?string $curlCaInfo, ?string $opensslCaFile): array
    {
        if ($os !== 'Windows' || ! defined('CURLSSLOPT_NATIVE_CA')) {
            return [];
        }
        foreach ([$curlCaInfo, $opensslCaFile] as $file) {
            if ($file !== null && is_file($file)) {
                return [];
            }
        }

        return [CURLOPT_SSL_OPTIONS => CURLSSLOPT_NATIVE_CA];
    }
}
