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
const BACKUP_PREFIX_ = 'HORECA-BACKUP-';

// Onglets remis à zéro par « Vider » — tout ce qui est transactionnel, jamais la configuration.
const TRANSACTIONAL_SHEETS_ = [
  'Achats', 'Achats_Lignes', 'Reglements',
  'Demandes_Achat', 'Demandes_Achat_Lignes',
  'Bons_Commande', 'Bons_Commande_Lignes', 'Bons_Commande_Sources', 'Bons_Commande_Receptions',
  'Commandes', 'Commandes_Lignes', 'Livraisons', 'Livraisons_Lignes',
  'Receptions', 'Receptions_Lignes', 'Bons_Anomalies', 'Bons_Anomalies_Lignes',
  'Cessions', 'Cessions_Lignes', 'Inventaires', 'Inventaires_Lignes',
  'Mouvements_Stock', 'Effectifs_Journaliers',
  'Menus', 'Menus_Plats', 'Menus_Lignes', 'Attachements_Jour', 'Attachements_Mois', 'Att_Client_Jours', 'Att_Client_Lignes', 'Att_Client_Mois', 'Audit_Log'
];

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
    audit_(s, 'CLEAR', 'Spreadsheet', '', { onglets_vides: cleared, sauvegarde: safety.name });
    return { onglets_vides: cleared, sauvegarde: safety };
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
      if (values.length) liveSheet.getRange(1, 1, values.length, values[0].length).setValues(values);
      restored++;
    });
    audit_(s, 'RESTORE', 'Spreadsheet', fileId, { onglets_restaures: restored, sauvegarde_avant: safety.name });
    return { onglets_restaures: restored, sauvegarde_avant: safety };
  }
};
