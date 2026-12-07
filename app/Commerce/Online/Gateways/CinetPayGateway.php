<?php

namespace App\Commerce\Online\Gateways;

use App\Commerce\Models\Order;
use App\Commerce\Online\Gateway;
use App\Commerce\Online\GatewayException;
use App\Commerce\Online\Gateways;
use App\Models\Setting;
use Illuminate\Http\Client\Response;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * CinetPay, API REST v1 (SDK officiel : github.com/cinetpay/cinetpay-php-sdk) : guichet Mobile Money
 * hébergé, Afrique francophone. Un compte marchand = un pays et sa devise, une clé et un mot de passe
 * d'API ; la clé « sk_test_… » ouvre le bac à sable. Vérification : GET /v1/payment/{référence}.
 * L'ancienne API (site_id, api-checkout.cinetpay.com) n'existe plus.
 */
class CinetPayGateway implements Gateway
{
    private const SANDBOX = 'https://api.cinetpay.net';

    private const PRODUCTION = 'https://api.cinetpay.co';

    /** Longueur maximale des adresses de retour et de notification. */
    private const URL_MAX = 120;

    /** Un guichet déjà ouvert est repris pendant ce délai (minutes), pour ne pas faire payer deux fois. */
    private const REUSE = 30;

    public function key(): string { return 'cinetpay'; }

    public function name(): string { return 'CinetPay'; }

    public function label(): string { return 'Mobile Money (CinetPay)'; }

    public function fields(): array
    {
        return ['api_key' => [__('Clé d’API (sk_live_… ou sk_test_…)'), true], 'api_password' => [__('Mot de passe d’API'), true]];
    }

    public function currencies(): ?array
    {
        return ['XOF', 'XAF', 'CDF', 'GNF'];
    }

    public function start(Order $order, array $config, string $returnUrl, string $notifyUrl): string
    {
        $previous = (array) $order->payment_data;
        if (is_string($previous['url'] ?? null) && now()->subMinutes(self::REUSE)->lt($previous['started_at'] ?? '2000-01-01')
            && in_array($this->status($order, $config), ['INITIATED', 'PENDING'], true)) {
            return $previous['url'];
        }
        [$amount, $currency] = Gateways::charge($this, (float) $order->total, $order->currency)
            ?? throw new GatewayException(__('Le paiement en ligne est indisponible pour le moment.', [], $order->locale));
        // 30 caractères au plus ; une référence par tentative.
        $reference = substr(preg_replace('/[^A-Za-z0-9-]/', '', $order->number), 0, 21).'-'.Str::upper(Str::random(8));
        $full = trim($order->name);
        $parts = preg_split('/\s+/u', $full, 2);
        // Prénom et nom : 2 caractères au moins.
        $name = fn (?string $part) => mb_strlen((string) $part) >= 2 ? $part : (mb_strlen($full) >= 2 ? $full : 'Client');
        $returnUrl = strlen($returnUrl) > self::URL_MAX ? strtok($returnUrl, '?') : $returnUrl;

        $response = $this->call($config, 'POST', '/v1/payment', [
            'currency' => $currency,
            'merchant_transaction_id' => $reference,
            'amount' => $amount,
            'lang' => $order->locale === 'fr' ? 'fr' : 'en',
            'designation' => __('Commande :number', ['number' => $order->number], $order->locale),
            // E-mail obligatoire : celui de la boutique si le client n'a donné que son téléphone.
            'client_email' => $order->email ?: (Setting::read('forms_email') ?: config('mail.from.address')),
            'client_first_name' => $name($parts[0] ?? null),
            'client_last_name' => $name($parts[1] ?? $parts[0] ?? null),
            'success_url' => $returnUrl,
            'failed_url' => $returnUrl,
            'notify_url' => $notifyUrl,
            'channel' => 'PUSH',
            'direct_pay' => false,
        ]);
        $url = $response->json('payment_url');
        if (! $response->successful() || ! is_string($url) || ! str_starts_with($url, 'https://')) {
            Log::warning('Boutique : CinetPay a refusé le paiement', ['order' => $order->number, 'status' => $response->status(), 'code' => $response->json('code'), 'reason' => $response->json('status')]);

            throw new GatewayException(__('Le paiement en ligne n’a pas pu démarrer. Réessayez ou choisissez un autre moyen de paiement.', [], $order->locale));
        }
        $order->forceFill([
            'payment_reference' => $reference,
            'payment_data' => ['amount' => $amount, 'currency' => $currency, 'url' => $url, 'started_at' => now()->toIso8601String()],
        ])->save();

        return $url;
    }

    /** La réponse ne porte pas de montant : nous l'avons fixé à la création, sous cette référence. */
    public function verify(Order $order, array $config): string
    {
        return match ($this->status($order, $config)) {
            'SUCCESS' => self::PAID,
            'FAILED', 'INSUFFICIENT_BALANCE', 'EXPIRED' => self::FAILED,
            default => self::PENDING,
        };
    }

    public function reference(Request $request): ?string
    {
        $reference = $request->input('merchant_transaction_id');

        return is_string($reference) && $reference !== '' ? $reference : null;
    }

    /** État du paiement de la commande chez CinetPay, ou null s'il est inconnu. */
    private function status(Order $order, array $config): ?string
    {
        if (! $order->payment_reference) {
            return null;
        }
        $response = $this->call($config, 'GET', '/v1/payment/'.rawurlencode($order->payment_reference));
        $status = $response->json('status');

        return $response->successful() && $response->json('merchant_transaction_id') === $order->payment_reference && is_string($status) ? $status : null;
    }

    /** Appel authentifié ; un jeton expiré ou refusé est renouvelé une fois. */
    private function call(array $config, string $method, string $path, array $body = []): Response
    {
        $send = fn (string $token) => Http::withToken($token)->acceptJson()->timeout(20)
            ->send($method, $this->base($config).$path, $body ? ['json' => $body] : []);
        $response = $send($this->token($config));
        if ($response->status() === 401 || in_array((int) $response->json('code'), [1002, 1003], true)) {
            $response = $send($this->token($config, true));
        }

        return $response;
    }

    private function token(array $config, bool $renew = false): string
    {
        $cacheKey = 'shop-cinetpay:'.hash('sha256', $config['api_key'].'|'.$config['api_password']);
        if (! $renew && is_string($cached = Cache::get($cacheKey))) {
            try {
                return Crypt::decryptString($cached);
            } catch (\Throwable) {
                // Jeton illisible (clé de l'application changée) : on se reconnecte.
            }
        }
        $response = Http::acceptJson()->timeout(20)
            ->post($this->base($config).'/v1/oauth/login', ['api_key' => (string) $config['api_key'], 'api_password' => (string) $config['api_password']]);
        $token = $response->json('access_token');
        if (! $response->successful() || ! is_string($token) || $token === '') {
            Log::warning('Boutique : CinetPay refuse la clé ou le mot de passe d’API', ['status' => $response->status(), 'code' => $response->json('code')]);

            throw new GatewayException(__('Le paiement en ligne est indisponible pour le moment.'));
        }
        $seconds = (int) ($response->json('expires_in') ?? 300);
        if ($seconds > 60) {
            Cache::put($cacheKey, Crypt::encryptString($token), min($seconds, 86400) - 60);
        }

        return $token;
    }

    private function base(array $config): string
    {
        return str_starts_with((string) $config['api_key'], 'sk_test_') ? self::SANDBOX : self::PRODUCTION;
    }
}
