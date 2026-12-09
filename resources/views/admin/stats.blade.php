@extends('layouts.admin')
@section('title', __('Statistiques'))
@section('content')
@php
    $deviceLabels = ['mobile' => __('Téléphone'), 'tablet' => __('Tablette'), 'desktop' => __('Ordinateur')];
    $max = max(1, max(array_column($report['series'], 'views')));
    $n = count($report['series']);
    $w = 720; $h = 180; $gap = $n > 40 ? 1 : 2; $bar = ($w - $gap * ($n - 1)) / $n;
@endphp
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight">{{ __('Statistiques') }}</h1>
            <p class="mt-1 max-w-2xl text-sm text-slate-500">{{ __('Audience du site mesurée sans cookie ni donnée personnelle : aucune bannière n’est nécessaire pour ces chiffres. Vos propres visites (connecté) et les robots ne sont pas comptés.') }}</p>
        </div>
        <div class="flex gap-1 rounded-lg border border-slate-200 bg-white p-1 text-sm">
            @foreach (\App\Http\Controllers\Admin\StatsController::PERIODS as $p)
                <a href="{{ route('admin.stats.index', ['jours' => $p]) }}" @class(['rounded-md px-3 py-1.5', 'bg-brand-600 font-semibold text-white' => $p === $days, 'text-slate-600 hover:bg-slate-100' => $p !== $days])>{{ __(':count jours', ['count' => $p]) }}</a>
            @endforeach
        </div>
    </div>

    @unless ($enabled)
        <p class="mt-4 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">{{ __('La mesure d’audience est coupée : les visites ne sont plus comptées (réglage en bas de page).') }}</p>
    @endunless

    <div class="mt-6 grid gap-4 sm:grid-cols-2">
        <div class="rounded-xl border border-slate-200 bg-white p-5">
            <p class="text-sm text-slate-500">{{ __('Pages vues') }}</p>
            <p class="mt-1 text-3xl font-semibold tabular-nums">{{ number_format($report['views'], 0, ',', ' ') }}</p>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-5">
            <p class="text-sm text-slate-500">{{ __('Visiteurs (par jour, additionnés)') }}</p>
            <p class="mt-1 text-3xl font-semibold tabular-nums">{{ number_format($report['visitors'], 0, ',', ' ') }}</p>
        </div>
    </div>

    {{-- Pages vues par jour : une série, une couleur, valeur au survol. --}}
    <section class="mt-4 rounded-xl border border-slate-200 bg-white p-5">
        <h2 class="text-sm font-semibold text-slate-700">{{ __('Pages vues par jour') }}</h2>
        <svg viewBox="0 0 {{ $w }} {{ $h + 22 }}" class="mt-3 w-full" role="img" aria-label="{{ __('Pages vues par jour') }}">
            <line x1="0" x2="{{ $w }}" y1="{{ $h }}" y2="{{ $h }}" stroke="#e2e8f0" />
            @foreach ($report['series'] as $i => $point)
                @php($bh = $point['views'] ? max(2, $point['views'] / $max * ($h - 8)) : 0)
                <g>
                    <title>{{ \Illuminate\Support\Carbon::parse($point['day'])->translatedFormat('j M') }} : {{ trans_choice(':count page vue|:count pages vues', $point['views'], ['count' => $point['views']]) }}, {{ trans_choice(':count visiteur|:count visiteurs', $point['visitors'], ['count' => $point['visitors']]) }}</title>
                    <rect x="{{ round($i * ($bar + $gap), 2) }}" y="0" width="{{ round($bar, 2) }}" height="{{ $h }}" fill="transparent" />
                    @if ($bh)<rect x="{{ round($i * ($bar + $gap), 2) }}" y="{{ round($h - $bh, 2) }}" width="{{ round($bar, 2) }}" height="{{ round($bh, 2) }}" rx="{{ min(4, $bar / 3) }}" class="fill-brand-500" />@endif
                </g>
            @endforeach
            <text x="0" y="{{ $h + 16 }}" font-size="11" fill="#64748b">{{ \Illuminate\Support\Carbon::parse($report['series'][0]['day'])->translatedFormat('j M') }}</text>
            <text x="{{ $w }}" y="{{ $h + 16 }}" font-size="11" fill="#64748b" text-anchor="end">{{ __('Aujourd’hui') }}</text>
        </svg>
    </section>

    <div class="mt-4 grid gap-4 lg:grid-cols-3">
        @foreach ([[__('Pages les plus vues'), $report['pages'], fn ($l) => $l], [__('Sources'), $report['sources'], fn ($l) => $l === '' ? __('Accès direct') : $l], [__('Appareils'), $report['devices'], fn ($l) => $deviceLabels[$l] ?? $l]] as [$title, $items, $label])
            <section class="rounded-xl border border-slate-200 bg-white p-5">
                <h2 class="text-sm font-semibold text-slate-700">{{ $title }}</h2>
                @php($top = max(1, $items[0]['total'] ?? 1))
                <ul class="mt-3 space-y-2 text-sm">
                    @forelse ($items as $item)
                        <li>
                            <div class="flex justify-between gap-3"><span class="truncate" title="{{ $label($item['label']) }}">{{ $label($item['label']) }}</span><span class="tabular-nums text-slate-600">{{ number_format($item['total'], 0, ',', ' ') }}</span></div>
                            <div class="mt-1 h-1.5 rounded-full bg-slate-100"><div class="h-1.5 rounded-full bg-brand-500" style="width: {{ round($item['total'] / $top * 100) }}%"></div></div>
                        </li>
                    @empty
                        <li class="text-slate-500">{{ __('Pas encore de visite sur cette période.') }}</li>
                    @endforelse
                </ul>
            </section>
        @endforeach
    </div>

    <form method="POST" action="{{ route('admin.stats.settings') }}" class="mt-6 max-w-2xl space-y-4 rounded-xl border border-slate-200 bg-white p-6">
        @csrf @method('PUT')
        <h2 class="font-semibold">{{ __('Réglages') }}</h2>
        <label class="flex items-start gap-3 text-sm text-slate-700">
            <input type="checkbox" name="analytics_enabled" value="1" class="mt-0.5 rounded border-slate-300" @checked(old('analytics_enabled', $enabled))>
            <span><span class="font-medium">{{ __('Mesurer l’audience du site (sans cookie)') }}</span></span>
        </label>
        <x-field name="tracking_ga" :label="__('Identifiant Google Analytics (facultatif)')" :value="$tracking['ga']" placeholder="G-XXXXXXXXXX" />
        <div>
            <label for="tracking_code" class="mb-1.5 block text-sm font-medium text-slate-700">{{ __('Autre code de suivi (facultatif)') }}</label>
            <textarea id="tracking_code" name="tracking_code" rows="4" class="block w-full rounded-lg border border-slate-300 px-3 py-2 font-mono text-xs" placeholder="<script>…</script>">{{ old('tracking_code', $tracking['code']) }}</textarea>
            <p class="mt-1 text-xs text-slate-500">{{ __('Pixel publicitaire, outil de mesure… Ces codes déposent des cookies : ils ne sont chargés qu’après l’accord du visiteur, donné dans une bannière qui apparaît alors automatiquement.') }}</p>
            @error('tracking_code')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
        </div>
        <x-field name="privacy_url" :label="__('Page « Confidentialité » (lien de la bannière)')" :value="$tracking['privacy']" placeholder="/confidentialite" :hint="__('Un lien vers « #cookies » (pied de page, par exemple) permet au visiteur de changer d’avis.')" />
        <button class="rounded-lg bg-brand-600 px-4 py-2 text-sm font-semibold text-white hover:bg-brand-500">{{ __('Enregistrer') }}</button>
    </form>
@endsection
