/** Test CSP : injecte exactement la CSP de jawladev.com sur toutes les réponses, ouvre l'application, se connecte avec le bouton démo et parcourt les écrans.
 *  Usage : node php_port/tests/csp_check.cjs [http://127.0.0.1:8099/]   (échoue si une violation CSP ou une erreur JS apparaît) */
const { chromium } = require('playwright');
const CSP = "default-src 'self'; script-src 'self'; style-src 'self' 'unsafe-inline'; img-src 'self' data: https://*.jawladev.com; media-src 'self'; font-src 'self' data:; connect-src 'self' https://*.jawladev.com; object-src 'none'; base-uri 'self'; form-action 'self'; frame-ancestors 'none'";
const URL_ = process.argv[2] || 'http://127.0.0.1:8099/';
(async () => {
  const b = await chromium.launch(); const ctx = await b.newContext({ viewport: process.env.MOBILE ? { width: 390, height: 780 } : { width: 1280, height: 800 } }); const page = await ctx.newPage();
  const errs = [], ext = [];
  page.on('console', m => { if (m.type() === 'error') errs.push('console: ' + m.text().slice(0, 200)); });
  page.on('pageerror', e => errs.push('pageerror: ' + String(e).slice(0, 200)));
  page.on('requestfailed', r => errs.push('requête échouée: ' + r.url().slice(0, 120)));
  await page.route('**/*', async route => {
    const u = route.request().url(); if (!u.startsWith(URL_) && !u.startsWith('data:') && !u.startsWith('blob:')) ext.push(u);
    try { const r = await route.fetch(); await route.fulfill(process.env.NOCSP ? { response: r } : { response: r, headers: { ...r.headers(), 'content-security-policy': CSP } }); } catch (e) { await route.abort(); }
  });
  if (process.env.LANGUE) await ctx.addInitScript(l => { try { localStorage.setItem('horeca_lang', l); } catch (e) {} }, process.env.LANGUE);
  await page.goto(URL_, { waitUntil: 'networkidle' });
  const vis = await page.locator('#lg-login').isVisible().catch(() => false);
  console.log('page de connexion visible :', vis);
  let ok = vis;
  if (vis) {
    if (process.env.LOGIN) { if (await page.locator('#lg-ent').isVisible().catch(() => false)) await page.fill('#lg-ent', process.env.ENT || 'demo'); await page.fill('#lg-login', process.env.LOGIN); await page.fill('#lg-pw', process.env.PW || 'Demo@2026'); await page.click('#lg-submit'); }
    else { console.log('bouton démo absent :', !(await page.locator('#lg-demo').count())); if (await page.locator('#lg-ent').isVisible().catch(() => false)) await page.fill('#lg-ent', 'demo'); await page.fill('#lg-login', 'demo'); await page.fill('#lg-pw', 'demo'); await page.click('#lg-submit'); }
    await page.waitForSelector('#content', { timeout: 30000 }).catch(() => {}); await page.waitForTimeout(2500);
    const n = await page.locator('#menu a, #menu button, nav a').count(); console.log('entrées de menu :', n);
    ok = n > 3;
    // ouvre chaque écran du menu (y compris les groupes repliés) et vérifie que le contenu s'affiche
    const mods = await page.$$eval('.nav-item[data-mod]', els => els.map(e => e.dataset.mod)); console.log('écrans :', mods.length);
    let vides = 0;
    for (const m of mods) {
      await page.evaluate(m => document.querySelector('.nav-item[data-mod="' + m + '"]').click(), m); await page.waitForTimeout(+(process.env.WAIT || 700));
      const len = await page.$eval('#content', e => e.innerText.trim().length).catch(() => 0);
      const h1 = await page.$eval('#content h1', e => e.innerText.trim()).catch(() => null), err = await page.$eval('#content', e => /Chargement…|impossible/.test(e.innerText)).catch(() => false);
      if (len < 20 || h1 === '' || err) { vides++; console.log('  écran KO :', m, '(h1=' + JSON.stringify(h1) + ')'); }
    }
    ok = ok && vides === 0;
    if (process.env.LANGUE) { const st = await page.evaluate(() => [document.documentElement.lang, document.documentElement.dir, document.querySelector('#menu').innerText.slice(0, 40)]); console.log('langue appliquée :', JSON.stringify(st)); const exp = { ar: 'rtl', en: 'ltr' }[process.env.LANGUE]; if (st[0] !== process.env.LANGUE || st[1] !== exp || (process.env.LANGUE === 'ar' && !/[\u0600-\u06FF]/.test(st[2])) || (process.env.LANGUE === 'en' && /Tableau de bord/.test(st[2]))) { console.log('  langue KO'); ok = false; } }
  }
  console.log('origines externes demandées :', ext.length ? ext.join(' | ') : 'aucune');
  console.log('erreurs :', errs.length); errs.slice(0, 12).forEach(e => console.log('  ' + e));
  await page.screenshot({ path: process.env.SHOT || '/tmp/csp.png' });
  await b.close();
  process.exit(ok && !errs.length && !ext.length ? 0 : 1);
})();
