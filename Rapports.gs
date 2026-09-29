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
    .forEach(function (e) { hj += Number(e.servis || 0) * (coeff[e.repas_type] || 1); ecart += Number(e.servis || 0) - Number(e.prevus || 0); });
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
      homme_mois: h.hj, prj_mensuel: prj, prj_mois_precedent: prev ? prev.prj_mensuel : '', statut: 'BROUILLON' };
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
