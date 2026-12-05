<?php

namespace App\Http\Controllers\Admin\Shop;

use App\Commerce\Models\Payment;
use App\Commerce\Payments;
use App\Commerce\SaleException;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

/** Règlements : annulation d'un règlement saisi par erreur (gérant ; journalisée). */
class PaymentController extends Controller
{
    public function cancel(Request $request, Payment $payment)
    {
        try {
            Payments::cancel($payment, $request->user());
        } catch (SaleException $e) {
            return back()->withErrors(['payment' => $e->getMessage()]);
        }

        return back()->with('status', __('Règlement annulé : le reste à payer est recalculé.'));
    }
}
