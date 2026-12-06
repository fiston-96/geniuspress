@extends('layouts.admin')
@section('title', __('Étiquettes code-barres'))
@section('content')
    <h1 class="text-2xl font-semibold tracking-tight text-night">{{ __('Étiquettes code-barres') }}</h1>
    <div class="mt-6">@include('admin.shop.partials.catalog-tabs')</div>
    @include('admin.shop.partials.errors')
    <p class="max-w-3xl text-sm text-slate-500">{{ __('Choisissez les produits et le nombre d’étiquettes. Le code imprimé est le code-barres du produit (ou du conditionnement), à défaut sa référence ; un produit sans code peut recevoir un code interne.') }}</p>

    <form method="GET" action="{{ route('admin.shop.labels.print') }}" target="_blank" class="mt-6 max-w-4xl space-y-6" data-labels>
        <section class="rounded-2xl border border-line bg-white p-6">
            <div class="relative">
                <x-icon name="search" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
                <input type="search" data-labels-search placeholder="{{ __('Ajouter un produit : nom, référence ou code-barres') }}" aria-label="{{ __('Rechercher un produit') }}" autocomplete="off" class="w-full rounded-lg border border-line py-2 pl-9 pr-3 text-sm">
                <ul data-labels-results class="absolute z-10 mt-1 hidden max-h-72 w-full overflow-y-auto rounded-lg border border-line bg-white shadow-lg"></ul>
            </div>
            <table class="mt-4 w-full text-left text-sm">
                <thead class="text-xs uppercase tracking-wide text-slate-500"><tr><th class="py-2">{{ __('Produit') }}</th><th class="py-2">{{ __('Conditionnement') }}</th><th class="w-28 py-2">{{ __('Étiquettes') }}</th><th class="w-10"></th></tr></thead>
                <tbody data-labels-rows class="divide-y divide-line"></tbody>
            </table>
            <p data-labels-empty class="py-6 text-center text-sm text-slate-500">{{ __('Aucun produit choisi.') }}</p>
        </section>

        <section class="grid gap-4 rounded-2xl border border-line bg-white p-6 sm:grid-cols-2">
            <label class="block text-sm font-medium text-night">{{ __('Format') }}
                <select name="format" class="mt-1 block w-full rounded-lg border border-line px-3 py-2 text-sm font-normal">
                    @foreach ($formats as $key => $label)<option value="{{ $key }}">{{ $label }}</option>@endforeach
                </select>
            </label>
            <label class="flex items-center gap-2 self-end text-sm"><input type="hidden" name="price" value="0"><input type="checkbox" name="price" value="1" checked>{{ __('Imprimer le prix') }}</label>
        </section>

        <div class="flex flex-wrap gap-3">
            <button class="inline-flex items-center gap-2 rounded-lg bg-brand-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-brand-700"><x-icon name="printer" class="h-4 w-4" />{{ __('Imprimer les étiquettes') }}</button>
            <button type="submit" form="labels-generate" class="inline-flex items-center gap-2 rounded-lg border border-line bg-white px-4 py-2.5 text-sm font-medium text-night hover:bg-paper"><x-icon name="barcode" class="h-4 w-4" />{{ __('Créer les codes manquants') }}</button>
        </div>
    </form>
    <form method="POST" action="{{ route('admin.shop.labels.generate') }}" id="labels-generate" hidden>@csrf</form>

    <template data-labels-template>
        <tr>
            <td class="py-2 pr-3"><span data-name class="font-medium text-night"></span><input type="hidden" data-field="product"><input type="hidden" data-field="ids"></td>
            <td class="py-2 pr-3"><select data-field="packaging" class="w-full rounded-lg border border-line px-2 py-1.5 text-sm"><option value="">{{ __('Unité') }}</option></select></td>
            <td class="py-2 pr-3"><input type="number" data-field="count" min="1" max="500" value="1" required class="w-full rounded-lg border border-line px-2 py-1.5 text-sm"></td>
            <td class="py-2 text-right"><button type="button" data-remove class="grid h-8 w-8 place-items-center rounded-lg text-slate-500 hover:bg-paper hover:text-red-700" title="{{ __('Retirer') }}" aria-label="{{ __('Retirer') }}"><x-icon name="x" class="h-4 w-4" /></button></td>
        </tr>
    </template>

    <script>
    (() => {
        const root = document.querySelector('[data-labels]');
        const rows = root.querySelector('[data-labels-rows]');
        const tpl = document.querySelector('[data-labels-template]');
        const empty = root.querySelector('[data-labels-empty]');
        const results = root.querySelector('[data-labels-results]');
        const search = root.querySelector('[data-labels-search]');
        let n = 0;
        const refresh = () => { empty.hidden = rows.children.length > 0; };
        const add = (p) => {
            const row = tpl.content.firstElementChild.cloneNode(true);
            const i = n++;
            row.querySelector('[data-name]').textContent = p.name;
            const set = (f, name, value) => { const el = row.querySelector(`[data-field="${f}"]`); if (name) el.name = name; if (value !== undefined) el.value = value; return el; };
            set('product', `items[${i}][product]`, p.id);
            set('ids', null, p.id);
            set('count', `items[${i}][count]`, p.count || 1);
            const select = set('packaging', `items[${i}][packaging]`);
            (p.packagings || []).forEach((k) => select.add(new Option(k.name, k.id)));
            if (p.packaging) select.value = p.packaging;
            row.querySelector('[data-remove]').addEventListener('click', () => { row.remove(); refresh(); });
            rows.append(row);
            refresh();
        };
        document.getElementById('labels-generate').addEventListener('submit', (e) => {
            const form = e.currentTarget;
            form.querySelectorAll('[name="products[]"]').forEach((el) => el.remove());
            rows.querySelectorAll('[data-field="ids"]').forEach((el) => form.append(Object.assign(document.createElement('input'), { type: 'hidden', name: 'products[]', value: el.value })));
        });
        @json($items).forEach(add);
        refresh();
        let timer;
        search.addEventListener('input', () => {
            clearTimeout(timer);
            const q = search.value.trim();
            if (q.length < 2) { results.classList.add('hidden'); return; }
            timer = setTimeout(async () => {
                const list = await fetch(@json(route('admin.shop.products.search')) + '?q=' + encodeURIComponent(q), { headers: { Accept: 'application/json' } }).then((r) => r.json());
                results.replaceChildren(...list.map((p) => {
                    const li = document.createElement('li');
                    const b = document.createElement('button');
                    b.type = 'button';
                    b.className = 'block w-full px-3 py-2 text-left text-sm hover:bg-paper';
                    b.textContent = p.name + (p.sku ? ' · ' + p.sku : '');
                    b.addEventListener('click', () => { add(p); results.classList.add('hidden'); search.value = ''; search.focus(); });
                    li.append(b);
                    return li;
                }));
                results.classList.toggle('hidden', list.length === 0);
            }, 200);
        });
    })();
    </script>
@endsection
