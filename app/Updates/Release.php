<?php

namespace App\Updates;

use RuntimeException;

/**
 * Fiche d'une version publiée : numéro, taille, empreinte et nouveautés, signées avec la clé de
 * publication. Le site ne croit que la signature (clé publique livrée avec le code), jamais le
 * serveur qui répond : un paquet modifié en route ou un serveur détourné est refusé.
 *
 * Fichier dist/geniuspress-{version}.json : { "payload": "<json>", "signature": "<base64>" }.
 */
final class Release
{
    /** @param array{fr?: list<string>, en?: list<string>} $notes */
    private function __construct(
        public readonly string $version,
        public readonly string $php,
        public readonly int $size,
        public readonly string $sha256,
        public readonly string $date,
        public readonly array $notes,
    ) {}

    public static function publicKey(): ?string
    {
        $path = (string) config('geniuspress.updates.public_key');

        return is_file($path) && ($key = trim((string) file_get_contents($path))) !== '' ? $key : null;
    }

    /** Fiche vérifiée, ou exception si la signature ou le contenu ne conviennent pas. */
    public static function parse(string $json, string $publicKey): self
    {
        $envelope = json_decode($json, true);
        $payload = is_array($envelope) && is_string($envelope['payload'] ?? null) ? $envelope['payload'] : '';
        $signature = is_array($envelope) && is_string($envelope['signature'] ?? null) ? base64_decode($envelope['signature'], true) : false;
        if ($payload === '' || ! $signature || openssl_verify($payload, $signature, $publicKey, OPENSSL_ALGO_SHA256) !== 1) {
            throw new RuntimeException(__('La signature de cette version n’est pas valable : mise à jour refusée.'));
        }
        $data = json_decode($payload, true);
        if (($data['product'] ?? null) !== 'geniuspress' || ! preg_match('/^\d+\.\d+\.\d+$/', (string) ($data['version'] ?? ''))
            || ! preg_match('/^[a-f0-9]{64}$/', (string) ($data['sha256'] ?? '')) || (int) ($data['size'] ?? 0) < 1) {
            throw new RuntimeException(__('La fiche de cette version est incomplète : mise à jour refusée.'));
        }
        $notes = [];
        foreach ((array) ($data['notes'] ?? []) as $locale => $lines) {
            $notes[(string) $locale] = array_values(array_filter((array) $lines, 'is_string'));
        }

        return new self($data['version'], (string) ($data['php'] ?? '8.3'), (int) $data['size'], $data['sha256'], (string) ($data['date'] ?? ''), $notes);
    }

    /** Fiche signée d'un paquet (côté publication). */
    public static function sign(string $zip, string $version, string $php, array $notes, string $privateKey): string
    {
        $payload = json_encode([
            'product' => 'geniuspress', 'version' => $version, 'php' => $php, 'size' => filesize($zip),
            'sha256' => hash_file('sha256', $zip), 'date' => now()->toDateString(), 'notes' => $notes,
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if (! @openssl_sign($payload, $signature, $privateKey, OPENSSL_ALGO_SHA256)) {
            throw new RuntimeException('Signature impossible : clé de publication illisible.');
        }

        return json_encode(['payload' => $payload, 'signature' => base64_encode($signature)], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)."\n";
    }

    public function newerThan(string $version): bool
    {
        return version_compare($this->version, $version, '>');
    }

    /** Nouveautés dans la langue de l'interface. @return list<string> */
    public function notesFor(string $locale): array
    {
        return $this->notes[$locale] ?? $this->notes['en'] ?? $this->notes['fr'] ?? [];
    }
}
