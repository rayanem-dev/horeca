/**
 * manuel_build.cjs — fabrique le manuel illustré et la rubrique d'aide de l'application à partir de manuel_contenu.cjs.
 *   node outils/manuel_captures.cjs   (captures d'écran, à relancer quand un écran change)
 *   node outils/manuel_build.cjs      → manuel/Manuel_Utilisateur.htm, manuel/Manuel_Utilisateur.pdf, Aide_UI.html
 */
const fs = require('fs'), path = require('path'), { execSync } = require('child_process');
const ROOT = path.resolve(__dirname, '..'), C = require('./manuel_contenu.cjs');
const esc = s => String(s).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
const has = f => fs.existsSync(path.join(ROOT, 'manuel', 'img', f + '.png'));
const compte = C.chapitres.reduce((t, c) => t + (c.captures || []).length, 0);

function chapitreHtml(c, i) {
  return `<section class="chap" id="${c.id}"><h2><span class="num">${i + 1}</span> ${esc(c.titre)}</h2>
  <p class="meta"><b>Qui :</b> ${c.qui.map(esc).join(' · ')} &nbsp;|&nbsp; <b>Où :</b> ${esc(c.menu)}</p>
  <p class="but">${esc(c.but)}</p>
  <h3>Pas à pas</h3><ol>${c.etapes.map(e => '<li>' + esc(e) + '</li>').join('')}</ol>
  ${(c.captures || []).filter(k => has(k.fichier)).map(k => `<figure><img src="img/${k.fichier}.png" alt="${esc(k.legende)}"><figcaption>${esc(k.legende)}</figcaption></figure>`).join('')}
  ${c.astuces && c.astuces.length ? '<div class="astuce"><b>À savoir</b><ul>' + c.astuces.map(a => '<li>' + esc(a) + '</li>').join('') + '</ul></div>' : ''}</section>`;
}

const css = `
@page { size: A4; margin: 16mm 14mm }
*{box-sizing:border-box}body{font:14px/1.55 "Segoe UI",Arial,sans-serif;color:#16202b;margin:0;background:#fff}
main{max-width:900px;margin:0 auto;padding:24px}
.couv{padding:60px 0 30px;border-bottom:4px solid #0a68a8;margin-bottom:24px}.couv h1{font-size:34px;margin:0 0 6px;color:#08466f}.couv p{margin:2px 0;color:#455566}
h2{font-size:22px;color:#08466f;margin:0 0 4px;border-bottom:1px solid #d9e0e7;padding-bottom:4px}h3{font-size:15px;margin:14px 0 4px}
.num{display:inline-block;background:#0a68a8;color:#fff;border-radius:6px;padding:0 9px;margin-right:6px;font-size:18px}
.chap{margin:0 0 34px;page-break-inside:auto}.meta{color:#455566;margin:4px 0}.but{font-weight:600;margin:6px 0}
figure{margin:12px 0;page-break-inside:avoid}figure img{width:100%;border:1px solid #d9e0e7;border-radius:8px}figcaption{font-size:12px;color:#64717f;text-align:center;margin-top:3px}
.astuce{background:#eef5fb;border-left:4px solid #0a68a8;padding:8px 12px;border-radius:0 6px 6px 0;margin-top:10px}.astuce ul{margin:4px 0 0 18px;padding:0}
table{border-collapse:collapse;width:100%;margin:8px 0}td,th{border:1px solid #d9e0e7;padding:6px 9px;text-align:left;vertical-align:top}th{background:#eef2f6}
.toc a{color:#0a68a8;text-decoration:none}.toc li{margin:2px 0}
@media print{.chap{break-inside:auto}h2{break-after:avoid}}`;

const COPY = (function () { const m = /EDITEUR_ = \{ nom: '([^']+)', email: '([^']+)'/.exec(fs.readFileSync(path.join(ROOT, 'Service.gs'), 'utf8')); return '© ' + new Date().getFullYear() + ' ' + m[1] + ' · ' + m[2]; })();
const html = `<!doctype html><html lang="fr"><head><meta charset="utf-8"><title>${esc(C.titre)}</title><style>${css}</style></head><body><main>
<div class="couv"><h1>${esc(C.titre)}</h1><p>${esc(C.version)} — édité le ${new Date().toLocaleDateString('fr-FR')}</p><p>Captures réalisées avec les données de démonstration de l'application.</p></div>
${C.intro.map(p => '<p>' + esc(p) + '</p>').join('')}
<h2>Les rôles</h2><table><tr><th>Rôle</th><th>Ce qu'il fait</th></tr>${C.roles.map(r => '<tr><td><b>' + esc(r[0]) + '</b></td><td>' + esc(r[1]) + '</td></tr>').join('')}</table>
<h2>Sommaire</h2><ol class="toc">${C.chapitres.map((c, i) => `<li><a href="#${c.id}">${esc(c.titre)}</a> <span style="color:#64717f">— ${esc(c.menu)}</span></li>`).join('')}</ol>
${C.chapitres.map(chapitreHtml).join('\n')}
<section class="chap"><h2>Questions fréquentes</h2><table>${C.faq.map(f => '<tr><td><b>' + esc(f[0]) + '</b></td><td>' + esc(f[1]) + '</td></tr>').join('')}</table></section>
<section class="chap"><h2>Glossaire</h2><table>${C.glossaire.map(g => '<tr><td><b>' + esc(g[0]) + '</b></td><td>' + esc(g[1]) + '</td></tr>').join('')}</table></section>
</main></body></html>`;

fs.mkdirSync(path.join(ROOT, 'manuel'), { recursive: true });
fs.writeFileSync(path.join(ROOT, 'manuel', 'Manuel_Utilisateur.htm'), html);

// ── Rubrique « Aide et manuel » de l'application : texte seul (les captures restent dans le manuel), recherche et filtre par rôle
const data = { intro: C.intro, roles: C.roles, chapitres: C.chapitres.map(c => ({ id: c.id, titre: c.titre, qui: c.qui, menu: c.menu, but: c.but, etapes: c.etapes, astuces: c.astuces || [] })), faq: C.faq, glossaire: C.glossaire };
const aide = `<div id="ai-root" data-notranslate>
  <div class="mb-5"><h1 class="display text-2xl">Aide et manuel</h1>
    <p class="hint">Mode d'emploi de l'application, chapitre par chapitre. Le manuel illustré (avec captures d'écran, PDF) est fourni par le Gérant.</p></div>
  <div class="panel p-4 mb-4 flex flex-wrap items-end gap-3">
    <div class="flex-1" style="min-width:14rem"><label class="label" for="ai-q">Rechercher</label><input class="input" id="ai-q" placeholder="Ex. caisse, signature, inventaire, incident…"></div>
    <label class="flex items-center gap-2 text-sm"><input type="checkbox" id="ai-role" checked> Seulement ce qui concerne mon rôle</label>
  </div>
  <div id="ai-list"></div>
  <div class="panel p-4 mt-4"><h2 class="display text-lg mb-2">Les rôles</h2><table class="tbl"><tbody id="ai-roles"></tbody></table></div>
  <div class="panel p-4 mt-4"><h2 class="display text-lg mb-2">Questions fréquentes</h2><div id="ai-faq"></div></div>
  <div class="panel p-4 mt-4"><h2 class="display text-lg mb-2">Glossaire</h2><table class="tbl"><tbody id="ai-glo"></tbody></table></div>
</div>
<script>
(function () {
  const D = ${JSON.stringify(data).replace(/</g, '\\u003c')};
  // Étiquettes de rôle utilisées dans « Qui » pour chaque code de rôle
  const TAGS = { ADMIN: [''], OPERATIONS: ['DOP', 'Tous'], SUPERVISEUR: ['Superviseur', 'Tous'], ACHAT: ['Acheteur', 'Tous'], DAF: ['DAF', 'Tous'], INTENDANT: ['Responsable de base', 'Tous'], CHEF: ['Chef', 'Tous'], MAGASINIER: ['Magasinier', 'Tous'] };
  const $a = function (id) { return document.getElementById(id); };
  const role = function () { return (APP.ctx && APP.ctx.user && APP.ctx.user.role) || 'ADMIN'; };
  const concerne = function (c) { const t = TAGS[role()] || ['Tous']; return role() === 'ADMIN' || c.qui.some(function (q) { return t.some(function (x) { return x && q.indexOf(x) === 0; }); }); };
  window.moduleInit = function () {
    $a('ai-roles').innerHTML = D.roles.map(function (r) { return '<tr><td class="font-semibold">' + esc(r[0]) + '</td><td>' + esc(r[1]) + '</td></tr>'; }).join('');
    $a('ai-faq').innerHTML = D.faq.map(function (f) { return '<details class="mb-2"><summary class="font-semibold cursor-pointer">' + esc(f[0]) + '</summary><p class="mt-1 text-sm">' + esc(f[1]) + '</p></details>'; }).join('');
    $a('ai-glo').innerHTML = D.glossaire.map(function (g) { return '<tr><td class="font-semibold">' + esc(g[0]) + '</td><td>' + esc(g[1]) + '</td></tr>'; }).join('');
    $a('ai-q').oninput = liste; $a('ai-role').onchange = liste; liste();
  };
  function liste() {
    const q = $a('ai-q').value.trim().toLowerCase(), seul = $a('ai-role').checked;
    const L = D.chapitres.filter(function (c) { return (!seul || concerne(c)) && (!q || (c.titre + ' ' + c.but + ' ' + c.menu + ' ' + c.etapes.join(' ') + ' ' + c.astuces.join(' ')).toLowerCase().indexOf(q) >= 0); });
    $a('ai-list').innerHTML = L.length ? L.map(function (c) {
      return '<details class="panel p-4 mb-3"' + (q ? ' open' : '') + '><summary class="cursor-pointer"><span class="display text-lg">' + esc(c.titre) + '</span><br><span class="hint">' + esc(c.menu) + ' · ' + esc(c.qui.join(', ')) + '</span></summary>' +
        '<p class="mt-2 font-semibold">' + esc(c.but) + '</p><ol class="mt-2" style="list-style:decimal;padding-left:1.4rem">' + c.etapes.map(function (e) { return '<li class="mb-1 text-sm">' + esc(e) + '</li>'; }).join('') + '</ol>' +
        (c.astuces.length ? '<div class="mt-2 p-3 rounded" style="background:#eef5fb"><b class="text-sm">À savoir</b><ul class="text-sm" style="list-style:disc;padding-left:1.2rem">' + c.astuces.map(function (a) { return '<li>' + esc(a) + '</li>'; }).join('') + '</ul></div>' : '') + '</details>';
    }).join('') : '<div class="panel p-8 text-center hint">Aucun chapitre ne correspond. Décochez « Seulement ce qui concerne mon rôle » ou changez la recherche.</div>';
  }
})();
</script>
`;
fs.writeFileSync(path.join(ROOT, 'Aide_UI.html'), aide);
console.log('Manuel HTML et Aide_UI.html écrits (' + compte + ' captures prévues).');

// ── PDF du manuel (Chromium via Playwright)
try {
  let pw; try { pw = require('playwright'); } catch (e) { pw = require(execSync('npm root -g').toString().trim() + '/playwright'); }
  (async () => {
    const b = await pw.chromium.launch(), p = await b.newPage();
    await p.goto('file://' + path.join(ROOT, 'manuel', 'Manuel_Utilisateur.htm'));
    await p.waitForTimeout(500);
    await p.pdf({ path: path.join(ROOT, 'manuel', 'Manuel_Utilisateur.pdf'), format: 'A4', printBackground: true, margin: { top: '14mm', bottom: '14mm', left: '12mm', right: '12mm' }, displayHeaderFooter: true,
      headerTemplate: '<span></span>', footerTemplate: '<div style="font-size:8px;width:100%;text-align:center;color:#777">Gestion de restauration multi-sites — Manuel utilisateur — ' + COPY + ' — page <span class="pageNumber"></span> / <span class="totalPages"></span></div>' });
    await b.close(); console.log('PDF écrit.');
  })();
} catch (e) { console.log('PDF non généré :', e.message); }
