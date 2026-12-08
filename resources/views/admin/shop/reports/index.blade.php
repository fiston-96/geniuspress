@extends('layouts.admin')
@section('title', __('Rapports'))
@section('content')
    @php
        $fmt = fn ($v) => \App\Commerce\Money::format($v);
        $sales = $result['sales'];
        // [libellé, valeur, valeur d'avant, hausse favorable ?, précision]
        $tiles = [
            [__('Ventes TTC'), $sales['ttc'], $before['sales']['ttc'], true, trans_choice(':count vente|:count ventes', $sales['documents'], ['count' => $sales['documents']])],
            [__('Marge brute'), $sales['margin'], $before['sales']['margin'], true, $sales['rate'] !== null ? __(':rate % des ventes hors taxe', ['rate' => str_replace('.', ',', (string) $sales['rate'])]) : null],
            [__('Dépenses'), $result['expenses_total'], $before['expenses_total'], false, null],
            [__('Résultat'), $result['result'], $before['result'], true, __('Marge moins pertes et dépenses')],
        ];
        $query = array_filter(['magasin' => $location]) + $period->query();
    @endphp
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight text-night">{{ __('Rapports') }}</h1>
            <p class="mt-1 text-sm text-slate-500">{{ $period->label() }}@if ($locationName) · {{ $locationName }}@endif</p>
        </div>
        <div class="flex flex-wrap items-end gap-2">
            @include('admin.shop.partials.period')
            <button type="button" onclick="window.print()" class="grid h-[38px] w-[38px] place-items-center rounded-lg border border-line bg-white text-slate-600 hover:bg-paper hover:text-night print:hidden" title="{{ __('Imprimer') }}" aria-label="{{ __('Imprimer') }}"><x-icon name="printer" class="h-4 w-4" /></button>
        </div>
    </div>

    <div class="mt-6 grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
        @foreach ($tiles as [$label, $value, $old, $upIsGood, $detail])
            @php($change = abs($old) > 0 ? round(($value - $old) / abs($old) * 100) : null)
            <div class="rounded-2xl border border-line bg-white p-5">
                <p class="text-sm text-slate-500">{{ $label }}</p>
                <p class="mt-1 text-2xl font-semibold {{ $value < 0 ? 'text-red-700' : 'text-night' }}">{{ $fmt($value) }}</p>
                <p class="mt-1 flex flex-wrap items-center gap-x-1.5 text-xs text-slate-500">
                    @if ($change !== null && $change != 0)<span class="inline-flex items-center gap-0.5 font-medium {{ ($change > 0) === $upIsGood ? 'text-emerald-700' : 'text-red-700' }}"><x-icon :name="$change > 0 ? 'trending-up' : 'trending-down'" class="h-3.5 w-3.5" />{{ $change > 0 ? '+' : '−' }}{{ abs($change) }} %</span> @endif
                    <span title="{{ __('Période précédente : :period', ['period' => $previous->label()]) }}">{{ __('avant : :amount', ['amount' => $fmt($old)]) }}</span>
                </p>
                @if ($detail)<p class="mt-0.5 text-xs text-slate-500">{{ $detail }}</p>@endif
            </div>
        @endforeach
    </div>

    <div class="mt-6 grid grid-cols-1 items-start gap-6 xl:grid-cols-[minmax(0,1fr)_24rem]">
        <div class="min-w-0 space-y-6">
            @include('admin.shop.reports.chart')
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 print:hidden">
                @foreach ($catalog as $key => [$label, $help, $icon])
                    <a href="{{ route('admin.shop.reports.show', ['report' => $key] + $query) }}" class="flex gap-3 rounded-2xl border border-line bg-white p-4 hover:bg-paper/60">
                        <span class="grid h-9 w-9 shrink-0 place-items-center rounded-lg bg-brand-50 text-brand-600"><x-icon :name="$icon" class="h-4 w-4" /></span>
                        <span class="min-w-0"><span class="block text-sm font-semibold text-night">{{ $label }}</span><span class="block text-xs text-slate-500">{{ $help }}</span></span>
                    </a>
                @endforeach
            </div>
        </div>
        <section class="rounded-2xl border border-line bg-white p-6 text-sm">
            <h2 class="text-sm font-semibold text-night">{{ __('Résultat de la période') }}</h2>
            <dl class="mt-4 space-y-2">
                @php($line = 'flex justify-between gap-4')
                <div class="{{ $line }}"><dt class="text-slate-600">{{ __('Ventes hors taxe') }}</dt><dd class="tabular-nums">{{ $fmt($sales['ht']) }}</dd></div>
                <div class="{{ $line }}"><dt class="text-slate-600">{{ __('Coût des marchandises vendues') }}</dt><dd class="tabular-nums">{{ $fmt(-$sales['cost']) }}</dd></div>
                <div class="{{ $line }} border-t border-line pt-2 font-semibold text-night"><dt>{{ __('Marge brute') }}</dt><dd class="tabular-nums">{{ $fmt($sales['margin']) }}</dd></div>
                @if ((float) $result['losses'] !== 0.0)<div class="{{ $line }}"><dt class="text-slate-600">{{ __('Pertes et écarts de stock') }}</dt><dd class="tabular-nums">{{ $fmt($result['losses']) }}</dd></div>@endif
                @if ((float) $result['income'] !== 0.0)<div class="{{ $line }}"><dt class="text-slate-600">{{ __('Autres recettes') }}</dt><dd class="tabular-nums">{{ $fmt($result['income']) }}</dd></div>@endif
                @if ((float) $result['differences'] !== 0.0)<div class="{{ $line }}"><dt class="text-slate-600">{{ __('Écarts de caisse') }}</dt><dd class="tabular-nums">{{ $fmt($result['differences']) }}</dd></div>@endif
                @foreach ($result['expenses'] as $expense)
                    <div class="{{ $line }}"><dt class="min-w-0 text-slate-600">{{ $expense['name'] }}</dt><dd class="tabular-nums">{{ $fmt(-$expense['total']) }}</dd></div>
                @endforeach
                <div class="{{ $line }} border-t-2 border-night pt-2 text-base font-semibold {{ $result['result'] < 0 ? 'text-red-700' : 'text-night' }}"><dt>{{ __('Résultat') }}</dt><dd class="tabular-nums">{{ $fmt($result['result']) }}</dd></div>
            </dl>
            <p class="mt-4 text-xs text-slate-500">{{ __('Résultat de gestion, calculé sur les ventes validées et les dépenses saisies. Il ne remplace pas une comptabilité officielle.') }}@if ($locationName) {{ __('Les dépenses communes à toute la boutique ne sont pas comptées ici.') }}@endif</p>
        </section>
    </div>
@endsection
