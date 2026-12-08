<?php

namespace App\Updates;

use RuntimeException;

/**
 * Échange le code installé contre la nouvelle version, et sait revenir en arrière.
 *
 * Sans aucune dépendance (ni Laravel, ni Composer) : pendant l'échange, le reste du code n'est pas
 * utilisable. Une copie de ce fichier est aussi chargée par la page d'attente, qui remet
 * l'ancienne version si la nouvelle ne démarre pas.
 *
 * Tout se fait par renommage de dossiers : rapide, et rien n'est effacé avant la fin. Le retour en
 * arrière se déduit de ce qui se trouve sur le disque : il peut être relancé sans danger.
 */
final class Swap
{
    /** Dossiers où le site a ses propres fichiers : seuls les éléments du paquet y sont remplacés. */
    public const MERGED = ['public', 'database', 'plugins', 'bootstrap', 'lang'];

    /** Jamais remplacés : données, configuration, réglages ajoutés par l'hébergeur dans les .htaccess. */
    public const KEPT = ['storage', '.env', 'dist', 'node_modules', '.git', 'public/storage', 'bootstrap/cache'];

    public const KEPT_IF_PRESENT = ['.htaccess', 'public/.htaccess', '.user.ini', 'public/.user.ini'];

    /** @param array{root: string, new: string, previous: string, entries: list<string>, created: list<string>, purge: list<string>, state: string, token: string, expires: int, guard: string, from: string, to: string} $journal */
    public function __construct(private string $path, private array $journal) {}

    public static function open(string $path): ?self
    {
        $journal = is_file($path) ? json_decode((string) file_get_contents($path), true) : null;

        return is_array($journal) && isset($journal['root'], $journal['entries'], $journal['state']) ? new self($path, $journal) : null;
    }

    /** Éléments à remplacer, en chemins relatifs à la racine. @return list<string> */
    public static function plan(string $new, string $root): array
    {
        $entries = [];
        foreach (self::children($new) as $name) {
            if (in_array($name, self::MERGED, true) && is_dir($new.'/'.$name)) {
                foreach (self::children($new.'/'.$name) as $child) {
                    $entries[] = $name.'/'.$child;
                }
            } else {
                $entries[] = $name;
            }
        }

        return array_values(array_filter($entries, fn ($e) => ! in_array($e, self::KEPT, true)
            && ! (in_array($e, self::KEPT_IF_PRESENT, true) && file_exists($root.'/'.$e))));
    }

    public function get(string $key): mixed
    {
        return $this->journal[$key] ?? null;
    }

    public function save(array $values = []): void
    {
        $this->journal = array_merge($this->journal, $values);
        if (file_put_contents($this->path, json_encode($this->journal, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE), LOCK_EX) === false) {
            throw new RuntimeException('Journal de la mise à jour illisible : '.$this->path);
        }
    }

    /** Met la nouvelle version en place ; en cas d'échec, l'ancienne est remise avant l'exception. */
    public function apply(): void
    {
        $this->save(['state' => 'swapping']);
        try {
            foreach ($this->journal['entries'] as $entry) {
                if (self::exists($this->at('root', $entry))) {
                    self::move($this->at('root', $entry), $this->at('previous', $entry));
                }
                self::move($this->at('new', $entry), $this->at('root', $entry));
            }
        } catch (RuntimeException $e) {
            $this->rollback();
            throw $e;
        }
        $this->purge();
        $this->save(['state' => 'swapped']);
    }

    /** Remet l'ancienne version. Sans effet si c'est déjà fait ou si la mise à jour est terminée. */
    public function rollback(): bool
    {
        $lock = fopen($this->path.'.lock', 'c');
        if ($lock) {
            flock($lock, LOCK_EX);
        }
        try {
            $fresh = self::open($this->path);
            if (! $fresh || in_array($fresh->journal['state'], ['done', 'rolled_back', 'ready'], true)) {
                return false;
            }
            $this->journal = $fresh->journal;
            foreach (array_reverse($this->journal['entries']) as $entry) {
                $previous = self::exists($this->at('previous', $entry));
                $installed = self::exists($this->at('root', $entry));
                $waiting = self::exists($this->at('new', $entry));
                // La nouvelle version de cet élément est en place : elle repart d'où elle vient.
                if ($installed && ! $waiting && ($previous || in_array($entry, $this->journal['created'], true))) {
                    self::move($this->at('root', $entry), $this->at('new', $entry));
                }
                if ($previous) {
                    self::move($this->at('previous', $entry), $this->at('root', $entry));
                }
            }
            $this->purge();
            $this->save(['state' => 'rolled_back']);

            return true;
        } finally {
            if ($lock) {
                flock($lock, LOCK_UN);
                fclose($lock);
            }
        }
    }

    /** Retire la page d'attente : le site est de nouveau ouvert. */
    public function release(): void
    {
        @unlink($this->journal['guard']);
        self::forgetCompiled();
    }

    /** Fichiers préparés par l'autre version (configuration, routes, vues compilées) : refaits à la demande. */
    private function purge(): void
    {
        foreach ($this->journal['purge'] as $pattern) {
            foreach (glob($pattern) ?: [] as $file) {
                is_file($file) && @unlink($file);
            }
        }
        self::forgetCompiled();
    }

    private static function forgetCompiled(): void
    {
        clearstatcache(true);
        if (function_exists('opcache_reset')) {
            @opcache_reset();
        }
    }

    private function at(string $side, string $entry): string
    {
        return $this->journal[$side].'/'.$entry;
    }

    /** @return list<string> */
    private static function children(string $dir): array
    {
        return array_values(array_diff(scandir($dir) ?: [], ['.', '..']));
    }

    private static function exists(string $path): bool
    {
        clearstatcache(true, $path);

        return file_exists($path) || is_link($path);
    }

    private static function move(string $from, string $to): void
    {
        if (! is_dir(dirname($to)) && ! @mkdir(dirname($to), 0755, true) && ! is_dir(dirname($to))) {
            throw new RuntimeException('Dossier impossible à créer : '.dirname($to));
        }
        // Un antivirus ou un fichier encore lu peut bloquer un instant le renommage.
        for ($try = 0; $try < 8; $try++) {
            if (@rename($from, $to)) {
                return;
            }
            usleep(150000);
        }
        throw new RuntimeException('Déplacement impossible : '.$from);
    }
}
