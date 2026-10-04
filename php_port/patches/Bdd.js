const Bdd_ = {
  stats(s) {
    assertAdmin_(s);
    const rows = TRANSACTIONAL_SHEETS_.map(function (name) { return { sheet: name, lignes: Store_.count(name) }; });
    return { sheets: rows, total: rows.reduce(function (t, r) { return t + r.lignes; }, 0) };
  },

  backup(s, p) {
    assertAdmin_(s);
    const name = BACKUP_PREFIX_ + backupTimestamp_() + (p && p.label ? ' - ' + str_(p.label).slice(0, 40) : '');
    const copy = Store_.backup(name);
    audit_(s, 'BACKUP', 'Base', copy.id, { name: name });
    return { id: copy.id, name: name, url: copy.url };
  },

  listBackups(s) {
    assertAdmin_(s);
    const out = Store_.listBackups();
    out.sort(function (a, b) { return a.date < b.date ? 1 : -1; });
    return out;
  },

  // Remise à zéro des données transactionnelles ; la configuration (sites, utilisateurs, catalogue…) n'est jamais touchée.
  clear(s, p) {
    assertAdmin_(s);
    if (str_(p && p.confirm) !== 'VIDER') fail_('Confirmation invalide : tapez exactement VIDER pour continuer.');
    const safety = this.backup(s, { label: 'avant-vidage' });
    let cleared = 0;
    TRANSACTIONAL_SHEETS_.forEach(function (name) { if (Store_.count(name) > 0) { Store_.truncate(name); cleared++; } });
    Db_.flush_();
    audit_(s, 'CLEAR', 'Base', '', { onglets_vides: cleared, sauvegarde: safety.name });
    return { onglets_vides: cleared, sauvegarde: safety };
  },

  // Taille de chaque table (lignes × colonnes) ; la base MySQL n'a pas la limite de 10 millions de cellules de Google Sheets.
  sante(s) {
    assertAdmin_(s);
    const sheets = Store_.tables().map(function (t) {
      return { sheet: t.name, lignes: t.lignes, colonnes: t.colonnes, cellules: t.lignes * t.colonnes, lignes_vides: 0, colonnes_vides: 0 };
    });
    const total = sheets.reduce(function (t, x) { return t + x.cellules; }, 0);
    sheets.sort(function (a, b) { return b.cellules - a.cellules; });
    const lourds = sheets.filter(function (x) { return x.lignes >= 500000; }).map(function (x) { return x.sheet; });
    const audit = sheets.find(function (x) { return x.sheet === 'Audit_Log'; });
    return { sheets: sheets, cellules: total, limite: CELLULES_MAX_, pourcent: Math.round(total * 1000 / CELLULES_MAX_) / 10, lourds: lourds, audit_lignes: audit ? audit.lignes : 0,
      etat: total > CELLULES_MAX_ * 0.8 || lourds.length ? 'ATTENTION' : 'BON' };
  },

  // Optimisation : purge du journal d'audit plus ancien que N jours puis défragmentation des tables (OPTIMIZE TABLE).
  optimiser(s, p) {
    assertAdmin_(s);
    const jours = Math.max(30, Number(p && p.jours_audit) || 180);
    const safety = this.backup(s, { label: 'avant-optimisation' });
    const avant = this.sante(s);
    const limite = Utilities.formatDate(new Date(Date.now() - jours * 86400000), Session.getScriptTimeZone(), "yyyy-MM-dd'T'HH:mm:ss");
    const nb = Db_.all('Audit_Log').length;
    Db_.replace('Audit_Log', function (o) { return String(o.ts) < limite; }, []);
    const purge = Math.max(0, nb - Db_.all('Audit_Log').length);
    const compactes = Store_.optimize();
    Db_.flush_();
    const apres = this.sante(s);
    audit_(s, 'OPTIMISE', 'Base', '', { audit_purge: purge, onglets_compactes: compactes, lignes_retirees: 0, colonnes_retirees: 0 });
    return { audit_purge: purge, onglets_compactes: compactes, lignes_retirees: 0, colonnes_retirees: 0, cellules_avant: avant.cellules, cellules_apres: apres.cellules, sauvegarde: safety, sante: apres };
  },

  // Remise à l'état d'usine : efface TOUT, puis recrée les données de référence et un compte « admin » neuf (mot de passe temporaire renvoyé une seule fois).
  reinitialiser(s, p) {
    assertAdmin_(s);
    if (str_(p && p.confirm) !== 'REINITIALISER TOUT') fail_('Confirmation invalide : tapez exactement REINITIALISER TOUT pour continuer.');
    ESign_.motDePasse_(s, String((p && p.password) || ''));
    const safety = this.backup(s, { label: 'avant-reinitialisation' });
    ensureAttSheets_(); ensureCatalogue_();
    const anciens = Db_.all('Users').map(function (u) { return u.user_id; });
    const ent = Db_.all('Entreprise')[0] || {};
    if (ent.logo_file_id) { try { DriveApp.getFileById(ent.logo_file_id).setTrashed(true); } catch (e) { /* logo déjà supprimé ou introuvable */ } }
    let vides = 0;
    Object.keys(SCHEMA_).forEach(function (name) { if (Store_.count(name) > 0) { Store_.truncate(name); vides++; } });
    Db_.flush_();
    anciens.forEach(function (id) { try { Auth_.revoke_(id, true); } catch (e) { /* session déjà expirée */ } });
    seedReference_();
    const pw = createAdmin_();
    Db_.flush_();
    audit_(null, 'RESET', 'Base', '', { onglets_vides: vides, sauvegarde: safety.name });
    return { login: 'admin', mot_de_passe: pw, onglets_vides: vides, sauvegarde: safety };
  },

  // Remplace le contenu des tables par celui d'une sauvegarde choisie (une sauvegarde de sécurité est prise avant).
  restore(s, p) {
    assertAdmin_(s);
    if (str_(p && p.confirm) !== 'RESTAURER') fail_('Confirmation invalide : tapez exactement RESTAURER pour continuer.');
    const fileId = str_(p && p.file_id);
    if (!fileId) fail_('Choisissez une sauvegarde.');
    const safety = this.backup(s, { label: 'avant-restauration' });
    const restored = Store_.restore(fileId);
    if (restored < 0) fail_('Cette sauvegarde est introuvable ou inaccessible.');
    Db_.flush_();
    audit_(s, 'RESTORE', 'Base', fileId, { onglets_restaures: restored, sauvegarde_avant: safety.name });
    return { onglets_restaures: restored, sauvegarde_avant: safety };
  }
};
