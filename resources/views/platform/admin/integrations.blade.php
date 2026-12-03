@extends('platform.layouts.console')
@section('title', __('Intégrations'))
@section('content')
@php
    $badge = fn (bool $ok, string $yes, string $no) => '<span class="rounded-full px-2 py-0.5 text-xs font-semibold '.($ok ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800').'">'.e($ok ? $yes : $no).'</span>';
@endphp
    <x-console.header :title="__('Intégrations')" icon="plug" :eyebrow="__('Réglages')" :subtitle="__('Toutes les clés d’API de la plateforme au même endroit. Elles sont chiffrées et jamais réaffichées : seul un indice permet de les reconnaître. Laissez un champ vide pour garder la clé enregistrée.')" />


    {{-- État de chaque service, d'un coup d'œil. --}}
    <div class="grid grid-cols-2 gap-2 sm:grid-cols-3 xl:grid-cols-6">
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
            {{-- Les sites hébergés passent par cette clé (relais), sur les crédits de leurs clients. --}}
            <p class="text-xs {{ $ai['configured'] ? 'text-slate-500' : 'text-amber-700' }}">{{ $ai['configured'] ? __('Sites hébergés et sites connectés : leur assistant IA passe par cette clé et consomme les crédits de leurs clients.') : __('Sans cette clé, l’assistant IA des sites hébergés et des sites connectés reste inactif.') }}</p>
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
        <section id="email" class="scroll-mt-20 space-y-4 rounded-xl border border-slate-200 bg-white p-6">
            <div class="flex items-center justify-between gap-3">
                <h2 class="font-semibold">{{ __('E-mails') }}</h2>
                {!! $badge($mail['real'], __('Prêt'), __('À configurer')) !!}
            </div>
            <p class="text-sm text-slate-500">{{ __('Serveur d’envoi des e-mails de la plateforme : inscriptions, mots de passe oubliés, factures, notifications. Utilisez une adresse de votre domaine (ex. noreply@geniuspress.site).') }}</p>
            <form method="POST" action="{{ route('console.integrations.mailer') }}" class="space-y-4">@csrf @method('PUT')
                <div class="grid gap-4 sm:grid-cols-[1fr_7rem]">
                    <x-field name="mail_host" :label="__('Serveur SMTP')" :value="$mail['form']['host']" placeholder="mail.geniuspress.site" autocomplete="off" />
                    <x-field name="mail_port" type="number" :label="__('Port')" :value="$mail['form']['port']" />
                </div>
                <div>
                    <span class="mb-1.5 block text-sm font-medium text-slate-700">{{ __('Sécurité') }}</span>
                    <div class="flex flex-wrap gap-4 text-sm">
                        @foreach (\App\Platform\MailSettings::SCHEMES as $value => $label)
                            <label class="flex items-center gap-2"><input type="radio" name="mail_scheme" value="{{ $value }}" @checked(old('mail_scheme', $mail['form']['scheme']) === $value)> {{ $label }}</label>
                        @endforeach
                    </div>
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <x-field name="mail_username" :label="__('Identifiant (souvent l’adresse e-mail)')" :value="$mail['form']['username']" autocomplete="off" />
                    <x-field name="mail_password" type="password" :label="__('Mot de passe')" autocomplete="new-password"
                        :hint="$mail['form']['password_hint'] ? __('Mot de passe enregistré (:hint). Laissez vide pour le garder.', ['hint' => $mail['form']['password_hint']]) : null" />
                </div>
                @if ($mail['form']['password_hint'])<label class="flex items-center gap-2 text-sm"><input type="checkbox" name="mail_password_remove" value="1"> {{ __('Supprimer le mot de passe enregistré') }}</label>@endif
                <div class="grid gap-4 sm:grid-cols-2">
                    <x-field name="mail_from_address" type="email" :label="__('Adresse d’expédition')" :value="$mail['form']['from_address']" placeholder="noreply@geniuspress.site" />
                    <x-field name="mail_from_name" :label="__('Nom d’expédition')" :value="$mail['form']['from_name']" />
                </div>
                <label class="flex items-start gap-2 text-sm"><input type="hidden" name="mail_hosted" value="0"><input type="checkbox" name="mail_hosted" value="1" @checked($mail['form']['hosted']) class="mt-0.5"> <span>{{ __('Les sites hébergés envoient aussi par ce serveur, au nom de chaque site (formulaires de contact, newsletter, mots de passe oubliés).') }}</span></label>
                <details class="rounded-lg bg-cream px-3 py-2 text-xs text-slate-600">
                    <summary class="cursor-pointer font-semibold text-night">{{ __('Où trouver ces réglages ?') }}</summary>
                    <ul class="mt-2 space-y-1">
                        <li><strong>{{ __('Mail pro LWS') }}</strong> : {{ __('serveur mail.votre-domaine, port 465, SSL ; identifiant = l’adresse complète, mot de passe de la boîte.') }}</li>
                        <li><strong>Google Workspace / Gmail</strong> : {{ __('smtp.gmail.com, port 587, STARTTLS ; mot de passe d’application (sécurité du compte Google).') }}</li>
                        <li><strong>Brevo</strong> : {{ __('smtp-relay.brevo.com, port 587, STARTTLS ; identifiant et clé SMTP de votre compte Brevo.') }}</li>
                    </ul>
                </details>
                <div class="flex flex-wrap items-center gap-2">
                    <button class="rounded-lg bg-brand-600 px-4 py-2 text-sm font-semibold text-white hover:bg-brand-500">{{ __('Enregistrer') }}</button>
                    <button form="gp-mail-test" class="rounded-lg border border-slate-300 px-3 py-2 text-sm font-medium hover:bg-slate-50">{{ __('M’envoyer un e-mail d’essai') }}</button>
                </div>
                <p class="text-xs text-slate-500">{{ __('Méthode actuelle : :mailer', ['mailer' => $mail['mailer']]) }}@if ($mail['host']) · {{ $mail['host'] }}@endif · {{ $mail['from'] }}@unless ($mail['real']) <span class="text-amber-700">— {{ __('aucun e-mail réel n’est envoyé') }}</span>@endunless</p>
            </form>
            <form id="gp-mail-test" method="POST" action="{{ route('console.integrations.mail') }}" class="hidden">@csrf</form>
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
