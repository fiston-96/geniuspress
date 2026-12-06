{{--
    Lignes de produits d'un document (achat, transfert, facture ou devis) : recherche (nom,
    référence, code-barres), ajout d'une ligne, conditionnement, quantité, coût ou prix. Les
    totaux affichés sont indicatifs : le serveur recalcule tout à l'enregistrement.
    Paramètres : $mode ('purchase' | 'transfer' | 'sale'), $lines (lignes existantes), $locationField (nom du champ magasin).
    Mode « sale » : prix modifiable par un gérant (et sur une ligne libre), remise par ligne, remise globale (champ « discount »).
--}}
@php($purchase = $mode === 'purchase')
@php($selling = $mode === 'sale')
<div class="rounded-2xl border border-line bg-white p-6" data-shop-lines data-mode="{{ $mode }}"
     data-search="{{ route('admin.shop.products.search') }}" data-location-field="{{ $locationField ?? '' }}"
     data-currency="{{ \App\Commerce\Commerce::currency() }}" data-locale="{{ str_replace('_', '-', app()->getLocale()) }}"
     data-manager="{{ auth()->user()->can('shop.manage') ? 1 : 0 }}" data-inclusive="{{ \App\Commerce\Commerce::pricesIncludeTax() ? 1 : 0 }}">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <h2 class="text-sm font-semibold text-night">{{ __('Produits') }}</h2>
        <div class="flex w-full flex-wrap items-center gap-2 sm:w-auto">
        @if ($selling)
            <button type="button" data-lines-free class="inline-flex h-10 items-center gap-2 rounded-lg border border-line px-3 text-sm font-medium text-night hover:bg-paper" title="{{ __('Ligne libre (service, frais…)') }}"><x-icon name="pen-line" class="h-4 w-4" />{{ __('Ligne libre') }}</button>
        @endif
        <div class="relative w-full sm:w-96">
            <x-icon name="scan-barcode" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
            <input type="search" data-lines-search autocomplete="off" placeholder="{{ __('Ajouter : nom, référence ou code-barres…') }}" aria-label="{{ __('Ajouter un produit') }}"
                   class="w-full rounded-lg border border-line py-2 pl-9 pr-3 text-sm">
            <ul data-lines-results hidden class="absolute z-20 mt-1 max-h-80 w-full overflow-auto rounded-xl border border-line bg-white py-1 text-sm shadow-lg" role="listbox"></ul>
        </div>
        </div>
    </div>
    <div class="mt-4 overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead class="text-xs uppercase tracking-wide text-slate-500">
                <tr>
                    <th class="py-2 pr-3">{{ __('Produit') }}</th>
                    @if ($purchase || $selling)<th class="py-2 pr-3">{{ __('Conditionnement') }}</th>@endif
                    <th class="w-28 py-2 pr-3">{{ __('Quantité') }}</th>
                    @if ($selling)
                        <th class="w-32 py-2 pr-3">{{ \App\Commerce\Commerce::pricesIncludeTax() ? __('Prix unitaire TTC') : __('Prix unitaire HT') }}</th>
                        <th class="w-28 py-2 pr-3">{{ __('Remise') }}</th>
                        <th class="w-20 py-2 pr-3">{{ __('Taxe %') }}</th>
                        <th class="w-32 py-2 pr-3 text-right">{{ __('Total') }}</th>
                    @elseif ($purchase)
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
    @elseif ($selling)
        <div class="mt-4 flex flex-col items-end gap-2 text-sm text-slate-600">
            <label class="flex items-center gap-2">{{ __('Remise globale') }}
                <input type="number" name="discount" value="{{ old('discount', $discount ?? '') }}" min="0" step="0.01" data-lines-discount class="w-32 rounded-lg border border-line px-2 py-1.5 text-right text-sm">
            </label>
            <p>{{ __('Taxes') }} : <span data-lines-tax class="tabular-nums text-night">0</span></p>
            <p class="text-base">{{ __('Total') }} : <strong data-lines-total class="tabular-nums text-night">0</strong></p>
        </div>
    @endif
    <script type="application/json" data-lines-initial>@json($lines ?? [])</script>
    <template data-lines-texts>
        <span data-k="none">{{ __('Aucun produit trouvé.') }}</span>
        <span data-k="unit">{{ __('Unité') }}</span>
        <span data-k="remove">{{ __('Retirer la ligne') }}</span>
        <span data-k="stock">{{ __('en stock') }}</span>
        <span data-k="label">{{ __('Désignation') }}</span>
        <span data-k="serials">{{ __('Numéros de série, un par ligne') }}</span>
    </template>
</div>
@once
<script>
(() => {
    document.querySelectorAll('[data-shop-lines]').forEach((root) => {
        const purchase = root.dataset.mode === 'purchase';
        const selling = root.dataset.mode === 'sale';
        const manager = root.dataset.manager === '1';
        const inclusive = root.dataset.inclusive === '1';
        const discountEl = root.querySelector('[data-lines-discount]');
        const taxEl = root.querySelector('[data-lines-tax]');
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

        const round = (n) => Math.round(n * 100) / 100;
        const refresh = () => {
            empty.hidden = body.children.length > 0;
            if (!totalEl) return;
            if (selling) {
                // Même calcul que App\Commerce\Sales::amounts (remise globale répartie au prorata).
                const rows = [...body.querySelectorAll('tr')].map((tr) => {
                    const gross = round((parseFloat(tr.querySelector('[data-q]').value) || 0) * (parseFloat(tr.querySelector('[data-c]').value) || 0));
                    return { tr, net: Math.max(0, gross - (parseFloat(tr.querySelector('[data-d]').value) || 0)), rate: parseFloat(tr.querySelector('[data-r]').value) || 0 };
                });
                const sum = rows.reduce((a, r) => a + r.net, 0);
                const global = Math.min(parseFloat(discountEl?.value) || 0, sum);
                let total = 0; let tax = 0;
                rows.forEach((r) => {
                    const net = round(r.net - (sum > 0 ? global * r.net / sum : 0));
                    const t = inclusive ? round(net - net / (1 + r.rate / 100)) : round(net * r.rate / 100);
                    const line = inclusive ? net : net + t;
                    r.tr.querySelector('[data-t]').textContent = money.format(line);
                    total += line; tax += t;
                });
                totalEl.textContent = money.format(total);
                taxEl.textContent = money.format(tax);
                return;
            }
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
            if (p.free) {
                tr.append(cell(input(`lines[${i}][label]`, values.label ?? '', { required: '', maxlength: '190', placeholder: text.label, 'aria-label': text.label })));
            } else {
                tr.append(cell(el('input', { type: 'hidden', name: `lines[${i}][product_id]`, value: p.id }), name, sub));
                // Numéros de série (un par unité vendue), exigés à la validation.
                if (selling && (p.serials || values.serials_tracked)) {
                    const serials = el('textarea', { name: `lines[${i}][serials]`, rows: '2', placeholder: text.serials, 'aria-label': text.serials, class: 'mt-1 w-full rounded-lg border border-line px-2 py-1 font-mono text-xs' });
                    serials.value = values.serials ?? '';
                    tr.firstElementChild.append(serials);
                }
            }
            if (selling) {
                const select = el('select', { name: `lines[${i}][packaging_id]`, class: 'w-full rounded-lg border border-line px-2 py-1.5 text-sm' },
                    [el('option', { value: '', 'data-price': p.price ?? 0 }, [p.free ? '—' : `${text.unit} (${p.unit ?? ''})`]), ...(p.packagings ?? []).map((k) => el('option', { value: k.id, 'data-price': k.price }, [`${k.name} (× ${qty.format(k.quantity)})`]))]);
                if (p.free) select.disabled = true;
                const preset = values.packaging_id ?? (values.quantity === undefined ? (p.packagings ?? []).find((k) => k.sale)?.id : null);
                if (preset) select.value = String(preset);
                tr.append(cell(select));
                const editable = manager || p.free;
                const price = input(`lines[${i}][unit_price]`, values.unit_price ?? parseFloat(select.selectedOptions[0]?.dataset.price || '0').toFixed(2),
                    { type: 'number', min: '0', step: '0.01', required: '', 'data-c': '', ...(editable ? {} : { readonly: '', class: 'w-full rounded-lg border border-line bg-paper px-2 py-1.5 text-sm' }) });
                select.addEventListener('change', () => { price.value = parseFloat(select.selectedOptions[0]?.dataset.price || '0').toFixed(2); refresh(); });
                tr.append(cell(input(`lines[${i}][quantity]`, values.quantity ?? 1, { type: 'number', min: '0', step: 'any', required: '', 'data-q': '' })));
                tr.append(cell(price));
                tr.append(cell(input(`lines[${i}][discount]`, values.discount || '', { type: 'number', min: '0', step: '0.01', 'data-d': '' })));
                tr.append(cell(input(`lines[${i}][tax_rate]`, values.tax_rate ?? p.tax_rate ?? 0, { type: 'number', min: '0', max: '100', step: '0.01', 'data-r': '', ...(p.free ? {} : { readonly: '', class: 'w-full rounded-lg border border-line bg-paper px-2 py-1.5 text-sm' }) })));
                tr.append(el('td', { class: 'py-2 pr-3 text-right align-middle tabular-nums', 'data-t': '' }));
            } else if (purchase) {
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
        root.querySelector('[data-lines-free]')?.addEventListener('click', () => addLine({ free: true, name: '', price: 0, tax_rate: 0 }));
        discountEl?.addEventListener('input', refresh);

        JSON.parse(root.querySelector('[data-lines-initial]').textContent || '[]').forEach((l) => addLine({
            id: l.product_id, name: l.name, unit: l.unit, sku: l.sku, decimals: l.decimals ?? 3, cost: l.unit_cost ?? 0, tax_rate: l.tax_rate ?? 0,
            stock: l.stock ?? 0, packagings: l.packagings ?? [], price: l.price ?? l.unit_price ?? 0, free: !l.product_id, serials: l.serials_tracked ?? false,
        }, l));
        refresh();
    });
})();
</script>
@endonce
