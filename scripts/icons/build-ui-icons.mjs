// Construit resources/js/builder/ui-icons.json : les icônes de l'interface du builder
// (barre d'outils, onglets, menus). Distinctes de resources/builder/icons.json, qui
// contient les icônes proposées dans les widgets du site.
//
//   node scripts/icons/build-ui-icons.mjs
//
// Source : lucide-static (licence ISC, https://lucide.dev), dépendance de développement.
import { readFileSync, writeFileSync } from 'node:fs';
import { createRequire } from 'node:module';

const require = createRequire(import.meta.url);
const root = new URL('../../', import.meta.url);

const UI = [
    // Barre du haut
    'undo-2', 'redo-2', 'eye', 'settings-2', 'monitor', 'tablet', 'smartphone', 'panel-left-close', 'panel-left-open', 'keyboard',
    // Onglets du panneau
    'square-plus', 'sliders-horizontal', 'list-tree', 'sparkles', 'library-big', 'history',
    // Onglets des réglages
    'pencil', 'palette', 'settings',
    // Actions sur un élément
    'copy', 'clipboard-paste', 'paintbrush', 'square-dashed', 'copy-plus', 'trash-2', 'bookmark-plus', 'move', 'plus', 'code',
    // Divers
    'search', 'x', 'chevron-right', 'chevron-down', 'chevron-up', 'braces', 'bold', 'italic', 'underline', 'list', 'list-ordered', 'link', 'remove-formatting', 'layout-template', 'refresh-cw', 'unlink', 'type', 'archive-restore', 'mouse-pointer-2', 'square', 'grip-vertical', 'box',
    // Administration et espace client (composant Blade <x-icon>)
    'layout-dashboard', 'file-text', 'newspaper', 'image', 'inbox', 'users', 'puzzle', 'hard-drive-download', 'globe', 'server',
    'credit-card', 'gift', 'bell', 'log-out', 'external-link', 'menu', 'user', 'circle-help', 'receipt', 'key-round', 'shopping-bag',
    'rocket', 'wand-sparkles', 'circle-check', 'circle', 'check', 'ellipsis', 'languages', 'house', 'layers', 'files', 'mail',
    'chart-no-axes-column', 'arrow-right', 'at-sign', 'shield-check', 'store', 'zap', 'clock', 'pen-line',
    // Console d'exploitation
    'plug', 'tags', 'package', 'handshake', 'trending-up', 'trending-down', 'activity', 'triangle-alert', 'message-square', 'truck',
    'table', 'wallet', 'calendar-clock', 'arrow-up-right', 'banknote', 'layout-grid', 'server-cog',
    // Boutique (caisse, stock, achats)
    'boxes', 'warehouse', 'arrow-left-right', 'clipboard-list', 'scan-barcode', 'chart-column', 'printer', 'package-plus', 'folder-tree', 'ruler', 'shopping-cart',
    'circle-pause', 'circle-play', 'calendar-plus', 'hard-drive', 'user-plus', 'user-x', 'user-check', 'rotate-ccw', 'log-in', 'database', 'cloud-upload', 'user-cog', 'send',
    // Ventes et caisse (phase 2)
    'minus', 'calculator', 'file-plus', 'file-minus', 'hand-coins', 'user-search', 'maximize', 'minimize', 'delete', 'percent', 'ban', 'circle-x', 'notebook-pen', 'scroll-text', 'lock', 'lock-open', 'smartphone-nfc', 'landmark',
    // Options du marchand, étiquettes, import (phase 2b)
    'barcode', 'upload', 'download', 'file-spreadsheet', 'hash', 'coins', 'package-minus', 'circle-alert', 'calendar-x', 'undo-dot', 'list-tree', 'badge-percent',
    // Fidélité
    'qr-code', 'scan-qr-code', 'refresh-cw', 'id-card',
];

/** Contenu du SVG (formes Lucide), sans l'enveloppe ni le commentaire de licence. */
function inner(svg) {
    return svg.replace(/<!--[\s\S]*?-->/g, '').replace(/^[\s\S]*?<svg[^>]*>/, '').replace(/<\/svg>\s*$/, '')
        .replace(/\s*\n\s*/g, '').replace(/\s+\/>/g, '/>').trim();
}

const dir = require.resolve('lucide-static/package.json').replace(/package\.json$/, 'icons/');
const out = {};
for (const name of UI) out[name] = inner(readFileSync(`${dir}${name}.svg`, 'utf8'));

writeFileSync(new URL('resources/js/builder/ui-icons.json', root), `${JSON.stringify(out, null, 0)}\n`);
console.log(`${Object.keys(out).length} icônes d'interface écrites.`);
