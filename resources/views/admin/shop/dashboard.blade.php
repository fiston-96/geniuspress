@extends('layouts.admin')
@section('title', __('Boutique'))
@section('content')
    <div class="flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-2xl font-semibold tracking-tight text-night">{{ \App\Models\Setting::read('shop_name') ?: __('Boutique') }}</h1>
        <div class="flex flex-wrap gap-2">
            @can('shop.pos')<a href="{{ route('admin.shop.pos') }}" class="inline-flex items-center gap-2 rounded-lg bg-night px-3 py-2 text-sm font-semibold text-white hover:bg-night/90"><x-icon name="shopping-cart" class="h-4 w-4" />{{ __('Caisse') }}</a>@endcan
            @can('shop.sales')<a href="{{ route('admin.shop.sales.create') }}" class="inline-flex items-center gap-2 rounded-lg border border-line bg-white px-3 py-2 text-sm font-medium text-night hover:bg-paper"><x-icon name="file-plus" class="h-4 w-4" />{{ __('Nouvelle facture') }}</a>@endcan
            @can('shop.catalog')<a href="{{ route('admin.shop.products.create') }}" class="inline-flex items-center gap-2 rounded-lg border border-line bg-white px-3 py-2 text-sm font-medium text-night hover:bg-paper"><x-icon name="package-plus" class="h-4 w-4" />{{ __('Nouveau produit') }}</a>@endcan
            @can('shop.purchases')<a href="{{ route('admin.shop.purchases.create') }}" class="inline-flex items-center gap-2 rounded-lg bg-brand-600 px-3 py-2 text-sm font-semibold text-white hover:bg-brand-700"><x-icon name="truck" class="h-4 w-4" />{{ __('Nouvel achat') }}</a>@endcan
        </div>
    </div>

    @if ($sales)
        <div class="mt-6 grid gap-4 sm:grid-cols-3">
            <div class="rounded-2xl border border-line bg-white p-5"><p class="text-xs font-medium uppercase tracking-wide text-slate-500">{{ __('Ventes du jour') }}</p><p class="mt-2 text-2xl font-semibold text-night">{{ \App\Commerce\Money::format($sales['today']) }}</p><p class="text-xs text-slate-500">{{ trans_choice(':count vente|:count ventes', $sales['count'], ['count' => $sales['count']]) }}</p></div>
            <a href="{{ auth()->user()->can('shop.sales') ? route('admin.shop.sales.index', ['filtre' => 'impayes']) : '#' }}" class="rounded-2xl border border-line bg-white p-5 hover:bg-paper/60"><p class="text-xs font-medium uppercase tracking-wide text-slate-500">{{ __('Reste à encaisser') }}</p><p class="mt-2 text-2xl font-semibold {{ $sales['unpaid'] > 0 ? 'text-red-700' : 'text-night' }}">{{ \App\Commerce\Money::format($sales['unpaid']) }}</p><p class="text-xs text-slate-500">{{ __('Factures et tickets non soldés') }}</p></a>
            <div class="rounded-2xl border border-line bg-white p-5"><p class="text-xs font-medium uppercase tracking-wide text-slate-500">{{ __('Caisses ouvertes') }}</p>
                @forelse ($sales['sessions'] as $open)
                    <a href="{{ route('admin.shop.registers.session', $open) }}" class="mt-1 block truncate text-sm text-night hover:underline">{{ $open->register?->name }} · {{ $open->user?->name }}</a>
                @empty
                    <p class="mt-2 text-sm text-slate-500">{{ __('Aucune caisse ouverte.') }}</p>
                @endforelse
            </div>
        </div>
    @endif

    @if ($expiring && ($expiring['expired'] || $expiring['soon']))
        <a href="{{ route('admin.shop.lots.index', ['filtre' => $expiring['expired'] ? 'perimes' : 'bientot']) }}" class="mt-6 flex items-center gap-3 rounded-2xl border border-amber-200 bg-amber-50 px-5 py-3 text-sm text-amber-900 hover:bg-amber-100">
            <x-icon name="calendar-x" class="h-5 w-5 shrink-0" />
            <span>
                @if ($expiring['expired']){{ trans_choice(':count lot périmé encore en stock.|:count lots périmés encore en stock.', $expiring['expired']) }}@endif
                @if ($expiring['soon']){{ trans_choice(':count lot périme dans les :days prochains jours.|:count lots périment dans les :days prochains jours.', $expiring['soon'], ['days' => \App\Commerce\Commerce::expiryDays()]) }}@endif
            </span>
        </a>
    @endif

    <div class="mt-6 grid gap-4 sm:grid-cols-3">
        @foreach ([[__('Produits actifs'), number_format($products, 0, ',', ' ')], [__('Valeur du stock (au coût)'), \App\Commerce\Money::format($stockValue)], [__('Magasins et dépôts'), $locations]] as [$label, $value])
            <div class="rounded-2xl border border-line bg-white p-5"><p class="text-xs font-medium uppercase tracking-wide text-slate-500">{{ $label }}</p><p class="mt-2 text-2xl font-semibold text-night">{{ $value }}</p></div>
        @endforeach
    </div>

    <div class="mt-6 grid gap-6 lg:grid-cols-2">
        <section class="rounded-2xl border border-line bg-white p-6">
            <h2 class="flex items-center gap-2 text-sm font-semibold text-night"><x-icon name="triangle-alert" class="h-4 w-4 text-amber-600" />{{ __('Stock bas') }}</h2>
            @forelse ($low as $p)
                <a href="{{ route('admin.shop.products.edit', $p) }}" class="mt-2 flex items-center justify-between rounded-lg px-2 py-1.5 text-sm hover:bg-paper">
                    <span>{{ $p->name }}</span>
                    <span class="tabular-nums {{ (float) $p->on_hand <= 0 ? 'text-red-700' : 'text-amber-700' }}">{{ \App\Commerce\Money::quantity($p->on_hand) }} / {{ \App\Commerce\Money::quantity($p->min_stock) }} {{ $p->unit?->symbol }}</span>
                </a>
            @empty
                <p class="mt-3 text-sm text-slate-500">{{ __('Aucun produit sous son seuil d’alerte.') }}</p>
            @endforelse
        </section>
        @can('shop.purchases')
            <section class="rounded-2xl border border-line bg-white p-6">
                <h2 class="flex items-center gap-2 text-sm font-semibold text-night"><x-icon name="truck" class="h-4 w-4 text-brand-600" />{{ __('Achats en attente de réception') }}</h2>
                @forelse ($pending as $purchase)
                    <a href="{{ route('admin.shop.purchases.show', $purchase) }}" class="mt-2 flex items-center justify-between rounded-lg px-2 py-1.5 text-sm hover:bg-paper">
                        <span>{{ $purchase->number }} · {{ $purchase->supplier?->name }}</span>
                        <span class="text-slate-500">{{ \App\Commerce\Models\Purchase::statusLabels()[$purchase->status] }}</span>
                    </a>
                @empty
                    <p class="mt-3 text-sm text-slate-500">{{ __('Aucun achat en attente.') }}</p>
                @endforelse
            </section>
        @endcan
    </div>

    @can('shop.stock')
        <section class="mt-6 rounded-2xl border border-line bg-white p-6">
            <div class="flex items-center justify-between"><h2 class="text-sm font-semibold text-night">{{ __('Derniers mouvements de stock') }}</h2><a href="{{ route('admin.shop.stock.movements') }}" class="text-sm text-brand-700 hover:underline">{{ __('Tout voir') }}</a></div>
            @include('admin.shop.stock.partials.movements', ['movements' => $movements])
        </section>
    @endcan
@endsection
