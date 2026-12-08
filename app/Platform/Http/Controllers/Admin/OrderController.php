<?php

namespace App\Platform\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Platform\Checkout;
use App\Platform\Invoices\Invoices;
use App\Platform\Models\Domain;
use App\Platform\Models\Order;
use App\Platform\Models\Payment;
use App\Platform\Money;
use App\Platform\Notifications\OrderDelivered;
use App\Platform\OrderFulfiller;
use App\Platform\PlatformException;
use App\Platform\PlatformNotifier;
use App\Platform\Refunds;
use Illuminate\Http\Request;

/** Commandes, paiements et domaines vendus. */
class OrderController extends Controller
{
    public const STATUSES = ['pending', 'paid', 'refunded', 'canceled'];

    public function index(Request $request)
    {
        $status = $request->query('status');

        return view('platform.admin.orders.index', [
            'status' => $status,
            'orders' => Order::query()->with(['customer', 'items'])
                ->when(in_array($status, self::STATUSES, true), fn ($q) => $q->where('status', $status))
                ->when($status === 'review', fn ($q) => $q->needingAttention())
                ->latest('id')->paginate(30)->withQueryString(),
        ]);
    }

    public function show(Order $order, Refunds $refunds)
    {
        return view('platform.admin.orders.show', [
            'order' => $order->load(['customer', 'items', 'payments', 'refunds.operator']),
            'refundable' => $refunds->refundable($order),
            'settledBy' => $order->settledBy(),
        ]);
    }

    /** Redemande l'état d'un paiement au prestataire. */
    public function verify(Order $order, Payment $payment, Checkout $checkout)
    {
        abort_unless($payment->order_id === $order->id, 404);

        return $this->attempt(fn () => match ($checkout->confirm($payment)->status) {
            'succeeded' => __('Le prestataire confirme ce paiement.'),
            'pending' => __('Le prestataire attend encore la validation du client.'),
            default => __('Le prestataire ne confirme pas ce paiement.'),
        });
    }

    public function cancel(Request $request, Order $order, Refunds $refunds)
    {
        $data = $request->validate(['reason' => ['required', 'string', 'max:255']], [], ['reason' => __('motif')]);

        return $this->attempt(function () use ($refunds, $order, $data) {
            $refunds->cancel($order, $data['reason']);

            return __('Commande annulée.');
        });
    }

    /** Règlement reçu hors du site. */
    public function markPaid(Request $request, Order $order, Refunds $refunds)
    {
        $data = $request->validate(['reference' => ['required', 'string', 'max:100']], [], ['reference' => __('référence')]);

        return $this->attempt(function () use ($refunds, $order, $data) {
            $refunds->payManually($order, $data['reference']);

            return __('Commande marquée comme payée.');
        });
    }

    /** Paiement à examiner, accepté pour régler la commande. */
    public function accept(Order $order, Payment $payment, Refunds $refunds)
    {
        abort_unless($payment->order_id === $order->id, 404);

        return $this->attempt(function () use ($refunds, $payment) {
            $refunds->accept($payment);

            return __('Paiement accepté : la commande est payée.');
        });
    }

    /** Argent reçu en trop, rendu au client. */
    public function refundExtra(Request $request, Order $order, Payment $payment, Refunds $refunds)
    {
        abort_unless($payment->order_id === $order->id, 404);
        $data = $request->validate([
            'reference' => ['required', 'string', 'max:120'],
            'amount' => ['nullable', 'numeric', 'gt:0', 'max:1000000000'],
        ], [], ['reference' => __('référence'), 'amount' => __('montant')]);

        return $this->attempt(function () use ($refunds, $payment, $data, $request) {
            $amount = isset($data['amount']) ? (int) round($data['amount'] * 10 ** Money::decimals($payment->currency)) : null;
            $refunds->refundExtra($payment, $data['reference'], $request->user('operator'), $amount);

            return __('Remboursement enregistré. Le client est prévenu.');
        });
    }

    public function refund(Request $request, Order $order, Refunds $refunds)
    {
        $data = $request->validate([
            'amount' => ['required', 'numeric', 'gt:0', 'max:1000000000'],
            'reference' => ['nullable', 'string', 'max:120'],
            'reason' => ['required', 'string', 'max:255'],
            'stop' => ['nullable', 'boolean'],
        ], [], ['amount' => __('montant'), 'reference' => __('référence'), 'reason' => __('motif')]);

        return $this->attempt(function () use ($refunds, $order, $data, $request) {
            $amount = (int) round($data['amount'] * 10 ** Money::decimals($order->currency));
            $refunds->refund($order, $amount, trim((string) ($data['reference'] ?? '')), $data['reason'], $request->user('operator'), $request->boolean('stop'));

            return __('Remboursement enregistré. Le client est prévenu.');
        });
    }

    /** Avoir d'un remboursement, tel que le client le reçoit. */
    public function creditNote(Order $order, int $refund)
    {
        $refund = $order->refunds()->whereNotNull('number')->findOrFail($refund);

        return \App\Platform\Http\Controllers\Customer\OrderController::pdf(Invoices::creditNoteDocument($refund));
    }

    /** @param  callable(): string  $action  renvoie le message de réussite */
    private function attempt(callable $action)
    {
        try {
            return back()->with('status', $action());
        } catch (PlatformException $e) {
            return back()->withErrors(['order' => $e->getMessage()]);
        }
    }

    /** Facture (ou reçu) telle que le client la reçoit. */
    public function invoice(Order $order)
    {
        abort_unless($order->wasPaid(), 404);

        return \App\Platform\Http\Controllers\Customer\OrderController::pdf(Invoices::document($order));
    }

    /** Relance la livraison des lignes en échec d'une commande payée. */
    public function deliver(Order $order, OrderFulfiller $fulfiller)
    {
        $waiting = $order->items()->whereNull('fulfilled_at')->exists();
        $fulfiller->deliver($order, retry: true);
        if ($waiting && $order->deliveryState() === 'delivered') {
            PlatformNotifier::send($order->customer, new OrderDelivered($order));
        }
        $failed = $order->items()->whereNull('fulfilled_at')->count();

        return back()->with('status', $failed ? __('Livraison relancée : :count ligne(s) toujours en échec.', ['count' => $failed]) : __('Commande livrée.'));
    }

    public function domains()
    {
        return view('platform.admin.domains', [
            'domains' => Domain::query()->with('customer')->orderBy('expires_at')->paginate(50),
        ]);
    }
}
