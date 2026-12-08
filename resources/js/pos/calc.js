// Calculs de la caisse : miroir de App\Commerce\Sales (amounts, remise globale au prorata).
// Indicatifs : le serveur recalcule tout à la validation.

/** Arrondi comme round() de PHP : 4,935 → 4,94, même si le calcul binaire donne 4,93499…. */
export function roundTo(value, decimals) {
    const f = 10 ** decimals;
    const scaled = Number((Math.abs(value) * f).toPrecision(15));
    return (Math.sign(value) * Math.round(scaled)) / f || 0;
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

/**
 * Points de fidélité utilisés, répartis sur les montants après remises (miroir de
 * App\Commerce\Loyalty::apply) ; loyalty = { points, value }.
 */
function spreadPoints(nets, loyalty, r) {
    const sum = r(nets.reduce((a, b) => a + b, 0));
    const max = loyalty ? Math.max(0, Math.ceil(sum / loyalty.value - 1e-6)) : 0;
    const points = loyalty ? Math.min(loyalty.points || 0, max) : 0;
    const discount = points > 0 ? Math.min(r(points * loyalty.value), sum) : 0;
    if (discount <= 0) return { shares: nets.map(() => 0), points: 0, discount: 0, max };
    let left = discount;
    const shares = nets.map((net, i) => {
        const share = Math.min(i === nets.length - 1 ? left : r((discount * net) / sum), net, left);
        left = r(left - share);
        return share;
    });
    nets.forEach((net, i) => {
        const extra = Math.min(left, r(net - shares[i]));
        left = r(left - extra);
        shares[i] = r(shares[i] + extra);
    });
    return { shares, points, discount, max };
}

/** Totaux du panier, remise globale répartie au prorata du montant de chaque ligne, puis points du client. */
export function totals(lines, globalDiscount, inclusive, decimals, loyalty = null) {
    const r = (v) => roundTo(v, decimals);
    const nets = lines.map((l) => Math.max(0, r(l.quantity * l.unitPrice) - l.discount));
    const sum = nets.reduce((a, b) => a + b, 0);
    const global = Math.min(r(Math.max(0, globalDiscount || 0)), sum);
    let left = global;
    let ht = 0;
    let tax = 0;
    let total = 0;
    let discount = 0;
    const discounts = lines.map((l, i) => {
        let share = i === lines.length - 1 ? left : r(sum > 0 ? (global * nets[i]) / sum : 0);
        share = Math.min(share, nets[i]);
        left = r(left - share);
        return r(l.discount + share);
    });
    const used = spreadPoints(lines.map((l, i) => Math.max(0, r(r(l.quantity * l.unitPrice) - discounts[i]))), loyalty, r);
    const rows = lines.map((l, i) => {
        const d = r(discounts[i] + used.shares[i]);
        const a = amounts(l.quantity, l.unitPrice, d, l.taxRate, inclusive, decimals);
        ht += a.ht;
        tax += a.tax;
        total += a.total;
        discount += d;
        return { ...a, discount: d, points: used.shares[i] };
    });
    return { rows, ht: r(ht), tax: r(tax), total: r(total), discount: r(discount - used.discount), points: used.points, pointsDiscount: used.discount, maxPoints: used.max, gross: r(sum + lines.reduce((a, l) => a + l.discount, 0)) };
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
