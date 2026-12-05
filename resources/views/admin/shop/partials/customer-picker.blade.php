{{-- Sélecteur de client ([data-customer-picker]) : recherche, choix, création rapide (nom, téléphone). --}}
@once
<script>
(() => {
    document.querySelectorAll('[data-customer-picker]').forEach((root) => {
        const search = root.querySelector('[data-customer-search]');
        const hidden = root.querySelector('[data-customer-id]');
        const results = root.querySelector('[data-customer-results]');
        const info = root.querySelector('[data-customer-info]');
        const text = Object.fromEntries([...root.querySelector('[data-customer-texts]').content.querySelectorAll('[data-k]')].map((s) => [s.dataset.k, s.textContent]));
        const locale = document.documentElement.lang || 'fr';
        const csrf = document.querySelector('meta[name="csrf-token"]')?.content || document.querySelector('input[name="_token"]')?.value;
        let timer = null;
        const choose = (c) => {
            hidden.value = c ? c.id : '';
            search.value = c ? c.name : '';
            info.textContent = c && c.balance > 0 ? `${text.owes} ${c.balance.toLocaleString(locale, { minimumFractionDigits: 2 })}` : '';
            results.hidden = true;
        };
        const show = (items) => {
            results.replaceChildren(...(items.length ? items.map((c) => {
                const li = document.createElement('li');
                li.className = 'cursor-pointer px-3 py-2 hover:bg-paper';
                li.innerHTML = '<div class="font-medium text-night"></div><div class="text-xs text-slate-500"></div>';
                li.children[0].textContent = c.name;
                li.children[1].textContent = [c.phone, c.balance > 0 ? `${text.owes} ${c.balance.toLocaleString(locale, { minimumFractionDigits: 2 })}` : null].filter(Boolean).join(' · ');
                li.addEventListener('mousedown', (e) => { e.preventDefault(); choose(c); });
                return li;
            }) : [Object.assign(document.createElement('li'), { className: 'px-3 py-2 text-slate-500', textContent: text.none })]));
            results.hidden = false;
        };
        search.addEventListener('input', () => {
            hidden.value = '';
            info.textContent = '';
            clearTimeout(timer);
            const q = search.value.trim();
            if (!q) { results.hidden = true; return; }
            timer = setTimeout(async () => {
                const url = new URL(root.dataset.search, window.location.origin);
                url.searchParams.set('q', q);
                const res = await fetch(url, { headers: { Accept: 'application/json' } });
                if (res.ok) show(await res.json());
            }, 200);
        });
        search.addEventListener('blur', () => setTimeout(() => { results.hidden = true; }, 150));
        root.querySelector('[data-customer-new]')?.addEventListener('click', async () => {
            const name = window.prompt(text.ask, search.value.trim());
            if (!name || !name.trim()) return;
            const phone = window.prompt(text.phone, '') || '';
            const res = await fetch(root.dataset.create, {
                method: 'POST', headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf },
                body: JSON.stringify({ name: name.trim(), phone: phone.trim() }),
            });
            if (res.ok) choose(await res.json());
        });
    });
})();
</script>
@endonce
