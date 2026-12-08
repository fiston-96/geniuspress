{{-- Favoris du visiteur (gardés dans son navigateur, sans compte). --}}
<section class="gp-shop" style="{{ \App\Commerce\Online\Storefront::css() }}">
    <header class="gp-shop__header">
        <p class="gp-archive__eyebrow"><a href="{{ \App\Site\Permalinks::shop($locale) }}">{{ __('Boutique', [], $locale) }}</a></p>
        <h1 class="gp-archive__title">{{ $site->title() }}</h1>
    </header>
    @include('public.shop.partials.flash')
    @if ($products->count())
        <div class="gp-shop-grid">
            @foreach ($products as $product)
                @include('public.shop.partials.card', ['card' => \App\Commerce\Online\Catalog::card($product)])
            @endforeach
        </div>
        <p class="gp-shop-note gp-shop-center">{{ __('Cette liste est gardée dans ce navigateur.', [], $locale) }}</p>
    @else
        <p class="gp-archive__empty">{{ __('Aucun favori pour le moment : touchez le cœur d’un produit pour le retrouver ici.', [], $locale) }}</p>
        <p class="gp-shop-center"><a class="gp-btn gp-btn-md" href="{{ \App\Site\Permalinks::shop($locale) }}">{{ __('Voir la boutique', [], $locale) }}</a></p>
    @endif
</section>
