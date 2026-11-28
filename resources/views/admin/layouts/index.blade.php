@extends('layouts.admin')
@section('title', __('Thème'))
@section('content')
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight">{{ __('Thème') }}</h1>
            <p class="mt-1 max-w-2xl text-sm text-slate-600">{{ __('Concevez dans le builder l’en-tête, le pied de page, les articles, les archives, la recherche et la page 404. Chaque gabarit s’applique là où ses conditions le disent ; sans gabarit, GeniusPress utilise son affichage par défaut.') }}</p>
        </div>
    </div>

    {{-- Modèles de thème prêts à l'emploi : aperçu réel sur le site, puis un clic pour l'utiliser. --}}
    @php($libraryTabs = ['header' => __('En-têtes'), 'footer' => __('Pieds de page'), 'single' => __('Articles'), 'archive' => __('Page des articles'), 'search' => __('Recherche'), 'not_found' => __('Page 404')])
    <section id="modeles" class="mt-6 rounded-2xl border border-line bg-white">
        <div class="flex flex-wrap items-end justify-between gap-3 border-b border-line px-5 pt-5">
            <div class="pb-3">
                <h2 class="flex items-center gap-2 font-semibold text-night"><x-icon name="layout-template" class="h-5 w-5 text-brand-600" />{{ __('Modèles de thème') }}</h2>
                <p class="mt-0.5 text-sm text-slate-500">{{ __('Choisissez un modèle aux couleurs de votre site : il s’applique tout de suite et reste modifiable dans le builder.') }}</p>
            </div>
            <nav class="-mb-px flex flex-wrap gap-1 text-sm" role="tablist">
                @foreach ($libraryTabs as $type => $label)
                    <button type="button" role="tab" data-library-tab="{{ $type }}" aria-selected="{{ $loop->first ? 'true' : 'false' }}"
                        class="border-b-2 px-3 py-2 font-medium aria-selected:border-brand-600 aria-selected:text-night border-transparent text-slate-500 hover:text-night">
                        {{ $label }} <span class="text-xs text-slate-400">{{ count($library[$type] ?? []) }}</span>
                    </button>
                @endforeach
            </nav>
        </div>
        @foreach ($libraryTabs as $type => $label)
            <div data-library-panel="{{ $type }}" class="grid gap-5 p-5 sm:grid-cols-2 xl:grid-cols-3" @unless ($loop->first) hidden @endunless>
                @foreach ($library[$type] ?? [] as $item)
                    <article class="flex flex-col overflow-hidden rounded-xl border border-line">
                        <a href="{{ route('admin.layouts.library.preview', $item['id']) }}" target="_blank" rel="noopener" class="relative block aspect-[16/9] overflow-hidden border-b border-line bg-cream" data-thumb aria-label="{{ __('Aperçu de :name', ['name' => $item['name']]) }}">
                            <iframe data-src="{{ route('admin.layouts.library.preview', $item['id']) }}" data-bottom="{{ $type === 'footer' ? '1' : '' }}" title="{{ $item['name'] }}" tabindex="-1" aria-hidden="true" scrolling="no"
                                class="pointer-events-none absolute left-0 top-0 origin-top-left border-0" style="width: 1280px; height: 720px;"></iframe>
                        </a>
                        <div class="flex flex-1 flex-col gap-1 p-4">
                            <h3 class="text-sm font-semibold text-night">{{ $item['name'] }}</h3>
                            <p class="text-xs text-slate-500">{{ $item['description'] }}</p>
                            <div class="mt-auto flex items-center gap-2 pt-3">
                                <a href="{{ route('admin.layouts.library.preview', $item['id']) }}" target="_blank" rel="noopener" class="grid h-9 w-9 place-items-center rounded-lg border border-line text-slate-600 hover:bg-paper hover:text-night" title="{{ __('Aperçu') }}" aria-label="{{ __('Aperçu') }}"><x-icon name="eye" class="h-4 w-4" /></a>
                                <form method="POST" action="{{ route('admin.layouts.library.install', $item['id']) }}" class="flex-1" onsubmit="return confirm(@js(__('Utiliser ce modèle ? Il remplace l’affichage actuel de ce type sur tout le site ; vos gabarits existants restent dans la liste.')))">
                                    @csrf
                                    <button class="w-full rounded-lg bg-brand-600 px-3 py-2 text-sm font-semibold text-white hover:bg-brand-700">{{ __('Utiliser ce modèle') }}</button>
                                </form>
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>
        @endforeach
    </section>
    <script>
        (() => {
            // Vignettes : page réelle du site réduite à la largeur de la carte, chargée quand son onglet s'affiche.
            const fit = (box) => { const f = box.querySelector('iframe'); f.style.transform = 'scale(' + (box.clientWidth / 1280) + ')'; };
            const load = (panel) => panel.querySelectorAll('iframe[data-src]').forEach((f) => {
                f.addEventListener('load', () => { if (f.dataset.bottom) { try { f.contentWindow.scrollTo(0, f.contentDocument.body.scrollHeight); } catch (e) {} } }, { once: true });
                f.src = f.dataset.src; f.removeAttribute('data-src'); fit(f.parentElement);
            });
            const ro = new ResizeObserver((entries) => entries.forEach((e) => fit(e.target)));
            document.querySelectorAll('[data-thumb]').forEach((box) => ro.observe(box));
            const tabs = document.querySelectorAll('[data-library-tab]');
            tabs.forEach((tab) => tab.addEventListener('click', () => {
                tabs.forEach((t) => t.setAttribute('aria-selected', t === tab ? 'true' : 'false'));
                document.querySelectorAll('[data-library-panel]').forEach((p) => { p.hidden = p.dataset.libraryPanel !== tab.dataset.libraryTab; if (! p.hidden) load(p); });
            }));
            // « #modeles-archive » : ouvre directement l'onglet voulu (lien depuis la page des articles).
            const wanted = location.hash.startsWith('#modeles-') && document.querySelector('[data-library-tab="' + location.hash.slice(9).replace(/[^a-z_]/g, '') + '"]');
            if (wanted) { wanted.click(); document.getElementById('modeles').scrollIntoView(); } else { load(document.querySelector('[data-library-panel]:not([hidden])')); }
        })();
    </script>

    <h2 class="mt-10 text-lg font-semibold text-night">{{ __('Vos gabarits') }}</h2>
    <form method="POST" action="{{ route('admin.layouts.store') }}" class="mt-3 flex flex-wrap items-end gap-3 rounded-xl border border-slate-200 bg-white p-4">
        @csrf
        <label class="text-sm font-medium text-slate-700">{{ __('Type de gabarit') }}
            <select name="type" class="mt-1 block rounded-lg border border-slate-300 px-3 py-2 text-sm">
                @foreach ($types as $type => $label)<option value="{{ $type }}">{{ $label }}</option>@endforeach
            </select>
        </label>
        <label class="min-w-56 flex-1 text-sm font-medium text-slate-700">{{ __('Nom') }}
            <input name="name" required maxlength="120" placeholder="{{ __('Par exemple : En-tête principal') }}" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
        </label>
        <button class="rounded-lg bg-brand-600 px-4 py-2 text-sm font-semibold text-white hover:bg-brand-500">{{ __('Créer et ouvrir le builder') }}</button>
    </form>

    <div class="mt-6 grid gap-4 md:grid-cols-2">
        @foreach ($types as $type => $label)
            <section class="rounded-xl border border-slate-200 bg-white">
                <h2 class="border-b border-slate-100 px-5 py-3 text-sm font-semibold text-slate-900">{{ $label }}</h2>
                <ul class="divide-y divide-slate-100">
                    @forelse ($layouts[$type] ?? [] as $layout)
                        <li class="flex flex-wrap items-center justify-between gap-3 px-5 py-3 text-sm">
                            <div class="min-w-0">
                                <a href="{{ route('admin.layouts.builder', $layout) }}" class="font-medium hover:text-brand-600">{{ $layout->name }}</a>
                                <p class="text-xs text-slate-500">
                                    @if ($layout->isPublished())<span class="font-medium text-emerald-700">{{ __('Actif') }}</span>@else<span class="font-medium text-amber-700">{{ __('Inactif') }}</span>@endif
                                    · {{ $layout->locale ? strtoupper($layout->locale) : __('Toutes les langues') }}
                                    · {{ trans_choice(':count condition|:count conditions', count($layout->conditions ?? []), ['count' => count($layout->conditions ?? [])]) }}
                                    @if ($layout->priority) · {{ __('priorité :n', ['n' => $layout->priority]) }}@endif
                                </p>
                            </div>
                            <div class="whitespace-nowrap">
                                <a href="{{ route('admin.layouts.builder', $layout) }}" class="font-medium text-brand-600 hover:text-brand-500">{{ __('Builder') }}</a>
                                <a href="{{ route('admin.layouts.edit', $layout) }}" class="ml-3 text-slate-600 hover:text-slate-900">{{ __('Conditions') }}</a>
                            </div>
                        </li>
                    @empty
                        <li class="px-5 py-4 text-sm text-slate-500">{{ __('Aucun gabarit : affichage par défaut.') }}</li>
                    @endforelse
                </ul>
            </section>
        @endforeach
    </div>
@endsection
