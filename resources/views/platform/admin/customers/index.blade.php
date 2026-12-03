@extends('platform.layouts.console')
@section('title', __('Clients'))
@section('content')
@php use App\Platform\Labels; use App\Platform\Money; @endphp
    <x-console.header :title="__('Clients')" icon="users" :eyebrow="__('Pilotage')" :subtitle="trans_choice('{0} Aucun client pour l’instant.|{1} 1 client inscrit.|[2,*] :count clients inscrits.', $customers->total())" />
    {{-- La recherche est aussi dans la barre du haut ; ici, elle garde le terme cherché. --}}
    @if ($search !== '')
        <p class="mb-4 flex items-center gap-2 text-sm text-slate-600"><x-icon name="search" class="h-4 w-4" />{{ __('Résultats pour « :q »', ['q' => $search]) }} · <a href="{{ route('console.customers.index') }}" class="font-semibold text-brand-700 hover:text-brand-600">{{ __('Tout afficher') }}</a></p>
    @endif
    <div class="overflow-x-auto rounded-2xl border border-line bg-white">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-line text-xs uppercase">
                <tr><th class="px-5 py-3">{{ __('Client') }}</th><th class="px-5 py-3">{{ __('Pays') }}</th><th class="px-5 py-3 text-right">{{ __('Crédits IA') }}</th><th class="px-5 py-3 text-right">{{ __('Commandes payées') }}</th><th class="px-5 py-3 text-right">{{ __('Sites connectés') }}</th><th class="px-5 py-3">{{ __('État') }}</th><th class="px-5 py-3">{{ __('Inscription') }}</th></tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
            @forelse ($customers as $customer)
                <tr>
                    <td class="px-5 py-3">
                        <a href="{{ route('console.customers.show', $customer) }}" class="flex min-w-0 items-center gap-3 hover:text-brand-700">
                            <span class="grid h-9 w-9 shrink-0 place-items-center rounded-full bg-night text-xs font-bold text-gold-light">{{ collect(preg_split('/\s+/', trim($customer->name)))->filter()->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('') }}</span>
                            <span class="min-w-0 leading-tight">
                                <span class="block truncate font-semibold text-night">{{ $customer->name }}</span>
                                <span class="block truncate text-xs text-slate-500">{{ $customer->email }}</span>
                            </span>
                        </a>
                    </td>
                    <td class="px-5 py-3 text-slate-600">{{ \App\Platform\Countries::name($customer->country) ?? '—' }}</td>
                    <td @class(['whitespace-nowrap px-5 py-3 text-right tabular-nums', 'font-semibold text-night' => $customer->ai_balance > 0, 'text-slate-400' => $customer->ai_balance <= 0])>{{ Money::micros($customer->ai_balance) }}</td>
                    <td class="px-5 py-3 text-right tabular-nums">{{ $customer->orders_count }}</td>
                    <td class="px-5 py-3 text-right tabular-nums">{{ $customer->licenses_count }}</td>
                    <td class="px-5 py-3">
                        <span @class(['inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-xs font-semibold', 'bg-emerald-50 text-emerald-700' => $customer->isActive(), 'bg-red-50 text-red-700' => ! $customer->isActive()])><span class="h-1.5 w-1.5 rounded-full bg-current"></span>{{ Labels::status($customer->status) }}</span>
                    </td>
                    <td class="whitespace-nowrap px-5 py-3 text-slate-500">{{ $customer->created_at->isoFormat('ll') }}</td>
                </tr>
            @empty
                <tr><td colspan="7" class="px-5 py-12 text-center text-slate-500">{{ $search !== '' ? __('Aucun client ne correspond à cette recherche.') : __('Aucun client.') }}</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $customers->links() }}</div>
@endsection
