<?php
// Fichier généré à partir de Previsions.gs par outils/php_transpile.cjs — ne pas modifier à la main.
return ['decl' => function () {
$GLOBALS['lundiDe_'] = new JsFn(function($__this, $date = null) {
$d = js_new('Date', [js_add($date, 'T12:00:00')]);
return js_cf('addDaysStr_', $date, js_neg(js_mod(js_add(js_call($d, 'getDay'), 6), 7)));
});
$GLOBALS['dateFrServeur_'] = new JsFn(function($__this, $iso = null) {
return js_call(js_call(js_call(js_call(js_cf('String', $iso), 'slice', 0, 10), 'split', '-'), 'reverse'), 'join', '/');
});
}, 'run' => function () {
$GLOBALS['Previsions_'] = js_obj(['horizon_' => new JsFn(function($__this) {
$h = js_cf('Number', js_cf('param_', 'horizon_previsionnel_j', 7));
return ((js_ge($h, 1) && js_le($h, 60)) ? js_call($GLOBALS['Math'], 'round', $h) : 7);
}), 'safe_' => new JsFn(function($__this, $n = null) {
try {
return js_call($GLOBALS['Db_'], 'all', $n);
} catch (\Throwable $__ex) {
$e = js_err($__ex);
return js_arr([]);
}
}), 'entrant_' => new JsFn(function($__this) {
$cmds = js_obj([]);
js_call(js_call($__this, 'safe_', 'Commandes'), 'forEach', new JsFn(function($__this, $c = null) use ($cmds) {
js_set($cmds, js_get($c, 'commande_id'), $c);
}));
$bls = js_obj([]);
js_call(js_call($__this, 'safe_', 'Livraisons'), 'forEach', new JsFn(function($__this, $b = null) use ($bls) {
js_set($bls, js_get($b, 'bl_id'), $b);
}));
$expedie = js_obj([]);
$transit = js_obj([]);
$out = js_obj([]);
$add = new JsFn(function($__this, $site = null, $pid = null, $q = null) use ($out) {
if (!js_gt($q, 0)) {
return null;
}
js_set(js_set($out, $site, (js_truthy($__t0 = js_get($out, $site)) ? $__t0 : js_obj([]))), $pid, js_cf('r3_', js_add((js_truthy($__t1 = js_get((js_truthy($__t2 = js_get($out, $site)) ? $__t2 : js_obj([])), $pid)) ? $__t1 : 0), $q)));
});
js_call(js_call($__this, 'safe_', 'Livraisons_Lignes'), 'forEach', new JsFn(function($__this, $l = null) use ($bls, $expedie, $add) {
$b = js_get($bls, js_get($l, 'bl_id'));
if (!js_truthy($b)) {
return null;
}
js_set($expedie, js_add(js_add(js_get($b, 'commande_id'), '|'), js_get($l, 'produit_id')), js_add((js_truthy($__t0 = js_get($expedie, js_add(js_add(js_get($b, 'commande_id'), '|'), js_get($l, 'produit_id')))) ? $__t0 : 0), js_cf('Number', js_get($l, 'quantite'))));
if (js_seq(js_get($b, 'statut'), 'EN_TRANSIT')) {
js_callf($add, js_get($b, 'site_id'), js_get($l, 'produit_id'), js_cf('Number', js_get($l, 'quantite')));
}
}));
js_call(js_call($__this, 'safe_', 'Commandes_Lignes'), 'forEach', new JsFn(function($__this, $l = null) use ($cmds, $add, $expedie) {
$c = js_get($cmds, js_get($l, 'commande_id'));
if (!js_truthy($c)) {
return null;
}
if (js_seq(js_get($c, 'statut'), 'EN_ATTENTE')) {
js_callf($add, js_get($c, 'site_id'), js_get($l, 'produit_id'), js_cf('Number', js_get($l, 'qte_demandee')));
} else {
if ((js_seq(js_get($c, 'statut'), 'VALIDEE') || js_seq(js_get($c, 'statut'), 'EN_COURS'))) {
js_callf($add, js_get($c, 'site_id'), js_get($l, 'produit_id'), js_sub(js_cf('Number', (js_truthy($__t0 = js_get($l, 'qte_validee')) ? $__t0 : 0)), (js_truthy($__t1 = js_get($expedie, js_add(js_add(js_get($c, 'commande_id'), '|'), js_get($l, 'produit_id')))) ? $__t1 : 0)));
}
}
}));
return $out;
}), 'besoinsSite_' => new JsFn(function($__this, $siteId = null, $from = null, $to = null) {
$ids = js_obj([]);
$nb = 0;
js_call(js_call($__this, 'safe_', 'Menus'), 'forEach', new JsFn(function($__this, $m = null) use ($siteId, $from, $to, $ids, &$nb) {
$d = js_call(js_cf('String', js_get($m, 'date')), 'slice', 0, 10);
if ((((js_seq(js_get($m, 'site_id'), $siteId) && js_ge($d, $from)) && js_le($d, $to)) && (js_seq(js_get($m, 'statut'), 'BROUILLON') || js_seq(js_get($m, 'statut'), 'SIGNE')))) {
js_set($ids, js_get($m, 'menu_id'), $d);
($nb++);
}
}));
$out = js_obj([]);
js_call(js_call($__this, 'safe_', 'Menus_Lignes'), 'forEach', new JsFn(function($__this, $l = null) use ($ids, $out) {
$d = js_get($ids, js_get($l, 'menu_id'));
$q = (js_truthy($__t0 = js_cf('Number', js_get($l, 'qte_demandee'))) ? $__t0 : 0);
if ((!js_truthy($d) || js_le($q, 0))) {
return null;
}
$o = (js_truthy($__t1 = js_get($out, js_get($l, 'produit_id'))) ? $__t1 : js_set($out, js_get($l, 'produit_id'), js_obj(['besoin' => 0, 'premier' => $d])));
js_set($o, 'besoin', js_cf('r3_', js_add(js_get($o, 'besoin'), $q)));
if (js_lt($d, js_get($o, 'premier'))) {
js_set($o, 'premier', $d);
}
}));
return js_obj(['besoins' => $out, 'nb' => $nb]);
}), 'couverture_' => new JsFn(function($__this, $siteIds = null, $from = null, $to = null) {
$attendus = js_obj([]);
js_call(js_call($__this, 'safe_', 'Effectifs_Contrat'), 'forEach', new JsFn(function($__this, $c = null) use ($siteIds, $attendus) {
if ((js_ge(js_call($siteIds, 'indexOf', js_get($c, 'site_id')), 0) && js_gt(js_cf('Number', js_get($c, 'effectif')), 0))) {
js_set($attendus, js_add(js_add(js_get($c, 'site_id'), '|'), js_get($c, 'repas_type')), true);
}
}));
$menus = js_obj([]);
js_call(js_call($__this, 'safe_', 'Menus'), 'forEach', new JsFn(function($__this, $m = null) use ($siteIds, $from, $to, $menus) {
$d = js_call(js_cf('String', js_get($m, 'date')), 'slice', 0, 10);
if (((js_ge(js_call($siteIds, 'indexOf', js_get($m, 'site_id')), 0) && js_ge($d, $from)) && js_le($d, $to))) {
js_set($menus, js_add(js_add(js_add(js_add(js_get($m, 'site_id'), '|'), $d), '|'), js_get($m, 'repas_type')), true);
}
}));
$total = 0;
$avec = 0;
for ($d = $from; js_le($d, $to); ($d = js_cf('addDaysStr_', $d, 1))) {
js_call(js_call($GLOBALS['Object'], 'keys', $attendus), 'forEach', new JsFn(function($__this, $k = null) use (&$total, $menus, &$d, &$avec) {
($total++);
$p = js_call($k, 'split', '|');
if (js_truthy(js_get($menus, js_add(js_add(js_add(js_add(js_get($p, 0), '|'), $d), '|'), js_get($p, 1))))) {
($avec++);
}
}));
}
return js_obj(['attendus' => $total, 'avec_menu' => $avec]);
}), 'calcul_' => new JsFn(function($__this, $siteIds = null, $from = null, $to = null, $agregat = null) {
$entrant = js_call($__this, 'entrant_');
$prods = js_obj([]);
js_call(js_call($GLOBALS['Db_'], 'all', 'Catalogue_Produits'), 'forEach', new JsFn(function($__this, $x = null) use ($prods) {
js_set($prods, js_get($x, 'produit_id'), $x);
}));
$pos = js_call($GLOBALS['Stock_'], 'positions');
$lignes = js_obj([]);
$nbMenus = 0;
js_call($siteIds, 'forEach', new JsFn(function($__this, $siteId = null) use ($from, $to, $entrant, &$nbMenus, $lignes) {
$b = js_call($GLOBALS['Previsions_'], 'besoinsSite_', $siteId, $from, $to);
$bal = js_call($GLOBALS['Stock_'], 'balance', 'SITE', $siteId);
$ent = (js_truthy($__t0 = js_get($entrant, $siteId)) ? $__t0 : js_obj([]));
($nbMenus = js_add($nbMenus, js_get($b, 'nb')));
js_call(js_call($GLOBALS['Object'], 'keys', js_get($b, 'besoins')), 'forEach', new JsFn(function($__this, $pid = null) use ($b, $bal, $ent, $lignes, $siteId) {
$x = js_get(js_get($b, 'besoins'), $pid);
$stock = js_cf('r3_', (js_truthy($__t0 = js_get($bal, $pid)) ? $__t0 : 0));
$en = js_cf('r3_', (js_truthy($__t1 = js_get($ent, $pid)) ? $__t1 : 0));
$manque = js_call($GLOBALS['Math'], 'max', 0, js_cf('r3_', js_sub(js_sub(js_get($x, 'besoin'), $stock), $en)));
$o = (js_truthy($__t2 = js_get($lignes, $pid)) ? $__t2 : js_set($lignes, $pid, js_obj(['produit_id' => $pid, 'besoin' => 0, 'stock' => 0, 'entrant' => 0, 'manque' => 0, 'premier' => js_get($x, 'premier'), 'par_site' => js_obj([])])));
js_set($o, 'besoin', js_cf('r3_', js_add(js_get($o, 'besoin'), js_get($x, 'besoin'))));
js_set($o, 'stock', js_cf('r3_', js_add(js_get($o, 'stock'), $stock)));
js_set($o, 'entrant', js_cf('r3_', js_add(js_get($o, 'entrant'), $en)));
js_set($o, 'manque', js_cf('r3_', js_add(js_get($o, 'manque'), $manque)));
if (js_lt(js_get($x, 'premier'), js_get($o, 'premier'))) {
js_set($o, 'premier', js_get($x, 'premier'));
}
js_set(js_get($o, 'par_site'), $siteId, $manque);
}));
}));
$out = js_obj(['lignes' => $lignes, 'nb_menus' => $nbMenus]);
if (js_truthy($agregat)) {
$central = js_call($GLOBALS['Stock_'], 'balance', 'CENTRAL', '');
$enBc = js_obj([]);
$ouverts = js_obj([]);
js_call(js_call($__this, 'safe_', 'Bons_Commande'), 'forEach', new JsFn(function($__this, $b = null) use ($ouverts) {
if (js_ge(js_call($GLOBALS['BC_EN_COURS_'], 'indexOf', js_get($b, 'statut')), 0)) {
js_set($ouverts, js_get($b, 'bc_id'), true);
}
}));
js_call(js_call($__this, 'safe_', 'Bons_Commande_Lignes'), 'forEach', new JsFn(function($__this, $l = null) use ($ouverts, $enBc) {
if (js_truthy(js_get($ouverts, js_get($l, 'bc_id')))) {
js_set($enBc, js_get($l, 'produit_id'), js_add((js_truthy($__t0 = js_get($enBc, js_get($l, 'produit_id'))) ? $__t0 : 0), js_call($GLOBALS['Math'], 'max', 0, js_sub(js_cf('Number', js_get($l, 'quantite')), js_cf('Number', (js_truthy($__t1 = js_get($l, 'qte_recue')) ? $__t1 : 0))))));
}
}));
js_call(js_call($GLOBALS['Object'], 'keys', $lignes), 'forEach', new JsFn(function($__this, $pid = null) use ($lignes, $central, $enBc) {
$o = js_get($lignes, $pid);
js_set($o, 'stock_central', js_cf('r3_', (js_truthy($__t0 = js_get($central, $pid)) ? $__t0 : 0)));
js_set($o, 'bc_en_cours', js_cf('r3_', (js_truthy($__t1 = js_get($enBc, $pid)) ? $__t1 : 0)));
js_set($o, 'a_acheter', js_call($GLOBALS['Math'], 'max', 0, js_cf('r3_', js_sub(js_sub(js_get($o, 'manque'), js_get($o, 'stock_central')), js_get($o, 'bc_en_cours')))));
}));
}
js_set($out, 'pos', $pos);
js_set($out, 'prods', $prods);
return $out;
}), 'aAcheter_' => new JsFn(function($__this) {
if (!js_seq(js_cf('Number', js_cf('param_', 'previsionnel_a_commander', 1)), 1)) {
return js_arr([]);
}
$from = js_cf('today_');
$to = js_cf('addDaysStr_', $from, js_sub(js_call($__this, 'horizon_'), 1));
$sites = js_call(js_call(js_call($GLOBALS['Db_'], 'all', 'Sites'), 'filter', new JsFn(function($__this, $x = null) {
return js_cf('toBool_', js_get($x, 'actif'));
})), 'map', new JsFn(function($__this, $x = null) {
return js_get($x, 'site_id');
}));
$c = js_call($__this, 'calcul_', $sites, $from, $to, true);
return js_call(js_call(js_call($GLOBALS['Object'], 'keys', js_get($c, 'lignes')), 'filter', new JsFn(function($__this, $pid = null) use ($c) {
return js_gt(js_get(js_get(js_get($c, 'lignes'), $pid), 'a_acheter'), 0);
})), 'map', new JsFn(function($__this, $pid = null) use ($c) {
return js_obj(['produit_id' => $pid, 'quantite' => js_get(js_get(js_get($c, 'lignes'), $pid), 'a_acheter')]);
}));
}), 'bootstrap' => new JsFn(function($__this, $s = null) {
$sites = js_call(js_call($GLOBALS['Auth_'], 'visibleSites_', $s), 'filter', new JsFn(function($__this, $x = null) {
return js_cf('toBool_', js_get($x, 'actif'));
}));
return js_obj(['sites' => js_call($sites, 'map', new JsFn(function($__this, $x = null) {
return js_obj(['site_id' => js_get($x, 'site_id'), 'nom' => js_get($x, 'nom')]);
})), 'central' => !js_truthy(js_get($s, 'sites')), 'horizon' => js_call($__this, 'horizon_'), 'showPrix' => (js_truthy($__t0 = js_call($GLOBALS['Auth_'], 'can_', $s, 'VOIR_PRIX_ACHAT', 'view')) ? $__t0 : js_call($GLOBALS['Auth_'], 'can_', $s, 'VOIR_FINANCES', 'view')), 'canOrder' => js_call($GLOBALS['Auth_'], 'can_', $s, 'PORTAIL_COMMANDES', 'edit'), 'aAcheterActif' => js_seq(js_cf('Number', js_cf('param_', 'previsionnel_a_commander', 1)), 1)]);
}), 'besoins' => new JsFn(function($__this, $s = null, $p = null) {
js_cf('ensureAttSheets_');
$tous = js_seq(js_cf('str_', (js_truthy($__t0 = $p) ? js_get($p, 'site_id') : $__t0)), 'ALL');
if ((js_truthy($tous) && js_truthy(js_get($s, 'sites')))) {
js_cf('fail_', 'La vue « tous les sites » est réservée au personnel du siège.');
}
$from = (js_truthy(js_cf('isDate_', (js_truthy($__t1 = $p) ? js_get($p, 'from') : $__t1))) ? js_get($p, 'from') : js_cf('today_'));
$jours = js_call($GLOBALS['Math'], 'min', 60, js_call($GLOBALS['Math'], 'max', 1, js_call($GLOBALS['Math'], 'round', (js_truthy($__t2 = js_cf('Number', (js_truthy($__t3 = $p) ? js_get($p, 'jours') : $__t3))) ? $__t2 : js_call($__this, 'horizon_')))));
$to = js_cf('addDaysStr_', $from, js_sub($jours, 1));
$vis = js_call(js_call($GLOBALS['Auth_'], 'visibleSites_', $s), 'filter', new JsFn(function($__this, $x = null) {
return js_cf('toBool_', js_get($x, 'actif'));
}));
$siteIds = (js_truthy($tous) ? js_call($vis, 'map', new JsFn(function($__this, $x = null) {
return js_get($x, 'site_id');
})) : js_arr([js_cf('pickSite_', $s, $p)]));
$c = js_call($__this, 'calcul_', $siteIds, $from, $to, $tous);
$showPrix = (js_truthy($__t4 = js_call($GLOBALS['Auth_'], 'can_', $s, 'VOIR_PRIX_ACHAT', 'view')) ? $__t4 : js_call($GLOBALS['Auth_'], 'can_', $s, 'VOIR_FINANCES', 'view'));
$cov = js_call($__this, 'couverture_', $siteIds, $from, $to);
$noms = js_obj([]);
js_call($vis, 'forEach', new JsFn(function($__this, $x = null) use ($noms) {
js_set($noms, js_get($x, 'site_id'), js_get($x, 'nom'));
}));
$lignes = js_call(js_call(js_call($GLOBALS['Object'], 'keys', js_get($c, 'lignes')), 'map', new JsFn(function($__this, $pid = null) use ($c, $tous, $siteIds, $showPrix, $noms) {
$o = js_get(js_get($c, 'lignes'), $pid);
$pr = (js_truthy($__t0 = js_get(js_get($c, 'prods'), $pid)) ? $__t0 : js_obj([]));
$pu = js_cf('puProduit_', js_get($c, 'pos'), (js_truthy($tous) ? '' : js_get($siteIds, 0)), $pr);
$aCommander = (js_truthy($tous) ? js_get($o, 'a_acheter') : js_get($o, 'manque'));
return js_call($GLOBALS['Object'], 'assign', js_obj([]), $o, js_obj(['designation' => (js_truthy($__t1 = js_get($pr, 'designation')) ? $__t1 : $pid), 'unite' => (js_truthy($__t2 = js_get($pr, 'unite')) ? $__t2 : ''), 'code' => (js_truthy($__t3 = js_get($pr, 'code')) ? $__t3 : ''), 'a_commander' => $aCommander, 'cout' => (js_truthy($showPrix) ? js_cf('r3_', js_mul($aCommander, $pu)) : null), 'par_site' => js_call(js_call(js_call($GLOBALS['Object'], 'keys', js_get($o, 'par_site')), 'filter', new JsFn(function($__this, $k = null) use ($o) {
return js_gt(js_get(js_get($o, 'par_site'), $k), 0);
})), 'map', new JsFn(function($__this, $k = null) use ($noms, $o) {
return js_obj(['site' => (js_truthy($__t0 = js_get($noms, $k)) ? $__t0 : $k), 'manque' => js_get(js_get($o, 'par_site'), $k)]);
}))]));
})), 'sort', new JsFn(function($__this, $a = null, $b = null) {
return (js_lt(js_cf('String', js_get($a, 'premier')), js_cf('String', js_get($b, 'premier'))) ? (-1) : (js_gt(js_cf('String', js_get($a, 'premier')), js_cf('String', js_get($b, 'premier'))) ? 1 : (js_lt(js_cf('String', js_get($a, 'designation')), js_cf('String', js_get($b, 'designation'))) ? (-1) : 1)));
}));
return js_obj(['site_id' => (js_truthy($tous) ? 'ALL' : js_get($siteIds, 0)), 'tous' => $tous, 'from' => $from, 'to' => $to, 'jours' => $jours, 'nb_menus' => js_get($c, 'nb_menus'), 'couverture' => $cov, 'lignes' => $lignes, 'showPrix' => $showPrix, 'cout_total' => (js_truthy($showPrix) ? js_cf('r3_', js_call($lignes, 'reduce', new JsFn(function($__this, $t = null, $l = null) {
return js_add($t, (js_truthy($__t0 = js_get($l, 'cout')) ? $__t0 : 0));
}), 0)) : null)]);
}), 'genererCommande' => new JsFn(function($__this, $s = null, $p = null) {
js_cf('ensureAttSheets_');
if ((js_seq(js_cf('str_', (js_truthy($__t0 = $p) ? js_get($p, 'site_id') : $__t0)), 'ALL') || !js_truthy(js_cf('str_', (js_truthy($__t1 = $p) ? js_get($p, 'site_id') : $__t1))))) {
js_cf('fail_', 'Choisissez un site pour générer sa commande.');
}
$r = js_call($__this, 'besoins', $s, $p);
$lignes = js_call(js_call(js_get($r, 'lignes'), 'filter', new JsFn(function($__this, $l = null) {
return js_gt(js_get($l, 'manque'), 0);
})), 'map', new JsFn(function($__this, $l = null) {
return js_obj(['produit_id' => js_get($l, 'produit_id'), 'qte_demandee' => js_get($l, 'manque')]);
}));
if (!js_truthy(js_len($lignes))) {
js_cf('fail_', 'Rien à commander : le stock et les commandes en cours couvrent les menus de la période.');
}
$res = js_call($GLOBALS['Commandes_'], 'create', $s, js_obj(['site_id' => js_get($r, 'site_id'), 'lignes' => $lignes, 'commentaire' => js_add(js_add(js_add('Commande prévisionnelle : menus du ', js_cf('dateFrServeur_', js_get($r, 'from'))), ' au '), js_cf('dateFrServeur_', js_get($r, 'to')))]));
js_cf('audit_', $s, 'CREATE', 'Commandes', js_get($res, 'commande_id'), js_obj(['previsionnel' => true, 'lignes' => js_len($lignes)]));
return js_obj(['numero' => js_get($res, 'numero'), 'lignes' => js_len($lignes)]);
}), 'ecarts' => new JsFn(function($__this, $s = null, $p = null) {
js_cf('ensureAttSheets_');
$tous = js_seq(js_cf('str_', (js_truthy($__t0 = $p) ? js_get($p, 'site_id') : $__t0)), 'ALL');
if ((js_truthy($tous) && js_truthy(js_get($s, 'sites')))) {
js_cf('fail_', 'La vue « tous les sites » est réservée au personnel du siège.');
}
$mois = js_call(js_cf('today_'), 'slice', 0, 7);
$rng = js_cf('monthRange_', $mois);
$start = (js_truthy(js_cf('isDate_', (js_truthy($__t1 = $p) ? js_get($p, 'start') : $__t1))) ? js_get($p, 'start') : js_get($rng, 'start'));
$end = (js_truthy(js_cf('isDate_', (js_truthy($__t2 = $p) ? js_get($p, 'end') : $__t2))) ? js_get($p, 'end') : js_get($rng, 'end'));
if (js_lt($end, $start)) {
js_cf('fail_', 'La date de fin doit être postérieure à la date de début.');
}
$vis = js_call(js_call($GLOBALS['Auth_'], 'visibleSites_', $s), 'filter', new JsFn(function($__this, $x = null) {
return js_cf('toBool_', js_get($x, 'actif'));
}));
$noms = js_obj([]);
js_call($vis, 'forEach', new JsFn(function($__this, $x = null) use ($noms) {
js_set($noms, js_get($x, 'site_id'), js_get($x, 'nom'));
}));
$siteIds = (js_truthy($tous) ? js_call($vis, 'map', new JsFn(function($__this, $x = null) {
return js_get($x, 'site_id');
})) : js_arr([js_cf('pickSite_', $s, $p)]));
$showPrix = (js_truthy($__t3 = js_call($GLOBALS['Auth_'], 'can_', $s, 'VOIR_PRIX_ACHAT', 'view')) ? $__t3 : js_call($GLOBALS['Auth_'], 'can_', $s, 'VOIR_FINANCES', 'view'));
$prods = js_obj([]);
js_call(js_call($GLOBALS['Db_'], 'all', 'Catalogue_Produits'), 'forEach', new JsFn(function($__this, $x = null) use ($prods) {
js_set($prods, js_get($x, 'produit_id'), $x);
}));
$recettes = js_obj([]);
js_call(js_call($GLOBALS['Db_'], 'all', 'Recettes'), 'forEach', new JsFn(function($__this, $r = null) use ($recettes) {
js_set($recettes, js_get($r, 'recette_id'), js_get($r, 'nom'));
}));
$platsDe = js_obj([]);
js_call(js_call($__this, 'safe_', 'Menus_Plats'), 'forEach', new JsFn(function($__this, $x = null) use ($platsDe, $recettes) {
js_call(js_set($platsDe, js_get($x, 'menu_id'), (js_truthy($__t0 = js_get($platsDe, js_get($x, 'menu_id'))) ? $__t0 : js_arr([]))), 'push', (js_truthy($__t1 = js_get($recettes, js_get($x, 'recette_id'))) ? $__t1 : 'Plat supprimé'));
}));
$lignesDe = js_obj([]);
js_call(js_call($__this, 'safe_', 'Menus_Lignes'), 'forEach', new JsFn(function($__this, $l = null) use ($lignesDe) {
js_call(js_set($lignesDe, js_get($l, 'menu_id'), (js_truthy($__t0 = js_get($lignesDe, js_get($l, 'menu_id'))) ? $__t0 : js_arr([]))), 'push', $l);
}));
$repas = js_obj([]);
js_call(js_call($GLOBALS['Db_'], 'all', 'Types_Repas'), 'forEach', new JsFn(function($__this, $r = null) use ($repas) {
js_set($repas, js_get($r, 'code'), js_get($r, 'libelle'));
}));
$tousMenus = js_call(js_call($__this, 'safe_', 'Menus'), 'filter', new JsFn(function($__this, $m = null) use ($siteIds, $start, $end) {
$d = js_call(js_cf('String', js_get($m, 'date')), 'slice', 0, 10);
return (js_truthy($__t0 = (js_truthy($__t1 = js_ge(js_call($siteIds, 'indexOf', js_get($m, 'site_id')), 0)) ? js_ge($d, $start) : $__t1)) ? js_le($d, $end) : $__t0);
}));
$sortis = js_call($tousMenus, 'filter', new JsFn(function($__this, $m = null) {
return js_seq(js_get($m, 'statut'), 'SORTI');
}));
$parProduit = js_obj([]);
$menus = js_arr([]);
$vTheo = 0;
$vReel = 0;
$nbMotifs = 0;
js_call($sortis, 'forEach', new JsFn(function($__this, $m = null) use ($lignesDe, $prods, &$nbMotifs, $parProduit, &$vTheo, &$vReel, $menus, $noms, $repas, $platsDe, $showPrix) {
$t = 0;
$r = 0;
$motifs = js_arr([]);
js_call((js_truthy($__t0 = js_get($lignesDe, js_get($m, 'menu_id'))) ? $__t0 : js_arr([])), 'forEach', new JsFn(function($__this, $l = null) use ($prods, &$t, &$r, &$nbMotifs, $motifs, $parProduit) {
$pu = (js_seq(js_get($l, 'pu'), '') ? 0 : js_cf('Number', js_get($l, 'pu')));
$theo = (js_truthy($__t0 = js_cf('Number', js_get($l, 'qte_theorique'))) ? $__t0 : 0);
$reel = (js_truthy($__t1 = js_cf('Number', js_get($l, 'qte_sortie'))) ? $__t1 : 0);
$pr = (js_truthy($__t2 = js_get($prods, js_get($l, 'produit_id'))) ? $__t2 : js_obj([]));
($t = js_add($t, js_mul($theo, $pu)));
($r = js_add($r, js_mul($reel, $pu)));
if (js_truthy(js_cf('str_', js_get($l, 'motif')))) {
($nbMotifs++);
js_call($motifs, 'push', js_add(js_add((js_truthy($__t3 = js_get($pr, 'designation')) ? $__t3 : js_get($l, 'produit_id')), ' : '), js_get($l, 'motif')));
}
$o = (js_truthy($__t4 = js_get($parProduit, js_get($l, 'produit_id'))) ? $__t4 : js_set($parProduit, js_get($l, 'produit_id'), js_obj(['produit_id' => js_get($l, 'produit_id'), 'designation' => (js_truthy($__t5 = js_get($pr, 'designation')) ? $__t5 : js_get($l, 'produit_id')), 'unite' => (js_truthy($__t6 = js_get($pr, 'unite')) ? $__t6 : ''), 'theo' => 0, 'reel' => 0, 'valeur_ecart' => 0])));
js_set($o, 'theo', js_cf('r3_', js_add(js_get($o, 'theo'), $theo)));
js_set($o, 'reel', js_cf('r3_', js_add(js_get($o, 'reel'), $reel)));
js_set($o, 'valeur_ecart', js_cf('r3_', js_add(js_get($o, 'valeur_ecart'), js_mul(js_sub($reel, $theo), $pu))));
}));
($vTheo = js_add($vTheo, $t));
($vReel = js_add($vReel, $r));
$n = (js_truthy($__t1 = js_cf('Number', js_get($m, 'personnes'))) ? $__t1 : 0);
js_call($menus, 'push', js_obj(['menu_id' => js_get($m, 'menu_id'), 'numero' => js_get($m, 'numero'), 'date' => js_call(js_cf('String', js_get($m, 'date')), 'slice', 0, 10), 'site' => (js_truthy($__t2 = js_get($noms, js_get($m, 'site_id'))) ? $__t2 : js_get($m, 'site_id')), 'repas' => (js_truthy($__t3 = js_get($repas, js_get($m, 'repas_type'))) ? $__t3 : js_get($m, 'repas_type')), 'plats' => js_call((js_truthy($__t4 = js_get($platsDe, js_get($m, 'menu_id'))) ? $__t4 : js_arr([])), 'join', ', '), 'personnes' => $n, 'cout_theo_personne' => ((js_truthy($showPrix) && js_truthy($n)) ? js_cf('r3_', js_div($t, $n)) : null), 'cout_reel_personne' => ((js_truthy($showPrix) && js_truthy($n)) ? js_cf('r3_', js_div($r, $n)) : null), 'ecart_pct' => ((js_truthy($showPrix) && js_gt($t, 0)) ? js_cf('round2_', js_mul(js_div(js_sub($r, $t), $t), 100)) : null), 'motifs' => $motifs]));
}));
$horsMenu = 0;
js_call(js_call($__this, 'safe_', 'Mouvements_Stock'), 'forEach', new JsFn(function($__this, $m = null) use ($siteIds, $start, $end, &$horsMenu) {
$d = js_call(js_cf('String', js_get($m, 'date')), 'slice', 0, 10);
if (((((((js_seq(js_get($m, 'type_mvt'), 'SORTIE_CONSO') && js_seq(js_get($m, 'lieu_type'), 'SITE')) && js_ge(js_call($siteIds, 'indexOf', js_get($m, 'site_id')), 0)) && js_ge($d, $start)) && js_le($d, $end)) && !js_seq(js_get($m, 'doc_type'), 'BON_SORTIE')) && !js_seq(js_get($m, 'doc_type'), 'PERTE'))) {
($horsMenu = js_add($horsMenu, js_call($GLOBALS['Math'], 'abs', (js_truthy($__t0 = js_cf('Number', js_get($m, 'montant'))) ? $__t0 : 0))));
}
}));
$auj = js_cf('today_');
$planifies = js_call($tousMenus, 'filter', new JsFn(function($__this, $m = null) use ($auj) {
return (js_truthy($__t0 = js_le(js_call(js_cf('String', js_get($m, 'date')), 'slice', 0, 10), $auj)) ? js_lt(js_call(js_cf('String', js_get($m, 'date_creation')), 'slice', 0, 10), js_call(js_cf('String', js_get($m, 'date')), 'slice', 0, 10)) : $__t0);
}));
$realises = js_call($planifies, 'filter', new JsFn(function($__this, $m = null) {
return js_seq(js_get($m, 'statut'), 'SORTI');
}));
$produits = js_call(js_call(js_call($GLOBALS['Object'], 'keys', $parProduit), 'map', new JsFn(function($__this, $k = null) use ($parProduit, $showPrix) {
$o = js_get($parProduit, $k);
return js_call($GLOBALS['Object'], 'assign', $o, js_obj(['ecart' => js_cf('r3_', js_sub(js_get($o, 'reel'), js_get($o, 'theo'))), 'ecart_pct' => (js_gt(js_get($o, 'theo'), 0) ? js_cf('round2_', js_mul(js_div(js_sub(js_get($o, 'reel'), js_get($o, 'theo')), js_get($o, 'theo')), 100)) : (js_gt(js_get($o, 'reel'), 0) ? 100 : 0)), 'valeur_ecart' => (js_truthy($showPrix) ? js_get($o, 'valeur_ecart') : null)]));
})), 'sort', new JsFn(function($__this, $a = null, $b = null) {
return js_sub(js_call($GLOBALS['Math'], 'abs', (js_truthy($__t0 = js_get($b, 'valeur_ecart')) ? $__t0 : js_get($b, 'ecart'))), js_call($GLOBALS['Math'], 'abs', (js_truthy($__t1 = js_get($a, 'valeur_ecart')) ? $__t1 : js_get($a, 'ecart'))));
}));
return js_obj(['site_id' => (js_truthy($tous) ? 'ALL' : js_get($siteIds, 0)), 'start' => $start, 'end' => $end, 'showPrix' => $showPrix, 'seuil' => js_cf('seuilEcart_'), 'resume' => js_obj(['nb_menus' => js_len($sortis), 'valeur_theo' => (js_truthy($showPrix) ? js_cf('r3_', $vTheo) : null), 'valeur_reel' => (js_truthy($showPrix) ? js_cf('r3_', $vReel) : null), 'valeur_ecart' => (js_truthy($showPrix) ? js_cf('r3_', js_sub($vReel, $vTheo)) : null), 'ecart_pct' => ((js_truthy($showPrix) && js_gt($vTheo, 0)) ? js_cf('round2_', js_mul(js_div(js_sub($vReel, $vTheo), $vTheo), 100)) : null), 'hors_menu' => (js_truthy($showPrix) ? js_cf('r3_', $horsMenu) : null), 'nb_motifs' => $nbMotifs, 'planifies' => js_len($planifies), 'planifies_realises' => js_len($realises), 'respect_planning_pct' => (js_truthy(js_len($planifies)) ? js_cf('round2_', js_mul(js_div(js_len($realises), js_len($planifies)), 100)) : null)]), 'produits' => $produits, 'menus' => js_call($menus, 'sort', new JsFn(function($__this, $a = null, $b = null) {
return (js_lt(js_get($a, 'date'), js_get($b, 'date')) ? (-1) : 1);
}))]);
})]);
}];
