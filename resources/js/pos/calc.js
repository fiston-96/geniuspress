// Calculs de la caisse : miroir de App\Commerce\Sales (amounts, remise globale au prorata).
// Indicatifs : le serveur recalcule tout à la validation.

export function roundTo(value, decimals) {
    const f = 10 ** decimals;
    return Math.round((value + Number.EPSILON) * f) / f;
}

/** Montants d'une ligne : { ht, tax, total }, taxe extraite (prix TTC) ou ajoutée (prix HT). */
export function amounts(quantity, unitPrice, discount, rate, inclusive, decimals) {
    const r = (v) => roundTo(v, decimals);
    const net = Math.max(0, r(r(quantity * unitPrice) - discount));
    if (inclusive) {
        const tax = rate > 0 ? r(net - net / (1 + rate / 100)) : 0;
        return { ht: r(net - tax), tax, total: net };
    }
    const tax = r((net * rate) / 100);
    return { ht: net, tax, total: r(net + tax) };
}

/** Totaux du panier, remise globale répartie au prorata du montant de chaque ligne. */
export function totals(lines, globalDiscount, inclusive, decimals) {
    const r = (v) => roundTo(v, decimals);
    const nets = lines.map((l) => Math.max(0, r(l.quantity * l.unitPrice) - l.discount));
    const sum = nets.reduce((a, b) => a + b, 0);
    const global = Math.min(r(Math.max(0, globalDiscount || 0)), sum);
    let left = global;
    let ht = 0;
    let tax = 0;
    let total = 0;
    let discount = 0;
    const rows = lines.map((l, i) => {
        let share = i === lines.length - 1 ? left : r(sum > 0 ? (global * nets[i]) / sum : 0);
        share = Math.min(share, nets[i]);
        left = r(left - share);
        const d = r(l.discount + share);
        const a = amounts(l.quantity, l.unitPrice, d, l.taxRate, inclusive, decimals);
        ht += a.ht;
        tax += a.tax;
        total += a.total;
        discount += d;
        return { ...a, discount: d };
    });
    return { rows, ht: r(ht), tax: r(tax), total: r(total), discount: r(discount), gross: r(sum + lines.reduce((a, l) => a + l.discount, 0)) };
}

/** Identifiant de vente créé par l'appareil (rend l'envoi rejouable sans doublon). */
export function uuid() {
    if (window.crypto?.randomUUID) return window.crypto.randomUUID();
    const b = window.crypto.getRandomValues(new Uint8Array(16));
    b[6] = (b[6] & 0x0f) | 0x40;
    b[8] = (b[8] & 0x3f) | 0x80;
    const h = [...b].map((x) => x.toString(16).padStart(2, '0')).join('');
    return `${h.slice(0, 8)}-${h.slice(8, 12)}-${h.slice(12, 16)}-${h.slice(16, 20)}-${h.slice(20)}`;
}
