// Aperçu et CSS des widgets avancés, lot 3 (widgets/pro3.js).
// Le CSS est le miroir exact des méthodes render() de app/Builder/Widgets/*Widget.php.
import { useEffect, useId, useRef } from 'react';
import { t } from '../i18n';
import { EMBED_PROVIDERS, resolveEmbed } from '../embeds';
import { fileExtension } from '../MediaPicker';
import decor from '../../../builder/decor.json';

const JUSTIFY = { left: 'flex-start', center: 'center', right: 'flex-end' };
const set = (v) => v !== undefined && v !== null && v !== '';
const px = (v) => (set(v) ? `${v}px` : null);
const Ph = ({ children }) => <div className="gpe-empty" style={{ margin: 0 }}>{children}</div>;

/** Columns responsive des grilles (DocumentsWidget, DonationWidget) : 1 colonne sur mobile par défaut. */
function gridColumns(o, h, selector, desktop) {
    h.rule(selector, { 'grid-template-columns': `repeat(${desktop}, minmax(0, 1fr))` });
    for (const device of ['tablet', 'mobile']) {
        const cols = o[`columns_${device}`] ?? (device === 'mobile' ? 1 : null);
        if (cols) h[device](selector, { 'grid-template-columns': `repeat(${cols}, minmax(0, 1fr))` });
    }
}

/** DocumentsWidget::FAMILIES */
const FAMILIES = {
    pdf: 'pdf', doc: 'word', docx: 'word', odt: 'word', xls: 'sheet', xlsx: 'sheet', ods: 'sheet', csv: 'sheet',
    ppt: 'slides', pptx: 'slides', odp: 'slides', zip: 'archive', mp3: 'audio', m4a: 'audio', mp4: 'video',
};

/** DonationWidget::ICONS */
const DONATE_ICONS = {
    mobile: '<rect x="6" y="2" width="12" height="20" rx="2.5"/><path d="M11 18h2"/>',
    bank: '<path d="M3 21h18M5 21V10m4 11V10m6 11V10m4 11V10M2 10l10-6 10 6z"/>',
    card: '<rect x="2" y="5" width="20" height="14" rx="2"/><path d="M2 10h20M6 15h4"/>',
    other: '<path d="M19 14c1.5-1.5 3-3.2 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.8 0-3 .5-4.5 2-1.5-1.5-2.7-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4 3 5.5l7 7z"/>',
};

/** Decor::svg */
function decorSvg(name, gradientId) {
    const shape = decor[name];
    if (!shape || name === '_doc') return '';
    let defs = '';
    let fill = 'currentColor';
    if (gradientId) {
        defs = `<defs><linearGradient id="${gradientId}" x1="0" y1="0" x2="1" y2="1"><stop offset="0" style="stop-color:var(--gp-deco-from)"/><stop offset="1" style="stop-color:var(--gp-deco-to)"/></linearGradient></defs>`;
        fill = `url(#${gradientId})`;
    }
    return `<svg viewBox="${shape.box}" preserveAspectRatio="xMidYMid meet" aria-hidden="true" focusable="false">${defs}${shape.svg.replaceAll('FILL', fill)}</svg>`;
}

function Shape({ o }) {
    const id = `g-${useId().replace(/:/g, '')}`;
    const gradient = set(o.color) && set(o.color_2);
    return <div className="gp-deco" dangerouslySetInnerHTML={{ __html: decorSvg(o.shape ?? 'blob-1', gradient ? id : null) }} />;
}

/** Lecture de l'animation dans le canevas (lecteur léger chargé à la demande, comme sur le site). */
function Lottie({ o }) {
    const box = useRef(null);
    const speed = (o.speed ?? 100) / 100;
    const loop = o.loop ?? true;
    useEffect(() => {
        let anim = null;
        let cancelled = false;
        const el = box.current;
        if (!el || !o.url) return undefined;
        import('lottie-web/build/player/lottie_light').then(({ default: lottie }) => fetch(o.url).then((r) => r.json()).then((data) => {
            if (cancelled || !data?.layers) return;
            if (data.w && data.h) el.style.aspectRatio = `${data.w} / ${data.h}`;
            anim = lottie.loadAnimation({ container: el, renderer: 'svg', loop, autoplay: true, animationData: data });
            anim.setSpeed(speed);
        })).catch(() => {});
        return () => { cancelled = true; anim?.destroy(); };
    }, [o.url, loop, speed]);
    return <div className="gp-lottie" ref={box} />;
}

function Audio({ o }) {
    const live = !!o.live;
    const cover = o.cover;
    const title = String(o.title ?? '').trim();
    return (
        <div className={`gp-audio${live ? ' gp-audio--live' : ''}${cover ? ' gp-audio--cover' : ''}`}>
            {cover && <img className="gp-audio__cover" src={cover} alt="" draggable={false} />}
            <div className="gp-audio__body">
                {(title !== '' || o.subtitle || live) && (
                    <div className="gp-audio__head">
                        {live && <span className="gp-audio__live">{t('En direct')}</span>}
                        {title !== '' && <p className="gp-audio__title">{title}</p>}
                        {o.subtitle && <p className="gp-audio__subtitle">{o.subtitle}</p>}
                    </div>
                )}
                {/* Sur le site, le lecteur natif est remplacé par ces commandes (site.js). */}
                <div className="gp-audio__ui">
                    <button type="button" className="gp-audio__play" tabIndex={-1}>
                        <svg className="gp-audio__icon-play" viewBox="0 0 24 24" aria-hidden="true"><path d="M8 5.5v13l10.5-6.5z" fill="currentColor" /></svg>
                    </button>
                    {!live && <input className="gp-audio__seek" type="range" min="0" max="1000" defaultValue="0" tabIndex={-1} readOnly />}
                    <span className="gp-audio__time">{live ? t('En direct') : '0:00'}</span>
                </div>
                {o.download && !live && <a className="gp-audio__download">{t('Télécharger')}</a>}
            </div>
        </div>
    );
}

export const PRO3_IMPL = {
    audio: {
        preview: (o) => (o.url ? <Audio o={o} /> : <Ph>{t('Choisissez un son ou collez l’adresse d’une radio en direct')}</Ph>),
        css: (o, h) => {
            if (!o.url) return;
            h.rule(`${h.sel} .gp-audio`, { '--gp-audio-accent': o.accent, background: o.bg_color, color: o.text_color, 'border-radius': px(o.radius) });
        },
    },
    embed: {
        preview: (o) => {
            const embed = resolveEmbed(o.url);
            if (!embed) {
                return (
                    <Ph>
                        {o.url ? t('Cette adresse n’est pas reconnue.') : t('Collez l’adresse d’un contenu à intégrer.')}
                        <br /><small>{t('Services acceptés : :list', { list: EMBED_PROVIDERS.join(', ') })}</small>
                    </Ph>
                );
            }
            // L'iframe ne reçoit pas les clics dans le canevas : l'élément reste sélectionnable.
            return (
                <div className={`gp-embed gp-embed--${embed.provider}`}>
                    <iframe src={embed.src} title={o.title || t('Contenu intégré')} loading="lazy" style={{ pointerEvents: 'none' }} />
                </div>
            );
        },
        css: (o, h) => {
            const embed = resolveEmbed(o.url);
            if (!embed) return;
            const fixed = set(o.height) || embed.ratio === null;
            h.rule(`${h.sel} .gp-embed`, { 'max-width': embed.max ? `${embed.max}px` : null, 'border-radius': px(o.radius) });
            h.rule(`${h.sel} .gp-embed iframe`, fixed ? { height: `${o.height ?? embed.height}px` } : { 'aspect-ratio': embed.ratio.replace(':', ' / ') });
            for (const device of ['tablet', 'mobile']) {
                const v = o[`height_${device}`];
                if (set(v)) h[device](`${h.sel} .gp-embed iframe`, { height: `${v}px`, 'aspect-ratio': 'auto' });
            }
        },
    },
    documents: {
        preview: (o) => {
            const items = (o.items ?? []).map((item) => {
                const ext = item.url ? fileExtension(item.url).toLowerCase() : 'pdf';
                const name = item.url ? decodeURIComponent(String(item.url).split('?')[0].split('/').pop() ?? '').replace(/\.[a-z0-9]{1,5}$/i, '') : '';
                return { ...item, ext, title: String(item.title ?? '').trim() || name, meta: [ext.toUpperCase(), item.date].filter(Boolean) };
            });
            if (!items.length) return <Ph>{t('Ajoutez des documents dans le panneau')}</Ph>;
            const button = String(o.button_text ?? '').trim() || t('Télécharger');
            return (
                <ul className={`gp-docs gp-docs--${o.layout === 'grid' ? 'grid' : 'list'}`}>
                    {items.map((doc, i) => (
                        <li key={i}>
                            <a className="gp-docs__item" draggable={false}>
                                <span className={`gp-docs__badge gp-docs__badge--${FAMILIES[doc.ext] ?? 'file'}`}>{(doc.ext || '?').toUpperCase()}</span>
                                <span className="gp-docs__body">
                                    <span className="gp-docs__title">{doc.title}</span>
                                    {doc.description && <span className="gp-docs__text">{doc.description}</span>}
                                    {doc.meta.length > 0 && <span className="gp-docs__meta">{doc.meta.join(' · ')}</span>}
                                </span>
                                <span className="gp-docs__btn">
                                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 4v11m0 0-4.5-4.5M12 15l4.5-4.5M5 19h14" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round" /></svg>
                                    {button}
                                </span>
                            </a>
                        </li>
                    ))}
                </ul>
            );
        },
        css: (o, h) => {
            if (!(o.items ?? []).length) return;
            if (o.layout === 'grid') gridColumns(o, h, `${h.sel} .gp-docs`, o.columns ?? 3);
            h.rule(`${h.sel} .gp-docs`, { '--gp-docs-accent': o.accent });
            h.rule(`${h.sel} .gp-docs__title`, { color: o.title_color });
            h.rule(`${h.sel} .gp-docs__item`, { background: o.card_bg, 'border-radius': px(o.radius) });
        },
    },
    donation: {
        preview: (o) => {
            const items = (o.items ?? []).filter((i) => i.label || i.number || i.url);
            if (!items.length) return <Ph>{t('Ajoutez des moyens de paiement dans le panneau')}</Ph>;
            const copy = String(o.copy_label ?? '').trim() || t('Copier');
            return (
                <div className="gp-donate">
                    {items.map((item, i) => {
                        const kind = DONATE_ICONS[item.kind] ? item.kind : 'mobile';
                        return (
                            <div key={i} className={`gp-donate__card gp-donate__card--${kind}`}>
                                <span className="gp-donate__icon" dangerouslySetInnerHTML={{ __html: `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">${DONATE_ICONS[kind]}</svg>` }} />
                                {item.label && <p className="gp-donate__label">{item.label}</p>}
                                {item.number && <p className="gp-donate__number"><span>{item.number}</span><button type="button" className="gp-donate__copy" tabIndex={-1}>{copy}</button></p>}
                                {item.holder && <p className="gp-donate__holder">{t('Au nom de :name', { name: item.holder })}</p>}
                                {item.note && <p className="gp-donate__note">{item.note}</p>}
                                {item.url && <a className="gp-btn gp-btn-sm gp-donate__link" draggable={false}>{String(item.button_text ?? '').trim() || t('Payer en ligne')}</a>}
                            </div>
                        );
                    })}
                </div>
            );
        },
        css: (o, h) => {
            const count = (o.items ?? []).filter((i) => i.label || i.number || i.url).length;
            if (!count) return;
            gridColumns(o, h, `${h.sel} .gp-donate`, o.columns ?? Math.min(3, count));
            h.rule(`${h.sel} .gp-donate`, { '--gp-donate-accent': o.accent });
            h.rule(`${h.sel} .gp-donate__card`, { background: o.card_bg, 'border-radius': px(o.radius) });
        },
    },
    lottie: {
        preview: (o) => (o.url ? <div className="gp-lottie-wrap"><Lottie o={o} /></div> : <Ph>{t('Choisissez une animation Lottie (.json)')}</Ph>),
        css: (o, h) => {
            if (!o.url) return;
            h.responsive('align', (v) => ({ 'justify-content': JUSTIFY[v] }), ' .gp-lottie-wrap');
            h.responsive('max_width', (v) => ({ 'max-width': `${v}px` }), ' .gp-lottie');
        },
    },
    decor: {
        preview: (o) => <Shape o={o} />,
        css: (o, h) => {
            const gradient = set(o.color) && set(o.color_2);
            h.responsive('align', (v) => ({ 'justify-content': JUSTIFY[v] }), ' .gp-deco');
            h.responsive('size', (v) => ({ width: `${v}px` }), ' .gp-deco svg');
            const transform = `${o.rotate ? `rotate(${o.rotate}deg) ` : ''}${o.flip ? 'scaleX(-1)' : ''}`.trim();
            h.rule(`${h.sel} .gp-deco svg`, {
                color: gradient ? null : o.color,
                opacity: set(o.opacity) ? String(o.opacity / 100) : null,
                transform: transform !== '' ? transform : null,
            });
            if (gradient) h.rule(`${h.sel} .gp-deco`, { '--gp-deco-from': o.color, '--gp-deco-to': o.color_2 });
        },
    },
    offcanvas: {
        preview: (o) => {
            // Le panneau s'ouvre sur le site ; le canevas montre le bouton.
            const label = String(o.label ?? '').trim();
            return (
                <div className={`gp-offcanvas gp-offcanvas--${o.side ?? 'right'}`}>
                    <span className="gp-offcanvas__open">
                        <span className="gp-offcanvas__burger"><span /></span>{label !== '' && <span>{label}</span>}
                    </span>
                </div>
            );
        },
        css: (o, h) => {
            h.responsive('align', (v) => ({ 'justify-content': JUSTIFY[v] }), ' .gp-offcanvas');
            h.rule(`${h.sel} .gp-offcanvas__open`, { color: o.color });
            h.rule(`${h.sel} .gp-offcanvas__panel`, { width: set(o.width) ? `min(${o.width}px, 92vw)` : null, background: o.panel_bg });
            h.rule(`${h.sel} .gp-offcanvas__list a`, { color: o.link_color, 'font-size': px(o.font_size) });
            h.rule(`${h.sel} .gp-offcanvas__list a:hover`, { color: o.link_color_hover });
        },
    },
};
