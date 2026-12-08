// Caisse hors ligne : ce que l'appareil garde (IndexedDB) et l'envoi des ventes au retour du réseau.
// Deux bases : « cache » (catalogue, clients), effacée à la déconnexion, et « queue » (ventes faites
// sans connexion), vidée seulement quand le serveur a enregistré chaque vente. Une vente porte son
// identifiant : renvoyée deux fois, elle n'est comptée qu'une fois.
const CACHE = 'gp-pos-cache';
const QUEUE = 'gp-pos-queue';
const PENDING = 'gp-pos-pending';

function open(name) {
    return new Promise((resolve, reject) => {
        const request = indexedDB.open(name, 1);
        request.onupgradeneeded = () => request.result.createObjectStore('items');
        request.onsuccess = () => resolve(request.result);
        request.onerror = () => reject(request.error);
    });
}

async function run(name, mode, action) {
    const db = await open(name);
    try {
        return await new Promise((resolve, reject) => {
            const tx = db.transaction('items', mode);
            const request = action(tx.objectStore('items'));
            // Écriture : attendre la fin de la transaction, la vente est alors vraiment sur le disque.
            tx.oncomplete = () => resolve(request.result);
            tx.onerror = () => reject(tx.error);
            tx.onabort = () => reject(tx.error);
        });
    } finally {
        db.close();
    }
}

export const readCache = (key) => run(CACHE, 'readonly', (s) => s.get(key)).catch(() => undefined);
export const writeCache = (key, value) => run(CACHE, 'readwrite', (s) => s.put(value, key)).catch(() => undefined);

export async function readQueue() {
    const items = await run(QUEUE, 'readonly', (s) => s.getAll());
    return items.sort((a, b) => a.soldAt - b.soldAt);
}

/** Nombre de ventes en attente par session, lu par l'écran de clôture (registers/session.blade.php). */
async function count() {
    const pending = {};
    (await readQueue()).forEach((e) => { pending[e.sessionId] = (pending[e.sessionId] || 0) + 1; });
    localStorage.setItem(PENDING, JSON.stringify(pending));
}

export async function saveSale(entry) {
    await run(QUEUE, 'readwrite', (s) => s.put(entry, entry.uuid));
    await count();
}

export async function removeSale(uuid) {
    await run(QUEUE, 'readwrite', (s) => s.delete(uuid));
    await count();
}

/** Numéro du ticket provisoire : session, appareil (deux caractères) et rang, par exemple H12-K7-004. */
export function nextRef(sessionId) {
    let device = localStorage.getItem('gp-pos-device');
    if (!device) {
        const letters = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        device = [...crypto.getRandomValues(new Uint8Array(2))].map((b) => letters[b % letters.length]).join('');
        localStorage.setItem('gp-pos-device', device);
    }
    const key = `gp-pos-rank-${sessionId}`;
    const rank = Number(localStorage.getItem(key) || 0) + 1;
    localStorage.setItem(key, String(rank));
    return `H${sessionId}-${device}-${String(rank).padStart(3, '0')}`;
}

/** Catalogue moins les quantités vendues (lignes d'un panier ou d'une vente gardée). */
export function without(catalog, lines) {
    const used = new Map();
    lines.forEach((l) => used.set(l.productId, (used.get(l.productId) || 0) + l.units));
    return catalog.map((p) => (p.track_stock && used.has(p.id) ? { ...p, stock: Math.round((p.stock - used.get(p.id)) * 1000) / 1000 } : p));
}

/** Pas de réponse utile du serveur : réseau coupé, trop lent, serveur en panne ou session expirée. */
export const unreachable = (error) => !error.status || [401, 502, 503, 504].includes(error.status);

/**
 * Envoie les ventes gardées, de la plus ancienne à la plus récente. Une vente refusée reste avec son
 * message et n'empêche pas les suivantes. `send(entry)` fait l'envoi ; un seul onglet envoie à la fois.
 */
export async function flush(send) {
    const work = async () => {
        let sent = 0;
        for (const entry of await readQueue()) {
            try {
                await send(entry);
                await removeSale(entry.uuid);
                sent += 1;
            } catch (error) {
                if (unreachable(error) || error.status === 419 || error.status === 429) throw error;
                await saveSale({ ...entry, error: error.message });
            }
        }
        return sent;
    };
    if (!navigator.locks) return work();
    return navigator.locks.request('gp-pos-flush', { ifAvailable: true }, (lock) => (lock ? work() : 0));
}

/** La page de la caisse est-elle déjà sur l'appareil ? */
export async function isKept() {
    try { return (await (await caches.open('gp-pos-page')).keys()).length > 0 && Boolean(navigator.serviceWorker?.controller); } catch { return false; }
}

/** Garde la page et ses fichiers sur l'appareil (public/pos-sw.js). Rend false si le navigateur ne le permet pas. */
export async function install({ worker, page }) {
    if (!('serviceWorker' in navigator) || !window.indexedDB) return false;
    navigator.storage?.persist?.().catch(() => {});
    await navigator.serviceWorker.register(worker, { scope: new URL(page).pathname });
    const registration = await navigator.serviceWorker.ready;
    const files = new Set([...document.querySelectorAll('script[src], link[href]')].map((el) => el.src || el.href));
    performance.getEntriesByType('resource').forEach((entry) => files.add(entry.name));
    registration.active.postMessage({ type: 'keep', page, files: [...files].filter((f) => f.includes('/build/assets/')) });
    return true;
}
