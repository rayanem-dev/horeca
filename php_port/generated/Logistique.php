<?php
// Fichier généré à partir de Logistique.gs par outils/php_transpile.cjs — ne pas modifier à la main.
return ['decl' => function () {
$GLOBALS['blPublic_'] = new JsFn(function($__this, $s = null, $b = null, $blLignes = null, $prods = null) {
$prix = js_call($GLOBALS['Auth_'], 'can_', $s, 'VOIR_PRIX_ACHAT', 'view');
$out = js_obj(['bl_id' => js_get($b, 'bl_id'), 'numero' => js_get($b, 'numero'), 'date' => js_get($b, 'date'), 'site_id' => js_get($b, 'site_id'), 'commande_id' => js_get($b, 'commande_id'), 'statut' => js_get($b, 'statut'), 'total_majore' => js_get($b, 'total_majore'), 'lignes' => js_call(js_call($blLignes, 'filter', new JsFn(function($__this, $l = null) use ($b) {
return js_seq(js_get($l, 'bl_id'), js_get($b, 'bl_id'));
})), 'map', new JsFn(function($__this, $l = null) use ($prods, $prix) {
$pr = (js_truthy($__t0 = js_get($prods, js_get($l, 'produit_id'))) ? $__t0 : js_obj([]));
$o = js_obj(['ligne_id' => js_get($l, 'ligne_id'), 'bl_id' => js_get($l, 'bl_id'), 'produit_id' => js_get($l, 'produit_id'), 'code' => js_get($pr, 'code'), 'designation' => js_get($pr, 'designation'), 'unite' => js_get($pr, 'unite'), 'quantite' => js_get($l, 'quantite'), 'pu_majore' => js_get($l, 'pu_majore'), 'montant' => js_get($l, 'montant')]);
if (js_truthy($prix)) {
js_set($o, 'pu_achat', js_get($l, 'pu_achat'));
}
return $o;
}))]);
if (js_truthy($prix)) {
js_set($out, 'total_achat', js_get($b, 'total_achat'));
js_set($out, 'taux_majoration', js_get($b, 'taux_majoration'));
}
return $out;
});
$GLOBALS['attendus_'] = new JsFn(function($__this, $siteIds = null, $siteName = null, $prods = null) {
try {
$bcs = js_obj([]);
js_call(js_call($GLOBALS['Db_'], 'all', 'Bons_Commande'), 'forEach', new JsFn(function($__this, $b = null) use ($bcs) {
if (js_truthy(js_get($GLOBALS['BC_ETAPES_'], js_get($b, 'statut')))) {
js_set($bcs, js_get($b, 'bc_id'), $b);
}
}));
$agg = js_obj([]);
js_call(js_call($GLOBALS['Db_'], 'all', 'Bons_Commande_Sources'), 'forEach', new JsFn(function($__this, $x = null) use ($bcs, $siteIds, $agg, $siteName, $prods) {
$b = js_get($bcs, js_get($x, 'bc_id'));
if ((!js_truthy($b) || js_lt(js_call($siteIds, 'indexOf', js_get($x, 'site_id')), 0))) {
return null;
}
$k = js_add(js_add(js_add(js_add(js_get($x, 'site_id'), '|'), js_get($x, 'produit_id')), '|'), js_get($b, 'bc_id'));
js_set($agg, $k, (js_truthy($__t0 = js_get($agg, $k)) ? $__t0 : js_obj(['site_id' => js_get($x, 'site_id'), 'site_nom' => js_callf($siteName, js_get($x, 'site_id')), 'produit_id' => js_get($x, 'produit_id'), 'designation' => js_get((js_truthy($__t1 = js_get($prods, js_get($x, 'produit_id'))) ? $__t1 : js_obj([])), 'designation'), 'unite' => js_get((js_truthy($__t2 = js_get($prods, js_get($x, 'produit_id'))) ? $__t2 : js_obj([])), 'unite'), 'bc_numero' => js_get($b, 'numero'), 'statut' => js_get($b, 'statut'), 'etape' => js_get($GLOBALS['BC_ETAPES_'], js_get($b, 'statut')), 'quantite' => 0])));
js_set(js_get($agg, $k), 'quantite', js_cf('round2_', js_add(js_get(js_get($agg, $k), 'quantite'), js_cf('Number', js_get($x, 'quantite')))));
}));
return js_call(js_call($GLOBALS['Object'], 'keys', $agg), 'map', new JsFn(function($__this, $k = null) use ($agg) {
return js_get($agg, $k);
}));
} catch (\Throwable $__ex) {
$e = js_err($__ex);
return js_arr([]);
}
});
$GLOBALS['userName_'] = new JsFn(function($__this, $users = null, $id = null) {
$u = js_call($users, 'find', new JsFn(function($__this, $x = null) use ($id) {
return js_seq(js_get($x, 'user_id'), $id);
}));
return (js_truthy($u) ? js_call(js_add(js_add((js_truthy($__t0 = js_get($u, 'prenom')) ? $__t0 : ''), ' '), js_get($u, 'nom')), 'trim') : '');
});
}, 'run' => function () {
$GLOBALS['Stock_'] = js_obj(['balance' => new JsFn(function($__this, $lieuType = null, $siteId = null) {
$m = js_obj([]);
js_call(js_call($GLOBALS['Db_'], 'all', 'Mouvements_Stock'), 'forEach', new JsFn(function($__this, $r = null) use ($lieuType, $siteId, $m) {
if (!js_seq(js_get($r, 'lieu_type'), $lieuType)) {
return null;
}
if ((js_seq($lieuType, 'SITE') && !js_seq(js_get($r, 'site_id'), $siteId))) {
return null;
}
js_set($m, js_get($r, 'produit_id'), js_cf('round2_', js_add((js_truthy($__t0 = js_get($m, js_get($r, 'produit_id'))) ? $__t0 : 0), js_cf('Number', js_get($r, 'quantite')))));
}));
return $m;
}), 'balanceAsOf' => new JsFn(function($__this, $lieuType = null, $siteId = null, $date = null) {
$m = js_obj([]);
js_call(js_call($GLOBALS['Db_'], 'all', 'Mouvements_Stock'), 'forEach', new JsFn(function($__this, $r = null) use ($lieuType, $siteId, $date, $m) {
if (!js_seq(js_get($r, 'lieu_type'), $lieuType)) {
return null;
}
if ((js_seq($lieuType, 'SITE') && !js_seq(js_get($r, 'site_id'), $siteId))) {
return null;
}
if (js_gt(js_call(js_cf('String', js_get($r, 'date')), 'slice', 0, 10), $date)) {
return null;
}
js_set($m, js_get($r, 'produit_id'), js_cf('round2_', js_add((js_truthy($__t0 = js_get($m, js_get($r, 'produit_id'))) ? $__t0 : 0), js_cf('Number', js_get($r, 'quantite')))));
}));
return $m;
}), 'positions' => new JsFn(function($__this) {
$m = js_obj([]);
js_call(js_call($GLOBALS['Db_'], 'all', 'Mouvements_Stock'), 'forEach', new JsFn(function($__this, $r = null) use ($m) {
$key = js_add(js_add(js_get($r, 'lieu_type'), '|'), (js_seq(js_get($r, 'lieu_type'), 'SITE') ? js_get($r, 'site_id') : ''));
$b = (js_truthy($__t0 = js_get($m, $key)) ? $__t0 : js_set($m, $key, js_obj([])));
$x = (js_truthy($__t1 = js_get($b, js_get($r, 'produit_id'))) ? $__t1 : js_set($b, js_get($r, 'produit_id'), js_obj(['q' => 0, 'pq' => 0, 'pa' => 0])));
$q = js_cf('Number', js_get($r, 'quantite'));
js_set($x, 'q', js_add(js_get($x, 'q'), $q));
if (js_gt($q, 0)) {
js_set($x, 'pq', js_add(js_get($x, 'pq'), $q));
js_set($x, 'pa', js_add(js_get($x, 'pa'), js_cf('Number', js_get($r, 'montant'))));
}
}));
js_call(js_call($GLOBALS['Object'], 'keys', $m), 'forEach', new JsFn(function($__this, $k = null) use ($m) {
js_call(js_call($GLOBALS['Object'], 'keys', js_get($m, $k)), 'forEach', new JsFn(function($__this, $pid = null) use ($m, $k) {
$x = js_get(js_get($m, $k), $pid);
js_set(js_get($m, $k), $pid, js_obj(['q' => js_cf('round2_', js_get($x, 'q')), 'pu' => (js_gt(js_get($x, 'pq'), 0) ? js_cf('round2_', js_div(js_get($x, 'pa'), js_get($x, 'pq'))) : null)]));
}));
}));
return $m;
}), 'avgCost' => new JsFn(function($__this, $lieuType = null, $siteId = null, $produitId = null) {
$qty = 0;
$amt = 0;
js_call(js_call($GLOBALS['Db_'], 'all', 'Mouvements_Stock'), 'forEach', new JsFn(function($__this, $r = null) use ($lieuType, $produitId, $siteId, &$qty, &$amt) {
if (((!js_seq(js_get($r, 'lieu_type'), $lieuType) || !js_seq(js_get($r, 'produit_id'), $produitId)) || js_le(js_cf('Number', js_get($r, 'quantite')), 0))) {
return null;
}
if ((js_seq($lieuType, 'SITE') && !js_seq(js_get($r, 'site_id'), $siteId))) {
return null;
}
($qty = js_add($qty, js_cf('Number', js_get($r, 'quantite'))));
($amt = js_add($amt, js_cf('Number', js_get($r, 'montant'))));
}));
return (js_gt($qty, 0) ? js_cf('round2_', js_div($amt, $qty)) : null);
})]);
$GLOBALS['BC_ETAPES_'] = js_obj(['BROUILLON' => 'En préparation chez l\'acheteur', 'A_VALIDER' => 'En validation (cellule opération)', 'ATTENTE_GERANT' => 'En attente du Gérant', 'VALIDE' => 'Validé, à envoyer au fournisseur', 'COMMANDE' => 'Commandé au fournisseur', 'PARTIEL' => 'Livraison partielle du fournisseur']);
$GLOBALS['Commandes_'] = js_obj(['bootstrap' => new JsFn(function($__this, $s = null) {
$opsView = js_call($GLOBALS['Auth_'], 'can_', $s, 'OPS_COMMANDES', 'view');
$siteView = js_call($GLOBALS['Auth_'], 'can_', $s, 'PORTAIL_COMMANDES', 'view');
if ((!js_truthy($opsView) && !js_truthy($siteView))) {
js_cf('fail_', 'Accès refusé.');
}
$sites = js_call(js_call($GLOBALS['Auth_'], 'visibleSites_', $s), 'filter', new JsFn(function($__this, $x = null) {
return js_cf('toBool_', js_get($x, 'actif'));
}));
$siteIds = js_call($sites, 'map', new JsFn(function($__this, $x = null) {
return js_get($x, 'site_id');
}));
$produits = js_call(js_call(js_call($GLOBALS['Db_'], 'all', 'Catalogue_Produits'), 'filter', new JsFn(function($__this, $p = null) {
return js_cf('toBool_', js_get($p, 'actif'));
})), 'map', new JsFn(function($__this, $p = null) {
return js_obj(['produit_id' => js_get($p, 'produit_id'), 'code' => js_get($p, 'code'), 'designation' => js_get($p, 'designation'), 'unite' => js_get($p, 'unite')]);
}));
$users = js_call($GLOBALS['Db_'], 'all', 'Users');
$lignes = js_call($GLOBALS['Db_'], 'all', 'Commandes_Lignes');
$prods = js_obj([]);
js_call(js_call($GLOBALS['Db_'], 'all', 'Catalogue_Produits'), 'forEach', new JsFn(function($__this, $x = null) use ($prods) {
js_set($prods, js_get($x, 'produit_id'), $x);
}));
$demandesAll = js_call($GLOBALS['Db_'], 'all', 'Demandes_Achat');
$demandeLignesAll = js_call($GLOBALS['Db_'], 'all', 'Demandes_Achat_Lignes');
$livraisonsAll = js_call($GLOBALS['Db_'], 'all', 'Livraisons');
$blLignesAll = js_call($GLOBALS['Db_'], 'all', 'Livraisons_Lignes');
$commandes = js_call($GLOBALS['Db_'], 'all', 'Commandes');
if (!js_truthy($opsView)) {
($commandes = js_call($commandes, 'filter', new JsFn(function($__this, $c = null) use ($siteIds) {
return js_ge(js_call($siteIds, 'indexOf', js_get($c, 'site_id')), 0);
})));
}
($commandes = js_call(js_call(js_call($commandes, 'sort', new JsFn(function($__this, $a = null, $b = null) {
return (js_lt(js_cf('String', js_get($b, 'date')), js_cf('String', js_get($a, 'date'))) ? (-1) : 1);
})), 'slice', 0, 200), 'map', new JsFn(function($__this, $c = null) use ($sites, $users, $lignes, $livraisonsAll, $s, $blLignesAll, $prods, $demandesAll, $demandeLignesAll) {
return js_call($GLOBALS['Object'], 'assign', js_obj([]), $c, js_obj(['site_nom' => (js_truthy($__t0 = js_get((js_truthy($__t1 = js_call($sites, 'find', new JsFn(function($__this, $x = null) use ($c) {
return js_seq(js_get($x, 'site_id'), js_get($c, 'site_id'));
}))) ? $__t1 : js_obj([])), 'nom')) ? $__t0 : js_get($c, 'site_id')), 'demandeur_nom' => js_cf('userName_', $users, js_get($c, 'demandeur_id')), 'valide_par_nom' => js_cf('userName_', $users, js_get($c, 'valide_par')), 'lignes' => js_call($lignes, 'filter', new JsFn(function($__this, $l = null) use ($c) {
return js_seq(js_get($l, 'commande_id'), js_get($c, 'commande_id'));
})), 'livraisons' => js_call(js_call($livraisonsAll, 'filter', new JsFn(function($__this, $b = null) use ($c) {
return js_seq(js_get($b, 'commande_id'), js_get($c, 'commande_id'));
})), 'map', new JsFn(function($__this, $b = null) use ($s, $blLignesAll, $prods) {
return js_cf('blPublic_', $s, $b, $blLignesAll, $prods);
})), 'demandes' => js_call(js_call($demandesAll, 'filter', new JsFn(function($__this, $d = null) use ($c) {
return js_seq(js_get($d, 'commande_id'), js_get($c, 'commande_id'));
})), 'map', new JsFn(function($__this, $d = null) use ($demandeLignesAll, $prods) {
return js_call($GLOBALS['Object'], 'assign', js_obj([]), $d, js_obj(['lignes' => js_call(js_call($demandeLignesAll, 'filter', new JsFn(function($__this, $l = null) use ($d) {
return js_seq(js_get($l, 'demande_id'), js_get($d, 'demande_id'));
})), 'map', new JsFn(function($__this, $l = null) use ($prods) {
return js_call($GLOBALS['Object'], 'assign', js_obj([]), $l, js_obj(['designation' => js_get((js_truthy($__t0 = js_get($prods, js_get($l, 'produit_id'))) ? $__t0 : js_obj([])), 'designation'), 'unite' => js_get((js_truthy($__t1 = js_get($prods, js_get($l, 'produit_id'))) ? $__t1 : js_obj([])), 'unite')]));
}))]));
}))]));
})));
return js_obj(['opsView' => $opsView, 'sites' => js_call($sites, 'map', new JsFn(function($__this, $x = null) {
return js_obj(['site_id' => js_get($x, 'site_id'), 'nom' => js_get($x, 'nom')]);
})), 'produits' => $produits, 'commandes' => $commandes]);
}), 'proposition' => new JsFn(function($__this, $s = null, $p = null) {
$siteId = js_cf('pickSite_', $s, $p);
$site = js_call($GLOBALS['Db_'], 'find', 'Sites', new JsFn(function($__this, $x = null) use ($siteId) {
return js_seq(js_get($x, 'site_id'), $siteId);
}));
$jours = js_call($GLOBALS['Math'], 'min', 30, js_call($GLOBALS['Math'], 'max', 1, js_call($GLOBALS['Math'], 'round', (js_truthy($__t0 = (js_truthy($__t1 = js_cf('Number', (js_truthy($__t2 = $p) ? js_get($p, 'jours') : $__t2))) ? $__t1 : js_cf('Number', js_cf('param_', 'couverture_stock_j', 7)))) ? $__t0 : 7))));
$today = js_cf('today_');
$depuis = js_cf('addDaysStr_', $today, (-28));
$conso = js_obj([]);
js_call(js_call($GLOBALS['Db_'], 'all', 'Mouvements_Stock'), 'forEach', new JsFn(function($__this, $m = null) use ($siteId, $depuis, $today, $conso) {
$d = js_call(js_cf('String', js_get($m, 'date')), 'slice', 0, 10);
if (((((js_seq(js_get($m, 'lieu_type'), 'SITE') && js_seq(js_get($m, 'site_id'), $siteId)) && js_seq(js_get($m, 'type_mvt'), 'SORTIE_CONSO')) && js_ge($d, $depuis)) && js_le($d, $today))) {
js_set($conso, js_get($m, 'produit_id'), js_add((js_truthy($__t0 = js_get($conso, js_get($m, 'produit_id'))) ? $__t0 : 0), js_call($GLOBALS['Math'], 'abs', js_cf('Number', js_get($m, 'quantite')))));
}
}));
$menus = js_get(js_call($GLOBALS['Previsions_'], 'besoinsSite_', $siteId, $today, js_cf('addDaysStr_', $today, js_sub($jours, 1))), 'besoins');
$bal = js_call($GLOBALS['Stock_'], 'balance', 'SITE', $siteId);
$ent = (js_truthy($__t3 = js_get(js_call($GLOBALS['Previsions_'], 'entrant_'), $siteId)) ? $__t3 : js_obj([]));
$cats = js_obj([]);
js_call(js_call($GLOBALS['Db_'], 'all', 'Categories'), 'forEach', new JsFn(function($__this, $c = null) use ($cats) {
js_set($cats, js_get($c, 'categorie_id'), $c);
}));
$lignes = js_arr([]);
js_call(js_call(js_call($GLOBALS['Db_'], 'all', 'Catalogue_Produits'), 'filter', new JsFn(function($__this, $x = null) {
return js_cf('toBool_', js_get($x, 'actif'));
})), 'forEach', new JsFn(function($__this, $pr = null) use ($conso, $menus, $jours, $bal, $ent, $lignes, $cats) {
$cj = js_div((js_truthy($__t0 = js_get($conso, js_get($pr, 'produit_id'))) ? $__t0 : 0), 28);
$bm = (js_truthy(js_get($menus, js_get($pr, 'produit_id'))) ? js_get(js_get($menus, js_get($pr, 'produit_id')), 'besoin') : 0);
$cible = js_call($GLOBALS['Math'], 'max', js_mul($cj, $jours), $bm);
if (!js_gt($cible, 0)) {
return null;
}
$stock = js_cf('r3_', (js_truthy($__t1 = js_get($bal, js_get($pr, 'produit_id'))) ? $__t1 : 0));
$en = js_cf('r3_', (js_truthy($__t2 = js_get($ent, js_get($pr, 'produit_id'))) ? $__t2 : 0));
$manque = js_sub(js_sub($cible, $stock), $en);
if (!js_gt($manque, 0.0005)) {
return null;
}
$entier = js_lt(js_call(js_arr(['KG', 'G', 'L']), 'indexOf', js_get($pr, 'unite')), 0);
$q = (js_truthy($entier) ? js_call($GLOBALS['Math'], 'ceil', js_sub($manque, 0.0005)) : js_div(js_call($GLOBALS['Math'], 'ceil', js_sub(js_mul($manque, 10), 0.005)), 10));
js_call($lignes, 'push', js_obj(['produit_id' => js_get($pr, 'produit_id'), 'code' => js_get($pr, 'code'), 'designation' => js_get($pr, 'designation'), 'designation_ar' => (js_truthy($__t3 = js_get($pr, 'designation_ar')) ? $__t3 : ''), 'unite' => js_get($pr, 'unite'), 'categorie' => (js_truthy($__t4 = js_get((js_truthy($__t5 = js_get($cats, js_get($pr, 'categorie_id'))) ? $__t5 : js_obj([])), 'libelle')) ? $__t4 : ''), 'stock' => $stock, 'en_route' => $en, 'conso_jour' => js_cf('r3_', $cj), 'besoin_menus' => js_cf('r3_', $bm), 'quantite' => $q, 'motif' => (js_le($stock, 0) ? 'Stock épuisé' : (js_gt($bm, js_mul($cj, $jours)) ? 'Menus à venir' : 'Consommation'))]));
}));
js_call($lignes, 'sort', new JsFn(function($__this, $a = null, $b = null) {
return (js_lt(js_get($a, 'categorie'), js_get($b, 'categorie')) ? (-1) : (js_gt(js_get($a, 'categorie'), js_get($b, 'categorie')) ? 1 : (js_lt(js_get($a, 'designation'), js_get($b, 'designation')) ? (-1) : 1)));
}));
return js_obj(['site_id' => $siteId, 'site_nom' => (js_truthy($site) ? js_get($site, 'nom') : ''), 'jours' => $jours, 'lignes' => $lignes, 'epuises' => js_len(js_call($lignes, 'filter', new JsFn(function($__this, $l = null) {
return js_seq(js_get($l, 'motif'), 'Stock épuisé');
})))]);
}), 'genererDepuisStock' => new JsFn(function($__this, $s = null, $p = null) {
$pr = js_call($__this, 'proposition', $s, $p);
if (!js_truthy(js_len(js_get($pr, 'lignes')))) {
js_cf('fail_', js_add(js_add('Rien à commander : le stock du site couvre les ', js_get($pr, 'jours')), ' prochains jours (consommation moyenne et menus à venir).'));
}
$r = js_call($__this, 'create', $s, js_obj(['site_id' => js_get($pr, 'site_id'), 'date_livraison' => js_get($p, 'date_livraison'), 'commentaire' => js_add(js_add(js_add(js_add(js_add(js_add(js_add('Générée depuis le stock (couverture ', js_get($pr, 'jours')), ' j) : '), js_len(js_get($pr, 'lignes'))), ' produit(s), dont '), js_get($pr, 'epuises')), ' épuisé(s).'), (js_truthy(js_cf('str_', js_get($p, 'commentaire'))) ? js_add(' ', js_cf('str_', js_get($p, 'commentaire'))) : '')), 'lignes' => js_call(js_get($pr, 'lignes'), 'map', new JsFn(function($__this, $l = null) {
return js_obj(['produit_id' => js_get($l, 'produit_id'), 'qte_demandee' => js_get($l, 'quantite')]);
}))]));
return js_call($GLOBALS['Object'], 'assign', js_obj(['nb' => js_len(js_get($pr, 'lignes')), 'epuises' => js_get($pr, 'epuises')]), $r);
}), 'fiche' => new JsFn(function($__this, $s = null, $p = null) {
$pr = js_call($__this, 'proposition', $s, $p);
$prop = js_obj([]);
js_call(js_get($pr, 'lignes'), 'forEach', new JsFn(function($__this, $l = null) use ($prop) {
js_set($prop, js_get($l, 'produit_id'), js_get($l, 'quantite'));
}));
$bal = js_call($GLOBALS['Stock_'], 'balance', 'SITE', js_get($pr, 'site_id'));
$cats = js_obj([]);
$ordre = js_arr([]);
js_call(js_call(js_call($GLOBALS['Db_'], 'all', 'Categories'), 'sort', new JsFn(function($__this, $a = null, $b = null) {
return js_sub(js_cf('Number', js_get($a, 'ordre')), js_cf('Number', js_get($b, 'ordre')));
})), 'forEach', new JsFn(function($__this, $c = null) use ($cats, $ordre) {
js_set($cats, js_get($c, 'categorie_id'), js_obj(['libelle' => js_get($c, 'libelle'), 'produits' => js_arr([])]));
js_call($ordre, 'push', js_get($c, 'categorie_id'));
}));
js_call(js_call(js_call(js_call($GLOBALS['Db_'], 'all', 'Catalogue_Produits'), 'filter', new JsFn(function($__this, $x = null) {
return js_cf('toBool_', js_get($x, 'actif'));
})), 'sort', new JsFn(function($__this, $a = null, $b = null) {
return (js_lt(js_cf('String', js_get($a, 'code')), js_cf('String', js_get($b, 'code'))) ? (-1) : 1);
})), 'forEach', new JsFn(function($__this, $x = null) use ($cats, $bal, $prop) {
if (js_truthy(js_get($cats, js_get($x, 'categorie_id')))) {
js_call(js_get(js_get($cats, js_get($x, 'categorie_id')), 'produits'), 'push', js_obj(['produit_id' => js_get($x, 'produit_id'), 'designation' => js_get($x, 'designation'), 'designation_ar' => (js_truthy($__t0 = js_get($x, 'designation_ar')) ? $__t0 : ''), 'unite' => js_get($x, 'unite'), 'stock' => js_cf('r3_', (js_truthy($__t1 = js_get($bal, js_get($x, 'produit_id'))) ? $__t1 : 0)), 'commande' => (js_truthy($__t2 = js_get($prop, js_get($x, 'produit_id'))) ? $__t2 : '')]));
}
}));
return js_obj(['site_id' => js_get($pr, 'site_id'), 'site_nom' => js_get($pr, 'site_nom'), 'jours' => js_get($pr, 'jours'), 'date' => js_cf('today_'), 'familles' => js_call(js_call($ordre, 'map', new JsFn(function($__this, $id = null) use ($cats) {
return js_get($cats, $id);
})), 'filter', new JsFn(function($__this, $c = null) {
return js_len(js_get($c, 'produits'));
}))]);
}), 'create' => new JsFn(function($__this, $s = null, $p = null) {
$siteId = js_cf('str_', js_get($p, 'site_id'));
if (!js_truthy(js_call($GLOBALS['Db_'], 'find', 'Sites', new JsFn(function($__this, $x = null) use ($siteId) {
return js_seq(js_get($x, 'site_id'), $siteId);
})))) {
js_cf('fail_', 'Site invalide.');
}
js_call($GLOBALS['Auth_'], 'assertSite_', $s, $siteId);
if ((!js_truthy(js_call($GLOBALS['Array'], 'isArray', js_get($p, 'lignes'))) || !js_truthy(js_len(js_get($p, 'lignes'))))) {
js_cf('fail_', 'Ajoutez au moins un produit à la commande.');
}
$prods = js_obj([]);
js_call(js_call($GLOBALS['Db_'], 'all', 'Catalogue_Produits'), 'forEach', new JsFn(function($__this, $x = null) use ($prods) {
js_set($prods, js_get($x, 'produit_id'), $x);
}));
$bal = js_call($GLOBALS['Stock_'], 'balance', 'SITE', $siteId);
$seen = js_obj([]);
$lignes = js_call(js_get($p, 'lignes'), 'map', new JsFn(function($__this, $l = null, $i = null) use ($prods, $seen, $bal) {
$pr = js_get($prods, js_get($l, 'produit_id'));
if ((!js_truthy($pr) || !js_truthy(js_cf('toBool_', js_get($pr, 'actif'))))) {
js_cf('fail_', js_add(js_add('Ligne ', js_add($i, 1)), ' : produit inconnu ou inactif.'));
}
if (js_truthy(js_get($seen, js_get($pr, 'produit_id')))) {
js_cf('fail_', js_add(js_add('Le produit « ', js_get($pr, 'designation')), ' » est en double dans la commande.'));
}
js_set($seen, js_get($pr, 'produit_id'), true);
return js_obj(['produit_id' => js_get($pr, 'produit_id'), 'qte_demandee' => js_cf('pos_', js_get($l, 'qte_demandee'), js_add(js_add('Ligne ', js_add($i, 1)), ' : la quantité')), 'stock_site' => js_cf('round2_', (js_truthy($__t0 = js_get($bal, js_get($pr, 'produit_id'))) ? $__t0 : 0))]);
}));
js_cf('ensureColumns_', 'Commandes', js_arr(['date_livraison']));
$livr = js_cf('str_', js_get($p, 'date_livraison'));
if ((js_truthy($livr) && !js_truthy(js_cf('isDate_', $livr)))) {
js_cf('fail_', 'La date de livraison prévue est invalide.');
}
$id = js_cf('newId_', 'CMD');
$numero = js_add('CMD-', js_cf('pad_', js_cf('nextSeq_', js_call($GLOBALS['Db_'], 'all', 'Commandes'), 'numero', 'CMD-'), 6));
js_call($GLOBALS['Db_'], 'insert', 'Commandes', js_obj(['commande_id' => $id, 'numero' => $numero, 'site_id' => $siteId, 'date' => js_cf('today_'), 'statut' => 'EN_ATTENTE', 'demandeur_id' => js_get($s, 'user_id'), 'commentaire' => js_cf('str_', js_get($p, 'commentaire')), 'date_livraison' => $livr]));
js_call($GLOBALS['Db_'], 'insertMany', 'Commandes_Lignes', js_call($lignes, 'map', new JsFn(function($__this, $l = null) use ($id) {
return js_call($GLOBALS['Object'], 'assign', js_obj(['ligne_id' => js_cf('newId_', 'CL'), 'commande_id' => $id, 'qte_validee' => '', 'motif_ajustement' => '']), $l);
})));
js_cf('audit_', $s, 'CREATE', 'Commandes', $id, js_obj(['site' => $siteId, 'lignes' => js_len($lignes)]));
return js_obj(['commande_id' => $id, 'numero' => $numero]);
}), 'validate' => new JsFn(function($__this, $s = null, $p = null) {
js_cf('assertRole_', $s, js_arr(['OPERATIONS', 'ADMIN']), 'Seule la cellule opération valide les commandes des sites.');
$c = js_call($GLOBALS['Db_'], 'find', 'Commandes', new JsFn(function($__this, $x = null) use ($p) {
return js_seq(js_get($x, 'commande_id'), js_get($p, 'commande_id'));
}));
if (!js_truthy($c)) {
js_cf('fail_', 'Commande introuvable.');
}
if (!js_seq(js_get($c, 'statut'), 'EN_ATTENTE')) {
js_cf('fail_', 'Cette commande a déjà été traitée.');
}
$existing = js_obj([]);
js_call(js_call(js_call($GLOBALS['Db_'], 'all', 'Commandes_Lignes'), 'filter', new JsFn(function($__this, $l = null) use ($c) {
return js_seq(js_get($l, 'commande_id'), js_get($c, 'commande_id'));
})), 'forEach', new JsFn(function($__this, $l = null) use ($existing) {
js_set($existing, js_get($l, 'ligne_id'), $l);
}));
if ((!js_truthy(js_call($GLOBALS['Array'], 'isArray', js_get($p, 'lignes'))) || !js_truthy(js_len(js_get($p, 'lignes'))))) {
js_cf('fail_', 'Aucune ligne à valider.');
}
$anyValidated = false;
js_call(js_get($p, 'lignes'), 'forEach', new JsFn(function($__this, $l = null) use ($existing, &$anyValidated) {
$line = js_get($existing, js_get($l, 'ligne_id'));
if (!js_truthy($line)) {
js_cf('fail_', 'Ligne de commande introuvable.');
}
$q = js_cf('num_', ((js_seq(js_get($l, 'qte_validee'), '') || js_eq(js_get($l, 'qte_validee'), null)) ? 0 : js_get($l, 'qte_validee')), 'La quantité validée');
if (js_gt($q, js_mul(js_cf('Number', js_get($line, 'qte_demandee')), 3))) {
js_cf('fail_', 'La quantité validée dépasse largement la demande pour un produit — vérifiez la saisie.');
}
if (js_gt($q, 0)) {
($anyValidated = true);
}
js_call($GLOBALS['Db_'], 'update', 'Commandes_Lignes', 'ligne_id', js_get($line, 'ligne_id'), js_obj(['qte_validee' => $q, 'motif_ajustement' => js_cf('str_', js_get($l, 'motif_ajustement'))]));
}));
js_call($GLOBALS['Db_'], 'update', 'Commandes', 'commande_id', js_get($c, 'commande_id'), js_obj(['statut' => (js_truthy($anyValidated) ? 'VALIDEE' : 'REJETEE'), 'valide_par' => js_get($s, 'user_id'), 'date_validation' => js_cf('now_')]));
js_cf('audit_', $s, (js_truthy($anyValidated) ? 'VALIDATE' : 'REJECT'), 'Commandes', js_get($c, 'commande_id'));
return true;
}), 'cancelValidation' => new JsFn(function($__this, $s = null, $p = null) {
js_cf('assertRole_', $s, js_arr(['OPERATIONS', 'ADMIN']), 'Seule la cellule opération peut annuler la validation d\'une commande.');
$c = js_call($GLOBALS['Db_'], 'find', 'Commandes', new JsFn(function($__this, $x = null) use ($p) {
return js_seq(js_get($x, 'commande_id'), js_get($p, 'commande_id'));
}));
if (!js_truthy($c)) {
js_cf('fail_', 'Commande introuvable.');
}
if (!js_seq(js_get($c, 'statut'), 'VALIDEE')) {
js_cf('fail_', 'Seule une commande validée et pas encore expédiée peut être renvoyée en attente.');
}
js_call(js_call(js_call($GLOBALS['Db_'], 'all', 'Commandes_Lignes'), 'filter', new JsFn(function($__this, $l = null) use ($c) {
return js_seq(js_get($l, 'commande_id'), js_get($c, 'commande_id'));
})), 'forEach', new JsFn(function($__this, $l = null) {
js_call($GLOBALS['Db_'], 'update', 'Commandes_Lignes', 'ligne_id', js_get($l, 'ligne_id'), js_obj(['qte_validee' => '', 'motif_ajustement' => '']));
}));
js_call($GLOBALS['Db_'], 'update', 'Commandes', 'commande_id', js_get($c, 'commande_id'), js_obj(['statut' => 'EN_ATTENTE', 'valide_par' => '', 'date_validation' => '']));
js_cf('audit_', $s, 'REVERT', 'Commandes', js_get($c, 'commande_id'));
return true;
}), 'dejaExpedie_' => new JsFn(function($__this, $commandeId = null) {
$bls = js_call(js_call(js_call($GLOBALS['Db_'], 'all', 'Livraisons'), 'filter', new JsFn(function($__this, $b = null) use ($commandeId) {
return js_seq(js_get($b, 'commande_id'), $commandeId);
})), 'map', new JsFn(function($__this, $b = null) {
return js_get($b, 'bl_id');
}));
$out = js_obj([]);
js_call(js_call(js_call($GLOBALS['Db_'], 'all', 'Livraisons_Lignes'), 'filter', new JsFn(function($__this, $l = null) use ($bls) {
return js_ge(js_call($bls, 'indexOf', js_get($l, 'bl_id')), 0);
})), 'forEach', new JsFn(function($__this, $l = null) use ($out) {
js_set($out, js_get($l, 'produit_id'), js_cf('round2_', js_add((js_truthy($__t0 = js_get($out, js_get($l, 'produit_id'))) ? $__t0 : 0), js_cf('Number', js_get($l, 'quantite')))));
}));
return $out;
}), 'dispatch' => new JsFn(function($__this, $s = null, $p = null) {
js_cf('assertRole_', $s, js_arr(['OPERATIONS', 'ACHAT', 'ADMIN']), 'Seuls la cellule opération et l\'acheteur expédient vers les sites.');
$c = js_call($GLOBALS['Db_'], 'find', 'Commandes', new JsFn(function($__this, $x = null) use ($p) {
return js_seq(js_get($x, 'commande_id'), js_get($p, 'commande_id'));
}));
if (!js_truthy($c)) {
js_cf('fail_', 'Commande introuvable.');
}
if (js_lt(js_call(js_arr(['VALIDEE', 'EN_COURS']), 'indexOf', js_get($c, 'statut')), 0)) {
js_cf('fail_', 'Seule une commande validée peut être expédiée.');
}
$prods = js_obj([]);
js_call(js_call($GLOBALS['Db_'], 'all', 'Catalogue_Produits'), 'forEach', new JsFn(function($__this, $x = null) use ($prods) {
js_set($prods, js_get($x, 'produit_id'), $x);
}));
$dejaExp = js_call($__this, 'dejaExpedie_', js_get($c, 'commande_id'));
$aExpedier = js_call(js_call(js_call(js_call($GLOBALS['Db_'], 'all', 'Commandes_Lignes'), 'filter', new JsFn(function($__this, $l = null) use ($c) {
return (js_truthy($__t0 = js_seq(js_get($l, 'commande_id'), js_get($c, 'commande_id'))) ? js_gt(js_cf('Number', js_get($l, 'qte_validee')), 0) : $__t0);
})), 'map', new JsFn(function($__this, $l = null) use ($dejaExp) {
return js_obj(['produit_id' => js_get($l, 'produit_id'), 'quantite' => js_cf('round2_', js_sub(js_cf('Number', js_get($l, 'qte_validee')), (js_truthy($__t0 = js_get($dejaExp, js_get($l, 'produit_id'))) ? $__t0 : 0)))]);
})), 'filter', new JsFn(function($__this, $l = null) {
return js_gt(js_get($l, 'quantite'), 0.001);
}));
if (!js_truthy(js_len($aExpedier))) {
js_cf('fail_', 'Il n\'y a rien à expédier : cette commande est déjà entièrement couverte par une livraison, ou en attente d\'une demande d\'achat déjà en cours.');
}
$bal = js_call($GLOBALS['Stock_'], 'balance', 'CENTRAL', '');
$disponibles = js_call($aExpedier, 'filter', new JsFn(function($__this, $l = null) use ($bal) {
return js_ge((js_truthy($__t0 = js_get($bal, js_get($l, 'produit_id'))) ? $__t0 : 0), js_get($l, 'quantite'));
}));
$manquants = js_call($aExpedier, 'filter', new JsFn(function($__this, $l = null) use ($bal) {
return js_lt((js_truthy($__t0 = js_get($bal, js_get($l, 'produit_id'))) ? $__t0 : 0), js_get($l, 'quantite'));
}));
$bl = null;
if (js_truthy(js_len($disponibles))) {
$site = js_call($GLOBALS['Db_'], 'find', 'Sites', new JsFn(function($__this, $x = null) use ($c) {
return js_seq(js_get($x, 'site_id'), js_get($c, 'site_id'));
}));
$taux = ((!js_seq(js_get($site, 'taux_majoration'), '') && !js_eq(js_get($site, 'taux_majoration'), null)) ? js_cf('Number', js_get($site, 'taux_majoration')) : js_cf('Number', js_cf('param_', 'taux_majoration_defaut', 0)));
$totalAchat = 0;
$totalMajore = 0;
$lignesBL = js_call($disponibles, 'map', new JsFn(function($__this, $l = null) use ($prods, $taux, &$totalAchat, &$totalMajore) {
$puAchat = js_call($GLOBALS['Stock_'], 'avgCost', 'CENTRAL', '', js_get($l, 'produit_id'));
$pu = (!js_eq($puAchat, null) ? $puAchat : js_cf('Number', (js_truthy($__t0 = js_get(js_get($prods, js_get($l, 'produit_id')), 'prix_reference')) ? $__t0 : 0)));
$puMajore = js_cf('round2_', js_mul($pu, js_add(1, js_div($taux, 100))));
$montant = js_cf('round2_', js_mul(js_get($l, 'quantite'), $puMajore));
($totalAchat = js_cf('round2_', js_add($totalAchat, js_cf('round2_', js_mul(js_get($l, 'quantite'), $pu)))));
($totalMajore = js_cf('round2_', js_add($totalMajore, $montant)));
return js_obj(['produit_id' => js_get($l, 'produit_id'), 'quantite' => js_get($l, 'quantite'), 'pu_achat' => $pu, 'pu_majore' => $puMajore, 'montant' => $montant]);
}));
$id = js_cf('newId_', 'BL');
$numero = js_cf('numeroAnnuel_', 'BL', js_call($GLOBALS['Db_'], 'all', 'Livraisons'));
$d = js_cf('today_');
js_call($GLOBALS['Db_'], 'insert', 'Livraisons', js_obj(['bl_id' => $id, 'numero' => $numero, 'date' => $d, 'site_id' => js_get($c, 'site_id'), 'commande_id' => js_get($c, 'commande_id'), 'taux_majoration' => $taux, 'total_achat' => $totalAchat, 'total_majore' => $totalMajore, 'statut' => 'EN_TRANSIT']));
js_call($GLOBALS['Db_'], 'insertMany', 'Livraisons_Lignes', js_call($lignesBL, 'map', new JsFn(function($__this, $l = null) use (&$id) {
return js_call($GLOBALS['Object'], 'assign', js_obj(['ligne_id' => js_cf('newId_', 'BLL'), 'bl_id' => $id]), $l);
})));
js_call($GLOBALS['Db_'], 'insertMany', 'Mouvements_Stock', js_call($lignesBL, 'map', new JsFn(function($__this, $l = null) use ($d, &$id) {
return js_obj(['mvt_id' => js_cf('newId_', 'MVT'), 'date' => $d, 'lieu_type' => 'CENTRAL', 'site_id' => '', 'produit_id' => js_get($l, 'produit_id'), 'type_mvt' => 'SORTIE_DISPATCH', 'quantite' => js_neg(js_get($l, 'quantite')), 'prix_unitaire' => js_get($l, 'pu_achat'), 'montant' => js_cf('round2_', js_mul(js_neg(js_get($l, 'quantite')), js_get($l, 'pu_achat'))), 'doc_type' => 'LIVRAISON', 'doc_id' => $id]);
})));
($bl = js_obj(['bl_id' => $id, 'numero' => $numero]));
js_cf('audit_', $s, 'DISPATCH', 'Livraisons', $id, js_obj(['commande' => js_get($c, 'commande_id'), 'total' => $totalMajore]));
}
$demande = null;
if (js_truthy(js_len($manquants))) {
$dejaDemande = js_call($GLOBALS['Db_'], 'find', 'Demandes_Achat', new JsFn(function($__this, $x = null) use ($c) {
return (js_truthy($__t0 = js_seq(js_get($x, 'commande_id'), js_get($c, 'commande_id'))) ? js_ge(js_call(js_arr(['EN_ATTENTE_APPROBATION', 'APPROUVEE']), 'indexOf', js_get($x, 'statut')), 0) : $__t0);
}));
if (!js_truthy($dejaDemande)) {
$id = js_cf('newId_', 'DA');
$numero = js_cf('numeroAnnuel_', 'BD', js_call($GLOBALS['Db_'], 'all', 'Demandes_Achat'));
js_call($GLOBALS['Db_'], 'insert', 'Demandes_Achat', js_obj(['demande_id' => $id, 'numero' => $numero, 'commande_id' => js_get($c, 'commande_id'), 'site_id' => js_get($c, 'site_id'), 'date' => js_cf('today_'), 'statut' => 'APPROUVEE', 'approuve_par' => js_get($s, 'user_id'), 'date_approbation' => js_cf('now_')]));
js_call($GLOBALS['Db_'], 'insertMany', 'Demandes_Achat_Lignes', js_call($manquants, 'map', new JsFn(function($__this, $l = null) use (&$id) {
return js_obj(['ligne_id' => js_cf('newId_', 'DAL'), 'demande_id' => $id, 'produit_id' => js_get($l, 'produit_id'), 'quantite' => js_get($l, 'quantite')]);
})));
($demande = js_obj(['demande_id' => $id, 'numero' => $numero]));
js_cf('audit_', $s, 'CREATE', 'Demandes_Achat', $id, js_obj(['commande' => js_get($c, 'commande_id'), 'produits' => js_len($manquants)]));
} else {
($demande = js_obj(['demande_id' => js_get($dejaDemande, 'demande_id'), 'numero' => js_get($dejaDemande, 'numero'), 'existante' => true]));
}
}
js_call($GLOBALS['Db_'], 'update', 'Commandes', 'commande_id', js_get($c, 'commande_id'), js_obj(['statut' => (js_truthy(js_len($manquants)) ? 'EN_COURS' : 'DISPATCHEE')]));
return js_obj(['bl' => $bl, 'demande' => $demande, 'manquants' => js_call($manquants, 'map', new JsFn(function($__this, $l = null) use ($prods) {
return (js_truthy(js_get($prods, js_get($l, 'produit_id'))) ? js_get(js_get($prods, js_get($l, 'produit_id')), 'designation') : js_get($l, 'produit_id'));
}))]);
})]);
$GLOBALS['DemandesAchat_'] = js_obj(['bootstrap' => new JsFn(function($__this, $s = null) {
if (!js_truthy(js_call($GLOBALS['Auth_'], 'can_', $s, 'DEMANDES_ACHAT', 'view'))) {
js_cf('fail_', 'Accès refusé.');
}
$showPrix = js_call($GLOBALS['Auth_'], 'can_', $s, 'VOIR_PRIX_ACHAT', 'view');
$prods = js_obj([]);
js_call(js_call($GLOBALS['Db_'], 'all', 'Catalogue_Produits'), 'forEach', new JsFn(function($__this, $x = null) use ($prods) {
js_set($prods, js_get($x, 'produit_id'), $x);
}));
$sites = js_obj([]);
js_call(js_call($GLOBALS['Db_'], 'all', 'Sites'), 'forEach', new JsFn(function($__this, $x = null) use ($sites) {
js_set($sites, js_get($x, 'site_id'), js_get($x, 'nom'));
}));
$commandes = js_obj([]);
js_call(js_call($GLOBALS['Db_'], 'all', 'Commandes'), 'forEach', new JsFn(function($__this, $x = null) use ($commandes) {
js_set($commandes, js_get($x, 'commande_id'), js_get($x, 'numero'));
}));
$users = js_call($GLOBALS['Db_'], 'all', 'Users');
$lignes = js_call($GLOBALS['Db_'], 'all', 'Demandes_Achat_Lignes');
$couverture = (!js_seq(js_typeof_g('BonsCommande_'), 'undefined') ? js_call($GLOBALS['BonsCommande_'], 'couverture_') : js_obj([]));
$estimateLigne_ = new JsFn(function($__this, $l = null) use ($showPrix, $prods) {
if (!js_truthy($showPrix)) {
return js_call($GLOBALS['Object'], 'assign', js_obj([]), $l, js_obj(['designation' => js_get((js_truthy($__t0 = js_get($prods, js_get($l, 'produit_id'))) ? $__t0 : js_obj([])), 'designation'), 'unite' => js_get((js_truthy($__t1 = js_get($prods, js_get($l, 'produit_id'))) ? $__t1 : js_obj([])), 'unite'), 'valeur_estimee' => '']));
}
$pr = (js_truthy($__t2 = js_get($prods, js_get($l, 'produit_id'))) ? $__t2 : js_obj([]));
$pu = js_call($GLOBALS['Stock_'], 'avgCost', 'CENTRAL', '', js_get($l, 'produit_id'));
$cost = (!js_eq($pu, null) ? $pu : js_cf('Number', (js_truthy($__t3 = js_get($pr, 'prix_reference')) ? $__t3 : 0)));
return js_call($GLOBALS['Object'], 'assign', js_obj([]), $l, js_obj(['designation' => js_get($pr, 'designation'), 'unite' => js_get($pr, 'unite'), 'valeur_estimee' => js_cf('round2_', js_mul(js_cf('Number', js_get($l, 'quantite')), $cost))]));
});
$list = js_call(js_call(js_call($GLOBALS['Db_'], 'all', 'Demandes_Achat'), 'sort', new JsFn(function($__this, $a = null, $b = null) {
return (js_lt(js_cf('String', js_get($b, 'date')), js_cf('String', js_get($a, 'date'))) ? (-1) : 1);
})), 'map', new JsFn(function($__this, $d = null) use ($lignes, $estimateLigne_, $sites, $commandes, $users, $couverture, $showPrix) {
$lignesD = js_call(js_call($lignes, 'filter', new JsFn(function($__this, $l = null) use ($d) {
return js_seq(js_get($l, 'demande_id'), js_get($d, 'demande_id'));
})), 'map', $estimateLigne_);
return js_call($GLOBALS['Object'], 'assign', js_obj([]), $d, js_obj(['site_nom' => (js_truthy($__t0 = js_get($sites, js_get($d, 'site_id'))) ? $__t0 : js_get($d, 'site_id')), 'commande_numero' => (js_truthy($__t1 = js_get($commandes, js_get($d, 'commande_id'))) ? $__t1 : js_get($d, 'commande_id')), 'approuve_par_nom' => js_cf('userName_', $users, js_get($d, 'approuve_par')), 'lignes' => $lignesD, 'bons_commande' => (js_truthy($__t2 = js_get((js_truthy($__t3 = js_get($couverture, js_get($d, 'demande_id'))) ? $__t3 : js_obj([])), 'numeros')) ? $__t2 : js_arr([])), 'valeur_totale_estimee' => (js_truthy($showPrix) ? js_cf('round2_', js_call($lignesD, 'reduce', new JsFn(function($__this, $t = null, $l = null) {
return js_add($t, js_get($l, 'valeur_estimee'));
}), 0)) : '')]));
}));
return js_obj(['isAdmin' => (js_truthy($__t0 = js_seq(js_get($s, 'role'), 'ADMIN')) ? $__t0 : js_seq(js_get($s, 'role'), 'OPERATIONS')), 'showPrix' => $showPrix, 'demandes' => $list]);
}), 'approve' => new JsFn(function($__this, $s = null, $p = null) {
js_cf('assertRole_', $s, js_arr(['OPERATIONS', 'ADMIN']), 'Réservé à la cellule opération et au Gérant.');
$d = js_call($GLOBALS['Db_'], 'find', 'Demandes_Achat', new JsFn(function($__this, $x = null) use ($p) {
return js_seq(js_get($x, 'demande_id'), js_get($p, 'demande_id'));
}));
if (!js_truthy($d)) {
js_cf('fail_', 'Demande introuvable.');
}
if (!js_seq(js_get($d, 'statut'), 'EN_ATTENTE_APPROBATION')) {
js_cf('fail_', 'Cette demande a déjà été traitée.');
}
js_call($GLOBALS['Db_'], 'update', 'Demandes_Achat', 'demande_id', js_get($d, 'demande_id'), js_obj(['statut' => 'APPROUVEE', 'approuve_par' => js_get($s, 'user_id'), 'date_approbation' => js_cf('now_')]));
js_cf('audit_', $s, 'APPROVE', 'Demandes_Achat', js_get($d, 'demande_id'));
return true;
}), 'reject' => new JsFn(function($__this, $s = null, $p = null) {
js_cf('assertRole_', $s, js_arr(['OPERATIONS', 'ADMIN']), 'Réservé à la cellule opération et au Gérant.');
$d = js_call($GLOBALS['Db_'], 'find', 'Demandes_Achat', new JsFn(function($__this, $x = null) use ($p) {
return js_seq(js_get($x, 'demande_id'), js_get($p, 'demande_id'));
}));
if (!js_truthy($d)) {
js_cf('fail_', 'Demande introuvable.');
}
if (!js_seq(js_get($d, 'statut'), 'EN_ATTENTE_APPROBATION')) {
js_cf('fail_', 'Cette demande a déjà été traitée.');
}
$motif = js_cf('str_', js_get($p, 'motif'));
if (!js_truthy($motif)) {
js_cf('fail_', 'Indiquez le motif du rejet.');
}
js_call($GLOBALS['Db_'], 'update', 'Demandes_Achat', 'demande_id', js_get($d, 'demande_id'), js_obj(['statut' => 'REJETEE', 'approuve_par' => js_get($s, 'user_id'), 'date_approbation' => js_cf('now_'), 'motif_rejet' => $motif]));
js_cf('audit_', $s, 'REJECT', 'Demandes_Achat', js_get($d, 'demande_id'), js_obj(['motif' => $motif]));
return true;
})]);
$GLOBALS['Receptions_'] = js_obj(['bootstrap' => new JsFn(function($__this, $s = null) {
$opsView = js_call($GLOBALS['Auth_'], 'can_', $s, 'OPS_RECEPTIONS', 'view');
$siteView = js_call($GLOBALS['Auth_'], 'can_', $s, 'PORTAIL_RECEPTIONS', 'view');
if ((!js_truthy($opsView) && !js_truthy($siteView))) {
js_cf('fail_', 'Accès refusé.');
}
$sites = js_call(js_call($GLOBALS['Auth_'], 'visibleSites_', $s), 'filter', new JsFn(function($__this, $x = null) {
return js_cf('toBool_', js_get($x, 'actif'));
}));
$siteIds = js_call($sites, 'map', new JsFn(function($__this, $x = null) {
return js_get($x, 'site_id');
}));
$prods = js_obj([]);
js_call(js_call($GLOBALS['Db_'], 'all', 'Catalogue_Produits'), 'forEach', new JsFn(function($__this, $x = null) use ($prods) {
js_set($prods, js_get($x, 'produit_id'), $x);
}));
$siteName = new JsFn(function($__this, $id = null) use ($sites) {
return (js_truthy($__t0 = js_get((js_truthy($__t1 = js_call($sites, 'find', new JsFn(function($__this, $x = null) use ($id) {
return js_seq(js_get($x, 'site_id'), $id);
}))) ? $__t1 : js_obj([])), 'nom')) ? $__t0 : $id);
});
$blLignes = js_call($GLOBALS['Db_'], 'all', 'Livraisons_Lignes');
$pending = js_call(js_call(js_call($GLOBALS['Db_'], 'all', 'Livraisons'), 'filter', new JsFn(function($__this, $b = null) use ($siteIds) {
return (js_truthy($__t0 = js_ge(js_call($siteIds, 'indexOf', js_get($b, 'site_id')), 0)) ? js_seq(js_get($b, 'statut'), 'EN_TRANSIT') : $__t0);
})), 'map', new JsFn(function($__this, $b = null) use ($s, $blLignes, $prods, $siteName) {
return js_call($GLOBALS['Object'], 'assign', js_cf('blPublic_', $s, $b, $blLignes, $prods), js_obj(['site_nom' => js_callf($siteName, js_get($b, 'site_id'))]));
}));
$users = js_call($GLOBALS['Db_'], 'all', 'Users');
$recLignes = js_call($GLOBALS['Db_'], 'all', 'Receptions_Lignes');
$bls = js_call($GLOBALS['Db_'], 'all', 'Livraisons');
$anos = js_call($GLOBALS['Db_'], 'all', 'Bons_Anomalies');
$anoLignes = js_call($GLOBALS['Db_'], 'all', 'Bons_Anomalies_Lignes');
$receptions = js_call(js_call(js_call(js_call(js_call($GLOBALS['Db_'], 'all', 'Receptions'), 'filter', new JsFn(function($__this, $r = null) use ($siteIds) {
return js_ge(js_call($siteIds, 'indexOf', js_get($r, 'site_id')), 0);
})), 'sort', new JsFn(function($__this, $a = null, $b = null) {
return (js_lt(js_cf('String', js_get($b, 'date')), js_cf('String', js_get($a, 'date'))) ? (-1) : 1);
})), 'slice', 0, 100), 'map', new JsFn(function($__this, $r = null) use ($bls, $anos, $siteName, $users, $recLignes, $prods, $anoLignes) {
$bl = (js_truthy($__t0 = js_call($bls, 'find', new JsFn(function($__this, $x = null) use ($r) {
return js_seq(js_get($x, 'bl_id'), js_get($r, 'bl_id'));
}))) ? $__t0 : js_obj([]));
$ano = js_call($anos, 'find', new JsFn(function($__this, $x = null) use ($r) {
return js_seq(js_get($x, 'reception_id'), js_get($r, 'reception_id'));
}));
return js_call($GLOBALS['Object'], 'assign', js_obj([]), $r, js_obj(['site_nom' => js_callf($siteName, js_get($r, 'site_id')), 'receptionnaire_nom' => js_cf('userName_', $users, js_get($r, 'receptionnaire_id')), 'bl_numero' => (js_truthy($__t1 = js_get($bl, 'numero')) ? $__t1 : ''), 'lignes' => js_call(js_call($recLignes, 'filter', new JsFn(function($__this, $l = null) use ($r) {
return js_seq(js_get($l, 'reception_id'), js_get($r, 'reception_id'));
})), 'map', new JsFn(function($__this, $l = null) use ($prods) {
return js_call($GLOBALS['Object'], 'assign', js_obj([]), $l, js_obj(['designation' => js_get((js_truthy($__t0 = js_get($prods, js_get($l, 'produit_id'))) ? $__t0 : js_obj([])), 'designation'), 'unite' => js_get((js_truthy($__t1 = js_get($prods, js_get($l, 'produit_id'))) ? $__t1 : js_obj([])), 'unite')]));
})), 'bon_anomalie' => (js_truthy($ano) ? js_call($GLOBALS['Object'], 'assign', js_obj([]), $ano, js_obj(['lignes' => js_call(js_call($anoLignes, 'filter', new JsFn(function($__this, $l = null) use ($ano) {
return js_seq(js_get($l, 'bon_id'), js_get($ano, 'bon_id'));
})), 'map', new JsFn(function($__this, $l = null) use ($prods) {
return js_call($GLOBALS['Object'], 'assign', js_obj([]), $l, js_obj(['designation' => js_get((js_truthy($__t0 = js_get($prods, js_get($l, 'produit_id'))) ? $__t0 : js_obj([])), 'designation'), 'unite' => js_get((js_truthy($__t1 = js_get($prods, js_get($l, 'produit_id'))) ? $__t1 : js_obj([])), 'unite')]));
}))])) : null)]));
}));
return js_obj(['opsView' => $opsView, 'pending' => $pending, 'receptions' => $receptions, 'attendus' => js_cf('attendus_', $siteIds, $siteName, $prods)]);
}), 'save' => new JsFn(function($__this, $s = null, $p = null) {
$bl = js_call($GLOBALS['Db_'], 'find', 'Livraisons', new JsFn(function($__this, $x = null) use ($p) {
return js_seq(js_get($x, 'bl_id'), js_get($p, 'bl_id'));
}));
if (!js_truthy($bl)) {
js_cf('fail_', 'Bon de livraison introuvable.');
}
if (!js_seq(js_get($bl, 'statut'), 'EN_TRANSIT')) {
js_cf('fail_', 'Cette livraison a déjà été réceptionnée.');
}
js_call($GLOBALS['Auth_'], 'assertSite_', $s, js_get($bl, 'site_id'));
$blLignes = js_call(js_call($GLOBALS['Db_'], 'all', 'Livraisons_Lignes'), 'filter', new JsFn(function($__this, $l = null) use ($bl) {
return js_seq(js_get($l, 'bl_id'), js_get($bl, 'bl_id'));
}));
if ((!js_truthy(js_call($GLOBALS['Array'], 'isArray', js_get($p, 'lignes'))) || !js_seq(js_len(js_get($p, 'lignes')), js_len($blLignes)))) {
js_cf('fail_', 'Renseignez la réception pour chaque produit du bon.');
}
$byProduit = js_obj([]);
js_call($blLignes, 'forEach', new JsFn(function($__this, $l = null) use ($byProduit) {
js_set($byProduit, js_get($l, 'produit_id'), $l);
}));
$lignes = js_arr([]);
$ecarts = js_arr([]);
js_call(js_get($p, 'lignes'), 'forEach', new JsFn(function($__this, $l = null, $i = null) use ($byProduit, $lignes, $ecarts) {
$bll = js_get($byProduit, js_get($l, 'produit_id'));
if (!js_truthy($bll)) {
js_cf('fail_', js_add(js_add('Ligne ', js_add($i, 1)), ' : produit hors de ce bon de livraison.'));
}
$recu = js_cf('num_', js_get($l, 'qte_recue'), js_add(js_add('Ligne ', js_add($i, 1)), ' : la quantité reçue'));
$conforme = js_cf('num_', js_get($l, 'qte_conforme'), js_add(js_add('Ligne ', js_add($i, 1)), ' : la quantité conforme'));
if ((js_seq($recu, '') || js_seq($conforme, ''))) {
js_cf('fail_', js_add(js_add('Ligne ', js_add($i, 1)), ' : quantités obligatoires.'));
}
if (js_gt($conforme, $recu)) {
js_cf('fail_', js_add(js_add('Ligne ', js_add($i, 1)), ' : la quantité conforme ne peut pas dépasser la quantité reçue.'));
}
$ecart = js_cf('round2_', js_sub(js_cf('Number', js_get($bll, 'quantite')), $conforme));
if ((js_gt($ecart, 0) && !js_truthy(js_cf('str_', js_get($l, 'anomalie'))))) {
js_cf('fail_', js_add(js_add('Ligne ', js_add($i, 1)), ' : précisez le motif de l\'écart (retour, avarie, manquant…).'));
}
js_call($lignes, 'push', js_obj(['produit_id' => js_get($bll, 'produit_id'), 'qte_livree' => js_get($bll, 'quantite'), 'qte_recue' => $recu, 'qte_conforme' => $conforme, 'anomalie' => js_cf('str_', js_get($l, 'anomalie'))]));
if (js_gt($ecart, 0)) {
js_call($ecarts, 'push', js_obj(['produit_id' => js_get($bll, 'produit_id'), 'quantite' => $ecart, 'pu' => js_get($bll, 'pu_majore'), 'montant' => js_cf('round2_', js_mul($ecart, js_get($bll, 'pu_majore'))), 'anomalie' => js_cf('str_', js_get($l, 'anomalie'))]));
}
}));
$id = js_cf('newId_', 'REC');
$d = js_cf('today_');
js_call($GLOBALS['Db_'], 'insert', 'Receptions', js_obj(['reception_id' => $id, 'bl_id' => js_get($bl, 'bl_id'), 'site_id' => js_get($bl, 'site_id'), 'date' => $d, 'receptionnaire_id' => js_get($s, 'user_id'), 'statut' => (js_truthy(js_len($ecarts)) ? 'AVEC_ECART' : 'CONFORME'), 'commentaire' => js_cf('str_', js_get($p, 'commentaire'))]));
js_call($GLOBALS['Db_'], 'insertMany', 'Receptions_Lignes', js_call($lignes, 'map', new JsFn(function($__this, $l = null) use ($id) {
return js_call($GLOBALS['Object'], 'assign', js_obj(['ligne_id' => js_cf('newId_', 'RL'), 'reception_id' => $id]), $l);
})));
js_call($GLOBALS['Db_'], 'insertMany', 'Mouvements_Stock', js_call(js_call($lignes, 'filter', new JsFn(function($__this, $l = null) {
return js_gt(js_get($l, 'qte_conforme'), 0);
})), 'map', new JsFn(function($__this, $l = null) use ($byProduit, $d, $bl, $id) {
$bll = js_get($byProduit, js_get($l, 'produit_id'));
return js_obj(['mvt_id' => js_cf('newId_', 'MVT'), 'date' => $d, 'lieu_type' => 'SITE', 'site_id' => js_get($bl, 'site_id'), 'produit_id' => js_get($l, 'produit_id'), 'type_mvt' => 'RECEPTION', 'quantite' => js_get($l, 'qte_conforme'), 'prix_unitaire' => js_get($bll, 'pu_majore'), 'montant' => js_cf('round2_', js_mul(js_get($l, 'qte_conforme'), js_get($bll, 'pu_majore'))), 'doc_type' => 'RECEPTION', 'doc_id' => $id]);
})));
if (js_truthy(js_len($ecarts))) {
$bonId = js_cf('newId_', 'ANO');
$numero = js_add('ANO-', js_cf('pad_', js_cf('nextSeq_', js_call($GLOBALS['Db_'], 'all', 'Bons_Anomalies'), 'numero', 'ANO-'), 6));
js_call($GLOBALS['Db_'], 'insert', 'Bons_Anomalies', js_obj(['bon_id' => $bonId, 'type' => 'RECEPTION', 'numero' => $numero, 'date' => $d, 'site_id' => js_get($bl, 'site_id'), 'reception_id' => $id, 'motif' => js_call(js_call($ecarts, 'map', new JsFn(function($__this, $e = null) {
return js_get($e, 'anomalie');
})), 'join', ' ; '), 'statut' => 'OUVERT', 'total' => js_cf('round2_', js_call($ecarts, 'reduce', new JsFn(function($__this, $t = null, $e = null) {
return js_add($t, js_get($e, 'montant'));
}), 0))]));
js_call($GLOBALS['Db_'], 'insertMany', 'Bons_Anomalies_Lignes', js_call($ecarts, 'map', new JsFn(function($__this, $e = null) use ($bonId) {
return js_obj(['ligne_id' => js_cf('newId_', 'ANL'), 'bon_id' => $bonId, 'produit_id' => js_get($e, 'produit_id'), 'quantite' => js_get($e, 'quantite'), 'pu' => js_get($e, 'pu'), 'montant' => js_get($e, 'montant')]);
})));
}
js_call($GLOBALS['Db_'], 'update', 'Livraisons', 'bl_id', js_get($bl, 'bl_id'), js_obj(['statut' => 'RECEPTIONNEE']));
$cmd = js_call($GLOBALS['Db_'], 'find', 'Commandes', new JsFn(function($__this, $x = null) use ($bl) {
return js_seq(js_get($x, 'commande_id'), js_get($bl, 'commande_id'));
}));
$autreEnRoute = js_call(js_call($GLOBALS['Db_'], 'all', 'Livraisons'), 'some', new JsFn(function($__this, $x = null) use ($bl) {
return (js_truthy($__t0 = (js_truthy($__t1 = js_seq(js_get($x, 'commande_id'), js_get($bl, 'commande_id'))) ? !js_seq(js_get($x, 'bl_id'), js_get($bl, 'bl_id')) : $__t1)) ? js_seq(js_get($x, 'statut'), 'EN_TRANSIT') : $__t0);
}));
if (((js_truthy($cmd) && !js_seq(js_get($cmd, 'statut'), 'EN_COURS')) && !js_truthy($autreEnRoute))) {
js_call($GLOBALS['Db_'], 'update', 'Commandes', 'commande_id', js_get($bl, 'commande_id'), js_obj(['statut' => 'CLOTUREE']));
}
js_cf('audit_', $s, 'CREATE', 'Receptions', $id, js_obj(['bl' => js_get($bl, 'bl_id'), 'ecarts' => js_len($ecarts)]));
return js_obj(['reception_id' => $id, 'ecarts' => js_len($ecarts)]);
})]);
}];
