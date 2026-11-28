@extends('platform.layouts.console')
@section('title', __('Intégrations'))
@section('content')
@php
    $badge = fn (bool $ok, string $yes, string $no) => '<span class="rounded-full px-2 py-0.5 text-xs font-semibold '.($ok ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800').'">'.e($ok ? $yes : $no).'</span>';
@endphp
    <h1 class="text-2xl font-semibold tracking-tight">{{ __('Intégrations') }}</h1>
    <p class="mt-1 max-w-3xl text-sm text-slate-500">{{ __('Toutes les clés d’API de la plateforme au même endroit. Elles sont chiffrées et jamais réaffichées : seul un indice permet de les reconnaître. Laissez un champ vide pour garder la clé enregistrée.') }}</p>

    @if ($errors->any())
        <div class="mt-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">{{ $errors->first() }}</div>
    @endif

    {{-- État de chaque service, d'un coup d'œil. --}}
    <div class="mt-6 grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
        @foreach ([
            [__('Assistant IA (Anthropic)'), $ai['configured'], '#ia', null],
            [__('Connexion avec Google'), $google['configured'], '#google', null],
            [__('E-mails'), $mail['real'], '#email', null],
            [__('Paiements'), $payments['gateway'] !== 'monerails' || $payments['usable'], null, route('console.payments.index')],
            [__('SMS'), $sms['enabled'], null, route('console.messaging.index')],
            [__('Fournisseur LWS'), $lws['configured'], null, route('console.suppliers.index')],
        ] as [$label, $ok, $anchor, $url])
            <a href="{{ $url ?? $anchor }}" class="flex items-center justify-between gap-3 rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm hover:border-brand-300">
                <span class="font-medium text-slate-800">{{ $label }}</span>
                {!! $badge($ok, __('Prêt'), __('À configurer')) !!}
            </a>
        @endforeach
    </div>

    <form method="POST" action="{{ route('console.integrations.settings') }}" class="mt-8 grid gap-6 lg:grid-cols-2">
        @csrf @method('PUT')
        <section id="ia" class="scroll-mt-20 space-y-4 rounded-xl border border-slate-200 bg-white p-6">
            <div class="flex items-center justify-between gap-3">
                <h2 class="font-semibold">{{ __('Assistant IA (Anthropic)') }}</h2>
                {!! $badge($ai['configured'], __('Prêt'), __('À configurer')) !!}
            </div>
            <p class="text-sm text-slate-500">{{ __('Clé utilisée par la plateforme : assistant de la vitrine, et relais IA des sites connectés aux comptes clients (facturé sur leurs crédits).') }}</p>
            <x-field name="anthropic_api_key" type="password" :label="__('Clé API Anthropic')" autocomplete="new-password"
                :hint="$ai['hint'] ? __('Clé enregistrée : :hint. Laissez vide pour la garder.', ['hint' => $ai['hint']]) : ($ai['env'] ? __('Clé lue dans le fichier .env (ANTHROPIC_API_KEY). Une clé saisie ici la remplace.') : __('console.anthropic.com → API Keys.'))" />
            @if ($ai['hint'])<label class="flex items-center gap-2 text-sm"><input type="checkbox" name="anthropic_remove" value="1"> {{ __('Supprimer la clé enregistrée') }}</label>@endif
            <p class="text-xs {{ $ai['hosted'] ? 'text-slate-500' : 'text-amber-700' }}">{{ $ai['hosted'] ? __('Sites hébergés : clé GP_HOSTING_AI_KEY présente dans le .env du serveur.') : __('Sites hébergés : GP_HOSTING_AI_KEY absente du .env du serveur ; leur assistant IA restera inactif.') }}</p>
        </section>

        <section id="google" class="scroll-mt-20 space-y-4 rounded-xl border border-slate-200 bg-white p-6">
            <div class="flex items-center justify-between gap-3">
                <h2 class="font-semibold">{{ __('Connexion avec Google') }}</h2>
                {!! $badge($google['configured'], __('Prêt'), __('À configurer')) !!}
            </div>
            <p class="text-sm text-slate-500">{{ __('Bouton « Continuer avec Google » de l’espace client. Créez un identifiant OAuth (application Web) dans la console Google Cloud et déclarez ces adresses de redirection :') }}</p>
            <ul class="space-y-1">
                @foreach ($google['redirects'] as $redirect)<li><code class="block break-all rounded bg-slate-50 px-2 py-1 text-xs">{{ $redirect }}</code></li>@endforeach
            </ul>
            <x-field name="google_client_id" :label="__('Identifiant client')" :value="$google['clientId']" autocomplete="off" placeholder="….apps.googleusercontent.com" />
            <x-field name="google_client_secret" type="password" :label="__('Secret client')" autocomplete="new-password"
                :hint="$google['hint'] ? __('Secret enregistré : :hint. Laissez vide pour le garder.', ['hint' => $google['hint']]) : null" />
            @if ($google['hint'])<label class="flex items-center gap-2 text-sm"><input type="checkbox" name="google_remove" value="1"> {{ __('Supprimer l’identifiant et le secret enregistrés') }}</label>@endif
        </section>

        <div class="lg:col-span-2">
            <button class="rounded-lg bg-brand-600 px-4 py-2 text-sm font-semibold text-white hover:bg-brand-500">{{ __('Enregistrer') }}</button>
        </div>
    </form>

    <div class="mt-6 grid gap-6 lg:grid-cols-2">
        <section id="email" class="scroll-mt-20 space-y-3 rounded-xl border border-slate-200 bg-white p-6">
            <div class="flex items-center justify-between gap-3">
                <h2 class="font-semibold">{{ __('E-mails') }}</h2>
                {!! $badge($mail['real'], __('Prêt'), __('À configurer')) !!}
            </div>
            <p class="text-sm text-slate-500">{{ __('Serveur d’envoi réglé dans le fichier .env du serveur (MAIL_MAILER, MAIL_HOST, MAIL_USERNAME, MAIL_PASSWORD, MAIL_FROM_ADDRESS).') }}</p>
            <dl class="grid grid-cols-[auto_1fr] gap-x-4 gap-y-1 text-sm">
                <dt class="text-slate-500">{{ __('Méthode') }}</dt><dd class="font-medium">{{ $mail['mailer'] }}@unless ($mail['real']) <span class="text-amber-700">— {{ __('aucun e-mail réel n’est envoyé') }}</span>@endunless</dd>
                @if ($mail['host'])<dt class="text-slate-500">{{ __('Serveur') }}</dt><dd>{{ $mail['host'] }}</dd>@endif
                <dt class="text-slate-500">{{ __('Expéditeur') }}</dt><dd>{{ $mail['from'] }}</dd>
            </dl>
            <form method="POST" action="{{ route('console.integrations.mail') }}">@csrf
                <button class="rounded-lg border border-slate-300 px-3 py-2 text-sm font-medium hover:bg-slate-50">{{ __('M’envoyer un e-mail d’essai') }}</button>
            </form>
        </section>

        <section class="space-y-3 rounded-xl border border-slate-200 bg-white p-6">
            <h2 class="font-semibold">{{ __('Autres intégrations') }}</h2>
            <ul class="divide-y divide-slate-100 text-sm">
                <li class="flex items-center justify-between gap-3 py-2"><span>{{ __('Paiements (Monerails)') }} <span class="text-xs text-slate-500">{{ $payments['gateway'] === 'monerails' ? ($payments['mode'] === 'live' ? __('production') : __('test')) : __('prestataire de test') }}</span></span><a href="{{ route('console.payments.index') }}" class="font-medium text-brand-600 hover:text-brand-500">{{ __('Régler') }}</a></li>
                <li class="flex items-center justify-between gap-3 py-2"><span>{{ __('SMS (Africa’s Talking)') }}</span><a href="{{ route('console.messaging.index') }}" class="font-medium text-brand-600 hover:text-brand-500">{{ __('Régler') }}</a></li>
                <li class="flex items-center justify-between gap-3 py-2"><span>{{ __('Domaines et hébergement web (LWS)') }} <span class="text-xs text-slate-500">{{ $lws['configured'] ? ($lws['test'] ? __('mode test') : __('production')) : '' }}</span></span><a href="{{ route('console.suppliers.index') }}" class="font-medium text-brand-600 hover:text-brand-500">{{ __('Régler') }}</a></li>
            </ul>
        </section>
    </div>
@endsection
