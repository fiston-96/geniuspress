<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

/**
 * Crée, une seule fois, la clé qui signe les versions publiées. La clé privée reste en dehors du
 * projet, chez la personne qui publie ; la clé publique est livrée avec le code.
 */
class ReleaseKeyCommand extends Command
{
    protected $signature = 'geniuspress:release-key {path : Fichier de la clé privée, en dehors du projet}';

    protected $description = 'Crée la clé de signature des versions de GeniusPress';

    public function handle(): int
    {
        $path = (string) $this->argument('path');
        $public = (string) config('geniuspress.updates.public_key');
        $dir = realpath(dirname($path));
        if ($dir === false || str_starts_with($dir.DIRECTORY_SEPARATOR, rtrim((string) realpath(base_path()), DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR)) {
            $this->error('Choisissez un dossier existant, en dehors du projet.');

            return self::FAILURE;
        }
        if (file_exists($path) || is_file($public)) {
            $this->error('Une clé existe déjà. La remplacer couperait les mises à jour des sites installés avec l’ancienne.');

            return self::FAILURE;
        }

        // Fichier de configuration minimal : sous Windows, OpenSSL n'en trouve souvent aucun.
        $config = tempnam(sys_get_temp_dir(), 'gp-ssl-');
        file_put_contents($config, "[req]\ndistinguished_name=dn\n[dn]\n");
        $options = ['private_key_bits' => 3072, 'private_key_type' => OPENSSL_KEYTYPE_RSA, 'config' => $config];
        $key = openssl_pkey_new($options);
        $ok = $key && openssl_pkey_export($key, $private, null, $options);
        @unlink($config);
        if (! $ok) {
            $this->error('OpenSSL n’a pas pu créer la clé.');

            return self::FAILURE;
        }
        touch($path);
        @chmod($path, 0600);
        file_put_contents($path, $private);
        File::ensureDirectoryExists(dirname($public));
        file_put_contents($public, openssl_pkey_get_details($key)['key']);

        $this->info('Clé privée : '.$path);
        $this->line('Gardez-en une copie en lieu sûr : sans elle, plus aucune mise à jour ne peut être publiée pour les sites déjà installés.');
        $this->info('Clé publique (à versionner) : '.$public);

        return self::SUCCESS;
    }
}
