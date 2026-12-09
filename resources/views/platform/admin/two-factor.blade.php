@extends('platform.layouts.console')
@section('title', __('Double authentification'))
@section('content')
    <x-console.header :title="__('Double authentification')" icon="shield-check" :eyebrow="__('Sécurité')"
        :subtitle="__('Obligatoire pour entrer dans la console : après le mot de passe, un code à 6 chiffres de votre appli d’authentification (Google Authenticator, Microsoft Authenticator, Authy…).')" />

    <div class="grid gap-6 lg:grid-cols-2">
        @if ($codes)
            <section class="rounded-2xl border border-amber-200 bg-amber-50 p-6 lg:col-span-2">
                <h2 class="flex items-center gap-2 font-semibold text-amber-900"><x-icon name="key-round" class="h-5 w-5" />{{ __('Vos codes de secours') }}</h2>
                <p class="mt-1 text-sm text-amber-900">{{ __('Affichés une seule fois. Chacun remplace le code de l’appli une fois, si vous perdez votre téléphone. Notez-les ou imprimez-les, hors de cet ordinateur.') }}</p>
                <ul class="mt-4 grid grid-cols-2 gap-2 font-mono text-sm sm:grid-cols-4">@foreach ($codes as $code)<li class="rounded-lg bg-white px-3 py-2 text-center">{{ $code }}</li>@endforeach</ul>
            </section>
        @endif

        @if (! $operator->hasTwoFactor())
            <section class="rounded-2xl border border-line bg-white p-6">
                <h2 class="flex items-center gap-2 font-semibold"><x-icon name="smartphone" class="h-5 w-5" />{{ __('1. Ajoutez GeniusPress à votre appli') }}</h2>
                <p class="mt-1 text-sm text-slate-600">{{ __('Dans l’appli, choisissez « Ajouter un compte », puis lisez ce QR code.') }}</p>
                <div class="mt-4 w-48 rounded-xl border border-line p-2">{!! $qr !!}</div>
                <p class="mt-3 text-xs text-slate-500">{{ __('Sans appareil photo, saisissez cette clé :') }}</p>
                <p class="mt-1 select-all break-all font-mono text-sm tracking-wider">{{ trim(chunk_split($secret, 4, ' ')) }}</p>
            </section>
            <section class="rounded-2xl border border-line bg-white p-6">
                <h2 class="flex items-center gap-2 font-semibold"><x-icon name="shield-check" class="h-5 w-5" />{{ __('2. Confirmez avec un code') }}</h2>
                <p class="mt-1 text-sm text-slate-600">{{ __('Entrez le code à 6 chiffres affiché par l’appli. Vous recevrez ensuite vos codes de secours.') }}</p>
                <form method="POST" action="{{ route('console.two-factor.confirm') }}" class="mt-4 space-y-3">@csrf
                    <x-field name="code" :label="__('Code')" required autofocus autocomplete="one-time-code" inputmode="numeric" maxlength="20" />
                    <button class="rounded-lg bg-brand-600 px-5 py-2 text-sm font-semibold text-white hover:bg-brand-500">{{ __('Activer') }}</button>
                </form>
            </section>
        @else
            <section class="rounded-2xl border border-line bg-white p-6">
                <h2 class="flex items-center gap-2 font-semibold text-emerald-800"><x-icon name="shield-check" class="h-5 w-5" />{{ __('Activée') }}</h2>
                <p class="mt-1 text-sm text-slate-600">{{ __('Depuis le :date. Codes de secours restants : :count.', ['date' => $operator->two_factor_confirmed_at->isoFormat('LL'), 'count' => $operator->recoveryCodesLeft()]) }}</p>
                <p class="mt-3 text-sm text-slate-600">{{ __('Téléphone perdu ou changé : utilisez un code de secours, puis demandez à un autre exploitant de réinitialiser votre double authentification.') }}</p>
            </section>
            <section class="rounded-2xl border border-line bg-white p-6">
                <h2 class="flex items-center gap-2 font-semibold"><x-icon name="key-round" class="h-5 w-5" />{{ __('Nouveaux codes de secours') }}</h2>
                <p class="mt-1 text-sm text-slate-600">{{ __('Les anciens codes ne marcheront plus. Confirmez avec un code de l’appli.') }}</p>
                <form method="POST" action="{{ route('console.two-factor.recovery') }}" class="mt-4 space-y-3">@csrf
                    <x-field name="code" :label="__('Code')" required autocomplete="one-time-code" inputmode="numeric" maxlength="20" />
                    <button class="rounded-lg border border-slate-300 px-5 py-2 text-sm font-semibold hover:bg-slate-50">{{ __('Créer de nouveaux codes') }}</button>
                </form>
            </section>
        @endif
    </div>
@endsection
