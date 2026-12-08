// Caisse hors ligne (option « offline » de la boutique) : garde la page de la caisse, ses fichiers et
// les photos déjà vues pour l'ouvrir sans connexion. Enregistré par resources/js/pos/offline.js avec
// la seule adresse de la caisse comme portée ; les données et les ventes sont gardées par la caisse.
const PAGE = 'gp-pos-page';
const FILES = 'gp-pos-files';
const PHOTOS = 'gp-pos-photos';
const MAX_PHOTOS = 400;
const PATIENCE = 6000; // connexion trop lente : la page gardée s'ouvre

const posPath = new URL(self.registration.scope).pathname.replace(/\/$/, '');

self.addEventListener('install', () => self.skipWaiting());
self.addEventListener('activate', (event) => event.waitUntil(self.clients.claim()));

/** Ne garde que la caisse ouverte : ni la connexion, ni le choix de la caisse. Rend les fichiers qu'elle cite. */
async function keepPage(response) {
    const cache = await caches.open(PAGE);
    const html = response.ok && !response.redirected ? await response.clone().text() : '';
    if (html.includes('id="gp-boot"')) {
        await cache.put(posPath, response.clone());
        return [...html.matchAll(/(?:src|href)="([^"]*\/build\/assets\/[^"]+)"/g)].map((m) => new URL(m[1], self.location.origin).href);
    }
    if (response.status < 500) await cache.delete(posPath);
    return [];
}

async function page(request) {
    const kept = await (await caches.open(PAGE)).match(posPath);
    const network = fetch(request).then(async (response) => {
        // Serveur en panne : la page gardée vaut mieux qu'une erreur.
        if (response.status >= 500 && kept) return kept;
        if (response.type !== 'opaqueredirect') await keepPage(response);
        return response;
    });
    if (!kept) return network;
    network.catch(() => {});
    return Promise.race([
        network.catch(() => kept),
        new Promise((resolve) => { setTimeout(() => resolve(kept), PATIENCE); }),
    ]);
}

async function fromCache(name, request, max = 0) {
    const cache = await caches.open(name);
    const kept = await cache.match(request);
    if (kept) return kept;
    const response = await fetch(request);
    if (response.ok && response.type === 'basic') {
        await cache.put(request, response.clone());
        if (max) {
            const keys = await cache.keys();
            await Promise.all(keys.slice(0, Math.max(0, keys.length - max)).map((key) => cache.delete(key)));
        }
    }
    return response;
}

self.addEventListener('fetch', (event) => {
    const { request } = event;
    const url = new URL(request.url);
    if (request.method !== 'GET' || url.origin !== self.location.origin) return;
    if (request.mode === 'navigate') {
        if (url.pathname.replace(/\/$/, '') === posPath) event.respondWith(page(request));
        return;
    }
    if (url.pathname.includes('/build/assets/')) event.respondWith(fromCache(FILES, request));
    else if (request.destination === 'image') event.respondWith(fromCache(PHOTOS, request, MAX_PHOTOS));
});

// La caisse ouverte envoie la liste de ses fichiers : ils sont gardés, les anciens sont effacés.
self.addEventListener('message', (event) => {
    if (event.data?.type !== 'keep') return;
    event.waitUntil((async () => {
        const named = await keepPage(await fetch(event.data.page, { credentials: 'same-origin' }));
        const files = [...new Set([...event.data.files, ...named])].filter((file) => new URL(file).origin === self.location.origin);
        const cache = await caches.open(FILES);
        await Promise.all(files.map(async (file) => {
            if (await cache.match(file)) return;
            const response = await fetch(file);
            if (response.ok) await cache.put(file, response);
        }));
        if (files.length) {
            const keys = await cache.keys();
            await Promise.all(keys.filter((key) => /\.(js|css)$/.test(key.url) && !files.includes(key.url)).map((key) => cache.delete(key)));
        }
        if (named.length) event.source?.postMessage({ type: 'kept' });
    })().catch(() => {}));
});
