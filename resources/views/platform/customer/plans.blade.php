@extends('platform.layouts.customer')
@section('title', __('Offres'))
@section('content')
@php use App\Platform\Labels; use App\Platform\Money; @endphp
    <h1 class="text-2xl font-semibold tracking-tight">{{ __('Offres') }}</h1>
    <p class="mt-1 text-sm text-slate-500">{{ __('Paiement en ligne sécurisé, dans votre devise.') }}</p>

    @if ($services->isNotEmpty() || $subscriptions->isNotEmpty())
        <section id="services" class="mt-6 rounded-xl border border-slate-200 bg-white p-6">
            <h2 class="font-semibold">{{ __('Vos services') }}</h2>
            <ul class="mt-3 divide-y divide-slate-100 text-sm">
                @foreach ($subscriptions as $subscription)
                    <li class="flex flex-wrap items-center justify-between gap-2 py-2">
                        <div>
                            <p class="font-medium">{{ $subscription->label() }}</p>
                            @if ($end = $subscription->endsAt())<p @class(['text-xs', 'text-slate-500' => $end->isFuture(), 'text-red-700' => $end->isPast()])>{{ $end->isFuture() ? __('Actif jusqu’au :date', ['date' => $end->isoFormat('LL')]) : __('Terminé depuis le :date', ['date' => $end->isoFormat('LL')]) }}</p>@endif
                        </div>
                        @if ($subscription->renewalDue())
                            <form method="POST" action="{{ route('platform.customer.subscriptions.renew', $subscription) }}">@csrf
                                <button class="rounded-lg bg-brand-600 px-3 py-1.5 text-sm font-semibold text-white hover:bg-brand-700">{{ __('Renouveler') }}</button>
                            </form>
                        @endif
                    </li>
                @endforeach
                @foreach ($services as $service)
                    <li class="py-2">
                        <div class="flex flex-wrap items-baseline justify-between gap-2">
                            <span class="font-medium">{{ $service->label() }}</span>
                            <span @class(['rounded-full px-2 py-0.5 text-xs font-semibold',
                                'bg-emerald-100 text-emerald-800' => $service->status === 'active' && ! $service->pending_action,
                                'bg-amber-100 text-amber-800' => $service->status === 'pending' || $service->pending_action,
                                'bg-red-100 text-red-700' => in_array($service->status, ['failed', 'expired'], true) && ! $service->pending_action])>
                                {{ $service->status === 'pending' ? __('En préparation') : ($service->pending_action === 'renew' ? __('Renouvellement en cours') : Labels::status($service->status)) }}
                            </span>
                        </div>
                        @if ($service->expires_at && $service->status === 'active')<p class="text-xs text-slate-500">{{ __('Actif jusqu’au :date', ['date' => $service->expires_at->isoFormat('LL')]) }}</p>@endif
                        @if ($service->status === 'pending')<p class="text-xs text-slate-500">{{ __('Notre équipe prépare ce service : vous serez prévenu par e-mail dès qu’il est prêt.') }}</p>@endif
                        @if ($service->note)<p class="mt-1 whitespace-pre-line text-slate-600">{{ $service->note }}</p>@endif
                        @if ($service->hasCpanel())
                            {{-- Hébergement cPanel : ouvert en un clic, sans mot de passe. --}}
                            <div class="mt-2 flex flex-wrap items-center gap-2">
                                <form method="POST" action="{{ route('platform.customer.services.open', [$service, 'cpanel']) }}" target="_blank">@csrf
                                    <button class="inline-flex items-center gap-1.5 rounded-lg bg-night px-3 py-1.5 text-sm font-semibold text-white hover:bg-night-soft"><x-icon name="server" class="h-4 w-4" />{{ __('Ouvrir cPanel') }}</button>
                                </form>
                                <form method="POST" action="{{ route('platform.customer.services.open', [$service, 'webmail']) }}" target="_blank">@csrf
                                    <button class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 px-3 py-1.5 text-sm font-medium text-night hover:bg-paper"><x-icon name="mail" class="h-4 w-4" />{{ __('Webmail') }}</button>
                                </form>
                                @if ($service->domain && config('hosting.enabled'))
                                    <a href="{{ route('platform.customer.deployments.create') }}" class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 px-3 py-1.5 text-sm font-medium text-night hover:bg-paper"><x-icon name="rocket" class="h-4 w-4" />{{ __('Installer mon site GeniusPress ici') }}</a>
                                @endif
                                @php($usage = app(\App\Platform\Suppliers\Whm\WhmAccounts::class)->usage($service))
                                @if ($usage)<span class="text-xs text-slate-500">{{ $usage['limit'] ? __('Espace utilisé : :used Mo sur :limit Mo', ['used' => round($usage['used']), 'limit' => round($usage['limit'])]) : __('Espace utilisé : :used Mo', ['used' => round($usage['used'])]) }}</span>@endif
                            </div>
                            @if ($service->server_ip)
                                <details class="mt-2 rounded-lg border border-slate-200 bg-paper/60 px-3 py-2 text-xs">
                                    <summary class="cursor-pointer font-medium text-slate-700">{{ __('Relier :domain à cet hébergement', ['domain' => $service->domain]) }}</summary>
                                    @if ($domainNames->contains($service->domain))
                                        <p class="mt-2 text-slate-600">{{ __('Votre domaine est géré ici : nous dirigeons le site (@, www) et les e-mails (mail, MX) vers votre hébergement. Vos autres enregistrements sont gardés.') }}</p>
                                        <form method="POST" action="{{ route('platform.customer.services.domain', $service) }}" class="mt-2" onsubmit="return confirm(@js(__('Diriger le site et les e-mails de ce domaine vers votre hébergement ?')))">@csrf
                                            <button class="rounded-lg bg-brand-600 px-3 py-1.5 text-sm font-semibold text-white hover:bg-brand-700">{{ __('Relier automatiquement') }}</button>
                                        </form>
                                    @else
                                        <p class="mt-2 text-slate-600">{{ __('Ajoutez ces enregistrements dans la zone DNS du domaine, chez son gestionnaire :') }}</p>
                                        <table class="mt-2 font-mono">
                                            @foreach (\App\Platform\Domains\HostingDns::records($service->domain, $service->server_ip) as $record)
                                                <tr><td class="pr-3 font-semibold">{{ $record['type'] }}</td><td class="pr-3">{{ $record['name'] }}</td><td class="break-all">{{ $record['value'] }}</td></tr>
                                            @endforeach
                                        </table>
                                    @endif
                                </details>
                            @endif
                        @elseif ($service->provider === 'whm' && $service->status === 'expired')
                            <p class="mt-1 text-xs text-red-700">{{ __('Hébergement suspendu depuis l’échéance : site et e-mails coupés, vos fichiers sont gardés. Renouvelez pour le réactiver tout de suite.') }}</p>
                        @endif
                        @if ($service->renewalDue())
                            <form method="POST" action="{{ route('platform.customer.services.renew', $service) }}" class="mt-2">@csrf
                                <button class="rounded-lg bg-brand-600 px-3 py-1.5 text-sm font-semibold text-white hover:bg-brand-700">{{ __('Renouveler') }}</button>
                            </form>
                        @endif
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    @forelse ($plans as $kind => $group)
        <h2 id="{{ $kind }}" class="mt-8 font-semibold">{{ Labels::kind($kind) }}</h2>
        <div class="mt-3 grid gap-4 md:grid-cols-3">
            @foreach ($group as $plan)
                <div class="flex flex-col rounded-xl border border-slate-200 bg-white p-6">
                    <h3 class="font-semibold">{{ $plan->label() }}</h3>
                    <p class="mt-2 text-3xl font-bold tracking-tight text-night">{{ Money::short($plan->price, $plan->currency) }} <span class="text-sm font-normal text-slate-500">{{ $plan->periodLabel() }}</span></p>
                    <x-platform.local-price :amount="$plan->price" :currency="$plan->currency" class="block" />
                    @if ($plan->summary())<p class="mt-2 text-sm text-slate-600">{{ $plan->summary() }}</p>@endif
                    <ul class="mt-3 flex-1 space-y-1 text-sm text-slate-600">
                        @if ($plan->ai_credits > 0)<li>✓ {{ __(':amount de crédits IA', ['amount' => Money::micros($plan->ai_credits)]) }}</li>@endif
                        @if ($plan->trial_days > 0)<li>✓ {{ __(':days jours d’essai gratuit', ['days' => $plan->trial_days]) }}</li>@endif
                        @if ($plan->kind === 'hosting')<li>✓ {{ \App\Platform\PlanLimits::summary($plan) }}</li>@endif
                        @foreach ($plan->featureList() as $feature)<li>✓ {{ $feature }}</li>@endforeach
                    </ul>
                    <form method="POST" action="{{ route('platform.customer.plans.buy', $plan) }}" class="mt-4 space-y-2">@csrf
                        @if ($plan->isSupplied())
                            @if ($plan->needs_domain)
                                <label class="block text-xs font-medium text-slate-600">{{ __('Nom de domaine') }}
                                    <input name="domain" required list="gp-domains" placeholder="monassociation.org" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm font-normal">
                                </label>
                            @endif
                            @if ($plan->perUnit())
                                <label class="block text-xs font-medium text-slate-600">{{ __('Nombre de boîtes') }}
                                    <input name="quantity" type="number" min="1" max="100" value="1" class="mt-1 block w-24 rounded-lg border border-slate-300 px-3 py-2 text-sm font-normal">
                                </label>
                            @endif
                            @if (in_array($plan->kind, ['mail', 'storage'], true))
                                <label class="block text-xs font-medium text-slate-600">{{ $plan->kind === 'mail' ? __('Adresses souhaitées') : __('Précisions (facultatif)') }}
                                    <textarea name="request" rows="2" @if ($plan->kind === 'mail') placeholder="contact@…, direction@…" @endif class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm font-normal"></textarea>
                                </label>
                            @endif
                        @endif
                        <button class="w-full rounded-lg bg-brand-600 px-4 py-2 text-sm font-semibold text-white hover:bg-brand-500">{{ $kind === 'ai_credits' ? __('Acheter') : __('Souscrire') }}</button>
                    </form>
                </div>
            @endforeach
        </div>
    @empty
        <p class="mt-6 text-sm text-slate-500">{{ __('Aucune offre pour le moment.') }}</p>
    @endforelse
    <datalist id="gp-domains">@foreach ($domainNames as $name)<option value="{{ $name }}">@endforeach</datalist>
@endsection
