@extends('platform.layouts.customer')
@section('title', __('Installer mon site sur mon hébergement'))
@section('content')
@php
    $input = 'mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm font-normal';
    $target = old('target', $services->isNotEmpty() ? 'service' : 'cpanel');
    $statusLabel = fn (string $s) => match ($s) { 'done' => __('Terminée'), 'failed' => __('À reprendre'), default => __('En cours') };
@endphp
    <div class="flex items-center gap-4">
        <span class="grid h-12 w-12 place-items-center rounded-2xl bg-night text-gold-light"><x-icon name="server" class="h-6 w-6" /></span>
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-night">{{ __('Installer mon site sur mon hébergement') }}</h1>
            <p class="text-sm text-slate-500">{{ __('Copiez un de vos sites GeniusPress sur votre hébergement cPanel, en quelques minutes et sans rien installer vous-même.') }}</p>
        </div>
    </div>

    @if ($sites->isEmpty())
        <div class="mt-8 rounded-2xl border border-line bg-white p-6 text-sm text-slate-600">
            {{ __('Vous n’avez pas encore de site en ligne à copier.') }}
            <a href="{{ route('hosting.trial') }}" class="font-semibold text-brand-700 hover:underline">{{ __('Créer mon site') }}</a>
        </div>
    @else
    <form method="POST" action="{{ route('platform.customer.deployments.store') }}" class="mt-8 grid gap-6 lg:grid-cols-[1fr_20rem]">
        @csrf
        <div class="space-y-6">
            {{-- 1. Le site --}}
            <section class="rounded-2xl border border-line bg-white p-6">
                <h2 class="font-semibold text-night">{{ __('1. Le site à installer') }}</h2>
                <label class="mt-3 block text-xs font-medium text-slate-600">{{ __('Site') }}
                    <select name="site" required class="{{ $input }}">
                        @foreach ($sites as $s)
                            <option value="{{ $s->slug }}" @selected(old('site', $selected) === $s->slug)>{{ $s->name }} — {{ $s->host }}</option>
                        @endforeach
                    </select>
                </label>
                @error('site')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                <p class="mt-2 text-xs text-slate-500">{{ __('Pages, médias, menus, thème et réglages sont copiés. Votre site chez GeniusPress reste en place.') }}</p>
            </section>

            {{-- 2. La destination --}}
            <section class="rounded-2xl border border-line bg-white p-6">
                <h2 class="font-semibold text-night">{{ __('2. L’hébergement qui le reçoit') }}</h2>
                <div class="mt-3 space-y-3">
                    @foreach ($services as $service)
                        <label class="flex cursor-pointer items-start gap-3 rounded-xl border border-line p-4 has-[:checked]:border-brand-400 has-[:checked]:bg-brand-50/40">
                            <input type="radio" name="target" value="service" class="mt-1" @checked($target === 'service' && (string) old('service', $services->first()->id) === (string) $service->id) onclick="this.form.service.value='{{ $service->id }}'">
                            <span>
                                <span class="block font-medium text-night">{{ __('Mon hébergement GeniusPress : :domain', ['domain' => $service->domain]) }}</span>
                                <span class="block text-xs text-slate-500">{{ __('Rien à saisir : nous connaissons déjà votre compte cPanel.') }}</span>
                            </span>
                        </label>
                    @endforeach
                    <input type="hidden" name="service" value="{{ old('service', $services->first()?->id) }}">
                    @error('service')<p class="text-xs text-red-600">{{ $message }}</p>@enderror

                    <label class="flex cursor-pointer items-start gap-3 rounded-xl border border-line p-4 has-[:checked]:border-brand-400 has-[:checked]:bg-brand-50/40">
                        <input type="radio" name="target" value="cpanel" class="mt-1" @checked($target === 'cpanel')>
                        <span class="block w-full">
                            <span class="block font-medium text-night">{{ __('Un hébergement cPanel chez un autre hébergeur') }}</span>
                            <span class="block text-xs text-slate-500">{{ __('Avec une clé d’API que vous créez dans votre cPanel (jamais votre mot de passe).') }}</span>
                            <span class="mt-4 grid gap-3 sm:grid-cols-2">
                                <span class="block text-xs font-medium text-slate-600">{{ __('Adresse de votre cPanel') }}
                                    <input name="cpanel_host" value="{{ old('cpanel_host') }}" placeholder="cpanel.monhebergeur.com" autocomplete="off" class="{{ $input }}">
                                    @error('cpanel_host')<span class="mt-1 block text-red-600">{{ $message }}</span>@enderror
                                </span>
                                <span class="block text-xs font-medium text-slate-600">{{ __('Identifiant cPanel') }}
                                    <input name="cpanel_user" value="{{ old('cpanel_user') }}" autocomplete="off" class="{{ $input }}">
                                    @error('cpanel_user')<span class="mt-1 block text-red-600">{{ $message }}</span>@enderror
                                </span>
                                <span class="block text-xs font-medium text-slate-600 sm:col-span-2">{{ __('Clé d’API cPanel') }}
                                    <input name="cpanel_token" type="password" autocomplete="off" class="{{ $input }} font-mono">
                                    @error('cpanel_token')<span class="mt-1 block text-red-600">{{ $message }}</span>@enderror
                                </span>
                                <span class="block text-xs font-medium text-slate-600 sm:col-span-2">{{ __('Nom de domaine du site') }}
                                    <input name="domain" value="{{ old('domain') }}" placeholder="monsite.com" autocomplete="off" class="{{ $input }}">
                                    @error('domain')<span class="mt-1 block text-red-600">{{ $message }}</span>@enderror
                                </span>
                            </span>
                        </span>
                    </label>
                    @error('target')<p class="text-xs text-red-600">{{ $message }}</p>@enderror
                </div>
            </section>

            {{-- 3. Confirmation --}}
            <section class="rounded-2xl border border-line bg-white p-6">
                <label class="flex items-start gap-3 text-sm text-slate-700">
                    <input type="checkbox" name="confirm" value="1" class="mt-1" @checked(old('confirm'))>
                    <span>{{ __('Je comprends que ce qui se trouve déjà dans le dossier du site sur cet hébergement sera mis de côté dans un dossier « ancien-site-… » (rien n’est supprimé).') }}</span>
                </label>
                @error('confirm')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                <button class="mt-5 inline-flex items-center gap-2 rounded-lg bg-brand-600 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-brand-700"><x-icon name="rocket" class="h-4 w-4" />{{ __('Installer mon site') }}</button>
            </section>
        </div>

        {{-- Mode d'emploi de la clé d'API, pour un autre hébergeur --}}
        <aside class="h-fit rounded-2xl border border-line bg-cream/60 p-5 text-sm text-slate-700">
            <h2 class="flex items-center gap-2 font-semibold text-night"><x-icon name="key-round" class="h-4 w-4 text-gold" />{{ __('Créer la clé d’API dans cPanel') }}</h2>
            <ol class="mt-3 list-decimal space-y-2 pl-5">
                <li>{{ __('Connectez-vous à votre cPanel.') }}</li>
                <li>{{ __('Ouvrez « Sécurité » → « Gérer les clés API » (Manage API Tokens).') }}</li>
                <li>{{ __('Cliquez sur « Créer », nommez-la « geniuspress », sans date d’expiration.') }}</li>
                <li>{{ __('Copiez la clé affichée et collez-la ici : cPanel ne la montre qu’une fois.') }}</li>
            </ol>
            <p class="mt-3 text-xs text-slate-500">{{ __('L’adresse de votre cPanel est celle que vous ouvrez pour vous y connecter, sans « https:// » ni « :2083 ». Une fois l’installation terminée, nous effaçons la clé : vous pouvez aussi la supprimer dans cPanel.') }}</p>
            <h2 class="mt-5 flex items-center gap-2 font-semibold text-night"><x-icon name="circle-check" class="h-4 w-4 text-emerald-600" />{{ __('Ce que nous faisons pour vous') }}</h2>
            <ul class="mt-2 list-disc space-y-1 pl-5 text-xs text-slate-600">
                <li>{{ __('Base de données créée et reliée') }}</li>
                <li>{{ __('Version de PHP vérifiée') }}</li>
                <li>{{ __('GeniusPress installé, votre site importé') }}</li>
                <li>{{ __('Assistant IA relié à vos crédits') }}</li>
                <li>{{ __('Lien pour choisir votre mot de passe') }}</li>
            </ul>
        </aside>
    </form>
    @endif

    @if ($deployments->isNotEmpty())
        <section class="mt-10">
            <h2 class="text-lg font-semibold text-night">{{ __('Mes installations') }}</h2>
            <div class="mt-3 divide-y divide-line overflow-hidden rounded-2xl border border-line bg-white">
                @foreach ($deployments as $d)
                    <a href="{{ route('platform.customer.deployments.show', $d) }}" class="flex items-center justify-between gap-4 px-5 py-3 text-sm hover:bg-cream/50">
                        <span><span class="font-medium text-night">{{ $d->site_name }}</span> → <span class="font-mono text-xs">{{ $d->domain }}</span></span>
                        <span @class(['rounded-full px-2 py-0.5 text-xs font-semibold', 'bg-emerald-50 text-emerald-700' => $d->status === 'done', 'bg-red-50 text-red-700' => $d->status === 'failed', 'bg-brand-50 text-brand-700' => $d->status === 'running'])>{{ $statusLabel($d->status) }}</span>
                    </a>
                @endforeach
            </div>
        </section>
    @endif
@endsection
