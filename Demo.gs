/**
 * Demo.gs — Données de démonstration pour tester l'application de bout en bout, puis les effacer.
 *
 *   demoData()   crée 2 sites, 2 clients, du personnel, 8 comptes (un par rôle), des recettes, du stock, des effectifs, des menus, un attachement signé,
 *                une commande, une caisse alimentée, des incidents, une perte et un rapport quotidien transmis. Utilise les produits DÉJÀ présents dans le catalogue.
 *   demoClear()  efface TOUT ce qui a été créé par demoData() (et ce que vous avez saisi sur les bases de démonstration), sans toucher au reste.
 *
 * Toutes les lignes de démonstration portent un identifiant « DEMO-… » (ou sont rattachées à un site « DEMO-… ») : c'est ce qui permet de les retrouver.
 * Mot de passe de tous les comptes de démonstration : Demo@2026 (identifiants demo.dop, demo.superviseur, demo.achat, demo.daf, demo.rb1, demo.chef1, demo.mag1, demo.rb2).
 */
const DEMO_PW_ = 'Demo@2026';

// Mini-catalogue neutre créé par demoData() quand le catalogue est vide (ex. après « Réinitialiser tout ») : code, désignation, famille, unité, prix de référence (DA). Tout porte le préfixe DEMO- : demoClear() l'efface.
const DEMO_CATALOGUE_ = [
  ['VP-001', 'Poulet entier', 'VP', 'KG', 650], ['VP-002', 'Bœuf haché', 'VP', 'KG', 1100], ['VP-003', 'Filet de poisson blanc', 'VP', 'KG', 1400], ['VP-004', 'Escalope de dinde', 'VP', 'KG', 950],
  ['VP-005', 'Saucisse', 'VP', 'KG', 800], ['AG-001', 'Riz long', 'AG', 'KG', 160], ['AG-002', 'Pâtes', 'AG', 'KG', 140], ['AG-003', 'Farine', 'AG', 'KG', 90],
  ['AG-004', 'Huile de tournesol', 'AG', 'L', 240], ['AG-005', 'Sucre', 'AG', 'KG', 110], ['AG-006', 'Sel fin', 'AG', 'KG', 50], ['AG-007', 'Lentilles', 'AG', 'KG', 220],
  ['AG-008', 'Pois chiches', 'AG', 'KG', 250], ['AG-009', 'Concentré de tomate', 'AG', 'BTE', 180], ['AG-010', 'Semoule', 'AG', 'KG', 130], ['AG-011', 'Café', 'AG', 'KG', 1200],
  ['AG-012', 'Thé', 'AG', 'BTE', 320], ['FL-001', 'Pommes de terre', 'FL', 'KG', 80], ['FL-002', 'Carottes', 'FL', 'KG', 90], ['FL-003', 'Oignons', 'FL', 'KG', 80],
  ['FL-004', 'Tomates', 'FL', 'KG', 180], ['FL-005', 'Courgettes', 'FL', 'KG', 170], ['FL-006', 'Salade verte', 'FL', 'U', 90], ['FL-007', 'Pommes', 'FL', 'KG', 190],
  ['FL-008', 'Bananes', 'FL', 'KG', 170], ['FL-009', 'Oranges', 'FL', 'KG', 160], ['FL-010', 'Poivrons', 'FL', 'KG', 260], ['FL-011', 'Ail', 'FL', 'KG', 600],
  ['FL-012', 'Persil', 'FL', 'BOT', 70], ['BOF-001', 'Lait', 'BOF', 'L', 100], ['BOF-002', 'Œufs', 'BOF', 'U', 25], ['BOF-003', 'Beurre', 'BOF', 'KG', 850],
  ['BOF-004', 'Yaourt nature', 'BOF', 'U', 35], ['BOF-005', 'Fromage râpé', 'BOF', 'KG', 900], ['BOF-006', 'Crème fraîche', 'BOF', 'L', 400], ['BOI-001', 'Eau minérale 1,5 L', 'BOI', 'BTL', 40],
  ['BOI-002', 'Eau minérale 0,5 L', 'BOI', 'BTL', 25], ['BOI-003', 'Jus d\'orange', 'BOI', 'L', 190], ['BOI-004', 'Boisson gazeuse', 'BOI', 'BTL', 80], ['PDE-001', 'Liquide vaisselle', 'PDE', 'BID', 500],
  ['PDE-002', 'Désinfectant sols', 'PDE', 'BID', 900], ['PDE-003', 'Sacs poubelle', 'PDE', 'ROU', 300], ['PDE-004', 'Gants jetables', 'PDE', 'BTE', 450], ['PDE-005', 'Papier essuie-tout', 'PDE', 'ROU', 220],
  ['PDE-006', 'Éponges', 'PDE', 'PQT', 200]
];
function demoCatalogue_() {
  const cats = {}; Db_.all('Categories').forEach(function (c) { cats[c.categorie_id] = true; });
  Db_.insertMany('Catalogue_Produits', DEMO_CATALOGUE_.filter(function (r) { return cats[r[2]]; }).map(function (r, i) {
    return { produit_id: 'DEMO-P' + String(i + 1).padStart(3, '0'), code: 'DEMO-' + r[0], designation: r[1], designation_ar: '', categorie_id: r[2], sous_categorie: '', conservation: '', unite: r[3], conditionnement: '', grammage_ref_g: '',
      prix_reference: r[4], seuil_alerte: (r[0] === 'VP-001' || r[0] === 'AG-001') ? 250 : '', qte_reappro: '', actif: true };
  }));
}

function demoData() {
  ownerOnly_();
  ensureAttSheets_();
  ensureColumns_('Commandes', ['date_livraison']);
  if (Db_.find('Sites', function (x) { return x.site_id === 'DEMO-S1'; })) { Logger.log('Les données de démonstration existent déjà : lancez demoClear() pour les effacer.'); return; }
  ensureCatalogue_();
  if (Db_.all('Catalogue_Produits').filter(function (p) { return toBool_(p.actif); }).length < 6) demoCatalogue_(); // catalogue vide : mini-catalogue neutre de démonstration
  const prods = Db_.all('Catalogue_Produits').filter(function (p) { return toBool_(p.actif); });
  const P = prods.slice(0, 12), pu = function (p) { return Number(p.prix_reference) > 0 ? Number(p.prix_reference) : 100; };
  const hier = addDaysStr_(today_(), -1), avant = addDaysStr_(today_(), -2), ins = function (n, o) { Db_.insert(n, o); }, D = 'DEMO-';

  // Sites, clients, effectifs contractuels, personnel
  [['S1', 'NORD', 'Base Nord'], ['S2', 'SUD', 'Base Sud']].forEach(function (x) { ins('Sites', { site_id: D + x[0], code: x[1], nom: x[2], adresse: 'Zone industrielle', client_nom: 'Client A', contrat_id: '', objectif_prj: 450, taux_majoration: '', actif: true, created_at: now_() }); });
  ins('Clients', { client_id: D + 'C1', nom: 'Client A', contact: '', telephone: '', adresse: '', actif: true }); ins('Clients', { client_id: D + 'C2', nom: 'Client B', contact: '', telephone: '', adresse: '', actif: true });
  [['S1', 'C1', true], ['S2', 'C1', true], ['S2', 'C2', false]].forEach(function (l, i) { ins('Site_Clients', { id: D + 'SC' + i, site_id: D + l[0], client_id: D + l[1], principal: l[2] }); });
  [['S1', 'C1', 'PDJ', 120], ['S1', 'C1', 'DEJ', 200], ['S1', 'C1', 'DIN', 180], ['S2', 'C1', 'DEJ', 150], ['S2', 'C2', 'DEJ', 80], ['S2', 'C1', 'DIN', 100]].forEach(function (e, i) { ins('Effectifs_Contrat', { id: D + 'EC' + i, site_id: D + e[0], client_id: D + e[1], repas_type: e[2], effectif: e[3] }); });
  [['S1', 'Martin', 'Claire', 'Responsable de base'], ['S1', 'Durand', 'Paul', 'Chef de cuisine'], ['S1', 'Bernard', 'Sam', 'Magasinier'], ['S2', 'Petit', 'Camille', 'Responsable de base'], ['S2', 'Roux', 'Alex', 'Chef de cuisine']]
    .forEach(function (x, i) { ins('Personnel_Site', { personnel_id: D + 'PS' + i, site_id: D + x[0], nom: x[1], prenom: x[2], fonction: x[3], est_signataire: true, actif: true, user_id: [D + 'U4', D + 'U5', D + 'U6', D + 'U7', ''][i] }); });

  // Comptes : un par rôle, mêmes droits que les modèles du Gérant
  const salt = Utilities.getUuid(), hash = Auth_.hash_(DEMO_PW_, salt);
  [['dop', 'OPERATIONS', 'Directeur des opérations', ''], ['superviseur', 'SUPERVISEUR', 'Superviseur', ''], ['achat', 'ACHAT', 'Acheteur', ''], ['daf', 'DAF', 'Directeur financier', ''], ['rb1', 'INTENDANT', 'Responsable site Nord', 'S1'],
    ['chef1', 'CHEF', 'Chef cuisine Nord', 'S1'], ['mag1', 'MAGASINIER', 'Magasinier Nord', 'S1'], ['rb2', 'INTENDANT', 'Responsable site Sud', 'S2']].forEach(function (u, i) {
    const uid = D + 'U' + i, def = ROLE_DEFAULTS_[u[1]];
    ins('Users', { user_id: uid, login: 'demo.' + u[0], nom: ({ 0: 'Haddad', 1: 'Meziane', 2: 'Benali', 3: 'Cherif', 4: 'Martin', 5: 'Durand', 6: 'Bernard', 7: 'Petit' })[i], prenom: ({ 0: 'Samir', 1: 'Lynda', 2: 'Karim', 3: 'Nadia', 4: 'Claire', 5: 'Paul', 6: 'Sam', 7: 'Camille' })[i], email: '', role: u[1], password_hash: hash, salt: salt, actif: true, must_change_pw: false, last_login: '', created_at: now_(), created_by: 'demo' });
    if (u[3]) ins('User_Sites', { id: D + 'US' + i, user_id: uid, site_id: D + u[3] });
    def.edit.forEach(function (c, k) { ins('Permissions', { perm_id: D + 'PE' + i + '-' + k, user_id: uid, module_code: c, can_view: true, can_edit: true }); });
    def.view.forEach(function (c, k) { ins('Permissions', { perm_id: D + 'PV' + i + '-' + k, user_id: uid, module_code: c, can_view: true, can_edit: false }); });
  });

  // Fournisseurs, achat au Magasin Central, expédition vers les deux bases (stock de départ)
  ins('Fournisseurs', { fournisseur_id: D + 'F1', nom: 'Fournisseur principal', contact: '', telephone: '', adresse: '', delai_paiement_j: 30, actif: true });
  ins('Achats', { achat_id: D + 'ACH1', date: avant, fournisseur_id: D + 'F1', num_document: 'DEMO-FA-001', type_achat: 'CENTRAL', site_id: '', total: round2_(P.reduce(function (t, p) { return t + pu(p) * 400; }, 0)), statut_reglement: 'A_TERME', created_by: D + 'U0' });
  P.forEach(function (p, i) {
    ins('Achats_Lignes', { ligne_id: D + 'AL' + i, achat_id: D + 'ACH1', produit_id: p.produit_id, quantite: 400, prix_achat_reel: pu(p), montant: pu(p) * 400 });
    ins('Mouvements_Stock', { mvt_id: D + 'M-A' + i, date: avant, lieu_type: 'CENTRAL', site_id: '', produit_id: p.produit_id, type_mvt: 'ACHAT', quantite: 400, prix_unitaire: pu(p), montant: pu(p) * 400, repas_type: '', doc_type: 'ACHAT', doc_id: D + 'ACH1' });
    ['S1', 'S2'].forEach(function (sid) {
      ins('Mouvements_Stock', { mvt_id: D + 'M-D' + sid + i, date: avant, lieu_type: 'CENTRAL', site_id: D + sid, produit_id: p.produit_id, type_mvt: 'SORTIE_DISPATCH', quantite: -100, prix_unitaire: pu(p), montant: -100 * pu(p), repas_type: '', doc_type: 'DEMO', doc_id: D + 'BL-' + sid });
      ins('Mouvements_Stock', { mvt_id: D + 'M-R' + sid + i, date: avant, lieu_type: 'SITE', site_id: D + sid, produit_id: p.produit_id, type_mvt: 'RECEPTION', quantite: 100, prix_unitaire: pu(p), montant: 100 * pu(p), repas_type: '', doc_type: 'DEMO', doc_id: D + 'BL-' + sid });
    });
  });
  ins('Reglements', { reglement_id: D + 'REG1', achat_id: D + 'ACH1', date: avant, montant: round2_(P.reduce(function (t, p) { return t + pu(p) * 400; }, 0)), echeance: addDaysStr_(avant, 30), statut: 'PREVU' });

  // Effectifs d'aujourd'hui et des 2 derniers jours (prévus / préparés / servis / facturés)
  [[hier, 200, 195], [avant, 200, 198], [today_(), 200, 196]].forEach(function (j, i) {
    [['PDJ', 120, 118], ['DEJ', j[1], j[2]], ['DIN', 180, 176]].forEach(function (r, k) { ins('Effectifs_Journaliers', { eff_id: D + 'EF' + i + k, date: j[0], site_id: D + 'S1', client_id: D + 'C1', repas_type: r[0], prevus: r[1], prepares: r[2], servis: r[2], factures: r[2], saisi_par: D + 'U4', updated_at: now_() }); });
  });

  // Recettes et menus (hier : sorti ; aujourd'hui : brouillon)
  const rec = [['R1', 'Couscous au poulet', P.slice(0, 3)], ['R2', 'Gratin de légumes', P.slice(3, 6)]];
  rec.forEach(function (r) { ins('Recettes', { recette_id: D + r[0], nom: r[1], nom_ar: '', categorie: 'Plat', base_personnes: 100, actif: true, note: '', created_by: D + 'U0', updated_at: now_() }); r[2].forEach(function (p, k) { ins('Recettes_Lignes', { ligne_id: D + r[0] + 'L' + k, recette_id: D + r[0], produit_id: p.produit_id, quantite: 10 + k * 2 }); }); });
  ins('Menus', { menu_id: D + 'MN1', numero: 'BS-DEMO-001', site_id: D + 'S1', date: hier, repas_type: 'DEJ', personnes: 195, statut: 'SORTI', cree_par: D + 'U5', date_creation: avant, signe_par: D + 'U5', date_signature: hier, sorti_par: D + 'U4', date_sortie: hier, updated_at: now_(), signe_nom: 'Paul Durand', signe_poste: 'Chef de cuisine', sorti_nom: 'Sam Bernard', sorti_poste: 'Magasinier' });
  ins('Menus_Plats', { id: D + 'MP1', menu_id: D + 'MN1', recette_id: D + 'R1' });
  P.slice(0, 3).forEach(function (p, k) { const q = round2_((10 + k * 2) * 195 / 100); ins('Menus_Lignes', { ligne_id: D + 'ML' + k, menu_id: D + 'MN1', produit_id: p.produit_id, qte_theorique: q, qte_demandee: q, qte_sortie: q, pu: pu(p), motif: '' });
    ins('Mouvements_Stock', { mvt_id: D + 'M-S' + k, date: hier, lieu_type: 'SITE', site_id: D + 'S1', produit_id: p.produit_id, type_mvt: 'SORTIE_CONSO', quantite: -q, prix_unitaire: pu(p), montant: -round2_(q * pu(p)), repas_type: 'DEJ', doc_type: 'BON_SORTIE', doc_id: D + 'MN1' }); });
  ins('Menus', { menu_id: D + 'MN2', numero: '', site_id: D + 'S1', date: today_(), repas_type: 'DEJ', personnes: 200, statut: 'BROUILLON', cree_par: D + 'U5', date_creation: hier, signe_par: '', date_signature: '', sorti_par: '', date_sortie: '', updated_at: now_() });
  ins('Menus_Plats', { id: D + 'MP2', menu_id: D + 'MN2', recette_id: D + 'R2' });
  P.slice(3, 6).forEach(function (p, k) { const q = round2_((10 + k * 2) * 200 / 100); ins('Menus_Lignes', { ligne_id: D + 'ML2' + k, menu_id: D + 'MN2', produit_id: p.produit_id, qte_theorique: q, qte_demandee: q, qte_sortie: '', pu: '', motif: '' }); });

  // Attachement journalier signé d'hier (deux signataires nominatifs)
  ins('Att_Client_Jours', { attc_id: D + 'AT1', date: hier, site_id: D + 'S1', client_id: D + 'C1', statut: 'SIGNE', obs_client: '', obs_prestataire: '', sortie_extra: '', signe_client_nom: 'Représentant du client', date_signature: hier, signe_par: D + 'U4', cree_par: D + 'U4', updated_at: now_(),
    signe_client_qualite: 'Responsable base de vie', presta_nom: 'Claire Martin', presta_poste: 'Responsable de base' });
  [['PDJ', 118, 350], ['DEJ', 195, 900], ['DIN', 176, 800]].forEach(function (l, k) {
    ins('Tarifs_Repas', { tarif_id: D + 'TR' + k, site_id: D + 'S1', client_id: D + 'C1', repas_type: l[0], prix_vente: l[2] });
    ins('Att_Client_Lignes', { ligne_id: D + 'ATL' + k, attc_id: D + 'AT1', repas_type: l[0], nombre: l[1], prix_unitaire: l[2], montant: l[1] * l[2], observation: '' });
  });

  // Commande du site en attente, caisse alimentée avec une dépense, incidents, perte, rapport quotidien
  ins('Commandes', { commande_id: D + 'CMD1', numero: 'CMD-DEMO-01', site_id: D + 'S1', date: today_(), statut: 'EN_ATTENTE', demandeur_id: D + 'U4', valide_par: '', date_validation: '', commentaire: 'Commande de démonstration', date_livraison: addDaysStr_(today_(), 2) });
  P.slice(6, 9).forEach(function (p, k) { ins('Commandes_Lignes', { ligne_id: D + 'CL' + k, commande_id: D + 'CMD1', produit_id: p.produit_id, qte_demandee: 20, qte_validee: '', stock_site: 30, motif_ajustement: '' }); });
  ins('Caisse_Demandes', { caisse_id: D + 'CA1', numero: 'CAI-DEMO-001', site_id: D + 'S1', date: avant, statut: 'ALIMENTEE', montant_demande: 20000, motif: 'Achats locaux de la semaine', demandeur_id: D + 'U4', demandeur_nom: 'Claire Martin', demandeur_poste: 'Responsable de base', montant_valide: 15000, valide_par: D + 'U0', date_validation: avant,
    motif_rejet: '', montant_verse: 15000, verse_par: D + 'U3', date_versement: avant, mode_versement: 'Espèces', num_piece: 'DEMO-R1', recu_nom: 'Claire Martin', recu_poste: 'Responsable de base', reliquat_restitue: '', justification: '', cloture_demandee_par: '', date_demande_cloture: '', cloture_par: '', date_cloture: '', created_at: now_() });
  ins('Caisse_Demandes', { caisse_id: D + 'CA2', numero: 'CAI-DEMO-002', site_id: D + 'S2', date: hier, statut: 'DEMANDEE', montant_demande: 10000, motif: 'Dépannage légumes frais', demandeur_id: D + 'U7', demandeur_nom: 'Camille Petit', demandeur_poste: 'Responsable de base', montant_valide: '', valide_par: '', date_validation: '', motif_rejet: '', montant_verse: '', verse_par: '', date_versement: '', mode_versement: '', num_piece: '', recu_nom: '', recu_poste: '',
    reliquat_restitue: '', justification: '', cloture_demandee_par: '', date_demande_cloture: '', cloture_par: '', date_cloture: '', created_at: now_() });
  const dp = P[9], tot = round2_(10 * pu(dp));
  ins('Achats', { achat_id: D + 'ACH2', date: hier, fournisseur_id: D + 'F1', num_document: 'DEMO-T-01', type_achat: 'LOCAL', site_id: D + 'S1', total: tot, statut_reglement: 'PAYE', created_by: D + 'U4' });
  ins('Achats_Lignes', { ligne_id: D + 'AL2', achat_id: D + 'ACH2', produit_id: dp.produit_id, quantite: 10, prix_achat_reel: pu(dp), montant: tot });
  ins('Mouvements_Stock', { mvt_id: D + 'M-L1', date: hier, lieu_type: 'SITE', site_id: D + 'S1', produit_id: dp.produit_id, type_mvt: 'ACHAT_LOCAL', quantite: 10, prix_unitaire: pu(dp), montant: tot, repas_type: '', doc_type: 'ACHAT', doc_id: D + 'ACH2' });
  ins('Reglements', { reglement_id: D + 'REG2', achat_id: D + 'ACH2', date: hier, montant: tot, mode_paiement: 'Espèces', num_piece: 'CAI-DEMO-001', statut: 'PAYE', saisi_par: D + 'U4' });
  ins('Caisse_Depenses', { dep_id: D + 'DEP1', caisse_id: D + 'CA1', site_id: D + 'S1', date: hier, fournisseur_id: D + 'F1', fournisseur_nom: 'Fournisseur principal', num_piece: 'DEMO-T-01', achat_id: D + 'ACH2', total: tot, statut: 'VALIDE', resume: dp.designation + ' × 10', saisi_par: D + 'U4', created_at: now_() });
  ins('Incidents', { inc_id: D + 'INC1', numero: 'INC-DEMO-001', type: 'INCIDENT', site_id: D + 'S1', date: avant, categorie: 'Rupture de produit', gravite: 'MAJEURE', description: 'Rupture de ' + P[0].designation + ' au déjeuner', client_id: '', client_nom: '', declare_par: D + 'U4', declare_nom: 'Claire Martin', declare_poste: 'Responsable de base', statut: 'EN_COURS', cause: 'Stock minimum mal défini', controle_note: '', clos_par: '', date_cloture: '', motif_renvoi: '', created_at: now_() });
  ins('Incidents_Actions', { action_id: D + 'ACT1', inc_id: D + 'INC1', action: 'Réviser le seuil de stock minimum', responsable: 'Magasinier', echeance: hier, statut: 'A_FAIRE', date_faite: '', resultat: '', created_at: now_() });
  ins('Incidents', { inc_id: D + 'INC2', numero: 'REC-DEMO-002', type: 'RECLAMATION', site_id: D + 'S1', date: avant, categorie: 'Quantité insuffisante', gravite: 'MINEURE', description: 'Portions jugées légères au dîner', client_id: D + 'C1', client_nom: 'Client A', declare_par: D + 'U4', declare_nom: 'Claire Martin', declare_poste: 'Responsable de base', statut: 'CLOS', cause: 'Grammage non respecté', controle_note: 'Vérifié sur le service du lendemain', clos_par: D + 'U1', date_cloture: hier, motif_renvoi: '', created_at: now_() });
  ins('Incidents_Actions', { action_id: D + 'ACT2', inc_id: D + 'INC2', action: 'Rappel des grammages à l\'équipe', responsable: 'Chef de cuisine', echeance: hier, statut: 'FAITE', date_faite: hier, resultat: 'Équipe briefée', created_at: now_() });
  const pp = P[2], pq = 2;
  ins('Pertes', { perte_id: D + 'PT1', date: hier, site_id: D + 'S1', produit_id: pp.produit_id, quantite: pq, motif: 'PERIME', commentaire: 'DLC dépassée', pu: pu(pp), montant: round2_(pq * pu(pp)), saisi_par: D + 'U6', created_at: now_() });
  ins('Mouvements_Stock', { mvt_id: D + 'M-P1', date: hier, lieu_type: 'SITE', site_id: D + 'S1', produit_id: pp.produit_id, type_mvt: 'SORTIE_CONSO', quantite: -pq, prix_unitaire: pu(pp), montant: -round2_(pq * pu(pp)), repas_type: '', doc_type: 'PERTE', doc_id: D + 'PT1' });
  const pcost = Pertes_.coutPortion_(D + 'R1', Stock_.positions(), (function () { const m = {}; prods.forEach(function (x) { m[x.produit_id] = x; }); return m; })()) || 0;
  ins('Pertes', { perte_id: D + 'PT2', date: hier, site_id: D + 'S1', produit_id: '', recette_id: D + 'R1', quantite: 12, motif: 'NON_SERVI', commentaire: 'Effectif du jour inférieur au prévu', pu: pcost, montant: round2_(12 * pcost), saisi_par: D + 'U6', created_at: now_() });
  // Compte de démonstration en un clic : identifiant « demo », mot de passe « demo », droits complets (Gérant). À n'utiliser que sur une instance de démonstration.
  const sd = Utilities.getUuid();
  ins('Users', { user_id: D + 'UADM', login: 'demo', nom: 'Hadj', prenom: 'Yacine', email: '', role: 'ADMIN', password_hash: Auth_.hash_('demo', sd), salt: sd, actif: true, must_change_pw: false, last_login: '', created_at: now_(), created_by: 'demo' });
  if (!Db_.update('Parametres', 'cle', 'DEMO_ONECLICK', { valeur: '1' })) Db_.insert('Parametres', { cle: 'DEMO_ONECLICK', valeur: '1', type: 'text', groupe: 'Démonstration', libelle: 'Bouton « Démonstration en un clic » sur la page de connexion (1 = oui)' });
  try { const e0 = Db_.all('Entreprise')[0]; if (!e0) Db_.insert('Entreprise', { ent_id: 'ENT', raison_sociale: 'Société Démo', raison_sociale_ar: 'شركة تجريبية', devise: 'DZD' }); else Db_.update('Entreprise', 'ent_id', e0.ent_id, { raison_sociale: 'Société Démo', raison_sociale_ar: 'شركة تجريبية', adresse: 'Zone d\'activités, Rouïba, Alger', telephone: '023 00 00 00', email: 'contact@societe-demo.example', rc: '00/00-0000000 B 00', identifiant_fiscal: '000000000000000', article_imposition: '00000000000' }); } catch (e) { /* onglet absent */ } // instance de démonstration : société fictive
  ins('Rapports_Jour', { rj_id: D + 'RJ1', site_id: D + 'S1', date: hier, statut: 'TRANSMIS', personnel_absent: 2, absents_detail: '2 agents de service', commentaire: 'Journée normale', actions: 'Seuil de stock à réviser', redige_nom: 'Claire Martin', redige_poste: 'Responsable de base', transmis_par: D + 'U4', date_transmission: now_(),
    snapshot_json: JSON.stringify(RapportJour_.auto_(D + 'S1', hier)), created_at: now_(), updated_at: now_() });
  try { demoParcours_(); } catch (e) { Logger.log('Parcours de démonstration interrompu : ' + e.message); }
  demoEtapes();
  Logger.log('Démonstration créée : 2 sites (Base Nord, Base Sud), 8 comptes demo.* (mot de passe ' + DEMO_PW_ + '), puis un parcours complet exécuté avec les vrais services (commande, livraison, réception, bons de commande, paiements, inventaire, cession, menus, caisse, incidents, pertes, attachements, signatures électroniques). Effacez avec demoClear().');
}

// Colonnes qui rattachent une ligne à son parent : une ligne dont le parent a été effacé part avec lui (les lignes créées par le parcours de démonstration
// portent des identifiants générés, sans « DEMO- », mais dépendent d'une commande, d'un achat, d'un bon… qui, eux, sont rattachés à un site ou un compte DEMO-)
const DEMO_LIENS_ = { Achats_Lignes: ['achat_id'], Reglements: ['achat_id'], Commandes_Lignes: ['commande_id'], Demandes_Achat: ['commande_id'], Demandes_Achat_Lignes: ['demande_id'], Livraisons: ['commande_id'],
  Livraisons_Lignes: ['bl_id'], Receptions: ['bl_id'], Receptions_Lignes: ['reception_id'], Bons_Anomalies: ['reception_id'], Bons_Anomalies_Lignes: ['bon_id'], Inventaires_Lignes: ['inventaire_id'],
  Cessions_Lignes: ['cession_id'], Menus_Lignes: ['menu_id'], Menus_Plats: ['menu_id'], Att_Client_Lignes: ['attc_id'], Recettes_Lignes: ['recette_id'], Incidents_Actions: ['inc_id'],
  Caisse_Depenses: ['caisse_id'], Bons_Commande_Lignes: ['bc_id'], Bons_Commande_Sources: ['bc_id', 'demande_id'], Bons_Commande_Receptions: ['bc_id', 'achat_id'], Signatures: ['doc_id'], Mouvements_Stock: ['doc_id'], Audit_Log: ['entite_id'] };

// Efface toute ligne qui porte un identifiant « DEMO-… » dans n'importe quel champ, puis les lignes qui en dépendent (données créées par demoData() et saisies ensuite sur les bases de démonstration)
function demoClear() {
  ownerOnly_();
  let total = 0; const gone = {}, noms = Object.keys(SCHEMA_);
  const premier = function (name) { return SCHEMA_[name].split(',')[0]; };
  noms.forEach(function (name) {
    const idc = premier(name); let n = 0;
    try {
      Db_.replace(name, function (o) { const hit = Object.keys(o).some(function (k) { return typeof o[k] === 'string' && o[k].indexOf('DEMO-') === 0; }); if (hit) { n++; if (o[idc]) gone[o[idc]] = true; } return hit; }, []);
    } catch (e) { return; }
    total += n;
  });
  for (let passe = 0; passe < 5; passe++) { // dépendances en cascade (bon → lignes → mouvements…)
    let nouveau = 0;
    Object.keys(DEMO_LIENS_).forEach(function (name) {
      const idc = premier(name), cols = DEMO_LIENS_[name];
      try {
        Db_.replace(name, function (o) { const hit = cols.some(function (c) { return o[c] && gone[o[c]]; }); if (hit) { nouveau++; if (o[idc]) gone[o[idc]] = true; } return hit; }, []);
      } catch (e) { /* onglet absent */ }
    });
    total += nouveau; if (!nouveau) break;
  }
  try { Db_.replace('Parametres', function (o) { return o.cle === 'DEMO_ONECLICK'; }, []); } catch (e) { /* absent */ }
  Logger.log('Démonstration effacée : ' + total + ' ligne(s). Vos sites, comptes, catalogue et paramètres réels n\'ont pas été touchés.');
}

// ─────────────── Démonstration en un clic : remise à zéro chaque nuit ───────────────
// Fonction de déclencheur (nom terminé par « _ » : non appelable par un visiteur). Efface puis recrée la démonstration, dates relatives à aujourd'hui.
// Ne fait rien si le repère DEMO_ONECLICK est absent : jamais sur une installation réelle.
let DEMO_AUTO_ = false;
function demoNuit_() {
  if (!Db_.find('Parametres', function (x) { return x.cle === 'DEMO_ONECLICK' && String(x.valeur) === '1'; })) return;
  DEMO_AUTO_ = true;
  try { demoClear(); demoData(); } finally { DEMO_AUTO_ = false; }
}
// À lancer UNE fois par le propriétaire, sur l'instance de démonstration : crée la démonstration et programme la remise à zéro de 3 h – 4 h.
function installerDemoUnClic() {
  ownerOnly_();
  ScriptApp.getProjectTriggers().forEach(function (t) { if (t.getHandlerFunction() === 'demoNuit_') ScriptApp.deleteTrigger(t); });
  ScriptApp.newTrigger('demoNuit_').timeBased().everyDays(1).atHour(3).create();
  demoData();
  Logger.log('Démonstration en un clic prête : identifiant demo / mot de passe demo. Remise à zéro chaque nuit vers 3 h.');
}
