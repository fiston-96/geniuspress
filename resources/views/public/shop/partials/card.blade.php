{{-- Carte produit (catalogue, produits liés, widget Grille de produits) : $card = Catalog::card(), $locale, $options facultatif. --}}
@php($options = ($options ?? []) + ['style' => \App\Commerce\Online\Storefront::config()['style'], 'show_category' => true, 'show_excerpt' => false, 'show_button' => true, 'button_text' => ''])
<article class="gp-shop-card gp-shop-card--{{ $options['style'] }}{{ $card['in_stock'] ? '' : ' is-out' }}">
    <a class="gp-shop-card__media" href="{{ $card['url'] }}" tabindex="-1" aria-hidden="true">
        @if ($card['image'])
            <img src="{{ $card['image'] }}" alt="" loading="lazy">
        @else
            <span class="gp-shop-card__placeholder"></span>
        @endif
        @if ($card['compare'])
            <span class="gp-shop-badge">{{ __('Promo', [], $locale) }}</span>
        @elseif (! $card['in_stock'])
            <span class="gp-shop-badge gp-shop-badge--muted">{{ __('Épuisé', [], $locale) }}</span>
        @endif
    </a>
    @include('public.shop.partials.lists', ['productId' => $card['id'], 'productName' => $card['name']])
    <div class="gp-shop-card__body">
        @if ($options['show_category'] && ! empty($card['category']))
            <p class="gp-shop-card__category">{{ $card['category'] }}</p>
        @endif
        <h3 class="gp-shop-card__title"><a href="{{ $card['url'] }}">{{ $card['name'] }}</a></h3>
        <p class="gp-shop-price">
            @if ($card['from'])<span class="gp-shop-price__from">{{ __('À partir de', [], $locale) }}</span>@endif
            <span class="gp-shop-price__now">{{ $card['price'] }}</span>
            @if ($card['compare'])<del class="gp-shop-price__was">{{ $card['compare'] }}</del>@endif
        </p>
        @if ($options['show_excerpt'] && $card['excerpt'])
            <p class="gp-shop-card__excerpt">{{ $card['excerpt'] }}</p>
        @endif
    </div>
    @if ($options['show_button'])
    <div class="gp-shop-card__actions">
        @if ($card['has_variants'] || ! $card['in_stock'])
            <a class="gp-btn gp-btn-sm gp-shop-card__button is-ghost" href="{{ $card['url'] }}">{{ $card['in_stock'] ? __('Choisir', [], $locale) : __('Voir', [], $locale) }}</a>
        @else
            <form method="post" action="{{ \App\Commerce\Online\Storefront::cartAction() }}" data-gp-cart-form>
                @csrf
                <input type="hidden" name="action" value="add">
                <input type="hidden" name="product" value="{{ $card['id'] }}">
                <input type="hidden" name="quantity" value="1">
                <input type="hidden" name="locale" value="{{ $locale }}">
                <button type="submit" class="gp-btn gp-btn-sm gp-shop-card__button">{{ $options['button_text'] !== '' ? $options['button_text'] : __('Ajouter au panier', [], $locale) }}</button>
            </form>
        @endif
    </div>
    @endif
</article>
