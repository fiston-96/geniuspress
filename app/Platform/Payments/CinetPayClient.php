<?php

namespace App\Platform\Payments;

use App\Models\Setting;
use App\Platform\PlatformException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * CinetPay, API REST v1 (SDK officiel : github.com/cinetpay/cinetpay-php-sdk) : guichet Mobile Money
 * hébergé. Un compte marchand CinetPay = un pays et sa devise, une clé et un mot de passe d'API ;
 * GeniusPress peut en avoir plusieurs (console → Paiements, chiffrés dans `platform_cinetpay_accounts`).
 * La clé « sk_test_… » ouvre le bac à sable. CinetPay n'accepte que les adresses IP déclarées chez lui :
 * tous les appels partent donc du serveur de la plateforme, jamais des boutiques.
 */
final class CinetPayClient
{
    private const SANDBOX = 'https://api.cinetpay.net';

    private const PRODUCTION = 'https://api.cinetpay.co';

    /** Longueur maximale des adresses de retour et de notification. */
    public const URL_MAX = 120;

    /** Un guichet déjà ouvert est repris pendant ce délai (minutes), pour ne pas faire payer deux fois. */
    public const REUSE = 30;

    /** Montants acceptés, en unités entières : paiement et transfert. */
    public const PAYMENT_RANGE = [100, 2_500_000];

    public const TRANSFER_RANGE = [500, 1_500_000];

    /** Pays de CinetPay et leur devise. */
    public const COUNTRIES = [
        'CI' => 'XOF', 'SN' => 'XOF', 'BJ' => 'XOF', 'TG' => 'XOF', 'BF' => 'XOF', 'ML' => 'XOF', 'NE' => 'XOF',
        'CM' => 'XAF', 'GA' => 'XAF', 'TD' => 'XAF', 'CG' => 'XAF', 'CF' => 'XAF', 'GQ' => 'XAF', 'CD' => 'CDF', 'GN' => 'GNF',
    ];

    /** Indicatif exigé pour un transfert : le numéro est dans le pays du compte. */
    public const CALLING_CODES = [
        'CI' => '225', 'SN' => '221', 'BJ' => '229', 'TG' => '228', 'BF' => '226', 'ML' => '223', 'NE' => '227',
        'CM' => '237', 'GA' => '241', 'TD' => '235', 'CG' => '242', 'CF' => '236', 'GQ' => '240', 'CD' => '243', 'GN' => '224',
    ];

    /** Opérateurs Mobile Money publiés par CinetPay, par pays (code de `payment_method`). */
    public const METHODS = [
        'CI' => ['OM_CI' => 'Orange Money', 'MTN_CI' => 'MTN MoMo', 'MOOV_CI' => 'Moov Money', 'WAVE_CI' => 'Wave'],
        'SN' => ['OM_SN' => 'Orange Money', 'WAVE_SN' => 'Wave', 'FREE_SN' => 'Free Money', 'EXPRESSO_SN' => 'Expresso'],
        'BJ' => ['MTN_BJ' => 'MTN MoMo', 'MOOV_BJ' => 'Moov Money'],
        'TG' => ['TMONEY_TG' => 'TMoney', 'MOOV_TG' => 'Moov Money'],
        'BF' => ['OM_BF' => 'Orange Money', 'MOOV_BF' => 'Moov Money', 'WAVE_BF' => 'Wave'],
        'ML' => ['OM_ML' => 'Orange Money', 'MOOV_ML' => 'Moov Money'],
        'NE' => ['AIRTEL_NE' => 'Airtel Money', 'MOOV_NE' => 'Moov Money', 'ZAMANI_NE' => 'Zamani'],
        'CM' => ['OM_CM' => 'Orange Money', 'MTN_CM' => 'MTN MoMo'],
        'CD' => ['MPESA_CD' => 'M-Pesa', 'AIRTEL_CD' => 'Airtel Money', 'OM_CD' => 'Orange Money', 'AFRICELL_CD' => 'Africell'],
        'GN' => ['OM_GN' => 'Orange Money', 'MTN_GN' => 'MTN MoMo'],
    ];

    private function __construct(public readonly string $country, private readonly string $key, private readonly string $password) {}

    // ─── Comptes ─────────────────────────────────────────────────────────

    /** Compte du pays, ou exception affichable s'il n'est pas utilisable. */
    public static function for(string $country): self
    {
        return self::usable($country) ? self::load($country) : throw new PlatformException(__('Le paiement CinetPay n’est pas disponible dans ce pays.'));
    }

    /** Compte enregistré, même avec une clé de test (essai de connexion dans la console). */
    public static function load(string $country): ?self
    {
        $account = (array) (self::stored()[strtoupper($country)] ?? []);
        try {
            $key = Crypt::decryptString((string) ($account['api_key'] ?? ''));
            $password = Crypt::decryptString((string) ($account['api_password'] ?? ''));
        } catch (Throwable) {
            return null;
        }

        return $key !== '' && $password !== '' ? new self(strtoupper($country), $key, $password) : null;
    }

    private static function stored(): array
    {
        return array_intersect_key((array) Setting::read('platform_cinetpay_accounts', []), self::COUNTRIES);
    }

    /** Clé de test refusée en production (elle « encaisserait » sans argent réel), sauf GP_PLATFORM_SANDBOX=true. */
    public static function usable(string $country): bool
    {
        $client = self::load($country);

        return $client !== null && (! $client->testing() || PaymentManager::sandboxAllowed());
    }

    /** @return array<string, string> pays utilisables → devise */
    public static function countries(): array
    {
        return array_filter(self::COUNTRIES, fn ($currency, $country) => self::usable($country), ARRAY_FILTER_USE_BOTH);
    }

    /** @return array<string, array{currency: string, hint: ?string, testing: bool, usable: bool}> comptes montrés dans la console */
    public static function accounts(): array
    {
        $out = [];
        foreach (self::stored() as $country => $account) {
            $out[$country] = [
                'currency' => self::COUNTRIES[$country],
                'hint' => $account['hint'] ?? null,
                'testing' => (bool) self::load($country)?->testing(),
                'usable' => self::usable($country),
            ];
        }

        return $out;
    }

    public static function save(string $country, string $key, string $password): void
    {
        Setting::write(['platform_cinetpay_accounts' => [$country => [
            'api_key' => Crypt::encryptString($key),
            'api_password' => Crypt::encryptString($password),
            'hint' => substr($key, 0, 8).'…'.substr($key, -4),
        ]] + self::stored()]);
    }

    public static function forget(string $country): void
    {
        Setting::write(['platform_cinetpay_accounts' => array_diff_key(self::stored(), [$country => true])]);
    }

    public function testing(): bool
    {
        return str_starts_with($this->key, 'sk_test_');
    }

    public function currency(): string
    {
        return self::COUNTRIES[$this->country];
    }

    // ─── Encaissement ────────────────────────────────────────────────────

    /**
     * Ouvre un guichet de paiement et renvoie son adresse.
     *
     * @param  array{reference: string, amount: int, description: string, name: string, email: ?string, locale: string, return_url: string, notify_url: string}  $payment  montant en unités entières
     */
    public function checkout(array $payment): string
    {
        if ($payment['amount'] < self::PAYMENT_RANGE[0] || $payment['amount'] > self::PAYMENT_RANGE[1]) {
            throw new PlatformException(__('CinetPay accepte les paiements de :min à :max :currency.', [
                'min' => number_format(self::PAYMENT_RANGE[0], 0, '', ' '), 'max' => number_format(self::PAYMENT_RANGE[1], 0, '', ' '), 'currency' => $this->currency(),
            ]));
        }
        $full = trim($payment['name']);
        $parts = preg_split('/\s+/u', $full, 2);
        // Prénom et nom : 2 caractères au moins.
        $name = fn (?string $part) => mb_strlen((string) $part) >= 2 ? $part : (mb_strlen($full) >= 2 ? $full : 'Client');
        $return = strlen($payment['return_url']) > self::URL_MAX ? strtok($payment['return_url'], '?') : $payment['return_url'];

        $response = $this->call('POST', '/v1/payment', [
            'currency' => $this->currency(),
            'merchant_transaction_id' => $payment['reference'],
            'amount' => $payment['amount'],
            'lang' => $payment['locale'] === 'fr' ? 'fr' : 'en',
            'designation' => mb_substr($payment['description'], 0, 200),
            // E-mail obligatoire : celui de la plateforme si le client n'a donné que son téléphone.
            'client_email' => $payment['email'] ?: config('mail.from.address'),
            'client_first_name' => $name($parts[0] ?? null),
            'client_last_name' => $name($parts[1] ?? $parts[0] ?? null),
            'success_url' => $return,
            'failed_url' => $return,
            'notify_url' => $payment['notify_url'],
            'direct_pay' => false, // ni canal ni opérateur imposés : le guichet propose tous les moyens ouverts sur le compte
        ]);
        $url = $response->json('payment_url');
        if (! $response->successful() || ! is_string($url) || ! str_starts_with($url, 'https://')) {
            Log::warning('CinetPay a refusé le paiement', ['reference' => $payment['reference'], 'status' => $response->status(), 'code' => $response->json('code'), 'reason' => $response->json('status')]);

            throw new PlatformException(__('Le paiement n’a pas pu être lancé. Réessayez plus tard.'));
        }

        return $url;
    }

    /**
     * État d'un paiement : « succeeded », « failed » ou « pending ». La réponse ne porte pas de
     * montant : nous l'avons fixé à l'ouverture du guichet, sous cette référence.
     */
    public function status(string $reference): string
    {
        $response = $this->call('GET', '/v1/payment/'.rawurlencode($reference));
        if (! $response->successful() || $response->json('merchant_transaction_id') !== $reference) {
            return 'pending';
        }

        return self::state($response->json('status'));
    }

    private static function state(mixed $status): string
    {
        return match ($status) {
            'SUCCESS' => 'succeeded',
            'FAILED', 'INSUFFICIENT_BALANCE', 'EXPIRED' => 'failed',
            default => 'pending',
        };
    }

    // ─── Retraits (transferts vers un compte Mobile Money) ───────────────

    /** Transferts possibles depuis ce pays : opérateurs connus, et devise acceptée (CinetPay refuse le CDF). */
    public static function canTransfer(string $country): bool
    {
        return isset(self::METHODS[$country]) && self::COUNTRIES[$country] !== 'CDF';
    }

    /**
     * Envoie de l'argent du compte CinetPay vers un numéro Mobile Money.
     *
     * @param  array{reference: string, amount: int, phone: string, operator: string, reason: string, notify_url: string}  $transfer  montant en unités entières
     * @return array{status: string, transaction_id: ?string} « failed » : refusé sans aucun envoi ; « pending » : suite par transferStatus()
     */
    public function transfer(array $transfer): array
    {
        if (! self::canTransfer($this->country) || ! isset(self::METHODS[$this->country][$transfer['operator']])) {
            throw new PlatformException(__('CinetPay ne fait pas de transfert dans cette devise ou vers cet opérateur.'));
        }
        if ($transfer['amount'] < self::TRANSFER_RANGE[0] || $transfer['amount'] > self::TRANSFER_RANGE[1]) {
            throw new PlatformException(__('CinetPay accepte les transferts de :min à :max :currency.', [
                'min' => number_format(self::TRANSFER_RANGE[0], 0, '', ' '), 'max' => number_format(self::TRANSFER_RANGE[1], 0, '', ' '), 'currency' => $this->currency(),
            ]));
        }
        $phone = '+'.preg_replace('/\D/', '', $transfer['phone']);
        if (! preg_match('/^\+'.self::CALLING_CODES[$this->country].'\d{6,12}$/D', $phone)) {
            throw new PlatformException(__('Le numéro doit commencer par l’indicatif du pays du compte : +:code.', ['code' => self::CALLING_CODES[$this->country]]));
        }
        $this->token(); // connexion refusée : exception ici, avant tout envoi
        try {
            $response = $this->call('POST', '/v1/transfer', [
                'currency' => $this->currency(),
                'merchant_transaction_id' => $transfer['reference'],
                'phone_number' => $phone,
                'amount' => $transfer['amount'],
                'payment_method' => $transfer['operator'],
                'reason' => mb_substr($transfer['reason'], 0, 150),
                'notify_url' => $transfer['notify_url'],
            ]);
        } catch (PlatformException) {
            // Réponse perdue : l'argent est peut-être parti. Jamais de second envoi sans vérification.
            return ['status' => 'pending', 'transaction_id' => null];
        }
        $id = $response->json('transaction_id');
        $status = $response->json('status');
        $known = $response->json('merchant_transaction_id') === $transfer['reference'];
        if (! $response->successful() || ! $known) {
            Log::warning('CinetPay a refusé le transfert', ['reference' => $transfer['reference'], 'status' => $response->status(), 'code' => $response->json('code'), 'reason' => $status]);
        }

        return [
            // Réponse claire de refus (4xx) : rien n'est parti. Erreur du serveur ou réponse inattendue : à vérifier.
            'status' => $known && $response->successful() ? self::state($status) : ($response->clientError() && $response->status() !== 408 && $status !== 'TRANSACTION_EXIST' ? 'failed' : 'pending'),
            'transaction_id' => is_string($id) && $id !== '' ? mb_substr($id, 0, 100) : null,
        ];
    }

    /** État d'un transfert, par l'identifiant de CinetPay s'il est connu, sinon par notre référence. */
    public function transferStatus(string $reference, ?string $transactionId = null): string
    {
        $response = $this->call('GET', '/v1/transfer/'.rawurlencode($transactionId ?: $reference));

        return $response->successful() && $response->json('merchant_transaction_id') === $reference ? self::state($response->json('status')) : 'pending';
    }

    /** Solde disponible du compte CinetPay, tel qu'il l'annonce (« 249711.74 XOF »). */
    public function balance(): string
    {
        $response = $this->call('GET', '/v1/balances');
        $amount = $response->json('available_balance');
        if (! $response->successful() || ! is_numeric($amount)) {
            throw new PlatformException(__('CinetPay n’a pas donné le solde du compte.'));
        }

        return number_format((float) $amount, 0, ',', "\u{202F}")."\u{00A0}".($response->json('currency') ?: $this->currency());
    }

    /** Essai de connexion (console) : lève une exception si CinetPay refuse la clé, le mot de passe ou notre adresse IP. */
    public function login(): void
    {
        $this->token(true);
    }

    /** Appel authentifié ; un jeton expiré ou refusé est renouvelé une fois. */
    private function call(string $method, string $path, array $body = []): Response
    {
        $send = fn (string $token) => $this->guard(fn () => Http::withToken($token)->acceptJson()->timeout(20)
            ->send($method, $this->base().$path, $body ? ['json' => $body] : []));
        $response = $send($this->token());
        if ($response->status() === 401 || in_array((int) $response->json('code'), [1002, 1003], true)) {
            $response = $send($this->token(true));
        }

        return $response;
    }

    private function token(bool $renew = false): string
    {
        $cacheKey = 'platform-cinetpay:'.hash('sha256', $this->key.'|'.$this->password);
        if (! $renew && is_string($cached = Cache::get($cacheKey))) {
            try {
                return Crypt::decryptString($cached);
            } catch (Throwable) {
                // Jeton illisible (clé de l'application changée) : on se reconnecte.
            }
        }
        $response = $this->guard(fn () => Http::acceptJson()->timeout(20)
            ->post($this->base().'/v1/oauth/login', ['api_key' => $this->key, 'api_password' => $this->password]));
        $token = $response->json('access_token');
        if (! $response->successful() || ! is_string($token) || $token === '') {
            Log::warning('CinetPay refuse la connexion', ['country' => $this->country, 'status' => $response->status(), 'code' => $response->json('code')]);

            throw new PlatformException(__('Le service de paiement est momentanément indisponible. Réessayez dans un instant.'));
        }
        $seconds = (int) ($response->json('expires_in') ?? 300);
        if ($seconds > 60) {
            Cache::put($cacheKey, Crypt::encryptString($token), min($seconds, 86400) - 60);
        }

        return $token;
    }

    private function guard(callable $call): Response
    {
        try {
            return $call();
        } catch (ConnectionException) {
            throw new PlatformException(__('Le service de paiement est injoignable. Réessayez dans un instant.'));
        }
    }

    private function base(): string
    {
        return $this->testing() ? self::SANDBOX : self::PRODUCTION;
    }
}
