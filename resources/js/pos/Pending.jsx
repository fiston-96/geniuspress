// Ventes faites hors ligne et pas encore enregistrées par le serveur : envoi, ticket, vente refusée.
import { useState } from 'react';
import { t } from '../builder/i18n';
import { IconButton, UiIcon } from '../builder/ui';

export default function Pending({ boot, money, queue, online, login, ready, onSend, onForce, onRemove, onPrint }) {
    const [busy, setBusy] = useState(false);
    const run = async (action) => {
        setBusy(true);
        try { await action(); } finally { setBusy(false); }
    };
    return (
        <div className="space-y-4 text-sm">
            <p className={`flex items-start gap-2 rounded-lg p-3 ${ready ? 'bg-emerald-50 text-emerald-800' : 'bg-amber-50 text-amber-800'}`}>
                <UiIcon name={ready ? 'circle-check' : 'triangle-alert'} className="mt-0.5 h-4 w-4 shrink-0" />
                {ready ? t('Cet appareil peut vendre sans connexion. Ne videz pas les données du navigateur tant que des ventes attendent.')
                    : t('Cet appareil n’est pas encore prêt : gardez la caisse ouverte avec une connexion, dans un navigateur récent et hors navigation privée.')}
            </p>
            {login && <p className="rounded-lg bg-amber-50 p-3 text-amber-800">{t('Vous êtes déconnecté : reconnectez-vous pour envoyer les ventes. Elles restent sur cet appareil.')} <a href={boot.offline.page} className="font-semibold underline">{t('Se reconnecter')}</a></p>}
            {queue.length === 0 ? <p className="text-slate-500">{t('Toutes les ventes sont enregistrées.')}</p> : (
                <>
                    <ul className="divide-y divide-line">
                        {queue.map((e) => (
                            <li key={e.uuid} className="py-2.5">
                                <div className="flex items-center gap-2">
                                    <div className="min-w-0 flex-1">
                                        <p className="font-medium">{e.ref} · <span className="tabular-nums">{money.format(e.total)}</span></p>
                                        <p className="truncate text-xs text-slate-500">{e.ticket.date} · {e.seller}{e.ticket.customer ? ` · ${e.ticket.customer}` : ''}</p>
                                    </div>
                                    <IconButton icon="printer" label={t('Imprimer le ticket')} onClick={() => onPrint(e)} className="h-8 w-8 text-slate-500 hover:bg-paper" />
                                    {e.error && boot.user.manager && <IconButton icon="check" label={t('Enregistrer quand même (gérant)')} disabled={busy} onClick={() => run(() => onForce(e))} className="h-8 w-8 text-slate-500 hover:bg-paper" />}
                                    {e.error && boot.user.manager && <IconButton icon="trash-2" label={t('Supprimer')} disabled={busy} className="h-8 w-8 text-slate-400 hover:bg-red-50 hover:text-red-700"
                                        onClick={() => { if (window.confirm(t('Supprimer la vente :ref de cet appareil ? Elle ne sera jamais enregistrée.', { ref: e.ref }))) run(() => onRemove(e)); }} />}
                                </div>
                                {e.error && <p className="mt-1 rounded-lg bg-red-50 p-2 text-xs text-red-700">{e.error}{boot.user.manager ? '' : ` ${t('Un gérant connecté sur cet appareil peut décider.')}`}</p>}
                            </li>
                        ))}
                    </ul>
                    <button type="button" disabled={busy || login} onClick={() => run(onSend)} className="flex w-full items-center justify-center gap-2 rounded-lg bg-brand-600 px-4 py-2.5 font-semibold text-white hover:bg-brand-700 disabled:opacity-40">
                        <UiIcon name="cloud-upload" className="h-4 w-4" />{busy ? t('Envoi…') : t('Envoyer maintenant')}
                    </button>
                    {!online && <p className="text-xs text-slate-500">{t('L’envoi se fait tout seul dès que la connexion revient.')}</p>}
                </>
            )}
        </div>
    );
}
