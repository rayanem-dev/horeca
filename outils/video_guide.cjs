/**
 * video_guide.cjs — film de démonstration (parcours résumé) avec sous-titres, enregistré avec le VRAI code de l'application.
 *   node outils/video_guide.cjs [horeca]  → manuel/Video_Guide[_Horeca].webm
 */
const fs = require('fs'), path = require('path'), { execSync } = require('child_process');
const ROOT = path.resolve(__dirname, '..');
const { boot } = require('./gas_local.cjs');
const MARQUE = process.argv[2] === 'horeca' ? 'horeca' : '';
function playwright() { try { return require('playwright'); } catch (e) { return require(execSync('npm root -g').toString().trim() + '/playwright'); } }
function tailwindCss() {
  const work = fs.mkdtempSync('/tmp/tw-'), cfg = path.join(work, 'tailwind.config.js'), inp = path.join(work, 'in.css'), out = path.join(work, 'out.css');
  fs.writeFileSync(cfg, `module.exports = { content: ['${ROOT}/*.html'], theme: { extend: {} } };`); fs.writeFileSync(inp, '@tailwind base;@tailwind components;@tailwind utilities;');
  const bin = fs.existsSync('/tmp/tw/node_modules/.bin/tailwindcss') ? '/tmp/tw/node_modules/.bin/tailwindcss' : 'npx tailwindcss';
  execSync(`${bin} -c ${cfg} -i ${inp} -o ${out} --minify`, { stdio: 'pipe', cwd: fs.existsSync('/tmp/tw') ? '/tmp/tw' : work }); return fs.readFileSync(out, 'utf8');
}
function pageHtml(app, css) {
  let idx = fs.readFileSync(path.join(ROOT, 'Index_UI.html'), 'utf8'); const brand = app.run('brandingJson_()'); const inc = f => () => fs.readFileSync(path.join(ROOT, f + '.html'), 'utf8');
  idx = idx.replace('<?!= brand ?>', () => brand).replace("<?!= include_('Login_UI') ?>", inc('Login_UI')).replace("<?!= include_('Client_Core_UI') ?>", inc('Client_Core_UI'))
    .replace("<?!= include_('Export_UI') ?>", inc('Export_UI')).replace("<?!= include_('I18n_UI') ?>", inc('I18n_UI'))
    .replace(/<script src="https:\/\/cdn\.tailwindcss\.com"><\/script>/, () => '<style>' + css + '</style>').replace(/<link[^>]*fonts\.g[^>]*>/g, '');
  const shim = `<script>window.google={script:{run:(function mk(ok,ko){return new Proxy({},{get:function(t,k){
    if(k==='withSuccessHandler')return function(f){return mk(f,ko)};if(k==='withFailureHandler')return function(f){return mk(ok,f)};
    return function(){var a=[].slice.call(arguments);window.__gas(k,a).then(function(r){ok&&ok(r)},function(e){ko&&ko(e)})}}})})()}};</script>`;
  return idx.replace('<head>', '<head>' + shim);
}
const CAPT = `(function(){var d=document.getElementById('__cap');if(!d){d=document.createElement('div');d.id='__cap';d.style.cssText='position:fixed;left:50%;bottom:28px;transform:translateX(-50%);max-width:80%;background:rgba(22,32,43,.92);color:#fff;font:600 24px/1.35 Segoe UI,Arial,sans-serif;padding:14px 26px;border-radius:14px;z-index:99999;text-align:center;box-shadow:0 6px 24px rgba(0,0,0,.35)';document.body.appendChild(d);}d.textContent=window.__t;d.style.display=window.__t?'block':'none';})()`;

(async () => {
  const app = await boot({ demo: true, universel: true, client: MARQUE || undefined });
  const html = pageHtml(app, tailwindCss()), file = '/tmp/video_page.html'; fs.writeFileSync(file, html);
  const tmp = fs.mkdtempSync('/tmp/vid-'), { chromium } = playwright(), browser = await chromium.launch();
  const ctx = await browser.newContext({ viewport: { width: 1280, height: 720 }, recordVideo: { dir: tmp, size: { width: 1280, height: 720 } } });
  const page = await ctx.newPage();
  await page.addInitScript(() => { try { localStorage.setItem('pwa_invite_ferme', String(Date.now())); } catch (e) {} });
  await page.route('**/*', r => { const u = r.request().url(); return u.startsWith('file:') || u.startsWith('data:') ? r.continue() : r.abort(); });
  await page.exposeFunction('__gas', async (fn, args) => { const r = app.call(fn, ...args); return JSON.parse(JSON.stringify(r === undefined ? null : r)); });
  const say = async (t, ms) => { await page.evaluate(t => { window.__t = t; }, t); await page.evaluate(CAPT); await page.waitForTimeout(ms || 2500); };
  const login = async (u, pw) => { await page.evaluate(() => { try { localStorage.clear(); sessionStorage.clear(); localStorage.setItem('pwa_invite_ferme', String(Date.now())); } catch (e) {} }); await page.goto('file://' + file); await page.waitForTimeout(700); if (!(await page.isVisible('#lg-login'))) { await page.evaluate(() => { try { sessionStorage.clear(); } catch (e) {} }); await page.reload(); await page.waitForTimeout(900); } await page.fill('#lg-login', u); await page.fill('#lg-pw', pw || 'Demo@2026'); await page.click('#lg-submit'); await page.waitForSelector('#menu [data-mod]', { state: 'attached', timeout: 8000 }); await page.evaluate(() => document.querySelectorAll('#menu .nav-group.closed').forEach(g => g.classList.remove('closed'))); await page.waitForTimeout(900); };
  const go = async (m, ms) => { await page.evaluate(() => { if (window.closeModal) closeModal(); }); await page.click('#menu >> text="' + m + '"', { timeout: 3000 }).catch(async () => { await page.click('#menu >> text=' + m, { timeout: 3000 }).catch(() => console.log('menu introuvable', m)); }); await page.waitForTimeout(ms || 1200); };
  const nom = MARQUE ? 'votre établissement' : 'votre site';

  await page.goto('file://' + file); await page.waitForTimeout(800);
  await say('Gestion de restauration multi-sites — visite guidée en 2 minutes', 3000);
  await login('demo.rb1');
  await say('Responsable de ' + nom + ' : chaque profil arrive sur ses propres chiffres et ses points à traiter', 3500);
  await go('Mes commandes'); await say('Commander : l\'application propose la commande depuis le stock', 2200);
  await page.click('#cmd-auto').catch(() => {}); await say('Besoins des menus, stock et livraisons en route : tout est calculé', 3500);
  await go('Menus et bons de sortie'); await say('Menus du jour et bons de sortie calculés depuis les recettes', 3500);
  await go('Attachements clients'); await say('Attachements signés par le client : la base de la facturation', 3500);
  await go('Caisse du site (achats locaux)'); await say('Caisse du site : chaque dépense est tracée et entre en stock', 3500);
  await go('Incidents et réclamations'); await page.click('#ic-new').catch(() => {}); await page.waitForTimeout(900);
  await page.evaluate('document.querySelector("#modal-panel [data-esign]") && document.querySelector("#modal-panel [data-esign]").scrollIntoView()');
  await say('Signature électronique : chacun signe avec son propre compte', 3500);
  await login('demo.dop');
  await say('Direction des opérations : validation des commandes, rapports du jour de chaque base', 3500);
  await go('Rapports'); await page.click('#rp-go').catch(() => {}); await say('20 rapports en PDF et Excel, un clic sur une ligne ouvre le document', 3500);
  await login('admin', 'Admin@2026');
  await say('Direction générale : le tableau de bord de toute l\'entreprise', 3500);
  await page.evaluate(() => window.i18n && window.i18n.setLang('ar')); await say('Français, English, العربية — à votre image : logo, couleurs, devise', 3500);
  await page.evaluate(() => window.i18n && window.i18n.setLang('fr')); await page.waitForTimeout(400);
  await page.evaluate(() => { document.body.innerHTML = '<div style="position:fixed;inset:0;background:#1D4E5F;color:#fff;font-family:Segoe UI,Arial,sans-serif;display:flex;flex-direction:column;align-items:center;justify-content:center;text-align:center"><div style="font-size:46px;font-weight:700">Une démonstration avec vos produits et vos sites ?</div><div style="font-size:30px;margin-top:30px;color:#F0B429">Rayane Redha Madani — Rayane M.</div><div style="font-size:30px;margin-top:12px">0670779792 · rayanem@gmail.com</div><div style="font-size:34px;margin-top:34px;font-weight:700">horeca.jawladev.com</div><div style="font-size:24px;margin-top:8px;color:#CFE3E9">identifiant demo · mot de passe demo</div></div>'; });
  await page.waitForTimeout(4000);
  const v = page.video(); await ctx.close(); await browser.close();
  const src = await v.path(), dst = path.join(ROOT, 'manuel', MARQUE ? 'Video_Guide_Horeca.webm' : 'Video_Guide.webm');
  fs.copyFileSync(src, dst); console.log('vidéo', dst, fs.statSync(dst).size);
})().catch(e => { console.error(e); process.exit(1); });
