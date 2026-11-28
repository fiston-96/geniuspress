<?php

namespace App\Platform;

use App\Platform\Models\Customer;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * « Connecter mon compte GeniusPress » : un site (installé en local, chez un hébergeur ou chez nous)
 * se relie au compte client par son adresse e-mail, sans clé à copier.
 *
 * 1. Le site envoie le navigateur sur /compte/connecter-un-site avec un état et l'empreinte
 *    SHA-256 d'un secret qu'il garde (comme PKCE en OAuth).
 * 2. Le client, connecté, autorise : un code à usage unique (10 minutes) repart vers le site.
 * 3. Le site échange le code et son secret, de serveur à serveur, contre une clé de licence.
 *
 * Un code intercepté ne sert à rien sans le secret, qui ne passe jamais par le navigateur.
 */
class SiteConnections
{
    public const TTL_MINUTES = 10;

    /** Adresse de retour acceptée : celle du site qui demande, sur son chemin d'administration. */
    public const CALLBACK_PATH = '/admin/geniuspress/retour';

    public function __construct(private LicenseKeys $keys) {}

    /** Vrai si $return est bien l'adresse de retour de l'administration du site $site. */
    public static function validReturn(string $site, string $return): bool
    {
        $s = parse_url($site);
        $r = parse_url($return);
        if (! isset($s['host'], $r['host'], $r['scheme']) || ! in_array($r['scheme'], ['http', 'https'], true)) {
            return false;
        }
        $base = rtrim($s['path'] ?? '', '/');

        return strcasecmp($s['host'], $r['host']) === 0 && ($s['port'] ?? null) === ($r['port'] ?? null)
            && ($r['path'] ?? '') === $base.self::CALLBACK_PATH && ! isset($r['user']) && ! isset($r['pass']);
    }

    /** Code à usage unique remis au site après l'accord du client. */
    public function authorize(Customer $customer, string $name, string $siteUrl, string $challenge): string
    {
        $code = Str::random(48);
        Cache::put($this->cacheKey($code), [
            'customer_id' => $customer->id,
            'name' => mb_substr($name, 0, 120),
            'site_url' => mb_substr($siteUrl, 0, 255),
            'challenge' => strtolower($challenge),
        ], now()->addMinutes(self::TTL_MINUTES));

        return $code;
    }

    /**
     * Échange du code et du secret contre une clé de licence (une seule fois).
     * Une ancienne clé active du même site est révoquée : reconnecter un site ne crée pas de doublon.
     *
     * @return array{key: string, customer: Customer}|null
     */
    public function exchange(string $code, string $verifier): ?array
    {
        $entry = Cache::pull($this->cacheKey($code));
        if (! is_array($entry) || ! hash_equals($entry['challenge'], hash('sha256', $verifier))) {
            return null;
        }
        $customer = Customer::query()->find($entry['customer_id']);
        if (! $customer || ! $customer->isActive()) {
            return null;
        }
        $customer->licenses()->where('status', 'active')->where('site_url', $entry['site_url'])->get()
            ->each(fn ($license) => $this->keys->revoke($license));
        ['key' => $key] = $this->keys->issue($customer, $entry['name'], $entry['site_url']);

        return ['key' => $key, 'customer' => $customer];
    }

    private function cacheKey(string $code): string
    {
        return 'platform-connect:'.hash('sha256', $code);
    }
}
