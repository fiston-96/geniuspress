<?php

namespace App\Commerce\Online\Gateways;

use App\Commerce\Models\Order;
use App\Commerce\Online\Gateway;
use App\Commerce\Online\GatewayException;
use App\Commerce\Online\Gateways;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Stripe Checkout : page de paiement hébergée par Stripe (cartes, portefeuilles). Clé secrète du
 * marchand (sk_test_… en mode test, sk_live_… en réel). Vérification : session Checkout relue.
 */
class StripeGateway implements Gateway
{
    private const API = 'https://api.stripe.com/v1';

    /** Devises sans décimales et à trois décimales chez Stripe. */
    private const ZERO = ['BIF', 'CLP', 'DJF', 'GNF', 'JPY', 'KMF', 'KRW', 'MGA', 'PYG', 'RWF', 'UGX', 'VND', 'VUV', 'XAF', 'XOF', 'XPF'];

    private const THREE = ['BHD', 'JOD', 'KWD', 'OMR', 'TND'];

    public function key(): string { return 'stripe'; }

    public function name(): string { return 'Stripe'; }

    public function label(): string { return 'Carte bancaire'; }

    public function fields(): array
    {
        return ['secret_key' => [__('Clé secrète (sk_…)'), true]];
    }

    public function currencies(): ?array { return null; }

    public function start(Order $order, array $config, string $returnUrl, string $notifyUrl): string
    {
        $currency = $order->currency;
        $amount = Gateways::minor((float) $order->total, $currency, self::ZERO, self::THREE);
        if (in_array($currency, self::THREE, true)) {
            $amount = (int) (ceil($amount / 10) * 10);
        }
        $response = Http::asForm()->withToken((string) $config['secret_key'])->timeout(20)->post(self::API.'/checkout/sessions', [
            'mode' => 'payment',
            'success_url' => $returnUrl,
            'cancel_url' => $returnUrl,
            'client_reference_id' => $order->number,
            'customer_email' => $order->email ?: null,
            'locale' => in_array($order->locale, ['fr', 'en', 'es', 'de', 'it', 'pt', 'nl'], true) ? $order->locale : 'auto',
            'metadata' => ['order' => $order->number],
            'line_items' => [[
                'quantity' => 1,
                'price_data' => [
                    'currency' => strtolower($currency),
                    'unit_amount' => $amount,
                    'product_data' => ['name' => __('Commande :number', ['number' => $order->number], $order->locale)],
                ],
            ]],
        ]);
        $url = $response->json('url');
        if (! $response->successful() || ! is_string($url) || ! str_starts_with($url, 'https://')) {
            Log::warning('Boutique : Stripe a refusé le paiement', ['order' => $order->number, 'status' => $response->status(), 'error' => $response->json('error.code')]);

            throw new GatewayException(__('Le paiement en ligne n’a pas pu démarrer. Réessayez ou choisissez un autre moyen de paiement.'));
        }
        $order->forceFill(['payment_reference' => (string) $response->json('id')])->save();

        return $url;
    }

    public function verify(Order $order, array $config): string
    {
        if (! $order->payment_reference) {
            return self::PENDING;
        }
        $response = Http::withToken((string) $config['secret_key'])->timeout(20)->get(self::API.'/checkout/sessions/'.rawurlencode($order->payment_reference));
        if (! $response->successful()) {
            return self::PENDING;
        }
        $expected = Gateways::minor((float) $order->total, $order->currency, self::ZERO, self::THREE);
        if ($response->json('payment_status') === 'paid'
            && strtoupper((string) $response->json('currency')) === $order->currency
            && (int) $response->json('amount_total') >= $expected) {
            return self::PAID;
        }

        return $response->json('status') === 'expired' ? self::FAILED : self::PENDING;
    }

    public function reference(Request $request): ?string
    {
        $id = $request->input('data.object.id');

        return is_string($id) && str_starts_with($id, 'cs_') ? $id : null;
    }
}
