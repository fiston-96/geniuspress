@extends('layouts.admin')
@section('title', $count->number)
@section('content')
    @php($draft = $count->status === \App\Commerce\Models\StockCount::DRAFT)
    @php($labels = ['draft' => __('En cours'), 'done' => __('Validé'), 'cancelled' => __('Annulé')])
    <a href="{{ route('admin.shop.counts.index') }}" class="text-sm text-slate-500 hover:text-night">← {{ __('Inventaires') }}</a>
    <div class="mt-2 flex flex-wrap items-center gap-3">
        <h1 class="text-2xl font-semibold tracking-tight text-night">{{ $count->number }}</h1>
        @include('admin.shop.partials.status', ['status' => $count->status, 'label' => $labels[$count->status] ?? $count->status])
    </div>
    <p class="mt-1 text-sm text-slate-600">{{ collect([$count->location?->name, $count->user?->name, ($count->done_at ?? $count->created_at)?->format('d/m/Y H:i')])->filter()->join(' · ') }}</p>
    @if ($draft)<p class="mt-2 max-w-3xl text-sm text-slate-500">{{ __('Saisissez les quantités comptées. Un produit laissé vide n’est pas modifié. À la validation, le stock prend les quantités comptées (le stock théorique est relu à ce moment-là).') }}</p>@endif
    <div class="mt-6">@include('admin.shop.partials.errors')</div>

    <form method="POST" action="{{ route('admin.shop.counts.update', $count) }}">
        @csrf @method('PUT')
        <div class="overflow-x-auto rounded-2xl border border-line bg-white">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-line text-xs uppercase tracking-wide text-slate-500">
                    <tr><th class="px-4 py-3">{{ __('Produit') }}</th><th class="px-4 py-3 text-right">{{ __('Théorique') }}</th><th class="w-40 px-4 py-3">{{ __('Compté') }}</th><th class="px-4 py-3 text-right">{{ __('Écart') }}</th></tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @forelse ($count->lines as $line)
                        @php($gap = $line->counted !== null ? (float) $line->counted - (float) $line->expected : null)
                        <tr>
                            <td class="px-4 py-2">{{ $line->product?->name }} <span class="text-xs text-slate-500">{{ $line->product?->sku }}</span></td>
                            <td class="px-4 py-2 text-right tabular-nums text-slate-600">{{ \App\Commerce\Money::quantity($line->expected) }} {{ $line->product?->unit?->symbol }}</td>
                            <td class="px-4 py-2">
                                @if ($draft)
                                    <input name="counted[{{ $line->id }}]" value="{{ $line->counted !== null ? (float) $line->counted : '' }}" type="number" step="any" min="0" aria-label="{{ __('Quantité comptée') }}" class="w-full rounded-lg border border-line px-2 py-1.5 text-sm">
                                @else
                                    <span class="tabular-nums">{{ $line->counted !== null ? \App\Commerce\Money::quantity($line->counted) : '—' }}</span>
                                @endif
                            </td>
                            <td class="px-4 py-2 text-right tabular-nums {{ $gap === null || abs($gap) < 0.0005 ? 'text-slate-400' : ($gap < 0 ? 'text-red-700' : 'text-emerald-700') }}">{{ $gap === null ? '—' : ($gap > 0 ? '+' : '').\App\Commerce\Money::quantity($gap) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="px-4 py-10 text-center text-slate-500">{{ __('Aucun produit à compter.') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($draft)
            <div class="mt-6 flex flex-wrap gap-3">
                <button class="rounded-lg border border-line bg-white px-5 py-2.5 text-sm font-medium text-night hover:bg-paper">{{ __('Enregistrer les quantités') }}</button>
                <button name="apply" value="1" onclick="return confirm(@js(__('Valider l’inventaire ? Le stock sera ajusté aux quantités comptées.')))" class="rounded-lg bg-brand-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-brand-700">{{ __('Valider l’inventaire') }}</button>
            </div>
        @endif
    </form>
@endsection
