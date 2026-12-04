#!/usr/bin/env node
/**
 * Résumé d'un audit (audit.mjs) : défauts par catégorie et par taille, puis par cause
 * (catégorie + région + widget), avec des exemples. Avec un second fichier, compare avant/après.
 *
 *   node scripts/responsive/summary.mjs audit.json [apres.json]
 */
import fs from 'node:fs';

const [beforeFile, afterFile] = process.argv.slice(2);
const load = (f) => JSON.parse(fs.readFileSync(f, 'utf8'));

function summarize(results) {
    const sizes = [...new Set(results.map((r) => r.size))];
    const byCat = {};
    const byCause = {};
    const pagesWith = {};
    for (const r of results) {
        if (r.error) {
            byCat['erreur'] = byCat['erreur'] || {};
            byCat['erreur'][r.size] = (byCat['erreur'][r.size] || 0) + 1;
            continue;
        }
        const seen = new Set();
        for (const i of r.issues) {
            byCat[i.cat] = byCat[i.cat] || {};
            byCat[i.cat][r.size] = (byCat[i.cat][r.size] || 0) + 1;
            const cause = `${i.cat} · ${i.region} · ${i.widget || i.el.split('.')[0]}`;
            byCause[cause] = byCause[cause] || { n: 0, pages: new Set(), sizes: new Set(), ex: [] };
            byCause[cause].n++;
            byCause[cause].pages.add(r.path);
            byCause[cause].sizes.add(r.size);
            if (byCause[cause].ex.length < 3) {
                byCause[cause].ex.push(`${r.path} @${r.size} [${i.el}] « ${i.text} » ${i.detail}`);
            }
            if (!seen.has(i.cat)) {
                seen.add(i.cat);
                pagesWith[i.cat] = (pagesWith[i.cat] || 0) + 1;
            }
        }
    }
    return { sizes, byCat, byCause, pagesWith, total: results.length };
}

function print(s, title) {
    console.log(`\n## ${title} (${s.total} mesures)\n`);
    console.log(['catégorie', ...s.sizes, 'mesures touchées'].join(' | '));
    for (const [cat, per] of Object.entries(s.byCat).sort()) {
        console.log([cat, ...s.sizes.map((z) => per[z] || 0), s.pagesWith[cat] || 0].join(' | '));
    }
    console.log('\n### Causes (catégorie · région · widget)\n');
    for (const [cause, c] of Object.entries(s.byCause).sort((a, b) => b[1].pages.size - a[1].pages.size)) {
        console.log(`- ${cause} : ${c.n} fois, ${c.pages.size} page(s), tailles ${[...c.sizes].join(', ')}`);
        for (const e of c.ex) {
            console.log(`    ${e}`);
        }
    }
}

const before = summarize(load(beforeFile));
print(before, afterFile ? 'Avant' : 'Audit');
if (afterFile) {
    print(summarize(load(afterFile)), 'Après');
}
