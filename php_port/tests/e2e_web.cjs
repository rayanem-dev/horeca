// Parcours navigateur réel contre le serveur PHP (php -S) : connexion, ouverture de chaque module, clics de base.
const fs = require('fs'), { execSync } = require('child_process');
let pw; try { pw = require('playwright'); } catch (e) { pw = require(execSync('npm root -g').toString().trim() + '/playwright'); }
const BASE = process.env.BASE || 'http://127.0.0.1:8099/';
(async () => {
  const browser = await pw.chromium.launch(); const errs = []; let calls = 0, failed = 0;
  for (const [login, pwd] of [['demo.rb1', 'Demo@2026'], ['demo.dop', 'Demo@2026'], ['demo.daf', 'Demo@2026']]) {
    const page = await browser.newPage({ viewport: { width: 1360, height: 900 } });
    await page.route('**/*', r => { const u = r.request().url(); return u.startsWith(BASE) || u.startsWith('data:') ? r.continue() : r.abort(); });
    page.on('pageerror', e => errs.push(login + ' pageerror: ' + e.message));
    page.on('response', async r => { if (r.url().endsWith('api.php')) { calls++; if (r.status() !== 200) { failed++; errs.push(login + ' api ' + r.status()); } } });
    await page.goto(BASE); await page.waitForSelector('#lg-login');
    if (await page.locator('#lg-ent').isVisible().catch(() => false)) await page.fill('#lg-ent', process.env.ENT || 'demo'); await page.fill('#lg-login', login); await page.fill('#lg-pw', pwd); await page.click('#lg-submit');
    await page.waitForSelector('#menu [data-mod]', { state: 'attached', timeout: 15000 });
    const mods = await page.$$eval('#menu [data-mod]', els => els.map(e => e.getAttribute('data-mod')));
    for (const m of mods) {
      await page.evaluate(c => window.openModule && window.openModule(c), m); await page.waitForTimeout(700);
      const txt = await page.$eval('#content', el => el.innerText.length).catch(() => -1);
      const alerts = await page.$$eval('#toasts *', els => els.map(e => e.innerText).filter(t => /erreur|impossible|accès refusé/i.test(t))).catch(() => []);
      if (txt < 20 || alerts.length) errs.push(login + ' module ' + m + ' : texte=' + txt + ' ' + alerts.join('|'));
    }
    console.log(login, mods.length, 'modules ouverts');
    await page.close();
  }
  await browser.close();
  console.log('appels api:', calls, 'échecs http:', failed);
  console.log(errs.length ? 'PROBLÈMES:\n' + errs.join('\n') : 'AUCUNE ERREUR');
})().catch(e => { console.error(e); process.exit(1); });
