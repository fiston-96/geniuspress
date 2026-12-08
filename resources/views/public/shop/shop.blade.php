{{-- Catalogue de la boutique en ligne (toutes les catégories ou une seule), recherche et tri. --}}
@php($shopUrl = $category ? \App\Site\Permalinks::shopCategory($category, $locale) : \App\Site\Permalinks::shop($locale))
@if ($category?->media)
    {{-- Photo de la catégorie en bandeau, titre par-dessus. --}}
    <header class="gp-shop-banner">
        <img src="{{ $category->media->url }}" alt="">
        <div class="gp-shop-banner__text">
            <p class="gp-archive__eyebrow"><a href="{{ \App\Site\Permalinks::shop($locale) }}">{{ __('Boutique', [], $locale) }}</a></p>
            <h1 class="gp-archive__title">{{ $site->title() }}</h1>
            @if ($category->description)<p class="gp-archive__intro">{{ $category->description }}</p>@endif
        </div>
    </header>
@endif
<section class="gp-shop" style="{{ \App\Commerce\Online\Storefront::css() }}">
    @if (! $category?->media)
    <header class="gp-shop__header">
        @if ($category)
            <p class="gp-archive__eyebrow"><a href="{{ \App\Site\Permalinks::shop($locale) }}">{{ __('Boutique', [], $locale) }}</a></p>
        @endif
        <h1 class="gp-archive__title">{{ $site->title() }}</h1>
        @if ($category?->description)
            <p class="gp-archive__intro">{{ $category->description }}</p>
        @endif
    </header>
    @endif
    @include('public.shop.partials.flash')

    @if ($categories->count() > 1)
        <nav class="gp-shop-cats" aria-label="{{ __('Catégories', [], $locale) }}">
            <a href="{{ \App\Site\Permalinks::shop($locale) }}" @if (! $category) aria-current="page" @endif>{{ __('Tout', [], $locale) }}</a>
            @foreach ($categories as $cat)
                <a href="{{ \App\Site\Permalinks::shopCategory($cat, $locale) }}" @if ($category?->id === $cat->id) aria-current="page" @endif>{{ $cat->name }}</a>
            @endforeach
        </nav>
    @endif

    <form class="gp-shop-tools" method="get" action="{{ $shopUrl }}" role="search">
        <label class="gp-shop-tools__search">
            <span class="gp-sr-only">{{ __('Rechercher un produit', [], $locale) }}</span>
            <input type="search" name="q" value="{{ $search }}" placeholder="{{ __('Rechercher un produit', [], $locale) }}">
        </label>
        <label class="gp-shop-tools__sort">
            <span class="gp-sr-only">{{ __('Trier', [], $locale) }}</span>
            <select name="tri" onchange="this.form.submit()">
                @foreach (['recent' => __('Nouveautés', [], $locale), 'price_asc' => __('Prix croissant', [], $locale), 'price_desc' => __('Prix décroissant', [], $locale), 'name' => __('Nom', [], $locale)] as $value => $label)
                    <option value="{{ $value }}" @selected($sort === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </label>
        <button type="submit" class="gp-btn gp-btn-sm">{{ __('Rechercher', [], $locale) }}</button>
        @include('public.shop.partials.list-links')
    </form>

    @if ($products->count())
        <div class="gp-shop-grid">
            @foreach ($products as $product)
                @include('public.shop.partials.card', ['card' => \App\Commerce\Online\Catalog::card($product)])
            @endforeach
        </div>
        @include('public.partials.pagination', ['paginator' => $products])
    @else
        <p class="gp-archive__empty">{{ $search !== '' ? __('Aucun produit ne correspond à votre recherche.', [], $locale) : __('Aucun produit pour le moment.', [], $locale) }}</p>
    @endif
</section>
