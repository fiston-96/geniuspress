@extends('layouts.admin')
@section('title', __('Sessions de caisse'))
@section('content')
    @include('admin.shop.partials.sales-tabs')
    <div class="flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-2xl font-semibold tracking-tight text-night">{{ __('Sessions de caisse') }}</h1>
        @can('shop.pos')
            <a href="{{ route('admin.shop.pos') }}" class="inline-flex items-center gap-2 rounded-lg bg-brand-600 px-4 py-2 text-sm font-semibold text-white hover:bg-brand-700"><x-icon name="shopping-cart" class="h-4 w-4" />{{ $current ? __('Reprendre la caisse') : __('Ouvrir une caisse') }}</a>
        @endcan
    </div>
    <div class="mt-6 overflow-x-auto rounded-2xl border border-line bg-white">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-line text-xs uppercase tracking-wide text-slate-500">
                <tr><th class="px-4 py-3">{{ __('Caisse') }}</th><th class="px-4 py-3">{{ __('Ouverture') }}</th><th class="px-4 py-3">{{ __('Clôture') }}</th><th class="px-4 py-3 text-right">{{ __('Espèces attendues') }}</th><th class="px-4 py-3 text-right">{{ __('Écart') }}</th></tr>
            </thead>
            <tbody class="divide-y divide-line">
                @forelse ($sessions as $session)
                    <tr class="hover:bg-paper/60">
                        <td class="px-4 py-3"><a href="{{ route('admin.shop.registers.session', $session) }}" class="font-medium text-night hover:underline">{{ $session->register?->name }}</a><span class="block text-xs text-slate-500">{{ $session->register?->location?->name }}</span></td>
                        <td class="px-4 py-3 text-slate-600">{{ $session->opened_at->format('d/m/Y H:i') }}<span class="block text-xs">{{ $session->user?->name }}</span></td>
                        <td class="px-4 py-3">@if ($session->closed_at){{ $session->closed_at->format('d/m/Y H:i') }}@else<span class="inline-flex rounded-full bg-emerald-50 px-2 py-0.5 text-xs font-medium text-emerald-800">{{ __('Ouverte') }}</span>@endif</td>
                        <td class="px-4 py-3 text-right tabular-nums">{{ $session->closed_at ? \App\Commerce\Money::format($session->expected_cash) : '—' }}</td>
                        <td class="px-4 py-3 text-right tabular-nums">@if ($session->closed_at)<span @class(['text-red-700' => (float) $session->difference < 0, 'text-amber-700' => (float) $session->difference > 0, 'text-slate-400' => (float) $session->difference == 0])>{{ \App\Commerce\Money::format($session->difference) }}</span>@else — @endif</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-4 py-10 text-center text-slate-500">{{ __('Aucune session de caisse pour l’instant.') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $sessions->links() }}</div>
@endsection
