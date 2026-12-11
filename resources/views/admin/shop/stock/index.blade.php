@extends('layouts.admin')
@section('title', __('Stock'))
@section('content')
    <h1 class="text-2xl font-semibold tracking-tight text-night">{{ __('Stock') }}</h1>
    <div class="mt-6">@include('admin.shop.partials.stock-tabs')</div>
    @include('admin.shop.partials.errors')

    <form method="GET" class="flex flex-wrap items-center gap-2">
        <div class="relative w-full sm:w-80">
            <x-icon name="search" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
            <input type="search" name="q" value="{{ request('q') }}" placeholder="{{ __('Nom, référence ou code-barres') }}" aria-label="{{ __('Rechercher') }}" class="w-full rounded-lg border border-line py-2 pl-9 pr-3 text-sm">
        </div>
        <label class="flex items-center gap-2 text-sm text-slate-600"><input type="checkbox" name="etat" value="alerte" @checked(request('etat') === 'alerte') onchange="this.form.submit()">{{ __('Sous le seuil d’alerte') }}</label>
    </form>

    <div class="mt-4 overflow-x-auto rounded-2xl border border-line bg-white">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-line text-xs uppercase tracking-wide text-slate-500">
                <tr>
                    <th class="px-4 py-3">{{ __('Produit') }}</th>
                    @foreach ($locations as $location)<th class="px-4 py-3 text-right">{{ $location->name }}</th>@endforeach
                    @if ($locations->count() > 1)<th class="px-4 py-3 text-right">{{ __('Total') }}</th>@endif
                    <th class="px-4 py-3 text-right">{{ __('Valeur') }}</th>
                    <th class="w-12 px-2 py-3"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-line">
                @forelse ($products as $product)
                    @php($byLocation = $product->stocks->pluck('quantity', 'location_id'))
                    @php($total = $locations->sum(fn ($l) => (float) ($byLocation[$l->id] ?? 0)))
                    <tr class="align-top">
                        <td class="px-4 py-3">
                            <a href="{{ route('admin.shop.products.edit', $product) }}" class="font-medium text-night hover:underline">{{ $product->name }}</a>@if ($product->isLow($total))<span class="ml-2 rounded-full bg-amber-50 px-2 py-0.5 text-xs font-medium text-amber-800">{{ __('Stock bas') }}</span>@endif
                            <span class="block text-xs text-slate-500">{{ $product->sku ?: '—' }}@if ($product->min_stock !== null) · {{ __('seuil') }} {{ \App\Commerce\Money::quantity($product->min_stock) }}@endif</span>
                        </td>
                        @foreach ($locations as $location)
                            @php($q = (float) ($byLocation[$location->id] ?? 0))
                            <td class="px-4 py-3 text-right tabular-nums {{ $q < 0 ? 'text-red-700' : '' }}">{{ \App\Commerce\Money::quantity($q) }}</td>
                        @endforeach
                        @if ($locations->count() > 1)<td class="px-4 py-3 text-right font-medium tabular-nums">{{ \App\Commerce\Money::quantity($total) }}</td>@endif
                        <td class="px-4 py-3 text-right tabular-nums text-slate-600">{{ \App\Commerce\Money::format($total * (float) $product->cost_price) }}</td>
                        <td class="px-2 py-2">
                            <details class="relative" data-stock-adjust>
                                <summary class="grid h-9 w-9 cursor-pointer list-none place-items-center rounded-lg text-slate-500 hover:bg-paper hover:text-night" title="{{ __('Ajuster le stock') }}" aria-label="{{ __('Ajuster le stock') }}"><x-icon name="pencil" class="h-4 w-4" /></summary>
                                <div class="absolute right-0 z-20 mt-1 w-72 rounded-xl border border-line bg-white p-3 shadow-lg" data-stock-panel>
                                    <p class="mb-2 text-xs font-semibold text-night">{{ $product->name }} ({{ $product->unit?->symbol }})</p>
                                    @include('admin.shop.stock.partials.adjust', ['product' => $product, 'locations' => $locations])
                                </div>
                            </details>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="{{ $locations->count() + 4 }}" class="px-4 py-10 text-center text-slate-500">{{ __('Aucun produit suivi en stock.') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $products->links() }}</div>
    <script>
    // Le tableau défile horizontalement (petits écrans), ce qui coupe tout ce qui dépasse :
    // la fenêtre d'ajustement est placée par rapport à l'écran, sous le bouton ou au-dessus.
    (function () {
        var place = function (details) {
            var panel = details.querySelector('[data-stock-panel]'), box = details.querySelector('summary').getBoundingClientRect();
            panel.style.position = 'fixed';
            panel.style.right = Math.max(8, window.innerWidth - box.right) + 'px';
            var below = window.innerHeight - box.bottom, height = panel.offsetHeight;
            panel.style.top = (below >= height + 12 || box.top < height + 12 ? box.bottom + 4 : box.top - height - 4) + 'px';
        };
        var open = function () { return document.querySelectorAll('[data-stock-adjust][open]'); };
        document.querySelectorAll('[data-stock-adjust]').forEach(function (details) {
            details.addEventListener('toggle', function () {
                if (!details.open) return;
                open().forEach(function (other) { if (other !== details) other.open = false; });
                place(details);
                var field = details.querySelector('[name="quantity"]');
                if (field) field.focus({ preventScroll: true });
            });
        });
        var update = function () { open().forEach(place); };
        window.addEventListener('scroll', update, { passive: true });
        window.addEventListener('resize', update);
        document.addEventListener('click', function (e) {
            open().forEach(function (details) { if (!details.contains(e.target)) details.open = false; });
        });
    })();
    </script>
@endsection
