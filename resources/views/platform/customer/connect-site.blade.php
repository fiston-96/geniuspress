@extends('platform.layouts.customer')
@section('title', __('Connecter un site'))
@section('content')
    <div class="mx-auto max-w-xl">
        <div class="rounded-2xl border border-line bg-white p-8">
            <span class="grid h-12 w-12 place-items-center rounded-2xl bg-night text-gold-light"><x-icon name="link" class="h-6 w-6" /></span>
            <h1 class="mt-5 text-2xl font-bold tracking-tight text-night">{{ __('Connecter ce site à votre compte ?') }}</h1>
            <div class="mt-4 rounded-xl border border-line bg-cream p-4">
                <p class="font-semibold text-night">{{ $name }}</p>
                <p class="mt-0.5 break-all text-sm text-slate-600">{{ $site }}</p>
            </div>
            <p class="mt-5 text-sm text-slate-600">{{ __('Ce site GeniusPress pourra :') }}</p>
            <ul class="mt-2 space-y-2 text-sm text-slate-700">
                <li class="flex gap-2"><x-icon name="sparkles" class="mt-0.5 h-4 w-4 shrink-0 text-brand-600" />{{ __('utiliser l’assistant IA avec les crédits de votre compte ;') }}</li>
                <li class="flex gap-2"><x-icon name="layout-template" class="mt-0.5 h-4 w-4 shrink-0 text-brand-600" />{{ __('installer les modèles que vous avez achetés.') }}</li>
            </ul>
            <p class="mt-4 text-xs text-slate-500">{{ __('Connecté en tant que :name (:email). Vous pourrez déconnecter ce site à tout moment depuis « Mon compte ».', ['name' => $customer->name, 'email' => $customer->email]) }}</p>
            <p class="mt-2 text-xs text-amber-700">{{ __('N’acceptez que si vous venez de cliquer sur « Connecter mon compte GeniusPress » dans l’administration de :host.', ['host' => $host]) }}</p>

            <div class="mt-6 flex flex-wrap gap-3">
                @foreach (['approve' => [__('Autoriser'), 'bg-brand-600 text-white hover:bg-brand-700'], 'deny' => [__('Refuser'), 'border border-line text-night hover:bg-paper']] as $action => [$label, $class])
                    <form method="POST" action="{{ route('platform.customer.connect.'.$action) }}">
                        @csrf
                        @foreach (['name', 'site', 'return', 'state', 'challenge'] as $field)<input type="hidden" name="{{ $field }}" value="{{ $$field }}">@endforeach
                        <button class="rounded-lg px-5 py-2.5 text-sm font-semibold {{ $class }}">{{ $label }}</button>
                    </form>
                @endforeach
            </div>
        </div>
    </div>
@endsection
