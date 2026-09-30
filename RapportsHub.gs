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
      users: Db_.all('Users'), clients: {} };
    Db_.all('Clients').forEach(function (c) { f.clients[c.client_id] = c.nom; });
    const out = this['r_' + def[0]](s, f);
    out.id = def[0]; out.titre = def[1]; out.groupe = def[2];
    out.filtres = { du: du, au: au, site: siteId ? names[siteId] : (s.sites ? 'Mes sites' : 'Tous les sites'), client: f.client_id ? f.clients[f.client_id] : '' };
    out.nb = out.rows.length;
    audit_(s, 'REPORT', 'Rapports', def[0], { du: du, au: au, site: siteId, lignes: out.rows.length });
    return out;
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
      const a = acts[i.inc_id] || { n: 0, faites: 0 };
      return [String(i.date).slice(0, 10), f.names[i.site_id] || i.site_id, i.numero, INC_TYPES_[i.type] || i.type, i.categorie, INC_GRAVITES_[i.gravite] || i.gravite, INC_STATUTS_[i.statut] || i.statut, i.description, i.cause || '', a.faites + '/' + a.n, i.declare_nom + (i.declare_poste ? ' (' + i.declare_poste + ')' : ''), i.date_cloture ? String(i.date_cloture).slice(0, 10) : ''];
    });
    return { cols: [{ h: 'Date', t: 'date' }, { h: 'Site', t: 'gras' }, { h: 'N°' }, { h: 'Type' }, { h: 'Catégorie' }, { h: 'Gravité' }, { h: 'Statut' }, { h: 'Description' }, { h: 'Cause' }, { h: 'Actions faites' }, { h: 'Déclaré par' }, { h: 'Clos le', t: 'date' }], rows: rows, totaux: [] };
  },

  r_actions(s, f) {
    const self = this, inc = {}; Db_.all('Incidents').forEach(function (i) { inc[i.inc_id] = i; });
    const rows = Db_.all('Incidents_Actions').filter(function (a) { const i = inc[a.inc_id]; return i && f.sites.indexOf(i.site_id) >= 0 && (self.in_(f, i.date) || self.in_(f, a.echeance || i.date)); })
      .sort(function (a, b) { return String(a.echeance) < String(b.echeance) ? -1 : 1; }).map(function (a) {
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
      .map(function (c) { return [String(c.date).slice(0, 10), f.names[c.site_id] || c.site_id, c.numero, ST[c.statut] || c.statut, n[c.commande_id] || 0, userName_(f.users, c.demandeur_id), userName_(f.users, c.valide_par)]; });
    return { cols: [{ h: 'Date', t: 'date' }, { h: 'Site', t: 'gras' }, { h: 'Commande n°' }, { h: 'Statut' }, { h: 'Produits', t: 'int' }, { h: 'Demandeur' }, { h: 'Validée par' }], rows: rows, totaux: [] };
  },

  r_receptions(s, f) {
    const self = this, bls = {}; Db_.all('Livraisons').forEach(function (b) { bls[b.bl_id] = b; });
    const nb = {}, ecart = {}; Db_.all('Receptions_Lignes').forEach(function (l) { nb[l.reception_id] = (nb[l.reception_id] || 0) + 1; if (Number(l.qte_livree) !== Number(l.qte_conforme)) ecart[l.reception_id] = (ecart[l.reception_id] || 0) + 1; });
    const rows = Db_.all('Receptions').filter(function (r) { return self.in_(f, r.date) && f.sites.indexOf(r.site_id) >= 0; }).sort(function (a, b) { return String(a.date) < String(b.date) ? -1 : 1; })
      .map(function (r) { return [String(r.date).slice(0, 10), f.names[r.site_id] || r.site_id, (bls[r.bl_id] || {}).numero || '', userName_(f.users, r.receptionnaire_id), r.statut === 'CONFORME' ? 'Conforme' : 'Écart signalé', nb[r.reception_id] || 0, ecart[r.reception_id] || 0, r.commentaire || '']; });
    return { cols: [{ h: 'Date', t: 'date' }, { h: 'Site', t: 'gras' }, { h: 'Bon de livraison' }, { h: 'Réceptionné par' }, { h: 'Statut' }, { h: 'Produits', t: 'int' }, { h: 'Avec écart', t: 'int' }, { h: 'Commentaire' }], rows: rows,
      totaux: rows.length ? [['', 'TOTAL', '', '', '', this.sum_(rows, 5), this.sum_(rows, 6), '']] : [] };
  },

  r_inventaires(s, f) {
    const self = this, cats = {}; Db_.all('Categories').forEach(function (c) { cats[c.categorie_id] = c.libelle; });
    const ST = { SOUMIS: 'Soumis', VALIDE: 'Validé', REJETE: 'Rejeté' }, money = f.showPrix || f.finance;
    const rows = Db_.all('Inventaires').filter(function (i) { return self.in_(f, i.date) && f.sites.indexOf(i.site_id) >= 0; }).sort(function (a, b) { return String(a.date) < String(b.date) ? -1 : 1; })
      .map(function (i) { return [String(i.date).slice(0, 10), f.names[i.site_id] || i.site_id, cats[i.categorie_id] || i.categorie_id, ST[i.statut] || i.statut, userName_(f.users, i.valide_par)].concat(money ? [Number(i.total || 0)] : []); });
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
      .map(function (a) { return [String(a.date).slice(0, 10), four[a.fournisseur_id] || '', a.num_document || '', a.type_achat === 'CENTRAL' ? 'Magasin Central' : 'Achat local · ' + (f.names[a.site_id] || a.site_id), ST[a.statut_reglement] || a.statut_reglement].concat(money ? [Number(a.total || 0)] : []); });
    return { cols: [{ h: 'Date', t: 'date' }, { h: 'Fournisseur', t: 'gras' }, { h: 'N° document' }, { h: 'Destination' }, { h: 'Règlement' }].concat(money ? [{ h: 'Total', t: 'money' }] : []), rows: rows,
      totaux: money && rows.length ? [['', 'TOTAL', '', '', '', this.sum_(rows, 5)]] : [] };
  },

  r_bons_commande(s, f) {
    const self = this, four = {}; Db_.all('Fournisseurs').forEach(function (x) { four[x.fournisseur_id] = x.nom; });
    const lg = {}; Db_.all('Bons_Commande_Lignes').forEach(function (l) { lg[l.bc_id] = (lg[l.bc_id] || 0) + Number(l.quantite || 0) * Number(l.prix_unitaire || 0); });
    const rows = Db_.all('Bons_Commande').filter(function (b) { return self.in_(f, b.date); }).sort(function (a, b) { return String(a.date) < String(b.date) ? -1 : 1; })
      .map(function (b) { return [String(b.date).slice(0, 10), b.numero, four[b.fournisseur_id] || '', BC_ETAPES_[b.statut] || b.statut, round2_(lg[b.bc_id] || 0), userName_(f.users, b.valide_ops_par), userName_(f.users, b.approuve_gerant_par)]; });
    return { cols: [{ h: 'Date', t: 'date' }, { h: 'Bon n°', t: 'gras' }, { h: 'Fournisseur' }, { h: 'Étape' }, { h: 'Montant', t: 'money' }, { h: 'Validé (cellule opération)' }, { h: 'Approuvé (Gérant)' }], rows: rows,
      totaux: rows.length ? [['', 'TOTAL', '', '', this.sum_(rows, 4), '', '']] : [] };
  },

  r_caisse_demandes(s, f) {
    const self = this, users = f.users, deps = Db_.all('Caisse_Depenses'), rows = [];
    Db_.all('Caisse_Demandes').filter(function (d) { return self.in_(f, d.date) && f.sites.indexOf(d.site_id) >= 0; }).sort(function (a, b) { return String(a.numero) < String(b.numero) ? -1 : 1; }).forEach(function (d) {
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
      .map(function (x) { return [String(x.date).slice(0, 10), f.names[x.site_id] || x.site_id, num[x.caisse_id] || '', x.fournisseur_nom, x.num_piece || '', x.resume, x.statut === 'ANNULE' ? 'Annulée' : 'Valide', Number(x.total || 0), userName_(f.users, x.saisi_par)]; });
    const ok = rows.filter(function (r) { return r[6] === 'Valide'; });
    return { cols: [{ h: 'Date', t: 'date' }, { h: 'Site', t: 'gras' }, { h: 'Demande n°' }, { h: 'Fournisseur' }, { h: 'Pièce' }, { h: 'Achats' }, { h: 'Statut' }, { h: 'Montant', t: 'money' }, { h: 'Saisi par' }], rows: rows,
      totaux: rows.length ? [['', 'TOTAL (dépenses valides)', '', '', '', '', '', this.sum_(ok, 7), '']] : [] };
  },

  r_paiements(s, f) {
    const self = this, four = {}; Db_.all('Fournisseurs').forEach(function (x) { four[x.fournisseur_id] = x.nom; });
    const regs = Db_.all('Reglements'), rows = [];
    Db_.all('Achats').filter(function (a) { return self.in_(f, a.date) && a.statut_reglement !== 'ANNULE' && Achats_.visible_(s, a); }).sort(function (a, b) { return String(a.date) < String(b.date) ? -1 : 1; }).forEach(function (a) {
      const paye = Achats_.paid_(regs, a.achat_id), ech = regs.filter(function (r) { return r.achat_id === a.achat_id && r.statut === 'PREVU'; }).map(function (r) { return String(r.echeance).slice(0, 10); }).sort()[0] || '';
      rows.push([String(a.date).slice(0, 10), four[a.fournisseur_id] || '', a.num_document || '', Number(a.total || 0), round2_(paye), round2_(Number(a.total) - paye), round2_(Number(a.total) - paye) > 0 ? ech : '']);
    });
    return { cols: [{ h: 'Date', t: 'date' }, { h: 'Fournisseur', t: 'gras' }, { h: 'N° document' }, { h: 'Total', t: 'money' }, { h: 'Payé', t: 'money' }, { h: 'Reste à payer', t: 'money' }, { h: 'Échéance', t: 'date' }], rows: rows,
      totaux: rows.length ? [['', 'TOTAL', '', this.sum_(rows, 3), this.sum_(rows, 4), this.sum_(rows, 5), '']] : [] };
  }
};
