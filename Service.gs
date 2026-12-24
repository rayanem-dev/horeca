/**
 * Service.gs — utilitaires, accès aux Sheets (Db_) et service Configuration (Module 1).
 * Convention : toute fonction se terminant par « _ » est privée (non appelable depuis le navigateur).
 */

// Codes internes conservés (ils sont enregistrés dans la base) : ADMIN = Gérant, OPERATIONS = Cellule Opération,
// ACHAT = Acheteur, DAF = Service Financier, INTENDANT = Intendant de site.
const ROLES_ = {
  ADMIN: 'Gérant (Direction Générale)',
  OPERATIONS: 'Directeur / Responsable des Opérations (DOP)',
  SUPERVISEUR: 'Coordinateur Opérations / Superviseur',
  ACHAT: 'Acheteur (Achat & Magasin Central)',
  DAF: 'DAF — Service Financier',
  INTENDANT: 'Responsable de base / Intendant (site)',
  CHEF: 'Chef de cuisine (site)',
  MAGASINIER: 'Magasinier (site)'
};
// Rôles rattachés à un ou plusieurs sites : ils ne voient que ces sites
const SITE_ROLES_ = ['INTENDANT', 'CHEF', 'MAGASINIER'];

// Contrôle de rôle pour les étapes du circuit de validation et des paiements (le module ne suffit pas :
// deux profils peuvent voir le même écran sans avoir le droit d'y agir).
function hasRole_(s, roles) { return roles.indexOf(s.role) >= 0; }
function assertRole_(s, roles, msg) { if (!hasRole_(s, roles)) fail_(msg); }
// Numéro de document par année : BC-2026-001, BL-2026-042… (la séquence repart à 001 chaque année)
function numeroAnnuel_(prefix, rows) {
  const pre = prefix + '-' + today_().slice(0, 4) + '-';
  return pre + pad_(nextSeq_(rows, 'numero', pre), 3);
}
function addDaysIso_(iso, n) {
  const d = new Date(iso + 'T12:00:00'); d.setDate(d.getDate() + Number(n || 0));
  return Utilities.formatDate(d, Session.getScriptTimeZone(), 'yyyy-MM-dd');
}

class UserError_ extends Error {}
// Les fonctions publiques (sans « _ » final) sont appelables par n'importe quel visiteur depuis la page web (google.script.run) :
// setup, démonstration et migrations sont donc réservées au propriétaire du script, qui les lance depuis l'éditeur Apps Script.
function ownerOnly_() {
  if (typeof DEMO_AUTO_ !== 'undefined' && DEMO_AUTO_) return; // remise à zéro nocturne de la démonstration (déclencheur du propriétaire)
  let a = '', e = '';
  try { a = Session.getActiveUser().getEmail(); e = Session.getEffectiveUser().getEmail(); } catch (x) { /* visiteur anonyme */ }
  if (!a || a !== e) throw new Error('Fonction réservée au propriétaire du script.');
}
function fail_(msg) { throw new UserError_(msg); }
function now_() { return new Date().toISOString(); }
function today_() { return Utilities.formatDate(new Date(), Session.getScriptTimeZone(), 'yyyy-MM-dd'); }
function newId_(p) { return p + '-' + Utilities.getUuid().slice(0, 8).toUpperCase(); }
function toBool_(v) { return v === true || v === 1 || v === '1' || String(v).toLowerCase() === 'true'; }
function str_(v) { return v == null ? '' : String(v).trim(); }
function num_(v, label) {
  if (v === '' || v == null) return '';
  const n = Number(String(v).replace(',', '.'));
  if (isNaN(n) || n < 0) fail_(label + ' invalide.');
  return n;
}
function esc_(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }

function genPassword_() {
  const A = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnopqrstuvwxyz23456789';
  const h = (Utilities.getUuid() + Utilities.getUuid()).replace(/-/g, '');
  let o = '';
  for (let i = 0; i < 12; i++) o += A[parseInt(h.substr(i * 2, 2), 16) % A.length];
  return o;
}
// Nom du produit (affiché sous le nom de l'entreprise, dans l'onglet du navigateur et sur les PDF) et slogan
const PRODUIT_NOM_ = 'Tamwin';
const PRODUIT_SLOGAN_ = 'Catering & restauration : zéro gaspillage, 100 % visibilité.';
// Éditeur du logiciel (copyright affiché sur la connexion, le menu et les PDF) : à changer ici, une seule fois.
const EDITEUR_ = { nom: 'Rayane M.', email: 'rayanem@gmail.com' };
function copyright_() { return '© 2026 JawlaDev — Tous droits réservés'; }
const APP_VERSION_ = '2026.12.24.3'; // version courante : php_port/version.json est généré à partir de cette ligne (outils/php_transpile.cjs)
// Thème par défaut (à adapter pour chaque client : voir PRODUIT_NOM_, LogoDefaut.gs et ce thème). Le Gérant les change dans Configuration → Apparence.
const THEME_DEFAUT_ = { couleur_menu: '#08466f', couleur_principale: '#0a68a8', couleur_accent: '#6cc1f0' };
function theme_() {
  const t = {};
  Object.keys(THEME_DEFAUT_).forEach(function (k) {
    let v = ''; try { v = String(param_(k, '')); } catch (e) {}
    t[k] = /^#[0-9a-fA-F]{6}$/.test(v) ? v : THEME_DEFAUT_[k];
  });
  return t;
}
// Identité visible AVANT la connexion (page de connexion) : nom, logo, couleurs. Rien de confidentiel.
function branding_() {
  let ent = {}; try { ent = Db_.all('Entreprise')[0] || {}; } catch (e) {}
  let logo = ''; try { logo = Auth_.logo_(ent); } catch (e) {}
  let theme = THEME_DEFAUT_; try { theme = theme_(); } catch (e) {}
  let url = ''; try { url = ScriptApp.getService().getUrl(); } catch (e) {}
  return { produit: PRODUIT_NOM_, slogan: PRODUIT_SLOGAN_, copyright: copyright_(), url: url, nom: ent.raison_sociale || '', logo: logo || LOGO_DEFAUT_, theme: theme, demo: demoOn_(), version: APP_VERSION_ };
}
// Bouton « Démonstration en un clic » : seulement sur l'instance où le propriétaire a lancé installerDemoUnClic()
function demoOn_() { try { return String(param_('DEMO_ONECLICK', '')) === '1'; } catch (e) { return false; } }
function brandingJson_(extra) {
  return JSON.stringify(Object.assign(branding_(), extra || {})).replace(/</g, '\\u003c').replace(/\u2028/g, '\\u2028').replace(/\u2029/g, '\\u2029');
}
// Clients servis : un site en a au moins un (le premier est le « principal »). client_nom du site garde le nom du principal (compatibilité).
const Clients_ = {
  rows_(n) { try { return Db_.all(n); } catch (e) { return []; } },
  sync_() { // reprend les champs « Client » saisis avant les fiches clients
    const sites = Db_.all('Sites'), clients = this.rows_('Clients'), liens = this.rows_('Site_Clients');
    sites.forEach(function (site) {
      const nom = str_(site.client_nom); if (!nom || liens.some(function (l) { return l.site_id === site.site_id; })) return;
      let c = clients.find(function (x) { return String(x.nom).toLowerCase() === nom.toLowerCase(); });
      if (!c) { c = { client_id: newId_('CLI'), nom: nom, contact: '', telephone: '', adresse: '', actif: true }; Db_.insert('Clients', c); clients.push(c); }
      Db_.insert('Site_Clients', { id: newId_('SCL'), site_id: site.site_id, client_id: c.client_id, principal: true });
    });
  },
  // Clients d'un site, principal en premier : [{ client_id, nom, principal }]
  forSite_(siteId) {
    const noms = {}; this.rows_('Clients').forEach(function (c) { if (toBool_(c.actif)) noms[c.client_id] = c.nom; });
    return this.rows_('Site_Clients').filter(function (l) { return l.site_id === siteId && noms[l.client_id]; })
      .map(function (l) { return { client_id: l.client_id, nom: noms[l.client_id], principal: toBool_(l.principal) }; })
      .sort(function (a, b) { return (b.principal ? 1 : 0) - (a.principal ? 1 : 0); });
  },
  principal_(siteId) { const l = this.forSite_(siteId); return l.length ? l[0] : null; },
  label_(siteId) { return this.forSite_(siteId).map(function (c) { return c.nom; }).join(' / '); }
};
function param_(key, def) {
  const r = Db_.find('Parametres', function (x) { return x.cle === key; });
  return r && r.valeur !== '' ? r.valeur : def;
}
function checkPassword_(pw) {
  const min = Number(param_('mdp_longueur_min', 8));
  if (String(pw).length < min) fail_('Le mot de passe doit contenir au moins ' + min + ' caractères.');
}
function modulesSorted_() {
  let all = Db_.all('Modules');
  [['ACCUEIL', 'Tableau de bord', 'Pilotage', 9, false], ['ASSISTANT', 'Assistant d\'installation', 'Administration', 81, true]].forEach(function (x) { // base migrée avant : ces modules s'ajoutent tout seuls
    if (!all.some(function (m) { return m.code === x[0]; })) { Db_.insert('Modules', { code: x[0], libelle: x[1], type: 'module', groupe: x[2], ordre: x[3], admin_only: x[4], actif: true }); all = Db_.all('Modules'); }
  });
  const vu = {}; // jamais deux fois le même module dans le menu
  return all.filter(function (m) { if (!toBool_(m.actif) || vu[m.code]) return false; vu[m.code] = true; return true; }).sort(function (a, b) { return a.ordre - b.ordre; });
}
// Modules gardés pour les droits mais retirés du menu : le tableau de bord financier (l'accueil le remplace) et, pour le personnel central,
// les écrans « site » dont l'équivalent central est déjà présent (commandes, réceptions, inventaires).
function menuMasque_(code, mods, s) {
  const has = function (c) { return mods.some(function (m) { return m.code === c; }); };
  if (code === 'DASHBOARD') return has('ACCUEIL');
  if (!s.sites) return (code === 'PORTAIL_COMMANDES' && has('OPS_COMMANDES')) || (code === 'PORTAIL_RECEPTIONS' && has('OPS_RECEPTIONS')) || (code === 'PORTAIL_INVENTAIRES' && has('OPS_INVENTAIRES'));
  return false;
}
function publicUser_(u) { const c = Object.assign({}, u); delete c.password_hash; delete c.salt; return c; }
function audit_(s, action, entite, id, detail) {
  try {
    Db_.insert('Audit_Log', { log_id: newId_('LOG'), ts: now_(), user_id: s ? s.user_id : '', action: action, entite: entite,
      entite_id: id || '', detail: detail ? JSON.stringify(detail).slice(0, 500) : '' });
  } catch (e) { console.error(e); }
}

// ─────────────────────────── Accès données (Google Sheets) ───────────────────────────
const Db_ = {
  ss_() {
    const id = PropertiesService.getScriptProperties().getProperty('DB_ID'); // optionnel : script autonome
    return id ? SpreadsheetApp.openById(id) : SpreadsheetApp.getActiveSpreadsheet();
  },
  sheet_(name) { const sh = this.ss_().getSheetByName(name); if (!sh) fail_('Onglet introuvable : ' + name); return sh; },
  headers_(sh) { return sh.getRange(1, 1, 1, sh.getLastColumn()).getValues()[0]; },
  locked_(fn) { const l = LockService.getScriptLock(); l.waitLock(20000); try { return fn(); } finally { l.releaseLock(); } },
  // Neutralise l'injection de formule (=, +, -, @) hors colonnes déjà en texte
  safe_(k, v) {
    if (v == null) return '';
    if (typeof v === 'string' && !TEXT_COLS_.test(k) && /^[=+\-@]/.test(v)) return "'" + v;
    return v;
  },
  // Cache de lecture limité à UNE exécution (les variables globales sont réinitialisées à chaque appel) :
  // un même onglet n'est lu qu'une fois par requête, même si vingt fonctions le consultent.
  // Toute écriture (ci-dessous, Bdd.gs, Setup.gs) l'invalide : voir flush_().
  memo_: {},
  flush_(name) { if (name) delete this.memo_[name]; else this.memo_ = {}; },
  raw_(name) {
    const hit = this.memo_[name]; if (hit) return hit;
    const sh = this.sheet_(name);
    let out = { h: [], rows: [] };
    if (sh.getLastRow() >= 2) {
      const v = sh.getDataRange().getValues(), h = v.shift();
      out = { h: h, rows: v.filter(function (r) { return r.some(function (c) { return c !== ''; }); }) };
    } else if (sh.getLastColumn() > 0) out.h = this.headers_(sh);
    this.memo_[name] = out; return out;
  },
  all(name) {
    const c = this.raw_(name), tz = Session.getScriptTimeZone(), h = c.h;
    return c.rows.map(function (r) {
      const o = {};
      h.forEach(function (k, i) { o[k] = r[i] instanceof Date ? Utilities.formatDate(r[i], tz, "yyyy-MM-dd'T'HH:mm:ss") : r[i]; }); // Date interdit vers le client ; heure locale pour ne pas déc
      return o;
    });
  },
  find(name, fn) { return this.all(name).find(fn) || null; },
  insertMany(name, objs) {
    if (!objs.length) return;
    const self = this;
    this.locked_(function () {
      const sh = self.sheet_(name), h = self.headers_(sh);
      const rows = objs.map(function (o) { return h.map(function (k) { return self.safe_(k, o[k]); }); });
      const besoin = sh.getLastRow() + rows.length - sh.getMaxRows(); if (besoin > 0) sh.insertRowsAfter(sh.getMaxRows(), besoin + 500); // grille agrandie si l'onglet est plein
      sh.getRange(sh.getLastRow() + 1, 1, rows.length, h.length).setValues(rows);
      self.flush_(name);
    });
  },
  insert(name, obj) { this.insertMany(name, [obj]); },
  update(name, idCol, id, patch) {
    const self = this;
    return this.locked_(function () {
      const sh = self.sheet_(name), v = sh.getDataRange().getValues(), h = v[0], ci = h.indexOf(idCol);
      for (let r = 1; r < v.length; r++) {
        if (String(v[r][ci]) !== String(id)) continue;
        const row = v[r].slice();
        Object.keys(patch).forEach(function (k) { const i = h.indexOf(k); if (i >= 0) row[i] = self.safe_(k, patch[k]); });
        sh.getRange(r + 1, 1, 1, h.length).setValues([row]);
        self.flush_(name);
        return true;
      }
      return false;
    });
  },
  // Supprime les lignes où dropFn(ligne) est vrai puis ajoute newObjs (une seule écriture)
  replace(name, dropFn, newObjs) {
    const self = this;
    this.locked_(function () {
      const sh = self.sheet_(name), v = sh.getDataRange().getValues(), h = v.shift();
      const keep = v.filter(function (r) { return r.some(function (c) { return c !== ''; }); }).filter(function (r) {
        const o = {}; h.forEach(function (k, i) { o[k] = r[i]; }); return !dropFn(o);
      });
      const out = keep.concat(newObjs.map(function (o) { return h.map(function (k) { return self.safe_(k, o[k]); }); }));
      if (sh.getLastRow() > 1) sh.getRange(2, 1, sh.getLastRow() - 1, h.length).clearContent();
      if (out.length) { const manque = out.length + 1 - sh.getMaxRows(); if (manque > 0) sh.insertRowsAfter(sh.getMaxRows(), manque + 500); sh.getRange(2, 1, out.length, h.length).setValues(out); } // grille agrandie si besoin
      self.flush_(name);
    });
  }
};

// ─────────────────────────── Module 1 : Configuration (Admin uniquement) ───────────────────────────
const Config_ = {
  bootstrap(s) {
    return {
      roles: ROLES_,
      entreprise: Db_.all('Entreprise')[0] || {},
      parametres: Db_.all('Parametres'),
      tarifs: (function () { ensureAttSheets_(); Clients_.sync_(); return Db_.all('Tarifs_Repas'); })(),
      clients: Db_.all('Clients'),
      siteClients: Db_.all('Site_Clients'),
      effectifsContrat: Db_.all('Effectifs_Contrat'),
      repas: Db_.all('Types_Repas').filter(function (x) { return toBool_(x.actif); }).sort(function (a, b) { return a.ordre - b.ordre; }),
      designations: ATT_DESIGNATIONS_,
      sites: Db_.all('Sites'),
      personnel: Db_.all('Personnel_Site'),
      users: Db_.all('Users').map(publicUser_),
      userSites: Db_.all('User_Sites'),
      permissions: Db_.all('Permissions'),
      modules: modulesSorted_(),
      rolesDefaut: Db_.all('Roles_Defaut')
    };
  },

  saveEntreprise(s, p) {
    ensureColumns_('Entreprise', ['raison_sociale_ar']);
    const raison = str_(p.raison_sociale);
    if (!raison) fail_('La raison sociale est obligatoire.');
    const patch = { raison_sociale: raison, raison_sociale_ar: str_(p.raison_sociale_ar), adresse: str_(p.adresse), telephone: str_(p.telephone), fax: str_(p.fax), mobile: str_(p.mobile),
      email: str_(p.email), identifiant_fiscal: str_(p.identifiant_fiscal), rc: str_(p.rc), article_imposition: str_(p.article_imposition),
      devise: str_(p.devise) || 'DZD', entete_document: str_(p.entete_document), updated_at: now_() };
    if (!Db_.update('Entreprise', 'ent_id', 'ENT', patch)) Db_.insert('Entreprise', Object.assign({ ent_id: 'ENT' }, patch));
    audit_(s, 'UPDATE', 'Entreprise', 'ENT');
    return true;
  },

  saveLogo(s, p) {
    const m = /^data:(image\/(png|jpeg|webp));base64,(.+)$/.exec(p.dataUrl || '');
    if (!m) fail_('Format non supporté : utilisez un PNG, JPEG ou WEBP.');
    const bytes = Utilities.base64Decode(m[3]);
    if (bytes.length > 300 * 1024) fail_('Logo trop lourd (300 Ko maximum).');
    const ent = Db_.all('Entreprise')[0] || {};
    const file = DriveApp.createFile(Utilities.newBlob(bytes, m[1], 'logo_entreprise'));
    if (ent.logo_file_id) { try { DriveApp.getFileById(ent.logo_file_id).setTrashed(true); } catch (e) {} }
    Db_.update('Entreprise', 'ent_id', 'ENT', { logo_file_id: file.getId(), updated_at: now_() });
    audit_(s, 'UPDATE', 'Entreprise', 'ENT', { logo: true });
    return true;
  },

  saveClient(s, p) {
    ensureAttSheets_();
    const nom = str_(p.nom); if (!nom) fail_('Le nom du client est obligatoire.');
    if (Db_.all('Clients').some(function (c) { return String(c.nom).toLowerCase() === nom.toLowerCase() && c.client_id !== p.client_id; })) fail_('Ce client existe déjà.');
    const rec = { nom: nom, contact: str_(p.contact), telephone: str_(p.telephone), adresse: str_(p.adresse), actif: p.actif !== false };
    if (p.client_id) {
      if (rec.actif === false) {
        const bloque = Db_.all('Sites').filter(function (x) { const l = Clients_.forSite_(x.site_id); return l.some(function (c) { return c.client_id === p.client_id; }) && l.length === 1; });
        if (bloque.length) fail_('Ce client est le seul client de : ' + bloque.map(function (x) { return x.nom; }).join(', ') + '. Ajoutez d\'abord un autre client à ce(s) site(s).');
      }
      if (!Db_.update('Clients', 'client_id', p.client_id, rec)) fail_('Client introuvable.');
      audit_(s, 'UPDATE', 'Clients', p.client_id);
      Db_.all('Site_Clients').filter(function (l) { return l.client_id === p.client_id && toBool_(l.principal); }).forEach(function (l) { Db_.update('Sites', 'site_id', l.site_id, { client_nom: nom }); });
      return p.client_id;
    }
    rec.client_id = newId_('CLI'); Db_.insert('Clients', rec); audit_(s, 'CREATE', 'Clients', rec.client_id);
    return rec.client_id;
  },

  // Effectif prévu par défaut, par site, par client et par repas : il pré-remplit les prévus de chaque journée
  saveEffectifsContrat(s, p) {
    ensureAttSheets_();
    const repas = {}; Db_.all('Types_Repas').forEach(function (t) { repas[t.code] = true; });
    const siteId = str_(p.site_id); if (!Db_.find('Sites', function (x) { return x.site_id === siteId; })) fail_('Site invalide.');
    const rows = [];
    (p.items || []).forEach(function (it) {
      if (!repas[it.repas_type] || !Clients_.forSite_(siteId).some(function (c) { return c.client_id === it.client_id; })) return;
      const v = num_(it.effectif, 'Effectif'); if (v === '' || v === 0) return;
      rows.push({ id: newId_('EFC'), site_id: siteId, client_id: it.client_id, repas_type: it.repas_type, effectif: Math.round(v) });
    });
    Db_.replace('Effectifs_Contrat', function (o) { return o.site_id === siteId; }, rows);
    audit_(s, 'UPDATE', 'Effectifs_Contrat', '', { lignes: rows.length });
    return rows.length;
  },

  // Prix de vente par désignation et par site (attachements clients). Vide ou 0 : pas de prix, le repas n'est pas valorisé.
  saveTarifs(s, p) {
    ensureAttSheets_();
    const sites = {}; Db_.all('Sites').forEach(function (x) { sites[x.site_id] = true; });
    const codes = {}; ATT_DESIGNATIONS_.forEach(function (d) { codes[d.code] = true; });
    const rows = [];
    (p.items || []).forEach(function (it) {
      if (!sites[it.site_id] || !codes[it.repas_type] || !Clients_.forSite_(it.site_id).some(function (c) { return c.client_id === it.client_id; })) return;
      const v = num_(it.prix_vente, 'Prix de vente'); if (v === '' || v === 0) return;
      rows.push({ tarif_id: newId_('TAR'), site_id: it.site_id, client_id: it.client_id, repas_type: it.repas_type, prix_vente: v });
    });
    Db_.replace('Tarifs_Repas', function () { return true; }, rows);
    audit_(s, 'UPDATE', 'Tarifs_Repas', '', { lignes: rows.length });
    return rows.length;
  },

  // Couleurs de l'application (menu, boutons, accent). Vide = couleurs par défaut du logo.
  saveTheme(s, p) {
    const keys = Object.keys(THEME_DEFAUT_), libelles = { couleur_menu: 'Couleur du menu', couleur_principale: 'Couleur des boutons', couleur_accent: 'Couleur d\'accent' };
    keys.forEach(function (k) {
      const v = str_(p[k]);
      if (v && !/^#[0-9a-fA-F]{6}$/.test(v)) fail_('Couleur invalide : ' + libelles[k] + '.');
      const val = v ? v.toLowerCase() : '';
      if (!Db_.update('Parametres', 'cle', k, { valeur: val })) Db_.insert('Parametres', { cle: k, valeur: val, type: 'text', groupe: 'Apparence', libelle: libelles[k] });
    });
    audit_(s, 'UPDATE', 'Parametres', '', { theme: true });
    return theme_();
  },

  saveParams(s, p) {
    const byKey = {};
    Db_.all('Parametres').forEach(function (r) { byKey[r.cle] = r; });
    (p.items || []).forEach(function (it) {
      const r = byKey[it.cle];
      if (!r) return;
      const v = r.type === 'number' ? num_(it.valeur, r.libelle) : r.type === 'bool' ? !!it.valeur : str_(it.valeur);
      Db_.update('Parametres', 'cle', r.cle, { valeur: v });
    });
    audit_(s, 'UPDATE', 'Parametres', '', p.items);
    return true;
  },

  saveSite(s, p) {
    const code = str_(p.code).toUpperCase(), nom = str_(p.nom);
    if (!code || !nom) fail_('Le code et le nom du site sont obligatoires.');
    if (Db_.all('Sites').some(function (x) { return String(x.code) === code && x.site_id !== p.site_id; })) fail_('Ce code de site existe déjà.');
    ensureAttSheets_();
    // Clients servis : au moins un, choisi parmi les fiches clients ou créé à la volée (p.nouveau_client)
    const actifs = {}; Db_.all('Clients').forEach(function (c) { if (toBool_(c.actif)) actifs[c.client_id] = c; });
    const ids = (p.client_ids || []).filter(function (id, i, a) { return actifs[id] && a.indexOf(id) === i; });
    const nouveau = str_(p.nouveau_client);
    // Effectif prévu au contrat, par client et par repas : obligatoire pour tout client ajouté à un site (il alimente les menus, les commandes et les attachements)
    const repasOk = {}; Db_.all('Types_Repas').forEach(function (r) { repasOk[r.code] = true; });
    const effIn = Array.isArray(p.effectifs) ? p.effectifs : null;
    const effRows = (effIn || []).filter(function (e) { return repasOk[e.repas_type] && Math.round(Number(e.effectif)) > 0; });
    const dejaLies = p.site_id ? Clients_.forSite_(p.site_id).map(function (c) { return c.client_id; }) : [];
    ids.concat(nouveau ? ['__new'] : []).forEach(function (id) {
      const a = effRows.some(function (e) { return e.client_id === id; });
      const garde = id !== '__new' && dejaLies.indexOf(id) >= 0 && (effIn === null || !effIn.some(function (e) { return e.client_id === id; })) && Db_.all('Effectifs_Contrat').some(function (e) { return e.site_id === p.site_id && e.client_id === id && Number(e.effectif) > 0; });
      if (!a && !garde) fail_('Renseignez le nombre de personnes prévu au contrat pour le client « ' + (id === '__new' ? nouveau : actifs[id].nom) + ' » (au moins un repas).');
    });
    if (nouveau) {
      let c = Db_.find('Clients', function (x) { return String(x.nom).toLowerCase() === nouveau.toLowerCase(); });
      if (!c) { c = { client_id: newId_('CLI'), nom: nouveau, contact: '', telephone: '', adresse: '', actif: true }; Db_.insert('Clients', c); }
      else if (!toBool_(c.actif)) Db_.update('Clients', 'client_id', c.client_id, { actif: true });
      if (ids.indexOf(c.client_id) < 0) ids.push(c.client_id);
      actifs[c.client_id] = c;
    }
    if (!ids.length) fail_('Un site doit avoir au moins un client : choisissez-en un ou saisissez un nouveau client.');
    const principal = ids.indexOf(p.principal_id) >= 0 ? p.principal_id : ids[0];
    const rec = { code: code, nom: nom, adresse: str_(p.adresse), client_nom: actifs[principal].nom,
      objectif_prj: num_(p.objectif_prj, 'Objectif PRJ'), taux_majoration: num_(p.taux_majoration, 'Taux de majoration'), actif: p.actif !== false };
    let siteId = p.site_id;
    if (siteId) {
      if (!Db_.update('Sites', 'site_id', siteId, rec)) fail_('Site introuvable.');
      audit_(s, 'UPDATE', 'Sites', siteId);
    } else {
      rec.site_id = siteId = newId_('SITE'); rec.created_at = now_();
      Db_.insert('Sites', rec);
      audit_(s, 'CREATE', 'Sites', rec.site_id);
    }
    Db_.replace('Site_Clients', function (o) { return o.site_id === siteId; }, ids.map(function (id) { return { id: newId_('SCL'), site_id: siteId, client_id: id, principal: id === principal }; }));
    if (effIn !== null) {
      const nid = nouveau ? (Db_.find('Clients', function (x) { return String(x.nom).toLowerCase() === nouveau.toLowerCase(); }) || {}).client_id : '';
      const rows = effRows.map(function (e) { return { client_id: e.client_id === '__new' ? nid : e.client_id, repas_type: e.repas_type, effectif: Math.round(Number(e.effectif)) }; })
        .filter(function (e) { return ids.indexOf(e.client_id) >= 0; })
        .map(function (e) { return { id: newId_('EFC'), site_id: siteId, client_id: e.client_id, repas_type: e.repas_type, effectif: e.effectif }; });
      Db_.replace('Effectifs_Contrat', function (o) { return o.site_id === siteId; }, rows);
    }
    return siteId;
  },

  savePersonnel(s, p) {
    if (!Db_.find('Sites', function (x) { return x.site_id === p.site_id; })) fail_('Site invalide.');
    if (!str_(p.nom) || !str_(p.fonction)) fail_('Le nom et la fonction sont obligatoires.');
    const rec = { site_id: p.site_id, nom: str_(p.nom), prenom: str_(p.prenom), fonction: str_(p.fonction),
      est_signataire: p.est_signataire !== false, actif: p.actif !== false, user_id: str_(p.user_id) };
    if (rec.user_id) {
      if (!Db_.find('Users', function (u) { return u.user_id === rec.user_id; })) fail_('Compte utilisateur introuvable.');
      if (Db_.all('Personnel_Site').some(function (x) { return x.user_id === rec.user_id && x.personnel_id !== p.personnel_id && toBool_(x.actif); })) fail_('Ce compte est déjà lié à une autre personne.');
    }
    ensureAttSheets_();
    if (p.personnel_id) {
      if (!Db_.update('Personnel_Site', 'personnel_id', p.personnel_id, rec)) fail_('Personne introuvable.');
      return p.personnel_id;
    }
    rec.personnel_id = newId_('PER');
    Db_.insert('Personnel_Site', rec);
    return rec.personnel_id;
  },

  deletePersonnel(s, p) {
    Db_.replace('Personnel_Site', function (o) { return o.personnel_id === p.personnel_id; }, []);
    audit_(s, 'DELETE', 'Personnel_Site', p.personnel_id);
    return true;
  },

  saveUser(s, p) {
    const login = str_(p.login).toLowerCase();
    if (!/^[a-z0-9._-]{3,30}$/.test(login)) fail_('Identifiant : 3 à 30 caractères (lettres, chiffres, point, tiret).');
    if (!ROLES_[p.role]) fail_('Rôle invalide.');
    if (!str_(p.nom)) fail_('Le nom est obligatoire.');
    const users = Db_.all('Users');
    const existing = p.user_id ? users.find(function (u) { return u.user_id === p.user_id; }) : null;
    if (p.user_id && !existing) fail_('Utilisateur introuvable.');
    if (users.some(function (u) { return String(u.login).toLowerCase() === login && u.user_id !== p.user_id; })) fail_('Cet identifiant est déjà utilisé.');
    const actif = p.actif !== false;

    if (existing && existing.role === 'ADMIN' && (p.role !== 'ADMIN' || !actif)) {
      const others = users.filter(function (u) { return u.role === 'ADMIN' && toBool_(u.actif) && u.user_id !== existing.user_id; });
      if (!others.length) fail_('Il doit rester au moins un administrateur actif.');
    }
    if (existing && existing.user_id === s.user_id && !actif) fail_('Vous ne pouvez pas désactiver votre propre compte.');

    const siteIds = SITE_ROLES_.indexOf(p.role) >= 0 ? (p.site_ids || []) : [];
    if (SITE_ROLES_.indexOf(p.role) >= 0) {
      if (!siteIds.length) fail_('Un intendant ou un chef cuisinier doit être rattaché à au moins un site.');
      const valid = Db_.all('Sites').map(function (x) { return x.site_id; });
      if (siteIds.some(function (id) { return valid.indexOf(id) < 0; })) fail_('Site invalide.');
    }

    const rec = { login: login, nom: str_(p.nom), prenom: str_(p.prenom), email: str_(p.email), role: p.role, actif: actif };
    let uid, tempPw = null;
    if (existing) {
      uid = existing.user_id;
      Db_.update('Users', 'user_id', uid, rec);
    } else {
      uid = newId_('USR');
      const given = String(p.password || '');
      if (given) checkPassword_(given);
      const pw = given || (tempPw = genPassword_()), salt = Utilities.getUuid();
      Db_.insert('Users', Object.assign(rec, { user_id: uid, salt: salt, password_hash: Auth_.hash_(pw, salt),
        must_change_pw: true, created_at: now_(), created_by: s.user_id }));
    }

    const perms = [];
    if (p.role !== 'ADMIN') {
      modulesSorted_().forEach(function (m) {
        if (toBool_(m.admin_only)) return;
        const x = (p.perms || {})[m.code] || {};
        const edit = m.type === 'module' && !!x.edit, view = !!x.view || edit;
        if (view) perms.push({ perm_id: newId_('PRM'), user_id: uid, module_code: m.code, can_view: true, can_edit: edit });
      });
    }
    Db_.replace('Permissions', function (o) { return o.user_id === uid; }, perms);
    Db_.replace('User_Sites', function (o) { return o.user_id === uid; },
      siteIds.map(function (id) { return { id: newId_('US'), user_id: uid, site_id: id }; }));

    Auth_.revoke_(uid, !actif);   // les sessions ouvertes rechargent leurs droits (ou sont fermées si compte désactivé)
    audit_(s, existing ? 'UPDATE' : 'CREATE', 'Users', uid, { login: login, role: p.role, sites: siteIds });
    return { user_id: uid, temp_password: tempPw };
  },

  resetPassword(s, p) {
    const u = Db_.find('Users', function (x) { return x.user_id === p.user_id; });
    if (!u) fail_('Utilisateur introuvable.');
    const pw = genPassword_(), salt = Utilities.getUuid();
    Db_.update('Users', 'user_id', u.user_id, { salt: salt, password_hash: Auth_.hash_(pw, salt), must_change_pw: true });
    Auth_.revoke_(u.user_id, true);   // ferme toutes ses sessions
    audit_(s, 'RESET_PASSWORD', 'Users', u.user_id);
    return { temp_password: pw };
  }
};

// ─────────────── Badges du menu (compteurs « à traiter ») ───────────────
// Un seul appel léger, calculé selon les droits ET le rôle du visiteur ; jamais de garde de module ici,
// chaque compteur se garde lui-même avec Auth_.can_ — comme auth.context.
// Chaque profil ne voit que ce qui attend SON action : validation pour la cellule opération, approbation pour le Gérant,
// envoi / réception / expédition pour l'acheteur, échéances pour le DAF, livraisons à réceptionner pour l'intendant.
const Notifications_ = {
  counts(s) {
    const out = {};
    if (Auth_.can_(s, 'OPS_COMMANDES', 'view')) out.OPS_COMMANDES = this.commandesATraiter_(s.role);
    if (Auth_.can_(s, 'DEMANDES_ACHAT', 'view') && hasRole_(s, ['OPERATIONS', 'ADMIN'])) out.DEMANDES_ACHAT = Db_.all('Demandes_Achat').filter(function (d) { return d.statut === 'EN_ATTENTE_APPROBATION'; }).length;
    if (Auth_.can_(s, 'OPS_INVENTAIRES', 'view')) out.OPS_INVENTAIRES = Db_.all('Inventaires').filter(function (i) { return i.statut === 'SOUMIS'; }).length;
    if (Auth_.can_(s, 'PORTAIL_RECEPTIONS', 'view')) {
      const siteIds = Auth_.visibleSites_(s).map(function (x) { return x.site_id; });
      out.PORTAIL_RECEPTIONS = Db_.all('Livraisons').filter(function (b) { return b.statut === 'EN_TRANSIT' && siteIds.indexOf(b.site_id) >= 0; }).length;
    }
    if (Auth_.can_(s, 'BONS_COMMANDE', 'view') && Auth_.can_(s, 'VOIR_PRIX_ACHAT', 'view')) {
      try { out.BONS_COMMANDE = this.bonsATraiter_(s); } catch (e) { /* onglets absents : pas de pastille */ }
    }
    if (Auth_.can_(s, 'INCIDENTS', 'view')) {
      try {
        const ids = Auth_.visibleSites_(s).map(function (x) { return x.site_id; }), ouverts = Db_.all('Incidents').filter(function (i) { return i.statut !== 'CLOS' && ids.indexOf(i.site_id) >= 0; });
        out.INCIDENTS = hasRole_(s, ['OPERATIONS', 'SUPERVISEUR', 'ADMIN']) ? ouverts.filter(function (i) { return i.statut === 'A_CONTROLER'; }).length : ouverts.length;
      } catch (e) { /* onglets absents : pas de pastille */ }
    }
    if (Auth_.can_(s, 'CAISSE', 'view')) {
      try {
        const ids = Auth_.visibleSites_(s).map(function (x) { return x.site_id; }), dm = Db_.all('Caisse_Demandes').filter(function (d) { return ids.indexOf(d.site_id) >= 0; });
        const ops = hasRole_(s, ['OPERATIONS', 'ADMIN']), daf = hasRole_(s, ['DAF', 'ADMIN']);
        out.CAISSE = dm.filter(function (d) { return (ops && (d.statut === 'DEMANDEE' || d.statut === 'A_CLOTURER')) || (daf && d.statut === 'VALIDEE') || (!!s.sites && d.statut === 'ALIMENTEE' && d.recu_nom && !d.recu_confirme_par && Signataires_.liste(s, d.site_id).some(function (x) { return x.user_id === s.user_id && ESign_.norm_(x.nom) === ESign_.norm_(d.recu_nom); })); }).length;
      } catch (e) { /* onglets absents : pas de pastille */ }
    }
    if (Auth_.can_(s, 'RAPPORT_JOUR', 'view')) {
      try {
        const hier = addDaysStr_(today_(), -1), sites = Auth_.visibleSites_(s).filter(function (x) { return toBool_(x.actif); }), fait = {};
        Db_.all('Rapports_Jour').forEach(function (r) { if (String(r.date).slice(0, 10) === hier && r.statut === 'TRANSMIS') fait[r.site_id] = true; });
        out.RAPPORT_JOUR = sites.filter(function (x) { return !fait[x.site_id]; }).length;
      } catch (e) { /* onglets absents : pas de pastille */ }
    }
    if (Auth_.can_(s, 'PAIEMENTS', 'view') && Auth_.can_(s, 'VOIR_FINANCES', 'view')) {
      try { out.PAIEMENTS = Paiements_.echeancesDepassees_(); } catch (e) { /* module pas encore migré */ }
    }
    return out;
  },

  // Bons de commande qui attendent une action du profil connecté
  bonsATraiter_(s) {
    const bcs = Db_.all('Bons_Commande'), n = function (st) { return bcs.filter(function (b) { return b.statut === st; }).length; };
    let total = 0;
    if (hasRole_(s, ['OPERATIONS', 'ADMIN'])) total += n('A_VALIDER');
    if (s.role === 'ADMIN') total += n('ATTENTE_GERANT');
    if (hasRole_(s, ['ACHAT', 'ADMIN'])) {
      total += n('VALIDE') + n('PARTIEL') + bcs.filter(function (b) { return b.statut === 'BROUILLON' && b.motif_rejet; }).length; // renvoyés à corriger
      const ids = {}; BonsCommande_.pending_().forEach(function (l) { ids[l.demande_id] = true; });
      total += Object.keys(ids).length;
    }
    return total;
  },

  // Commandes de sites en attente d'une décision : à valider (cellule opération) ou à expédier (acheteur).
  // Les commandes « En cours » dont le stock manquant vient d'arriver au Magasin Central comptent aussi : elles sont faciles à oublier.
  commandesATraiter_(role) {
    const cmds = Db_.all('Commandes'), acheteur = role === 'ACHAT';
    let n = cmds.filter(function (c) { return acheteur ? c.statut === 'VALIDEE' : c.statut === 'EN_ATTENTE'; }).length;
    if (role === 'DAF') return 0;
    const enCours = cmds.filter(function (c) { return c.statut === 'EN_COURS'; });
    if (!enCours.length) return n;
    const bal = Stock_.balance('CENTRAL', '');
    const lignesTous = Db_.all('Commandes_Lignes');
    enCours.forEach(function (c) {
      const dejaExp = Commandes_.dejaExpedie_(c.commande_id);
      const prete = lignesTous.filter(function (l) { return l.commande_id === c.commande_id && Number(l.qte_validee) > 0; })
        .some(function (l) {
          const reste = round2_(Number(l.qte_validee) - (dejaExp[l.produit_id] || 0));
          return reste > 0.001 && (bal[l.produit_id] || 0) >= reste;
        });
      if (prete) n++;
    });
    return n;
  }
};
