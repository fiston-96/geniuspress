// Widgets de la boutique en ligne : réglages (miroir des rules() de app/Builder/Widgets/
// ProductGridWidget, ProductCategoriesWidget, ProductCardWidget, BuyButtonWidget, CartWidget).
// Ils ne sont proposés dans la palette que si la vente en ligne est ouverte (boot.sample.shop).
import { t } from '../i18n';

const ALIGN = [
    { value: 'left', label: t('Gauche') },
    { value: 'center', label: t('Centre') },
    { value: 'right', label: t('Droite') },
];
const heading = (label, tab = 'style') => ({ type: 'heading', label, tab });
export const SHOP_GROUP = t('Boutique');

/** Produits et catégories du site (remplis au démarrage, voir setShopData). */
export const PRODUCT_OPTIONS = [{ value: '', label: t('Choisissez un produit') }];
export const SHOP_CATEGORY_OPTIONS = [{ value: '', label: t('Choisissez une catégorie') }];

const RATIOS = ['1:1', '4:3', '3:4', '16:9'].map((v) => ({ value: v, label: v }));

export const SHOP_WIDGETS = {
    'product-grid': {
        label: t('Grille de produits'),
        icon: 'M3 3h8v8H3zM13 3h8v8h-8zM3 13h8v8H3zM13 13h8v8h-8z',
        defaults: { source: 'current', count: 8, columns: 4, style: 'shadow', ratio: '1:1', show_category: true, show_button: true, pagination: true },
        controls: [
            { key: 'source', label: t('Produits affichés'), type: 'select', options: [
                { value: 'current', label: t('Ceux de la page boutique, sinon les derniers') },
                { value: 'latest', label: t('Les derniers produits') },
                { value: 'featured', label: t('Les produits mis en avant') },
                { value: 'category', label: t('Une catégorie') },
                { value: 'selected', label: t('Un choix de produits') },
            ] },
            { key: 'category', label: t('Catégorie'), type: 'select', options: SHOP_CATEGORY_OPTIONS, when: (o) => o.source === 'category' },
            { key: 'products', label: t('Produits'), type: 'repeater', max: 24, itemLabel: t('Produit'), newItem: { id: '' }, addLabel: t('+ Ajouter un produit'), fields: [
                { key: 'id', label: t('Produit'), type: 'select', options: PRODUCT_OPTIONS },
            ], when: (o) => o.source === 'selected' },
            { key: 'count', label: t('Nombre de produits'), type: 'slider', min: 1, max: 24, default: 8, when: (o) => !['current', 'selected'].includes(o.source ?? 'current') },
            { key: 'pagination', label: t('Pagination'), type: 'toggle', when: (o) => (o.source ?? 'current') === 'current' },
            heading(t('Cartes'), 'content'),
            { key: 'show_category', label: t('Catégorie'), type: 'toggle' },
            { key: 'show_excerpt', label: t('Résumé'), type: 'toggle' },
            { key: 'show_button', label: t('Bouton « Ajouter au panier »'), type: 'toggle' },
            { key: 'button_text', label: t('Texte du bouton'), type: 'text', placeholder: t('Ajouter au panier'), when: (o) => o.show_button !== false },
            { key: 'columns', label: t('Colonnes'), type: 'slider', min: 1, max: 6, default: 4, tab: 'style', responsive: true },
            { key: 'gap', label: t('Espace entre les cartes (px)'), type: 'slider', min: 0, max: 80, default: 24, tab: 'style' },
            { key: 'style', label: t('Style des cartes'), type: 'segmented', tab: 'style', options: [{ value: 'shadow', label: t('Ombre') }, { value: 'border', label: t('Bordure') }, { value: 'flat', label: t('Simple') }] },
            { key: 'ratio', label: t('Proportions de l’image'), type: 'select', tab: 'style', options: RATIOS },
            { key: 'radius', label: t('Arrondi (px)'), type: 'slider', min: 0, max: 40, default: 14, tab: 'style' },
            { key: 'card_bg', label: t('Fond des cartes'), type: 'color', tab: 'style' },
            { key: 'price_color', label: t('Couleur du prix'), type: 'color', tab: 'style' },
        ],
    },
    'product-categories': {
        label: t('Catégories de produits'),
        icon: 'M4 4h7v7H4zM13 4h7v7h-7zM4 13h7v7H4zM15.5 13a3.5 3.5 0 110 7 3.5 3.5 0 010-7z',
        defaults: { count: 4, columns: 4, ratio: '4:3' },
        controls: [
            { key: 'count', label: t('Nombre de catégories'), type: 'slider', min: 1, max: 24, default: 8 },
            { key: 'columns', label: t('Colonnes'), type: 'slider', min: 1, max: 6, default: 4, tab: 'style', responsive: true },
            { key: 'gap', label: t('Espace entre les tuiles (px)'), type: 'slider', min: 0, max: 80, default: 20, tab: 'style' },
            { key: 'ratio', label: t('Proportions de l’image'), type: 'select', tab: 'style', options: RATIOS },
            { key: 'radius', label: t('Arrondi (px)'), type: 'slider', min: 0, max: 40, default: 14, tab: 'style' },
        ],
    },
    'product-card': {
        label: t('Fiche produit'),
        icon: 'M3 5h8v14H3zM14 7h7M14 11h5M14 15h4',
        defaults: { layout: 'side', show_description: true },
        controls: [
            { key: 'product', label: t('Produit'), type: 'select', options: PRODUCT_OPTIONS },
            { key: 'show_description', label: t('Description'), type: 'toggle' },
            { key: 'button_text', label: t('Texte du bouton'), type: 'text', placeholder: t('Ajouter au panier') },
            { key: 'layout', label: t('Disposition'), type: 'segmented', tab: 'style', options: [{ value: 'side', label: t('Côte à côte') }, { value: 'stack', label: t('Empilée') }] },
            { key: 'title_size', label: t('Taille du titre (px)'), type: 'slider', min: 12, max: 80, tab: 'style', responsive: true },
            { key: 'radius', label: t('Arrondi de l’image (px)'), type: 'slider', min: 0, max: 40, default: 16, tab: 'style' },
        ],
    },
    'buy-button': {
        label: t('Bouton d’achat'),
        icon: 'M3 4h2l2.4 10.2a2 2 0 002 1.8h7.7a2 2 0 002-1.6L21 8H6M10 20h.01M17 20h.01',
        defaults: { show_price: true, size: 'md' },
        controls: [
            { key: 'product', label: t('Produit'), type: 'select', options: PRODUCT_OPTIONS },
            { key: 'text', label: t('Texte du bouton'), type: 'text', placeholder: t('Acheter') },
            { key: 'show_price', label: t('Afficher le prix'), type: 'toggle' },
            { key: 'size', label: t('Taille'), type: 'segmented', tab: 'style', options: [{ value: 'sm', label: 'S' }, { value: 'md', label: 'M' }, { value: 'lg', label: 'L' }] },
            { key: 'align', label: t('Alignement'), type: 'segmented', options: ALIGN, tab: 'style', responsive: true },
            { key: 'bg_color', label: t('Fond'), type: 'color', tab: 'style', hover: true },
            { key: 'text_color', label: t('Texte'), type: 'color', tab: 'style', hover: true },
            { key: 'border_radius', label: t('Arrondi (px)'), type: 'slider', min: 0, max: 60, tab: 'style' },
        ],
    },
    cart: {
        label: t('Panier'),
        icon: 'M6 2L3 6v14a2 2 0 002 2h14a2 2 0 002-2V6l-3-4zM3 6h18M16 10a4 4 0 01-8 0',
        defaults: { show_label: false, size: 24 },
        controls: [
            { key: 'show_label', label: t('Afficher le texte'), type: 'toggle' },
            { key: 'label', label: t('Texte'), type: 'text', placeholder: t('Panier'), when: (o) => !!o.show_label },
            { key: 'show_favorites', label: t('Afficher les favoris (s’ils sont activés)'), type: 'toggle' },
            { key: 'size', label: t('Taille de l’icône (px)'), type: 'slider', min: 14, max: 48, default: 24, tab: 'style' },
            { key: 'align', label: t('Alignement'), type: 'segmented', options: ALIGN, tab: 'style', responsive: true },
            { key: 'color', label: t('Couleur'), type: 'color', tab: 'style', hover: true },
            { key: 'badge_color', label: t('Couleur du compteur'), type: 'color', tab: 'style' },
        ],
    },
};
