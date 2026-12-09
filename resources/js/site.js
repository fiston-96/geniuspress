// Améliorations du site public, sans dépendance. Tout reste lisible et utilisable
// sans JavaScript : compteurs (chiffre final déjà écrit), onglets (panneaux
// visibles les uns sous les autres), galerie (liens vers les images).

const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

// ─── Compteurs : animés quand ils apparaissent à l'écran ─────────────────
const SEPARATORS = { space: ' ', comma: ',', dot: '.', none: '' };
const format = (n, sep) => Math.round(n).toString().replace(/\B(?=(\d{3})+(?!\d))/g, SEPARATORS[sep] ?? ' ');

function animateCounter(el) {
    const end = Number(el.dataset.gpCounter);
    const start = Number(el.dataset.start || 0);
    const duration = Number(el.dataset.duration || 2000);
    const sep = el.dataset.separator;
    if (reduceMotion || duration === 0 || end === start) return;
    const t0 = performance.now();
    const step = (now) => {
        const p = Math.min(1, (now - t0) / duration);
        const eased = 1 - (1 - p) ** 3;
        el.textContent = format(start + (end - start) * eased, sep);
        if (p < 1) requestAnimationFrame(step);
    };
    el.textContent = format(start, sep);
    requestAnimationFrame(step);
}

const counters = document.querySelectorAll('[data-gp-counter]');
if (counters.length && 'IntersectionObserver' in window) {
    const io = new IntersectionObserver((entries) => {
        for (const entry of entries) {
            if (entry.isIntersecting) {
                io.unobserve(entry.target);
                animateCounter(entry.target);
            }
        }
    }, { threshold: 0.4 });
    counters.forEach((el) => io.observe(el));
}

// ─── Comptes à rebours ───────────────────────────────────────────────────
for (const box of document.querySelectorAll('[data-gp-countdown]')) {
    const target = Date.parse(box.dataset.gpCountdown);
    const units = Object.fromEntries([...box.querySelectorAll('[data-unit]')].map((el) => [el.dataset.unit, el]));
    const tick = () => {
        const left = Math.max(0, Math.floor((target - Date.now()) / 1000));
        const values = { d: Math.floor(left / 86400), h: Math.floor((left % 86400) / 3600), m: Math.floor((left % 3600) / 60), s: left % 60 };
        for (const [unit, el] of Object.entries(units)) el.textContent = String(values[unit]).padStart(2, '0');
        if (left === 0) {
            clearInterval(timer);
            if (box.dataset.expired) {
                const p = document.createElement('p');
                p.className = 'gp-countdown__expired';
                p.textContent = box.dataset.expired;
                box.replaceChildren(p);
            }
        }
    };
    const timer = setInterval(tick, 1000);
    tick();
}

// ─── Onglets accessibles (rôles ARIA, flèches du clavier) ────────────────
document.querySelectorAll('[data-gp-tabs]').forEach((root, n) => {
    const panels = [...root.querySelectorAll(':scope > .gp-tabs__panel')];
    if (panels.length < 2) return;
    const list = document.createElement('div');
    list.className = 'gp-tabs__list';
    list.setAttribute('role', 'tablist');
    const tabs = panels.map((panel, i) => {
        const title = panel.querySelector('.gp-tabs__title');
        const tab = document.createElement('button');
        tab.type = 'button';
        tab.className = 'gp-tabs__tab';
        tab.id = `gp-tab-${n}-${i}`;
        tab.textContent = title?.textContent ?? String(i + 1);
        tab.setAttribute('role', 'tab');
        tab.setAttribute('aria-controls', `gp-tabpanel-${n}-${i}`);
        panel.id = `gp-tabpanel-${n}-${i}`;
        panel.setAttribute('role', 'tabpanel');
        panel.setAttribute('aria-labelledby', tab.id);
        panel.tabIndex = 0;
        list.appendChild(tab);
        return tab;
    });
    const select = (i, focus = false) => tabs.forEach((tab, j) => {
        tab.setAttribute('aria-selected', String(i === j));
        tab.tabIndex = i === j ? 0 : -1;
        panels[j].hidden = i !== j;
        if (i === j && focus) tab.focus();
    });
    tabs.forEach((tab, i) => {
        tab.addEventListener('click', () => select(i));
        tab.addEventListener('keydown', (e) => {
            const delta = { ArrowRight: 1, ArrowLeft: -1, Home: -i, End: tabs.length - 1 - i }[e.key];
            if (delta === undefined) return;
            e.preventDefault();
            select((i + delta + tabs.length) % tabs.length, true);
        });
    });
    root.prepend(list);
    root.classList.add('is-ready');
    select(0);
});

// ─── Galerie : visionneuse plein écran ───────────────────────────────────
document.querySelectorAll('[data-gp-lightbox]').forEach((gallery) => {
    const all = [...gallery.querySelectorAll('a')];
    all.forEach((link) => link.addEventListener('click', (e) => {
        e.preventDefault();
        // Seulement les photos visibles (filtres de la galerie).
        const links = all.filter((a) => !a.closest('figure')?.hidden);
        let index = Math.max(0, links.indexOf(link));
        const opener = document.activeElement;
        const box = document.createElement('div');
        box.className = 'gp-lightbox';
        box.setAttribute('role', 'dialog');
        box.setAttribute('aria-modal', 'true');
        const img = document.createElement('img');
        const button = (cls, label, text) => {
            const b = document.createElement('button');
            b.className = cls;
            b.type = 'button';
            b.setAttribute('aria-label', label);
            b.textContent = text;
            return b;
        };
        const lang = document.documentElement.lang;
        const fr = lang.startsWith('fr');
        const close = button('gp-lightbox__close', fr ? 'Fermer' : 'Close', '×');
        const prev = button('gp-lightbox__prev', fr ? 'Image précédente' : 'Previous image', '‹');
        const next = button('gp-lightbox__next', fr ? 'Image suivante' : 'Next image', '›');
        const show = (i) => {
            index = (i + links.length) % links.length;
            img.src = links[index].href;
            img.alt = links[index].querySelector('img')?.alt ?? '';
        };
        const end = () => {
            box.remove();
            document.removeEventListener('keydown', onKey);
            opener?.focus?.();
        };
        const onKey = (ev) => {
            if (ev.key === 'Escape') end();
            if (ev.key === 'ArrowRight') show(index + 1);
            if (ev.key === 'ArrowLeft') show(index - 1);
        };
        close.addEventListener('click', end);
        prev.addEventListener('click', () => show(index - 1));
        next.addEventListener('click', () => show(index + 1));
        box.addEventListener('click', (ev) => { if (ev.target === box) end(); });
        document.addEventListener('keydown', onKey);
        box.append(img, close);
        if (links.length > 1) box.append(prev, next);
        document.body.appendChild(box);
        show(index);
        close.focus();
    }));
});

// ─── Diaporamas et carrousels : flèches, points, défilement automatique ──
// Sans JavaScript, les diapositives défilent à la main (défilement aimanté).
for (const slider of document.querySelectorAll('[data-gp-slider]')) {
    const track = slider.querySelector('.gp-slides');
    const items = [...track.children];
    if (items.length < 2) continue;
    const prev = slider.querySelector('[data-gp-prev]');
    const next = slider.querySelector('[data-gp-next]');
    const dotsBox = slider.querySelector('[data-gp-dots]');
    const perView = () => Math.max(1, Math.round(track.clientWidth / (items[0].getBoundingClientRect().width || track.clientWidth)));
    const pages = () => Math.max(1, items.length - perView() + 1);
    const current = () => Math.round(track.scrollLeft / ((items[1]?.offsetLeft ?? 0) - items[0].offsetLeft || track.clientWidth));
    const go = (i) => {
        const n = pages();
        const target = items[((i % n) + n) % n];
        track.scrollTo({ left: target.offsetLeft - items[0].offsetLeft, behavior: reduceMotion ? 'auto' : 'smooth' });
    };
    let dots = [];
    const render = () => {
        const n = pages();
        if (dotsBox && dots.length !== n) {
            dotsBox.replaceChildren(...Array.from({ length: n }, (_, i) => {
                const b = document.createElement('button');
                b.type = 'button';
                b.setAttribute('aria-label', String(i + 1));
                b.addEventListener('click', () => go(i));
                return b;
            }));
            dots = [...dotsBox.children];
        }
        const c = Math.min(current(), n - 1);
        dots.forEach((d, i) => d.setAttribute('aria-current', i === c ? 'true' : 'false'));
        const hide = n < 2;
        [prev, next, dotsBox].forEach((el) => el && (el.hidden = hide));
    };
    prev?.addEventListener('click', () => go(current() - 1));
    next?.addEventListener('click', () => go(current() + 1));
    track.addEventListener('scroll', () => requestAnimationFrame(render), { passive: true });
    window.addEventListener('resize', render);
    render();

    const delay = Number(slider.dataset.autoplay || 0) * 1000;
    if (delay && !reduceMotion) {
        let timer = null;
        const start = () => { stop(); timer = setInterval(() => go(current() + 1), delay); };
        const stop = () => timer && clearInterval(timer);
        slider.addEventListener('mouseenter', stop);
        slider.addEventListener('mouseleave', start);
        slider.addEventListener('focusin', stop);
        slider.addEventListener('focusout', start);
        start();
    }
}

// ─── Avant / après ───────────────────────────────────────────────────────
for (const box of document.querySelectorAll('[data-gp-ba]')) {
    const range = box.querySelector('.gp-ba__range');
    range?.addEventListener('input', () => box.style.setProperty('--gp-ba', `${range.value}%`));
}

// ─── Partage : copier le lien de la page ─────────────────────────────────
for (const btn of document.querySelectorAll('[data-gp-copy]')) {
    if (!navigator.clipboard) continue;
    btn.hidden = false;
    btn.addEventListener('click', async () => {
        try {
            await navigator.clipboard.writeText(btn.dataset.gpCopy);
            btn.classList.add('is-done');
            btn.setAttribute('title', btn.dataset.done || '');
            setTimeout(() => btn.classList.remove('is-done'), 2000);
        } catch { /* copie refusée : rien à faire */ }
    });
}

// ─── Retour en haut et progression de la lecture ─────────────────────────
const toTop = [...document.querySelectorAll('[data-gp-totop]')];
const bars = [...document.querySelectorAll('[data-gp-reading]')];
bars.forEach((b) => { b.hidden = false; });
toTop.forEach((a) => a.addEventListener('click', (e) => { e.preventDefault(); window.scrollTo({ top: 0, behavior: reduceMotion ? 'auto' : 'smooth' }); }));
if (toTop.length || bars.length) {
    const onScroll = () => {
        const max = document.documentElement.scrollHeight - window.innerHeight;
        const y = window.scrollY;
        toTop.forEach((a) => a.classList.toggle('is-hidden', y < 400));
        bars.forEach((b) => { b.style.width = `${max > 0 ? Math.min(100, (y / max) * 100) : 0}%`; });
    };
    window.addEventListener('scroll', () => requestAnimationFrame(onScroll), { passive: true });
    onScroll();
}

// ─── Playlist vidéo ──────────────────────────────────────────────────────
for (const box of document.querySelectorAll('[data-gp-playlist]')) {
    const frame = box.querySelector('iframe');
    for (const link of box.querySelectorAll('[data-embed]')) {
        link.addEventListener('click', (e) => {
            e.preventDefault();
            frame.src = link.dataset.embed;
            frame.title = link.querySelector('.gp-vplay__title')?.textContent ?? '';
            box.querySelectorAll('[aria-current]').forEach((a) => a.removeAttribute('aria-current'));
            link.setAttribute('aria-current', 'true');
        });
    }
}

// ─── Navigation de page : section affichée mise en évidence ──────────────
for (const nav of document.querySelectorAll('[data-gp-pagenav]')) {
    const links = [...nav.querySelectorAll('a[href^="#"]')];
    const targets = links.map((a) => document.getElementById(decodeURIComponent(a.hash.slice(1)))).filter(Boolean);
    if (!targets.length || !('IntersectionObserver' in window)) continue;
    const io = new IntersectionObserver((entries) => {
        for (const entry of entries) {
            if (!entry.isIntersecting) continue;
            links.forEach((a) => a.toggleAttribute('aria-current', a.hash === `#${entry.target.id}`));
        }
    }, { rootMargin: '-45% 0px -50% 0px' });
    targets.forEach((t) => io.observe(t));
}

// ─── Animations d'apparition ─────────────────────────────────────────────
// Les éléments « gp-anim » sont cachés tant que <html> porte gp-js (posée dans <head>) ;
// ils apparaissent en arrivant à l'écran. « gp-anim--repeat » : rejouée à chaque passage.
window.gpAnimReady = true;
const animated = [...document.querySelectorAll('.gp-anim')];
if (animated.length) {
    if (reduceMotion || !('IntersectionObserver' in window)) {
        animated.forEach((el) => el.classList.add('is-in'));
    } else {
        const io = new IntersectionObserver((entries) => {
            for (const entry of entries) {
                const el = entry.target;
                const repeat = el.classList.contains('gp-anim--repeat');
                if (entry.isIntersecting) {
                    el.classList.add('is-in');
                    if (!repeat) io.unobserve(el);
                } else if (repeat) {
                    el.classList.remove('is-in');
                }
            }
        }, { rootMargin: '0px 0px -8% 0px' });
        animated.forEach((el) => io.observe(el));
    }
}

// ─── Défilement : parallaxe, effets liés à la position, éléments collants ─
// Position de chaque élément dans l'écran (variables CSS --gp-sp et --gp-spe, voir site.css)
// et classe « is-stuck » quand un élément collant est collé. Rien ne bouge si le visiteur
// demande moins d'animations ; les éléments collants restent collants.
const moving = reduceMotion ? [] : [...document.querySelectorAll('.gp-sc, .gp-parallax')];
const stickies = [...document.querySelectorAll('.gp-sticky')];
if (moving.length || stickies.length) {
    let ticking = false;
    const update = () => {
        ticking = false;
        const vh = window.innerHeight;
        for (const el of moving) {
            const box = el.getBoundingClientRect();
            // Position sans le décalage déjà appliqué par l'effet (propriété « translate »).
            const shift = parseFloat((getComputedStyle(el).translate || '').split(' ')[1]) || 0;
            const r = { top: box.top - shift, bottom: box.bottom - shift, height: box.height };
            if (r.bottom < -200 || r.top > vh + 200) continue;
            const position = (top) => (vh / 2 - (top + r.height / 2)) / ((vh + r.height) / 2);
            // Un élément déjà visible à l'ouverture de la page part de sa position d'alors :
            // il n'est ni estompé ni décalé avant que le visiteur fasse défiler la page.
            const p = Math.max(-1, Math.min(1, position(r.top) - Math.max(0, position(r.top + window.scrollY))));
            el.style.setProperty('--gp-sp', p.toFixed(3));
            el.style.setProperty('--gp-spe', Math.max(0, (Math.abs(p) - 0.25) / 0.75).toFixed(3));
        }
        for (const el of stickies) {
            const cs = getComputedStyle(el);
            if (cs.position !== 'sticky') {
                el.classList.remove('is-stuck');
                continue;
            }
            const r = el.getBoundingClientRect();
            const stuck = el.classList.contains('gp-sticky--bottom')
                ? Math.abs(r.bottom - (vh - (parseFloat(cs.bottom) || 0))) < 1.5
                :window.scrollY > 0 && Math.abs(r.top - (parseFloat(cs.top) || 0)) < 1.5;
            el.classList.toggle('is-stuck', stuck);
        }
    };
    const schedule = () => {
        if (!ticking) {
            ticking = true;
            requestAnimationFrame(update);
        }
    };
    window.addEventListener('scroll', schedule, { passive: true });
    window.addEventListener('resize', schedule);
    update();
}

// ─── Titres animés ───────────────────────────────────────────────────────
// Machine à écrire, mots qui se succèdent, surlignage dessiné à l'arrivée à l'écran.
// Sans script (ou si le visiteur demande moins d'animations), le premier mot reste affiché.
for (const h of document.querySelectorAll('[data-gp-ah]')) {
    const pause = Number(h.dataset.pause) || 2500;
    if (h.classList.contains('gp-ah--highlight')) {
        const draw = () => {
            h.classList.add('is-drawn');
            if (h.hasAttribute('data-loop') && !reduceMotion) {
                setInterval(() => {
                    h.classList.remove('is-drawn');
                    setTimeout(() => h.classList.add('is-drawn'), 400);
                }, pause + 1600);
            }
        };
        if (!('IntersectionObserver' in window)) {
            draw();
            continue;
        }
        const io = new IntersectionObserver((entries) => {
            if (entries.some((e) => e.isIntersecting)) {
                io.disconnect();
                setTimeout(draw, 200);
            }
        }, { rootMargin: '0px 0px -10% 0px' });
        io.observe(h);
        continue;
    }

    const spans = [...h.querySelectorAll('.gp-ah__word')];
    if (spans.length < 2 || reduceMotion) continue;
    let i = 0;
    if (h.classList.contains('gp-ah--rotate')) {
        setInterval(() => {
            const prev = spans[i];
            prev.classList.replace('is-on', 'is-off');
            setTimeout(() => prev.classList.remove('is-off'), 500);
            i = (i + 1) % spans.length;
            spans[i].classList.add('is-on');
        }, pause);
        continue;
    }

    // Machine à écrire : le premier mot sert d'affichage, les autres donnent le texte.
    const texts = spans.map((s) => s.textContent);
    const shown = spans[0];
    spans.slice(1).forEach((s) => s.remove());
    const delay = 170 - (Number(h.dataset.speed) || 5) * 14;
    const type = (word, n) => {
        shown.textContent = word.slice(0, n);
        if (n < word.length) setTimeout(() => type(word, n + 1), delay);
        else setTimeout(() => erase(word, word.length), pause);
    };
    const erase = (word, n) => {
        shown.textContent = word.slice(0, n);
        if (n > 0) setTimeout(() => erase(word, n - 1), delay / 2);
        else {
            i = (i + 1) % texts.length;
            setTimeout(() => type(texts[i], 1), 300);
        }
    };
    setTimeout(() => erase(texts[0], texts[0].length), pause);
}

// ─── Menu des gabarits d'en-tête (widget « Menu ») ───────────────────────
// Sans JavaScript, la case à cocher ouvre et ferme le menu mobile. Ici : il se
// referme après un clic sur un lien (ancres d'une page unique), avec Échap ou
// par un clic à l'extérieur.
document.querySelectorAll('.gp-menu').forEach((menu) => {
    const toggle = menu.querySelector('.gp-menu__toggle');
    if (!toggle) return;
    const close = () => { toggle.checked = false; };
    menu.querySelectorAll('.gp-menu__panel a').forEach((a) => a.addEventListener('click', close));
    document.addEventListener('keydown', (e) => { if (e.key === 'Escape') close(); });
    document.addEventListener('click', (e) => { if (!menu.contains(e.target)) close(); });
});

// ─── Menus trop longs pour leur ligne ─────────────────────────────────────
// Le menu se replie derrière le bouton ☰ selon la largeur de l'écran (site.css). Entre les deux,
// un menu long (libellés, police, nom du site) peut passer sur deux lignes sur un portable : on le
// replie aussi, dès qu'il ne tient plus sur une ligne (en-tête par défaut et widget « Menu »).
const menusToFit = [
    ...[...document.querySelectorAll('.gp-site-header')].map((root) => ({ root, list: root.querySelector('.gp-site-menu'), cls: 'gp-site-header--fit', box: root.querySelector('.gp-site-header__inner') })),
    ...[...document.querySelectorAll('.gp-menu:not(.gp-menu--collapse-never)')].map((root) => ({ root, list: root.querySelector('.gp-menu__list'), cls: 'gp-menu--fit', box: root.querySelector('.gp-menu__panel') })),
].filter((m) => m.list);
const fitMenus = () => {
    menusToFit.forEach(({ root, list, cls, box }) => {
        root.classList.remove(cls);
        const items = [...list.children].filter((li) => li.offsetParent !== null);
        // Replié par la largeur de l'écran (liens masqués) : rien à faire.
        if (items.length < 2) return;
        // Liens, langues et bouton sont centrés sur une même ligne : un centre décalé = une deuxième ligne.
        const parts = [...items, ...(box ? [...box.children].filter((el) => el.offsetParent !== null && !['INPUT', 'LABEL'].includes(el.tagName) && el.getBoundingClientRect().height > 0) : [])];
        const centers = parts.map((el) => { const r = el.getBoundingClientRect(); return (r.top + r.bottom) / 2; });
        const wrapped = Math.max(...centers) - Math.min(...centers) > 6;
        if (wrapped || (box && box.scrollWidth > box.clientWidth + 1)) root.classList.add(cls);
    });
};
if (menusToFit.length) {
    fitMenus();
    let fitFrame = 0;
    window.addEventListener('resize', () => { cancelAnimationFrame(fitFrame); fitFrame = requestAnimationFrame(fitMenus); });
    document.fonts?.ready.then(fitMenus);
}

// ─── Popups du thème (App\Site\Popups) ────────────────────────────────────
// Déclencheurs : au chargement, après un délai, après un défilement, à l'intention de quitter
// la page (ordinateur ; sur mobile, après 20 s), au clic sur un lien « #popup-{id} ».
// Fréquence retenue dans ce navigateur. Échap, le bouton ou un lien « #fermer » ferment la popup.
const popups = [...document.querySelectorAll('[data-popup]')];
if (popups.length) {
    const store = (kind) => { try { return kind === 'session' ? window.sessionStorage : window.localStorage; } catch { return null; } };
    const keyOf = (p) => `gp-popup-${p.dataset.popup}`;
    const isMobile = () => window.matchMedia('(max-width: 767px)').matches;
    const focusable = (root) => [...root.querySelectorAll('a[href], button:not([disabled]), input:not([disabled]):not([type="hidden"]), select, textarea, [tabindex]:not([tabindex="-1"])')]
        .filter((el) => el.offsetParent !== null);
    let lastFocus = null;

    const allowed = (p) => {
        if (p.hasAttribute('data-preview')) return true;
        const devices = p.dataset.devices;
        if ((devices === 'desktop' && isMobile()) || (devices === 'mobile' && !isMobile())) return false;
        const freq = p.dataset.frequency;
        if (freq === 'always') return true;
        const seen = store(freq === 'session' ? 'session' : 'local')?.getItem(keyOf(p));
        if (!seen) return true;
        if (freq === 'days') return Date.now() - Number(seen) > Number(p.dataset.days || 7) * 86400000;
        return false;
    };
    const remember = (p) => {
        const freq = p.dataset.frequency;
        if (freq === 'always' || p.hasAttribute('data-preview')) return;
        try { store(freq === 'session' ? 'session' : 'local')?.setItem(keyOf(p), String(Date.now())); } catch { /* stockage indisponible */ }
    };

    const open = (p, manual = false) => {
        if (!p.hidden || (!manual && !allowed(p))) return;
        // Une seule popup modale à la fois.
        if (p.hasAttribute('data-modal') && document.querySelector('.gp-popup.is-open[data-modal]')) return;
        lastFocus = document.activeElement;
        p.hidden = false;
        if (p.hasAttribute('data-modal')) document.documentElement.classList.add('gp-popup-lock');
        requestAnimationFrame(() => requestAnimationFrame(() => p.classList.add('is-open')));
        const box = p.querySelector('.gp-popup-box');
        (p.querySelector('[data-popup-close]') ?? box)?.focus({ preventScroll: true });
        remember(p);
    };
    const close = (p) => {
        if (p.hidden) return;
        p.classList.remove('is-open');
        const done = () => {
            p.hidden = true;
            if (!document.querySelector('.gp-popup.is-open[data-modal]')) document.documentElement.classList.remove('gp-popup-lock');
            if (lastFocus?.focus) lastFocus.focus({ preventScroll: true });
        };
        if (reduceMotion) done(); else setTimeout(done, 300);
    };

    popups.forEach((p) => {
        p.querySelector('[data-popup-close]')?.addEventListener('click', () => close(p));
        if (p.hasAttribute('data-close-outside')) p.querySelector('.gp-popup-overlay')?.addEventListener('click', () => close(p));
        p.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') { e.stopPropagation(); close(p); return; }
            // Le focus reste dans une popup modale.
            if (e.key === 'Tab' && p.hasAttribute('data-modal')) {
                const items = focusable(p);
                if (!items.length) return;
                const [first, last] = [items[0], items[items.length - 1]];
                if (e.shiftKey && document.activeElement === first) { e.preventDefault(); last.focus(); }
                else if (!e.shiftKey && document.activeElement === last) { e.preventDefault(); first.focus(); }
            }
        });
        // Un lien « #fermer » (ou « #close ») dans la popup la ferme.
        p.addEventListener('click', (e) => {
            const link = e.target.closest('a[href="#fermer"], a[href="#close"]');
            if (link) { e.preventDefault(); close(p); }
        });

        const trigger = p.hasAttribute('data-preview') ? 'load' : p.dataset.trigger;
        if (trigger === 'load') open(p);
        else if (trigger === 'delay') setTimeout(() => open(p), Number(p.dataset.delay || 0) * 1000);
        else if (trigger === 'scroll') {
            const onScroll = () => {
                const max = document.documentElement.scrollHeight - window.innerHeight;
                if (max <= 0 || (window.scrollY / max) * 100 >= Number(p.dataset.scroll || 50)) {
                    window.removeEventListener('scroll', onScroll);
                    open(p);
                }
            };
            window.addEventListener('scroll', onScroll, { passive: true });
        } else if (trigger === 'exit') {
            if (isMobile()) setTimeout(() => open(p), 20000);
            else {
                const onLeave = (e) => { if (e.clientY <= 0 && !e.relatedTarget) { document.removeEventListener('mouseout', onLeave); open(p); } };
                setTimeout(() => document.addEventListener('mouseout', onLeave), 3000);
            }
        }
    });

    // Lien « #popup-{id} » n'importe où dans la page : ouvre la popup (quelle que soit la fréquence).
    document.addEventListener('click', (e) => {
        const link = e.target.closest('a[href^="#popup-"]');
        const p = link && document.getElementById(link.getAttribute('href').slice(1));
        if (p?.hasAttribute('data-popup')) { e.preventDefault(); open(p, true); }
    });
}

// ─── Méga-menu (MegaMenuWidget) ───────────────────────────────────────────
// Clic sur une entrée sans lien ou sur sa flèche : ouvre ou ferme son panneau. Échap ferme.
// Largeur « contenu » (1140 px au plus) ou « pleine largeur » : panneau recalé sur l'écran.
// Menu replié (mobile, tablette) : les panneaux deviennent des accordéons.
document.querySelectorAll('[data-gp-mega]').forEach((nav) => {
    const items = [...nav.querySelectorAll('.gp-mega__item.has-panel')];
    const collapseAt = nav.classList.contains('gp-mega--collapse-tablet') ? 1024 : nav.classList.contains('gp-mega--collapse-mobile') ? 767 : 0;
    const collapsed = () => collapseAt > 0 && window.innerWidth <= collapseAt;
    const mode = nav.classList.contains('gp-mega--w-full') ? 'full' : nav.classList.contains('gp-mega--w-auto') ? 'auto' : 'content';

    const place = (item) => {
        const panel = item.querySelector('.gp-mega__panel');
        if (!panel || collapsed()) { panel?.style.removeProperty('--gp-mega-left'); panel?.style.removeProperty('--gp-mega-w'); return; }
        const vw = document.documentElement.clientWidth;
        const left = item.getBoundingClientRect().left;
        if (mode === 'auto') {
            // Reste dans l'écran : décalé vers la gauche s'il dépasse à droite.
            panel.style.removeProperty('--gp-mega-w');
            const width = Math.min(panel.offsetWidth || 260, vw - 16);
            panel.style.setProperty('--gp-mega-left', `${Math.min(0, vw - 8 - (left + width))}px`);
            return;
        }
        const width = mode === 'full' ? vw : Math.min(1140, vw - 32);
        panel.style.setProperty('--gp-mega-w', `${width}px`);
        panel.style.setProperty('--gp-mega-left', `${(vw - width) / 2 - left}px`);
    };
    const setOpen = (item, open) => {
        item.classList.toggle('is-open', open);
        item.classList.remove('is-closed');
        item.querySelectorAll(':scope > [data-gp-mega-open]').forEach((b) => b.setAttribute('aria-expanded', String(open)));
        if (open) place(item);
    };
    const closeAll = (except) => items.forEach((i) => { if (i !== except && i.classList.contains('is-open')) setOpen(i, false); });
    const sync = () => {
        nav.classList.toggle('is-collapsed', collapsed());
        items.forEach(place);
    };

    items.forEach((item) => {
        item.addEventListener('mouseenter', () => { if (!collapsed()) place(item); });
        item.querySelectorAll(':scope > [data-gp-mega-open]').forEach((btn) => btn.addEventListener('click', (e) => {
            e.preventDefault();
            const open = !item.classList.contains('is-open');
            closeAll(item);
            setOpen(item, open);
            // Fermé au clic alors que le survol ou le focus le garderait ouvert : on le force fermé.
            if (!open) item.classList.add('is-closed');
        }));
        item.addEventListener('mouseleave', () => item.classList.remove('is-closed'));
    });
    nav.addEventListener('keydown', (e) => {
        if (e.key !== 'Escape') return;
        const item = e.target.closest('.gp-mega__item.has-panel');
        if (item) { setOpen(item, false); item.classList.add('is-closed'); item.querySelector(':scope > [data-gp-mega-open], :scope > .gp-mega__top')?.focus(); }
    });
    document.addEventListener('click', (e) => { if (!nav.contains(e.target)) closeAll(); });
    window.addEventListener('resize', sync, { passive: true });
    sync();
});

// ─── Recherche de nom de domaine (widget des offres de la plateforme) ───────
// Disponibilité et prix sans quitter la page ; l'achat se fait dans l'espace client.
document.querySelectorAll('[data-gp-domain-search]').forEach((form) => {
    const output = form.nextElementSibling;
    const input = form.querySelector('input[name="q"]');
    const button = form.querySelector('button');
    const label = button.textContent;
    const el = (tag, cls, text) => { const n = document.createElement(tag); if (cls) n.className = cls; if (text != null) n.textContent = text; return n; };
    form.addEventListener('submit', async (e) => {
        e.preventDefault();
        const q = input.value.trim();
        if (!q) return;
        button.disabled = true;
        button.textContent = form.dataset.loading;
        output.replaceChildren();
        try {
            const res = await fetch(form.dataset.gpDomainSearch + '?q=' + encodeURIComponent(q), { headers: { Accept: 'application/json' } });
            const data = await res.json().catch(() => ({}));
            if (!res.ok || !Array.isArray(data.results)) {
                output.append(el('p', 'gp-domain-search__error', data.error || data.message || form.dataset.error));
                return;
            }
            const list = el('ul', 'gp-domain-search__results');
            data.results.forEach((r) => {
                const li = el('li');
                li.append(el('span', 'gp-domain-search__name', r.domain));
                const side = el('span', 'gp-domain-search__side');
                if (r.available) {
                    side.append(el('span', 'gp-domain-search__price', form.dataset.perYear.replace(':price', r.price)));
                    const buy = el('a', 'gp-btn gp-btn-sm', form.dataset.buy);
                    buy.href = r.url;
                    side.append(buy);
                } else {
                    side.append(el('span', 'gp-domain-search__taken', form.dataset.taken));
                }
                li.append(side);
                list.append(li);
            });
            output.append(list);
        } catch {
            output.append(el('p', 'gp-domain-search__error', form.dataset.error));
        } finally {
            button.disabled = false;
            button.textContent = label;
        }
    });
});

// ─── Galerie : filtres par catégorie ─────────────────────────────────────
// Sans script, les boutons restent cachés et toutes les photos sont visibles.
document.querySelectorAll('[data-gp-filters]').forEach((bar) => {
    const grid = bar.nextElementSibling;
    if (!grid) return;
    const figures = [...grid.querySelectorAll('figure')];
    bar.hidden = false;
    bar.addEventListener('click', (e) => {
        const button = e.target.closest('button[data-filter]');
        if (!button) return;
        const filter = button.dataset.filter;
        bar.querySelectorAll('button').forEach((b) => b.setAttribute('aria-pressed', String(b === button)));
        figures.forEach((fig) => { fig.hidden = filter !== '' && fig.dataset.category !== filter; });
    });
});

// ─── Lecteur audio : commandes aux couleurs du site ──────────────────────
// Sans script, le lecteur natif du navigateur reste affiché.
const audioPlayers = [];
const clock = (seconds) => {
    if (!Number.isFinite(seconds) || seconds < 0) return '0:00';
    const s = Math.floor(seconds);
    const h = Math.floor(s / 3600);
    const m = Math.floor((s % 3600) / 60);
    const pad = (n) => String(n).padStart(2, '0');
    return h ? `${h}:${pad(m)}:${pad(s % 60)}` : `${m}:${pad(s % 60)}`;
};
document.querySelectorAll('[data-gp-audio]').forEach((root) => {
    const audio = root.querySelector('audio');
    const ui = root.querySelector('.gp-audio__ui');
    const play = ui?.querySelector('.gp-audio__play');
    if (!audio || !ui || !play) return;
    const seek = ui.querySelector('.gp-audio__seek');
    const time = ui.querySelector('.gp-audio__time');
    const live = root.classList.contains('gp-audio--live');
    const src = audio.getAttribute('src');
    audio.controls = false;
    audio.hidden = true;
    ui.hidden = false;
    audioPlayers.push(audio);

    const sync = () => {
        const playing = !audio.paused;
        root.classList.toggle('is-playing', playing);
        play.setAttribute('aria-label', playing ? play.dataset.pause : play.dataset.play);
    };
    const progress = () => {
        if (live || !seek) return;
        const d = audio.duration;
        const ratio = Number.isFinite(d) && d > 0 ? audio.currentTime / d : 0;
        if (document.activeElement !== seek) seek.value = String(Math.round(ratio * 1000));
        seek.style.setProperty('--gp-audio-progress', `${ratio * 100}%`);
        seek.setAttribute('aria-valuetext', clock(audio.currentTime));
        time.textContent = Number.isFinite(d) ? `${clock(audio.currentTime)} / ${clock(d)}` : clock(audio.currentTime);
    };
    play.addEventListener('click', () => {
        if (!audio.paused) { audio.pause(); return; }
        // Radio : reprendre au direct, pas là où l'écoute s'était arrêtée.
        if (live && audio.currentTime > 0) audio.src = src;
        audio.play().catch(() => root.classList.add('is-error'));
    });
    seek?.addEventListener('input', () => {
        const d = audio.duration;
        if (Number.isFinite(d) && d > 0) audio.currentTime = (Number(seek.value) / 1000) * d;
        progress();
    });
    audio.addEventListener('play', () => {
        root.classList.remove('is-error');
        audioPlayers.forEach((other) => { if (other !== audio) other.pause(); });
        sync();
    });
    ['pause', 'ended'].forEach((ev) => audio.addEventListener(ev, sync));
    ['timeupdate', 'loadedmetadata', 'durationchange'].forEach((ev) => audio.addEventListener(ev, progress));
    audio.addEventListener('error', () => { root.classList.add('is-error'); sync(); });
});

// ─── Menu latéral : Échap, focus, défilement bloqué ──────────────────────
// Sans script, la case à cocher ouvre et ferme déjà le panneau (site.css).
document.querySelectorAll('[data-gp-offcanvas]').forEach((root) => {
    const toggle = root.querySelector('.gp-offcanvas__toggle');
    const opener = root.querySelector('.gp-offcanvas__open');
    const panel = root.querySelector('.gp-offcanvas__panel');
    if (!toggle || !opener || !panel) return;
    const focusable = () => [...panel.querySelectorAll('a[href], [role="button"][tabindex="0"]')];
    const sync = () => {
        const open = toggle.checked;
        opener.setAttribute('aria-expanded', String(open));
        document.documentElement.classList.toggle('gp-offcanvas-lock', open);
        if (open) {
            (panel.querySelector('.gp-offcanvas__list a') ?? focusable()[0])?.focus({ preventScroll: true });
        } else if (panel.contains(document.activeElement)) {
            opener.focus({ preventScroll: true });
        }
    };
    const setOpen = (open) => { toggle.checked = open; sync(); };
    toggle.addEventListener('change', sync);
    root.querySelectorAll('label[role="button"]').forEach((label) => label.addEventListener('keydown', (e) => {
        if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); setOpen(!toggle.checked); }
    }));
    root.addEventListener('keydown', (e) => {
        if (!toggle.checked) return;
        if (e.key === 'Escape') { setOpen(false); return; }
        if (e.key !== 'Tab') return;
        const items = focusable();
        if (!items.length) return;
        const first = items[0];
        const last = items[items.length - 1];
        if (e.shiftKey && document.activeElement === first) { e.preventDefault(); last.focus(); }
        else if (!e.shiftKey && document.activeElement === last) { e.preventDefault(); first.focus(); }
    });
    // Un lien vers une ancre de la page ferme le panneau.
    panel.querySelectorAll('a[href^="#"]').forEach((a) => a.addEventListener('click', () => setOpen(false)));
});

// ─── Animations Lottie : lecteur léger chargé seulement s'il y en a ───────
const lotties = [...document.querySelectorAll('[data-gp-lottie]')];
if (lotties.length) {
    import('lottie-web/build/player/lottie_light').then(({ default: lottie }) => {
        lotties.forEach(async (el) => {
            let data;
            try {
                data = await (await fetch(el.dataset.src)).json();
            } catch {
                return;
            }
            if (!data || !Array.isArray(data.layers)) return;
            if (data.w && data.h) el.style.aspectRatio = `${data.w} / ${data.h}`;
            const loop = el.dataset.loop === '1';
            const anim = lottie.loadAnimation({ container: el, renderer: 'svg', loop, autoplay: false, animationData: data });
            anim.setSpeed(Number(el.dataset.speed) || 1);
            // Mouvements réduits : la première image, immobile.
            if (reduceMotion) { anim.goToAndStop(0, true); return; }
            const target = el.closest('a') ?? el;
            const trigger = el.dataset.trigger;
            if (trigger === 'load') {
                anim.play();
            } else if (trigger === 'hover') {
                target.addEventListener('mouseenter', () => { anim.setDirection(1); anim.play(); });
                target.addEventListener('mouseleave', () => { if (loop) anim.pause(); else { anim.setDirection(-1); anim.play(); } });
            } else if (trigger === 'click') {
                el.classList.add('gp-lottie--click');
                target.addEventListener('click', () => anim.goToAndPlay(0, true));
            } else if ('IntersectionObserver' in window) {
                new IntersectionObserver((entries) => entries.forEach((entry) => {
                    if (entry.isIntersecting) anim.play(); else anim.pause();
                }), { threshold: 0.25 }).observe(el);
            } else {
                anim.play();
            }
        });
    }).catch(() => {});
}

// ─── Accordéon (FAQ) : recherche dans les questions et les réponses ────────
// Sans script, le champ reste caché et toutes les questions sont visibles.
// Comparaison sans accents ni majuscules (« evenement » trouve « Événement »).
const fold = (s) => s.normalize('NFD').replace(/\p{M}/gu, '').toLowerCase();
document.querySelectorAll('[data-gp-acc-search]').forEach((box) => {
    const scope = box.parentElement;
    const input = box.querySelector('input');
    const items = [...(scope.querySelector('.gp-acc')?.querySelectorAll(':scope > details') ?? [])];
    const none = scope.querySelector('.gp-acc__none');
    if (!input || !items.length) return;
    const texts = items.map((item) => fold(item.textContent ?? ''));
    box.hidden = false;
    input.addEventListener('input', () => {
        const words = fold(input.value).split(/\s+/).filter(Boolean);
        let shown = 0;
        items.forEach((item, i) => {
            const match = words.every((w) => texts[i].includes(w));
            item.hidden = !match;
            if (match) shown++;
        });
        if (none) none.hidden = shown > 0;
    });
});

// ─── Parallaxe à couches (ParallaxLayersWidget) ────────────────────────────
// Chaque image se décale selon sa profondeur (--d) : au défilement (--gp-ly, de -1 à 1)
// et/ou avec la souris (--gp-mx, --gp-my). Mouvement réduit : rien ne bouge.
const layerScenes = reduceMotion ? [] : [...document.querySelectorAll('[data-gp-layers]')];
if (layerScenes.length) {
    const onScroll = layerScenes.filter((el) => el.dataset.gpLayers !== 'mouse');
    let ticking = false;
    const update = () => {
        ticking = false;
        const vh = window.innerHeight;
        for (const el of onScroll) {
            const r = el.getBoundingClientRect();
            if (r.bottom < -100 || r.top > vh + 100) continue;
            const p = (vh / 2 - (r.top + r.height / 2)) / ((vh + r.height) / 2);
            el.style.setProperty('--gp-ly', Math.max(-1, Math.min(1, p)).toFixed(3));
        }
    };
    if (onScroll.length) {
        const schedule = () => {
            if (!ticking) {
                ticking = true;
                requestAnimationFrame(update);
            }
        };
        window.addEventListener('scroll', schedule, { passive: true });
        window.addEventListener('resize', schedule);
        update();
    }
    layerScenes.filter((el) => el.dataset.gpLayers !== 'scroll').forEach((el) => {
        el.addEventListener('pointermove', (e) => {
            if (e.pointerType === 'touch') return;
            const r = el.getBoundingClientRect();
            el.style.setProperty('--gp-mx', (((e.clientX - r.left) / r.width) * 2 - 1).toFixed(3));
            el.style.setProperty('--gp-my', (((e.clientY - r.top) / r.height) * 2 - 1).toFixed(3));
        });
        el.addEventListener('pointerleave', () => {
            el.style.setProperty('--gp-mx', '0');
            el.style.setProperty('--gp-my', '0');
        });
    });
}

// ─── Particules animées en fond de conteneur (réglage « particles ») ───────
// Moteur chargé seulement si la page en contient (resources/js/particles.js).
const particleCanvases = [...document.querySelectorAll('canvas[data-gp-particles]')];
if (particleCanvases.length) {
    import('./particles').then(({ startParticles }) => {
        particleCanvases.forEach((canvas) => startParticles(canvas, {
            kind: canvas.dataset.gpParticles,
            count: Number(canvas.dataset.count) || 60,
            speed: Number(canvas.dataset.speed) || 3,
        }));
    }).catch(() => {});
}

// ─── Boutique en ligne ─────────────────────────────────────────────────────
// Ajout au panier sans recharger (le formulaire marche aussi sans script), compteur du widget
// Panier, galerie de la fiche produit, frais et total de la page de commande.
function gpShopToast(message, cartUrl, error, linkText) {
    document.querySelector('.gp-shop-toast')?.remove();
    const toast = document.createElement('div');
    toast.className = 'gp-shop-toast' + (error ? ' is-error' : '');
    toast.setAttribute('role', 'status');
    toast.textContent = message;
    if (cartUrl && !error) {
        const link = document.createElement('a');
        link.href = cartUrl;
        link.textContent = linkText || '→';
        toast.append(link);
    }
    document.body.append(toast);
    setTimeout(() => toast.remove(), 4000);
}
document.addEventListener('submit', async (event) => {
    const form = event.target.closest?.('form[data-gp-cart-form]');
    if (!form || !window.fetch) return;
    event.preventDefault();
    const button = form.querySelector('[type="submit"]');
    button?.setAttribute('disabled', '');
    try {
        // « form.action » désigne ici le champ caché du même nom : l'adresse se lit dans l'attribut.
        const response = await fetch(form.getAttribute('action'), { method: 'POST', body: new FormData(form), headers: { Accept: 'application/json' }, credentials: 'same-origin' });
        const data = await response.json();
        document.querySelectorAll('[data-gp-cart-count]').forEach((el) => {
            el.textContent = String(data.count ?? 0);
            el.dataset.count = String(data.count ?? 0);
        });
        if (data.message) gpShopToast(data.message, data.cart, data.error, data.link);
    } catch {
        form.submit();
    } finally {
        button?.removeAttribute('disabled');
    }
});
// Favoris et comparaison : même principe que le panier ; tous les boutons du produit suivent.
document.addEventListener('submit', async (event) => {
    const form = event.target.closest?.('form[data-gp-list-form]');
    if (!form || !window.fetch) return;
    event.preventDefault();
    const button = form.querySelector('[type="submit"]');
    if (button.getAttribute('aria-busy') === 'true') return;
    button.setAttribute('aria-busy', 'true');
    try {
        const response = await fetch(form.getAttribute('action'), { method: 'POST', body: new FormData(form), headers: { Accept: 'application/json' }, credentials: 'same-origin' });
        const data = await response.json();
        if (!data.list) throw new Error('refus');
        document.querySelectorAll(`[data-gp-list-button="${data.list}:${data.product}"]`).forEach((el) => {
            const label = data.active ? el.dataset.remove : el.dataset.add;
            el.setAttribute('aria-pressed', String(data.active));
            el.setAttribute('aria-label', label);
            el.title = label;
        });
        document.querySelectorAll(`[data-gp-list-count="${data.list}"]`).forEach((el) => {
            el.textContent = String(data.count);
            el.dataset.count = String(data.count);
        });
        if (data.message) gpShopToast(data.message, data.url, data.error, data.link);
    } catch {
        form.submit();
    } finally {
        button.removeAttribute('aria-busy');
    }
});
document.querySelectorAll('[data-gp-gallery]').forEach((gallery) => {
    const main = gallery.querySelector('[data-gp-gallery-main]');
    gallery.querySelectorAll('[data-gp-gallery-thumb]').forEach((thumb) => thumb.addEventListener('click', () => {
        if (main) main.src = thumb.dataset.gpGalleryThumb;
        gallery.querySelectorAll('[data-gp-gallery-thumb]').forEach((t) => t.removeAttribute('aria-current'));
        thumb.setAttribute('aria-current', 'true');
    }));
});
document.querySelectorAll('form[data-gp-checkout]').forEach((form) => {
    const fee = form.querySelector('[data-gp-fee]');
    const total = form.querySelector('[data-gp-total]');
    const address = form.querySelector('[data-gp-address]');
    const format = (value) => {
        const decimals = Number(total?.dataset.decimals ?? 2);
        try {
            return new Intl.NumberFormat(document.documentElement.lang || 'fr', { style: 'currency', currency: total.dataset.currency, minimumFractionDigits: decimals, maximumFractionDigits: decimals }).format(value);
        } catch {
            return value.toFixed(decimals) + ' ' + total.dataset.currency;
        }
    };
    const update = () => {
        const choice = form.querySelector('input[name="delivery_choice"]:checked');
        if (!choice) return;
        if (address) address.hidden = choice.dataset.delivery === 'pickup';
        const value = Number(choice.dataset.fee || 0);
        if (fee) fee.textContent = value > 0 ? format(value) : fee.dataset.free;
        if (total) total.textContent = format(Number(total.dataset.subtotal) + value);
    };
    form.addEventListener('change', update);
    update();
});
// Commande : paiement à valider sur le téléphone. L'état est redemandé jusqu'à la réponse de l'opérateur.
document.querySelectorAll('[data-gp-payment-wait]').forEach((box) => {
    const until = Date.now() + 10 * 60 * 1000;
    const check = async () => {
        try {
            const response = await fetch(box.dataset.gpPaymentWait, { headers: { Accept: 'application/json' } });
            if (response.ok) {
                const state = await response.json();
                if (!state.pending || state.step !== box.dataset.step) {
                    window.location.reload();
                    return;
                }
            }
        } catch {
            // Réseau coupé : nouvel essai au prochain tour.
        }
        if (Date.now() < until) setTimeout(check, 6000);
    };
    setTimeout(check, 6000);
});

// Consentement aux cookies (App\Site\Consent) : les codes de suivi ne sont chargés qu'après « Accepter ».
// Choix gardé 6 mois (cookie « gp_consent ») ; un lien « #cookies » rouvre la bannière.
(() => {
    const banner = document.querySelector('[data-gp-consent]');
    const scripts = document.getElementById('gp-consent-scripts');
    if (!banner || !scripts) return;
    const choice = (document.cookie.match(/(?:^|;\s*)gp_consent=(yes|no)/) || [])[1];
    let loaded = false;
    const load = () => {
        if (loaded) return;
        loaded = true;
        // Un script inséré depuis un <template> ne s'exécute pas : on le recrée.
        scripts.content.childNodes.forEach((node) => {
            if (node.nodeName === 'SCRIPT') {
                const s = document.createElement('script');
                [...node.attributes].forEach((a) => s.setAttribute(a.name, a.value));
                s.textContent = node.textContent;
                document.head.appendChild(s);
            } else {
                document.body.appendChild(node.cloneNode(true));
            }
        });
    };
    const remember = (value) => {
        document.cookie = `gp_consent=${value}; max-age=${60 * 60 * 24 * 182}; path=/; SameSite=Lax${location.protocol === 'https:' ? '; Secure' : ''}`;
    };
    if (choice === 'yes') load();
    else if (!choice) banner.hidden = false;
    banner.addEventListener('click', (e) => {
        const button = e.target.closest('[data-gp-consent-choice]');
        if (!button) return;
        const value = button.dataset.gpConsentChoice;
        remember(value);
        banner.hidden = true;
        if (value === 'yes') load();
        // Refus après une acceptation : les scripts déjà chargés partent au prochain affichage.
        else if (loaded) location.reload();
    });
    document.addEventListener('click', (e) => {
        if (e.target.closest('a[href$="#cookies"]')) {
            e.preventDefault();
            banner.hidden = false;
        }
    });
})();
