<?php

namespace App\Platform\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Platform\Http\Middleware\AuthenticateLicense;
use App\Platform\Merchants\MerchantPayments;
use App\Platform\Merchants\Merchants;
use App\Platform\Models\Customer;
use App\Platform\Models\MerchantPayment;
use App\Platform\Money;
use App\Platform\Payments\CinetPayClient;
use App\Platform\PlatformException;
use Illuminate\Http\Request;

/** API des boutiques : droit d'encaisser du marchand, ouverture d'un guichet CinetPay, état d'un paiement. */
class ShopPaymentController extends Controller
{
    public function merchant(Request $request)
    {
        $merchant = $this->customer($request)->merchant;
        $usable = $merchant && CinetPayClient::usable((string) $merchant->collect_country);

        return response()->json([
            'open' => Merchants::isOpen(),
            'status' => $merchant?->status ?? 'none',
            'ready' => (bool) ($merchant?->isApproved() && $usable),
            'currency' => $merchant?->currency(),
            'testing' => $usable && CinetPayClient::load((string) $merchant->collect_country)->testing(),
        ]);
    }

    public function store(Request $request, MerchantPayments $payments)
    {
        $data = $request->validate([
            'order_key' => ['required', 'string', 'regex:/^[0-9a-f]{64}$/D'],
            'order_number' => ['required', 'string', 'max:40'],
            'amount' => ['required', 'integer', 'min:1', 'max:1000000000'],
            'currency' => ['required', 'string', 'size:3'],
            'description' => ['required', 'string', 'max:200'],
            'name' => ['required', 'string', 'max:120'],
            'email' => ['nullable', 'email', 'max:190'],
            'locale' => ['required', 'string', 'max:10'],
            'return_url' => ['required', 'url:http,https', 'max:500'],
            'notify_url' => ['nullable', 'url:http,https', 'max:500'],
        ]);
        try {
            $payment = $payments->start($request->attributes->get('platform_license'), ['amount' => (int) $data['amount']] + $data);
        } catch (PlatformException $e) {
            return AuthenticateLicense::error('payment_refused', $e->getMessage(), 422);
        }

        return response()->json($this->payload($payment) + ['url' => $payment->status === 'pending' ? $payment->checkout_url : null]);
    }

    public function show(Request $request, string $reference, MerchantPayments $payments)
    {
        $merchant = $this->customer($request)->merchant;
        $payment = $merchant ? MerchantPayment::query()->where('merchant_id', $merchant->id)->where('reference', $reference)->first() : null;
        if (! $payment) {
            return AuthenticateLicense::error('unknown_payment', __('Paiement introuvable.'), 404);
        }
        try {
            $payment = $payments->confirm($payment, false);
        } catch (PlatformException) {
            // CinetPay injoignable : dernier état connu.
        }

        return response()->json($this->payload($payment));
    }

    private function payload(MerchantPayment $payment): array
    {
        return [
            'reference' => $payment->reference, 'status' => $payment->status,
            'amount' => intdiv($payment->amount, 10 ** Money::decimals($payment->currency)), 'currency' => $payment->currency,
        ];
    }

    private function customer(Request $request): Customer
    {
        return $request->attributes->get('platform_customer');
    }
}
