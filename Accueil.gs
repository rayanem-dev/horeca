/**
 * Accueil.gs — « Tableau de bord » propre à chaque utilisateur (première page après la connexion).
 * Le Gérant et le DAF gardent le tableau de bord financier (Dashboard_UI) ; les autres profils (Direction des opérations, Superviseur, Acheteur,
 * Responsable de base, Chef, Magasinier) reçoivent cette page : leurs chiffres, ce qui attend leur action (les mêmes compteurs que le menu),
 * les alertes et les derniers mouvements. Tout est limité aux sites de l'utilisateur et à ses droits.
 */
const ACCUEIL_HINTS_ = { OPS_COMMANDES: 'commande(s) de site à traiter', DEMANDES_ACHAT: 'demande(s) d\'achat à approuver', OPS_INVENTAIRES: 'inventaire(s) à valider',
  PORTAIL_RECEPTIONS: 'livraison(s) à réceptionner', BONS_COMMANDE: 'bon(s) de commande à traiter', INCIDENTS: 'incident(s) ou réclamation(s) à suivre', PAIEMENTS: 'échéance(s) dépassée(s)',
  CAISSE: 'demande(s) de caisse à traiter', RAPPORT_JOUR: 'rapport(s) quotidien(s) à transmettre ou à consulter' };

const Accueil_ = {
  // Ce que voit la page pour un profil (ADMIN et DAF : le tableau de bord financier existe déjà)
  vue(s) { return (hasRole_(s, ['ADMIN', 'DAF']) && Auth_.can_(s, 'DASHBOARD', 'view')) ? 'Dashboard_UI' : 'Accueil_UI'; },

  souSeuil_(bal, prods) {
    let n = 0; const noms = [];
    prods.forEach(function (p) { const seuil = Number(p.seuil_alerte); if (seuil > 0 && (bal[p.produit_id] || 0) <= seuil) { n++; if (noms.length < 3) noms.push(p.designation); } });
    return { n: n, noms: noms };
  },

  summary(s) {
    ensureAttSheets_();
    const sites = Auth_.visibleSites_(s).filter(function (x) { return toBool_(x.actif); }), ids = sites.map(function (x) { return x.site_id; });
    const auj = today_(), hier = addDaysStr_(auj, -1), mois = auj.slice(0, 8) + '01', central = !s.sites, can = function (m) { return Auth_.can_(s, m, 'view'); };
    const prix = can('VOIR_PRIX_ACHAT') || can('VOIR_FINANCES');
    const counts = Notifications_.counts(s), attente = Object.keys(counts).filter(function (k) { return counts[k] > 0; }).map(function (k) { return { module: k, n: counts[k], texte: ACCUEIL_HINTS_[k] || '' }; });
    const kpis = [], alertes = [], bases = [], recents = [], k = function (label, valeur, detail, ton, module) { kpis.push({ label: label, valeur: valeur, detail: detail || '', ton: ton || '', module: module || '' }); };
    const prods = Db_.all('Catalogue_Produits').filter(function (p) { return toBool_(p.actif); });
    const rj = Db_.all('Rapports_Jour').filter(function (x) { return ids.indexOf(x.site_id) >= 0 && String(x.date).slice(0, 10) === hier; });
    const transmis = {}; rj.forEach(function (x) { if (x.statut === 'TRANSMIS') transmis[x.site_id] = true; });
    const sansRapport = sites.filter(function (x) { return !transmis[x.site_id]; });
    const incOuverts = Db_.all('Incidents').filter(function (i) { return ids.indexOf(i.site_id) >= 0 && i.statut !== 'CLOS'; }), incIds = {}; incOuverts.forEach(function (i) { incIds[i.inc_id] = true; });
    const retard = Db_.all('Incidents_Actions').filter(function (a) { return incIds[a.inc_id] && a.statut !== 'FAITE' && a.echeance && String(a.echeance).slice(0, 10) < auj; }).length;
    const cmds = Db_.all('Commandes').filter(function (c) { return ids.indexOf(c.site_id) >= 0; }), enCours = cmds.filter(function (c) { return ['EN_ATTENTE', 'VALIDEE', 'EN_COURS', 'EXPEDIEE'].indexOf(c.statut) >= 0; }).length;
    const transit = Db_.all('Livraisons').filter(function (b) { return b.statut === 'EN_TRANSIT' && ids.indexOf(b.site_id) >= 0; }).length;

    // Situation de chaque base (hier)
    sites.forEach(function (x) {
      const h = hommeJour_(x.site_id, hier, hier), c = movementsValByType_(x.site_id, hier, hier, ['SORTIE_CONSO']), eff = Db_.all('Effectifs_Journaliers').filter(function (e) { return e.site_id === x.site_id && String(e.date).slice(0, 10) === hier; })
        .reduce(function (t, e) { return t + (Number(e.servis) || Number(e.prepares) || 0); }, 0);
      const prj = h.hj > 0 ? round2_((c.denrees + c.boissons) / h.hj) : null, obj = objectifSite_(x) || null;
      bases.push({ site_id: x.site_id, nom: x.nom, repas: eff, prj: can('PORTAIL_PRJ') || can('DASHBOARD') ? prj : null, objectif: obj, rapport: transmis[x.site_id] ? 'Transmis' : 'Non transmis',
        incidents: incOuverts.filter(function (i) { return i.site_id === x.site_id; }).length });
    });

    if (central) {
      if (can('RAPPORT_JOUR')) k('Rapports d\'hier transmis', (sites.length - sansRapport.length) + ' / ' + sites.length, sansRapport.length ? 'Manquant : ' + sansRapport.slice(0, 3).map(function (x) { return x.nom; }).join(', ') : 'Toutes les bases ont transmis', sansRapport.length ? 'alerte' : 'ok', 'RAPPORT_JOUR');
      if (can('INCIDENTS')) { k('Incidents ouverts', incOuverts.length, incOuverts.filter(function (i) { return i.statut === 'A_CONTROLER'; }).length + ' à contrôler', incOuverts.length ? 'attention' : 'ok', 'INCIDENTS'); k('Actions correctives en retard', retard, '', retard ? 'alerte' : 'ok', 'INCIDENTS'); }
      if (can('OPS_COMMANDES')) k('Commandes de sites en cours', enCours, cmds.filter(function (c) { return c.statut === 'EN_ATTENTE'; }).length + ' à valider', '', 'OPS_COMMANDES');
      if (can('OPS_RECEPTIONS')) { const d30 = addDaysStr_(auj, -30), nb = Db_.all('Receptions').filter(function (r) { return String(r.date).slice(0, 10) >= d30 && r.statut !== 'CONFORME'; }).length; k('Réceptions avec écart (30 j)', nb, '', nb ? 'attention' : 'ok', 'OPS_RECEPTIONS'); }
      if (can('CAISSE')) { const dm = Db_.all('Caisse_Demandes').filter(function (d) { return d.statut === 'DEMANDEE' || d.statut === 'VALIDEE'; }).length; k('Demandes de caisse en attente', dm, '', dm ? 'attention' : 'ok', 'CAISSE'); }
      if (can('MAGASIN')) { const ss = this.souSeuil_(Stock_.balance('CENTRAL', ''), prods); k('Magasin Central sous le seuil', ss.n, ss.noms.join(', '), ss.n ? 'attention' : 'ok', 'MAGASIN'); if (ss.n) alertes.push({ ton: 'attention', texte: ss.n + ' produit(s) sous le seuil d\'alerte au Magasin Central' + (ss.noms.length ? ' : ' + ss.noms.join(', ') : ''), module: 'MAGASIN' }); }
      if (can('BONS_COMMANDE') && counts.BONS_COMMANDE != null) k('Bons de commande à traiter', counts.BONS_COMMANDE, '', counts.BONS_COMMANDE ? 'attention' : 'ok', 'BONS_COMMANDE');
    } else {
      const tot = bases.reduce(function (t, b) { return t + b.repas; }, 0), b0 = bases[0] || {};
      k('Repas servis hier', tot, '', '', 'PORTAIL_EFFECTIFS');
      if (bases.some(function (b) { return b.prj != null; })) k('PRJ d\'hier', b0.prj == null ? '—' : money_(b0.prj), b0.objectif ? 'Objectif ' + money_(b0.objectif) : '', b0.prj != null && b0.objectif && b0.prj > b0.objectif ? 'alerte' : 'ok', 'PORTAIL_PRJ');
      if (can('PORTAIL_COMMANDES')) k('Commandes en cours', enCours, '', '', 'PORTAIL_COMMANDES');
      if (can('PORTAIL_RECEPTIONS')) k('Livraisons à réceptionner', transit, '', transit ? 'attention' : 'ok', 'PORTAIL_RECEPTIONS');
      if (can('MAGASIN') || can('PORTAIL_INVENTAIRES') || can('PORTAIL_SORTIES')) { const bal = ids.length === 1 ? Stock_.balance('SITE', ids[0]) : {}, ss = this.souSeuil_(bal, prods); k('Produits sous le seuil', ss.n, ss.noms.join(', '), ss.n ? 'attention' : 'ok', 'PORTAIL_SORTIES'); if (ss.n) alertes.push({ ton: 'attention', texte: ss.n + ' produit(s) sous le seuil d\'alerte' + (ss.noms.length ? ' : ' + ss.noms.join(', ') : ''), module: 'PORTAIL_SORTIES' }); }
      if (can('INCIDENTS')) k('Incidents ouverts', incOuverts.length, retard ? retard + ' action(s) en retard' : '', retard ? 'alerte' : (incOuverts.length ? 'attention' : 'ok'), 'INCIDENTS');
      if (can('CAISSE')) { const deps = Db_.all('Caisse_Depenses'), ds = Db_.all('Caisse_Demandes').filter(function (d) { return ids.indexOf(d.site_id) >= 0; }); k('Solde de caisse', money_(ds.reduce(function (t, d) { return t + (d.statut === 'ALIMENTEE' ? Caisse_.calc_(d, deps).reste : 0); }, 0)), ds.filter(function (d) { return d.statut === 'DEMANDEE' || d.statut === 'VALIDEE'; }).length + ' demande(s) en attente', '', 'CAISSE'); }
      if (can('PERTES')) { const pt = Db_.all('Pertes').filter(function (x) { return ids.indexOf(x.site_id) >= 0 && String(x.date).slice(0, 10) >= mois; }); k('Pertes du mois', prix ? money_(pt.reduce(function (t, x) { return t + Number(x.montant || 0); }, 0)) : pt.length, prix ? pt.length + ' déclaration(s)' : 'déclaration(s)', '', 'PERTES'); }
      if (can('RAPPORT_JOUR') && sansRapport.length) alertes.push({ ton: 'attention', texte: 'Le rapport d\'hier n\'est pas transmis : ' + sansRapport.map(function (x) { return x.nom; }).join(', '), module: 'RAPPORT_JOUR' });
      if (can('MENUS')) ids.forEach(function (id) {
        const m = Db_.all('Menus').filter(function (x) { return x.site_id === id && String(x.date).slice(0, 10) === auj; });
        if (!m.length) alertes.push({ ton: 'info', texte: 'Aucun menu créé pour aujourd\'hui', module: 'MENUS' });
        else if (m.some(function (x) { return x.statut === 'BROUILLON'; })) alertes.push({ ton: 'attention', texte: 'Menu du jour non signé : signez le bon de sortie', module: 'MENUS' });
      });
    }
    if (retard && can('INCIDENTS')) alertes.push({ ton: 'alerte', texte: retard + ' action(s) corrective(s) en retard', module: 'INCIDENTS' });
    if (central && sansRapport.length && can('RAPPORT_JOUR')) alertes.push({ ton: 'attention', texte: 'Rapport d\'hier non transmis : ' + sansRapport.slice(0, 5).map(function (x) { return x.nom; }).join(', '), module: 'RAPPORT_JOUR' });

    // Derniers mouvements (sites de l'utilisateur)
    const nom = {}; sites.forEach(function (x) { nom[x.site_id] = x.nom; });
    const push = function (date, texte, module) { if (can(module)) recents.push({ date: String(date).slice(0, 10), texte: texte, module: module }); };
    Db_.all('Commandes').filter(function (c) { return ids.indexOf(c.site_id) >= 0; }).slice(-4).forEach(function (c) { push(c.date, 'Commande ' + c.numero + ' — ' + (nom[c.site_id] || ''), central ? 'OPS_COMMANDES' : 'PORTAIL_COMMANDES'); });
    Db_.all('Livraisons').filter(function (b) { return ids.indexOf(b.site_id) >= 0; }).slice(-4).forEach(function (b) { push(b.date, 'Bon de livraison ' + b.numero + ' — ' + (nom[b.site_id] || ''), central ? 'OPS_RECEPTIONS' : 'PORTAIL_RECEPTIONS'); });
    Db_.all('Incidents').filter(function (i) { return ids.indexOf(i.site_id) >= 0; }).slice(-4).forEach(function (i) { push(i.date, (INC_TYPES_[i.type] || 'Incident') + ' ' + i.numero + ' — ' + (nom[i.site_id] || ''), 'INCIDENTS'); });
    Db_.all('Caisse_Demandes').filter(function (d) { return ids.indexOf(d.site_id) >= 0; }).slice(-3).forEach(function (d) { push(d.date, 'Caisse ' + d.numero + ' — ' + (CAISSE_STATUTS_[d.statut] || d.statut), 'CAISSE'); });
    Db_.all('Pertes').filter(function (x) { return ids.indexOf(x.site_id) >= 0; }).slice(-3).forEach(function (x) { push(x.date, 'Perte déclarée — ' + (nom[x.site_id] || ''), 'PERTES'); });
    recents.sort(function (a, b) { return a.date < b.date ? 1 : -1; });
    const me = Db_.find('Users', function (u) { return u.user_id === s.user_id; }) || {};
    return { prenom: me.prenom || '', role_label: ROLES_[s.role] || '', date: auj, sites: sites.map(function (x) { return x.nom; }), central: central, attente: attente, kpis: kpis, alertes: alertes.slice(0, 8), bases: bases, recents: recents.slice(0, 8), showPrj: bases.some(function (b) { return b.prj != null; }) };
  }
};
function money_(v) { const e = Db_.all('Entreprise')[0] || {}, dev = (e.devise || 'DZD') === 'DZD' ? 'DA' : e.devise; return Number(v || 0).toFixed(2).replace(/\B(?=(\d{3})+(?!\d))/g, ' ') + ' ' + dev; }
