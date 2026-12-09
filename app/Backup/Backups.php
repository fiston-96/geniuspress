<?php

namespace App\Backup;

use App\Models\Setting;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use RuntimeException;
use ZipArchive;

/**
 * Sauvegardes complètes d'un site : toute la base de données (sauf les tables techniques), tous les
 * fichiers envoyés et les fichiers privés (justificatifs…), dans un zip rangé dans storage/app/backups
 * (jamais public). En PHP pur, sans mysqldump : fonctionne chez un hébergeur mutualisé, avec MySQL ou SQLite.
 *
 * Différent de l'export (App\Transfer) : l'export déplace le contenu vers un autre site, sans
 * comptes ni secrets ; la sauvegarde remet CE site exactement dans l'état enregistré.
 *
 * Deux portées. « Site » (administration, sauvegardes automatiques) : sans les données de la plateforme
 * commerciale (clients, exploitants, argent, réglages platform_*), qui ne se téléchargent ni ne se
 * remplacent depuis /admin. « Serveur » (withPlatform, commande geniuspress:backup sur la plateforme) :
 * tout, dans un autre dossier que l'administration ne voit pas.
 *
 * Chaque sauvegarde est signée avec la clé du site (empreinte de chaque table) : une archive modifiée est
 * refusée ; une archive d'un autre site reste acceptée, mais sur un site hébergé ses abonnés à la
 * newsletter reviennent « à confirmer » (pas d'envoi en masse à des adresses ajoutées à la main).
 *
 * La clé de chiffrement (APP_KEY du .env) n'est jamais dans l'archive : gardez-la à part, sans elle les
 * réglages chiffrés (clés des prestataires) et les pièces des marchands sont illisibles.
 *
 * Format : manifest.json, database/{table}.jsonl (une ligne JSON par enregistrement),
 * files/… (copie de storage/app/public), private/… (storage/app/private).
 */
final class Backups
{
    public const FORMAT = 'geniuspress-backup';

    public const FREQUENCIES = ['off', 'daily', 'weekly'];

    /** Jamais sauvegardées ni restaurées : état passager, ou propre au code installé. */
    private const SKIP_TABLES = ['migrations', 'sessions', 'cache', 'cache_locks', 'jobs', 'job_batches', 'failed_jobs', 'password_reset_tokens',
        'platform_password_reset_tokens', 'platform_operator_password_reset_tokens'];

    /** Fichiers privés jamais sauvegardés (archives passagères, régénérées au besoin). */
    private const SKIP_PRIVATE = ['exports', 'deployments'];

    /** Fichiers privés de la plateforme (pièces des marchands) : portée « serveur » seulement. */
    private const PLATFORM_PRIVATE = ['merchants'];

    /** Comptes de la plateforme, dont les notifications ne sont pas celles du site. */
    private const PLATFORM_NOTIFIABLES = ['App\\Platform\\Models\\Customer', 'App\\Platform\\Models\\Operator'];

    /** Site hébergé : sauvegardes gardées au plus, par sorte (le disque est commun à tous les clients). */
    private const HOSTED_KEEP = ['auto' => 7, 'manuelle' => 3, 'avant-restauration' => 2, 'avant-mise-a-jour' => 2];

    private const CHUNK = 500;

    private bool $platform = false;

    /** Portée « serveur » : avec les données de la plateforme commerciale, dans un dossier à part. */
    public function withPlatform(): self
    {
        $copy = clone $this;
        $copy->platform = true;

        return $copy;
    }

    public function directory(): string
    {
        return storage_path($this->platform ? 'app/backups-platform' : 'app/backups');
    }

    /** Sauvegardes présentes, de la plus récente à la plus ancienne. @return list<array{name: string, size: int, date: \Illuminate\Support\Carbon, kind: string}> */
    public function all(): array
    {
        $files = glob($this->directory().'/geniuspress-sauvegarde-*.zip') ?: [];
        $list = array_map(fn ($f) => [
            'name' => basename($f),
            'size' => filesize($f),
            'date' => \Illuminate\Support\Carbon::createFromTimestamp(filemtime($f)),
            'kind' => preg_match('/-(auto|manuelle|avant-restauration|avant-mise-a-jour)\.zip$/', $f, $m) ? $m[1] : 'manuelle',
        ], $files);
        // Même seconde : la copie « avant restauration » est forcément la plus récente.
        usort($list, fn ($a, $b) => [$b['date'], $b['kind'] === 'avant-restauration'] <=> [$a['date'], $a['kind'] === 'avant-restauration']);

        return $list;
    }

    /** Chemin d'une sauvegarde par son nom (jamais en dehors du dossier des sauvegardes). */
    public function path(string $name): ?string
    {
        if (! preg_match('/^geniuspress-sauvegarde-[0-9]{8}-[0-9]{6}-(auto|manuelle|avant-restauration|avant-mise-a-jour)\.zip$/', $name)) {
            return null;
        }
        $path = $this->directory().DIRECTORY_SEPARATOR.$name;

        return is_file($path) ? $path : null;
    }

    /** Crée une sauvegarde ; renvoie son nom. */
    public function create(string $kind = 'manuelle'): string
    {
        if (! class_exists(ZipArchive::class)) {
            throw new RuntimeException(__('L’extension PHP zip est nécessaire pour les sauvegardes.'));
        }
        @set_time_limit(0);
        File::ensureDirectoryExists($this->directory());
        // Le dossier des sauvegardes n'est jamais servi, même si storage/app était exposé par erreur.
        if (! is_file($this->directory().'/.htaccess')) {
            file_put_contents($this->directory().'/.htaccess', "Require all denied\n");
        }
        $name = 'geniuspress-sauvegarde-'.now()->format('Ymd-His').'-'.$kind.'.zip';
        $path = $this->directory().DIRECTORY_SEPARATOR.$name;

        $zip = new ZipArchive;
        if ($zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException(__('Impossible d’écrire la sauvegarde dans :dir.', ['dir' => $this->directory()]));
        }
        $tables = [];
        $hashes = [];
        $temp = [];
        foreach ($this->tables() as $table) {
            // Une table par fichier temporaire (lignes JSON), pour ne jamais tout garder en mémoire.
            $tmp = tempnam(sys_get_temp_dir(), 'gp-bak-');
            $handle = fopen($tmp, 'w');
            $count = 0;
            $write = function ($row) use ($handle, &$count, $table) {
                if ($this->keeps($table, (array) $row)) {
                    fwrite($handle, json_encode($row, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE)."\n");
                    $count++;
                }
            };
            $query = DB::table($table);
            $order = $this->orderColumn($table);
            $order
                ? $query->orderBy($order)->chunk(self::CHUNK, fn ($rows) => $rows->each($write))
                : $query->get()->each($write);
            fclose($handle);
            $zip->addFile($tmp, 'database/'.$table.'.jsonl');
            $temp[] = $tmp;
            $tables[$table] = $count;
            $hashes[$table] = hash_file('sha256', $tmp);
        }

        $files = 0;
        foreach ($this->fileSets() as $prefix => [$root, $skip]) {
            if (! is_dir($root)) {
                continue;
            }
            foreach (File::allFiles($root) as $file) {
                $relative = str_replace('\\', '/', $file->getRelativePathname());
                if (in_array(strtok($relative, '/'), $skip, true)) {
                    continue;
                }
                $zip->addFile($file->getPathname(), $prefix.$relative);
                $files++;
            }
        }
        $manifest = [
            'format' => self::FORMAT,
            'version' => 2,
            'geniuspress_version' => config('geniuspress.version'),
            'created_at' => now()->toIso8601String(),
            'kind' => $kind,
            'scope' => $this->platform ? 'server' : 'site',
            'site' => Setting::read('site_name'),
            'url' => config('app.url'),
            'driver' => DB::connection()->getDriverName(),
            'tables' => $tables,
            'hashes' => $hashes,
            'files' => $files,
        ];
        $manifest['signature'] = self::sign($manifest);
        $zip->addFromString('manifest.json', json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        $zip->close();
        array_map('unlink', $temp);
        $this->pruneHosted();

        return $name;
    }

    /**
     * Remet le site dans l'état d'une sauvegarde : une sauvegarde « avant restauration » est faite
     * d'abord ; les tables présentes dans la sauvegarde sont remplacées d'un seul bloc (transaction :
     * une coupure ou une archive abîmée ne laisse jamais un site à moitié vide), puis les fichiers ;
     * la base est ensuite mise au niveau de la version installée.
     *
     * @return array{tables: int, rows: int, files: int, safety: string}
     */
    public function restore(string $path): array
    {
        @set_time_limit(0);
        $zip = new ZipArchive;
        if ($zip->open($path) !== true) {
            throw new RuntimeException(__('Ce fichier n’est pas une archive zip lisible.'));
        }
        $manifest = json_decode((string) $zip->getFromName('manifest.json'), true);
        if (($manifest['format'] ?? null) !== self::FORMAT) {
            $zip->close();
            throw new RuntimeException(__('Ce fichier n’est pas une sauvegarde complète de GeniusPress. Pour un export de site, utilisez « Importer un site ».'));
        }
        // Signée par ce site : chaque table doit correspondre à son empreinte. Sinon : archive d'un autre site.
        $hashes = (array) ($manifest['hashes'] ?? []);
        $genuine = is_string($manifest['signature'] ?? null) && hash_equals(self::sign($manifest), $manifest['signature']);
        try {
            $this->checkSize($zip);
        } catch (RuntimeException $e) {
            $zip->close();
            throw $e;
        }
        $hosted = app(\App\Hosting\CurrentSite::class)->isHosted();

        $safety = $this->create('avant-restauration');
        $existing = array_flip($this->tables());
        $rows = 0;
        $tables = 0;
        $staged = $this->stageFiles($zip);

        // Contraintes coupées avant la transaction (SQLite les ignore une fois la transaction ouverte).
        Schema::disableForeignKeyConstraints();
        try {
            DB::transaction(function () use ($zip, $manifest, $existing, $hashes, $genuine, $hosted, &$rows, &$tables) {
                foreach (array_keys((array) ($manifest['tables'] ?? [])) as $table) {
                    if (! is_string($table) || ! isset($existing[$table]) || ! preg_match('/^[A-Za-z0-9_]{1,64}$/', $table)) {
                        continue;
                    }
                    $stream = $zip->getStream('database/'.$table.'.jsonl');
                    if (! $stream) {
                        continue;
                    }
                    $columns = array_flip(Schema::getColumnListing($table));
                    $this->scoped($table, DB::table($table))->delete();
                    $hash = hash_init('sha256');
                    $batch = [];
                    while (($line = fgets($stream)) !== false) {
                        hash_update($hash, $line);
                        $row = json_decode($line, true);
                        if (! is_array($row) || ! $this->keeps($table, $row)) {
                            continue;
                        }
                        // Archive d'un autre site, sur un site hébergé : abonnés à reconfirmer.
                        if ($table === 'newsletter_subscribers' && $hosted && ! $genuine && ($row['status'] ?? null) === 'subscribed') {
                            $row['status'] = 'pending';
                            $row['confirmed_at'] = null;
                        }
                        // Seules les colonnes qui existent encore (sauvegarde d'une version plus ancienne).
                        $batch[] = array_intersect_key($row, $columns);
                        if (count($batch) >= self::CHUNK) {
                            DB::table($table)->insert($batch);
                            $rows += count($batch);
                            $batch = [];
                        }
                    }
                    fclose($stream);
                    if ($genuine && isset($hashes[$table]) && ! hash_equals((string) $hashes[$table], hash_final($hash))) {
                        throw new RuntimeException(__('Cette sauvegarde a été modifiée après sa création : elle est refusée.'));
                    }
                    if ($batch) {
                        DB::table($table)->insert($batch);
                        $rows += count($batch);
                    }
                    $tables++;
                }
            });
        } catch (\Throwable $e) {
            File::deleteDirectory($staged);
            $zip->close();
            throw $e;
        } finally {
            Schema::enableForeignKeyConstraints();
        }

        $files = $this->swapFiles($staged);
        $zip->close();

        // Sauvegarde d'une version plus ancienne : la base rejoint la version installée.
        Artisan::call('migrate', ['--force' => true]);
        Artisan::call('optimize:clear');

        return ['tables' => $tables, 'rows' => $rows, 'files' => $files, 'safety' => $safety];
    }

    /** Signature d'un manifeste (empreintes des tables comprises) avec la clé du site. */
    private static function sign(array $manifest): string
    {
        unset($manifest['signature']);

        return hash_hmac('sha256', json_encode($manifest, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), 'geniuspress-backup|'.config('app.key'));
    }

    /** Dossiers de fichiers sauvegardés : préfixe dans l'archive => [dossier, sous-dossiers exclus]. */
    private function fileSets(): array
    {
        return [
            'files/' => [storage_path('app/public'), []],
            'private/' => [storage_path('app/private'), $this->platform ? self::SKIP_PRIVATE : [...self::SKIP_PRIVATE, ...self::PLATFORM_PRIVATE]],
        ];
    }

    /** Une ligne fait-elle partie de la portée ? (« site » : rien de la plateforme commerciale) */
    private function keeps(string $table, array $row): bool
    {
        return $this->platform || match ($table) {
            'settings' => ! str_starts_with((string) ($row['key'] ?? ''), 'platform_'),
            'notifications' => ! in_array($row['notifiable_type'] ?? null, self::PLATFORM_NOTIFIABLES, true),
            default => true,
        };
    }

    /** Lignes remplacées par une restauration : celles de la portée seulement. */
    private function scoped(string $table, \Illuminate\Database\Query\Builder $query): \Illuminate\Database\Query\Builder
    {
        if ($this->platform) {
            return $query;
        }

        return match ($table) {
            'settings' => $query->whereNotIn('key', DB::table('settings')->pluck('key')->filter(fn ($k) => str_starts_with((string) $k, 'platform_'))->values()->all()),
            'notifications' => $query->whereNotIn('notifiable_type', self::PLATFORM_NOTIFIABLES),
            default => $query,
        };
    }

    /** Site hébergé : les fichiers de l'archive doivent tenir dans l'offre (une archive peut gonfler à la décompression). */
    private function checkSize(ZipArchive $zip): void
    {
        $limit = app(\App\Hosting\CurrentSite::class)->limit('media_mb');
        if (! app(\App\Hosting\CurrentSite::class)->isHosted()) {
            return;
        }
        $files = 0;
        $total = 0;
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $size = (int) ($zip->statIndex($i)['size'] ?? 0);
            $total += $size;
            $files += str_starts_with((string) $zip->getNameIndex($i), 'files/') ? $size : 0;
        }
        $mb = 1024 * 1024;
        if (($limit !== null && $files > $limit * $mb * 1.1) || $total > ($limit ?? 2048) * $mb * 1.1 + 500 * $mb) {
            throw new RuntimeException(__('Cette sauvegarde est plus grande que ce que permet votre offre : elle n’a pas été restaurée.'));
        }
    }

    /** Site hébergé : un nombre limité de sauvegardes de chaque sorte, les plus anciennes partent. */
    private function pruneHosted(): void
    {
        if (! app(\App\Hosting\CurrentSite::class)->isHosted()) {
            return;
        }
        foreach (self::HOSTED_KEEP as $kind => $keep) {
            $keep = $kind === 'auto' ? min($keep, max(1, (int) Setting::read('backup_keep', 7))) : $keep;
            foreach (array_slice(array_values(array_filter($this->all(), fn ($b) => $b['kind'] === $kind)), $keep) as $old) {
                @unlink($this->directory().DIRECTORY_SEPARATOR.$old['name']);
            }
        }
    }

    /**
     * Fichiers de l'archive écrits dans un dossier à part (chemins contrôlés), avant de toucher à la base :
     * une archive illisible ne laisse rien à moitié fait.
     */
    private function stageFiles(ZipArchive $zip): string
    {
        $staged = storage_path('app/restauration-'.Str::lower(Str::random(10)));
        File::ensureDirectoryExists($staged.'/files');
        File::ensureDirectoryExists($staged.'/private');
        try {
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $name = (string) $zip->getNameIndex($i);
                $prefix = str_starts_with($name, 'files/') ? 'files' : (str_starts_with($name, 'private/') ? 'private' : null);
                if ($prefix === null || str_ends_with($name, '/')) {
                    continue;
                }
                $relative = substr($name, strlen($prefix) + 1);
                // Jamais en dehors du dossier : ni « .. », ni chemin absolu, ni fichier caché exécutable.
                if ($relative === '' || str_contains($relative, '..') || str_contains($relative, '\\') || str_starts_with($relative, '/') || preg_match('/(^|\/)\.(htaccess|user\.ini)$|\.(php\d?|phtml|phar)$/i', $relative)) {
                    continue;
                }
                $skip = $this->fileSets()[$prefix.'/'][1];
                if (in_array(strtok($relative, '/'), $skip, true)) {
                    continue;
                }
                $target = $staged.DIRECTORY_SEPARATOR.$prefix.DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, $relative);
                File::ensureDirectoryExists(dirname($target));
                $in = $zip->getStream($name);
                $out = fopen($target, 'w');
                if (! $in || ! $out || stream_copy_to_stream($in, $out) === false) {
                    throw new RuntimeException(__('Un fichier de la sauvegarde est illisible : rien n’a été restauré.'));
                }
                fclose($in);
                fclose($out);
            }
        } catch (\Throwable $e) {
            File::deleteDirectory($staged);
            throw $e;
        }

        return $staged;
    }

    /**
     * Fichiers envoyés : storage/app/public remplacé d'un coup par la version de l'archive. Fichiers privés :
     * ceux de l'archive remis en place, les autres gardés (aucun lien vers eux dans la base restaurée).
     */
    private function swapFiles(string $staged): int
    {
        $count = count(File::allFiles($staged.'/files')) + count(File::allFiles($staged.'/private'));
        $public = storage_path('app/public');
        $old = $public.'-ancien-'.Str::lower(Str::random(6));
        $keep = is_file($public.'/.gitignore') ? (string) file_get_contents($public.'/.gitignore') : null;
        if (is_dir($public) && @rename($public, $old) && @rename($staged.'/files', $public)) {
            File::deleteDirectory($old);
        } else {
            // Échange impossible (droits, autre disque) : copie fichier par fichier.
            is_dir($old) && ! is_dir($public) && @rename($old, $public);
            File::ensureDirectoryExists($public);
            foreach (File::directories($public) as $dir) {
                File::deleteDirectory($dir);
            }
            foreach (File::files($public, true) as $file) {
                $file->getFilename() !== '.gitignore' && File::delete($file->getPathname());
            }
            File::copyDirectory($staged.'/files', $public);
        }
        if ($keep !== null && ! is_file($public.'/.gitignore')) {
            file_put_contents($public.'/.gitignore', $keep);
        }
        File::copyDirectory($staged.'/private', storage_path('app/private'));
        File::deleteDirectory($staged);

        return $count;
    }

    /** Rythme choisi dans l'administration ; à défaut, chaque jour sur un site hébergé par la plateforme. */
    public static function frequency(): string
    {
        return (string) (Setting::read('backup_frequency') ?? (app(\App\Hosting\CurrentSite::class)->isHosted() ? 'daily' : 'off'));
    }

    /** Sauvegarde automatique si elle est due (réglage « backup_frequency »), puis ménage. */
    public function runScheduled(): ?string
    {
        $frequency = self::frequency();
        if (! in_array($frequency, ['daily', 'weekly'], true)) {
            return null;
        }
        $last = collect($this->all())->firstWhere('kind', 'auto');
        $due = ! $last || $last['date']->lte(now()->sub($frequency === 'daily' ? '23 hours' : '6 days 23 hours'));
        if (! $due) {
            return null;
        }
        $name = $this->create('auto');
        $this->prune();

        return $name;
    }

    /** Garde les N dernières sauvegardes automatiques (réglage « backup_keep », 7 par défaut). */
    public function prune(): int
    {
        $keep = max(1, min(60, (int) Setting::read('backup_keep', 7)));
        $old = array_slice(array_values(array_filter($this->all(), fn ($b) => $b['kind'] === 'auto')), $keep);
        foreach ($old as $b) {
            @unlink($this->directory().DIRECTORY_SEPARATOR.$b['name']);
        }

        return count($old);
    }

    /** @return string[] tables sauvegardées */
    private function tables(): array
    {
        $prefix = DB::connection()->getTablePrefix();

        return collect(Schema::getTables())
            ->map(fn ($t) => Str::after($t['name'], $prefix))
            ->reject(fn ($t) => in_array($t, self::SKIP_TABLES, true) || str_starts_with($t, 'sqlite_') || (! $this->platform && str_starts_with($t, 'platform_')))
            ->values()->all();
    }

    /** Colonne d'ordre stable pour lire une table par paquets (id, sinon aucune). */
    private function orderColumn(string $table): ?string
    {
        return Schema::hasColumn($table, 'id') ? 'id' : null;
    }
}
