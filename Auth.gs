/**
 * Auth.gs — authentification, sessions et contrôle des permissions.
 *
 * Principes :
 *  - Mot de passe : HMAC-SHA256 itéré avec un sel par utilisateur + un « poivre » gardé dans les
 *    propriétés du script (hors du classeur : le Sheet seul ne permet pas de casser les mots de passe).
 *  - Session : jeton aléatoire stocké dans CacheService (6 h max, limite Google). Le navigateur ne reçoit
 *    que le jeton ; les droits sont relus côté serveur à chaque appel.
 *  - Modification d'un utilisateur par le Gérant : marqueur « R:<user_id> » → ses sessions rechargent
 *    leurs droits au prochain appel (ou sont fermées si compte désactivé / mot de passe réinitialisé).
 */
const AUTH_ = { TTL: 21600, MAX_FAILS: 5, LOCK_SEC: 900, ROUNDS: 100 };

const Auth_ = {
  cache_() { return CacheService.getScriptCache(); },
  pepper_() {
    const p = PropertiesService.getScriptProperties().getProperty('PEPPER');
    if (!p) fail_('Application non initialisée : exécutez setup().');
    return p;
  },
  hex_(bytes) { return bytes.map(function (b) { return ('0' + (b < 0 ? b + 256 : b).toString(16)).slice(-2); }).join(''); },
  hash_(pw, salt) {
    const key = this.pepper_();
    let h = salt + ':' + pw;
    for (let i = 0; i < AUTH_.ROUNDS; i++) h = this.hex_(Utilities.computeHmacSha256Signature(h + salt, key));
    return h;
  },
  same_(a, b) { // comparaison à durée constante
    a = String(a); b = String(b);
    if (a.length !== b.length) return false;
    let d = 0;
    for (let i = 0; i < a.length; i++) d |= a.charCodeAt(i) ^ b.charCodeAt(i);
    return d === 0;
  },

  // ── Sessions ──
  build_(u) {
    const perms = {};
    Db_.all('Permissions').filter(function (p) { return p.user_id === u.user_id; }).forEach(function (p) {
      perms[p.module_code] = { view: toBool_(p.can_view), edit: toBool_(p.can_edit) };
    });
    const sites = SITE_ROLES_.indexOf(u.role) >= 0
      ? Db_.all('User_Sites').filter(function (x) { return x.user_id === u.user_id; }).map(function (x) { return x.site_id; })
      : null; // null = tous les sites
    return { user_id: u.user_id, login: u.login, nom: u.nom, prenom: u.prenom, role: u.role, perms: perms, sites: sites,
      mustChange: toBool_(u.must_change_pw), built: Date.now() };
  },
  create_(u) {
    const token = (Utilities.getUuid() + Utilities.getUuid()).replace(/-/g, '');
    const s = this.build_(u);
    s.issued = Date.now();
    this.cache_().put('S:' + token, JSON.stringify(s), AUTH_.TTL);
    return { token: token, session: s };
  },
  session_(token) {
    if (!token || typeof token !== 'string' || token.length < 40) return null;
    const c = this.cache_(), raw = c.get('S:' + token);
    if (!raw) return null;
    let s = JSON.parse(raw);
    const rev = c.get('R:' + s.user_id);
    if (rev) {
      const r = JSON.parse(rev);
      if (r.k > s.issued) { c.remove('S:' + token); return null; }       // fermeture forcée
      if (r.t > s.built) {                                                // rechargement des droits
        const u = Db_.find('Users', function (x) { return x.user_id === s.user_id; });
        if (!u || !toBool_(u.actif)) { c.remove('S:' + token); return null; }
        const n = this.build_(u);
        n.issued = s.issued;
        s = n;
        c.put('S:' + token, JSON.stringify(s), Math.max(60, AUTH_.TTL - Math.floor((Date.now() - s.issued) / 1000)));
      }
    }
    return s;
  },
  revoke_(uid, kill) {
    const c = this.cache_(), prev = c.get('R:' + uid), p = prev ? JSON.parse(prev) : { k: 0 };
    c.put('R:' + uid, JSON.stringify({ t: Date.now(), k: kill ? Date.now() : p.k }), AUTH_.TTL);
  },

  // ── Permissions ──
  can_(s, code, level) {
    if (s.role === 'ADMIN') return true;
    if (code === 'AIDE' || code === 'ACCUEIL') return level !== 'edit'; // l'aide est ouverte à tous les comptes
    const p = s.perms[code];
    return !!p && (level === 'edit' ? p.edit : p.view);
  },
  assertSite_(s, siteId) { if (s.sites && s.sites.indexOf(siteId) < 0) fail_('Accès refusé à ce site.'); },
  visibleSites_(s) { // à utiliser dans TOUS les services qui lisent des données par site
    return Db_.all('Sites').filter(function (x) { return !s.sites || s.sites.indexOf(x.site_id) >= 0; });
  },

  // ── Contexte envoyé au navigateur (menu, identité) ──
  logo_(ent) {
    if (!ent.logo_file_id) return '';
    try { const b = DriveApp.getFileById(ent.logo_file_id).getBlob(); return 'data:' + b.getContentType() + ';base64,' + Utilities.base64Encode(b.getBytes()); }
    catch (e) { return ''; }
  },
  context_(s) {
    const self = this, ent = Db_.all('Entreprise')[0] || {};
    const base = { assistant: !s.mustChange && Assistant_.afficher_(s), mustChange: s.mustChange, user: { user_id: s.user_id, nom: s.nom, prenom: s.prenom, login: s.login, role: s.role, role_label: ROLES_[s.role], site_restreint: !!s.sites } };
    if (s.mustChange) return base;
    const mods = modulesSorted_().filter(function (m) { return self.can_(s, m.code, 'view') && (s.role === 'ADMIN' || !toBool_(m.admin_only)); });
    return Object.assign(base, {
      modules: mods.map(function (m) { return { code: m.code, libelle: m.libelle, type: m.type, groupe: m.groupe, hidden: !!menuMasque_(m.code, mods, s) }; }),
      sites: this.visibleSites_(s).filter(function (x) { return toBool_(x.actif); })
        .map(function (x) { return { site_id: x.site_id, code: x.code, nom: x.nom, objectif_prj: x.objectif_prj, client_nom: Clients_.label_(x.site_id) || x.client_nom || '', clients: Clients_.forSite_(x.site_id).map(function (c) { return c.nom; }) }; }),
      entreprise: { raison_sociale: ent.raison_sociale || '', raison_sociale_ar: ent.raison_sociale_ar || '', devise: ent.devise || 'DZD',
        // mentions légales imprimées en en-tête / pied des documents (bons, fiches)
        adresse: ent.adresse || '', telephone: ent.telephone || '', fax: ent.fax || '', mobile: ent.mobile || '', email: ent.email || '',
        identifiant_fiscal: ent.identifiant_fiscal || '', rc: ent.rc || '', article_imposition: ent.article_imposition || '', entete_document: ent.entete_document || '' },
      logo: this.logo_(ent)
    });
  },

  changePassword(s, p) {
    const u = Db_.find('Users', function (x) { return x.user_id === s.user_id; });
    if (!u || !this.same_(this.hash_(String(p.old || ''), u.salt), u.password_hash)) fail_('Mot de passe actuel incorrect.');
    const np = String(p.new || '');
    checkPassword_(np);
    if (np === String(p.old)) fail_('Le nouveau mot de passe doit être différent de l\'ancien.');
    const salt = Utilities.getUuid();
    Db_.update('Users', 'user_id', u.user_id, { salt: salt, password_hash: this.hash_(np, salt), must_change_pw: false });
    this.revoke_(u.user_id, true); // ferme toutes les sessions, y compris l'actuelle…
    const fresh = Db_.find('Users', function (x) { return x.user_id === u.user_id; });
    const created = this.create_(fresh); // …et en ouvre une nouvelle
    audit_(created.session, 'CHANGE_PASSWORD', 'Users', u.user_id);
    return Object.assign({ token: created.token }, this.context_(created.session));
  }
};

// ─────────────── Points d'entrée publics (appelés via google.script.run) ───────────────
function errorResult_(e) {
  if (e instanceof UserError_) return { ok: false, error: e.message };
  console.error(e && e.stack || e);
  return { ok: false, error: 'Erreur serveur. Réessayez ou contactez l\'administrateur.' };
}

function apiLogin(login, password) {
  try {
    login = str_(login).toLowerCase();
    password = String(password || '');
    const c = CacheService.getScriptCache(), fk = 'F:' + login.slice(0, 60), fails = Number(c.get(fk) || 0);
    if (fails >= AUTH_.MAX_FAILS) return { ok: false, error: 'Trop de tentatives. Réessayez dans 15 minutes.' };
    const u = login ? Db_.find('Users', function (x) { return String(x.login).toLowerCase() === login; }) : null;
    const ok = u && toBool_(u.actif) && Auth_.same_(Auth_.hash_(password, u.salt), u.password_hash);
    if (!ok) {
      c.put(fk, String(fails + 1), AUTH_.LOCK_SEC);
      Utilities.sleep(300);
      return { ok: false, error: 'Identifiant ou mot de passe incorrect.' };
    }
    c.remove(fk);
    const created = Auth_.create_(u);
    Db_.update('Users', 'user_id', u.user_id, { last_login: now_() });
    audit_(created.session, 'LOGIN', 'Users', u.user_id);
    return { ok: true, data: Object.assign({ token: created.token }, Auth_.context_(created.session)) };
  } catch (e) { return errorResult_(e); }
}

function apiLogout(token) {
  try { if (token) CacheService.getScriptCache().remove('S:' + token); } catch (e) {}
  return { ok: true };
}
