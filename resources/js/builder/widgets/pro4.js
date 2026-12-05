// Widgets avancés (lot 4 : texte défilant, parallaxe à couches, auteur et commentaires d'article).
// Réglages, miroir des rules() de app/Builder/Widgets/*Widget.php.
import { t } from '../i18n';
import { typographyControls } from '../widgets';

const heading = (label, tab = 'style') => ({ type: 'heading', label, tab });

/** MarqueeWidget::SEPARATORS */
export const MARQUEE_SEPARATORS = { star: '✦', dot: '•', dash: '—', slash: '/', none: '' };

export const PRO4_WIDGETS = {
    marquee: {
        label: t('Texte défilant'),
        icon: 'M3 12h4m4 0h2m4 0h4M7 8l-4 4 4 4M17 8l4 4-4 4',
        defaults: {
            items: [{ text: t('Création de sites') }, { text: t('Identité visuelle') }, { text: t('Référencement') }],
            separator: 'star', speed: 30, pause: true, font_size: 48,
        },
        controls: [
            { key: 'items', label: t('Mots ou expressions'), type: 'repeater', max: 20, itemLabel: t('Texte'), newItem: { text: t('Nouveau texte') }, addLabel: t('+ Ajouter un texte'), fields: [
                { key: 'text', label: t('Texte'), type: 'text' },
            ] },
            { key: 'separator', label: t('Séparateur'), type: 'segmented', options: Object.entries(MARQUEE_SEPARATORS).map(([value, sign]) => ({ value, label: sign || t('Aucun') })) },
            { key: 'direction', label: t('Sens'), type: 'segmented', options: [{ value: 'left', label: t('Vers la gauche') }, { value: 'right', label: t('Vers la droite') }] },
            { key: 'speed', label: t('Durée d’un passage (secondes)'), type: 'slider', min: 5, max: 200, default: 30 },
            { key: 'pause', label: t('Pause au survol'), type: 'toggle' },
            { key: 'style', label: t('Lettres'), type: 'segmented', tab: 'style', options: [{ value: 'fill', label: t('Pleines') }, { value: 'outline', label: t('Contour') }] },
            { key: 'font_size', label: t('Taille (px)'), type: 'slider', min: 12, max: 240, default: 48, tab: 'style', responsive: true },
            { key: 'gap', label: t('Espace entre les mots (px)'), type: 'slider', min: 0, max: 200, default: 32, tab: 'style' },
            { key: 'rotate', label: t('Inclinaison (degrés)'), type: 'slider', min: -10, max: 10, default: 0, tab: 'style' },
            { key: 'padding', label: t('Marge intérieure verticale (px)'), type: 'slider', min: 0, max: 120, tab: 'style' },
            { key: 'color', label: t('Couleur du texte'), type: 'color', tab: 'style' },
            { key: 'separator_color', label: t('Couleur du séparateur'), type: 'color', tab: 'style' },
            { key: 'bg_color', label: t('Couleur de fond'), type: 'color', tab: 'style' },
            heading(t('Typographie')),
            ...typographyControls(),
        ],
    },
    'parallax-layers': {
        label: t('Parallaxe à couches'),
        icon: 'M12 3l9 5-9 5-9-5zM3 13l9 5 9-5M3 17l9 5 9-5',
        defaults: { trigger: 'both', height: 480, layers: [] },
        controls: [
            { key: 'layers', label: t('Couches (de l’arrière vers l’avant)'), type: 'repeater', max: 8, itemLabel: t('Couche'), newItem: { depth: 20, x: 50, y: 50, width: 60 }, addLabel: t('+ Ajouter une couche'), fields: [
                { key: 'url', label: t('Image (PNG détouré, illustration)'), type: 'image' },
                { key: 'depth', label: t('Profondeur (vitesse)'), type: 'slider', min: -100, max: 100, default: 20 },
                { key: 'x', label: t('Position horizontale (%)'), type: 'slider', min: 0, max: 100, default: 50 },
                { key: 'y', label: t('Position verticale (%)'), type: 'slider', min: 0, max: 100, default: 50 },
                { key: 'width', label: t('Largeur (%)'), type: 'slider', min: 5, max: 150, default: 60 },
            ] },
            { key: 'trigger', label: t('Mouvement'), type: 'select', options: [
                { value: 'scroll', label: t('Au défilement') }, { value: 'mouse', label: t('Avec la souris') }, { value: 'both', label: t('Les deux') },
            ] },
            { key: 'alt', label: t('Description (accessibilité)'), type: 'text' },
            { key: 'height', label: t('Hauteur (px)'), type: 'slider', min: 120, max: 1400, default: 480, tab: 'style', responsive: true },
            { key: 'bg_color', label: t('Couleur de fond'), type: 'color', tab: 'style' },
            { key: 'radius', label: t('Arrondi (px)'), type: 'slider', min: 0, max: 60, tab: 'style' },
        ],
    },
};

/** Groupe « Site et articles ». */
export const PRO4_THEME_WIDGETS = {
    'post-author': {
        label: t('Auteur de l’article'),
        icon: 'M12 12a4 4 0 100-8 4 4 0 000 8zM4 21a8 8 0 0116 0',
        defaults: { show_bio: true, layout: 'row' },
        controls: [
            { key: 'label', label: t('Texte au-dessus du nom'), type: 'text', placeholder: t('Écrit par') },
            { key: 'show_bio', label: t('Présentation de l’auteur'), type: 'toggle' },
            { key: 'layout', label: t('Disposition'), type: 'segmented', tab: 'style', options: [{ value: 'row', label: t('En ligne') }, { value: 'center', label: t('Centrée') }] },
            { key: 'avatar_bg', label: t('Fond des initiales'), type: 'color', tab: 'style' },
            { key: 'name_color', label: t('Couleur du nom'), type: 'color', tab: 'style' },
            { key: 'bg_color', label: t('Couleur de fond'), type: 'color', tab: 'style' },
            { key: 'radius', label: t('Arrondi (px)'), type: 'slider', min: 0, max: 40, tab: 'style' },
        ],
    },
    'post-comments': {
        label: t('Commentaires'),
        icon: 'M21 15a2 2 0 01-2 2H7l-4 4V5a2 2 0 012-2h14a2 2 0 012 2z',
        defaults: { show_form: true },
        controls: [
            { key: 'title', label: t('Titre'), type: 'text', placeholder: t(':count commentaires') },
            { key: 'show_form', label: t('Formulaire pour commenter'), type: 'toggle' },
            { key: 'button_text', label: t('Texte du bouton'), type: 'text', placeholder: t('Publier le commentaire') },
            { key: 'accent', label: t('Couleur d’accent'), type: 'color', tab: 'style' },
            { key: 'card_bg', label: t('Fond des commentaires'), type: 'color', tab: 'style' },
            { key: 'radius', label: t('Arrondi (px)'), type: 'slider', min: 0, max: 40, tab: 'style' },
        ],
    },
};
