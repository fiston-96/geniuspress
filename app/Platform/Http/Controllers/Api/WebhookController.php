<?php

namespace App\Platform\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Platform\Checkout;
use App\Platform\Merchants\MerchantPayments;
use App\Platform\Merchants\MerchantTransfers;
use App\Platform\Models\CinetPayTest;
use App\Platform\Models\MerchantPayment;
use App\Platform\Models\MerchantTransfer;
use App\Platform\Models\Payment;
use App\Platform\Payments\CinetPayGateway;
use App\Platform\Payments\CinetPayTests;
use App\Platform\Payments\PaymentManager;
use App\Platform\PlatformException;
use Illuminate\Http\Request;

/**
 * Notification d'un prestataire de paiement. La signature est vérifiée par la
 * passerelle, puis l'état est redemandé au prestataire : le contenu de la
 * notification ne suffit jamais à valider un paiement.
 */
class WebhookController extends Controller
{
    public function __invoke(Request $request, string $gateway, PaymentManager $payments, Checkout $checkout)
    {
        // CinetPay sert aussi aux boutiques des marchands et aux essais du sandbox (référence GPM, GPR ou GPT).
        if ($gateway === 'cinetpay' && ($reference = (new CinetPayGateway)->webhookReference($request)) && ! str_starts_with($reference, 'GPP-')) {
            return $this->cinetpay($reference);
        }
        try {
            $driver = $payments->gateway($gateway);
        } catch (PlatformException) {
            abort(404);
        }
        $reference = $driver->webhookReference($request);
        if ($reference === null) {
            return response()->json(['error' => 'invalid_signature'], 400);
        }
        $payment = Payment::query()->where('reference', $reference)->where('gateway', $driver->name())->first();
        if (! $payment) {
            return response()->json(['error' => 'unknown_payment'], 404);
        }
        try {
            $checkout->confirm($payment);
        } catch (PlatformException) {
            // Prestataire momentanément injoignable : il renverra sa notification, et la tâche planifiée revérifie.
            return response()->json(['status' => 'pending'], 503);
        }

        return response()->json(['status' => $payment->fresh()->status]);
    }

    private function cinetpay(string $reference)
    {
        try {
            $record = match (substr($reference, 0, 3)) {
                'GPM' => ($p = MerchantPayment::query()->where('reference', $reference)->first()) ? app(MerchantPayments::class)->confirm($p, notified: true) : null,
                'GPR' => ($t = MerchantTransfer::query()->where('gateway_reference', $reference)->first()) ? app(MerchantTransfers::class)->check($t) : null,
                default => ($t = CinetPayTest::query()->where('reference', $reference)->first()) ? app(CinetPayTests::class)->check($t, notified: true) : null,
            };
        } catch (PlatformException) {
            // CinetPay momentanément injoignable : l'état sera redemandé (tâche planifiée, retour de l'acheteur).
            return response()->json(['status' => 'pending'], 503);
        }

        return $record ? response()->json(['status' => $record->status]) : response()->json(['error' => 'unknown_payment'], 404);
    }
}
