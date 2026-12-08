{{-- Commande : coordonnées, livraison ou retrait, paiement, récapitulatif. --}}
@php
    use App\Commerce\Money;
    $old = fn ($k, $d = null) => old($k, $d);
    $defaultDelivery = $methods ? 'delivery' : 'pickup';
@endphp
<section class="gp-shop gp-shop-checkout" style="{{ \App\Commerce\Online\Storefront::css() }}">
    <header class="gp-shop__header">
        <h1 class="gp-archive__title">{{ __('Commande', [], $locale) }}</h1>
    </header>
    @include('public.shop.partials.flash')
    @if ($errors->any())
        <div class="gp-shop-flash is-error" role="alert">
            @foreach ($errors->all() as $error)<p>{{ $error }}</p>@endforeach
        </div>
    @endif

    @if (! $methods && ! $pickups->count())
        <p class="gp-archive__empty">{{ __('La boutique ne prend pas de commande pour le moment.', [], $locale) }}</p>
    @elseif (! $payments)
        <p class="gp-archive__empty">{{ __('Aucun moyen de paiement n’est disponible pour le moment.', [], $locale) }}</p>
    @else
        @php($demo = \App\Templates\DemoShop::active())
        @if ($demo)
            <p class="gp-shop-flash" role="status">{{ __('Démonstration : le formulaire est complet, mais aucune commande n’est envoyée.', [], $locale) }}</p>
        @endif
        <form class="gp-shop-checkout__grid" method="post" @if ($demo) action="#" onsubmit="return false" @else action="{{ route('shop.checkout') }}" @endif data-gp-checkout>
            @csrf
            <input type="hidden" name="locale" value="{{ $locale }}">
            <input type="hidden" name="seen" value="{{ \App\Commerce\Online\Cart::seen($cart) }}">
            <div class="gp-shop-checkout__main">
                <fieldset class="gp-shop-box">
                    <legend>{{ __('Vos coordonnées', [], $locale) }}</legend>
                    <label class="gp-shop-field"><span>{{ __('Nom complet', [], $locale) }}</span>
                        <input type="text" name="name" value="{{ $old('name') }}" required maxlength="150" autocomplete="name"></label>
                    <div class="gp-shop-field-row">
                        <label class="gp-shop-field"><span>{{ __('E-mail', [], $locale) }}</span>
                            <input type="email" name="email" value="{{ $old('email') }}" maxlength="190" autocomplete="email"></label>
                        <label class="gp-shop-field"><span>{{ __('Téléphone', [], $locale) }}</span>
                            <input type="tel" name="phone" value="{{ $old('phone') }}" maxlength="40" autocomplete="tel"></label>
                    </div>
                    <p class="gp-shop-note">{{ __('Indiquez au moins un e-mail ou un téléphone pour être prévenu du suivi.', [], $locale) }}</p>
                    <label class="gp-shop-hp" aria-hidden="true">Website <input type="text" name="website" tabindex="-1" autocomplete="off"></label>
                </fieldset>

                <fieldset class="gp-shop-box">
                    <legend>{{ __('Livraison', [], $locale) }}</legend>
                    @foreach ($methods as $i => $method)
                        @php($fee = \App\Commerce\Online\Storefront::cartFee($method, $cart))
                        <label class="gp-shop-choice">
                            <input type="radio" required name="delivery_choice" value="m{{ $i }}" data-delivery="delivery" data-fee="{{ $fee }}" @checked($old('delivery_choice', $defaultDelivery === 'delivery' && $i === 0 ? 'm0' : null) === 'm'.$i)>
                            <span><span class="gp-shop-choice__name"><strong>{{ $method['name'] }}</strong> <em>{{ $fee > 0 ? Money::format($fee) : __('Gratuit', [], $locale) }}</em></span>
                                @if ($method['note'])<small>{{ $method['note'] }}</small>@endif
                                @if ($fee > 0 && (float) $method['free_over'] > 0)<small>{{ __('Gratuit dès :amount', ['amount' => Money::format($method['free_over'])], $locale) }}</small>@endif
                            </span>
                        </label>
                    @endforeach
                    @foreach ($pickups as $location)
                        <label class="gp-shop-choice">
                            <input type="radio" required name="delivery_choice" value="p{{ $location->id }}" data-delivery="pickup" data-fee="0" @checked($old('delivery_choice', $defaultDelivery === 'pickup' && $loop->first ? 'p'.$location->id : null) === 'p'.$location->id)>
                            <span><span class="gp-shop-choice__name"><strong>{{ __('Retrait : :place', ['place' => $location->name], $locale) }}</strong> <em>{{ __('Gratuit', [], $locale) }}</em></span>
                                @if ($location->address)<small>{{ $location->address }}</small>@endif
                            </span>
                        </label>
                    @endforeach
                    <div class="gp-shop-address" data-gp-address>
                        <label class="gp-shop-field"><span>{{ __('Adresse de livraison', [], $locale) }}</span>
                            <input type="text" name="address" value="{{ $old('address') }}" maxlength="255" autocomplete="street-address"></label>
                        <label class="gp-shop-field"><span>{{ __('Ville', [], $locale) }}</span>
                            <input type="text" name="city" value="{{ $old('city') }}" maxlength="120" autocomplete="address-level2"></label>
                    </div>
                    <label class="gp-shop-field"><span>{{ __('Remarque (facultatif)', [], $locale) }}</span>
                        <textarea name="note" rows="2" maxlength="1000">{{ $old('note') }}</textarea></label>
                </fieldset>

                <fieldset class="gp-shop-box">
                    <legend>{{ __('Paiement', [], $locale) }}</legend>
                    @foreach ($payments as $key => $label)
                        <label class="gp-shop-choice">
                            <input type="radio" name="payment" value="{{ $key }}" required @checked($old('payment', array_key_first($payments)) === $key)>
                            <span><strong>{{ __($label, [], $locale) }}</strong>
                                @if ($key === 'manual')<small>{{ __('Les instructions s’affichent après la commande.', [], $locale) }}</small>@endif
                                @if ($key === 'monerails')<small>{{ __('Vous validez le paiement sur votre téléphone, juste après la commande.', [], $locale) }}</small>
                                @elseif (! in_array($key, ['manual', 'cod'], true))<small>{{ __('Paiement sécurisé sur la page de notre prestataire.', [], $locale) }}</small>@endif
                            </span>
                        </label>
                    @endforeach
                </fieldset>
            </div>

            <aside class="gp-shop-summary">
                <h2 class="gp-shop-summary__title">{{ __('Récapitulatif', [], $locale) }}</h2>
                @foreach ($cart['lines'] as $line)
                    <p class="gp-shop-summary__row"><span>{{ Money::quantity($line['quantity']) }} × {{ $line['name'] }}</span><span>{{ Money::format($line['total']) }}</span></p>
                @endforeach
                <p class="gp-shop-summary__row"><span>{{ __('Sous-total', [], $locale) }}</span><strong>{{ Money::format($cart['subtotal']) }}</strong></p>
                @if ($cart['discount'] > 0)
                    <p class="gp-shop-summary__row"><span>{{ __('Code promo :code', ['code' => $cart['coupon']['code']], $locale) }}</span><strong>−{{ Money::format($cart['discount']) }}</strong></p>
                @elseif ($cart['coupon']['problem'])
                    <p class="gp-shop-note" role="status">{{ $cart['coupon']['problem'] }}</p>
                @endif
                <p class="gp-shop-summary__row"><span>{{ __('Livraison', [], $locale) }}</span><strong data-gp-fee data-free="{{ __('Gratuit', [], $locale) }}">—</strong></p>
                <p class="gp-shop-summary__row gp-shop-summary__total"><span>{{ __('Total', [], $locale) }}</span><strong data-gp-total data-subtotal="{{ $cart['net'] }}" data-currency="{{ \App\Commerce\Commerce::currency() }}" data-decimals="{{ \App\Commerce\Money::decimals() }}">{{ Money::format($cart['net']) }}</strong></p>
                @if ($min_order > 0 && $cart['net'] + 0.004 < $min_order)
                    <p class="gp-shop-flash is-error">{{ __('Commande minimale : :amount.', ['amount' => Money::format($min_order)], $locale) }}</p>
                @endif
                <button type="submit" class="gp-btn gp-btn-lg gp-shop-summary__cta" @disabled($demo)>{{ __('Valider la commande', [], $locale) }}</button>
                <a class="gp-shop-summary__back" href="{{ \App\Site\Permalinks::cart($locale) }}">{{ __('Modifier le panier', [], $locale) }}</a>
            </aside>
        </form>
    @endif
</section>
