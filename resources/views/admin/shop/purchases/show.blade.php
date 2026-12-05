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
@endsection
