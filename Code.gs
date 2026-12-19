/**
 * Code.gs — point d'entrée de l'application web et routeur sécurisé.
 *
 * Déploiement : Déployer > Application Web > Exécuter en tant que : MOI, Accès : Tout le monde.
 * Comme tout le monde peut appeler le serveur, la sécurité repose sur UNE porte d'entrée :
 * apiCall(token, action, payload) → session valide → droit sur le module → exécution.
 * Aucune autre fonction publique ne renvoie de données métier.
 */

function doGet(e) {
  const t = HtmlService.createTemplateFromFile('Index_UI');
  t.brand = brandingJson_({ pwa: !!(e && e.parameter && e.parameter.pwa) }); // pwa=1 : ouverte depuis le site installable (docs/), qui porte déjà son propre bouton « Installer » // nom, logo et couleurs pour la page de connexion
  return t.evaluate()
    .setTitle(PRODUIT_NOM_)
    .addMetaTag('viewport', 'width=device-width, initial-scale=1')
    .setXFrameOptionsMode(HtmlService.XFrameOptionsMode.ALLOWALL);
}

function include_(file) { return HtmlService.createHtmlOutputFromFile(file).getContent(); }

// Vue HTML associée à chaque module (les autres affichent « module à venir »)
const VIEWS_ = { CONFIG: 'Config_UI', CATALOGUE: 'Catalogue_UI', ACHATS: 'Achats_UI', MAGASIN: 'Magasin_UI',
  OPS_COMMANDES: 'Commandes_UI', PORTAIL_COMMANDES: 'Commandes_UI',
  OPS_RECEPTIONS: 'Receptions_UI', PORTAIL_RECEPTIONS: 'Receptions_UI',
  PORTAIL_SORTIES: 'Sorties_UI', PORTAIL_EFFECTIFS: 'Effectifs_UI', PORTAIL_PRJ: 'PRJ_UI',
  OPS_INVENTAIRES: 'Inventaires_UI', PORTAIL_INVENTAIRES: 'Inventaires_UI', OPS_CESSIONS: 'Cessions_UI',
  ATTACHEMENTS: 'Attachements_UI', DASHBOARD: 'Dashboard_UI', REPORTING: 'Reporting_UI',
  DEMANDES_ACHAT: 'DemandesAchat_UI', BONS_COMMANDE: 'BonsCommande_UI', PAIEMENTS: 'Paiements_UI',
  RECETTES: 'Recettes_UI', MENUS: 'Menus_UI', PREVISIONS: 'Previsions_UI', CAISSE: 'Caisse_UI', INCIDENTS: 'Incidents_UI', PERTES: 'Pertes_UI', RAPPORT_JOUR: 'RapportJour_UI', AIDE: 'Aide_UI', ACCUEIL: 'Accueil_UI', ASSISTANT: 'Assistant_UI' };

/**
 * Registre des actions. Champs :
 *   module : code du module dont l'utilisateur doit avoir le droit   level : 'view' | 'edit'
 *   droit  : droit spécifique en plus du module (ex. VOIR_PRIX_ACHAT)
 *   admin  : true = réservé au Gérant                                 fn : (session, payload) => données
 * Les fonctions sont enveloppées (=>) car les fichiers .gs se chargent dans un ordre non garanti.
 * Pour ajouter un module : une ligne ici + son service.
 */
const ACTIONS_ = {
  'auth.context':        { fn: function (s) { return Auth_.context_(s); } },
  'auth.changePassword': { fn: function (s, p) { return Auth_.changePassword(s, p); } },
  'signataires.liste':   { fn: function (s, p) { Auth_.assertSite_(s, str_(p.site_id)); return Signataires_.liste(s, str_(p.site_id)); } },
  'assistant.etat':      { admin: true, fn: function (s) { return Assistant_.etat(s); } },
  'assistant.terminer':  { admin: true, fn: function (s) { return Assistant_.terminer(s); } },
  'accueil.summary':     { fn: function (s) { return Accueil_.summary(s); } },
  'notifications.counts': { fn: function (s) { return Notifications_.counts(s); } },

  'config.bootstrap':       { admin: true, module: 'CONFIG', level: 'view', fn: function (s) { return Config_.bootstrap(s); } },
  'config.saveEntreprise':  { admin: true, module: 'CONFIG', level: 'edit', fn: function (s, p) { return Config_.saveEntreprise(s, p); } },
  'config.saveLogo':        { admin: true, module: 'CONFIG', level: 'edit', fn: function (s, p) { return Config_.saveLogo(s, p); } },
  'config.saveTheme':       { admin: true, module: 'CONFIG', level: 'edit', fn: function (s, p) { return Config_.saveTheme(s, p); } },
  'config.saveParams':      { admin: true, module: 'CONFIG', level: 'edit', fn: function (s, p) { return Config_.saveParams(s, p); } },
  'config.saveSite':        { admin: true, module: 'CONFIG', level: 'edit', fn: function (s, p) { return Config_.saveSite(s, p); } },
  'config.savePersonnel':   { admin: true, module: 'CONFIG', level: 'edit', fn: function (s, p) { return Config_.savePersonnel(s, p); } },
  'config.deletePersonnel': { admin: true, module: 'CONFIG', level: 'edit', fn: function (s, p) { return Config_.deletePersonnel(s, p); } },
  'config.saveUser':        { admin: true, module: 'CONFIG', level: 'edit', fn: function (s, p) { return Config_.saveUser(s, p); } },
  'config.resetPassword':   { admin: true, module: 'CONFIG', level: 'edit', fn: function (s, p) { return Config_.resetPassword(s, p); } },

  'bdd.stats':        { admin: true, module: 'CONFIG', level: 'view', fn: function (s) { return Bdd_.stats(s); } },
  'sauvegardes.etat':        { admin: true, module: 'CONFIG', level: 'view', fn: function (s, p) { return SauvegardesApp_.run('etat', s, p); } },
  'sauvegardes.creer':       { admin: true, module: 'CONFIG', level: 'edit', fn: function (s, p) { return SauvegardesApp_.run('creer', s, p); } },
  'sauvegardes.telecharger': { admin: true, module: 'CONFIG', level: 'edit', fn: function (s, p) { return SauvegardesApp_.run('telecharger', s, p); } },
  'sauvegardes.supprimer':   { admin: true, module: 'CONFIG', level: 'edit', fn: function (s, p) { return SauvegardesApp_.run('supprimer', s, p); } },
  'sauvegardes.restaurer':   { admin: true, module: 'CONFIG', level: 'edit', fn: function (s, p) { return SauvegardesApp_.run('restaurer', s, p); } },
  'bdd.backup':       { admin: true, module: 'CONFIG', level: 'edit', fn: function (s, p) { return Bdd_.backup(s, p); } },
  'bdd.listBackups':  { admin: true, module: 'CONFIG', level: 'view', fn: function (s) { return Bdd_.listBackups(s); } },
  'bdd.sante':        { admin: true, module: 'CONFIG', level: 'view', fn: function (s) { return Bdd_.sante(s); } },
  'bdd.optimiser':    { admin: true, module: 'CONFIG', level: 'edit', fn: function (s, p) { return Bdd_.optimiser(s, p); } },
  'bdd.clear':        { admin: true, module: 'CONFIG', level: 'edit', fn: function (s, p) { return Bdd_.clear(s, p); } },
  'bdd.reinitialiser': { admin: true, module: 'CONFIG', level: 'edit', fn: function (s, p) { return Bdd_.reinitialiser(s, p); } },
  'bdd.restore':      { admin: true, module: 'CONFIG', level: 'edit', fn: function (s, p) { return Bdd_.restore(s, p); } },

  'catalogue.list':   { module: 'CATALOGUE', level: 'view', fn: function (s) { return Catalogue_.list(s); } },
  'catalogue.import': { module: 'CATALOGUE', level: 'view', fn: function (s, p) { return Catalogue_.import(s, p); } },
  'catalogue.save':   { module: 'CATALOGUE', level: 'edit', fn: function (s, p) { return Catalogue_.save(s, p); } },

  // Achats : les prix d'achat sont partout, donc VOIR_PRIX_ACHAT est exigé pour tout le module
  'achats.bootstrap':     { module: 'ACHATS', level: 'view', droit: 'VOIR_PRIX_ACHAT', fn: function (s) { return Achats_.bootstrap(s); } },
  'achats.detail':        { module: 'ACHATS', level: 'view', droit: 'VOIR_PRIX_ACHAT', fn: function (s, p) { return Achats_.detail(s, p); } },
  'achats.save':          { module: 'ACHATS', level: 'edit', droit: 'VOIR_PRIX_ACHAT', fn: function (s, p) { return Achats_.save(s, p); } },
  // Paiement : réservé au DAF (module PAIEMENTS en édition) ; le service Achats_.addReglement revérifie le rôle DAF, même pour le Gérant.
  'achats.addReglement':  { module: 'PAIEMENTS', level: 'edit', droit: 'VOIR_FINANCES', fn: function (s, p) { return Achats_.addReglement(s, p); } },
  'paiements.bootstrap':  { module: 'PAIEMENTS', level: 'view', droit: 'VOIR_FINANCES', fn: function (s) { return Paiements_.bootstrap(s); } },
  'achats.cancel':        { admin: true, module: 'ACHATS', level: 'edit', fn: function (s, p) { return Achats_.cancel(s, p); } },
  'fournisseurs.save':    { module: 'ACHATS', level: 'edit', droit: 'VOIR_PRIX_ACHAT', fn: function (s, p) { return Fournisseurs_.save(s, p); } },
  // Incidents et réclamations (chaîne : problème → cause → action → responsable → échéance → contrôle)
  'incidents.bootstrap':    { module: 'INCIDENTS', level: 'view', fn: function (s) { return Incidents_.bootstrap(s); } },
  'incidents.save':         { module: 'INCIDENTS', level: 'edit', fn: function (s, p) { return Incidents_.save(s, p); } },
  'incidents.addAction':    { module: 'INCIDENTS', level: 'edit', fn: function (s, p) { return Incidents_.addAction(s, p); } },
  'incidents.actionFaite':  { module: 'INCIDENTS', level: 'edit', fn: function (s, p) { return Incidents_.actionFaite(s, p); } },
  'incidents.controler':    { module: 'INCIDENTS', level: 'edit', fn: function (s, p) { return Incidents_.controler(s, p); } },
  // Pertes et gaspillage : sortie de stock avec motif, coût repris dans le PRJ
  'pertes.bootstrap':       { module: 'PERTES', level: 'view', fn: function (s, p) { return Pertes_.bootstrap(s, p); } },
  'pertes.stock':           { module: 'PERTES', level: 'view', fn: function (s, p) { return Pertes_.stock(s, p); } },
  'pertes.saisir':          { module: 'PERTES', level: 'edit', fn: function (s, p) { return Pertes_.saisir(s, p); } },
  // Rapport quotidien de la base
  'rapportJour.jour':        { module: 'RAPPORT_JOUR', level: 'view', fn: function (s, p) { return RapportJour_.jour(s, p); } },
  'rapportJour.save':        { module: 'RAPPORT_JOUR', level: 'edit', fn: function (s, p) { return RapportJour_.save(s, p); } },
  'rapportJour.transmettre': { module: 'RAPPORT_JOUR', level: 'edit', fn: function (s, p) { return RapportJour_.transmettre(s, p); } },
  'rapportJour.rouvrir':     { module: 'RAPPORT_JOUR', level: 'view', fn: function (s, p) { return RapportJour_.rouvrir(s, p); } },

  // Caisse du site : demande d'alimentation → validation (Opération) → versement (DAF) → achats locaux → clôture ; les contrôles de rôle sont refaits dans le service
  'caisse.bootstrap':       { module: 'CAISSE', level: 'view', fn: function (s) { return Caisse_.bootstrap(s); } },
  'caisse.signataires':     { module: 'CAISSE', level: 'view', fn: function (s, p) { return Caisse_.signataires(s, p); } },
  'caisse.demander':        { module: 'CAISSE', level: 'edit', fn: function (s, p) { return Caisse_.demander(s, p); } },
  'caisse.valider':         { module: 'CAISSE', level: 'view', fn: function (s, p) { return Caisse_.valider(s, p); } },
  'caisse.rejeter':         { module: 'CAISSE', level: 'view', fn: function (s, p) { return Caisse_.rejeter(s, p); } },
  'caisse.confirmerReception': { module: 'CAISSE', level: 'view', fn: function (s, p) { return Caisse_.confirmerReception(s, p); } },
  'signature.verifier':    { fn: function (s, p) { return ESign_.verifier(s, p); } },
  'caisse.verser':          { module: 'CAISSE', level: 'view', fn: function (s, p) { return Caisse_.verser(s, p); } },
  'caisse.depenser':        { module: 'CAISSE', level: 'edit', fn: function (s, p) { return Caisse_.depenser(s, p); } },
  'caisse.annulerDepense':  { module: 'CAISSE', level: 'view', fn: function (s, p) { return Caisse_.annulerDepense(s, p); } },
  'caisse.demanderCloture': { module: 'CAISSE', level: 'edit', fn: function (s, p) { return Caisse_.demanderCloture(s, p); } },
  'caisse.validerCloture':  { module: 'CAISSE', level: 'view', fn: function (s, p) { return Caisse_.validerCloture(s, p); } },
  'caisse.rouvrirCloture':  { module: 'CAISSE', level: 'view', fn: function (s, p) { return Caisse_.rouvrirCloture(s, p); } },

  // Rapports : un seul écran, le service revérifie le module propre à chaque rapport
  'rapports.bootstrap':     { module: 'REPORTING', level: 'view', fn: function (s) { return Hub_.bootstrap(s); } },
  'rapports.document':      { module: 'REPORTING', level: 'view', fn: function (s, p) { return Hub_.document(s, p); } },
  'rapports.run':           { module: 'REPORTING', level: 'view', fn: function (s, p) { return Hub_.run(s, p); } },

  'magasin.stock':        { module: 'MAGASIN', level: 'view', fn: function (s) { return Magasin_.stock(s); } },
  'magasin.global':       { module: 'MAGASIN', level: 'view', fn: function (s) { return Magasin_.global(s); } },
  'magasin.export':       { module: 'MAGASIN', level: 'view', fn: function (s) { return Magasin_.exportData(s); } },

  // Bons de commande : prix fournisseurs partout, donc VOIR_PRIX_ACHAT exigé (comme le module Achats)
  'bonsCommande.bootstrap': { module: 'BONS_COMMANDE', level: 'view', droit: 'VOIR_PRIX_ACHAT', fn: function (s) { return BonsCommande_.bootstrap(s); } },
  'bonsCommande.generate':  { module: 'BONS_COMMANDE', level: 'edit', droit: 'VOIR_PRIX_ACHAT', fn: function (s, p) { return BonsCommande_.generate(s, p); } },
  'bonsCommande.save':      { module: 'BONS_COMMANDE', level: 'edit', droit: 'VOIR_PRIX_ACHAT', fn: function (s, p) { return BonsCommande_.save(s, p); } },
  'bonsCommande.remove':    { module: 'BONS_COMMANDE', level: 'edit', droit: 'VOIR_PRIX_ACHAT', fn: function (s, p) { return BonsCommande_.remove(s, p); } },
  'bonsCommande.submit':    { module: 'BONS_COMMANDE', level: 'edit', droit: 'VOIR_PRIX_ACHAT', fn: function (s, p) { return BonsCommande_.submit(s, p); } },
  'bonsCommande.submitAll': { module: 'BONS_COMMANDE', level: 'edit', droit: 'VOIR_PRIX_ACHAT', fn: function (s) { return BonsCommande_.submitAll(s); } },
  'bonsCommande.validateOps':   { module: 'BONS_COMMANDE', level: 'edit', droit: 'VOIR_PRIX_ACHAT', fn: function (s, p) { return BonsCommande_.validateOps(s, p); } },
  'bonsCommande.approveGerant': { module: 'BONS_COMMANDE', level: 'edit', droit: 'VOIR_PRIX_ACHAT', fn: function (s, p) { return BonsCommande_.approveGerant(s, p); } },
  'bonsCommande.returnBc':      { module: 'BONS_COMMANDE', level: 'edit', droit: 'VOIR_PRIX_ACHAT', fn: function (s, p) { return BonsCommande_.returnBc(s, p); } },
  'bonsCommande.send':      { module: 'BONS_COMMANDE', level: 'edit', droit: 'VOIR_PRIX_ACHAT', fn: function (s, p) { return BonsCommande_.send(s, p); } },
  'bonsCommande.reopen':    { module: 'BONS_COMMANDE', level: 'edit', droit: 'VOIR_PRIX_ACHAT', fn: function (s, p) { return BonsCommande_.reopen(s, p); } },
  'bonsCommande.cancel':    { module: 'BONS_COMMANDE', level: 'edit', droit: 'VOIR_PRIX_ACHAT', fn: function (s, p) { return BonsCommande_.cancel(s, p); } },
  'bonsCommande.close':     { module: 'BONS_COMMANDE', level: 'edit', droit: 'VOIR_PRIX_ACHAT', fn: function (s, p) { return BonsCommande_.close(s, p); } },
  'bonsCommande.receive':   { module: 'BONS_COMMANDE', level: 'edit', droit: 'VOIR_PRIX_ACHAT', fn: function (s, p) { return BonsCommande_.receive(s, p); } },
  'bonsCommande.saveRegle': { module: 'BONS_COMMANDE', level: 'edit', droit: 'VOIR_PRIX_ACHAT', fn: function (s, p) { return BonsCommande_.saveRegle(s, p); } },

  // Commandes / Réceptions : bootstrap sans garde de module (accessible aux deux menus qui y mènent) ;
  // le service vérifie lui-même PORTAIL_* ou OPS_* selon Auth_.can_. Les actions d'écriture, elles, sont bien gardées.
  'commandes.bootstrap':  { fn: function (s) { return Commandes_.bootstrap(s); } },
  'commandes.proposition': { module: 'PORTAIL_COMMANDES', level: 'view', fn: function (s, p) { return Commandes_.proposition(s, p); } },
  'commandes.fiche':      { module: 'PORTAIL_COMMANDES', level: 'view', fn: function (s, p) { return Commandes_.fiche(s, p); } },
  'commandes.depuisStock': { module: 'PORTAIL_COMMANDES', level: 'edit', fn: function (s, p) { return Commandes_.genererDepuisStock(s, p); } },
  'commandes.save':       { module: 'PORTAIL_COMMANDES', level: 'edit', fn: function (s, p) { return Commandes_.create(s, p); } },
  'commandes.validate':   { module: 'OPS_COMMANDES', level: 'edit', fn: function (s, p) { return Commandes_.validate(s, p); } },
  'commandes.cancelValidation': { module: 'OPS_COMMANDES', level: 'edit', fn: function (s, p) { return Commandes_.cancelValidation(s, p); } },

  'demandesAchat.bootstrap': { module: 'DEMANDES_ACHAT', level: 'view', fn: function (s) { return DemandesAchat_.bootstrap(s); } },
  'demandesAchat.approve':   { module: 'DEMANDES_ACHAT', level: 'edit', fn: function (s, p) { return DemandesAchat_.approve(s, p); } },
  'demandesAchat.reject':    { module: 'DEMANDES_ACHAT', level: 'edit', fn: function (s, p) { return DemandesAchat_.reject(s, p); } },
  'commandes.dispatch':   { module: 'OPS_COMMANDES', level: 'edit', droit: 'VOIR_PRIX_ACHAT', fn: function (s, p) { return Commandes_.dispatch(s, p); } },

  'receptions.bootstrap': { fn: function (s) { return Receptions_.bootstrap(s); } },
  'receptions.save':      { module: 'PORTAIL_RECEPTIONS', level: 'edit', fn: function (s, p) { return Receptions_.save(s, p); } },

  'sorties.bootstrap':   { module: 'PORTAIL_SORTIES', level: 'view', fn: function (s, p) { return Sorties_.bootstrap(s, p); } },
  'sorties.save':        { module: 'PORTAIL_SORTIES', level: 'edit', fn: function (s, p) { return Sorties_.save(s, p); } },
  'recettes.bootstrap':  { module: 'RECETTES', level: 'view', fn: function (s) { return Recettes_.bootstrap(s); } },
  'recettes.save':       { module: 'RECETTES', level: 'edit', fn: function (s, p) { return Recettes_.save(s, p); } },
  'recettes.remove':     { module: 'RECETTES', level: 'edit', fn: function (s, p) { return Recettes_.remove(s, p); } },
  'menus.semaine':       { module: 'MENUS', level: 'view', fn: function (s, p) { return Menus_.semaine(s, p); } },
  'menus.copierSemaine': { module: 'MENUS', level: 'edit', fn: function (s, p) { return Menus_.copierSemaine(s, p); } },
  'previsions.bootstrap': { module: 'PREVISIONS', level: 'view', fn: function (s) { return Previsions_.bootstrap(s); } },
  'previsions.besoins':  { module: 'PREVISIONS', level: 'view', fn: function (s, p) { return Previsions_.besoins(s, p); } },
  'previsions.ecarts':   { module: 'PREVISIONS', level: 'view', fn: function (s, p) { return Previsions_.ecarts(s, p); } },
  'previsions.genererCommande': { module: 'PORTAIL_COMMANDES', level: 'edit', fn: function (s, p) { return Previsions_.genererCommande(s, p); } },
  'menus.day':           { module: 'MENUS', level: 'view', fn: function (s, p) { return Menus_.day(s, p); } },
  'menus.save':          { module: 'MENUS', level: 'edit', fn: function (s, p) { return Menus_.save(s, p); } },
  'menus.sign':          { module: 'MENUS', level: 'edit', fn: function (s, p) { return Menus_.sign(s, p); } },
  'menus.reopen':        { module: 'MENUS', level: 'edit', fn: function (s, p) { return Menus_.reopen(s, p); } },
  'menus.remove':        { module: 'MENUS', level: 'edit', fn: function (s, p) { return Menus_.remove(s, p); } },
  'menus.sortir':        { module: 'PORTAIL_SORTIES', level: 'edit', fn: function (s, p) { return Menus_.sortir(s, p); } },
  'config.saveEffectifsContrat': { admin: true, module: 'CONFIG', level: 'edit', fn: function (s, p) { return Config_.saveEffectifsContrat(s, p); } },
  'effectifs.bootstrap': { module: 'PORTAIL_EFFECTIFS', level: 'view', fn: function (s, p) { return Effectifs_.bootstrap(s, p); } },
  'effectifs.save':      { module: 'PORTAIL_EFFECTIFS', level: 'edit', fn: function (s, p) { return Effectifs_.save(s, p); } },
  'prj.gauge':           { module: 'PORTAIL_PRJ', level: 'view', fn: function (s, p) { return PRJ_.gauge(s, p); } },

  'inventaires.bootstrap': { fn: function (s) { return Inventaires_.bootstrap(s); } },
  'inventaires.start':     { module: 'PORTAIL_INVENTAIRES', level: 'view', fn: function (s, p) { return Inventaires_.start(s, p); } },
  'inventaires.submit':    { module: 'PORTAIL_INVENTAIRES', level: 'edit', fn: function (s, p) { return Inventaires_.submit(s, p); } },
  'inventaires.validate':  { module: 'OPS_INVENTAIRES', level: 'edit', fn: function (s, p) { return Inventaires_.validate(s, p); } },

  'cessions.bootstrap': { module: 'OPS_CESSIONS', level: 'view', fn: function (s) { return Cessions_.bootstrap(s); } },
  'cessions.create':    { module: 'OPS_CESSIONS', level: 'edit', fn: function (s, p) { return Cessions_.create(s, p); } },

  'attachements.daily':          { module: 'ATTACHEMENTS', level: 'view', fn: function (s, p) { return Attachements_.dailyReport(s, p); } },
  'attachements.bootstrap':      { module: 'ATTACHEMENTS', level: 'view', fn: function (s) { return Attachements_.bootstrap(s); } },
  'attachements.getMonth':       { module: 'ATTACHEMENTS', level: 'view', fn: function (s, p) { return Attachements_.getMonth(s, p); } },
  'attachements.generateMonth':  { module: 'ATTACHEMENTS', level: 'edit', fn: function (s, p) { return Attachements_.generateMonth(s, p); } },
  'attachements.validateMonth':  { module: 'ATTACHEMENTS', level: 'edit', fn: function (s, p) { return Attachements_.validateMonth(s, p); } },
  'attclient.day':               { module: 'ATTACHEMENTS', level: 'view', fn: function (s, p) { return AttClient_.day(s, p); } },
  'attclient.saveDay':           { module: 'ATTACHEMENTS', level: 'edit', fn: function (s, p) { return AttClient_.saveDay(s, p); } },
  'attclient.signDay':           { module: 'ATTACHEMENTS', level: 'edit', fn: function (s, p) { return AttClient_.signDay(s, p); } },
  'attclient.reopenDay':         { module: 'ATTACHEMENTS', level: 'edit', fn: function (s, p) { return AttClient_.reopenDay(s, p); } },
  'attclient.month':             { module: 'ATTACHEMENTS', level: 'view', fn: function (s, p) { return AttClient_.month(s, p); } },
  'attclient.validateMonth':     { module: 'ATTACHEMENTS', level: 'edit', fn: function (s, p) { return AttClient_.validateMonth(s, p); } },
  'attclient.reopenMonth':       { admin: true, module: 'ATTACHEMENTS', level: 'edit', fn: function (s, p) { return AttClient_.reopenMonth(s, p); } },
  'config.saveClient':           { admin: true, module: 'CONFIG', level: 'edit', fn: function (s, p) { return Config_.saveClient(s, p); } },
  'config.saveTarifs':           { admin: true, module: 'CONFIG', level: 'edit', fn: function (s, p) { return Config_.saveTarifs(s, p); } },
  'attachements.commentMonth':   { module: 'ATTACHEMENTS', level: 'view', fn: function (s, p) { return Attachements_.commentMonth(s, p); } },

  'dashboard.summary':  { module: 'DASHBOARD', level: 'view', fn: function (s, p) { return Dashboard_.summary(s, p); } },
  'dashboard.pilotage': { module: 'DASHBOARD', level: 'view', fn: function (s) { return Dashboard_.pilotage(s); } },
  'reporting.bootstrap': { module: 'REPORTING', level: 'view', fn: function (s) { return { sites: Auth_.visibleSites_(s).filter(function (x) { return toBool_(x.actif); }).map(function (x) { return { site_id: x.site_id, nom: x.nom }; }),
    categories: Db_.all('Categories').filter(function (c) { return toBool_(c.actif); }).sort(function (a, b) { return a.ordre - b.ordre; }) }; } },
  'reporting.export':   { module: 'REPORTING', level: 'view', fn: function (s, p) { return Dashboard_.exportCsv(s, p); } },
  'reporting.exportData': { module: 'REPORTING', level: 'view', fn: function (s, p) { return Dashboard_.exportData(s, p); } }
};

function apiCall(token, action, payload) {
  try {
    const s = Auth_.session_(token);
    if (!s) return { ok: false, code: 'SESSION', error: 'Session expirée. Veuillez vous reconnecter.' };
    const a = ACTIONS_[action];
    if (!a) return { ok: false, error: 'Action inconnue.' };
    if (s.mustChange && action !== 'auth.changePassword') return { ok: false, code: 'MUST_CHANGE', error: 'Changez votre mot de passe pour continuer.' };
    if (a.admin && s.role !== 'ADMIN') return { ok: false, error: 'Accès réservé au Gérant.' };
    if (a.droit && !Auth_.can_(s, a.droit, 'view')) return { ok: false, error: 'Vous n\'avez pas le droit requis pour cette action.' };
    if (a.module && !Auth_.can_(s, a.module, a.level || 'view')) return { ok: false, error: 'Vous n\'avez pas le droit d\'effectuer cette action.' };
    return { ok: true, data: a.fn(s, payload || {}) };
  } catch (e) { return errorResult_(e); }
}

/** Renvoie le HTML d'un module seulement si l'utilisateur y a droit (le code d'un module interdit n'est jamais envoyé). */
function apiView(token, code) {
  try {
    const s = Auth_.session_(token);
    if (!s) return { ok: false, code: 'SESSION', error: 'Session expirée. Veuillez vous reconnecter.' };
    if (s.mustChange) return { ok: false, code: 'MUST_CHANGE', error: 'Changez votre mot de passe pour continuer.' };
    const m = Db_.find('Modules', function (x) { return x.code === code && x.type === 'module' && toBool_(x.actif); });
    if (!m) fail_('Module inconnu.');
    const allowed = toBool_(m.admin_only) ? s.role === 'ADMIN' : Auth_.can_(s, code, 'view');
    if (!allowed) fail_('Accès refusé à ce module.');
    const vue = code === 'ACCUEIL' ? Accueil_.vue(s) : VIEWS_[code];
    const html = vue
      ? include_(vue)
      : '<div class="py-24 text-center text-stone-500"><h2 class="text-xl font-semibold text-stone-700">' + esc_(m.libelle) + '</h2><p class="mt-2">Ce module sera livré à l\'étape suivante.</p></div>';
    return { ok: true, data: { html: html, can_edit: Auth_.can_(s, code, 'edit') } };
  } catch (e) { return errorResult_(e); }
}
