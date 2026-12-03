@extends('platform.layouts.console')
@section('title', __('Vue d’ensemble'))
@section('content')
@php
    use App\Platform\Money;
    $first = \Illuminate\Support\Str::before(trim((string) auth('operator')->user()?->name), ' ');
    $hour = (int) now()->format('G');
    $delta = \App\Platform\Console\Overview::delta($thisMonth, $lastMonth);
    $max = max(1, max(array_column($months, 'total')));
    $yearTotal = array_sum(array_column($months, 'total'));
    $mainRecurring = $recurring[$currency] ?? 0;
    $otherRevenue = array_diff_key($revenue, [$currency => true]);
    $pendingWork = collect($todo)->sum('count');
    $customerMax = max(1, max($customersByMonth));
@endphp

    {{-- En-tête : salutation et accès rapides. --}}
    <div class="flex flex-wrap items-end justify-between gap-6">
        <div>
            <p class="text-xs font-bold uppercase tracking-[0.2em] text-gold">{{ now()->translatedFormat('l j F Y') }}</p>
            <h1 class="mt-2">{{ ($hour < 5 || $hour >= 18 ? __('Bonsoir') : __('Bonjour')).($first ? ', '.$first : '') }}</h1>
            <p class="mt-1 text-[15px] text-slate-600">
                @if ($pendingWork)
                    {{ trans_choice('{1} Une chose attend l’équipe aujourd’hui.|[2,*] :count choses attendent l’équipe aujourd’hui.', $pendingWork) }}
                @else
                    {{ __('Tout est à jour : rien n’attend l’équipe pour le moment.') }}
                @endif
            </p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('console.customers.index') }}" class="inline-flex items-center gap-2 rounded-xl border border-line bg-white px-4 py-2.5 text-sm font-semibold text-night hover:border-brand-300"><x-icon name="users" class="h-4 w-4" />{{ __('Clients') }}</a>
            <a href="{{ route('console.plans.create') }}" class="inline-flex items-center gap-2 rounded-xl bg-night px-4 py-2.5 text-sm font-semibold text-white hover:bg-night-soft"><x-icon name="plus" class="h-4 w-4" />{{ __('Nouvelle offre') }}</a>
        </div>
    </div>

    {{-- Services à brancher avant d'ouvrir : seulement s'il en manque. --}}
    @if (collect($health)->contains('ok', false))
        <section class="mt-8 rounded-2xl border border-line bg-white p-5">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h2 class="flex items-center gap-2 text-sm font-bold"><x-icon name="plug" class="h-4 w-4 text-brand-600" />{{ __('État des services') }}</h2>
                <a href="{{ route('console.integrations.index') }}" class="inline-flex items-center gap-1 text-sm font-semibold text-brand-700 hover:text-brand-600">{{ __('Brancher les services') }}<x-icon name="arrow-right" class="h-4 w-4" /></a>
            </div>
            <div class="mt-4 grid grid-cols-2 gap-2 sm:grid-cols-3 xl:grid-cols-6">
                @foreach ($health as $service)
                    <a href="{{ $service['url'] }}" @class(['flex items-center gap-3 rounded-xl border px-3 py-2.5 transition hover:border-brand-300', 'border-emerald-100 bg-emerald-50/50' => $service['ok'], 'border-amber-200 bg-amber-50/60' => ! $service['ok']])>
                        <span @class(['grid h-7 w-7 shrink-0 place-items-center rounded-full', 'bg-emerald-500 text-white' => $service['ok'], 'bg-amber-400 text-night' => ! $service['ok']])>
                            <x-icon :name="$service['ok'] ? 'check' : 'triangle-alert'" class="h-3.5 w-3.5" stroke="2.4" />
                        </span>
                        <span class="min-w-0 leading-tight">
                            <span class="block text-sm font-semibold text-night">{{ $service['label'] }}</span>
                            <span class="block truncate text-xs text-slate-500">{{ $service['detail'] }}</span>
                        </span>
                    </a>
                @endforeach
            </div>
        </section>
    @endif

    {{-- Indicateurs clés. --}}
    <div class="mt-8 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <div class="rounded-2xl border border-line bg-white p-6">
            <div class="flex items-center justify-between">
                <p class="text-sm font-semibold text-slate-500">{{ __('Encaissé ce mois-ci') }}</p>
                <span class="grid h-9 w-9 place-items-center rounded-xl bg-brand-50 text-brand-700"><x-icon name="banknote" class="h-[18px] w-[18px]" /></span>
            </div>
            <p class="gp-num mt-4 text-[2.4rem] font-semibold leading-none text-night">{{ Money::format($thisMonth, $currency) }}</p>
            <div class="mt-3 flex flex-wrap items-center gap-2 text-xs">
                @if ($delta !== null)
                    <span @class(['inline-flex items-center gap-1 rounded-full px-2 py-0.5 font-bold', 'bg-emerald-50 text-emerald-700' => $delta >= 0, 'bg-red-50 text-red-700' => $delta < 0])>
                        <x-icon :name="$delta >= 0 ? 'trending-up' : 'trending-down'" class="h-3.5 w-3.5" />{{ ($delta > 0 ? '+' : '').$delta }} %
                    </span>
                    <span class="text-slate-500">{{ __('vs mois dernier') }}</span>
                @else
                    <span class="text-slate-500">{{ __('Mois dernier : :amount', ['amount' => Money::format($lastMonth, $currency)]) }}</span>
                @endif
            </div>
            @if ($otherRevenue)<p class="mt-2 text-xs text-slate-500">{{ collect($otherRevenue)->map(fn ($t, $c) => Money::format($t, $c))->implode(' · ') }}</p>@endif
        </div>

        <div class="rounded-2xl border border-line bg-white p-6">
            <div class="flex items-center justify-between">
                <p class="text-sm font-semibold text-slate-500">{{ __('Revenus récurrents') }}</p>
                <span class="grid h-9 w-9 place-items-center rounded-xl bg-gold/15 text-gold"><x-icon name="refresh-cw" class="h-[18px] w-[18px]" /></span>
            </div>
            <p class="gp-num mt-4 text-[2.4rem] font-semibold leading-none text-night">{{ Money::format($mainRecurring, $currency) }}</p>
            <p class="mt-3 text-xs text-slate-500">{{ __('par mois') }} · {{ trans_choice('{0} aucun abonné payant|{1} 1 client abonné|[2,*] :count clients abonnés', $customers['subscribed']) }}</p>
            @if (count($recurring) > 1)<p class="mt-1 text-xs text-slate-500">{{ collect($recurring)->except($currency)->map(fn ($t, $c) => Money::format($t, $c))->implode(' · ') }}</p>@endif
        </div>

        <div class="rounded-2xl border border-line bg-white p-6">
            <div class="flex items-center justify-between">
                <p class="text-sm font-semibold text-slate-500">{{ __('Clients') }}</p>
                <span class="grid h-9 w-9 place-items-center rounded-xl bg-night/5 text-night"><x-icon name="users" class="h-[18px] w-[18px]" /></span>
            </div>
            <p class="gp-num mt-4 text-[2.4rem] font-semibold leading-none text-night">{{ number_format($customers['total'], 0, ',', ' ') }}</p>
            <div class="mt-3 flex items-end justify-between gap-3">
                <p class="text-xs text-slate-500"><span class="font-bold text-emerald-700">+{{ $customers['month'] }}</span> {{ __('ce mois-ci') }} · {{ trans_choice('{0} aucun essai|{1} 1 essai|[2,*] :count essais', $customers['trials']) }}</p>
                {{-- Inscriptions des 12 derniers mois. --}}
                <svg viewBox="0 0 96 24" class="h-6 w-24 shrink-0" aria-hidden="true">
                    @foreach ($customersByMonth as $i => $n)
                        <rect x="{{ $i * 8 }}" y="{{ 24 - max(2, round($n / $customerMax * 24)) }}" width="5" height="{{ max(2, round($n / $customerMax * 24)) }}" rx="1.5" fill="{{ $i === 11 ? '#aa4d26' : '#e8dfd0' }}" />
                    @endforeach
                </svg>
            </div>
        </div>

        <div class="rounded-2xl border border-line bg-white p-6">
            <div class="flex items-center justify-between">
                <p class="text-sm font-semibold text-slate-500">{{ __('Sites hébergés') }}</p>
                <span class="grid h-9 w-9 place-items-center rounded-xl bg-emerald-50 text-emerald-700"><x-icon name="server" class="h-[18px] w-[18px]" /></span>
            </div>
            <p class="gp-num mt-4 text-[2.4rem] font-semibold leading-none text-night">{{ $sites['active'] }}</p>
            <p class="mt-3 text-xs text-slate-500">
                {{ trans_choice('{0} aucun payant|{1} 1 payant|[2,*] :count payants', $sites['paid']) }}
                · {{ trans_choice('{0} aucun terminé|{1} 1 terminé|[2,*] :count terminés', $sites['expired']) }}
                @if ($sites['ending']) · <span class="font-semibold text-amber-700">{{ trans_choice('{1} 1 finit sous 7 jours|[2,*] :count finissent sous 7 jours', $sites['ending']) }}</span>@endif
            </p>
        </div>
    </div>

    {{-- Revenus sur 12 mois, et IA du mois. --}}
    <div class="mt-4 grid gap-4 xl:grid-cols-3">
        <section class="min-w-0 rounded-2xl bg-night p-6 text-white xl:col-span-2">
            <div class="flex flex-wrap items-end justify-between gap-4">
                <div>
                    <p class="text-sm font-semibold text-indigo-200">{{ __('Encaissements sur 12 mois') }}</p>
                    <p class="gp-num mt-2 text-3xl font-semibold text-white">{{ Money::format($yearTotal, $currency) }}</p>
                </div>
                <p class="text-xs text-indigo-300">{{ __('Commandes payées en :currency', ['currency' => $currency]) }}</p>
            </div>
            <div class="mt-6 flex h-48 items-end gap-2 sm:gap-3" role="img" aria-label="{{ __('Encaissements par mois') }}">
                @foreach ($months as $i => $m)
                    @php($h = $m['total'] > 0 ? max(4, round($m['total'] / $max * 100)) : 2)
                    <div class="group relative flex h-full flex-1 flex-col justify-end">
                        <span class="pointer-events-none absolute -top-1 left-1/2 z-10 -translate-x-1/2 -translate-y-full whitespace-nowrap rounded-md bg-white px-2 py-1 text-[11px] font-semibold text-night opacity-0 transition group-hover:opacity-100">{{ Money::format($m['total'], $currency) }}</span>
                        <span @class(['block w-full rounded-t-md transition', 'bg-gold' => $i === 11, 'bg-white/15 group-hover:bg-gold-light' => $i !== 11]) style="height: {{ $h }}%"></span>
                    </div>
                @endforeach
            </div>
            <div class="mt-2 flex gap-2 sm:gap-3">
                @foreach ($months as $i => $m)
                    <span @class(['flex-1 text-center text-[10px] font-semibold uppercase tracking-wide', 'text-gold-light' => $i === 11, 'text-indigo-300/70' => $i !== 11])>{{ $m['month']->translatedFormat('M') }}</span>
                @endforeach
            </div>
        </section>

        <section class="rounded-2xl border border-line bg-white p-6">
            <div class="flex items-center justify-between">
                <h2 class="text-sm font-bold">{{ __('Assistant IA ce mois-ci') }}</h2>
                <a href="{{ route('console.usage.index') }}" class="text-xs font-semibold text-brand-700 hover:text-brand-600">{{ __('Journal') }}</a>
            </div>
            <p class="gp-num mt-4 text-3xl font-semibold text-night">{{ Money::micros($ai['billed']) }}</p>
            <p class="text-xs text-slate-500">{{ __('facturé aux clients · :calls appels', ['calls' => number_format($ai['calls'], 0, ',', ' ')]) }}</p>
            @php($share = $ai['billed'] > 0 ? min(100, (int) round($ai['cost'] / $ai['billed'] * 100)) : 0)
            <div class="mt-6 h-2.5 overflow-hidden rounded-full bg-paper"><span class="block h-full rounded-full bg-brand-600" style="width: {{ $share }}%"></span></div>
            <dl class="mt-4 space-y-2 text-sm">
                <div class="flex justify-between"><dt class="flex items-center gap-2 text-slate-600"><span class="h-2 w-2 rounded-full bg-brand-600"></span>{{ __('Coût réel') }}</dt><dd class="font-semibold tabular-nums text-night">{{ Money::micros($ai['cost']) }}</dd></div>
                <div class="flex justify-between"><dt class="flex items-center gap-2 text-slate-600"><span class="h-2 w-2 rounded-full bg-paper ring-1 ring-line"></span>{{ __('Marge') }}</dt><dd @class(['font-semibold tabular-nums', 'text-emerald-700' => $ai['margin'] >= 0, 'text-red-700' => $ai['margin'] < 0])>{{ Money::micros($ai['margin']) }}</dd></div>
            </dl>
        </section>
    </div>

    {{-- À traiter, dernières commandes, nouveaux clients. --}}
    <div class="mt-4 grid gap-4 xl:grid-cols-3">
        <section class="rounded-2xl border border-line bg-white p-6">
            <h2 class="text-sm font-bold">{{ __('À traiter') }}</h2>
            <ul class="mt-4 space-y-2">
                @foreach ($todo as $item)
                    <li>
                        <a href="{{ $item['url'] }}" @class(['flex items-center gap-3 rounded-xl border px-3 py-3 transition hover:border-brand-300', 'border-line' => ! $item['count'], 'border-red-200 bg-red-50/50' => $item['count'] && $item['tone'] === 'danger', 'border-amber-200 bg-amber-50/50' => $item['count'] && $item['tone'] === 'warning', 'border-sky-200 bg-sky-50/50' => $item['count'] && $item['tone'] === 'info'])>
                            <x-icon :name="$item['icon']" @class(['h-[18px] w-[18px]', 'text-slate-400' => ! $item['count'], 'text-red-600' => $item['count'] && $item['tone'] === 'danger', 'text-amber-600' => $item['count'] && $item['tone'] === 'warning', 'text-sky-600' => $item['count'] && $item['tone'] === 'info']) />
                            <span @class(['flex-1 text-sm', 'text-slate-500' => ! $item['count'], 'font-semibold text-night' => $item['count']])>{{ $item['label'] }}</span>
                            <span @class(['gp-num text-lg font-semibold', 'text-slate-300' => ! $item['count'], 'text-night' => $item['count']])>{{ $item['count'] }}</span>
                        </a>
                    </li>
                @endforeach
            </ul>

            <h2 class="mt-8 text-sm font-bold">{{ __('Derniers clients') }}</h2>
            <ul class="mt-3 divide-y divide-slate-100">
                @forelse ($latestCustomers as $c)
                    <li>
                        <a href="{{ route('console.customers.show', $c) }}" class="flex items-center gap-3 py-2.5 hover:text-brand-700">
                            <span class="grid h-8 w-8 shrink-0 place-items-center rounded-full bg-night text-[11px] font-bold text-gold-light">{{ mb_strtoupper(mb_substr($c->name, 0, 1)) }}</span>
                            <span class="min-w-0 flex-1 leading-tight">
                                <span class="block truncate text-sm font-semibold text-night">{{ $c->name }}</span>
                                <span class="block truncate text-xs text-slate-500">{{ $c->email }}</span>
                            </span>
                            <span class="shrink-0 text-xs text-slate-400">{{ $c->created_at->diffForHumans(short: true) }}</span>
                        </a>
                    </li>
                @empty
                    <li class="py-3 text-sm text-slate-500">{{ __('Aucun client pour l’instant.') }}</li>
                @endforelse
            </ul>
        </section>

        <section class="min-w-0 xl:col-span-2">
            <div class="flex items-center justify-between">
                <h2 class="text-sm font-bold">{{ __('Dernières commandes') }}</h2>
                <a href="{{ route('console.orders.index') }}" class="inline-flex items-center gap-1 text-sm font-semibold text-brand-700 hover:text-brand-600">{{ __('Toutes les commandes') }}<x-icon name="arrow-right" class="h-4 w-4" /></a>
            </div>
            @include('platform.admin.orders._table', ['orders' => $orders])
        </section>
    </div>
@endsection
