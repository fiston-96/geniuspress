{{-- Panier : quantités modifiables, retrait, total, passage à la commande. --}}
<section class="gp-shop gp-shop-cart" style="{{ \App\Commerce\Online\Storefront::css() }}">
    <header class="gp-shop__header">
        <h1 class="gp-archive__title">{{ __('Panier', [], $locale) }}</h1>
    </header>
    @include('public.shop.partials.flash')
    @if ($cart['changed'])
        <p class="gp-shop-flash is-error" role="alert">{{ __('Votre panier a été mis à jour : certains produits ne sont plus disponibles dans la quantité demandée.', [], $locale) }}</p>
    @endif

    @if (! $cart['lines'])
        <p class="gp-archive__empty">{{ __('Votre panier est vide.', [], $locale) }}</p>
        <p class="gp-shop-center"><a class="gp-btn gp-btn-md" href="{{ \App\Site\Permalinks::shop($locale) }}">{{ __('Voir la boutique', [], $locale) }}</a></p>
    @else
        <div class="gp-shop-lines">
            @foreach ($cart['lines'] as $line)
                @php($step = $line['decimals'] ? '0.'.str_repeat('0', $line['decimals'] - 1).'1' : '1')
                <div class="gp-shop-line">
                    <a class="gp-shop-line__media" href="{{ $line['url'] }}" tabindex="-1" aria-hidden="true">
                        @if ($line['image'])<img src="{{ $line['image'] }}" alt="" loading="lazy">@else<span class="gp-shop-card__placeholder"></span>@endif
                    </a>
                    <div class="gp-shop-line__info">
                        <a class="gp-shop-line__name" href="{{ $line['url'] }}">{{ $line['name'] }}</a>
                        <span class="gp-shop-note">{{ \App\Commerce\Money::format($line['unit_price']) }}</span>
                    </div>
                    <form class="gp-shop-line__qty" method="post" action="{{ \App\Commerce\Online\Storefront::cartAction() }}">
                        @csrf
                        <input type="hidden" name="action" value="set">
                        <input type="hidden" name="product" value="{{ $line['id'] }}">
                        <input type="hidden" name="locale" value="{{ $locale }}">
                        <label>
                            <span class="gp-sr-only">{{ __('Quantité de :name', ['name' => $line['name']], $locale) }}</span>
                            <input type="number" name="quantity" value="{{ \App\Commerce\Money::quantity($line['quantity']) }}" min="0" step="{{ $step }}" @if ($line['max'] !== null) max="{{ $line['max'] }}" @endif inputmode="decimal" onchange="this.form.submit()">
                        </label>
                        <noscript><button type="submit" class="gp-btn gp-btn-sm">{{ __('Mettre à jour', [], $locale) }}</button></noscript>
                    </form>
                    <strong class="gp-shop-line__total">{{ \App\Commerce\Money::format($line['total']) }}</strong>
                    <form method="post" action="{{ \App\Commerce\Online\Storefront::cartAction() }}">
                        @csrf
                        <input type="hidden" name="action" value="remove">
                        <input type="hidden" name="product" value="{{ $line['id'] }}">
                        <input type="hidden" name="locale" value="{{ $locale }}">
                        <button type="submit" class="gp-shop-remove" aria-label="{{ __('Retirer :name du panier', ['name' => $line['name']], $locale) }}" title="{{ __('Retirer', [], $locale) }}">
                            <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M18 6 6 18M6 6l12 12"/></svg>
                        </button>
                    </form>
                </div>
            @endforeach
        </div>
        <div class="gp-shop-summary">
            <p class="gp-shop-summary__row"><span>{{ __('Sous-total', [], $locale) }}</span><strong>{{ \App\Commerce\Money::format($cart['subtotal']) }}</strong></p>
            @php($coupon = $cart['coupon'])
            @if ($coupon['code'])
                <form class="gp-shop-summary__row" method="post" action="{{ route('shop.coupon') }}">
                    @csrf
                    <input type="hidden" name="locale" value="{{ $locale }}">
                    <span>{{ __('Code promo :code', ['code' => $coupon['code']], $locale) }}
                        @php($remove = __('Retirer le code promo', [], $locale))
                        <button type="submit" class="gp-shop-remove" title="{{ $remove }}" aria-label="{{ $remove }}"><svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M18 6 6 18M6 6l12 12"/></svg></button>
                    </span>
                    @if (! $coupon['problem'])<strong>{{ $cart['free_shipping'] ? __('Livraison offerte', [], $locale) : '−'.\App\Commerce\Money::format($cart['discount']) }}</strong>@endif
                </form>
            @elseif (\App\Commerce\Online\Coupons::offered())
                <form class="gp-shop-coupon" method="post" action="{{ route('shop.coupon') }}">
                    @csrf
                    <input type="hidden" name="locale" value="{{ $locale }}">
                    <label><span class="gp-sr-only">{{ __('Code promo', [], $locale) }}</span><input type="text" name="code" value="{{ old('code') }}" maxlength="30" required autocomplete="off" autocapitalize="characters" placeholder="{{ __('Code promo', [], $locale) }}"></label>
                    <button type="submit" class="gp-btn gp-btn-sm">{{ __('Appliquer', [], $locale) }}</button>
                </form>
            @endif
            @if ($coupon['problem'])<p class="gp-shop-note" role="status">{{ $coupon['problem'] }}</p>@endif
            @if ($cart['discount'] > 0)
                <p class="gp-shop-summary__row gp-shop-summary__total"><span>{{ __('Total hors livraison', [], $locale) }}</span><strong>{{ \App\Commerce\Money::format($cart['net']) }}</strong></p>
            @endif
            @if ($cart['tax'] > 0)
                <p class="gp-shop-note">{{ $cart['inclusive'] ? __('Dont taxes : :amount', ['amount' => \App\Commerce\Money::format($cart['tax'])], $locale) : __('Taxes ajoutées : :amount', ['amount' => \App\Commerce\Money::format($cart['tax'])], $locale) }}</p>
            @endif
            <p class="gp-shop-note">{{ __('Frais de livraison calculés à l’étape suivante.', [], $locale) }}</p>
            <a class="gp-btn gp-btn-lg gp-shop-summary__cta" href="{{ \App\Site\Permalinks::checkout($locale) }}">{{ __('Commander', [], $locale) }}</a>
            <a class="gp-shop-summary__back" href="{{ \App\Site\Permalinks::shop($locale) }}">{{ __('Continuer mes achats', [], $locale) }}</a>
        </div>
    @endif
</section>
