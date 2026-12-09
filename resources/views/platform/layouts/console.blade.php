{{--
    Console d'exploitation de GeniusPress : module séparé du CMS (pas de pages, de builder ni de
    thème ici) et de l'espace client. Barre latérale nuit indigo pour ne jamais la confondre avec
    l'administration d'un site ; titres en Fraunces, interface en Plus Jakarta Sans (classe gp-console).
--}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>@yield('title') · {{ __('Console GeniusPress') }}</title>
    @include('partials.brand-head')
    <link rel="stylesheet" href="https://fonts.bunny.net/css?family=fraunces:500,600,700|plus-jakarta-sans:400,500,600,700,800|jetbrains-mono:500&display=swap">
    @vite(['resources/css/app.css'])
</head>
<body class="gp-console min-h-screen bg-cream text-slate-900 antialiased">
@php
    $operator = auth('operator')->user();
    // Compteurs de la barre latérale : ce qui attend l'équipe.
    $badges = rescue(fn () => [
        'console.orders.index' => \App\Platform\Models\Order::query()->needingAttention()->count(),
        'console.suppliers.index' => \App\Platform\Models\Service::query()->whereNotNull('pending_action')->count(),
        'console.referrals.index' => \App\Platform\Models\Payout::query()->where('status', 'requested')->count(),
        'console.merchants.index' => \App\Platform\Models\Merchant::query()->where(fn ($q) => $q->where('status', 'submitted')->orWhereNotNull('payout_pending'))->count()
            + \App\Platform\Models\MerchantTransfer::query()->where('status', 'requested')->count(),
        'console.deployments.index' => \App\Platform\Models\Deployment::query()->where('status', 'failed')->where('updated_at', '>', now()->subDays(7))->count(),
    ], [], false);
    $groups = [
        __('Pilotage') => [
            ['console.dashboard', __('Vue d’ensemble'), 'layout-dashboard'],
            ['console.customers.index', __('Clients'), 'users'],
            ['console.orders.index', __('Commandes'), 'receipt'],
            ['console.domains.index', __('Domaines'), 'globe'],
            ['console.merchants.index', __('Marchands'), 'store'],
        ],
        __('Hébergement') => [
            ['console.sites.index', __('Sites hébergés'), 'globe'],
            ['console.cpanel.index', __('Comptes cPanel'), 'server'],
            ['console.deployments.index', __('Installations'), 'cloud-upload'],
        ],
        __('Catalogue') => [
            ['console.plans.index', __('Offres'), 'package'],
            ['console.pricing.index', __('Tarifs'), 'tags'],
        ],
        __('Croissance') => [
            ['console.credits.index', __('Crédits IA'), 'wallet'],
            ['console.referrals.index', __('Affiliation'), 'handshake'],
            ['console.usage.index', __('Journal IA'), 'sparkles'],
        ],
        __('Réglages') => [
            ['console.integrations.index', __('Intégrations'), 'plug'],
            ['console.payments.index', __('Paiements'), 'credit-card'],
            ['console.messaging.index', __('Messagerie'), 'message-square'],
            ['console.suppliers.index', __('Fournisseurs'), 'truck'],
            ['console.operators.index', __('Exploitants et réglages'), 'user-cog'],
        ],
    ];
    $unread = $operator?->unreadNotifications()->count() ?? 0;
    $health = rescue(fn () => app(\App\Platform\Console\Overview::class)->health(), [], false);
    $healthy = collect($health)->where('ok', true)->count();
    $initials = collect(preg_split('/\s+/', trim((string) $operator?->name)))->filter()->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('');
@endphp
<div class="flex min-h-screen">
    {{-- Interrupteur du menu mobile (frère de la barre latérale, pour peer-checked). --}}
    <input type="checkbox" id="gp-nav" class="peer sr-only">
    {{-- Barre latérale (tiroir sur mobile). --}}
    <label for="gp-nav" class="fixed inset-0 z-30 hidden bg-night/50 peer-checked:block md:!hidden" aria-hidden="true"></label>
    <aside class="fixed inset-y-0 left-0 z-40 flex w-[17rem] -translate-x-full flex-col bg-night-deep text-indigo-100 transition-transform peer-checked:translate-x-0 md:sticky md:top-0 md:h-screen md:translate-x-0">
        <div class="flex items-center justify-between px-6 pb-5 pt-6">
            <a href="{{ route('console.dashboard') }}" class="block">
                <x-logo :size="30" :dark="true" />
                <span class="mt-2 inline-flex items-center gap-2 rounded-full border border-gold/30 px-2.5 py-0.5 text-[10px] font-bold uppercase tracking-[0.2em] text-gold-light">
                    <span class="h-1.5 w-1.5 rounded-full bg-gold"></span>{{ __('Console') }}
                </span>
            </a>
            <label for="gp-nav" class="grid h-9 w-9 place-items-center rounded-lg text-indigo-200 hover:bg-white/10 md:hidden" aria-label="{{ __('Fermer le menu') }}"><x-icon name="x" class="h-5 w-5" /></label>
        </div>
        <nav class="flex-1 space-y-5 overflow-y-auto px-4 pb-4 [scrollbar-width:thin] [scrollbar-color:rgba(255,255,255,.15)_transparent]" aria-label="{{ __('Console') }}">
            @foreach ($groups as $group => $items)
                <div>
                    <p class="px-3 pb-2 text-[10px] font-bold uppercase tracking-[0.2em] text-indigo-300/60">{{ $group }}</p>
                    <ul class="space-y-0.5">
                        @foreach ($items as [$route, $label, $icon])
                            @php
                                $active = request()->routeIs($route === 'console.dashboard' ? $route : str_replace('.index', '.*', $route));
                                $count = $badges[$route] ?? 0;
                            @endphp
                            <li>
                                <a href="{{ route($route) }}" @class([
                                    'group relative flex items-center gap-3 rounded-xl px-3 py-2 text-[14px] font-medium transition',
                                    'bg-white/[0.08] text-white' => $active,
                                    'text-indigo-200/90 hover:bg-white/[0.05] hover:text-white' => ! $active,
                                ]) @if ($active) aria-current="page" @endif>
                                    @if ($active)<span class="absolute -left-4 top-1/2 h-6 w-1 -translate-y-1/2 rounded-r-full bg-gold"></span>@endif
                                    <x-icon :name="$icon" @class(['h-[18px] w-[18px]', 'text-gold-light' => $active, 'text-indigo-300 group-hover:text-indigo-100' => ! $active]) />
                                    <span class="flex-1">{{ $label }}</span>
                                    @if ($count)<span class="min-w-6 rounded-full bg-brand-600 px-1.5 text-center text-[11px] font-bold leading-5 text-white">{{ $count }}</span>@endif
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endforeach
        </nav>
        <div class="border-t border-white/10 px-4 py-4">
            <a href="{{ url('/') }}" target="_blank" rel="noopener" class="flex items-center gap-3 rounded-xl px-3 py-2 text-sm text-indigo-200 hover:bg-white/[0.05] hover:text-white">
                <x-icon name="external-link" class="h-4 w-4" />{{ __('Voir la vitrine') }}
            </a>
        </div>
    </aside>

    <div class="flex min-w-0 flex-1 flex-col">
        {{-- Barre du haut : recherche, état des services, notifications, exploitant. --}}
        <header class="sticky top-0 z-20 border-b border-line bg-cream/95 backdrop-blur">
            <div class="mx-auto flex h-16 w-full max-w-[90rem] items-center gap-3 px-4 md:px-8">
                <label for="gp-nav" class="grid h-10 w-10 place-items-center rounded-xl text-night hover:bg-paper md:hidden" aria-label="{{ __('Ouvrir le menu') }}"><x-icon name="menu" class="h-5 w-5" /></label>
                <form action="{{ route('console.customers.index') }}" method="GET" class="relative max-w-md flex-1" role="search">
                    <x-icon name="search" class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
                    <input name="q" value="{{ request()->routeIs('console.customers.index') ? request('q') : '' }}" placeholder="{{ __('Rechercher un client (nom, e-mail)…') }}" aria-label="{{ __('Rechercher un client') }}"
                        class="h-10 w-full rounded-xl border border-line bg-white pl-10 pr-3 text-sm outline-none transition placeholder:text-slate-400 focus:border-brand-400 focus:ring-4 focus:ring-brand-100">
                </form>
                <div class="ml-auto flex items-center gap-1.5">
                    @if ($health)
                        <a href="{{ route('console.integrations.index') }}" class="hidden items-center gap-2 rounded-xl border border-line bg-white px-3 py-2 text-xs font-semibold text-night hover:border-brand-300 lg:inline-flex" title="{{ __('État des services') }}">
                            <span class="flex gap-1">@foreach ($health as $service)<span @class(['h-2 w-2 rounded-full', 'bg-emerald-500' => $service['ok'], 'bg-amber-400' => ! $service['ok']]) title="{{ $service['label'] }} : {{ $service['detail'] }}"></span>@endforeach</span>
                            {{ __(':ok/:total services prêts', ['ok' => $healthy, 'total' => count($health)]) }}
                        </a>
                    @endif
                    <x-notification-bell :href="route('console.notifications.index')" :count="$unread" class="text-night hover:bg-paper" />
                    <details class="relative">
                        <summary class="flex cursor-pointer list-none items-center gap-2 rounded-xl py-1 pl-1 pr-2 hover:bg-paper">
                            <span class="grid h-9 w-9 place-items-center rounded-full bg-night text-xs font-bold text-gold-light">{{ $initials ?: '?' }}</span>
                            <span class="hidden text-left leading-tight sm:block">
                                <span class="block text-sm font-semibold text-night">{{ $operator?->name }}</span>
                                <span class="block text-[11px] text-slate-500">{{ __('Exploitant') }}</span>
                            </span>
                            <x-icon name="chevron-down" class="hidden h-4 w-4 text-slate-400 sm:block" />
                        </summary>
                        <div class="absolute right-0 z-30 mt-2 w-60 rounded-2xl border border-line bg-white p-2 text-sm">
                            <p class="truncate px-3 py-2 text-xs text-slate-500">{{ $operator?->email }}</p>
                            <a href="{{ route('console.notifications.index') }}" class="flex items-center gap-2 rounded-lg px-3 py-2 text-night hover:bg-cream"><x-icon name="bell" class="h-4 w-4" />{{ __('Notifications') }}</a>
                            <a href="{{ route('console.integrations.index') }}" class="flex items-center gap-2 rounded-lg px-3 py-2 text-night hover:bg-cream"><x-icon name="plug" class="h-4 w-4" />{{ __('Intégrations') }}</a>
                            <a href="{{ route('console.two-factor.show') }}" class="flex items-center gap-2 rounded-lg px-3 py-2 text-night hover:bg-cream"><x-icon name="shield-check" class="h-4 w-4" />{{ __('Double authentification') }}</a>
                            <form method="POST" action="{{ route('console.logout') }}" class="mt-1 border-t border-line pt-1">@csrf
                                <button class="flex w-full items-center gap-2 rounded-lg px-3 py-2 text-left text-red-700 hover:bg-red-50"><x-icon name="log-out" class="h-4 w-4" />{{ __('Se déconnecter') }}</button>
                            </form>
                        </div>
                    </details>
                </div>
            </div>
        </header>

        <main class="mx-auto w-full max-w-[90rem] flex-1 px-4 py-8 md:px-8 md:py-10">
            @if (session('status'))
                <div class="mb-6 flex items-start gap-3 rounded-2xl border border-emerald-200 bg-white px-4 py-3 text-sm text-emerald-800"><x-icon name="circle-check" class="mt-px h-5 w-5 text-emerald-600" />{{ session('status') }}</div>
            @endif
            @if (session('warnings'))
                <div class="mb-6 flex items-start gap-3 rounded-2xl border border-amber-200 bg-white px-4 py-3 text-sm text-amber-900">
                    <x-icon name="triangle-alert" class="mt-px h-5 w-5 text-amber-600" />
                    <ul class="list-disc pl-4">@foreach (session('warnings') as $warning)<li>{{ $warning }}</li>@endforeach</ul>
                </div>
            @endif
            @if ($errors->any())
                <div class="mb-6 flex items-start gap-3 rounded-2xl border border-red-200 bg-white px-4 py-3 text-sm text-red-800">
                    <x-icon name="triangle-alert" class="mt-px h-5 w-5 text-red-600" />
                    <ul class="list-disc pl-4">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
                </div>
            @endif
            @yield('content')
        </main>
        <footer class="mx-auto w-full max-w-[90rem] px-4 pb-8 text-xs text-slate-400 md:px-8">{{ __('Console GeniusPress') }} · {{ now()->translatedFormat('l j F Y') }}</footer>
    </div>
</div>
</body>
</html>
