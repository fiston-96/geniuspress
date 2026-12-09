// Caisse : catalogue (recherche, code-barres, catégories), panier, client, remise, règlements
// multiples, monnaie rendue, vente à crédit, ticket. Une vente porte un identifiant créé ici :
// si la connexion coupe, on renvoie la même vente sans risque de doublon. Avec l'option « caisse hors
// ligne », la vente est gardée sur l'appareil et envoyée au retour du réseau (offline.js).
import { useCallback, useEffect, useMemo, useRef, useState } from 'react';
import { t } from '../builder/i18n';
import { IconButton, UiIcon } from '../builder/ui';
import { roundTo, totals, uuid } from './calc';
import { CardCamera, PointsForm, cardCode, useCameraSupport } from './loyalty';
import { flush, install, isKept, nextRef, readCache, readQueue, removeSale, saveSale, unreachable, without, writeCache } from './offline';
import Pending from './Pending';
import { catalogPrice, listFor, reprice } from './pricing';
import { printTicket } from './ticket';

const METHOD_ICONS = { cash: 'banknote', mobile_money: 'smartphone', card: 'credit-card', transfer: 'landmark', cheque: 'file-text', other: 'wallet' };

function useMoney(boot) {
    return useMemo(() => {
        const f = new Intl.NumberFormat(boot.locale, { style: 'currency', currency: boot.currency, minimumFractionDigits: boot.decimals, maximumFractionDigits: boot.decimals });
        const q = new Intl.NumberFormat(boot.locale, { maximumFractionDigits: 3 });
        return { format: (v) => f.format(v || 0), qty: (v) => q.format(v || 0), round: (v) => roundTo(v, boot.decimals) };
    }, [boot]);
}

async function request(url, { method = 'GET', body, csrf, timeout } = {}) {
    const res = await fetch(url, {
        method, credentials: 'same-origin', signal: timeout && AbortSignal.timeout ? AbortSignal.timeout(timeout) : undefined,
        headers: { Accept: 'application/json', ...(body ? { 'Content-Type': 'application/json' } : {}), ...(csrf ? { 'X-CSRF-TOKEN': csrf } : {}) },
        body: body ? JSON.stringify(body) : undefined,
    });
    let data = null;
    try { data = await res.json(); } catch { data = null; }
    if (!res.ok) {
        const message = data?.message || (data?.errors ? Object.values(data.errors).flat()[0] : null) || t('Erreur du serveur (:status).', { status: res.status });
        const error = new Error(message);
        error.status = res.status;
        throw error;
    }
    return data;
}

/** Fenêtre modale simple (Échap ferme). */
function Modal({ title, onClose, children, wide = false }) {
    useEffect(() => {
        const key = (e) => { if (e.key === 'Escape') onClose(); };
        window.addEventListener('keydown', key);
        return () => window.removeEventListener('keydown', key);
    }, [onClose]);
    return (
        <div className="fixed inset-0 z-50 grid place-items-center bg-night/50 p-4" role="dialog" aria-modal="true" aria-label={title} onMouseDown={(e) => { if (e.target === e.currentTarget) onClose(); }}>
            <div className={`max-h-[92vh] w-full overflow-auto rounded-2xl bg-white shadow-2xl ${wide ? 'max-w-3xl' : 'max-w-lg'}`}>
                <div className="flex items-center justify-between border-b border-line px-5 py-3">
                    <h2 className="text-base font-semibold text-night">{title}</h2>
                    <IconButton icon="x" label={t('Fermer')} onClick={onClose} className="h-8 w-8 text-slate-500 hover:bg-paper" />
                </div>
                <div className="p-5">{children}</div>
            </div>
        </div>
    );
}

export default function Pos({ boot }) {
    const money = useMoney(boot);
    const { settings, urls, session, user } = boot;
    const loyalty = useMemo(() => boot.loyalty && {
        ...boot.loyalty,
        label: new Intl.NumberFormat(boot.locale, { style: 'currency', currency: boot.currency, minimumFractionDigits: boot.decimals, maximumFractionDigits: 4 }).format(boot.loyalty.value),
    }, [boot]);
    const storageKey = `gp-pos-${session.id}`;
    const [catalog, setCatalog] = useState([]);
    const [loading, setLoading] = useState(true);
    const [query, setQuery] = useState('');
    const [remote, setRemote] = useState(null);
    const [category, setCategory] = useState(null);
    const [cart, setCart] = useState(() => ({ id: uuid(), lines: [], customer: null, discount: 0, points: 0, invoice: false, note: '' }));
    const [parked, setParked] = useState(() => { try { return JSON.parse(localStorage.getItem(`${storageKey}-parked`) || '[]'); } catch { return []; } });
    const [modal, setModal] = useState(null); // 'pay' | 'customer' | 'discount' | 'points' | 'parked' | {line} | {receipt}
    const [toast, setToast] = useState(null);
    const [online, setOnline] = useState(navigator.onLine);
    const [queue, setQueue] = useState([]); // ventes gardées sur l'appareil
    const [login, setLogin] = useState(false); // session expirée pendant la coupure
    const [ready, setReady] = useState(false); // page gardée : la caisse s'ouvre sans connexion
    const [outdated, setOutdated] = useState(false);
    const syncing = useRef(false);
    const wasOffline = useRef(!navigator.onLine);
    const searchRef = useRef(null);

    const notify = useCallback((message, tone = 'error') => {
        setToast({ message, tone });
        window.clearTimeout(notify.timer);
        notify.timer = window.setTimeout(() => setToast(null), 4500);
    }, []);

    // Catalogue du magasin (jusqu'à 1 000 produits gardés ici ; au-delà, recherche sur le serveur).
    const loadCatalog = useCallback(async () => {
        try {
            const items = await request(urls.products);
            // Ventes pas encore envoyées : leur marchandise est déjà sortie.
            const waiting = boot.offline ? (await readQueue()).filter((e) => e.locationId === session.location_id).flatMap((e) => e.lines) : [];
            setCatalog(without(items, waiting));
        } catch (e) {
            const kept = boot.offline && unreachable(e) ? await readCache('catalog') : null;
            if (kept?.location === session.location_id) { setCatalog(kept.items); setOnline(false); } else notify(e.message);
        } finally {
            setLoading(false);
        }
    }, [urls.products, notify, boot.offline, session.location_id]);
    useEffect(() => { loadCatalog(); }, [loadCatalog]);
    useEffect(() => { if (boot.offline && catalog.length) writeCache('catalog', { location: session.location_id, items: catalog }); }, [catalog, boot.offline, session.location_id]);

    // Connexion vérifiée auprès du serveur, jeton renouvelé, ventes gardées envoyées.
    const sync = useCallback(async () => {
        if (!boot.offline || syncing.current) return;
        syncing.current = true;
        try {
            const state = await request(boot.offline.ping, { timeout: 15000 });
            boot.csrf = state.csrf;
            setOutdated(state.user !== user.id || state.session !== session.id);
            const sent = await flush((e) => request(urls.sale, {
                method: 'POST', csrf: boot.csrf, timeout: 30000,
                body: { ...e.body, offline: { ...e.offline, age: Math.max(0, Math.round((Date.now() - e.soldAt) / 1000)) } },
            }));
            setOnline(true);
            setLogin(false);
            if (sent) notify(t(':count vente(s) hors ligne enregistrée(s).', { count: sent }), 'ok');
            if (sent || wasOffline.current) {
                loadCatalog();
                request(boot.offline.customers).then((items) => writeCache('customers', items)).catch(() => {});
            }
            wasOffline.current = false;
        } catch (e) {
            if (unreachable(e)) {
                wasOffline.current = true;
                setOnline(false);
                setLogin(e.status === 401);
            } else notify(e.message);
        } finally {
            setQueue(await readQueue().catch(() => []));
            syncing.current = false;
        }
    }, [boot, user.id, session.id, urls.sale, notify, loadCatalog]);
    useEffect(() => {
        if (!boot.offline) return undefined;
        const kept = (e) => { if (e.data?.type === 'kept') setReady(true); };
        navigator.serviceWorker?.addEventListener('message', kept);
        isKept().then((yes) => { if (yes) setReady(true); });
        install(boot.offline).catch(() => {});
        wasOffline.current = true; // premier passage : clients à garder
        sync();
        return () => navigator.serviceWorker?.removeEventListener('message', kept);
    }, [boot.offline, sync]);
    const waiting = queue.some((e) => !e.error);
    useEffect(() => {
        if (!boot.offline || (online && !waiting)) return undefined;
        const timer = setInterval(sync, 20000);
        return () => clearInterval(timer);
    }, [boot.offline, online, waiting, sync]);

    useEffect(() => {
        const on = () => (boot.offline ? sync() : setOnline(true));
        const off = () => { wasOffline.current = true; setOnline(false); };
        window.addEventListener('online', on);
        window.addEventListener('offline', off);
        return () => { window.removeEventListener('online', on); window.removeEventListener('offline', off); };
    }, [boot.offline, sync]);
    useEffect(() => { localStorage.setItem(`${storageKey}-parked`, JSON.stringify(parked)); }, [parked, storageKey]);

    const big = catalog.length >= boot.catalog_limit && online;
    useEffect(() => {
        if (!big || query.trim().length < 2) { setRemote(null); return undefined; }
        const timer = setTimeout(async () => {
            try {
                const url = new URL(urls.products, window.location.origin);
                url.searchParams.set('q', query.trim());
                setRemote(await request(url));
            } catch (e) { notify(e.message); }
        }, 250);
        return () => clearTimeout(timer);
    }, [big, query, urls.products, notify]);

    const visible = useMemo(() => {
        const q = query.trim().toLowerCase();
        const source = remote ?? catalog;
        return source.filter((p) => (category === null || p.category_id === category)
            && (!q || p.name.toLowerCase().includes(q) || (p.sku || '').toLowerCase() === q || p.barcode === query.trim()
                || p.packagings.some((k) => k.barcode === query.trim()))).slice(0, 120);
    }, [catalog, remote, query, category]);

    const usedCategories = useMemo(() => boot.categories.filter((c) => catalog.some((p) => p.category_id === c.id)), [boot.categories, catalog]);

    // Quantité déjà dans le panier (en unités de base) pour un produit.
    const inCart = (productId, lines = cart.lines) => lines.filter((l) => l.product.id === productId).reduce((a, l) => a + l.quantity * l.factor, 0);

    const addProduct = useCallback((product, packaging = null) => {
        const key = uuid();
        let opened = key;
        setCart((c) => {
            const factor = packaging ? packaging.quantity : 1;
            if (product.track_stock && !settings.negative_stock && inCart(product.id, c.lines) + factor > product.stock + 1e-9) {
                notify(t('Stock insuffisant pour « :product » : :available disponible(s).', { product: product.name, available: money.qty(product.stock) }));
                return c;
            }
            const existing = c.lines.find((l) => l.product.id === product.id && (l.packaging?.id ?? null) === (packaging?.id ?? null) && !l.priceChanged);
            if (existing) {
                opened = existing.key;
                return { ...c, lines: c.lines.map((l) => (l === existing ? { ...l, quantity: roundTo(l.quantity + 1, 3) } : l)) };
            }
            return {
                ...c,
                lines: [...c.lines, {
                    key, product, packaging, factor, quantity: 1, unitPrice: packaging ? packaging.price : product.price,
                    discount: 0, taxRate: product.tax_rate, priceChanged: false, serials: [],
                }],
            };
        });
        // Produit à numéro de série : la saisie s'ouvre aussitôt (lecteur ou clavier).
        if (product.serials) setTimeout(() => setModal({ line: opened }), 0);
    }, [settings.negative_stock, money, notify]); // eslint-disable-line react-hooks/exhaustive-deps

    // Client choisi : les points utilisés par le précédent sont oubliés.
    const pickCustomer = useCallback((customer) => setCart((c) => ({ ...c, customer, points: c.customer?.id === customer?.id ? c.points : 0, invoice: customer ? c.invoice : false })), []);

    // Carte de fidélité scannée dans la recherche de produits : le client est choisi aussitôt.
    const scanCard = async (code) => {
        setQuery('');
        try {
            const customer = await findByCard(boot, code);
            pickCustomer(customer);
            notify(t(':name a :points points', { name: customer.name, points: money.qty(customer.points) }), 'ok');
        } catch (e) { notify(e.message); }
    };

    // Lecteur de code-barres ou « Entrée » : code exact (produit ou conditionnement), sinon résultat unique.
    // Produit dont le code-barres (ou celui d'un conditionnement) ou la référence est exactement « code ».
    const exactMatch = (source, code) => {
        for (const p of source) {
            const pack = p.packagings.find((k) => k.barcode && k.barcode === code);
            if (pack) return [p, pack];
            if ((p.barcode && p.barcode === code) || (p.sku && p.sku.toLowerCase() === code.toLowerCase())) return [p, null];
        }
        return null;
    };

    const onSearchKey = async (e) => {
        if (e.key !== 'Enter') return;
        e.preventDefault();
        const code = query.trim();
        if (!code) return;
        const card = cardCode(loyalty, code);
        if (card) { scanCard(card); return; }
        const found = exactMatch(remote ?? catalog, code) ?? (remote ? exactMatch(catalog, code) : null);
        if (found) { addProduct(found[0], found[1]); setQuery(''); return; }
        if (visible.length === 1) { addProduct(visible[0]); setQuery(''); return; }
        // Grand catalogue : la caisse n'en garde qu'une partie. Le lecteur tape plus vite que la recherche
        // différée : le code est demandé tout de suite au serveur avant de répondre « aucun produit ».
        if (big) {
            try {
                const url = new URL(urls.products, window.location.origin);
                url.searchParams.set('q', code);
                const match = exactMatch(await request(url), code);
                if (match) { addProduct(match[0], match[1]); setQuery(''); return; }
            } catch (err) { notify(err.message); return; }
        }
        notify(t('Aucun produit pour « :code ».', { code }));
    };

    // Tarif du client : prix des lignes recalculés quand le client ou une quantité change.
    const priceList = listFor(boot.pricing, cart.customer);
    useEffect(() => {
        setCart((c) => {
            const lines = reprice(c.lines, listFor(boot.pricing, c.customer), boot.decimals);
            return lines === c.lines ? c : { ...c, lines };
        });
    }, [cart.lines, cart.customer, boot.pricing, boot.decimals]);

    const updateLine = (key, changes) => setCart((c) => ({ ...c, lines: c.lines.map((l) => (l.key === key ? { ...l, ...changes } : l)) }));
    const removeLine = (key) => setCart((c) => ({ ...c, lines: c.lines.filter((l) => l.key !== key) }));
    const setQuantity = (line, quantity) => {
        const q = roundTo(Math.max(0, quantity), 3);
        if (q <= 0) { removeLine(line.key); return; }
        if (line.product.track_stock && !settings.negative_stock) {
            const others = inCart(line.product.id) - line.quantity * line.factor;
            if (others + q * line.factor > line.product.stock + 1e-9) {
                notify(t('Stock insuffisant pour « :product » : :available disponible(s).', { product: line.product.name, available: money.qty(line.product.stock) }));
                return;
            }
        }
        updateLine(line.key, { quantity: q });
    };

    const totalsOf = useCallback((c) => totals(c.lines, c.discount, settings.prices_include_tax, boot.decimals,
        loyalty && online && c.customer ? { points: Math.min(c.points || 0, c.customer.points || 0), value: loyalty.value } : null), [loyalty, online, settings.prices_include_tax, boot.decimals]);
    const calc = useMemo(() => totalsOf(cart), [cart, totalsOf]);
    const maxPoints = loyalty && online && cart.customer && cart.customer.points >= loyalty.min ? Math.max(0, Math.min(cart.customer.points, calc.maxPoints)) : 0;
    const overDiscount = !user.manager && calc.rows.some((row, i) => {
        const gross = cart.lines[i].quantity * cart.lines[i].unitPrice;
        return gross > 0 && ((row.discount - row.points) / gross) * 100 > settings.max_discount + 0.001;
    });

    // Encaisser : chaque produit à numéro de série a un numéro par unité.
    const pay = () => {
        const missing = cart.lines.find((l) => l.product.serials && (l.serials?.length ?? 0) !== Math.round(l.quantity * l.factor));
        if (missing) {
            notify(t('« :product » : saisissez :count numéro(s) de série.', { product: missing.product.name, count: Math.round(missing.quantity * missing.factor) }));
            setModal({ line: missing.key });
            return;
        }
        setModal('pay');
    };

    const newCart = () => setCart({ id: uuid(), lines: [], customer: null, discount: 0, points: 0, invoice: false, note: '' });
    const park = () => {
        if (!cart.lines.length) return;
        setParked((p) => [...p, { ...cart, parkedAt: new Date().toISOString() }]);
        newCart();
        notify(t('Vente mise en attente.'), 'ok');
    };
    const resume = (entry) => {
        if (cart.lines.length) setParked((p) => [...p.filter((x) => x.id !== entry.id), { ...cart, parkedAt: new Date().toISOString() }]);
        else setParked((p) => p.filter((x) => x.id !== entry.id));
        setCart({ ...entry });
        setModal(null);
    };

    // Raccourcis : F2 recherche, F4 client, F8 attente, F9 encaisser.
    useEffect(() => {
        const key = (e) => {
            if (modal) return;
            if (e.key === 'F2') { e.preventDefault(); searchRef.current?.focus(); }
            if (e.key === 'F4') { e.preventDefault(); setModal('customer'); }
            if (e.key === 'F8') { e.preventDefault(); park(); }
            if (e.key === 'F9' && cart.lines.length) { e.preventDefault(); pay(); }
        };
        window.addEventListener('keydown', key);
        return () => window.removeEventListener('keydown', key);
    });
    useEffect(() => { if (!modal) searchRef.current?.focus(); }, [modal]);

    // Vente sans connexion : gardée sur l'appareil avec le prix encaissé, l'heure et un ticket provisoire.
    const keepSale = async (body, { payments, change, changeOut, changeCurrency, left }) => {
        if (body.points) throw Object.assign(new Error(t('Les points ne peuvent pas être utilisés sans connexion : le total a été recalculé.')), { status: 1 });
        const { customer } = cart;
        if (left > 0.004 && !user.manager && customer?.credit_limit !== null) {
            const owed = customer.balance + queue.filter((e) => e.body.customer_id === customer.id).reduce((a, e) => a + e.due, 0);
            if (owed + left > customer.credit_limit + 0.004) throw Object.assign(new Error(t('Plafond de crédit de :name dépassé.', { name: customer.name })), { status: 1 });
        }
        const show = (v, currency) => (currency && currency !== boot.currency ? new Intl.NumberFormat(boot.locale, { style: 'currency', currency }).format(v) : money.format(v));
        const label = (l) => `${l.product.name}${l.packaging ? ` — ${l.packaging.name}` : ''}`;
        const soldAt = Date.now();
        const ref = nextRef(session.id);
        const entry = {
            uuid: body.uuid, ref, soldAt, sessionId: session.id, locationId: session.location_id, seller: user.name, total: calc.total, due: left, error: null,
            lines: cart.lines.map((l) => ({ productId: l.product.id, units: l.quantity * l.factor })),
            body: { ...body, lines: body.lines.map((l, i) => ({ ...l, unit_price: cart.lines[i].unitPrice, label: label(cart.lines[i]), tax_rate: cart.lines[i].taxRate })) },
            offline: { ref, session_id: session.id, seller_id: user.id, rate: boot.second?.rate ?? null, total: calc.total },
            ticket: {
                date: new Date(soldAt).toLocaleString(boot.locale, { dateStyle: 'short', timeStyle: 'short' }), customer: customer?.name ?? null,
                lines: cart.lines.map((l, i) => ({
                    label: label(l), total: money.format(calc.rows[i].total),
                    detail: `${money.qty(l.quantity)} × ${money.format(l.unitPrice)}${calc.rows[i].discount > 0 ? ` − ${money.format(calc.rows[i].discount)}` : ''}`,
                })),
                discount: calc.discount > 0 ? money.format(calc.discount) : null, tax: money.format(calc.tax), total: money.format(calc.total),
                payments: payments.filter((p) => p.amount > 0).map((p) => ({ label: boot.methods[p.method], amount: show(p.amount, p.currency) })),
                change: change > 0 ? show(changeOut, changeCurrency) : null, due: left > 0.004 ? money.format(left) : null,
            },
        };
        try { await saveSale(entry); } catch { throw Object.assign(new Error(t('Cet appareil ne peut pas garder la vente : elle n’est pas enregistrée.')), { status: 1 }); }
        setQueue(await readQueue());
        return { number: ref, total: calc.total, change, change_out: changeOut, change_currency: changeCurrency ?? boot.currency, currency: boot.currency, due: left, entry };
    };

    const submit = async (payment) => {
        const { payments, forceCredit, changeCurrency = null } = payment;
        const body = {
            uuid: cart.id, customer_id: cart.customer?.id ?? null, invoice: cart.invoice, force_credit: forceCredit,
            discount: cart.discount || 0, points: calc.points || 0, note: cart.note || null,
            lines: cart.lines.map((l) => ({
                product_id: l.product.id, packaging_id: l.packaging?.id ?? null, quantity: l.quantity, discount: l.discount || 0,
                ...(l.priceChanged ? { unit_price: l.unitPrice } : {}),
                ...(l.product.serials ? { serials: l.serials ?? [] } : {}),
            })),
            payments: payments.filter((p) => p.amount > 0).map((p) => ({ method: p.method, amount: p.amount, currency: p.currency || null, reference: p.reference || null })),
            change_currency: changeCurrency,
        };
        let result;
        if (!boot.offline) result = await request(urls.sale, { method: 'POST', body, csrf: boot.csrf });
        else if (!online) result = await keepSale(body, payment);
        else {
            const send = () => request(urls.sale, { method: 'POST', body, csrf: boot.csrf, timeout: 20000 });
            try {
                result = await send().catch(async (e) => {
                    if (e.status !== 419) throw e;
                    boot.csrf = (await request(boot.offline.ping, { timeout: 10000 })).csrf;
                    return send();
                });
            } catch (e) {
                // Réponse perdue : le même identifiant est gardé, la vente ne sera pas comptée deux fois.
                if (!unreachable(e)) throw e;
                wasOffline.current = true;
                setOnline(false);
                setLogin(e.status === 401);
                result = await keepSale(body, payment);
            }
        }
        // Stock du catalogue mis à jour sans recharger.
        const sold = cart.lines.map((l) => ({ productId: l.product.id, units: l.quantity * l.factor }));
        setCatalog((list) => without(list, sold));
        newCart();
        setModal({ receipt: result });
    };

    const print = (url) => {
        const win = window.open(url, 'gp-ticket', 'width=420,height=680');
        if (!win) window.location.href = url;
    };

    // Autres écrans : ils demandent une connexion ; la clôture attend l'envoi des ventes gardées.
    const leave = (e, closing = false) => {
        if (!boot.offline) return;
        if (closing && queue.length) {
            e.preventDefault();
            notify(t('Envoyez d’abord les ventes hors ligne : elles doivent entrer dans cette caisse.'));
            setModal('queue');
        } else if (!online) {
            e.preventDefault();
            notify(t('Cet écran demande une connexion.'));
        }
    };

    const fullscreen = () => {
        if (document.fullscreenElement) document.exitFullscreen?.();
        else document.documentElement.requestFullscreen?.().catch(() => {});
    };

    return (
        <div className="flex h-screen flex-col bg-paper text-night">
            <header className="flex h-14 shrink-0 items-center gap-1 border-b border-line bg-white px-3 sm:gap-3 sm:px-4">
                <UiIcon name="store" className="h-5 w-5 text-brand-600" />
                <div className="min-w-0 flex-1 truncate text-sm">
                    <span className="font-semibold">{boot.shop.name}</span>
                    <span className="hidden text-slate-500 sm:inline"> · {session.location} · {session.register} · {user.name}</span>
                </div>
                {!online && <span className={`rounded-full px-2 py-0.5 text-xs font-medium ${boot.offline ? 'bg-amber-50 text-amber-800' : 'bg-red-50 text-red-700'}`}>{t('Hors ligne')}</span>}
                {boot.offline && (
                    <span className="relative">
                        <IconButton icon="cloud-upload" label={t('Ventes hors ligne à envoyer')} onClick={() => setModal('queue')} className="h-9 w-9 text-slate-600 hover:bg-paper" />
                        {queue.length > 0 && <span className={`pointer-events-none absolute -right-1 -top-1 grid h-4 min-w-4 place-items-center rounded-full px-1 text-[10px] font-semibold text-white ${queue.some((e) => e.error) ? 'bg-red-700' : 'bg-amber-700'}`}>{queue.length}</span>}
                    </span>
                )}
                <span className="relative">
                    <IconButton icon="circle-pause" label={t('Ventes en attente')} onClick={() => setModal('parked')} className="h-9 w-9 text-slate-600 hover:bg-paper" />
                    {parked.length > 0 && <span className="pointer-events-none absolute -right-1 -top-1 grid h-4 min-w-4 place-items-center rounded-full bg-brand-600 px-1 text-[10px] font-semibold text-white">{parked.length}</span>}
                </span>
                {urls.sales && <a href={urls.sales} onClick={leave} title={t('Ventes')} aria-label={t('Ventes')} className="grid h-9 w-9 place-items-center rounded-md text-slate-600 hover:bg-paper"><UiIcon name="receipt" /></a>}
                <a href={urls.session} onClick={(e) => leave(e, true)} title={t('Session de caisse et clôture')} aria-label={t('Session de caisse et clôture')} className="grid h-9 w-9 place-items-center rounded-md text-slate-600 hover:bg-paper"><UiIcon name="calculator" /></a>
                <IconButton icon="maximize" label={t('Plein écran')} onClick={fullscreen} className="h-9 w-9 max-sm:hidden text-slate-600 hover:bg-paper" />
                <a href={urls.exit} onClick={leave} title={t('Quitter la caisse')} aria-label={t('Quitter la caisse')} className="grid h-9 w-9 place-items-center rounded-md text-slate-600 hover:bg-paper"><UiIcon name="log-out" /></a>
            </header>
            {outdated && (
                <p className="flex shrink-0 items-center justify-center gap-2 bg-amber-50 px-3 py-2 text-center text-sm text-amber-800" role="status">
                    {t('La caisse ou l’utilisateur a changé depuis l’ouverture de cette page.')}
                    <IconButton icon="refresh-cw" label={t('Recharger la caisse')} onClick={() => window.location.reload()} className="h-8 w-8 hover:bg-amber-100" />
                </p>
            )}

            <div className="flex min-h-0 flex-1 flex-col lg:flex-row">
                {/* Catalogue */}
                <section className="flex min-h-[12rem] min-w-0 flex-1 flex-col lg:min-h-0">
                    <div className="space-y-3 border-b border-line bg-white p-3">
                        <div className="relative">
                            <UiIcon name="scan-barcode" className="pointer-events-none absolute left-3 top-1/2 h-5 w-5 -translate-y-1/2 text-slate-400" />
                            <input ref={searchRef} type="search" value={query} onChange={(e) => setQuery(e.target.value)} onKeyDown={onSearchKey} autoFocus
                                placeholder={loyalty ? t('Nom, référence, code-barres ou carte client… (F2)') : t('Nom, référence ou code-barres… (F2)')} aria-label={t('Rechercher un produit')}
                                className="w-full rounded-xl border border-line py-3 pl-11 pr-3 text-base focus:border-brand-600 focus:outline-none" />
                        </div>
                        {usedCategories.length > 0 && (
                            <div className="flex gap-2 overflow-x-auto pb-1">
                                <button type="button" onClick={() => setCategory(null)} className={`shrink-0 rounded-full px-3 py-1.5 text-sm ${category === null ? 'bg-night text-white' : 'bg-paper text-slate-700 hover:bg-line'}`}>{t('Tout')}</button>
                                {usedCategories.map((c) => (
                                    <button key={c.id} type="button" onClick={() => setCategory(c.id)} className={`shrink-0 rounded-full px-3 py-1.5 text-sm ${category === c.id ? 'bg-night text-white' : 'bg-paper text-slate-700 hover:bg-line'}`}>{c.name}</button>
                                ))}
                            </div>
                        )}
                    </div>
                    <div className="min-h-0 flex-1 overflow-y-auto p-3">
                        {loading ? <p className="p-6 text-center text-sm text-slate-500">{t('Chargement du catalogue…')}</p>
                            : visible.length === 0 ? <p className="p-6 text-center text-sm text-slate-500">{t('Aucun produit trouvé.')}</p>
                                : (
                                    <div className="grid grid-cols-2 gap-3 sm:grid-cols-3 xl:grid-cols-4 2xl:grid-cols-5">
                                        {visible.map((p) => {
                                            const out = p.track_stock && p.stock - inCart(p.id) <= 0;
                                            return (
                                                <div key={p.id} className={`flex flex-col overflow-hidden rounded-xl border border-line bg-white ${out && !settings.negative_stock ? 'opacity-50' : ''}`}>
                                                    <button type="button" onClick={() => addProduct(p)} className="flex flex-1 flex-col text-left hover:bg-paper/60">
                                                        {p.image ? <img src={p.image} alt="" className="h-24 w-full object-cover" loading="lazy" />
                                                            : <div className="grid h-24 w-full place-items-center bg-paper text-2xl font-semibold text-slate-400">{p.name.slice(0, 1).toUpperCase()}</div>}
                                                        <span className="px-3 pt-2 text-sm font-medium leading-snug">{p.name}</span>
                                                        <span className="mt-auto flex items-baseline justify-between gap-2 px-3 pb-2 pt-1">
                                                            <span className="text-sm font-semibold">{money.format(p.price)}</span>
                                                            {p.track_stock && <span className={`text-xs ${out ? 'text-red-700' : 'text-slate-500'}`}>{money.qty(p.stock)} {p.unit}</span>}
                                                        </span>
                                                    </button>
                                                    {p.packagings.length > 0 && (
                                                        <div className="flex flex-wrap gap-1 border-t border-line p-2">
                                                            {p.packagings.map((k) => (
                                                                <button key={k.id} type="button" onClick={() => addProduct(p, k)} title={`${k.name} · ${money.format(k.price)}`}
                                                                    className="rounded-md bg-paper px-2 py-1 text-xs text-slate-700 hover:bg-line">{k.name}</button>
                                                            ))}
                                                        </div>
                                                    )}
                                                </div>
                                            );
                                        })}
                                    </div>
                                )}
                    </div>
                </section>

                {/* Panier */}
                <aside className="flex max-h-[55vh] min-h-0 w-full shrink-0 flex-col border-t border-line bg-white lg:max-h-none lg:w-[26rem] lg:border-l lg:border-t-0">
                    <div className="flex items-center gap-2 border-b border-line p-3">
                        <button type="button" onClick={() => setModal('customer')} className="flex min-w-0 flex-1 items-center gap-2 rounded-lg border border-line px-3 py-2 text-left text-sm hover:bg-paper" title={t('Choisir le client (F4)')}>
                            <UiIcon name={cart.customer ? 'user-check' : 'user-search'} className="h-4 w-4 shrink-0 text-slate-500" />
                            <span className="min-w-0 flex-1 truncate">{cart.customer ? cart.customer.name : t('Client de passage')}</span>
                            {priceList && <span className="shrink-0 rounded-full bg-brand-50 px-2 py-0.5 text-xs text-brand-700" title={t('Tarif appliqué')}>{priceList.name}</span>}
                            {cart.customer?.balance > 0 && <span className="shrink-0 text-xs text-red-700">{t('doit :amount', { amount: money.format(cart.customer.balance) })}</span>}
                        </button>
                        {cart.customer && <IconButton icon="user-x" label={t('Retirer le client')} onClick={() => pickCustomer(null)} className="h-9 w-9 text-slate-500 hover:bg-paper" />}
                    </div>

                    <div className="min-h-0 flex-1 overflow-y-auto">
                        {cart.lines.length === 0 ? (
                            <div className="grid h-full place-items-center p-6 text-center text-sm text-slate-500">
                                <div><UiIcon name="shopping-cart" className="mx-auto mb-2 h-8 w-8 text-slate-300" />{t('Panier vide. Touchez un produit ou scannez un code-barres.')}</div>
                            </div>
                        ) : (
                            <ul className="divide-y divide-line">
                                {cart.lines.map((l, i) => (
                                    <li key={l.key} className="px-3 py-2.5">
                                        <div className="flex items-start gap-2">
                                            <button type="button" onClick={() => setModal({ line: l.key })} className="min-w-0 flex-1 text-left">
                                                <span className="block truncate text-sm font-medium">{l.product.name}{l.packaging ? ` — ${l.packaging.name}` : ''}</span>
                                                <span className="block text-xs text-slate-500">
                                                    {money.format(l.unitPrice)}{l.priceChanged ? ` (${t('prix modifié')})` : ''}{calc.rows[i]?.discount - calc.rows[i]?.points > 0.0001 ? ` · ${t('remise')} ${money.format(calc.rows[i].discount - calc.rows[i].points)}` : ''}
                                                </span>
                                            </button>
                                            <span className="shrink-0 text-sm font-semibold tabular-nums">{money.format(calc.rows[i]?.total)}</span>
                                        </div>
                                        <div className="mt-1.5 flex items-center gap-1">
                                            <IconButton icon="minus" label={t('Retirer un')} onClick={() => setQuantity(l, l.quantity - 1)} className="h-8 w-8 rounded-lg border border-line text-slate-600 hover:bg-paper" />
                                            <input type="number" value={l.quantity} min="0" step="any" onChange={(e) => setQuantity(l, parseFloat(e.target.value) || 0)} aria-label={t('Quantité')}
                                                className="h-8 w-20 rounded-lg border border-line px-2 text-center text-sm tabular-nums" />
                                            <IconButton icon="plus" label={t('Ajouter un')} onClick={() => setQuantity(l, l.quantity + 1)} className="h-8 w-8 rounded-lg border border-line text-slate-600 hover:bg-paper" />
                                            <span className="ml-1 text-xs text-slate-500">{l.packaging ? l.packaging.name : l.product.unit}</span>
                                            <IconButton icon="trash-2" label={t('Retirer la ligne')} onClick={() => removeLine(l.key)} className="ml-auto h-8 w-8 text-slate-400 hover:bg-red-50 hover:text-red-700" />
                                        </div>
                                    </li>
                                ))}
                            </ul>
                        )}
                    </div>

                    <div className="space-y-1 border-t border-line p-3 text-sm">
                        <div className="flex justify-between text-slate-600"><span>{t('Sous-total')}</span><span className="tabular-nums">{money.format(calc.gross)}</span></div>
                        <button type="button" onClick={() => setModal('discount')} className="flex w-full justify-between text-slate-600 hover:text-night" disabled={!cart.lines.length}>
                            <span className="inline-flex items-center gap-1"><UiIcon name="percent" className="h-3.5 w-3.5" />{t('Remises')}</span><span className="tabular-nums">{calc.discount > 0 ? `− ${money.format(calc.discount)}` : '—'}</span>
                        </button>
                        {loyalty && online && cart.customer && (
                            <button type="button" onClick={() => setModal('points')} disabled={!maxPoints} className="flex w-full justify-between gap-3 text-slate-600 hover:text-night disabled:hover:text-slate-600">
                                <span className="inline-flex min-w-0 items-center gap-1"><UiIcon name="gift" className="h-3.5 w-3.5 shrink-0" /><span className="truncate">{t('Points fidélité')} ({money.qty(cart.customer.points)})</span></span>
                                <span className="shrink-0 tabular-nums">{calc.pointsDiscount > 0 ? `− ${money.format(calc.pointsDiscount)}` : maxPoints ? t('Utiliser') : cart.customer.points > 0 && cart.customer.points < loyalty.min ? t('dès :min points', { min: money.qty(loyalty.min) }) : '—'}</span>
                            </button>
                        )}
                        <div className="flex justify-between text-slate-600"><span>{settings.prices_include_tax ? t('Dont taxes') : t('Taxes')}</span><span className="tabular-nums">{money.format(calc.tax)}</span></div>
                        <div className="flex justify-between pt-1 text-xl font-semibold"><span>{t('Total')}</span><span className="tabular-nums">{money.format(calc.total)}</span></div>
                        {overDiscount && <p className="text-xs text-red-700">{t('Remise au-delà de :max % : un gérant doit valider la vente.', { max: settings.max_discount })}</p>}
                        <div className="flex gap-2 pt-2">
                            <IconButton icon="circle-pause" label={t('Mettre en attente')} shortcut="F8" onClick={park} disabled={!cart.lines.length} className="h-12 w-12 rounded-xl border border-line text-slate-600 hover:bg-paper" />
                            <IconButton icon="trash-2" label={t('Vider le panier')} onClick={() => { if (window.confirm(t('Vider le panier ?'))) newCart(); }} disabled={!cart.lines.length} className="h-12 w-12 rounded-xl border border-line text-slate-600 hover:bg-red-50 hover:text-red-700" />
                            <button type="button" onClick={pay} disabled={!cart.lines.length || overDiscount}
                                className="flex h-12 flex-1 items-center justify-center gap-2 rounded-xl bg-brand-600 text-base font-semibold text-white hover:bg-brand-700 disabled:opacity-40">
                                <UiIcon name="hand-coins" className="h-5 w-5" />{t('Encaisser')} <span className="tabular-nums">{money.format(calc.total)}</span>
                            </button>
                        </div>
                    </div>
                </aside>
            </div>

            {toast && (
                <div role="status" className={`fixed bottom-4 left-1/2 z-[60] -translate-x-1/2 rounded-xl px-4 py-3 text-sm font-medium shadow-lg ${toast.tone === 'ok' ? 'bg-night text-white' : 'bg-red-700 text-white'}`}>{toast.message}</div>
            )}

            {(modal === 'customer' || modal === 'customer-pay') && <CustomerModal boot={boot} money={money} online={online || !boot.offline} onClose={() => setModal(modal === 'customer-pay' ? 'pay' : null)}
                onPick={(c) => { pickCustomer(c); setModal(modal === 'customer-pay' ? 'pay' : null); }} />}
            {modal === 'discount' && <DiscountModal money={money} total={calc.gross} value={cart.discount} max={user.manager ? null : settings.max_discount} onClose={() => setModal(null)} onSave={(v) => { setCart((c) => ({ ...c, discount: v })); setModal(null); }} />}
            {modal === 'points' && cart.customer && (
                <Modal title={t('Utiliser les points')} onClose={() => setModal(null)}>
                    <PointsForm loyalty={loyalty} money={money} customer={cart.customer} max={maxPoints} value={calc.points} onSave={(points) => { setCart((c) => ({ ...c, points })); setModal(null); }} />
                </Modal>
            )}
            {modal === 'queue' && (
                <Modal title={t('Ventes hors ligne à envoyer')} onClose={() => setModal(null)}>
                    <Pending boot={boot} money={money} queue={queue} online={online} login={login} ready={ready} onSend={sync} onPrint={(e) => printTicket(boot.shop, e)}
                        onForce={async (e) => { await saveSale({ ...e, error: null, body: { ...e.body, force_credit: true } }); await sync(); }}
                        onRemove={async (e) => { await removeSale(e.uuid); setQueue(await readQueue()); }} />
                </Modal>
            )}
            {modal === 'parked' && (
                <Modal title={t('Ventes en attente')} onClose={() => setModal(null)}>
                    {parked.length === 0 ? <p className="text-sm text-slate-500">{t('Aucune vente en attente.')}</p> : (
                        <ul className="divide-y divide-line">
                            {parked.map((p) => (
                                <li key={p.id} className="flex items-center gap-3 py-2.5 text-sm">
                                    <div className="min-w-0 flex-1">
                                        <p className="font-medium">{p.customer?.name ?? t('Client de passage')}</p>
                                        <p className="text-xs text-slate-500">{new Date(p.parkedAt).toLocaleTimeString(boot.locale, { hour: '2-digit', minute: '2-digit' })} · {t(':count article(s)', { count: p.lines.length })} · {money.format(totalsOf(p).total)}</p>
                                    </div>
                                    <button type="button" onClick={() => resume(p)} className="rounded-lg bg-night px-3 py-1.5 text-sm font-medium text-white">{t('Reprendre')}</button>
                                    <IconButton icon="trash-2" label={t('Supprimer')} onClick={() => { if (window.confirm(t('Supprimer cette vente en attente ?'))) setParked((x) => x.filter((y) => y.id !== p.id)); }} className="h-8 w-8 text-slate-400 hover:bg-red-50 hover:text-red-700" />
                                </li>
                            ))}
                        </ul>
                    )}
                </Modal>
            )}
            {modal?.line && (() => {
                const line = cart.lines.find((l) => l.key === modal.line);
                return line ? <LineModal line={line} money={money} manager={user.manager} maxDiscount={settings.max_discount} onClose={() => setModal(null)}
                    onSave={(changes) => { updateLine(line.key, changes); setModal(null); }} /> : null;
            })()}
            {modal === 'pay' && <PayModal boot={boot} money={money} cart={cart} total={calc.total} onClose={() => setModal(null)} onSubmit={submit}
                onInvoice={(invoice) => setCart((c) => ({ ...c, invoice }))} onCustomer={() => setModal('customer-pay')} />}
            {modal?.receipt && <ReceiptModal money={money} receipt={modal.receipt} onPrint={() => (modal.receipt.entry ? printTicket(boot.shop, modal.receipt.entry) : print(modal.receipt.print))} onClose={() => setModal(null)} />}
        </div>
    );
}

/** Client d'une carte scannée. */
async function findByCard(boot, code) {
    const url = new URL(boot.urls.customers, window.location.origin);
    url.searchParams.set('q', code);
    const found = await request(url);
    if (found.length !== 1) throw new Error(t('Carte inconnue ou remplacée.'));
    return found[0];
}

function CustomerModal({ boot, money, online, onClose, onPick }) {
    const camera = useCameraSupport(Boolean(boot.loyalty && online));
    const [scanning, setScanning] = useState(false);
    const pickCard = async (code) => {
        setScanning(false);
        setError(null);
        try { onPick(await findByCard(boot, code)); } catch (e) { setQ(''); setError(e.message); }
    };
    const [q, setQ] = useState('');
    const [items, setItems] = useState([]);
    const [creating, setCreating] = useState(false);
    const [form, setForm] = useState({ name: '', phone: '' });
    const [error, setError] = useState(null);
    useEffect(() => {
        const timer = setTimeout(async () => {
            // Sans connexion : clients gardés sur l'appareil.
            const local = async () => {
                const words = q.trim().toLowerCase();
                const kept = (await readCache('customers')) ?? [];
                setItems(kept.filter((c) => !words || c.name.toLowerCase().includes(words) || (c.phone || '').includes(words)).slice(0, 15));
            };
            if (!online) { await local(); return; }
            try {
                const url = new URL(boot.urls.customers, window.location.origin);
                url.searchParams.set('q', q.trim());
                setItems(await request(url));
            } catch (e) {
                if (boot.offline && unreachable(e)) await local();
                else setError(e.message);
            }
        }, q ? 200 : 0);
        return () => clearTimeout(timer);
    }, [q, boot.urls.customers, boot.offline, online]);
    const create = async (e) => {
        e.preventDefault();
        try {
            onPick(await request(boot.urls.customer, { method: 'POST', body: form, csrf: boot.csrf }));
        } catch (err) { setError(err.message); }
    };
    return (
        <Modal title={t('Client')} onClose={onClose}>
            {creating ? (
                <form onSubmit={create} className="space-y-3">
                    <label className="block text-sm font-medium">{t('Nom')}
                        <input autoFocus required maxLength={150} value={form.name} onChange={(e) => setForm({ ...form, name: e.target.value })} className="mt-1 block w-full rounded-lg border border-line px-3 py-2 text-sm font-normal" />
                    </label>
                    <label className="block text-sm font-medium">{t('Téléphone')}
                        <input maxLength={40} value={form.phone} onChange={(e) => setForm({ ...form, phone: e.target.value })} className="mt-1 block w-full rounded-lg border border-line px-3 py-2 text-sm font-normal" />
                    </label>
                    {error && <p className="text-sm text-red-700">{error}</p>}
                    <div className="flex gap-2">
                        <button type="button" onClick={() => setCreating(false)} className="rounded-lg border border-line px-4 py-2 text-sm">{t('Retour')}</button>
                        <button className="flex-1 rounded-lg bg-brand-600 px-4 py-2 text-sm font-semibold text-white">{t('Créer le client')}</button>
                    </div>
                </form>
            ) : (
                <>
                    <div className="flex gap-2">
                        <input autoFocus type="search" value={q} onChange={(e) => { setQ(e.target.value); setError(null); }} placeholder={boot.loyalty ? t('Nom, téléphone, e-mail ou carte') : t('Nom, téléphone ou e-mail')} aria-label={t('Rechercher un client')}
                            onKeyDown={(e) => { const code = e.key === 'Enter' && cardCode(boot.loyalty, q); if (code) { e.preventDefault(); pickCard(code); } }}
                            className="min-w-0 flex-1 rounded-lg border border-line px-3 py-2 text-sm" />
                        {camera && <IconButton icon="scan-qr-code" label={t('Scanner la carte avec l’appareil photo')} onClick={() => setScanning((s) => !s)} className="h-10 w-10 rounded-lg border border-line text-slate-600 hover:bg-paper" />}
                        <IconButton icon="user-plus" disabled={!online} label={online ? t('Nouveau client') : t('Nouveau client : connexion nécessaire')} onClick={() => { setForm({ name: q, phone: '' }); setCreating(true); }} className="h-10 w-10 rounded-lg border border-line text-slate-600 hover:bg-paper" />
                    </div>
                    {scanning && <CardCamera loyalty={boot.loyalty} onCode={pickCard} />}
                    {error && <p className="mt-2 text-sm text-red-700">{error}</p>}
                    <ul className="mt-3 max-h-80 divide-y divide-line overflow-y-auto">
                        {items.map((c) => (
                            <li key={c.id}>
                                <button type="button" onClick={() => onPick(c)} className="flex w-full items-center justify-between gap-3 px-2 py-2.5 text-left text-sm hover:bg-paper">
                                    <span className="min-w-0"><span className="block truncate font-medium">{c.name}</span><span className="block text-xs text-slate-500">{c.phone || c.email || ''}</span></span>
                                    {boot.loyalty && c.points > 0 && <span className="ml-auto shrink-0 text-xs text-slate-500">{t(':points points', { points: money.qty(c.points) })}</span>}
                                    {c.balance > 0 && <span className="shrink-0 text-xs text-red-700">{t('doit :amount', { amount: money.format(c.balance) })}</span>}
                                    {c.balance < 0 && <span className="shrink-0 text-xs text-emerald-700">{t('avance :amount', { amount: money.format(-c.balance) })}</span>}
                                </button>
                            </li>
                        ))}
                        {items.length === 0 && <li className="px-2 py-4 text-center text-sm text-slate-500">{t('Aucun client trouvé.')}</li>}
                    </ul>
                </>
            )}
        </Modal>
    );
}

function DiscountModal({ money, total, value, max, onClose, onSave }) {
    const [mode, setMode] = useState('amount');
    const [input, setInput] = useState(value ? String(value) : '');
    const amount = mode === 'percent' ? money.round((total * (parseFloat(input) || 0)) / 100) : money.round(parseFloat(input) || 0);
    const tooHigh = max !== null && total > 0 && (amount / total) * 100 > max + 0.001;
    return (
        <Modal title={t('Remise sur le panier')} onClose={onClose}>
            <div className="flex gap-2">
                <div className="flex rounded-lg border border-line p-0.5 text-sm">
                    <button type="button" onClick={() => setMode('amount')} className={`rounded-md px-3 py-1.5 ${mode === 'amount' ? 'bg-night text-white' : ''}`}>{t('Montant')}</button>
                    <button type="button" onClick={() => setMode('percent')} className={`rounded-md px-3 py-1.5 ${mode === 'percent' ? 'bg-night text-white' : ''}`}>%</button>
                </div>
                <input autoFocus type="number" min="0" step="0.01" value={input} onChange={(e) => setInput(e.target.value)} aria-label={t('Remise')}
                    className="min-w-0 flex-1 rounded-lg border border-line px-3 py-2 text-right text-lg tabular-nums" />
            </div>
            <p className="mt-3 text-sm text-slate-600">{t('Remise')} : <strong>{money.format(amount)}</strong> · {t('Total après remise')} : <strong>{money.format(Math.max(0, total - amount))}</strong></p>
            {tooHigh && <p className="mt-2 text-sm text-red-700">{t('Au plus :max % sans accord du gérant.', { max })}</p>}
            <div className="mt-4 flex gap-2">
                <button type="button" onClick={() => onSave(0)} className="rounded-lg border border-line px-4 py-2 text-sm">{t('Sans remise')}</button>
                <button type="button" disabled={tooHigh} onClick={() => onSave(amount)} className="flex-1 rounded-lg bg-brand-600 px-4 py-2 text-sm font-semibold text-white disabled:opacity-40">{t('Appliquer')}</button>
            </div>
        </Modal>
    );
}

function LineModal({ line, money, manager, maxDiscount, onClose, onSave }) {
    const [price, setPrice] = useState(String(line.unitPrice));
    const [discount, setDiscount] = useState(line.discount ? String(line.discount) : '');
    const gross = line.quantity * (parseFloat(price) || 0);
    const d = money.round(parseFloat(discount) || 0);
    const tooHigh = !manager && gross > 0 && (d / gross) * 100 > maxDiscount + 0.001;
    const catalog = catalogPrice(line.product, line.packaging);
    const [serials, setSerials] = useState((line.serials ?? []).join('\n'));
    const serialList = [...new Set(serials.split(/[\r\n,;]+/).map((x) => x.trim()).filter(Boolean))];
    const needed = Math.round(line.quantity * line.factor);
    return (
        <Modal title={`${line.product.name}${line.packaging ? ` — ${line.packaging.name}` : ''}`} onClose={onClose}>
            <div className="grid grid-cols-2 gap-3">
                <label className="block text-sm font-medium">{t('Prix unitaire')}
                    <input type="number" min="0" step="0.01" value={price} readOnly={!manager} onChange={(e) => setPrice(e.target.value)}
                        className={`mt-1 block w-full rounded-lg border border-line px-3 py-2 text-right text-base font-normal tabular-nums ${manager ? '' : 'bg-paper'}`} />
                    {!manager && <span className="mt-1 block text-xs font-normal text-slate-500">{t('Seul un gérant change un prix.')}</span>}
                </label>
                <label className="block text-sm font-medium">{t('Remise sur la ligne')}
                    <input autoFocus={!line.product.serials} type="number" min="0" step="0.01" value={discount} onChange={(e) => setDiscount(e.target.value)}
                        className="mt-1 block w-full rounded-lg border border-line px-3 py-2 text-right text-base font-normal tabular-nums" />
                </label>
            </div>
            {line.product.serials && (
                <label className="mt-3 block text-sm font-medium">{t('Numéros de série')} <span className={`font-normal ${serialList.length === needed ? 'text-emerald-700' : 'text-slate-500'}`}>({serialList.length} / {needed})</span>
                    <textarea autoFocus rows={Math.min(6, Math.max(2, needed))} value={serials} onChange={(e) => setSerials(e.target.value)} placeholder={t('Un numéro par ligne (lecteur de code-barres)')}
                        className="mt-1 block w-full rounded-lg border border-line px-3 py-2 font-mono text-sm font-normal" />
                </label>
            )}
            {tooHigh && <p className="mt-2 text-sm text-red-700">{t('Au plus :max % sans accord du gérant.', { max: maxDiscount })}</p>}
            <button type="button" disabled={tooHigh} onClick={() => {
                const p = money.round(parseFloat(price) || 0);
                onSave({ unitPrice: p, discount: d, priceChanged: Math.abs(p - catalog) >= 0.005, serials: serialList });
            }} className="mt-4 w-full rounded-lg bg-brand-600 px-4 py-2.5 text-sm font-semibold text-white disabled:opacity-40">{t('Appliquer')}</button>
        </Modal>
    );
}

function PayModal({ boot, money, cart, total, onClose, onSubmit, onInvoice, onCustomer }) {
    const methods = Object.entries(boot.methods);
    // Double devise : montant saisi dans la devise choisie, converti au taux du jour.
    const second = boot.second;
    const [currency, setCurrency] = useState(null); // null : devise de la boutique
    const [changeCurrency, setChangeCurrency] = useState(null);
    const fx = useMemo(() => second && new Intl.NumberFormat(boot.locale, { style: 'currency', currency: second.code, minimumFractionDigits: second.decimals, maximumFractionDigits: second.decimals }), [second, boot.locale]);
    const toMain = (v, cur = currency) => (cur ? money.round(v / second.rate) : money.round(v));
    const fromMain = (v, cur = currency) => (cur ? roundTo(v * second.rate, second.decimals) : money.round(v));
    const show = (v, cur) => (cur ? fx.format(v || 0) : money.format(v));
    const [payments, setPayments] = useState([]);
    const [method, setMethod] = useState('cash');
    const [amount, setAmount] = useState(String(total));
    const [reference, setReference] = useState('');
    const [forceCredit, setForceCredit] = useState(false);
    const [busy, setBusy] = useState(false);
    const [error, setError] = useState(null);
    const inputRef = useRef(null);

    const added = money.round(payments.reduce((a, p) => a + p.main, 0));
    const remaining = money.round(Math.max(0, total - added));
    // Le montant saisi mais pas encore ajouté compte déjà dans le reçu affiché (il est ajouté à la validation).
    const typed = remaining > 0 ? toMain(parseFloat(amount) || 0) : 0;
    const tendered = money.round(added + typed);
    const left = money.round(Math.max(0, total - tendered));
    const cashIn = payments.filter((p) => p.method === 'cash').reduce((a, p) => a + p.main, 0) + (method === 'cash' ? typed : 0);
    const change = money.round(Math.max(0, tendered - total));
    const tooMuch = change > cashIn + 0.004;
    const credit = left > 0.004;

    useEffect(() => { setAmount(remaining > 0 ? String(fromMain(remaining)) : ''); }, [remaining, currency]); // eslint-disable-line react-hooks/exhaustive-deps
    useEffect(() => { inputRef.current?.focus(); inputRef.current?.select(); }, [method, currency]);

    const entry = (value) => {
        const v = currency ? roundTo(value || 0, second.decimals) : money.round(value || 0);
        return { method, amount: v, currency, main: toMain(v), reference: reference.trim() };
    };
    const add = (value = parseFloat(amount)) => {
        const p = entry(value);
        if (p.amount <= 0) return;
        setPayments((list) => [...list, p]);
        setReference('');
    };
    // Billets ronds proposés pour un paiement en espèces (dans la devise saisie).
    const quick = useMemo(() => {
        const due = fromMain(remaining || total);
        const steps = [1, 5, 10, 20, 50, 100, 500, 1000, 5000, 10000, 20000, 50000];
        const out = new Set([due]);
        steps.forEach((s) => { const v = Math.ceil(due / s) * s; if (v > due && v < due * 3 + s) out.add(v); });
        return [...out].sort((a, b) => a - b).slice(0, 5);
    }, [remaining, total, currency]); // eslint-disable-line react-hooks/exhaustive-deps

    const validate = async () => {
        if (busy) return;
        setError(null);
        // Montant saisi mais pas encore ajouté : on l'ajoute.
        let list = payments;
        const pending = entry(parseFloat(amount));
        if (pending.amount > 0 && remaining > 0) list = [...payments, pending];
        const paid = list.reduce((a, p) => a + p.main, 0);
        if (paid + 0.004 < total && !cart.customer) { setPayments(list); setError(t('Une vente non réglée en totalité demande un client (vente à crédit).')); return; }
        setBusy(true);
        try {
            const currencyOut = change > 0 ? changeCurrency : null;
            await onSubmit({ payments: list, forceCredit, changeCurrency: currencyOut, change, changeOut: fromMain(change, currencyOut), left: money.round(Math.max(0, total - paid)) });
        } catch (e) {
            setPayments(list);
            setError(e.status ? e.message : t('Connexion impossible : la vente n’est pas enregistrée. Réessayez, elle ne sera pas comptée deux fois.'));
        } finally {
            setBusy(false);
        }
    };

    return (
        <Modal title={t('Encaissement')} onClose={busy ? () => {} : onClose} wide>
            <div className="grid gap-5 md:grid-cols-[minmax(0,1fr)_16rem]">
                <div className="min-w-0 space-y-4">
                    <div className="grid grid-cols-3 gap-2">
                        {methods.map(([key, label]) => (
                            <button key={key} type="button" onClick={() => setMethod(key)} className={`flex flex-col items-center gap-1 rounded-xl border px-2 py-3 text-xs font-medium ${method === key ? 'border-brand-600 bg-brand-600/10 text-night' : 'border-line text-slate-600 hover:bg-paper'}`}>
                                <UiIcon name={METHOD_ICONS[key] || 'wallet'} className="h-5 w-5" />{label}
                            </button>
                        ))}
                    </div>
                    {second && (
                        <div className="flex gap-1 rounded-xl bg-paper p-1 text-sm font-medium" role="group" aria-label={t('Devise reçue')}>
                            {[null, second.code].map((c) => (
                                <button key={c ?? 'main'} type="button" onClick={() => setCurrency(c)} aria-pressed={currency === c}
                                    className={`flex-1 rounded-lg px-3 py-1.5 ${currency === c ? 'bg-white text-night shadow-sm' : 'text-slate-500'}`}>{c ?? boot.currency}</button>
                            ))}
                        </div>
                    )}
                    {currency && <p className="text-xs text-slate-500">{t('Taux : 1 :main = :rate :foreign', { main: boot.currency, rate: second.rate, foreign: second.code })} · {t('À payer')} : {show(fromMain(remaining), currency)}</p>}
                    <div className="flex gap-2">
                        <input ref={inputRef} type="number" min="0" step="0.01" value={amount} onChange={(e) => setAmount(e.target.value)} aria-label={t('Montant reçu')}
                            onKeyDown={(e) => { if (e.key === 'Enter') { e.preventDefault(); if (remaining > 0 && parseFloat(amount) > 0) add(); else validate(); } }}
                            className="min-w-0 flex-1 rounded-xl border border-line px-4 py-3 text-right text-2xl font-semibold tabular-nums" />
                        <button type="button" onClick={() => add()} className="rounded-xl border border-line px-4 text-sm font-medium hover:bg-paper">{t('Ajouter')}</button>
                    </div>
                    {method === 'cash' ? (
                        <div className="flex flex-wrap gap-2">
                            {quick.map((v) => <button key={v} type="button" onClick={() => add(v)} className="rounded-lg bg-paper px-3 py-2 text-sm font-medium tabular-nums hover:bg-line">{show(v, currency)}</button>)}
                        </div>
                    ) : (
                        <input value={reference} onChange={(e) => setReference(e.target.value)} maxLength={80} placeholder={t('Référence (n° de transaction…)')} aria-label={t('Référence')}
                            className="w-full rounded-lg border border-line px-3 py-2 text-sm" />
                    )}
                    {payments.length > 0 && (
                        <ul className="divide-y divide-line rounded-xl border border-line text-sm">
                            {payments.map((p, i) => (
                                <li key={i} className="flex items-center justify-between gap-2 px-3 py-2">
                                    <span>{boot.methods[p.method]}{p.reference ? ` · ${p.reference}` : ''}</span>
                                    <span className="flex items-center gap-1"><span className="tabular-nums">{show(p.amount, p.currency)}</span>
                                        <IconButton icon="x" label={t('Retirer')} onClick={() => setPayments((l) => l.filter((_, j) => j !== i))} className="h-7 w-7 text-slate-400 hover:text-red-700" /></span>
                                </li>
                            ))}
                        </ul>
                    )}
                </div>
                <div className="space-y-3 rounded-xl bg-paper p-4">
                    <div className="flex justify-between text-sm"><span>{t('Total')}</span><span className="font-semibold tabular-nums">{money.format(total)}</span></div>
                    <div className="flex justify-between text-sm"><span>{t('Reçu')}</span><span className="tabular-nums">{money.format(tendered)}</span></div>
                    {credit
                        ? <div className="flex justify-between text-lg font-semibold text-red-700"><span>{t('Reste')}</span><span className="tabular-nums">{money.format(left)}</span></div>
                        : <div className="flex justify-between text-2xl font-semibold text-emerald-700"><span>{t('Rendu')}</span><span className="tabular-nums">{show(fromMain(change, changeCurrency), changeCurrency)}</span></div>}
                    {second && change > 0 && (
                        <div className="flex gap-1 rounded-lg bg-white p-1 text-xs font-medium" role="group" aria-label={t('Devise de la monnaie rendue')}>
                            {[null, second.code].map((c) => (
                                <button key={c ?? 'main'} type="button" onClick={() => setChangeCurrency(c)} aria-pressed={changeCurrency === c}
                                    className={`flex-1 rounded-md px-2 py-1 ${changeCurrency === c ? 'bg-brand-600 text-white' : 'text-slate-500'}`}>{t('Rendre en :currency', { currency: c ?? boot.currency })}</button>
                            ))}
                        </div>
                    )}
                    {tooMuch && <p className="text-xs text-red-700">{t('Le montant reçu dépasse le total : seule une partie en espèces peut être rendue.')}</p>}
                    <div className="space-y-2 border-t border-line pt-3 text-sm">
                        <button type="button" onClick={onCustomer} className="flex w-full items-center gap-2 text-left hover:underline">
                            <UiIcon name={cart.customer ? 'user-check' : 'user-search'} className="h-4 w-4" /><span className="truncate">{cart.customer?.name ?? t('Choisir un client')}</span>
                        </button>
                        {credit && cart.customer && <p className="text-xs text-slate-600">{t('Le reste sera ajouté à la dette du client.')}</p>}
                        <label className={`flex items-center gap-2 ${cart.customer ? '' : 'opacity-50'}`}><input type="checkbox" checked={cart.invoice} disabled={!cart.customer} onChange={(e) => onInvoice(e.target.checked)} />{t('Faire une facture')}</label>
                        {boot.user.manager && credit && <label className="flex items-center gap-2"><input type="checkbox" checked={forceCredit} onChange={(e) => setForceCredit(e.target.checked)} />{t('Accepter au-delà du plafond')}</label>}
                    </div>
                    {error && <p className="rounded-lg bg-red-50 p-2 text-sm text-red-700" role="alert">{error}</p>}
                    <button type="button" onClick={validate} disabled={busy || tooMuch}
                        className="flex h-12 w-full items-center justify-center gap-2 rounded-xl bg-brand-600 text-base font-semibold text-white hover:bg-brand-700 disabled:opacity-40">
                        <UiIcon name="check" className="h-5 w-5" />{busy ? t('Enregistrement…') : credit ? t('Valider à crédit') : t('Valider la vente')}
                    </button>
                </div>
            </div>
        </Modal>
    );
}

function ReceiptModal({ money, receipt, onPrint, onClose }) {
    useEffect(() => {
        const key = (e) => { if (e.key === 'Enter') { e.preventDefault(); onClose(); } };
        window.addEventListener('keydown', key);
        return () => window.removeEventListener('keydown', key);
    }, [onClose]);
    return (
        <Modal title={receipt.entry ? t('Vente gardée sur cet appareil') : t('Vente enregistrée')} onClose={onClose}>
            <div className="text-center">
                <UiIcon name={receipt.entry ? 'cloud-upload' : 'circle-check'} className={`mx-auto h-12 w-12 ${receipt.entry ? 'text-amber-700' : 'text-emerald-600'}`} />
                {receipt.entry && <p className="mt-2 text-sm text-amber-800">{t('Elle sera envoyée dès que la connexion revient.')}</p>}
                <p className="mt-2 text-sm text-slate-500">{receipt.number}</p>
                <p className="text-3xl font-semibold tabular-nums">{money.format(receipt.total)}</p>
                {receipt.change > 0 && <p className="mt-3 text-xl font-semibold text-emerald-700">{t('Rendu')} : {receipt.change_currency && receipt.change_currency !== receipt.currency
                    ? new Intl.NumberFormat(undefined, { style: 'currency', currency: receipt.change_currency }).format(receipt.change_out)
                    : money.format(receipt.change)}</p>}
                {receipt.loyalty && (
                    <p className="mt-3 inline-flex items-center gap-2 rounded-full bg-paper px-3 py-1 text-sm text-slate-700"><UiIcon name="gift" className="h-4 w-4" />
                        {receipt.loyalty.earned > 0 && <span>{t(':points points gagnés', { points: money.qty(receipt.loyalty.earned) })} ·</span>}
                        <span>{t('solde :points', { points: money.qty(receipt.loyalty.balance) })}</span>
                    </p>
                )}
                {receipt.due > 0 && <p className="mt-3 text-base font-medium text-red-700">{t('Reste dû par le client')} : {money.format(receipt.due)}</p>}
            </div>
            <div className="mt-6 flex gap-2">
                <button type="button" onClick={onPrint} className="flex flex-1 items-center justify-center gap-2 rounded-xl border border-line px-4 py-3 text-sm font-medium hover:bg-paper"><UiIcon name="printer" />{t('Imprimer le ticket')}</button>
                <button type="button" autoFocus onClick={onClose} className="flex-1 rounded-xl bg-brand-600 px-4 py-3 text-sm font-semibold text-white hover:bg-brand-700">{t('Nouvelle vente')}</button>
            </div>
        </Modal>
    );
}
