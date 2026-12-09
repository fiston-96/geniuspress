@extends('layouts.admin')
@php($editing = $customer->exists)
@section('title', $editing ? $customer->name : __('Nouveau client'))
@section('content')
    <a href="{{ $editing ? route('admin.shop.customers.show', $customer) : route('admin.shop.customers.index') }}" class="text-sm text-slate-500 hover:text-night">← {{ $editing ? $customer->name : __('Clients') }}</a>
    <h1 class="mt-2 text-2xl font-semibold tracking-tight text-night">{{ $editing ? __('Modifier le client') : __('Nouveau client') }}</h1>
    @include('admin.shop.partials.errors')
    <form method="POST" action="{{ $editing ? route('admin.shop.customers.update', $customer) : route('admin.shop.customers.store') }}" class="mt-6 max-w-3xl space-y-6">
        @csrf
        @if ($editing) @method('PUT') @endif
        <section class="grid grid-cols-1 gap-4 rounded-2xl border border-line bg-white p-6 sm:grid-cols-2">
            <label class="block text-sm font-medium text-night sm:col-span-2">{{ __('Nom ou raison sociale') }}
                <input name="name" value="{{ old('name', $customer->name) }}" required maxlength="150" class="mt-1 block w-full rounded-lg border border-line px-3 py-2 text-sm font-normal">
            </label>
            <label class="block text-sm font-medium text-night">{{ __('Téléphone') }}
                <input name="phone" value="{{ old('phone', $customer->phone) }}" maxlength="40" class="mt-1 block w-full rounded-lg border border-line px-3 py-2 text-sm font-normal">
            </label>
            <label class="block text-sm font-medium text-night">{{ __('Adresse e-mail') }}
                <input type="email" name="email" value="{{ old('email', $customer->email) }}" maxlength="190" class="mt-1 block w-full rounded-lg border border-line px-3 py-2 text-sm font-normal">
            </label>
            <label class="block text-sm font-medium text-night sm:col-span-2">{{ __('Adresse') }}
                <input name="address" value="{{ old('address', $customer->address) }}" maxlength="255" class="mt-1 block w-full rounded-lg border border-line px-3 py-2 text-sm font-normal">
            </label>
            <label class="block text-sm font-medium text-night">{{ __('Numéro fiscal (NIF, RCCM…)') }}
                <input name="tax_id" value="{{ old('tax_id', $customer->tax_id) }}" maxlength="60" class="mt-1 block w-full rounded-lg border border-line px-3 py-2 text-sm font-normal">
            </label>
            @can('shop.finance')
            <label class="block text-sm font-medium text-night">{{ __('Plafond de crédit') }}
                <input type="number" name="credit_limit" value="{{ old('credit_limit', $customer->credit_limit) }}" min="0" step="0.01" placeholder="{{ __('Sans plafond') }}" class="mt-1 block w-full rounded-lg border border-line px-3 py-2 text-sm font-normal">
                <span class="mt-1 block text-xs font-normal text-slate-500">{{ __('Vide : sans plafond. 0 : jamais à crédit. Au-delà, seul un gérant peut accepter la vente.') }}</span>
            </label>
            @else
                <p class="text-sm font-medium text-night">{{ __('Plafond de crédit') }}<span class="mt-1 block font-normal text-slate-600">{{ $customer->credit_limit === null ? __('Sans plafond') : \App\Commerce\Money::format($customer->credit_limit) }}</span><span class="mt-1 block text-xs font-normal text-slate-500">{{ __('Fixé par un gérant ou un comptable.') }}</span></p>
            @endcan
            @if ($priceLists)
                <label class="block text-sm font-medium text-night">{{ __('Tarif') }}
                    <select name="price_list_id" class="mt-1 block w-full rounded-lg border border-line px-3 py-2 text-sm font-normal">
                        <option value="">{{ __('Tarif par défaut') }}</option>
                        @foreach ($priceLists as $list)
                            <option value="{{ $list->id }}" @selected((int) old('price_list_id', $customer->price_list_id) === $list->id)>{{ $list->name }}{{ $list->is_active ? '' : ' ('.__('inactif').')' }}</option>
                        @endforeach
                    </select>
                </label>
            @endif
            <label class="block text-sm font-medium text-night sm:col-span-2">{{ __('Note') }}
                <textarea name="note" rows="3" maxlength="2000" class="mt-1 block w-full rounded-lg border border-line px-3 py-2 text-sm font-normal">{{ old('note', $customer->note) }}</textarea>
            </label>
            @if ($editing)
                <label class="flex items-center gap-2 text-sm sm:col-span-2"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $customer->is_active))>{{ __('Client actif (proposé en caisse et sur les factures)') }}</label>
            @endif
        </section>
        <button class="rounded-lg bg-brand-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-brand-700">{{ __('Enregistrer') }}</button>
    </form>
@endsection
