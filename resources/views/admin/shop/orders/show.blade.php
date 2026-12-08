@extends('layouts.admin')
@section('title', __('Commande :number', ['number' => $order->number]))
@section('content')
    @php
        use App\Commerce\Models\Order;
        use App\Commerce\Money;
        $payLabels = ['cod' => __('À la livraison ou au retrait'), 'manual' => __('Virement ou Mobile Money')]
            + collect(\App\Commerce\Online\Gateways::all())->map(fn ($g) => $g->name())->all();
        $money = fn ($v) => Money::format($v, $order->currency);
    @endphp
    <a href="{{ route('admin.shop.orders.index') }}" class="text-sm text-slate-500 hover:text-night">← {{ __('Commandes en ligne') }}</a>
    <div class="mt-2 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight text-night">{{ __('Commande :number', ['number' => $order->number]) }}</h1>
            <p class="mt-1 text-sm text-slate-500">{{ $order->created_at->format('d/m/Y H:i') }} · @include('admin.shop.partials.order-state', ['order' => $order])</p>
        </div>
        @if ($order->sale)
            <a href="{{ route('admin.shop.sales.show', $order->sale) }}" class="inline-flex items-center gap-2 rounded-lg border border-line bg-white px-4 py-2 text-sm font-medium text-night hover:bg-paper"><x-icon name="receipt" class="h-4 w-4" />{{ __('Facture :number', ['number' => $order->sale->number]) }}</a>
        @endif
    </div>
    @include('admin.shop.partials.errors')
    @if (session('error'))<p class="mt-4 rounded-lg bg-red-50 px-4 py-3 text-sm text-red-700" role="alert">{{ session('error') }}</p>@endif

    <div class="mt-6 grid gap-6 lg:grid-cols-[minmax(0,1.6fr)_minmax(0,1fr)]">
        <div class="space-y-6">
            <section class="overflow-x-auto rounded-2xl border border-line bg-white">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-line text-xs uppercase tracking-wide text-slate-500">
                        <tr><th class="px-4 py-3">{{ __('Produit') }}</th><th class="px-4 py-3 text-right">{{ __('Quantité') }}</th><th class="px-4 py-3 text-right">{{ __('Prix') }}</th><th class="px-4 py-3 text-right">{{ __('Total') }}</th></tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @foreach ($order->lines as $line)
                            <tr>
                                <td class="px-4 py-3">{{ $line->label }}@if ($line->product?->sku)<span class="block text-xs text-slate-500">{{ $line->product->sku }}</span>@endif</td>
                                <td class="px-4 py-3 text-right tabular-nums">{{ Money::quantity($line->quantity) }}</td>
                                <td class="px-4 py-3 text-right tabular-nums">{{ $money($line->unit_price) }}@if ((float) $line->discount > 0)<span class="block text-xs text-slate-500">−{{ $money($line->discount) }}</span>@endif</td>
                                <td class="px-4 py-3 text-right tabular-nums">{{ $money($line->total) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot class="border-t border-line">
                        @if ($order->coupon_code)
                            <tr><td colspan="3" class="px-4 py-2 text-right text-slate-500">{{ __('Code promo :code', ['code' => $order->coupon_code]) }}</td><td class="px-4 py-2 text-right tabular-nums">{{ (float) $order->discount_total > 0 ? '−'.$money($order->discount_total) : __('Livraison offerte') }}</td></tr>
                        @endif
                        @if ((float) $order->shipping_fee > 0)
                            <tr><td colspan="3" class="px-4 py-2 text-right text-slate-500">{{ __('Livraison') }}</td><td class="px-4 py-2 text-right tabular-nums">{{ $money($order->shipping_fee) }}</td></tr>
                        @endif
                        @if ((float) $order->tax_total > 0)
                            <tr><td colspan="3" class="px-4 py-2 text-right text-slate-500">{{ $order->prices_include_tax ? __('Dont taxes') : __('Taxes') }}</td><td class="px-4 py-2 text-right tabular-nums">{{ $money($order->tax_total) }}</td></tr>
                        @endif
                        <tr><td colspan="3" class="px-4 py-3 text-right font-semibold text-night">{{ __('Total') }}</td><td class="px-4 py-3 text-right font-semibold tabular-nums text-night">{{ $money($order->total) }}</td></tr>
                    </tfoot>
                </table>
            </section>

            @if ($order->isOpen())
                <section class="space-y-4 rounded-2xl border border-line bg-white p-6">
                    <h2 class="text-sm font-semibold text-night">{{ __('Traiter la commande') }}</h2>
                    @if (! $order->sale_id)
                        <form method="POST" action="{{ route('admin.shop.orders.confirm', $order) }}" class="space-y-3">
                            @csrf
                            @foreach ($serialLines as $line)
                                <label class="block text-sm font-medium text-night">{{ __('Numéros de série : :product (:count)', ['product' => $line->label, 'count' => Money::quantity($line->quantity)]) }}
                                    <textarea name="serials[{{ $line->id }}]" rows="2" required class="mt-1 block w-full rounded-lg border border-line px-3 py-2 font-mono text-sm font-normal" placeholder="{{ __('Un numéro par ligne') }}">{{ old('serials.'.$line->id) }}</textarea>
                                </label>
                            @endforeach
                            <p class="text-xs text-slate-500">{{ __('Confirmer émet la facture et sort la marchandise du stock de :place.', ['place' => $order->location?->name]) }}</p>
                            <button class="inline-flex items-center gap-2 rounded-lg bg-brand-600 px-4 py-2 text-sm font-semibold text-white hover:bg-brand-700"><x-icon name="check" class="h-4 w-4" />{{ __('Confirmer la commande') }}</button>
                        </form>
                    @endif
                    @if (! $order->isPaid())
                        <form method="POST" action="{{ route('admin.shop.orders.pay', $order) }}" class="flex flex-wrap items-end gap-2 border-t border-line pt-4">
                            @csrf
                            <label class="text-sm font-medium text-night">{{ __('Encaisser') }} · {{ $money($order->total) }}
                                <select name="method" class="mt-1 block rounded-lg border border-line px-3 py-2 text-sm font-normal">
                                    @foreach ($methods as $key => $label)<option value="{{ $key }}" @selected($defaultMethod === $key)>{{ $label }}</option>@endforeach
                                </select>
                            </label>
                            <label class="text-sm font-medium text-night">{{ __('Référence') }}
                                <input name="reference" maxlength="80" class="mt-1 block rounded-lg border border-line px-3 py-2 text-sm font-normal">
                            </label>
                            <button class="inline-flex items-center gap-2 rounded-lg border border-line bg-white px-4 py-2 text-sm font-medium text-night hover:bg-paper"><x-icon name="hand-coins" class="h-4 w-4" />{{ __('Paiement reçu') }}</button>
                        </form>
                    @endif
                    <div class="flex flex-wrap gap-2 border-t border-line pt-4">
                        @if (in_array($order->status, [Order::NEW, Order::CONFIRMED], true))
                            <form method="POST" action="{{ route('admin.shop.orders.status', $order) }}">@csrf<input type="hidden" name="status" value="ready">
                                <button class="inline-flex items-center gap-2 rounded-lg border border-line bg-white px-4 py-2 text-sm font-medium text-night hover:bg-paper"><x-icon name="truck" class="h-4 w-4" />{{ $order->delivery === 'pickup' ? __('Prête à retirer') : __('Expédiée') }}</button>
                            </form>
                        @endif
                        <form method="POST" action="{{ route('admin.shop.orders.status', $order) }}">@csrf<input type="hidden" name="status" value="completed">
                            <button class="inline-flex items-center gap-2 rounded-lg border border-line bg-white px-4 py-2 text-sm font-medium text-night hover:bg-paper"><x-icon name="circle-check" class="h-4 w-4" />{{ __('Terminée') }}</button>
                        </form>
                        @if (! $order->sale_id || auth()->user()->can('shop.refunds'))
                            <form method="POST" action="{{ route('admin.shop.orders.cancel', $order) }}" onsubmit="return confirm(@js($order->sale_id ? __('Annuler la commande ? Un avoir sera émis et la marchandise remise en stock.') : __('Annuler la commande ?')))">@csrf
                                <button class="inline-flex items-center gap-2 rounded-lg border border-red-200 bg-white px-4 py-2 text-sm font-medium text-red-700 hover:bg-red-50"><x-icon name="x" class="h-4 w-4" />{{ __('Annuler') }}</button>
                            </form>
                        @endif
                    </div>
                    @if ($order->isPaid() && ! $order->sale_id)
                        <p class="text-xs text-amber-800">{{ __('Paiement reçu en acompte : il sera imputé sur la facture à la confirmation.') }}</p>
                    @endif
                </section>
            @endif
        </div>

        <aside class="space-y-6">
            <section class="rounded-2xl border border-line bg-white p-6 text-sm">
                <h2 class="font-semibold text-night">{{ __('Client') }}</h2>
                <p class="mt-2">{{ $order->name }}</p>
                @if ($order->phone)<p><a href="tel:{{ $order->phone }}" class="text-brand-700 hover:underline">{{ $order->phone }}</a></p>@endif
                @if ($order->email)<p><a href="mailto:{{ $order->email }}" class="text-brand-700 hover:underline">{{ $order->email }}</a></p>@endif
                @if ($order->customer)<p class="mt-2"><a href="{{ route('admin.shop.customers.show', $order->customer) }}" class="text-xs text-slate-500 hover:text-night">{{ __('Fiche client') }} →</a></p>@endif
                @if ($order->note)<p class="mt-3 rounded-lg bg-paper px-3 py-2 text-slate-700">{{ $order->note }}</p>@endif
            </section>
            <section class="rounded-2xl border border-line bg-white p-6 text-sm">
                <h2 class="font-semibold text-night">{{ $order->delivery === 'pickup' ? __('Retrait en magasin') : __('Livraison') }}</h2>
                <p class="mt-2">{{ $order->delivery_method }}</p>
                @if ($order->address)<p class="text-slate-600">{{ $order->address }}@if ($order->city), {{ $order->city }}@endif</p>@endif
                <p class="mt-2 text-xs text-slate-500">{{ __('Stock : :place', ['place' => $order->location?->name]) }}</p>
            </section>
            <section class="rounded-2xl border border-line bg-white p-6 text-sm">
                <h2 class="font-semibold text-night">{{ __('Paiement') }}</h2>
                <p class="mt-2">{{ $payLabels[$order->payment_method] ?? $order->payment_method }}</p>
                @if ($order->paid_at)<p class="text-slate-600">{{ __('Payée le :date', ['date' => $order->paid_at->format('d/m/Y H:i')]) }}</p>@endif
                @if (($order->payment_data['currency'] ?? $order->currency) !== $order->currency)<p class="text-slate-600">{{ __('Montant : :amount.', ['amount' => \App\Commerce\Money::format($order->payment_data['amount'], $order->payment_data['currency'])]) }}</p>@endif
                @if (! empty($order->payment_data['phone']))<p class="text-slate-600">{{ $order->payment_data['operator'] }} · {{ $order->payment_data['phone'] }}</p>@endif
                @if ($order->payment_reference)<p class="mt-1 break-all text-xs text-slate-500">{{ $order->payment_reference }}</p>@endif
            </section>
        </aside>
    </div>
@endsection
