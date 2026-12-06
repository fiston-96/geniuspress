<?php

namespace App\Commerce\Online\Gateways;

use App\Commerce\Models\Order;
use App\Commerce\Online\Gateway;
use App\Commerce\Online\GatewayException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Flutterwave Standard : page de paiement hébergée (cartes, Mobile Money, virement selon le pays).
 * Clé secrète du marchand (FLWSECK_TEST-… en mode test). Vérification par la référence tx_ref.
 */
class FlutterwaveGateway implements Gateway
{
    private const API = 'https://api.flutterwave.com/v3';

    public function key(): string { return 'flutterwave'; }

    public function name(): string { return 'Flutterwave'; }

    public function label(): string { return 'Carte ou Mobile Money'; }

    public function fields(): array
    {
        return ['secret_key' => [__('Clé secrète (FLWSECK-…)'), true]];
    }

    public function currencies(): ?array
    {
        return ['NGN', 'GHS', 'KES', 'UGX', 'TZS', 'RWF', 'ZAR', 'XOF', 'XAF', 'USD', 'EUR', 'GBP', 'CAD'];
    }

    public function start(Order $order, array $config, string $returnUrl, string $notifyUrl): string
    {
        // Une référence par tentative : Flutterwave refuse de réutiliser un tx_ref.
        $reference = $order->number.'-'.now()->format('His').random_int(10, 99);
        $response = Http::withToken((string) $config['secret_key'])->timeout(20)->post(self::API.'/payments', [
            'tx_ref' => $reference,
            'amount' => (float) $order->total,
            'currency' => $order->currency,
            'redirect_url' => $returnUrl,
            'customer' => array_filter(['email' => $order->email, 'phonenumber' => $order->phone, 'name' => $order->name]),
            'customizations' => ['title' => __('Commande :number', ['number' => $order->number], $order->locale)],
            'meta' => ['order' => $order->number],
        ]);
        $link = $response->json('data.link');
        if (! $response->successful() || $response->json('status') !== 'success' || ! is_string($link) || ! str_starts_with($link, 'https://')) {
            Log::warning('Boutique : Flutterwave a refusé le paiement', ['order' => $order->number, 'status' => $response->status()]);

            throw new GatewayException(__('Le paiement en ligne n’a pas pu démarrer. Réessayez ou choisissez un autre moyen de paiement.'));
        }
        $order->forceFill(['payment_reference' => $reference])->save();

        return $link;
    }

    public function verify(Order $order, array $config): string
    {
        if (! $order->payment_reference) {
            return self::PENDING;
        }
        $response = Http::withToken((string) $config['secret_key'])->timeout(20)
            ->get(self::API.'/transactions/verify_by_reference', ['tx_ref' => $order->payment_reference]);
        if (! $response->successful() || $response->json('status') !== 'success') {
            return self::PENDING;
        }
        $status = $response->json('data.status');
        if ($status === 'successful'
            && $response->json('data.currency') === $order->currency
            && (float) $response->json('data.amount') + 0.004 >= (float) $order->total) {
            return self::PAID;
        }

        return $status === 'failed' ? self::FAILED : self::PENDING;
    }

    public function reference(Request $request): ?string
    {
        $reference = $request->input('data.tx_ref') ?? $request->input('txRef') ?? $request->input('tx_ref');

        return is_string($reference) && $reference !== '' ? $reference : null;
    }
}
