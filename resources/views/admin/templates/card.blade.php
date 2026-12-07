{{-- Fiche d'un modèle : couleurs, description, aperçu et installation. --}}
@php
    $c = $t['colors'];
    $available = array_values(array_intersect($t['locales'] ?? ['fr'], ['fr', 'en']));
    $defaultLocales = array_values(array_intersect($available, $siteLocales)) ?: [$available[0] ?? 'fr'];
    $styleNames = ['split' => __('photo à côté du titre'), 'center' => __('présentation centrée'), 'image' => __('photo plein écran'), 'gradient' => __('dégradé')];
@endphp
<article data-template="{{ $t['id'] }}" data-sector="{{ $t['sector'] }}" class="group flex flex-col overflow-hidden rounded-2xl border bg-white transition hover:-translate-y-0.5 {{ $highlight ? 'border-brand-400 ring-2 ring-brand-200' : 'border-line hover:border-brand-300' }}">
    {{-- Aperçu : capture de la page d'accueil de la démonstration (catalogue), sinon les couleurs du modèle. --}}
    <a href="{{ $t['demo'] }}" target="_blank" rel="noopener" class="relative block aspect-[16/10] overflow-hidden border-b border-line bg-cream" aria-label="{{ __('Aperçu de :name', ['name' => $t['name'][$lang] ?? $t['id']]) }}">
        @if (! empty($t['image']))
            <img src="{{ $t['image'] }}" alt="" loading="lazy" decoding="async" class="h-full w-full object-cover object-top transition duration-500 group-hover:scale-[1.03]">
        @else
            <span class="absolute inset-0 grid place-items-center px-6 text-center text-xl font-bold text-night" style="font-family: '{{ $t['fonts'][1] ?? $t['fonts'][0] ?? 'Inter' }}', system-ui">{{ $t['name'][$lang] ?? $t['id'] }}</span>
        @endif
        <span class="absolute bottom-2.5 right-2.5 flex gap-1 rounded-full bg-white/95 p-1 ring-1 ring-black/5">
            @foreach (['primary', 'secondary', 'accent', 'light'] as $k)
                <span class="h-3.5 w-3.5 rounded-full ring-1 ring-black/10" style="background: {{ $c[$k] }}"></span>
            @endforeach
        </span>
    </a>
    <div class="flex flex-1 flex-col gap-2 p-4">
        <h3 class="text-base font-bold tracking-tight text-night">{{ $t['name'][$lang] ?? $t['id'] }}</h3>
        <p class="text-xs font-semibold uppercase tracking-wide text-slate-400">{{ $sectors[$t['sector']]['name'][$lang] ?? $t['sector'] }}</p>
        @if (! empty($t['price']))
            <p class="text-xs font-medium text-amber-700">{{ __('Modèle payant : :price, à acheter dans votre espace client GeniusPress.', ['price' => \App\Platform\Money::format($t['price']['price'], $t['price']['currency'])]) }}</p>
        @endif
        @if ($reason)
            <p class="rounded-md bg-brand-50 px-3 py-2 text-sm text-brand-900">✨ {{ $reason }}</p>
        @endif
        <p class="text-sm text-slate-600">{{ $t['description'][$lang] ?? '' }}</p>
        <p class="text-xs text-slate-500">{{ implode(' · ', array_filter([$styleNames[$t['style']['hero'] ?? ''] ?? null, implode(' / ', $t['fonts'] ?? []), __(':count pages', ['count' => count($t['pages'] ?? [])]), ! empty($t['products']) ? __('boutique de :count produits', ['count' => $t['products']]) : null])) }}</p>
        @if (! empty($t['credits']))
            @php
                $names = array_values(array_unique(array_column($t['credits'], 'photographer')));
                $photoSources = array_values(array_unique(array_map(fn ($c) => ucfirst($c['source'] ?? 'pexels'), $t['credits'])));
            @endphp
            <p class="text-xs text-slate-400">{{ __('Photos : :names (:sources)', ['names' => implode(', ', array_slice($names, 0, 3)).(count($names) > 3 ? '…' : ''), 'sources' => implode(', ', $photoSources)]) }}</p>
        @endif
        <div class="mt-auto flex gap-2 pt-2">
            <a href="{{ $t['demo'] }}" target="_blank" rel="noopener" class="rounded-lg border border-slate-300 px-3 py-1.5 text-sm font-medium hover:bg-slate-50">{{ __('Aperçu') }}</a>
            <button type="button" onclick="this.nextElementSibling.showModal()" class="flex-1 rounded-lg bg-brand-600 px-3 py-1.5 text-center text-sm font-semibold text-white hover:bg-brand-700">{{ __('Installer…') }}</button>
            {{-- Fenêtre (et non menu déroulant) : la carte a overflow-hidden, un menu y serait coupé. --}}
            <dialog class="m-auto w-[min(26rem,calc(100vw-2rem))] rounded-2xl border border-line p-0 text-sm backdrop:bg-night/40" aria-label="{{ __('Installer :name', ['name' => $t['name'][$lang] ?? $t['id']]) }}">
                <form method="post" action="{{ route('admin.templates.install', $t['id']) }}" class="space-y-3 bg-white p-5"
                    onsubmit="if (! confirm(@js(__('Installer ce modèle ? Selon vos choix, les pages de même adresse et la page d’accueil seront remplacées.')))) return false; const b = this.querySelector('[data-submit]'); b.disabled = true; b.textContent = @js(__('Installation en cours… (jusqu’à une minute)')); return true;">
                    @csrf
                    <div class="flex items-start justify-between gap-3">
                        <p class="text-base font-bold text-night">{{ __('Installer :name', ['name' => $t['name'][$lang] ?? $t['id']]) }}</p>
                        <button type="button" onclick="this.closest('dialog').close()" class="grid h-8 w-8 shrink-0 place-items-center rounded-lg text-slate-500 hover:bg-paper" title="{{ __('Fermer') }}" aria-label="{{ __('Fermer') }}"><x-icon name="x" class="h-4 w-4" /></button>
                    </div>
                    <fieldset>
                        <legend class="font-medium text-slate-700">{{ __('Langues') }}</legend>
                        @foreach ($available as $code)
                            <label class="mr-3 inline-flex items-center gap-1.5"><input type="checkbox" name="locales[]" value="{{ $code }}" @checked(in_array($code, $defaultLocales, true)) class="rounded border-slate-300"> {{ $code === 'fr' ? 'Français' : 'English' }}</label>
                        @endforeach
                    </fieldset>
                    <fieldset class="space-y-1">
                        <legend class="font-medium text-slate-700">{{ __('Pages existantes') }}</legend>
                        <label class="flex gap-2"><input type="radio" name="mode" value="replace" checked> <span>{{ __('Remplacer celles de même adresse et la page d’accueil') }}</span></label>
                        <label class="flex gap-2"><input type="radio" name="mode" value="add"> <span>{{ __('Garder mes pages, ajouter celles du modèle à côté') }}</span></label>
                    </fieldset>
                    <label class="flex gap-2"><input type="hidden" name="design" value="0"><input type="checkbox" name="design" value="1" checked class="mt-0.5 rounded border-slate-300"> <span>{{ __('Appliquer les couleurs, polices et menus du modèle') }}</span></label>
                    <label class="flex gap-2 {{ $aiConfigured && $hasProfile ? '' : 'opacity-50' }}">
                        <input type="hidden" name="fill" value="0"><input type="checkbox" name="fill" value="1" @checked($aiConfigured && $hasProfile) @disabled(! $aiConfigured || ! $hasProfile) class="mt-0.5 rounded border-slate-300">
                        <span>{{ __('Laisser l’assistant IA rédiger les textes pour :name', ['name' => $profile['name'] ?? __('mon organisation')]) }}
                            @if (! $hasProfile)<span class="block text-xs text-slate-500">{{ __('Remplissez d’abord le questionnaire ci-dessus.') }}</span>@endif
                        </span>
                    </label>
                    <button data-submit class="w-full rounded-lg bg-brand-600 px-3 py-2 font-semibold text-white hover:bg-brand-700 disabled:opacity-70">{{ __('Installer ce modèle') }}</button>
                </form>
            </dialog>
        </div>
    </div>
</article>
