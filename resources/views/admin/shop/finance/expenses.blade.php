@extends('layouts.admin')
@section('title', __('Dépenses'))
@section('content')
    @include('admin.shop.partials.finance-tabs')
    @php($query = array_filter(['q' => request('q'), 'categorie' => request()->integer('categorie') ?: null, 'magasin' => request()->integer('magasin') ?: null]) + $period->query())
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight text-night">{{ __('Dépenses') }}</h1>
            <p class="mt-1 text-sm text-slate-500">{{ $period->label() }} : <strong class="text-night">{{ \App\Commerce\Money::format($total) }}</strong></p>
        </div>
        <div class="flex gap-2">
            <a href="{{ route('admin.shop.expenses.index', $query + ['format' => 'csv']) }}" class="grid h-10 w-10 place-items-center rounded-lg border border-line bg-white text-slate-600 hover:bg-paper hover:text-night" title="{{ __('Exporter en CSV') }}" aria-label="{{ __('Exporter en CSV') }}"><x-icon name="file-spreadsheet" class="h-4 w-4" /></a>
            <a href="{{ route('admin.shop.expenses.create') }}" class="inline-flex items-center gap-2 rounded-lg bg-brand-600 px-4 py-2 text-sm font-semibold text-white hover:bg-brand-700"><x-icon name="plus" class="h-4 w-4" />{{ __('Nouvelle dépense') }}</a>
        </div>
    </div>
    <div class="mt-6">@include('admin.shop.partials.errors')</div>
    <div class="flex flex-wrap items-end gap-2">
        @include('admin.shop.partials.period', ['keep' => ['q' => request('q'), 'categorie' => request()->integer('categorie') ?: null], 'location' => request()->integer('magasin')])
        <form method="GET" class="flex flex-wrap items-end gap-2">
            @foreach ($period->query() + array_filter(['magasin' => request()->integer('magasin')]) as $name => $value)<input type="hidden" name="{{ $name }}" value="{{ $value }}">@endforeach
            <select name="categorie" onchange="this.form.submit()" aria-label="{{ __('Catégorie') }}" class="rounded-lg border border-line bg-white px-3 py-2 text-sm">
                <option value="">{{ __('Toutes les catégories') }}</option>
                @foreach ($categories as $category)<option value="{{ $category->id }}" @selected(request()->integer('categorie') === $category->id)>{{ $category->name }}</option>@endforeach
            </select>
            <div class="relative w-full sm:w-64">
                <x-icon name="search" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
                <input type="search" name="q" value="{{ request('q') }}" placeholder="{{ __('Libellé, bénéficiaire ou numéro') }}" aria-label="{{ __('Rechercher') }}" class="w-full rounded-lg border border-line bg-white py-2 pl-9 pr-3 text-sm">
            </div>
        </form>
    </div>
    <div class="mt-4 overflow-x-auto rounded-2xl border border-line bg-white">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-line text-xs uppercase tracking-wide text-slate-500">
                <tr><th class="px-4 py-3">{{ __('Dépense') }}</th><th class="px-4 py-3">{{ __('Catégorie') }}</th><th class="px-4 py-3">{{ __('Compte') }}</th><th class="px-4 py-3">{{ __('Magasin') }}</th><th class="px-4 py-3">{{ __('Date') }}</th><th class="px-4 py-3 text-right">{{ __('Montant') }}</th></tr>
            </thead>
            <tbody class="divide-y divide-line">
                @forelse ($expenses as $expense)
                    <tr @class(['hover:bg-paper/60', 'opacity-50' => $expense->isCancelled()])>
                        <td class="px-4 py-3"><a href="{{ route('admin.shop.expenses.edit', $expense) }}" class="font-medium text-night hover:underline">{{ $expense->label }}</a>@if ($expense->attachment)<x-icon name="file-text" class="ml-1 inline h-3.5 w-3.5 text-slate-400" />@endif
                            <span class="block text-xs text-slate-500">{{ $expense->number }}@if ($expense->payee) · {{ $expense->payee }}@endif @if ($expense->isCancelled()) · {{ __('annulée') }}@endif</span></td>
                        <td class="px-4 py-3 text-slate-600">{{ $expense->category?->name }}</td>
                        <td class="px-4 py-3 text-slate-600">{{ $expense->account?->name }}</td>
                        <td class="px-4 py-3 text-slate-600">{{ $expense->location?->name ?? __('Toute la boutique') }}</td>
                        <td class="whitespace-nowrap px-4 py-3 text-slate-500">{{ $expense->spent_at->format('d/m/Y') }}</td>
                        <td @class(['whitespace-nowrap px-4 py-3 text-right tabular-nums', 'line-through' => $expense->isCancelled()])>{{ \App\Commerce\Money::format($expense->amount) }}@if ($expense->currency)<span class="block text-xs text-slate-500">{{ \App\Commerce\Money::format($expense->foreign_amount, $expense->currency) }}</span>@endif</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-4 py-10 text-center text-slate-500">{{ __('Aucune dépense sur cette période.') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $expenses->links() }}</div>

    <details class="mt-8 max-w-2xl rounded-2xl border border-line bg-white p-6" @if ($errors->has('name')) open @endif>
        <summary class="cursor-pointer text-sm font-semibold text-night">{{ __('Catégories de dépenses') }}</summary>
        <div class="mt-4 space-y-2">
            @foreach ($categories as $category)
                <form method="POST" action="{{ route('admin.shop.expenses.categories.update', $category) }}" class="flex flex-wrap items-center gap-2">
                    @csrf @method('PUT')
                    <input name="name" value="{{ $category->name }}" required maxlength="100" aria-label="{{ __('Nom') }}" class="min-w-0 flex-1 basis-40 rounded-lg border border-line px-3 py-2 text-sm">
                    <label class="flex items-center gap-1.5 text-xs text-slate-600"><input type="checkbox" name="is_active" value="1" @checked($category->is_active)>{{ __('Active') }}</label>
                    <button class="grid h-9 w-9 place-items-center rounded-lg text-slate-500 hover:bg-paper hover:text-night" title="{{ __('Enregistrer') }}" aria-label="{{ __('Enregistrer') }}"><x-icon name="check" class="h-4 w-4" /></button>
                </form>
            @endforeach
            <form method="POST" action="{{ route('admin.shop.expenses.categories.store') }}" class="flex items-center gap-2 border-t border-line pt-3">
                @csrf
                <input name="name" required maxlength="100" placeholder="{{ __('Nouvelle catégorie') }}" aria-label="{{ __('Nom') }}" class="min-w-0 flex-1 rounded-lg border border-line px-3 py-2 text-sm">
                <button class="grid h-9 w-9 place-items-center rounded-lg bg-brand-600 text-white hover:bg-brand-700" title="{{ __('Ajouter') }}" aria-label="{{ __('Ajouter') }}"><x-icon name="plus" class="h-4 w-4" /></button>
            </form>
        </div>
    </details>
@endsection
