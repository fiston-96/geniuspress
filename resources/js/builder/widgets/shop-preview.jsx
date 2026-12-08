// Aperçu et CSS des widgets de la boutique en ligne (widgets/shop.js). Le HTML et le CSS sont le
// miroir de render() dans app/Builder/Widgets/*Widget.php ; l'aperçu utilise les vrais produits
// du site (boot.sample.shop), ou des exemples.
import { t } from '../i18n';
import { getState } from '../store';
import { getWidget } from '../registry';
import { PRODUCT_OPTIONS, SHOP_CATEGORY_OPTIONS, SHOP_WIDGETS } from './shop';

const on = (v) => v !== false && v !== 0 && v !== '0';
const JUSTIFY = { left: 'flex-start', center: 'center', right: 'flex-end' };

const EXAMPLES = [
    { id: 0, name: t('Produit vedette'), price: '49,00', category: t('Nouveautés'), in_stock: true, excerpt: t('Une courte description du produit apparaît ici.') },
    { id: 0, name: t('Deuxième produit'), price: '29,00', compare: '35,00', category: t('Promotions'), in_stock: true, excerpt: '' },
    { id: 0, name: t('Troisième produit'), price: '18,50', category: t('Nouveautés'), in_stock: true, excerpt: '' },
    { id: 0, name: t('Quatrième produit'), price: '62,00', category: t('Accessoires'), in_stock: false, excerpt: '' },
];

const shop = () => getState().sample?.shop ?? { enabled: false, products: [], categories: [] };
const products = () => (shop().products?.length ? shop().products : EXAMPLES);

/** Remplit les choix (produits, catégories) et montre les widgets si la vente en ligne est ouverte. */
export function setShopData(sample) {
    const data = sample?.shop ?? {};
    PRODUCT_OPTIONS.splice(1, PRODUCT_OPTIONS.length, ...(data.options ?? []));
    SHOP_CATEGORY_OPTIONS.splice(1, SHOP_CATEGORY_OPTIONS.length, ...(data.categories ?? []).map(({ value, label }) => ({ value, label })));
    for (const type of Object.keys(SHOP_WIDGETS)) {
        const def = getWidget(type);
        if (def) def.hidden = !data.enabled;
    }
}

// Favoris et comparaison (Lists::ICONS) : boutons affichés si le marchand les a activés.
const LIST_ICONS = {
    favorites: <path d="M19 14c1.49-1.46 3-3.21 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.76 0-3 .5-4.5 2-1.5-1.5-2.74-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4.05 3 5.5l7 7Z" />,
    compare: <><path d="M8 3 4 7l4 4" /><path d="M4 7h16" /><path d="m16 21 4-4-4-4" /><path d="M20 17H4" /></>,
};

function Card({ p, o }) {
    const opts = { style: o.style ?? 'shadow', show_category: on(o.show_category ?? true), show_excerpt: !!o.show_excerpt, show_button: on(o.show_button ?? true) };
    return (
        <article className={`gp-shop-card gp-shop-card--${opts.style}${p.in_stock ? '' : ' is-out'}`}>
            <a className="gp-shop-card__media">
                {p.image ? <img src={p.image} alt="" draggable={false} /> : <span className="gp-shop-card__placeholder" />}
                {p.compare ? <span className="gp-shop-badge">{t('Promo')}</span> : !p.in_stock && <span className="gp-shop-badge gp-shop-badge--muted">{t('Épuisé')}</span>}
            </a>
            {shop().lists?.length > 0 && (
                <div className="gp-shop-lists">
                    {shop().lists.map((list) => <span key={list} className={`gp-shop-listbtn gp-shop-listbtn--${list}`}><svg viewBox="0 0 24 24" aria-hidden="true">{LIST_ICONS[list]}</svg></span>)}
                </div>
            )}
            <div className="gp-shop-card__body">
                {opts.show_category && p.category && <p className="gp-shop-card__category">{p.category}</p>}
                <h3 className="gp-shop-card__title"><a>{p.name}</a></h3>
                <p className="gp-shop-price">
                    {p.from && <span className="gp-shop-price__from">{t('À partir de')}</span>}
                    <span className="gp-shop-price__now">{p.price}</span>
                    {p.compare && <del className="gp-shop-price__was">{p.compare}</del>}
                </p>
                {opts.show_excerpt && p.excerpt && <p className="gp-shop-card__excerpt">{p.excerpt}</p>}
            </div>
            {opts.show_button && (
                <div className="gp-shop-card__actions">
                    {p.has_variants || !p.in_stock
                        ? <a className="gp-btn gp-btn-sm gp-shop-card__button is-ghost">{p.in_stock ? t('Choisir') : t('Voir')}</a>
                        : <button type="button" className="gp-btn gp-btn-sm gp-shop-card__button">{o.button_text || t('Ajouter au panier')}</button>}
                </div>
            )}
        </article>
    );
}

/** ShopWidget::columns : colonnes par appareil, valeurs par défaut réduites sur tablette et mobile. */
function columns(o, h, scope, def, tablet, mobile) {
    const cols = o.columns ?? def;
    h.rule(`${h.sel}${scope}`, { '--gp-shop-cols': String(cols) });
    h.tablet(`${h.sel}${scope}`, { '--gp-shop-cols': String(o.columns_tablet ?? Math.min(cols, tablet)) });
    h.mobile(`${h.sel}${scope}`, { '--gp-shop-cols': String(o.columns_mobile ?? Math.min(cols, mobile)) });
}

const byId = (id) => products().find((p) => String(p.id) === String(id));

export const SHOP_IMPL = {
    'product-grid': {
        preview: (o) => {
            let list = products();
            const source = o.source ?? 'current';
            if (source === 'featured') list = list.filter((p) => p.featured).length ? list.filter((p) => p.featured) : list;
            if (source === 'selected') list = (o.products ?? []).map((r) => byId(r.id)).filter(Boolean);
            if (source !== 'selected' && source !== 'current') list = list.slice(0, o.count ?? 8);
            if (source === 'current') list = list.slice(0, 8);
            if (!list.length) return <div className="gpe-empty" style={{ margin: 0 }}>{t('Choisissez des produits dans le panneau')}</div>;
            return <div className="gp-shop-grid">{list.map((p, i) => <Card key={i} p={p} o={o} />)}</div>;
        },
        css: (o, h) => {
            columns(o, h, ' .gp-shop-grid', 4, 3, 2);
            h.rule(`${h.sel} .gp-shop-grid`, {
                '--gp-shop-gap': o.gap != null ? `${o.gap}px` : null,
                '--gp-shop-ratio': String(o.ratio ?? '1:1').replace(':', ' / '),
                '--gp-shop-radius': o.radius != null ? `${o.radius}px` : null,
                '--gp-shop-card-bg': o.card_bg,
                '--gp-shop-price': o.price_color,
            });
        },
    },
    'product-categories': {
        preview: (o) => {
            const cats = (shop().categories ?? []).filter((c) => c.top);
            const list = (cats.length ? cats : [{ label: t('Catégorie 1') }, { label: t('Catégorie 2') }, { label: t('Catégorie 3') }, { label: t('Catégorie 4') }]).slice(0, o.count ?? 8);
            return (
                <div className="gp-shop-cats-grid">
                    {list.map((c, i) => <a key={i} className="gp-shop-cat">{c.image && <img src={c.image} alt="" draggable={false} />}<span className="gp-shop-cat__label">{c.label}</span></a>)}
                </div>
            );
        },
        css: (o, h) => {
            columns(o, h, ' .gp-shop-cats-grid', 4, 3, 2);
            h.rule(`${h.sel} .gp-shop-cats-grid`, {
                '--gp-shop-gap': o.gap != null ? `${o.gap}px` : null,
                '--gp-shop-ratio': String(o.ratio ?? '4:3').replace(':', ' / '),
                '--gp-shop-radius': o.radius != null ? `${o.radius}px` : null,
            });
        },
    },
    'product-card': {
        preview: (o) => {
            const p = byId(o.product) ?? (o.product ? null : products()[0]);
            if (!p) return <div className="gpe-empty" style={{ margin: 0 }}>{t('Choisissez un produit dans le panneau')}</div>;
            return (
                <div className={`gp-shop-feature${o.layout === 'stack' ? ' gp-shop-feature--stack' : ''}`}>
                    <a className="gp-shop-feature__media">{p.image ? <img src={p.image} alt="" draggable={false} /> : <span className="gp-shop-card__placeholder" />}</a>
                    <div className="gp-shop-feature__body">
                        {p.category && <p className="gp-shop-card__category">{p.category}</p>}
                        <h3 className="gp-shop-feature__title"><a>{p.name}</a></h3>
                        <p className="gp-shop-price gp-shop-price--lg">
                            {p.from && <span className="gp-shop-price__from">{t('À partir de')}</span>}
                            <span className="gp-shop-price__now">{p.price}</span>
                            {p.compare && <del className="gp-shop-price__was">{p.compare}</del>}
                        </p>
                        {on(o.show_description ?? true) && p.excerpt && <p className="gp-shop-feature__text">{p.excerpt}</p>}
                        {!p.in_stock
                            ? <p className="gp-shop-stock is-out">{t('Épuisé')}</p>
                            : p.has_variants
                                ? <a className="gp-btn gp-btn-md">{t('Choisir')}</a>
                                : <div className="gp-shop-buybtn"><label className="gp-shop-qty"><input type="number" defaultValue="1" readOnly /></label><button type="button" className="gp-btn gp-btn-md">{o.button_text || t('Ajouter au panier')}</button></div>}
                    </div>
                </div>
            );
        },
        css: (o, h) => {
            h.rule(`${h.sel} .gp-shop-feature`, { '--gp-shop-radius': o.radius != null ? `${o.radius}px` : null });
            h.responsive('title_size', (v) => ({ 'font-size': `${v}px` }), ' .gp-shop-feature__title');
        },
    },
    'buy-button': {
        preview: (o) => {
            const p = byId(o.product) ?? (o.product ? null : products()[0]);
            if (!p) return <div className="gpe-empty" style={{ margin: 0 }}>{t('Choisissez un produit dans le panneau')}</div>;
            const cls = `gp-btn gp-btn-${o.size ?? 'md'}`;
            if (!p.in_stock) return <div className="gp-shop-buybtn"><span className={cls} style={{ opacity: 0.55 }}>{t('Épuisé')}</span></div>;
            const text = (o.text || t('Acheter')) + (on(o.show_price ?? true) ? ` · ${p.price}` : '');
            return <div className="gp-shop-buybtn"><button type="button" className={cls}>{text}</button></div>;
        },
        css: (o, h) => {
            h.responsive('align', (v) => ({ 'justify-content': JUSTIFY[v] }), ' .gp-shop-buybtn');
            h.rule(`${h.sel} .gp-shop-buybtn .gp-btn`, { background: o.bg_color, 'border-color': o.bg_color, color: o.text_color, 'border-radius': h.px(o.border_radius) });
            h.rule(`${h.sel} .gp-shop-buybtn .gp-btn:hover`, { background: o.bg_color_hover, 'border-color': o.bg_color_hover, color: o.text_color_hover });
        },
    },
    cart: {
        preview: (o) => (<>
            {o.show_favorites && shop().lists?.includes('favorites') && (
                <a className="gp-shop-cartlink gp-shop-cartlink--favorites">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round" aria-hidden="true">{LIST_ICONS.favorites}</svg>
                    <span className="gp-shop-cartlink__count" data-count="1">1</span>
                </a>
            )}
            <a className="gp-shop-cartlink">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round" aria-hidden="true">
                    <path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z" /><path d="M3 6h18" /><path d="M16 10a4 4 0 0 1-8 0" />
                </svg>
                <span className="gp-shop-cartlink__count" data-count="2">2</span>
                {o.show_label && <span>{o.label || t('Panier')}</span>}
            </a>
        </>),
        css: (o, h) => {
            h.responsive('align', (v) => ({ 'text-align': v }));
            h.rule(`${h.sel} .gp-shop-cartlink`, { '--gp-cart-color': o.color, '--gp-cart-size': o.size != null ? `${o.size}px` : null, '--gp-cart-badge': o.badge_color });
            h.rule(`${h.sel} .gp-shop-cartlink:hover`, { '--gp-cart-color': o.color_hover });
        },
    },
};
