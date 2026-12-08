{{-- Liens vers les favoris et la comparaison du visiteur, avec leur compteur. --}}
@php
    use App\Commerce\Online\Lists;
    $links = array_filter([
        Lists::FAVORITES => [__('Favoris', [], $locale), \App\Site\Permalinks::shopList('favorites', $locale)],
        Lists::COMPARE => [__('Comparer', [], $locale), \App\Site\Permalinks::shopList('compare', $locale)],
    ], fn ($list) => Lists::enabled($list), ARRAY_FILTER_USE_KEY);
@endphp
@if ($links)
    <nav class="gp-shop-listlinks" aria-label="{{ __('Mes listes', [], $locale) }}">
        @foreach ($links as $list => [$label, $url])
            @php($count = count(Lists::ids($list)))
            <a class="gp-shop-cartlink" href="{{ $url }}" title="{{ $label }}" aria-label="{{ $label }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! Lists::ICONS[$list] !!}</svg>
                <span class="gp-shop-cartlink__count" data-gp-list-count="{{ $list }}" data-count="{{ $count }}">{{ $count }}</span>
            </a>
        @endforeach
    </nav>
@endif
