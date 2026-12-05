@extends('layouts.admin')
@section('title', __('Boutique'))
@section('content')
    <div class="flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-2xl font-semibold tracking-tight text-night">{{ \App\Models\Setting::read('shop_name') ?: __('Boutique') }}</h1>
        <div class="flex flex-wrap gap-2">
            @can('shop.catalog')<a href="{{ route('admin.shop.products.create') }}" class="inline-flex items-center gap-2 rounded-lg border border-line bg-white px-3 py-2 text-sm font-medium text-night hover:bg-paper"><x-icon name="package-plus" class="h-4 w-4" />{{ __('Nouveau produit') }}</a>@endcan
            @can('shop.purchases')<a href="{{ route('admin.shop.purchases.create') }}" class="inline-flex items-center gap-2 rounded-lg bg-brand-600 px-3 py-2 text-sm font-semibold text-white hover:bg-brand-700"><x-icon name="truck" class="h-4 w-4" />{{ __('Nouvel achat') }}</a>@endcan
        </div>
    </div>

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
