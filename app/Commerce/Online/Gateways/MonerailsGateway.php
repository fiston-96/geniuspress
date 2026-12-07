<?php

namespace App\Commerce\Online\Gateways;

use App\Commerce\Models\Order;
use App\Commerce\Online\GatewayException;
use App\Commerce\Online\Gateways;
use App\Commerce\Online\OnsiteGateway;
use App\Platform\Payments\MonerailsGateway as PlatformMonerails;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Monerails (https://docs.monerails.com) avec le compte du marchand : Mobile Money dans les pays
 * ouverts par l'API. Pas de page hébergée : numéro et opérateur sur la page de la commande, validation
 * sur le téléphone. Pays et opérateurs de repli : ceux de la passerelle de la plateforme.
 */
class MonerailsGateway implements OnsiteGateway
{
    /** Sans trace de la demande chez Monerails après ce délai (minutes), elle n'est jamais partie. */
    private const LOST = 3;

    public function key(): string { return 'monerails'; }

    public function name(): string { return 'Monerails'; }

    public function label(): string { return 'Mobile Money'; }

    public function fields(): array
    {
        return ['api_key' => [__('Clé d’API (mr_live_… ou mr_test_…)'), true]];
    }

    public function currencies(): ?array
    {
        return PlatformMonerails::CURRENCIES;
    }

    /** Le paiement se fait sur la page de la commande. */
    public function start(Order $order, array $config, string $returnUrl, string $notifyUrl): string
    {
        return strtok($returnUrl, '?').'#paiement';
    }

    public function operators(Order $order, array $config): array
    {
        $currency = Gateways::chargeCurrency($this, $order->currency);
        $countries = array_keys(PlatformMonerails::COUNTRIES, $currency, true);
        if (! $countries) {
            return [];
        }
        $live = $this->live($config, $currency);
        $out = [];
        foreach ($countries as $country) {
            $operators = $live === null ? (PlatformMonerails::FALLBACK_OPERATORS[$country] ?? []) : ($live[$country] ?? []);
            if ($operators) {
                $name = class_exists(\Locale::class) ? \Locale::getDisplayRegion('-'.$country, $order->locale) : $country;
                $out[$country] = ['name' => $name ?: $country, 'operators' => $operators];
            }
        }

        return $out;
    }

    /** Opérateurs ouverts en ce moment (gardés 10 minutes), ou null si Monerails ne répond pas. */
    private function live(array $config, string $currency): ?array
    {
        $cacheKey = 'shop-monerails-operators:'.hash('sha256', (string) $config['api_key']).':'.$currency;
        if (is_array($cached = Cache::get($cacheKey))) {
            return $cached;
        }
        try {
            $response = $this->http($config)->timeout(8)->get('operators', ['currency' => $currency]);
        } catch (ConnectionException) {
            return null;
        }
        if (! $response->successful()) {
            return null;
        }
        $out = [];
        foreach ((array) $response->json('data') as $operator) {
            $code = (string) ($operator['code'] ?? '');
            $country = strtoupper((string) ($operator['country'] ?? ''));
            if (preg_match('/^[A-Z0-9_]{2,30}$/', $code) && isset(PlatformMonerails::COUNTRIES[$country])) {
                $out[$country][$code] = mb_substr((string) ($operator['name'] ?? $code), 0, 60);
            }
        }
        Cache::put($cacheKey, $out, now()->addMinutes(10));

        return $out;
    }

    public function collect(Order $order, array $config, string $country, string $operator, string $phone): ?string
    {
        if (! isset($this->operators($order, $config)[$country]['operators'][$operator])) {
            throw new GatewayException(__('Choisissez votre opérateur Mobile Money.'));
        }
        [$amount, $currency] = Gateways::charge($this, (float) $order->total, $order->currency);
        $reference = $order->number.'-'.Str::upper(Str::random(10));
        $data = [
            'state' => 'pending', 'step' => 'approval', 'amount' => $amount, 'currency' => $currency,
            'country' => $country, 'operator' => $operator, 'phone' => $phone, 'started_at' => now()->toIso8601String(),
        ];
        // Enregistré avant l'appel : si la réponse se perd, la demande est retrouvée par sa référence.
        $order->forceFill(['payment_reference' => $reference, 'payment_data' => $data])->save();

        try {
            $response = $this->http($config)->withHeaders(['Idempotency-Key' => $reference])->post('collections', [
                'amount' => $this->minor($amount, $currency),
                'currency' => $currency,
                'phone' => $phone,
                'operator' => $operator,
                'country' => $country,
                'customer' => ['name' => mb_substr(trim($order->name) ?: 'Client', 0, 80)],
                'description' => __('Commande :number', ['number' => $order->number], $order->locale),
                'client_reference' => $reference,
                'metadata' => ['order' => $order->number],
            ]);
        } catch (ConnectionException $e) {
            Log::warning('Boutique : réponse de Monerails perdue', ['order' => $order->number, 'error' => $e->getMessage()]);

            return null;
        }
        if ($response->serverError()) {
            // Demande peut-être créée malgré l'erreur : verify() tranchera.
            Log::warning('Boutique : erreur de Monerails', ['order' => $order->number, 'status' => $response->status()]);

            return null;
        }
        $status = $response->json('status');
        if (! $response->successful() || in_array($status, ['failed', 'expired'], true)) {
            $order->forceFill(['payment_data' => ['state' => 'failed'] + $data])->save();

            throw new GatewayException($response->successful() ? __('Paiement refusé ou annulé.') : $this->error($order, $response));
        }
        $action = (array) $response->json('next_action');
        $url = ($action['type'] ?? null) === 'redirect' && is_string($action['url'] ?? null) && str_starts_with($action['url'], 'https://') ? $action['url'] : null;
        $order->forceFill(['payment_data' => array_filter([
            'id' => mb_substr((string) $response->json('id'), 0, 100),
            'step' => $status === 'requires_otp' || ($action['type'] ?? null) === 'otp' ? 'otp' : 'approval',
            'ussd' => is_string($action['ussd_code'] ?? null) ? mb_substr($action['ussd_code'], 0, 40) : null,
            'url' => $url,
        ]) + $data])->save();

        return $url;
    }

    public function authorize(Order $order, array $config, string $otp): void
    {
        $data = (array) $order->payment_data;
        if (! $order->paymentPending() || ($data['step'] ?? null) !== 'otp' || empty($data['id'])) {
            throw new GatewayException(__('Aucun code n’est attendu pour ce paiement.'));
        }
        try {
            $response = $this->http($config)->post('collections/'.rawurlencode($data['id']).'/authorize', ['otp' => $otp]);
        } catch (ConnectionException) {
            throw new GatewayException(__('Le service de paiement est injoignable. Réessayez dans un instant.'));
        }
        if (! $response->successful()) {
            throw new GatewayException(match ($response->json('error.code')) {
                'otp_invalid' => __('Code incorrect. Vérifiez-le et réessayez.'),
                'otp_not_expected' => __('Aucun code n’est attendu pour ce paiement.'),
                default => $this->error($order, $response),
            });
        }
        // Code transmis : il reste à attendre la réponse de l'opérateur.
        $order->forceFill(['payment_data' => ['step' => 'processing'] + array_diff_key($data, ['ussd' => 1])])->save();
    }

    public function verify(Order $order, array $config): string
    {
        $data = (array) $order->payment_data;
        if (! $order->payment_reference || ! isset($data['amount'], $data['currency'])) {
            return self::PENDING;
        }
        if (! empty($data['id'])) {
            $response = $this->http($config)->get('collections/'.rawurlencode($data['id']));
            $collection = $response->successful() ? $response->json() : null;
        } else {
            $response = $this->http($config)->get('collections', ['client_reference' => $order->payment_reference, 'limit' => 1]);
            $collection = $response->successful() ? $response->json('data.0') : null;
            if ($response->successful() && ! $collection) {
                return now()->subMinutes(self::LOST)->gt($data['started_at'] ?? now()) ? self::FAILED : self::PENDING;
            }
        }
        if (! is_array($collection) || ($collection['client_reference'] ?? null) !== $order->payment_reference) {
            return self::PENDING;
        }
        $status = $collection['status'] ?? null;
        if (empty($data['id']) && is_string($collection['id'] ?? null)) {
            $order->forceFill(['payment_data' => ['id' => mb_substr($collection['id'], 0, 100), 'step' => $status === 'requires_otp' ? 'otp' : 'approval'] + $data])->save();
        }
        if ($status === 'succeeded') {
            // Le montant et la devise encaissés doivent être ceux de la demande.
            if ((int) ($collection['amount'] ?? -1) === $this->minor($data['amount'], $data['currency']) && ($collection['currency'] ?? null) === $data['currency']) {
                return self::PAID;
            }
            Log::error('Boutique : montant encaissé différent de la demande', ['order' => $order->number, 'reference' => $order->payment_reference]);

            return self::PENDING;
        }

        return in_array($status, ['failed', 'expired'], true) ? self::FAILED : self::PENDING;
    }

    public function reference(Request $request): ?string
    {
        $reference = $request->input('data.object.client_reference');

        return is_string($reference) && $reference !== '' ? $reference : null;
    }

    /** Centimes, sauf pour les devises sans décimales chez Monerails ; toujours des unités entières. */
    private function minor(float|int $amount, string $currency): int
    {
        return Gateways::minor((float) $amount, $currency, ['XAF', 'XOF', 'GNF', 'RWF', 'UGX']);
    }

    private function http(array $config): PendingRequest
    {
        return Http::baseUrl(rtrim((string) config('geniuspress.platform.monerails.base_url'), '/'))
            ->withToken((string) $config['api_key'])->acceptJson()->asJson()->timeout(30);
    }

    /** Message affichable selon le code d'erreur (jamais le texte du prestataire). */
    private function error(Order $order, Response $response): string
    {
        $code = (string) ($response->json('error.code') ?? '');
        Log::warning('Boutique : Monerails a refusé le paiement', ['order' => $order->number, 'status' => $response->status(), 'code' => $code]);

        return match (true) {
            in_array($code, ['phone_invalid', 'test_phone_required'], true) => __('Ce numéro Mobile Money est invalide. Indiquez-le avec l’indicatif du pays.'),
            in_array($code, ['operator_unsupported', 'operator_phone_mismatch'], true) => __('Cet opérateur Mobile Money n’est pas disponible pour ce numéro.'),
            in_array($code, ['amount_too_small', 'amount_over_limit', 'daily_limit_exceeded', 'amount_invalid'], true) => __('Ce montant ne peut pas être payé par Mobile Money (minimum, plafond ou limite du jour de l’opérateur).'),
            $code === 'provider_declined' => __('Paiement refusé ou annulé.'),
            $response->status() === 429 => __('Le service de paiement est momentanément indisponible. Réessayez dans un instant.'),
            default => __('Le paiement en ligne n’a pas pu démarrer. Réessayez ou choisissez un autre moyen de paiement.'),
        };
    }
}
