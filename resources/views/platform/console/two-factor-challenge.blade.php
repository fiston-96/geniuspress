@extends('layouts.auth')
@section('title', __('Console GeniusPress'))
@section('content')
    <p class="text-xs font-semibold uppercase tracking-[0.14em] text-brand-600">{{ __('Exploitation') }}</p>
    <h1 class="mt-1 text-xl font-semibold">{{ __('Code de vérification') }}</h1>
    <p class="mt-1 text-sm text-slate-500">{{ __('Entrez le code à 6 chiffres de votre appli d’authentification, ou l’un de vos codes de secours.') }}</p>
    <form method="POST" action="{{ route('console.two-factor.challenge') }}" class="mt-6 space-y-4">
        @csrf
        <x-field name="code" :label="__('Code')" required autofocus autocomplete="one-time-code" inputmode="text" maxlength="20" />
        <button class="w-full rounded-lg bg-brand-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-brand-500">{{ __('Vérifier') }}</button>
    </form>
    <p class="mt-4 text-center text-sm"><a href="{{ route('console.login') }}" class="font-medium text-brand-600 hover:underline">{{ __('Revenir à la connexion') }}</a></p>
@endsection
