/**
 * gas_local.cjs — exécute le VRAI code serveur (.gs) en local, avec une base en mémoire à la place de Google Sheets.
 * Sert aux captures d'écran du manuel et aux essais : aucun accès à Google, aucune donnée réelle.
 *   const { boot } = require('./gas_local.cjs'); const app = await boot({ catalogue: true, demo: true });
 *   app.call('apiLogin', 'demo.rb1', 'Demo@2026')   // renvoie { ok, data }, comme google.script.run
 */
const fs = require('fs'), vm = require('vm'), crypto = require('crypto'), path = require('path');
const ROOT = path.resolve(__dirname, '..');

const LOGO_NEUTRE = 'data:image/svg+xml;base64,' + Buffer.from('<svg xmlns="http://www.w3.org/2000/svg" width="240" height="110" viewBox="0 0 240 110"><rect width="240" height="110" rx="14" fill="#ffffff"/><circle cx="56" cy="55" r="38" fill="#1d4e5f"/><path d="M40 34v22c0 5 3 8 8 8v18h5V64c5 0 8-3 8-8V34h-4v16h-3V34h-4v16h-3V34z" fill="#fff"/><path d="M68 34c-6 4-8 12-8 22h8v28h5V34z" fill="#f0b429"/><text x="108" y="52" font-family="Arial,sans-serif" font-size="24" font-weight="700" fill="#1d4e5f">Société</text><text x="108" y="80" font-family="Arial,sans-serif" font-size="24" font-weight="700" fill="#2a8f6f">Démo</text></svg>').toString('base64');

// Catalogue générique (sans marque ni particularité locale) : code, désignation, famille, unité, prix de référence
const CATALOGUE_UNIVERSEL = [
  ['VP-001', 'Poulet entier', 'VP', 'KG', 6.5], ['VP-002', 'Bœuf haché', 'VP', 'KG', 11], ['VP-003', 'Filet de poisson blanc', 'VP', 'KG', 14], ['VP-004', 'Escalope de dinde', 'VP', 'KG', 9.5], ['VP-005', 'Saucisse', 'VP', 'KG', 8],
  ['AG-001', 'Riz long', 'AG', 'KG', 1.6], ['AG-002', 'Pâtes', 'AG', 'KG', 1.4], ['AG-003', 'Farine', 'AG', 'KG', 0.9], ['AG-004', 'Huile de tournesol', 'AG', 'L', 2.4], ['AG-005', 'Sucre', 'AG', 'KG', 1.1], ['AG-006', 'Sel fin', 'AG', 'KG', 0.5],
  ['AG-007', 'Lentilles', 'AG', 'KG', 2.2], ['AG-008', 'Pois chiches', 'AG', 'KG', 2.5], ['AG-009', 'Concentré de tomate', 'AG', 'BTE', 1.8], ['AG-010', 'Semoule', 'AG', 'KG', 1.3], ['AG-011', 'Café', 'AG', 'KG', 12], ['AG-012', 'Thé', 'AG', 'BTE', 3.2],
  ['FL-001', 'Pommes de terre', 'FL', 'KG', 0.8], ['FL-002', 'Carottes', 'FL', 'KG', 0.9], ['FL-003', 'Oignons', 'FL', 'KG', 0.8], ['FL-004', 'Tomates', 'FL', 'KG', 1.8], ['FL-005', 'Courgettes', 'FL', 'KG', 1.7], ['FL-006', 'Salade verte', 'FL', 'U', 0.9],
  ['FL-007', 'Pommes', 'FL', 'KG', 1.9], ['FL-008', 'Bananes', 'FL', 'KG', 1.7], ['FL-009', 'Oranges', 'FL', 'KG', 1.6], ['FL-010', 'Poivrons', 'FL', 'KG', 2.6], ['FL-011', 'Ail', 'FL', 'KG', 6], ['FL-012', 'Persil', 'FL', 'BOT', 0.7],
  ['BOF-001', 'Lait', 'BOF', 'L', 1], ['BOF-002', 'Œufs', 'BOF', 'U', 0.25], ['BOF-003', 'Beurre', 'BOF', 'KG', 8.5], ['BOF-004', 'Yaourt nature', 'BOF', 'U', 0.35], ['BOF-005', 'Fromage râpé', 'BOF', 'KG', 9], ['BOF-006', 'Crème fraîche', 'BOF', 'L', 4],
  ['BOI-001', 'Eau minérale 1,5 L', 'BOI', 'BTL', 0.4], ['BOI-002', 'Eau minérale 0,5 L', 'BOI', 'BTL', 0.25], ['BOI-003', 'Jus d\'orange', 'BOI', 'L', 1.9], ['BOI-004', 'Boisson gazeuse', 'BOI', 'BTL', 0.8],
  ['PDE-001', 'Liquide vaisselle', 'PDE', 'BID', 5], ['PDE-002', 'Désinfectant sols', 'PDE', 'BID', 9], ['PDE-003', 'Sacs poubelle', 'PDE', 'ROU', 3], ['PDE-004', 'Gants jetables', 'PDE', 'BTE', 4.5], ['PDE-005', 'Papier essuie-tout', 'PDE', 'ROU', 2.2], ['PDE-006', 'Éponges', 'PDE', 'PQT', 2]
];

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
    Session: { getScriptTimeZone: () => 'Africa/Algiers', getActiveUser: () => ({ getEmail: () => 'proprietaire@test' }), getEffectiveUser: () => ({ getEmail: () => 'proprietaire@test' }) },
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
    if (opt.universel) { // marque, logo et couleurs neutres (captures et présentations destinées à tous les clients)
      if (f === 'Service.gs') s = s.replace("const PRODUIT_NOM_ = 'Horeca Catering Multi-site';", "const PRODUIT_NOM_ = 'Gestion de restauration multi-sites';").replace(opt.client ? /$^/ : /const THEME_DEFAUT_ = \{[^}]*\};/, "const THEME_DEFAUT_ = { couleur_menu: '#1d4e5f', couleur_principale: '#2a8f6f', couleur_accent: '#f0b429' };");
      if (f === 'LogoDefaut.gs') s = 'const LOGO_DEFAUT_ = ' + JSON.stringify(opt.client ? 'data:image/jpeg;base64,' + fs.readFileSync(path.join(__dirname, 'clients', opt.client, 'logo.jpg')).toString('base64') : LOGO_NEUTRE) + ';';
    }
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
  if (opt.universel) {
    T.Catalogue_Produits = CATALOGUE_UNIVERSEL.map((r, i) => ({ produit_id: 'PRD-' + String(i + 1).padStart(4, '0'), code: r[0], designation: r[1], designation_ar: '', categorie_id: r[2], sous_categorie: '', conservation: '', unite: r[3], conditionnement: '', grammage_ref_g: '', prix_reference: Math.round(r[4] * 100), actif: true, seuil_alerte: '', qte_reappro: '' }));
    ['VP-001', 'AG-001'].forEach(c => { const p = T.Catalogue_Produits.find(x => x.code === c); if (p) p.seuil_alerte = 250; });
  } else if (opt.catalogue !== false) { // catalogue réel du dépôt
    const rows = parseCsv(fs.readFileSync(path.join(ROOT, 'Catalogue_Produits.csv'), 'utf8')), h = rows[0];
    T.Catalogue_Produits = rows.slice(1).filter(r => r.length > 3).map(r => { const o = {}; h.forEach((k, i) => { o[k] = r[i]; }); o.actif = o.actif === 'TRUE'; o.prix_reference = o.prix_reference === '' ? '' : Number(o.prix_reference);
      ['seuil_alerte', 'qte_reappro', 'grammage_ref_g'].forEach(k => { if (o[k] === undefined) o[k] = ''; }); return o; });
  }
  if (opt.demo) {
    run('demoData()');
    if (opt.universel && !opt.client) run(`Db_.update('Entreprise', 'ent_id', 'ENT', { raison_sociale: 'Société Démo Restauration', raison_sociale_ar: '', adresse: '12 rue des Cuisines, 00000 Ville', telephone: '+00 0 00 00 00 00', email: 'contact@exemple.com', rc: 'RC 000 000', identifiant_fiscal: 'NIF 000000', article_imposition: 'AI 0000', devise: 'DZD' })`);
    else run(`Db_.update('Entreprise', 'ent_id', 'ENT', { raison_sociale: 'HORECA Algérie SARL', raison_sociale_ar: 'أوريكا الجزائر ش.ذ.م.م', adresse: 'Centre ville In Amenas, Local 01 — W. Illizi', telephone: '023 87 39 42', email: 'contact@horeca-dz.example', rc: '11/B/0602140 33/00', identifiant_fiscal: '001133060005530', article_imposition: '33060002470' })`);
  }
  // Maintenance de la base : pas de vrai classeur en local, on simule l'état affiché par l'onglet « Base de données »
  run(`Bdd_.sante = function () { return { sheets: [ { sheet: 'Mouvements_Stock', lignes: 18240, colonnes: 13, cellules: 262000, lignes_vides: 2410, colonnes_vides: 13 }, { sheet: 'Audit_Log', lignes: 9650, colonnes: 7, cellules: 130000, lignes_vides: 3100, colonnes_vides: 19 }, { sheet: 'Achats_Lignes', lignes: 4120, colonnes: 8, cellules: 66000, lignes_vides: 800, colonnes_vides: 18 }, { sheet: 'Attachements_Jour', lignes: 1800, colonnes: 10, cellules: 30000, lignes_vides: 200, colonnes_vides: 16 } ], cellules: 1900000, limite: 10000000, pourcent: 19, lourds: [], audit_lignes: 9650, etat: 'BON' }; }; Bdd_.listBackups = function () { return []; }`);
  // Le compte admin reçoit un mot de passe connu
  const salt = 'sel-admin'; run(`Db_.update('Users', 'login', 'admin', { salt: '${salt}', password_hash: Auth_.hash_('Admin@2026', '${salt}'), must_change_pw: false })`);
  return { T, ctx, run, call: (fn, ...args) => { ctx.__args = args; return run(fn + '.apply(null, __args)'); } };
}
module.exports = { boot };
