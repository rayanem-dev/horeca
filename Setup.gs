/**
 * Setup.gs — Initialisation de la base. À exécuter UNE fois depuis l'éditeur : setup()
 * Crée les onglets (schéma complet, modules 1 à 5), les données de départ et le compte « admin ».
 */
// Unités de gestion (code court, libellé) : celles des fiches d'inventaire et de commande de l'entreprise
const UNITES_ = [['KG', 'Kilogramme'], ['G', 'Gramme'], ['L', 'Litre'], ['U', 'Unité'], ['BTE', 'Boîte'], ['PQT', 'Paquet'], ['CRT', 'Carton'],
  ['BOT', 'Botte'], ['BID', 'Bidon'], ['FRD', 'Fardeau'], ['PLT', 'Plateau'], ['BAR', 'Barre'], ['BTL', 'Bouteille'], ['SAC', 'Sachet'], ['ROU', 'Rouleau']];
const SCHEMA_ = {
  "Entreprise": 'ent_id,raison_sociale,raison_sociale_ar,adresse,telephone,fax,mobile,email,identifiant_fiscal,rc,article_imposition,devise,logo_file_id,entete_document,updated_at',
  "Parametres": 'cle,valeur,type,groupe,libelle',
  "Sites": 'site_id,code,nom,adresse,client_nom,contrat_id,objectif_prj,taux_majoration,actif,created_at',
  "Contrats": 'contrat_id,client_nom,libelle,date_debut,date_fin,mode_facturation,actif',
  "Personnel_Site": 'personnel_id,site_id,nom,prenom,fonction,est_signataire,actif,user_id',
  "Users": 'user_id,login,nom,prenom,email,role,password_hash,salt,actif,must_change_pw,last_login,created_at,created_by',
  "User_Sites": 'id,user_id,site_id',
  "Modules": 'code,libelle,type,groupe,ordre,admin_only,actif',
  "Permissions": 'perm_id,user_id,module_code,can_view,can_edit',
  "Roles_Defaut": 'id,role,module_code,can_view,can_edit',
  "Audit_Log": 'log_id,ts,user_id,action,entite,entite_id,detail',
  "Categories": 'categorie_id,code,libelle,groupe_cout,ordre,actif',
  "Unites": 'code,libelle',
  "Catalogue_Produits": 'produit_id,code,designation,categorie_id,sous_categorie,conservation,unite,conditionnement,grammage_ref_g,prix_reference,actif,seuil_alerte,qte_reappro,designation_ar',
  "Fournisseurs": 'fournisseur_id,nom,contact,telephone,adresse,delai_paiement_j,actif',
  "Achats": 'achat_id,date,fournisseur_id,num_document,type_achat,site_id,total,statut_reglement,created_by',
  "Achats_Lignes": 'ligne_id,achat_id,produit_id,quantite,prix_achat_reel,montant',
  "Reglements": 'reglement_id,achat_id,date,montant,mode_paiement,num_piece,echeance,statut,saisi_par',
  "Mouvements_Stock": 'mvt_id,date,lieu_type,site_id,produit_id,type_mvt,quantite,prix_unitaire,montant,repas_type,doc_type,doc_id',
  "Commandes": 'commande_id,numero,site_id,date,statut,demandeur_id,valide_par,date_validation,commentaire,date_livraison',
  "Commandes_Lignes": 'ligne_id,commande_id,produit_id,qte_demandee,qte_validee,stock_site,motif_ajustement',
  "Livraisons": 'bl_id,numero,date,site_id,commande_id,taux_majoration,total_achat,total_majore,statut',
  "Livraisons_Lignes": 'ligne_id,bl_id,produit_id,quantite,pu_achat,pu_majore,montant',
  "Demandes_Achat": 'demande_id,numero,commande_id,site_id,date,statut,approuve_par,date_approbation,motif_rejet',
  "Demandes_Achat_Lignes": 'ligne_id,demande_id,produit_id,quantite',
  "Regles_Fournisseur": 'regle_id,portee,cible_id,fournisseur_id,actif',
  "Bons_Commande": 'bc_id,numero,date,fournisseur_id,famille_id,statut,commentaire,date_envoi,achat_id,created_by,updated_at,soumis_par,date_soumission,valide_ops_par,date_valide_ops,montant_valide,gerant_requis,approuve_gerant_par,date_approbation_gerant,motif_rejet,rejete_par',
  "Bons_Commande_Lignes": 'ligne_id,bc_id,produit_id,quantite,prix_unitaire,qte_recue',
  "Bons_Commande_Sources": 'source_id,bc_id,demande_id,ligne_demande_id,produit_id,site_id,quantite',
  "Bons_Commande_Receptions": 'rec_id,bc_id,date,achat_id,num_document,total',
  "Receptions": 'reception_id,bl_id,site_id,date,receptionnaire_id,statut,commentaire',
  "Receptions_Lignes": 'ligne_id,reception_id,produit_id,qte_livree,qte_recue,qte_conforme,anomalie',
  "Bons_Anomalies": 'bon_id,type,numero,date,site_id,reception_id,motif,statut,total',
  "Bons_Anomalies_Lignes": 'ligne_id,bon_id,produit_id,quantite,pu,montant',
  "Cessions": 'cession_id,numero,date,site_source_id,site_dest_id,statut,total',
  "Cessions_Lignes": 'ligne_id,cession_id,produit_id,quantite,pu,montant',
  "Inventaires": 'inventaire_id,date,site_id,categorie_id,statut,valide_par,total',
  "Inventaires_Lignes": 'ligne_id,inventaire_id,produit_id,qte_theorique,qte_comptee,ecart,pu',
  "Types_Repas": 'code,libelle,coeff_hj,ordre,actif',
  "Effectifs_Journaliers": 'eff_id,date,site_id,client_id,repas_type,prevus,prepares,servis,factures,saisi_par,updated_at',
  "PRJ_Journalier": 'prj_id,date,site_id,conso_denrees,conso_boissons,conso_pde,homme_jour,prj,objectif_prj,ecart',
  "Attachements_Jour": 'att_id,date,site_id,homme_jour,montant_denrees,montant_boissons,montant_pde,montant_total,prj,statut',
  "Effectifs_Contrat": 'id,site_id,client_id,repas_type,effectif',
  "Recettes": 'recette_id,nom,nom_ar,categorie,base_personnes,actif,note,created_by,updated_at',
  "Recettes_Lignes": 'ligne_id,recette_id,produit_id,quantite',
  "Menus": 'menu_id,numero,site_id,date,repas_type,personnes,statut,cree_par,date_creation,signe_par,date_signature,sorti_par,date_sortie,updated_at,signe_nom,signe_poste,sorti_nom,sorti_poste',
  "Menus_Plats": 'id,menu_id,recette_id',
  "Menus_Lignes": 'ligne_id,menu_id,produit_id,qte_theorique,qte_demandee,qte_sortie,pu,motif',
  "Clients": 'client_id,nom,contact,telephone,adresse,actif',
  "Site_Clients": 'id,site_id,client_id,principal',
  "Tarifs_Repas": 'tarif_id,site_id,client_id,repas_type,prix_vente',
  "Caisse_Demandes": 'caisse_id,numero,site_id,date,statut,montant_demande,motif,demandeur_id,demandeur_nom,demandeur_poste,montant_valide,valide_par,date_validation,motif_rejet,montant_verse,verse_par,date_versement,mode_versement,num_piece,recu_nom,recu_poste,reliquat_restitue,justification,cloture_demandee_par,date_demande_cloture,cloture_par,date_cloture,created_at',
  "Caisse_Depenses": 'dep_id,caisse_id,site_id,date,fournisseur_id,fournisseur_nom,num_piece,achat_id,total,statut,resume,saisi_par,created_at',
  "Incidents": 'inc_id,numero,type,site_id,date,categorie,gravite,description,client_id,client_nom,declare_par,declare_nom,declare_poste,statut,cause,controle_note,clos_par,date_cloture,motif_renvoi,created_at',
  "Incidents_Actions": 'action_id,inc_id,action,responsable,echeance,statut,date_faite,resultat,created_at',
  "Signatures": 'sig_id,doc_type,doc_id,role,user_id,nom,poste,date,empreinte,code',
  "Pertes": 'perte_id,date,site_id,produit_id,quantite,motif,commentaire,pu,montant,saisi_par,created_at,recette_id',
  "Rapports_Jour": 'rj_id,site_id,date,statut,personnel_absent,absents_detail,commentaire,actions,redige_nom,redige_poste,transmis_par,date_transmission,snapshot_json,created_at,updated_at',
  "Att_Client_Jours": 'attc_id,date,site_id,client_id,statut,obs_client,obs_prestataire,sortie_extra,signe_client_nom,date_signature,signe_par,cree_par,updated_at,signe_client_qualite,presta_nom,presta_poste',
  "Att_Client_Lignes": 'ligne_id,attc_id,repas_type,nombre,prix_unitaire,montant,observation',
  "Att_Client_Mois": 'attm_id,mois,site_id,client_id,statut,total_repas,montant_total,grille_json,valide_par,date_validation,decision,genere_par,updated_at,client_signataire,client_qualite,presta_nom,presta_poste,date_signature_mois',
  "Attachements_Mois": 'att_id,mois,site_id,inventaire_initial,inventaire_final,conso_reelle,homme_mois,prj_mensuel,prj_mois_precedent,food_cost_ratio,statut,valide_par,commentaire_intendant,decision_dop'
};

// Colonnes forcées en texte (évite 0550… → 550…, ou un hash « 12e45… » lu comme nombre)
const TEXT_COLS_ = /^(telephone|code|login|numero|num_.*|salt|password_hash|cle)$/;

// [code, libellé, type, groupe, ordre, admin_only]
const MODULES_ = [
  // 1. Pilotage
  ['ACCUEIL', 'Tableau de bord', 'module', 'Pilotage', 9, false],
  ['DASHBOARD', 'Tableau de bord financier (droit)', 'module', 'Pilotage', 10, false],
  ['PREVISIONS', 'Prévisions et écarts', 'module', 'Pilotage', 11, false],
  ['REPORTING', 'Rapports', 'module', 'Pilotage', 12, false],
  ['RAPPORT_JOUR', 'Rapport quotidien', 'module', 'Pilotage', 13, false],
  // 2. Cuisine et menus (au site)
  ['RECETTES', 'Recettes (fiches techniques)', 'module', 'Cuisine et menus', 20, false],
  ['MENUS', 'Menus et bons de sortie', 'module', 'Cuisine et menus', 21, false],
  ['PORTAIL_EFFECTIFS', 'Effectifs', 'module', 'Cuisine et menus', 22, false],
  ['PORTAIL_SORTIES', 'Sortie libre', 'module', 'Cuisine et menus', 23, false],
  ['PORTAIL_PRJ', 'Jauge PRJ', 'module', 'Cuisine et menus', 24, false],
  // 3. Commandes et livraisons
  ['PORTAIL_COMMANDES', 'Mes commandes (site)', 'module', 'Commandes et livraisons', 30, false],
  ['OPS_COMMANDES', 'Traitement des commandes', 'module', 'Commandes et livraisons', 31, false],
  ['PORTAIL_RECEPTIONS', 'Réceptions du site', 'module', 'Commandes et livraisons', 32, false],
  ['OPS_RECEPTIONS', 'Réceptions et litiges', 'module', 'Commandes et livraisons', 33, false],
  ['DEMANDES_ACHAT', 'Demandes d\'achat', 'module', 'Commandes et livraisons', 34, false],
  ['CAISSE', 'Caisse du site (achats locaux)', 'module', 'Commandes et livraisons', 36, false],
  ['OPS_CESSIONS', 'Cessions inter-sites', 'module', 'Commandes et livraisons', 35, false],
  // 4. Achats et stock
  ['CATALOGUE', 'Catalogue produits', 'module', 'Achats et stock', 40, false],
  ['BONS_COMMANDE', 'Bons de commande', 'module', 'Achats et stock', 41, false],
  ['ACHATS', 'Achats fournisseurs', 'module', 'Achats et stock', 42, false],
  ['MAGASIN', 'Stock (central, sites, global)', 'module', 'Achats et stock', 43, false],
  ['PORTAIL_INVENTAIRES', 'Inventaire du site', 'module', 'Achats et stock', 44, false],
  ['OPS_INVENTAIRES', 'Inventaires physiques', 'module', 'Achats et stock', 45, false],
  // 5. Clients et finance
  ['ATTACHEMENTS', 'Attachements clients', 'module', 'Clients et finance', 60, false],
  ['PAIEMENTS', 'Finances et paiements', 'module', 'Clients et finance', 61, false],
  // 6. Qualité et suivi (manuel de procédures)
  ['INCIDENTS', 'Incidents et réclamations', 'module', 'Qualité et suivi', 70, false],
  ['PERTES', 'Pertes et gaspillage', 'module', 'Qualité et suivi', 71, false],
  // 7. Administration
  ['CONFIG', 'Configuration', 'module', 'Administration', 80, true],
  ['ASSISTANT', 'Assistant d\'installation', 'module', 'Administration', 81, true],
  ['AIDE', 'Aide et manuel', 'module', 'Aide', 95, false],
  ['VOIR_PRIX_ACHAT', 'Voir les prix d\'achat fournisseurs', 'droit', 'Droits spécifiques', 90, false],
  ['VOIR_FINANCES', 'Voir règlements et dettes', 'droit', 'Droits spécifiques', 91, false],
  ['EXPORT_DONNEES', 'Exporter les reportings', 'droit', 'Droits spécifiques', 92, false]
];

// Modèles proposés (modifiables ensuite dans l'onglet Roles_Defaut ou par utilisateur)
// Cellule Opération : valide les commandes des sites et les bons de commande (produits absents du stock).
// Acheteur : génère et suit les bons de commande, réceptionne et expédie vers les sites ; aucun paiement (pas de VOIR_FINANCES).
// DAF : visibilité financière globale, seul à enregistrer les paiements (module PAIEMENTS).
const ROLE_DEFAULTS_ = {
  // DOP : valide les commandes des sites, les bons de commande, les inventaires et les demandes de caisse
  OPERATIONS: { edit: ['OPS_COMMANDES', 'OPS_RECEPTIONS', 'OPS_CESSIONS', 'OPS_INVENTAIRES', 'DEMANDES_ACHAT', 'BONS_COMMANDE', 'ATTACHEMENTS', 'RECETTES', 'MENUS', 'CAISSE', 'INCIDENTS'],
    view: ['DASHBOARD', 'CATALOGUE', 'REPORTING', 'MAGASIN', 'VOIR_PRIX_ACHAT', 'PREVISIONS', 'PORTAIL_EFFECTIFS', 'PERTES', 'RAPPORT_JOUR'] },
  // Coordinateur / Superviseur : contrôle les bases, audite, analyse les rapports ; traite les anomalies de réception
  SUPERVISEUR: { edit: ['OPS_RECEPTIONS', 'INCIDENTS'],
    view: ['DASHBOARD', 'REPORTING', 'PREVISIONS', 'RECETTES', 'MENUS', 'PORTAIL_EFFECTIFS', 'PORTAIL_PRJ', 'ATTACHEMENTS', 'OPS_COMMANDES', 'OPS_INVENTAIRES', 'OPS_CESSIONS', 'MAGASIN', 'CAISSE', 'DEMANDES_ACHAT', 'PERTES', 'RAPPORT_JOUR'] },
  ACHAT: { edit: ['CATALOGUE', 'ACHATS', 'MAGASIN', 'BONS_COMMANDE', 'OPS_COMMANDES'],
    view: ['DASHBOARD', 'REPORTING', 'VOIR_PRIX_ACHAT', 'DEMANDES_ACHAT', 'OPS_RECEPTIONS', 'RECETTES', 'PREVISIONS', 'CAISSE', 'PERTES'] },
  // DAF : visibilité financière globale, seul à enregistrer les paiements et à verser les alimentations de caisse
  DAF: { edit: ['PAIEMENTS', 'ATTACHEMENTS'],
    view: ['DASHBOARD', 'CATALOGUE', 'ACHATS', 'MAGASIN', 'BONS_COMMANDE', 'DEMANDES_ACHAT', 'OPS_COMMANDES', 'OPS_RECEPTIONS', 'OPS_CESSIONS', 'REPORTING', 'PREVISIONS', 'CAISSE', 'PERTES', 'INCIDENTS',
      'VOIR_PRIX_ACHAT', 'VOIR_FINANCES', 'EXPORT_DONNEES'] },
  // Responsable de base / Intendant : effectifs, repas, stocks, commandes, réceptions, inventaires, caisse et rapport quotidien de son site
  INTENDANT: { edit: ['PORTAIL_COMMANDES', 'PORTAIL_RECEPTIONS', 'PORTAIL_SORTIES', 'PORTAIL_EFFECTIFS', 'PORTAIL_INVENTAIRES', 'ATTACHEMENTS', 'MENUS', 'CAISSE', 'INCIDENTS', 'PERTES', 'RAPPORT_JOUR'], view: ['PORTAIL_PRJ', 'RECETTES', 'PREVISIONS', 'REPORTING'] },
  // Chef de cuisine : crée les menus et signe les bons de sortie ; le Gérant ajuste ses droits compte par compte
  CHEF: { edit: ['MENUS', 'INCIDENTS', 'PERTES'], view: ['RECETTES', 'PORTAIL_EFFECTIFS', 'PORTAIL_PRJ', 'PREVISIONS', 'RAPPORT_JOUR'] },
  // Magasinier : réceptions, stockage, sorties, inventaires et signalement des ruptures de son site
  MAGASINIER: { edit: ['PORTAIL_RECEPTIONS', 'PORTAIL_SORTIES', 'PORTAIL_INVENTAIRES', 'INCIDENTS', 'PERTES'], view: ['MENUS', 'PORTAIL_COMMANDES', 'PORTAIL_EFFECTIFS', 'PORTAIL_PRJ', 'RECETTES', 'CAISSE', 'RAPPORT_JOUR'] }
};

function setup() {
  ownerOnly_();
  const ss = Db_.ss_();
  const props = PropertiesService.getScriptProperties();
  if (!props.getProperty('PEPPER')) props.setProperty('PEPPER', Utilities.getUuid() + Utilities.getUuid());

  Object.keys(SCHEMA_).forEach(function (name) {
    const cols = SCHEMA_[name].split(',');
    const sh = ss.getSheetByName(name) || ss.insertSheet(name);
    if (sh.getLastRow() === 0) {
      sh.getRange(1, 1, 1, cols.length).setValues([cols]).setFontWeight('bold').setBackground('#1f2a22').setFontColor('#ffffff');
      sh.setFrozenRows(1);
      cols.forEach(function (c, i) {
        if (TEXT_COLS_.test(c)) sh.getRange(2, i + 1, sh.getMaxRows() - 1, 1).setNumberFormat('@');
      });
    }
  });
  ['Sheet1', 'Feuille 1'].forEach(function (n) {
    const s = ss.getSheetByName(n);
    if (s && s.getLastRow() === 0 && ss.getSheets().length > 1) ss.deleteSheet(s);
  });

  seedReference_();

  if (!Db_.all('Users').length) {
    const pw = createAdmin_();
    Logger.log('COMPTE ADMIN — identifiant : admin | mot de passe temporaire : ' + pw + ' (à changer à la première connexion)');
  }
  Logger.log('Base initialisée : ' + Object.keys(SCHEMA_).length + ' onglets.');
}

/** Régénère le mot de passe du compte « admin » (en cas d'oubli). Résultat dans le journal d'exécution. */
// Données de référence d'une base vierge : entreprise, paramètres, modules, modèles de droits, familles, unités, types de repas
function seedReference_() {
  seedIfEmpty_('Entreprise', [{ ent_id: 'ENT', raison_sociale: 'Ma société', devise: 'DZD', updated_at: now_() }]);
  seedIfEmpty_('Parametres', [
    { cle: 'taux_majoration_defaut', valeur: 0, type: 'number', groupe: 'Finance', libelle: 'Taux de majoration par défaut (%)' },
    { cle: 'objectif_prj_defaut', valeur: 0, type: 'number', groupe: 'Finance', libelle: 'Objectif PRJ par défaut (par homme/jour)' },
    { cle: 'alerte_prj_pct', valeur: 90, type: 'number', groupe: 'Finance', libelle: 'Seuil d\'alerte PRJ (% de l\'objectif)' },
    { cle: 'seuil_approbation_gerant', valeur: 1000000, type: 'number', groupe: 'Finance', libelle: 'Seuil d\'approbation du Gérant pour un bon de commande (DA) : au-delà, le Gérant doit valider' },
    { cle: 'seuil_ecart_sortie_pct', valeur: 5, type: 'number', groupe: 'Exploitation', libelle: 'Écart toléré entre la sortie de stock et la recette (%) : au-delà, un motif est obligatoire' },
    { cle: 'mdp_longueur_min', valeur: 8, type: 'number', groupe: 'Sécurité', libelle: 'Longueur minimale des mots de passe' }
  ]);
  seedIfEmpty_('Modules', MODULES_.map(function (m) {
    return { code: m[0], libelle: m[1], type: m[2], groupe: m[3], ordre: m[4], admin_only: m[5], actif: true };
  }));
  const rd = [];
  Object.keys(ROLE_DEFAULTS_).forEach(function (role) {
    const d = ROLE_DEFAULTS_[role];
    d.edit.forEach(function (c) { rd.push({ id: newId_('RD'), role: role, module_code: c, can_view: true, can_edit: true }); });
    d.view.forEach(function (c) { rd.push({ id: newId_('RD'), role: role, module_code: c, can_view: true, can_edit: false }); });
  });
  seedIfEmpty_('Roles_Defaut', rd);
  seedIfEmpty_('Categories', [
    { categorie_id: 'VP', code: 'VP', libelle: 'Viandes & Poissons', groupe_cout: 'DENREES', ordre: 1, actif: true },
    { categorie_id: 'FL', code: 'FL', libelle: 'Fruits & Légumes', groupe_cout: 'DENREES', ordre: 2, actif: true },
    { categorie_id: 'AG', code: 'AG', libelle: 'Alimentation générale', groupe_cout: 'DENREES', ordre: 3, actif: true },
    { categorie_id: 'BOF', code: 'BOF', libelle: 'BOF (beurre, œufs, fromages)', groupe_cout: 'DENREES', ordre: 4, actif: true },
    { categorie_id: 'BOI', code: 'BOI', libelle: 'Boissons', groupe_cout: 'BOISSONS', ordre: 5, actif: true },
    { categorie_id: 'PDE', code: 'PDE', libelle: 'Produits dépensables & entretien', groupe_cout: 'PDE', ordre: 6, actif: true }
  ]);
  seedIfEmpty_('Unites', UNITES_.map(function (u) { return { code: u[0], libelle: u[1] }; }));
  seedIfEmpty_('Types_Repas', [['PDJ', 'Petit-déjeuner'], ['DEJ', 'Déjeuner'], ['DIN', 'Dîner (+ repas emporté)'], ['GOU', 'Goûter'],
    ['FTOUR', 'F\'tour'], ['CC', 'Casse-croûte'], ['SHOUR', 'S\'hour'], ['AUT', 'Autres'], ['SAND', 'Sandwich'], ['COL', 'Collation'], ['FERIE', 'Spécial jours fériés (amélioré)']]
    .map(function (t, i) { return { code: t[0], libelle: t[1], coeff_hj: 1, ordre: i + 1, actif: true }; }));
}

// Crée le compte Gérant « admin » avec un mot de passe temporaire (renvoyé) à changer à la première connexion
function createAdmin_() {
  const pw = genPassword_(), salt = Utilities.getUuid();
  Db_.insert('Users', { user_id: newId_('USR'), login: 'admin', nom: 'Gérant', prenom: '', role: 'ADMIN', salt: salt,
    password_hash: Auth_.hash_(pw, salt), actif: true, must_change_pw: true, created_at: now_() });
  return pw;
}

function resetAdminPassword() {
  ownerOnly_();
  const u = Db_.find('Users', function (x) { return x.login === 'admin'; });
  if (!u) throw new Error('Compte admin introuvable : exécutez setup().');
  const pw = genPassword_(), salt = Utilities.getUuid();
  Db_.update('Users', 'user_id', u.user_id, { salt: salt, password_hash: Auth_.hash_(pw, salt), must_change_pw: true, actif: true });
  Auth_.revoke_(u.user_id, true);
  Logger.log('Nouveau mot de passe temporaire admin : ' + pw);
}

function seedIfEmpty_(name, rows) { if (!Db_.all(name).length) Db_.insertMany(name, rows); }

/**
 * migrateV2() — à exécuter UNE fois depuis l'éditeur sur une base déjà créée par setup(),
 * pour ajouter sans risque les nouvelles colonnes apparues depuis (mentions légales de
 * l'entreprise). N'efface et ne déplace aucune donnée existante ; sans effet si déjà exécutée.
 */
function migrateV2() {
  ownerOnly_();
  addColumnsIfMissing_('Entreprise', ['fax', 'mobile', 'rc', 'article_imposition']);
  createSheetIfMissing_('Demandes_Achat', SCHEMA_['Demandes_Achat']);
  createSheetIfMissing_('Demandes_Achat_Lignes', SCHEMA_['Demandes_Achat_Lignes']);
  if (!Db_.find('Modules', function (m) { return m.code === 'DEMANDES_ACHAT'; })) {
    Db_.insert('Modules', { code: 'DEMANDES_ACHAT', libelle: 'Demandes d\'achat', type: 'module', groupe: 'Opérations', ordre: 44, actif: true });
  }
  Db_.all('Users').filter(function (u) { return u.role === 'OPERATIONS' || u.role === 'ACHAT'; }).forEach(function (u) {
    if (!Db_.find('Permissions', function (p) { return p.user_id === u.user_id && p.module_code === 'DEMANDES_ACHAT'; })) {
      Db_.insert('Permissions', { perm_id: newId_('PRM'), user_id: u.user_id, module_code: 'DEMANDES_ACHAT', can_view: true, can_edit: false });
    }
  });
  Logger.log('Migration v2 terminée : mentions légales, module Demandes d\'achat, et droits de visibilité accordés aux comptes Opérations/Achat existants.');
}

/**
 * migrateV4() — à exécuter UNE fois depuis l'éditeur sur une base déjà en service : ajoute les bons de commande
 * (onglets Regles_Fournisseur, Bons_Commande, Bons_Commande_Lignes, Bons_Commande_Sources, Bons_Commande_Receptions), le module
 * « Bons de commande » et son droit d'édition pour les comptes Achat existants. N'efface rien ; sans effet si déjà exécutée.
 */
function migrateV4() {
  ownerOnly_();
  ['Regles_Fournisseur', 'Bons_Commande', 'Bons_Commande_Lignes', 'Bons_Commande_Sources', 'Bons_Commande_Receptions'].forEach(function (n) { createSheetIfMissing_(n, SCHEMA_[n]); });
  if (!Db_.find('Modules', function (m) { return m.code === 'BONS_COMMANDE'; })) {
    Db_.insert('Modules', { code: 'BONS_COMMANDE', libelle: 'Bons de commande', type: 'module', groupe: 'Magasin central', ordre: 33, admin_only: false, actif: true });
  }
  if (!Db_.find('Roles_Defaut', function (r) { return r.role === 'ACHAT' && r.module_code === 'BONS_COMMANDE'; })) {
    Db_.insert('Roles_Defaut', { id: newId_('RD'), role: 'ACHAT', module_code: 'BONS_COMMANDE', can_view: true, can_edit: true });
  }
  Db_.all('Users').filter(function (u) { return u.role === 'ACHAT'; }).forEach(function (u) {
    if (!Db_.find('Permissions', function (p) { return p.user_id === u.user_id && p.module_code === 'BONS_COMMANDE'; })) {
      Db_.insert('Permissions', { perm_id: newId_('PRM'), user_id: u.user_id, module_code: 'BONS_COMMANDE', can_view: true, can_edit: true });
    }
  });
  Logger.log('Migration v4 terminée : bons de commande (5 onglets, module, droits des comptes Achat).');
}

/**
 * migrateV5() — à exécuter UNE fois sur une base déjà en service (après migrateV4) : circuit de validation des bons de
 * commande, rôle DAF, paiements réservés au DAF, seuil d'alerte des produits. N'efface aucune donnée ; sans effet si rejouée.
 *  - colonnes ajoutées : Catalogue_Produits (seuil_alerte, qte_reappro), Reglements (saisi_par), Bons_Commande (circuit de validation)
 *  - paramètre seuil_approbation_gerant (1 000 000 DA par défaut), module « Finances & paiements »
 *  - modèles de droits Opération / Acheteur / DAF mis à jour, et droits des comptes existants relevés (jamais retirés)
 */
function migrateV5() {
  ownerOnly_();
  addColumnsIfMissing_('Catalogue_Produits', ['seuil_alerte', 'qte_reappro']);
  addColumnsIfMissing_('Reglements', ['saisi_par']);
  addColumnsIfMissing_('Bons_Commande', ['soumis_par', 'date_soumission', 'valide_ops_par', 'date_valide_ops', 'montant_valide', 'gerant_requis',
    'approuve_gerant_par', 'date_approbation_gerant', 'motif_rejet', 'rejete_par']);
  if (!Db_.find('Parametres', function (x) { return x.cle === 'seuil_approbation_gerant'; })) {
    Db_.insert('Parametres', { cle: 'seuil_approbation_gerant', valeur: 1000000, type: 'number', groupe: 'Finance',
      libelle: 'Seuil d\'approbation du Gérant pour un bon de commande (DA) : au-delà, le Gérant doit valider' });
  }
  if (!Db_.find('Modules', function (m) { return m.code === 'PAIEMENTS'; })) {
    Db_.insert('Modules', { code: 'PAIEMENTS', libelle: 'Finances & paiements', type: 'module', groupe: 'Finance', ordre: 35, admin_only: false, actif: true });
  }
  const roles = ['OPERATIONS', 'ACHAT', 'DAF'], rd = [];
  roles.forEach(function (role) {
    const d = ROLE_DEFAULTS_[role];
    d.edit.forEach(function (c) { rd.push({ id: newId_('RD'), role: role, module_code: c, can_view: true, can_edit: true }); });
    d.view.forEach(function (c) { rd.push({ id: newId_('RD'), role: role, module_code: c, can_view: true, can_edit: false }); });
  });
  Db_.replace('Roles_Defaut', function (o) { return roles.indexOf(o.role) >= 0; }, rd);
  Db_.all('Users').filter(function (u) { return roles.indexOf(u.role) >= 0; }).forEach(function (u) {
    const d = ROLE_DEFAULTS_[u.role];
    d.edit.forEach(function (c) { ensurePerm_(u.user_id, c, true); });
    d.view.forEach(function (c) { ensurePerm_(u.user_id, c, false); });
  });
  Logger.log('Migration v5 terminée : circuit de validation, rôle DAF, seuil de ' + param_('seuil_approbation_gerant', 1000000) + ' DA, droits mis à jour.');
}

// Migration v6 : attachements client (journalier signé, mensuel en grille), tarifs de vente par repas, nom de l'entreprise en arabe.
// À exécuter une seule fois ; sans effet si relancée. Le DAF reçoit les mêmes droits que la Cellule Opération sur les attachements
// (le Gérant peut les retirer ou les redonner compte par compte dans Configuration → Utilisateurs et droits).
function migrateV6() {
  ownerOnly_();
  ['Tarifs_Repas', 'Att_Client_Jours', 'Att_Client_Lignes', 'Att_Client_Mois'].forEach(function (n) { createSheetIfMissing_(n, SCHEMA_[n]); });
  addColumnsIfMissing_('Entreprise', ['raison_sociale_ar']);
  const roles = ['OPERATIONS', 'DAF', 'INTENDANT'], rd = [];
  roles.forEach(function (role) {
    const d = ROLE_DEFAULTS_[role];
    d.edit.forEach(function (c) { rd.push({ id: newId_('RD'), role: role, module_code: c, can_view: true, can_edit: true }); });
    d.view.forEach(function (c) { rd.push({ id: newId_('RD'), role: role, module_code: c, can_view: true, can_edit: false }); });
  });
  Db_.replace('Roles_Defaut', function (o) { return roles.indexOf(o.role) >= 0; }, rd);
  Db_.all('Users').filter(function (u) { return roles.indexOf(u.role) >= 0; }).forEach(function (u) { ensurePerm_(u.user_id, 'ATTACHEMENTS', true); });
  Logger.log('Migration v6 terminée : attachements client, tarifs de vente, droits Opération, DAF et Intendant sur les attachements.');
}

// Migration v7 : clients rattachés aux sites (au moins un par site), attachements et tarifs par client.
// Reprend le champ « Client » de chaque site en fiche client. À exécuter une fois ; sans effet si relancée.
function migrateV7() {
  ownerOnly_();
  ensureAttSheets_();
  Clients_.sync_();
  const sans = Db_.all('Sites').filter(function (x) { return toBool_(x.actif) && !Clients_.forSite_(x.site_id).length; });
  Logger.log('Migration v7 terminée : ' + Db_.all('Clients').length + ' client(s). ' + (sans.length ? 'Sites SANS client à renseigner (Configuration → Sites et personnel) : ' + sans.map(function (x) { return x.nom; }).join(', ') : 'Tous les sites actifs ont un client.'));
}

// Migration v8 : recettes, menus et bons de sortie, effectifs par client, rôle Chef cuisinier.
// À exécuter une seule fois ; sans effet si relancée. Ne retire aucun droit.
function migrateV8() {
  ownerOnly_();
  ensureAttSheets_();
  const roles = ['OPERATIONS', 'ACHAT', 'INTENDANT', 'CHEF'], rd = [];
  ['RECETTES', 'MENUS'].forEach(function (code) {
    const m = MODULES_.find(function (x) { return x[0] === code; });
    if (m && !Db_.find('Modules', function (x) { return x.code === code; })) Db_.insert('Modules', { code: m[0], libelle: m[1], type: m[2], groupe: m[3], ordre: m[4], admin_only: m[5], actif: true });
  });
  Db_.update('Modules', 'code', 'PORTAIL_SORTIES', { libelle: 'Sortie libre' }); // les sorties des repas passent par « Menus et bons de sortie »
  roles.forEach(function (role) {
    const d = ROLE_DEFAULTS_[role];
    d.edit.forEach(function (c) { rd.push({ id: newId_('RD'), role: role, module_code: c, can_view: true, can_edit: true }); });
    d.view.forEach(function (c) { rd.push({ id: newId_('RD'), role: role, module_code: c, can_view: true, can_edit: false }); });
  });
  Db_.replace('Roles_Defaut', function (o) { return roles.indexOf(o.role) >= 0; }, rd);
  Db_.all('Users').filter(function (u) { return roles.indexOf(u.role) >= 0; }).forEach(function (u) {
    const d = ROLE_DEFAULTS_[u.role];
    ['RECETTES', 'MENUS'].forEach(function (c) { if (d.edit.indexOf(c) >= 0) ensurePerm_(u.user_id, c, true); else if (d.view.indexOf(c) >= 0) ensurePerm_(u.user_id, c, false); });
  });
  Logger.log('Migration v8 terminée : recettes, menus, bons de sortie, effectifs par client, rôle Chef cuisinier.');
}

// Migration v9 : catalogue avec nom en arabe, unités des fiches d'inventaire, import et export Excel réservés à la Cellule Opération, au DAF et au Gérant.
// À exécuter une fois ; sans effet si relancée. Pour fusionner votre liste : Catalogue → Importer Excel avec Catalogue_Mise_a_jour.xlsx.
function migrateV9() {
  ownerOnly_();
  ensureCatalogue_();
  Logger.log('Migration v9 terminée : ' + Db_.all('Unites').length + ' unités, colonne designation_ar ajoutée au catalogue.');
}

// Migration v10 : menus de la semaine, besoins prévisionnels, écarts théorique / réel (module « Prévisions et écarts »).
// À exécuter une seule fois ; sans effet si relancée. Ne retire aucun droit.
function migrateV10() {
  ownerOnly_();
  ensureAttSheets_();
  const m = MODULES_.find(function (x) { return x[0] === 'PREVISIONS'; });
  if (!Db_.find('Modules', function (x) { return x.code === 'PREVISIONS'; })) Db_.insert('Modules', { code: m[0], libelle: m[1], type: m[2], groupe: m[3], ordre: m[4], admin_only: m[5], actif: true });
  const roles = ['OPERATIONS', 'ACHAT', 'DAF', 'INTENDANT', 'CHEF'], rd = [];
  roles.forEach(function (role) {
    const d = ROLE_DEFAULTS_[role];
    d.edit.forEach(function (c) { rd.push({ id: newId_('RD'), role: role, module_code: c, can_view: true, can_edit: true }); });
    d.view.forEach(function (c) { rd.push({ id: newId_('RD'), role: role, module_code: c, can_view: true, can_edit: false }); });
  });
  Db_.replace('Roles_Defaut', function (o) { return roles.indexOf(o.role) >= 0; }, rd);
  Db_.all('Users').filter(function (u) { return roles.indexOf(u.role) >= 0; }).forEach(function (u) { ensurePerm_(u.user_id, 'PREVISIONS', false); });
  Logger.log('Migration v10 terminée : module Prévisions et écarts, droits de lecture pour Opération, Acheteur, DAF, Intendant et Chef cuisinier.');
}

// Migration v11 : menu regroupé par thème (Pilotage, Cuisine et menus, Commandes et livraisons, Achats et stock, Clients et finance, Administration),
// stock global réel (Magasin Central + sites) et proposition des besoins des menus dans « À commander » activée par défaut.
// À exécuter une seule fois ; sans effet sur les droits ni sur les données.
function migrateV11() {
  ownerOnly_();
  ensureAttSheets_();
  MODULES_.forEach(function (m) {
    if (!Db_.find('Modules', function (x) { return x.code === m[0]; })) Db_.insert('Modules', { code: m[0], libelle: m[1], type: m[2], groupe: m[3], ordre: m[4], admin_only: m[5], actif: true });
    else Db_.update('Modules', 'code', m[0], { libelle: m[1], groupe: m[3], ordre: m[4] });
  });
  Db_.update('Parametres', 'cle', 'previsionnel_a_commander', { valeur: 1 });
  Logger.log('Migration v11 terminée : ' + MODULES_.length + ' modules regroupés par thème ; « À commander » alimenté par les menus.');
}

// Migration v12 : signataires nominatifs, caisse du site, onglet Rapports, rôles du manuel de procédures (Superviseur, Magasinier).
// À exécuter une seule fois ; sans effet sur les données. Ne retire aucun droit existant : les droits manquants sont ajoutés.
function migrateV12() {
  ownerOnly_();
  ensureAttSheets_();
  MODULES_.forEach(function (m) {
    if (!Db_.find('Modules', function (x) { return x.code === m[0]; })) Db_.insert('Modules', { code: m[0], libelle: m[1], type: m[2], groupe: m[3], ordre: m[4], admin_only: m[5], actif: true });
    else Db_.update('Modules', 'code', m[0], { libelle: m[1], groupe: m[3], ordre: m[4] });
  });
  const roles = Object.keys(ROLE_DEFAULTS_), rd = [];
  roles.forEach(function (role) {
    const d = ROLE_DEFAULTS_[role];
    d.edit.forEach(function (c) { rd.push({ id: newId_('RD'), role: role, module_code: c, can_view: true, can_edit: true }); });
    d.view.forEach(function (c) { rd.push({ id: newId_('RD'), role: role, module_code: c, can_view: true, can_edit: false }); });
  });
  Db_.replace('Roles_Defaut', function (o) { return roles.indexOf(o.role) >= 0; }, rd);
  // Utilisateurs existants : uniquement les nouveaux modules (CAISSE, REPORTING) selon leur rôle
  Db_.all('Users').forEach(function (u) {
    const d = ROLE_DEFAULTS_[u.role]; if (!d) return;
    ['CAISSE', 'REPORTING'].forEach(function (c) { if (d.edit.indexOf(c) >= 0) ensurePerm_(u.user_id, c, true); else if (d.view.indexOf(c) >= 0) ensurePerm_(u.user_id, c, false); });
  });
  Logger.log('Migration v12 terminée : caisse du site, rapports, signataires nominatifs, rôles Superviseur et Magasinier (' + roles.length + ' rôles).');
}

// Migration v13 : incidents et réclamations, pertes et gaspillage, rapport quotidien (modules INCIDENTS, PERTES, RAPPORT_JOUR).
// À exécuter une seule fois ; sans effet sur les données. Ne retire aucun droit existant.
// v14 : tableau de bord d'accueil propre à chaque profil, menu replié par thème
function migrateV14() {
  ownerOnly_();
  ensureAttSheets_();
  MODULES_.forEach(function (m) {
    if (!Db_.find('Modules', function (x) { return x.code === m[0]; })) Db_.insert('Modules', { code: m[0], libelle: m[1], type: m[2], groupe: m[3], ordre: m[4], admin_only: m[5], actif: true });
    else Db_.update('Modules', 'code', m[0], { libelle: m[1], groupe: m[3], ordre: m[4] });
  });
  Logger.log('Migration v14 terminée : tableau de bord d\'accueil pour chaque profil, menu replié par thème.');
}

function migrateV13() {
  ownerOnly_();
  ensureAttSheets_();
  MODULES_.forEach(function (m) {
    if (!Db_.find('Modules', function (x) { return x.code === m[0]; })) Db_.insert('Modules', { code: m[0], libelle: m[1], type: m[2], groupe: m[3], ordre: m[4], admin_only: m[5], actif: true });
    else Db_.update('Modules', 'code', m[0], { libelle: m[1], groupe: m[3], ordre: m[4] });
  });
  const roles = Object.keys(ROLE_DEFAULTS_), rd = [];
  roles.forEach(function (role) {
    const d = ROLE_DEFAULTS_[role];
    d.edit.forEach(function (c) { rd.push({ id: newId_('RD'), role: role, module_code: c, can_view: true, can_edit: true }); });
    d.view.forEach(function (c) { rd.push({ id: newId_('RD'), role: role, module_code: c, can_view: true, can_edit: false }); });
  });
  Db_.replace('Roles_Defaut', function (o) { return roles.indexOf(o.role) >= 0; }, rd);
  Db_.all('Users').forEach(function (u) {
    const d = ROLE_DEFAULTS_[u.role]; if (!d) return;
    ['INCIDENTS', 'PERTES', 'RAPPORT_JOUR'].forEach(function (c) { if (d.edit.indexOf(c) >= 0) ensurePerm_(u.user_id, c, true); else if (d.view.indexOf(c) >= 0) ensurePerm_(u.user_id, c, false); });
  });
  Logger.log('Migration v13 terminée : incidents et réclamations, pertes et gaspillage, rapport quotidien.');
}

// Relève un droit sans jamais en retirer : crée la ligne si absente, ajoute la modification si le modèle l'exige
function ensurePerm_(userId, code, edit) {
  const cur = Db_.find('Permissions', function (p) { return p.user_id === userId && p.module_code === code; });
  if (!cur) { Db_.insert('Permissions', { perm_id: newId_('PRM'), user_id: userId, module_code: code, can_view: true, can_edit: !!edit }); return; }
  if (!toBool_(cur.can_view) || (edit && !toBool_(cur.can_edit))) Db_.update('Permissions', 'perm_id', cur.perm_id, { can_view: true, can_edit: edit ? true : toBool_(cur.can_edit) });
}

function createSheetIfMissing_(name, colsStr) {
  const ss = Db_.ss_();
  if (ss.getSheetByName(name)) return;
  const sh = ss.insertSheet(name), cols = colsStr.split(',');
  sh.getRange(1, 1, 1, cols.length).setValues([cols]).setFontWeight('bold').setBackground('#1f2a22').setFontColor('#ffffff');
  sh.setFrozenRows(1);
}

// Filet de sécurité : ajoute au premier usage (une fois par exécution) les colonnes de la v5 si migrateV5 n'a pas encore été lancée,
// pour qu'aucune information du circuit de validation ou d'un paiement ne soit perdue silencieusement.
const SCHEMA_VERIFIE_ = {};
function ensureColumns_(sheetName, cols) {
  if (SCHEMA_VERIFIE_[sheetName]) return;
  addColumnsIfMissing_(sheetName, cols);
  SCHEMA_VERIFIE_[sheetName] = true;
}

function addColumnsIfMissing_(sheetName, cols) {
  const sh = Db_.sheet_(sheetName);
  const lastCol = Math.max(sh.getLastColumn(), 1);
  const headers = sh.getRange(1, 1, 1, lastCol).getValues()[0];
  const missing = cols.filter(function (c) { return headers.indexOf(c) < 0; });
  if (!missing.length) return;
  if (sh.getMaxColumns() < lastCol + missing.length) sh.insertColumnsAfter(sh.getMaxColumns(), lastCol + missing.length - sh.getMaxColumns());
  sh.getRange(1, lastCol + 1, 1, missing.length).setValues([missing])
    .setFontWeight('bold').setBackground('#1f2a22').setFontColor('#ffffff');
  Db_.flush_(sheetName);
}
