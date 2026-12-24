/**
 * kit_captures.cjs — captures d'écran du kit commercial et du manuel, prises sur la VRAIE application PHP (démonstration, données fictives).
 *   BASE=http://127.0.0.1:8099/ [LANG_UI=fr|en|ar] [SORTIE=manuel/img_tamwin] [SEULEMENT=a,b] NODE_PATH=$(npm root -g) node outils/kit_captures.cjs
 * Reprend la liste de outils/manuel_contenu.cjs (identifiant, menu, clics). Les captures qui exigent une préparation côté serveur (prep), une base vierge,
 * un aperçu PDF ou l'invitation d'installation sont ignorées (l'ancienne image est conservée). L'interface est prise dans la langue demandée.
 */
const fs = require('fs'), path = require('path');
const { chromium } = require('playwright');
const ROOT = path.resolve(__dirname, '..'), contenu = require('./manuel_contenu.cjs');
const BASE = process.env.BASE || 'http://127.0.0.1:8099/', LANG_UI = process.env.LANG_UI || 'fr';
const OUT = path.resolve(ROOT, process.env.SORTIE || 'manuel/img_tamwin'), SEUL = process.env.SEULEMENT ? process.env.SEULEMENT.split(',') : null;
(async () => {
  fs.mkdirSync(OUT, { recursive: true });
  const browser = await chromium.launch(); let ok = 0; const ko = [], ign = [];
  const caps = []; contenu.chapitres.forEach(c => (c.captures || []).forEach(k => caps.push(k)));
  for (const k of caps) {
    if (SEUL && SEUL.indexOf(k.fichier) < 0) continue;
    if (k.vierge || k.pdf) { ign.push(k.fichier); continue; }
    const ctx = await browser.newContext({ viewport: k.viewport ? { width: k.viewport[0], height: k.viewport[1] } : { width: 1360, height: k.plein ? 1500 : 840 }, deviceScaleFactor: 1 });
    const page = await ctx.newPage(); const err = [];
    page.on('pageerror', e => err.push(e.message));
    await page.addInitScript(l => { try { localStorage.setItem('horeca_lang', l); } catch (e) {} }, LANG_UI);
    await page.route('**/themedynamique.json', r => r.fulfill({ contentType: 'application/json', body: '{"actif":false}' })); // pas de décor de fête sur les captures commerciales
    try {
      await page.goto(BASE + (k.login ? '?c=demo' : ''), { waitUntil: 'load' }); await page.waitForTimeout(1200);
      if (k.login) {
        const gerant = k.login === 'admin'; await page.fill('#lg-login', gerant ? 'demo' : k.login); await page.fill('#lg-pw', gerant ? 'demo' : (k.pw || 'Demo@2026')); await page.click('#lg-submit');
        await page.waitForSelector('#menu [data-mod]', { state: 'attached', timeout: 15000 });
        if (!k.replie) await page.evaluate(() => document.querySelectorAll('#menu .nav-group.closed').forEach(g => g.classList.remove('closed')));
        if (k.menu) { await page.evaluate(() => window.i18n && window.i18n.setLang('fr')).catch(() => {}); await page.click('#menu >> text="' + k.menu + '"', { timeout: 5000 }).catch(async () => { await page.click('#menu >> text=' + k.menu, { timeout: 5000 }); }); await page.waitForTimeout(700); }
        const j = d => d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0');
        for (const c0 of (k.clics || [])) {
          const c = c0.replace('{hier}', j(new Date(Date.now() - 864e5))).replace('{avant}', j(new Date(Date.now() - 2 * 864e5)));
          if (c.startsWith('js:')) { await page.evaluate(c.slice(3)); await page.waitForTimeout(900); continue; }
          if (c.startsWith('fill:')) { const [sel, val] = c.slice(5).split('='); await page.fill(sel, val); await page.waitForTimeout(700); continue; }
          await page.click(c, { timeout: 5000 }).catch(() => console.log('  ! clic ignoré', k.fichier, c)); await page.waitForTimeout(500);
        }
      }
      if (!k.invitation) await page.addStyleTag({ content: '.bi-pill,.bi-tip{display:none!important}' }); // pas de pastille « Installer » sur les captures
      await page.waitForTimeout(k.attente || 700);
      if (LANG_UI !== 'fr') { await page.evaluate(l => window.i18n && window.i18n.setLang(l), LANG_UI); await page.waitForTimeout(1000);
        if (!(k.clics || []).length) { await page.evaluate(() => { const a = document.querySelector('#menu [aria-current="page"]'); if (a) a.click(); }); await page.waitForTimeout(1500); } } // écran redessiné dans la langue (dates, chiffres)
      await page.screenshot({ path: path.join(OUT, k.fichier + '.png') }); ok++; console.log('capture', k.fichier, err.length ? '(erreurs JS: ' + err.length + ')' : '');
    } catch (e) { ko.push(k.fichier); console.log('  ✗', k.fichier, e.message.split('\n')[0]); }
    await ctx.close();
  }
  await browser.close(); console.log(`${ok} capture(s) ; ${ko.length} échec(s) ${ko.join(',')} ; ignorées (ancienne image conservée) : ${ign.join(',')}`);
})();
