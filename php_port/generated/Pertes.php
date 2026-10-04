<?php
// Fichier généré à partir de Pertes.gs par outils/php_transpile.cjs — ne pas modifier à la main.
return ['decl' => function () {

}, 'run' => function () {
$GLOBALS['PERTE_MOTIFS_'] = js_obj(['PERIME' => 'Produit périmé', 'DETERIORE' => 'Produit détérioré / avarié', 'SURPRODUCTION' => 'Surproduction', 'RETOUR_ASSIETTES' => 'Retours assiettes', 'NON_SERVI' => 'Plat préparé non servi', 'ERREUR_PREPARATION' => 'Erreur de préparation', 'PERTE_STOCKAGE' => 'Casse / perte au stockage', 'AUTRE' => 'Autre (préciser)']);
$GLOBALS['Pertes_'] = js_obj(['coutPortion_' => new JsFn(function($__this, $rid = null, $pos = null, $prods = null) {
$r = js_call($GLOBALS['Db_'], 'find', 'Recettes', new JsFn(function($__this, $x = null) use ($rid) {
return js_seq(js_get($x, 'recette_id'), $rid);
}));
if (!js_truthy($r)) {
return null;
}
$base = (js_truthy($__t0 = js_cf('Number', js_get($r, 'base_personnes'))) ? $__t0 : 100);
return js_cf('r3_', js_call(js_call($GLOBALS['Recettes_'], 'lignes_', $rid), 'reduce', new JsFn(function($__this, $t = null, $l = null) use ($base, $pos, $prods) {
return js_add($t, js_mul(js_div(js_cf('Number', js_get($l, 'quantite')), $base), js_cf('puProduit_', $pos, '', (js_truthy($__t0 = js_get($prods, js_get($l, 'produit_id'))) ? $__t0 : js_obj([])))));
}), 0));
}), 'ensure_' => new JsFn(function($__this) {
js_cf('ensureAttSheets_');
}), 'showPrix_' => new JsFn(function($__this, $s = null) {
return (js_truthy($__t0 = (js_truthy($__t1 = js_call($GLOBALS['Auth_'], 'can_', $s, 'VOIR_PRIX_ACHAT', 'view')) ? $__t1 : js_call($GLOBALS['Auth_'], 'can_', $s, 'VOIR_FINANCES', 'view'))) ? $__t0 : js_call($GLOBALS['Auth_'], 'can_', $s, 'PERTES', 'edit'));
}), 'bootstrap' => new JsFn(function($__this, $s = null, $p = null) {
js_call($__this, 'ensure_');
$sites = js_call(js_call($GLOBALS['Auth_'], 'visibleSites_', $s), 'filter', new JsFn(function($__this, $x = null) {
return js_cf('toBool_', js_get($x, 'actif'));
}));
$ids = js_call($sites, 'map', new JsFn(function($__this, $x = null) {
return js_get($x, 'site_id');
}));
$noms = js_obj([]);
js_call(js_call($GLOBALS['Db_'], 'all', 'Sites'), 'forEach', new JsFn(function($__this, $x = null) use ($noms) {
js_set($noms, js_get($x, 'site_id'), js_get($x, 'nom'));
}));
$du = (js_truthy(js_cf('isDate_', (js_truthy($__t0 = $p) ? js_get($p, 'du') : $__t0))) ? js_get($p, 'du') : js_add(js_call(js_cf('today_'), 'slice', 0, 8), '01'));
$au = (js_truthy(js_cf('isDate_', (js_truthy($__t1 = $p) ? js_get($p, 'au') : $__t1))) ? js_get($p, 'au') : js_cf('today_'));
if (js_lt($au, $du)) {
js_cf('fail_', 'La date de fin doit être postérieure à la date de début.');
}
$siteId = js_cf('str_', (js_truthy($__t2 = $p) ? js_get($p, 'site_id') : $__t2));
if (js_truthy($siteId)) {
js_call($GLOBALS['Auth_'], 'assertSite_', $s, $siteId);
}
$cibles = (js_truthy($siteId) ? js_arr([$siteId]) : $ids);
$prix = js_call($__this, 'showPrix_', $s);
$prods = js_obj([]);
js_call(js_call($GLOBALS['Db_'], 'all', 'Catalogue_Produits'), 'forEach', new JsFn(function($__this, $x = null) use ($prods) {
js_set($prods, js_get($x, 'produit_id'), $x);
}));
$users = js_call($GLOBALS['Db_'], 'all', 'Users');
$recs = js_obj([]);
js_call(js_call($GLOBALS['Db_'], 'all', 'Recettes'), 'forEach', new JsFn(function($__this, $x = null) use ($recs) {
js_set($recs, js_get($x, 'recette_id'), $x);
}));
$lignes = js_call(js_call(js_call(js_call($GLOBALS['Db_'], 'all', 'Pertes'), 'filter', new JsFn(function($__this, $x = null) use ($du, $au, $cibles) {
$d = js_call(js_cf('String', js_get($x, 'date')), 'slice', 0, 10);
return (js_truthy($__t0 = (js_truthy($__t1 = js_ge($d, $du)) ? js_le($d, $au) : $__t1)) ? js_ge(js_call($cibles, 'indexOf', js_get($x, 'site_id')), 0) : $__t0);
})), 'sort', new JsFn(function($__this, $a = null, $b = null) {
return (js_lt(js_cf('String', js_get($b, 'date')), js_cf('String', js_get($a, 'date'))) ? (-1) : 1);
})), 'map', new JsFn(function($__this, $x = null) use ($prods, $noms, $recs, $prix, $users) {
$pr = (js_truthy($__t0 = js_get($prods, js_get($x, 'produit_id'))) ? $__t0 : js_obj([]));
return js_obj(['perte_id' => js_get($x, 'perte_id'), 'date' => js_call(js_cf('String', js_get($x, 'date')), 'slice', 0, 10), 'site_id' => js_get($x, 'site_id'), 'site_nom' => (js_truthy($__t1 = js_get($noms, js_get($x, 'site_id'))) ? $__t1 : js_get($x, 'site_id')), 'produit' => (js_truthy(js_get($x, 'recette_id')) ? js_add('Plat : ', (js_truthy($__t2 = js_get((js_truthy($__t3 = js_get($recs, js_get($x, 'recette_id'))) ? $__t3 : js_obj([])), 'nom')) ? $__t2 : js_get($x, 'recette_id'))) : (js_truthy($__t4 = js_get($pr, 'designation')) ? $__t4 : js_get($x, 'produit_id'))), 'unite' => (js_truthy(js_get($x, 'recette_id')) ? 'portion(s)' : (js_truthy($__t5 = js_get($pr, 'unite')) ? $__t5 : '')), 'quantite' => js_cf('Number', js_get($x, 'quantite')), 'motif' => js_get($x, 'motif'), 'motif_lib' => (js_truthy($__t6 = js_get($GLOBALS['PERTE_MOTIFS_'], js_get($x, 'motif'))) ? $__t6 : js_get($x, 'motif')), 'commentaire' => js_get($x, 'commentaire'), 'montant' => (js_truthy($prix) ? js_cf('Number', (js_truthy($__t7 = js_get($x, 'montant')) ? $__t7 : 0)) : ''), 'saisi_par_nom' => js_cf('userName_', $users, js_get($x, 'saisi_par'))]);
}));
$parMotif = js_obj([]);
$parSite = js_obj([]);
js_call($lignes, 'forEach', new JsFn(function($__this, $l = null) use ($parMotif, $parSite) {
$m = (js_truthy($__t0 = js_get($parMotif, js_get($l, 'motif'))) ? $__t0 : js_set($parMotif, js_get($l, 'motif'), js_obj(['motif' => js_get($l, 'motif'), 'libelle' => js_get($l, 'motif_lib'), 'valeur' => 0, 'lignes' => 0])));
js_set($m, 'valeur', js_cf('round2_', js_add(js_get($m, 'valeur'), (js_truthy($__t1 = js_cf('Number', js_get($l, 'montant'))) ? $__t1 : 0))));
js_upd($m, 'lignes', 1, false);
$t = (js_truthy($__t2 = js_get($parSite, js_get($l, 'site_id'))) ? $__t2 : js_set($parSite, js_get($l, 'site_id'), js_obj(['site_id' => js_get($l, 'site_id'), 'nom' => js_get($l, 'site_nom'), 'valeur' => 0, 'lignes' => 0])));
js_set($t, 'valeur', js_cf('round2_', js_add(js_get($t, 'valeur'), (js_truthy($__t3 = js_cf('Number', js_get($l, 'montant'))) ? $__t3 : 0))));
js_upd($t, 'lignes', 1, false);
}));
$conso = 0;
js_call($cibles, 'forEach', new JsFn(function($__this, $sid = null) use ($du, $au, &$conso) {
$c = js_cf('movementsValByType_', $sid, $du, $au, js_arr(['SORTIE_CONSO']));
($conso = js_add($conso, js_add(js_add(js_get($c, 'denrees'), js_get($c, 'boissons')), js_get($c, 'pde'))));
}));
$total = js_cf('round2_', js_call($lignes, 'reduce', new JsFn(function($__this, $t = null, $l = null) {
return js_add($t, (js_truthy($__t0 = js_cf('Number', js_get($l, 'montant'))) ? $__t0 : 0));
}), 0));
return js_obj(['motifs' => $GLOBALS['PERTE_MOTIFS_'], 'sites' => js_call($sites, 'map', new JsFn(function($__this, $x = null) {
return js_obj(['site_id' => js_get($x, 'site_id'), 'nom' => js_get($x, 'nom')]);
})), 'du' => $du, 'au' => $au, 'lignes' => $lignes, 'showPrix' => $prix, 'canEdit' => js_call($GLOBALS['Auth_'], 'can_', $s, 'PERTES', 'edit'), 'resume' => js_obj(['total' => (js_truthy($prix) ? $total : ''), 'conso' => (js_truthy($prix) ? js_cf('round2_', $conso) : ''), 'taux' => ((js_truthy($prix) && js_gt($conso, 0)) ? js_cf('round2_', js_mul(js_div($total, $conso), 100)) : null), 'nb' => js_len($lignes), 'par_motif' => js_call(js_call(js_call($GLOBALS['Object'], 'keys', $parMotif), 'map', new JsFn(function($__this, $k = null) use ($parMotif) {
return js_get($parMotif, $k);
})), 'sort', new JsFn(function($__this, $a = null, $b = null) {
return js_sub(js_get($b, 'valeur'), js_get($a, 'valeur'));
})), 'par_site' => js_call(js_call(js_call($GLOBALS['Object'], 'keys', $parSite), 'map', new JsFn(function($__this, $k = null) use ($parSite) {
return js_get($parSite, $k);
})), 'sort', new JsFn(function($__this, $a = null, $b = null) {
return js_sub(js_get($b, 'valeur'), js_get($a, 'valeur'));
}))]), 'plats' => js_call(js_call(js_call($GLOBALS['Db_'], 'all', 'Recettes'), 'filter', new JsFn(function($__this, $x = null) {
return js_cf('toBool_', js_get($x, 'actif'));
})), 'map', new JsFn(function($__this, $x = null) {
return js_obj(['recette_id' => js_get($x, 'recette_id'), 'nom' => js_get($x, 'nom')]);
})), 'produits' => js_call(js_call(js_call($GLOBALS['Db_'], 'all', 'Catalogue_Produits'), 'filter', new JsFn(function($__this, $x = null) {
return js_cf('toBool_', js_get($x, 'actif'));
})), 'map', new JsFn(function($__this, $x = null) {
return js_obj(['produit_id' => js_get($x, 'produit_id'), 'code' => js_get($x, 'code'), 'designation' => js_get($x, 'designation'), 'unite' => js_get($x, 'unite')]);
}))]);
}), 'stock' => new JsFn(function($__this, $s = null, $p = null) {
$siteId = js_cf('str_', js_get($p, 'site_id'));
js_call($GLOBALS['Auth_'], 'assertSite_', $s, $siteId);
return js_call($GLOBALS['Stock_'], 'balance', 'SITE', $siteId);
}), 'saisir' => new JsFn(function($__this, $s = null, $p = null) {
js_call($__this, 'ensure_');
if (!js_truthy(js_call($GLOBALS['Auth_'], 'can_', $s, 'PERTES', 'edit'))) {
js_cf('fail_', 'Vous n\'avez pas le droit de déclarer une perte.');
}
$siteId = js_cf('str_', js_get($p, 'site_id'));
if (!js_truthy(js_call($GLOBALS['Db_'], 'find', 'Sites', new JsFn(function($__this, $x = null) use ($siteId) {
return (js_truthy($__t0 = js_seq(js_get($x, 'site_id'), $siteId)) ? js_cf('toBool_', js_get($x, 'actif')) : $__t0);
})))) {
js_cf('fail_', 'Site invalide.');
}
js_call($GLOBALS['Auth_'], 'assertSite_', $s, $siteId);
$date = (js_truthy($__t0 = js_cf('str_', js_get($p, 'date'))) ? $__t0 : js_cf('today_'));
if (!js_truthy(js_cf('isDate_', $date))) {
js_cf('fail_', 'Date invalide.');
}
if (js_gt($date, js_cf('today_'))) {
js_cf('fail_', 'La date ne peut pas être dans le futur.');
}
if ((!js_truthy(js_call($GLOBALS['Array'], 'isArray', js_get($p, 'lignes'))) || !js_truthy(js_len(js_get($p, 'lignes'))))) {
js_cf('fail_', 'Ajoutez au moins un produit perdu.');
}
$prods = js_obj([]);
js_call(js_call($GLOBALS['Db_'], 'all', 'Catalogue_Produits'), 'forEach', new JsFn(function($__this, $x = null) use ($prods) {
js_set($prods, js_get($x, 'produit_id'), $x);
}));
$bal = js_call($GLOBALS['Stock_'], 'balance', 'SITE', $siteId);
$pos = js_call($GLOBALS['Stock_'], 'positions');
$dejaSorti = js_obj([]);
$lignes = js_call(js_get($p, 'lignes'), 'map', new JsFn(function($__this, $l = null, $i = null) use ($pos, $prods, $dejaSorti, $bal, $siteId) {
$q = js_cf('pos_', js_get($l, 'quantite'), js_add(js_add('Ligne ', js_add($i, 1)), ' : la quantité'));
$motif = js_cf('str_', js_get($l, 'motif'));
$com = js_cf('str_', js_get($l, 'commentaire'));
if (!js_truthy(js_get($GLOBALS['PERTE_MOTIFS_'], $motif))) {
js_cf('fail_', js_add(js_add('Ligne ', js_add($i, 1)), ' : choisissez le motif de la perte.'));
}
if ((js_seq($motif, 'AUTRE') && !js_truthy($com))) {
js_cf('fail_', js_add(js_add('Ligne ', js_add($i, 1)), ' : précisez le motif « Autre » dans le commentaire.'));
}
if (js_truthy(js_cf('str_', js_get($l, 'recette_id')))) {
$pu = js_call($GLOBALS['Pertes_'], 'coutPortion_', js_cf('str_', js_get($l, 'recette_id')), $pos, $prods);
if (js_eq($pu, null)) {
js_cf('fail_', js_add(js_add('Ligne ', js_add($i, 1)), ' : plat inconnu.'));
}
return js_obj(['produit_id' => '', 'recette_id' => js_cf('str_', js_get($l, 'recette_id')), 'quantite' => $q, 'motif' => $motif, 'commentaire' => $com, 'pu' => $pu, 'montant' => js_cf('round2_', js_mul($q, $pu)), 'plat' => true]);
}
$pr = js_get($prods, js_get($l, 'produit_id'));
if ((!js_truthy($pr) || !js_truthy(js_cf('toBool_', js_get($pr, 'actif'))))) {
js_cf('fail_', js_add(js_add('Ligne ', js_add($i, 1)), ' : produit inconnu ou inactif.'));
}
js_set($dejaSorti, js_get($pr, 'produit_id'), js_add((js_truthy($__t0 = js_get($dejaSorti, js_get($pr, 'produit_id'))) ? $__t0 : 0), $q));
if (js_gt(js_get($dejaSorti, js_get($pr, 'produit_id')), js_add((js_truthy($__t1 = js_get($bal, js_get($pr, 'produit_id'))) ? $__t1 : 0), 0.0005))) {
js_cf('fail_', js_add(js_add(js_add(js_add(js_add(js_add('Stock insuffisant pour « ', js_get($pr, 'designation')), ' » ('), (js_truthy($__t2 = js_get($bal, js_get($pr, 'produit_id'))) ? $__t2 : 0)), ' '), js_get($pr, 'unite')), ' en stock).'));
}
$pu = js_cf('puProduit_', $pos, $siteId, $pr);
return js_obj(['produit_id' => js_get($pr, 'produit_id'), 'recette_id' => '', 'quantite' => $q, 'motif' => $motif, 'commentaire' => $com, 'pu' => $pu, 'montant' => js_cf('round2_', js_mul($q, $pu))]);
}));
$rows = js_call($lignes, 'map', new JsFn(function($__this, $l = null) use ($date, $siteId, $s) {
$o = js_call($GLOBALS['Object'], 'assign', js_obj(['perte_id' => js_cf('newId_', 'PTE'), 'date' => $date, 'site_id' => $siteId, 'saisi_par' => js_get($s, 'user_id'), 'created_at' => js_cf('now_')]), $l);
js_delete($o, 'plat');
return $o;
}));
js_call($GLOBALS['Db_'], 'insertMany', 'Pertes', $rows);
js_call($GLOBALS['Db_'], 'insertMany', 'Mouvements_Stock', js_call(js_call($rows, 'filter', new JsFn(function($__this, $r = null) {
return js_get($r, 'produit_id');
})), 'map', new JsFn(function($__this, $r = null) use ($date, $siteId) {
return js_obj(['mvt_id' => js_cf('newId_', 'MVT'), 'date' => $date, 'lieu_type' => 'SITE', 'site_id' => $siteId, 'produit_id' => js_get($r, 'produit_id'), 'type_mvt' => 'SORTIE_CONSO', 'quantite' => js_neg(js_get($r, 'quantite')), 'prix_unitaire' => js_get($r, 'pu'), 'montant' => js_cf('round2_', js_neg(js_get($r, 'montant'))), 'repas_type' => '', 'doc_type' => 'PERTE', 'doc_id' => js_get($r, 'perte_id')]);
})));
js_cf('audit_', $s, 'CREATE', 'Pertes', $siteId, js_obj(['lignes' => js_len($rows), 'valeur' => js_cf('round2_', js_call($rows, 'reduce', new JsFn(function($__this, $t = null, $r = null) {
return js_add($t, js_get($r, 'montant'));
}), 0))]));
return js_obj(['lignes' => js_len($rows), 'valeur' => (js_truthy(js_call($__this, 'showPrix_', $s)) ? js_cf('round2_', js_call($rows, 'reduce', new JsFn(function($__this, $t = null, $r = null) {
return js_add($t, js_get($r, 'montant'));
}), 0)) : '')]);
})]);
}];
