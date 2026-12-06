<?php

namespace App\Commerce\Online\Gateways;

use App\Commerce\Models\Order;
use App\Commerce\Online\Gateway;
use App\Commerce\Online\GatewayException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * CinetPay : guichet de paiement hébergé (Mobile Money et cartes, Afrique francophone).
 * Identifiant du site et clé d'API du marchand. Vérification : /payment/check.
 */
class CinetPayGateway implements Gateway
{
    private const API = 'https://api-checkout.cinetpay.com/v2';

    public function key(): string { return 'cinetpay'; }

    public function name(): string { return 'CinetPay'; }

    public function label(): string { return 'Mobile Money ou carte'; }

    public function fields(): array
    {
        return ['site_id' => [__('Identifiant du site (site_id)'), false], 'api_key' => [__('Clé d’API (apikey)'), true]];
    }

    public function currencies(): ?array
    {
        return ['XOF', 'XAF', 'CDF', 'GNF', 'USD'];
    }

    /** CinetPay demande un montant entier, multiple de 5 (sauf en dollars). */
    private function amount(Order $order): float
    {
        $total = (float) $order->total;

        return $order->currency === 'USD' ? round($total, 2) : (float) (ceil($total / 5) * 5);
    }

    public function start(Order $order, array $config, string $returnUrl, string $notifyUrl): string
    {
        $reference = $order->number.'-'.now()->format('His').random_int(10, 99);
        $parts = preg_split('/\s+/u', trim($order->name), 2);
        $response = Http::timeout(20)->post(self::API.'/payment', array_filter([
            'apikey' => (string) $config['api_key'],
            'site_id' => (string) $config['site_id'],
            'transaction_id' => $reference,
            'amount' => $this->amount($order),
            'currency' => $order->currency,
            'description' => __('Commande :number', ['number' => $order->number], $order->locale),
            'return_url' => $returnUrl,
            'notify_url' => $notifyUrl,
            'channels' => 'ALL',
            'lang' => $order->locale === 'fr' ? 'fr' : 'en',
            'customer_name' => $parts[0] ?? $order->name,
            'customer_surname' => $parts[1] ?? $parts[0] ?? $order->name,
            'customer_email' => $order->email,
            'customer_phone_number' => $order->phone,
        ], fn ($v) => $v !== null && $v !== ''));
        $url = $response->json('data.payment_url');
        if (! $response->successful() || (string) $response->json('code') !== '201' || ! is_string($url) || ! str_starts_with($url, 'https://')) {
            Log::warning('Boutique : CinetPay a refusé le paiement', ['order' => $order->number, 'status' => $response->status(), 'code' => $response->json('code')]);

            throw new GatewayException(__('Le paiement en ligne n’a pas pu démarrer. Réessayez ou choisissez un autre moyen de paiement.'));
        }
        $order->forceFill(['payment_reference' => $reference])->save();

        return $url;
    }

    public function verify(Order $order, array $config): string
    {
        if (! $order->payment_reference) {
            return self::PENDING;
        }
        $response = Http::timeout(20)->post(self::API.'/payment/check', [
            'apikey' => (string) $config['api_key'],
            'site_id' => (string) $config['site_id'],
            'transaction_id' => $order->payment_reference,
        ]);
        if (! $response->successful()) {
            return self::PENDING;
        }
        $status = $response->json('data.status');
        if ($status === 'ACCEPTED'
            && $response->json('data.currency') === $order->currency
            && (float) $response->json('data.amount') + 0.004 >= (float) $order->total) {
            return self::PAID;
        }

        return $status === 'REFUSED' ? self::FAILED : self::PENDING;
    }

    public function reference(Request $request): ?string
    {
        $reference = $request->input('cpm_trans_id');

        return is_string($reference) && $reference !== '' ? $reference : null;
    }
}
