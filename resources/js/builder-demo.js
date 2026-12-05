// Démonstration du glisser-déposer (widget « platform-builder-demo », vitrine geniuspress.site).
// 1. En boucle, tant qu'elle est visible : un curseur fictif glisse quatre blocs dans la page,
//    puis change la couleur du bouton et du titre.
// 2. « À vous d'essayer » (ou un clic sur un bloc) : le visiteur glisse, déplace, colore et
//    supprime lui-même les blocs, à la souris, au doigt ou au clavier (clic = ajout). Rien n'est enregistré.
// Mouvements réduits demandés : pas de boucle, la page terminée reste affichée.
import '../css/builder-demo.css';

const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
const STOP = Symbol('stop');
const ORDER = ['heading', 'text', 'image', 'button'];
const MAX_ELEMENTS = 12;

class BuilderDemo {
    constructor(root) {
        this.root = root;
        this.canvas = root.querySelector('[data-canvas]');
        this.cursor = root.querySelector('.gp-bd__cursor');
        this.hint = root.querySelector('[data-hint]');
        this.tryBtn = root.querySelector('[data-try]');
        this.replayBtn = root.querySelector('[data-replay]');
        this.panels = Object.fromEntries([...root.querySelectorAll('[data-panel]')].map((p) => [p.dataset.panel, p]));
        this.templates = Object.fromEntries([...root.querySelectorAll('template[data-tpl]')].map((t) => [t.dataset.tpl, t]));
        this.mode = 'demo';
        this.run = null;
        this.selected = null;
        this.dragged = false;
        this.visible = false;
        this.pos = { x: 0, y: 0 };
        // Éléments de la page terminée (rendue sans script) : mêmes réglages que ceux ajoutés ensuite.
        this.canvas.querySelectorAll('.gp-bd__el').forEach((el, i) => { el.dataset.type = ORDER[i]; });
        this.bind();
    }

    // ---- Outils ----------------------------------------------------------------------------

    block(type) {
        return this.root.querySelector(`.gp-bd__block[data-block="${type}"]`);
    }

    create(type) {
        const el = this.templates[type].content.firstElementChild.cloneNode(true);
        el.dataset.type = type;
        el.classList.add('is-new');
        el.addEventListener('animationend', () => el.classList.remove('is-new'), { once: true });
        if (this.mode === 'try') el.tabIndex = 0;

        return el;
    }

    /** Point d'un élément, relatif au cadre de la démonstration (fx, fy : fraction de sa taille). */
    point(el, fx = 0.5, fy = 0.5) {
        const r = el.getBoundingClientRect();
        const o = this.root.getBoundingClientRect();

        return { x: r.left - o.left + r.width * fx, y: r.top - o.top + r.height * fy };
    }

    ghost(from) {
        const g = from.cloneNode(true);
        g.className = `${from.className} gp-bd__ghost`;
        g.classList.remove('is-selected', 'is-pressed', 'is-moving', 'is-new');
        g.removeAttribute('tabindex');
        g.removeAttribute('aria-label');
        g.setAttribute('aria-hidden', 'true');
        g.style.width = `${Math.min(from.getBoundingClientRect().width, 280)}px`;
        this.root.append(g);

        return g;
    }

    place(ghost, p) {
        ghost.style.transform = `translate(${p.x}px, ${p.y}px) translate(-50%, -50%) rotate(-2deg)`;
    }

    dropLine() {
        const line = document.createElement('div');
        line.className = 'gp-bd__drop';
        line.setAttribute('aria-hidden', 'true');

        return line;
    }

    showPanel(name) {
        for (const [key, panel] of Object.entries(this.panels)) panel.hidden = key !== name;
    }

    select(el) {
        this.selected?.classList.remove('is-selected');
        this.selected = el;
        el?.classList.add('is-selected');
        this.showPanel(el ? 'style' : 'blocks');
        this.markSwatch();
    }

    paint(color) {
        if (!this.selected) return;
        this.selected.style.setProperty('--bd-color', color);
        this.markSwatch();
    }

    markSwatch() {
        const current = this.selected?.style.getPropertyValue('--bd-color') ?? '';
        this.root.querySelectorAll('.gp-bd__swatch').forEach((s) => s.classList.toggle('is-active', s.dataset.color === current));
    }

    reset() {
        this.select(null);
        this.canvas.replaceChildren();
        this.updateHint();
    }

    updateHint() {
        this.hint.hidden = this.mode !== 'try' || this.canvas.querySelector('.gp-bd__el') !== null;
    }

    // ---- Démonstration automatique ---------------------------------------------------------

    sleep(ms) {
        const run = this.run;

        return new Promise((resolve, reject) => setTimeout(() => (!run || run.stopped ? reject(STOP) : resolve()), ms));
    }

    setCursor(p) {
        this.pos = p;
        this.cursor.style.transform = `translate(${p.x}px, ${p.y}px)`;
    }

    async move(to, ms, ghost = null) {
        const run = this.run;
        const from = this.pos;
        const options = { duration: ms, easing: 'cubic-bezier(.45,.05,.25,1)', fill: 'forwards' };
        const anims = [this.cursor.animate([{ transform: `translate(${from.x}px, ${from.y}px)` }, { transform: `translate(${to.x}px, ${to.y}px)` }], options)];
        if (ghost) {
            const at = (p) => `translate(${p.x}px, ${p.y}px) translate(-50%, -50%) rotate(-2deg)`;
            anims.push(ghost.animate([{ transform: at(from) }, { transform: at(to) }], options));
        }
        await Promise.all(anims.map((a) => a.finished));
        if (!run || run.stopped) throw STOP;
        this.setCursor(to);
        if (ghost) this.place(ghost, to);
        anims.forEach((a) => a.cancel());
    }

    async press() {
        this.cursor.classList.add('is-down');
        await this.sleep(170);
        this.cursor.classList.remove('is-down');
    }

    async dragIn(type) {
        const block = this.block(type);
        await this.move(this.point(block), 650);
        block.classList.add('is-pressed');
        this.cursor.classList.add('is-down');
        await this.sleep(180);
        const ghost = this.ghost(block);
        this.place(ghost, this.pos);
        const line = this.dropLine();
        this.canvas.append(line);
        this.canvas.classList.add('is-over');
        try {
            await this.move(this.point(line, 0.5, 0.5), 900, ghost);
            line.replaceWith(this.create(type));
        } finally {
            ghost.remove();
            line.remove();
            block.classList.remove('is-pressed');
            this.cursor.classList.remove('is-down');
            this.canvas.classList.remove('is-over');
        }
        await this.sleep(450);
    }

    async recolor(selector, color) {
        const el = this.canvas.querySelector(selector);
        if (!el) return;
        await this.move(this.point(el.querySelector('.gp-bd__btn') ?? el, 0.4, 0.5), 650);
        await this.press();
        this.select(el);
        await this.sleep(550);
        await this.move(this.point(this.root.querySelector(`.gp-bd__swatch[data-color="${color}"]`)), 650);
        await this.press();
        this.paint(color);
        await this.sleep(750);
    }

    async play() {
        if (this.run || reduceMotion || this.mode !== 'demo') return;
        const run = (this.run = { stopped: false });
        this.root.classList.add('is-playing');
        try {
            while (!run.stopped) {
                this.reset();
                this.setCursor(this.point(this.canvas, 0.65, 0.45));
                await this.sleep(600);
                for (const type of ORDER) await this.dragIn(type);
                await this.recolor('.gp-bd__btnwrap', '#047857');
                await this.recolor('.gp-bd__h', '#1e3a8a');
                this.select(null);
                await this.move(this.point(this.canvas, 0.82, 0.8), 700);
                await this.sleep(2800);
            }
        } catch (e) {
            if (e !== STOP && e?.name !== 'AbortError') throw e;
        }
    }

    stop() {
        if (this.run) this.run.stopped = true;
        this.run = null;
        this.root.classList.remove('is-playing');
        this.cursor.getAnimations().forEach((a) => a.cancel());
        this.cursor.classList.remove('is-down');
        this.root.querySelectorAll('.gp-bd__ghost, .gp-bd__drop').forEach((n) => n.remove());
        this.root.querySelectorAll('.is-pressed').forEach((n) => n.classList.remove('is-pressed'));
        this.canvas.classList.remove('is-over');
    }

    // ---- Essai par le visiteur ------------------------------------------------------------

    enterTry() {
        if (this.mode === 'try') return;
        this.stop();
        this.mode = 'try';
        this.root.classList.add('is-try');
        this.canvas.setAttribute('aria-live', 'polite');
        this.reset();
        this.tryBtn.hidden = true;
        this.replayBtn.hidden = false;
    }

    exitTry() {
        this.mode = 'demo';
        this.root.classList.remove('is-try');
        this.canvas.removeAttribute('aria-live');
        this.tryBtn.hidden = false;
        this.replayBtn.hidden = true;
        this.reset();
        if (reduceMotion || !this.visible) {
            ORDER.forEach((type) => this.canvas.append(this.create(type)));
        } else {
            this.play();
        }
    }

    add(type, before = null) {
        if (this.canvas.querySelectorAll('.gp-bd__el').length >= MAX_ELEMENTS) return null;
        const el = this.create(type);
        this.canvas.insertBefore(el, before);
        this.updateHint();

        return el;
    }

    /** Élément devant lequel déposer, d'après la hauteur du pointeur (null : à la fin). */
    dropBefore(y, skip) {
        const items = [...this.canvas.querySelectorAll(':scope > .gp-bd__el')].filter((el) => el !== skip);

        return items.find((el) => {
            const r = el.getBoundingClientRect();

            return y < r.top + r.height / 2;
        }) ?? null;
    }

    inCanvas(e) {
        const r = this.canvas.getBoundingClientRect();

        return e.clientX >= r.left && e.clientX <= r.right && e.clientY >= r.top && e.clientY <= r.bottom;
    }

    /** Glisser un nouveau bloc ({ type }) ou un élément de la page ({ el }). */
    startDrag(e, source, handle) {
        if (e.button !== 0) return;
        this.dragged = false;
        const start = { x: e.clientX, y: e.clientY };
        let ghost = null;
        let line = null;
        handle.setPointerCapture?.(e.pointerId);

        const onMove = (ev) => {
            if (!ghost) {
                if (Math.hypot(ev.clientX - start.x, ev.clientY - start.y) < 6) return;
                this.dragged = true;
                ghost = this.ghost(source.el ?? this.block(source.type));
                source.el?.classList.add('is-moving');
            }
            const o = this.root.getBoundingClientRect();
            this.place(ghost, { x: ev.clientX - o.left, y: ev.clientY - o.top });
            const inside = this.inCanvas(ev);
            this.canvas.classList.toggle('is-over', inside);
            if (inside) {
                line ??= this.dropLine();
                const before = this.dropBefore(ev.clientY, source.el);
                if (line.nextElementSibling !== before || !line.isConnected) this.canvas.insertBefore(line, before);
            } else if (line) {
                line.remove();
                line = null;
            }
        };
        const onEnd = (ev) => {
            handle.removeEventListener('pointermove', onMove);
            handle.removeEventListener('pointerup', onEnd);
            handle.removeEventListener('pointercancel', onEnd);
            if (!ghost) return;
            // Le clic qui suit éventuellement le dépôt est ignoré, et lui seul.
            setTimeout(() => { this.dragged = false; });
            ghost.remove();
            this.canvas.classList.remove('is-over');
            source.el?.classList.remove('is-moving');
            if (line && ev.type === 'pointerup') {
                const before = line.nextElementSibling;
                if (source.el) {
                    this.canvas.insertBefore(source.el, before);
                    this.select(source.el);
                } else {
                    this.add(source.type, before);
                }
            }
            line?.remove();
            this.updateHint();
        };
        handle.addEventListener('pointermove', onMove);
        handle.addEventListener('pointerup', onEnd);
        handle.addEventListener('pointercancel', onEnd);
    }

    bind() {
        this.tryBtn.addEventListener('click', () => {
            this.enterTry();
            this.block(ORDER[0]).focus();
        });
        this.replayBtn.addEventListener('click', () => this.exitTry());

        this.root.querySelectorAll('.gp-bd__block').forEach((block) => {
            block.addEventListener('pointerdown', (e) => {
                this.enterTry();
                this.startDrag(e, { type: block.dataset.block }, block);
            });
            block.addEventListener('click', () => {
                if (this.dragged) {
                    this.dragged = false;

                    return;
                }
                this.enterTry();
                this.add(block.dataset.block);
            });
        });

        this.canvas.addEventListener('pointerdown', (e) => {
            const el = e.target.closest('.gp-bd__el');
            if (this.mode !== 'try' || !el) return;
            // Le glisser part de l'élément lui-même (capture du pointeur sur lui).
            this.startDrag(e, { el }, el);
        });
        this.canvas.addEventListener('click', (e) => {
            if (this.mode !== 'try') return;
            if (this.dragged) {
                this.dragged = false;

                return;
            }
            this.select(e.target.closest('.gp-bd__el'));
        });
        this.canvas.addEventListener('keydown', (e) => {
            const el = e.target.closest('.gp-bd__el');
            if (this.mode !== 'try' || !el) return;
            if (e.key === 'Enter' || e.key === ' ') {
                e.preventDefault();
                this.select(el);
            } else if (e.key === 'Delete' || e.key === 'Backspace') {
                e.preventDefault();
                this.select(el);
                this.remove();
            }
        });

        this.root.querySelectorAll('.gp-bd__swatch').forEach((s) => s.addEventListener('click', () => {
            if (this.mode === 'try') this.paint(s.dataset.color);
        }));
        this.root.querySelector('[data-remove]').addEventListener('click', () => this.remove());
        this.root.querySelector('[data-back]').addEventListener('click', () => this.select(null));

        // La boucle ne tourne que lorsque la démonstration est à l'écran (et l'onglet visible).
        if ('IntersectionObserver' in window) {
            new IntersectionObserver(([entry]) => {
                this.visible = entry.isIntersecting;
                if (this.visible) this.play();
                else this.stop();
            }, { threshold: 0.35 }).observe(this.root);
        }
        document.addEventListener('visibilitychange', () => {
            if (document.hidden) this.stop();
            else if (this.visible) this.play();
        });
    }

    remove() {
        if (!this.selected) return;
        const el = this.selected;
        this.select(null);
        el.remove();
        this.updateHint();
    }
}

document.querySelectorAll('[data-gp-builder-demo]').forEach((root) => new BuilderDemo(root));
