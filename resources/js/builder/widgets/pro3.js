// Widgets avancés (lot 3 : audio, intégrations, documents, dons, Lottie, formes, menu latéral).
// Réglages, miroir des rules() de app/Builder/Widgets/*Widget.php.
import { t } from '../i18n';
import decor from '../../../builder/decor.json';

const ALIGN = [
    { value: 'left', label: t('Gauche') },
    { value: 'center', label: t('Centre') },
    { value: 'right', label: t('Droite') },
];

/** Noms des formes (Decor::names), avec un libellé lisible. */
const SHAPE_LABELS = {
    circle: t('Cercle'), ring: t('Anneau'), 'half-circle': t('Demi-cercle'), arch: t('Arche'), square: t('Carré'), rounded: t('Carré arrondi'),
    triangle: t('Triangle'), star: t('Étoile'), plus: t('Croix'), 'blob-1': t('Tache 1'), 'blob-2': t('Tache 2'), 'blob-3': t('Tache 3'),
    dots: t('Points'), line: t('Trait'), 'wave-line': t('Ligne ondulée'), zigzag: t('Zigzag'),
};
export const SHAPE_NAMES = Object.keys(decor).filter((k) => k !== '_doc');

export const PRO3_WIDGETS = {
    audio: {
        label: t('Lecteur audio'),
        icon: 'M9 18V5l12-2v13M9 18a3 3 0 11-6 0 3 3 0 016 0zM21 16a3 3 0 11-6 0 3 3 0 016 0z',
        defaults: { title: t('Titre de l’émission ou du morceau'), subtitle: t('Épisode 1 · 24 min'), download: false, live: false },
        controls: [
            { key: 'url', label: t('Son (MP3, M4A, OGG) ou flux de radio'), type: 'audio' },
            { key: 'live', label: t('Radio en direct (flux continu)'), type: 'toggle' },
            { key: 'title', label: t('Titre'), type: 'text' },
            { key: 'subtitle', label: t('Sous-titre'), type: 'text' },
            { key: 'cover', label: t('Pochette'), type: 'image', mediaKey: 'cover_media_id' },
            { key: 'download', label: t('Bouton « Télécharger »'), type: 'toggle', when: (o) => !o.live },
            { key: 'accent', label: t('Couleur d’accent'), type: 'color', tab: 'style' },
            { key: 'bg_color', label: t('Couleur de fond'), type: 'color', tab: 'style' },
            { key: 'text_color', label: t('Couleur du texte'), type: 'color', tab: 'style' },
            { key: 'radius', label: t('Arrondi (px)'), type: 'slider', min: 0, max: 40, default: 16, tab: 'style' },
        ],
    },
    embed: {
        label: t('Intégration'),
        icon: 'M8 7l-5 5 5 5M16 7l5 5-5 5M13.5 4l-3 16',
        defaults: {},
        controls: [
            { key: 'url', label: t('Adresse à intégrer'), type: 'text', placeholder: 'https://…' },
            { key: 'title', label: t('Titre (accessibilité)'), type: 'text' },
            { key: 'height', label: t('Hauteur (px)'), type: 'slider', min: 80, max: 2000, tab: 'style', responsive: true },
            { key: 'radius', label: t('Arrondi (px)'), type: 'slider', min: 0, max: 40, tab: 'style' },
        ],
    },
    documents: {
        label: t('Documents à télécharger'),
        icon: 'M14 3H6a2 2 0 00-2 2v14a2 2 0 002 2h12a2 2 0 002-2V9zM14 3v6h6M12 12v6m0 0l-3-3m3 3l3-3',
        defaults: { layout: 'list', show_size: true, items: [
            { title: t('Rapport annuel'), description: t('Nos activités et nos comptes de l’année.') },
            { title: t('Formulaire d’adhésion'), description: t('À remplir et à nous renvoyer.') },
        ] },
        controls: [
            { key: 'items', label: t('Documents'), type: 'repeater', max: 60, itemLabel: t('Document'), newItem: { title: t('Nouveau document') }, addLabel: t('+ Ajouter un document'), fields: [
                { key: 'url', label: t('Fichier (PDF, Word, Excel…)'), type: 'file' },
                { key: 'title', label: t('Titre'), type: 'text' },
                { key: 'description', label: t('Description'), type: 'textarea' },
                { key: 'date', label: t('Date ou version'), type: 'text', placeholder: t('mars 2026') },
            ] },
            { key: 'button_text', label: t('Texte du bouton'), type: 'text', placeholder: t('Télécharger') },
            { key: 'show_size', label: t('Afficher la taille du fichier'), type: 'toggle' },
            { key: 'layout', label: t('Disposition'), type: 'segmented', tab: 'style', options: [{ value: 'list', label: t('Liste') }, { value: 'grid', label: t('Grille') }] },
            { key: 'columns', label: t('Colonnes'), type: 'slider', min: 1, max: 4, default: 3, tab: 'style', responsive: true, when: (o) => o.layout === 'grid' },
            { key: 'accent', label: t('Couleur d’accent'), type: 'color', tab: 'style' },
            { key: 'title_color', label: t('Couleur des titres'), type: 'color', tab: 'style' },
            { key: 'card_bg', label: t('Fond des cartes'), type: 'color', tab: 'style' },
            { key: 'radius', label: t('Arrondi (px)'), type: 'slider', min: 0, max: 40, tab: 'style' },
        ],
    },
    donation: {
        label: t('Dons et paiements'),
        icon: 'M19 14c1.5-1.5 3-3.2 3-5.5A5.5 5.5 0 0016.5 3c-1.8 0-3 .5-4.5 2-1.5-1.5-2.7-2-4.5-2A5.5 5.5 0 002 8.5c0 2.3 1.5 4 3 5.5l7 7z',
        defaults: { items: [
            { kind: 'mobile', label: t('Mobile Money'), number: '+000 000 000 000', holder: t('[Nom de l’organisation]') },
            { kind: 'bank', label: t('Virement bancaire'), number: 'XX00 0000 0000 0000 0000', holder: t('[Nom de l’organisation]'), note: t('[Banque, code SWIFT]') },
            { kind: 'card', label: t('Carte bancaire'), note: t('Paiement sécurisé en ligne.'), url: '#', button_text: t('Payer en ligne') },
        ] },
        controls: [
            { key: 'items', label: t('Moyens de paiement'), type: 'repeater', max: 12, itemLabel: t('Moyen de paiement'), newItem: { kind: 'mobile', label: t('Mobile Money') }, addLabel: t('+ Ajouter un moyen de paiement'), fields: [
                { key: 'kind', label: t('Type'), type: 'select', options: [
                    { value: 'mobile', label: t('Mobile Money') }, { value: 'bank', label: t('Virement bancaire') },
                    { value: 'card', label: t('Carte ou paiement en ligne') }, { value: 'other', label: t('Autre') },
                ] },
                { key: 'label', label: t('Nom'), type: 'text' },
                { key: 'number', label: t('Numéro ou coordonnées (copiables)'), type: 'text' },
                { key: 'holder', label: t('Au nom de'), type: 'text' },
                { key: 'note', label: t('Précision'), type: 'textarea' },
                { key: 'url', label: t('Lien de paiement (facultatif)'), type: 'url' },
                { key: 'button_text', label: t('Texte du bouton'), type: 'text', placeholder: t('Payer en ligne') },
            ] },
            { key: 'copy_label', label: t('Texte du bouton « Copier »'), type: 'text', placeholder: t('Copier') },
            { key: 'columns', label: t('Colonnes'), type: 'slider', min: 1, max: 4, tab: 'style', responsive: true },
            { key: 'accent', label: t('Couleur d’accent'), type: 'color', tab: 'style' },
            { key: 'card_bg', label: t('Fond des cartes'), type: 'color', tab: 'style' },
            { key: 'radius', label: t('Arrondi (px)'), type: 'slider', min: 0, max: 40, tab: 'style' },
        ],
    },
    lottie: {
        label: t('Animation Lottie'),
        icon: 'M4 4h16v16H4zM8 16c2-8 6-8 8 0',
        defaults: { trigger: 'view', loop: true, speed: 100 },
        controls: [
            { key: 'url', label: t('Animation (.json)'), type: 'lottie' },
            { key: 'alt', label: t('Description (accessibilité)'), type: 'text' },
            { key: 'trigger', label: t('Lecture'), type: 'select', options: [
                { value: 'view', label: t('Quand elle devient visible') }, { value: 'load', label: t('Dès le chargement') },
                { value: 'hover', label: t('Au survol') }, { value: 'click', label: t('Au clic') },
            ] },
            { key: 'loop', label: t('En boucle'), type: 'toggle' },
            { key: 'speed', label: t('Vitesse (%)'), type: 'slider', min: 25, max: 300, default: 100 },
            { key: 'link', label: t('Lien (facultatif)'), type: 'url' },
            { key: 'max_width', label: t('Largeur maximale (px)'), type: 'slider', min: 40, max: 1600, tab: 'style', responsive: true },
            { key: 'align', label: t('Alignement'), type: 'segmented', options: ALIGN, tab: 'style', responsive: true },
        ],
    },
    decor: {
        label: t('Forme décorative'),
        icon: 'M12 3a9 9 0 100 18 9 9 0 000-18zM3 21L21 3',
        defaults: { shape: 'blob-1', size: 220, color: 'global:primary', opacity: 100 },
        controls: [
            { key: 'shape', label: t('Forme'), type: 'select', options: SHAPE_NAMES.map((v) => ({ value: v, label: SHAPE_LABELS[v] ?? v })) },
            { key: 'color', label: t('Couleur'), type: 'color' },
            { key: 'color_2', label: t('Seconde couleur (dégradé)'), type: 'color' },
            { key: 'size', label: t('Taille (px)'), type: 'slider', min: 8, max: 1600, default: 220, responsive: true },
            { key: 'rotate', label: t('Rotation (degrés)'), type: 'slider', min: -180, max: 180, default: 0 },
            { key: 'opacity', label: t('Opacité (%)'), type: 'slider', min: 5, max: 100, default: 100 },
            { key: 'flip', label: t('Retourner'), type: 'toggle' },
            { key: 'align', label: t('Alignement'), type: 'segmented', options: ALIGN, responsive: true },
        ],
    },
};

/** Groupe « Site et articles » : le menu latéral lit le menu du site, comme le widget « Menu ». */
export const PRO3_THEME_WIDGETS = {
    offcanvas: {
        label: t('Menu latéral'),
        icon: 'M4 6h16M4 12h16M4 18h10M15 4v16',
        defaults: { side: 'right', show_languages: true, show_cta: true },
        controls: [
            { key: 'label', label: t('Texte à côté du bouton'), type: 'text', placeholder: t('Menu') },
            { key: 'side', label: t('Côté'), type: 'segmented', options: [{ value: 'left', label: t('À gauche') }, { value: 'right', label: t('À droite') }] },
            { key: 'show_languages', label: t('Choix de la langue'), type: 'toggle' },
            { key: 'show_cta', label: t('Bouton d’action'), type: 'toggle' },
            { key: 'width', label: t('Largeur du panneau (px)'), type: 'slider', min: 220, max: 640, default: 340, tab: 'style' },
            { key: 'align', label: t('Alignement du bouton'), type: 'segmented', options: ALIGN, tab: 'style', responsive: true },
            { key: 'color', label: t('Couleur du bouton'), type: 'color', tab: 'style' },
            { key: 'panel_bg', label: t('Fond du panneau'), type: 'color', tab: 'style' },
            { key: 'link_color', label: t('Couleur des liens'), type: 'color', tab: 'style', hover: true },
            { key: 'font_size', label: t('Taille des liens (px)'), type: 'slider', min: 12, max: 48, tab: 'style' },
        ],
    },
};
