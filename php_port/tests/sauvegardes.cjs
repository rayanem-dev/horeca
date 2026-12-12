/** Test des routes de sauvegarde de l'API d'administration : BASE=http://127.0.0.1:8099 ADMINKEY=… node php_port/tests/sauvegardes.cjs
 *  Nécessite la base locale (mysql -uhm -phmpw hm) pour modifier les données entre sauvegarde et restauration. */
const crypto = require('crypto'), { execSync } = require('child_process');
const BASE = (process.env.BASE || 'http://127.0.0.1:8099').replace(/\/$/, ''), KEY = process.env.ADMINKEY || '';
let fails = 0; const ok = (n, c, d) => { if (!c) fails++; console.log((c ? 'OK   ' : 'FAIL ') + n + (c ? '' : '  → ' + (d || ''))); };
const hex = n => crypto.randomBytes(n).toString('hex');
const sql = q => execSync('mysql -uhm -phmpw hm -N', { input: q }).toString().trim();
async function call(method, route, body, o = {}) {
  const path = '/jawla-admin/v1/' + route, corps = body === undefined ? '' : JSON.stringify(body), t = Math.floor(Date.now() / 1000), n = hex(16);
  const sig = crypto.createHmac('sha256', KEY).update([method, path, t, n, crypto.createHash('sha256').update(corps).digest('hex')].join('\n')).digest('hex');
  const h = { 'X-Forwarded-Proto': 'https', 'X-JD-Time': String(t), 'X-JD-Nonce': n, 'X-JD-Sig': sig, 'Content-Type': 'application/json' };
  if (method === 'POST') h['X-JD-Idem'] = o.idem ?? hex(16);
  const r = await fetch(BASE + path, { method, headers: h, body: method === 'POST' ? corps : undefined }); const txt = await r.text(); let j = null; try { j = JSON.parse(txt); } catch (e) {} return { s: r.status, j, txt };
}
(async () => {
  if (!KEY) { console.log('ADMINKEY manquant'); process.exit(2); }
  sql('DELETE FROM _ms_calls');
  const tag = hex(2), mk = async n => (await call('POST', 'evaluation', { nom: n + ' ' + tag, contact_email: n.toLowerCase() + '-' + tag + '@exemple.test', jours: 14 })).j.client.id;
  const A = await mk('Alpha'), B = await mk('Bravo'); const UA = A.toUpperCase(), UB = B.toUpperCase();
  let r = await call('GET', 'sauvegardes'); ok('liste : 200, app, prochaine', r.s === 200 && r.j.app === 'horeca' && Array.isArray(r.j.sauvegardes) && /T/.test(r.j.prochaine), r.txt.slice(0, 200));
  r = await call('POST', 'sauvegarde', { espace: 'demo', type: 'manuelle' }); ok('la démonstration est exclue (404)', r.s === 404, r.s);
  r = await call('POST', 'sauvegarde', { espace: UA, type: 'bidon' }); ok('type invalide → 400', r.s === 400, r.s);
  const idem = hex(16); r = await call('POST', 'sauvegarde', { espace: UA, type: 'manuelle' }, { idem }); const sa = r.j && r.j.sauvegardes && r.j.sauvegardes[0];
  ok('sauvegarde du client A', r.s === 200 && sa && sa.espace === UA && sa.type === 'manuelle', r.txt.slice(0, 300));
  const rej = await call('POST', 'sauvegarde', { espace: UA, type: 'manuelle' }, { idem }); ok('même X-JD-Idem : rien de refait', rej.s === 200 && rej.txt === r.txt);
  r = await call('GET', 'sauvegardes'); ok('une seule sauvegarde pour A après le rejeu', r.j.sauvegardes.filter(x => x.espace === UA).length === 1);
  ok('la liste ne contient aucune donnée métier', r.j.sauvegardes.every(x => Object.keys(x).every(k => ['id','espace','type','portee','date','taille','sha256','statut','garde','version_app','version_schema','sha256_fichier','nom','auteur','par','application','nom_fichier'].includes(k))), JSON.stringify(r.j.sauvegardes).slice(0, 200));
  const sb = (await call('POST', 'sauvegarde', { espace: UB, type: 'manuelle' })).j.sauvegardes[0];
  const se = (await call('POST', 'sauvegarde', { espace: 'ADMIN', type: 'manuelle' })).j.sauvegardes[0]; ok('sauvegarde de l\'espace éditeur', se && se.portee === 'editeur', JSON.stringify(se));
  // téléchargement
  r = await call('GET', 'sauvegardes/' + sa.id + '/fichier'); ok('lien de téléchargement', r.s === 200 && r.j.url && r.j.sha256, r.txt.slice(0, 200));
  const url = r.j.url.replace(/^https?:\/\/[^/]+/, BASE); const f = await fetch(url, { headers: { 'X-Forwarded-Proto': 'https' } }); const oct = Buffer.from(await f.arrayBuffer());
  ok('fichier chiffré, empreinte exacte', f.status === 200 && oct.slice(0, 4).toString() === 'SBK1' && crypto.createHash('sha256').update(oct).digest('hex') === r.j.sha256, f.status);
  ok('aucune donnée en clair dans le fichier', !oct.toString('latin1').includes('raison_sociale') && !oct.toString('latin1').includes('CREATE TABLE'));
  const f2 = await fetch(url, { headers: { 'X-Forwarded-Proto': 'https' } }); ok('le lien ne sert qu\'une fois', f2.status === 404, f2.status);
  r = await call('GET', 'sauvegardes/S20200101000000deadbeef/fichier'); ok('sauvegarde inconnue → 404', r.s === 404, r.s);
  // données : modifier A et B, restaurer A
  const ta = `_t_${A}_Entreprise`, tb = `_t_${B}_Entreprise`;
  const avantA = sql(`SELECT raison_sociale FROM \`${ta}\``), avantB = sql(`SELECT raison_sociale FROM \`${tb}\``);
  sql(`UPDATE \`${ta}\` SET raison_sociale='MODIFIEE'`); sql(`UPDATE \`${tb}\` SET raison_sociale='MODIFIEE B'`);
  r = await call('POST', 'restauration', { id: sb.id, espace: UA, confirme: UA }); ok('fichier de B vers A refusé (409)', r.s === 409, r.s + ' ' + r.txt);
  r = await call('POST', 'restauration', { id: se.id, espace: UA, confirme: UA }); ok('fichier éditeur vers une entreprise refusé (409)', r.s === 409, r.s);
  r = await call('POST', 'restauration', { id: sa.id, espace: 'ADMIN', confirme: 'admin' }); ok('fichier entreprise vers l\'éditeur refusé (409)', r.s === 409, r.s);
  r = await call('POST', 'restauration', { id: sa.id, espace: UA, confirme: 'mauvais' }); ok('mauvaise confirmation → 400', r.s === 400, r.s);
  r = await call('POST', 'restauration', { id: sa.id, espace: 'tous', confirme: 'tous' }); ok('« tous » refusé (400)', r.s === 400, r.s);
  ok('rien n\'a changé après les refus', sql(`SELECT raison_sociale FROM \`${ta}\``) === 'MODIFIEE');
  r = await call('POST', 'restauration', { id: sa.id, espace: UA, confirme: UA }); ok('restauration de A', r.s === 200 && r.j.ok, r.s + ' ' + r.txt.slice(0, 200));
  ok('A retrouve ses données', sql(`SELECT raison_sociale FROM \`${ta}\``) === avantA, sql(`SELECT raison_sociale FROM \`${ta}\``));
  ok('B n\'a pas été touché', sql(`SELECT raison_sociale FROM \`${tb}\``) === 'MODIFIEE B');
  r = await call('GET', 'sauvegardes'); ok('sauvegarde « avant_restauration » créée', r.j.sauvegardes.some(x => x.espace === UA && x.type === 'avant_restauration'));
  ok('l\'annuaire des clients est intact', sql(`SELECT COUNT(*) FROM _ms_clients WHERE code IN ('${A}','${B}')`) === '2');
  const api = await (await fetch(BASE + '/api.php', { method: 'POST', body: JSON.stringify({ fn: 'apiLogin', args: ['admin', 'x'], t: A }) })).json(); ok('l\'application répond encore pour A après restauration', api && typeof api === 'object');
  // sans signature
  const nu = await fetch(BASE + '/jawla-admin/v1/sauvegardes', { headers: { 'X-Forwarded-Proto': 'https' } }); ok('sans signature → 401', nu.status === 401, nu.status);
  const tous = await call('POST', 'sauvegarde', { espace: 'tous', type: 'auto' }); ok('sauvegarde « tous »', tous.s === 200 && tous.j.sauvegardes.length >= 3 && !tous.j.sauvegardes.some(x => x.espace === 'DEMO'), tous.txt.slice(0, 200));
  console.log(fails ? '\n' + fails + ' échec(s)' : '\ntout est bon'); process.exit(fails ? 1 : 0);
})();
