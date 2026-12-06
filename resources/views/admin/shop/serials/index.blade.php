@extends('layouts.admin')
@section('title', __('Numéros de série'))
@section('content')
    <h1 class="text-2xl font-semibold tracking-tight text-night">{{ __('Stock') }}</h1>
    <div class="mt-6">@include('admin.shop.partials.stock-tabs')</div>

    <form method="GET" class="flex flex-wrap items-center gap-2">
        <div class="relative w-full sm:w-80">
            <x-icon name="search" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
            <input type="search" name="q" value="{{ request('q') }}" placeholder="{{ __('Numéro de série ou produit') }}" aria-label="{{ __('Rechercher') }}" autofocus class="w-full rounded-lg border border-line py-2 pl-9 pr-3 text-sm">
        </div>
        <select name="etat" aria-label="{{ __('État') }}" class="rounded-lg border border-line px-3 py-2 text-sm" onchange="this.form.submit()">
            <option value="">{{ __('Tous') }}</option>
            @foreach (\App\Commerce\Models\Serial::statusLabels() as $key => $label)<option value="{{ $key }}" @selected($status === $key)>{{ $label }}</option>@endforeach
        </select>
    </form>

    <div class="mt-4 overflow-x-auto rounded-2xl border border-line bg-white">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-line text-xs uppercase tracking-wide text-slate-500">
                <tr><th class="px-4 py-3">{{ __('Numéro de série') }}</th><th class="px-4 py-3">{{ __('Produit') }}</th><th class="px-4 py-3">{{ __('État') }}</th><th class="px-4 py-3">{{ __('Où') }}</th><th class="px-4 py-3">{{ __('Reçu de') }}</th></tr>
            </thead>
            <tbody class="divide-y divide-line">
                @forelse ($serials as $serial)
                    @php($sale = $serial->saleLine?->sale)
                    <tr class="hover:bg-paper/60">
                        <td class="px-4 py-3 font-mono text-xs text-night">{{ $serial->serial }}</td>
                        <td class="px-4 py-3">{{ $serial->product?->name }}</td>
                        <td class="px-4 py-3">{{ \App\Commerce\Models\Serial::statusLabels()[$serial->status] ?? $serial->status }}</td>
                        <td class="px-4 py-3 text-slate-600">
                            @if ($sale)
                                @can('shop.sales')<a href="{{ route('admin.shop.sales.show', $sale) }}" class="font-medium text-brand-700 hover:underline">{{ $sale->number }}</a>@else{{ $sale->number }}@endcan
                                <span class="block text-xs text-slate-500">{{ $sale->customer?->name ?? $sale->customer_name ?? __('Client de passage') }} · {{ $sale->issued_at?->format('d/m/Y') }}</span>
                            @else
                                {{ $serial->location?->name ?? '—' }}
                            @endif
                        </td>
                        <td class="px-4 py-3 text-slate-600">{{ $serial->purchase ? $serial->purchase->supplier?->name.' · '.$serial->purchase->number : '—' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-4 py-10 text-center text-slate-500">{{ request()->hasAny(['q', 'etat']) ? __('Aucun numéro ne correspond.') : __('Aucun numéro de série enregistré.') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $serials->links() }}</div>
@endsection
