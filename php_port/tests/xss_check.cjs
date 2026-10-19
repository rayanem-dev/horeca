let pw; try { pw = require('playwright'); } catch (e) { pw = require(require('child_process').execSync('npm root -g').toString().trim() + '/playwright'); }
const BASE = process.env.BASE || 'http://127.0.0.1:8097/';
(async () => {
  const b = await pw.chromium.launch(), p = await b.newPage(); let alerts = 0;
  p.on('dialog', d => { alerts++; d.dismiss(); });
  await p.route('**/*', r => { const u = r.request().url(); return u.startsWith(BASE) || u.startsWith('data:') ? r.continue() : r.abort(); });
  await p.goto(BASE); await p.fill('#lg-login', 'demo.achat'); await p.fill('#lg-pw', 'Demo@2026'); await p.click('#lg-submit');
  await p.waitForSelector('#menu [data-mod]', { state: 'attached' });
  for (const m of ['ACHATS', 'BONS_COMMANDE', 'CATALOGUE', 'MAGASIN']) { await p.evaluate(c => openModule(c), m); await p.waitForTimeout(900); }
  await p.evaluate(c => openModule(c), 'ACHATS'); await p.waitForTimeout(800); for (const t of ['Fournisseurs', 'Nouvel achat', 'Nouveau fournisseur']) { await p.click('text=' + t, { timeout: 2000 }).catch(() => {}); await p.waitForTimeout(500); }
  const seen = await p.evaluate(() => document.body.innerHTML.includes('Evil'));
  console.log('fournisseur piégé affiché:', seen, '| scripts exécutés (alert):', alerts, alerts === 0 ? 'OK' : 'KO');
  await b.close();
})();
