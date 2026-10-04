<?php
// Fichier généré à partir de Bdd.gs par outils/php_transpile.cjs — ne pas modifier à la main.
return ['decl' => function () {
$GLOBALS['backupTimestamp_'] = new JsFn(function($__this) {
return js_call($GLOBALS['Utilities'], 'formatDate', js_new('Date', []), js_call($GLOBALS['Session'], 'getScriptTimeZone'), 'yyyy-MM-dd_HH-mm-ss');
});
$GLOBALS['assertAdmin_'] = new JsFn(function($__this, $s = null) {
if (!js_seq(js_get($s, 'role'), 'ADMIN')) {
js_cf('fail_', 'Réservé au Gérant.');
}
});
}, 'run' => function () {
$GLOBALS['BACKUP_PREFIX_'] = 'BACKUP-';
$GLOBALS['TRANSACTIONAL_SHEETS_'] = js_arr(['Achats', 'Achats_Lignes', 'Reglements', 'Demandes_Achat', 'Demandes_Achat_Lignes', 'Bons_Commande', 'Bons_Commande_Lignes', 'Bons_Commande_Sources', 'Bons_Commande_Receptions', 'Commandes', 'Commandes_Lignes', 'Livraisons', 'Livraisons_Lignes', 'Receptions', 'Receptions_Lignes', 'Bons_Anomalies', 'Bons_Anomalies_Lignes', 'Cessions', 'Cessions_Lignes', 'Inventaires', 'Inventaires_Lignes', 'Mouvements_Stock', 'Effectifs_Journaliers', 'Menus', 'Menus_Plats', 'Menus_Lignes', 'Attachements_Jour', 'Attachements_Mois', 'Att_Client_Jours', 'Att_Client_Lignes', 'Att_Client_Mois', 'Audit_Log', 'Caisse_Demandes', 'Caisse_Depenses', 'Signatures', 'Incidents', 'Incidents_Actions', 'Pertes', 'Rapports_Jour']);
$GLOBALS['CELLULES_MAX_'] = 10000000;
$GLOBALS['LIGNES_LIBRES_'] = 200;
$GLOBALS['COLONNES_LIBRES_'] = 5;
$GLOBALS['Bdd_'] = js_obj(['stats' => new JsFn(function($__this, $s = null) {
js_cf('assertAdmin_', $s);
$rows = js_call($GLOBALS['TRANSACTIONAL_SHEETS_'], 'map', new JsFn(function($__this, $name = null) {
return js_obj(['sheet' => $name, 'lignes' => js_call($GLOBALS['Store_'], 'count', $name)]);
}));
return js_obj(['sheets' => $rows, 'total' => js_call($rows, 'reduce', new JsFn(function($__this, $t = null, $r = null) {
return js_add($t, js_get($r, 'lignes'));
}), 0)]);
}), 'backup' => new JsFn(function($__this, $s = null, $p = null) {
js_cf('assertAdmin_', $s);
$name = js_add(js_add($GLOBALS['BACKUP_PREFIX_'], js_cf('backupTimestamp_')), ((js_truthy($p) && js_truthy(js_get($p, 'label'))) ? js_add(' - ', js_call(js_cf('str_', js_get($p, 'label')), 'slice', 0, 40)) : ''));
$copy = js_call($GLOBALS['Store_'], 'backup', $name);
js_cf('audit_', $s, 'BACKUP', 'Base', js_get($copy, 'id'), js_obj(['name' => $name]));
return js_obj(['id' => js_get($copy, 'id'), 'name' => $name, 'url' => js_get($copy, 'url')]);
}), 'listBackups' => new JsFn(function($__this, $s = null) {
js_cf('assertAdmin_', $s);
$out = js_call($GLOBALS['Store_'], 'listBackups');
js_call($out, 'sort', new JsFn(function($__this, $a = null, $b = null) {
return (js_lt(js_get($a, 'date'), js_get($b, 'date')) ? 1 : (-1));
}));
return $out;
}), 'clear' => new JsFn(function($__this, $s = null, $p = null) {
js_cf('assertAdmin_', $s);
if (!js_seq(js_cf('str_', (js_truthy($__t0 = $p) ? js_get($p, 'confirm') : $__t0)), 'VIDER')) {
js_cf('fail_', 'Confirmation invalide : tapez exactement VIDER pour continuer.');
}
$safety = js_call($__this, 'backup', $s, js_obj(['label' => 'avant-vidage']));
$cleared = 0;
js_call($GLOBALS['TRANSACTIONAL_SHEETS_'], 'forEach', new JsFn(function($__this, $name = null) use (&$cleared) {
if (js_gt(js_call($GLOBALS['Store_'], 'count', $name), 0)) {
js_call($GLOBALS['Store_'], 'truncate', $name);
($cleared++);
}
}));
js_call($GLOBALS['Db_'], 'flush_');
js_cf('audit_', $s, 'CLEAR', 'Base', '', js_obj(['onglets_vides' => $cleared, 'sauvegarde' => js_get($safety, 'name')]));
return js_obj(['onglets_vides' => $cleared, 'sauvegarde' => $safety]);
}), 'sante' => new JsFn(function($__this, $s = null) {
js_cf('assertAdmin_', $s);
$sheets = js_call(js_call($GLOBALS['Store_'], 'tables'), 'map', new JsFn(function($__this, $t = null) {
return js_obj(['sheet' => js_get($t, 'name'), 'lignes' => js_get($t, 'lignes'), 'colonnes' => js_get($t, 'colonnes'), 'cellules' => js_mul(js_get($t, 'lignes'), js_get($t, 'colonnes')), 'lignes_vides' => 0, 'colonnes_vides' => 0]);
}));
$total = js_call($sheets, 'reduce', new JsFn(function($__this, $t = null, $x = null) {
return js_add($t, js_get($x, 'cellules'));
}), 0);
js_call($sheets, 'sort', new JsFn(function($__this, $a = null, $b = null) {
return js_sub(js_get($b, 'cellules'), js_get($a, 'cellules'));
}));
$lourds = js_call(js_call($sheets, 'filter', new JsFn(function($__this, $x = null) {
return js_ge(js_get($x, 'lignes'), 500000);
})), 'map', new JsFn(function($__this, $x = null) {
return js_get($x, 'sheet');
}));
$audit = js_call($sheets, 'find', new JsFn(function($__this, $x = null) {
return js_seq(js_get($x, 'sheet'), 'Audit_Log');
}));
return js_obj(['sheets' => $sheets, 'cellules' => $total, 'limite' => $GLOBALS['CELLULES_MAX_'], 'pourcent' => js_div(js_call($GLOBALS['Math'], 'round', js_div(js_mul($total, 1000), $GLOBALS['CELLULES_MAX_'])), 10), 'lourds' => $lourds, 'audit_lignes' => (js_truthy($audit) ? js_get($audit, 'lignes') : 0), 'etat' => ((js_gt($total, js_mul($GLOBALS['CELLULES_MAX_'], 0.8)) || js_truthy(js_len($lourds))) ? 'ATTENTION' : 'BON')]);
}), 'optimiser' => new JsFn(function($__this, $s = null, $p = null) {
js_cf('assertAdmin_', $s);
$jours = js_call($GLOBALS['Math'], 'max', 30, (js_truthy($__t0 = js_cf('Number', (js_truthy($__t1 = $p) ? js_get($p, 'jours_audit') : $__t1))) ? $__t0 : 180));
$safety = js_call($__this, 'backup', $s, js_obj(['label' => 'avant-optimisation']));
$avant = js_call($__this, 'sante', $s);
$limite = js_call($GLOBALS['Utilities'], 'formatDate', js_new('Date', [js_sub(js_call($GLOBALS['Date'], 'now'), js_mul($jours, 86400000))]), js_call($GLOBALS['Session'], 'getScriptTimeZone'), 'yyyy-MM-dd\'T\'HH:mm:ss');
$nb = js_len(js_call($GLOBALS['Db_'], 'all', 'Audit_Log'));
js_call($GLOBALS['Db_'], 'replace', 'Audit_Log', new JsFn(function($__this, $o = null) use ($limite) {
return js_lt(js_cf('String', js_get($o, 'ts')), $limite);
}), js_arr([]));
$purge = js_call($GLOBALS['Math'], 'max', 0, js_sub($nb, js_len(js_call($GLOBALS['Db_'], 'all', 'Audit_Log'))));
$compactes = js_call($GLOBALS['Store_'], 'optimize');
js_call($GLOBALS['Db_'], 'flush_');
$apres = js_call($__this, 'sante', $s);
js_cf('audit_', $s, 'OPTIMISE', 'Base', '', js_obj(['audit_purge' => $purge, 'onglets_compactes' => $compactes, 'lignes_retirees' => 0, 'colonnes_retirees' => 0]));
return js_obj(['audit_purge' => $purge, 'onglets_compactes' => $compactes, 'lignes_retirees' => 0, 'colonnes_retirees' => 0, 'cellules_avant' => js_get($avant, 'cellules'), 'cellules_apres' => js_get($apres, 'cellules'), 'sauvegarde' => $safety, 'sante' => $apres]);
}), 'reinitialiser' => new JsFn(function($__this, $s = null, $p = null) {
js_cf('assertAdmin_', $s);
if (!js_seq(js_cf('str_', (js_truthy($__t0 = $p) ? js_get($p, 'confirm') : $__t0)), 'REINITIALISER TOUT')) {
js_cf('fail_', 'Confirmation invalide : tapez exactement REINITIALISER TOUT pour continuer.');
}
js_call($GLOBALS['ESign_'], 'motDePasse_', $s, js_cf('String', (js_truthy($__t1 = (js_truthy($__t2 = $p) ? js_get($p, 'password') : $__t2)) ? $__t1 : '')));
$safety = js_call($__this, 'backup', $s, js_obj(['label' => 'avant-reinitialisation']));
js_cf('ensureAttSheets_');
js_cf('ensureCatalogue_');
$anciens = js_call(js_call($GLOBALS['Db_'], 'all', 'Users'), 'map', new JsFn(function($__this, $u = null) {
return js_get($u, 'user_id');
}));
$ent = (js_truthy($__t3 = js_get(js_call($GLOBALS['Db_'], 'all', 'Entreprise'), 0)) ? $__t3 : js_obj([]));
if (js_truthy(js_get($ent, 'logo_file_id'))) {
try {
js_call(js_call($GLOBALS['DriveApp'], 'getFileById', js_get($ent, 'logo_file_id')), 'setTrashed', true);
} catch (\Throwable $__ex) {
$e = js_err($__ex);

}
}
$vides = 0;
js_call(js_call($GLOBALS['Object'], 'keys', $GLOBALS['SCHEMA_']), 'forEach', new JsFn(function($__this, $name = null) use (&$vides) {
if (js_gt(js_call($GLOBALS['Store_'], 'count', $name), 0)) {
js_call($GLOBALS['Store_'], 'truncate', $name);
($vides++);
}
}));
js_call($GLOBALS['Db_'], 'flush_');
js_call($anciens, 'forEach', new JsFn(function($__this, $id = null) {
try {
js_call($GLOBALS['Auth_'], 'revoke_', $id, true);
} catch (\Throwable $__ex) {
$e = js_err($__ex);

}
}));
js_cf('seedReference_');
$pw = js_cf('createAdmin_');
js_call($GLOBALS['Db_'], 'flush_');
js_cf('audit_', null, 'RESET', 'Base', '', js_obj(['onglets_vides' => $vides, 'sauvegarde' => js_get($safety, 'name')]));
return js_obj(['login' => 'admin', 'mot_de_passe' => $pw, 'onglets_vides' => $vides, 'sauvegarde' => $safety]);
}), 'restore' => new JsFn(function($__this, $s = null, $p = null) {
js_cf('assertAdmin_', $s);
if (!js_seq(js_cf('str_', (js_truthy($__t0 = $p) ? js_get($p, 'confirm') : $__t0)), 'RESTAURER')) {
js_cf('fail_', 'Confirmation invalide : tapez exactement RESTAURER pour continuer.');
}
$fileId = js_cf('str_', (js_truthy($__t1 = $p) ? js_get($p, 'file_id') : $__t1));
if (!js_truthy($fileId)) {
js_cf('fail_', 'Choisissez une sauvegarde.');
}
$safety = js_call($__this, 'backup', $s, js_obj(['label' => 'avant-restauration']));
$restored = js_call($GLOBALS['Store_'], 'restore', $fileId);
if (js_lt($restored, 0)) {
js_cf('fail_', 'Cette sauvegarde est introuvable ou inaccessible.');
}
js_call($GLOBALS['Db_'], 'flush_');
js_cf('audit_', $s, 'RESTORE', 'Base', $fileId, js_obj(['onglets_restaures' => $restored, 'sauvegarde_avant' => js_get($safety, 'name')]));
return js_obj(['onglets_restaures' => $restored, 'sauvegarde_avant' => $safety]);
})]);
}];
