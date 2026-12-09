import { useEffect, useRef, useState } from 'react';
import { api } from './api';
import { toast } from './store';
import { t } from './i18n';

/** Fichier Lottie de la médiathèque (enregistré en .json). */
const isJson = (m) => m.mime_type === 'application/json' || /\.json$/i.test(m.url ?? '');

/**
 * Sortes de fichiers proposées : images, vidéos (fonds des conteneurs), sons (lecteur audio),
 * documents (PDF, bureautique) et animations Lottie. Types acceptés : MediaController::MIMES.
 */
const KINDS = {
    image: { match: (m) => m.mime_type.startsWith('image/'), accept: 'image/*', send: () => t('Envoyer des images'), empty: () => t('Aucune image. Envoyez-en une ou glissez-la ici.') },
    video: { match: (m) => m.mime_type.startsWith('video/'), accept: 'video/mp4,video/webm', send: () => t('Envoyer des vidéos'), empty: () => t('Aucune vidéo. Envoyez un fichier MP4 ou WebM (30 Mo au plus).') },
    audio: { match: (m) => m.mime_type.startsWith('audio/'), accept: '.mp3,.m4a,.ogg,.wav,audio/*', send: () => t('Envoyer des sons'), empty: () => t('Aucun son. Envoyez un fichier MP3, M4A, OGG ou WAV (30 Mo au plus).') },
    document: {
        match: (m) => !/^(image|video|audio)\//.test(m.mime_type) && !isJson(m),
        accept: '.pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.odt,.ods,.odp',
        send: () => t('Envoyer des documents'),
        empty: () => t('Aucun document. Envoyez un PDF ou un fichier bureautique (10 Mo au plus).'),
    },
    lottie: { match: isJson, accept: '.json,application/json', send: () => t('Envoyer des animations'), empty: () => t('Aucune animation. Envoyez un fichier Lottie (.json).') },
};

/** Extension du fichier, affichée sur les vignettes des fichiers qui ne sont pas des images. */
export const fileExtension = (url = '') => (String(url).split('?')[0].match(/\.([a-z0-9]{1,5})$/i)?.[1] ?? '').toUpperCase();

/** Médiathèque : choix d'un fichier de la sorte demandée, envoi par bouton ou glisser-déposer. */
export default function MediaPicker({ urls, onPick, onClose, kind = 'image' }) {
    const def = KINDS[kind] ?? KINDS.image;
    const [items, setItems] = useState(null);
    const [next, setNext] = useState(null);
    const [query, setQuery] = useState('');
    const [uploading, setUploading] = useState(false);
    const input = useRef(null);

    // Toute la médiathèque, page par page (filtrée côté serveur par sorte et par recherche).
    const load = (page = 1) => {
        const url = `${urls.media}${urls.media.includes('?') ? '&' : '?'}${new URLSearchParams({ kind, q: query, page })}`;
        return api(url).then((r) => {
            const found = r.data.filter(def.match);
            setItems((prev) => (page === 1 ? found : [...(prev ?? []), ...found]));
            setNext(r.current_page < r.last_page ? r.current_page + 1 : null);
        }).catch((e) => toast(e.message, 'error'));
    };

    useEffect(() => {
        const timer = setTimeout(() => load(1), query ? 300 : 0);
        return () => clearTimeout(timer);
    }, [urls.media, kind, query]);

    const upload = async (files) => {
        setUploading(true);
        try {
            for (const file of files) {
                const form = new FormData();
                form.append('file', file);
                const m = await api(urls.media, { method: 'POST', form });
                setItems((prev) => [m, ...(prev ?? [])]);
            }
        } catch (e) {
            toast(e.message, 'error');
        } finally {
            setUploading(false);
        }
    };

    return (
        <div className="fixed inset-0 z-50 grid place-items-center bg-slate-900/50 p-4" onClick={onClose}>
            <div className="flex max-h-[85vh] w-full max-w-4xl flex-col overflow-hidden rounded-2xl bg-white shadow-2xl" onClick={(e) => e.stopPropagation()}
                onDragOver={(e) => e.preventDefault()} onDrop={(e) => { e.preventDefault(); upload([...e.dataTransfer.files]); }}>
                <div className="flex items-center justify-between border-b border-slate-200 px-5 py-3">
                    <h2 className="font-semibold">{t('Médiathèque')}</h2>
                    <div className="flex items-center gap-2">
                        <input type="search" value={query} onChange={(e) => setQuery(e.target.value)} placeholder={t('Rechercher un fichier…')} aria-label={t('Rechercher un fichier…')}
                            className="w-40 rounded-lg border border-slate-300 px-3 py-1.5 text-sm sm:w-56" />
                        <input ref={input} type="file" accept={def.accept} multiple hidden onChange={(e) => upload([...e.target.files])} />
                        <button className="rounded-lg bg-brand-600 px-3 py-1.5 text-sm font-semibold text-white hover:bg-brand-500 disabled:opacity-50" disabled={uploading} onClick={() => input.current.click()}>
                            {uploading ? t('Envoi…') : def.send()}
                        </button>
                        <button className="rounded-lg px-2 py-1.5 text-slate-500 hover:bg-slate-100" onClick={onClose} aria-label={t('Fermer')}>✕</button>
                    </div>
                </div>
                <div className="grid flex-1 grid-cols-3 gap-3 overflow-y-auto p-5 sm:grid-cols-4 md:grid-cols-5">
                    {items === null && <p className="col-span-full py-10 text-center text-sm text-slate-500">{t('Chargement…')}</p>}
                    {items?.length === 0 && <p className="col-span-full py-10 text-center text-sm text-slate-500">{def.empty()}</p>}
                    {items?.map((m) => (
                        <button key={m.id} className="group aspect-square overflow-hidden rounded-lg border border-slate-200 bg-slate-100 outline-none ring-brand-500 hover:ring-2 focus:ring-2"
                            onClick={() => onPick(m)} title={m.original_name}>
                            {kind === 'video' ? <video src={m.url} muted preload="metadata" className="h-full w-full object-cover" />
                                : kind === 'image' ? <img src={m.url} alt={m.alt || ''} className="h-full w-full object-cover" loading="lazy" />
                                    : (
                                        <span className="flex h-full w-full flex-col items-center justify-center gap-1.5 p-2 text-center">
                                            <span className="rounded bg-white px-2 py-0.5 text-xs font-bold text-brand-700 shadow-sm">{fileExtension(m.url) || '?'}</span>
                                            <span className="line-clamp-2 break-all text-[11px] text-slate-600">{m.original_name}</span>
                                        </span>
                                    )}
                        </button>
                    ))}
                    {next && (
                        <button className="col-span-full rounded-lg border border-slate-200 py-2 text-sm font-medium text-slate-600 hover:bg-slate-50" onClick={() => load(next)}>
                            {t('Afficher plus de fichiers')}
                        </button>
                    )}
                </div>
            </div>
        </div>
    );
}
