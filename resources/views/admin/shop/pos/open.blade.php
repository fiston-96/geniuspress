@extends('layouts.admin')
@section('title', __('Ouvrir une caisse'))
@section('content')
    <div class="mx-auto max-w-xl">
        <h1 class="text-2xl font-semibold tracking-tight text-night">{{ __('Ouvrir une caisse') }}</h1>
        <p class="mt-1 text-sm text-slate-500">{{ __('Choisissez la caisse et comptez le fond de caisse (les espèces déjà dans le tiroir).') }}</p>
        <div class="mt-6">@include('admin.shop.partials.errors')</div>
        @if ($registers->isEmpty())
            <p class="rounded-2xl border border-line bg-white p-6 text-sm text-slate-600">{{ __('Aucune caisse disponible. Un gérant peut en ajouter dans les réglages de la boutique.') }}</p>
        @else
            <form method="POST" action="{{ route('admin.shop.pos.open') }}" class="space-y-4 rounded-2xl border border-line bg-white p-6">
                @csrf
                <fieldset class="min-w-0 space-y-2">
                    <legend class="text-sm font-medium text-night">{{ __('Caisse') }}</legend>
                    @foreach ($registers as $register)
                        @php($busy = $register->openSession)
                        <label @class(['flex items-center justify-between gap-3 rounded-xl border border-line px-4 py-3 text-sm', 'opacity-60' => $busy, 'cursor-pointer hover:bg-paper' => ! $busy])>
                            <span class="flex items-center gap-3"><input type="radio" name="register_id" value="{{ $register->id }}" @disabled($busy) @checked(! $busy && $loop->first)>
                                <span><span class="font-medium text-night">{{ $register->name }}</span><span class="block text-xs text-slate-500">{{ $register->location?->name }}</span></span></span>
                            @if ($busy)<span class="text-xs text-slate-500">{{ __('Ouverte par :name', ['name' => $busy->user?->name]) }}</span>@endif
                        </label>
                    @endforeach
                </fieldset>
                <label class="block text-sm font-medium text-night">{{ __('Fond de caisse') }}
                    <input type="number" name="opening_cash" value="{{ old('opening_cash', 0) }}" min="0" step="0.01" class="mt-1 block w-full rounded-lg border border-line px-3 py-2 text-sm font-normal">
                </label>
                @if ($second = \App\Commerce\Commerce::secondCurrency())
                    <label class="block text-sm font-medium text-night">{{ __('Fond de caisse en :currency', ['currency' => $second]) }}
                        <input type="number" name="opening_foreign" value="{{ old('opening_foreign', 0) }}" min="0" step="0.01" class="mt-1 block w-full rounded-lg border border-line px-3 py-2 text-sm font-normal">
                    </label>
                @endif
                <button class="inline-flex w-full items-center justify-center gap-2 rounded-lg bg-brand-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-brand-700"><x-icon name="lock-open" class="h-4 w-4" />{{ __('Ouvrir la caisse') }}</button>
            </form>
        @endif
    </div>
@endsection
