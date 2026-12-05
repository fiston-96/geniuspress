@extends('platform.layouts.console')
@section('title', __('Sites hébergés'))
@section('content')
@php use App\Platform\Labels; @endphp
    <x-console.header :title="__('Sites hébergés')" icon="globe" :eyebrow="__('Hébergement')"
        :subtitle="__('Sites en ligne : :live sur :max possibles (essais compris : :trial). Ouvrez l’administration d’un site pour aider son propriétaire, suspendez-le, prolongez-le ou supprimez-le.', ['live' => $counts['live'], 'max' => $max, 'trial' => $counts['trial']])" />

    @unless ($enabled)
        <p class="mb-6 flex items-start gap-3 rounded-2xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900"><x-icon name="triangle-alert" class="h-5 w-5 text-amber-600" />{{ __('L’hébergement des sites n’est pas activé sur ce serveur (GP_HOSTING_ENABLED) : aucun nouveau site ne peut être créé.') }}</p>
    @endunless
    @error('site')<p class="mb-6 rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">{{ $message }}</p>@enderror

    @php($filters = ['all' => __('Tous'), 'active' => __('Actifs'), 'trial' => __('Essais'), 'expired' => __('Expirés'), 'suspended' => __('Suspendus'), 'failed' => __('En échec'), 'deleted' => __('Supprimés')])
    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <nav class="flex flex-wrap gap-1.5" aria-label="{{ __('Filtrer les sites') }}">
            @foreach ($filters as $key => $label)
                <a href="{{ route('console.sites.index', array_filter(['etat' => $key === 'all' ? null : $key, 'q' => $search ?: null])) }}" @class([
                    'rounded-full px-3 py-1 text-xs font-semibold',
                    'bg-night text-white' => $filter === $key,
                    'border border-line bg-white text-slate-600 hover:border-brand-300' => $filter !== $key,
                ])>{{ $label }}@if (in_array($key, ['suspended', 'failed'], true) && $counts[$key] > 0) <span class="opacity-70">· {{ $counts[$key] }}</span>@endif</a>
            @endforeach
        </nav>
        <form method="GET" action="{{ route('console.sites.index') }}" class="relative w-full max-w-xs" role="search">
            @if ($filter !== 'all')<input type="hidden" name="etat" value="{{ $filter }}">@endif
            <x-icon name="search" class="pointer-events-none absolute left-3 top-2.5 h-4 w-4 text-slate-400" />
            <input name="q" value="{{ $search }}" placeholder="{{ __('Nom, adresse ou e-mail') }}" aria-label="{{ __('Chercher un site') }}" class="w-full rounded-xl border border-line bg-white py-2 pl-9 pr-3 text-sm">
        </form>
    </div>

    <div class="overflow-x-auto rounded-2xl border border-line bg-white">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-line text-xs uppercase">
                <tr><th class="px-5 py-3">{{ __('Site') }}</th><th class="px-5 py-3">{{ __('Propriétaire') }}</th><th class="px-5 py-3">{{ __('Formule') }}</th><th class="px-5 py-3">{{ __('État') }}</th><th class="px-5 py-3 text-right">{{ __('Place') }}</th><th class="px-5 py-3">{{ __('Échéance') }}</th><th class="px-5 py-3 text-right"><span class="sr-only">{{ __('Actions') }}</span></th></tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
            @forelse ($sites as $site)
                @php($status = $site->effectiveStatus())
                @php($customer = $customers[$site->account_id] ?? null)
                <tr class="align-top">
                    <td class="px-5 py-3">
                        <span class="block font-semibold text-night">{{ $site->name }}</span>
                        @if ($site->host && $site->isLive())
                            <a href="{{ $site->url() }}" target="_blank" rel="noopener" class="inline-flex items-center gap-1 text-xs text-brand-700 hover:text-brand-600">{{ $site->host }}<x-icon name="external-link" class="h-3 w-3" /></a>
                        @elseif ($site->slug)
                            <span class="block font-mono text-xs text-slate-500">{{ $site->slug }}</span>
                        @endif
                    </td>
                    <td class="px-5 py-3">
                        @if ($customer)
                            <a href="{{ route('console.customers.show', $customer) }}" class="font-medium text-night hover:text-brand-700">{{ $customer->name }}</a>
                        @endif
                        <span class="block text-xs text-slate-500">{{ $site->owner_email }}</span>
                    </td>
                    <td class="px-5 py-3 text-slate-600">{{ $site->isTrial() ? __('Essai') : ($site->plan ?: '—') }}</td>
                    <td class="px-5 py-3">
                        <span @class(['inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-xs font-semibold',
                            'bg-emerald-50 text-emerald-700' => $status === 'active',
                            'bg-amber-50 text-amber-800' => in_array($status, ['expired', 'provisioning'], true),
                            'bg-red-50 text-red-700' => in_array($status, ['suspended', 'failed'], true),
                            'bg-slate-100 text-slate-500' => $status === 'deleted',
                        ])><span class="h-1.5 w-1.5 rounded-full bg-current"></span>{{ Labels::status($status) }}</span>
                        @if ($site->suspend_reason && $status === 'suspended')<span class="mt-1 block max-w-[16rem] text-xs text-slate-500">{{ $site->suspend_reason }}</span>@endif
                        @if ($site->error && $status === 'failed')<span class="mt-1 block max-w-[16rem] text-xs text-red-600">{{ \Illuminate\Support\Str::limit($site->error, 160) }}</span>@endif
                    </td>
                    <td class="whitespace-nowrap px-5 py-3 text-right tabular-nums text-slate-600">{{ isset($sizes[$site->id]) ? \App\Platform\Http\Controllers\Console\CpanelController::megabytes($sizes[$site->id]) : '—' }}</td>
                    <td class="whitespace-nowrap px-5 py-3 text-slate-500">
                        @if ($site->expires_at){{ $site->expires_at->isoFormat('ll') }}@if ($site->isLive() && $site->expires_at->isFuture())<span class="block text-xs">{{ trans_choice('{1} reste 1 jour|[2,*] reste :count jours', $site->daysLeft()) }}</span>@endif
                        @else — @endif
                    </td>
                    <td class="px-5 py-3">
                        @if ($site->isLive())
                            <div class="flex items-center justify-end gap-1">
                                <form method="POST" action="{{ route('console.sites.open', $site) }}" target="_blank">@csrf
                                    <button class="grid h-8 w-8 place-items-center rounded-lg text-slate-600 hover:bg-cream hover:text-night" title="{{ __('Ouvrir l’administration (assistance)') }}" aria-label="{{ __('Ouvrir l’administration (assistance)') }}"><x-icon name="log-in" class="h-4 w-4" /></button>
                                </form>
                                @if ($status === 'suspended')
                                    <form method="POST" action="{{ route('console.sites.resume', $site) }}">@csrf
                                        <button class="grid h-8 w-8 place-items-center rounded-lg text-emerald-700 hover:bg-emerald-50" title="{{ __('Rétablir le site') }}" aria-label="{{ __('Rétablir le site') }}"><x-icon name="circle-play" class="h-4 w-4" /></button>
                                    </form>
                                @endif
                                <details class="relative">
                                    <summary class="grid h-8 w-8 cursor-pointer list-none place-items-center rounded-lg text-slate-600 hover:bg-cream hover:text-night [&::-webkit-details-marker]:hidden" title="{{ __('Plus d’actions') }}" aria-label="{{ __('Plus d’actions') }}"><x-icon name="ellipsis" class="h-4 w-4" /></summary>
                                    <div class="absolute right-0 z-20 mt-1 w-72 space-y-3 rounded-xl border border-line bg-white p-4 text-left shadow-xl">
                                        <form method="POST" action="{{ route('console.sites.extend', $site) }}" class="flex items-end gap-2">@csrf
                                            <label class="flex-1 text-xs font-semibold text-slate-600">{{ __('Prolonger de (jours)') }}<input type="number" name="days" min="1" max="365" value="{{ $site->isTrial() ? 7 : 30 }}" class="mt-1 w-full rounded-lg border border-slate-300 px-2 py-1.5 text-sm"></label>
                                            <button class="grid h-9 w-9 place-items-center rounded-lg bg-night text-white hover:bg-brand-700" title="{{ __('Prolonger') }}" aria-label="{{ __('Prolonger') }}"><x-icon name="calendar-plus" class="h-4 w-4" /></button>
                                        </form>
                                        @if ($status !== 'suspended')
                                            <form method="POST" action="{{ route('console.sites.suspend', $site) }}" class="flex items-end gap-2 border-t border-line pt-3">@csrf
                                                <label class="flex-1 text-xs font-semibold text-slate-600">{{ __('Motif de la suspension') }}<input name="reason" required minlength="3" maxlength="200" class="mt-1 w-full rounded-lg border border-slate-300 px-2 py-1.5 text-sm"></label>
                                                <button class="grid h-9 w-9 place-items-center rounded-lg border border-red-300 text-red-700 hover:bg-red-50" title="{{ __('Suspendre') }}" aria-label="{{ __('Suspendre') }}"><x-icon name="circle-pause" class="h-4 w-4" /></button>
                                            </form>
                                        @endif
                                        <form method="POST" action="{{ route('console.sites.destroy', $site) }}" class="border-t border-line pt-3">@csrf @method('DELETE')
                                            <label class="block text-xs font-semibold text-red-700">{{ __('Supprimer définitivement : tapez :slug', ['slug' => $site->slug]) }}
                                                <span class="mt-1 flex gap-2"><input name="confirm" required autocomplete="off" class="w-full rounded-lg border border-red-200 px-2 py-1.5 text-sm">
                                                <button class="grid h-9 w-9 shrink-0 place-items-center rounded-lg bg-red-600 text-white hover:bg-red-500" title="{{ __('Supprimer le site, ses fichiers et sa base') }}" aria-label="{{ __('Supprimer le site, ses fichiers et sa base') }}"><x-icon name="trash-2" class="h-4 w-4" /></button></span>
                                            </label>
                                        </form>
                                    </div>
                                </details>
                            </div>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="px-5 py-12 text-center text-slate-500">{{ $search !== '' ? __('Aucun site ne correspond à cette recherche.') : __('Aucun site dans cette liste.') }}</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $sites->links() }}</div>
@endsection
