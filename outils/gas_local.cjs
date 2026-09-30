/**
 * gas_local.cjs — exécute le VRAI code serveur (.gs) en local, avec une base en mémoire à la place de Google Sheets.
 * Sert aux captures d'écran du manuel et aux essais : aucun accès à Google, aucune donnée réelle.
 *   const { boot } = require('./gas_local.cjs'); const app = await boot({ catalogue: true, demo: true });
 *   app.call('apiLogin', 'demo.rb1', 'Demo@2026')   // renvoie { ok, data }, comme google.script.run
 */
const fs = require('fs'), vm = require('vm'), crypto = require('crypto'), path = require('path');
const ROOT = path.resolve(__dirname, '..');

function parseCsv(txt) {
  const rows = []; let row = [], cur = '', q = false;
  for (let i = 0; i < txt.length; i++) {
    const ch = txt[i];
    if (q) { if (ch === '"') { if (txt[i + 1] === '"') { cur += '"'; i++; } else q = false; } else cur += ch; }
    else if (ch === '"') q = true; else if (ch === ',') { row.push(cur); cur = ''; } else if (ch === '\n') { row.push(cur); rows.push(row); row = []; cur = ''; } else if (ch !== '\r') cur += ch;
  }
  if (cur || row.length) { row.push(cur); rows.push(row); }
  return rows;
}

async function boot(opt) {
  opt = opt || {};
  const T = {}, cache = new Map(), props = { PEPPER: 'poivre-de-test-' + 'x'.repeat(40) };
  const fmt = (d, tz, f) => { const p = n => String(n).padStart(2, '0'); const m = { yyyy: d.getFullYear(), MM: p(d.getMonth() + 1), dd: p(d.getDate()), HH: p(d.getHours()), mm: p(d.getMinutes()), ss: p(d.getSeconds()) }; return f.replace(/yyyy|MM|dd|HH|mm|ss/g, k => m[k]); };
  const stub = () => new Proxy(function () {}, { get: (t, k) => k === 'getLastRow' ? () => 1 : k === 'getSheets' ? () => [1, 2] : k === 'getSheetByName' ? () => stub() : stub(), apply: () => stub() });
  const ctx = {
    console, Math, Date, JSON, Object, Array, String, Number, Boolean, RegExp, Error, isNaN, parseInt, parseFloat, Map, Set, encodeURIComponent, decodeURIComponent, Logger: { log: m => { if (opt.verbose) console.log('[log]', m); } },
    Utilities: { getUuid: () => crypto.randomUUID(), sleep() {}, formatDate: fmt, base64Encode: b => Buffer.from(b).toString('base64'),
      computeHmacSha256Signature: (v, k) => Array.from(crypto.createHmac('sha256', String(k)).update(String(v)).digest()).map(b => b > 127 ? b - 256 : b) },
    Session: { getScriptTimeZone: () => 'Africa/Algiers' },
    CacheService: { getScriptCache: () => ({ get: k => cache.has(k) ? cache.get(k) : null, put: (k, v) => { cache.set(k, v); }, remove: k => { cache.delete(k); } }) },
    PropertiesService: { getScriptProperties: () => ({ getProperty: k => props[k] || null, setProperty: (k, v) => { props[k] = v; } }) },
    HtmlService: { createHtmlOutputFromFile: f => ({ getContent: () => fs.readFileSync(path.join(ROOT, f + '.html'), 'utf8') }) },
    DriveApp: {}, LockService: { getScriptLock: () => ({ waitLock() {}, releaseLock() {} }) }, SpreadsheetApp: {}
  };
  vm.createContext(ctx);
  ctx.T = T;
  const files = fs.readdirSync(ROOT).filter(f => f.endsWith('.gs')).sort((a, b) => (a === 'Service.gs' ? -1 : b === 'Service.gs' ? 1 : a.localeCompare(b)));
  let src = files.map(f => {
    let s = fs.readFileSync(path.join(ROOT, f), 'utf8');
    if (f === 'Service.gs') { // remplace la couche Google Sheets par une base en mémoire
      const a = s.indexOf('const Db_ = {'), b = s.indexOf('\n};', a) + 3;
      s = s.slice(0, a) + `const Db_ = {
  ss_() { return __stub(); },
  sheet_() { return __stub(); },
  all(n) { return (T[n] || []).map(x => Object.assign({}, x)); },
  find(n, f) { const r = (T[n] || []).find(f); return r ? Object.assign({}, r) : undefined; },
  insert(n, o) { (T[n] = T[n] || []).push(Object.assign({}, o)); },
  insertMany(n, a) { (T[n] = T[n] || []); a.forEach(o => T[n].push(Object.assign({}, o))); },
  update(n, k, v, p) { const r = (T[n] || []).find(x => x[k] === v); if (!r) return false; Object.assign(r, p); return true; },
  replace(n, drop, add) { T[n] = (T[n] || []).filter(x => !drop(x)).concat(add.map(o => Object.assign({}, o))); }
};` + s.slice(b);
    }
    return s;
  }).join('\n');
  src += '\nfunction createSheetIfMissing_() {}\nfunction addColumnsIfMissing_() {}\n';
  ctx.__stub = stub;
  vm.runInContext(src, ctx, { filename: 'app.gs' });
  const run = c => vm.runInContext(c, ctx);
  run('setup()');
  if (opt.catalogue !== false) { // catalogue réel du dépôt
    const rows = parseCsv(fs.readFileSync(path.join(ROOT, 'Catalogue_Produits.csv'), 'utf8')), h = rows[0];
    T.Catalogue_Produits = rows.slice(1).filter(r => r.length > 3).map(r => { const o = {}; h.forEach((k, i) => { o[k] = r[i]; }); o.actif = o.actif === 'TRUE'; o.prix_reference = o.prix_reference === '' ? '' : Number(o.prix_reference);
      ['seuil_alerte', 'qte_reappro', 'grammage_ref_g'].forEach(k => { if (o[k] === undefined) o[k] = ''; }); return o; });
  }
  if (opt.demo) {
    run('demoData()');
    run(`Db_.update('Entreprise', 'ent_id', 'ENT', { raison_sociale: 'HORECA Algérie SARL', raison_sociale_ar: 'أوريكا الجزائر ش.ذ.م.م', adresse: 'Centre ville In Amenas, Local 01 — W. Illizi', telephone: '023 87 39 42', email: 'contact@horeca-dz.example', rc: '11/B/0602140 33/00', identifiant_fiscal: '001133060005530', article_imposition: '33060002470' })`);
  }
  // Le compte admin reçoit un mot de passe connu
  const salt = 'sel-admin'; run(`Db_.update('Users', 'login', 'admin', { salt: '${salt}', password_hash: Auth_.hash_('Admin@2026', '${salt}'), must_change_pw: false })`);
  return { T, ctx, run, call: (fn, ...args) => { ctx.__args = args; return run(fn + '.apply(null, __args)'); } };
}
module.exports = { boot };
