<?php
// Fichier généré à partir de Inventaires.gs par outils/php_transpile.cjs — ne pas modifier à la main.
return ['decl' => function () {

}, 'run' => function () {
$GLOBALS['Inventaires_'] = js_obj(['bootstrap' => new JsFn(function($__this, $s = null) {
$opsView = js_call($GLOBALS['Auth_'], 'can_', $s, 'OPS_INVENTAIRES', 'view');
$siteView = js_call($GLOBALS['Auth_'], 'can_', $s, 'PORTAIL_INVENTAIRES', 'view');
if ((!js_truthy($opsView) && !js_truthy($siteView))) {
js_cf('fail_', 'Accès refusé.');
}
$sites = js_call(js_call($GLOBALS['Auth_'], 'visibleSites_', $s), 'filter', new JsFn(function($__this, $x = null) {
return js_cf('toBool_', js_get($x, 'actif'));
}));
$siteIds = js_call($sites, 'map', new JsFn(function($__this, $x = null) {
return js_get($x, 'site_id');
}));
$cats = js_obj([]);
js_call(js_call($GLOBALS['Db_'], 'all', 'Categories'), 'forEach', new JsFn(function($__this, $c = null) use ($cats) {
js_set($cats, js_get($c, 'categorie_id'), js_get($c, 'libelle'));
}));
$users = js_call($GLOBALS['Db_'], 'all', 'Users');
$lignes = js_call($GLOBALS['Db_'], 'all', 'Inventaires_Lignes');
$list = js_call($GLOBALS['Db_'], 'all', 'Inventaires');
if (!js_truthy($opsView)) {
($list = js_call($list, 'filter', new JsFn(function($__this, $x = null) use ($siteIds) {
return js_ge(js_call($siteIds, 'indexOf', js_get($x, 'site_id')), 0);
})));
}
($list = js_call(js_call(js_call($list, 'sort', new JsFn(function($__this, $a = null, $b = null) {
return (js_lt(js_cf('String', js_get($b, 'date')), js_cf('String', js_get($a, 'date'))) ? (-1) : 1);
})), 'slice', 0, 150), 'map', new JsFn(function($__this, $inv = null) use ($sites, $cats, $users, $lignes) {
return js_call($GLOBALS['Object'], 'assign', js_obj([]), $inv, js_obj(['site_nom' => (js_truthy($__t0 = js_get((js_truthy($__t1 = js_call($sites, 'find', new JsFn(function($__this, $x = null) use ($inv) {
return js_seq(js_get($x, 'site_id'), js_get($inv, 'site_id'));
}))) ? $__t1 : js_obj([])), 'nom')) ? $__t0 : js_get($inv, 'site_id')), 'categorie_nom' => (js_truthy($__t2 = js_get($cats, js_get($inv, 'categorie_id'))) ? $__t2 : js_get($inv, 'categorie_id')), 'valide_par_nom' => js_cf('userName_', $users, js_get($inv, 'valide_par')), 'lignes' => js_call($lignes, 'filter', new JsFn(function($__this, $l = null) use ($inv) {
return js_seq(js_get($l, 'inventaire_id'), js_get($inv, 'inventaire_id'));
}))]));
})));
return js_obj(['opsView' => $opsView, 'sites' => js_call($sites, 'map', new JsFn(function($__this, $x = null) {
return js_obj(['site_id' => js_get($x, 'site_id'), 'nom' => js_get($x, 'nom')]);
})), 'categories' => js_call(js_call(js_call($GLOBALS['Db_'], 'all', 'Categories'), 'filter', new JsFn(function($__this, $c = null) {
return js_cf('toBool_', js_get($c, 'actif'));
})), 'sort', new JsFn(function($__this, $a = null, $b = null) {
return js_sub(js_get($a, 'ordre'), js_get($b, 'ordre'));
})), 'produits' => js_call(js_call($GLOBALS['Db_'], 'all', 'Catalogue_Produits'), 'map', new JsFn(function($__this, $x = null) {
return js_obj(['produit_id' => js_get($x, 'produit_id'), 'designation' => js_get($x, 'designation'), 'unite' => js_get($x, 'unite')]);
})), 'inventaires' => $list]);
}), 'start' => new JsFn(function($__this, $s = null, $p = null) {
$siteId = js_cf('str_', js_get($p, 'site_id'));
js_call($GLOBALS['Auth_'], 'assertSite_', $s, $siteId);
if (!js_truthy(js_call($GLOBALS['Db_'], 'find', 'Sites', new JsFn(function($__this, $x = null) use ($siteId) {
return js_seq(js_get($x, 'site_id'), $siteId);
})))) {
js_cf('fail_', 'Site invalide.');
}
$cat = js_call($GLOBALS['Db_'], 'find', 'Categories', new JsFn(function($__this, $c = null) use ($p) {
return js_seq(js_get($c, 'categorie_id'), js_get($p, 'categorie_id'));
}));
if (!js_truthy($cat)) {
js_cf('fail_', 'Catégorie invalide.');
}
$bal = js_call($GLOBALS['Stock_'], 'balance', 'SITE', $siteId);
$produits = js_call(js_call(js_call($GLOBALS['Db_'], 'all', 'Catalogue_Produits'), 'filter', new JsFn(function($__this, $x = null) use ($cat) {
return (js_truthy($__t0 = js_cf('toBool_', js_get($x, 'actif'))) ? js_seq(js_get($x, 'categorie_id'), js_get($cat, 'categorie_id')) : $__t0);
})), 'map', new JsFn(function($__this, $x = null) use ($bal) {
return js_obj(['produit_id' => js_get($x, 'produit_id'), 'code' => js_get($x, 'code'), 'designation' => js_get($x, 'designation'), 'unite' => js_get($x, 'unite'), 'qte_theorique' => js_cf('round2_', (js_truthy($__t0 = js_get($bal, js_get($x, 'produit_id'))) ? $__t0 : 0))]);
}));
return js_obj(['site_id' => $siteId, 'categorie_id' => js_get($cat, 'categorie_id'), 'produits' => $produits]);
}), 'submit' => new JsFn(function($__this, $s = null, $p = null) {
$siteId = js_cf('str_', js_get($p, 'site_id'));
js_call($GLOBALS['Auth_'], 'assertSite_', $s, $siteId);
if (!js_truthy(js_call($GLOBALS['Db_'], 'find', 'Sites', new JsFn(function($__this, $x = null) use ($siteId) {
return js_seq(js_get($x, 'site_id'), $siteId);
})))) {
js_cf('fail_', 'Site invalide.');
}
$cat = js_call($GLOBALS['Db_'], 'find', 'Categories', new JsFn(function($__this, $c = null) use ($p) {
return js_seq(js_get($c, 'categorie_id'), js_get($p, 'categorie_id'));
}));
if (!js_truthy($cat)) {
js_cf('fail_', 'Catégorie invalide.');
}
$date = js_get($p, 'date');
if (!js_truthy(js_cf('isDate_', $date))) {
js_cf('fail_', 'Date invalide.');
}
if (js_gt($date, js_cf('today_'))) {
js_cf('fail_', 'La date ne peut pas être dans le futur.');
}
if ((!js_truthy(js_call($GLOBALS['Array'], 'isArray', js_get($p, 'lignes'))) || !js_truthy(js_len(js_get($p, 'lignes'))))) {
js_cf('fail_', 'Aucune ligne à soumettre.');
}
$bal = js_call($GLOBALS['Stock_'], 'balance', 'SITE', $siteId);
$prods = js_obj([]);
js_call(js_call($GLOBALS['Db_'], 'all', 'Catalogue_Produits'), 'forEach', new JsFn(function($__this, $x = null) use ($prods) {
js_set($prods, js_get($x, 'produit_id'), $x);
}));
$lignes = js_call(js_get($p, 'lignes'), 'map', new JsFn(function($__this, $l = null, $i = null) use ($prods, $cat, $bal, $siteId) {
$pr = js_get($prods, js_get($l, 'produit_id'));
if ((!js_truthy($pr) || !js_seq(js_get($pr, 'categorie_id'), js_get($cat, 'categorie_id')))) {
js_cf('fail_', js_add(js_add('Ligne ', js_add($i, 1)), ' : produit hors de cette famille.'));
}
$theo = js_cf('round2_', (js_truthy($__t0 = js_get($bal, js_get($pr, 'produit_id'))) ? $__t0 : 0));
$comptee = js_cf('num_', js_get($l, 'qte_comptee'), js_add(js_add('Ligne ', js_add($i, 1)), ' : la quantité comptée'));
if (js_seq($comptee, '')) {
js_cf('fail_', js_add(js_add('Ligne ', js_add($i, 1)), ' : quantité comptée obligatoire.'));
}
$pu = js_call($GLOBALS['Stock_'], 'avgCost', 'SITE', $siteId, js_get($pr, 'produit_id'));
return js_obj(['produit_id' => js_get($pr, 'produit_id'), 'qte_theorique' => $theo, 'qte_comptee' => $comptee, 'ecart' => js_cf('round2_', js_sub($comptee, $theo)), 'pu' => (!js_eq($pu, null) ? $pu : js_cf('Number', (js_truthy($__t1 = js_get($pr, 'prix_reference')) ? $__t1 : 0)))]);
}));
$id = js_cf('newId_', 'INV');
$total = js_cf('round2_', js_call($lignes, 'reduce', new JsFn(function($__this, $t = null, $l = null) {
return js_add($t, js_call($GLOBALS['Math'], 'abs', js_cf('round2_', js_mul(js_get($l, 'ecart'), js_get($l, 'pu')))));
}), 0));
js_call($GLOBALS['Db_'], 'insert', 'Inventaires', js_obj(['inventaire_id' => $id, 'date' => $date, 'site_id' => $siteId, 'categorie_id' => js_get($cat, 'categorie_id'), 'statut' => 'SOUMIS', 'total' => $total]));
js_call($GLOBALS['Db_'], 'insertMany', 'Inventaires_Lignes', js_call($lignes, 'map', new JsFn(function($__this, $l = null) use ($id) {
return js_call($GLOBALS['Object'], 'assign', js_obj(['ligne_id' => js_cf('newId_', 'IL'), 'inventaire_id' => $id]), $l);
})));
$ecarts = js_len(js_call($lignes, 'filter', new JsFn(function($__this, $l = null) {
return !js_seq(js_get($l, 'ecart'), 0);
})));
js_cf('audit_', $s, 'CREATE', 'Inventaires', $id, js_obj(['site' => $siteId, 'categorie' => js_get($cat, 'categorie_id'), 'ecarts' => $ecarts]));
return js_obj(['inventaire_id' => $id, 'ecarts' => $ecarts]);
}), 'validate' => new JsFn(function($__this, $s = null, $p = null) {
$inv = js_call($GLOBALS['Db_'], 'find', 'Inventaires', new JsFn(function($__this, $x = null) use ($p) {
return js_seq(js_get($x, 'inventaire_id'), js_get($p, 'inventaire_id'));
}));
if (!js_truthy($inv)) {
js_cf('fail_', 'Inventaire introuvable.');
}
if (!js_seq(js_get($inv, 'statut'), 'SOUMIS')) {
js_cf('fail_', 'Cet inventaire a déjà été traité.');
}
$approve = !!js_truthy(js_get($p, 'approve'));
if (js_truthy($approve)) {
$lignes = js_call(js_call($GLOBALS['Db_'], 'all', 'Inventaires_Lignes'), 'filter', new JsFn(function($__this, $l = null) use ($inv) {
return (js_truthy($__t0 = js_seq(js_get($l, 'inventaire_id'), js_get($inv, 'inventaire_id'))) ? !js_seq(js_cf('Number', js_get($l, 'ecart')), 0) : $__t0);
}));
$d = js_cf('today_');
js_call($GLOBALS['Db_'], 'insertMany', 'Mouvements_Stock', js_call($lignes, 'map', new JsFn(function($__this, $l = null) use ($d, $inv) {
return js_obj(['mvt_id' => js_cf('newId_', 'MVT'), 'date' => $d, 'lieu_type' => 'SITE', 'site_id' => js_get($inv, 'site_id'), 'produit_id' => js_get($l, 'produit_id'), 'type_mvt' => 'AJUSTEMENT_INVENTAIRE', 'quantite' => js_get($l, 'ecart'), 'prix_unitaire' => js_get($l, 'pu'), 'montant' => js_cf('round2_', js_mul(js_get($l, 'ecart'), js_get($l, 'pu'))), 'doc_type' => 'INVENTAIRE', 'doc_id' => js_get($inv, 'inventaire_id')]);
})));
}
js_call($GLOBALS['Db_'], 'update', 'Inventaires', 'inventaire_id', js_get($inv, 'inventaire_id'), js_obj(['statut' => (js_truthy($approve) ? 'VALIDE' : 'REJETE'), 'valide_par' => js_get($s, 'user_id')]));
js_cf('audit_', $s, (js_truthy($approve) ? 'VALIDATE' : 'REJECT'), 'Inventaires', js_get($inv, 'inventaire_id'));
return true;
})]);
$GLOBALS['Cessions_'] = js_obj(['bootstrap' => new JsFn(function($__this, $s = null) {
$sites = js_call(js_call($GLOBALS['Auth_'], 'visibleSites_', $s), 'filter', new JsFn(function($__this, $x = null) {
return js_cf('toBool_', js_get($x, 'actif'));
}));
$siteName = new JsFn(function($__this, $id = null) use ($sites) {
return (js_truthy($__t0 = js_get((js_truthy($__t1 = js_call($sites, 'find', new JsFn(function($__this, $x = null) use ($id) {
return js_seq(js_get($x, 'site_id'), $id);
}))) ? $__t1 : js_obj([])), 'nom')) ? $__t0 : $id);
});
$lignes = js_call($GLOBALS['Db_'], 'all', 'Cessions_Lignes');
$list = js_call(js_call(js_call(js_call($GLOBALS['Db_'], 'all', 'Cessions'), 'sort', new JsFn(function($__this, $a = null, $b = null) {
return (js_lt(js_cf('String', js_get($b, 'date')), js_cf('String', js_get($a, 'date'))) ? (-1) : 1);
})), 'slice', 0, 150), 'map', new JsFn(function($__this, $c = null) use ($siteName, $lignes) {
return js_call($GLOBALS['Object'], 'assign', js_obj([]), $c, js_obj(['site_source_nom' => js_callf($siteName, js_get($c, 'site_source_id')), 'site_dest_nom' => js_callf($siteName, js_get($c, 'site_dest_id')), 'lignes' => js_call($lignes, 'filter', new JsFn(function($__this, $l = null) use ($c) {
return js_seq(js_get($l, 'cession_id'), js_get($c, 'cession_id'));
}))]));
}));
return js_obj(['sites' => js_call($sites, 'map', new JsFn(function($__this, $x = null) {
return js_obj(['site_id' => js_get($x, 'site_id'), 'nom' => js_get($x, 'nom')]);
})), 'produits' => js_call(js_call(js_call($GLOBALS['Db_'], 'all', 'Catalogue_Produits'), 'filter', new JsFn(function($__this, $x = null) {
return js_cf('toBool_', js_get($x, 'actif'));
})), 'map', new JsFn(function($__this, $x = null) {
return js_obj(['produit_id' => js_get($x, 'produit_id'), 'code' => js_get($x, 'code'), 'designation' => js_get($x, 'designation'), 'unite' => js_get($x, 'unite')]);
})), 'cessions' => $list]);
}), 'create' => new JsFn(function($__this, $s = null, $p = null) {
$src = js_cf('str_', js_get($p, 'site_source_id'));
$dst = js_cf('str_', js_get($p, 'site_dest_id'));
if ((!js_truthy($src) || !js_truthy($dst))) {
js_cf('fail_', 'Choisissez les deux sites.');
}
if (js_seq($src, $dst)) {
js_cf('fail_', 'Le site source et le site destinataire doivent être différents.');
}
if (!js_truthy(js_call($GLOBALS['Db_'], 'find', 'Sites', new JsFn(function($__this, $x = null) use ($src) {
return js_seq(js_get($x, 'site_id'), $src);
})))) {
js_cf('fail_', 'Site source invalide.');
}
if (!js_truthy(js_call($GLOBALS['Db_'], 'find', 'Sites', new JsFn(function($__this, $x = null) use ($dst) {
return js_seq(js_get($x, 'site_id'), $dst);
})))) {
js_cf('fail_', 'Site destinataire invalide.');
}
if ((!js_truthy(js_call($GLOBALS['Array'], 'isArray', js_get($p, 'lignes'))) || !js_truthy(js_len(js_get($p, 'lignes'))))) {
js_cf('fail_', 'Ajoutez au moins un produit.');
}
$prods = js_obj([]);
js_call(js_call($GLOBALS['Db_'], 'all', 'Catalogue_Produits'), 'forEach', new JsFn(function($__this, $x = null) use ($prods) {
js_set($prods, js_get($x, 'produit_id'), $x);
}));
$bal = js_call($GLOBALS['Stock_'], 'balance', 'SITE', $src);
$consumed = js_obj([]);
$lignes = js_call(js_get($p, 'lignes'), 'map', new JsFn(function($__this, $l = null, $i = null) use ($prods, $consumed, $bal, $src) {
$pr = js_get($prods, js_get($l, 'produit_id'));
if ((!js_truthy($pr) || !js_truthy(js_cf('toBool_', js_get($pr, 'actif'))))) {
js_cf('fail_', js_add(js_add('Ligne ', js_add($i, 1)), ' : produit invalide.'));
}
$q = js_cf('pos_', js_get($l, 'quantite'), js_add(js_add('Ligne ', js_add($i, 1)), ' : la quantité'));
$deja = (js_truthy($__t0 = js_get($consumed, js_get($pr, 'produit_id'))) ? $__t0 : 0);
$dispo = js_cf('round2_', js_sub((js_truthy($__t1 = js_get($bal, js_get($pr, 'produit_id'))) ? $__t1 : 0), $deja));
if (js_gt($q, js_add($dispo, 0.005))) {
js_cf('fail_', js_add(js_add(js_add(js_add(js_add(js_add('Stock insuffisant sur le site source pour « ', js_get($pr, 'designation')), ' » ('), $dispo), ' '), js_get($pr, 'unite')), ' disponible).'));
}
js_set($consumed, js_get($pr, 'produit_id'), js_cf('round2_', js_add($deja, $q)));
$pu = js_call($GLOBALS['Stock_'], 'avgCost', 'SITE', $src, js_get($pr, 'produit_id'));
return js_obj(['produit_id' => js_get($pr, 'produit_id'), 'quantite' => $q, 'pu' => (!js_eq($pu, null) ? $pu : js_cf('Number', (js_truthy($__t2 = js_get($pr, 'prix_reference')) ? $__t2 : 0)))]);
}));
$total = js_cf('round2_', js_call($lignes, 'reduce', new JsFn(function($__this, $t = null, $l = null) {
return js_add($t, js_cf('round2_', js_mul(js_get($l, 'quantite'), js_get($l, 'pu'))));
}), 0));
$id = js_cf('newId_', 'CES');
$numero = js_add('CES-', js_cf('pad_', js_cf('nextSeq_', js_call($GLOBALS['Db_'], 'all', 'Cessions'), 'numero', 'CES-'), 6));
$d = js_cf('today_');
js_call($GLOBALS['Db_'], 'insert', 'Cessions', js_obj(['cession_id' => $id, 'numero' => $numero, 'date' => $d, 'site_source_id' => $src, 'site_dest_id' => $dst, 'statut' => 'TRANSFEREE', 'total' => $total]));
js_call($GLOBALS['Db_'], 'insertMany', 'Cessions_Lignes', js_call($lignes, 'map', new JsFn(function($__this, $l = null) use ($id) {
return js_obj(['ligne_id' => js_cf('newId_', 'CSL'), 'cession_id' => $id, 'produit_id' => js_get($l, 'produit_id'), 'quantite' => js_get($l, 'quantite'), 'pu' => js_get($l, 'pu'), 'montant' => js_cf('round2_', js_mul(js_get($l, 'quantite'), js_get($l, 'pu')))]);
})));
js_call($GLOBALS['Db_'], 'insertMany', 'Mouvements_Stock', js_call($lignes, 'map', new JsFn(function($__this, $l = null) use ($d, $src, $id) {
return js_obj(['mvt_id' => js_cf('newId_', 'MVT'), 'date' => $d, 'lieu_type' => 'SITE', 'site_id' => $src, 'produit_id' => js_get($l, 'produit_id'), 'type_mvt' => 'CESSION_SORTIE', 'quantite' => js_neg(js_get($l, 'quantite')), 'prix_unitaire' => js_get($l, 'pu'), 'montant' => js_cf('round2_', js_mul(js_neg(js_get($l, 'quantite')), js_get($l, 'pu'))), 'doc_type' => 'CESSION', 'doc_id' => $id]);
})));
js_call($GLOBALS['Db_'], 'insertMany', 'Mouvements_Stock', js_call($lignes, 'map', new JsFn(function($__this, $l = null) use ($d, $dst, $id) {
return js_obj(['mvt_id' => js_cf('newId_', 'MVT'), 'date' => $d, 'lieu_type' => 'SITE', 'site_id' => $dst, 'produit_id' => js_get($l, 'produit_id'), 'type_mvt' => 'CESSION_ENTREE', 'quantite' => js_get($l, 'quantite'), 'prix_unitaire' => js_get($l, 'pu'), 'montant' => js_cf('round2_', js_mul(js_get($l, 'quantite'), js_get($l, 'pu'))), 'doc_type' => 'CESSION', 'doc_id' => $id]);
})));
js_cf('audit_', $s, 'CREATE', 'Cessions', $id, js_obj(['source' => $src, 'dest' => $dst, 'total' => $total]));
return js_obj(['cession_id' => $id, 'numero' => $numero]);
})]);
}];
