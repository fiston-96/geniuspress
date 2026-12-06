// Mesures faites dans la page par audit.mjs (une fonction anonyme, évaluée telle quelle).
async () => {
    const vw = document.documentElement.clientWidth;
    const vh = innerHeight;
    const device = vw < 768 ? 'mobile' : vw <= 1024 ? 'tablet' : 'desktop';
    const issues = [];
    const main = document.querySelector('main');

    const visible = (el) => el.checkVisibility ? el.checkVisibility({ opacityProperty: true, visibilityProperty: true }) : el.offsetParent !== null;
    const widgetType = (el) => {
        const w = el.closest('.gp-widget');
        if (!w) {
            return null;
        }
        const c = [...w.classList].find((k) => k.startsWith('gp-') && !/^gp-(el|widget|anim.*|hv.*|hide-.*|sticky.*|sc.*|parallax)$/.test(k));
        return c ? c.slice(3) : null;
    };
    const where = (el) => {
        const region = el.closest('.gp-site-header, .gp-theme-header') ? 'header' : el.closest('.gp-site-footer, .gp-theme-footer') ? 'footer' : 'main';
        const top = main && el.closest('main > *');
        return {
            region,
            widget: widgetType(el),
            section: top ? [...main.children].indexOf(top) : -1,
            el: el.tagName.toLowerCase() + (typeof el.className === 'string' && el.className ? '.' + el.className.trim().split(/\s+/).slice(0, 3).join('.') : ''),
            text: (el.textContent || '').replace(/\s+/g, ' ').trim().slice(0, 50),
        };
    };
    const add = (cat, el, detail) => issues.push({ cat, ...where(el), detail });

    // Un ancêtre qui coupe ou fait défiler horizontalement (carrousel, défilant, tableau) : pas un débordement de page.
    const clippedX = (el) => {
        for (let a = el.parentElement; a && a !== document.body; a = a.parentElement) {
            const ox = getComputedStyle(a).overflowX;
            if (ox !== 'visible') {
                const r = a.getBoundingClientRect();
                if (r.right <= vw + 1 && r.left >= -1) {
                    return true;
                }
            }
        }
        return false;
    };

    const all = [...document.body.querySelectorAll('*')].filter((el) => !['SCRIPT', 'STYLE', 'NOSCRIPT', 'BR', 'svg', 'path', 'TEMPLATE'].includes(el.tagName) && !el.closest('svg, .gp-popup, [hidden]'));

    // 1. Débordements horizontaux : on garde l'élément le plus haut qui dépasse (la cause).
    const over = new Set();
    for (const el of all) {
        const r = el.getBoundingClientRect();
        if (r.width === 0 || r.height === 0 || !visible(el)) {
            continue;
        }
        // Champ piège anti-robots : placé hors de l'écran exprès.
        if ((r.right > vw + 1 || r.left < -1) && !clippedX(el) && getComputedStyle(el).position !== 'fixed' && !el.closest('.gp-form__hp')) {
            over.add(el);
        }
    }
    for (const el of over) {
        if (!over.has(el.parentElement)) {
            const r = el.getBoundingClientRect();
            add('debordement', el, `déborde de ${Math.round(Math.max(r.right - vw, -r.left))} px (largeur ${Math.round(r.width)})`);
        }
    }

    // Éléments qui portent du texte (au moins un nœud texte non vide).
    const texts = all.filter((el) => [...el.childNodes].some((n) => n.nodeType === 3 && n.textContent.trim()) && visible(el));
    const canvas = document.createElement('canvas').getContext('2d');
    for (const el of texts) {
        const cs = getComputedStyle(el);
        const fs = parseFloat(cs.fontSize);
        const r = el.getBoundingClientRect();
        if (r.width === 0) {
            continue;
        }
        // 2. Textes trop grands pour l'écran.
        const max = device === 'mobile' ? 40 : device === 'tablet' ? 56 : 80;
        // Un texte de quatre caractères au plus (« 404 », « 1 », prix) tient toujours sur l'écran ; un texte
        // décoratif coupé exprès par son cadre (nom géant d'un pied de page) ne compte que s'il sort de l'écran.
        const decor = el.closest('.gp-con') && getComputedStyle(el.closest('.gp-con')).overflow === 'hidden' && r.right <= vw + 1 && r.left >= -1;
        if (fs > max && (el.textContent || '').trim().length > 4 && !decor) {
            add('texte-trop-grand', el, `${Math.round(fs)} px (max ${max})`);
        }
        // Mot plus large que sa colonne : il déborde ou se coupe au milieu.
        canvas.font = `${cs.fontStyle} ${cs.fontWeight} ${cs.fontSize} ${cs.fontFamily}`;
        const spacing = parseFloat(cs.letterSpacing) || 0;
        // Le navigateur coupe un mot après son trait d'union (« Cross-training ») : chaque partie compte seule.
        const words = (el.textContent || '').split(/\s+|(?<=-)/).filter(Boolean);
        let widest = 0;
        let word = '';
        for (const w of words) {
            const t = cs.textTransform === 'uppercase' ? w.toUpperCase() : w;
            const width = canvas.measureText(t).width + spacing * t.length;
            if (width > widest) {
                widest = width;
                word = w;
            }
        }
        const room = el.clientWidth - parseFloat(cs.paddingLeft) - parseFloat(cs.paddingRight);
        if (cs.display !== 'inline' && room > 0 && widest > room + 2 && cs.whiteSpace !== 'nowrap') {
            add('mot-trop-long', el, `« ${word.slice(0, 30)} » ${Math.round(widest)} px pour ${Math.round(room)} px`);
        }
        // 4. Colonnes trop étroites (grille restée en ligne) : un paragraphe de vrai texte dans moins de ~150 px.
        const len = (el.textContent || '').trim().length;
        const narrow = device === 'mobile' ? 150 : device === 'tablet' ? 170 : 150;
        // Le texte réservé aux lecteurs d'écran (.gp-sr-only, 1 px de large) n'est pas une colonne.
        if (len > 40 && r.width < narrow && el.closest('main') && !el.closest('a, button, li, .gp-sr-only')) {
            add('colonne-etroite', el, `${Math.round(r.width)} px de large pour ${len} caractères`);
        }
    }

    // 3. Menus : en-tête sur plusieurs lignes, libellés coupés, menu qui ne se replie pas.
    const header = document.querySelector('.gp-site-header, .gp-theme-header');
    let headerHeight = 0;
    if (header) {
        headerHeight = Math.round(header.getBoundingClientRect().height);
        for (const list of header.querySelectorAll('ul')) {
            const items = [...list.children].filter(visible);
            if (items.length < 2) {
                continue;
            }
            const style = getComputedStyle(list);
            const tops = new Set(items.map((li) => Math.round(li.getBoundingClientRect().top / 4)));
            const horizontal = style.display.includes('flex') && !style.flexDirection.startsWith('column');
            if (horizontal && tops.size > 1) {
                add('menu-sur-plusieurs-lignes', list, `${tops.size} rangées`);
            }
        }
        for (const a of header.querySelectorAll('a, button')) {
            if (!visible(a)) {
                continue;
            }
            const cs = getComputedStyle(a);
            const lh = parseFloat(cs.lineHeight) || parseFloat(cs.fontSize) * 1.3;
            const h = a.getBoundingClientRect().height - parseFloat(cs.paddingTop) - parseFloat(cs.paddingBottom);
            // Un lien dans une phrase passe à la ligne avec elle : seuls les boutons et liens de menu comptent.
            if (a.textContent.trim() && h > lh * 1.7 && cs.display !== 'inline') {
                add('libelle-coupe', a, `${Math.round(h)} px de haut`);
            }
        }
        // Menu replié derrière son bouton : ouvert, il doit prendre la largeur de l'écran sans en sortir.
        for (const toggle of header.querySelectorAll('.gp-nav-toggle, .gp-menu__toggle')) {
            const burger = toggle.nextElementSibling;
            const panel = toggle.parentElement.querySelector('.gp-site-nav, .gp-menu__panel');
            if (!burger || !panel || !visible(burger)) {
                if (device === 'mobile' && panel && visible(panel) && panel.querySelectorAll('li').length > 3) {
                    add('menu-non-replie', panel, 'menu affiché en entier sur mobile');
                }
                continue;
            }
            toggle.checked = true;
            const r = panel.getBoundingClientRect();
            if (r.width < vw * 0.6) {
                add('menu-ouvert-etroit', panel, `${Math.round(r.width)} px de large sur ${vw}`);
            }
            if (r.right > vw + 1 || r.left < -1) {
                add('menu-ouvert-deborde', panel, `${Math.round(r.left)} → ${Math.round(r.right)}`);
            }
            toggle.checked = false;
        }
        if (device === 'mobile' && headerHeight > 110) {
            add('en-tete-trop-haut', header, `${headerHeight} px sur mobile`);
        } else if (device !== 'mobile' && headerHeight > 130) {
            add('en-tete-trop-haut', header, `${headerHeight} px`);
        }
    }

    // 5. Hauteurs fixes : contenu coupé (overflow caché) ou qui dépasse de sa boîte.
    for (const el of all) {
        if (!visible(el) || el.closest('.gp-site-header, .gp-ticker, .gp-slides, .gp-slider, .gp-carousel, .gp-tcar, .gp-iacc, .gp-flip, .gp-unfold, .gp-accordion, .gp-tabs, .gp-ah, .gp-menu, .gp-mega')) {
            continue;
        }
        if (!(el.classList.contains('gp-con') || el.classList.contains('gp-widget') || el.classList.contains('gp-con-inner'))) {
            continue;
        }
        const cs = getComputedStyle(el);
        // Texte réservé aux lecteurs d'écran (données d'un graphique) : invisible, il ne dépasse de rien.
        let extra = el.scrollHeight - el.clientHeight;
        if (extra > 6 && el.querySelector('.gp-sr-only')) {
            const box = el.getBoundingClientRect();
            let bottom = box.top;
            for (const c of el.querySelectorAll('*')) {
                if (!c.closest('.gp-sr-only') && visible(c)) {
                    bottom = Math.max(bottom, c.getBoundingClientRect().bottom);
                }
            }
            extra = Math.round(bottom - box.bottom);
        }
        if (extra > 6 && el.clientHeight > 0) {
            if (cs.overflowY === 'hidden' || cs.overflowY === 'clip') {
                // Un cadre qui coupe une image ne compte pas : seulement un texte coupé.
                if (el.querySelector('p, h1, h2, h3, h4, li') && !el.querySelector('img, video, iframe')) {
                    add('contenu-coupe', el, `${extra} px cachés`);
                }
            } else if (cs.overflowY === 'visible' && cs.height !== 'auto' && el.style.height === '' && parseFloat(cs.minHeight || 0) === 0) {
                add('contenu-depasse', el, `${extra} px hors de la boîte`);
            }
        }
    }

    return { vw, height: Math.ceil(document.documentElement.scrollHeight), header: headerHeight, issues };
}
