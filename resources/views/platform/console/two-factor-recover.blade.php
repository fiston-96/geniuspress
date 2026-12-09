@extends('layouts.auth')
@section('title', __('Console GeniusPress'))
@section('content')
    <p class="text-xs font-semibold uppercase tracking-[0.14em] text-brand-600">{{ __('Exploitation') }}</p>
    <h1 class="mt-1 text-xl font-semibold">{{ __('Réinitialiser la double authentification') }}</h1>
    <p class="mt-1 text-sm text-slate-500">{{ __('Le compte :email n’aura plus de double authentification. Vous la configurerez de nouveau juste après, avec votre mot de passe et votre nouveau téléphone. Les exploitants en sont prévenus.', ['email' => $operator->email]) }}</p>
    <form method="POST" action="{{ request()->fullUrl() }}" class="mt-6">@csrf
        <button class="w-full rounded-lg bg-brand-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-brand-500">{{ __('Réinitialiser') }}</button>
    </form>
    <p class="mt-4 text-center text-sm"><a href="{{ route('console.login') }}" class="text-slate-500 hover:underline">{{ __('Revenir à la connexion') }}</a></p>
@endsection
