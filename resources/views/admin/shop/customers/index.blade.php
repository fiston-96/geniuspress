@extends('layouts.admin')
@section('title', __('Clients'))
@section('content')
    @include('admin.shop.partials.sales-tabs')
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight text-night">{{ __('Clients') }}</h1>
            <p class="mt-1 text-sm text-slate-500">{{ __('Total dû par les clients') }} : <strong class="text-night">{{ \App\Commerce\Money::format($totalDebt) }}</strong></p>
        </div>
        <div class="flex items-center gap-2">
        @if ($points !== null)
            <a href="{{ route('admin.shop.customers.cards', array_filter(['q' => request('q')])) }}" target="_blank" class="grid h-10 w-10 place-items-center rounded-lg border border-line bg-white text-slate-600 hover:bg-paper hover:text-night" title="{{ __('Imprimer les cartes de fidélité') }}" aria-label="{{ __('Imprimer les cartes de fidélité') }}"><x-icon name="id-card" class="h-4 w-4" /></a>
        @endif
        <a href="{{ route('admin.shop.customers.create') }}" class="inline-flex items-center gap-2 rounded-lg bg-brand-600 px-4 py-2 text-sm font-semibold text-white hover:bg-brand-700"><x-icon name="user-plus" class="h-4 w-4" />{{ __('Nouveau client') }}</a>
        </div>
    </div>
    <form method="GET" class="mt-6 flex flex-wrap items-center gap-3">
        <div class="relative w-full sm:w-80">
            <x-icon name="search" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
            <input type="search" name="q" value="{{ request('q') }}" placeholder="{{ $points !== null ? __('Nom, téléphone, e-mail ou carte') : __('Nom, téléphone ou e-mail') }}" aria-label="{{ __('Rechercher') }}" class="w-full rounded-lg border border-line py-2 pl-9 pr-3 text-sm">
        </div>
        <label class="flex items-center gap-2 text-sm text-slate-600"><input type="checkbox" name="filtre" value="dettes" @checked($debtors) onchange="this.form.submit()">{{ __('Seulement ceux qui doivent') }}</label>
    </form>
    <div class="mt-4 overflow-x-auto rounded-2xl border border-line bg-white">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-line text-xs uppercase tracking-wide text-slate-500">
                <tr><th class="px-4 py-3">{{ __('Client') }}</th><th class="px-4 py-3">{{ __('Contact') }}</th>@if ($points !== null)<th class="px-4 py-3 text-right">{{ __('Points fidélité') }}</th>@endif<th class="px-4 py-3 text-right">{{ __('Plafond de crédit') }}</th><th class="px-4 py-3 text-right">{{ __('Solde') }}</th></tr>
            </thead>
            <tbody class="divide-y divide-line">
                @forelse ($customers as $customer)
                    @php($balance = round((float) $customer->balance, 2))
                    <tr @class(['hover:bg-paper/60', 'opacity-60' => ! $customer->is_active])>
                        <td class="px-4 py-3"><a href="{{ route('admin.shop.customers.show', $customer) }}" class="font-medium text-night hover:underline">{{ $customer->name }}</a>@unless ($customer->is_active)<span class="ml-2 text-xs text-slate-500">{{ __('inactif') }}</span>@endunless</td>
                        <td class="px-4 py-3 text-slate-600">{{ collect([$customer->phone, $customer->email])->filter()->join(' · ') ?: '—' }}</td>
                        @if ($points !== null)<td class="px-4 py-3 text-right tabular-nums text-slate-600">{{ \App\Commerce\Money::quantity($points[$customer->id]) }}</td>@endif
                        <td class="px-4 py-3 text-right tabular-nums text-slate-600">{{ $customer->credit_limit === null ? __('Sans plafond') : ((float) $customer->credit_limit > 0 ? \App\Commerce\Money::format($customer->credit_limit) : __('Pas de crédit')) }}</td>
                        <td class="px-4 py-3 text-right tabular-nums">
                            @if ($balance > 0)<span class="font-medium text-red-700">{{ \App\Commerce\Money::format($balance) }}</span>
                            @elseif ($balance < 0)<span class="text-emerald-700" title="{{ __('Avance') }}">{{ __('Avance') }} {{ \App\Commerce\Money::format(-$balance) }}</span>
                            @else<span class="text-slate-400">{{ \App\Commerce\Money::format(0) }}</span>@endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="{{ $points !== null ? 5 : 4 }}" class="px-4 py-10 text-center text-slate-500">{{ $debtors ? __('Aucun client ne doit d’argent.') : __('Aucun client pour l’instant.') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $customers->links() }}</div>
@endsection
