#!/usr/bin/env node
/**
 * Audit responsive des démonstrations de modèles (/catalogue/{modèle}) : Chrome sans fenêtre,
 * piloté par le protocole DevTools (aucune dépendance), à plusieurs tailles d'écran.
 *
 *   node scripts/responsive/audit.mjs --paths=/catalogue/ong-horizon,/catalogue/tech-pulse/services \
 *        --sizes=1920x1080,1366x768,800x1280,390x844 --out=audit.json [--shots=dossier] [--jobs=4]
 *   node scripts/responsive/audit.mjs --list=chemins.txt --out=audit.json
 *
 * Chaque page est mesurée dans le navigateur (voir checks.js) : débordements horizontaux,
 * textes trop grands ou mots plus larges que leur colonne, menus sur plusieurs lignes ou
 * qui ne se replient pas, colonnes trop étroites (grilles qui ne passent pas en colonne),
 * contenus coupés ou qui dépassent d'une hauteur fixe.
 *
 * Outil de préparation du catalogue (poste de développement), jamais appelé par un site.
 */
import { spawn } from 'node:child_process';
import fs from 'node:fs';
import os from 'node:os';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

const here = path.dirname(fileURLToPath(import.meta.url));
const args = Object.fromEntries(process.argv.slice(2).map((a) => {
    const m = a.match(/^--([^=]+)(?:=(.*))?$/);
    return m ? [m[1], m[2] ?? true] : [a, true];
}));

const base = String(args.base || 'http://127.0.0.1:8000').replace(/\/$/, '');
const sizes = String(args.sizes || '1920x1080,1536x864,1366x768,1280x800,800x1280,390x844')
    .split(',').map((s) => s.split('x').map(Number));
let paths = [];
if (args.list) {
    paths = fs.readFileSync(args.list, 'utf8').split(/\r?\n/).map((l) => l.trim()).filter(Boolean);
}
if (args.paths) {
    paths.push(...String(args.paths).split(',').filter(Boolean));
}
if (!paths.length) {
    console.error('Aucune page : --paths=/catalogue/… ou --list=fichier');
    process.exit(1);
}
const jobsCount = Number(args.jobs || 4);
const shots = args.shots ? String(args.shots) : null;
if (shots) {
    fs.mkdirSync(shots, { recursive: true });
}
const out = String(args.out || 'audit.json');
const checks = fs.readFileSync(path.join(here, 'checks.js'), 'utf8');

function findChrome() {
    return [
        args.browser,
        'C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe',
        'C:\\Program Files (x86)\\Google\\Chrome\\Application\\chrome.exe',
        'C:\\Program Files (x86)\\Microsoft\\Edge\\Application\\msedge.exe',
        '/usr/bin/google-chrome', '/usr/bin/chromium', '/usr/bin/chromium-browser',
        '/Applications/Google Chrome.app/Contents/MacOS/Google Chrome',
    ].find((p) => p && fs.existsSync(p));
}

class Cdp {
    constructor(url) {
        this.ws = new WebSocket(url);
        this.seq = 0;
        this.pending = new Map();
        this.waiters = [];
        this.ws.onmessage = (e) => {
            const m = JSON.parse(e.data);
            if (m.id && this.pending.has(m.id)) {
                const { resolve, reject } = this.pending.get(m.id);
                this.pending.delete(m.id);
                m.error ? reject(new Error(m.error.message)) : resolve(m.result);
                return;
            }
            this.waiters = this.waiters.filter((w) => {
                if (w.method === m.method && w.session === m.sessionId) {
                    w.resolve(m.params);
                    return false;
                }
                return true;
            });
        };
    }

    open() {
        return new Promise((resolve, reject) => {
            this.ws.onopen = resolve;
            this.ws.onerror = reject;
        });
    }

    send(method, params = {}, sessionId) {
        const id = ++this.seq;
        this.ws.send(JSON.stringify({ id, method, params, ...(sessionId ? { sessionId } : {}) }));
        return new Promise((resolve, reject) => this.pending.set(id, { resolve, reject }));
    }

    once(method, session, timeout = 30000) {
        return new Promise((resolve) => {
            const w = { method, session, resolve };
            this.waiters.push(w);
            setTimeout(() => {
                this.waiters = this.waiters.filter((x) => x !== w);
                resolve(null);
            }, timeout);
        });
    }
}

const sleep = (ms) => new Promise((r) => setTimeout(r, ms));

async function main() {
    const chrome = findChrome();
    if (!chrome) {
        console.error('Chrome ou Edge introuvable : --browser=chemin');
        process.exit(1);
    }
    const profile = fs.mkdtempSync(path.join(os.tmpdir(), 'gp-audit-'));
    const proc = spawn(chrome, ['--headless=new', '--disable-gpu', '--hide-scrollbars', '--no-first-run', '--mute-audio',
        '--remote-debugging-port=0', '--user-data-dir=' + profile, 'about:blank'], { stdio: 'ignore' });
    let port = null;
    for (let i = 0; i < 100 && !port; i++) {
        await sleep(100);
        try {
            port = fs.readFileSync(path.join(profile, 'DevToolsActivePort'), 'utf8').split('\n');
        } catch { /* pas encore prêt */ }
    }
    if (!port) {
        console.error('Chrome n’a pas démarré');
        proc.kill();
        process.exit(1);
    }
    const cdp = new Cdp(`ws://127.0.0.1:${port[0]}${port[1].trim()}`);
    await cdp.open();

    // Taille par taille : à la deuxième taille, les images de chaque page sont déjà dans le cache de Chrome.
    const queue = [];
    for (const [w, h] of sizes) {
        for (const p of paths) {
            queue.push({ path: p, w, h });
        }
    }
    const total = queue.length;
    const results = [];
    let done = 0;

    async function worker() {
        const { targetId } = await cdp.send('Target.createTarget', { url: 'about:blank' });
        const { sessionId } = await cdp.send('Target.attachToTarget', { targetId, flatten: true });
        await cdp.send('Page.enable', {}, sessionId);
        await cdp.send('Runtime.enable', {}, sessionId);
        while (queue.length) {
            const job = queue.shift();
            const url = base + job.path + (job.path.includes('?') ? '&' : '?') + 'capture=1';
            try {
                await cdp.send('Emulation.setDeviceMetricsOverride', { width: job.w, height: job.h, deviceScaleFactor: 1, mobile: job.w < 1024 }, sessionId);
                const loaded = cdp.once('Page.loadEventFired', sessionId, 30000);
                await cdp.send('Page.navigate', { url }, sessionId);
                await loaded;
                // Images différées : chargées tout de suite (mesures et captures de toute la page).
                await cdp.send('Runtime.evaluate', {
                    expression: `(async () => {
                        // Animations d'apparition et transitions coupées : la page telle qu'une fois affichée.
                        const css = document.createElement('style');
                        css.textContent = '*,*::before,*::after{animation:none!important;transition:none!important}.gp-anim{opacity:1!important;transform:none!important}';
                        document.head.append(css);
                        const imgs = [...document.images];
                        imgs.forEach((i) => { i.loading = 'eager'; });
                        await Promise.race([Promise.all(imgs.map((i) => i.complete ? 1 : new Promise((r) => { i.onload = i.onerror = r; }))), new Promise((r) => setTimeout(r, 5000))]);
                        await document.fonts.ready;
                        return 1;
                    })()`,
                    awaitPromise: true,
                }, sessionId);
                await sleep(250);
                const r = await cdp.send('Runtime.evaluate', { expression: `(${checks})()`, awaitPromise: true, returnByValue: true }, sessionId);
                const value = r.result?.value || { error: r.exceptionDetails?.exception?.description || 'échec' };
                results.push({ path: job.path, size: `${job.w}x${job.h}`, ...value });
                if (shots) {
                    const height = Math.min(value.height || job.h, 9000);
                    const scale = job.w > 1000 ? 0.5 : 1;
                    const shot = await cdp.send('Page.captureScreenshot', {
                        format: 'jpeg', quality: 60, captureBeyondViewport: true,
                        clip: { x: 0, y: 0, width: job.w, height, scale },
                    }, sessionId);
                    const name = job.path.replace(/^\/catalogue\//, '').replace(/[^a-z0-9-]+/gi, '_') + `@${job.w}x${job.h}.jpg`;
                    fs.writeFileSync(path.join(shots, name), Buffer.from(shot.data, 'base64'));
                }
            } catch (e) {
                results.push({ path: job.path, size: `${job.w}x${job.h}`, error: String(e.message || e) });
            }
            done++;
            if (done % 25 === 0 || done === total) {
                process.stdout.write(`${done}/${total}\n`);
            }
        }
        await cdp.send('Target.closeTarget', { targetId });
    }

    await Promise.all(Array.from({ length: Math.min(jobsCount, total) }, worker));
    fs.writeFileSync(out, JSON.stringify(results, null, 1));
    proc.kill();
    try {
        fs.rmSync(profile, { recursive: true, force: true });
    } catch { /* Chrome garde parfois des fichiers ouverts */ }
    const count = results.reduce((n, r) => n + (r.issues?.length || 0), 0);
    console.log(`${results.length} mesure(s), ${count} défaut(s) → ${out}`);
}

main();
