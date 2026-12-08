{{-- Boutons « favoris » et « comparer » d'un produit : $productId, $productName, $locale. --}}
@php
    use App\Commerce\Online\Lists;
    $lists = array_filter([
        Lists::FAVORITES => [__('Ajouter :name aux favoris', ['name' => $productName], $locale), __('Retirer :name des favoris', ['name' => $productName], $locale)],
        Lists::COMPARE => [__('Comparer :name', ['name' => $productName], $locale), __('Ne plus comparer :name', ['name' => $productName], $locale)],
    ], fn ($list) => Lists::enabled($list), ARRAY_FILTER_USE_KEY);
@endphp
@if ($lists)
    <div class="gp-shop-lists">
        @foreach ($lists as $list => [$add, $remove])
            @php($active = Lists::has($list, $productId))
            <form method="post" action="{{ \App\Commerce\Online\Storefront::listAction() }}" data-gp-list-form>
                @csrf
                <input type="hidden" name="list" value="{{ $list }}">
                <input type="hidden" name="action" value="toggle">
                <input type="hidden" name="product" value="{{ $productId }}">
                <input type="hidden" name="locale" value="{{ $locale }}">
                <button type="submit" class="gp-shop-listbtn gp-shop-listbtn--{{ $list }}" data-gp-list-button="{{ $list }}:{{ $productId }}" data-add="{{ $add }}" data-remove="{{ $remove }}" aria-pressed="{{ $active ? 'true' : 'false' }}" title="{{ $active ? $remove : $add }}" aria-label="{{ $active ? $remove : $add }}">
                    <svg viewBox="0 0 24 24" aria-hidden="true">{!! Lists::ICONS[$list] !!}</svg>
                </button>
            </form>
        @endforeach
    </div>
@endif
