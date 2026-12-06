@extends('layouts.admin')
@section('title', $list->name)
@section('content')
    <a href="{{ route('admin.shop.price-lists.index') }}" class="text-sm text-slate-500 hover:text-night">← {{ __('Tarifs') }}</a>
    <h1 class="mt-2 text-2xl font-semibold tracking-tight text-night">{{ $list->name }}</h1>
    @include('admin.shop.partials.errors')

    <form method="POST" action="{{ route('admin.shop.price-lists.update', $list) }}" class="mt-6 max-w-5xl space-y-6" data-prices>
        @csrf @method('PUT')
        <section class="grid gap-4 rounded-2xl border border-line bg-white p-6 sm:grid-cols-2">
            <label class="block text-sm font-medium text-night">{{ __('Nom') }}
                <input name="name" value="{{ old('name', $list->name) }}" required maxlength="80" class="mt-1 block w-full rounded-lg border border-line px-3 py-2 text-sm font-normal">
            </label>
            <label class="block text-sm font-medium text-night">{{ __('Remise sur le catalogue (%)') }}
                <input name="discount" type="number" min="0" max="100" step="0.01" value="{{ old('discount', $list->discount !== null ? (float) $list->discount : '') }}" class="mt-1 block w-full rounded-lg border border-line px-3 py-2 text-sm font-normal">
                <span class="mt-1 block text-xs font-normal text-slate-500">{{ __('Pour les produits sans prix fixé ci-dessous.') }}</span>
            </label>
            <label class="flex items-center gap-2 text-sm"><input type="hidden" name="is_default" value="0"><input type="checkbox" name="is_default" value="1" @checked(old('is_default', $list->is_default))>{{ __('Tarif par défaut (clients sans tarif, ventes sans client)') }}</label>
            <label class="flex items-center gap-2 text-sm"><input type="hidden" name="is_active" value="0"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $list->is_active))>{{ __('Tarif actif') }}</label>
        </section>

        <section class="rounded-2xl border border-line bg-white p-6">
            <h2 class="text-sm font-semibold text-night">{{ __('Prix fixés') }}</h2>
            <p class="mt-1 text-xs text-slate-500">{{ __('Un prix par produit (ou conditionnement) et par palier : « à partir de 10 » vaut pour 10 et plus. Un prix sur un produit à variantes vaut pour toutes ses variantes.') }}</p>
            <div class="relative mt-4">
                <x-icon name="search" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
                <input type="search" data-prices-search placeholder="{{ __('Ajouter un produit') }}" aria-label="{{ __('Rechercher un produit') }}" autocomplete="off" class="w-full rounded-lg border border-line py-2 pl-9 pr-3 text-sm">
                <ul data-prices-results class="absolute z-10 mt-1 hidden max-h-72 w-full overflow-y-auto rounded-lg border border-line bg-white shadow-lg"></ul>
            </div>
            <table class="mt-4 w-full text-left text-sm">
                <thead class="text-xs uppercase tracking-wide text-slate-500"><tr><th class="py-2">{{ __('Produit') }}</th><th class="py-2">{{ __('Conditionnement') }}</th><th class="w-28 py-2">{{ __('À partir de') }}</th><th class="w-32 py-2">{{ __('Prix') }}</th><th class="w-10"></th></tr></thead>
                <tbody data-prices-rows class="divide-y divide-line"></tbody>
            </table>
        </section>
        <button class="rounded-lg bg-brand-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-brand-700">{{ __('Enregistrer') }}</button>
    </form>
    <form method="POST" action="{{ route('admin.shop.price-lists.destroy', $list) }}" class="mt-6" onsubmit="return confirm(@js(__('Supprimer ce tarif ? Ses clients repasseront au prix normal.')))">
        @csrf @method('DELETE')
        <button class="inline-flex items-center gap-2 text-sm text-red-700 hover:underline"><x-icon name="trash-2" class="h-4 w-4" />{{ __('Supprimer ce tarif') }}</button>
    </form>

    <template data-prices-template>
        <tr>
            <td class="py-2 pr-3"><span data-name class="font-medium text-night"></span><span data-catalog class="block text-xs text-slate-500"></span><input type="hidden" data-field="product"></td>
            <td class="py-2 pr-3"><select data-field="packaging" class="w-full rounded-lg border border-line px-2 py-1.5 text-sm"><option value="">{{ __('Unité') }}</option></select></td>
            <td class="py-2 pr-3"><input type="number" data-field="min_quantity" min="0.001" step="any" value="1" class="w-full rounded-lg border border-line px-2 py-1.5 text-sm"></td>
            <td class="py-2 pr-3"><input type="number" data-field="price" min="0" step="0.01" required class="w-full rounded-lg border border-line px-2 py-1.5 text-sm"></td>
            <td class="py-2 text-right"><button type="button" data-remove class="grid h-8 w-8 place-items-center rounded-lg text-slate-500 hover:bg-paper hover:text-red-700" title="{{ __('Retirer') }}" aria-label="{{ __('Retirer') }}"><x-icon name="x" class="h-4 w-4" /></button></td>
        </tr>
    </template>
    <script>
    (() => {
        const root = document.querySelector('[data-prices]');
        const rows = root.querySelector('[data-prices-rows]');
        const tpl = document.querySelector('[data-prices-template]');
        const results = root.querySelector('[data-prices-results]');
        const search = root.querySelector('[data-prices-search]');
        const label = @json(__('Catalogue : :price'));
        let n = 0;
        const add = (r) => {
            const row = tpl.content.firstElementChild.cloneNode(true);
            const i = n++;
            const f = (name) => row.querySelector(`[data-field="${name}"]`);
            row.querySelector('[data-name]').textContent = r.name;
            if (r.catalog !== null && r.catalog !== undefined) row.querySelector('[data-catalog]').textContent = label.replace(':price', Number(r.catalog).toFixed(2));
            f('product').name = `items[${i}][product]`; f('product').value = r.product;
            const select = f('packaging');
            select.name = `items[${i}][packaging]`;
            (r.packagings || []).forEach((k) => select.add(new Option(k.name, k.id)));
            select.value = r.packaging ?? '';
            f('min_quantity').name = `items[${i}][min_quantity]`; f('min_quantity').value = r.min_quantity ?? 1;
            f('price').name = `items[${i}][price]`; f('price').value = r.price ?? '';
            row.querySelector('[data-remove]').addEventListener('click', () => row.remove());
            rows.append(row);
            return row;
        };
        @json(old('items') ? [] : $rows).forEach(add);
        let timer;
        search.addEventListener('input', () => {
            clearTimeout(timer);
            const q = search.value.trim();
            if (q.length < 2) { results.classList.add('hidden'); return; }
            timer = setTimeout(async () => {
                const list = await fetch(@json(route('admin.shop.products.search')) + '?models=1&q=' + encodeURIComponent(q), { headers: { Accept: 'application/json' } }).then((r) => r.json());
                results.replaceChildren(...list.map((p) => {
                    const b = Object.assign(document.createElement('button'), { type: 'button', className: 'block w-full px-3 py-2 text-left text-sm hover:bg-paper', textContent: p.name + (p.sku ? ' · ' + p.sku : '') });
                    b.addEventListener('click', () => {
                        add({ product: p.id, name: p.name, packagings: p.packagings, catalog: p.price, price: p.price }).querySelector('[data-field="price"]').focus();
                        results.classList.add('hidden'); search.value = '';
                    });
                    const li = document.createElement('li'); li.append(b); return li;
                }));
                results.classList.toggle('hidden', list.length === 0);
            }, 200);
        });
    })();
    </script>
@endsection
