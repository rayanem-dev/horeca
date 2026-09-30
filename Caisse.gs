/**
 * Caisse.gs — Caisse du site : demandes d'alimentation de caisse et achats locaux payés par la caisse.
 *
 * Boucle de traçabilité (chaque site a sa propre caisse, indépendante des autres) :
 *   DEMANDEE (responsable de base / intendant) → VALIDEE (Cellule Opération) → ALIMENTEE (le DAF verse)
 *   → dépenses du site (chaque dépense est un ACHAT LOCAL : entrée en stock au prix payé, donc coût repris dans le PRJ à la consommation)
 *   → A_CLOTURER (le site justifie et rend le reliquat) → CLOTUREE (la Cellule Opération valide la clôture).
 * Rien n'est effacé : une dépense annulée reste visible (statut ANNULE) et son stock est repris.
 *
 * Droits : module CAISSE (modification = demander, dépenser, demander la clôture) ; valider et rejeter : Cellule Opération / Gérant ;
 * verser : DAF / Gérant (comme tout paiement) ; annuler une dépense : Cellule Opération, DAF, Gérant.
 */
const CAISSE_STATUTS_ = { DEMANDEE: 'Demandée', VALIDEE: 'Validée (à verser)', REJETEE: 'Rejetée', ALIMENTEE: 'Alimentée', A_CLOTURER: 'Clôture demandée', CLOTUREE: 'Clôturée' };
const CAISSE_LIBRE_ = 'Achats caisse (fournisseur local)';

const Caisse_ = {
  ensure_() { ensureAttSheets_(); },

  visibleSiteIds_(s) { return Auth_.visibleSites_(s).map(function (x) { return x.site_id; }); },

  // Sommes d'une demande : dépenses valides, reste en caisse
  calc_(d, deps) {
    const dep = deps.filter(function (x) { return x.caisse_id === d.caisse_id && x.statut !== 'ANNULE'; }).reduce(function (t, x) { return t + Number(x.total || 0); }, 0);
    const verse = Number(d.montant_verse || 0), rest = Number(d.reliquat_restitue || 0);
    return { depense: round2_(dep), reste: ['ALIMENTEE', 'A_CLOTURER'].indexOf(d.statut) >= 0 ? round2_(verse - dep) : 0, verse: round2_(verse), restitue: round2_(rest) };
  },

  view_(s, d, deps, sitesById, users) {
    const c = this.calc_(d, deps);
    return { caisse_id: d.caisse_id, numero: d.numero, site_id: d.site_id, site_nom: (sitesById[d.site_id] || {}).nom || d.site_id, date: String(d.date).slice(0, 10), statut: d.statut, statut_lib: CAISSE_STATUTS_[d.statut] || d.statut, recu_confirme: !!d.recu_confirme_par, peut_confirmer: !!d.recu_nom && !d.recu_confirme_par && Signataires_.liste(s, d.site_id).some(function (x) { return x.user_id === s.user_id && ESign_.norm_(x.nom) === ESign_.norm_(d.recu_nom); }),
      montant_demande: Number(d.montant_demande || 0), montant_valide: d.montant_valide === '' || d.montant_valide == null ? '' : Number(d.montant_valide), motif: d.motif,
      demandeur_nom: d.demandeur_nom, demandeur_poste: d.demandeur_poste, valide_par_nom: userName_(users, d.valide_par), date_validation: d.date_validation, motif_rejet: d.motif_rejet,
      montant_verse: c.verse, verse_par_nom: userName_(users, d.verse_par), date_versement: d.date_versement, mode_versement: d.mode_versement, num_piece: d.num_piece, recu_nom: d.recu_nom, recu_poste: d.recu_poste,
      depense: c.depense, reste: c.reste, reliquat_restitue: c.restitue, justification: d.justification, cloture_demandee_par_nom: userName_(users, d.cloture_demandee_par), date_demande_cloture: d.date_demande_cloture,
      cloture_par_nom: userName_(users, d.cloture_par), date_cloture: d.date_cloture };
  },

  get_(s, id) {
    const d = Db_.find('Caisse_Demandes', function (x) { return x.caisse_id === id; });
    if (!d) fail_('Demande de caisse introuvable.');
    Auth_.assertSite_(s, d.site_id);
    return d;
  },

  bootstrap(s) {
    this.ensure_();
    const ids = this.visibleSiteIds_(s), sites = Auth_.visibleSites_(s).filter(function (x) { return toBool_(x.actif); }), sitesById = {};
    Db_.all('Sites').forEach(function (x) { sitesById[x.site_id] = x; });
    const users = Db_.all('Users'), allDeps = Db_.all('Caisse_Depenses').filter(function (x) { return ids.indexOf(x.site_id) >= 0; }), self = this;
    const demandes = Db_.all('Caisse_Demandes').filter(function (d) { return ids.indexOf(d.site_id) >= 0; }).sort(function (a, b) { return String(b.numero) < String(a.numero) ? -1 : 1; })
      .map(function (d) { return self.view_(s, d, allDeps, sitesById, users); });
    const depenses = allDeps.sort(function (a, b) { return String(b.date) < String(a.date) ? -1 : 1; }).slice(0, 400).map(function (x) {
      return { dep_id: x.dep_id, caisse_id: x.caisse_id, site_id: x.site_id, site_nom: (sitesById[x.site_id] || {}).nom || '', date: String(x.date).slice(0, 10), fournisseur_nom: x.fournisseur_nom, num_piece: x.num_piece,
        total: Number(x.total || 0), lignes: x.resume, statut: x.statut, saisi_par_nom: userName_(users, x.saisi_par), achat_id: x.achat_id, numero_demande: (demandes.find(function (d) { return d.caisse_id === x.caisse_id; }) || {}).numero || '' };
    });
    const mois = today_().slice(0, 7), rng = monthRange_(mois);
    const soldes = sites.map(function (site) {
      const ds = demandes.filter(function (d) { return d.site_id === site.site_id; });
      const conso = movementsValByType_(site.site_id, rng.start, rng.end, ['ACHAT_LOCAL']);
      const dm = allDeps.filter(function (x) { return x.site_id === site.site_id && x.statut !== 'ANNULE' && String(x.date).slice(0, 7) === mois; }).reduce(function (t, x) { return t + Number(x.total || 0); }, 0);
      const h = hommeJour_(site.site_id, rng.start, rng.end);
      return { site_id: site.site_id, nom: site.nom, verse: round2_(ds.reduce(function (t, d) { return t + d.montant_verse; }, 0)), depense: round2_(ds.reduce(function (t, d) { return t + d.depense; }, 0)),
        solde: round2_(ds.reduce(function (t, d) { return t + d.reste; }, 0)), en_attente: ds.filter(function (d) { return d.statut === 'DEMANDEE' || d.statut === 'VALIDEE'; }).length,
        mois_depense: round2_(dm), mois_denrees: conso.denrees, mois_boissons: conso.boissons, mois_pde: conso.pde, homme_jour: h.hj,
        prj_caisse: h.hj > 0 ? round2_((conso.denrees + conso.boissons) / h.hj) : null };
    });
    const four = Db_.all('Fournisseurs').filter(function (f) { return toBool_(f.actif); }).map(function (f) { return { fournisseur_id: f.fournisseur_id, nom: f.nom }; });
    const showPrix = Auth_.can_(s, 'VOIR_PRIX_ACHAT', 'view');
    return { sceaux: ESign_.tous('caisse'), moi: s.user_id, statuts: CAISSE_STATUTS_, sites: sites.map(function (x) { return { site_id: x.site_id, nom: x.nom }; }), demandes: demandes, depenses: depenses, soldes: soldes, fournisseurs: four,
      produits: Db_.all('Catalogue_Produits').filter(function (p) { return toBool_(p.actif); }).map(function (p) { return { produit_id: p.produit_id, code: p.code, designation: p.designation, unite: p.unite, prix_reference: showPrix ? p.prix_reference : '' }; }),
      modes: PAY_MODES_, canEdit: Auth_.can_(s, 'CAISSE', 'edit'), canValidate: hasRole_(s, ['OPERATIONS', 'ADMIN']), canPay: hasRole_(s, ['DAF', 'ADMIN']), canCancel: hasRole_(s, ['OPERATIONS', 'DAF', 'ADMIN']),
      signataires: (sites[0] ? Signataires_.liste(s, sites[0].site_id) : []), mois: mois };
  },

  // Signataires proposés pour un site donné (le formulaire les demande quand on change de site)
  signataires(s, p) { Auth_.assertSite_(s, str_(p.site_id)); return Signataires_.liste(s, str_(p.site_id)); },

  demander(s, p) {
    this.ensure_();
    if (!Auth_.can_(s, 'CAISSE', 'edit')) fail_('Vous n\'avez pas le droit de demander une alimentation de caisse.');
    const siteId = str_(p.site_id); if (!Db_.find('Sites', function (x) { return x.site_id === siteId && toBool_(x.actif); })) fail_('Site invalide.');
    Auth_.assertSite_(s, siteId);
    const montant = round2_(pos_(p.montant, 'Le montant demandé')), motif = str_(p.motif); if (!motif) fail_('Indiquez le motif de la demande (achats locaux prévus).');
    const dem = ESign_.exiger(s, p, siteId, 'demandeur_nom', 'demandeur_poste', 'le demandeur');
    const numero = numeroAnnuel_('CAI', Db_.all('Caisse_Demandes'));
    const d = { caisse_id: newId_('CAI'), numero: numero, site_id: siteId, date: today_(), statut: 'DEMANDEE', montant_demande: montant, motif: motif, demandeur_id: s.user_id, demandeur_nom: dem.nom, demandeur_poste: dem.poste,
      montant_valide: '', valide_par: '', date_validation: '', motif_rejet: '', montant_verse: '', verse_par: '', date_versement: '', mode_versement: '', num_piece: '', recu_nom: '', recu_poste: '',
      reliquat_restitue: '', justification: '', cloture_demandee_par: '', date_demande_cloture: '', cloture_par: '', date_cloture: '', created_at: now_() };
    Db_.insert('Caisse_Demandes', d);
    ESign_.sceller(s, dem, 'caisse', d.caisse_id, 'demandeur');
    audit_(s, 'CREATE', 'Caisse_Demandes', d.caisse_id, { numero: numero, site: siteId, montant: montant });
    return d.caisse_id;
  },

  valider(s, p) {
    this.ensure_();
    assertRole_(s, ['OPERATIONS', 'ADMIN'], 'Seule la Cellule Opération (ou le Gérant) valide une demande d\'alimentation de caisse.');
    const d = this.get_(s, p.caisse_id); if (d.statut !== 'DEMANDEE') fail_('Cette demande n\'est plus en attente de validation.');
    const m = p.montant === undefined || p.montant === '' ? Number(d.montant_demande) : round2_(pos_(p.montant, 'Le montant validé'));
    if (m > Number(d.montant_demande) + 0.005) fail_('Le montant validé ne peut pas dépasser le montant demandé.');
    Db_.update('Caisse_Demandes', 'caisse_id', d.caisse_id, { statut: 'VALIDEE', montant_valide: m, valide_par: s.user_id, date_validation: now_() });
    ESign_.sceller(s, ESign_.moi(s), 'caisse', d.caisse_id, 'validation');
    audit_(s, 'APPROVE', 'Caisse_Demandes', d.caisse_id, { montant: m });
    return true;
  },

  rejeter(s, p) {
    this.ensure_();
    assertRole_(s, ['OPERATIONS', 'ADMIN', 'DAF'], 'Vous ne pouvez pas rejeter cette demande.');
    const d = this.get_(s, p.caisse_id); if (['DEMANDEE', 'VALIDEE'].indexOf(d.statut) < 0) fail_('Cette demande ne peut plus être rejetée.');
    const motif = str_(p.motif); if (!motif) fail_('Indiquez le motif du rejet.');
    Db_.update('Caisse_Demandes', 'caisse_id', d.caisse_id, { statut: 'REJETEE', motif_rejet: motif, valide_par: s.user_id, date_validation: now_() });
    audit_(s, 'REJECT', 'Caisse_Demandes', d.caisse_id, { motif: motif });
    return true;
  },

  // Le DAF verse : c'est le seul moment où l'argent quitte la société ; le versement est daté, le mode et la pièce sont enregistrés
  verser(s, p) {
    this.ensure_();
    assertRole_(s, ['DAF', 'ADMIN'], 'Seul le service DAF (ou le Gérant) verse l\'alimentation de la caisse.');
    const d = this.get_(s, p.caisse_id); if (d.statut !== 'VALIDEE') fail_('Cette demande n\'est pas validée par la Cellule Opération.');
    const date = str_(p.date) || today_(); if (!isDate_(date)) fail_('La date du versement est invalide.');
    if (PAY_MODES_.indexOf(str_(p.mode)) < 0) fail_('Choisissez le mode de versement.');
    const m = p.montant === undefined || p.montant === '' ? Number(d.montant_valide) : round2_(pos_(p.montant, 'Le montant versé'));
    if (m > Number(d.montant_valide) + 0.005) fail_('Le montant versé ne peut pas dépasser le montant validé (' + d.montant_valide + ').');
    const rec = Signataires_.exiger(p.recu_nom, p.recu_poste, 'de la personne qui reçoit les fonds');
    Db_.update('Caisse_Demandes', 'caisse_id', d.caisse_id, { statut: 'ALIMENTEE', montant_verse: m, verse_par: s.user_id, date_versement: date, mode_versement: str_(p.mode), num_piece: str_(p.num_piece), recu_nom: rec.nom, recu_poste: rec.poste });
    ESign_.sceller(s, ESign_.moi(s), 'caisse', d.caisse_id, 'versement');
    audit_(s, 'PAYMENT', 'Caisse_Demandes', d.caisse_id, { montant: m });
    return true;
  },

  // La personne qui a reçu les fonds le confirme elle-même, avec son compte : signature électronique du reçu
  confirmerReception(s, p) {
    this.ensure_();
    const d = this.get_(s, p.caisse_id); if (['ALIMENTEE', 'A_CLOTURER', 'CLOTUREE'].indexOf(d.statut) < 0) fail_('Aucun versement à confirmer.');
    if (d.recu_confirme_par) fail_('La réception des fonds est déjà confirmée.');
    const sig = ESign_.exiger(s, { recu_nom: d.recu_nom, esign_pw: p.esign_pw }, d.site_id, 'recu_nom', 'recu_poste', 'la personne qui a reçu les fonds');
    Db_.update('Caisse_Demandes', 'caisse_id', d.caisse_id, { recu_confirme_par: s.user_id, recu_confirme_le: now_() });
    ESign_.sceller(s, sig, 'caisse', d.caisse_id, 'recu');
    audit_(s, 'CONFIRM', 'Caisse_Demandes', d.caisse_id, {});
    return true;
  },

  // Dépense de caisse = achat local du site : entrée en stock au prix payé, réglé comptant par la caisse (traçabilité complète jusqu'au PRJ)
  depenser(s, p) {
    this.ensure_();
    if (!Auth_.can_(s, 'CAISSE', 'edit')) fail_('Vous n\'avez pas le droit de saisir une dépense de caisse.');
    const d = this.get_(s, p.caisse_id);
    if (d.statut !== 'ALIMENTEE') fail_(d.statut === 'A_CLOTURER' || d.statut === 'CLOTUREE' ? 'Cette caisse est en clôture : plus de dépense possible.' : 'Cette demande n\'a pas encore été alimentée par le DAF.');
    if (!isDate_(p.date)) fail_('La date de la dépense est invalide.');
    if (p.date > today_()) fail_('La date ne peut pas être dans le futur.');
    const nomF = str_(p.fournisseur) || CAISSE_LIBRE_, pieceN = str_(p.num_piece);
    if (!Array.isArray(p.lignes) || !p.lignes.length) fail_('Ajoutez au moins un produit acheté.');
    const prods = {}; Db_.all('Catalogue_Produits').forEach(function (x) { prods[x.produit_id] = x; });
    const lignes = p.lignes.map(function (l, i) {
      const pr = prods[l.produit_id]; if (!pr || !toBool_(pr.actif)) fail_('Ligne ' + (i + 1) + ' : produit inconnu ou inactif.');
      const q = pos_(l.quantite, 'Ligne ' + (i + 1) + ' : la quantité'), pu = Number(String(l.prix).replace(',', '.'));
      if (isNaN(pu) || pu < 0 || l.prix === '' || l.prix == null) fail_('Ligne ' + (i + 1) + ' : prix d\'achat invalide.');
      return { produit_id: pr.produit_id, quantite: q, prix_achat_reel: pu, montant: round2_(q * pu), designation: pr.designation };
    });
    const total = round2_(lignes.reduce(function (t, l) { return t + l.montant; }, 0)); if (!(total > 0)) fail_('Le total de la dépense doit être supérieur à 0.');
    const c = this.calc_(d, Db_.all('Caisse_Depenses'));
    if (total > c.reste + 0.005) fail_('Solde de caisse insuffisant : il reste ' + c.reste + ' sur la demande ' + d.numero + '. Demandez une nouvelle alimentation.');
    // Fournisseur : existant, sinon créé à la volée (achat de marché, épicerie du coin…)
    let four = Db_.find('Fournisseurs', function (f) { return String(f.nom).toLowerCase() === nomF.toLowerCase(); });
    if (!four) { four = { fournisseur_id: newId_('FOU'), nom: nomF, contact: '', telephone: '', adresse: '', delai_paiement_j: 0, actif: true }; Db_.insert('Fournisseurs', four); }
    else if (!toBool_(four.actif)) Db_.update('Fournisseurs', 'fournisseur_id', four.fournisseur_id, { actif: true });
    if (pieceN && Db_.all('Achats').some(function (a) { return a.fournisseur_id === four.fournisseur_id && String(a.num_document) === pieceN && a.statut_reglement !== 'ANNULE'; })) fail_('Ce numéro de pièce est déjà enregistré pour ce fournisseur.');
    ensureColumns_('Reglements', ['saisi_par']);
    const achatId = newId_('ACH');
    Db_.insert('Achats', { achat_id: achatId, date: p.date, fournisseur_id: four.fournisseur_id, num_document: pieceN, type_achat: 'LOCAL', site_id: d.site_id, total: total, statut_reglement: 'PAYE', created_by: s.user_id });
    Db_.insertMany('Achats_Lignes', lignes.map(function (l) { return { ligne_id: newId_('AL'), achat_id: achatId, produit_id: l.produit_id, quantite: l.quantite, prix_achat_reel: l.prix_achat_reel, montant: l.montant }; }));
    Db_.insertMany('Mouvements_Stock', lignes.map(function (l) {
      return { mvt_id: newId_('MVT'), date: p.date, lieu_type: 'SITE', site_id: d.site_id, produit_id: l.produit_id, type_mvt: 'ACHAT_LOCAL', quantite: l.quantite, prix_unitaire: l.prix_achat_reel, montant: l.montant, doc_type: 'ACHAT', doc_id: achatId };
    }));
    Db_.insert('Reglements', { reglement_id: newId_('REG'), achat_id: achatId, date: p.date, montant: total, mode_paiement: 'Espèces', num_piece: d.numero, statut: 'PAYE', saisi_par: s.user_id });
    const dep = { dep_id: newId_('DEP'), caisse_id: d.caisse_id, site_id: d.site_id, date: p.date, fournisseur_id: four.fournisseur_id, fournisseur_nom: four.nom, num_piece: pieceN, achat_id: achatId, total: total, statut: 'VALIDE',
      resume: lignes.map(function (l) { return l.designation + ' × ' + l.quantite; }).join(', '), saisi_par: s.user_id, created_at: now_() };
    Db_.insert('Caisse_Depenses', dep);
    audit_(s, 'CREATE', 'Caisse_Depenses', dep.dep_id, { caisse: d.numero, total: total, achat: achatId });
    return { dep_id: dep.dep_id, reste: round2_(c.reste - total) };
  },

  annulerDepense(s, p) {
    this.ensure_();
    assertRole_(s, ['OPERATIONS', 'DAF', 'ADMIN'], 'Seule la Cellule Opération, le DAF ou le Gérant annule une dépense de caisse.');
    const x = Db_.find('Caisse_Depenses', function (y) { return y.dep_id === p.dep_id; }); if (!x) fail_('Dépense introuvable.');
    Auth_.assertSite_(s, x.site_id);
    if (x.statut === 'ANNULE') fail_('Cette dépense est déjà annulée.');
    const d = Db_.find('Caisse_Demandes', function (y) { return y.caisse_id === x.caisse_id; });
    if (d && d.statut === 'CLOTUREE') fail_('La caisse est clôturée : la dépense ne peut plus être annulée.');
    const motif = str_(p.motif); if (!motif) fail_('Indiquez le motif de l\'annulation.');
    Achats_.cancel(s, { achat_id: x.achat_id, motif: motif });
    Db_.update('Caisse_Depenses', 'dep_id', x.dep_id, { statut: 'ANNULE' });
    audit_(s, 'CANCEL', 'Caisse_Depenses', x.dep_id, { motif: motif });
    return true;
  },

  // Le site justifie ses dépenses et annonce le reliquat qu'il rend (ou reporte sur une nouvelle demande)
  demanderCloture(s, p) {
    this.ensure_();
    if (!Auth_.can_(s, 'CAISSE', 'edit')) fail_('Vous n\'avez pas le droit de clôturer une caisse.');
    const d = this.get_(s, p.caisse_id); if (d.statut !== 'ALIMENTEE') fail_('Seule une caisse alimentée peut être clôturée.');
    Db_.update('Caisse_Demandes', 'caisse_id', d.caisse_id, { statut: 'A_CLOTURER', justification: str_(p.justification), cloture_demandee_par: s.user_id, date_demande_cloture: now_() });
    audit_(s, 'SUBMIT', 'Caisse_Demandes', d.caisse_id, { reste: this.calc_(d, Db_.all('Caisse_Depenses')).reste });
    return true;
  },

  validerCloture(s, p) {
    this.ensure_();
    assertRole_(s, ['OPERATIONS', 'ADMIN'], 'Seule la Cellule Opération (ou le Gérant) valide la clôture d\'une caisse.');
    const d = this.get_(s, p.caisse_id); if (d.statut !== 'A_CLOTURER') fail_('Cette caisse n\'est pas en attente de clôture.');
    const reste = this.calc_(d, Db_.all('Caisse_Depenses')).reste;
    Db_.update('Caisse_Demandes', 'caisse_id', d.caisse_id, { statut: 'CLOTUREE', reliquat_restitue: reste, cloture_par: s.user_id, date_cloture: now_() });
    audit_(s, 'CLOSE', 'Caisse_Demandes', d.caisse_id, { reliquat: reste });
    return true;
  },

  rouvrirCloture(s, p) {
    this.ensure_();
    assertRole_(s, ['OPERATIONS', 'ADMIN'], 'Seule la Cellule Opération (ou le Gérant) renvoie une clôture au site.');
    const d = this.get_(s, p.caisse_id); if (d.statut !== 'A_CLOTURER') fail_('Cette caisse n\'est pas en attente de clôture.');
    Db_.update('Caisse_Demandes', 'caisse_id', d.caisse_id, { statut: 'ALIMENTEE', justification: '', cloture_demandee_par: '', date_demande_cloture: '' });
    audit_(s, 'REOPEN', 'Caisse_Demandes', d.caisse_id);
    return true;
  }
};
