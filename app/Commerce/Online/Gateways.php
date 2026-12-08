<?php

namespace App\Commerce\Online;

use App\Commerce\Commerce;
use App\Commerce\Online\Gateways\CinetPayGateway;
use App\Commerce\Online\Gateways\FlutterwaveGateway;
use App\Commerce\Online\Gateways\MonerailsGateway;
use App\Commerce\Online\Gateways\StripeGateway;
use App\Models\Setting;
use Illuminate\Support\Facades\Crypt;

/**
 * Passerelles de paiement en ligne du marchand. Réglages dans `shop_gateways` (réglage privé,
 * jamais envoyé au navigateur) : { clé: { enabled, champ: valeur, secret: chiffré, secret_hint } }.
 */
final class Gateways
{
    /** @var array<string, class-string<Gateway>> */
    public const CLASSES = [
        'stripe' => StripeGateway::class,
        'flutterwave' => FlutterwaveGateway::class,
        'cinetpay' => CinetPayGateway::class,
        'monerails' => MonerailsGateway::class,
    ];

    /** Mobile Money seul, en monnaie locale : montant converti dans la seconde devise du marchand au besoin. */
    private const CONVERTED = ['cinetpay', 'monerails'];

    /** @return array<string, Gateway> */
    public static function all(): array
    {
        return array_map(fn ($class) => app($class), self::CLASSES);
    }

    public static function get(string $key): ?Gateway
    {
        return isset(self::CLASSES[$key]) ? app(self::CLASSES[$key]) : null;
    }

    /** Réglages d'une passerelle, secrets déchiffrés (usage serveur uniquement). */
    public static function config(string $key): array
    {
        $gateway = self::get($key);
        $stored = (array) (((array) Setting::read('shop_gateways', []))[$key] ?? []);
        if (! $gateway) {
            return [];
        }
        $config = ['enabled' => (bool) ($stored['enabled'] ?? false)];
        foreach ($gateway->fields() as $field => [, $secret]) {
            $value = $stored[$field] ?? null;
            if ($secret && is_string($value) && $value !== '') {
                try {
                    $value = Crypt::decryptString($value);
                } catch (\Throwable) {
                    $value = null;
                }
            }
            $config[$field] = is_string($value) ? $value : null;
        }

        return $config;
    }

    /** Ce que la page des réglages peut montrer : activation, champs non secrets, indices des secrets. */
    public static function display(string $key): array
    {
        $gateway = self::get($key);
        $stored = (array) (((array) Setting::read('shop_gateways', []))[$key] ?? []);
        $out = ['enabled' => (bool) ($stored['enabled'] ?? false)];
        foreach ($gateway?->fields() ?? [] as $field => [, $secret]) {
            $out[$field] = $secret ? ($stored[$field.'_hint'] ?? null) : ($stored[$field] ?? null);
        }

        return $out;
    }

    /** Une passerelle est prête : activée, tous ses champs remplis, devise de la boutique acceptée. */
    public static function ready(string $key): bool
    {
        $gateway = self::get($key);
        if (! $gateway) {
            return false;
        }
        $config = self::config($key);
        if (! $config['enabled'] || ($gateway instanceof ManagedGateway && ! $gateway->available())) {
            return false;
        }
        foreach (array_keys($gateway->fields()) as $field) {
            if (trim((string) ($config[$field] ?? '')) === '') {
                return false;
            }
        }

        return self::chargeCurrency($gateway, Commerce::currency()) !== null;
    }

    /** Devise dans laquelle la passerelle encaisse une somme de cette devise, ou null si elle ne peut pas. */
    public static function chargeCurrency(Gateway $gateway, string $currency): ?string
    {
        $accepted = $gateway->currencies();
        if ($accepted === null || in_array($currency, $accepted, true)) {
            return $currency;
        }
        $second = Commerce::secondCurrency();

        return in_array($gateway->key(), self::CONVERTED, true) && $currency === Commerce::currency() && in_array($second, $accepted, true) ? $second : null;
    }

    /**
     * Somme demandée au client par une passerelle Mobile Money : unités entières (arrondi au-dessus),
     * convertie au taux du jour de la double devise quand la passerelle n'accepte pas celle de la boutique.
     *
     * @return array{0: int, 1: string}|null
     */
    public static function charge(Gateway $gateway, float $total, string $currency): ?array
    {
        $charged = self::chargeCurrency($gateway, $currency);
        if ($charged === null) {
            return null;
        }

        return [(int) ceil(round($charged === $currency ? $total : $total * Commerce::exchangeRate(), 4)), $charged];
    }

    /** Clés de test enregistrées : les paiements « réussissent » sans argent réel. */
    public static function testing(string $key): bool
    {
        $gateway = self::get($key);
        if ($gateway instanceof ManagedGateway) {
            return $gateway->testing();
        }
        foreach (self::config($key) as $value) {
            if (is_string($value) && preg_match('/^(sk_test_|rk_test_|FLWSECK_TEST|mr_test_)/', $value)) {
                return true;
            }
        }

        return false;
    }

    /** @return array<string, Gateway> passerelles prêtes */
    public static function usable(): array
    {
        return array_filter(self::all(), fn (Gateway $g) => self::ready($g->key()));
    }

    /** Enregistre les réglages d'une passerelle ; un secret laissé vide garde l'ancien. */
    public static function save(string $key, array $input): void
    {
        $gateway = self::get($key);
        if (! $gateway) {
            return;
        }
        $all = (array) Setting::read('shop_gateways', []);
        // Passerelle ouverte par GeniusPress : d'anciennes clés du marchand ne sont pas gardées.
        $stored = $gateway instanceof ManagedGateway ? [] : (array) ($all[$key] ?? []);
        $stored['enabled'] = (bool) ($input['enabled'] ?? false);
        foreach ($gateway->fields() as $field => [, $secret]) {
            $value = trim((string) ($input[$field] ?? ''));
            if ($secret) {
                if ($value !== '') {
                    $stored[$field] = Crypt::encryptString($value);
                    $stored[$field.'_hint'] = '…'.mb_substr($value, -4);
                }
            } else {
                $stored[$field] = mb_substr($value, 0, 190) ?: null;
            }
        }
        $all[$key] = $stored;
        Setting::write(['shop_gateways' => $all]);
    }

    /** Montant en plus petite unité (centimes…) pour une passerelle qui le demande. */
    public static function minor(float $amount, string $currency, array $zero = [], array $three = []): int
    {
        $factor = in_array($currency, $zero, true) ? 1 : (in_array($currency, $three, true) ? 1000 : 100);

        return (int) round($amount * $factor);
    }
}
