@extends('layouts.admin')
@section('title', __('Lots et péremption'))
@section('content')
    <h1 class="text-2xl font-semibold tracking-tight text-night">{{ __('Stock') }}</h1>
    <div class="mt-6">@include('admin.shop.partials.stock-tabs')</div>
    @include('admin.shop.partials.errors')

    <form method="GET" class="flex flex-wrap items-center gap-2">
        <div class="relative w-full sm:w-72">
            <x-icon name="search" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
            <input type="search" name="q" value="{{ request('q') }}" placeholder="{{ __('Produit ou numéro de lot') }}" aria-label="{{ __('Rechercher') }}" class="w-full rounded-lg border border-line py-2 pl-9 pr-3 text-sm">
        </div>
        <select name="filtre" aria-label="{{ __('Lots') }}" class="rounded-lg border border-line px-3 py-2 text-sm" onchange="this.form.submit()">
            <option value="bientot" @selected($filter === 'bientot')>{{ __('Périmés ou périmant sous :days jours', ['days' => $days]) }}</option>
            <option value="perimes" @selected($filter === 'perimes')>{{ __('Périmés') }}</option>
            <option value="tous" @selected($filter === 'tous')>{{ __('Tous les lots en stock') }}</option>
        </select>
        @if ($locations->count() > 1)
            <select name="magasin" aria-label="{{ __('Magasin') }}" class="rounded-lg border border-line px-3 py-2 text-sm" onchange="this.form.submit()">
                <option value="">{{ __('Tous les magasins') }}</option>
                @foreach ($locations as $location)<option value="{{ $location->id }}" @selected((int) request('magasin') === $location->id)>{{ $location->name }}</option>@endforeach
            </select>
        @endif
    </form>

    <div class="mt-4 overflow-x-auto rounded-2xl border border-line bg-white">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-line text-xs uppercase tracking-wide text-slate-500">
                <tr><th class="px-4 py-3">{{ __('Produit') }}</th><th class="px-4 py-3">{{ __('Lot') }}</th><th class="px-4 py-3">{{ __('Péremption') }}</th><th class="px-4 py-3">{{ __('Magasin') }}</th><th class="px-4 py-3 text-right">{{ __('Quantité') }}</th><th class="w-12"></th></tr>
            </thead>
            <tbody class="divide-y divide-line">
                @forelse ($lots as $lot)
                    <tr class="hover:bg-paper/60">
                        <td class="px-4 py-3"><a href="{{ route('admin.shop.products.edit', $lot->product) }}" class="font-medium text-night hover:underline">{{ $lot->product->name }}</a></td>
                        <td class="px-4 py-3 font-mono text-xs">{{ $lot->number ?? __('Sans numéro') }}</td>
                        <td class="px-4 py-3">
                            @if ($lot->expires_at)
                                <span @class(['font-medium text-red-700' => $lot->isExpired(), 'text-amber-700' => ! $lot->isExpired() && $lot->expires_at->lte(today()->addDays($days))])>{{ $lot->expires_at->format('d/m/Y') }}</span>
                                <span class="block text-xs text-slate-500">{{ $lot->isExpired() ? __('Périmé') : trans_choice('aujourd’hui|dans :count jour|dans :count jours', (int) today()->diffInDays($lot->expires_at)) }}</span>
                            @else
                                <span class="text-slate-400">—</span>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-slate-600">{{ $lot->location?->name }}</td>
                        <td class="px-4 py-3 text-right tabular-nums">{{ \App\Commerce\Money::quantity($lot->quantity) }} {{ $lot->product->unit?->symbol }}</td>
                        <td class="px-2 py-2 text-right">
                            <form method="POST" action="{{ route('admin.shop.lots.loss', $lot) }}" onsubmit="return confirm(@js(__('Sortir tout ce lot du stock en perte ?')))">
                                @csrf
                                <button class="grid h-8 w-8 place-items-center rounded-lg text-slate-500 hover:bg-red-50 hover:text-red-700" title="{{ __('Sortir en perte') }}" aria-label="{{ __('Sortir en perte') }}"><x-icon name="package-minus" class="h-4 w-4" /></button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-4 py-10 text-center text-slate-500">{{ $filter === 'tous' ? __('Aucun lot en stock.') : __('Aucun lot périmé ni proche de la péremption.') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $lots->links() }}</div>
@endsection
