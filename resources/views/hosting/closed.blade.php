@extends('layouts.auth')
@section('title', $suspended ? __('Site suspendu') : ($manifest->isTrial() ? __('Essai terminé') : __('Site indisponible')))
@section('content')
    <div class="text-center">
        @if ($suspended)
            <h1 class="text-xl font-semibold">{{ __('Ce site est suspendu') }}</h1>
            <p class="mt-2 text-sm text-slate-600">{{ __('Ce site n’est pas disponible pour le moment.') }}</p>
        @elseif (! $manifest->isTrial())
            <h1 class="text-xl font-semibold">{{ __('Ce site est momentanément indisponible') }}</h1>
            <p class="mt-2 text-sm text-slate-600">{{ __('Son hébergement n’a pas encore été renouvelé. Son contenu est gardé.') }}</p>
            <p class="mt-4 text-sm">
                <a href="{{ $manifest->upgradeUrl() ?? route('login') }}" class="font-medium text-brand-600 hover:text-brand-500">{{ __('Vous êtes le propriétaire ? Renouvelez votre offre pour le remettre en ligne.') }}</a>
            </p>
        @else
            <h1 class="text-xl font-semibold">{{ __('Ce site d’essai est terminé') }}</h1>
            <p class="mt-2 text-sm text-slate-600">{{ __('Ce site a été créé avec GeniusPress pendant un essai gratuit, qui est arrivé à son terme.') }}</p>
            <p class="mt-4 text-sm">
                <a href="{{ route('login') }}" class="font-medium text-brand-600 hover:text-brand-500">{{ __('Vous êtes le propriétaire ? Connectez-vous pour exporter votre site ou choisir une offre.') }}</a>
            </p>
        @endif
    </div>
@endsection
