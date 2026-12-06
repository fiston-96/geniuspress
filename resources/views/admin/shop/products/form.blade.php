@extends('layouts.admin')
@php($editing = $product->exists)
@section('title', $editing ? $product->name : __('Nouveau produit'))
@section('content')
    <a href="{{ route('admin.shop.products.index') }}" class="text-sm text-slate-500 hover:text-night">← {{ __('Produits') }}</a>
    <h1 class="mt-2 text-2xl font-semibold tracking-tight text-night">{{ $editing ? $product->name : __('Nouveau produit') }}</h1>
    @if ($product->parent)
        <p class="mt-2 text-sm text-slate-600">{!! __('Variante de :model : catégorie, unité, taxe et description suivent le modèle.', ['model' => '<a href="'.e(route('admin.shop.products.edit', $product->parent)).'" class="font-medium text-brand-700 hover:underline">'.e($product->parent->name).'</a>']) !!}</p>
    @endif
    @include('admin.shop.partials.errors')

    <div class="mt-6 grid grid-cols-1 gap-6 2xl:grid-cols-[minmax(0,1fr)_22rem]">
        <div class="min-w-0 space-y-6">
        <form method="POST" action="{{ $editing ? route('admin.shop.products.update', $product) : route('admin.shop.products.store') }}" class="space-y-6" id="product-form">
            @csrf
            @if ($editing) @method('PUT') @endif

            <section class="grid gap-4 rounded-2xl border border-line bg-white p-6 sm:grid-cols-2">
                <label class="block text-sm font-medium text-night sm:col-span-2">{{ __('Nom') }}
                    <input name="name" value="{{ old('name', $product->name) }}" required maxlength="190" class="mt-1 block w-full rounded-lg border border-line px-3 py-2 text-sm font-normal">
                </label>
                <label class="block text-sm font-medium text-night">{{ __('Référence (SKU)') }}
                    <input name="sku" value="{{ old('sku', $product->sku) }}" maxlength="64" class="mt-1 block w-full rounded-lg border border-line px-3 py-2 text-sm font-normal">
                </label>
                <label class="block text-sm font-medium text-night">{{ __('Code-barres') }}
                    <input name="barcode" value="{{ old('barcode', $product->barcode) }}" maxlength="64" class="mt-1 block w-full rounded-lg border border-line px-3 py-2 text-sm font-normal">
                </label>
                <label class="block text-sm font-medium text-night">{{ __('Catégorie') }}
                    <select name="category_id" class="mt-1 block w-full rounded-lg border border-line px-3 py-2 text-sm font-normal">
                        <option value="">{{ __('Sans catégorie') }}</option>
                        @foreach ($categories as $category)<option value="{{ $category->id }}" @selected((int) old('category_id', $product->category_id) === $category->id)>{{ $category->path() }}</option>@endforeach
                    </select>
                </label>
                <label class="block text-sm font-medium text-night">{{ __('Unité de base') }}
                    <select name="unit_id" required class="mt-1 block w-full rounded-lg border border-line px-3 py-2 text-sm font-normal">
                        @foreach ($units as $unit)<option value="{{ $unit->id }}" @selected((int) old('unit_id', $product->unit_id) === $unit->id)>{{ $unit->name }} ({{ $unit->symbol }})</option>@endforeach
                    </select>
                </label>
                <label class="block text-sm font-medium text-night sm:col-span-2">{{ __('Description') }}
                    <textarea name="description" rows="3" maxlength="5000" class="mt-1 block w-full rounded-lg border border-line px-3 py-2 text-sm font-normal">{{ old('description', $product->description) }}</textarea>
                </label>
            </section>

            <section class="grid gap-4 rounded-2xl border border-line bg-white p-6 sm:grid-cols-3">
                <h2 class="text-sm font-semibold text-night sm:col-span-3">{{ __('Prix et stock') }}</h2>
                <label class="block text-sm font-medium text-night">{{ __('Prix de vente') }} ({{ \App\Commerce\Commerce::currency() }})
                    <input name="sale_price" type="number" step="0.01" min="0" value="{{ old('sale_price', $product->sale_price ?? 0) }}" required class="mt-1 block w-full rounded-lg border border-line px-3 py-2 text-sm font-normal">
                </label>
                <label class="block text-sm font-medium text-night">{{ __('Taxe (%)') }}
                    <input name="tax_rate" type="number" step="0.01" min="0" max="100" value="{{ old('tax_rate', (float) $product->tax_rate) }}" list="shop-taxes" class="mt-1 block w-full rounded-lg border border-line px-3 py-2 text-sm font-normal">
                    <datalist id="shop-taxes">@foreach ($taxes as $tax)<option value="{{ $tax['rate'] }}">{{ $tax['name'] }}</option>@endforeach</datalist>
                </label>
                <label class="block text-sm font-medium text-night">{{ __('Seuil d’alerte') }}
                    <input name="min_stock" type="number" step="any" min="0" value="{{ old('min_stock', $product->min_stock !== null ? (float) $product->min_stock : '') }}" class="mt-1 block w-full rounded-lg border border-line px-3 py-2 text-sm font-normal">
                </label>
                @if ($editing)
                    <p class="text-xs text-slate-500 sm:col-span-3">{{ __('Coût moyen pondéré') }} : <strong class="text-night">{{ \App\Commerce\Money::format($product->cost_price) }}</strong> / {{ $product->unit?->symbol }} — {{ __('recalculé à chaque réception d’achat.') }}</p>
                @endif
                <label class="flex items-center gap-2 text-sm sm:col-span-3"><input type="hidden" name="track_stock" value="0"><input type="checkbox" name="track_stock" value="1" @checked(old('track_stock', $product->track_stock))>{{ __('Suivre le stock (décochez pour un service)') }}</label>
                @if (\App\Commerce\Commerce::feature('lots'))
                    <label class="flex items-center gap-2 text-sm sm:col-span-3"><input type="hidden" name="track_lots" value="0"><input type="checkbox" name="track_lots" value="1" @checked(old('track_lots', $product->track_lots))>{{ __('Suivre par lot et date de péremption (sorties : le plus proche de la péremption d’abord)') }}</label>
                @endif
                @if (\App\Commerce\Commerce::feature('serials'))
                    <label class="flex items-center gap-2 text-sm sm:col-span-3"><input type="hidden" name="track_serials" value="0"><input type="checkbox" name="track_serials" value="1" @checked(old('track_serials', $product->track_serials))>{{ __('Numéro de série par unité (saisi à la vente, garantie)') }}</label>
                @endif
                <label class="flex items-center gap-2 text-sm sm:col-span-3"><input type="hidden" name="is_active" value="0"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $product->is_active))>{{ __('Produit actif (vendable, visible dans les listes)') }}</label>
            </section>

            <section class="rounded-2xl border border-line bg-white p-6" data-packagings>
                <h2 class="text-sm font-semibold text-night">{{ __('Conditionnements') }}</h2>
                <p class="mt-1 text-xs text-slate-500">{{ __('Carton de 24, pack de 6, sac de 25 kg… La quantité est exprimée en unités de base ; sans prix propre, le prix est quantité × prix unitaire.') }}</p>
                @php($packs = old('packagings', $product->packagings?->map(fn ($k) => $k->only(['id', 'name', 'quantity', 'barcode', 'sale_price', 'is_purchase_default', 'is_sale_default']))->all() ?? []))
                <div class="mt-3 hidden gap-2 text-xs font-medium uppercase tracking-wide text-slate-500 lg:grid lg:grid-cols-[1fr_7rem_9rem_8rem_5rem_5rem_2.25rem]">
                    <span>{{ __('Nom') }}</span><span>{{ __('Quantité') }}</span><span>{{ __('Code-barres') }}</span><span>{{ __('Prix propre') }}</span><span>{{ __('Achat') }}</span><span>{{ __('Vente') }}</span>
                </div>
                <div class="mt-2 space-y-2" data-packagings-rows>
                    @foreach (array_values($packs) as $i => $k)
                        @include('admin.shop.products.packaging-row', ['i' => $i, 'k' => $k])
                    @endforeach
                </div>
                <template data-packagings-template>@include('admin.shop.products.packaging-row', ['i' => '__I__', 'k' => []])</template>
                <button type="button" data-packagings-add class="mt-3 inline-flex items-center gap-2 rounded-lg border border-dashed border-line px-3 py-2 text-sm text-slate-600 hover:bg-paper"><x-icon name="plus" class="h-4 w-4" />{{ __('Ajouter un conditionnement') }}</button>
            </section>

            <fieldset class="min-w-0 rounded-2xl border border-line bg-white p-6">
                <legend class="px-1 text-sm font-semibold text-night">{{ __('Image') }}</legend>
                @php($current = (int) old('media_id', $product->media_id))
                <div class="grid max-h-72 grid-cols-3 gap-2 overflow-y-auto rounded-lg border border-line p-2 sm:grid-cols-6">
                    <label class="flex aspect-square cursor-pointer items-center justify-center rounded-md border border-dashed border-slate-300 text-xs text-slate-500 has-[:checked]:border-brand-600 has-[:checked]:ring-2 has-[:checked]:ring-brand-200">
                        <input type="radio" name="media_id" value="" class="sr-only" @checked(! $current)> {{ __('Aucune') }}
                    </label>
                    @foreach ($images as $image)
                        <label class="cursor-pointer overflow-hidden rounded-md border border-transparent has-[:checked]:border-brand-600 has-[:checked]:ring-2 has-[:checked]:ring-brand-200">
                            <input type="radio" name="media_id" value="{{ $image->id }}" class="sr-only" @checked($current === $image->id)>
                            <img src="{{ $image->url }}" alt="{{ $image->alt }}" class="aspect-square w-full object-cover" loading="lazy">
                        </label>
                    @endforeach
                </div>
                <p class="mt-1 text-xs text-slate-500">{!! __('Ajoutez des images dans la <a href=":url" class="underline">médiathèque</a>.', ['url' => route('admin.media.index')]) !!}</p>
            </fieldset>

            <section class="rounded-2xl border border-line bg-white p-6">
                <h2 class="text-sm font-semibold text-night">{{ __('Vente en ligne') }}</h2>
                <div class="mt-3 grid gap-4 sm:grid-cols-2">
                    <label class="flex items-center gap-2 text-sm"><input type="hidden" name="online" value="0"><input type="checkbox" name="online" value="1" @checked(old('online', $product->online))>{{ __('Visible dans la boutique en ligne') }}</label>
                    <label class="flex items-center gap-2 text-sm"><input type="hidden" name="featured" value="0"><input type="checkbox" name="featured" value="1" @checked(old('featured', $product->featured))>{{ __('Produit vedette (mis en avant)') }}</label>
                    <label class="block text-sm font-medium text-night">{{ __('Prix barré') }} ({{ \App\Commerce\Commerce::currency() }})
                        <input name="compare_price" type="number" step="0.01" min="0" value="{{ old('compare_price', $product->compare_price) }}" class="mt-1 block w-full rounded-lg border border-line px-3 py-2 text-sm font-normal">
                        <span class="mt-1 block text-xs font-normal text-slate-500">{{ __('Ancien prix affiché barré, s’il est supérieur au prix de vente.') }}</span>
                    </label>
                </div>
                @php($gallery = array_map('intval', (array) old('gallery', $product->gallery ?? [])))
                <p class="mt-4 text-sm font-medium text-night">{{ __('Galerie') }} <span class="font-normal text-slate-500">{{ __('(images supplémentaires, 12 au plus)') }}</span></p>
                <div class="mt-2 grid max-h-60 grid-cols-4 gap-2 overflow-y-auto rounded-lg border border-line p-2 sm:grid-cols-8">
                    @foreach ($images as $image)
                        <label class="cursor-pointer overflow-hidden rounded-md border border-transparent has-[:checked]:border-brand-600 has-[:checked]:ring-2 has-[:checked]:ring-brand-200">
                            <input type="checkbox" name="gallery[]" value="{{ $image->id }}" class="sr-only" @checked(in_array($image->id, $gallery, true))>
                            <img src="{{ $image->url }}" alt="{{ $image->alt }}" class="aspect-square w-full object-cover" loading="lazy">
                        </label>
                    @endforeach
                </div>
            </section>

            @unless ($editing)
                <section class="rounded-2xl border border-line bg-white p-6">
                    <h2 class="text-sm font-semibold text-night">{{ __('Stock initial') }}</h2>
                    <p class="mt-1 text-xs text-slate-500">{{ __('Quantités déjà en rayon ou en dépôt, en unités de base. Laissez vide si vous les recevrez par un achat.') }}</p>
                    <div class="mt-3 grid gap-3 sm:grid-cols-2">
                        @foreach ($locations as $location)
                            <label class="block text-sm text-night">{{ $location->name }}
                                <input name="initial[{{ $location->id }}]" type="number" step="any" min="0" value="{{ old('initial.'.$location->id) }}" class="mt-1 block w-full rounded-lg border border-line px-3 py-2 text-sm">
                            </label>
                        @endforeach
                        <label class="block text-sm text-night">{{ __('Coût d’achat unitaire') }} ({{ \App\Commerce\Commerce::currency() }})
                            <input name="initial_cost" type="number" step="0.01" min="0" value="{{ old('initial_cost') }}" class="mt-1 block w-full rounded-lg border border-line px-3 py-2 text-sm">
                        </label>
                    </div>
                </section>
            @endunless

            <button class="rounded-lg bg-brand-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-brand-700">{{ __('Enregistrer') }}</button>
        </form>
        @if ($editing && ! $product->parent_id && (\App\Commerce\Commerce::feature('variants') || $product->isModel()))
            @include('admin.shop.products.variants')
        @endif
        </div>

        @if ($editing)
            <aside class="space-y-6">
                <section class="rounded-2xl border border-line bg-white p-6">
                    <h2 class="text-sm font-semibold text-night">{{ __('Stock par magasin') }}</h2>
                    @if ($product->isModel())
                        <p class="mt-2 text-sm text-slate-500">{{ __('Le stock est suivi par variante.') }}</p>
                    @elseif ($product->track_stock)
                        <ul class="mt-3 divide-y divide-line text-sm">
                            @foreach ($locations as $location)
                                <li class="flex justify-between py-2"><span>{{ $location->name }}</span><span class="tabular-nums font-medium">{{ \App\Commerce\Money::quantity($product->stockAt($location->id)) }} {{ $product->unit?->symbol }}</span></li>
                            @endforeach
                        </ul>
                        @can('shop.stock')
                            @php($adjustable = \App\Commerce\Commerce::locationOf(auth()->user()) ? $locations->where('id', \App\Commerce\Commerce::locationOf(auth()->user())) : $locations)
                            <div class="mt-4 border-t border-line pt-4">@include('admin.shop.stock.partials.adjust', ['locations' => $adjustable])</div>
                        @endcan
                    @else
                        <p class="mt-2 text-sm text-slate-500">{{ __('Pas de suivi de stock pour ce produit.') }}</p>
                    @endif
                </section>
                @can('shop.stock')
                    <section class="rounded-2xl border border-line bg-white p-6">
                        <div class="flex items-center justify-between"><h2 class="text-sm font-semibold text-night">{{ __('Mouvements récents') }}</h2><a href="{{ route('admin.shop.stock.movements', ['produit' => $product->id]) }}" class="text-xs text-brand-700 hover:underline">{{ __('Tout voir') }}</a></div>
                        @forelse ($movements as $m)
                            <div class="mt-2 flex items-center justify-between text-xs">
                                <span class="text-slate-500">{{ $m->created_at?->format('d/m H:i') }} · {{ \App\Commerce\Models\StockMovement::typeLabels()[$m->type] ?? $m->type }}</span>
                                <span class="tabular-nums {{ (float) $m->quantity < 0 ? 'text-red-700' : 'text-emerald-700' }}">{{ (float) $m->quantity > 0 ? '+' : '' }}{{ \App\Commerce\Money::quantity($m->quantity) }}</span>
                            </div>
                        @empty
                            <p class="mt-2 text-sm text-slate-500">{{ __('Aucun mouvement.') }}</p>
                        @endforelse
                    </section>
                @endcan
                @unless ($product->isModel())
                <section class="rounded-2xl border border-line bg-white p-6">
                    <h2 class="text-sm font-semibold text-night">{{ __('Code-barres') }}</h2>
                    @if ($product->barcode || $product->sku)
                        <div class="mt-3 rounded-lg border border-line p-3">{!! \App\Commerce\Barcode::svg($product->barcode ?: $product->sku, 40) !!}<p class="mt-1 text-center font-mono text-xs text-slate-600">{{ $product->barcode ?: $product->sku }}</p></div>
                    @endif
                    <div class="mt-3 flex flex-wrap gap-2">
                        <a href="{{ route('admin.shop.labels.index', ['produit' => $product->id]) }}" class="inline-flex items-center gap-2 rounded-lg border border-line px-3 py-2 text-sm text-night hover:bg-paper"><x-icon name="printer" class="h-4 w-4" />{{ __('Étiquettes') }}</a>
                        @unless ($product->barcode)
                            <form method="POST" action="{{ route('admin.shop.labels.generate') }}">@csrf<input type="hidden" name="products[]" value="{{ $product->id }}">
                                <button class="inline-flex items-center gap-2 rounded-lg border border-line px-3 py-2 text-sm text-night hover:bg-paper"><x-icon name="barcode" class="h-4 w-4" />{{ __('Créer un code interne') }}</button>
                            </form>
                        @endunless
                    </div>
                </section>
                @endunless
                <form method="POST" action="{{ route('admin.shop.products.destroy', $product) }}" onsubmit="return confirm(@js(__('Retirer ce produit du catalogue ? Son historique (mouvements, achats) est conservé.')))">
                    @csrf @method('DELETE')
                    <button class="inline-flex items-center gap-2 text-sm text-red-700 hover:underline"><x-icon name="trash-2" class="h-4 w-4" />{{ __('Retirer du catalogue') }}</button>
                </form>
            </aside>
        @endif
    </div>

    <script>
    (() => {
        const root = document.querySelector('[data-packagings]');
        if (!root) return;
        const rows = root.querySelector('[data-packagings-rows]');
        const tpl = root.querySelector('[data-packagings-template]');
        let next = rows.children.length;
        const wire = (row) => row.querySelector('[data-remove]')?.addEventListener('click', () => row.remove());
        [...rows.children].forEach(wire);
        root.querySelector('[data-packagings-add]').addEventListener('click', () => {
            const html = tpl.innerHTML.replaceAll('__I__', String(next++));
            const holder = document.createElement('div');
            holder.innerHTML = html.trim();
            const row = holder.firstElementChild;
            rows.append(row);
            wire(row);
            row.querySelector('input[type=text], input:not([type])')?.focus();
        });
    })();
    </script>
@endsection
