// Aperçu et CSS des widgets avancés, lot 4 (widgets/pro4.js).
// Le CSS est le miroir exact des méthodes render() de app/Builder/Widgets/*Widget.php.
import { t } from '../i18n';
import { getState } from '../store';
import { MARQUEE_SEPARATORS } from './pro4';

const set = (v) => v !== undefined && v !== null && v !== '';
const px = (v) => (set(v) ? `${v}px` : null);
const on = (v) => v !== false && v !== 0 && v !== '0';
const Ph = ({ children }) => <div className="gpe-empty" style={{ margin: 0 }}>{children}</div>;
const sampleAuthor = () => getState().sample?.post?.author ?? t('Nom de l’auteur');

/** MarqueeWidget::words : mots répétés pour qu'un passage remplisse un écran large. */
export function marqueeWords(o) {
    const words = (o.items ?? []).map((i) => String(i?.text ?? '').trim()).filter(Boolean);
    if (!words.length) return [];
    const length = Math.max(1, [...words.join('')].length);
    const times = Math.min(20, Math.max(1, Math.ceil(80 / length)));
    return Array.from({ length: times }, () => words).flat();
}

/** PostAuthorWidget::initials */
export function initials(name) {
    const words = String(name ?? '').trim().split(/[\s-]+/u).filter(Boolean);
    return words.slice(0, 2).map((w) => [...w][0].toUpperCase()).join('') || '?';
}

function Marquee({ o }) {
    const words = marqueeWords(o);
    const sep = MARQUEE_SEPARATORS[o.separator ?? 'star'] ?? '';
    const group = words.flatMap((word, i) => [
        <li key={`w${i}`}>{word}</li>,
        sep !== '' ? <li key={`s${i}`} className="gp-marquee__sep" aria-hidden="true">{sep}</li> : null,
    ]);
    const classes = ['gp-marquee', `gp-marquee--${o.direction === 'right' ? 'right' : 'left'}`];
    if ((o.style ?? 'fill') === 'outline') classes.push('gp-marquee--outline');
    if (o.pause ?? true) classes.push('gp-marquee--pause');
    return (
        <div className={classes.join(' ')}>
            <div className="gp-marquee__track" aria-hidden="true">
                <ul className="gp-marquee__group">{group}</ul>
                <ul className="gp-marquee__group">{group}</ul>
            </div>
        </div>
    );
}

export const PRO4_IMPL = {
    marquee: {
        preview: (o) => (marqueeWords(o).length ? <Marquee o={o} /> : <Ph>{t('Ajoutez des mots dans le panneau')}</Ph>),
        css: (o, h) => {
            if (!marqueeWords(o).length) return;
            h.rule(`${h.sel} .gp-marquee`, {
                '--gp-marquee-duration': `${o.speed ?? 30}s`,
                '--gp-marquee-gap': px(o.gap),
                background: o.bg_color,
                color: o.color,
                'padding-block': px(o.padding),
                transform: o.rotate ? `rotate(${o.rotate}deg)` : null,
            });
            h.responsive('font_size', (v) => ({ 'font-size': `${v}px` }), ' .gp-marquee');
            h.rule(`${h.sel} .gp-marquee__sep`, { color: o.separator_color });
            h.typography(' .gp-marquee');
        },
    },
    'parallax-layers': {
        preview: (o) => {
            const layers = (o.layers ?? []).filter((l) => l?.url);
            if (!layers.length) return <Ph>{t('Ajoutez des couches (images détourées) dans le panneau')}</Ph>;
            return (
                <div className="gp-layers">
                    {layers.map((l, i) => (
                        <img key={i} className="gp-layers__item" src={l.url} alt="" draggable={false}
                            style={{ left: `${l.x ?? 50}%`, top: `${l.y ?? 50}%`, width: `${l.width ?? 60}%`, '--d': l.depth ?? i * 20, zIndex: i + 1 }} />
                    ))}
                </div>
            );
        },
        css: (o, h) => {
            if (!(o.layers ?? []).some((l) => l?.url)) return;
            h.rule(`${h.sel} .gp-layers`, { height: `${o.height ?? 480}px` });
            for (const device of ['tablet', 'mobile']) {
                if (set(o[`height_${device}`])) h[device](`${h.sel} .gp-layers`, { height: `${o[`height_${device}`]}px` });
            }
            h.rule(`${h.sel} .gp-layers`, { background: o.bg_color, 'border-radius': px(o.radius) });
        },
    },
    'post-author': {
        preview: (o) => {
            const name = sampleAuthor();
            const label = String(o.label ?? '').trim() || t('Écrit par');
            return (
                <aside className={`gp-author gp-author--${o.layout === 'center' ? 'center' : 'row'}`}>
                    <span className="gp-author__avatar" aria-hidden="true">{initials(name)}</span>
                    <div className="gp-author__body">
                        <p className="gp-author__label">{label}</p>
                        <p className="gp-author__name">{name}</p>
                        {on(o.show_bio ?? true) && <p className="gp-author__bio">{t('La présentation de l’auteur s’affiche ici. Chacun la rédige dans « Mon compte ».')}</p>}
                    </div>
                </aside>
            );
        },
        css: (o, h) => {
            h.rule(`${h.sel} .gp-author`, { background: o.bg_color, 'border-radius': px(o.radius) });
            h.rule(`${h.sel} .gp-author__avatar`, { background: o.avatar_bg });
            h.rule(`${h.sel} .gp-author__name`, { color: o.name_color });
        },
    },
    'post-comments': {
        preview: (o) => {
            // Exemples : les vrais commentaires (approuvés) s'affichent sur l'article publié.
            const comments = [
                { name: 'Amina Diallo', text: t('Merci pour cet article, très clair !') },
                { name: 'Lucas Martin', text: t('Je partage ce point de vue. Avez-vous d’autres conseils sur le sujet ?') },
            ];
            const title = (String(o.title ?? '').trim() || t(':count commentaires')).replaceAll(':count', String(comments.length));
            return (
                <section className="gp-comments">
                    <h2 className="gp-comments__title">{title}</h2>
                    <ol className="gp-comments__list">
                        {comments.map((c, i) => (
                            <li key={i} className="gp-comments__item">
                                <span className="gp-comments__avatar" aria-hidden="true">{initials(c.name)}</span>
                                <div className="gp-comments__body">
                                    <p className="gp-comments__meta"><strong>{c.name}</strong> <time>{getState().sample?.post?.date ?? ''}</time></p>
                                    <div className="gp-comments__text">{c.text}</div>
                                </div>
                            </li>
                        ))}
                    </ol>
                    {on(o.show_form ?? true) && (
                        <div className="gp-form gp-comments__form">
                            <h3 className="gp-comments__form-title">{t('Laisser un commentaire')}</h3>
                            <div className="gp-form__row">
                                <p className="gp-form__field"><label>{t('Nom')} <span aria-hidden="true">*</span></label><input type="text" disabled /></p>
                                <p className="gp-form__field"><label>{t('E-mail')} <span aria-hidden="true">*</span></label><input type="email" disabled /><span className="gp-form__hint">{t('Jamais publiée.')}</span></p>
                            </div>
                            <p className="gp-form__field"><label>{t('Commentaire')} <span aria-hidden="true">*</span></label><textarea rows={5} disabled /></p>
                            <span className="gp-btn gp-btn-md">{String(o.button_text ?? '').trim() || t('Publier le commentaire')}</span>
                        </div>
                    )}
                </section>
            );
        },
        css: (o, h) => {
            h.rule(`${h.sel} .gp-comments`, { '--gp-comments-accent': o.accent });
            h.rule(`${h.sel} .gp-comments__item`, { background: o.card_bg, 'border-radius': px(o.radius) });
            h.rule(`${h.sel} .gp-comments .gp-btn`, { background: o.accent, 'border-color': o.accent });
        },
    },
};
