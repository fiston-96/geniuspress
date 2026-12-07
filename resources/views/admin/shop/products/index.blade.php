@extends('layouts.admin')
@section('title', __('Produits'))
@section('content')
    <div class="flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-2xl font-semibold tracking-tight text-night">{{ __('Produits') }}</h1>
        <a href="{{ route('admin.shop.products.create') }}" class="inline-flex items-center gap-2 rounded-lg bg-brand-600 px-4 py-2 text-sm font-semibold text-white hover:bg-brand-700"><x-icon name="package-plus" class="h-4 w-4" />{{ __('Nouveau produit') }}</a>
    </div>
    <div class="mt-6">@include('admin.shop.partials.catalog-tabs')</div>

    @if ($demoCount)
        <div class="mb-4 flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">
            <p class="flex items-start gap-2"><x-icon name="circle-alert" class="mt-0.5 h-4 w-4 shrink-0" /><span>{{ __(':count produits viennent du modèle de site. Modifiez-les pour les garder, ou supprimez-les avant d’ouvrir votre boutique.', ['count' => $demoCount]) }}</span></p>
            <form method="POST" action="{{ route('admin.shop.products.demo.clear') }}" onsubmit="return confirm(@js(__('Supprimer définitivement les produits de démonstration ? Ceux que vous avez modifiés ou vendus sont gardés.')))">@csrf @method('DELETE')
                <button class="inline-flex items-center gap-2 rounded-lg border border-amber-300 bg-white px-3 py-1.5 font-semibold hover:bg-amber-100"><x-icon name="trash-2" class="h-4 w-4" />{{ __('Supprimer les exemples') }}</button>
            </form>
        </div>
    @endif

    <form method="GET" class="flex flex-wrap items-center gap-2">
        <div class="relative w-full sm:w-80">
            <x-icon name="search" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
            <input type="search" name="q" value="{{ request('q') }}" placeholder="{{ __('Nom, référence ou code-barres') }}" aria-label="{{ __('Rechercher') }}" class="w-full rounded-lg border border-line py-2 pl-9 pr-3 text-sm">
        </div>
        <select name="categorie" aria-label="{{ __('Catégorie') }}" class="rounded-lg border border-line px-3 py-2 text-sm" onchange="this.form.submit()">
            <option value="">{{ __('Toutes les catégories') }}</option>
            @foreach ($categories as $category)<option value="{{ $category->id }}" @selected((int) request('categorie') === $category->id)>{{ $category->path() }}</option>@endforeach
        </select>
        <select name="etat" aria-label="{{ __('État') }}" class="rounded-lg border border-line px-3 py-2 text-sm" onchange="this.form.submit()">
            <option value="">{{ __('Produits actifs') }}</option>
            <option value="alerte" @selected(request('etat') === 'alerte')>{{ __('Sous le seuil d’alerte') }}</option>
            <option value="inactifs" @selected(request('etat') === 'inactifs')>{{ __('Produits désactivés') }}</option>
        </select>
    </form>

    <div class="mt-4 overflow-x-auto rounded-2xl border border-line bg-white">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-line text-xs uppercase tracking-wide text-slate-500">
                <tr><th class="px-4 py-3">{{ __('Produit') }}</th><th class="px-4 py-3">{{ __('Catégorie') }}</th><th class="px-4 py-3 text-right">{{ __('Prix de vente') }}</th><th class="px-4 py-3 text-right">{{ __('En stock') }}</th></tr>
            </thead>
            <tbody class="divide-y divide-line">
                @forelse ($products as $product)
                    <tr class="hover:bg-paper/60">
                        <td class="px-4 py-3">
                            <a href="{{ route('admin.shop.products.edit', $product) }}" class="flex items-center gap-3">
                                @if ($product->media)
                                    <img src="{{ $product->media->url }}" alt="" class="h-10 w-10 rounded-lg object-cover" loading="lazy">
                                @else
                                    <span class="grid h-10 w-10 place-items-center rounded-lg bg-paper text-slate-400"><x-icon name="package" class="h-5 w-5" /></span>
                                @endif
                                <span><span class="block font-medium text-night">{{ $product->name }}</span><span class="block text-xs text-slate-500">@if ($product->isModel()){{ trans_choice(':count variante|:count variantes', $product->variants_count) }}@else{{ $product->sku ?: '—' }}@endif</span></span>
                            </a>
                        </td>
                        <td class="px-4 py-3 text-slate-600">{{ $product->category?->name ?? '—' }}</td>
                        @php($stats = $product->isModel() ? ($variantStats[$product->id] ?? ['stock' => 0.0, 'min' => (float) $product->sale_price, 'max' => (float) $product->sale_price]) : null)
                        <td class="px-4 py-3 text-right tabular-nums">
                            @if ($stats && $stats['min'] !== $stats['max'])
                                {{ \App\Commerce\Money::format($stats['min']) }} – {{ \App\Commerce\Money::format($stats['max']) }}
                            @else
                                {{ \App\Commerce\Money::format($stats['min'] ?? $product->sale_price) }}
                            @endif
                        </td>
                        <td class="px-4 py-3 text-right tabular-nums">
                            @if ($stats)
                                {{ $product->track_stock ? \App\Commerce\Money::quantity($stats['stock']).' '.$product->unit?->symbol : __('Sans stock') }}
                            @elseif ($product->track_stock)
                                <span @class(['text-red-700 font-medium' => $product->isLow((float) $product->on_hand) && (float) $product->on_hand <= 0, 'text-amber-700 font-medium' => $product->isLow((float) $product->on_hand) && (float) $product->on_hand > 0])>{{ \App\Commerce\Money::quantity($product->on_hand) }} {{ $product->unit?->symbol }}</span>
                            @else
                                <span class="text-slate-400">{{ __('Sans stock') }}</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="px-4 py-10 text-center text-slate-500">{{ request()->hasAny(['q', 'categorie', 'etat']) ? __('Aucun produit ne correspond.') : __('Aucun produit pour l’instant. Ajoutez le premier.') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $products->links() }}</div>
@endsection
