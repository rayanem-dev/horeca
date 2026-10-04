<?php
// Fichier généré à partir de RapportJour.gs par outils/php_transpile.cjs — ne pas modifier à la main.
return ['decl' => function () {

}, 'run' => function () {
$GLOBALS['RapportJour_'] = js_obj(['ensure_' => new JsFn(function($__this) {
js_cf('ensureAttSheets_');
}), 'find_' => new JsFn(function($__this, $siteId = null, $date = null) {
return js_call($GLOBALS['Db_'], 'find', 'Rapports_Jour', new JsFn(function($__this, $x = null) use ($siteId, $date) {
return (js_truthy($__t0 = js_seq(js_get($x, 'site_id'), $siteId)) ? js_seq(js_call(js_cf('String', js_get($x, 'date')), 'slice', 0, 10), $date) : $__t0);
}));
}), 'auto_' => new JsFn(function($__this, $siteId = null, $date = null) {
$repas = js_obj([]);
js_call(js_call($GLOBALS['Db_'], 'all', 'Types_Repas'), 'forEach', new JsFn(function($__this, $r = null) use ($repas) {
js_set($repas, js_get($r, 'code'), js_get($r, 'libelle'));
}));
$eff = js_obj([]);
$det = js_arr([]);
js_call(js_call($GLOBALS['Db_'], 'all', 'Effectifs_Journaliers'), 'forEach', new JsFn(function($__this, $e = null) use ($siteId, $date, $eff) {
if ((!js_seq(js_get($e, 'site_id'), $siteId) || !js_seq(js_call(js_cf('String', js_get($e, 'date')), 'slice', 0, 10), $date))) {
return null;
}
$o = (js_truthy($__t0 = js_get($eff, js_get($e, 'repas_type'))) ? $__t0 : js_set($eff, js_get($e, 'repas_type'), js_obj(['prevus' => 0, 'reels' => 0])));
js_set($o, 'prevus', js_add(js_get($o, 'prevus'), (js_truthy($__t1 = js_cf('Number', js_get($e, 'prevus'))) ? $__t1 : 0)));
js_set($o, 'reels', js_add(js_get($o, 'reels'), (js_truthy($__t2 = (js_truthy($__t3 = js_cf('Number', js_get($e, 'servis'))) ? $__t3 : js_cf('Number', js_get($e, 'prepares')))) ? $__t2 : 0)));
}));
js_call(js_call($GLOBALS['Object'], 'keys', $eff), 'forEach', new JsFn(function($__this, $k = null) use ($det, $repas, $eff) {
js_call($det, 'push', js_obj(['code' => $k, 'libelle' => (js_truthy($__t0 = js_get($repas, $k)) ? $__t0 : $k), 'prevus' => js_get(js_get($eff, $k), 'prevus'), 'reels' => js_get(js_get($eff, $k), 'reels')]));
}));
$somme = new JsFn(function($__this, $codes = null) use ($det) {
return js_call(js_call($det, 'filter', new JsFn(function($__this, $d = null) use ($codes) {
return js_ge(js_call($codes, 'indexOf', js_get($d, 'code')), 0);
})), 'reduce', new JsFn(function($__this, $t = null, $d = null) {
return js_add($t, js_get($d, 'reels'));
}), 0);
});
$incidents = js_call(js_call($GLOBALS['Db_'], 'all', 'Incidents'), 'filter', new JsFn(function($__this, $i = null) use ($siteId, $date) {
return (js_truthy($__t0 = js_seq(js_get($i, 'site_id'), $siteId)) ? js_seq(js_call(js_cf('String', js_get($i, 'date')), 'slice', 0, 10), $date) : $__t0);
}));
$ouverts = js_call(js_call($GLOBALS['Db_'], 'all', 'Incidents'), 'filter', new JsFn(function($__this, $i = null) use ($siteId) {
return (js_truthy($__t0 = js_seq(js_get($i, 'site_id'), $siteId)) ? !js_seq(js_get($i, 'statut'), 'CLOS') : $__t0);
}));
$ids = js_obj([]);
js_call($ouverts, 'forEach', new JsFn(function($__this, $i = null) use ($ids) {
js_set($ids, js_get($i, 'inc_id'), true);
}));
$retard = js_len(js_call(js_call($GLOBALS['Db_'], 'all', 'Incidents_Actions'), 'filter', new JsFn(function($__this, $a = null) use ($ids, $date) {
return (js_truthy($__t0 = (js_truthy($__t1 = (js_truthy($__t2 = js_get($ids, js_get($a, 'inc_id'))) ? !js_seq(js_get($a, 'statut'), 'FAITE') : $__t2)) ? js_get($a, 'echeance') : $__t1)) ? js_lt(js_call(js_cf('String', js_get($a, 'echeance')), 'slice', 0, 10), $date) : $__t0);
})));
$bal = js_call($GLOBALS['Stock_'], 'balance', 'SITE', $siteId);
$stockVal = js_cf('valorize_', $bal, 'SITE', $siteId);
$ruptures = js_arr([]);
try {
js_call(js_get(js_call($GLOBALS['Commandes_'], 'proposition', js_obj(['sites' => js_arr([$siteId]), 'role' => 'ADMIN']), js_obj(['site_id' => $siteId])), 'lignes'), 'forEach', new JsFn(function($__this, $l = null) use ($ruptures) {
if (js_seq(js_get($l, 'motif'), 'Stock épuisé')) {
js_call($ruptures, 'push', js_get($l, 'designation'));
}
}));
} catch (\Throwable $__ex) {
$e = js_err($__ex);

}
$perdu = js_call(js_call(js_call($GLOBALS['Db_'], 'all', 'Pertes'), 'filter', new JsFn(function($__this, $x = null) use ($siteId, $date) {
return (js_truthy($__t0 = js_seq(js_get($x, 'site_id'), $siteId)) ? js_seq(js_call(js_cf('String', js_get($x, 'date')), 'slice', 0, 10), $date) : $__t0);
})), 'reduce', new JsFn(function($__this, $t = null, $x = null) {
return js_add($t, js_cf('Number', (js_truthy($__t0 = js_get($x, 'montant')) ? $__t0 : 0)));
}), 0);
$site = (js_truthy($__t0 = js_call($GLOBALS['Db_'], 'find', 'Sites', new JsFn(function($__this, $x = null) use ($siteId) {
return js_seq(js_get($x, 'site_id'), $siteId);
}))) ? $__t0 : js_obj([]));
$h = js_cf('hommeJour_', $siteId, $date, $date);
$c = js_cf('movementsValByType_', $siteId, $date, $date, js_arr(['SORTIE_CONSO']));
$conso = js_cf('round2_', js_add(js_get($c, 'denrees'), js_get($c, 'boissons')));
return js_obj(['effectif_prevu' => js_call($det, 'reduce', new JsFn(function($__this, $t = null, $d = null) {
return js_add($t, js_get($d, 'prevus'));
}), 0), 'effectif_reel' => js_call($det, 'reduce', new JsFn(function($__this, $t = null, $d = null) {
return js_add($t, js_get($d, 'reels'));
}), 0), 'detail' => $det, 'petit_dejeuner' => js_callf($somme, js_arr(['PDJ'])), 'dejeuner' => js_callf($somme, js_arr(['DEJ'])), 'diner' => js_callf($somme, js_arr(['DIN'])), 'repas_total' => js_call($det, 'reduce', new JsFn(function($__this, $t = null, $d = null) {
return js_add($t, js_get($d, 'reels'));
}), 0), 'incidents' => js_len(js_call($incidents, 'filter', new JsFn(function($__this, $i = null) {
return js_seq(js_get($i, 'type'), 'INCIDENT');
}))), 'reclamations' => js_len(js_call($incidents, 'filter', new JsFn(function($__this, $i = null) {
return js_seq(js_get($i, 'type'), 'RECLAMATION');
}))), 'incidents_ouverts' => js_len($ouverts), 'actions_en_retard' => $retard, 'ruptures' => js_call($ruptures, 'slice', 0, 15), 'nb_ruptures' => js_len($ruptures), 'stock_valeur' => js_get($stockVal, 'total'), 'stock_references' => js_len(js_call(js_call($GLOBALS['Object'], 'keys', $bal), 'filter', new JsFn(function($__this, $k = null) use ($bal) {
return js_gt(js_get($bal, $k), 0);
}))), 'pertes_valeur' => js_cf('round2_', $perdu), 'prj' => (js_gt(js_get($h, 'hj'), 0) ? js_cf('round2_', js_div($conso, js_get($h, 'hj'))) : null), 'objectif_prj' => (js_truthy($__t1 = js_cf('objectifSite_', $site)) ? $__t1 : null), 'homme_jour' => js_get($h, 'hj'), 'temperatures' => 'Non suivies dans l\'application']);
}), 'view_' => new JsFn(function($__this, $r = null, $users = null) {
return (js_truthy($r) ? js_obj(['rj_id' => js_get($r, 'rj_id'), 'statut' => js_get($r, 'statut'), 'personnel_absent' => (js_seq(js_get($r, 'personnel_absent'), '') ? '' : js_cf('Number', js_get($r, 'personnel_absent'))), 'absents_detail' => js_get($r, 'absents_detail'), 'commentaire' => js_get($r, 'commentaire'), 'actions' => js_get($r, 'actions'), 'redige_nom' => js_get($r, 'redige_nom'), 'redige_poste' => js_get($r, 'redige_poste'), 'date_transmission' => js_get($r, 'date_transmission'), 'transmis_par_nom' => js_cf('userName_', $users, js_get($r, 'transmis_par')), 'snapshot' => (js_truthy(js_get($r, 'snapshot_json')) ? js_call($GLOBALS['JSON'], 'parse', js_get($r, 'snapshot_json')) : null)]) : null);
}), 'jour' => new JsFn(function($__this, $s = null, $p = null) {
js_call($__this, 'ensure_');
$siteId = js_cf('pickSite_', $s, $p);
$date = js_cf('pickDate_', $p);
$sites = js_cf('siteList_', $s);
$site = js_call($GLOBALS['Db_'], 'find', 'Sites', new JsFn(function($__this, $x = null) use ($siteId) {
return js_seq(js_get($x, 'site_id'), $siteId);
}));
$users = js_call($GLOBALS['Db_'], 'all', 'Users');
$r = js_call($__this, 'find_', $siteId, $date);
$saisie = js_call($__this, 'view_', $r, $users);
$fige = !!((js_truthy($saisie) && js_seq(js_get($saisie, 'statut'), 'TRANSMIS')) && js_truthy(js_get($saisie, 'snapshot')));
$out = js_obj(['sceaux' => js_call($GLOBALS['ESign_'], 'tous', 'rapport_jour'), 'site_id' => $siteId, 'site_nom' => js_get($site, 'nom'), 'date' => $date, 'sites' => $sites, 'auto' => (js_truthy($fige) ? js_get($saisie, 'snapshot') : js_call($__this, 'auto_', $siteId, $date)), 'fige' => $fige, 'saisie' => $saisie, 'canEdit' => js_call($GLOBALS['Auth_'], 'can_', $s, 'RAPPORT_JOUR', 'edit'), 'canReopen' => js_cf('hasRole_', $s, js_arr(['OPERATIONS', 'SUPERVISEUR', 'ADMIN'])), 'signataires' => js_call($GLOBALS['Signataires_'], 'liste', $s, $siteId)]);
if (!js_truthy(js_get($s, 'sites'))) {
$rj = js_call(js_call($GLOBALS['Db_'], 'all', 'Rapports_Jour'), 'filter', new JsFn(function($__this, $x = null) use ($date) {
return js_seq(js_call(js_cf('String', js_get($x, 'date')), 'slice', 0, 10), $date);
}));
$st = js_obj([]);
js_call($rj, 'forEach', new JsFn(function($__this, $x = null) use ($st) {
js_set($st, js_get($x, 'site_id'), js_get($x, 'statut'));
}));
js_set($out, 'suivi', js_call($sites, 'map', new JsFn(function($__this, $x = null) use ($st) {
return js_obj(['site_id' => js_get($x, 'site_id'), 'nom' => js_get($x, 'nom'), 'statut' => (js_truthy($__t0 = js_get($st, js_get($x, 'site_id'))) ? $__t0 : 'ABSENT')]);
})));
}
return $out;
}), 'save_' => new JsFn(function($__this, $s = null, $p = null, $transmettre = null) {
js_call($__this, 'ensure_');
if (!js_truthy(js_call($GLOBALS['Auth_'], 'can_', $s, 'RAPPORT_JOUR', 'edit'))) {
js_cf('fail_', 'Vous n\'avez pas le droit de rédiger le rapport quotidien.');
}
$siteId = js_cf('str_', js_get($p, 'site_id'));
if (!js_truthy(js_call($GLOBALS['Db_'], 'find', 'Sites', new JsFn(function($__this, $x = null) use ($siteId) {
return (js_truthy($__t0 = js_seq(js_get($x, 'site_id'), $siteId)) ? js_cf('toBool_', js_get($x, 'actif')) : $__t0);
})))) {
js_cf('fail_', 'Site invalide.');
}
js_call($GLOBALS['Auth_'], 'assertSite_', $s, $siteId);
$date = js_cf('str_', js_get($p, 'date'));
if (!js_truthy(js_cf('isDate_', $date))) {
js_cf('fail_', 'Date invalide.');
}
if (js_gt($date, js_cf('today_'))) {
js_cf('fail_', 'Le rapport ne peut pas être fait pour une date future.');
}
$abs = ((js_seq(js_get($p, 'personnel_absent'), '') || js_eq(js_get($p, 'personnel_absent'), null)) ? '' : js_call($GLOBALS['Math'], 'round', js_cf('Number', js_get($p, 'personnel_absent'))));
if ((!js_seq($abs, '') && (js_truthy(js_cf('isNaN', $abs)) || js_lt($abs, 0)))) {
js_cf('fail_', 'Personnel absent : nombre invalide.');
}
$r = js_call($__this, 'find_', $siteId, $date);
if ((js_truthy($r) && js_seq(js_get($r, 'statut'), 'TRANSMIS'))) {
js_cf('fail_', 'Ce rapport est déjà transmis : demandez sa réouverture à la Direction des opérations.');
}
$rec = js_obj(['personnel_absent' => $abs, 'absents_detail' => js_cf('str_', js_get($p, 'absents_detail')), 'commentaire' => js_cf('str_', js_get($p, 'commentaire')), 'actions' => js_cf('str_', js_get($p, 'actions')), 'updated_at' => js_cf('now_')]);
$sg = null;
if (js_truthy($transmettre)) {
($sg = js_call($GLOBALS['ESign_'], 'exiger', $s, $p, $siteId, 'redige_nom', 'redige_poste', 'le responsable qui transmet le rapport'));
js_call($GLOBALS['Object'], 'assign', $rec, js_obj(['statut' => 'TRANSMIS', 'redige_nom' => js_get($sg, 'nom'), 'redige_poste' => js_get($sg, 'poste'), 'transmis_par' => js_get($s, 'user_id'), 'date_transmission' => js_cf('now_'), 'snapshot_json' => js_call($GLOBALS['JSON'], 'stringify', js_call($__this, 'auto_', $siteId, $date))]));
} else {
js_call($GLOBALS['Object'], 'assign', $rec, js_obj(['statut' => 'BROUILLON']));
}
if (js_truthy($r)) {
js_call($GLOBALS['Db_'], 'update', 'Rapports_Jour', 'rj_id', js_get($r, 'rj_id'), $rec);
} else {
($r = js_call($GLOBALS['Object'], 'assign', js_obj(['rj_id' => js_cf('newId_', 'RJ'), 'site_id' => $siteId, 'date' => $date, 'redige_nom' => '', 'redige_poste' => '', 'transmis_par' => '', 'date_transmission' => '', 'snapshot_json' => '', 'created_at' => js_cf('now_')]), $rec));
js_call($GLOBALS['Db_'], 'insert', 'Rapports_Jour', $r);
}
if (js_truthy($transmettre)) {
js_call($GLOBALS['ESign_'], 'sceller', $s, $sg, 'rapport_jour', js_get($r, 'rj_id'), 'redacteur');
}
js_cf('audit_', $s, (js_truthy($transmettre) ? 'SUBMIT' : 'SAVE'), 'Rapports_Jour', js_get($r, 'rj_id'), js_obj(['site' => $siteId, 'date' => $date]));
return js_call($__this, 'jour', $s, js_obj(['site_id' => $siteId, 'date' => $date]));
}), 'save' => new JsFn(function($__this, $s = null, $p = null) {
return js_call($__this, 'save_', $s, $p, false);
}), 'transmettre' => new JsFn(function($__this, $s = null, $p = null) {
return js_call($__this, 'save_', $s, $p, true);
}), 'rouvrir' => new JsFn(function($__this, $s = null, $p = null) {
js_call($__this, 'ensure_');
js_cf('assertRole_', $s, js_arr(['OPERATIONS', 'SUPERVISEUR', 'ADMIN']), 'Seule la Direction des opérations (ou le Superviseur, le Gérant) rouvre un rapport transmis.');
$siteId = js_cf('str_', js_get($p, 'site_id'));
js_call($GLOBALS['Auth_'], 'assertSite_', $s, $siteId);
$r = js_call($__this, 'find_', $siteId, js_cf('str_', js_get($p, 'date')));
if ((!js_truthy($r) || !js_seq(js_get($r, 'statut'), 'TRANSMIS'))) {
js_cf('fail_', 'Ce rapport n\'est pas transmis.');
}
js_call($GLOBALS['Db_'], 'update', 'Rapports_Jour', 'rj_id', js_get($r, 'rj_id'), js_obj(['statut' => 'BROUILLON', 'snapshot_json' => '', 'date_transmission' => '', 'transmis_par' => '']));
js_cf('audit_', $s, 'REOPEN', 'Rapports_Jour', js_get($r, 'rj_id'));
return js_call($__this, 'jour', $s, js_obj(['site_id' => $siteId, 'date' => js_cf('str_', js_get($p, 'date'))]));
})]);
}];
