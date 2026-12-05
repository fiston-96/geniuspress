@extends('layouts.admin')
@php($editing = $supplier->exists)
@section('title', $editing ? $supplier->name : __('Nouveau fournisseur'))
@section('content')
    <a href="{{ route('admin.shop.suppliers.index') }}" class="text-sm text-slate-500 hover:text-night">← {{ __('Fournisseurs') }}</a>
    <h1 class="mt-2 text-2xl font-semibold tracking-tight text-night">{{ $editing ? $supplier->name : __('Nouveau fournisseur') }}</h1>
    @include('admin.shop.partials.errors')

    <div class="mt-6 grid grid-cols-1 gap-6 xl:grid-cols-[minmax(0,1fr)_24rem]">
        <form method="POST" action="{{ $editing ? route('admin.shop.suppliers.update', $supplier) : route('admin.shop.suppliers.store') }}" class="space-y-6">
            @csrf
            @if ($editing) @method('PUT') @endif
            @if (request()->boolean('achat'))<input type="hidden" name="return_to_purchase" value="1">@endif
            <section class="grid gap-4 rounded-2xl border border-line bg-white p-6 sm:grid-cols-2">
                <label class="block text-sm font-medium text-night sm:col-span-2">{{ __('Nom') }}
                    <input name="name" value="{{ old('name', $supplier->name) }}" required maxlength="150" class="mt-1 block w-full rounded-lg border border-line px-3 py-2 text-sm font-normal">
                </label>
                <label class="block text-sm font-medium text-night">{{ __('Personne à contacter') }}
                    <input name="contact_name" value="{{ old('contact_name', $supplier->contact_name) }}" maxlength="120" class="mt-1 block w-full rounded-lg border border-line px-3 py-2 text-sm font-normal">
                </label>
                <label class="block text-sm font-medium text-night">{{ __('Téléphone') }}
                    <input name="phone" value="{{ old('phone', $supplier->phone) }}" maxlength="40" class="mt-1 block w-full rounded-lg border border-line px-3 py-2 text-sm font-normal">
                </label>
                <label class="block text-sm font-medium text-night">{{ __('Adresse e-mail') }}
                    <input type="email" name="email" value="{{ old('email', $supplier->email) }}" maxlength="190" class="mt-1 block w-full rounded-lg border border-line px-3 py-2 text-sm font-normal">
                </label>
                <label class="block text-sm font-medium text-night">{{ __('Numéro fiscal (NIF, RCCM…)') }}
                    <input name="tax_id" value="{{ old('tax_id', $supplier->tax_id) }}" maxlength="60" class="mt-1 block w-full rounded-lg border border-line px-3 py-2 text-sm font-normal">
                </label>
                <label class="block text-sm font-medium text-night sm:col-span-2">{{ __('Adresse') }}
                    <input name="address" value="{{ old('address', $supplier->address) }}" maxlength="255" class="mt-1 block w-full rounded-lg border border-line px-3 py-2 text-sm font-normal">
                </label>
                <label class="block text-sm font-medium text-night sm:col-span-2">{{ __('Note') }}
                    <textarea name="note" rows="3" maxlength="2000" class="mt-1 block w-full rounded-lg border border-line px-3 py-2 text-sm font-normal">{{ old('note', $supplier->note) }}</textarea>
                </label>
                @if ($editing)
                    <label class="flex items-center gap-2 text-sm sm:col-span-2"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $supplier->is_active))>{{ __('Fournisseur actif (proposé dans les achats)') }}</label>
                @endif
            </section>
            <button class="rounded-lg bg-brand-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-brand-700">{{ __('Enregistrer') }}</button>
        </form>

        @if ($editing)
            <aside class="space-y-6">
                <section class="rounded-2xl border border-line bg-white p-6">
                    <p class="text-xs font-medium uppercase tracking-wide text-slate-500">{{ __('Reste dû') }}</p>
                    <p class="mt-1 text-2xl font-semibold text-night">{{ \App\Commerce\Money::format($balance) }}</p>
                    @can('shop.purchases')
                        <a href="{{ route('admin.shop.purchases.create', ['fournisseur' => $supplier->id]) }}" class="mt-4 inline-flex items-center gap-2 rounded-lg border border-line px-3 py-2 text-sm font-medium text-night hover:bg-paper"><x-icon name="truck" class="h-4 w-4" />{{ __('Nouvel achat') }}</a>
                    @endcan
                </section>
                <section class="rounded-2xl border border-line bg-white p-6">
                    <h2 class="text-sm font-semibold text-night">{{ __('Derniers achats') }}</h2>
                    @forelse ($purchases as $purchase)
                        <a href="{{ route('admin.shop.purchases.show', $purchase) }}" class="mt-2 flex items-center justify-between rounded-lg px-2 py-1.5 text-sm hover:bg-paper">
                            <span>{{ $purchase->number }} <span class="text-xs text-slate-500">{{ $purchase->created_at?->format('d/m/Y') }}</span></span>
                            <span class="tabular-nums">{{ \App\Commerce\Money::format($purchase->total) }}</span>
                        </a>
                    @empty
                        <p class="mt-2 text-sm text-slate-500">{{ __('Aucun achat.') }}</p>
                    @endforelse
                </section>
            </aside>
        @endif
    </div>
@endsection
