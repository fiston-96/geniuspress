@extends('layouts.admin')
@section('title', $purchase->number)
@section('content')
    @php($labels = \App\Commerce\Models\Purchase::statusLabels())
    <a href="{{ route('admin.shop.purchases.index') }}" class="text-sm text-slate-500 hover:text-night">← {{ __('Achats') }}</a>
    <div class="mt-2 flex flex-wrap items-center justify-between gap-3">
        <div class="flex flex-wrap items-center gap-3">
            <h1 class="text-2xl font-semibold tracking-tight text-night">{{ $purchase->number }}</h1>
            @include('admin.shop.partials.status', ['status' => $purchase->status, 'label' => $labels[$purchase->status] ?? $purchase->status])
        </div>
        <div class="flex flex-wrap gap-2">
            @if ($purchase->isEditable())
                <a href="{{ route('admin.shop.purchases.edit', $purchase) }}" class="grid h-10 w-10 place-items-center rounded-lg border border-line bg-white text-slate-600 hover:bg-paper hover:text-night" title="{{ __('Modifier') }}" aria-label="{{ __('Modifier') }}"><x-icon name="pencil" class="h-4 w-4" /></a>
            @endif
            <button type="button" onclick="window.print()" class="grid h-10 w-10 place-items-center rounded-lg border border-line bg-white text-slate-600 hover:bg-paper hover:text-night" title="{{ __('Imprimer') }}" aria-label="{{ __('Imprimer') }}"><x-icon name="printer" class="h-4 w-4" /></button>
            @if ($purchase->status === \App\Commerce\Models\Purchase::DRAFT)
                <form method="POST" action="{{ route('admin.shop.purchases.order', $purchase) }}">@csrf<button class="rounded-lg bg-night px-4 py-2 text-sm font-semibold text-white hover:bg-night/90">{{ __('Marquer comme commandé') }}</button></form>
            @endif
            @if ($purchase->isEditable())
                <form method="POST" action="{{ route('admin.shop.purchases.cancel', $purchase) }}" onsubmit="return confirm(@js(__('Annuler cet achat ?')))">@csrf<button class="rounded-lg border border-line bg-white px-4 py-2 text-sm font-medium text-red-700 hover:bg-red-50">{{ __('Annuler l’achat') }}</button></form>
            @endif
        </div>
    </div>
    <div class="mt-6">@include('admin.shop.partials.errors')</div>

    <dl class="grid gap-4 rounded-2xl border border-line bg-white p-6 text-sm sm:grid-cols-2 lg:grid-cols-4">
        <div><dt class="text-xs uppercase tracking-wide text-slate-500">{{ __('Fournisseur') }}</dt><dd class="mt-1 font-medium text-night">@can('shop.suppliers')<a href="{{ route('admin.shop.suppliers.edit', $purchase->supplier_id) }}" class="hover:underline">{{ $purchase->supplier?->name }}</a>@else{{ $purchase->supplier?->name }}@endcan</dd></div>
        <div><dt class="text-xs uppercase tracking-wide text-slate-500">{{ __('Réception à') }}</dt><dd class="mt-1">{{ $purchase->location?->name }}</dd></div>
        <div><dt class="text-xs uppercase tracking-wide text-slate-500">{{ __('Commande') }}</dt><dd class="mt-1">{{ $purchase->ordered_at?->format('d/m/Y') ?? '—' }}@if ($purchase->expected_at) · {{ __('prévue le :date', ['date' => $purchase->expected_at->format('d/m/Y')]) }}@endif</dd></div>
        <div><dt class="text-xs uppercase tracking-wide text-slate-500">{{ __('Référence du fournisseur') }}</dt><dd class="mt-1">{{ $purchase->supplier_reference ?: '—' }}</dd></div>
        @if ($purchase->note)<div class="sm:col-span-2 lg:col-span-4"><dt class="text-xs uppercase tracking-wide text-slate-500">{{ __('Note') }}</dt><dd class="mt-1 text-slate-700">{{ $purchase->note }}</dd></div>@endif
    </dl>

    @php($receiving = $purchase->canReceive())
    <form method="POST" action="{{ route('admin.shop.purchases.receive', $purchase) }}" class="mt-6">
        @csrf
        <div class="overflow-x-auto rounded-2xl border border-line bg-white">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-line text-xs uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="px-4 py-3">{{ __('Produit') }}</th>
                        <th class="px-4 py-3 text-right">{{ __('Commandé') }}</th>
                        <th class="px-4 py-3 text-right">{{ __('Reçu') }}</th>
                        @if ($receiving)<th class="w-36 px-4 py-3">{{ __('À recevoir') }}</th>@endif
                        <th class="px-4 py-3 text-right">{{ __('Coût unitaire HT') }}</th>
                        <th class="px-4 py-3 text-right">{{ __('Taxe') }}</th>
                        <th class="px-4 py-3 text-right">{{ __('Total HT') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @foreach ($purchase->lines as $line)
                        <tr>
                            <td class="px-4 py-3">{{ $line->label }}@if ((float) $line->factor !== 1.0)<span class="block text-xs text-slate-500">× {{ \App\Commerce\Money::quantity($line->factor) }} {{ $line->product?->unit?->symbol }}</span>@endif</td>
                            <td class="px-4 py-3 text-right tabular-nums">{{ \App\Commerce\Money::quantity($line->quantity) }}</td>
                            <td class="px-4 py-3 text-right tabular-nums {{ $line->remaining() <= 0 ? 'text-emerald-700' : '' }}">{{ \App\Commerce\Money::quantity($line->received_quantity) }}</td>
                            @if ($receiving)
                                <td class="px-4 py-2">@if ($line->remaining() > 0)<input name="received[{{ $line->id }}]" type="number" step="any" min="0" max="{{ $line->remaining() }}" placeholder="{{ (float) $line->remaining() }}" aria-label="{{ __('Quantité reçue') }}" class="w-full rounded-lg border border-line px-2 py-1.5 text-sm">@endif</td>
                            @endif
                            <td class="px-4 py-3 text-right tabular-nums">{{ \App\Commerce\Money::format($line->unit_cost) }}</td>
                            <td class="px-4 py-3 text-right tabular-nums text-slate-600">{{ rtrim(rtrim(number_format((float) $line->tax_rate, 2, ',', ''), '0'), ',') }} %</td>
                            <td class="px-4 py-3 text-right tabular-nums">{{ \App\Commerce\Money::format($line->total) }}</td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot class="border-t border-line text-sm">
                    @php($span = $receiving ? 6 : 5)
                    <tr><td colspan="{{ $span }}" class="px-4 pt-3 text-right text-slate-500">{{ __('Sous-total HT') }}</td><td class="px-4 pt-3 text-right tabular-nums">{{ \App\Commerce\Money::format($purchase->subtotal) }}</td></tr>
                    <tr><td colspan="{{ $span }}" class="px-4 text-right text-slate-500">{{ __('Taxes') }}</td><td class="px-4 text-right tabular-nums">{{ \App\Commerce\Money::format($purchase->tax_total) }}</td></tr>
                    <tr><td colspan="{{ $span }}" class="px-4 pb-3 text-right font-semibold text-night">{{ __('Total TTC') }}</td><td class="px-4 pb-3 text-right font-semibold tabular-nums text-night">{{ \App\Commerce\Money::format($purchase->total) }}</td></tr>
                </tfoot>
            </table>
        </div>
        @if ($receiving)
            <div class="mt-4 flex flex-wrap items-center gap-3">
                <button name="all" value="1" class="inline-flex items-center gap-2 rounded-lg bg-brand-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-brand-700"><x-icon name="circle-check" class="h-4 w-4" />{{ __('Tout recevoir') }}</button>
                <button class="rounded-lg border border-line bg-white px-5 py-2.5 text-sm font-medium text-night hover:bg-paper">{{ __('Recevoir les quantités saisies') }}</button>
                <p class="text-xs text-slate-500">{{ __('La réception ajoute le stock au magasin et met à jour le coût moyen des produits.') }}</p>
            </div>
        @endif
    </form>
    @if ($purchase->received_at)
        <p class="mt-4 text-xs text-slate-500">{{ __('Dernière réception le :date.', ['date' => $purchase->received_at->format('d/m/Y H:i')]) }}</p>
    @endif

    {{-- Paiements au fournisseur (acompte possible dès la commande). --}}
    @php($methods = \App\Commerce\Models\Payment::methodLabels())
    @php($due = round((float) $purchase->total - (float) $purchase->paid_total, 2))
    <section class="mt-8 grid grid-cols-1 gap-6 lg:grid-cols-2">
        <div class="rounded-2xl border border-line bg-white p-6 text-sm">
            <h2 class="text-sm font-semibold text-night">{{ __('Paiements au fournisseur') }}</h2>
            <dl class="mt-3 space-y-1.5">
                <div class="flex justify-between"><dt class="text-slate-500">{{ __('Total') }}</dt><dd class="tabular-nums">{{ \App\Commerce\Money::format($purchase->total) }}</dd></div>
                <div class="flex justify-between"><dt class="text-slate-500">{{ __('Payé') }}</dt><dd class="tabular-nums">{{ \App\Commerce\Money::format($purchase->paid_total) }}</dd></div>
                <div class="flex justify-between border-t border-line pt-1.5 font-semibold text-night"><dt>{{ __('Reste dû') }}</dt><dd class="tabular-nums">{{ \App\Commerce\Money::format(max(0, $due)) }}</dd></div>
            </dl>
            @foreach ($payments as $payment)
                <div @class(['mt-3 flex items-start justify-between gap-3', 'opacity-50 line-through' => $payment->isCancelled()])>
                    <span class="min-w-0"><span class="text-night">{{ $methods[$payment->method] ?? $payment->method }}</span><span class="block truncate text-xs text-slate-500">{{ $payment->paid_at?->format('d/m/Y') }} · {{ $payment->user?->name }}@if ($payment->reference) · {{ $payment->reference }}@endif</span></span>
                    <span class="flex shrink-0 items-center gap-1"><span class="tabular-nums">{{ \App\Commerce\Money::format($payment->amount) }}</span>
                        @if (! $payment->isCancelled() && auth()->user()->can('shop.manage'))
                            <form method="POST" action="{{ route('admin.shop.payments.cancel', $payment) }}" onsubmit="return confirm(@js(__('Annuler ce règlement ? Le reste à payer sera recalculé.')))">@csrf
                                <button class="grid h-7 w-7 place-items-center rounded-md text-slate-400 hover:bg-red-50 hover:text-red-700" title="{{ __('Annuler ce règlement') }}" aria-label="{{ __('Annuler ce règlement') }}"><x-icon name="x" class="h-3.5 w-3.5" /></button>
                            </form>
                        @endif
                    </span>
                </div>
            @endforeach
        </div>
        @if ($purchase->status !== \App\Commerce\Models\Purchase::CANCELLED && $due > 0)
            <form method="POST" action="{{ route('admin.shop.purchases.pay', $purchase) }}" class="space-y-3 rounded-2xl border border-line bg-white p-6">
                @csrf
                <h2 class="flex items-center gap-2 text-sm font-semibold text-night"><x-icon name="banknote" class="h-4 w-4" />{{ __('Payer le fournisseur') }}</h2>
                <div class="grid grid-cols-1 gap-2 sm:grid-cols-2">
                    <input type="number" name="amount" value="{{ old('amount', $due) }}" min="0.01" max="{{ $due }}" step="0.01" required aria-label="{{ __('Montant') }}" class="min-w-0 rounded-lg border border-line px-3 py-2 text-sm">
                    <select name="method" aria-label="{{ __('Mode de règlement') }}" class="min-w-0 rounded-lg border border-line px-3 py-2 text-sm">
                        @foreach ($methods as $key => $label)<option value="{{ $key }}">{{ $label }}</option>@endforeach
                    </select>
                    <input name="reference" maxlength="80" placeholder="{{ __('Référence') }}" aria-label="{{ __('Référence') }}" class="min-w-0 rounded-lg border border-line px-3 py-2 text-sm sm:col-span-2">
                </div>
                <button class="rounded-lg bg-brand-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-brand-700">{{ __('Enregistrer le paiement') }}</button>
            </form>
        @endif
    </section>
@endsection
