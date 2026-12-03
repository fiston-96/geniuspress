@extends('platform.layouts.console')
@section('title', __('Crédits IA'))
@section('content')
@php
    use App\Platform\Money;
    $max = max(1, collect($series)->max('billed'), collect($series)->max('cost'));
    $step = count($series) > 16 ? (int) ceil(count($series) / 8) : 1;
@endphp
    <x-console.header :title="__('Crédits IA')" icon="wallet" :eyebrow="__('Croissance')" :subtitle="__('Ce que rapporte l’assistant IA : crédits vendus, consommation facturée aux clients, coût réel chez Anthropic et marge, client par client et site par site.')">
        <x-slot:actions>
            <nav class="flex flex-wrap gap-1 rounded-xl border border-line bg-white p-1 text-sm" aria-label="{{ __('Période') }}">
                @foreach ($periods as $key => $label)
                    <a href="{{ route('console.credits.index', ['periode' => $key]) }}" @class(['rounded-lg px-3 py-1.5 font-semibold transition', 'bg-night text-white' => $period === $key, 'text-slate-600 hover:bg-cream hover:text-night' => $period !== $key])>{{ $label }}</a>
                @endforeach
            </nav>
        </x-slot:actions>
    </x-console.header>

    {{-- Indicateurs de la période. --}}
    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        @foreach ([
            [__('Consommation facturée'), Money::micros($totals['billed']), trans_choice('{0} aucun appel|{1} 1 appel|[2,*] :count appels', $totals['calls']).' · '.trans_choice('{0} aucun client|{1} 1 client|[2,*] :count clients', $totals['customers']), 'sparkles', 'bg-brand-50 text-brand-700'],
            [__('Marge'), Money::micros($totals['margin']), $totals['rate'] !== null ? __(':rate % de la consommation', ['rate' => $totals['rate']]).' · '.__('coût réel :cost', ['cost' => Money::micros($totals['cost'])]) : __('coût réel :cost', ['cost' => Money::micros($totals['cost'])]), 'trending-up', 'bg-emerald-50 text-emerald-700'],
            [__('Crédits vendus'), Money::micros($totals['sold']), __('offerts : :amount', ['amount' => Money::micros($totals['granted'])]), 'banknote', 'bg-gold/15 text-gold'],
            [__('Crédits prépayés restants'), Money::micros($totals['outstanding']), __('déjà payés, pas encore consommés (tous clients)'), 'wallet', 'bg-night/5 text-night'],
        ] as [$label, $value, $hint, $icon, $tone])
            <div class="rounded-2xl border border-line bg-white p-6">
                <div class="flex items-center justify-between">
                    <p class="text-sm font-semibold text-slate-500">{{ $label }}</p>
                    <span class="grid h-9 w-9 place-items-center rounded-xl {{ $tone }}"><x-icon :name="$icon" class="h-[18px] w-[18px]" /></span>
                </div>
                <p class="gp-num mt-4 text-[2.1rem] font-semibold leading-none text-night">{{ $value }}</p>
                <p class="mt-3 text-xs text-slate-500">{{ $hint }}</p>
            </div>
        @endforeach
    </div>

    {{-- Consommation et coût dans le temps. --}}
    <section class="mt-4 rounded-2xl bg-night p-6 text-white">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <p class="text-sm font-semibold text-indigo-200">{{ __('Consommation et coût réel') }}</p>
            <p class="flex items-center gap-4 text-xs text-indigo-200">
                <span class="flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-sm bg-gold"></span>{{ __('Facturé aux clients') }}</span>
                <span class="flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-sm bg-white/30"></span>{{ __('Coût Anthropic') }}</span>
            </p>
        </div>
        <div class="mt-6 flex h-44 items-end gap-1" role="img" aria-label="{{ __('Consommation par période') }}">
            @foreach ($series as $point)
                <div class="group relative flex h-full min-w-0 flex-1 items-end justify-center gap-px">
                    <span class="pointer-events-none absolute -top-1 left-1/2 z-10 -translate-x-1/2 -translate-y-full whitespace-nowrap rounded-md bg-white px-2 py-1 text-[11px] font-semibold text-night opacity-0 transition group-hover:opacity-100">{{ $point['label'] }} · {{ Money::micros($point['billed']) }} / {{ Money::micros($point['cost']) }}</span>
                    <span class="block w-1/2 max-w-4 rounded-t bg-gold" style="height: {{ $point['billed'] ? max(2, round($point['billed'] / $max * 100)) : 1 }}%"></span>
                    <span class="block w-1/2 max-w-4 rounded-t bg-white/30" style="height: {{ $point['cost'] ? max(2, round($point['cost'] / $max * 100)) : 1 }}%"></span>
                </div>
            @endforeach
        </div>
        <div class="mt-2 flex gap-1">
            @foreach ($series as $i => $point)
                <span class="min-w-0 flex-1 truncate text-center text-[10px] font-semibold uppercase text-indigo-300/70">{{ $i % $step === 0 ? $point['label'] : '' }}</span>
            @endforeach
        </div>
    </section>

    <div class="mt-4 grid gap-4 xl:grid-cols-3">
        {{-- Clients de la période. --}}
        <section class="min-w-0 xl:col-span-2">
            <h2 class="text-sm font-bold">{{ __('Par client') }}</h2>
            <div class="mt-3 overflow-x-auto rounded-2xl border border-line bg-white">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-line text-xs uppercase">
                        <tr><th class="px-4 py-3">{{ __('Client') }}</th><th class="px-4 py-3 text-right">{{ __('Appels') }}</th><th class="px-4 py-3 text-right">{{ __('Facturé') }}</th><th class="px-4 py-3 text-right">{{ __('Marge') }}</th><th class="px-4 py-3 text-right">{{ __('Solde') }}</th><th class="hidden px-4 py-3 2xl:table-cell">{{ __('Dernier appel') }}</th></tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                    @forelse ($customers as $row)
                        @php($c = $row['customer'])
                        <tr>
                            <td class="px-4 py-3">
                                <a href="{{ route('console.customers.show', ['customer' => $c, 'periode' => $period]) }}" class="flex min-w-0 items-center gap-3 hover:text-brand-700">
                                    <span class="grid h-8 w-8 shrink-0 place-items-center rounded-full bg-night text-[11px] font-bold text-gold-light">{{ mb_strtoupper(mb_substr($c->name, 0, 1)) }}</span>
                                    <span class="min-w-0 leading-tight">
                                        <span class="block truncate font-semibold text-night">{{ $c->name }}</span>
                                        <span class="block truncate text-xs text-slate-500">{{ trans_choice('{0} aucun site connecté|{1} 1 site connecté|[2,*] :count sites connectés', $row['sites']) }}@if ($row['bought']) · {{ __('achats :amount', ['amount' => Money::micros($row['bought'])]) }}@endif</span>
                                    </span>
                                </a>
                            </td>
                            <td class="px-4 py-3 text-right tabular-nums">{{ number_format($row['calls'], 0, ',', ' ') }}</td>
                            <td class="whitespace-nowrap px-4 py-3 text-right font-semibold tabular-nums text-night">{{ Money::micros($row['billed']) }}</td>
                            <td @class(['whitespace-nowrap px-4 py-3 text-right tabular-nums', 'text-emerald-700' => $row['margin'] >= 0, 'text-red-700' => $row['margin'] < 0])>{{ Money::micros($row['margin']) }}</td>
                            <td @class(['whitespace-nowrap px-4 py-3 text-right tabular-nums', 'font-semibold text-red-700' => $c->ai_balance <= 0, 'text-slate-700' => $c->ai_balance > 0])>{{ Money::micros($c->ai_balance) }}</td>
                            <td class="hidden whitespace-nowrap px-4 py-3 text-slate-500 2xl:table-cell">{{ $row['last_at']?->diffForHumans() ?? '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-4 py-12 text-center text-slate-500">{{ __('Aucune consommation sur cette période.') }}</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        {{-- Soldes bas : clients actifs à relancer. --}}
        <section class="rounded-2xl border border-line bg-white p-6">
            <h2 class="flex items-center gap-2 text-sm font-bold"><x-icon name="triangle-alert" class="h-4 w-4 text-amber-600" />{{ __('À relancer') }}</h2>
            <p class="mt-1 text-xs text-slate-500">{{ __('Clients actifs ces 30 derniers jours dont le solde couvre moins d’une semaine d’usage.') }}</p>
            <ul class="mt-4 divide-y divide-slate-100">
                @forelse ($lowBalances as $row)
                    <li>
                        <a href="{{ route('console.customers.show', $row['customer']) }}" class="flex items-center gap-3 py-2.5 hover:text-brand-700">
                            <span class="min-w-0 flex-1 leading-tight">
                                <span class="block truncate text-sm font-semibold text-night">{{ $row['customer']->name }}</span>
                                <span class="block truncate text-xs text-slate-500">{{ __('≈ :amount par semaine', ['amount' => Money::micros($row['weekly'])]) }}</span>
                            </span>
                            <span @class(['whitespace-nowrap text-sm font-semibold tabular-nums', 'text-red-700' => $row['customer']->ai_balance <= 0, 'text-amber-700' => $row['customer']->ai_balance > 0])>{{ Money::micros($row['customer']->ai_balance) }}</span>
                        </a>
                    </li>
                @empty
                    <li class="py-3 text-sm text-slate-500">{{ __('Aucun client à relancer.') }}</li>
                @endforelse
            </ul>
        </section>
    </div>
@endsection
