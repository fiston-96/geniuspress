<?php

namespace App\Updates;

use App\Backup\Backups;
use App\Hosting\CurrentSite;
use App\Models\Setting;
use App\Models\User;
use App\Notifications\UpdateAvailable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;
use ZipArchive;

/**
 * Mises à jour en un clic d'un site installé depuis le paquet zip (hébergement mutualisé, WAMP…).
 *
 * Étapes appelées l'une après l'autre par l'écran, chacune dans sa requête pour ne pas dépasser les
 * durées des hébergeurs : download → extract → backup → install → finish. L'étape « install »
 * remplace le code (Swap) ; « finish » s'exécute déjà avec la nouvelle version et met la base à niveau.
 * Conception : docs/developpeurs/mises-a-jour.md.
 */
final class Updates
{
    public const STEPS = ['download', 'extract', 'backup', 'install', 'finish'];

    public static function current(): string
    {
        return (string) config('geniuspress.version');
    }

    /** Site hébergé par la plateforme : le code est partagé, rien à proposer ni à afficher. */
    public static function visible(): bool
    {
        return ! app(CurrentSite::class)->isHosted();
    }

    /** Pourquoi la mise à jour en un clic n'est pas possible ici, ou null. */
    public function blocker(): ?string
    {
        return match (true) {
            ! self::visible() || ! config('geniuspress.updates.enabled') => 'disabled',
            file_exists($this->root().'/.git') => 'git',
            Release::publicKey() === null => 'unsigned',
            ! class_exists(ZipArchive::class) => 'zip',
            ! is_writable($this->root()) => 'write',
            default => null,
        };
    }

    /** Dernière version connue, si elle est plus récente que celle installée. Aucun appel réseau. */
    public function available(): ?Release
    {
        $stored = Setting::read('update_latest');
        $key = Release::publicKey();
        if (! is_string($stored) || ! $key || ! self::visible()) {
            return null;
        }
        try {
            $release = Release::parse($stored, $key);
        } catch (Throwable) {
            return null;
        }

        return $release->newerThan(self::current()) ? $release : null;
    }

    public function checkedAt(): ?Carbon
    {
        $at = Setting::read('update_checked_at');

        return $at ? Carbon::parse($at) : null;
    }

    /** Demande la dernière version publiée. Rien d'autre que la requête n'est envoyé. */
    public function check(): ?Release
    {
        $key = Release::publicKey();
        if (! $key || ! self::visible() || ! config('geniuspress.updates.enabled')) {
            return null;
        }
        try {
            $response = Http::timeout(15)->connectTimeout(8)->get($this->url('version.json'));
        } catch (Throwable) {
            throw new RuntimeException(__('Le serveur des mises à jour ne répond pas. Réessayez plus tard.'));
        }
        // Aucune version publiée pour l'instant : ce n'est pas une erreur.
        if ($response->status() === 404) {
            Setting::write(['update_checked_at' => now()->toIso8601String(), 'update_latest' => null]);

            return null;
        }
        if (! $response->successful()) {
            throw new RuntimeException(__('Le serveur des mises à jour ne répond pas. Réessayez plus tard.'));
        }
        Release::parse($response->body(), $key);
        Setting::write(['update_checked_at' => now()->toIso8601String(), 'update_latest' => $response->body()]);

        return $this->available();
    }

    /** Vérification quotidienne : cloche des administrateurs, une fois par version. */
    public function checkAndNotify(): ?Release
    {
        $this->cleanup();
        $release = $this->check();
        if ($release && Setting::read('update_notified') !== $release->version) {
            Setting::write(['update_notified' => $release->version]);
            Notification::send(User::query()->where('role', User::ROLE_ADMIN)->get(), new UpdateAvailable($release->version));
        }

        return $release;
    }

    /** 1. Télécharge le paquet et vérifie sa taille et son empreinte. */
    public function download(): void
    {
        $release = $this->ready();
        if (version_compare(PHP_VERSION, $release->php, '<')) {
            throw new RuntimeException(__('Cette version demande PHP :need ; ce serveur utilise PHP :have. Changez la version de PHP chez votre hébergeur, puis réessayez.', ['need' => $release->php, 'have' => PHP_MAJOR_VERSION.'.'.PHP_MINOR_VERSION]));
        }
        $this->checkRename();
        // Paquet, version décompressée et ancienne version côte à côte : environ huit fois le zip.
        $free = function_exists('disk_free_space') ? @disk_free_space($this->root()) : false;
        if ($free !== false && $free < $release->size * 8) {
            throw new RuntimeException(__('Pas assez de place sur le serveur : :need Mo sont nécessaires pendant la mise à jour.', ['need' => (int) ceil($release->size * 8 / 1048576)]));
        }

        $this->unlimited();
        File::deleteDirectory($this->work());
        File::ensureDirectoryExists($this->work());
        file_put_contents($this->work('.htaccess'), "Require all denied\n");
        $zip = $this->work('paquet.zip');
        try {
            $ok = Http::timeout(900)->connectTimeout(10)->sink($zip)->get($this->url('geniuspress-'.$release->version.'.zip'))->successful();
        } catch (Throwable $e) {
            report($e);
            $ok = false;
        }
        if (! $ok || ! is_file($zip)) {
            throw new RuntimeException(__('Le téléchargement a échoué. Rien n’a été modifié : réessayez.'));
        }
        clearstatcache(true, $zip);
        if (filesize($zip) !== $release->size || ! hash_equals($release->sha256, (string) hash_file('sha256', $zip))) {
            File::deleteDirectory($this->work());
            throw new RuntimeException(__('Le fichier reçu n’est pas celui qui a été publié. Rien n’a été modifié : réessayez.'));
        }
        file_put_contents($this->work('version.txt'), $release->version);
    }

    /** 2. Décompresse à côté du site et contrôle que le paquet est complet. */
    public function extract(): void
    {
        $release = $this->ready();
        $path = $this->work('paquet.zip');
        $zip = new ZipArchive;
        if (! is_file($path) || trim((string) @file_get_contents($this->work('version.txt'))) !== $release->version || $zip->open($path) !== true) {
            throw new RuntimeException(__('Reprenez la mise à jour depuis le début.'));
        }
        $this->unlimited();
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $name = (string) $zip->getNameIndex($i);
            if (! str_starts_with($name, 'geniuspress/') || str_contains($name, '\\') || preg_match('#(^|/)\.\.(/|$)#', $name)) {
                $zip->close();
                throw new RuntimeException(__('Ce paquet est incomplet ou abîmé. Rien n’a été modifié.'));
            }
        }
        File::deleteDirectory($this->work('nouveau'));
        $done = $zip->extractTo($this->work('nouveau'));
        $zip->close();
        $new = $this->work('nouveau/geniuspress');
        $complete = $done && is_file($new.'/artisan') && is_file($new.'/vendor/autoload.php') && is_file($new.'/public/index.php') && is_file($new.'/app/Updates/Swap.php');
        if (! $complete || ! preg_match("/'version' => '([0-9.]+)'/", (string) @file_get_contents($new.'/config/geniuspress.php'), $m) || $m[1] !== $release->version) {
            File::deleteDirectory($this->work('nouveau'));
            throw new RuntimeException(__('Ce paquet est incomplet ou abîmé. Rien n’a été modifié.'));
        }
        File::delete($path);
    }

    /** 3. Sauvegarde complète (base de données et fichiers envoyés). */
    public function backup(): string
    {
        $this->ready();
        $name = app(Backups::class)->create('avant-mise-a-jour');
        file_put_contents($this->work('sauvegarde.txt'), $name);

        return $name;
    }

    /**
     * 4. Ferme le site aux visiteurs et met la nouvelle version en place. Renvoie le jeton que la
     * dernière étape présente à la page d'attente. Après cet appel, le code chargé en mémoire n'est
     * plus celui du disque : la réponse doit partir sans passer par le reste de Laravel.
     */
    public function install(): string
    {
        $release = $this->ready();
        $new = $this->work('nouveau/geniuspress');
        if (! is_dir($new) || ! is_file($this->work('sauvegarde.txt'))) {
            throw new RuntimeException(__('Reprenez la mise à jour depuis le début.'));
        }
        $this->unlimited();
        $entries = Swap::plan($new, $this->root());
        $token = Str::random(48);
        $swap = new Swap($this->work('journal.json'), [
            'root' => $this->root(), 'new' => $new, 'previous' => $this->work('ancien'),
            'entries' => $entries,
            'created' => array_values(array_filter($entries, fn ($e) => ! file_exists($this->root().'/'.$e) && ! is_link($this->root().'/'.$e))),
            'purge' => $this->compiledFiles(),
            'state' => 'ready', 'token' => $token, 'expires' => time() + 600, 'guard' => $this->guard(),
            'from' => self::current(), 'to' => $release->version, 'backup' => trim((string) file_get_contents($this->work('sauvegarde.txt'))),
        ]);
        $swap->save();
        $health = $this->healthUrl();
        // Copie à part : la page d'attente en a besoin même quand app/ est en cours d'échange.
        copy(app_path('Updates/Swap.php'), $this->work('Swap.php'));
        file_put_contents($this->guard(), str_replace('/*GP_CONFIG*/', var_export([
            'swap' => $this->work('Swap.php'), 'journal' => $this->work('journal.json'), 'page' => view('admin.updates.wait')->render(),
        ], true), (string) file_get_contents(resource_path('release/guard.stub'))), LOCK_EX);

        $failure = __('La nouvelle version n’a pas démarré sur ce serveur : l’ancienne a été remise en place, votre site fonctionne comme avant.');
        $blocked = __('Les fichiers n’ont pas pu être remplacés : l’ancienne version est restée en place, votre site fonctionne comme avant.');
        // Les visites déjà commencées se terminent avec l'ancien code.
        $health && sleep(3);
        try {
            $swap->apply();
        } catch (RuntimeException $e) {
            $swap->release();
            throw new RuntimeException($blocked, 0, $e);
        }
        if ($health && self::probe($health, $token) >= 500) {
            $swap->rollback();
            $swap->release();
            throw new RuntimeException($failure);
        }

        return $token;
    }

    /** 5. Déjà avec la nouvelle version : base de données mise à niveau, puis réouverture du site. */
    public function finish(string $token): array
    {
        $swap = Swap::open($this->work('journal.json'));
        if (! $swap || $swap->get('state') !== 'swapped' || ! hash_equals((string) $swap->get('token'), $token)) {
            throw new RuntimeException(__('Reprenez la mise à jour depuis le début.'));
        }
        $this->unlimited();
        $swap->save(['expires' => time() + 1800]);
        try {
            if (Artisan::call('migrate', ['--force' => true]) !== 0) {
                throw new RuntimeException(Artisan::output());
            }
        } catch (Throwable $e) {
            report($e);
            $swap->rollback();
            $swap->release();
            throw new RuntimeException(__('La base de données n’a pas pu être mise à niveau : l’ancienne version a été remise en place. La sauvegarde :name est disponible dans « Sauvegarde ».', ['name' => $swap->get('backup')]), 0, $e);
        }
        $swap->save(['state' => 'done']);
        $result = ['from' => $swap->get('from'), 'to' => $swap->get('to'), 'at' => now()->toIso8601String(), 'backup' => $swap->get('backup')];
        // La mise à jour est faite : un souci ici ne doit pas faire croire à un échec. Le cache seulement : les
        // fichiers compilés ont été effacés à l'échange et déjà refaits par la nouvelle version.
        try {
            Artisan::call('cache:clear');
            Setting::write(['update_last' => $result, 'update_latest' => null]);
        } catch (Throwable $e) {
            report($e);
        }
        $swap->release();

        return $result;
    }

    /**
     * Efface l'ancienne version et les fichiers de travail d'une mise à jour terminée ou annulée. Des
     * milliers de fichiers : à part, pour ne pas faire attendre la fin (appelé par l'écran, sinon chaque jour).
     */
    public function cleanup(): void
    {
        if (is_file($this->guard())) {
            return;
        }
        $swap = Swap::open($this->work('journal.json'));
        // Préparation abandonnée avant l'installation : gardée un jour.
        if ($swap ? in_array($swap->get('state'), ['done', 'rolled_back', 'ready'], true) : is_dir($this->work()) && filemtime($this->work()) < time() - 86400) {
            // Mis de côté d'un seul geste : deux ménages ne se gênent pas.
            @rename($this->work(), $this->work().'-a-effacer-'.Str::lower(Str::random(6)));
        }
        $this->unlimited();
        foreach (glob($this->work().'-a-effacer-*') ?: [] as $dir) {
            $claimed = $dir.'x';
            if (@rename($dir, $claimed)) {
                File::deleteDirectory($claimed);
            }
        }
    }

    /** Version à installer, si tout permet de le faire. */
    private function ready(): Release
    {
        if ($this->blocker() !== null) {
            throw new RuntimeException(__('La mise à jour en un clic n’est pas possible sur cette installation.'));
        }

        return $this->available() ?? throw new RuntimeException(__('Aucune version plus récente à installer.'));
    }

    /** Le serveur permet-il de déplacer un dossier entre storage et la racine du site ? */
    private function checkRename(): void
    {
        $name = 'gp-essai-'.Str::lower(Str::random(8));
        $from = dirname($this->work()).'/'.$name;
        $to = $this->root().'/'.$name;
        File::ensureDirectoryExists($from);
        $ok = @rename($from, $to);
        @rmdir($ok ? $to : $from);
        foreach (['app', 'vendor', 'public', 'config'] as $dir) {
            $ok = $ok && is_writable($this->root().'/'.$dir);
        }
        if (! $ok) {
            throw new RuntimeException(__('Ce serveur n’autorise pas GeniusPress à remplacer ses propres fichiers. Faites la mise à jour à la main : voir la documentation.'));
        }
    }

    /** @return list<string> */
    private function compiledFiles(): array
    {
        if (is_array($files = config('geniuspress.updates.compiled'))) {
            return $files;
        }
        $app = app();

        return [
            $app->getCachedConfigPath(), $app->getCachedRoutesPath(), $app->getCachedEventsPath(),
            $app->getCachedServicesPath(), $app->getCachedPackagesPath(), rtrim((string) config('view.compiled'), '/\\').'/*.php',
        ];
    }

    private function healthUrl(): ?string
    {
        return config('geniuspress.updates.health') ? url('/up') : null;
    }

    /** Statut de la page de santé de la nouvelle version (0 si le serveur ne peut pas s'appeler lui-même). Sans aucune classe. */
    private static function probe(string $url, string $token): int
    {
        if (! function_exists('curl_init')) {
            return 0;
        }
        $curl = curl_init($url);
        curl_setopt_array($curl, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 20, CURLOPT_CONNECTTIMEOUT => 5, CURLOPT_HTTPHEADER => ['X-GP-Update: '.$token]]);
        curl_exec($curl);

        return (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);
    }

    private function unlimited(): void
    {
        if (function_exists('set_time_limit')) {
            @set_time_limit(0);
        }
        ignore_user_abort(true);
    }

    private function url(string $file): string
    {
        return rtrim((string) config('geniuspress.updates.url'), '/').'/'.$file;
    }

    private function root(): string
    {
        return rtrim(str_replace('\\', '/', (string) (config('geniuspress.updates.root') ?: base_path())), '/');
    }

    private function guard(): string
    {
        return str_replace('\\', '/', (string) (config('geniuspress.updates.guard') ?: storage_path('framework/maintenance.php')));
    }

    private function work(string $file = ''): string
    {
        $dir = str_replace('\\', '/', (string) (config('geniuspress.updates.work') ?: storage_path('app/updates')));

        return $file === '' ? $dir : $dir.'/'.$file;
    }
}
