@extends('layouts.admin')
@section('title', __('Vente en ligne'))
@section('content')
    @php
        $input = 'mt-1 block w-full rounded-lg border border-line px-3 py-2 text-sm font-normal';
        $methods = old('delivery_methods', $config['delivery_methods']);
        $methods = array_pad($methods, max(3, count($methods) + 1), ['name' => '', 'fee' => '', 'free_over' => '', 'note' => '']);
        $pickups = array_map('intval', (array) old('pickup_locations', $config['pickup_locations']));
    @endphp
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight text-night">{{ __('Vente en ligne') }}</h1>
            <p class="mt-1 text-sm text-slate-500">{{ __('Vos produits « visibles en ligne » se vendent sur le site, avec le même stock que la caisse.') }}</p>
        </div>
        <div class="flex flex-wrap gap-2">
        <a href="{{ route('admin.shop.coupons.index') }}" class="inline-flex items-center gap-2 rounded-lg border border-line bg-white px-4 py-2 text-sm font-medium text-night hover:bg-paper"><x-icon name="badge-percent" class="h-4 w-4" />{{ __('Codes promo') }}</a>
        @if ($config['enabled'])
            <a href="{{ $shopUrl }}" target="_blank" rel="noopener" class="inline-flex items-center gap-2 rounded-lg border border-line bg-white px-4 py-2 text-sm font-medium text-night hover:bg-paper"><x-icon name="eye" class="h-4 w-4" />{{ __('Voir la boutique') }}</a>
        @endif
        </div>
    </div>
    @include('admin.shop.partials.errors')
    @if (session('error'))<p class="mt-4 rounded-lg bg-red-50 px-4 py-3 text-sm text-red-700" role="alert">{{ session('error') }}</p>@endif

    <form method="POST" action="{{ route('admin.shop.online.update') }}" class="mt-6 max-w-3xl space-y-6">
        @csrf @method('PUT')
        <section class="grid gap-4 rounded-2xl border border-line bg-white p-6 sm:grid-cols-2">
            <label class="flex items-start gap-2 text-sm sm:col-span-2">
                <input type="hidden" name="enabled" value="0">
                <input type="checkbox" name="enabled" value="1" @checked(old('enabled', $config['enabled'])) class="mt-0.5">
                <span><span class="font-semibold text-night">{{ __('Ouvrir la boutique en ligne') }}</span><span class="block text-xs text-slate-500">{{ __('Catalogue, panier et commande sur le site ; widgets de la boutique dans le builder.') }}</span></span>
            </label>
            <label class="block text-sm font-medium text-night">{{ __('Magasin qui expédie les commandes') }}
                <select name="location_id" class="{{ $input }}">
                    @foreach ($locations as $location)<option value="{{ $location->id }}" @selected((int) old('location_id', $config['location_id']) === $location->id)>{{ $location->name }}</option>@endforeach
                </select>
                <span class="mt-1 block text-xs font-normal text-slate-500">{{ __('Son stock est affiché sur le site.') }}</span>
            </label>
            <label class="block text-sm font-medium text-night">{{ __('Commande minimale (:currency)', ['currency' => $currency]) }}
                <input type="number" name="min_order" value="{{ old('min_order', $config['min_order'] ?: '') }}" min="0" step="0.01" class="{{ $input }}">
            </label>
            <label class="block text-sm font-medium text-night">{{ __('Délai de paiement en ligne (heures)') }}
                <input type="number" name="unpaid_hours" value="{{ old('unpaid_hours', $config['unpaid_hours']) }}" min="1" max="720" class="{{ $input }}">
                <span class="mt-1 block text-xs font-normal text-slate-500">{{ __('Une commande à payer en ligne, toujours impayée après ce délai, est annulée et son stock libéré. Un paiement arrivé plus tard reste au crédit du client.') }}</span>
            </label>
            <label class="block text-sm font-medium text-night">{{ __('Produits par page') }}
                <input type="number" name="per_page" value="{{ old('per_page', $config['per_page']) }}" min="4" max="48" class="{{ $input }}">
            </label>
            <div class="grid grid-cols-3 gap-3">
                <label class="block text-sm font-medium text-night">{{ __('Cartes des produits') }}
                    <select name="style" class="{{ $input }}">
                        @foreach (['shadow' => __('Ombre'), 'border' => __('Bordure'), 'flat' => __('Simple')] as $value => $label)<option value="{{ $value }}" @selected(old('style', $config['style']) === $value)>{{ $label }}</option>@endforeach
                    </select>
                </label>
                <label class="block text-sm font-medium text-night">{{ __('Photos') }}
                    <select name="ratio" class="{{ $input }}">
                        @foreach (['1:1' => __('Carré'), '4:3' => __('Paysage'), '3:4' => __('Portrait')] as $value => $label)<option value="{{ $value }}" @selected(old('ratio', $config['ratio']) === $value)>{{ $label }}</option>@endforeach
                    </select>
                </label>
                <label class="block text-sm font-medium text-night">{{ __('Arrondi (px)') }}
                    <input type="number" name="radius" value="{{ old('radius', $config['radius']) }}" min="0" max="40" class="{{ $input }}">
                </label>
            </div>
            <div class="flex flex-wrap gap-x-6 gap-y-2">
                @foreach (['favorites' => __('Favoris (cœur sur chaque produit)'), 'compare' => __('Comparaison de produits')] as $key => $label)
                    <label class="flex items-center gap-2 text-sm font-medium text-night"><input type="checkbox" name="{{ $key }}" value="1" @checked($errors->any() ? old($key) : $config[$key]) class="h-4 w-4 rounded border-line"> {{ $label }}</label>
                @endforeach
            </div>
        </section>

        <section class="rounded-2xl border border-line bg-white p-6">
            <label class="flex items-start gap-2 text-sm">
                <input type="hidden" name="delivery" value="0">
                <input type="checkbox" name="delivery" value="1" @checked(old('delivery', $config['delivery'])) class="mt-0.5">
                <span class="font-semibold text-night">{{ __('Livraison') }}</span>
            </label>
            <p class="mt-1 text-xs text-slate-500">{{ __('Modes proposés au client, avec leurs frais. « Gratuit dès » : livraison offerte à partir de ce montant.') }}</p>
            <div class="mt-3 space-y-2">
                @foreach ($methods as $i => $method)
                    <div class="grid gap-2 sm:grid-cols-[1.4fr_.7fr_.7fr_1.4fr]">
                        <input name="delivery_methods[{{ $i }}][name]" value="{{ $method['name'] }}" maxlength="80" placeholder="{{ __('Ex. : Livraison en ville') }}" aria-label="{{ __('Nom du mode de livraison') }}" class="rounded-lg border border-line px-3 py-2 text-sm">
                        <input type="number" name="delivery_methods[{{ $i }}][fee]" value="{{ $method['fee'] }}" min="0" step="0.01" placeholder="{{ __('Frais') }}" aria-label="{{ __('Frais') }}" class="rounded-lg border border-line px-3 py-2 text-sm">
                        <input type="number" name="delivery_methods[{{ $i }}][free_over]" value="{{ $method['free_over'] ?: '' }}" min="0" step="0.01" placeholder="{{ __('Gratuit dès') }}" aria-label="{{ __('Gratuit dès') }}" class="rounded-lg border border-line px-3 py-2 text-sm">
                        <input name="delivery_methods[{{ $i }}][note]" value="{{ $method['note'] }}" maxlength="160" placeholder="{{ __('Délai, zones…') }}" aria-label="{{ __('Précision') }}" class="rounded-lg border border-line px-3 py-2 text-sm">
                    </div>
                @endforeach
            </div>
        </section>

        <section class="rounded-2xl border border-line bg-white p-6">
            <label class="flex items-start gap-2 text-sm">
                <input type="hidden" name="pickup" value="0">
                <input type="checkbox" name="pickup" value="1" @checked(old('pickup', $config['pickup'])) class="mt-0.5">
                <span class="font-semibold text-night">{{ __('Retrait en magasin') }}</span>
            </label>
            <p class="mt-1 text-xs text-slate-500">{{ __('La commande sort alors du stock du magasin choisi par le client.') }}</p>
            <div class="mt-3 flex flex-wrap gap-3">
                @foreach ($locations as $location)
                    <label class="flex items-center gap-2 rounded-lg border border-line px-3 py-2 text-sm"><input type="checkbox" name="pickup_locations[]" value="{{ $location->id }}" @checked(in_array($location->id, $pickups, true))>{{ $location->name }}</label>
                @endforeach
            </div>
        </section>

        <section class="space-y-4 rounded-2xl border border-line bg-white p-6">
            <h2 class="text-sm font-semibold text-night">{{ __('Paiement') }}</h2>
            <label class="flex items-start gap-2 text-sm">
                <input type="hidden" name="cod" value="0">
                <input type="checkbox" name="cod" value="1" @checked(old('cod', $config['cod'])) class="mt-0.5">
                <span>{{ __('Paiement à la livraison ou au retrait') }}</span>
            </label>
            <div>
                <label class="flex items-start gap-2 text-sm">
                    <input type="hidden" name="manual" value="0">
                    <input type="checkbox" name="manual" value="1" @checked(old('manual', $config['manual'])) class="mt-0.5">
                    <span>{{ __('Virement ou Mobile Money (vous confirmez la réception)') }}</span>
                </label>
                <textarea name="manual_instructions" rows="3" maxlength="1000" placeholder="{{ __('Ex. : Mobile Money +000 000 000 000 (Ma Boutique) · Banque : IBAN…') }}" aria-label="{{ __('Instructions de paiement') }}" class="{{ $input }}">{{ old('manual_instructions', $config['manual_instructions']) }}</textarea>
            </div>

            <h3 class="pt-2 text-sm font-semibold text-night">{{ __('Paiement en ligne') }}</h3>
            <p class="text-xs text-slate-500">{{ __('Ouvrez un compte chez le prestataire de votre choix et collez ses clés, d’abord celles de test. Elles sont chiffrées et ne sont jamais réaffichées. CinetPay passe par GeniusPress, sans clé, après acceptation de votre demande.') }}</p>
            @foreach ($gateways as $key => $g)
                <div class="rounded-xl border border-line p-4">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <label class="flex items-center gap-2 text-sm font-semibold text-night">
                            <input type="hidden" name="gateways[{{ $key }}][enabled]" value="0">
                            <input type="checkbox" name="gateways[{{ $key }}][enabled]" value="1" @checked($g['values']['enabled'])>
                            {{ $g['gateway']->name() }}
                        </label>
                        @if ($g['ready'] && $g['testing'])
                            <span class="rounded-full bg-amber-50 px-2 py-0.5 text-xs font-medium text-amber-800">{{ __('Clés de test : aucun argent réel') }}</span>
                        @elseif ($g['ready'])
                            <span class="rounded-full bg-emerald-50 px-2 py-0.5 text-xs font-medium text-emerald-800">{{ __('Prêt') }}</span>
                        @elseif (! $g['charged'])
                            <span class="rounded-full bg-amber-50 px-2 py-0.5 text-xs font-medium text-amber-800">{{ __('N’accepte pas :currency', ['currency' => $currency]) }}</span>
                        @endif
                    </div>
                    @if ($g['progress'])
                        <p class="mt-2 text-sm text-slate-600">{{ $g['progress']['message'] }}</p>
                        @if ($g['progress']['url'])<a href="{{ $g['progress']['url'] }}" @if ($g['progress']['status'] !== 'disconnected') target="_blank" rel="noopener" @endif class="mt-2 inline-flex items-center gap-1.5 text-sm font-medium text-brand-700 hover:underline">{{ $g['progress']['action'] }}<x-icon name="arrow-up-right" class="h-4 w-4" /></a>@endif
                    @endif
                    <div @class(['mt-3 grid gap-3 sm:grid-cols-2', 'hidden' => $g['progress']])>
                        @foreach ($g['gateway']->fields() as $field => [$label, $secret])
                            <label class="block text-sm font-medium text-night">{{ $label }}
                                <input name="gateways[{{ $key }}][{{ $field }}]" @if ($secret) type="password" autocomplete="new-password" placeholder="{{ $g['values'][$field] ? __('Enregistrée (:hint) — laisser vide pour garder', ['hint' => $g['values'][$field]]) : '' }}" @else value="{{ $g['values'][$field] }}" @endif class="{{ $input }}">
                            </label>
                        @endforeach
                    </div>
                    @if ($g['charged'] && $g['charged'] !== $currency)
                        <p class="mt-2 text-xs text-slate-500">{{ __('Vos clients paient en :currency, au taux du jour de la double devise.', ['currency' => $g['charged']]) }}</p>
                    @elseif (! $g['charged'] && in_array($key, ['cinetpay', 'monerails'], true))
                        <p class="mt-2 text-xs text-slate-500">{{ __('Encaisse en :currencies. Pour l’utiliser, activez la double devise dans les réglages de la boutique avec l’une de ces devises et son taux.', ['currencies' => implode(', ', $g['gateway']->currencies())]) }}</p>
                    @endif
                    @unless ($g['progress'])<p class="mt-2 text-xs text-slate-500">{{ __('Adresse de notification à déclarer chez le prestataire :') }} <code class="select-all">{{ $webhook($key) }}</code></p>@endunless
                </div>
            @endforeach
        </section>

        <div class="flex justify-end">
            <button class="rounded-lg bg-brand-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-brand-700">{{ __('Enregistrer') }}</button>
        </div>
    </form>
@endsection
