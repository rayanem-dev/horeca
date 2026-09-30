/**
 * Rapports.gs — Module 5 : attachements, tableau de bord du Gérant, reporting.
 *
 * L'attachement JOURNALIER est un récapitulatif en direct (rien n'est figé) : la journée peut encore bouger.
 * L'attachement MENSUEL, lui, est calculé par la méthode inventaire — stock initial + entrées − cessions
 * sortantes − stock final — puis persisté dans Attachements_Mois. C'est la référence officielle pour la
 * facturation. Comme Mouvements_Stock est la seule source de vérité et que les inventaires physiques y sont
 * intégrés une fois validés, ce calcul indirect donne normalement le même total que la somme des sorties de
 * consommation du mois ; il reste utile pour présenter stock initial/final comme dans le suivi papier.
 * Limite connue : la valorisation utilise le coût moyen pondéré ACTUEL (Stock_.avgCost), pas un coût figé à
 * la date du mouvement — une vraie valorisation historique (coûts moyens mobiles) demanderait de stocker le
 * coût à chaque mouvement, ce qui n'est pas fait ici.
 */

function monthRange_(mois) {
  if (!/^\d{4}-\d{2}$/.test(mois)) fail_('Mois invalide (format AAAA-MM).');
  const y = Number(mois.slice(0, 4)), m = Number(mois.slice(5, 7));
  const end = Utilities.formatDate(new Date(y, m, 0), Session.getScriptTimeZone(), 'yyyy-MM-dd');
  return { start: mois + '-01', end: end };
}
function addDaysStr_(dateStr, n) {
  const d = new Date(dateStr + 'T12:00:00'); d.setDate(d.getDate() + n);
  return Utilities.formatDate(d, Session.getScriptTimeZone(), 'yyyy-MM-dd');
}
function prevMonth_(mois) {
  const y = Number(mois.slice(0, 4)), m = Number(mois.slice(5, 7));
  return Utilities.formatDate(new Date(y, m - 2, 1), Session.getScriptTimeZone(), 'yyyy-MM');
}
function csvEsc_(v) { v = String(v == null ? '' : v); return /[;"\n]/.test(v) ? '"' + v.replace(/"/g, '""') + '"' : v; }

// Valorise un solde { produit_id: qté } au coût moyen actuel, ventilé par groupe de coût (denrées/boissons/PDE)
function valorize_(bal, lieuType, siteId) {
  const prods = {}; Db_.all('Catalogue_Produits').forEach(function (x) { prods[x.produit_id] = x; });
  const groupe = {}; Db_.all('Categories').forEach(function (c) { groupe[c.categorie_id] = c.groupe_cout; });
  let denrees = 0, boissons = 0, pde = 0;
  Object.keys(bal).forEach(function (pid) {
    const q = bal[pid]; if (!q) return;
    const pr = prods[pid]; if (!pr) return;
    const pu = Stock_.avgCost(lieuType, siteId, pid), cost = pu != null ? pu : Number(pr.prix_reference || 0);
    const v = round2_(q * cost), g = groupe[pr.categorie_id];
    if (g === 'BOISSONS') boissons += v; else if (g === 'PDE') pde += v; else denrees += v;
  });
  return { denrees: round2_(denrees), boissons: round2_(boissons), pde: round2_(pde), total: round2_(denrees + boissons + pde) };
}

// Valeur des mouvements d'un site sur une période, pour une liste de types, ventilée par groupe de coût
function movementsValByType_(siteId, start, end, types) {
  const prods = {}; Db_.all('Catalogue_Produits').forEach(function (x) { prods[x.produit_id] = x; });
  const groupe = {}; Db_.all('Categories').forEach(function (c) { groupe[c.categorie_id] = c.groupe_cout; });
  let denrees = 0, boissons = 0, pde = 0;
  Db_.all('Mouvements_Stock').forEach(function (m) {
    if (m.lieu_type !== 'SITE' || m.site_id !== siteId) return;
    const d = String(m.date).slice(0, 10); if (d < start || d > end || types.indexOf(m.type_mvt) < 0) return;
    const pr = prods[m.produit_id]; if (!pr) return;
    const v = Math.abs(Number(m.montant)), g = groupe[pr.categorie_id];
    if (g === 'BOISSONS') boissons += v; else if (g === 'PDE') pde += v; else denrees += v;
  });
  return { denrees: round2_(denrees), boissons: round2_(boissons), pde: round2_(pde) };
}

function hommeJour_(siteId, start, end) {
  const coeff = {}; Db_.all('Types_Repas').forEach(function (r) { coeff[r.code] = Number(r.coeff_hj) || 1; });
  let hj = 0, ecart = 0;
  Db_.all('Effectifs_Journaliers').filter(function (e) { return e.site_id === siteId && String(e.date).slice(0, 10) >= start && String(e.date).slice(0, 10) <= end; })
    .forEach(function (e) { const v = Number(e.servis) || Number(e.prepares) || 0; hj += v * (coeff[e.repas_type] || 1); ecart += v - Number(e.prevus || 0); });
  return { hj: round2_(hj), ecart: round2_(ecart) };
}
function objectifSite_(site) { return site.objectif_prj !== '' && site.objectif_prj != null ? Number(site.objectif_prj) : Number(param_('objectif_prj_defaut', 0)); }

// ─────────────── Attachements ───────────────
const Attachements_ = {
  // Récapitulatif du jour, en direct — rien n'est enregistré.
  dailyReport(s, p) {
    const siteId = pickSite_(s, p), date = pickDate_(p), site = Db_.find('Sites', function (x) { return x.site_id === siteId; });
    const entrees = movementsValByType_(siteId, date, date, ['RECEPTION', 'ACHAT_LOCAL', 'CESSION_ENTREE']);
    const sorties = movementsValByType_(siteId, date, date, ['SORTIE_CONSO']);
    const cessionsSortantes = movementsValByType_(siteId, date, date, ['CESSION_SORTIE']);
    const eff = Db_.all('Effectifs_Journaliers').filter(function (e) { return e.site_id === siteId && String(e.date).slice(0, 10) === date; });
    const h = hommeJour_(siteId, date, date);
    const prj = h.hj > 0 ? round2_((sorties.denrees + sorties.boissons) / h.hj) : null;
    return { site_id: siteId, sites: siteList_(s), date: date, entrees: entrees, sorties: sorties, cessions_sortantes: cessionsSortantes,
      effectifs: eff, homme_jour: h.hj, prj: prj, objectif_prj: objectifSite_(site) };
  },

  bootstrap(s) {
    const sites = Auth_.visibleSites_(s).filter(function (x) { return toBool_(x.actif); }), siteIds = sites.map(function (x) { return x.site_id; });
    const users = Db_.all('Users');
    const list = Db_.all('Attachements_Mois').filter(function (x) { return siteIds.indexOf(x.site_id) >= 0; })
      .sort(function (a, b) { return String(b.mois) < String(a.mois) ? -1 : 1; })
      .map(function (a) { return Object.assign({}, a, { site_nom: (sites.find(function (x) { return x.site_id === a.site_id; }) || {}).nom || a.site_id, valide_par_nom: userName_(users, a.valide_par) }); });
    return { sites: sites.map(function (x) { return { site_id: x.site_id, nom: x.nom }; }), attachements: list };
  },

  generateMonth(s, p) {
    if (s.sites) fail_('Réservé au personnel central.');
    const siteId = str_(p.site_id); if (!Db_.find('Sites', function (x) { return x.site_id === siteId; })) fail_('Site invalide.');
    Auth_.assertSite_(s, siteId);
    const site = Db_.find('Sites', function (x) { return x.site_id === siteId; }), rng = monthRange_(p.mois);
    const existing = Db_.find('Attachements_Mois', function (x) { return x.site_id === siteId && x.mois === p.mois; });
    if (existing && existing.statut === 'VALIDE') fail_('Cet attachement est déjà validé et ne peut plus être régénéré.');

    const v0 = valorize_(Stock_.balanceAsOf('SITE', siteId, addDaysStr_(rng.start, -1)), 'SITE', siteId);
    const v1 = valorize_(Stock_.balanceAsOf('SITE', siteId, rng.end), 'SITE', siteId);
    const entrees = movementsValByType_(siteId, rng.start, rng.end, ['RECEPTION', 'ACHAT_LOCAL', 'CESSION_ENTREE']);
    const cessionsOut = movementsValByType_(siteId, rng.start, rng.end, ['CESSION_SORTIE']);
    const conso = round2_((v0.denrees + entrees.denrees - cessionsOut.denrees - v1.denrees) + (v0.boissons + entrees.boissons - cessionsOut.boissons - v1.boissons));
    const h = hommeJour_(siteId, rng.start, rng.end);
    const prj = h.hj > 0 ? round2_(conso / h.hj) : null;
    const prev = Db_.find('Attachements_Mois', function (x) { return x.site_id === siteId && x.mois === prevMonth_(p.mois); });

    const rec = { mois: p.mois, site_id: siteId, inventaire_initial: v0.total, inventaire_final: v1.total, conso_reelle: conso,
      homme_mois: h.hj, prj_mensuel: prj, prj_mois_precedent: prev ? prev.prj_mensuel : '', statut: 'BROUILLON',
      // ratio coût matière / chiffre d'affaires (attachements clients signés × tarifs de vente) ; vide tant qu'il n'y a pas de CA
      food_cost_ratio: (function () { const ca = AttClient_.caMois_(siteId, p.mois); return ca > 0 ? round2_(conso / ca * 100) : ''; })() };
    if (existing) Db_.update('Attachements_Mois', 'att_id', existing.att_id, rec);
    else Db_.insert('Attachements_Mois', Object.assign({ att_id: newId_('ATM'), food_cost_ratio: '', decision_dop: '', commentaire_intendant: '' }, rec));
    audit_(s, existing ? 'UPDATE' : 'CREATE', 'Attachements_Mois', existing ? existing.att_id : '', { site: siteId, mois: p.mois });
    return this.getMonth(s, { site_id: siteId, mois: p.mois });
  },

  getMonth(s, p) {
    const siteId = str_(p.site_id); Auth_.assertSite_(s, siteId);
    const att = Db_.find('Attachements_Mois', function (x) { return x.site_id === siteId && x.mois === p.mois; });
    if (!att) fail_('Aucun attachement généré pour ce mois.');
    return Object.assign({}, att, { valide_par_nom: userName_(Db_.all('Users'), att.valide_par) });
  },

  validateMonth(s, p) {
    if (s.sites) fail_('Réservé au personnel central.');
    const att = Db_.find('Attachements_Mois', function (x) { return x.att_id === p.att_id; });
    if (!att) fail_('Attachement introuvable.');
    if (att.statut === 'VALIDE') fail_('Cet attachement est déjà validé.');
    Db_.update('Attachements_Mois', 'att_id', att.att_id, { statut: 'VALIDE', valide_par: s.user_id, decision_dop: str_(p.decision_dop) });
    audit_(s, 'VALIDATE', 'Attachements_Mois', att.att_id);
    return true;
  },

  // Écriture à faible risque (un simple commentaire) : ouverte au droit « view » du module, restreinte au site de l'auteur.
  commentMonth(s, p) {
    const att = Db_.find('Attachements_Mois', function (x) { return x.att_id === p.att_id; });
    if (!att) fail_('Attachement introuvable.');
    Auth_.assertSite_(s, att.site_id);
    if (att.statut === 'VALIDE') fail_('Cet attachement est déjà validé, il ne peut plus être commenté.');
    Db_.update('Attachements_Mois', 'att_id', att.att_id, { commentaire_intendant: str_(p.commentaire) });
    return true;
  }
};


// ─────────────── Attachements CLIENT (formulaire papier signé) et tarifs de vente ───────────────
// Le journalier compte les repas par désignation et se signe avec le client ; le mensuel en est la grille par date. C'est la base de facturation.
// Désignations du formulaire bilingue. src : type de repas de la base (Effectifs) dont le nombre est pré-rempli.
const ATT_DESIGNATIONS_ = [
  { code: 'PDJ', fr: 'Petit Déjeuner', ar: 'الفطور', src: ['PDJ'] },
  { code: 'DEJ', fr: 'Déjeuner', ar: 'الغداء', src: ['DEJ'] },
  { code: 'GOU', fr: 'Goûter', ar: 'وجبة خفيفة', src: ['GOU'] },
  { code: 'SAND', fr: 'Sandwich', ar: 'شطيرة', src: ['SAND', 'CC'] },
  { code: 'DIN', fr: 'Dîner', ar: 'العشاء', src: ['DIN'] },
  { code: 'COL', fr: 'Collation', ar: 'وجبة خفيفة', src: ['COL'] },
  { code: 'FTOUR', fr: 'F\'Tour / Iftar', ar: 'الإفطار', src: ['FTOUR'] },
  { code: 'SHOUR', fr: 'S\'Hour / Suhoor', ar: 'السحور', src: ['SHOUR'] },
  { code: 'FERIE', fr: 'Spécial Jours Fériés (Amélioré)', ar: 'وجبة خاصة في الأعياد والعطل - محسنة', src: ['FERIE'] },
  { code: 'EAU05', fr: 'Eau Minérale (0,5 Litres)', ar: 'مياه معدنية 0.5 لتر', src: [], boisson: true },
  { code: 'EAU15', fr: 'Eau Minérale (1,5 Litres)', ar: 'مياه معدنية 1.5 لتر', src: [], boisson: true }
];
const ATT_COLS_MOIS_ = ['PDJ', 'DEJ', 'DIN', 'FTOUR', 'SHOUR']; // colonnes du formulaire mensuel papier ; les autres s'ajoutent si elles servent

const ATT_SHEETS_VERIFIES_ = {};
function ensureAttSheets_() {
  if (ATT_SHEETS_VERIFIES_.ok) return;
  ['Clients', 'Site_Clients', 'Tarifs_Repas', 'Att_Client_Jours', 'Att_Client_Lignes', 'Att_Client_Mois', 'Effectifs_Contrat', 'Recettes', 'Recettes_Lignes', 'Menus', 'Menus_Plats', 'Menus_Lignes', 'Caisse_Demandes', 'Caisse_Depenses', 'Signatures', 'Incidents', 'Incidents_Actions', 'Pertes', 'Rapports_Jour']
    .forEach(function (n) { createSheetIfMissing_(n, SCHEMA_[n]); });
  addColumnsIfMissing_('Effectifs_Journaliers', ['client_id']);
  // Repas des attachements clients absents des anciennes bases, et écart toléré des sorties de stock
  [['SAND', 'Sandwich'], ['COL', 'Collation'], ['FERIE', 'Spécial jours fériés (amélioré)']].forEach(function (t) {
    if (!Db_.find('Types_Repas', function (x) { return x.code === t[0]; })) Db_.insert('Types_Repas', { code: t[0], libelle: t[1], coeff_hj: 1, ordre: Db_.all('Types_Repas').length + 1, actif: true });
  });
  [['horizon_previsionnel_j', 7, 'Horizon des besoins prévisionnels (jours)'], ['previsionnel_a_commander', 1, 'Ajouter les besoins des menus à venir à la liste « À commander » (1 = oui, 0 = non)']].forEach(function (x) {
    if (!Db_.find('Parametres', function (y) { return y.cle === x[0]; })) Db_.insert('Parametres', { cle: x[0], valeur: x[1], type: 'number', groupe: 'Exploitation', libelle: x[2] });
  });
  if (!Db_.find('Parametres', function (x) { return x.cle === 'seuil_ecart_sortie_pct'; })) Db_.insert('Parametres', { cle: 'seuil_ecart_sortie_pct', valeur: 5, type: 'number', groupe: 'Exploitation', libelle: 'Écart toléré entre la sortie de stock et la recette (%) : au-delà, un motif est obligatoire' });
  // Bases déjà migrées en v6 : les attachements et les tarifs gagnent la colonne client_id
  ['Tarifs_Repas', 'Att_Client_Jours', 'Att_Client_Mois'].forEach(function (n) { addColumnsIfMissing_(n, ['client_id']); });
  // Signataires nominatifs (nom + poste) des documents : client et représentant du prestataire, demandeur du menu, magasinier
  addColumnsIfMissing_('Att_Client_Jours', ['signe_client_qualite', 'presta_nom', 'presta_poste']);
  addColumnsIfMissing_('Att_Client_Mois', ['client_signataire', 'client_qualite', 'presta_nom', 'presta_poste', 'date_signature_mois']);
  addColumnsIfMissing_('Pertes', ['recette_id']);
  addColumnsIfMissing_('Personnel_Site', ['user_id']);
  addColumnsIfMissing_('Caisse_Demandes', ['recu_confirme_par', 'recu_confirme_le']);
  addColumnsIfMissing_('Menus', ['signe_nom', 'signe_poste', 'sorti_nom', 'sorti_poste']);
  ATT_SHEETS_VERIFIES_.ok = true;
}

// Représentants proposés pour signer un document du site : le personnel signataire du site, puis l'utilisateur connecté (avec son poste)
const Signataires_ = {
  // Signataires du site : le personnel coché « signataire » (avec son compte de connexion s'il en a un) puis l'utilisateur connecté
  liste(s, siteId) {
    const out = [], users = Db_.all('Users');
    Db_.all('Personnel_Site').forEach(function (x) {
      if (x.site_id !== siteId || !toBool_(x.actif) || !toBool_(x.est_signataire)) return;
      const u = x.user_id ? users.find(function (y) { return y.user_id === x.user_id && toBool_(y.actif); }) : null;
      out.push({ nom: ((x.prenom || '') + ' ' + x.nom).trim(), poste: str_(x.fonction), user_id: u ? u.user_id : '', personnel_id: x.personnel_id });
    });
    const me = users.find(function (u) { return u.user_id === s.user_id; }), nom = me ? ((me.prenom || '') + ' ' + me.nom).trim() : '';
    if (nom && !out.some(function (x) { return x.user_id === s.user_id; })) out.push({ nom: nom, poste: (ROLES_[s.role] || '').replace(/\s*\(.*$/, ''), user_id: s.user_id, personnel_id: '' });
    return out;
  },
  // Nom et poste obligatoires : « qui signe, et à quel titre » (côté client : personne extérieure, sans compte)
  exiger(nom, poste, qui) {
    nom = str_(nom); poste = str_(poste);
    if (!nom || !poste) fail_('Indiquez le nom et le poste ' + qui + '.');
    return { nom: nom, poste: poste };
  }
};

// Signature électronique : la personne choisie dans la liste des signataires ne peut signer qu'avec SON compte (session ouverte
// à son nom) et en confirmant SON mot de passe. Chaque signature reçoit un sceau (code) enregistré dans l'onglet Signatures,
// imprimé sur le PDF et vérifiable dans Rapports. Le poste vient de la fiche du signataire, jamais de la saisie.
const ESign_ = {
  norm_(x) { return String(x || '').toLowerCase().replace(/\s+/g, ' ').trim(); },
  exiger(s, p, siteId, cleNom, clePoste, qui) {
    const nom = str_(p[cleNom]); if (!nom) fail_('Choisissez ' + qui + ' dans la liste des signataires.');
    const pw = String(p.esign_pw || ''); if (!pw) fail_('Signature électronique : confirmez avec le mot de passe de votre compte.');
    const cand = Signataires_.liste(s, siteId).filter(function (x) { return ESign_.norm_(x.nom) === ESign_.norm_(nom); });
    if (!cand.length) fail_('Choisissez ' + qui + ' dans la liste des signataires du site.');
    const mine = cand.find(function (x) { return x.user_id === s.user_id; });
    if (!mine) fail_(cand[0].user_id ? 'Seul(e) ' + nom + ' peut signer en son nom : la signature électronique se fait avec son propre compte.'
      : nom + ' n\'a pas de compte de connexion : liez cette personne à un compte (Configuration → Sites et personnel) pour qu\'elle puisse signer électroniquement.');
    this.motDePasse_(s, pw);
    return { nom: mine.nom, poste: mine.poste, user_id: s.user_id };
  },
  motDePasse_(s, pw) {
    const c = CacheService.getScriptCache(), k = 'E:' + s.user_id, n = Number(c.get(k) || 0);
    if (n >= 5) fail_('Trop d\'essais de signature. Réessayez dans 15 minutes.');
    const u = Db_.find('Users', function (x) { return x.user_id === s.user_id; });
    if (!u || !Auth_.same_(Auth_.hash_(String(pw), u.salt), u.password_hash)) { c.put(k, String(n + 1), 900); fail_('Mot de passe incorrect : signature refusée.'); }
    c.remove(k);
  },
  // Signature de l'utilisateur connecté lui-même (validation, versement…) : son identité est déjà établie par la session
  moi(s) {
    const u = Db_.find('Users', function (x) { return x.user_id === s.user_id; });
    return { nom: u ? ((u.prenom || '') + ' ' + u.nom).trim() : '', poste: (ROLES_[s.role] || '').replace(/\s*\(.*$/, ''), user_id: s.user_id };
  },
  sceller(s, sig, type, id, role) {
    const ts = now_(), emp = Auth_.hex_(Utilities.computeHmacSha256Signature([type, id, role, sig.user_id, sig.nom, sig.poste, ts].join('|'), Auth_.pepper_()));
    const code = (emp.slice(0, 4) + '-' + emp.slice(4, 8) + '-' + emp.slice(8, 12)).toUpperCase();
    Db_.insert('Signatures', { sig_id: newId_('SIG'), doc_type: type, doc_id: id, role: role, user_id: sig.user_id, nom: sig.nom, poste: sig.poste, date: ts, empreinte: emp, code: code });
    return code;
  },
  // Sceaux d'un type de document : { "type:id:rôle": { code, date, nom, poste } } (le plus récent par rôle)
  tous(type) {
    const out = {};
    Db_.all('Signatures').filter(function (x) { return x.doc_type === type; }).sort(function (a, b) { return String(a.date) < String(b.date) ? -1 : 1; }).forEach(function (x) {
      out[type + ':' + x.doc_id + ':' + x.role] = { code: x.code, date: String(x.date).slice(0, 10), nom: x.nom, poste: x.poste };
    });
    return out;
  },
  pour(type, id) {
    const o = this.tous(type), out = [];
    Object.keys(o).forEach(function (k) { if (k.indexOf(type + ':' + id + ':') === 0) out.push(Object.assign({ role: k.split(':')[2] }, o[k])); });
    return out;
  },
  // Contrôle d'un code de sceau : recalcule l'empreinte avec le secret de l'application
  verifier(s, p) {
    const code = str_(p && p.code).toUpperCase().replace(/\s/g, ''); if (!code) fail_('Saisissez le code de la signature.');
    const x = Db_.find('Signatures', function (y) { return String(y.code).toUpperCase() === code; });
    if (!x) return { valide: false };
    const emp = Auth_.hex_(Utilities.computeHmacSha256Signature([x.doc_type, x.doc_id, x.role, x.user_id, x.nom, x.poste, x.date].join('|'), Auth_.pepper_()));
    return { valide: emp === x.empreinte, nom: x.nom, poste: x.poste, role: x.role, doc_type: x.doc_type, doc_id: x.doc_id, date: String(x.date).slice(0, 10) };
  }
};

// Chaque site sert au moins un client. Un attachement, un mois et un tarif se rattachent à UN client du site ;
// une ligne sans client_id (données d'avant la v7) appartient au client principal du site.
const AttClient_ = {
  // Les comptes de site préparent et font signer avec le droit « modification » ; valider et rouvrir sont réservés au personnel central habilité.
  staff_(s) { return !s.sites && Auth_.can_(s, 'ATTACHEMENTS', 'edit'); },
  assertWrite_(s, siteId) {
    Auth_.assertSite_(s, siteId);
    if (!Auth_.can_(s, 'ATTACHEMENTS', 'edit')) fail_('Vous n\'avez pas le droit de modifier les attachements (lecture seule).');
  },
  showPrix_(s) { return Auth_.can_(s, 'VOIR_FINANCES', 'view'); },
  site_(siteId) { const x = Db_.find('Sites', function (y) { return y.site_id === siteId; }); if (!x) fail_('Site invalide.'); return x; },
  // Client concerné : celui demandé (il doit servir ce site), sinon le principal. Un site sans client ne peut pas produire d'attachement.
  client_(siteId, clientId) {
    Clients_.sync_();
    const l = Clients_.forSite_(siteId);
    if (!l.length) fail_('Aucun client n\'est rattaché à ce site : renseignez-le dans Configuration → Sites et personnel.');
    if (!clientId) return l[0];
    const c = l.find(function (x) { return x.client_id === clientId; });
    if (!c) fail_('Ce client ne fait pas partie des clients du site.');
    return c;
  },
  rowClient_(row) { return row.client_id || ((Clients_.principal_(row.site_id) || {}).client_id) || ''; },
  dateKey_(d) { return String(d).slice(0, 10); },
  locked_(siteId, mois, clientId) { const self = this; return !!Db_.find('Att_Client_Mois', function (m) { return m.site_id === siteId && m.mois === mois && m.statut === 'VALIDE' && self.rowClient_(m) === clientId; }); },
  tarifs_(siteId, clientId) { const t = {}, self = this; Db_.all('Tarifs_Repas').forEach(function (x) { if (x.site_id === siteId && self.rowClient_(x) === clientId && x.prix_vente !== '') t[x.repas_type] = Number(x.prix_vente); }); return t; },
  // Préparés (à défaut prévus) du client pour ce jour, par désignation : somme des types de repas sources
  prepares_(siteId, clientId, date, avecDefaut) {
    const par = {}, self = this, rows = [], defaut = {};
    if (avecDefaut) Db_.all('Effectifs_Contrat').forEach(function (c) { if (c.site_id === siteId && c.client_id === clientId) defaut[c.repas_type] = Number(c.effectif); });
    Db_.all('Effectifs_Journaliers').forEach(function (e) {
      if (e.site_id === siteId && self.dateKey_(e.date) === date && self.rowClient_(e) === clientId) rows.push(e);
    });
    ATT_DESIGNATIONS_.forEach(function (d) {
      let tot = null;
      rows.forEach(function (e) {
        if ((d.src || []).indexOf(e.repas_type) < 0) return;
        const v = e.prepares !== '' && e.prepares != null ? Number(e.prepares) : (e.prevus !== '' && e.prevus != null ? Number(e.prevus) : null);
        if (v != null) tot = (tot || 0) + v;
      });
      if (tot == null) (d.src || []).forEach(function (t) { if (defaut[t] != null) tot = (tot || 0) + defaut[t]; }); // effectif par défaut du site tant que rien n'est saisi
      if (tot != null) par[d.code] = tot;
    });
    return par;
  },
  // À la signature, le nombre de l'attachement devient « servis » et « facturés » du registre des effectifs (un seul nombre) ; à la réouverture il est retiré.
  syncEffectifs_(att, lignes, signe) {
    const siteId = att.site_id, cid = this.rowClient_(att), date = this.dateKey_(att.date), self = this;
    const nb = {}; lignes.forEach(function (l) { nb[l.repas_type] = Number(l.nombre) || 0; });
    const rows = {}; Db_.all('Effectifs_Journaliers').forEach(function (e) { if (e.site_id === siteId && self.dateKey_(e.date) === date && self.rowClient_(e) === cid) rows[e.repas_type] = e; });
    const codes = {}; Db_.all('Types_Repas').forEach(function (t) { codes[t.code] = true; });
    ATT_DESIGNATIONS_.forEach(function (d) {
      if (d.boisson || !codes[d.code]) return;
      const v = signe ? (nb[d.code] || 0) : 0, ex = rows[d.code];
      if (ex) Db_.update('Effectifs_Journaliers', 'eff_id', ex.eff_id, { client_id: cid, servis: v, factures: v, updated_at: now_() });
      else if (signe && v > 0) Db_.insert('Effectifs_Journaliers', { eff_id: newId_('EFF'), date: date, site_id: siteId, client_id: cid, repas_type: d.code, prevus: '', prepares: '', servis: v, factures: v, saisi_par: '', updated_at: now_() });
    });
  },
  findDay_(siteId, clientId, date) { const self = this; return Db_.find('Att_Client_Jours', function (x) { return x.site_id === siteId && self.rowClient_(x) === clientId && self.dateKey_(x.date) === date; }); },

  // Chiffre d'affaires d'un site sur un mois, tous clients confondus : somme des jours signés, aux prix figés à la signature
  caMois_(siteId, mois) {
    ensureAttSheets_();
    const rng = monthRange_(mois), self = this, ids = {};
    Db_.all('Att_Client_Jours').forEach(function (a) { const d = self.dateKey_(a.date); if (a.site_id === siteId && a.statut === 'SIGNE' && d >= rng.start && d <= rng.end) ids[a.attc_id] = true; });
    return round2_(Db_.all('Att_Client_Lignes').reduce(function (t, l) { return ids[l.attc_id] ? t + Number(l.montant || 0) : t; }, 0));
  },

  day(s, p) {
    ensureAttSheets_();
    const siteId = pickSite_(s, p), date = pickDate_(p), site = this.site_(siteId), showPrix = this.showPrix_(s), cli = this.client_(siteId, str_(p && p.client_id));
    const clients = Clients_.forSite_(siteId), att = this.findDay_(siteId, cli.client_id, date), saved = {}, tarifs = this.tarifs_(siteId, cli.client_id), pre = {};
    if (att) Db_.all('Att_Client_Lignes').forEach(function (l) { if (l.attc_id === att.attc_id) saved[l.repas_type] = l; });
    const prep = this.prepares_(siteId, cli.client_id, date, true);
    if (!att) ATT_DESIGNATIONS_.forEach(function (d) { if (prep[d.code] != null) pre[d.code] = prep[d.code]; });
    const lignes = ATT_DESIGNATIONS_.map(function (d) {
      const l = saved[d.code];
      return { code: d.code, fr: d.fr, ar: d.ar, boisson: !!d.boisson, nombre: l ? Number(l.nombre) : (pre[d.code] || 0), prepares: prep[d.code] != null ? prep[d.code] : null, observation: l ? l.observation : '',
        prix_unitaire: showPrix ? (l && l.prix_unitaire !== '' ? Number(l.prix_unitaire) : (tarifs[d.code] != null ? tarifs[d.code] : '')) : '', montant: showPrix && l ? Number(l.montant || 0) : '' };
    });
    const users = Db_.all('Users');
    return { site_id: siteId, site_nom: site.nom, client_id: cli.client_id, client_nom: cli.nom, clients: clients, sites: siteList_(s), date: date, lignes: lignes, prerempli: !att && Object.keys(pre).length > 0, showPrix: showPrix,
      att: att ? { attc_id: att.attc_id, statut: att.statut, obs_client: att.obs_client, obs_prestataire: att.obs_prestataire, sortie_extra: att.sortie_extra,
        signe_client_nom: att.signe_client_nom, signe_client_qualite: att.signe_client_qualite || '', presta_nom: att.presta_nom || '', presta_poste: att.presta_poste || '', date_signature: att.date_signature, signe_par_nom: userName_(users, att.signe_par) } : null,
      sceaux: ESign_.tous('att_jour'), signataires: Signataires_.liste(s, siteId),
      canWrite: Auth_.can_(s, 'ATTACHEMENTS', 'edit'), canReopen: this.staff_(s), verrouille: this.locked_(siteId, date.slice(0, 7), cli.client_id),
      total_repas: lignes.reduce(function (t, l) { return l.boisson ? t : t + l.nombre; }, 0), montant: showPrix && att && att.statut === 'SIGNE' ? round2_(lignes.reduce(function (t, l) { return t + (Number(l.montant) || 0); }, 0)) : null };
  },

  saveDay(s, p) {
    ensureAttSheets_();
    const siteId = str_(p.site_id), date = str_(p.date); this.site_(siteId); this.assertWrite_(s, siteId);
    const cli = this.client_(siteId, str_(p.client_id));
    if (!isDate_(date)) fail_('Date invalide.');
    if (this.locked_(siteId, date.slice(0, 7), cli.client_id)) fail_('Le mois est validé : cet attachement ne peut plus être modifié.');
    let att = this.findDay_(siteId, cli.client_id, date);
    if (att && att.statut === 'SIGNE') fail_('Cet attachement est signé par le client : demandez sa réouverture au service habilité.');
    const codes = {}; ATT_DESIGNATIONS_.forEach(function (d) { codes[d.code] = true; });
    const lignes = (p.lignes || []).filter(function (l) { return codes[l.repas_type]; }).map(function (l) {
      const n = num_(l.nombre, 'Nombre'); return { repas_type: l.repas_type, nombre: n === '' ? 0 : Math.round(n), observation: str_(l.observation) };
    }).filter(function (l) { return l.nombre > 0 || l.observation; });
    const head = { obs_client: str_(p.obs_client), obs_prestataire: str_(p.obs_prestataire), sortie_extra: str_(p.sortie_extra), updated_at: now_() };
    if (att) Db_.update('Att_Client_Jours', 'attc_id', att.attc_id, head);
    else { att = Object.assign({ attc_id: newId_('ATC'), date: date, site_id: siteId, client_id: cli.client_id, statut: 'BROUILLON', signe_client_nom: '', date_signature: '', signe_par: '', cree_par: s.user_id }, head); Db_.insert('Att_Client_Jours', att); }
    Db_.replace('Att_Client_Lignes', function (o) { return o.attc_id === att.attc_id; }, lignes.map(function (l) {
      return { ligne_id: newId_('ACL'), attc_id: att.attc_id, repas_type: l.repas_type, nombre: l.nombre, prix_unitaire: '', montant: '', observation: l.observation };
    }));
    audit_(s, 'SAVE', 'Att_Client_Jours', att.attc_id, { site: siteId, client: cli.nom, date: date });
    return this.day(s, { site_id: siteId, client_id: cli.client_id, date: date });
  },

  // « Signé par le client » : le papier a été signé ; l'attachement est figé et les prix de vente du moment sont enregistrés.
  signDay(s, p) {
    ensureAttSheets_();
    const att = Db_.find('Att_Client_Jours', function (x) { return x.attc_id === p.attc_id; });
    if (!att) fail_('Attachement introuvable : enregistrez-le d\'abord.');
    this.assertWrite_(s, att.site_id);
    const cid = this.rowClient_(att); this.client_(att.site_id, cid);
    if (att.statut === 'SIGNE') fail_('Cet attachement est déjà signé.');
    const mois = this.dateKey_(att.date).slice(0, 7);
    if (this.locked_(att.site_id, mois, cid)) fail_('Le mois est validé.');
    const nom = str_(p.signe_client_nom); if (!nom) fail_('Indiquez le nom de la personne qui a signé pour le client.');
    const presta = ESign_.exiger(s, p, att.site_id, 'presta_nom', 'presta_poste', 'le représentant du prestataire qui signe');
    const lignes = Db_.all('Att_Client_Lignes').filter(function (l) { return l.attc_id === att.attc_id; });
    if (!lignes.some(function (l) { return Number(l.nombre) > 0; })) fail_('Aucun repas à signer : saisissez au moins un nombre.');
    // Écart avec les préparés : le nombre de l'attachement fait foi, mais tout écart doit être expliqué dans l'observation de la ligne
    const prep = this.prepares_(att.site_id, cid, this.dateKey_(att.date)), parCode = {}; lignes.forEach(function (l) { parCode[l.repas_type] = l; });
    ATT_DESIGNATIONS_.forEach(function (d) {
      if (d.boisson || prep[d.code] == null) return;
      const l = parCode[d.code], n = l ? Number(l.nombre) : 0;
      if (n !== prep[d.code] && !str_(l ? l.observation : '')) fail_('« ' + d.fr + ' » : ' + n + ' sur l\'attachement pour ' + prep[d.code] + ' préparés. Indiquez le motif de l\'écart dans l\'observation de la ligne.');
    });
    const tarifs = this.tarifs_(att.site_id, cid);
    Db_.replace('Att_Client_Lignes', function (o) { return o.attc_id === att.attc_id; }, lignes.map(function (l) {
      const pu = tarifs[l.repas_type] != null ? tarifs[l.repas_type] : '';
      return Object.assign({}, l, { prix_unitaire: pu, montant: pu === '' ? 0 : round2_(Number(l.nombre) * pu) });
    }));
    Db_.update('Att_Client_Jours', 'attc_id', att.attc_id, { client_id: cid, statut: 'SIGNE', signe_client_nom: nom, signe_client_qualite: str_(p.signe_client_qualite), presta_nom: presta.nom, presta_poste: presta.poste, date_signature: now_(), signe_par: s.user_id, updated_at: now_() });
    ESign_.sceller(s, presta, 'att_jour', att.attc_id, 'prestataire');
    this.syncEffectifs_(att, lignes, true);
    audit_(s, 'SIGN', 'Att_Client_Jours', att.attc_id, { client: nom });
    return this.day(s, { site_id: att.site_id, client_id: cid, date: this.dateKey_(att.date) });
  },

  reopenDay(s, p) {
    ensureAttSheets_();
    if (!this.staff_(s)) fail_('Vous n\'avez pas le droit de rouvrir un attachement signé.');
    const att = Db_.find('Att_Client_Jours', function (x) { return x.attc_id === p.attc_id; });
    if (!att) fail_('Attachement introuvable.');
    const cid = this.rowClient_(att);
    if (this.locked_(att.site_id, this.dateKey_(att.date).slice(0, 7), cid)) fail_('Le mois est validé : réouvrez d\'abord le mois (Gérant).');
    Db_.update('Att_Client_Jours', 'attc_id', att.attc_id, { client_id: cid, statut: 'BROUILLON', signe_client_nom: '', signe_client_qualite: '', presta_nom: '', presta_poste: '', date_signature: '', signe_par: '', updated_at: now_() });
    this.syncEffectifs_(att, Db_.all('Att_Client_Lignes').filter(function (l) { return l.attc_id === att.attc_id; }), false);
    audit_(s, 'REOPEN', 'Att_Client_Jours', att.attc_id);
    return this.day(s, { site_id: att.site_id, client_id: cid, date: this.dateKey_(att.date) });
  },

  // Grille du mois d'UN client : une ligne par date, une colonne par désignation ; seuls les jours signés comptent
  month(s, p) {
    ensureAttSheets_();
    const siteId = pickSite_(s, p), mois = /^\d{4}-\d{2}$/.test(str_(p && p.mois)) ? p.mois : today_().slice(0, 7), site = this.site_(siteId), showPrix = this.showPrix_(s);
    const cli = this.client_(siteId, str_(p && p.client_id)), cid = cli.client_id;
    const rng = monthRange_(mois), self = this, rec = Db_.find('Att_Client_Mois', function (m) { return m.site_id === siteId && m.mois === mois && self.rowClient_(m) === cid; }), users = Db_.all('Users');
    const base = { site_id: siteId, site_nom: site.nom, client_id: cid, client_nom: cli.nom, clients: Clients_.forSite_(siteId), sites: siteList_(s), mois: mois, showPrix: showPrix, canValidate: this.staff_(s), isAdmin: s.role === 'ADMIN',
      statut: rec ? rec.statut : 'BROUILLON', decision: rec ? rec.decision : '', attm_id: rec ? rec.attm_id : '', sceaux: ESign_.tous('att_mois'), signataires: Signataires_.liste(s, siteId),
      client_signataire: rec ? rec.client_signataire || '' : '', client_qualite: rec ? rec.client_qualite || '' : '', presta_nom: rec ? rec.presta_nom || '' : '', presta_poste: rec ? rec.presta_poste || '' : '', date_validation: rec ? rec.date_validation : '', valide_par_nom: rec ? userName_(users, rec.valide_par) : '' };
    if (rec && rec.statut === 'VALIDE') {
      const g = JSON.parse(rec.grille_json || '{}');
      return Object.assign(base, g, { montant: showPrix ? Number(rec.montant_total || 0) : null, figee: true });
    }
    const jours = {}, ids = {};
    Db_.all('Att_Client_Jours').forEach(function (a) { const d = self.dateKey_(a.date); if (a.site_id === siteId && self.rowClient_(a) === cid && d >= rng.start && d <= rng.end) { jours[d] = a; ids[a.attc_id] = d; } });
    const cnt = {}, ligMontant = {};
    Db_.all('Att_Client_Lignes').forEach(function (l) {
      const d = ids[l.attc_id]; if (!d || jours[d].statut !== 'SIGNE') return;
      (cnt[d] = cnt[d] || {})[l.repas_type] = (cnt[d][l.repas_type] || 0) + Number(l.nombre || 0);
      ligMontant[d] = (ligMontant[d] || 0) + Number(l.montant || 0);
    });
    const totaux = {}, grille = []; let nSignes = 0, nBrouillon = 0, montant = 0;
    for (let d = rng.start; d <= rng.end; d = addDaysStr_(d, 1)) {
      const a = jours[d], c = cnt[d] || {};
      if (a) { if (a.statut === 'SIGNE') nSignes++; else nBrouillon++; }
      Object.keys(c).forEach(function (k) { totaux[k] = (totaux[k] || 0) + c[k]; });
      montant += ligMontant[d] || 0;
      grille.push({ date: d, statut: a ? a.statut : '', compte: c, observation: a ? a.obs_client : '' });
    }
    const colonnes = ATT_DESIGNATIONS_.filter(function (x) { return ATT_COLS_MOIS_.indexOf(x.code) >= 0 || totaux[x.code] > 0; }).map(function (x) { return { code: x.code, fr: x.fr, ar: x.ar }; });
    const totalRepas = ATT_DESIGNATIONS_.reduce(function (t, x) { return x.boisson ? t : t + (totaux[x.code] || 0); }, 0);
    return Object.assign(base, { colonnes: colonnes, grille: grille, totaux: totaux, total_repas: totalRepas, jours_signes: nSignes, jours_brouillon: nBrouillon,
      montant: showPrix ? round2_(montant) : null, figee: false, montant_interne: round2_(montant) });
  },

  validateMonth(s, p) {
    ensureAttSheets_();
    if (!this.staff_(s)) fail_('Vous n\'avez pas le droit de valider les attachements.');
    const siteId = str_(p.site_id), mois = str_(p.mois); Auth_.assertSite_(s, siteId);
    const m = this.month(s, { site_id: siteId, client_id: p.client_id, mois: mois }), cid = m.client_id;
    if (m.figee) fail_('Ce mois est déjà validé.');
    if (m.jours_brouillon > 0) fail_(m.jours_brouillon + ' jour(s) ne sont pas encore signés par le client : signez-les ou supprimez leurs nombres avant de valider.');
    if (m.jours_signes === 0) fail_('Aucun attachement signé pour ce mois.');
    // L'attachement mensuel est signé des deux parties : le client et le représentant du prestataire, chacun avec son nom et son poste
    const cl = Signataires_.exiger(p.client_signataire, p.client_qualite, 'du signataire du client (attachement mensuel)');
    const pr = ESign_.exiger(s, p, siteId, 'presta_nom', 'presta_poste', 'le représentant du prestataire (attachement mensuel)');
    const rec = { mois: mois, site_id: siteId, client_id: cid, statut: 'VALIDE', total_repas: m.total_repas, montant_total: m.montant_interne,
      grille_json: JSON.stringify({ colonnes: m.colonnes, grille: m.grille, totaux: m.totaux, total_repas: m.total_repas, jours_signes: m.jours_signes, jours_brouillon: 0 }),
      valide_par: s.user_id, date_validation: now_(), decision: str_(p.decision), genere_par: s.user_id, updated_at: now_(),
      client_signataire: cl.nom, client_qualite: cl.poste, presta_nom: pr.nom, presta_poste: pr.poste, date_signature_mois: now_() };
    const self = this, ex = Db_.find('Att_Client_Mois', function (x) { return x.site_id === siteId && x.mois === mois && self.rowClient_(x) === cid; });
    const attmId = ex ? ex.attm_id : newId_('ATM');
    if (ex) Db_.update('Att_Client_Mois', 'attm_id', ex.attm_id, rec); else Db_.insert('Att_Client_Mois', Object.assign({ attm_id: attmId }, rec));
    ESign_.sceller(s, pr, 'att_mois', attmId, 'prestataire'); ESign_.sceller(s, ESign_.moi(s), 'att_mois', attmId, 'validation');
    audit_(s, 'VALIDATE', 'Att_Client_Mois', ex ? ex.attm_id : '', { site: siteId, client: m.client_nom, mois: mois });
    return this.month(s, { site_id: siteId, client_id: cid, mois: mois });
  },

  reopenMonth(s, p) {
    ensureAttSheets_();
    assertAdmin_(s);
    const self = this, cid = this.client_(p.site_id, str_(p.client_id)).client_id;
    const ex = Db_.find('Att_Client_Mois', function (x) { return x.site_id === p.site_id && x.mois === p.mois && self.rowClient_(x) === cid; });
    if (!ex) fail_('Ce mois n\'est pas validé.');
    Db_.update('Att_Client_Mois', 'attm_id', ex.attm_id, { client_id: cid, statut: 'BROUILLON', valide_par: '', date_validation: '', client_signataire: '', client_qualite: '', presta_nom: '', presta_poste: '', date_signature_mois: '', updated_at: now_() });
    audit_(s, 'REOPEN', 'Att_Client_Mois', ex.attm_id);
    return this.month(s, { site_id: p.site_id, client_id: cid, mois: p.mois });
  }
};

// ─────────────── Tableau de bord Gérant & Reporting ───────────────
const Dashboard_ = {
  summary(s, p) {
    const sites = Auth_.visibleSites_(s).filter(function (x) { return toBool_(x.actif); });
    const rng = p && p.start && p.end && isDate_(p.start) && isDate_(p.end) ? { start: p.start, end: p.end } : monthRange_(today_().slice(0, 7));
    const sitesPrj = sites.map(function (site) {
      const h = hommeJour_(site.site_id, rng.start, rng.end), conso = movementsValByType_(site.site_id, rng.start, rng.end, ['SORTIE_CONSO']);
      return { site_id: site.site_id, nom: site.nom, homme_jour: h.hj, ecart_effectifs: h.ecart,
        prj: h.hj > 0 ? round2_((conso.denrees + conso.boissons) / h.hj) : null, objectif_prj: objectifSite_(site) };
    });
    const withPrj = sitesPrj.filter(function (x) { return x.prj != null; });
    const prjMoyen = withPrj.length ? round2_(withPrj.reduce(function (t, x) { return t + x.prj; }, 0) / withPrj.length) : null;
    const objMoyen = withPrj.length ? round2_(withPrj.reduce(function (t, x) { return t + x.objectif_prj; }, 0) / withPrj.length) : null;

    const recs = Db_.all('Receptions').filter(function (r) { return sites.some(function (x) { return x.site_id === r.site_id; }) && String(r.date).slice(0, 10) >= rng.start && String(r.date).slice(0, 10) <= rng.end; });
    const conformite = recs.length ? round2_(recs.filter(function (r) { return r.statut === 'CONFORME'; }).length / recs.length * 100) : null;

    let stockTotal = valorize_(Stock_.balance('CENTRAL', ''), 'CENTRAL', '').total;
    sites.forEach(function (site) { stockTotal = round2_(stockTotal + valorize_(Stock_.balance('SITE', site.site_id), 'SITE', site.site_id).total); });

    let dettes = null;
    if (Auth_.can_(s, 'VOIR_FINANCES', 'view')) {
      const regs = Db_.all('Reglements');
      dettes = round2_(Db_.all('Achats').filter(function (a) { return a.statut_reglement !== 'ANNULE'; }).reduce(function (t, a) {
        const paye = regs.filter(function (r) { return r.achat_id === a.achat_id && r.statut === 'PAYE'; }).reduce(function (x, r) { return x + Number(r.montant); }, 0);
        return t + Math.max(0, round2_(Number(a.total) - paye));
      }, 0));
    }
    return { start: rng.start, end: rng.end, sites: sitesPrj, prj_moyen: prjMoyen, objectif_moyen: objMoyen,
      conformite_receptions_pct: conformite, receptions_total: recs.length, stock_total: stockTotal, dettes_total: dettes };
  },

  // Vue de pilotage de toute l'activité : finances (si droit), circuit d'achat, alertes de stock, commandes, tendance PRJ.
  // Ne modifie rien. Chaque bloc est indépendant : un onglet absent ou une donnée incomplète n'empêche pas les autres.
  pilotage(s) {
    const central = !s.sites, visIds = Auth_.visibleSites_(s).map(function (x) { return x.site_id; });
    const safe = function (n) { try { return Db_.all(n); } catch (e) { return []; } };
    const count = function (arr, key) { const o = {}; arr.forEach(function (x) { o[x[key]] = (o[x[key]] || 0) + 1; }); return o; };
    const auj = today_(), out = { central: central, date: auj };

    // ── Finances (droit « Voir règlements et dettes », vue centrale uniquement)
    if (central && Auth_.can_(s, 'VOIR_FINANCES', 'view')) {
      try {
        const F = Paiements_.bootstrap(s), age = { a_venir: 0, j1_30: 0, j31_60: 0, j60p: 0 };
        F.factures.forEach(function (f) {
          if (f.reste <= 0.005) return;
          if (!f.en_retard) { age.a_venir += f.reste; return; }
          const j = Math.round((new Date(auj + 'T12:00:00') - new Date(f.echeance + 'T12:00:00')) / 86400000);
          if (j <= 30) age.j1_30 += f.reste; else if (j <= 60) age.j31_60 += f.reste; else age.j60p += f.reste;
        });
        Object.keys(age).forEach(function (k) { age[k] = round2_(age[k]); });
        const mois = [], m0 = auj.slice(0, 7); let m = m0;
        for (let i = 0; i < 6; i++) { mois.unshift(m); m = prevMonth_(m); }
        const mensuel = mois.map(function (mm) {
          return { mois: mm,
            achats: round2_(F.factures.filter(function (f) { return f.date.slice(0, 7) === mm; }).reduce(function (t, f) { return t + f.total; }, 0)),
            paye: round2_(F.reglements.filter(function (r) { return r.date.slice(0, 7) === mm; }).reduce(function (t, r) { return t + r.montant; }, 0)) };
        });
        const prochaines = F.factures.filter(function (f) { return f.reste > 0.005 && f.echeance; }).sort(function (a, b) { return a.echeance < b.echeance ? -1 : 1; }).slice(0, 5)
          .map(function (f) { return { fournisseur: f.fournisseur_nom, num: f.num_document, echeance: f.echeance, reste: f.reste, en_retard: f.en_retard }; });
        let ca = 0, cout = 0;
        try {
          const rm = monthRange_(auj.slice(0, 7));
          Auth_.visibleSites_(s).filter(function (x) { return toBool_(x.actif); }).forEach(function (site) {
            ca += AttClient_.caMois_(site.site_id, auj.slice(0, 7));
            const c = movementsValByType_(site.site_id, rm.start, rm.end, ['SORTIE_CONSO']); cout += c.denrees + c.boissons;
          });
        } catch (e) { ca = 0; cout = 0; }
        out.finance = { ca_mois: round2_(ca), cout_mois: round2_(cout), synthese: F.synthese, seuil: F.seuil, age: age, mensuel: mensuel, par_fournisseur: F.par_fournisseur.slice(0, 6), valorisation: F.valorisation,
          prochaines: prochaines, nb_factures_ouvertes: F.factures.filter(function (f) { return f.reste > 0.005; }).length };
      } catch (e) { out.finance = null; }
    }

    // ── Circuit d'achat (Magasin Central : réservé à la vue centrale)
    if (central) {
      const bons = count(safe('Bons_Commande'), 'statut'), get = function (k) { return bons[k] || 0; };
      let aCommander = null;
      try { aCommander = BonsCommande_.pending_().length + BonsCommande_.reappro_().length; } catch (e) { aCommander = null; }
      out.achats = { a_commander: aCommander, brouillon: get('BROUILLON'), a_valider: get('A_VALIDER'), attente_gerant: get('ATTENTE_GERANT'), a_envoyer: get('VALIDE'),
        commandes: get('COMMANDE'), partiels: get('PARTIEL'), recus: get('RECU') };
      const dem = count(safe('Demandes_Achat'), 'statut');
      out.achats.demandes_attente = (dem.EN_ATTENTE_APPROBATION || 0);
    }

    // ── Alertes de stock du Magasin Central (seuils du catalogue)
    if (central) {
      const central0 = Stock_.positions()['CENTRAL|'] || {}, cats = {}; safe('Categories').forEach(function (c) { cats[c.categorie_id] = c.libelle; });
      const suivis = safe('Catalogue_Produits').filter(function (p) { return toBool_(p.actif) && Number(p.seuil_alerte) > 0; });
      const liste = suivis.map(function (p) {
        const q = round2_((central0[p.produit_id] || { q: 0 }).q), seuil = Number(p.seuil_alerte);
        return { code: p.code, designation: p.designation, unite: p.unite, quantite: q, seuil: seuil, etat: Magasin_.etat_(q, seuil), taux: seuil > 0 ? q / seuil : 1 };
      });
      const alertes = liste.filter(function (x) { return x.etat === 'RUPTURE' || x.etat === 'SOUS_SEUIL'; }).sort(function (a, b) { return a.taux - b.taux; });
      out.stock = { suivis: liste.length, ruptures: liste.filter(function (x) { return x.etat === 'RUPTURE'; }).length,
        sous_seuil: liste.filter(function (x) { return x.etat === 'SOUS_SEUIL'; }).length, alertes: alertes.slice(0, 8) };
    }

    // ── Commandes des sites, inventaires, cessions, litiges de réception
    const cmds = safe('Commandes').filter(function (c) { return visIds.indexOf(c.site_id) >= 0; }), cs = count(cmds, 'statut');
    const invs = safe('Inventaires').filter(function (i) { return visIds.indexOf(i.site_id) >= 0; });
    const il30 = addDaysStr_(auj, -30);
    const recs30 = safe('Receptions').filter(function (r) { return visIds.indexOf(r.site_id) >= 0 && String(r.date).slice(0, 10) >= il30; });
    out.operations = { cmd_attente: cs.EN_ATTENTE || 0, cmd_validees: cs.VALIDEE || 0, cmd_en_cours: cs.EN_COURS || 0,
      inv_a_valider: invs.filter(function (i) { return i.statut === 'SOUMIS'; }).length,
      rec_30j: recs30.length, rec_ecarts_30j: recs30.filter(function (r) { return r.statut === 'AVEC_ECART'; }).length,
      cessions_30j: safe('Cessions').filter(function (c) { return String(c.date).slice(0, 10) >= il30 && (visIds.indexOf(c.site_source_id) >= 0 || visIds.indexOf(c.site_dest_id) >= 0); }).length };

    // ── Tendance PRJ des 14 derniers jours (consommation valorisée / homme-jour, tous sites visibles)
    const debut = addDaysStr_(auj, -13), coeff = {}; safe('Types_Repas').forEach(function (r) { coeff[r.code] = Number(r.coeff_hj) || 1; });
    const conso = {}, hj = {};
    safe('Mouvements_Stock').forEach(function (m) {
      const d = String(m.date).slice(0, 10);
      if (m.type_mvt !== 'SORTIE_CONSO' || m.lieu_type !== 'SITE' || d < debut || d > auj || visIds.indexOf(m.site_id) < 0) return;
      conso[d] = (conso[d] || 0) + Math.abs(Number(m.montant));
    });
    safe('Effectifs_Journaliers').forEach(function (e) {
      const d = String(e.date).slice(0, 10);
      if (d < debut || d > auj || visIds.indexOf(e.site_id) < 0) return;
      hj[d] = (hj[d] || 0) + (Number(e.servis) || Number(e.prepares) || 0) * (coeff[e.repas_type] || 1);
    });
    const jours = [];
    for (let i = 0; i < 14; i++) {
      const d = addDaysStr_(debut, i);
      jours.push({ date: d, conso: round2_(conso[d] || 0), hj: round2_(hj[d] || 0), prj: hj[d] > 0 ? round2_((conso[d] || 0) / hj[d]) : null });
    }
    // Écart entre les sorties validées et les recettes, sur le mois (vue centrale, avec le droit de voir les prix)
    if (central) { try { const e = Previsions_.ecarts(s, { site_id: 'ALL' }); out.ecarts = e.resume; } catch (e) { out.ecarts = null; } }
    out.tendance = jours;
    return out;
  },

  // Mouvements de stock filtrés (période, site, famille), en respectant l'isolation par site
  mouvements_(s, p) {
    const start = isDate_(p.start) ? p.start : today_(), end = isDate_(p.end) ? p.end : today_();
    if (end < start) fail_('La date de fin doit être postérieure à la date de début.');
    const siteId = str_(p.site_id); if (siteId) Auth_.assertSite_(s, siteId);
    const catId = str_(p.categorie_id);
    const siteNames = {}; Db_.all('Sites').forEach(function (x) { siteNames[x.site_id] = x.nom; });
    const prods = {}; Db_.all('Catalogue_Produits').forEach(function (x) { prods[x.produit_id] = x; });
    const cats = {}; Db_.all('Categories').forEach(function (c) { cats[c.categorie_id] = c.libelle; });
    const visIds = Auth_.visibleSites_(s).map(function (x) { return x.site_id; });
    const rows = Db_.all('Mouvements_Stock').filter(function (m) {
      const d = String(m.date).slice(0, 10); if (d < start || d > end) return false;
      if (m.lieu_type === 'SITE' && visIds.indexOf(m.site_id) < 0) return false; // l'export respecte l'isolation par site
      if (m.lieu_type === 'CENTRAL' && s.sites) return false;                     // le Magasin Central n'est jamais visible d'un intendant
      if (siteId && m.site_id !== siteId) return false;
      const pr = prods[m.produit_id]; if (catId && (!pr || pr.categorie_id !== catId)) return false;
      return true;
    });
    return { start: start, end: end, siteNames: siteNames, prods: prods, cats: cats, visIds: visIds, siteId: siteId, catId: catId, rows: rows };
  },

  exportCsv(s, p) {
    const c = this.mouvements_(s, p);
    const lines = [['Date', 'Lieu', 'Site', 'Produit', 'Type', 'Quantité', 'Prix unitaire', 'Montant', 'Repas'].join(';')];
    c.rows.forEach(function (m) {
      const pr = c.prods[m.produit_id];
      lines.push([String(m.date).slice(0, 10), m.lieu_type, m.lieu_type === 'SITE' ? (c.siteNames[m.site_id] || m.site_id) : 'Magasin Central',
        pr ? pr.designation : m.produit_id, m.type_mvt, m.quantite, m.prix_unitaire, m.montant, m.repas_type || ''].map(csvEsc_).join(';'));
    });
    audit_(s, 'EXPORT', 'Mouvements_Stock', '', { start: c.start, end: c.end, lignes: c.rows.length });
    return { csv: lines.join('\n'), count: c.rows.length };
  },

  // Données de l'export Excel : mouvements de stock ET réceptions par site, sur la même période et les mêmes filtres
  exportData(s, p) {
    const c = this.mouvements_(s, p), showPrix = Auth_.can_(s, 'VOIR_PRIX_ACHAT', 'view');
    const TYPES = { ACHAT: 'Achat (Magasin Central)', ACHAT_LOCAL: 'Achat local', ANNULATION_ACHAT: 'Annulation d\'achat', SORTIE_DISPATCH: 'Expédition vers un site', RECEPTION: 'Réception sur site',
      SORTIE_CONSO: 'Consommation (sortie par repas)', CESSION_SORTIE: 'Cession sortante', CESSION_ENTREE: 'Cession entrante', AJUSTEMENT_INVENTAIRE: 'Ajustement d\'inventaire' };
    const mouvements = c.rows.map(function (m) {
      const pr = c.prods[m.produit_id] || {};
      return { date: String(m.date).slice(0, 10), lieu: m.lieu_type === 'SITE' ? (c.siteNames[m.site_id] || m.site_id) : 'Magasin Central', code: pr.code || '', produit: pr.designation || m.produit_id,
        famille: c.cats[pr.categorie_id] || '', unite: pr.unite || '', type: TYPES[m.type_mvt] || m.type_mvt, quantite: Number(m.quantite),
        pu: showPrix ? Number(m.prix_unitaire || 0) : '', montant: showPrix ? Number(m.montant || 0) : '', repas: m.repas_type || '' };
    }).sort(function (a, b) { return a.date < b.date ? -1 : a.date > b.date ? 1 : 0; });
    const bls = {}; Db_.all('Livraisons').forEach(function (b) { bls[b.bl_id] = b; });
    const users = Db_.all('Users'), lignesRec = Db_.all('Receptions_Lignes'), receptions = [];
    Db_.all('Receptions').filter(function (r) {
      const d = String(r.date).slice(0, 10);
      return d >= c.start && d <= c.end && c.visIds.indexOf(r.site_id) >= 0 && (!c.siteId || r.site_id === c.siteId);
    }).forEach(function (r) {
      lignesRec.filter(function (l) { return l.reception_id === r.reception_id; }).forEach(function (l) {
        const pr = c.prods[l.produit_id] || {}; if (c.catId && pr.categorie_id !== c.catId) return;
        receptions.push({ date: String(r.date).slice(0, 10), site: c.siteNames[r.site_id] || r.site_id, bl: (bls[r.bl_id] || {}).numero || '', receptionnaire: userName_(users, r.receptionnaire_id),
          statut: r.statut === 'CONFORME' ? 'Conforme' : 'Écart signalé', code: pr.code || '', produit: pr.designation || l.produit_id, unite: pr.unite || '',
          livre: Number(l.qte_livree), recu: Number(l.qte_recue), conforme: Number(l.qte_conforme), ecart: round2_(Number(l.qte_livree) - Number(l.qte_conforme)), motif: l.anomalie || '' });
      });
    });
    receptions.sort(function (a, b) { return a.date < b.date ? -1 : a.date > b.date ? 1 : 0; });
    audit_(s, 'EXPORT', 'Mouvements_Stock', '', { start: c.start, end: c.end, format: 'xlsx', mouvements: mouvements.length, receptions: receptions.length });
    return { start: c.start, end: c.end, site: c.siteId ? (c.siteNames[c.siteId] || c.siteId) : 'Tous les sites', showPrix: showPrix, mouvements: mouvements, receptions: receptions };
  }
};
