@extends('layouts.admin')
@section('title', __('Réglages de la boutique'))
@section('content')
    <h1 class="text-2xl font-semibold tracking-tight text-night">{{ __('Réglages de la boutique') }}</h1>
    @include('admin.shop.partials.errors')

    <form method="POST" action="{{ route('admin.shop.settings.update') }}" class="mt-6 max-w-3xl space-y-6">
        @csrf @method('PUT')
        <section class="grid gap-4 rounded-2xl border border-line bg-white p-6 sm:grid-cols-2">
            <h2 class="text-sm font-semibold text-night sm:col-span-2">{{ __('Identité commerciale') }}</h2>
            <label class="block text-sm font-medium text-night">{{ __('Nom commercial') }}
                <input name="shop_name" value="{{ old('shop_name', $settings['shop_name'] ?? '') }}" required maxlength="120" class="mt-1 block w-full rounded-lg border border-line px-3 py-2 text-sm font-normal">
            </label>
            <label class="block text-sm font-medium text-night">{{ __('Devise') }}
                <select name="shop_currency" class="mt-1 block w-full rounded-lg border border-line px-3 py-2 text-sm font-normal">
                    @foreach ($currencies as $code)<option value="{{ $code }}" @selected(old('shop_currency', $settings['shop_currency'] ?? 'USD') === $code)>{{ $code }}</option>@endforeach
                </select>
            </label>
            <label class="block text-sm font-medium text-night">{{ __('Numéro fiscal (NIF, RCCM…)') }}
                <input name="shop_tax_id" value="{{ old('shop_tax_id', $settings['shop_tax_id'] ?? '') }}" maxlength="60" class="mt-1 block w-full rounded-lg border border-line px-3 py-2 text-sm font-normal">
            </label>
            <label class="block text-sm font-medium text-night">{{ __('Téléphone') }}
                <input name="shop_phone" value="{{ old('shop_phone', $settings['shop_phone'] ?? '') }}" maxlength="40" class="mt-1 block w-full rounded-lg border border-line px-3 py-2 text-sm font-normal">
            </label>
            <label class="block text-sm font-medium text-night sm:col-span-2">{{ __('Adresse') }}
                <input name="shop_address" value="{{ old('shop_address', $settings['shop_address'] ?? '') }}" maxlength="255" class="mt-1 block w-full rounded-lg border border-line px-3 py-2 text-sm font-normal">
            </label>
            <label class="block text-sm font-medium text-night sm:col-span-2">{{ __('Mention en bas des tickets et factures') }}
                <textarea name="shop_footer" rows="2" maxlength="500" class="mt-1 block w-full rounded-lg border border-line px-3 py-2 text-sm font-normal">{{ old('shop_footer', $settings['shop_footer'] ?? '') }}</textarea>
            </label>
        </section>

        <section class="rounded-2xl border border-line bg-white p-6">
            <h2 class="text-sm font-semibold text-night">{{ __('Taxes') }}</h2>
            <p class="mt-1 text-xs text-slate-500">{{ __('Taux proposés sur les produits et les achats (par exemple « TVA 16 % »). Laissez vide si vous ne facturez pas de taxe.') }}</p>
            <div class="mt-3 space-y-2">
                @foreach (array_pad(old('taxes', $taxes), max(3, count($taxes) + 1), ['name' => '', 'rate' => '']) as $i => $tax)
                    <div class="flex gap-2">
                        <input name="taxes[{{ $i }}][name]" value="{{ $tax['name'] }}" maxlength="40" placeholder="{{ __('Nom') }}" aria-label="{{ __('Nom de la taxe') }}" class="flex-1 rounded-lg border border-line px-3 py-2 text-sm">
                        <input name="taxes[{{ $i }}][rate]" value="{{ $tax['rate'] }}" type="number" step="0.01" min="0" max="100" placeholder="%" aria-label="{{ __('Taux (%)') }}" class="w-28 rounded-lg border border-line px-3 py-2 text-sm">
                    </div>
                @endforeach
            </div>
        </section>

        <section class="grid grid-cols-1 gap-4 rounded-2xl border border-line bg-white p-6 sm:grid-cols-2">
            <h2 class="text-sm font-semibold text-night sm:col-span-2">{{ __('Ventes et caisse') }}</h2>
            <label class="flex items-start gap-2 text-sm sm:col-span-2">
                <input type="hidden" name="shop_prices_include_tax" value="0">
                <input type="checkbox" name="shop_prices_include_tax" value="1" @checked(old('shop_prices_include_tax', $settings['shop_prices_include_tax'] ?? true)) class="mt-0.5">
                <span><span class="font-medium text-night">{{ __('Prix de vente taxes comprises') }}</span><br><span class="text-xs text-slate-500">{{ __('Décochez si vos prix sont hors taxe : la taxe s’ajoute alors au prix.') }}</span></span>
            </label>
            <label class="flex items-start gap-2 text-sm sm:col-span-2">
                <input type="hidden" name="shop_negative_stock" value="0">
                <input type="checkbox" name="shop_negative_stock" value="1" @checked(old('shop_negative_stock', $settings['shop_negative_stock'] ?? false)) class="mt-0.5">
                <span><span class="font-medium text-night">{{ __('Vendre même sans stock suffisant') }}</span><br><span class="text-xs text-slate-500">{{ __('Le stock peut devenir négatif ; à régulariser par un achat ou un inventaire.') }}</span></span>
            </label>
            <label class="block min-w-0 text-sm font-medium text-night">{{ __('Remise maximale sans gérant (%)') }}
                <input type="number" name="shop_max_discount" value="{{ old('shop_max_discount', $settings['shop_max_discount'] ?? 10) }}" min="0" max="100" step="0.01" class="mt-1 block w-full rounded-lg border border-line px-3 py-2 text-sm font-normal">
            </label>
            <label class="block min-w-0 text-sm font-medium text-night">{{ __('Délai de paiement des factures (jours)') }}
                <input type="number" name="shop_due_days" value="{{ old('shop_due_days', $settings['shop_due_days'] ?? 30) }}" min="0" max="365" class="mt-1 block w-full rounded-lg border border-line px-3 py-2 text-sm font-normal">
            </label>
        </section>

        <section class="grid grid-cols-1 gap-4 rounded-2xl border border-line bg-white p-6 sm:grid-cols-2">
            <div class="sm:col-span-2">
                <h2 class="text-sm font-semibold text-night">{{ __('Options') }}</h2>
                <p class="mt-1 text-xs text-slate-500">{{ __('Activez seulement ce dont votre commerce a besoin : une option inactive n’ajoute aucun champ ni écran. Vos données sont gardées si vous la désactivez.') }}</p>
            </div>
            @php($features = old('shop_features', $settings['shop_features'] ?? []))
            @foreach (\App\Commerce\Commerce::featureLabels() as $key => [$label, $help])
                <label class="flex items-start gap-2 text-sm sm:col-span-2">
                    <input type="checkbox" name="shop_features[]" value="{{ $key }}" @checked(in_array($key, (array) $features, true)) class="mt-0.5">
                    <span><span class="font-medium text-night">{{ $label }}</span><br><span class="text-xs text-slate-500">{{ $help }}</span></span>
                </label>
            @endforeach
            <label class="block min-w-0 text-sm font-medium text-night">{{ __('Seconde devise') }}
                <select name="shop_second_currency" class="mt-1 block w-full rounded-lg border border-line px-3 py-2 text-sm font-normal">
                    <option value="">—</option>
                    @foreach ($currencies as $code)<option value="{{ $code }}" @selected(old('shop_second_currency', $settings['shop_second_currency'] ?? '') === $code)>{{ $code }}</option>@endforeach
                </select>
            </label>
            <label class="block min-w-0 text-sm font-medium text-night">{{ __('Taux du jour (seconde devise pour 1 :currency)', ['currency' => \App\Commerce\Commerce::currency()]) }}
                <input type="number" name="shop_exchange_rate" value="{{ old('shop_exchange_rate', $settings['shop_exchange_rate'] ?? '') }}" min="0" step="any" class="mt-1 block w-full rounded-lg border border-line px-3 py-2 text-sm font-normal">
            </label>
            <label class="block min-w-0 text-sm font-medium text-night">{{ __('Alerte avant péremption (jours)') }}
                <input type="number" name="shop_expiry_days" value="{{ old('shop_expiry_days', $settings['shop_expiry_days'] ?? 30) }}" min="1" max="365" class="mt-1 block w-full rounded-lg border border-line px-3 py-2 text-sm font-normal">
            </label>
            <fieldset class="grid grid-cols-1 gap-4 rounded-xl bg-paper p-4 sm:col-span-2 sm:grid-cols-3">
                <legend class="sr-only">{{ __('Fidélité') }}</legend>
                <p class="text-sm font-medium text-night sm:col-span-3">{{ __('Fidélité') }}<span class="block text-xs font-normal text-slate-500">{{ __('Exemple : 1 point par tranche de 10 achetés, 1 point = 0,10 de remise, soit 1 % rendu au client.') }}</span></p>
                <label class="block min-w-0 text-sm font-medium text-night">{{ __('Achat pour 1 point (:currency)', ['currency' => \App\Commerce\Commerce::currency()]) }}
                    <input type="number" name="shop_loyalty_amount" value="{{ old('shop_loyalty_amount', \App\Commerce\Loyalty::amount()) }}" min="0" step="any" class="mt-1 block w-full rounded-lg border border-line px-3 py-2 text-sm font-normal bg-white">
                </label>
                <label class="block min-w-0 text-sm font-medium text-night">{{ __('Remise pour 1 point (:currency)', ['currency' => \App\Commerce\Commerce::currency()]) }}
                    <input type="number" name="shop_loyalty_value" value="{{ old('shop_loyalty_value', \App\Commerce\Loyalty::value()) }}" min="0" step="any" class="mt-1 block w-full rounded-lg border border-line px-3 py-2 text-sm font-normal bg-white">
                </label>
                <label class="block min-w-0 text-sm font-medium text-night">{{ __('Utilisables à partir de (points)') }}
                    <input type="number" name="shop_loyalty_min" value="{{ old('shop_loyalty_min', \App\Commerce\Loyalty::minimum()) }}" min="0" step="1" class="mt-1 block w-full rounded-lg border border-line px-3 py-2 text-sm font-normal bg-white">
                </label>
            </fieldset>
        </section>

        @if (auth()->user()->isAdmin())
            <label class="flex items-start gap-3 rounded-2xl border border-line bg-white p-6 text-sm">
                <input type="hidden" name="commerce_enabled" value="0">
                <input type="checkbox" name="commerce_enabled" value="1" checked class="mt-0.5">
                <span><span class="font-medium text-night">{{ __('Boutique activée') }}</span><br><span class="text-xs text-slate-500">{{ __('Décochez pour masquer la boutique. Ses données sont conservées.') }}</span></span>
            </label>
        @endif

        <button class="rounded-lg bg-brand-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-brand-700">{{ __('Enregistrer') }}</button>
    </form>

    <section class="mt-10 max-w-3xl">
        <h2 class="text-lg font-semibold text-night">{{ __('Magasins et dépôts') }}</h2>
        <p class="mt-1 text-sm text-slate-500">{{ __('Chaque magasin ou dépôt a son propre stock. Un magasin désactivé disparaît des listes mais garde son historique.') }}</p>
        <div class="mt-4 space-y-3">
            @foreach ($locations as $location)
                <form method="POST" action="{{ route('admin.shop.locations.update', $location) }}" class="grid gap-2 rounded-xl border border-line bg-white p-4 sm:grid-cols-2 xl:grid-cols-[minmax(0,1fr)_9rem_minmax(0,1fr)_9rem_auto] xl:items-center">
                    @csrf @method('PUT')
                    <input name="name" value="{{ $location->name }}" required maxlength="120" aria-label="{{ __('Nom') }}" class="min-w-0 rounded-lg border border-line px-3 py-2 text-sm">
                    <select name="type" aria-label="{{ __('Type') }}" class="min-w-0 rounded-lg border border-line px-3 py-2 text-sm">
                        @foreach (\App\Commerce\Models\Location::typeLabels() as $key => $label)<option value="{{ $key }}" @selected($location->type === $key)>{{ $label }}</option>@endforeach
                    </select>
                    <input name="address" value="{{ $location->address }}" maxlength="255" placeholder="{{ __('Adresse') }}" aria-label="{{ __('Adresse') }}" class="min-w-0 rounded-lg border border-line px-3 py-2 text-sm">
                    <input name="phone" value="{{ $location->phone }}" maxlength="40" placeholder="{{ __('Téléphone') }}" aria-label="{{ __('Téléphone') }}" class="min-w-0 rounded-lg border border-line px-3 py-2 text-sm">
                    <div class="flex items-center gap-2">
                        <label class="flex items-center gap-1.5 text-xs text-slate-600"><input type="checkbox" name="is_active" value="1" @checked($location->is_active)>{{ __('Actif') }}</label>
                        <button class="grid h-9 w-9 place-items-center rounded-lg text-slate-500 hover:bg-paper hover:text-night" title="{{ __('Enregistrer') }}" aria-label="{{ __('Enregistrer') }}"><x-icon name="check" /></button>
                    </div>
                </form>
            @endforeach
            <form method="POST" action="{{ route('admin.shop.locations.store') }}" class="grid gap-2 rounded-xl border border-dashed border-line bg-white/60 p-4 sm:grid-cols-2 xl:grid-cols-[minmax(0,1fr)_9rem_minmax(0,1fr)_9rem_auto] xl:items-center">
                @csrf
                <input name="name" required maxlength="120" placeholder="{{ __('Nouveau magasin ou dépôt') }}" aria-label="{{ __('Nom') }}" class="min-w-0 rounded-lg border border-line px-3 py-2 text-sm">
                <select name="type" aria-label="{{ __('Type') }}" class="min-w-0 rounded-lg border border-line px-3 py-2 text-sm">
                    @foreach (\App\Commerce\Models\Location::typeLabels() as $key => $label)<option value="{{ $key }}">{{ $label }}</option>@endforeach
                </select>
                <input name="address" maxlength="255" placeholder="{{ __('Adresse') }}" aria-label="{{ __('Adresse') }}" class="min-w-0 rounded-lg border border-line px-3 py-2 text-sm">
                <input name="phone" maxlength="40" placeholder="{{ __('Téléphone') }}" aria-label="{{ __('Téléphone') }}" class="min-w-0 rounded-lg border border-line px-3 py-2 text-sm">
                <button class="grid h-9 w-9 place-items-center rounded-lg bg-brand-600 text-white hover:bg-brand-700" title="{{ __('Ajouter') }}" aria-label="{{ __('Ajouter') }}"><x-icon name="plus" /></button>
            </form>
        </div>
    </section>

    <section class="mt-10 max-w-3xl">
        <h2 class="text-lg font-semibold text-night">{{ __('Caisses') }}</h2>
        <p class="mt-1 text-sm text-slate-500">{{ __('Une caisse par poste d’encaissement. Chacune s’ouvre avec un fond et se clôture avec le comptage des espèces.') }}</p>
        <div class="mt-4 space-y-3">
            @foreach ($registers as $register)
                <form method="POST" action="{{ route('admin.shop.registers.update', $register) }}" class="grid grid-cols-1 gap-2 rounded-xl border border-line bg-white p-4 sm:grid-cols-[minmax(0,1fr)_minmax(0,1fr)_auto] sm:items-center">
                    @csrf @method('PUT')
                    <input name="name" value="{{ $register->name }}" required maxlength="80" aria-label="{{ __('Nom') }}" class="min-w-0 rounded-lg border border-line px-3 py-2 text-sm">
                    <span class="min-w-0 truncate text-sm text-slate-600">{{ $register->location?->name }}@if ($register->openSession) · <span class="text-emerald-700">{{ __('ouverte') }}</span>@endif</span>
                    <div class="flex items-center gap-2">
                        <label class="flex items-center gap-1.5 text-xs text-slate-600"><input type="checkbox" name="is_active" value="1" @checked($register->is_active)>{{ __('Active') }}</label>
                        <button class="grid h-9 w-9 place-items-center rounded-lg text-slate-500 hover:bg-paper hover:text-night" title="{{ __('Enregistrer') }}" aria-label="{{ __('Enregistrer') }}"><x-icon name="check" /></button>
                    </div>
                </form>
            @endforeach
            <form method="POST" action="{{ route('admin.shop.registers.store') }}" class="grid grid-cols-1 gap-2 rounded-xl border border-dashed border-line bg-white/60 p-4 sm:grid-cols-[minmax(0,1fr)_minmax(0,1fr)_auto] sm:items-center">
                @csrf
                <input name="name" required maxlength="80" placeholder="{{ __('Nouvelle caisse') }}" aria-label="{{ __('Nom') }}" class="min-w-0 rounded-lg border border-line px-3 py-2 text-sm">
                <select name="location_id" aria-label="{{ __('Magasin') }}" class="min-w-0 rounded-lg border border-line px-3 py-2 text-sm">
                    @foreach ($locations->where('is_active', true) as $location)<option value="{{ $location->id }}">{{ $location->name }}</option>@endforeach
                </select>
                <button class="grid h-9 w-9 place-items-center rounded-lg bg-brand-600 text-white hover:bg-brand-700" title="{{ __('Ajouter') }}" aria-label="{{ __('Ajouter') }}"><x-icon name="plus" /></button>
            </form>
        </div>
    </section>
@endsection
