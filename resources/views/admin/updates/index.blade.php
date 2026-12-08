@extends('layouts.admin')
@section('title', __('Mises à jour'))
@section('content')
@php
    $labels = ['download' => __('Téléchargement et vérification'), 'extract' => __('Préparation des fichiers'), 'backup' => __('Sauvegarde de votre site'), 'install' => __('Installation de la nouvelle version'), 'finish' => __('Mise à niveau de la base de données')];
    $reasons = [
        'git' => __('Cette installation vient du dépôt Git : mettez-la à jour avec « git pull », « composer install » et « php artisan migrate ».'),
        'disabled' => __('La mise à jour en un clic est désactivée ici. Avec Docker, mettez à jour l’image : vos données sont conservées.'),
        'unsigned' => __('Aucune mise à jour n’est proposée pour cette version pour l’instant.'),
        'zip' => __('L’extension PHP « zip » manque sur ce serveur : activez-la chez votre hébergeur pour faire la mise à jour en un clic.'),
        'write' => __('Ce serveur n’autorise pas GeniusPress à remplacer ses propres fichiers. Faites la mise à jour à la main : voir la documentation.'),
    ];
@endphp
    <h1 class="text-2xl font-bold tracking-tight text-night">{{ __('Mises à jour') }}</h1>
    <p class="mt-1 max-w-3xl text-sm text-slate-600">{{ __('Vos pages, vos fichiers, vos réglages et vos plugins sont conservés. Une sauvegarde complète est faite avant chaque mise à jour.') }}</p>
    @error('update')<div role="alert" class="mt-6 rounded-xl border border-red-200 bg-white px-4 py-3 text-sm text-red-700">{{ $message }}</div>@enderror

    <section class="mt-6 max-w-3xl rounded-2xl border border-line bg-white">
        <div class="flex flex-wrap items-center gap-4 px-6 py-5">
            <span @class(['grid h-11 w-11 shrink-0 place-items-center rounded-xl', 'bg-brand-600 text-white' => $release, 'bg-cream text-brand-600' => ! $release])><x-icon :name="$release ? 'rocket' : 'circle-check'" /></span>
            <div class="min-w-0 flex-1">
                <h2 class="text-lg font-bold tracking-tight text-night">{{ $release ? __('GeniusPress :version est disponible', ['version' => $release->version]) : 'GeniusPress '.$current }}</h2>
                <p class="mt-0.5 text-sm text-slate-500">
                    @if ($release){{ __('Version installée : :version', ['version' => $current]) }} · {{ __(':size Mo', ['size' => number_format($release->size / 1048576, 0, ',', ' ')]) }}
                    @elseif ($checkedAt){{ __('Vérifié :when', ['when' => $checkedAt->diffForHumans()]) }}
                    @else{{ __('Version installée') }}@endif
                </p>
            </div>
            @if ($checkable)
                <form method="POST" action="{{ route('admin.updates.check') }}" data-update-check>@csrf
                    <button class="grid h-10 w-10 place-items-center rounded-lg border border-line text-night hover:bg-cream" title="{{ __('Chercher une nouvelle version') }}" aria-label="{{ __('Chercher une nouvelle version') }}"><x-icon name="refresh-cw" class="h-4 w-4" /></button>
                </form>
            @endif
            @if ($release && ! $blocker)
                <button type="button" data-update-start class="inline-flex items-center gap-2 rounded-lg bg-brand-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-brand-700 disabled:opacity-60"><x-icon name="download" class="h-4 w-4" />{{ __('Mettre à jour') }}</button>
            @endif
        </div>

        @if ($release && ($notes = $release->notesFor(app()->getLocale())))
            <div class="border-t border-line px-6 py-5">
                <h3 class="text-sm font-semibold text-night">{{ __('Nouveautés') }}</h3>
                <ul class="mt-2 list-disc space-y-1 pl-5 text-sm text-slate-600">@foreach ($notes as $note)<li>{{ $note }}</li>@endforeach</ul>
            </div>
        @endif

        @if ($blocker)
            <p class="border-t border-line px-6 py-4 text-sm text-slate-600">{{ $reasons[$blocker] }}</p>
        @elseif ($release)
            <div data-update-progress hidden class="border-t border-line px-6 py-5">
                <ol class="space-y-3 text-sm">
                    @foreach ($labels as $step => $label)
                        <li data-step="{{ $step }}" class="group flex items-center gap-3 text-slate-400 data-[state=done]:text-night data-[state=run]:font-semibold data-[state=run]:text-night data-[state=fail]:text-red-700">
                            <span class="grid h-6 w-6 shrink-0 place-items-center rounded-full border border-line group-data-[state=run]:animate-pulse group-data-[state=run]:border-brand-600 group-data-[state=done]:border-emerald-600 group-data-[state=done]:bg-emerald-600 group-data-[state=done]:text-white group-data-[state=fail]:border-red-600" aria-hidden="true">
                                <x-icon name="check" class="hidden h-3.5 w-3.5 group-data-[state=done]:block" stroke="2.6" /><x-icon name="x" class="hidden h-3.5 w-3.5 group-data-[state=fail]:block" stroke="2.6" />
                            </span>{{ $label }}
                        </li>
                    @endforeach
                </ol>
                <p data-update-message role="status" aria-live="polite" class="mt-4 text-sm text-slate-600">{{ __('Gardez cette page ouverte : quelques minutes suffisent. Les visiteurs voient une page d’attente pendant l’installation.') }}</p>
            </div>
        @endif

        @if (is_array($last) && isset($last['from'], $last['to'], $last['at']))
            <p class="flex items-center gap-2 border-t border-line px-6 py-4 text-sm text-slate-500"><x-icon name="clock" class="h-4 w-4" />{{ __('Dernière mise à jour : de :from à :to, le :date.', ['from' => $last['from'], 'to' => $last['to'], 'date' => \Illuminate\Support\Carbon::parse($last['at'])->translatedFormat('j F Y')]) }}</p>
        @endif
    </section>

@if ($release && ! $blocker)
<script>
(function () {
    var start = document.querySelector('[data-update-start]'), box = document.querySelector('[data-update-progress]'), message = document.querySelector('[data-update-message]');
    var steps = @js(\App\Updates\Updates::STEPS), url = @js(route('admin.updates.step', ['step' => 'STEP'])), health = @js(url('/up')), csrf = @js(csrf_token());
    var token = '', running = false;
    function mark(step, state) { var li = box.querySelector('[data-step="' + step + '"]'); state ? li.setAttribute('data-state', state) : li.removeAttribute('data-state'); }
    function leave(e) { if (running) { e.preventDefault(); e.returnValue = ''; } }
    window.addEventListener('beforeunload', leave);
    function clean() { fetch(@js(route('admin.updates.clean')), { method: 'POST', headers: { 'X-CSRF-TOKEN': csrf }, credentials: 'same-origin', keepalive: true }).catch(function () {}); }
    function end() { running = false; clean(); window.location.assign(@js(route('admin.updates.index'))); }
    function fail(step, text) { running = false; mark(step, 'fail'); message.textContent = text; message.className = 'mt-4 text-sm font-medium text-red-700'; start.disabled = false; }
    // Réponse perdue pendant l'installation : le serveur continue seul, on attend que le site rouvre.
    function wait(tries) {
        if (tries <= 0) { running = false; message.textContent = @js(__('La connexion a été perdue. Rechargez cette page dans quelques minutes : si la mise à jour n’a pas abouti, l’ancienne version sera remise en place toute seule.')); return; }
        setTimeout(function () { fetch(health, { cache: 'no-store' }).then(function (r) { r.ok ? end() : wait(tries - 1); }, function () { wait(tries - 1); }); }, 5000);
    }
    function run(i) {
        if (i >= steps.length) { end(); return; }
        var step = steps[i], headers = { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf };
        if (token) headers['X-GP-Update'] = token;
        mark(step, 'run');
        fetch(url.replace('STEP', step), { method: 'POST', headers: headers, credentials: 'same-origin' })
            .then(function (r) { return r.json(); })
            .then(function (data) {
                if (!data.ok) { fail(step, data.message || @js(__('La mise à jour s’est arrêtée. Rien n’a été perdu : réessayez dans un instant.'))); return; }
                if (data.token) token = data.token;
                mark(step, 'done');
                run(i + 1);
            })
            .catch(function () { step === 'install' || step === 'finish' ? wait(150) : fail(step, @js(__('La connexion a été perdue. Rien n’a été modifié : réessayez.'))); });
    }
    start.addEventListener('click', function () {
        if (running) return;
        running = true; start.disabled = true; box.hidden = false; token = '';
        message.className = 'mt-4 text-sm text-slate-600';
        message.textContent = @js(__('Gardez cette page ouverte : quelques minutes suffisent. Les visiteurs voient une page d’attente pendant l’installation.'));
        steps.forEach(function (s) { mark(s, null); });
        run(0);
    });
})();
</script>
@endif
@endsection
