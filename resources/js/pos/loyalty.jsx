// Fidélité à la caisse : reconnaître une carte (QR code), choisir les points à utiliser.
// Un lecteur 2D « tape » le code de la carte comme un clavier ; l'appareil photo sert aussi quand
// le navigateur sait lire un QR code lui-même (BarcodeDetector).
import { useEffect, useRef, useState } from 'react';
import { t } from '../builder/i18n';

/** Le texte lu est-il le code d'une carte ? (miroir de App\Commerce\Loyalty::parse) */
export function cardCode(loyalty, text) {
    const code = (text || '').trim().toUpperCase();
    return loyalty && code.startsWith(loyalty.prefix) && /^[0-9A-Z]{17}$/.test(code) ? code : null;
}

/** Cet appareil peut-il lire un QR code avec son appareil photo ? */
export function useCameraSupport(enabled) {
    const [supported, setSupported] = useState(false);
    useEffect(() => {
        if (!enabled || !('BarcodeDetector' in window) || !navigator.mediaDevices?.getUserMedia) return undefined;
        let alive = true;
        window.BarcodeDetector.getSupportedFormats().then((f) => { if (alive) setSupported(f.includes('qr_code')); }).catch(() => {});
        return () => { alive = false; };
    }, [enabled]);
    return supported;
}

/** Image de l'appareil photo, jusqu'à la lecture d'une carte. */
export function CardCamera({ loyalty, onCode }) {
    const video = useRef(null);
    const found = useRef(onCode);
    found.current = onCode;
    const [error, setError] = useState(null);
    useEffect(() => {
        let stream = null;
        let timer = null;
        let alive = true;
        const detector = new window.BarcodeDetector({ formats: ['qr_code'] });
        const look = async () => {
            if (!alive) return;
            try {
                const codes = video.current?.readyState >= 2 ? await detector.detect(video.current) : [];
                const code = codes.map((c) => cardCode(loyalty, c.rawValue)).find(Boolean);
                if (code && alive) { alive = false; found.current(code); return; }
            } catch { /* image pas encore prête */ }
            timer = setTimeout(look, 200);
        };
        navigator.mediaDevices.getUserMedia({ video: { facingMode: 'environment' } }).then((s) => {
            if (!alive) { s.getTracks().forEach((track) => track.stop()); return; }
            stream = s;
            video.current.srcObject = s;
            look();
        }).catch(() => { if (alive) setError(t('Appareil photo indisponible : autorisez-le dans le navigateur, ou utilisez un lecteur de QR code.')); });
        return () => { alive = false; clearTimeout(timer); stream?.getTracks().forEach((track) => track.stop()); };
    }, [loyalty]);
    if (error) return <p className="mt-3 text-sm text-red-700" role="alert">{error}</p>;
    return (
        <div className="mt-3 overflow-hidden rounded-xl bg-night">
            <video ref={video} autoPlay playsInline muted className="mx-auto h-56 w-full object-cover" />
            <p className="px-3 py-2 text-center text-xs text-white">{t('Placez le QR code de la carte devant l’appareil photo.')}</p>
        </div>
    );
}

/** Points à utiliser sur ce panier (contenu de la fenêtre). */
export function PointsForm({ loyalty, money, customer, max, value, onSave }) {
    const [input, setInput] = useState(String(value || max));
    const points = Math.max(0, Math.floor(parseFloat(input) || 0));
    const tooMany = points > max;
    return (
        <form onSubmit={(e) => { e.preventDefault(); if (!tooMany) onSave(points); }}>
            <p className="text-sm text-slate-600">{t(':name a :points points', { name: customer.name, points: money.qty(customer.points) })} · {t('1 point = :amount', { amount: loyalty.label })}</p>
            <div className="mt-3 flex gap-2">
                <input autoFocus type="number" min="0" max={max} step="1" value={input} onChange={(e) => setInput(e.target.value)} onFocus={(e) => e.target.select()} aria-label={t('Points à utiliser')}
                    className="min-w-0 flex-1 rounded-lg border border-line px-3 py-2 text-right text-lg tabular-nums" />
                <button type="button" onClick={() => setInput(String(max))} className="rounded-lg border border-line px-4 text-sm font-medium hover:bg-paper">{t('Maximum')}</button>
            </div>
            <p className="mt-3 text-sm text-slate-600">{t('Remise')} : <strong>{money.format(money.round(points * loyalty.value))}</strong></p>
            {tooMany && <p className="mt-2 text-sm text-red-700">{t('Au plus :max points pour ce panier.', { max: money.qty(max) })}</p>}
            <div className="mt-4 flex gap-2">
                <button type="button" onClick={() => onSave(0)} className="rounded-lg border border-line px-4 py-2 text-sm">{t('Sans points')}</button>
                <button disabled={tooMany} className="flex-1 rounded-lg bg-brand-600 px-4 py-2 text-sm font-semibold text-white disabled:opacity-40">{t('Appliquer')}</button>
            </div>
        </form>
    );
}
