@extends('platform.layouts.console')
@section('title', __('Offres'))
@section('content')
@php use App\Platform\Labels; use App\Platform\Money; @endphp
    <x-console.header :title="__('Offres')" icon="package" :eyebrow="__('Catalogue')" :subtitle="__('Hébergement, options et packs de crédits IA. Une offre retirée de la vente reste valable pour les abonnés.')">
        <x-slot:actions>
            <form method="POST" action="{{ route('console.plans.availability') }}">@csrf
                <button class="inline-flex h-10 w-10 items-center justify-center rounded-xl border border-slate-200 bg-white text-slate-600 hover:text-night" title="{{ __('Vérifier ce qui est livrable') }}" aria-label="{{ __('Vérifier ce qui est livrable') }}"><x-icon name="refresh-cw" class="h-4 w-4" /></button>
            </form>
            <a href="{{ route('console.plans.create') }}" class="inline-flex items-center gap-2 rounded-xl bg-night px-4 py-2.5 text-sm font-semibold text-white hover:bg-night-soft"><x-icon name="plus" class="h-4 w-4" />{{ __('Nouvelle offre') }}</a>
        </x-slot:actions>
    </x-console.header>
    <div class="mt-4 overflow-x-auto rounded-xl border border-slate-200 bg-white">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-slate-200 bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                <tr><th class="px-5 py-3">{{ __('Offre') }}</th><th class="px-5 py-3">{{ __('Type') }}</th><th class="px-5 py-3">{{ __('Prix') }}</th><th class="px-5 py-3">{{ __('Crédits IA inclus') }}</th><th class="px-5 py-3">{{ __('Essai') }}</th><th class="px-5 py-3">{{ __('Abonnés') }}</th><th class="px-5 py-3">{{ __('En vente') }}</th></tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
            @forelse ($plans as $plan)
                <tr>
                    <td class="px-5 py-2"><a href="{{ route('console.plans.edit', $plan) }}" class="font-medium hover:text-brand-600">{{ $plan->label() }}</a><p class="text-xs text-slate-500">{{ $plan->slug }}</p>@if ($plan->kind === 'hosting')<p class="text-xs text-slate-500">{{ \App\Platform\PlanLimits::summary($plan) }}</p>@endif</td>
                    <td class="px-5 py-2">{{ Labels::kind($plan->kind) }}</td>
                    <td class="px-5 py-2 whitespace-nowrap">{{ Money::format($plan->price, $plan->currency) }} <span class="text-xs text-slate-500">{{ Labels::period($plan->period) }}</span></td>
                    <td class="px-5 py-2">{{ $plan->ai_credits ? Money::micros($plan->ai_credits) : '—' }}</td>
                    <td class="px-5 py-2">{{ $plan->trial_days ? __(':days jours', ['days' => $plan->trial_days]) : '—' }}</td>
                    <td class="px-5 py-2">{{ $plan->subscriptions_count }}</td>
                    <td class="px-5 py-2">
                        @if ($plan->active && ($reason = $availability->reason($plan)))
                            <span class="rounded-full bg-amber-100 px-2 py-0.5 text-xs font-semibold text-amber-800">{{ __('Masquée') }}</span>
                            <p class="mt-1 max-w-xs text-xs text-slate-500">{{ $reason }}</p>
                        @else
                            {{ $plan->active ? __('Oui') : __('Non') }}
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="px-5 py-6 text-center text-slate-500">{{ __('Aucune offre. Créez la première.') }}</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
@endsection
