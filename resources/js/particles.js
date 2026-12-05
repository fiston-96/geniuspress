// Particules animées en fond de conteneur (réglage « particles », Schema::CONTAINER).
// Commun au site (site.js) et au canevas du builder (Canvas.jsx) : même dessin des deux côtés.
// La couleur vient de la propriété CSS « color » de la toile ; l'animation s'arrête hors écran,
// onglet caché ou mouvement réduit (une seule image, immobile).

const KINDS = ['dots', 'links', 'snow', 'bubbles', 'stars'];
const BASE_AREA = 1280 * 600;

function rand(min, max) {
    return min + Math.random() * (max - min);
}

function makeParticle(kind, w, h, speed, fresh = true) {
    const v = speed * 0.12;
    const p = { x: rand(0, w), y: fresh ? rand(0, h) : -10, r: rand(1, 3), a: rand(0.35, 1), t: rand(0, Math.PI * 2) };
    if (kind === 'snow') {
        Object.assign(p, { r: rand(1.5, 4), vx: rand(-0.3, 0.3) * v, vy: rand(0.5, 1.4) * v });
    } else if (kind === 'bubbles') {
        Object.assign(p, { r: rand(4, 16), vx: rand(-0.2, 0.2) * v, vy: -rand(0.4, 1.2) * v, y: fresh ? rand(0, h) : h + 20 });
    } else if (kind === 'stars') {
        Object.assign(p, { r: rand(0.6, 2.2), vx: 0, vy: 0, tw: rand(0.01, 0.04) * speed });
    } else {
        Object.assign(p, { vx: rand(-1, 1) * v, vy: rand(-1, 1) * v });
    }
    return p;
}

/**
 * Lance l'animation sur une toile <canvas> ; renvoie une fonction qui l'arrête.
 * options : { kind, count (10 à 200, pour une surface de 1280 × 600), speed (1 à 10) }.
 */
export function startParticles(canvas, { kind = 'dots', count = 60, speed = 3 } = {}) {
    if (!canvas?.getContext || !KINDS.includes(kind)) return () => {};
    const view = canvas.ownerDocument.defaultView ?? window;
    const ctx = canvas.getContext('2d');
    const still = view.matchMedia?.('(prefers-reduced-motion: reduce)').matches;
    let w = 0;
    let h = 0;
    let particles = [];
    let frame = 0;
    let visible = true;
    let color = '#ffffff';

    const resize = () => {
        const box = canvas.getBoundingClientRect();
        const ratio = Math.min(2, view.devicePixelRatio || 1);
        w = Math.max(1, box.width);
        h = Math.max(1, box.height);
        canvas.width = Math.round(w * ratio);
        canvas.height = Math.round(h * ratio);
        ctx.setTransform(ratio, 0, 0, ratio, 0, 0);
        color = view.getComputedStyle(canvas).color || color;
        const n = Math.round(Math.min(300, Math.max(4, Number(count) * Math.min(3, (w * h) / BASE_AREA))));
        while (particles.length < n) particles.push(makeParticle(kind, w, h, Number(speed)));
        particles.length = n;
        if (still) draw(false);
    };

    const draw = (move = true) => {
        ctx.clearRect(0, 0, w, h);
        ctx.fillStyle = color;
        ctx.strokeStyle = color;
        for (let i = 0; i < particles.length; i++) {
            const p = particles[i];
            if (move) {
                p.x += p.vx;
                p.y += p.vy;
                if (kind === 'snow') {
                    p.t += 0.02;
                    p.x += Math.sin(p.t) * 0.3;
                    if (p.y > h + 10) Object.assign(p, makeParticle(kind, w, h, Number(speed), false));
                } else if (kind === 'bubbles') {
                    if (p.y < -20) Object.assign(p, makeParticle(kind, w, h, Number(speed), false));
                } else if (kind === 'stars') {
                    p.t += p.tw;
                } else {
                    if (p.x < 0 || p.x > w) p.vx *= -1;
                    if (p.y < 0 || p.y > h) p.vy *= -1;
                }
                if (p.x < -20) p.x = w + 10;
                if (p.x > w + 20) p.x = -10;
            }
            ctx.globalAlpha = kind === 'stars' ? 0.25 + 0.75 * Math.abs(Math.sin(p.t)) : p.a;
            ctx.beginPath();
            ctx.arc(p.x, p.y, p.r, 0, Math.PI * 2);
            if (kind === 'bubbles') {
                ctx.lineWidth = 1.2;
                ctx.stroke();
            } else {
                ctx.fill();
            }
        }
        // Constellation : un trait entre les points proches, d'autant plus pâle qu'ils sont loin.
        if (kind === 'links') {
            const max = 120;
            ctx.lineWidth = 0.8;
            for (let i = 0; i < particles.length; i++) {
                for (let j = i + 1; j < particles.length; j++) {
                    const dx = particles[i].x - particles[j].x;
                    const dy = particles[i].y - particles[j].y;
                    const d = Math.hypot(dx, dy);
                    if (d < max) {
                        ctx.globalAlpha = (1 - d / max) * 0.5;
                        ctx.beginPath();
                        ctx.moveTo(particles[i].x, particles[i].y);
                        ctx.lineTo(particles[j].x, particles[j].y);
                        ctx.stroke();
                    }
                }
            }
        }
        ctx.globalAlpha = 1;
    };

    const loop = () => {
        frame = 0;
        if (!visible || canvas.ownerDocument.hidden) return;
        draw(true);
        frame = view.requestAnimationFrame(loop);
    };
    const play = () => { if (!still && !frame) frame = view.requestAnimationFrame(loop); };

    resize();
    const resizer = 'ResizeObserver' in view ? new view.ResizeObserver(resize) : null;
    resizer?.observe(canvas);
    const watcher = 'IntersectionObserver' in view ? new view.IntersectionObserver(([entry]) => {
        visible = entry.isIntersecting;
        if (visible) play();
    }) : null;
    watcher?.observe(canvas);
    const onVisibility = () => { if (!canvas.ownerDocument.hidden) play(); };
    canvas.ownerDocument.addEventListener('visibilitychange', onVisibility);
    if (still) draw(false); else play();

    return () => {
        if (frame) view.cancelAnimationFrame(frame);
        frame = 0;
        visible = false;
        resizer?.disconnect();
        watcher?.disconnect();
        canvas.ownerDocument.removeEventListener('visibilitychange', onVisibility);
    };
}
