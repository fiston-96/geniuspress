<?php

namespace App\Platform\Payments;

use App\Models\Setting;
use App\Platform\Models\Payment;
use App\Platform\Money;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

/**
 * Commandes de la plateforme payées sur le guichet de CinetPay (page hébergée : le client y choisit
 * son opérateur). Proposé en plus du prestataire principal, dans les pays où GeniusPress a un compte
 * CinetPay ; les boutiques des marchands passent par App\Platform\Merchants\MerchantPayments.
 */
class CinetPayGateway implements PaymentGateway
{
    public function name(): string
    {
        return 'cinetpay';
    }

    public function methods(): array
    {
        return ['mobile_money'];
    }

    /** L'opérateur se choisit sur la page de CinetPay. */
    public function operators(): array
    {
        return [];
    }

    /** Proposé aux clients pour payer leurs commandes (console → Paiements). */
    public static function enabled(): bool
    {
        return (bool) Setting::read('platform_cinetpay_enabled') && CinetPayClient::countries() !== [];
    }

    public function start(Payment $payment, array $details): PaymentStart
    {
        $order = $payment->order()->with('customer')->first();
        $url = CinetPayClient::for((string) $payment->country)->checkout([
            'reference' => $payment->reference,
            'amount' => intdiv($payment->amount, 10 ** Money::decimals($payment->currency)),
            'description' => __('Commande :number', ['number' => $order->number]),
            'name' => $order->customer->name,
            'email' => $order->customer->email,
            'locale' => app()->getLocale(),
            'return_url' => $details['return_url'].'?paiement=retour',
            'notify_url' => route('platform.api.webhook', 'cinetpay'),
        ]);
        Cache::put(self::cacheKey($payment), $url, now()->addMinutes(CinetPayClient::REUSE));

        return new PaymentStart(redirectUrl: $url);
    }

    /** Guichet encore ouvert pour ce paiement, ou null. */
    public function openCheckout(Payment $payment): ?string
    {
        return Cache::get(self::cacheKey($payment));
    }

    public function verify(Payment $payment): string
    {
        return CinetPayClient::for((string) $payment->country)->status($payment->reference);
    }

    /**
     * Références envoyées à CinetPay : GPP (commande de la plateforme), GPM (vente d'un marchand),
     * GPR (reversement ou remboursement), GPT (essai du sandbox).
     * Notification non signée : on n'y lit que la référence, l'état est redemandé à CinetPay.
     */
    public function webhookReference(Request $request): ?string
    {
        $reference = $request->input('merchant_transaction_id');

        return is_string($reference) && preg_match('/^GP[PMTR]-[A-Z0-9]{16}$/D', $reference) ? $reference : null;
    }

    private static function cacheKey(Payment $payment): string
    {
        return 'cinetpay-checkout:'.$payment->reference;
    }
}
