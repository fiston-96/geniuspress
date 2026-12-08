@extends('layouts.admin')
@php($editing = $expense->exists)
@php($locked = $editing && $expense->isCancelled())
@section('title', $editing ? $expense->number : __('Nouvelle dépense'))
@section('content')
    <a href="{{ route('admin.shop.expenses.index') }}" class="text-sm text-slate-500 hover:text-night">← {{ __('Dépenses') }}</a>
    <div class="mt-2 flex max-w-3xl flex-wrap items-center justify-between gap-3">
        <h1 class="text-2xl font-semibold tracking-tight text-night">{{ $editing ? $expense->number : __('Nouvelle dépense') }}@if ($locked)<span class="ml-3 align-middle text-sm font-medium text-red-700">{{ __('Annulée') }}</span>@endif</h1>
        @if ($editing && ! $locked)
            <form method="POST" action="{{ route('admin.shop.expenses.cancel', $expense) }}" onsubmit="return confirm(@js(__('Annuler cette dépense ? Le montant revient sur le compte.')))">@csrf<button class="rounded-lg border border-line bg-white px-4 py-2 text-sm font-medium text-red-700 hover:bg-red-50">{{ __('Annuler la dépense') }}</button></form>
        @endif
    </div>
    <div class="mt-6 max-w-3xl">@include('admin.shop.partials.errors')</div>

    <form method="POST" enctype="multipart/form-data" action="{{ $editing ? route('admin.shop.expenses.update', $expense) : route('admin.shop.expenses.store') }}" class="max-w-3xl space-y-6">
        @csrf
        @if ($editing) @method('PUT') @endif
        @if ($editing)
            <dl class="grid grid-cols-2 gap-4 rounded-2xl border border-line bg-white p-6 text-sm lg:grid-cols-4">
                <div><dt class="text-xs uppercase tracking-wide text-slate-500">{{ __('Montant') }}</dt><dd class="mt-1 font-semibold tabular-nums text-night">{{ \App\Commerce\Money::format($expense->amount) }}@if ($expense->currency)<span class="block text-xs font-normal text-slate-500">{{ \App\Commerce\Money::format($expense->foreign_amount, $expense->currency) }}</span>@endif</dd></div>
                <div><dt class="text-xs uppercase tracking-wide text-slate-500">{{ __('Date') }}</dt><dd class="mt-1">{{ $expense->spent_at->format('d/m/Y') }}</dd></div>
                <div><dt class="text-xs uppercase tracking-wide text-slate-500">{{ __('Compte') }}</dt><dd class="mt-1">{{ $expense->account?->name }}@if ($expense->session)<span class="block text-xs text-slate-500">{{ $expense->session->register?->name }}</span>@endif</dd></div>
                <div><dt class="text-xs uppercase tracking-wide text-slate-500">{{ __('Magasin') }}</dt><dd class="mt-1">{{ $expense->location?->name ?? __('Toute la boutique') }}</dd></div>
                <p class="col-span-2 text-xs text-slate-500 lg:col-span-4">{{ __('Le montant, la date et le compte ne changent plus. En cas d’erreur, annulez la dépense et saisissez-la de nouveau.') }}</p>
            </dl>
        @endif
        <fieldset @disabled($locked) class="grid grid-cols-1 gap-4 rounded-2xl border border-line bg-white p-6 sm:grid-cols-2">
            <label class="block min-w-0 text-sm font-medium text-night sm:col-span-2">{{ __('Libellé') }}
                <input name="label" value="{{ old('label', $expense->label) }}" required maxlength="190" placeholder="{{ __('Loyer de décembre, carburant…') }}" class="mt-1 block w-full rounded-lg border border-line px-3 py-2 text-sm font-normal">
            </label>
            @unless ($editing)
                <label class="block min-w-0 text-sm font-medium text-night">{{ __('Montant') }}
                    <input type="number" name="amount" value="{{ old('amount') }}" min="0.01" step="0.01" required class="mt-1 block w-full rounded-lg border border-line px-3 py-2 text-sm font-normal">
                    <span class="mt-1 block text-xs font-normal text-slate-500">{{ __('Dans la devise du compte choisi.') }}</span>
                </label>
                <label class="block min-w-0 text-sm font-medium text-night">{{ __('Payée avec') }}
                    <select name="account_id" required class="mt-1 block w-full rounded-lg border border-line px-3 py-2 text-sm font-normal">
                        @foreach ($accounts as $account)<option value="{{ $account->id }}" @selected((int) old('account_id') === $account->id)>{{ $account->name }} ({{ $account->currencyCode() }})</option>@endforeach
                    </select>
                    <span class="mt-1 block text-xs font-normal text-slate-500">{{ __('Espèces prises dans le tiroir d’une caisse ouverte : saisissez plutôt la dépense dans la session de caisse.') }}</span>
                </label>
                <label class="block min-w-0 text-sm font-medium text-night">{{ __('Date') }}
                    <input type="date" name="spent_at" value="{{ old('spent_at', $expense->spent_at?->toDateString()) }}" max="{{ today()->toDateString() }}" required class="mt-1 block w-full rounded-lg border border-line px-3 py-2 text-sm font-normal">
                </label>
                @unless ($forced)
                    <label class="block min-w-0 text-sm font-medium text-night">{{ __('Magasin') }}
                        <select name="location_id" class="mt-1 block w-full rounded-lg border border-line px-3 py-2 text-sm font-normal">
                            <option value="">{{ __('Toute la boutique') }}</option>
                            @foreach ($locations as $id => $name)<option value="{{ $id }}" @selected((int) old('location_id', $expense->location_id) === (int) $id)>{{ $name }}</option>@endforeach
                        </select>
                    </label>
                @endunless
            @endunless
            <label class="block min-w-0 text-sm font-medium text-night">{{ __('Catégorie') }}
                <select name="expense_category_id" required class="mt-1 block w-full rounded-lg border border-line px-3 py-2 text-sm font-normal">
                    <option value="">{{ __('Choisir…') }}</option>
                    @foreach ($categories as $category)<option value="{{ $category->id }}" @selected((int) old('expense_category_id', $expense->expense_category_id) === $category->id)>{{ $category->name }}</option>@endforeach
                </select>
            </label>
            <label class="block min-w-0 text-sm font-medium text-night">{{ __('Bénéficiaire') }}
                <input name="payee" value="{{ old('payee', $expense->payee) }}" maxlength="150" class="mt-1 block w-full rounded-lg border border-line px-3 py-2 text-sm font-normal">
            </label>
            <label class="block min-w-0 text-sm font-medium text-night">{{ __('Référence') }}
                <input name="reference" value="{{ old('reference', $expense->reference) }}" maxlength="80" placeholder="{{ __('N° de reçu ou de transaction') }}" class="mt-1 block w-full rounded-lg border border-line px-3 py-2 text-sm font-normal">
            </label>
            <div class="min-w-0 text-sm font-medium text-night">
                <label for="attachment">{{ __('Pièce jointe') }}</label>
                <input id="attachment" type="file" name="attachment" accept=".pdf,.jpg,.jpeg,.png,.webp" class="mt-1 block w-full rounded-lg border border-line px-3 py-1.5 text-sm font-normal">
                <span class="mt-1 block text-xs font-normal text-slate-500">
                    @if ($expense->attachment)<a href="{{ route('admin.shop.expenses.attachment', $expense) }}" target="_blank" rel="noopener" class="text-brand-700 hover:underline">{{ $expense->attachment_name }}</a> · {{ __('un nouveau fichier la remplace') }}@else{{ __('Reçu ou facture : PDF ou photo, 5 Mo au plus. Le fichier reste privé.') }}@endif
                </span>
            </div>
            <label class="block min-w-0 text-sm font-medium text-night sm:col-span-2">{{ __('Note') }}
                <textarea name="note" rows="2" maxlength="2000" class="mt-1 block w-full rounded-lg border border-line px-3 py-2 text-sm font-normal">{{ old('note', $expense->note) }}</textarea>
            </label>
        </fieldset>
        @unless ($locked)
            <div class="flex flex-wrap gap-3">
                <button class="rounded-lg bg-brand-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-brand-700">{{ __('Enregistrer') }}</button>
                @unless ($editing)<button name="then" value="new" class="rounded-lg border border-line bg-white px-5 py-2.5 text-sm font-medium text-night hover:bg-paper">{{ __('Enregistrer et en saisir une autre') }}</button>@endunless
            </div>
        @endunless
    </form>
@endsection
