{{-- Paiement Mobile Money sur la page de la commande : numéro et opérateur, puis attente de la validation. --}}
@php
    use App\Commerce\Money;
    $attempt = (array) $order->payment_data;
    $amount = $order->paymentPending() ? Money::format($attempt['amount'], $attempt['currency']) : Money::format($charge[0] ?? $order->total, $charge[1] ?? $order->currency);
@endphp
@if ($order->paymentPending())
    @php($step = $attempt['step'] ?? 'approval')
    <div class="gp-shop-pay" data-gp-payment-wait="{{ route('shop.payment-state', $order->token) }}" data-step="{{ $step }}">
        <p class="gp-shop-badge-line" role="status">{{ __('Paiement en cours : :amount', ['amount' => $amount], $locale) }}</p>
        @if ($step === 'otp')
            <p>{{ ! empty($attempt['ussd'])
                ? __('Composez :code sur votre téléphone pour obtenir votre code de paiement, puis saisissez-le ci-dessous.', ['code' => $attempt['ussd']], $locale)
                : __('Saisissez ci-dessous le code de paiement reçu par SMS au :phone.', ['phone' => $attempt['phone']], $locale) }}</p>
            <form method="post" action="{{ route('shop.authorize', $order->token) }}" class="gp-shop-pay__form">
                @csrf
                <label class="gp-shop-field"><span>{{ __('Code de paiement', [], $locale) }}</span>
                    <input type="text" name="otp" required inputmode="numeric" autocomplete="one-time-code" maxlength="12"></label>
                <button type="submit" class="gp-btn gp-btn-md">{{ __('Valider le paiement', [], $locale) }}</button>
            </form>
        @else
            @if ($step === 'processing')
                <p>{{ __('Code transmis : le paiement est en cours de validation.', [], $locale) }}</p>
            @elseif (! empty($attempt['url']))
                <p><a class="gp-btn gp-btn-md" href="{{ $attempt['url'] }}">{{ __('Ouvrir la page de paiement', [], $locale) }}</a></p>
            @elseif (! empty($attempt['ussd']))
                <p>{{ __('Une demande de paiement a été envoyée au :phone. Validez-la sur votre téléphone (ou composez :code si elle n’arrive pas), puis cliquez sur « J’ai payé : vérifier ».', ['phone' => $attempt['phone'], 'code' => $attempt['ussd']], $locale) }}</p>
            @else
                <p>{{ __('Une demande de paiement a été envoyée au :phone. Validez-la sur votre téléphone.', ['phone' => $attempt['phone']], $locale) }}</p>
            @endif
            <p><a class="gp-btn gp-btn-md" href="{{ \App\Site\Permalinks::order($order) }}?paiement=retour#paiement">{{ __('J’ai payé : vérifier', [], $locale) }}</a></p>
        @endif
    </div>
@elseif (! $operators)
    <p>{{ __('Le paiement en ligne est indisponible pour le moment.', [], $locale) }}</p>
@else
    @if (($attempt['state'] ?? null) === 'failed' && ! session('shop_error'))
        <p class="gp-shop-flash is-error" role="alert">{{ __('Le dernier paiement a échoué. Vous pouvez réessayer.', [], $locale) }}</p>
    @endif
    @php($selected = old('operator', isset($attempt['operator']) ? $attempt['country'].'|'.$attempt['operator'] : null))
    <form method="post" action="{{ route('shop.pay', $order->token) }}" class="gp-shop-pay__form">
        @csrf
        <p>{{ __('Votre commande attend son paiement.', [], $locale) }}</p>
        <label class="gp-shop-field"><span>{{ __('Opérateur', [], $locale) }}</span>
            <select name="operator" required>
                <option value="">{{ __('Choisir…', [], $locale) }}</option>
                @foreach ($operators as $country => $group)
                    <optgroup label="{{ $group['name'] }}">
                        @foreach ($group['operators'] as $code => $name)
                            <option value="{{ $country }}|{{ $code }}" @selected($selected === $country.'|'.$code)>{{ $name }}</option>
                        @endforeach
                    </optgroup>
                @endforeach
            </select></label>
        <label class="gp-shop-field"><span>{{ __('Numéro Mobile Money', [], $locale) }}</span>
            <input type="tel" name="phone" value="{{ old('phone', $attempt['phone'] ?? $order->phone) }}" required maxlength="24" autocomplete="tel"></label>
        @if ($charge)<p class="gp-shop-note">{{ __('Le paiement se fait en :currency : :amount seront débités.', ['currency' => $charge[1], 'amount' => $amount], $locale) }}</p>@endif
        <button type="submit" class="gp-btn gp-btn-md">{{ __('Payer :amount', ['amount' => $amount], $locale) }}</button>
    </form>
@endif
