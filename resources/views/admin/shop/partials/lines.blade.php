{{--
    Lignes de produits d'un document (achat, transfert) : recherche (nom, référence, code-barres),
    ajout d'une ligne, conditionnement, quantité, coût. Les totaux affichés sont indicatifs :
    le serveur recalcule tout à l'enregistrement.
    Paramètres : $mode ('purchase' | 'transfer'), $lines (lignes existantes), $locationField (nom du champ magasin).
--}}
@php($purchase = $mode === 'purchase')
<div class="rounded-2xl border border-line bg-white p-6" data-shop-lines data-mode="{{ $mode }}"
     data-search="{{ route('admin.shop.products.search') }}" data-location-field="{{ $locationField ?? '' }}"
     data-currency="{{ \App\Commerce\Commerce::currency() }}" data-locale="{{ str_replace('_', '-', app()->getLocale()) }}">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <h2 class="text-sm font-semibold text-night">{{ __('Produits') }}</h2>
        <div class="relative w-full sm:w-96">
            <x-icon name="scan-barcode" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
            <input type="search" data-lines-search autocomplete="off" placeholder="{{ __('Ajouter : nom, référence ou code-barres…') }}" aria-label="{{ __('Ajouter un produit') }}"
                   class="w-full rounded-lg border border-line py-2 pl-9 pr-3 text-sm">
            <ul data-lines-results hidden class="absolute z-20 mt-1 max-h-80 w-full overflow-auto rounded-xl border border-line bg-white py-1 text-sm shadow-lg" role="listbox"></ul>
        </div>
    </div>
    <div class="mt-4 overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead class="text-xs uppercase tracking-wide text-slate-500">
                <tr>
                    <th class="py-2 pr-3">{{ __('Produit') }}</th>
                    @if ($purchase)<th class="py-2 pr-3">{{ __('Conditionnement') }}</th>@endif
                    <th class="w-28 py-2 pr-3">{{ __('Quantité') }}</th>
                    @if ($purchase)
                        <th class="w-32 py-2 pr-3">{{ __('Coût unitaire HT') }}</th>
                        <th class="w-24 py-2 pr-3">{{ __('Taxe %') }}</th>
                        <th class="w-32 py-2 pr-3 text-right">{{ __('Total HT') }}</th>
                    @else
                        <th class="py-2 pr-3">{{ __('Disponible') }}</th>
                    @endif
                    <th class="w-10"></th>
                </tr>
            </thead>
            <tbody data-lines-body class="divide-y divide-line"></tbody>
        </table>
        <p data-lines-empty class="py-6 text-center text-sm text-slate-500">{{ __('Aucun produit. Cherchez-en un ci-dessus pour l’ajouter.') }}</p>
    </div>
    @if ($purchase)
        <p class="mt-4 text-right text-sm text-slate-600">{{ __('Total HT estimé') }} : <strong data-lines-total class="text-night">0</strong></p>
    @endif
    <script type="application/json" data-lines-initial>@json($lines ?? [])</script>
    <template data-lines-texts>
        <span data-k="none">{{ __('Aucun produit trouvé.') }}</span>
        <span data-k="unit">{{ __('Unité') }}</span>
        <span data-k="remove">{{ __('Retirer la ligne') }}</span>
        <span data-k="stock">{{ __('en stock') }}</span>
    </template>
</div>
@once
<script>
(() => {
    document.querySelectorAll('[data-shop-lines]').forEach((root) => {
        const purchase = root.dataset.mode === 'purchase';
        const body = root.querySelector('[data-lines-body]');
        const empty = root.querySelector('[data-lines-empty]');
        const search = root.querySelector('[data-lines-search]');
        const results = root.querySelector('[data-lines-results]');
        const totalEl = root.querySelector('[data-lines-total]');
        const text = Object.fromEntries([...root.querySelector('[data-lines-texts]').content.querySelectorAll('[data-k]')].map((s) => [s.dataset.k, s.textContent]));
        const money = new Intl.NumberFormat(root.dataset.locale, { style: 'currency', currency: root.dataset.currency });
        const qty = new Intl.NumberFormat(root.dataset.locale, { maximumFractionDigits: 3 });
        let index = 0;
        let timer = null;
        let found = [];

        const el = (tag, attrs = {}, children = []) => {
            const node = document.createElement(tag);
            Object.entries(attrs).forEach(([k, v]) => { if (v !== null && v !== undefined) node.setAttribute(k, v); });
            children.forEach((c) => node.append(c));
            return node;
        };
        const cell = (...children) => el('td', { class: 'py-2 pr-3 align-middle' }, children);
        const input = (name, value, extra = {}) => el('input', { name, value, class: 'w-full rounded-lg border border-line px-2 py-1.5 text-sm', ...extra });

        const refresh = () => {
            empty.hidden = body.children.length > 0;
            if (!totalEl) return;
            let total = 0;
            body.querySelectorAll('tr').forEach((tr) => {
                const line = (parseFloat(tr.querySelector('[data-q]').value) || 0) * (parseFloat(tr.querySelector('[data-c]').value) || 0);
                tr.querySelector('[data-t]').textContent = money.format(line);
                total += line;
            });
            totalEl.textContent = money.format(total);
        };

        const addLine = (p, values = {}) => {
            const i = index++;
            const step = p.decimals > 0 ? String(1 / 10 ** p.decimals) : '1';
            const tr = el('tr');
            const name = el('div', { class: 'font-medium text-night' }, [p.name]);
            const sub = el('div', { class: 'text-xs text-slate-500' }, [[p.sku, p.unit].filter(Boolean).join(' · ')]);
            tr.append(cell(el('input', { type: 'hidden', name: `lines[${i}][product_id]`, value: p.id }), name, sub));
            if (purchase) {
                const select = el('select', { name: `lines[${i}][packaging_id]`, class: 'w-full rounded-lg border border-line px-2 py-1.5 text-sm' },
                    [el('option', { value: '' }, [`${text.unit} (${p.unit ?? ''})`]), ...(p.packagings ?? []).map((k) => el('option', { value: k.id, 'data-factor': k.quantity }, [`${k.name} (× ${qty.format(k.quantity)})`]))]);
                const preset = values.packaging_id ?? (p.packagings ?? []).find((k) => k.purchase)?.id;
                if (preset) select.value = String(preset);
                tr.append(cell(select));
                const factor = () => parseFloat(select.selectedOptions[0]?.dataset.factor || '1');
                const cost = input(`lines[${i}][unit_cost]`, values.unit_cost ?? (p.cost * factor()).toFixed(2), { type: 'number', min: '0', step: '0.01', required: '', 'data-c': '' });
                select.addEventListener('change', () => { cost.value = (p.cost * factor()).toFixed(2); refresh(); });
                tr.append(cell(input(`lines[${i}][quantity]`, values.quantity ?? 1, { type: 'number', min: '0', step: 'any', required: '', 'data-q': '' })));
                tr.append(cell(cost));
                tr.append(cell(input(`lines[${i}][tax_rate]`, values.tax_rate ?? p.tax_rate ?? 0, { type: 'number', min: '0', max: '100', step: '0.01' })));
                tr.append(el('td', { class: 'py-2 pr-3 text-right align-middle tabular-nums', 'data-t': '' }));
            } else {
                tr.append(cell(input(`lines[${i}][quantity]`, values.quantity ?? 1, { type: 'number', min: '0', step, required: '', 'data-q': '' })));
                tr.append(cell(el('span', { class: 'text-slate-600' }, [`${qty.format(p.stock ?? 0)} ${p.unit ?? ''} ${text.stock}`])));
            }
            const remove = el('button', { type: 'button', class: 'grid h-8 w-8 place-items-center rounded-lg text-slate-400 hover:bg-red-50 hover:text-red-700', title: text.remove, 'aria-label': text.remove }, ['×']);
            remove.addEventListener('click', () => { tr.remove(); refresh(); });
            tr.append(el('td', { class: 'py-2 align-middle' }, [remove]));
            tr.addEventListener('input', refresh);
            body.append(tr);
            refresh();
        };

        const location = () => {
            const field = root.dataset.locationField && root.closest('form')?.querySelector(`[name="${root.dataset.locationField}"]`);
            return field ? field.value : '';
        };
        const show = (items) => {
            found = items;
            results.replaceChildren(...(items.length ? items.map((p, n) => {
                const li = el('li', { role: 'option', 'data-n': n, class: 'cursor-pointer px-3 py-2 hover:bg-paper' },
                    [el('div', { class: 'font-medium text-night' }, [p.name]), el('div', { class: 'text-xs text-slate-500' }, [[p.sku, `${qty.format(p.stock ?? 0)} ${p.unit ?? ''} ${text.stock}`].filter(Boolean).join(' · ')])]);
                li.addEventListener('mousedown', (e) => { e.preventDefault(); pick(n); });
                return li;
            }) : [el('li', { class: 'px-3 py-2 text-slate-500' }, [text.none])]));
            results.hidden = false;
        };
        const pick = (n) => {
            if (!found[n]) return;
            addLine(found[n]);
            search.value = '';
            results.hidden = true;
            search.focus();
        };
        const query = async () => {
            const q = search.value.trim();
            if (q.length < 1) { results.hidden = true; return; }
            const url = new URL(root.dataset.search, window.location.origin);
            url.searchParams.set('q', q);
            if (location()) url.searchParams.set('magasin', location());
            const res = await fetch(url, { headers: { Accept: 'application/json' } });
            if (res.ok) show(await res.json());
        };
        search.addEventListener('input', () => { clearTimeout(timer); timer = setTimeout(query, 200); });
        // Lecteur de code-barres : il tape le code puis « Entrée » ; un résultat unique est ajouté aussitôt.
        search.addEventListener('keydown', async (e) => {
            if (e.key === 'Escape') { results.hidden = true; return; }
            if (e.key !== 'Enter') return;
            e.preventDefault();
            clearTimeout(timer);
            await query();
            if (found.length === 1 || (found[0] && search.value.trim() === found[0].sku)) pick(0);
        });
        search.addEventListener('blur', () => setTimeout(() => { results.hidden = true; }, 150));

        JSON.parse(root.querySelector('[data-lines-initial]').textContent || '[]').forEach((l) => addLine({
            id: l.product_id, name: l.name, unit: l.unit, sku: l.sku, decimals: l.decimals ?? 3, cost: l.unit_cost ?? 0, tax_rate: l.tax_rate ?? 0,
            stock: l.stock ?? 0, packagings: l.packagings ?? [],
        }, l));
        refresh();
    });
})();
</script>
@endonce
