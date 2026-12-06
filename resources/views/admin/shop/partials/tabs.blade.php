{{-- Onglets d'une rubrique de la boutique : [[route, libellé, droit], …]. Un onglet dont la route
     correspond exactement (« produits/import ») l'emporte sur l'onglet générique (« produits.* »). --}}
@php
    $tabs = array_values(array_filter($tabs));
    $exact = collect($tabs)->first(fn ($t) => ! str_ends_with($t[0], '.index') && request()->routeIs($t[0], $t[0].'.*'));
@endphp
<nav class="mb-6 flex flex-wrap gap-1 border-b border-line" aria-label="{{ __('Sections') }}">
    @foreach ($tabs as [$route, $label, $ability])
        @can($ability)
            @php($active = $exact ? $exact[0] === $route : request()->routeIs($route === 'admin.shop.stock.index' ? 'admin.shop.stock.index' : str_replace('.index', '.*', $route)))
            <a href="{{ route($route) }}" @if ($active) aria-current="page" @endif @class(['-mb-px border-b-2 px-3 py-2 text-sm font-medium', 'border-brand-600 text-night' => $active, 'border-transparent text-slate-500 hover:text-night' => ! $active])>{{ $label }}</a>
        @endcan
    @endforeach
</nav>
