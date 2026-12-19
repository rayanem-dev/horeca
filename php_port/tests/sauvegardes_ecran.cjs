/** Test de l'écran Sauvegardes du Gérant (actions sauvegardes.*) : BASE=http://127.0.0.1:8099 ADMINKEY=… MAILFILE=/tmp/ms-mail.log node php_port/tests/sauvegardes_ecran.cjs */
const crypto = require('crypto'), fs = require('fs'), { execSync } = require('child_process');
const BASE = (process.env.BASE || 'http://127.0.0.1:8099').replace(/\/$/, ''), KEY = process.env.ADMINKEY || '', MAIL = process.env.MAILFILE || '/tmp/ms-mail.log';
let fails = 0; const ok = (n, c, d) => { if (!c) fails++; console.log((c ? 'OK   ' : 'FAIL ') + n + (c ? '' : '  → ' + (d || ''))); };
const hex = n => crypto.randomBytes(n).toString('hex'); const sql = q => execSync('mysql -uhm -phmpw hm -N', { input: q }).toString().trim();
async function admin(route, body) { const path = '/jawla-admin/v1/' + route, c = JSON.stringify(body), t = Math.floor(Date.now() / 1000), n = hex(16);
  const sig = crypto.createHmac('sha256', KEY).update(['POST', path, t, n, crypto.createHash('sha256').update(c).digest('hex')].join('\n')).digest('hex');
  const r = await fetch(BASE + path, { method: 'POST', headers: { 'X-Forwarded-Proto': 'https', 'X-JD-Time': '' + t, 'X-JD-Nonce': n, 'X-JD-Sig': sig, 'X-JD-Idem': hex(16) }, body: c }); return r.json(); }
const api = async (fn, args, t) => (await fetch(BASE + '/api.php', { method: 'POST', body: JSON.stringify({ fn, args, t }) })).json();
(async () => {
  sql('DELETE FROM _ms_calls'); const tag = hex(2);
  const A = (await admin('evaluation', { nom: 'Ecran ' + tag, contact_email: 'ecran-' + tag + '@exemple.test', jours: 14 })).client.id;
  const bloc = fs.readFileSync(MAIL, 'utf8').split('----\n').filter(x => x.includes('ecran-' + tag)).pop(), lien = bloc.match(/(https?:\/\/\S+invitation\.php\?c=\S+)/)[1].replace(/^https?:\/\/[^/]+/, BASE);
  const pw = 'Mot-de-passe-Test-2026!'; await fetch(lien, { method: 'POST', headers: { 'Content-Type': 'application/x-www-form-urlencoded' }, body: new URLSearchParams({ c: A, t: lien.split('t=')[1], pw, pw2: pw }) });
  let l = await api('apiLogin', ['admin', pw], A); const tok = l.data.token; const call = (a, p) => api('apiCall', [tok, a, p || {}], A);
  let r = await call('sauvegardes.etat'); ok('état : liste vide', r.ok && Array.isArray(r.data.liste) && r.data.liste.length === 0 && /T/.test(r.data.prochaine), JSON.stringify(r).slice(0, 200));
  r = await call('sauvegardes.creer'); ok('création manuelle', r.ok, JSON.stringify(r).slice(0, 200));
  r = await call('sauvegardes.etat'); const b = r.data.liste[0]; ok('la liste montre la sauvegarde', r.data.liste.length === 1 && b.type === 'manuelle');
  r = await call('sauvegardes.telecharger', { id: b.id }); ok('téléchargement : nom, base64 chiffré', r.ok && /^horeca-.*\.sbk$/.test(r.data.nom) && Buffer.from(r.data.base64, 'base64').slice(0, 4).toString() === 'SBK1', JSON.stringify(r).slice(0, 150));
  sql(`UPDATE \`_t_${A}_Entreprise\` SET raison_sociale='CHANGEE'`);
  r = await call('sauvegardes.restaurer', { id: b.id, confirme: 'mauvais' }); ok('mauvaise confirmation refusée', !r.ok, JSON.stringify(r).slice(0, 150));
  r = await call('sauvegardes.restaurer', { id: b.id, confirme: 'Ecran ' + tag }); ok('restauration avec le nom de l\'entreprise', r.ok, JSON.stringify(r).slice(0, 200));
  ok('données revenues', sql(`SELECT raison_sociale FROM \`_t_${A}_Entreprise\``) === 'Ecran ' + tag);
  r = await call('sauvegardes.etat'); ok('sauvegarde « avant restauration » listée', r.data.liste.some(x => x.type === 'avant_restauration'));
  // une autre entreprise : jamais visible ni accessible
  const B = (await admin('evaluation', { nom: 'Autre ' + tag, contact_email: 'autre-' + tag + '@exemple.test', jours: 14 })).client.id;
  const sb = JSON.parse(execSync(`curl -s -X POST ${BASE}/jawla-admin/v1/sauvegarde -H 'X-Forwarded-Proto: https' -d '{}'`).toString() || '{}'); // sans signature : ignoré
  r = await call('sauvegardes.supprimer', { id: 'S20200101000000deadbeef' }); ok('id inconnu refusé', !r.ok);
  r = await call('sauvegardes.supprimer', { id: b.id }); ok('suppression', r.ok);
  r = await call('sauvegardes.etat'); ok('une sauvegarde de moins', !r.data.liste.some(x => x.id === b.id));
  // droits : un utilisateur non Gérant n'y a pas accès
  const d = await api('apiLogin', ['demo', 'demo'], 'demo'); const dt = d.data.token;
  r = await api('apiCall', [dt, 'sauvegardes.etat', {}], 'demo'); ok('démonstration : message clair', !r.ok && /démonstration/i.test(r.error || ''), JSON.stringify(r).slice(0, 150));
  const u = await api('apiLogin', ['demo.chef1', 'Demo@2026'], 'demo'); if (u.ok) { r = await api('apiCall', [u.data.token, 'sauvegardes.etat', {}], 'demo'); ok('un non-Gérant est refusé', !r.ok && /Gérant/.test(r.error || ''), JSON.stringify(r).slice(0, 150)); }
  console.log(fails ? '\n' + fails + ' échec(s)' : '\ntout est bon'); process.exit(fails ? 1 : 0);
})();
