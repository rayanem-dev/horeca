/**
 * DemoParcours.gs — parcours de démonstration complet, exécuté par demoData() APRÈS les données de base.
 * Chaque étape appelle le VRAI service (apiCall) avec le compte du rôle concerné : droits, circuits de validation, signatures électroniques
 * (avec leur sceau), stock, caisse, achats, paiements et attachements sont donc réellement exercés, du début à la fin.
 * Une étape qui échoue est notée dans le journal et n'arrête pas les suivantes ; demoEtapes() affiche le bilan.
 * Tout ce qui est créé est rattaché aux sites / comptes « DEMO- » : demoClear() l'efface.
 */
const DEMO_ETAPES_ = [];

function demoEtapes() {
  ownerOnly_();
  const ko = DEMO_ETAPES_.filter(function (e) { return !e.ok; });
  Logger.log('Parcours de démonstration : ' + (DEMO_ETAPES_.length - ko.length) + ' étape(s) réussie(s), ' + ko.length + ' échec(s).');
  ko.forEach(function (e) { Logger.log('  ✗ ' + e.libelle + ' → ' + e.erreur); });

  return DEMO_ETAPES_;
}

function demoParcours_() {
  DEMO_ETAPES_.length = 0;
  const PW = DEMO_PW_, S1 = 'DEMO-S1', S2 = 'DEMO-S2', C1 = 'DEMO-C1', auj = today_(), hier = addDaysStr_(auj, -1), avant = addDaysStr_(auj, -2);
  // Sessions ouvertes directement pour chaque compte (sans passer par la saisie du mot de passe) ; le Gérant utilise le vrai compte admin
  const tok = {};
  ['dop', 'superviseur', 'achat', 'daf', 'rb1', 'chef1', 'mag1', 'rb2'].forEach(function (l) { const u = Db_.find('Users', function (x) { return x.login === 'demo.' + l; }); if (u) tok[l] = Auth_.create_(u).token; });
  // Gérant : session du vrai compte admin utilisée directement (il n'a peut-être pas encore changé son mot de passe temporaire)
  const adm = Db_.find('Users', function (x) { return x.role === 'ADMIN' && toBool_(x.actif); }); let sGerant = null; if (adm) { sGerant = Auth_.create_(adm).session; sGerant.mustChange = false; tok.gerant = 'direct'; }
  const t0 = Date.now();
  const go = function (libelle, who, action, payload) {
    try {
      if (Date.now() - t0 > 270000) throw new Error('temps d\'exécution Google presque écoulé : étape non faite');
      if (!tok[who]) throw new Error('compte « ' + who + ' » absent');
      let data;
      if (who === 'gerant') { const a = ACTIONS_[action]; if (!a) throw new Error('action inconnue'); data = a.fn(sGerant, payload || {}); }
      else { const r = apiCall(tok[who], action, payload || {}); if (!r.ok) throw new Error(r.error); data = r.data; }
      DEMO_ETAPES_.push({ ok: true, libelle: libelle }); return data;
    } catch (e) { DEMO_ETAPES_.push({ ok: false, libelle: libelle, erreur: e.message }); return null; }
  };
  const nom = function (login) { const u = Db_.find('Users', function (x) { return x.login === 'demo.' + login; }); return u ? ((u.prenom || '') + ' ' + u.nom).trim() : ''; };
  const prods = Db_.all('Catalogue_Produits').filter(function (p) { return toBool_(p.actif); }), P = prods.slice(0, 12), PX = prods.length > 14 ? prods[13] : null, id = function (p) { return p.produit_id; };
  const prix = function (p) { return Number(p.prix_reference) > 0 ? Number(p.prix_reference) : 100; };
  const ligneCmd = function (c, p) { return c.lignes.find(function (l) { return l.produit_id === p; }); };

  // 1. Effectifs du jour du site Sud (saisie par le responsable de base)
  const ef = go('Effectifs : lecture du jour', 'rb2', 'effectifs.bootstrap', { site_id: S2, date: hier });
  if (ef) go('Effectifs : saisie des prévus, préparés et servis', 'rb2', 'effectifs.save', { site_id: S2, date: hier, clients: ef.clients.map(function (c) { return { client_id: c.client_id, lignes: c.lignes.map(function (l) { return { repas_type: l.repas_type, prevus: l.prevus, prepares: l.prevus, servis: Math.max(0, Number(l.prevus) - 3) }; }) }; }) });

  // 2. Commande de site → validation → expédition (bon de livraison + demande d'achat pour ce qui manque) → réception avec écart (bon d'anomalie)
  const lignesC = [{ produit_id: id(P[0]), qte_demandee: 20 }, { produit_id: id(P[1]), qte_demandee: 12 }].concat(PX ? [{ produit_id: id(PX), qte_demandee: 15 }] : []);
  go('Commande de site : création', 'rb1', 'commandes.save', { site_id: S1, date_livraison: addDaysStr_(auj, 1), commentaire: 'Commande de la semaine', lignes: lignesC });
  const cb = go('Commandes : lecture', 'dop', 'commandes.bootstrap');
  const cmd = cb && cb.commandes.filter(function (c) { return c.statut === 'EN_ATTENTE' && c.commentaire.indexOf('Commande de la semaine') >= 0; })[0];
  if (cmd) {
    go('Commande : validation par la cellule opération', 'dop', 'commandes.validate', { commande_id: cmd.commande_id, lignes: cmd.lignes.map(function (l) { return { ligne_id: l.ligne_id, qte_validee: l.qte_demandee, motif_ajustement: '' }; }) });
    go('Commande : expédition (bon de livraison, demande d\'achat pour le manquant)', 'dop', 'commandes.dispatch', { commande_id: cmd.commande_id });
  }
  const rb = go('Réceptions du site : lecture', 'rb1', 'receptions.bootstrap');
  if (rb && rb.pending && rb.pending.length) rb.pending.forEach(function (bl, i) {
    go('Réception du bon de livraison ' + (bl.numero || ''), 'rb1', 'receptions.save', { bl_id: bl.bl_id, commentaire: i === 0 ? 'Un colis abîmé' : '', lignes: bl.lignes.map(function (l, k) {
      const q = Number(l.quantite); const ecart = i === 0 && k === 0;
      return { produit_id: l.produit_id, qte_recue: q, qte_conforme: ecart ? Math.max(0, q - 2) : q, anomalie: ecart ? 'Avarie à la livraison (2 unités)' : '' }; }) });
  });
  // 3. Approvisionnement : demandes d'achat → bons de commande (génération, prix, validation, approbation du Gérant au-delà du seuil, envoi, réception partielle puis complète) → paiements du DAF
  go('Bons de commande : fournisseur habituel de la famille Viandes et poissons', 'achat', 'bonsCommande.saveRegle', { portee: 'FAMILLE', cible_id: 'VP', fournisseur_id: 'DEMO-F1' });
  go('Bons de commande : génération à partir des demandes et des seuils', 'achat', 'bonsCommande.generate', { soumettre: false });
  const bb = go('Bons de commande : lecture', 'achat', 'bonsCommande.bootstrap');
  const brouillons = bb ? bb.bons.filter(function (b) { return b.statut === 'BROUILLON'; }) : [];
  brouillons.slice(0, 2).forEach(function (b, i) {
    go('Bon ' + (b.numero || i + 1) + ' : fournisseur et prix', 'achat', 'bonsCommande.save', { bc_id: b.bc_id, fournisseur_id: 'DEMO-F1', date: auj, commentaire: 'Réapprovisionnement',
      lignes: b.lignes.map(function (l) { const pr = prods.find(function (x) { return x.produit_id === l.produit_id; }); return { produit_id: l.produit_id, quantite: l.quantite, prix_unitaire: pr ? prix(pr) : 100 }; }) });
    go('Bon ' + (b.numero || i + 1) + ' : soumission à la cellule opération', 'achat', 'bonsCommande.submit', { bc_id: b.bc_id });
    go('Bon ' + (b.numero || i + 1) + ' : validation par la cellule opération', 'dop', 'bonsCommande.validateOps', { bc_id: b.bc_id });
  });
  // Un gros bon, au-dessus du seuil d'approbation du Gérant
  const gros = go('Bon au-dessus du seuil : création', 'achat', 'bonsCommande.save', { fournisseur_id: 'DEMO-F1', date: auj, commentaire: 'Commande groupée (au-dessus du seuil du Gérant)', lignes: [{ produit_id: id(P[2]), quantite: 2500, prix_unitaire: Math.max(prix(P[2]), 600) }] });
  const bb2 = go('Bons de commande : relecture', 'achat', 'bonsCommande.bootstrap');
  const bgros = bb2 && bb2.bons.filter(function (b) { return b.commentaire && b.commentaire.indexOf('Commande groupée') === 0; })[0];
  if (bgros) {
    go('Gros bon : soumission', 'achat', 'bonsCommande.submit', { bc_id: bgros.bc_id });
    go('Gros bon : validation par la cellule opération', 'dop', 'bonsCommande.validateOps', { bc_id: bgros.bc_id });
    go('Gros bon : approbation du Gérant (montant au-dessus du seuil)', 'gerant', 'bonsCommande.approveGerant', { bc_id: bgros.bc_id });
    go('Gros bon : envoi au fournisseur', 'achat', 'bonsCommande.send', { bc_id: bgros.bc_id });
    const lg = bgros.lignes || [];
    go('Gros bon : réception partielle', 'achat', 'bonsCommande.receive', { bc_id: bgros.bc_id, date: auj, num_document: 'FAC-DEMO-0001', lignes: lg.map(function (l) { return { ligne_id: l.ligne_id, quantite: Math.round(Number(l.quantite) / 2) }; }) });
    go('Gros bon : réception de la suite', 'achat', 'bonsCommande.receive', { bc_id: bgros.bc_id, date: auj, num_document: 'FAC-DEMO-0002', lignes: [] });
  }
  brouillons.slice(0, 2).forEach(function (b, i) {
    go('Bon ' + (b.numero || i + 1) + ' : envoi au fournisseur', 'achat', 'bonsCommande.send', { bc_id: b.bc_id });
    go('Bon ' + (b.numero || i + 1) + ' : réception', 'achat', 'bonsCommande.receive', { bc_id: b.bc_id, date: auj, num_document: 'FAC-DEMO-1' + i, lignes: [] });
  });
  const pb = go('Finances : lecture des factures', 'daf', 'paiements.bootstrap');
  const factures = pb ? (pb.factures || pb.achats || pb.dettes || []) : [];
  factures.slice(0, 3).forEach(function (f, i) {
    const reste = Number(f.reste != null ? f.reste : f.total);
    if (!(reste > 0)) return;
    go('Paiement ' + (i === 0 ? 'partiel' : 'soldé') + ' de la facture ' + (f.num_document || ''), 'daf', 'achats.addReglement', { achat_id: f.achat_id, date: auj, montant: i === 0 ? Math.round(reste / 2 * 100) / 100 : reste, mode_paiement: i === 0 ? 'Virement' : 'Chèque', num_piece: 'PAY-DEMO-' + (i + 1) });
  });
  // 4. Inventaire physique du site (comptage avec un écart → validation → ajustement du stock) puis cession entre sites
  const iv = go('Inventaire : chargement de la famille VP', 'rb1', 'inventaires.start', { site_id: S1, categorie_id: 'VP' });
  if (iv && iv.produits.length) {
    go('Inventaire : soumission du comptage (un écart)', 'rb1', 'inventaires.submit', { site_id: S1, categorie_id: 'VP', date: auj, lignes: iv.produits.map(function (l, i) { return { produit_id: l.produit_id, qte_comptee: i === 0 ? Math.max(0, Number(l.qte_theorique) - 1.5) : l.qte_theorique }; }) });
    const ib = go('Inventaires : lecture', 'dop', 'inventaires.bootstrap');
    const inv = ib && (ib.inventaires || ib.list || []).filter(function (x) { return x.statut === 'SOUMIS' && x.site_id === S1; })[0];
    if (inv) go('Inventaire : validation et ajustement du stock', 'dop', 'inventaires.validate', { inventaire_id: inv.inventaire_id, approve: true });
  }
  go('Cession de produits entre le site Nord et le site Sud', 'dop', 'cessions.create', { site_source_id: S1, site_dest_id: S2, lignes: [{ produit_id: id(P[3]), quantite: 3 }, { produit_id: id(P[4]), quantite: 2 }] });

  // 5. Cuisine : recette, menu du site Sud (création, signature électronique du demandeur, sortie de stock) et bon de sortie du site Nord
  go('Recette : création d\'une fiche technique', 'dop', 'recettes.save', { nom: 'Gratin de pâtes', nom_ar: '', categorie: 'Plat', base_personnes: 100, actif: true, note: 'DEMO-recette', lignes: [{ produit_id: id(P[5]), quantite: 12 }, { produit_id: id(P[6]), quantite: 8 }] });
  const mj = go('Menus du site Nord : lecture', 'chef1', 'menus.day', { site_id: S1, date: auj });
  const mn = mj && mj.menus.filter(function (m) { return m.statut === 'BROUILLON'; })[0];
  if (mn) {
    go('Bon de sortie : signature électronique du chef (demandeur)', 'chef1', 'menus.sign', { menu_id: mn.menu_id, signe_nom: nom('chef1'), signe_poste: 'Chef de cuisine', esign_pw: PW });
    go('Bon de sortie : validation de la sortie par le magasinier (signature électronique)', 'mag1', 'menus.sortir', { menu_id: mn.menu_id, sorti_nom: nom('mag1'), sorti_poste: 'Magasinier', esign_pw: PW,
      lignes: mn.lignes.map(function (l) { return { produit_id: l.produit_id, qte_sortie: l.qte_demandee, motif: '' }; }) });
  }
  go('Menu du site Sud : création', 'rb2', 'menus.save', { site_id: S2, date: hier, repas_type: 'DEJ', personnes: 150, plat_ids: ['DEMO-R2'] });
  const m2 = go('Menus du site Sud : lecture', 'rb2', 'menus.day', { site_id: S2, date: hier });
  const mn2 = m2 && m2.menus.filter(function (m) { return m.statut === 'BROUILLON'; })[0];
  if (mn2) {
    go('Menu du site Sud : signature électronique du responsable', 'rb2', 'menus.sign', { menu_id: mn2.menu_id, signe_nom: nom('rb2'), signe_poste: 'Responsable de base', esign_pw: PW });
    go('Menu du site Sud : sortie de stock', 'rb2', 'menus.sortir', { menu_id: mn2.menu_id, sorti_nom: nom('rb2'), sorti_poste: 'Responsable de base', esign_pw: PW, lignes: mn2.lignes.map(function (l) { return { produit_id: l.produit_id, qte_sortie: l.qte_demandee, motif: '' }; }) });
  }
  // Menus des deux prochains jours : alimentent les prévisions (besoins comparés au stock et aux commandes en cours)
  go('Menu de demain (déjeuner)', 'chef1', 'menus.save', { site_id: S1, date: addDaysStr_(auj, 1), repas_type: 'DEJ', personnes: 200, plat_ids: ['DEMO-R1'] });
  go('Menu de demain (dîner)', 'chef1', 'menus.save', { site_id: S1, date: addDaysStr_(auj, 1), repas_type: 'DIN', personnes: 180, plat_ids: ['DEMO-R2'] });
  go('Menu d\'après-demain (déjeuner)', 'chef1', 'menus.save', { site_id: S1, date: addDaysStr_(auj, 2), repas_type: 'DEJ', personnes: 200, plat_ids: ['DEMO-R1'] });
  go('Prévisions : besoins déduits des menus à venir', 'rb1', 'previsions.besoins', { site_id: S1 });
  go('Prévisions : écarts entre théorique et réel', 'dop', 'previsions.ecarts', { site_id: S1 });

  // 6. Caisse du site, de la demande à la clôture (quatre signatures, dont deux électroniques)
  const cid = go('Caisse : demande d\'alimentation (signature électronique)', 'rb1', 'caisse.demander', { site_id: S1, montant: 30000, motif: 'Achats locaux de la semaine (parcours)', demandeur_nom: nom('rb1'), demandeur_poste: 'Responsable de base', esign_pw: PW });
  if (cid) {
    go('Caisse : validation par la cellule opération', 'dop', 'caisse.valider', { caisse_id: cid, montant: 25000 });
    go('Caisse : versement par le DAF', 'daf', 'caisse.verser', { caisse_id: cid, mode: 'Espèces', num_piece: 'DEMO-RECU-1', recu_nom: nom('rb1'), recu_poste: 'Responsable de base' });
    go('Caisse : confirmation de la réception des fonds (signature électronique)', 'rb1', 'caisse.confirmerReception', { caisse_id: cid, esign_pw: PW });
    go('Caisse : dépense (achat local entré en stock)', 'rb1', 'caisse.depenser', { caisse_id: cid, date: hier, fournisseur: 'Fournisseur principal', num_piece: 'DEMO-TK-1', lignes: [{ produit_id: id(P[7]), quantite: 20, prix: prix(P[7]) }, { produit_id: id(P[8]), quantite: 10, prix: prix(P[8]) }] });
    go('Caisse : demande de clôture', 'rb1', 'caisse.demanderCloture', { caisse_id: cid, justification: 'Achats de la semaine justifiés, reliquat rendu' });
    go('Caisse : validation de la clôture', 'dop', 'caisse.validerCloture', { caisse_id: cid });
  }

  // 7. Qualité : incident avec action corrective jusqu'à la clôture, réclamation client, pertes (produit et plat non servi), rapport quotidien du site Sud
  go('Incident : déclaration (signature électronique)', 'rb1', 'incidents.save', { type: 'INCIDENT', gravite: 'MAJEURE', site_id: S1, date: hier, categorie: 'Panne de matériel', description: 'Four n°2 en panne pendant le service du déjeuner', cause: 'Résistance défectueuse', client_id: '', declare_nom: nom('rb1'), declare_poste: 'Responsable de base', esign_pw: PW });
  const ib2 = go('Incidents : lecture', 'rb1', 'incidents.bootstrap');
  const inc = ib2 && ib2.incidents.filter(function (x) { return x.description.indexOf('Four n°2') === 0; })[0];
  if (inc) {
    go('Incident : action corrective', 'rb1', 'incidents.addAction', { inc_id: inc.inc_id, action: 'Remplacer la résistance du four', responsable: 'Maintenance', echeance: addDaysStr_(auj, 2), cause: 'Résistance défectueuse' });
    const ib3 = go('Incidents : relecture', 'rb1', 'incidents.bootstrap');
    const i3 = ib3 && ib3.incidents.filter(function (x) { return x.inc_id === inc.inc_id; })[0], act = i3 && (i3.actions || [])[0];
    if (act) go('Incident : action réalisée', 'rb1', 'incidents.actionFaite', { action_id: act.action_id, resultat: 'Pièce remplacée, four remis en service' });
    go('Incident : contrôle et clôture', 'dop', 'incidents.controler', { inc_id: inc.inc_id, accepte: true, note: 'Vérifié sur le service du lendemain' });
  }
  go('Réclamation client : déclaration', 'rb1', 'incidents.save', { type: 'RECLAMATION', gravite: 'MINEURE', site_id: S1, date: hier, categorie: 'Quantité insuffisante', description: 'Portions jugées légères au déjeuner', cause: '', client_id: C1, declare_nom: nom('rb1'), declare_poste: 'Responsable de base', esign_pw: PW });
  go('Pertes : un produit périmé', 'mag1', 'pertes.saisir', { site_id: S1, date: hier, lignes: [{ produit_id: id(P[9]), quantite: 1.5, motif: 'PERIME', commentaire: 'DLC dépassée' }] });
  go('Pertes : plat préparé non servi', 'chef1', 'pertes.saisir', { site_id: S1, date: hier, lignes: [{ recette_id: 'DEMO-R1', quantite: 8, motif: 'NON_SERVI', commentaire: 'Effectif du jour inférieur au prévu' }] });
  go('Rapport quotidien du site Sud : brouillon', 'rb2', 'rapportJour.save', { site_id: S2, date: hier, personnel_absent: 1, absents_detail: '1 agent de service', commentaire: 'Journée normale', actions: 'Aucune' });
  go('Rapport quotidien du site Sud : transmission (signature électronique)', 'rb2', 'rapportJour.transmettre', { site_id: S2, date: hier, personnel_absent: 1, absents_detail: '1 agent de service', commentaire: 'Journée normale', actions: 'Aucune', redige_nom: nom('rb2'), redige_poste: 'Responsable de base', esign_pw: PW });

  // 8. Attachements : jour signé par le client et le prestataire (signature électronique), puis validation du mois par la direction
  const ad = go('Attachement du jour : lecture', 'rb1', 'attclient.day', { site_id: S1, client_id: C1, date: avant });
  if (ad) {
    const sv = go('Attachement du jour : enregistrement', 'rb1', 'attclient.saveDay', { site_id: S1, client_id: C1, date: avant, obs_client: 'RAS', obs_prestataire: 'Service normal', sortie_extra: '2 plateaux supplémentaires pour la visite',
      lignes: ad.lignes.map(function (l) { return { repas_type: l.code, nombre: l.nombre, observation: '' }; }) });
    const day = go('Attachement du jour : relecture', 'rb1', 'attclient.day', { site_id: S1, client_id: C1, date: avant });
    if (day && day.att) go('Attachement du jour : signature du client et du prestataire (signature électronique)', 'rb1', 'attclient.signDay', { attc_id: day.att.attc_id, signe_client_nom: 'Karim Benali', signe_client_qualite: 'Responsable base de vie', presta_nom: nom('rb1'), presta_poste: 'Responsable de base', esign_pw: PW });
  }
  go('Attachement du mois : validation par la direction (signatures du client et du prestataire)', 'dop', 'attclient.validateMonth', { site_id: S1, client_id: C1, mois: hier.slice(0, 7), decision: 'Validé', client_signataire: 'Karim Benali', client_qualite: 'Responsable base de vie', presta_nom: nom('dop'), presta_poste: 'Directeur des opérations', esign_pw: PW });
  // 9. Autres fonctions : produit et fournisseur, achat direct puis annulation, sortie libre, annulation de validation, retour d'un bon, rapports
  const prodAjoute = go('Catalogue : ajout d\'un produit', 'achat', 'catalogue.save', { designation: 'Huile d\'olive', code: 'DEMO-NOUVEAU', categorie_id: 'AG', unite: 'KG', prix_reference: 250, seuil_alerte: 10, qte_reappro: 20, actif: true });
  if (prodAjoute) Db_.update('Catalogue_Produits', 'produit_id', typeof prodAjoute === 'string' ? prodAjoute : prodAjoute.produit_id, { code: 'DEMO-AG-046' }); // le service numérote lui-même : on marque le produit « DEMO- » pour que demoClear() le retrouve
  go('Fournisseurs : ajout d\'un fournisseur', 'achat', 'fournisseurs.save', { nom: 'Fournisseur secondaire', contact: 'DEMO-contact', telephone: '0550 00 00 00', adresse: 'Zone industrielle', delai_paiement_j: 15, actif: true });
  const ach = go('Achat direct au Magasin Central', 'achat', 'achats.save', { date: auj, type_achat: 'CENTRAL', fournisseur_id: 'DEMO-F1', num_document: 'BL-F-DEMO-5', lignes: [{ produit_id: id(P[10]), quantite: 40, prix_achat_reel: prix(P[10]) }] });
  const ach2 = go('Achat direct à annuler', 'achat', 'achats.save', { date: auj, type_achat: 'CENTRAL', fournisseur_id: 'DEMO-F1', num_document: 'BL-F-DEMO-6', lignes: [{ produit_id: id(P[11]), quantite: 5, prix_achat_reel: prix(P[11]) }] });
  if (ach2 && ach2.achat_id) go('Achat : annulation avec motif (Gérant)', 'gerant', 'achats.cancel', { achat_id: ach2.achat_id, motif: 'Doublon de saisie' });
  go('Sortie libre de stock par le magasinier', 'mag1', 'sorties.save', { site_id: S1, date: hier, lignes: [{ produit_id: id(P[9]), repas_type: 'DEJ', quantite: 1 }] });
  go('Commande de site à annuler : création', 'rb2', 'commandes.save', { site_id: S2, date_livraison: addDaysStr_(auj, 2), commentaire: 'Commande à annuler', lignes: [{ produit_id: id(P[0]), qte_demandee: 5 }] });
  const cb2 = go('Commandes : relecture', 'dop', 'commandes.bootstrap');
  const c2 = cb2 && cb2.commandes.filter(function (c) { return c.statut === 'EN_ATTENTE' && c.commentaire.indexOf('contrôle') >= 0; })[0];
  if (c2) {
    go('Commande : validation', 'dop', 'commandes.validate', { commande_id: c2.commande_id, lignes: c2.lignes.map(function (l) { return { ligne_id: l.ligne_id, qte_validee: l.qte_demandee, motif_ajustement: '' }; }) });
    go('Commande : annulation de la validation', 'dop', 'commandes.cancelValidation', { commande_id: c2.commande_id });
  }
  go('Bon de commande : création d\'un brouillon à renvoyer', 'achat', 'bonsCommande.save', { fournisseur_id: 'DEMO-F1', date: auj, commentaire: 'Bon à renvoyer', lignes: [{ produit_id: id(P[4]), quantite: 30, prix_unitaire: prix(P[4]) }] });
  const bb3 = go('Bons de commande : relecture', 'achat', 'bonsCommande.bootstrap');
  const brv = bb3 && bb3.bons.filter(function (b) { return b.commentaire && b.commentaire.indexOf('Bon à renvoyer') === 0; })[0];
  if (brv) {
    go('Bon : soumission', 'achat', 'bonsCommande.submit', { bc_id: brv.bc_id });
    go('Bon : renvoi à l\'acheteur avec motif', 'dop', 'bonsCommande.returnBc', { bc_id: brv.bc_id, motif: 'Quantité à revoir' });
  }
  // Tous les rapports de la direction, puis ouverture d'un document de chaque type et vérification d'une signature électronique
  const rc = go('Rapports : catalogue', 'dop', 'rapports.bootstrap');
  if (rc) {
    let ok = 0; const bad = [], refs = {};
    rc.rapports.forEach(function (r) {
      const out = apiCall(tok.dop, 'rapports.run', { rapport: r.id, du: addDaysStr_(auj, -30), au: auj });
      if (out.ok) { ok++; (out.data.refs || []).forEach(function (x) { const t = String(x).split(':')[0]; if (!refs[t]) refs[t] = x; }); } else bad.push(r.libelle + ' (' + out.error + ')');
    });
    DEMO_ETAPES_.push(bad.length ? { ok: false, libelle: 'Rapports exécutés', erreur: bad.join(' ; ') } : { ok: true, libelle: ok + ' rapports exécutés' });
    Object.keys(refs).forEach(function (t) { go('Rapports : ouverture d\'un document « ' + t + ' »', 'dop', 'rapports.document', { ref: refs[t] }); });
  }
  const sg = Db_.all('Signatures')[0];
  if (sg) go('Signature électronique : vérification du code ' + sg.code, 'dop', 'signature.verifier', { code: sg.code });
  go('Stock global : central et sites', 'dop', 'magasin.global', {});
  go('Tableau de bord financier : lecture', 'daf', 'dashboard.summary', {});
  return DEMO_ETAPES_;
}
