{{-- Comparaison de produits, côte à côte (4 au plus, gardés dans le navigateur du visiteur). --}}
@php
    use App\Commerce\Online\Catalog;
    use App\Commerce\Online\Storefront;
    $cards = $products->map(fn ($p) => Catalog::card($p) + ['product' => $p]);
    $options = fn ($p) => collect($p->isModel() ? (array) $p->variant_options : [])->map(fn ($o) => $o['name'].' : '.implode(', ', (array) ($o['values'] ?? [])));
    // Une ligne vide pour tous les produits n'apprend rien : elle n'est pas affichée.
    $rows = [
        'category' => $cards->contains(fn ($c) => ! empty($c['category'])),
        'description' => $cards->contains(fn ($c) => trim((string) $c['product']->description) !== ''),
        'options' => $cards->contains(fn ($c) => $options($c['product'])->isNotEmpty()),
        'sku' => $cards->contains(fn ($c) => (string) $c['product']->sku !== ''),
    ];
@endphp
<section class="gp-shop" style="{{ Storefront::css() }}">
    <header class="gp-shop__header">
        <p class="gp-archive__eyebrow"><a href="{{ \App\Site\Permalinks::shop($locale) }}">{{ __('Boutique', [], $locale) }}</a></p>
        <h1 class="gp-archive__title">{{ $site->title() }}</h1>
    </header>
    @include('public.shop.partials.flash')
    @if ($cards->count())
        <div class="gp-shop-compare" tabindex="0" role="region" aria-label="{{ $site->title() }}">
            <table>
                <thead>
                    <tr>
                        <td></td>
                        @foreach ($cards as $card)
                            <th scope="col">
                                <form method="post" action="{{ Storefront::listAction() }}">
                                    @csrf
                                    <input type="hidden" name="list" value="compare">
                                    <input type="hidden" name="action" value="remove">
                                    <input type="hidden" name="product" value="{{ $card['id'] }}">
                                    <input type="hidden" name="locale" value="{{ $locale }}">
                                    @php($remove = __('Ne plus comparer :name', ['name' => $card['name']], $locale))
                                    <button type="submit" class="gp-shop-remove" title="{{ $remove }}" aria-label="{{ $remove }}"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M18 6 6 18M6 6l12 12"/></svg></button>
                                </form>
                                <a class="gp-shop-compare__media" href="{{ $card['url'] }}" tabindex="-1" aria-hidden="true">@if ($card['image'])<img src="{{ $card['image'] }}" alt="" loading="lazy">@else<span class="gp-shop-card__placeholder"></span>@endif</a>
                                <a class="gp-shop-compare__name" href="{{ $card['url'] }}">{{ $card['name'] }}</a>
                            </th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    <tr><th scope="row">{{ __('Prix', [], $locale) }}</th>
                        @foreach ($cards as $card)<td><span class="gp-shop-price">@if ($card['from'])<span class="gp-shop-price__from">{{ __('À partir de', [], $locale) }}</span>@endif <span class="gp-shop-price__now">{{ $card['price'] }}</span> @if ($card['compare'])<del class="gp-shop-price__was">{{ $card['compare'] }}</del>@endif</span></td>@endforeach
                    </tr>
                    <tr><th scope="row">{{ __('Disponibilité', [], $locale) }}</th>
                        @foreach ($cards as $card)<td><span class="gp-shop-stock {{ $card['in_stock'] ? 'is-in' : 'is-out' }}">{{ $card['in_stock'] ? __('En stock', [], $locale) : __('Épuisé', [], $locale) }}</span></td>@endforeach
                    </tr>
                    @if ($rows['category'])<tr><th scope="row">{{ __('Catégorie', [], $locale) }}</th>@foreach ($cards as $card)<td>{{ $card['category'] ?: '—' }}</td>@endforeach</tr>@endif
                    @if ($rows['options'])<tr><th scope="row">{{ __('Choix', [], $locale) }}</th>@foreach ($cards as $card)<td>@forelse ($options($card['product']) as $option)<span class="gp-shop-compare__option">{{ $option }}</span>@empty—@endforelse</td>@endforeach</tr>@endif
                    @if ($rows['description'])<tr><th scope="row">{{ __('Description', [], $locale) }}</th>@foreach ($cards as $card)<td>{{ \Illuminate\Support\Str::limit(trim(strip_tags((string) $card['product']->description)), 320) ?: '—' }}</td>@endforeach</tr>@endif
                    @if ($rows['sku'])<tr><th scope="row">{{ __('Référence', [], $locale) }}</th>@foreach ($cards as $card)<td>{{ $card['product']->sku ?: '—' }}</td>@endforeach</tr>@endif
                    <tr><td></td>
                        @foreach ($cards as $card)
                            <td>
                                @if ($card['has_variants'] || ! $card['in_stock'])
                                    <a class="gp-btn gp-btn-sm gp-shop-card__button is-ghost" href="{{ $card['url'] }}">{{ $card['in_stock'] ? __('Choisir', [], $locale) : __('Voir', [], $locale) }}</a>
                                @else
                                    <form method="post" action="{{ Storefront::cartAction() }}" data-gp-cart-form>
                                        @csrf
                                        <input type="hidden" name="action" value="add">
                                        <input type="hidden" name="product" value="{{ $card['id'] }}">
                                        <input type="hidden" name="quantity" value="1">
                                        <input type="hidden" name="locale" value="{{ $locale }}">
                                        <button type="submit" class="gp-btn gp-btn-sm gp-shop-card__button">{{ __('Ajouter au panier', [], $locale) }}</button>
                                    </form>
                                @endif
                            </td>
                        @endforeach
                    </tr>
                </tbody>
            </table>
        </div>
    @else
        <p class="gp-archive__empty">{{ __('Aucun produit à comparer : touchez les deux flèches d’un produit pour l’ajouter ici.', [], $locale) }}</p>
        <p class="gp-shop-center"><a class="gp-btn gp-btn-md" href="{{ \App\Site\Permalinks::shop($locale) }}">{{ __('Voir la boutique', [], $locale) }}</a></p>
    @endif
</section>
