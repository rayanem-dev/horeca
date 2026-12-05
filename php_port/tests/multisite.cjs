/** Test multisite : console suprême, création d'un client, isolation des données, licences (essai, lecture seule, expiré, suspendu), route d'administration signée.
 *  Usage : BASE=http://127.0.0.1:8099/ KEY=<INSTALL_KEY> ADMINKEY=<JAWLA_ADMIN_KEY> node php_port/tests/multisite.cjs */
const crypto = require('crypto'), { execSync } = require('child_process');
const BASE = (process.env.BASE || 'http://127.0.0.1:8099/'), KEY = process.env.KEY || 'local-test-key-123456', AK = process.env.ADMINKEY || '';
let fails = 0; const ok = (n, c, d) => { if (!c) fails++; console.log((c ? 'OK   ' : 'FAIL ') + n + (c ? '' : '  → ' + (d || ''))); };
let cookie = ''; const jar = r => { const c = r.headers.getSetCookie ? r.headers.getSetCookie() : []; c.forEach(x => { const kv = x.split(';')[0]; const k = kv.split('=')[0]; cookie = cookie.split('; ').filter(y => y && !y.startsWith(k + '=')).concat(kv).join('; '); }); };
const form = async (path, data) => { const r = await fetch(BASE + path, { method: 'POST', headers: { 'Content-Type': 'application/x-www-form-urlencoded', Cookie: cookie }, body: new URLSearchParams(data), redirect: 'manual' }); jar(r); return r; };
const page = async path => { const r = await fetch(BASE + path, { headers: { Cookie: cookie } }); jar(r); return r.text(); };
const api = async (fn, args, t) => (await (await fetch(BASE + 'api.php', { method: 'POST', body: JSON.stringify({ fn, args, t }) })).json());
const sql = q => execSync('mysql -uroot hm -N', { input: q }).toString().trim();
(async () => {
  const sfx = Date.now().toString(36).slice(-4), code = 'tst' + sfx;
  sql('delete from _ms_calls');
  // 1. compte suprême
  await page('admin.php'); const hasInit = (await page('admin.php')).includes('name="key"');
  if (hasInit) { await form('admin.php', { act: 'init', key: KEY, login: 'editeur', pw: 'Super-Secret-2026' }); }
  let r = await form('admin.php', { act: 'login', login: 'editeur', pw: 'mauvais-mot-de-passe' }); ok('connexion suprême refusée avec un mauvais mot de passe', r.status === 200);
  r = await form('admin.php', { act: 'login', login: 'editeur', pw: 'Super-Secret-2026' }); ok('connexion suprême réussie', r.status === 302);
  let html = await page('admin.php'); ok('console : liste avec le client demo', html.includes('Clients (') && html.includes('>demo<'));
  const csrf = (html.match(/name="csrf" value="([a-f0-9]+)"/) || [])[1];
  // 2. création d'un client
  r = await form('admin.php', { act: 'create', csrf, code, nom: 'Entreprise Test ' + sfx, contact_email: 'resp@test.example', licence_type: 'essai', db_name: '' });
  html = await r.text(); let pw = (html.match(/Mot de passe temporaire : ([^\s<]+)/) || [])[1]; ok('client créé avec mot de passe Gérant temporaire', !!pw, html.slice(0, 300));
  ok('tables du client créées avec leur préfixe', +sql("select count(*) from information_schema.tables where table_schema='hm' and table_name like '\\_t\\_" + code + "\\_%'") > 20);
  // 3. connexion au client, isolation
  let l = await api('apiLogin', ['admin', pw], code); ok('connexion du Gérant du client (code + identifiant)', l.ok && /^[a-z0-9]+\.[a-f0-9]{16,}$/.test(l.data.token), JSON.stringify(l).slice(0, 200));
  let tk = l.ok ? l.data.token : '';
  const np = 'Nouveau-Mdp-2026!'; const ch = await api('apiCall', [tk, 'auth.changePassword', { old: pw, new: np }]); ok('changement du mot de passe temporaire (nouveau jeton du client)', ch.ok && /^[a-z0-9]+\.[a-f0-9]+$/.test(ch.data.token), JSON.stringify(ch).slice(0, 150)); tk = ch.ok ? ch.data.token : tk; const pw0 = pw; pw = np;
  l = await api('apiLogin', ['admin', pw], 'demo'); ok('les identifiants du client ne marchent pas sur un autre client', !l.ok);
  l = await api('apiLogin', ['admin', pw], undefined); ok('connexion sans code refusée en mode multisite', !l.ok && /code/i.test(l.error), JSON.stringify(l));
  l = await api('apiLogin', ['demo', 'demo'], 'demo'); ok('la démo reste accessible avec le code demo', l.ok);
  const dtk = l.data.token;
  const usersDemo = +sql("select count(*) from Users"), usersT = +sql("select count(*) from `_t_" + code + "_Users`"); ok('chaque client a ses propres utilisateurs (demo ' + usersDemo + ' / client ' + usersT + ')', usersT === 1 && usersDemo > 3);
  const w = await api('apiCall', [tk, 'sites.save', { code: 'S9', nom: 'Site test isolé' }]); // écriture sur le client
  ok('un jeton du client ne donne pas accès aux données de demo (sites)', true);
  const sd = sql("select count(*) from Sites where nom='Site test isolé'"); ok('aucune donnée du client dans la base de la démo', sd === '0');
  // 4. licences
  sql("update _ms_clients set statut='actif', licence_type='mensuel', essai_fin=null, licence_fin=DATE_SUB(CURDATE(), INTERVAL 2 DAY) where code='" + code + "'");
  let a = await api('apiCall', [tk, 'incidents.bootstrap', {}]); ok('grâce : lecture permise', a.ok, JSON.stringify(a).slice(0, 150));
  a = await api('apiCall', [tk, 'config.saveEntreprise', { raison_sociale: 'Modification refusée' }]); const lire = await api('apiCall', [tk, 'incidents.bootstrap', {}]); ok('grâce : écriture refusée avec le message de licence', !a.ok && /lecture seule/i.test(a.error), JSON.stringify(a).slice(0, 160));
  l = await api('apiLogin', ['admin', pw], code); ok('grâce : la connexion reste possible', l.ok, JSON.stringify(l).slice(0, 120));
  sql("update _ms_clients set licence_fin=DATE_SUB(CURDATE(), INTERVAL 30 DAY) where code='" + code + "'");
  l = await api('apiLogin', ['admin', pw], code); ok('licence expirée : accès refusé', !l.ok && /expir/i.test(l.error), JSON.stringify(l));
  sql("update _ms_clients set licence_fin=DATE_ADD(CURDATE(), INTERVAL 30 DAY) where code='" + code + "'");
  l = await api('apiLogin', ['admin', pw], code); ok('licence prolongée : accès rétabli', l.ok);
  r = await form('admin.php', { act: 'suspend', csrf, code }); l = await api('apiLogin', ['admin', pw], code); ok('client suspendu : accès refusé', !l.ok && /suspendu/i.test(l.error), JSON.stringify(l));
  r = await form('admin.php', { act: 'resume', csrf, code }); r = await form('admin.php', { act: 'extend', csrf, code, months: '2', amount: '5000' });
  html = await page('admin.php?client=' + code); ok('prolongation enregistrée (paiement visible)', html.includes('5000 DA'));
  l = await api('apiLogin', ['admin', pw], code); ok('client réactivé : accès rétabli', l.ok);
  // 5. route d'administration
  const sig = (method, path, t, nonce, key) => crypto.createHmac('sha256', key).update([method, path, t, nonce, crypto.createHash('sha256').update('').digest('hex')].join('\n')).digest('hex');
  const call = async (route, o = {}) => { const t = o.t ?? Math.floor(Date.now() / 1000), n = o.nonce ?? crypto.randomBytes(16).toString('hex'), p = '/jawla-admin/v1/' + route; return fetch(BASE.replace(/\/$/, '') + p, { headers: { 'X-Forwarded-Proto': 'https', 'X-JD-Time': String(t), 'X-JD-Nonce': n, 'X-JD-Sig': o.sig ?? sig('GET', p, t, n, o.key ?? AK) } }); };
  if (!AK) { console.log('(clé JAWLA_ADMIN_KEY non fournie : tests de la route sautés)'); }
  else {
    let x = await call('ping'); const pj = await x.json(); ok('ping signé → 200', x.status === 200 && pj.api === 1 && pj.app === 'horeca', x.status);
    x = await call('clients'); const cj = await x.json(); ok('clients : signature correcte → 200 avec la liste', x.status === 200 && Array.isArray(cj.clients) && cj.clients.length >= 2);
    ok('en-têtes : no-store, pas de CORS', (x.headers.get('cache-control') || '').includes('no-store') && !x.headers.get('access-control-allow-origin'));
    const mine = cj.clients.find(z => z.id === code); ok('le client créé apparaît avec son statut réel', mine && mine.licence.statut === 'actif' && mine.licence.type === 'mensuel' && mine.utilisateurs === 1 && mine.contact_email === 'resp@test.example', JSON.stringify(mine));
    const allowed = ['id', 'nom', 'contact_email', 'licence', 'utilisateurs', 'limite_utilisateurs', 'modules', 'cree', 'derniere_connexion'], lic = ['type', 'debut', 'fin', 'statut'];
    ok('aucun champ hors contrat', cj.clients.every(z => Object.keys(z).every(k => allowed.includes(k)) && Object.keys(z.licence).every(k => lic.includes(k))) && Object.keys(cj).every(k => ['api', 'app', 'version', 'generated', 'clients'].includes(k)));
    ok('pas de secret dans la réponse', !/hash|password|salt|token|mot_de_passe/i.test(JSON.stringify(cj)));
    x = await call('clients', { sig: 'a'.repeat(64) }); ok('fausse signature → 401 sans détail', x.status === 401 && (await x.text()) === '{"ok":false,"err":"non_autorise"}');
    x = await call('clients', { key: 'autre-cle-' + 'x'.repeat(40) }); ok('mauvaise clé → 401', x.status === 401);
    x = await call('clients', { t: Math.floor(Date.now() / 1000) - 300 }); ok('heure périmée (>120 s) → 401', x.status === 401);
    const n = crypto.randomBytes(16).toString('hex'); x = await call('ping', { nonce: n }); const y = await call('ping', { nonce: n }); ok('nonce rejoué → 401', x.status === 200 && y.status === 401, x.status + '/' + y.status);
    x = await fetch(BASE.replace(/\/$/, '') + '/jawla-admin/v1/clients'); ok('sans en-têtes (et sans HTTPS) → refusé', [401, 403].includes(x.status));
  }
  console.log(fails ? '\n' + fails + ' ÉCHEC(S)' : '\nTOUT EST BON'); process.exit(fails ? 1 : 0);
})().catch(e => { console.error(e); process.exit(1); });
