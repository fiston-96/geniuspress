<?php

namespace App\Http\Controllers\Admin\Shop;

use App\Commerce\Commerce;
use App\Commerce\Models\Order;
use App\Commerce\Models\Payment;
use App\Commerce\Online\Orders;
use App\Commerce\SaleException;
use App\Commerce\StockException;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Commandes de la boutique en ligne : liste, fiche, confirmation, encaissement, suivi, annulation. */
class OrderController extends Controller
{
    public function index(Request $request)
    {
        $status = in_array($request->query('statut'), Order::STATUSES, true) ? $request->query('statut') : null;
        $location = Commerce::locationOf($request->user());
        $base = Order::query()->when($location, fn ($q) => $q->where('location_id', $location));
        $orders = (clone $base)->with('location')
            ->when($status, fn ($q) => $q->where('status', $status), fn ($q) => $q->whereIn('status', [Order::NEW, Order::CONFIRMED, Order::READY]))
            ->when($request->filled('q'), function ($q) use ($request) {
                $term = '%'.str_replace(['%', '_'], ['\%', '\_'], (string) $request->query('q')).'%';
                $q->where(fn ($w) => $w->where('number', 'like', $term)->orWhere('name', 'like', $term)->orWhere('phone', 'like', $term)->orWhere('email', 'like', $term));
            })
            ->latest('id')->paginate(30)->withQueryString();
        $counts = (clone $base)->selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status');

        return view('admin.shop.orders.index', compact('orders', 'status', 'counts'));
    }

    public function show(Request $request, Order $order)
    {
        $this->authorizeLocation($request, $order);
        $order->load(['lines.product', 'customer', 'sale', 'location']);

        return view('admin.shop.orders.show', [
            'order' => $order,
            'serialLines' => $order->sale_id ? [] : Orders::serialLines($order),
            'methods' => Payment::methodLabels(),
            'defaultMethod' => Orders::paymentMethodFor($order),
        ]);
    }

    public function confirm(Request $request, Order $order)
    {
        $this->authorizeLocation($request, $order);
        $data = $request->validate(['serials' => ['nullable', 'array'], 'serials.*' => ['nullable', 'string', 'max:20000']]);
        $serials = array_map(fn ($v) => preg_split('/[\r\n,;]+/', (string) $v), $data['serials'] ?? []);

        $wasNew = $order->status === Order::NEW;

        return $this->run(function () use ($order, $request, $serials, $wasNew) {
            $order = Orders::confirm($order, $request->user(), $serials);
            // Le client est prévenu que sa commande est confirmée (les étapes suivantes l'étaient déjà).
            if ($wasNew && $order->status === Order::CONFIRMED) {
                Orders::notifyStatus($order, Order::CONFIRMED);
            }

            return $order;
        }, $order, __('Commande confirmée : facture émise et stock sorti.'));
    }

    public function pay(Request $request, Order $order)
    {
        $this->authorizeLocation($request, $order);
        $data = $request->validate(['method' => ['required', Rule::in(Payment::METHODS)], 'reference' => ['nullable', 'string', 'max:80']]);

        // Espèces reçues par le marchand (paiement à la livraison…) : comptées dans sa caisse ouverte.
        $session = $data['method'] === Payment::CASH ? \App\Commerce\Registers::current($request->user()) : null;

        return $this->run(fn () => Orders::markPaid($order, $data['method'], $request->user(), $data['reference'] ?? null, $session), $order, __('Paiement enregistré.'));
    }

    public function status(Request $request, Order $order)
    {
        $this->authorizeLocation($request, $order);
        $data = $request->validate(['status' => ['required', Rule::in([Order::READY, Order::COMPLETED])]]);

        return $this->run(fn () => Orders::advance($order, $data['status'], $request->user()), $order, __('Commande mise à jour.'));
    }

    public function cancel(Request $request, Order $order)
    {
        $this->authorizeLocation($request, $order);
        abort_unless(! $order->sale_id || $request->user()->can('shop.refunds'), 403);
        $data = $request->validate(['note' => ['nullable', 'string', 'max:255']]);

        return $this->run(fn () => Orders::cancel($order, $request->user(), $data['note'] ?? null), $order, __('Commande annulée.'));
    }

    private function run(callable $action, Order $order, string $success)
    {
        try {
            $action();
        } catch (SaleException|StockException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('admin.shop.orders.show', $order)->with('status', $success);
    }

    /** Un utilisateur rattaché à un magasin ne voit que les commandes de ce magasin. */
    private function authorizeLocation(Request $request, Order $order): void
    {
        $location = Commerce::locationOf($request->user());
        abort_if($location && $order->location_id !== $location, 404);
    }
}
