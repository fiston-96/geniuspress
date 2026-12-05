@extends('layouts.admin')
@section('title', __('Avoir sur :number', ['number' => $sale->number]))
@section('content')
    <a href="{{ route('admin.shop.sales.show', $sale) }}" class="text-sm text-slate-500 hover:text-night">← {{ $sale->number }}</a>
    <h1 class="mt-2 text-2xl font-semibold tracking-tight text-night">{{ __('Avoir sur :number', ['number' => $sale->number]) }}</h1>
    <p class="mt-1 text-sm text-slate-500">{{ __('Indiquez les quantités reprises. L’avoir réduit ce que le client doit ; s’il a déjà payé, vous pouvez lui rendre la différence.') }}</p>
    <div class="mt-6">@include('admin.shop.partials.errors')</div>
    <form method="POST" action="{{ route('admin.shop.sales.credit.store', $sale) }}" class="space-y-6">
        @csrf
        <div class="overflow-x-auto rounded-2xl border border-line bg-white">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-line text-xs uppercase tracking-wide text-slate-500">
                    <tr><th class="px-4 py-3">{{ __('Désignation') }}</th><th class="px-4 py-3 text-right">{{ __('Vendu') }}</th><th class="px-4 py-3 text-right">{{ __('Déjà repris') }}</th><th class="px-4 py-3 text-right">{{ __('Prix unitaire') }}</th><th class="w-36 px-4 py-3">{{ __('À reprendre') }}</th></tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @foreach ($sale->lines as $line)
                        <tr>
                            <td class="px-4 py-3">{{ $line->label }}</td>
                            <td class="px-4 py-3 text-right tabular-nums">{{ \App\Commerce\Money::quantity($line->quantity) }}</td>
                            <td class="px-4 py-3 text-right tabular-nums text-slate-500">{{ \App\Commerce\Money::quantity($line->returned_quantity) }}</td>
                            <td class="px-4 py-3 text-right tabular-nums">{{ \App\Commerce\Money::format($line->unit_price) }}</td>
                            <td class="px-4 py-2">@if ($line->returnable() > 0)<input type="number" name="quantities[{{ $line->id }}]" value="{{ old('quantities.'.$line->id) }}" min="0" max="{{ $line->returnable() }}" step="any" placeholder="0" aria-label="{{ __('Quantité reprise') }}" class="w-full rounded-lg border border-line px-2 py-1.5 text-sm">@else<span class="text-xs text-slate-500">{{ __('tout repris') }}</span>@endif</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <section class="grid grid-cols-1 gap-4 rounded-2xl border border-line bg-white p-6 sm:grid-cols-2">
            <label class="flex items-start gap-2 text-sm"><input type="checkbox" name="restock" value="1" checked class="mt-0.5"><span><span class="font-medium text-night">{{ __('Remettre en stock') }}</span><br><span class="text-xs text-slate-500">{{ __('Décochez pour une marchandise abîmée ou perdue.') }}</span></span></label>
            <div class="text-sm">
                <label class="flex items-start gap-2"><input type="checkbox" name="refund" value="1" class="mt-0.5"><span><span class="font-medium text-night">{{ __('Rembourser le client') }}</span><br><span class="text-xs text-slate-500">{{ __('Seulement ce qu’il a payé en trop après l’avoir.') }}</span></span></label>
                <select name="refund_method" aria-label="{{ __('Mode de remboursement') }}" class="mt-2 w-full rounded-lg border border-line px-3 py-2 text-sm">
                    @foreach (\App\Commerce\Models\Payment::methodLabels() as $key => $label)<option value="{{ $key }}">{{ $label }}</option>@endforeach
                </select>
            </div>
            <label class="block text-sm font-medium text-night sm:col-span-2">{{ __('Motif') }}
                <input name="note" value="{{ old('note') }}" maxlength="255" class="mt-1 block w-full rounded-lg border border-line px-3 py-2 text-sm font-normal">
            </label>
        </section>
        <button class="rounded-lg bg-brand-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-brand-700">{{ __('Émettre l’avoir') }}</button>
    </form>
@endsection
