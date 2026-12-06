@extends('layouts.admin')
@section('title', __('Importer et exporter les produits'))
@section('content')
    <h1 class="text-2xl font-semibold tracking-tight text-night">{{ __('Importer et exporter les produits') }}</h1>
    <div class="mt-6">@include('admin.shop.partials.catalog-tabs')</div>
    @include('admin.shop.partials.errors')

    <div class="grid max-w-5xl gap-6 lg:grid-cols-2">
        <form method="POST" action="{{ route('admin.shop.products.import.store') }}" enctype="multipart/form-data" class="space-y-4 rounded-2xl border border-line bg-white p-6">
            @csrf
            <h2 class="flex items-center gap-2 text-sm font-semibold text-night"><x-icon name="upload" class="h-4 w-4" />{{ __('Importer un fichier CSV') }}</h2>
            <p class="text-xs text-slate-500">{{ __('Un produit est retrouvé par sa référence, sinon par son code-barres ; sinon il est créé. Les colonnes absentes ne changent rien. Séparateur « ; » ou « , », 5 000 lignes au plus.') }}</p>
            <input type="file" name="file" accept=".csv,text/csv,text/plain" required class="block w-full text-sm">
            @can('shop.stock')
                <label class="flex items-start gap-2 text-sm"><input type="checkbox" name="stock" value="1" class="mt-0.5">
                    <span><span class="font-medium text-night">{{ __('Fixer le stock avec la colonne « stock »') }}</span><br><span class="text-xs text-slate-500">{{ __('Les quantités deviennent le stock du magasin choisi (stock initial pour un nouveau produit, ajustement sinon).') }}</span></span>
                </label>
                <select name="location_id" aria-label="{{ __('Magasin') }}" class="block w-full rounded-lg border border-line px-3 py-2 text-sm">
                    @foreach ($locations as $location)<option value="{{ $location->id }}">{{ $location->name }}</option>@endforeach
                </select>
            @endcan
            <button class="inline-flex items-center gap-2 rounded-lg bg-brand-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-brand-700"><x-icon name="upload" class="h-4 w-4" />{{ __('Importer') }}</button>
        </form>

        <section class="space-y-4 rounded-2xl border border-line bg-white p-6">
            <h2 class="flex items-center gap-2 text-sm font-semibold text-night"><x-icon name="download" class="h-4 w-4" />{{ __('Exporter le catalogue') }}</h2>
            <p class="text-xs text-slate-500">{{ __('Le fichier s’ouvre dans un tableur ; modifiez-le puis réimportez-le. Il sert aussi de modèle pour un premier import.') }}</p>
            <form method="GET" action="{{ route('admin.shop.products.export') }}" class="flex flex-wrap items-center gap-2">
                <select name="magasin" aria-label="{{ __('Stock du magasin') }}" class="rounded-lg border border-line px-3 py-2 text-sm">
                    @if ($locations->count() > 1)<option value="">{{ __('Stock de tous les magasins') }}</option>@endif
                    @foreach ($locations as $location)<option value="{{ $location->id }}">{{ $location->name }}</option>@endforeach
                </select>
                <button class="inline-flex items-center gap-2 rounded-lg border border-line px-4 py-2 text-sm font-medium text-night hover:bg-paper"><x-icon name="file-spreadsheet" class="h-4 w-4" />{{ __('Télécharger le CSV') }}</button>
            </form>
            <div>
                <p class="text-xs font-medium uppercase tracking-wide text-slate-500">{{ __('Colonnes') }}</p>
                <p class="mt-1 font-mono text-xs text-slate-600">{{ implode(' ; ', $columns) }}</p>
                <p class="mt-2 text-xs text-slate-500">{{ __('Catégorie : « Parent > Enfant ». Unité : symbole ou nom d’une unité existante. Oui/non : oui, non, 1, 0. Nombres : 1 234,50 ou 1234.50.') }}</p>
            </div>
        </section>
    </div>

    @if ($report && $report['errors'])
        <section class="mt-6 max-w-5xl rounded-2xl border border-amber-200 bg-amber-50 p-6">
            <h2 class="flex items-center gap-2 text-sm font-semibold text-amber-900"><x-icon name="circle-alert" class="h-4 w-4" />{{ __('Lignes non importées') }}</h2>
            <ul class="mt-2 space-y-1 text-sm text-amber-900">
                @foreach (array_slice($report['errors'], 0, 200, true) as $line => $message)<li>{{ __('Ligne :line : :message', ['line' => $line, 'message' => $message]) }}</li>@endforeach
            </ul>
        </section>
    @endif
@endsection
