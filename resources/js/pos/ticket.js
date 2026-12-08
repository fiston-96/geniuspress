// Ticket provisoire d'une vente faite hors ligne, imprimé sans le serveur (80 mm). Même présentation
// que admin/shop/print/ticket.blade.php ; le numéro définitif est donné à l'envoi de la vente.
import { t } from '../builder/i18n';

const esc = (v) => String(v ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
const row = (label, value, cls = '') => `<tr class="${cls}"><td>${esc(label)}</td><td class="r">${esc(value)}</td></tr>`;

export function ticketHtml(shop, entry) {
    const { ticket } = entry;
    return `<!DOCTYPE html><html><head><meta charset="utf-8"><title>${esc(entry.ref)}</title><style>
        @page { size: 80mm auto; margin: 0; } * { box-sizing: border-box; }
        body { margin: 0; padding: 4mm 3mm; width: 80mm; color: #111827; font: 12px/1.45 system-ui, "Segoe UI", Roboto, Arial, sans-serif; }
        h1 { font-size: 15px; margin: 0; } .c { text-align: center; } .s, .s td { font-size: 11px; } .r { text-align: right; white-space: nowrap; }
        table { width: 100%; border-collapse: collapse; } td { padding: 2px 0; vertical-align: top; } .b td { font-size: 15px; font-weight: 700; }
        .sep { border-top: 1px dashed #6b7280; margin: 6px 0; }</style></head><body>
        <div class="c"><h1>${esc(shop.name)}</h1><div class="s">${esc([shop.address, shop.phone].filter(Boolean).join(' · '))}</div>
        ${shop.tax_id ? `<div class="s">${esc(t('N° fiscal : :id', { id: shop.tax_id }))}</div>` : ''}</div>
        <div class="sep"></div>
        <div class="s">${esc(t('Ticket provisoire : :ref', { ref: entry.ref }))}<br>${esc(ticket.date)} · ${esc(entry.seller)}${ticket.customer ? `<br>${esc(t('Client'))} : ${esc(ticket.customer)}` : ''}</div>
        <div class="sep"></div>
        <table>${ticket.lines.map((l) => `<tr><td colspan="2">${esc(l.label)}</td></tr><tr class="s"><td>${esc(l.detail)}</td><td class="r">${esc(l.total)}</td></tr>`).join('')}</table>
        <div class="sep"></div>
        <table>${ticket.discount ? row(t('Dont remises'), ticket.discount) : ''}${row(t('Dont taxes'), ticket.tax)}${row(t('TOTAL'), ticket.total, 'b')}
        ${ticket.payments.map((p) => row(p.label, p.amount)).join('')}${ticket.change ? row(t('Rendu'), ticket.change) : ''}${ticket.due ? row(t('Reste dû'), ticket.due) : ''}</table>
        <div class="sep"></div>
        <div class="c s">${esc(shop.footer || t('Merci de votre visite !'))}</div></body></html>`;
}

/** Impression dans un cadre caché : ni fenêtre bloquée, ni page à charger. */
export function printTicket(shop, entry) {
    document.getElementById('gp-ticket-frame')?.remove();
    const frame = document.createElement('iframe');
    frame.id = 'gp-ticket-frame';
    frame.title = entry.ref;
    frame.style.cssText = 'position:fixed;width:0;height:0;border:0;right:0;bottom:0';
    frame.onload = () => { frame.contentWindow.focus(); frame.contentWindow.print(); };
    frame.srcdoc = ticketHtml(shop, entry);
    document.body.append(frame);
}
