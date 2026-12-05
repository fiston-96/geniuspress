@extends('layouts.admin')
@php($editing = $sale->exists)
@php($quote = $sale->type === \App\Commerce\Models\Sale::QUOTE)
@php($title = $editing ? ($quote ? __('Modifier le devis') : __('Modifier la facture')) : ($quote ? __('Nouveau devis') : __('Nouvelle facture')))
@section('title', $title)
@section('content')
    <a href="{{ $editing ? route('admin.shop.sales.show', $sale) : route('admin.shop.sales.index') }}" class="text-sm text-slate-500 hover:text-night">← {{ $editing ? __('Brouillon') : __('Ventes') }}</a>
    <h1 class="mt-2 text-2xl font-semibold tracking-tight text-night">{{ $title }}</h1>
    <div class="mt-6">@include('admin.shop.partials.errors')</div>
    @php($forced = \App\Commerce\Commerce::locationOf(auth()->user()))
    <form method="POST" action="{{ $editing ? route('admin.shop.sales.update', $sale) : route('admin.shop.sales.store') }}" class="space-y-6">
        @csrf
        @if ($editing) @method('PUT') @else <input type="hidden" name="type" value="{{ $sale->type }}"> @endif
        <section class="grid grid-cols-1 gap-4 rounded-2xl border border-line bg-white p-6 sm:grid-cols-2 lg:grid-cols-3">
            <div class="relative min-w-0 text-sm font-medium text-night sm:col-span-2 lg:col-span-1" data-customer-picker
                 data-search="{{ route('admin.shop.customers.search') }}" data-create="{{ route('admin.shop.customers.quick') }}">
                <label for="customer-search">{{ __('Client') }}</label>
                <input type="hidden" name="customer_id" value="{{ old('customer_id', $customer['id'] ?? '') }}" data-customer-id>
                <div class="mt-1 flex gap-2">
                    <input id="customer-search" type="search" autocomplete="off" value="{{ $customer['name'] ?? '' }}" placeholder="{{ $quote ? __('Nom ou téléphone (facultatif)') : __('Nom ou téléphone') }}" data-customer-search
                           class="min-w-0 flex-1 rounded-lg border border-line px-3 py-2 text-sm font-normal">
                    <button type="button" data-customer-new class="grid h-10 w-10 shrink-0 place-items-center rounded-lg border border-line text-slate-500 hover:bg-paper hover:text-night" title="{{ __('Nouveau client') }}" aria-label="{{ __('Nouveau client') }}"><x-icon name="user-plus" class="h-4 w-4" /></button>
                </div>
                <p data-customer-info class="mt-1 text-xs font-normal text-slate-500">@if ($customer && $customer['balance'] > 0){{ __('Doit déjà :amount', ['amount' => \App\Commerce\Money::format($customer['balance'])]) }}@endif</p>
                <ul data-customer-results hidden class="absolute z-20 mt-1 max-h-72 w-full overflow-auto rounded-xl border border-line bg-white py-1 text-sm font-normal shadow-lg"></ul>
                <template data-customer-texts>
                    <span data-k="none">{{ __('Aucun client trouvé.') }}</span>
                    <span data-k="owes">{{ __('Doit déjà') }}</span>
                    <span data-k="ask">{{ __('Nom du nouveau client') }}</span>
                    <span data-k="phone">{{ __('Téléphone (facultatif)') }}</span>
                </template>
            </div>
            <label class="block min-w-0 text-sm font-medium text-night">{{ __('Magasin') }}
                <select name="location_id" required class="mt-1 block w-full rounded-lg border border-line px-3 py-2 text-sm font-normal">
                    @foreach ($locations as $location)
                        @if (! $forced || $forced === $location->id)<option value="{{ $location->id }}" @selected((int) old('location_id', $sale->location_id) === $location->id)>{{ $location->name }}</option>@endif
                    @endforeach
                </select>
            </label>
            <label class="block min-w-0 text-sm font-medium text-night">{{ $quote ? __('Valable jusqu’au') : __('Échéance') }}
                <input type="date" name="due_at" value="{{ old('due_at', $sale->due_at?->format('Y-m-d')) }}" class="mt-1 block w-full rounded-lg border border-line px-3 py-2 text-sm font-normal">
                @unless ($quote)<span class="mt-1 block text-xs font-normal text-slate-500">{{ __('Vide : :days jours après la validation.', ['days' => \App\Commerce\Commerce::dueDays()]) }}</span>@endunless
            </label>
            <label class="block min-w-0 text-sm font-medium text-night sm:col-span-2 lg:col-span-3">{{ __('Note (imprimée sur le document)') }}
                <input name="note" value="{{ old('note', $sale->note) }}" maxlength="2000" class="mt-1 block w-full rounded-lg border border-line px-3 py-2 text-sm font-normal">
            </label>
        </section>
        @include('admin.shop.partials.lines', ['mode' => 'sale', 'lines' => $lines, 'locationField' => 'location_id', 'discount' => null])
        <div class="flex flex-wrap items-center gap-3">
            <button name="then" value="validate" class="rounded-lg bg-brand-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-brand-700">{{ $quote ? __('Enregistrer et valider le devis') : __('Enregistrer et valider la facture') }}</button>
            <button class="rounded-lg border border-line bg-white px-5 py-2.5 text-sm font-medium text-night hover:bg-paper">{{ __('Enregistrer en brouillon') }}</button>
            @if (! $quote && auth()->user()->can('shop.manage'))
                <label class="flex items-center gap-2 text-sm text-slate-600"><input type="checkbox" name="force_credit" value="1">{{ __('Accepter même au-delà du plafond de crédit') }}</label>
            @endif
        </div>
        @unless ($quote)<p class="text-xs text-slate-500">{{ __('À la validation, la facture reçoit son numéro, le stock du magasin diminue et elle ne peut plus être modifiée (une erreur se corrige par un avoir).') }}</p>@endunless
    </form>
    @include('admin.shop.partials.customer-picker')
@endsection
