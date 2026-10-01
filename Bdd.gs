/**
 * Bdd.gs — Maintenance de la base (Gérant uniquement).
 *
 * Sauvegarde : duplique l'intégralité du classeur dans le Drive du compte qui exécute le
 * déploiement (celui qui a fait « Déployer »), horodatée. Une vraie copie complète, pas un export
 * partiel : la façon la plus fiable de tout récupérer en cas de problème.
 *
 * Vider : remet à zéro tout l'historique transactionnel (commandes, stock, achats, effectifs,
 * attachements…) sans toucher à la configuration (sites, utilisateurs, catalogue, paramètres).
 * Une sauvegarde de sécurité est toujours créée automatiquement avant, même si l'admin a oublié.
 *
 * Restaurer : remplace le contenu de chaque onglet par celui d'une sauvegarde choisie, onglet par
 * onglet (correspondance par nom). Là aussi, une sauvegarde de sécurité de l'état actuel est prise
 * avant de commencer, pour ne jamais se retrouver sans filet.
 */
const BACKUP_PREFIX_ = 'BACKUP-'; // la recherche « contient » retrouve aussi les anciennes sauvegardes HORECA-BACKUP-

// Onglets remis à zéro par « Vider » — tout ce qui est transactionnel, jamais la configuration.
const TRANSACTIONAL_SHEETS_ = [
  'Achats', 'Achats_Lignes', 'Reglements',
  'Demandes_Achat', 'Demandes_Achat_Lignes',
  'Bons_Commande', 'Bons_Commande_Lignes', 'Bons_Commande_Sources', 'Bons_Commande_Receptions',
  'Commandes', 'Commandes_Lignes', 'Livraisons', 'Livraisons_Lignes',
  'Receptions', 'Receptions_Lignes', 'Bons_Anomalies', 'Bons_Anomalies_Lignes',
  'Cessions', 'Cessions_Lignes', 'Inventaires', 'Inventaires_Lignes',
  'Mouvements_Stock', 'Effectifs_Journaliers',
  'Menus', 'Menus_Plats', 'Menus_Lignes', 'Attachements_Jour', 'Attachements_Mois', 'Att_Client_Jours', 'Att_Client_Lignes', 'Att_Client_Mois', 'Audit_Log',
  'Caisse_Demandes', 'Caisse_Depenses', 'Signatures', 'Incidents', 'Incidents_Actions', 'Pertes', 'Rapports_Jour'
];
const CELLULES_MAX_ = 10000000; // limite Google Sheets par classeur
const LIGNES_LIBRES_ = 200, COLONNES_LIBRES_ = 5;

function backupTimestamp_() { return Utilities.formatDate(new Date(), Session.getScriptTimeZone(), 'yyyy-MM-dd_HH-mm-ss'); }

function assertAdmin_(s) { if (s.role !== 'ADMIN') fail_('Réservé au Gérant.'); }

const Bdd_ = {
  stats(s) {
    assertAdmin_(s);
    const ss = Db_.ss_();
    const rows = TRANSACTIONAL_SHEETS_.map(function (name) {
      const sh = ss.getSheetByName(name);
      return { sheet: name, lignes: sh ? Math.max(0, sh.getLastRow() - 1) : 0 };
    });
    return { sheets: rows, total: rows.reduce(function (t, r) { return t + r.lignes; }, 0) };
  },

  backup(s, p) {
    assertAdmin_(s);
    const name = BACKUP_PREFIX_ + backupTimestamp_() + (p && p.label ? ' - ' + str_(p.label).slice(0, 40) : '');
    const copy = Db_.ss_().copy(name);
    audit_(s, 'BACKUP', 'Spreadsheet', copy.getId(), { name: name });
    return { id: copy.getId(), name: name, url: copy.getUrl() };
  },

  listBackups(s) {
    assertAdmin_(s);
    const out = [];
    const it = DriveApp.searchFiles("title contains '" + BACKUP_PREFIX_ + "' and trashed = false");
    while (it.hasNext()) {
      const f = it.next();
      out.push({ id: f.getId(), name: f.getName(), date: f.getDateCreated().toISOString(), url: f.getUrl() });
    }
    out.sort(function (a, b) { return a.date < b.date ? 1 : -1; });
    return out;
  },

  // Remise à zéro des données transactionnelles ; la configuration (sites, utilisateurs, catalogue…) n'est jamais touchée.
  clear(s, p) {
    assertAdmin_(s);
    if (str_(p && p.confirm) !== 'VIDER') fail_('Confirmation invalide : tapez exactement VIDER pour continuer.');
    const safety = this.backup(s, { label: 'avant-vidage' });
    const ss = Db_.ss_();
    let cleared = 0;
    TRANSACTIONAL_SHEETS_.forEach(function (name) {
      const sh = ss.getSheetByName(name);
      if (!sh || sh.getLastRow() < 2) return;
      sh.getRange(2, 1, sh.getLastRow() - 1, Math.max(sh.getLastColumn(), 1)).clearContent();
      cleared++;
    });
    Db_.flush_();
    audit_(s, 'CLEAR', 'Spreadsheet', '', { onglets_vides: cleared, sauvegarde: safety.name });
    return { onglets_vides: cleared, sauvegarde: safety };
  },

  // Taille de chaque onglet et part de la limite Google (10 millions de cellules allouées par classeur).
  sante(s) {
    assertAdmin_(s);
    const sheets = Db_.ss_().getSheets().map(function (sh) {
      const lignes = Math.max(0, sh.getLastRow() - 1), cellules = sh.getMaxRows() * sh.getMaxColumns();
      return { sheet: sh.getName(), lignes: lignes, colonnes: sh.getLastColumn(), cellules: cellules, lignes_vides: sh.getMaxRows() - sh.getLastRow(), colonnes_vides: sh.getMaxColumns() - sh.getLastColumn() };
    });
    const total = sheets.reduce(function (t, x) { return t + x.cellules; }, 0);
    sheets.sort(function (a, b) { return b.cellules - a.cellules; });
    const lourds = sheets.filter(function (x) { return x.lignes >= 20000; }).map(function (x) { return x.sheet; });
    const audit = sheets.find(function (x) { return x.sheet === 'Audit_Log'; });
    return { sheets: sheets, cellules: total, limite: CELLULES_MAX_, pourcent: Math.round(total * 1000 / CELLULES_MAX_) / 10, lourds: lourds, audit_lignes: audit ? audit.lignes : 0,
      etat: total > CELLULES_MAX_ * 0.8 || lourds.length ? 'ATTENTION' : 'BON' };
  },

  // Optimisation : (1) purge du journal d'audit plus ancien que N jours, (2) suppression des lignes vides au milieu des données,
  // (3) retrait des lignes et colonnes vides en excès (elles comptent dans la limite et ralentissent le classeur).
  // Aucune donnée métier n'est supprimée ; une sauvegarde de sécurité est prise avant.
  optimiser(s, p) {
    assertAdmin_(s);
    const jours = Math.max(30, Number(p && p.jours_audit) || 180);
    const safety = this.backup(s, { label: 'avant-optimisation' });
    const ss = Db_.ss_(), avant = this.sante(s);
    const limite = Utilities.formatDate(new Date(Date.now() - jours * 86400000), Session.getScriptTimeZone(), "yyyy-MM-dd'T'HH:mm:ss");
    let purge = 0, compactes = 0;
    if (ss.getSheetByName('Audit_Log')) {
      const nb = Db_.all('Audit_Log').length;
      Db_.replace('Audit_Log', function (o) { return String(o.ts) < limite; }, []);
      purge = Math.max(0, nb - Db_.all('Audit_Log').length);
    }
    ss.getSheets().forEach(function (sh) {
      const name = sh.getName(); if (sh.getLastRow() < 2) return;
      Db_.flush_(name);
      if (Db_.raw_(name).rows.length < sh.getLastRow() - 1) { Db_.replace(name, function () { return false; }, []); compactes++; }
    });
    let lignes = 0, colonnes = 0;
    ss.getSheets().forEach(function (sh) {
      const lr = Math.max(sh.getLastRow(), 1), lc = Math.max(sh.getLastColumn(), 1);
      const exL = sh.getMaxRows() - (lr + LIGNES_LIBRES_), exC = sh.getMaxColumns() - (lc + COLONNES_LIBRES_);
      if (exL > 0) { sh.deleteRows(lr + LIGNES_LIBRES_ + 1, exL); lignes += exL; }
      if (exC > 0) { sh.deleteColumns(lc + COLONNES_LIBRES_ + 1, exC); colonnes += exC; }
    });
    SpreadsheetApp.flush(); Db_.flush_();
    const apres = this.sante(s);
    audit_(s, 'OPTIMISE', 'Spreadsheet', '', { audit_purge: purge, onglets_compactes: compactes, lignes_retirees: lignes, colonnes_retirees: colonnes });
    return { audit_purge: purge, onglets_compactes: compactes, lignes_retirees: lignes, colonnes_retirees: colonnes, cellules_avant: avant.cellules, cellules_apres: apres.cellules, sauvegarde: safety, sante: apres };
  },

  // Remise à l'état d'usine : efface TOUT (sites, clients, utilisateurs, catalogue, paramètres, nom et logo de l'entreprise, journal, signatures…),
  // puis recrée les données de référence et un compte « admin » neuf. Réservé au Gérant, avec son mot de passe et la confirmation écrite.
  // Une sauvegarde complète est prise avant ; le nouveau mot de passe temporaire est renvoyé une seule fois.
  reinitialiser(s, p) {
    assertAdmin_(s);
    if (str_(p && p.confirm) !== 'REINITIALISER TOUT') fail_('Confirmation invalide : tapez exactement REINITIALISER TOUT pour continuer.');
    ESign_.motDePasse_(s, String((p && p.password) || ''));
    const safety = this.backup(s, { label: 'avant-reinitialisation' });
    ensureAttSheets_(); ensureCatalogue_();
    const ss = Db_.ss_(), anciens = Db_.all('Users').map(function (u) { return u.user_id; });
    const ent = Db_.all('Entreprise')[0] || {};
    if (ent.logo_file_id) { try { DriveApp.getFileById(ent.logo_file_id).setTrashed(true); } catch (e) { /* logo déjà supprimé ou introuvable */ } }
    let vides = 0;
    Object.keys(SCHEMA_).forEach(function (name) {
      const sh = ss.getSheetByName(name);
      if (!sh || sh.getLastRow() < 2) return;
      sh.getRange(2, 1, sh.getLastRow() - 1, Math.max(sh.getLastColumn(), 1)).clearContent(); vides++;
    });
    Db_.flush_();
    anciens.forEach(function (id) { try { Auth_.revoke_(id, true); } catch (e) { /* session déjà expirée */ } });
    seedReference_();
    const pw = createAdmin_();
    Db_.flush_();
    audit_(null, 'RESET', 'Spreadsheet', '', { onglets_vides: vides, sauvegarde: safety.name });
    return { login: 'admin', mot_de_passe: pw, onglets_vides: vides, sauvegarde: safety };
  },

  // Remplace le contenu de chaque onglet existant par celui de la sauvegarde choisie (correspondance par nom).
  restore(s, p) {
    assertAdmin_(s);
    if (str_(p && p.confirm) !== 'RESTAURER') fail_('Confirmation invalide : tapez exactement RESTAURER pour continuer.');
    const fileId = str_(p && p.file_id);
    if (!fileId) fail_('Choisissez une sauvegarde.');
    let backupSS;
    try { backupSS = SpreadsheetApp.openById(fileId); } catch (e) { fail_('Cette sauvegarde est introuvable ou inaccessible.'); }

    const safety = this.backup(s, { label: 'avant-restauration' });
    const liveSS = Db_.ss_();
    let restored = 0;
    backupSS.getSheets().forEach(function (bSheet) {
      const liveSheet = liveSS.getSheetByName(bSheet.getName());
      if (!liveSheet) return; // onglet absent du classeur actuel : ignoré, jamais créé à la volée ici
      const lastRow = Math.max(liveSheet.getLastRow(), 1), lastCol = Math.max(liveSheet.getLastColumn(), 1);
      liveSheet.getRange(1, 1, lastRow, lastCol).clearContent();
      const values = bSheet.getDataRange().getValues();
      if (values.length) {
        if (values.length > liveSheet.getMaxRows()) liveSheet.insertRowsAfter(liveSheet.getMaxRows(), values.length - liveSheet.getMaxRows() + 500);
        if (values[0].length > liveSheet.getMaxColumns()) liveSheet.insertColumnsAfter(liveSheet.getMaxColumns(), values[0].length - liveSheet.getMaxColumns());
        liveSheet.getRange(1, 1, values.length, values[0].length).setValues(values);
      }
      restored++;
    });
    Db_.flush_();
    audit_(s, 'RESTORE', 'Spreadsheet', fileId, { onglets_restaures: restored, sauvegarde_avant: safety.name });
    return { onglets_restaures: restored, sauvegarde_avant: safety };
  }
};
