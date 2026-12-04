@extends('platform.layouts.customer')
@section('title', __('Installation sur :domain', ['domain' => $deployment->domain]))
@section('content')
    <a href="{{ route('platform.customer.deployments.create') }}" class="inline-flex items-center gap-1 text-sm text-slate-500 hover:text-night"><x-icon name="arrow-right" class="h-4 w-4 rotate-180" />{{ __('Installer mon site sur mon hébergement') }}</a>
    <div class="mt-3 flex items-center gap-4">
        <span class="grid h-12 w-12 place-items-center rounded-2xl bg-night text-gold-light"><x-icon name="server" class="h-6 w-6" /></span>
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-night">{{ $deployment->site_name }} → {{ $deployment->domain }}</h1>
            <p id="gp-deploy-lead" class="text-sm text-slate-500">{{ __('Gardez cette page ouverte : l’installation avance toute seule, étape par étape. Si vous la fermez, elle reprendra à votre retour.') }}</p>
        </div>
    </div>

    <div class="mt-8 grid gap-6 lg:grid-cols-[1fr_22rem]">
        <ol id="gp-deploy-steps" class="space-y-2 rounded-2xl border border-line bg-white p-6">
            @foreach ($state['steps'] as $s)
                <li data-step="{{ $s['key'] }}" data-state="{{ $s['state'] }}" class="gp-step flex items-center gap-3 text-sm">
                    <span class="gp-step__icon grid h-6 w-6 shrink-0 place-items-center rounded-full"></span>
                    <span class="gp-step__label">{{ $s['label'] }}</span>
                </li>
            @endforeach
        </ol>

        <div>
            {{-- Erreur : ce que le client peut faire lui-même, puis « Réessayer ». --}}
            <div id="gp-deploy-error" @class(['rounded-2xl border border-red-200 bg-red-50 p-5 text-sm text-red-800', 'hidden' => $state['status'] !== 'failed'])>
                <p class="flex items-center gap-2 font-semibold"><x-icon name="triangle-alert" class="h-4 w-4" />{{ __('L’installation est en pause') }}</p>
                <p id="gp-deploy-error-text" class="mt-2 leading-relaxed">{{ $state['error'] }}</p>
                <form method="POST" action="{{ route('platform.customer.deployments.retry', $deployment) }}" class="mt-4">@csrf
                    <button class="inline-flex items-center gap-2 rounded-lg bg-red-700 px-4 py-2 text-sm font-semibold text-white hover:bg-red-800"><x-icon name="refresh-cw" class="h-4 w-4" />{{ __('Réessayer') }}</button>
                </form>
            </div>

            {{-- Terminé --}}
            <div id="gp-deploy-done" @class(['rounded-2xl border border-emerald-200 bg-emerald-50 p-5 text-sm text-emerald-900', 'hidden' => $state['status'] !== 'done'])>
                <p class="flex items-center gap-2 font-semibold"><x-icon name="circle-check" class="h-4 w-4" />{{ __('Votre site est installé sur votre hébergement') }}</p>
                <a id="gp-deploy-login" href="{{ $state['login_url'] ?? '#' }}" target="_blank" rel="noopener" @class(['mt-4 inline-flex items-center gap-2 rounded-lg bg-emerald-700 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-800', 'hidden' => ! $state['login_url']])><x-icon name="key-round" class="h-4 w-4" />{{ __('Choisir mon mot de passe') }}</a>
                <p id="gp-deploy-login-expired" @class(['mt-3', 'hidden' => (bool) $state['login_url']])>{{ __('Pour vous connecter, ouvrez l’administration puis « Mot de passe oublié » avec votre adresse :email.', ['email' => $deployment->customer->email]) }}</p>
                <p class="mt-3 flex flex-wrap gap-3">
                    <a id="gp-deploy-admin" href="{{ $state['admin_url'] ?? '#' }}" target="_blank" rel="noopener" class="inline-flex items-center gap-1 font-semibold underline"><x-icon name="external-link" class="h-4 w-4" />{{ __('Administration') }}</a>
                    <a id="gp-deploy-site" href="{{ $state['site_url'] ?? '#' }}" target="_blank" rel="noopener" class="inline-flex items-center gap-1 font-semibold underline"><x-icon name="external-link" class="h-4 w-4" />{{ __('Voir le site') }}</a>
                </p>
                <p id="gp-deploy-dns" @class(['mt-4 rounded-lg bg-white/70 p-3 text-xs text-slate-700', 'hidden' => $state['dns_ok'] || $state['status'] !== 'done'])>
                    {{ __('Votre domaine n’affiche pas encore ce site : reliez-le à votre hébergement (Offres → votre hébergement → « Relier … à cet hébergement », ou chez le gestionnaire du domaine). Le site apparaît ensuite d’ici quelques heures, puis le cadenas HTTPS.') }}
                    @if ($deployment->target === 'service')<a href="{{ route('platform.customer.plans') }}#services" class="font-semibold text-brand-700 underline">{{ __('Relier mon domaine') }}</a>@endif
                </p>
                <p id="gp-deploy-backup" @class(['mt-3 text-xs text-emerald-800', 'hidden' => ! $state['backup_dir']])>{!! __('Le contenu qui occupait le dossier du site a été mis de côté dans le dossier :dir de votre hébergement.', ['dir' => '<code id="gp-deploy-backup-dir">'.e($state['backup_dir'] ?? '').'</code>']) !!}</p>
            </div>

            <p id="gp-deploy-busy" @class(['flex items-center gap-2 text-sm text-slate-500', 'hidden' => $state['status'] !== 'running'])>
                <svg class="h-4 w-4 animate-spin text-brand-600" fill="none" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9" stroke="currentColor" stroke-opacity=".25" stroke-width="3"/><path d="M21 12a9 9 0 00-9-9" stroke="currentColor" stroke-width="3" stroke-linecap="round"/></svg>
                {{ __('Installation en cours, comptez quelques minutes…') }}
            </p>
        </div>
    </div>

    <style>
        .gp-step[data-state="done"] .gp-step__icon { background: #059669; }
        .gp-step[data-state="done"] .gp-step__icon::after { content: "✓"; color: #fff; font-size: 12px; font-weight: 700; }
        .gp-step[data-state="current"] .gp-step__icon { border: 2px solid #e2e8f0; border-top-color: currentColor; animation: gp-spin .9s linear infinite; }
        .gp-step[data-state="current"] .gp-step__label { font-weight: 600; }
        .gp-step[data-state="failed"] .gp-step__icon { background: #dc2626; }
        .gp-step[data-state="failed"] .gp-step__icon::after { content: "!"; color: #fff; font-size: 12px; font-weight: 700; }
        .gp-step[data-state="failed"] .gp-step__label { color: #b91c1c; font-weight: 600; }
        .gp-step[data-state="todo"] .gp-step__icon { border: 2px solid #e2e8f0; }
        .gp-step[data-state="todo"] .gp-step__label { color: #94a3b8; }
        @keyframes gp-spin { to { transform: rotate(360deg); } }
    </style>
    <script>
        (() => {
            const url = @json(route('platform.customer.deployments.advance', $deployment));
            const token = @json(csrf_token());
            const $ = (id) => document.getElementById(id);
            const show = (id, on) => $(id).classList.toggle('hidden', !on);
            const render = (s) => {
                s.steps.forEach((step) => { const li = document.querySelector(`[data-step="${step.key}"]`); if (li) li.dataset.state = step.state; });
                show('gp-deploy-busy', s.status === 'running');
                show('gp-deploy-error', s.status === 'failed');
                show('gp-deploy-done', s.status === 'done');
                if (s.status === 'failed') $('gp-deploy-error-text').textContent = s.error || '';
                if (s.status === 'done') {
                    if (s.login_url) $('gp-deploy-login').href = s.login_url;
                    show('gp-deploy-login', !!s.login_url);
                    show('gp-deploy-login-expired', !s.login_url);
                    $('gp-deploy-admin').href = s.admin_url;
                    $('gp-deploy-site').href = s.site_url;
                    show('gp-deploy-dns', !s.dns_ok);
                    if (s.backup_dir) $('gp-deploy-backup-dir').textContent = s.backup_dir;
                    show('gp-deploy-backup', !!s.backup_dir);
                }
            };
            const tick = async () => {
                try {
                    const res = await fetch(url, { method: 'POST', headers: { 'X-CSRF-TOKEN': token, 'Accept': 'application/json' } });
                    if (res.ok) {
                        const s = await res.json();
                        render(s);
                        if (s.status !== 'running') return;
                    }
                } catch (e) { /* coupure réseau : on réessaie */ }
                setTimeout(tick, 1500);
            };
            if (@json($state['status'] === 'running')) tick();
        })();
    </script>
@endsection
