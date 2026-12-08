@extends('layouts.admin')
@section('title', $account->name)
@section('content')
    @include('admin.shop.partials.finance-tabs')
    @php($code = $account->currencyCode())
    @php($kinds = \App\Commerce\Models\Transaction::kindLabels())
    @php($fmt = fn ($v) => \App\Commerce\Money::format($v, $code))
    <a href="{{ route('admin.shop.accounts.index') }}" class="text-sm text-slate-500 hover:text-night">← {{ __('Comptes') }}</a>
    <div class="mt-2 flex flex-wrap items-end justify-between gap-3">
        <div>
            <h1 class="flex items-center gap-2 text-2xl font-semibold tracking-tight text-night"><x-icon :name="\App\Commerce\Models\Account::icons()[$account->type] ?? 'wallet'" class="h-6 w-6 text-brand-600" />{{ $account->name }}</h1>
            <p class="mt-1 text-sm text-slate-500">{{ __('Solde actuel') }} : <strong class="{{ $balance < 0 ? 'text-red-700' : 'text-night' }}">{{ $fmt($balance) }}</strong> · {{ $account->location?->name ?? __('Compte commun') }}@if ($account->number) · {{ $account->number }}@endif</p>
        </div>
        <div class="flex flex-wrap items-end gap-2">
            @include('admin.shop.partials.period', ['keep' => ['type' => $kind], 'locations' => collect()])
            <a href="{{ route('admin.shop.accounts.show', [$account, 'type' => $kind, 'format' => 'csv'] + $period->query()) }}" class="grid h-[38px] w-[38px] place-items-center rounded-lg border border-line bg-white text-slate-600 hover:bg-paper hover:text-night" title="{{ __('Exporter en CSV') }}" aria-label="{{ __('Exporter en CSV') }}"><x-icon name="file-spreadsheet" class="h-4 w-4" /></a>
        </div>
    </div>
    <div class="mt-6">@include('admin.shop.partials.errors')</div>

    <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
        @foreach ([[__('Solde au début'), $opening, 'text-night'], [__('Entrées'), $in, 'text-emerald-700'], [__('Sorties'), $out, 'text-red-700'], [__('Solde à la fin'), $closing, 'text-night']] as [$label, $value, $color])
            <div class="rounded-2xl border border-line bg-white p-4"><p class="text-xs font-medium uppercase tracking-wide text-slate-500">{{ $label }}</p><p class="mt-1 text-lg font-semibold tabular-nums {{ $color }}">{{ $fmt($value) }}</p></div>
        @endforeach
    </div>

    <div class="mt-6 grid grid-cols-1 items-start gap-6 xl:grid-cols-[minmax(0,1fr)_22rem]">
        <div class="min-w-0">
            <nav class="flex flex-wrap gap-2" aria-label="{{ __('Filtrer par type') }}">
                @foreach (['' => __('Tout')] + $kinds as $key => $label)
                    <a href="{{ route('admin.shop.accounts.show', [$account, 'type' => $key ?: null] + $period->query()) }}" @class(['rounded-lg px-3 py-1.5 text-sm font-medium', 'bg-night text-white' => (string) $kind === (string) $key, 'bg-white text-slate-600 ring-1 ring-line hover:bg-paper' => (string) $kind !== (string) $key])>{{ $label }}</a>
                @endforeach
            </nav>
            <div class="relative mt-4 overflow-x-auto rounded-2xl border border-line bg-white">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-line text-xs uppercase tracking-wide text-slate-500">
                        <tr><th class="px-4 py-3">{{ __('Date') }}</th><th class="px-4 py-3">{{ __('Opération') }}</th><th class="px-4 py-3 text-right">{{ __('Montant') }}</th>@if ($running)<th class="px-4 py-3 text-right">{{ __('Solde') }}</th>@endif<th class="w-12 px-2 py-3"><span class="sr-only">{{ __('Actions') }}</span></th></tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @forelse ($transactions as $t)
                            <tr @class(['hover:bg-paper/60', 'text-slate-400' => $t->isReversed() || $t->reverses_id])>
                                <td class="whitespace-nowrap px-4 py-3 text-slate-600">{{ $t->happened_at->format('d/m/Y') }}</td>
                                <td class="px-4 py-3">
                                    @php($url = match (true) {
                                        (bool) $t->expense => route('admin.shop.expenses.edit', $t->expense),
                                        $t->payment?->sale && auth()->user()->can('shop.sales') => route('admin.shop.sales.show', $t->payment->sale),
                                        $t->payment?->purchase && auth()->user()->can('shop.purchases') => route('admin.shop.purchases.show', $t->payment->purchase),
                                        default => null,
                                    })
                                    @if ($url)<a href="{{ $url }}" class="font-medium text-night hover:underline">{{ $labels[$t->id] }}</a>@else<span class="text-night">{{ $labels[$t->id] }}</span>@endif
                                    <span class="block text-xs text-slate-500">{{ $kinds[$t->kind] }}@if ($t->reference) · {{ $t->reference }}@endif @if ($t->user) · {{ $t->user->name }}@endif @if ($t->isReversed()) · {{ __('annulée') }}@endif</span>
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 text-right tabular-nums {{ (float) $t->amount < 0 ? 'text-red-700' : 'text-emerald-700' }}">{{ (float) $t->amount < 0 ? '−' : '+' }}{{ $fmt(abs((float) $t->amount)) }}</td>
                                @if ($running)<td class="whitespace-nowrap px-4 py-3 text-right tabular-nums text-night">{{ $fmt($running[$t->id]) }}</td>@endif
                                <td class="px-2 py-2 text-right">
                                    @if ($t->canCancel())
                                        <form method="POST" action="{{ route('admin.shop.accounts.cancel', $t) }}" onsubmit="return confirm(@js(__('Annuler cette opération ? Une écriture inverse sera ajoutée au journal.')))">@csrf
                                            <button class="grid h-8 w-8 place-items-center rounded-md text-slate-400 hover:bg-red-50 hover:text-red-700" title="{{ __('Annuler cette opération') }}" aria-label="{{ __('Annuler cette opération') }}"><x-icon name="undo-2" class="h-4 w-4" /></button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-4 py-10 text-center text-slate-500">{{ __('Aucune opération sur cette période.') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="mt-4">{{ $transactions->links() }}</div>
        </div>
        <aside class="min-w-0 space-y-6">
            @if ($account->is_active)
                <form method="POST" action="{{ route('admin.shop.accounts.operate', $account) }}" class="space-y-3 rounded-2xl border border-line bg-white p-6">
                    @csrf
                    <h2 class="flex items-center gap-2 text-sm font-semibold text-night"><x-icon name="notebook-pen" class="h-4 w-4" />{{ __('Saisir une opération') }}</h2>
                    <select name="kind" aria-label="{{ __('Type') }}" class="block w-full rounded-lg border border-line px-3 py-2 text-sm">
                        @foreach (['deposit' => __('Apport (argent ajouté par le propriétaire)'), 'withdrawal' => __('Retrait du propriétaire'), 'income' => __('Autre recette (hors vente)'), 'adjustment' => __('Corriger le solde (montant réel constaté)')] as $key => $label)<option value="{{ $key }}" @selected(old('kind') === $key)>{{ $label }}</option>@endforeach
                    </select>
                    <div class="grid grid-cols-2 gap-2">
                        <input type="number" name="amount" value="{{ old('amount') }}" step="0.01" required placeholder="{{ __('Montant') }}" aria-label="{{ __('Montant') }}" class="min-w-0 rounded-lg border border-line px-3 py-2 text-sm">
                        <input type="date" name="date" value="{{ old('date', today()->toDateString()) }}" max="{{ today()->toDateString() }}" aria-label="{{ __('Date') }}" class="min-w-0 rounded-lg border border-line px-3 py-2 text-sm">
                    </div>
                    <input name="label" value="{{ old('label') }}" maxlength="190" placeholder="{{ __('Libellé (facultatif)') }}" aria-label="{{ __('Libellé') }}" class="block w-full rounded-lg border border-line px-3 py-2 text-sm">
                    <p class="text-xs text-slate-500">{{ __('Corriger le solde : saisissez ce que le compte contient vraiment aujourd’hui, l’écart est calculé. Une correction, un apport ou un retrait ne change pas le résultat.') }}</p>
                    <button class="w-full rounded-lg bg-night px-4 py-2.5 text-sm font-semibold text-white hover:bg-night/90">{{ __('Enregistrer') }}</button>
                </form>
            @endif
            @if ($canEdit)
                <form method="POST" action="{{ route('admin.shop.accounts.update', $account) }}" class="space-y-3 rounded-2xl border border-line bg-white p-6">
                    @csrf @method('PUT')
                    <h2 class="flex items-center gap-2 text-sm font-semibold text-night"><x-icon name="settings-2" class="h-4 w-4" />{{ __('Réglages du compte') }}</h2>
                    @include('admin.shop.finance.account-fields')
                    <label class="flex items-center gap-2 text-sm text-slate-700"><input type="checkbox" name="is_active" value="1" @checked($account->is_active)>{{ __('Compte actif') }}</label>
                    <button class="w-full rounded-lg border border-line bg-white px-4 py-2.5 text-sm font-medium text-night hover:bg-paper">{{ __('Enregistrer') }}</button>
                </form>
            @endif
        </aside>
    </div>
@endsection
