@extends('layouts.admin')
@section('title', __('Comptes'))
@section('content')
    @include('admin.shop.partials.finance-tabs')
    @php($icons = \App\Commerce\Models\Account::icons())
    @php($second = \App\Commerce\Commerce::secondCurrency())
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight text-night">{{ __('Comptes') }}</h1>
            <p class="mt-1 text-sm text-slate-500">{{ __('Trésorerie totale') }} : <strong class="text-night">{{ \App\Commerce\Money::format($total) }}</strong>@if ($unrated) <span class="text-amber-700">({{ __('hors comptes sans taux de change') }})</span>@endif</p>
        </div>
        <a href="{{ route('admin.shop.expenses.create') }}" class="inline-flex items-center gap-2 rounded-lg bg-brand-600 px-4 py-2 text-sm font-semibold text-white hover:bg-brand-700"><x-icon name="plus" class="h-4 w-4" />{{ __('Nouvelle dépense') }}</a>
    </div>
    <div class="mt-6">@include('admin.shop.partials.errors')</div>

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-3">
        @forelse ($accounts as $account)
            @php($balance = round((float) $account->balance, 2))
            <a href="{{ route('admin.shop.accounts.show', $account) }}" @class(['block rounded-2xl border border-line bg-white p-5 hover:bg-paper/60', 'opacity-60' => ! $account->is_active])>
                <span class="flex items-center gap-2 text-sm font-medium text-night"><x-icon :name="$icons[$account->type] ?? 'wallet'" class="h-4 w-4 text-brand-600" /><span class="min-w-0 truncate">{{ $account->name }}</span></span>
                <span class="mt-2 block text-2xl font-semibold tabular-nums {{ $balance < 0 ? 'text-red-700' : 'text-night' }}">{{ \App\Commerce\Money::format($balance, $account->currencyCode()) }}</span>
                <span class="mt-1 block truncate text-xs text-slate-500">{{ $account->location?->name ?? __('Compte commun') }}@if ($account->number) · {{ $account->number }}@endif @unless ($account->is_active) · {{ __('inactif') }}@endunless</span>
            </a>
        @empty
            <p class="text-sm text-slate-500 sm:col-span-2 xl:col-span-3">{{ __('Aucun compte n’est propre à votre magasin. Vous pouvez quand même payer une dépense avec les comptes communs.') }}</p>
        @endforelse
    </div>

    <div class="mt-8 grid grid-cols-1 items-start gap-6 lg:grid-cols-2">
        @if ($usable->count() > 1)
            <form method="POST" action="{{ route('admin.shop.accounts.transfer') }}" class="space-y-3 rounded-2xl border border-line bg-white p-6">
                @csrf
                <h2 class="flex items-center gap-2 text-sm font-semibold text-night"><x-icon name="arrow-left-right" class="h-4 w-4" />{{ __('Virement entre deux comptes') }}</h2>
                <p class="text-xs text-slate-500">{{ __('Remise d’espèces en banque, retrait Mobile Money vers la caisse…') }}</p>
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <label class="block min-w-0 text-sm font-medium text-night">{{ __('De') }}
                        <select name="from" required class="mt-1 block w-full rounded-lg border border-line px-3 py-2 text-sm font-normal">
                            @foreach ($usable as $a)<option value="{{ $a->id }}" @selected((int) old('from') === $a->id)>{{ $a->name }} ({{ $a->currencyCode() }})</option>@endforeach
                        </select>
                    </label>
                    <label class="block min-w-0 text-sm font-medium text-night">{{ __('Vers') }}
                        <select name="to" required class="mt-1 block w-full rounded-lg border border-line px-3 py-2 text-sm font-normal">
                            @foreach ($usable as $a)<option value="{{ $a->id }}" @selected((int) old('to', $usable[1]->id) === $a->id)>{{ $a->name }} ({{ $a->currencyCode() }})</option>@endforeach
                        </select>
                    </label>
                    <label class="block min-w-0 text-sm font-medium text-night">{{ __('Montant') }}
                        <input type="number" name="amount" value="{{ old('amount') }}" min="0.01" step="0.01" required class="mt-1 block w-full rounded-lg border border-line px-3 py-2 text-sm font-normal">
                    </label>
                    <label class="block min-w-0 text-sm font-medium text-night">{{ __('Date') }}
                        <input type="date" name="date" value="{{ old('date', today()->toDateString()) }}" max="{{ today()->toDateString() }}" class="mt-1 block w-full rounded-lg border border-line px-3 py-2 text-sm font-normal">
                    </label>
                    @if ($usable->pluck('currency')->unique()->count() > 1)
                        <label class="block min-w-0 text-sm font-medium text-night sm:col-span-2">{{ __('Montant reçu, si les devises sont différentes') }}
                            <input type="number" name="received" value="{{ old('received') }}" min="0.01" step="0.01" placeholder="{{ __('Vide : converti au taux du jour') }}" class="mt-1 block w-full rounded-lg border border-line px-3 py-2 text-sm font-normal">
                        </label>
                    @endif
                    <input name="label" value="{{ old('label') }}" maxlength="190" placeholder="{{ __('Libellé (facultatif)') }}" aria-label="{{ __('Libellé') }}" class="min-w-0 rounded-lg border border-line px-3 py-2 text-sm">
                    <input name="reference" value="{{ old('reference') }}" maxlength="80" placeholder="{{ __('Référence') }}" aria-label="{{ __('Référence') }}" class="min-w-0 rounded-lg border border-line px-3 py-2 text-sm">
                </div>
                <button class="rounded-lg bg-night px-4 py-2.5 text-sm font-semibold text-white hover:bg-night/90">{{ __('Enregistrer le virement') }}</button>
            </form>
        @endif
        @if ($canEdit)
            <form method="POST" action="{{ route('admin.shop.accounts.store') }}" class="space-y-3 rounded-2xl border border-dashed border-line bg-white/60 p-6">
                @csrf
                <h2 class="flex items-center gap-2 text-sm font-semibold text-night"><x-icon name="plus" class="h-4 w-4" />{{ __('Nouveau compte') }}</h2>
                @include('admin.shop.finance.account-fields', ['account' => null])
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    @if ($second)
                        <label class="block min-w-0 text-sm font-medium text-night">{{ __('Devise') }}
                            <select name="currency" class="mt-1 block w-full rounded-lg border border-line px-3 py-2 text-sm font-normal">
                                @foreach ([\App\Commerce\Commerce::currency(), $second] as $code)<option value="{{ $code }}" @selected(old('currency') === $code)>{{ $code }}</option>@endforeach
                            </select>
                        </label>
                    @endif
                    <label class="block min-w-0 text-sm font-medium text-night">{{ __('Solde de départ') }}
                        <input type="number" name="opening" value="{{ old('opening') }}" step="0.01" class="mt-1 block w-full rounded-lg border border-line px-3 py-2 text-sm font-normal">
                    </label>
                </div>
                <button class="rounded-lg border border-line bg-white px-4 py-2.5 text-sm font-medium text-night hover:bg-paper">{{ __('Ajouter le compte') }}</button>
            </form>
        @endif
    </div>
@endsection
