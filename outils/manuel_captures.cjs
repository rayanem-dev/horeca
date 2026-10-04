/**
 * manuel_captures.cjs — prend les captures d'écran du manuel avec le VRAI code de l'application (serveur local en mémoire, données de démonstration).
 * Prérequis (une fois) : npm i playwright tailwindcss@3  (dans un dossier de travail) ; chromium fourni par Playwright.
 * Utilisation : node outils/manuel_captures.cjs  → écrit manuel/img/*.png
 */
const fs = require('fs'), path = require('path'), { execSync } = require('child_process');
const ROOT = path.resolve(__dirname, '..');
const { boot } = require('./gas_local.cjs');
const contenu = require('./manuel_contenu.cjs');

function playwright() {
  try { return require('playwright'); } catch (e) { return require(execSync('npm root -g').toString().trim() + '/playwright'); }
}

function tailwindCss() {
  const work = fs.mkdtempSync('/tmp/tw-'), cfg = path.join(work, 'tailwind.config.js'), inp = path.join(work, 'in.css'), out = path.join(work, 'out.css');
  fs.writeFileSync(cfg, `module.exports = { content: ['${ROOT}/*.html'], corePlugins: {}, theme: { extend: {} } };`);
  fs.writeFileSync(inp, '@tailwind base;@tailwind components;@tailwind utilities;');
  const bin = fs.existsSync('/tmp/tw/node_modules/.bin/tailwindcss') ? '/tmp/tw/node_modules/.bin/tailwindcss' : 'npx tailwindcss';
  execSync(`${bin} -c ${cfg} -i ${inp} -o ${out} --minify`, { stdio: 'pipe', cwd: fs.existsSync('/tmp/tw') ? '/tmp/tw' : work });
  return fs.readFileSync(out, 'utf8');
}

function pageHtml(app, css) {
  let idx = fs.readFileSync(path.join(ROOT, 'Index_UI.html'), 'utf8');
  const brand = app.run('brandingJson_()');
  const inc = f => () => fs.readFileSync(path.join(ROOT, f + '.html'), 'utf8');
  idx = idx.replace('<?!= brand ?>', () => brand).replace("<?!= include_('Login_UI') ?>", inc('Login_UI')).replace("<?!= include_('Client_Core_UI') ?>", inc('Client_Core_UI'))
    .replace("<?!= include_('Export_UI') ?>", inc('Export_UI')).replace("<?!= include_('I18n_UI') ?>", inc('I18n_UI'))
    .replace(/<script src="https:\/\/cdn\.tailwindcss\.com"><\/script>/, () => '<style>' + css + '</style>')
    .replace(/<link[^>]*fonts\.g[^>]*>/g, '');
  const shim = `<script>window.google={script:{run:(function mk(ok,ko){return new Proxy({},{get:function(t,k){
    if(k==='withSuccessHandler')return function(f){return mk(f,ko)};if(k==='withFailureHandler')return function(f){return mk(ok,f)};
    return function(){var a=[].slice.call(arguments);window.__gas(k,a).then(function(r){ok&&ok(r)},function(e){ko&&ko(e)})}}})})()}};</script>`;
  return idx.replace('<head>', '<head>' + shim);
}

// Variables d'environnement : LANG_UI=ar (interface en arabe), MARQUE=horeca (identité et logo du client), SORTIE=dossier, SEULEMENT=a,b (liste de captures)
const LANG_UI = process.env.LANG_UI || 'fr', MARQUE = process.env.MARQUE || '', SEULEMENT = process.env.SEULEMENT ? process.env.SEULEMENT.split(',') : null;

async function main() {
  const app = await boot({ demo: true, universel: true, client: MARQUE || undefined });
  let appV = null; const baseV = async () => (appV = appV || await boot({ demo: false, universel: true, client: MARQUE || undefined }));
  const css = tailwindCss(), html = pageHtml(app, css), file = '/tmp/manuel_page.html';
  fs.writeFileSync(file, html);
  const { chromium } = playwright(), browser = await chromium.launch(), out = process.env.SORTIE ? path.resolve(process.env.SORTIE) : path.join(ROOT, 'manuel', 'img');
  fs.mkdirSync(out, { recursive: true });
  const caps = []; contenu.chapitres.forEach(c => (c.captures || []).forEach(k => caps.push(k)));
  const only = process.argv[2];
  let n = 0;
  for (const k of caps) {
    if (only && k.fichier !== only) continue;
    if (SEULEMENT && SEULEMENT.indexOf(k.fichier) < 0) continue;
    const page = await browser.newPage({ viewport: k.viewport ? { width: k.viewport[0], height: k.viewport[1] } : { width: 1360, height: k.plein ? 1500 : 840 } });
    if (!k.invitation) await page.addInitScript(() => { try { localStorage.setItem('pwa_invite_ferme', String(Date.now())); } catch (e) {} }); // la bande « Installer » n'apparaît que sur sa propre capture
    await page.route('**/*', r => { const u = r.request().url(); return u.startsWith('file:') || u.startsWith('data:') ? r.continue() : r.abort(); });
    const A = k.vierge ? await baseV() : app;
    await page.exposeFunction('__gas', async (fn, args) => { const r = A.call(fn, ...args); return JSON.parse(JSON.stringify(r === undefined ? null : r)); });
    page.on('pageerror', e => console.log('  ! erreur page', k.fichier, e.message));
    await page.goto('file://' + file);
    await page.waitForTimeout(300);
    if (k.prep) app.run(k.prep);
    if (k.login) {
      await page.fill('#lg-login', k.login); await page.fill('#lg-pw', k.pw || 'Demo@2026'); await page.click('#lg-submit');
      await page.waitForSelector('#menu [data-mod]', { state: 'attached', timeout: 8000 });
      if (!k.replie) await page.evaluate(() => document.querySelectorAll('#menu .nav-group.closed').forEach(g => g.classList.remove('closed')));
      if (k.menu) { await page.click('#menu >> text="' + k.menu + '"', { timeout: 5000 }).catch(async () => { await page.click('#menu >> text=' + k.menu); }); await page.waitForTimeout(600); }
      const hier = new Date(Date.now() - 864e5), iso = hier.getFullYear() + '-' + String(hier.getMonth() + 1).padStart(2, '0') + '-' + String(hier.getDate()).padStart(2, '0');
      for (const c0 of (k.clics || [])) {
        const av = new Date(Date.now() - 2 * 864e5), isoAv = av.getFullYear() + '-' + String(av.getMonth() + 1).padStart(2, '0') + '-' + String(av.getDate()).padStart(2, '0');
        const c = c0.replace('{hier}', iso).replace('{avant}', isoAv);
        if (c.startsWith('js:')) { await page.evaluate(c.slice(3)); await page.waitForTimeout(900); continue; }
        if (c.startsWith('fill:')) { const [sel, val] = c.slice(5).split('='); await page.fill(sel, val); await page.waitForTimeout(700); continue; }
        await page.click(c, { timeout: 5000 }).catch(e => console.log('  ! clic ignoré', k.fichier, c)); await page.waitForTimeout(500); }
    }
    await page.waitForTimeout(k.attente || 600);
    if (k.pdf) { // aperçu d'un document PDF : on intercepte le téléchargement et on en fait une image de la première page
      await page.evaluate(() => { window.__blobs = []; window.saveBlob_ = function (b, n) { const r = new FileReader(); r.onload = function () { window.__blobs.push({ n: n, d: r.result }); }; r.readAsDataURL(b); }; });
      await page.click(k.pdf, { timeout: 5000 }).catch(() => console.log('  ! bouton PDF introuvable', k.fichier));
      await page.waitForTimeout(2500);
      const b = await page.evaluate(() => (window.__blobs || [])[0]);
      if (b) { const tmp = '/tmp/apercu_' + k.fichier + '.pdf'; fs.writeFileSync(tmp, Buffer.from(b.d.split(',')[1], 'base64'));
        execSync(`python3 -c "import fitz,sys; d=fitz.open('${tmp}'); d[0].get_pixmap(dpi=${k.dpi || 100}).save('${path.join(out, k.fichier + '.png')}')"`); await page.close(); n++; console.log('apercu PDF', k.fichier); continue; }
      console.log('  ! aucun PDF produit', k.fichier);
    }
    if (LANG_UI === 'ar') { await page.evaluate(() => window.i18n && window.i18n.setLang('ar')); await page.waitForTimeout(900); }
    await page.screenshot({ path: path.join(out, k.fichier + '.png') });
    await page.close(); n++; console.log('capture', k.fichier);
  }
  await browser.close();
  console.log(n + ' capture(s).');
}
main().catch(e => { console.error(e); process.exit(1); });
