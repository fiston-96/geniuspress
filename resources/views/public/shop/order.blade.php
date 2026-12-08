{{-- Confirmation et suivi d'une commande (adresse secrète du client). --}}
@php
    use App\Commerce\Models\Order;
    use App\Commerce\Money;
    $steps = [Order::NEW => __('Reçue', [], $locale), Order::CONFIRMED => __('Confirmée', [], $locale), Order::READY => $order->delivery === Order::PICKUP ? __('Prête à retirer', [], $locale) : __('Expédiée', [], $locale), Order::COMPLETED => __('Terminée', [], $locale)];
    $reached = array_search($order->status, array_keys($steps), true);
@endphp
<section class="gp-shop gp-shop-order" style="{{ \App\Commerce\Online\Storefront::css() }}">
    <header class="gp-shop__header">
        <p class="gp-archive__eyebrow">{{ __('Commande :number', ['number' => $order->number], $locale) }}</p>
        <h1 class="gp-archive__title">{{ $order->status === Order::CANCELLED ? __('Commande annulée', [], $locale) : __('Merci, :name !', ['name' => $order->name], $locale) }}</h1>
        @if ($order->status !== Order::CANCELLED)
            <p class="gp-archive__intro">{{ __('Gardez cette page : elle montre l’avancement de votre commande.', [], $locale) }}</p>
        @endif
    </header>
    @include('public.shop.partials.flash')

    @if ($order->status !== Order::CANCELLED)
        <ol class="gp-shop-steps">
            @foreach ($steps as $key => $label)
                <li @class(['is-done' => $reached !== false && $loop->index <= $reached])>{{ $label }}</li>
            @endforeach
        </ol>
    @endif

    <div class="gp-shop-order__grid">
        <div class="gp-shop-box" id="paiement">
            @if ($order->isPaid())
                <p class="gp-shop-badge-line is-ok">{{ (float) $order->total > 0 ? __('Paiement reçu', [], $locale) : __('Rien à payer', [], $locale) }}</p>
            @elseif ($order->status !== Order::CANCELLED)
                @if ($onsite)
                    @include('public.shop.partials.mobile-money')
                @elseif ($gateway)
                    <p>{{ request('paiement') === 'retour' ? __('Nous n’avons pas encore la confirmation de votre paiement. Si vous venez de payer, actualisez la page dans un instant.', [], $locale) : __('Votre commande attend son paiement.', [], $locale) }}</p>
                    @if ($charge)<p class="gp-shop-note">{{ __('Le paiement se fait en :currency : :amount seront débités.', ['currency' => $charge[1], 'amount' => Money::format($charge[0], $charge[1])], $locale) }}</p>@endif
                    <form method="post" action="{{ route('shop.pay', $order->token) }}">
                        @csrf
                        <button type="submit" class="gp-btn gp-btn-md">{{ __('Payer :amount', ['amount' => Money::format($order->total, $order->currency)], $locale) }}</button>
                    </form>
                @elseif ($order->payment_method === 'manual')
                    <p><strong>{{ __('Pour payer :', [], $locale) }}</strong></p>
                    <p class="gp-shop-instructions">{!! nl2br(e($instructions)) !!}</p>
                    <p>{{ __('Indiquez le numéro :number comme référence.', ['number' => $order->number], $locale) }}</p>
                @else
                    <p>{{ $order->delivery === Order::PICKUP ? __('Vous paierez au retrait.', [], $locale) : __('Vous paierez à la livraison.', [], $locale) }}</p>
                @endif
            @endif
            <p class="gp-shop-note">
                {{ $order->delivery === Order::PICKUP ? __('Retrait : :place', ['place' => $order->delivery_method], $locale) : __('Livraison : :method', ['method' => $order->delivery_method], $locale) }}
                @if ($order->address)<br>{{ $order->address }}@if ($order->city), {{ $order->city }}@endif @endif
            </p>
        </div>
        <div class="gp-shop-summary">
            @foreach ($order->lines as $line)
                <p class="gp-shop-summary__row"><span>{{ Money::quantity($line->quantity) }} × {{ $line->label }}</span><span>{{ Money::format($line->total, $order->currency) }}</span></p>
            @endforeach
            @if ((float) $order->discount_total > 0)
                <p class="gp-shop-note">{{ __('Remise déjà déduite (code :code) : :amount', ['code' => $order->coupon_code, 'amount' => Money::format($order->discount_total, $order->currency)], $locale) }}</p>
            @endif
            @if ((float) $order->shipping_fee > 0)
                <p class="gp-shop-summary__row"><span>{{ __('Livraison', [], $locale) }}</span><span>{{ Money::format($order->shipping_fee, $order->currency) }}</span></p>
            @endif
            <p class="gp-shop-summary__row gp-shop-summary__total"><span>{{ __('Total', [], $locale) }}</span><strong>{{ Money::format($order->total, $order->currency) }}</strong></p>
        </div>
    </div>
    <p class="gp-shop-center"><a href="{{ \App\Site\Permalinks::shop($locale) }}">{{ __('Retour à la boutique', [], $locale) }}</a></p>
</section>
