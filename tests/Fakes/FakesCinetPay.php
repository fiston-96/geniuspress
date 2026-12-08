<?php

namespace Tests\Fakes;

use App\Platform\Payments\CinetPayClient;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;

/** CinetPay simulé (Http::fake) : connexion, guichet, transferts, états. Clés factices, aucun appel réel. */
trait FakesCinetPay
{
    /** États rendus par CinetPay, par référence ; « default » pour les autres. */
    protected array $cinetpayStates = ['default' => 'INITIATED'];

    /** Réponse de l'envoi d'un transfert : état, ou [code HTTP, corps], ou « lost » (connexion coupée). */
    protected string|array $cinetpayTransfer = 'SUCCESS';

    protected function cinetpay(string $country = 'CI', string $key = 'sk_test_cle_factice'): void
    {
        CinetPayClient::save($country, $key, 'mot-de-passe-factice');
        Http::preventStrayRequests();
        Http::fake(function ($request) {
            $host = parse_url($request->url(), PHP_URL_HOST);
            $path = parse_url($request->url(), PHP_URL_PATH);
            if (! str_starts_with((string) $host, 'api.cinetpay.')) {
                return $this->otherHost($request);
            }
            if ($path === '/v1/oauth/login') {
                return Http::response(['access_token' => 'jeton', 'expires_in' => 86400]);
            }
            if ($path === '/v1/balances') {
                return Http::response(['available_balance' => '250000.00', 'currency' => 'XOF']);
            }
            if ($path === '/v1/payment') {
                return Http::response(['code' => 200, 'status' => 'OK', 'merchant_transaction_id' => $request['merchant_transaction_id'], 'payment_url' => 'https://secure.cinetpay.net/checkout/'.$request['merchant_transaction_id']]);
            }
            if ($path === '/v1/transfer') {
                if ($this->cinetpayTransfer === 'lost') {
                    throw new \Illuminate\Http\Client\ConnectionException('timeout');
                }

                return is_array($this->cinetpayTransfer) ? Http::response($this->cinetpayTransfer[1], $this->cinetpayTransfer[0])
                    : Http::response(['code' => 100, 'status' => $this->cinetpayTransfer, 'merchant_transaction_id' => $request['merchant_transaction_id']]);
            }
            $reference = basename($path);

            return Http::response(['code' => 100, 'status' => $this->cinetpayStates[$reference] ?? $this->cinetpayStates['default'], 'merchant_transaction_id' => $reference]);
        });
    }

    /** Appels vers un autre hôte que CinetPay (boutique prévenue) : à redéfinir au besoin. */
    protected function otherHost($request)
    {
        return Http::response(['received' => true]);
    }

    protected function cinetpayCalls(string $path): Collection
    {
        return Http::recorded(fn ($r) => parse_url($r->url(), PHP_URL_PATH) === $path)->map(fn ($pair) => $pair[0])->values();
    }

    /** Notification de CinetPay : seule la référence compte. */
    protected function cinetpayNotifies(string $reference)
    {
        return $this->postJson(route('platform.api.webhook', 'cinetpay'), ['merchant_transaction_id' => $reference, 'status' => 'SUCCESS']);
    }
}
