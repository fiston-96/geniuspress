@extends('layouts.admin')
@php($editing = $purchase->exists)
@section('title', $editing ? $purchase->number : __('Nouvel achat'))
@section('content')
    <a href="{{ $editing ? route('admin.shop.purchases.show', $purchase) : route('admin.shop.purchases.index') }}" class="text-sm text-slate-500 hover:text-night">← {{ $editing ? $purchase->number : __('Achats') }}</a>
    <h1 class="mt-2 text-2xl font-semibold tracking-tight text-night">{{ $editing ? __('Modifier l’achat :number', ['number' => $purchase->number]) : __('Nouvel achat') }}</h1>
    @include('admin.shop.partials.errors')
    @php($forced = \App\Commerce\Commerce::locationOf(auth()->user()))
    <form method="POST" action="{{ $editing ? route('admin.shop.purchases.update', $purchase) : route('admin.shop.purchases.store') }}" class="mt-6 space-y-6">
        @csrf
        @if ($editing) @method('PUT') @endif
        <section class="grid gap-4 rounded-2xl border border-line bg-white p-6 sm:grid-cols-2 lg:grid-cols-3">
            <div class="block text-sm font-medium text-night">
                <label for="supplier_id">{{ __('Fournisseur') }}</label>
                <div class="mt-1 flex gap-2">
                    <select id="supplier_id" name="supplier_id" required class="min-w-0 flex-1 rounded-lg border border-line px-3 py-2 text-sm font-normal">
                        <option value="">{{ __('Choisir…') }}</option>
                        @foreach ($suppliers as $supplier)<option value="{{ $supplier->id }}" @selected((int) old('supplier_id', $purchase->supplier_id) === $supplier->id)>{{ $supplier->name }}</option>@endforeach
                    </select>
                    @can('shop.suppliers')
                        <a href="{{ route('admin.shop.suppliers.create', ['achat' => 1]) }}" class="grid h-10 w-10 shrink-0 place-items-center rounded-lg border border-line text-slate-500 hover:bg-paper hover:text-night" title="{{ __('Nouveau fournisseur') }}" aria-label="{{ __('Nouveau fournisseur') }}"><x-icon name="plus" class="h-4 w-4" /></a>
                    @endcan
                </div>
            </div>
            <label class="block text-sm font-medium text-night">{{ __('Magasin ou dépôt de réception') }}
                <select name="location_id" required class="mt-1 block w-full rounded-lg border border-line px-3 py-2 text-sm font-normal">
                    @foreach ($locations as $location)
                        @if (! $forced || $forced === $location->id)<option value="{{ $location->id }}" @selected((int) old('location_id', $purchase->location_id) === $location->id)>{{ $location->name }}</option>@endif
                    @endforeach
                </select>
            </label>
            <label class="block text-sm font-medium text-night">{{ __('Référence du fournisseur') }}
                <input name="supplier_reference" value="{{ old('supplier_reference', $purchase->supplier_reference) }}" maxlength="60" placeholder="{{ __('N° de facture ou de bon') }}" class="mt-1 block w-full rounded-lg border border-line px-3 py-2 text-sm font-normal">
            </label>
            <label class="block text-sm font-medium text-night">{{ __('Date de commande') }}
                <input type="date" name="ordered_at" value="{{ old('ordered_at', $purchase->ordered_at?->format('Y-m-d')) }}" class="mt-1 block w-full rounded-lg border border-line px-3 py-2 text-sm font-normal">
            </label>
            <label class="block text-sm font-medium text-night">{{ __('Livraison prévue') }}
                <input type="date" name="expected_at" value="{{ old('expected_at', $purchase->expected_at?->format('Y-m-d')) }}" class="mt-1 block w-full rounded-lg border border-line px-3 py-2 text-sm font-normal">
            </label>
            <label class="block text-sm font-medium text-night">{{ __('À payer avant le') }}
                <input type="date" name="due_at" value="{{ old('due_at', $purchase->due_at?->format('Y-m-d')) }}" class="mt-1 block w-full rounded-lg border border-line px-3 py-2 text-sm font-normal">
            </label>
            <label class="block text-sm font-medium text-night sm:col-span-2 lg:col-span-3">{{ __('Note') }}
                <input name="note" value="{{ old('note', $purchase->note) }}" maxlength="2000" class="mt-1 block w-full rounded-lg border border-line px-3 py-2 text-sm font-normal">
            </label>
        </section>
        @include('admin.shop.partials.lines', ['mode' => 'purchase', 'lines' => $lines, 'locationField' => 'location_id'])
        <div class="flex flex-wrap gap-3">
            @unless ($editing && $purchase->status !== \App\Commerce\Models\Purchase::DRAFT)
                <button name="then" value="order" class="rounded-lg bg-brand-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-brand-700">{{ $editing ? __('Enregistrer et commander') : __('Enregistrer comme commandé') }}</button>
            @endunless
            <button class="rounded-lg border border-line bg-white px-5 py-2.5 text-sm font-medium text-night hover:bg-paper">{{ $editing ? __('Enregistrer') : __('Enregistrer en brouillon') }}</button>
        </div>
    </form>
@endsection
