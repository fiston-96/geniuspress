@extends('layouts.admin')
@section('title', $coupon->exists ? $coupon->code : __('Nouveau code promo'))
@section('content')
    @php
        use App\Commerce\Models\Coupon;
        $input = 'mt-1 block w-full rounded-lg border border-line px-3 py-2 text-sm font-normal';
        $number = fn ($v) => (float) $v > 0 ? rtrim(rtrim(number_format((float) $v, 2, '.', ''), '0'), '.') : '';
    @endphp
    <a href="{{ route('admin.shop.coupons.index') }}" class="text-sm text-slate-500 hover:text-night">← {{ __('Codes promo') }}</a>
    <h1 class="mt-2 text-2xl font-semibold tracking-tight text-night">{{ $coupon->exists ? $coupon->code : __('Nouveau code promo') }}</h1>
    @include('admin.shop.partials.errors')

    <form method="POST" action="{{ $coupon->exists ? route('admin.shop.coupons.update', $coupon) : route('admin.shop.coupons.store') }}" class="mt-6 max-w-3xl space-y-6">
        @csrf
        @if ($coupon->exists) @method('PUT') @endif
        <section class="grid gap-4 rounded-2xl border border-line bg-white p-6 sm:grid-cols-3">
            <label class="block text-sm font-medium text-night">{{ __('Code') }}
                <input name="code" value="{{ old('code', $coupon->code) }}" required minlength="3" maxlength="30" pattern="[A-Za-z0-9_\-]+" autocomplete="off" placeholder="BIENVENUE10" class="{{ $input }} font-mono uppercase">
            </label>
            <label class="block text-sm font-medium text-night">{{ __('Avantage') }}
                <select name="kind" class="{{ $input }}" onchange="const v = document.getElementById('coupon-value'); v.hidden = this.value === 'shipping'; v.querySelector('input').disabled = v.hidden; v.querySelector('span').textContent = this.value === 'percent' ? '%' : @js(\App\Commerce\Commerce::currency());">
                    @foreach (Coupon::kindLabels() as $value => $label)<option value="{{ $value }}" @selected(old('kind', $coupon->kind) === $value)>{{ $label }}</option>@endforeach
                </select>
            </label>
            @php($kind = old('kind', $coupon->kind))
            <label id="coupon-value" class="block text-sm font-medium text-night" @if ($kind === Coupon::SHIPPING) hidden @endif>{{ __('Valeur') }} (<span>{{ $kind === Coupon::AMOUNT ? \App\Commerce\Commerce::currency() : '%' }}</span>)
                <input name="value" type="number" min="0.01" step="0.01" required value="{{ old('value', $number($coupon->value)) }}" class="{{ $input }}" @disabled($kind === Coupon::SHIPPING)>
            </label>
        </section>
        <section class="grid gap-4 rounded-2xl border border-line bg-white p-6 sm:grid-cols-2">
            <label class="block text-sm font-medium text-night">{{ __('Montant minimal du panier') }}
                <input name="min_total" type="number" min="0" step="0.01" value="{{ old('min_total', $number($coupon->min_total)) }}" placeholder="0" class="{{ $input }}">
            </label>
            <label class="block text-sm font-medium text-night">{{ __('Produits concernés') }}
                <select name="category_id" class="{{ $input }}">
                    <option value="">{{ __('Tout le catalogue') }}</option>
                    @foreach ($categories as $category)<option value="{{ $category->id }}" @selected((int) old('category_id', $coupon->category_id) === $category->id)>{{ $category->name }}</option>@endforeach
                </select>
            </label>
            <label class="block text-sm font-medium text-night">{{ __('Du') }}
                <input name="starts_at" type="date" value="{{ old('starts_at', $coupon->starts_at?->format('Y-m-d')) }}" class="{{ $input }}">
            </label>
            <label class="block text-sm font-medium text-night">{{ __('Au (dernier jour compris)') }}
                <input name="ends_at" type="date" value="{{ old('ends_at', $coupon->ends_at?->format('Y-m-d')) }}" class="{{ $input }}">
            </label>
            <label class="block text-sm font-medium text-night">{{ __('Utilisations au total') }}
                <input name="max_uses" type="number" min="1" step="1" value="{{ old('max_uses', $coupon->max_uses) }}" placeholder="{{ __('Sans limite') }}" class="{{ $input }}">
            </label>
            <label class="block text-sm font-medium text-night">{{ __('Utilisations par client') }}
                <input name="max_per_customer" type="number" min="1" step="1" value="{{ old('max_per_customer', $coupon->max_per_customer) }}" placeholder="{{ __('Sans limite') }}" class="{{ $input }}">
                <span class="mt-1 block text-xs font-normal text-slate-500">{{ __('Client reconnu par son e-mail ou son téléphone. Une commande annulée ne compte pas.') }}</span>
            </label>
            <label class="flex items-center gap-2 text-sm font-medium text-night sm:col-span-2">
                <input type="checkbox" name="is_active" value="1" @checked($errors->any() ? old('is_active') : $coupon->is_active) class="h-4 w-4 rounded border-line"> {{ __('Actif') }}
            </label>
        </section>
        <button class="rounded-lg bg-brand-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-brand-700">{{ __('Enregistrer') }}</button>
    </form>
    @if ($coupon->exists)
        <form method="POST" action="{{ route('admin.shop.coupons.destroy', $coupon) }}" class="mt-4" onsubmit="return confirm(@js(__('Supprimer ce code promo ? Les commandes passées gardent leur remise.')))">
            @csrf @method('DELETE')
            <button class="inline-grid h-9 w-9 place-items-center rounded-lg border border-red-200 bg-white text-red-700 hover:bg-red-50" title="{{ __('Supprimer') }}" aria-label="{{ __('Supprimer') }}"><x-icon name="trash-2" class="h-4 w-4" /></button>
        </form>
    @endif
@endsection
