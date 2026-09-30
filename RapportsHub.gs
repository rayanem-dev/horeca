/**
 * RapportsHub.gs — Onglet « Rapports » : tous les états de l'application au même endroit.
 * Le rapport se choisit dans une liste, se filtre (période, site, client) et se consulte à l'écran ;
 * l'écran propose ensuite le PDF (mise en page A4) et l'Excel (listing). Chaque rapport ne montre que ce que l'utilisateur a le droit de voir :
 *   - le module du rapport (droit « voir ») et, pour les montants, les droits VOIR_PRIX_ACHAT / VOIR_FINANCES ;
 *   - uniquement les sites de l'utilisateur (un compte de site ne voit jamais les autres sites).
 * Un rapport renvoie { titre, cols:[{h, t}], rows:[[…]], totaux:[[…]] } ; t = text | date | int | qty | money | gras.
 */
const HUB_GROUPES_ = ['Exploitation', 'Qualité et suivi', 'Attachements et facturation', 'Stock et achats', 'Caisse et achats locaux', 'Finance'];

// [id, libellé, groupe, module requis (voir), filtres proposés, aide]
const HUB_ = [
  ['att_jour', 'Attachements journaliers (listing)', 'Attachements et facturation', 'ATTACHEMENTS', ['periode', 'site', 'client'], 'Un attachement par jour, site et client : repas, statut, signataires (nom et poste).'],
  ['att_mois', 'Attachements mensuels', 'Attachements et facturation', 'ATTACHEMENTS', ['periode', 'site', 'client'], 'Mois validés ou en cours, avec les signataires du client et du prestataire.'],
  ['effectifs', 'Effectifs : prévus, préparés, servis', 'Exploitation', 'PORTAIL_EFFECTIFS', ['periode', 'site', 'client'], 'Par jour, site, client et repas.'],
  ['menus', 'Menus et bons de sortie', 'Exploitation', 'MENUS', ['periode', 'site'], 'Menus de la période, demandeur (nom et poste), sortie validée par, coût.'],
  ['rapport_quotidien', 'Rapports quotidiens des bases', 'Exploitation', 'RAPPORT_JOUR', ['periode', 'site'], 'Rapport transmis chaque jour par la base : effectifs, repas, incidents, ruptures, absents.'],
  ['incidents', 'Incidents et réclamations', 'Qualité et suivi', 'INCIDENTS', ['periode', 'site'], 'Déclarations, gravité, cause, statut et avancement des actions.'],
  ['actions', 'Actions correctives (suivi des échéances)', 'Qualité et suivi', 'INCIDENTS', ['periode', 'site'], 'Chaque action : responsable, échéance, retard, résultat.'],
  ['pertes', 'Pertes et gaspillage', 'Qualité et suivi', 'PERTES', ['periode', 'site'], 'Produits perdus par motif (périmé, surproduction, erreur…), quantités et valeur.'],
  ['prj', 'PRJ par site et par jour', 'Exploitation', 'DASHBOARD', ['periode', 'site'], 'Consommation valorisée par homme/jour, comparée à l\'objectif du site.'],
  ['ecarts', 'Écarts théorique / réel par produit', 'Exploitation', 'PREVISIONS', ['periode', 'site'], 'Quantités des recettes contre quantités réellement sorties.'],
  ['commandes', 'Commandes des sites', 'Stock et achats', 'PORTAIL_COMMANDES', ['periode', 'site'], 'Commandes envoyées, leur statut et le nombre de produits.'],
  ['receptions', 'Réceptions et anomalies', 'Stock et achats', 'PORTAIL_RECEPTIONS', ['periode', 'site'], 'Réceptions des sites, conformes ou avec écart.'],
  ['inventaires', 'Inventaires physiques', 'Stock et achats', 'PORTAIL_INVENTAIRES', ['periode', 'site'], 'Comptages, valeur des écarts et statut de validation.'],
  ['stock', 'État du stock (central + sites)', 'Stock et achats', 'MAGASIN', [], 'Stock réel du Magasin Central et de chaque site.'],
  ['mouvements', 'Mouvements de stock', 'Stock et achats', 'REPORTING', ['periode', 'site'], 'Tous les mouvements (achats, expéditions, sorties, cessions, ajustements).'],
  ['achats', 'Achats fournisseurs', 'Stock et achats', 'ACHATS', ['periode', 'site'], 'Achats du Magasin Central et achats locaux.'],
  ['bons_commande', 'Bons de commande fournisseurs', 'Stock et achats', 'BONS_COMMANDE', ['periode'], 'Bons, fournisseur, montant et étape de validation.'],
  ['caisse_demandes', 'Demandes d\'alimentation de caisse', 'Caisse et achats locaux', 'CAISSE', ['periode', 'site'], 'Chaîne complète : demande, validation, versement, dépenses, clôture.'],
  ['caisse_depenses', 'Dépenses de caisse (achats locaux)', 'Caisse et achats locaux', 'CAISSE', ['periode', 'site'], 'Chaque dépense avec sa demande, son fournisseur et sa pièce.'],
  ['paiements', 'Règlements et dettes fournisseurs', 'Finance', 'VOIR_FINANCES', ['periode'], 'Factures, payé, reste à payer et échéance.']
];

const Hub_ = {
  catalogue(s) {
    return HUB_.filter(function (r) { return Auth_.can_(s, r[3], 'view'); }).map(function (r) { return { id: r[0], libelle: r[1], groupe: r[2], filtres: r[4], aide: r[5] }; });
  },

  bootstrap(s) {
    const debut = today_().slice(0, 8) + '01';
    return { groupes: HUB_GROUPES_, rapports: this.catalogue(s), du: debut, au: today_(),
      sites: Auth_.visibleSites_(s).filter(function (x) { return toBool_(x.actif); }).map(function (x) { return { site_id: x.site_id, nom: x.nom }; }),
      clients: Db_.all('Clients').filter(function (c) { return toBool_(c.actif); }).map(function (c) { return { client_id: c.client_id, nom: c.nom }; }) };
  },

  run(s, p) {
    ensureAttSheets_();
    const def = HUB_.find(function (r) { return r[0] === p.rapport; });
    if (!def) fail_('Choisissez un rapport.');
    if (!Auth_.can_(s, def[3], 'view')) fail_('Vous n\'avez pas le droit de consulter ce rapport.');
    const du = isDate_(p.du) ? p.du : today_().slice(0, 8) + '01', au = isDate_(p.au) ? p.au : today_();
    if (au < du) fail_('La date de fin doit être postérieure à la date de début.');
    const vis = Auth_.visibleSites_(s).map(function (x) { return x.site_id; }), siteId = str_(p.site_id);
    if (siteId) Auth_.assertSite_(s, siteId);
    const sites = siteId ? [siteId] : vis, names = {}; Db_.all('Sites').forEach(function (x) { names[x.site_id] = x.nom; });
    const f = { du: du, au: au, sites: sites, names: names, client_id: str_(p.client_id), showPrix: Auth_.can_(s, 'VOIR_PRIX_ACHAT', 'view'), finance: Auth_.can_(s, 'VOIR_FINANCES', 'view'), central: !s.sites,
      users: Db_.all('Users'), clients: {}, refs: [] };
    Db_.all('Clients').forEach(function (c) { f.clients[c.client_id] = c.nom; });
    const out = this['r_' + def[0]](s, f);
    out.id = def[0]; out.titre = def[1]; out.groupe = def[2]; out.refs = f.refs.length === out.rows.length ? f.refs : [];
    out.filtres = { du: du, au: au, site: siteId ? names[siteId] : (s.sites ? 'Mes sites' : 'Tous les sites'), client: f.client_id ? f.clients[f.client_id] : '' };
    out.nb = out.rows.length;
    audit_(s, 'REPORT', 'Rapports', def[0], { du: du, au: au, site: siteId, lignes: out.rows.length });
    return out;
  },


  // ─────────── Ouvrir le document d'une ligne de rapport (fiche + PDF) ───────────
  // ref = « type:id ». Mêmes droits que le rapport d'origine : module en lecture, sites de l'utilisateur, montants selon les droits.
  DOCS_: { att_jour: 'ATTACHEMENTS', att_mois: 'ATTACHEMENTS', menu: 'MENUS', rapport_jour: 'RAPPORT_JOUR', incident: 'INCIDENTS', commande: 'PORTAIL_COMMANDES', reception: 'PORTAIL_RECEPTIONS',
    inventaire: 'PORTAIL_INVENTAIRES', achat: 'ACHATS', bon_commande: 'BONS_COMMANDE', caisse: 'CAISSE' },

  document(s, p) {
    ensureAttSheets_();
    const ref = str_(p && p.ref), i = ref.indexOf(':'), type = ref.slice(0, i), id = ref.slice(i + 1);
    const mod = this.DOCS_[type]; if (!mod) fail_('Document inconnu.');
    if (!Auth_.can_(s, mod, 'view')) fail_('Vous n\'avez pas le droit de consulter ce document.');
    const users = Db_.all('Users'), names = {}; Db_.all('Sites').forEach(function (x) { names[x.site_id] = x.nom; });
    const dev = ((Db_.all('Entreprise')[0] || {}).devise || 'DZD') === 'DZD' ? 'DA' : (Db_.all('Entreprise')[0] || {}).devise, money2_ = function (v) { return Number(v || 0).toFixed(2).replace(/\B(?=(\d{3})+(?!\d))/g, ' ') + ' ' + dev; };
    const prods = {}; Db_.all('Catalogue_Produits').forEach(function (x) { prods[x.produit_id] = x; });
    const prix = Auth_.can_(s, 'VOIR_PRIX_ACHAT', 'view') || Auth_.can_(s, 'VOIR_FINANCES', 'view'), fin = Auth_.can_(s, 'VOIR_FINANCES', 'view');
    const four = {}; Db_.all('Fournisseurs').forEach(function (x) { four[x.fournisseur_id] = x.nom; });
    const one = function (sheet, col) { const r = Db_.find(sheet, function (x) { return x[col] === id; }); if (!r) fail_('Document introuvable.'); return r; };
    const site = function (r) { if (r.site_id) Auth_.assertSite_(s, r.site_id); return names[r.site_id] || r.site_id || ''; };
    const pn = function (l) { const pr = prods[l.produit_id] || {}; return pr.designation || l.produit_id; }, pu = function (l) { return (prods[l.produit_id] || {}).unite || ''; };
    const d10 = function (v) { return v ? String(v).slice(0, 10) : ''; }, qty = 'qty', T = { text: '', money: 'money', qty: 'qty', int: 'int' };
    let o;
    if (type === 'reception') {
      const r = one('Receptions', 'reception_id'), bl = Db_.find('Livraisons', function (x) { return x.bl_id === r.bl_id; }) || {};
      o = { titre: 'Réception ' + (bl.numero || ''), meta: [['Site', site(r)], ['Date', d10(r.date)], ['Bon de livraison', bl.numero || ''], ['Réceptionné par', userName_(users, r.receptionnaire_id)], ['Statut', r.statut === 'CONFORME' ? 'Conforme' : 'Écart signalé']],
        cols: [{ h: 'Produit' }, { h: 'Unité' }, { h: 'Livré', t: qty }, { h: 'Reçu', t: qty }, { h: 'Conforme', t: qty }, { h: 'Anomalie' }],
        rows: Db_.all('Receptions_Lignes').filter(function (l) { return l.reception_id === id; }).map(function (l) { return [pn(l), pu(l), Number(l.qte_livree), Number(l.qte_recue), Number(l.qte_conforme), l.anomalie || '']; }), notes: r.commentaire || '', signatures: ['Réceptionnaire — nom et signature', 'Responsable de base'] };
    } else if (type === 'commande') {
      const c = one('Commandes', 'commande_id');
      o = { titre: 'Commande ' + c.numero, meta: [['Site', site(c)], ['Date', d10(c.date)], ['Statut', c.statut], ['Demandeur', userName_(users, c.demandeur_id)], ['Validée par', userName_(users, c.valide_par)], ['Livraison prévue', d10(c.date_livraison)]],
        cols: [{ h: 'Produit' }, { h: 'Unité' }, { h: 'Demandée', t: qty }, { h: 'Validée', t: qty }, { h: 'Stock du site', t: qty }, { h: 'Motif d\'ajustement' }],
        rows: Db_.all('Commandes_Lignes').filter(function (l) { return l.commande_id === id; }).map(function (l) { return [pn(l), pu(l), Number(l.qte_demandee), l.qte_validee === '' ? '' : Number(l.qte_validee), l.stock_site === '' ? '' : Number(l.stock_site), l.motif_ajustement || '']; }), notes: c.commentaire || '', signatures: ['Responsable de base', 'Cellule opération'] };
    } else if (type === 'bon_commande') {
      const b = one('Bons_Commande', 'bc_id'), ls = Db_.all('Bons_Commande_Lignes').filter(function (l) { return l.bc_id === id; }), m = prix;
      o = { titre: 'Bon de commande ' + b.numero, meta: [['Fournisseur', four[b.fournisseur_id] || ''], ['Date', d10(b.date)], ['Étape', BC_ETAPES_[b.statut] || b.statut], ['Validé (cellule opération)', userName_(users, b.valide_ops_par)], ['Approuvé (Gérant)', userName_(users, b.approuve_gerant_par)]],
        cols: [{ h: 'Produit' }, { h: 'Unité' }, { h: 'Quantité', t: qty }, { h: 'Reçue', t: qty }].concat(m ? [{ h: 'Prix unitaire', t: 'money' }, { h: 'Montant', t: 'money' }] : []),
        rows: ls.map(function (l) { return [pn(l), pu(l), Number(l.quantite), Number(l.qte_recue || 0)].concat(m ? [Number(l.prix_unitaire || 0), round2_(Number(l.quantite) * Number(l.prix_unitaire || 0))] : []); }), notes: b.commentaire || '', signatures: ['Acheteur', 'Cellule opération'] };
    } else if (type === 'menu') {
      const m = one('Menus', 'menu_id'), rep = Db_.find('Types_Repas', function (x) { return x.code === m.repas_type; }), pl = Db_.all('Menus_Plats').filter(function (x) { return x.menu_id === id; }).map(function (x) { const r = Db_.find('Recettes', function (y) { return y.recette_id === x.recette_id; }); return r ? r.nom : ''; }).filter(Boolean);
      o = { titre: 'Bon de sortie ' + (m.numero || ''), meta: [['Site', site(m)], ['Date', d10(m.date)], ['Repas', rep ? rep.libelle : m.repas_type], ['Personnes', m.personnes], ['Plats', pl.join(', ')], ['Demandeur', (m.signe_nom || userName_(users, m.signe_par)) + (m.signe_poste ? ' — ' + m.signe_poste : '')], ['Sortie validée par', (m.sorti_nom || userName_(users, m.sorti_par)) + (m.sorti_poste ? ' — ' + m.sorti_poste : '')]],
        cols: [{ h: 'Produit' }, { h: 'Unité' }, { h: 'Théorique', t: qty }, { h: 'Demandée', t: qty }, { h: 'Sortie', t: qty }].concat(prix ? [{ h: 'Valeur sortie', t: 'money' }] : []),
        rows: Db_.all('Menus_Lignes').filter(function (l) { return l.menu_id === id; }).map(function (l) { return [pn(l), pu(l), Number(l.qte_theorique || 0), Number(l.qte_demandee || 0), l.qte_sortie === '' ? '' : Number(l.qte_sortie)].concat(prix ? [l.qte_sortie === '' ? '' : round2_(Number(l.qte_sortie) * Number(l.pu || 0))] : []); }), signatures: [{ label: 'Demandeur', nom: m.signe_nom, poste: m.signe_poste }, { label: 'Magasinier — sortie', nom: m.sorti_nom, poste: m.sorti_poste }] };
    } else if (type === 'inventaire') {
      const v = one('Inventaires', 'inventaire_id'), cat = Db_.find('Categories', function (x) { return x.categorie_id === v.categorie_id; });
      o = { titre: 'Inventaire physique', meta: [['Site', site(v)], ['Date', d10(v.date)], ['Famille', cat ? cat.libelle : ''], ['Statut', v.statut], ['Validé par', userName_(users, v.valide_par)]],
        cols: [{ h: 'Produit' }, { h: 'Unité' }, { h: 'Théorique', t: qty }, { h: 'Compté', t: qty }, { h: 'Écart', t: qty }].concat(prix ? [{ h: 'Valeur de l\'écart', t: 'money' }] : []),
        rows: Db_.all('Inventaires_Lignes').filter(function (l) { return l.inventaire_id === id; }).map(function (l) { return [pn(l), pu(l), Number(l.qte_theorique || 0), l.qte_comptee === '' ? '' : Number(l.qte_comptee), Number(l.ecart || 0)].concat(prix ? [round2_(Number(l.ecart || 0) * Number(l.pu || 0))] : []); }), signatures: ['Responsable de base', 'Cellule opération'] };
    } else if (type === 'achat') {
      const a = one('Achats', 'achat_id'); if (!Achats_.visible_(s, a)) fail_('Document introuvable.'); if (a.site_id) site(a);
      o = { titre: 'Achat ' + (a.num_document || ''), meta: [['Fournisseur', four[a.fournisseur_id] || ''], ['Date', d10(a.date)], ['Destination', a.type_achat === 'CENTRAL' ? 'Magasin Central' : 'Achat local · ' + (names[a.site_id] || '')], ['Règlement', a.statut_reglement]],
        cols: [{ h: 'Produit' }, { h: 'Unité' }, { h: 'Quantité', t: qty }].concat(prix ? [{ h: 'Prix unitaire', t: 'money' }, { h: 'Montant', t: 'money' }] : []),
        rows: Db_.all('Achats_Lignes').filter(function (l) { return l.achat_id === id; }).map(function (l) { return [pn(l), pu(l), Number(l.quantite)].concat(prix ? [Number(l.prix_achat_reel || 0), Number(l.montant || 0)] : []); }), signatures: [] };
    } else if (type === 'incident') {
      const n = one('Incidents', 'inc_id');
      o = { titre: INC_TYPES_[n.type] + ' ' + n.numero, meta: [['Site', site(n)], ['Date', d10(n.date)], ['Catégorie', n.categorie], ['Gravité', INC_GRAVITES_[n.gravite] || n.gravite], ['Statut', INC_STATUTS_[n.statut] || n.statut], ['Déclaré par', n.declare_nom + (n.declare_poste ? ' — ' + n.declare_poste : '')], ['Client', n.client_nom], ['Description', n.description], ['Cause', n.cause]],
        cols: [{ h: 'Action corrective' }, { h: 'Responsable' }, { h: 'Échéance', t: 'date' }, { h: 'État' }, { h: 'Résultat' }],
        rows: Db_.all('Incidents_Actions').filter(function (l) { return l.inc_id === id; }).map(function (l) { return [l.action, l.responsable, d10(l.echeance), l.statut === 'FAITE' ? 'Faite' : 'À faire', l.resultat || '']; }), notes: n.controle_note ? 'Contrôle : ' + n.controle_note : '', signatures: ['Déclarant', 'Direction des opérations'] };
    } else if (type === 'caisse') {
      const c = one('Caisse_Demandes', 'caisse_id'), deps = Db_.all('Caisse_Depenses'), k = Caisse_.calc_(c, deps);
      o = { titre: 'Caisse — demande ' + c.numero, meta: [['Site', site(c)], ['Date', d10(c.date)], ['Statut', CAISSE_STATUTS_[c.statut] || c.statut], ['Motif', c.motif], ['Demandé', money2_(c.montant_demande)], ['Validé', c.montant_valide === '' ? '' : money2_(c.montant_valide)], ['Versé', money2_(k.verse)], ['Dépensé', money2_(k.depense)], ['Reste en caisse', money2_(k.reste)], ['Demandeur', c.demandeur_nom + (c.demandeur_poste ? ' — ' + c.demandeur_poste : '')], ['Versé par', userName_(users, c.verse_par)]],
        cols: [{ h: 'Date', t: 'date' }, { h: 'Fournisseur' }, { h: 'Pièce' }, { h: 'Achats' }, { h: 'Statut' }, { h: 'Montant', t: 'money' }],
        rows: deps.filter(function (x) { return x.caisse_id === id; }).map(function (x) { return [d10(x.date), x.fournisseur_nom, x.num_piece || '', x.resume, x.statut === 'ANNULE' ? 'Annulée' : 'Valide', Number(x.total || 0)]; }), signatures: ['Demandeur', 'Direction des opérations', 'Service financier'] };
    } else if (type === 'att_jour') {
      const a = one('Att_Client_Jours', 'attc_id'), cl = AttClient_.rowClient_(a), lab = {}; ATT_DESIGNATIONS_.forEach(function (x) { lab[x.code] = x.fr; });
      o = { titre: 'Attachement journalier', meta: [['Site', site(a)], ['Client', (Db_.find('Clients', function (x) { return x.client_id === cl; }) || {}).nom || ''], ['Date', d10(a.date)], ['Statut', a.statut === 'SIGNE' ? 'Signé' : 'Brouillon'], ['Signé pour le client', (a.signe_client_nom || '') + (a.signe_client_qualite ? ' — ' + a.signe_client_qualite : '')], ['Représentant du prestataire', (a.presta_nom || '') + (a.presta_poste ? ' — ' + a.presta_poste : '')]],
        cols: [{ h: 'Désignation' }, { h: 'Nombre', t: 'int' }].concat(fin ? [{ h: 'Prix unitaire', t: 'money' }, { h: 'Montant', t: 'money' }] : []) .concat([{ h: 'Observation' }]),
        rows: Db_.all('Att_Client_Lignes').filter(function (l) { return l.attc_id === id; }).map(function (l) { return [lab[l.repas_type] || l.repas_type, Number(l.nombre || 0)].concat(fin ? [l.prix_unitaire === '' ? '' : Number(l.prix_unitaire), l.montant === '' ? '' : Number(l.montant)] : [], [l.observation || '']); }),
        notes: [a.obs_client && 'Observation du client : ' + a.obs_client, a.obs_prestataire && 'Observation du prestataire : ' + a.obs_prestataire].filter(Boolean).join('\n'),
        signatures: [{ label: 'Pour le client', nom: a.signe_client_nom, poste: a.signe_client_qualite }, { label: 'Pour le prestataire', nom: a.presta_nom, poste: a.presta_poste }] };
    } else if (type === 'att_mois') {
      const a = one('Att_Client_Mois', 'attm_id'), cl = AttClient_.rowClient_(a);
      o = { titre: 'Attachement mensuel ' + a.mois, meta: [['Site', site(a)], ['Client', (Db_.find('Clients', function (x) { return x.client_id === cl; }) || {}).nom || ''], ['Mois', a.mois], ['Statut', a.statut === 'VALIDE' ? 'Validé' : 'Brouillon']],
        cols: [{ h: 'Indicateur' }, { h: 'Valeur' }], rows: [['Total repas', Number(a.total_repas || 0)]].concat(fin ? [['Montant total', money2_(a.montant_total)]] : [], [['Signataire du client', (a.client_signataire || '') + (a.client_qualite ? ' — ' + a.client_qualite : '')], ['Représentant du prestataire', (a.presta_nom || '') + (a.presta_poste ? ' — ' + a.presta_poste : '')], ['Validé par', a.statut === 'VALIDE' ? userName_(users, a.valide_par) : ''], ['Validé le', d10(a.date_validation)]]),
        notes: 'Le détail jour par jour et le formulaire signé sont dans Attachements clients → Mois.', signatures: [{ label: 'Pour le client', nom: a.client_signataire, poste: a.client_qualite }, { label: 'Pour le prestataire', nom: a.presta_nom, poste: a.presta_poste }] };
    } else { // rapport_jour
      const r = one('Rapports_Jour', 'rj_id'), a = r.snapshot_json ? JSON.parse(r.snapshot_json) : {};
      const L = [['Effectif prévu', a.effectif_prevu], ['Effectif réel', a.effectif_reel], ['Petit-déjeuner', a.petit_dejeuner], ['Déjeuner', a.dejeuner], ['Dîner', a.diner], ['Repas total', a.repas_total], ['Incidents déclarés', a.incidents], ['Réclamations', a.reclamations], ['Ruptures', a.nb_ruptures], ['Personnel absent', r.personnel_absent]];
      o = { titre: 'Rapport quotidien de la base', meta: [['Site', site(r)], ['Journée du', d10(r.date)], ['Statut', r.statut === 'TRANSMIS' ? 'Transmis' : 'Brouillon'], ['Rédigé par', (r.redige_nom || '') + (r.redige_poste ? ' — ' + r.redige_poste : '')]],
        cols: [{ h: 'Indicateur' }, { h: 'Résultat' }], rows: L.map(function (x) { return [x[0], x[1] === undefined || x[1] === '' ? '—' : x[1]]; }),
        notes: [r.absents_detail && 'Absents : ' + r.absents_detail, r.commentaire && 'Commentaire : ' + r.commentaire, r.actions && 'Actions correctives : ' + r.actions].filter(Boolean).join('\n'), signatures: [{ label: 'Responsable de base', nom: r.redige_nom, poste: r.redige_poste }, 'Direction des opérations — visa'] };
    }
    const SC = { att_jour: 'att_jour', att_mois: 'att_mois', menu: 'menu', rapport_jour: 'rapport_jour', incident: 'incident', caisse: 'caisse' };
    o.sceaux = SC[type] ? ESign_.pour(SC[type], id) : [];
    o.type = type; o.id = id; o.fichier = type.toUpperCase() + '-' + id.slice(-8); o.date = today_();
    audit_(s, 'REPORT_DOC', type, id, {});
    return o;
  },

  in_(f, d) { d = String(d).slice(0, 10); return d >= f.du && d <= f.au; },
  cli_(f, x) { return ((AttClient_.rowClient_(x)) || ''); },
  clientOk_(f, x) { return !f.client_id || AttClient_.rowClient_(x) === f.client_id; },
  sum_(rows, i) { return round2_(rows.reduce(function (t, r) { return t + (Number(r[i]) || 0); }, 0)); },

  r_att_jour(s, f) {
    const self = this, boisson = {}; ATT_DESIGNATIONS_.forEach(function (d) { boisson[d.code] = !!d.boisson; });
    const lg = {}; Db_.all('Att_Client_Lignes').forEach(function (l) { (lg[l.attc_id] = lg[l.attc_id] || []).push(l); });
    const money = f.finance, rows = [];
    Db_.all('Att_Client_Jours').filter(function (a) { return self.in_(f, a.date) && f.sites.indexOf(a.site_id) >= 0 && self.clientOk_(f, a); })
      .sort(function (a, b) { return String(a.date) < String(b.date) ? -1 : 1; }).forEach(function (a) {
        f.refs.push('att_jour:' + a.attc_id);
        const ls = lg[a.attc_id] || [], tot = ls.reduce(function (t, l) { return boisson[l.repas_type] ? t : t + Number(l.nombre || 0); }, 0), mt = ls.reduce(function (t, l) { return t + Number(l.montant || 0); }, 0);
        rows.push([String(a.date).slice(0, 10), f.names[a.site_id] || a.site_id, f.clients[AttClient_.rowClient_(a)] || '', a.statut === 'SIGNE' ? 'Signé' : 'Brouillon', tot].concat(money ? [a.statut === 'SIGNE' ? round2_(mt) : ''] : [],
          [a.signe_client_nom || '', a.signe_client_qualite || '', a.presta_nom || '', a.presta_poste || '']));
      });
    const cols = [{ h: 'Date', t: 'date' }, { h: 'Site', t: 'gras' }, { h: 'Client' }, { h: 'Statut' }, { h: 'Repas (hors eau)', t: 'int' }].concat(money ? [{ h: 'Montant', t: 'money' }] : [],
      [{ h: 'Signé pour le client par' }, { h: 'Poste (client)' }, { h: 'Signé pour le prestataire par' }, { h: 'Poste (prestataire)' }]);
    const tot = new Array(cols.length).fill(''); tot[1] = 'TOTAL'; tot[4] = this.sum_(rows, 4); if (money) tot[5] = this.sum_(rows, 5);
    return { cols: cols, rows: rows, totaux: rows.length ? [tot] : [] };
  },

  r_att_mois(s, f) {
    const self = this, m1 = f.du.slice(0, 7), m2 = f.au.slice(0, 7), money = f.finance, rows = [];
    Db_.all('Att_Client_Mois').filter(function (m) { return m.mois >= m1 && m.mois <= m2 && f.sites.indexOf(m.site_id) >= 0 && self.clientOk_(f, m); })
      .sort(function (a, b) { return a.mois < b.mois ? -1 : 1; }).forEach(function (m) {
        f.refs.push('att_mois:' + m.attm_id);
        rows.push([m.mois, f.names[m.site_id] || m.site_id, f.clients[AttClient_.rowClient_(m)] || '', m.statut === 'VALIDE' ? 'Validé' : 'Brouillon', Number(m.total_repas || 0)].concat(money ? [Number(m.montant_total || 0)] : [],
          [m.client_signataire || '', m.client_qualite || '', m.presta_nom || '', m.presta_poste || '', m.statut === 'VALIDE' ? userName_(f.users, m.valide_par) : '', m.statut === 'VALIDE' ? String(m.date_validation).slice(0, 10) : '']));
      });
    const cols = [{ h: 'Mois' }, { h: 'Site', t: 'gras' }, { h: 'Client' }, { h: 'Statut' }, { h: 'Repas', t: 'int' }].concat(money ? [{ h: 'Montant', t: 'money' }] : [],
      [{ h: 'Signataire du client' }, { h: 'Poste (client)' }, { h: 'Représentant du prestataire' }, { h: 'Poste (prestataire)' }, { h: 'Validé par' }, { h: 'Validé le', t: 'date' }]);
    const tot = new Array(cols.length).fill(''); tot[1] = 'TOTAL'; tot[4] = this.sum_(rows, 4); if (money) tot[5] = this.sum_(rows, 5);
    return { cols: cols, rows: rows, totaux: rows.length ? [tot] : [] };
  },

  r_effectifs(s, f) {
    const self = this, rep = {}; Db_.all('Types_Repas').forEach(function (r) { rep[r.code] = r.libelle; });
    const rows = Db_.all('Effectifs_Journaliers').filter(function (e) { return self.in_(f, e.date) && f.sites.indexOf(e.site_id) >= 0 && self.clientOk_(f, e); })
      .sort(function (a, b) { return String(a.date) < String(b.date) ? -1 : 1; })
      .map(function (e) { return [String(e.date).slice(0, 10), f.names[e.site_id] || e.site_id, f.clients[AttClient_.rowClient_(e)] || '', rep[e.repas_type] || e.repas_type, Number(e.prevus || 0), Number(e.prepares || 0), Number(e.servis || 0), Number(e.factures || 0)]; });
    const cols = [{ h: 'Date', t: 'date' }, { h: 'Site', t: 'gras' }, { h: 'Client' }, { h: 'Repas' }, { h: 'Prévus', t: 'int' }, { h: 'Préparés', t: 'int' }, { h: 'Servis', t: 'int' }, { h: 'Facturés', t: 'int' }];
    return { cols: cols, rows: rows, totaux: rows.length ? [['', 'TOTAL', '', '', this.sum_(rows, 4), this.sum_(rows, 5), this.sum_(rows, 6), this.sum_(rows, 7)]] : [] };
  },

  r_menus(s, f) {
    const self = this, rep = {}; Db_.all('Types_Repas').forEach(function (r) { rep[r.code] = r.libelle; });
    const lg = {}; Db_.all('Menus_Lignes').forEach(function (l) { (lg[l.menu_id] = lg[l.menu_id] || []).push(l); });
    const money = f.showPrix || Auth_.can_(s, 'MENUS', 'edit'), ST = { BROUILLON: 'Brouillon', SIGNE: 'Signé', SORTI: 'Sortie faite' };
    const rows = Db_.all('Menus').filter(function (m) { return self.in_(f, m.date) && f.sites.indexOf(m.site_id) >= 0; }).sort(function (a, b) { return String(a.date) < String(b.date) ? -1 : 1; }).map(function (m) {
      f.refs.push('menu:' + m.menu_id);
      const cout = (lg[m.menu_id] || []).reduce(function (t, l) { return t + Number(l.qte_sortie === '' ? 0 : l.qte_sortie) * Number(l.pu || 0); }, 0);
      return [String(m.date).slice(0, 10), f.names[m.site_id] || m.site_id, rep[m.repas_type] || m.repas_type, m.numero || '', Number(m.personnes || 0), ST[m.statut] || m.statut,
        m.signe_nom || userName_(f.users, m.signe_par), m.signe_poste || '', m.sorti_nom || userName_(f.users, m.sorti_par), m.sorti_poste || ''].concat(money ? [m.statut === 'SORTI' ? round2_(cout) : ''] : []);
    });
    const cols = [{ h: 'Date', t: 'date' }, { h: 'Site', t: 'gras' }, { h: 'Repas' }, { h: 'Bon n°' }, { h: 'Personnes', t: 'int' }, { h: 'Statut' }, { h: 'Demandeur' }, { h: 'Poste du demandeur' }, { h: 'Sortie validée par' }, { h: 'Poste' }].concat(money ? [{ h: 'Coût de la sortie', t: 'money' }] : []);
    const tot = new Array(cols.length).fill(''); tot[1] = 'TOTAL'; tot[4] = this.sum_(rows, 4); if (money) tot[10] = this.sum_(rows, 10);
    return { cols: cols, rows: rows, totaux: rows.length ? [tot] : [] };
  },

  // PRJ = consommation valorisée (denrées + boissons) ÷ homme/jour, jour par jour, avec l'objectif du site
  r_rapport_quotidien(s, f) {
    const self = this, rows = Db_.all('Rapports_Jour').filter(function (r) { return self.in_(f, r.date) && f.sites.indexOf(r.site_id) >= 0; }).sort(function (a, b) { return String(a.date) < String(b.date) ? -1 : 1; }).map(function (r) {
      f.refs.push('rapport_jour:' + r.rj_id);
      const a = r.snapshot_json ? JSON.parse(r.snapshot_json) : null;
      return [String(r.date).slice(0, 10), f.names[r.site_id] || r.site_id, r.statut === 'TRANSMIS' ? 'Transmis' : 'Brouillon', a ? a.effectif_prevu : '', a ? a.effectif_reel : '', a ? a.petit_dejeuner : '', a ? a.dejeuner : '', a ? a.diner : '', a ? a.repas_total : '',
        a ? a.incidents : '', a ? a.reclamations : '', a ? a.nb_ruptures : '', r.personnel_absent === '' ? '' : Number(r.personnel_absent), r.redige_nom ? r.redige_nom + (r.redige_poste ? ' (' + r.redige_poste + ')' : '') : '', r.commentaire || ''];
    });
    return { cols: [{ h: 'Date', t: 'date' }, { h: 'Site', t: 'gras' }, { h: 'Statut' }, { h: 'Effectif prévu', t: 'int' }, { h: 'Effectif réel', t: 'int' }, { h: 'Petit-déj.', t: 'int' }, { h: 'Déjeuner', t: 'int' }, { h: 'Dîner', t: 'int' }, { h: 'Repas total', t: 'int' },
      { h: 'Incidents', t: 'int' }, { h: 'Réclamations', t: 'int' }, { h: 'Ruptures', t: 'int' }, { h: 'Personnel absent', t: 'int' }, { h: 'Transmis par' }, { h: 'Commentaire' }], rows: rows,
      totaux: rows.length ? [['', 'TOTAL', '', this.sum_(rows, 3), this.sum_(rows, 4), this.sum_(rows, 5), this.sum_(rows, 6), this.sum_(rows, 7), this.sum_(rows, 8), this.sum_(rows, 9), this.sum_(rows, 10), this.sum_(rows, 11), this.sum_(rows, 12), '', '']] : [] };
  },

  r_incidents(s, f) {
    const self = this, acts = {}; Db_.all('Incidents_Actions').forEach(function (a) { const o = acts[a.inc_id] || (acts[a.inc_id] = { n: 0, faites: 0 }); o.n++; if (a.statut === 'FAITE') o.faites++; });
    const rows = Db_.all('Incidents').filter(function (i) { return self.in_(f, i.date) && f.sites.indexOf(i.site_id) >= 0; }).sort(function (a, b) { return String(a.numero) < String(b.numero) ? -1 : 1; }).map(function (i) {
      f.refs.push('incident:' + i.inc_id);
      const a = acts[i.inc_id] || { n: 0, faites: 0 };
      return [String(i.date).slice(0, 10), f.names[i.site_id] || i.site_id, i.numero, INC_TYPES_[i.type] || i.type, i.categorie, INC_GRAVITES_[i.gravite] || i.gravite, INC_STATUTS_[i.statut] || i.statut, i.description, i.cause || '', a.faites + '/' + a.n, i.declare_nom + (i.declare_poste ? ' (' + i.declare_poste + ')' : ''), i.date_cloture ? String(i.date_cloture).slice(0, 10) : ''];
    });
    return { cols: [{ h: 'Date', t: 'date' }, { h: 'Site', t: 'gras' }, { h: 'N°' }, { h: 'Type' }, { h: 'Catégorie' }, { h: 'Gravité' }, { h: 'Statut' }, { h: 'Description' }, { h: 'Cause' }, { h: 'Actions faites' }, { h: 'Déclaré par' }, { h: 'Clos le', t: 'date' }], rows: rows, totaux: [] };
  },

  r_actions(s, f) {
    const self = this, inc = {}; Db_.all('Incidents').forEach(function (i) { inc[i.inc_id] = i; });
    const rows = Db_.all('Incidents_Actions').filter(function (a) { const i = inc[a.inc_id]; return i && f.sites.indexOf(i.site_id) >= 0 && (self.in_(f, i.date) || self.in_(f, a.echeance || i.date)); })
      .sort(function (a, b) { return String(a.echeance) < String(b.echeance) ? -1 : 1; }).map(function (a) {
        f.refs.push('incident:' + a.inc_id);
        const i = inc[a.inc_id], retard = a.statut !== 'FAITE' && a.echeance && String(a.echeance).slice(0, 10) < today_();
        return [String(a.echeance || '').slice(0, 10), f.names[i.site_id] || i.site_id, i.numero, a.action, a.responsable, a.statut === 'FAITE' ? 'Faite' : (retard ? 'En retard' : 'À faire'), a.date_faite ? String(a.date_faite).slice(0, 10) : '', a.resultat || '', INC_STATUTS_[i.statut] || i.statut];
      });
    return { cols: [{ h: 'Échéance', t: 'date' }, { h: 'Site', t: 'gras' }, { h: 'Incident' }, { h: 'Action corrective' }, { h: 'Responsable' }, { h: 'État' }, { h: 'Faite le', t: 'date' }, { h: 'Résultat' }, { h: 'Statut de l\'incident' }], rows: rows, totaux: [] };
  },

  r_pertes(s, f) {
    const self = this, prods = {}; Db_.all('Catalogue_Produits').forEach(function (x) { prods[x.produit_id] = x; });
    const money = f.showPrix || f.finance || Auth_.can_(s, 'PERTES', 'edit');
    const recs = {}; Db_.all('Recettes').forEach(function (x) { recs[x.recette_id] = x.nom; });
    const rows = Db_.all('Pertes').filter(function (x) { return self.in_(f, x.date) && f.sites.indexOf(x.site_id) >= 0; }).sort(function (a, b) { return String(a.date) < String(b.date) ? -1 : 1; }).map(function (x) {
      const pr = prods[x.produit_id] || {};
      return [String(x.date).slice(0, 10), f.names[x.site_id] || x.site_id, x.recette_id ? 'Plat : ' + (recs[x.recette_id] || x.recette_id) : (pr.designation || x.produit_id), x.recette_id ? 'portion(s)' : (pr.unite || ''), Number(x.quantite), PERTE_MOTIFS_[x.motif] || x.motif, x.commentaire || ''].concat(money ? [Number(x.montant || 0)] : []).concat([userName_(f.users, x.saisi_par)]);
    });
    const cols = [{ h: 'Date', t: 'date' }, { h: 'Site', t: 'gras' }, { h: 'Produit' }, { h: 'Unité' }, { h: 'Quantité', t: 'qty' }, { h: 'Motif' }, { h: 'Commentaire' }].concat(money ? [{ h: 'Valeur', t: 'money' }] : [], [{ h: 'Saisi par' }]);
    return { cols: cols, rows: rows, totaux: money && rows.length ? [['', 'TOTAL', '', '', '', '', '', this.sum_(rows, 7), '']] : [] };
  },

  r_prj(s, f) {
    const days = []; for (let d = f.du, n = 0; d <= f.au && n < 93; d = addDaysStr_(d, 1), n++) days.push(d);
    const rows = [];
    f.sites.forEach(function (sid) {
      const site = Db_.find('Sites', function (x) { return x.site_id === sid; }); if (!site) return;
      const obj = objectifSite_(site);
      days.forEach(function (d) {
        const h = hommeJour_(sid, d, d); if (!h.hj) return;
        const c = movementsValByType_(sid, d, d, ['SORTIE_CONSO']), conso = round2_(c.denrees + c.boissons), prj = round2_(conso / h.hj);
        rows.push([d, site.nom, h.hj, conso, prj, obj || '', obj ? (prj > obj ? 'Dépassé' : 'Dans l\'objectif') : '—']);
      });
    });
    const cols = [{ h: 'Date', t: 'date' }, { h: 'Site', t: 'gras' }, { h: 'Homme/jour', t: 'qty' }, { h: 'Consommation', t: 'money' }, { h: 'PRJ', t: 'money' }, { h: 'Objectif', t: 'money' }, { h: 'Situation' }];
    if (!f.showPrix && !f.finance) return { cols: [{ h: 'Information' }], rows: [['Ce rapport valorise des coûts : il demande le droit « Voir les prix d\'achat ».']], totaux: [] };
    const hj = this.sum_(rows, 2), cs = this.sum_(rows, 3);
    return { cols: cols, rows: rows, totaux: rows.length ? [['', 'TOTAL / PRJ moyen', hj, cs, hj > 0 ? round2_(cs / hj) : '', '', '']] : [] };
  },

  r_ecarts(s, f) {
    if (!(f.showPrix || f.finance)) return { cols: [{ h: 'Information' }], rows: [['Ce rapport valorise des écarts : il demande le droit « Voir les prix d\'achat ».']], totaux: [] };
    const e = Previsions_.ecarts(s, { site_id: f.sites.length === 1 ? f.sites[0] : 'ALL', du: f.du, au: f.au, start: f.du, end: f.au });
    const rows = (e.produits || []).map(function (x) { return [x.designation, x.unite, Number(x.theo), Number(x.reel), Number(x.ecart), Number(x.ecart_pct), Number(x.valeur_ecart || 0)]; });
    return { cols: [{ h: 'Produit', t: 'gras' }, { h: 'Unité' }, { h: 'Théorique', t: 'qty' }, { h: 'Réel', t: 'qty' }, { h: 'Écart', t: 'qty' }, { h: 'Écart %', t: 'qty' }, { h: 'Valeur de l\'écart', t: 'money' }], rows: rows,
      totaux: rows.length ? [['TOTAL', '', '', '', '', '', this.sum_(rows, 6)]] : [] };
  },

  r_commandes(s, f) {
    const self = this, n = {}; Db_.all('Commandes_Lignes').forEach(function (l) { n[l.commande_id] = (n[l.commande_id] || 0) + 1; });
    const ST = { EN_ATTENTE: 'En attente', VALIDEE: 'Validée', EN_COURS: 'En cours (achat en attente)', REJETEE: 'Rejetée', EXPEDIEE: 'Expédiée', CLOTUREE: 'Clôturée' };
    const rows = Db_.all('Commandes').filter(function (c) { return self.in_(f, c.date) && f.sites.indexOf(c.site_id) >= 0; }).sort(function (a, b) { return String(a.date) < String(b.date) ? -1 : 1; })
      .map(function (c) { f.refs.push('commande:' + c.commande_id); return [String(c.date).slice(0, 10), f.names[c.site_id] || c.site_id, c.numero, ST[c.statut] || c.statut, n[c.commande_id] || 0, userName_(f.users, c.demandeur_id), userName_(f.users, c.valide_par)]; });
    return { cols: [{ h: 'Date', t: 'date' }, { h: 'Site', t: 'gras' }, { h: 'Commande n°' }, { h: 'Statut' }, { h: 'Produits', t: 'int' }, { h: 'Demandeur' }, { h: 'Validée par' }], rows: rows, totaux: [] };
  },

  r_receptions(s, f) {
    const self = this, bls = {}; Db_.all('Livraisons').forEach(function (b) { bls[b.bl_id] = b; });
    const nb = {}, ecart = {}; Db_.all('Receptions_Lignes').forEach(function (l) { nb[l.reception_id] = (nb[l.reception_id] || 0) + 1; if (Number(l.qte_livree) !== Number(l.qte_conforme)) ecart[l.reception_id] = (ecart[l.reception_id] || 0) + 1; });
    const rows = Db_.all('Receptions').filter(function (r) { return self.in_(f, r.date) && f.sites.indexOf(r.site_id) >= 0; }).sort(function (a, b) { return String(a.date) < String(b.date) ? -1 : 1; })
      .map(function (r) { f.refs.push('reception:' + r.reception_id); return [String(r.date).slice(0, 10), f.names[r.site_id] || r.site_id, (bls[r.bl_id] || {}).numero || '', userName_(f.users, r.receptionnaire_id), r.statut === 'CONFORME' ? 'Conforme' : 'Écart signalé', nb[r.reception_id] || 0, ecart[r.reception_id] || 0, r.commentaire || '']; });
    return { cols: [{ h: 'Date', t: 'date' }, { h: 'Site', t: 'gras' }, { h: 'Bon de livraison' }, { h: 'Réceptionné par' }, { h: 'Statut' }, { h: 'Produits', t: 'int' }, { h: 'Avec écart', t: 'int' }, { h: 'Commentaire' }], rows: rows,
      totaux: rows.length ? [['', 'TOTAL', '', '', '', this.sum_(rows, 5), this.sum_(rows, 6), '']] : [] };
  },

  r_inventaires(s, f) {
    const self = this, cats = {}; Db_.all('Categories').forEach(function (c) { cats[c.categorie_id] = c.libelle; });
    const ST = { SOUMIS: 'Soumis', VALIDE: 'Validé', REJETE: 'Rejeté' }, money = f.showPrix || f.finance;
    const rows = Db_.all('Inventaires').filter(function (i) { return self.in_(f, i.date) && f.sites.indexOf(i.site_id) >= 0; }).sort(function (a, b) { return String(a.date) < String(b.date) ? -1 : 1; })
      .map(function (i) { f.refs.push('inventaire:' + i.inventaire_id); return [String(i.date).slice(0, 10), f.names[i.site_id] || i.site_id, cats[i.categorie_id] || i.categorie_id, ST[i.statut] || i.statut, userName_(f.users, i.valide_par)].concat(money ? [Number(i.total || 0)] : []); });
    return { cols: [{ h: 'Date', t: 'date' }, { h: 'Site', t: 'gras' }, { h: 'Famille' }, { h: 'Statut' }, { h: 'Validé par' }].concat(money ? [{ h: 'Valeur des écarts', t: 'money' }] : []), rows: rows,
      totaux: money && rows.length ? [['', 'TOTAL', '', '', '', this.sum_(rows, 5)]] : [] };
  },

  r_stock(s, f) {
    const g = f.central ? Magasin_.global(s) : null;
    if (g) {
      const rows = g.produits.map(function (p) { return [p.code, p.designation, p.categorie, p.unite].concat(p.quantites, [p.total], g.showPrix ? [p.valeur] : []); });
      const cols = [{ h: 'Code' }, { h: 'Produit', t: 'gras' }, { h: 'Famille' }, { h: 'Unité' }].concat(g.lieux.map(function (l) { return { h: l.nom, t: 'qty' }; }), [{ h: 'Total', t: 'qty' }], g.showPrix ? [{ h: 'Valeur', t: 'money' }] : []);
      const tot = new Array(cols.length).fill(''); tot[1] = 'VALEUR GLOBALE'; if (g.showPrix) tot[cols.length - 1] = g.valeur_globale;
      return { cols: cols, rows: rows, totaux: g.showPrix && rows.length ? [tot] : [] };
    }
    // Compte de site : le stock de son (ou ses) site(s)
    const prods = Db_.all('Catalogue_Produits'), cats = {}; Db_.all('Categories').forEach(function (c) { cats[c.categorie_id] = c.libelle; });
    const pos = Stock_.positions(), rows = [];
    f.sites.forEach(function (sid) { Magasin_.lignes_(pos['SITE|' + sid] || {}, prods, cats, f.showPrix).forEach(function (l) { rows.push([f.names[sid] || sid, l.code, l.designation, l.categorie, l.unite, l.quantite].concat(f.showPrix ? [l.valeur] : [])); }); });
    return { cols: [{ h: 'Site', t: 'gras' }, { h: 'Code' }, { h: 'Produit' }, { h: 'Famille' }, { h: 'Unité' }, { h: 'Quantité', t: 'qty' }].concat(f.showPrix ? [{ h: 'Valeur', t: 'money' }] : []), rows: rows, totaux: [] };
  },

  r_mouvements(s, f) {
    const c = Dashboard_.mouvements_(s, { start: f.du, end: f.au, site_id: f.sites.length === 1 ? f.sites[0] : '' });
    const TYPES = { ACHAT: 'Achat (Magasin Central)', ACHAT_LOCAL: 'Achat local', ANNULATION_ACHAT: 'Annulation d\'achat', SORTIE_DISPATCH: 'Expédition vers un site', RECEPTION: 'Réception sur site',
      SORTIE_CONSO: 'Consommation (sortie par repas)', CESSION_SORTIE: 'Cession sortante', CESSION_ENTREE: 'Cession entrante', AJUSTEMENT_INVENTAIRE: 'Ajustement d\'inventaire' };
    const money = f.showPrix;
    const rows = c.rows.map(function (m) {
      const pr = c.prods[m.produit_id] || {};
      return [String(m.date).slice(0, 10), m.lieu_type === 'SITE' ? (c.siteNames[m.site_id] || m.site_id) : 'Magasin Central', pr.designation || m.produit_id, pr.unite || '', TYPES[m.type_mvt] || m.type_mvt, Number(m.quantite)].concat(money ? [Number(m.montant || 0)] : []);
    }).sort(function (a, b) { return a[0] < b[0] ? -1 : a[0] > b[0] ? 1 : 0; });
    return { cols: [{ h: 'Date', t: 'date' }, { h: 'Lieu', t: 'gras' }, { h: 'Produit' }, { h: 'Unité' }, { h: 'Type de mouvement' }, { h: 'Quantité', t: 'qty' }].concat(money ? [{ h: 'Montant', t: 'money' }] : []), rows: rows,
      totaux: money && rows.length ? [['', 'TOTAL', '', '', '', '', this.sum_(rows, 6)]] : [] };
  },

  r_achats(s, f) {
    const self = this, four = {}; Db_.all('Fournisseurs').forEach(function (x) { four[x.fournisseur_id] = x.nom; });
    const ST = { A_TERME: 'À terme', PARTIEL: 'Paiement partiel', PAYE: 'Payé', ANNULE: 'Annulé' }, money = f.showPrix || f.finance;
    const rows = Db_.all('Achats').filter(function (a) { return self.in_(f, a.date) && Achats_.visible_(s, a) && (a.type_achat === 'CENTRAL' ? true : f.sites.indexOf(a.site_id) >= 0); })
      .sort(function (a, b) { return String(a.date) < String(b.date) ? -1 : 1; })
      .map(function (a) { f.refs.push('achat:' + a.achat_id); return [String(a.date).slice(0, 10), four[a.fournisseur_id] || '', a.num_document || '', a.type_achat === 'CENTRAL' ? 'Magasin Central' : 'Achat local · ' + (f.names[a.site_id] || a.site_id), ST[a.statut_reglement] || a.statut_reglement].concat(money ? [Number(a.total || 0)] : []); });
    return { cols: [{ h: 'Date', t: 'date' }, { h: 'Fournisseur', t: 'gras' }, { h: 'N° document' }, { h: 'Destination' }, { h: 'Règlement' }].concat(money ? [{ h: 'Total', t: 'money' }] : []), rows: rows,
      totaux: money && rows.length ? [['', 'TOTAL', '', '', '', this.sum_(rows, 5)]] : [] };
  },

  r_bons_commande(s, f) {
    const self = this, four = {}; Db_.all('Fournisseurs').forEach(function (x) { four[x.fournisseur_id] = x.nom; });
    const lg = {}; Db_.all('Bons_Commande_Lignes').forEach(function (l) { lg[l.bc_id] = (lg[l.bc_id] || 0) + Number(l.quantite || 0) * Number(l.prix_unitaire || 0); });
    const rows = Db_.all('Bons_Commande').filter(function (b) { return self.in_(f, b.date); }).sort(function (a, b) { return String(a.date) < String(b.date) ? -1 : 1; })
      .map(function (b) { f.refs.push('bon_commande:' + b.bc_id); return [String(b.date).slice(0, 10), b.numero, four[b.fournisseur_id] || '', BC_ETAPES_[b.statut] || b.statut, round2_(lg[b.bc_id] || 0), userName_(f.users, b.valide_ops_par), userName_(f.users, b.approuve_gerant_par)]; });
    return { cols: [{ h: 'Date', t: 'date' }, { h: 'Bon n°', t: 'gras' }, { h: 'Fournisseur' }, { h: 'Étape' }, { h: 'Montant', t: 'money' }, { h: 'Validé (cellule opération)' }, { h: 'Approuvé (Gérant)' }], rows: rows,
      totaux: rows.length ? [['', 'TOTAL', '', '', this.sum_(rows, 4), '', '']] : [] };
  },

  r_caisse_demandes(s, f) {
    const self = this, users = f.users, deps = Db_.all('Caisse_Depenses'), rows = [];
    Db_.all('Caisse_Demandes').filter(function (d) { return self.in_(f, d.date) && f.sites.indexOf(d.site_id) >= 0; }).sort(function (a, b) { return String(a.numero) < String(b.numero) ? -1 : 1; }).forEach(function (d) {
      f.refs.push('caisse:' + d.caisse_id);
      const c = Caisse_.calc_(d, deps);
      rows.push([String(d.date).slice(0, 10), f.names[d.site_id] || d.site_id, d.numero, CAISSE_STATUTS_[d.statut] || d.statut, Number(d.montant_demande || 0), d.montant_valide === '' ? '' : Number(d.montant_valide), c.verse, c.depense, c.reste, c.restitue,
        d.demandeur_nom + (d.demandeur_poste ? ' (' + d.demandeur_poste + ')' : ''), userName_(users, d.valide_par), userName_(users, d.verse_par), d.date_versement ? String(d.date_versement).slice(0, 10) : '', d.motif]);
    });
    const cols = [{ h: 'Date', t: 'date' }, { h: 'Site', t: 'gras' }, { h: 'Demande n°' }, { h: 'Statut' }, { h: 'Demandé', t: 'money' }, { h: 'Validé', t: 'money' }, { h: 'Versé', t: 'money' }, { h: 'Dépensé', t: 'money' }, { h: 'Reste en caisse', t: 'money' }, { h: 'Reliquat rendu', t: 'money' },
      { h: 'Demandeur' }, { h: 'Validé par' }, { h: 'Versé par' }, { h: 'Versé le', t: 'date' }, { h: 'Motif' }];
    return { cols: cols, rows: rows, totaux: rows.length ? [['', 'TOTAL', '', '', this.sum_(rows, 4), this.sum_(rows, 5), this.sum_(rows, 6), this.sum_(rows, 7), this.sum_(rows, 8), this.sum_(rows, 9), '', '', '', '', '']] : [] };
  },

  r_caisse_depenses(s, f) {
    const self = this, num = {}; Db_.all('Caisse_Demandes').forEach(function (d) { num[d.caisse_id] = d.numero; });
    const rows = Db_.all('Caisse_Depenses').filter(function (x) { return self.in_(f, x.date) && f.sites.indexOf(x.site_id) >= 0; }).sort(function (a, b) { return String(a.date) < String(b.date) ? -1 : 1; })
      .map(function (x) { f.refs.push('caisse:' + x.caisse_id); return [String(x.date).slice(0, 10), f.names[x.site_id] || x.site_id, num[x.caisse_id] || '', x.fournisseur_nom, x.num_piece || '', x.resume, x.statut === 'ANNULE' ? 'Annulée' : 'Valide', Number(x.total || 0), userName_(f.users, x.saisi_par)]; });
    const ok = rows.filter(function (r) { return r[6] === 'Valide'; });
    return { cols: [{ h: 'Date', t: 'date' }, { h: 'Site', t: 'gras' }, { h: 'Demande n°' }, { h: 'Fournisseur' }, { h: 'Pièce' }, { h: 'Achats' }, { h: 'Statut' }, { h: 'Montant', t: 'money' }, { h: 'Saisi par' }], rows: rows,
      totaux: rows.length ? [['', 'TOTAL (dépenses valides)', '', '', '', '', '', this.sum_(ok, 7), '']] : [] };
  },

  r_paiements(s, f) {
    const self = this, four = {}; Db_.all('Fournisseurs').forEach(function (x) { four[x.fournisseur_id] = x.nom; });
    const regs = Db_.all('Reglements'), rows = [];
    Db_.all('Achats').filter(function (a) { return self.in_(f, a.date) && a.statut_reglement !== 'ANNULE' && Achats_.visible_(s, a); }).sort(function (a, b) { return String(a.date) < String(b.date) ? -1 : 1; }).forEach(function (a) {
      f.refs.push('achat:' + a.achat_id);
      const paye = Achats_.paid_(regs, a.achat_id), ech = regs.filter(function (r) { return r.achat_id === a.achat_id && r.statut === 'PREVU'; }).map(function (r) { return String(r.echeance).slice(0, 10); }).sort()[0] || '';
      rows.push([String(a.date).slice(0, 10), four[a.fournisseur_id] || '', a.num_document || '', Number(a.total || 0), round2_(paye), round2_(Number(a.total) - paye), round2_(Number(a.total) - paye) > 0 ? ech : '']);
    });
    return { cols: [{ h: 'Date', t: 'date' }, { h: 'Fournisseur', t: 'gras' }, { h: 'N° document' }, { h: 'Total', t: 'money' }, { h: 'Payé', t: 'money' }, { h: 'Reste à payer', t: 'money' }, { h: 'Échéance', t: 'date' }], rows: rows,
      totaux: rows.length ? [['', 'TOTAL', '', this.sum_(rows, 3), this.sum_(rows, 4), this.sum_(rows, 5), '']] : [] };
  }
};
