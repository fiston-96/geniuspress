{{-- Fiche produit : images, prix, choix de la variante, quantité, ajout au panier. --}}
@php
    use App\Commerce\Online\Catalog;
    use App\Commerce\Money;
    $sellable = $product->isModel() ? $chosen : $product;
    $available = $sellable ? Catalog::available($sellable) : 0;
    $inStock = $sellable && ($available === null || $available > 0.0005);
    $price = $sellable ? Catalog::price($sellable) : Catalog::price($product);
    $compare = Catalog::compare($product, (float) $price, $sellable && $sellable->isNot($product) ? $sellable : null);
    $decimals = (int) ($product->unit?->decimals ?? 0);
@endphp
<section class="gp-shop gp-shop-product" style="{{ \App\Commerce\Online\Storefront::css() }}">
    <nav class="gp-shop-crumbs" aria-label="{{ __('Fil d’Ariane', [], $locale) }}">
        <a href="{{ \App\Site\Permalinks::shop($locale) }}">{{ __('Boutique', [], $locale) }}</a>
        @if ($product->category)
            <span aria-hidden="true">/</span>
            <a href="{{ \App\Site\Permalinks::shopCategory($product->category, $locale) }}">{{ $product->category->name }}</a>
        @endif
    </nav>
    @include('public.shop.partials.flash')
    <div class="gp-shop-product__grid">
        <div class="gp-shop-gallery" data-gp-gallery>
            @if ($images)
                <img class="gp-shop-gallery__main" src="{{ $images[0] }}" alt="{{ $product->name }}" data-gp-gallery-main>
                @if (count($images) > 1)
                    <div class="gp-shop-gallery__thumbs">
                        @foreach ($images as $i => $src)
                            <button type="button" data-gp-gallery-thumb="{{ $src }}" aria-label="{{ __('Image :n', ['n' => $i + 1], $locale) }}" @if ($i === 0) aria-current="true" @endif><img src="{{ $src }}" alt="" loading="lazy"></button>
                        @endforeach
                    </div>
                @endif
            @else
                <span class="gp-shop-card__placeholder gp-shop-gallery__main"></span>
            @endif
        </div>
        <div class="gp-shop-product__info">
            <div class="gp-shop-product__head">
                <h1 class="gp-shop-product__title">{{ $product->name }}</h1>
                @include('public.shop.partials.lists', ['productId' => $product->id, 'productName' => $product->name])
            </div>
            <p class="gp-shop-price gp-shop-price--lg">
                <span class="gp-shop-price__now">{{ Money::format($price) }}</span>
                @if ($compare)<del class="gp-shop-price__was">{{ Money::format($compare) }}</del>@endif
            </p>
            @if (! \App\Commerce\Commerce::pricesIncludeTax() && (float) ($sellable ?? $product)->tax_rate > 0)
                <p class="gp-shop-note">{{ __('Hors taxe, taxe ajoutée au panier.', [], $locale) }}</p>
            @endif
            <p class="gp-shop-stock {{ $inStock ? 'is-in' : 'is-out' }}">
                {{ $inStock ? ($available !== null && $available <= 5 ? __('Plus que :n en stock', ['n' => Money::quantity($available)], $locale) : __('En stock', [], $locale)) : __('Épuisé', [], $locale) }}
            </p>

            @if ($product->isModel() && $variants->count())
                <form class="gp-shop-variants" method="get" action="{{ \App\Site\Permalinks::product($product, $locale) }}">
                    <label for="gp-variant">{{ implode(' / ', array_column((array) $product->variant_options, 'name')) ?: __('Choix', [], $locale) }}</label>
                    <select id="gp-variant" name="variante" onchange="this.form.submit()">
                        @foreach ($variants as $variant)
                            <option value="{{ $variant->id }}" @selected($chosen?->id === $variant->id)>{{ implode(' / ', (array) $variant->variant_values) }}{{ Catalog::inStock($variant) ? '' : ' — '.__('épuisé', [], $locale) }}</option>
                        @endforeach
                    </select>
                    <noscript><button type="submit" class="gp-btn gp-btn-sm">{{ __('Voir', [], $locale) }}</button></noscript>
                </form>
            @endif

            @if ($sellable && $inStock)
                <form class="gp-shop-buy" method="post" action="{{ \App\Commerce\Online\Storefront::cartAction() }}" data-gp-cart-form>
                    @csrf
                    <input type="hidden" name="action" value="add">
                    <input type="hidden" name="product" value="{{ $sellable->id }}">
                    <input type="hidden" name="locale" value="{{ $locale }}">
                    <label class="gp-shop-qty">
                        <span class="gp-sr-only">{{ __('Quantité', [], $locale) }}</span>
                        <input type="number" name="quantity" value="1" min="{{ $decimals ? '0.'.str_repeat('0', $decimals - 1).'1' : 1 }}" step="{{ $decimals ? '0.'.str_repeat('0', $decimals - 1).'1' : 1 }}" @if ($available !== null) max="{{ $available }}" @endif inputmode="decimal">
                    </label>
                    <button type="submit" class="gp-btn gp-btn-lg">{{ __('Ajouter au panier', [], $locale) }}</button>
                </form>
            @endif

            @if ($product->description)
                <div class="gp-shop-product__description gp-text">{!! nl2br(e($product->description)) !!}</div>
            @endif
            @if ($sellable?->sku)
                <p class="gp-shop-note">{{ __('Référence : :sku', ['sku' => $sellable->sku], $locale) }}</p>
            @endif
        </div>
    </div>

    @if ($related->count())
        <h2 class="gp-shop-related__title">{{ __('Vous aimerez aussi', [], $locale) }}</h2>
        <div class="gp-shop-grid">
            @foreach ($related as $item)
                @include('public.shop.partials.card', ['card' => Catalog::card($item)])
            @endforeach
        </div>
    @endif
</section>
