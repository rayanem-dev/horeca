/** Test des actions v2 de l'API d'administration (POST /evaluation, POST /licence) : contre l'application (MODE=app) ou le serveur d'exemple de JawlaDev (MODE=mock).
 *  Application : BASE=http://127.0.0.1:8099 ADMINKEY=… MAILFILE=/tmp/ms-mail.log node php_port/tests/admin_actions.cjs
 *  Exemple     : MODE=mock BASE=http://127.0.0.1:8125 PREFIX=/horeca ADMINKEY=… node php_port/tests/admin_actions.cjs     (php -S 127.0.0.1:8125 docs/exemples/app-admin-mock.php avec JD_SECRET=…) */
const crypto = require('crypto'), fs = require('fs'), { execSync } = require('child_process');
const BASE = (process.env.BASE || 'http://127.0.0.1:8099').replace(/\/$/, ''), PRE = process.env.PREFIX || '', KEY = process.env.ADMINKEY || '', MOCK = process.env.MODE === 'mock', MAIL = process.env.MAILFILE || '';
let fails = 0; const ok = (n, c, d) => { if (!c) fails++; console.log((c ? 'OK   ' : 'FAIL ') + n + (c ? '' : '  → ' + (d || ''))); };
const hex = n => crypto.randomBytes(n).toString('hex');
async function call(method, route, body, o = {}) {
  const path = PRE + '/jawla-admin/v1/' + route, corps = body === undefined ? '' : (typeof body === 'string' ? body : JSON.stringify(body)), t = o.t ?? Math.floor(Date.now() / 1000), n = o.nonce ?? hex(16);
  const sig = o.sig ?? crypto.createHmac('sha256', o.key ?? KEY).update([method, path, t, n, crypto.createHash('sha256').update(corps).digest('hex')].join('\n')).digest('hex');
  const h = { 'X-Forwarded-Proto': 'https', 'X-JD-Time': String(t), 'X-JD-Nonce': n, 'X-JD-Sig': sig, 'Content-Type': 'application/json' };
  if (method === 'POST' && o.idem !== null) h['X-JD-Idem'] = o.idem ?? hex(16);
  const r = await fetch(BASE + path, { method, headers: h, body: method === 'POST' ? corps : undefined }); const txt = await r.text(); let j = null; try { j = JSON.parse(txt); } catch (e) {} return { s: r.status, j, txt };
}
const days = (d, n) => { const x = new Date(d + 'T12:00:00Z'); x.setUTCDate(x.getUTCDate() + n); return x.toISOString().slice(0, 10); };
(async () => {
  if (!KEY) { console.log('ADMINKEY manquant'); process.exit(2); }
  const today = new Date().toISOString().slice(0, 10), tag = hex(2);
  let c = await call('GET', 'clients'); const avant = c.j.clients.length; ok('GET /clients fonctionne toujours', c.s === 200 && Array.isArray(c.j.clients));
  // ── évaluation ──
  const idem = hex(16), corps = { nom: 'Entreprise d\'essai ' + tag, contact_email: 'resp-' + tag + '@exemple.test', jours: 14 };
  let r = await call('POST', 'evaluation', corps, { idem }); ok('évaluation → 200 et client d\'essai', r.s === 200 && r.j.ok && r.j.client.licence.type === 'essai' && r.j.client.licence.statut === 'essai' && r.j.client.licence.fin === days(today, 14), r.s + ' ' + r.txt.slice(0, 200));
  const id = r.j && r.j.client ? r.j.client.id : '';
  ok('la réponse ne contient aucun mot de passe', !/pass|pw|mdp|mot_de_passe|secret/i.test(r.txt.replace(/contact_email/g, '')), r.txt.slice(0, 200));
  const rejeu = await call('POST', 'evaluation', corps, { idem }); ok('même X-JD-Idem → même résultat, rien refait', rejeu.s === 200 && rejeu.txt === r.txt);
  c = await call('GET', 'clients'); ok('un seul client créé malgré le rejeu', c.j.clients.length === avant + 1, avant + ' → ' + c.j.clients.length);
  if (!MOCK && MAIL) {
    const m = fs.readFileSync(MAIL, 'utf8'), bloc = m.split('----\n').filter(x => x.includes(corps.contact_email)).pop() || '';
    ok('e-mail d\'invitation envoyé à l\'adresse du responsable', bloc.includes('TO: ' + corps.contact_email) && /invitation\.php\?c=[a-z0-9-]+&t=[a-f0-9]{48}/.test(bloc), bloc.slice(0, 200));
    ok('l\'e-mail ne contient aucun mot de passe', !/Mot de passe temporaire|mot de passe : [^c]/i.test(bloc.replace('Mot de passe : celui que vous aurez choisi', '')), bloc);
    const lien = (bloc.match(/(https?:\/\/\S+invitation\.php\?c=\S+)/) || [])[1];
    const url = lien.replace(/^https?:\/\/[^/]+/, BASE); let p = await fetch(url); ok('le lien d\'invitation affiche le formulaire', p.status === 200 && (await p.text()).includes('Choisissez votre mot de passe'));
    const pw = 'Mot-de-passe-Test-2026!'; p = await fetch(url, { method: 'POST', headers: { 'Content-Type': 'application/x-www-form-urlencoded' }, body: new URLSearchParams({ c: id, t: url.split('t=')[1], pw: 'court', pw2: 'court' }) }); ok('mot de passe trop faible refusé', (await p.text()).includes('class="ko"'));
    p = await fetch(url, { method: 'POST', headers: { 'Content-Type': 'application/x-www-form-urlencoded' }, body: new URLSearchParams({ c: id, t: url.split('t=')[1], pw, pw2: pw }) }); ok('mot de passe choisi par le lien', (await p.text()).includes('Mot de passe enregistré'));
    p = await fetch(url); ok('le lien ne sert qu\'une fois', p.status === 404);
    const l = await (await fetch(BASE + '/api.php', { method: 'POST', body: JSON.stringify({ fn: 'apiLogin', args: ['admin', pw], t: id }) })).json(); ok('le client se connecte avec le mot de passe choisi', l.ok === true, JSON.stringify(l).slice(0, 120));
  }
  // ── validations de l'évaluation ──
  for (const [n, b] of [['jours = 0', { ...corps, jours: 0 }], ['jours = 61', { ...corps, jours: 61 }], ['e-mail invalide', { ...corps, contact_email: 'pas-un-mail' }], ['nom vide', { ...corps, nom: '' }]]) { r = await call('POST', 'evaluation', b); ok('évaluation refusée (422) : ' + n, r.s === 422 && r.j && r.j.ok === false, r.s + ' ' + r.txt.slice(0, 100)); }
  r = await call('POST', 'evaluation', '[1,2'); ok('corps illisible → 400', r.s === 400, r.s);
  r = await call('POST', 'evaluation', corps, { idem: null }); ok('sans X-JD-Idem → 400', r.s === 400, r.s);
  // ── licence ──
  const lic = async (b, o) => call('POST', 'licence', { id, ...b }, o); const fin0 = days(today, 14);
  r = await lic({ action: 'prolonger', jours: 10 }); ok('prolonger de 10 jours', r.s === 200 && r.j.client.licence.fin === days(fin0, 10), r.s + ' ' + r.txt.slice(0, 160));
  r = await lic({ action: 'fin', date: days(today, 40) }); ok('fixer la fin', r.s === 200 && r.j.client.licence.fin === days(today, 40), r.s + ' ' + r.txt.slice(0, 160));
  r = await lic({ action: 'suspendre' }); ok('suspendre', r.s === 200 && r.j.client.licence.statut === 'suspendu', r.s + ' ' + r.txt.slice(0, 160));
  if (!MOCK) { const l = await (await fetch(BASE + '/api.php', { method: 'POST', body: JSON.stringify({ fn: 'apiLogin', args: ['admin', 'x'], t: id }) })).json(); ok('client suspendu : accès refusé par l\'application', l.ok === false && /suspendu/i.test(l.error), JSON.stringify(l)); r = await lic({ action: 'suspendre' }); ok('suspendre un client déjà suspendu → 409', r.s === 409, r.s); }
  r = await lic({ action: 'reactiver' }); ok('réactiver', r.s === 200 && r.j.client.licence.statut === 'essai', r.s + ' ' + r.txt.slice(0, 160));
  r = await lic({ action: 'convertir', type: 'mensuel', fin: days(today, 31), limite_utilisateurs: 25 }); ok('convertir en mensuel', r.s === 200 && r.j.client.licence.type === 'mensuel' && r.j.client.licence.statut === 'actif' && r.j.client.licence.fin === days(today, 31) && r.j.client.limite_utilisateurs === 25, r.s + ' ' + r.txt.slice(0, 200));
  r = await lic({ action: 'convertir', type: 'annuel', fin: days(today, 365) }); ok('convertir un client déjà payant → 409', r.s === 409, r.s);
  r = await call('POST', 'licence', { id: 'inconnu-0000', action: 'suspendre' }); ok('client inconnu → 404', r.s === 404, r.s);
  r = await call('POST', 'licence', { id, action: 'nimporte' }); ok('action inconnue → 422', r.s === 422, r.s);
  if (!MOCK) {
    r = await lic({ action: 'prolonger', jours: 0 }); ok('prolonger de 0 jour → 422', r.s === 422, r.s);
    r = await lic({ action: 'fin', date: '2026-02-31' }); ok('date inexistante → 422', r.s === 422, r.s);
    r = await lic({ action: 'fin', date: 'demain' }); ok('date illisible → 422', r.s === 422, r.s);
    const id2 = (await call('POST', 'evaluation', { ...corps, nom: 'Second ' + tag, contact_email: 'second-' + tag + '@exemple.test' })).j.client.id;
    r = await call('POST', 'licence', { id: id2, action: 'convertir', type: 'mensuel', fin: days(today, -3) }); ok('convertir avec une fin passée → 422', r.s === 422, r.s);
    r = await call('POST', 'licence', { id: id2, action: 'convertir', type: 'trimestriel', fin: days(today, 30) }); ok('type de licence inconnu → 422', r.s === 422, r.s);
    r = await call('POST', 'licence', { id: id2, action: 'suspendre' }); const autre = await call('GET', 'clients'); ok('une action ne touche qu\'un client', autre.j.clients.find(x => x.id === id).licence.statut === 'actif' && autre.j.clients.find(x => x.id === id2).licence.statut === 'suspendu');
    const aud = execSync('mysql -uroot hm -N', { input: "select event, code, detail from _ms_audit where event like 'api\\_%' and code='" + id + "' order by id" }).toString();
    ok('chaque action est journalisée (action, client, idem)', /api_evaluation/.test(aud) && /api_prolonger/.test(aud) && /api_convertir/.test(aud) && /idem=[a-f0-9]{16}/.test(aud), aud);
    ok('aucune suppression de client', (await call('GET', 'clients')).j.clients.length >= avant + 2);
  }
  // ── signature ──
  if (!MOCK) execSync('mysql -uroot hm -N', { input: 'delete from _ms_calls' }); // la limite de 30 appels / minute est testée à part
  r = await call('POST', 'licence', { id, action: 'suspendre' }, { sig: 'a'.repeat(64) }); ok('fausse signature → 401', r.s === 401, r.s);
  r = await call('POST', 'licence', { id, action: 'suspendre' }, { t: Math.floor(Date.now() / 1000) - 400 }); ok('heure périmée → 401', r.s === 401, r.s);
  const nn = hex(16); await call('POST', 'licence', { id, action: 'fin', date: days(today, 60) }, { nonce: nn }); r = await call('POST', 'licence', { id, action: 'fin', date: days(today, 61) }, { nonce: nn }); ok('nonce rejoué → 401', r.s === 401, r.s);
  r = await call('POST', 'licence', { id, action: 'suspendre' }, { key: 'autre-cle-' + 'x'.repeat(40) }); ok('mauvaise clé → 401', r.s === 401, r.s);
  console.log(fails ? '\n' + fails + ' ÉCHEC(S)' : '\nTOUT EST BON'); process.exit(fails ? 1 : 0);
})().catch(e => { console.error(e); process.exit(1); });
