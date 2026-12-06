// Prix d'une ligne selon le tarif du client — miroir de App\Commerce\Pricing::price.
// Prix fixé pour le produit, son conditionnement ou son modèle (variantes), au plus grand palier
// atteint (le produit lui-même avant son modèle) ; sinon la remise du tarif ; sinon le catalogue.
import { roundTo } from './calc';

/** Tarif du client (actif), sinon le tarif par défaut ; null sans l'option. */
export function listFor(pricing, customer) {
    if (!pricing) return null;
    const own = customer?.price_list_id ? pricing.lists[customer.price_list_id] : null;
    return own || (pricing.default_id ? pricing.lists[pricing.default_id] ?? null : null);
}

export function catalogPrice(product, packaging) {
    return packaging ? packaging.price : product.price;
}

/** quantity : dans l'unité de la ligne (conditionnement compris). */
export function priceOf(product, packaging, quantity, list, decimals) {
    const catalog = catalogPrice(product, packaging);
    if (!list) return catalog;
    const own = list.items.filter((i) => i.product_id === product.id && (i.packaging_id ? i.packaging_id === (packaging?.id ?? null) : !packaging));
    const parent = product.parent_id && !packaging ? list.items.filter((i) => i.product_id === product.parent_id && !i.packaging_id) : [];
    const item = [...own, ...parent]
        .filter((i) => i.min_quantity <= quantity + 0.0005)
        .sort((a, b) => ((b.product_id === product.id) - (a.product_id === product.id)) || (b.min_quantity - a.min_quantity))[0];
    if (item) return item.price;
    if (list.discount > 0) return roundTo(catalog * (1 - list.discount / 100), decimals);
    return catalog;
}

/** Lignes repassées au prix du tarif (sauf prix changé par un gérant) ; même tableau si rien ne change. */
export function reprice(lines, list, decimals) {
    let changed = false;
    const next = lines.map((l) => {
        if (l.priceChanged) return l;
        const price = priceOf(l.product, l.packaging, l.quantity, list, decimals);
        if (Math.abs(price - l.unitPrice) < 0.0005) return l;
        changed = true;
        return { ...l, unitPrice: price };
    });
    return changed ? next : lines;
}
