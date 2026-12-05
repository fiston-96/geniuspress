@extends('layouts.admin')
@section('title', __('Ventes'))
@section('content')
    @include('admin.shop.partials.sales-tabs')
    @php($types = \App\Commerce\Models\Sale::typeLabels())
    @php($statuses = \App\Commerce\Models\Sale::statusLabels())
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight text-night">{{ __('Ventes') }}</h1>
            <p class="mt-1 text-sm text-slate-500">{{ __('Reste à encaisser') }} : <a href="{{ route('admin.shop.sales.index', ['filtre' => 'impayes']) }}" class="font-semibold text-night hover:underline">{{ \App\Commerce\Money::format($unpaidTotal) }}</a></p>
        </div>
        <div class="flex flex-wrap gap-2">
            @can('shop.pos')
                <a href="{{ route('admin.shop.pos') }}" class="inline-flex items-center gap-2 rounded-lg border border-line bg-white px-4 py-2 text-sm font-medium text-night hover:bg-paper"><x-icon name="shopping-cart" class="h-4 w-4" />{{ __('Caisse') }}</a>
            @endcan
            <a href="{{ route('admin.shop.sales.create', ['type' => 'quote']) }}" class="inline-flex items-center gap-2 rounded-lg border border-line bg-white px-4 py-2 text-sm font-medium text-night hover:bg-paper"><x-icon name="file-text" class="h-4 w-4" />{{ __('Nouveau devis') }}</a>
            <a href="{{ route('admin.shop.sales.create') }}" class="inline-flex items-center gap-2 rounded-lg bg-brand-600 px-4 py-2 text-sm font-semibold text-white hover:bg-brand-700"><x-icon name="file-plus" class="h-4 w-4" />{{ __('Nouvelle facture') }}</a>
        </div>
    </div>

    <form method="GET" class="mt-6 flex flex-wrap items-center gap-3">
        <div class="flex flex-wrap gap-1 rounded-lg border border-line bg-white p-1 text-sm">
            <a href="{{ route('admin.shop.sales.index', array_filter(['filtre' => $unpaid ? 'impayes' : null, 'q' => request('q')])) }}" @class(['rounded-md px-3 py-1.5', 'bg-night text-white' => ! $type, 'text-slate-600 hover:text-night' => $type])>{{ __('Tous') }}</a>
            @foreach ($types as $key => $label)
                <a href="{{ route('admin.shop.sales.index', array_filter(['type' => $key, 'filtre' => $unpaid ? 'impayes' : null, 'q' => request('q')])) }}" @class(['rounded-md px-3 py-1.5', 'bg-night text-white' => $type === $key, 'text-slate-600 hover:text-night' => $type !== $key])>{{ $label }} <span class="text-xs opacity-70">{{ $counts[$key] ?? 0 }}</span></a>
            @endforeach
        </div>
        @if ($type)<input type="hidden" name="type" value="{{ $type }}">@endif
        <div class="relative w-full sm:w-72">
            <x-icon name="search" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
            <input type="search" name="q" value="{{ request('q') }}" placeholder="{{ __('Numéro ou client') }}" aria-label="{{ __('Rechercher') }}" class="w-full rounded-lg border border-line py-2 pl-9 pr-3 text-sm">
        </div>
        <label class="flex items-center gap-2 text-sm text-slate-600"><input type="checkbox" name="filtre" value="impayes" @checked($unpaid) onchange="this.form.submit()">{{ __('Non soldées') }}</label>
    </form>

    <div class="mt-4 overflow-x-auto rounded-2xl border border-line bg-white">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-line text-xs uppercase tracking-wide text-slate-500">
                <tr>
                    <th class="px-4 py-3">{{ __('Numéro') }}</th><th class="px-4 py-3">{{ __('Date') }}</th><th class="px-4 py-3">{{ __('Client') }}</th>
                    <th class="px-4 py-3">{{ __('État') }}</th><th class="px-4 py-3 text-right">{{ __('Total') }}</th><th class="px-4 py-3 text-right">{{ __('Reste dû') }}</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-line">
                @forelse ($sales as $sale)
                    <tr class="hover:bg-paper/60">
                        <td class="px-4 py-3"><a href="{{ route('admin.shop.sales.show', $sale) }}" class="font-medium text-night hover:underline">{{ $sale->number ?? __('Brouillon') }}</a><span class="block text-xs text-slate-500">{{ $types[$sale->type] }} · {{ $sale->location?->name }}</span></td>
                        <td class="px-4 py-3 text-slate-600">{{ ($sale->issued_at ?? $sale->created_at)?->format('d/m/Y H:i') }}</td>
                        <td class="px-4 py-3">{{ $sale->customer?->name ?? $sale->customer_name ?? '—' }}</td>
                        <td class="px-4 py-3">
                            @if ($sale->isSale())@include('admin.shop.partials.payment-state', ['sale' => $sale])
                            @else @include('admin.shop.partials.status', ['status' => $sale->status === 'validated' ? 'done' : ($sale->status === 'converted' ? 'received' : $sale->status), 'label' => $statuses[$sale->status]])@endif
                        </td>
                        <td class="px-4 py-3 text-right tabular-nums">{{ $sale->type === 'credit_note' ? '−' : '' }}{{ \App\Commerce\Money::format($sale->total) }}</td>
                        <td class="px-4 py-3 text-right tabular-nums {{ $sale->due() > 0 ? 'font-medium text-night' : 'text-slate-400' }}">{{ $sale->isSale() ? \App\Commerce\Money::format($sale->due()) : '—' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-4 py-10 text-center text-slate-500">{{ __('Aucune vente pour l’instant.') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $sales->links() }}</div>
@endsection
