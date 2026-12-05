@extends('layouts.admin')
@section('title', __('Mouvements de stock'))
@section('content')
    <h1 class="text-2xl font-semibold tracking-tight text-night">{{ __('Stock') }}</h1>
    <div class="mt-6">@include('admin.shop.partials.stock-tabs')</div>

    <form method="GET" class="flex flex-wrap items-center gap-2">
        @if ($product)
            <input type="hidden" name="produit" value="{{ $product->id }}">
            <a href="{{ route('admin.shop.stock.movements', request()->except('produit', 'page')) }}" class="inline-flex items-center gap-2 rounded-full bg-paper px-3 py-1.5 text-sm text-night" title="{{ __('Tous les produits') }}">{{ $product->name }}<x-icon name="x" class="h-3.5 w-3.5" /></a>
        @endif
        @if ($locations->count() > 1)
            <select name="magasin" aria-label="{{ __('Magasin') }}" class="rounded-lg border border-line px-3 py-2 text-sm" onchange="this.form.submit()">
                <option value="">{{ __('Tous les magasins') }}</option>
                @foreach ($locations as $location)<option value="{{ $location->id }}" @selected((int) request('magasin') === $location->id)>{{ $location->name }}</option>@endforeach
            </select>
        @endif
        <select name="type" aria-label="{{ __('Type') }}" class="rounded-lg border border-line px-3 py-2 text-sm" onchange="this.form.submit()">
            <option value="">{{ __('Tous les types') }}</option>
            @foreach (\App\Commerce\Models\StockMovement::typeLabels() as $key => $label)<option value="{{ $key }}" @selected(request('type') === $key)>{{ $label }}</option>@endforeach
        </select>
    </form>

    <section class="mt-4 rounded-2xl border border-line bg-white p-6">
        @include('admin.shop.stock.partials.movements', ['movements' => $movements])
    </section>
    <div class="mt-4">{{ $movements->links() }}</div>
@endsection
