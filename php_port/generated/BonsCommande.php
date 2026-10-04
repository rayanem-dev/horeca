<?php
// Fichier généré à partir de BonsCommande.gs par outils/php_transpile.cjs — ne pas modifier à la main.
return ['decl' => function () {

}, 'run' => function () {
$GLOBALS['BC_ACHETEUR_'] = js_arr(['ACHAT', 'ADMIN']);
$GLOBALS['BC_OPERATION_'] = js_arr(['OPERATIONS', 'ADMIN']);
$GLOBALS['BC_EN_COURS_'] = js_arr(['BROUILLON', 'A_VALIDER', 'ATTENTE_GERANT', 'VALIDE', 'COMMANDE', 'PARTIEL']);
$GLOBALS['BC_COLONNES_V5_'] = js_arr(['soumis_par', 'date_soumission', 'valide_ops_par', 'date_valide_ops', 'montant_valide', 'gerant_requis', 'approuve_gerant_par', 'date_approbation_gerant', 'motif_rejet', 'rejete_par']);
$GLOBALS['BC_RAZ_VALIDATION_'] = js_obj(['valide_ops_par' => '', 'date_valide_ops' => '', 'montant_valide' => '', 'gerant_requis' => '', 'approuve_gerant_par' => '', 'date_approbation_gerant' => '']);
$GLOBALS['BonsCommande_'] = js_obj(['get_' => new JsFn(function($__this, $id = null) {
js_cf('ensureColumns_', 'Bons_Commande', $GLOBALS['BC_COLONNES_V5_']);
$b = js_call($GLOBALS['Db_'], 'find', 'Bons_Commande', new JsFn(function($__this, $x = null) use ($id) {
return js_seq(js_get($x, 'bc_id'), $id);
}));
if (!js_truthy($b)) {
js_cf('fail_', 'Bon de commande introuvable.');
}
return $b;
}), 'safeAll_' => new JsFn(function($__this, $name = null) {
try {
return js_call($GLOBALS['Db_'], 'all', $name);
} catch (\Throwable $__ex) {
$e = js_err($__ex);
return js_arr([]);
}
}), 'seuil_' => new JsFn(function($__this) {
$v = js_cf('Number', js_cf('param_', 'seuil_approbation_gerant', 1000000));
return ((js_truthy(js_cf('isNaN', $v)) || js_lt($v, 0)) ? 1000000 : $v);
}), 'total_' => new JsFn(function($__this, $bcId = null) {
return js_cf('round2_', js_call(js_call(js_call($GLOBALS['Db_'], 'all', 'Bons_Commande_Lignes'), 'filter', new JsFn(function($__this, $l = null) use ($bcId) {
return js_seq(js_get($l, 'bc_id'), $bcId);
})), 'reduce', new JsFn(function($__this, $t = null, $l = null) {
return js_add($t, js_mul(js_cf('Number', js_get($l, 'quantite')), js_cf('Number', (js_truthy($__t0 = js_get($l, 'prix_unitaire')) ? $__t0 : 0))));
}), 0));
}), 'pending_' => new JsFn(function($__this) {
$covered = js_obj([]);
js_call(js_call($GLOBALS['Db_'], 'all', 'Bons_Commande_Sources'), 'forEach', new JsFn(function($__this, $x = null) use ($covered) {
js_set($covered, js_get($x, 'ligne_demande_id'), true);
}));
$approuvees = js_obj([]);
js_call(js_call($GLOBALS['Db_'], 'all', 'Demandes_Achat'), 'forEach', new JsFn(function($__this, $d = null) use ($approuvees) {
if (js_seq(js_get($d, 'statut'), 'APPROUVEE')) {
js_set($approuvees, js_get($d, 'demande_id'), $d);
}
}));
return js_call(js_call(js_call($GLOBALS['Db_'], 'all', 'Demandes_Achat_Lignes'), 'filter', new JsFn(function($__this, $l = null) use ($approuvees, $covered) {
return (js_truthy($__t0 = js_get($approuvees, js_get($l, 'demande_id'))) ? !js_truthy(js_get($covered, js_get($l, 'ligne_id'))) : $__t0);
})), 'map', new JsFn(function($__this, $l = null) use ($approuvees) {
$d = js_get($approuvees, js_get($l, 'demande_id'));
return js_obj(['ligne_id' => js_get($l, 'ligne_id'), 'demande_id' => js_get($d, 'demande_id'), 'demande_numero' => js_get($d, 'numero'), 'site_id' => js_get($d, 'site_id'), 'produit_id' => js_get($l, 'produit_id'), 'quantite' => js_cf('Number', js_get($l, 'quantite'))]);
}));
}), 'reappro_' => new JsFn(function($__this) {
$prods = js_call(js_call($GLOBALS['Db_'], 'all', 'Catalogue_Produits'), 'filter', new JsFn(function($__this, $p = null) {
return (js_truthy($__t0 = js_cf('toBool_', js_get($p, 'actif'))) ? js_gt(js_cf('Number', js_get($p, 'seuil_alerte')), 0) : $__t0);
}));
$central = (js_truthy($__t0 = js_get(js_call($GLOBALS['Stock_'], 'positions'), 'CENTRAL|')) ? $__t0 : js_obj([]));
$ouverts = js_obj([]);
$enCours = js_obj([]);
js_call(js_call($__this, 'safeAll_', 'Bons_Commande'), 'forEach', new JsFn(function($__this, $b = null) use ($ouverts) {
if (js_ge(js_call($GLOBALS['BC_EN_COURS_'], 'indexOf', js_get($b, 'statut')), 0)) {
js_set($ouverts, js_get($b, 'bc_id'), true);
}
}));
js_call(js_call($__this, 'safeAll_', 'Bons_Commande_Lignes'), 'forEach', new JsFn(function($__this, $l = null) use ($ouverts, $enCours) {
if (js_truthy(js_get($ouverts, js_get($l, 'bc_id')))) {
js_set($enCours, js_get($l, 'produit_id'), js_add((js_truthy($__t0 = js_get($enCours, js_get($l, 'produit_id'))) ? $__t0 : 0), js_call($GLOBALS['Math'], 'max', 0, js_sub(js_cf('Number', js_get($l, 'quantite')), js_cf('Number', (js_truthy($__t1 = js_get($l, 'qte_recue')) ? $__t1 : 0))))));
}
}));
$parSeuil = js_call(js_call($prods, 'map', new JsFn(function($__this, $p = null) use ($central, $enCours) {
$stock = js_get((js_truthy($__t0 = js_get($central, js_get($p, 'produit_id'))) ? $__t0 : js_obj(['q' => 0])), 'q');
$seuil = js_cf('Number', js_get($p, 'seuil_alerte'));
$deja = (js_truthy($__t1 = js_get($enCours, js_get($p, 'produit_id'))) ? $__t1 : 0);
if (js_ge(js_add($stock, $deja), $seuil)) {
return null;
}
return js_obj(['ligne_id' => '', 'demande_id' => '', 'demande_numero' => 'Seuil d\'alerte', 'site_id' => '', 'produit_id' => js_get($p, 'produit_id'), 'quantite' => js_cf('round2_', js_call($GLOBALS['Math'], 'max', js_sub(js_sub($seuil, $stock), $deja), (js_truthy($__t2 = js_cf('Number', js_get($p, 'qte_reappro'))) ? $__t2 : 0)))]);
})), 'filter', $GLOBALS['Boolean']);
$prevus = js_arr([]);
try {
($prevus = js_call($GLOBALS['Previsions_'], 'aAcheter_'));
} catch (\Throwable $__ex) {
$e = js_err($__ex);
($prevus = js_arr([]));
}
js_call($prevus, 'forEach', new JsFn(function($__this, $x = null) use ($parSeuil) {
$ex = js_call($parSeuil, 'find', new JsFn(function($__this, $l = null) use ($x) {
return js_seq(js_get($l, 'produit_id'), js_get($x, 'produit_id'));
}));
if (js_truthy($ex)) {
if (js_gt(js_get($x, 'quantite'), js_get($ex, 'quantite'))) {
js_set($ex, 'quantite', js_cf('round2_', js_get($x, 'quantite')));
js_set($ex, 'demande_numero', 'Seuil d\'alerte et menus');
}
} else {
js_call($parSeuil, 'push', js_obj(['ligne_id' => '', 'demande_id' => '', 'demande_numero' => 'Menus à venir', 'site_id' => '', 'produit_id' => js_get($x, 'produit_id'), 'quantite' => js_cf('round2_', js_get($x, 'quantite'))]));
}
}));
return $parSeuil;
}), 'fournisseurPour_' => new JsFn(function($__this, $regles = null, $actifs = null, $pr = null) {
$ok = new JsFn(function($__this, $r = null) use ($actifs) {
return (js_truthy($__t0 = js_cf('toBool_', js_get($r, 'actif'))) ? js_get($actifs, js_get($r, 'fournisseur_id')) : $__t0);
});
$rp = js_call($regles, 'find', new JsFn(function($__this, $r = null) use ($pr, $ok) {
return (js_truthy($__t0 = (js_truthy($__t1 = js_seq(js_get($r, 'portee'), 'PRODUIT')) ? js_seq(js_get($r, 'cible_id'), js_get($pr, 'produit_id')) : $__t1)) ? js_callf($ok, $r) : $__t0);
}));
if (js_truthy($rp)) {
return js_get($rp, 'fournisseur_id');
}
$rf = js_call($regles, 'find', new JsFn(function($__this, $r = null) use ($pr, $ok) {
return (js_truthy($__t0 = (js_truthy($__t1 = js_seq(js_get($r, 'portee'), 'FAMILLE')) ? js_seq(js_get($r, 'cible_id'), js_get($pr, 'categorie_id')) : $__t1)) ? js_callf($ok, $r) : $__t0);
}));
return (js_truthy($rf) ? js_get($rf, 'fournisseur_id') : '');
}), 'lastPrices_' => new JsFn(function($__this) {
$achats = js_obj([]);
js_call(js_call($GLOBALS['Db_'], 'all', 'Achats'), 'forEach', new JsFn(function($__this, $a = null) use ($achats) {
if (!js_seq(js_get($a, 'statut_reglement'), 'ANNULE')) {
js_set($achats, js_get($a, 'achat_id'), $a);
}
}));
$idx = js_obj([]);
js_call(js_call(js_call(js_call($GLOBALS['Db_'], 'all', 'Achats_Lignes'), 'filter', new JsFn(function($__this, $l = null) use ($achats) {
return js_get($achats, js_get($l, 'achat_id'));
})), 'sort', new JsFn(function($__this, $a = null, $b = null) use ($achats) {
return (js_lt(js_cf('String', js_get(js_get($achats, js_get($a, 'achat_id')), 'date')), js_cf('String', js_get(js_get($achats, js_get($b, 'achat_id')), 'date'))) ? (-1) : 1);
})), 'forEach', new JsFn(function($__this, $l = null) use ($idx, $achats) {
js_set($idx, js_add(js_add(js_get(js_get($achats, js_get($l, 'achat_id')), 'fournisseur_id'), '|'), js_get($l, 'produit_id')), js_cf('Number', js_get($l, 'prix_achat_reel')));
}));
return $idx;
}), 'plan_' => new JsFn(function($__this, $pending = null) {
$prods = js_obj([]);
js_call(js_call($GLOBALS['Db_'], 'all', 'Catalogue_Produits'), 'forEach', new JsFn(function($__this, $x = null) use ($prods) {
js_set($prods, js_get($x, 'produit_id'), $x);
}));
$actifs = js_obj([]);
js_call(js_call($GLOBALS['Db_'], 'all', 'Fournisseurs'), 'forEach', new JsFn(function($__this, $f = null) use ($actifs) {
if (js_truthy(js_cf('toBool_', js_get($f, 'actif')))) {
js_set($actifs, js_get($f, 'fournisseur_id'), $f);
}
}));
$regles = js_call($GLOBALS['Db_'], 'all', 'Regles_Fournisseur');
$self = $__this;
$groups = js_obj([]);
$order = js_arr([]);
js_call($pending, 'forEach', new JsFn(function($__this, $l = null) use ($prods, $self, $regles, $actifs, $groups, $order) {
$pr = js_get($prods, js_get($l, 'produit_id'));
if (!js_truthy($pr)) {
return null;
}
$f = js_call($self, 'fournisseurPour_', $regles, $actifs, $pr);
$key = (js_truthy($f) ? js_add('F:', $f) : js_add('C:', js_get($pr, 'categorie_id')));
if (!js_truthy(js_get($groups, $key))) {
js_set($groups, $key, js_obj(['fournisseur_id' => $f, 'famille_id' => (js_truthy($f) ? '' : js_get($pr, 'categorie_id')), 'items' => js_arr([])]));
js_call($order, 'push', $key);
}
js_call(js_get(js_get($groups, $key), 'items'), 'push', $l);
}));
return js_call($order, 'map', new JsFn(function($__this, $k = null) use ($groups) {
return js_get($groups, $k);
}));
}), 'draftFor_' => new JsFn(function($__this, $g = null) {
return (js_truthy($__t0 = js_call(js_call($GLOBALS['Db_'], 'all', 'Bons_Commande'), 'find', new JsFn(function($__this, $b = null) use ($g) {
return (js_truthy($__t0 = js_seq(js_get($b, 'statut'), 'BROUILLON')) ? (js_truthy(js_get($g, 'fournisseur_id')) ? js_seq(js_get($b, 'fournisseur_id'), js_get($g, 'fournisseur_id')) : (js_truthy($__t1 = !js_truthy(js_get($b, 'fournisseur_id'))) ? js_seq(js_get($b, 'famille_id'), js_get($g, 'famille_id')) : $__t1)) : $__t0);
}))) ? $__t0 : null);
}), 'byProduit_' => new JsFn(function($__this, $items = null) {
$m = js_obj([]);
$out = js_arr([]);
js_call($items, 'forEach', new JsFn(function($__this, $l = null) use ($m, $out) {
if (!js_truthy(js_get($m, js_get($l, 'produit_id')))) {
js_set($m, js_get($l, 'produit_id'), js_obj(['produit_id' => js_get($l, 'produit_id'), 'quantite' => 0, 'detail' => js_arr([])]));
js_call($out, 'push', js_get($m, js_get($l, 'produit_id')));
}
js_set(js_get($m, js_get($l, 'produit_id')), 'quantite', js_cf('round2_', js_add(js_get(js_get($m, js_get($l, 'produit_id')), 'quantite'), js_get($l, 'quantite'))));
js_call(js_get(js_get($m, js_get($l, 'produit_id')), 'detail'), 'push', js_obj(['site_id' => js_get($l, 'site_id'), 'demande_numero' => js_get($l, 'demande_numero'), 'quantite' => js_get($l, 'quantite')]));
}));
return $out;
}), 'couverture_' => new JsFn(function($__this) {
try {
$bcs = js_obj([]);
js_call(js_call($GLOBALS['Db_'], 'all', 'Bons_Commande'), 'forEach', new JsFn(function($__this, $b = null) use ($bcs) {
js_set($bcs, js_get($b, 'bc_id'), $b);
}));
$out = js_obj([]);
js_call(js_call($GLOBALS['Db_'], 'all', 'Bons_Commande_Sources'), 'forEach', new JsFn(function($__this, $x = null) use ($bcs, $out) {
$b = js_get($bcs, js_get($x, 'bc_id'));
if (!js_truthy($b)) {
return null;
}
$o = (js_truthy($__t0 = js_get($out, js_get($x, 'demande_id'))) ? $__t0 : js_set($out, js_get($x, 'demande_id'), js_obj(['numeros' => js_arr([])])));
if (js_lt(js_call(js_get($o, 'numeros'), 'indexOf', js_get($b, 'numero')), 0)) {
js_call(js_get($o, 'numeros'), 'push', js_get($b, 'numero'));
}
}));
return $out;
} catch (\Throwable $__ex) {
$e = js_err($__ex);
return js_obj([]);
}
}), 'bootstrap' => new JsFn(function($__this, $s = null) {
$prods = js_obj([]);
js_call(js_call($GLOBALS['Db_'], 'all', 'Catalogue_Produits'), 'forEach', new JsFn(function($__this, $x = null) use ($prods) {
js_set($prods, js_get($x, 'produit_id'), $x);
}));
$cats = js_obj([]);
js_call(js_call($GLOBALS['Db_'], 'all', 'Categories'), 'forEach', new JsFn(function($__this, $c = null) use ($cats) {
js_set($cats, js_get($c, 'categorie_id'), $c);
}));
$sites = js_obj([]);
js_call(js_call($GLOBALS['Db_'], 'all', 'Sites'), 'forEach', new JsFn(function($__this, $x = null) use ($sites) {
js_set($sites, js_get($x, 'site_id'), js_get($x, 'nom'));
}));
$fournisseurs = js_call($GLOBALS['Db_'], 'all', 'Fournisseurs');
$fNom = js_obj([]);
js_call($fournisseurs, 'forEach', new JsFn(function($__this, $f = null) use ($fNom) {
js_set($fNom, js_get($f, 'fournisseur_id'), js_get($f, 'nom'));
}));
$users = js_call($GLOBALS['Db_'], 'all', 'Users');
$self = $__this;
$seuil = js_call($__this, 'seuil_');
$prodInfo = new JsFn(function($__this, $id = null) use ($prods, $cats) {
$p = (js_truthy($__t0 = js_get($prods, $id)) ? $__t0 : js_obj([]));
return js_obj(['code' => (js_truthy($__t1 = js_get($p, 'code')) ? $__t1 : ''), 'designation' => (js_truthy($__t2 = js_get($p, 'designation')) ? $__t2 : $id), 'unite' => (js_truthy($__t3 = js_get($p, 'unite')) ? $__t3 : ''), 'categorie' => (js_truthy($__t4 = js_get((js_truthy($__t5 = js_get($cats, js_get($p, 'categorie_id'))) ? $__t5 : js_obj([])), 'libelle')) ? $__t4 : '')]);
});
$aCommander = js_call(js_call($__this, 'plan_', js_call(js_call($__this, 'pending_'), 'concat', js_call($__this, 'reappro_'))), 'map', new JsFn(function($__this, $g = null) use ($self, $fNom, $cats, $prodInfo, $sites) {
$d = js_call($self, 'draftFor_', $g);
return js_obj(['fournisseur_id' => js_get($g, 'fournisseur_id'), 'fournisseur_nom' => (js_truthy($__t0 = js_get($fNom, js_get($g, 'fournisseur_id'))) ? $__t0 : ''), 'famille_id' => js_get($g, 'famille_id'), 'famille_libelle' => (js_truthy($__t1 = js_get((js_truthy($__t2 = js_get($cats, js_get($g, 'famille_id'))) ? $__t2 : js_obj([])), 'libelle')) ? $__t1 : ''), 'fusion_avec' => (js_truthy($d) ? js_get($d, 'numero') : ''), 'lignes' => js_call(js_call($self, 'byProduit_', js_get($g, 'items')), 'map', new JsFn(function($__this, $l = null) use ($prodInfo, $sites) {
return js_call($GLOBALS['Object'], 'assign', js_obj(['produit_id' => js_get($l, 'produit_id'), 'quantite' => js_get($l, 'quantite')]), js_callf($prodInfo, js_get($l, 'produit_id')), js_obj(['detail' => js_call(js_get($l, 'detail'), 'map', new JsFn(function($__this, $x = null) use ($sites) {
return js_obj(['site_nom' => (js_truthy(js_get($x, 'site_id')) ? (js_truthy($__t0 = js_get($sites, js_get($x, 'site_id'))) ? $__t0 : js_get($x, 'site_id')) : 'Seuil d\'alerte du stock'), 'demande_numero' => js_get($x, 'demande_numero'), 'quantite' => js_get($x, 'quantite')]);
}))]));
}))]);
}));
$lignes = js_call($GLOBALS['Db_'], 'all', 'Bons_Commande_Lignes');
$sources = js_call($GLOBALS['Db_'], 'all', 'Bons_Commande_Sources');
$livraisons = js_call($__this, 'safeAll_', 'Bons_Commande_Receptions');
$bons = js_call(js_call(js_call(js_call($GLOBALS['Db_'], 'all', 'Bons_Commande'), 'sort', new JsFn(function($__this, $a = null, $b = null) {
return (js_lt(js_cf('String', js_get($b, 'numero')), js_cf('String', js_get($a, 'numero'))) ? (-1) : 1);
})), 'slice', 0, 300), 'map', new JsFn(function($__this, $b = null) use ($lignes, $sources, $sites, $prodInfo, $fNom, $cats, $livraisons, $seuil, $users) {
$ls = js_call(js_call($lignes, 'filter', new JsFn(function($__this, $l = null) use ($b) {
return js_seq(js_get($l, 'bc_id'), js_get($b, 'bc_id'));
})), 'map', new JsFn(function($__this, $l = null) use ($sources, $b, $sites, $prodInfo) {
$rep = js_obj([]);
js_call(js_call($sources, 'filter', new JsFn(function($__this, $x = null) use ($b, $l) {
return (js_truthy($__t0 = js_seq(js_get($x, 'bc_id'), js_get($b, 'bc_id'))) ? js_seq(js_get($x, 'produit_id'), js_get($l, 'produit_id')) : $__t0);
})), 'forEach', new JsFn(function($__this, $x = null) use ($sites, $rep) {
$n = (js_truthy($__t0 = js_get($sites, js_get($x, 'site_id'))) ? $__t0 : js_get($x, 'site_id'));
js_set($rep, $n, js_cf('round2_', js_add((js_truthy($__t1 = js_get($rep, $n)) ? $__t1 : 0), js_cf('Number', js_get($x, 'quantite')))));
}));
$recu = js_cf('Number', (js_truthy($__t0 = js_get($l, 'qte_recue')) ? $__t0 : 0));
return js_call($GLOBALS['Object'], 'assign', js_obj([]), $l, js_callf($prodInfo, js_get($l, 'produit_id')), js_obj(['montant' => js_cf('round2_', js_mul(js_cf('Number', js_get($l, 'quantite')), js_cf('Number', (js_truthy($__t1 = js_get($l, 'prix_unitaire')) ? $__t1 : 0)))), 'recu' => $recu, 'reste' => js_call($GLOBALS['Math'], 'max', 0, js_cf('round2_', js_sub(js_cf('Number', js_get($l, 'quantite')), $recu))), 'repartition' => js_call(js_call($GLOBALS['Object'], 'keys', $rep), 'map', new JsFn(function($__this, $n = null) use ($rep) {
return js_obj(['site_nom' => $n, 'quantite' => js_get($rep, $n)]);
}))]));
}));
$familles = js_arr([]);
js_call($ls, 'forEach', new JsFn(function($__this, $l = null) use ($familles) {
if ((js_truthy(js_get($l, 'categorie')) && js_lt(js_call($familles, 'indexOf', js_get($l, 'categorie')), 0))) {
js_call($familles, 'push', js_get($l, 'categorie'));
}
}));
$total = js_cf('round2_', js_call($ls, 'reduce', new JsFn(function($__this, $t = null, $l = null) {
return js_add($t, js_get($l, 'montant'));
}), 0));
return js_call($GLOBALS['Object'], 'assign', js_obj([]), $b, js_obj(['fournisseur_nom' => (js_truthy($__t0 = js_get($fNom, js_get($b, 'fournisseur_id'))) ? $__t0 : ''), 'famille_libelle' => (js_truthy($__t1 = js_get((js_truthy($__t2 = js_get($cats, js_get($b, 'famille_id'))) ? $__t2 : js_obj([])), 'libelle')) ? $__t1 : ''), 'familles' => $familles, 'lignes' => $ls, 'receptions' => js_call(js_call($livraisons, 'filter', new JsFn(function($__this, $x = null) use ($b) {
return js_seq(js_get($x, 'bc_id'), js_get($b, 'bc_id'));
})), 'sort', new JsFn(function($__this, $x = null, $y = null) {
return (js_lt(js_cf('String', js_get($x, 'date')), js_cf('String', js_get($y, 'date'))) ? (-1) : 1);
})), 'total' => $total, 'depasse_seuil' => js_gt($total, $seuil), 'soumis_par_nom' => js_cf('userName_', $users, js_get($b, 'soumis_par')), 'valide_ops_par_nom' => js_cf('userName_', $users, js_get($b, 'valide_ops_par')), 'approuve_gerant_par_nom' => js_cf('userName_', $users, js_get($b, 'approuve_gerant_par')), 'rejete_par_nom' => js_cf('userName_', $users, js_get($b, 'rejete_par'))]));
}));
return js_obj(['role' => js_get($s, 'role'), 'seuil' => $seuil, 'aCommander' => $aCommander, 'bons' => $bons, 'regles' => js_call(js_call($GLOBALS['Db_'], 'all', 'Regles_Fournisseur'), 'filter', new JsFn(function($__this, $r = null) {
return js_cf('toBool_', js_get($r, 'actif'));
})), 'fournisseurs' => $fournisseurs, 'categories' => js_call(js_call(js_call(js_call($GLOBALS['Object'], 'keys', $cats), 'map', new JsFn(function($__this, $k = null) use ($cats) {
return js_get($cats, $k);
})), 'filter', new JsFn(function($__this, $c = null) {
return js_cf('toBool_', js_get($c, 'actif'));
})), 'sort', new JsFn(function($__this, $a = null, $b = null) {
return js_sub(js_get($a, 'ordre'), js_get($b, 'ordre'));
})), 'produits' => js_call(js_call(js_call(js_call($GLOBALS['Object'], 'keys', $prods), 'map', new JsFn(function($__this, $k = null) use ($prods) {
return js_get($prods, $k);
})), 'filter', new JsFn(function($__this, $p = null) {
return js_cf('toBool_', js_get($p, 'actif'));
})), 'map', new JsFn(function($__this, $p = null) {
return js_obj(['produit_id' => js_get($p, 'produit_id'), 'code' => js_get($p, 'code'), 'designation' => js_get($p, 'designation'), 'unite' => js_get($p, 'unite'), 'categorie_id' => js_get($p, 'categorie_id'), 'prix_reference' => js_get($p, 'prix_reference')]);
}))]);
}), 'generate' => new JsFn(function($__this, $s = null, $p = null) {
js_cf('assertRole_', $s, $GLOBALS['BC_ACHETEUR_'], 'Seul l\'acheteur génère les bons de commande.');
js_cf('ensureColumns_', 'Bons_Commande', $GLOBALS['BC_COLONNES_V5_']);
$pending = js_call(js_call($__this, 'pending_'), 'concat', js_call($__this, 'reappro_'));
if (!js_truthy(js_len($pending))) {
js_cf('fail_', 'Rien à commander : aucune demande de site en attente et aucun produit sous son seuil d\'alerte.');
}
$groups = js_call($__this, 'plan_', $pending);
$prix = js_call($__this, 'lastPrices_');
$prods = js_obj([]);
js_call(js_call($GLOBALS['Db_'], 'all', 'Catalogue_Produits'), 'forEach', new JsFn(function($__this, $x = null) use ($prods) {
js_set($prods, js_get($x, 'produit_id'), $x);
}));
$all = js_call($GLOBALS['Db_'], 'all', 'Bons_Commande');
$made = js_arr([]);
$created = 0;
$completed = 0;
$lignesN = 0;
$sansFournisseur = 0;
$self = $__this;
$d = js_cf('today_');
js_call($groups, 'forEach', new JsFn(function($__this, $g = null) use ($self, &$completed, $all, $made, $d, $s, &$created, &$sansFournisseur, $prix, $prods, &$lignesN) {
$agg = js_call($self, 'byProduit_', js_get($g, 'items'));
$bc = js_call($self, 'draftFor_', $g);
$lignes = js_arr([]);
$merged = !!js_truthy($bc);
if (js_truthy($bc)) {
($lignes = js_call(js_call($GLOBALS['Db_'], 'all', 'Bons_Commande_Lignes'), 'filter', new JsFn(function($__this, $l = null) use (&$bc) {
return js_seq(js_get($l, 'bc_id'), js_get($bc, 'bc_id'));
})));
($completed++);
} else {
($bc = js_obj(['bc_id' => js_cf('newId_', 'BC'), 'numero' => js_cf('numeroAnnuel_', 'BC', js_call($all, 'concat', $made)), 'date' => $d, 'fournisseur_id' => js_get($g, 'fournisseur_id'), 'famille_id' => js_get($g, 'famille_id'), 'statut' => 'BROUILLON', 'commentaire' => '', 'created_by' => js_get($s, 'user_id'), 'updated_at' => js_cf('now_')]));
js_call($made, 'push', js_obj(['numero' => js_get($bc, 'numero')]));
js_call($GLOBALS['Db_'], 'insert', 'Bons_Commande', $bc);
($created++);
if (!js_truthy(js_get($g, 'fournisseur_id'))) {
($sansFournisseur++);
}
}
$byProd = js_obj([]);
js_call($lignes, 'forEach', new JsFn(function($__this, $l = null) use ($byProd) {
js_set($byProd, js_get($l, 'produit_id'), $l);
}));
js_call($agg, 'forEach', new JsFn(function($__this, $a = null) use ($byProd, $prix, $g, &$bc, $prods) {
if (js_truthy(js_get($byProd, js_get($a, 'produit_id')))) {
js_set($byProd, js_get($a, 'produit_id'), js_call($GLOBALS['Object'], 'assign', js_obj([]), js_get($byProd, js_get($a, 'produit_id')), js_obj(['quantite' => js_cf('round2_', js_add(js_cf('Number', js_get(js_get($byProd, js_get($a, 'produit_id')), 'quantite')), js_get($a, 'quantite')))])));
} else {
$pu = js_get($prix, js_add(js_add(js_get($g, 'fournisseur_id'), '|'), js_get($a, 'produit_id')));
js_set($byProd, js_get($a, 'produit_id'), js_obj(['ligne_id' => js_cf('newId_', 'BCL'), 'bc_id' => js_get($bc, 'bc_id'), 'produit_id' => js_get($a, 'produit_id'), 'quantite' => js_get($a, 'quantite'), 'prix_unitaire' => (!js_eq($pu, null) ? $pu : js_cf('Number', (js_truthy($__t0 = js_get((js_truthy($__t1 = js_get($prods, js_get($a, 'produit_id'))) ? $__t1 : js_obj([])), 'prix_reference')) ? $__t0 : 0))), 'qte_recue' => '']));
}
}));
$newLines = js_call(js_call($GLOBALS['Object'], 'keys', $byProd), 'map', new JsFn(function($__this, $k = null) use ($byProd) {
return js_get($byProd, $k);
}));
js_call($GLOBALS['Db_'], 'replace', 'Bons_Commande_Lignes', new JsFn(function($__this, $o = null) use (&$bc) {
return js_seq(js_get($o, 'bc_id'), js_get($bc, 'bc_id'));
}), $newLines);
js_call($GLOBALS['Db_'], 'insertMany', 'Bons_Commande_Sources', js_call(js_call(js_get($g, 'items'), 'filter', new JsFn(function($__this, $l = null) {
return js_get($l, 'ligne_id');
})), 'map', new JsFn(function($__this, $l = null) use (&$bc) {
return js_obj(['source_id' => js_cf('newId_', 'BCS'), 'bc_id' => js_get($bc, 'bc_id'), 'demande_id' => js_get($l, 'demande_id'), 'ligne_demande_id' => js_get($l, 'ligne_id'), 'produit_id' => js_get($l, 'produit_id'), 'site_id' => js_get($l, 'site_id'), 'quantite' => js_get($l, 'quantite')]);
})));
if (js_truthy($merged)) {
js_call($GLOBALS['Db_'], 'update', 'Bons_Commande', 'bc_id', js_get($bc, 'bc_id'), js_obj(['updated_at' => js_cf('now_')]));
}
($lignesN = js_add($lignesN, js_len($agg)));
js_cf('audit_', $s, 'GENERATE', 'Bons_Commande', js_get($bc, 'bc_id'), js_obj(['produits' => js_len($agg), 'lignes_demande' => js_len(js_call(js_get($g, 'items'), 'filter', new JsFn(function($__this, $l = null) {
return js_get($l, 'ligne_id');
})))]));
}));
$out = js_obj(['crees' => $created, 'completes' => $completed, 'lignes' => $lignesN, 'sans_fournisseur' => $sansFournisseur]);
if ((js_truthy($p) && js_truthy(js_get($p, 'soumettre')))) {
$r = js_call($__this, 'submitAll', $s);
js_set($out, 'soumis', js_get($r, 'soumis'));
js_set($out, 'refuses', js_get($r, 'refuses'));
}
return $out;
}), 'cleanLignes_' => new JsFn(function($__this, $arr = null) {
if ((!js_truthy(js_call($GLOBALS['Array'], 'isArray', $arr)) || !js_truthy(js_len($arr)))) {
js_cf('fail_', 'Ajoutez au moins une ligne.');
}
$prods = js_obj([]);
js_call(js_call($GLOBALS['Db_'], 'all', 'Catalogue_Produits'), 'forEach', new JsFn(function($__this, $x = null) use ($prods) {
js_set($prods, js_get($x, 'produit_id'), $x);
}));
$seen = js_obj([]);
return js_call($arr, 'map', new JsFn(function($__this, $l = null, $i = null) use ($prods, $seen) {
$pr = js_get($prods, js_get($l, 'produit_id'));
if ((!js_truthy($pr) || !js_truthy(js_cf('toBool_', js_get($pr, 'actif'))))) {
js_cf('fail_', js_add(js_add('Ligne ', js_add($i, 1)), ' : produit inconnu ou inactif.'));
}
if (js_truthy(js_get($seen, js_get($pr, 'produit_id')))) {
js_cf('fail_', js_add(js_add(js_add(js_add('Ligne ', js_add($i, 1)), ' : « '), js_get($pr, 'designation')), ' » figure déjà sur ce bon. Regroupez les quantités sur une seule ligne.'));
}
js_set($seen, js_get($pr, 'produit_id'), true);
$q = js_cf('pos_', js_get($l, 'quantite'), js_add(js_add('Ligne ', js_add($i, 1)), ' : la quantité'));
$raw = ((js_seq(js_get($l, 'prix_unitaire'), '') || js_eq(js_get($l, 'prix_unitaire'), null)) ? 0 : js_cf('Number', js_call(js_cf('String', js_get($l, 'prix_unitaire')), 'replace', ',', '.')));
if ((js_truthy(js_cf('isNaN', $raw)) || js_lt($raw, 0))) {
js_cf('fail_', js_add(js_add('Ligne ', js_add($i, 1)), ' : prix unitaire invalide.'));
}
return js_obj(['produit_id' => js_get($pr, 'produit_id'), 'quantite' => $q, 'prix_unitaire' => $raw]);
}));
}), 'save' => new JsFn(function($__this, $s = null, $p = null) {
js_cf('assertRole_', $s, $GLOBALS['BC_ACHETEUR_'], 'Seul l\'acheteur crée ou modifie un bon de commande.');
js_cf('ensureColumns_', 'Bons_Commande', $GLOBALS['BC_COLONNES_V5_']);
$lignes = js_call($__this, 'cleanLignes_', js_get($p, 'lignes'));
$fournisseurId = js_cf('str_', js_get($p, 'fournisseur_id'));
if (js_truthy($fournisseurId)) {
$f = js_call($GLOBALS['Db_'], 'find', 'Fournisseurs', new JsFn(function($__this, $x = null) use ($fournisseurId) {
return js_seq(js_get($x, 'fournisseur_id'), $fournisseurId);
}));
if ((!js_truthy($f) || !js_truthy(js_cf('toBool_', js_get($f, 'actif'))))) {
js_cf('fail_', 'Choisissez un fournisseur actif.');
}
}
$date = ((js_truthy(js_get($p, 'date')) && js_truthy(js_cf('isDate_', js_get($p, 'date')))) ? js_get($p, 'date') : js_cf('today_'));
$commentaire = js_call(js_cf('str_', js_get($p, 'commentaire')), 'slice', 0, 300);
$bc = null;
if (js_truthy(js_get($p, 'bc_id'))) {
($bc = js_call($__this, 'get_', js_get($p, 'bc_id')));
if (!js_seq(js_get($bc, 'statut'), 'BROUILLON')) {
js_cf('fail_', 'Seul un bon en brouillon peut être modifié. Rappelez-le d\'abord en brouillon (les validations sont alors annulées).');
}
$keep = js_obj([]);
js_call($lignes, 'forEach', new JsFn(function($__this, $l = null) use ($keep) {
js_set($keep, js_get($l, 'produit_id'), true);
}));
js_call($GLOBALS['Db_'], 'replace', 'Bons_Commande_Sources', new JsFn(function($__this, $o = null) use (&$bc, $keep) {
return (js_truthy($__t0 = js_seq(js_get($o, 'bc_id'), js_get($bc, 'bc_id'))) ? !js_truthy(js_get($keep, js_get($o, 'produit_id'))) : $__t0);
}), js_arr([]));
js_call($GLOBALS['Db_'], 'update', 'Bons_Commande', 'bc_id', js_get($bc, 'bc_id'), js_obj(['fournisseur_id' => $fournisseurId, 'date' => $date, 'commentaire' => $commentaire, 'updated_at' => js_cf('now_')]));
} else {
($bc = js_obj(['bc_id' => js_cf('newId_', 'BC'), 'numero' => js_cf('numeroAnnuel_', 'BC', js_call($GLOBALS['Db_'], 'all', 'Bons_Commande')), 'date' => $date, 'fournisseur_id' => $fournisseurId, 'famille_id' => '', 'statut' => 'BROUILLON', 'commentaire' => $commentaire, 'created_by' => js_get($s, 'user_id'), 'updated_at' => js_cf('now_')]));
js_call($GLOBALS['Db_'], 'insert', 'Bons_Commande', $bc);
}
$old = js_obj([]);
js_call(js_call(js_call($GLOBALS['Db_'], 'all', 'Bons_Commande_Lignes'), 'filter', new JsFn(function($__this, $l = null) use (&$bc) {
return js_seq(js_get($l, 'bc_id'), js_get($bc, 'bc_id'));
})), 'forEach', new JsFn(function($__this, $l = null) use ($old) {
js_set($old, js_get($l, 'produit_id'), $l);
}));
js_call($GLOBALS['Db_'], 'replace', 'Bons_Commande_Lignes', new JsFn(function($__this, $o = null) use (&$bc) {
return js_seq(js_get($o, 'bc_id'), js_get($bc, 'bc_id'));
}), js_call($lignes, 'map', new JsFn(function($__this, $l = null) use ($old, &$bc) {
return js_obj(['ligne_id' => (js_truthy(js_get($old, js_get($l, 'produit_id'))) ? js_get(js_get($old, js_get($l, 'produit_id')), 'ligne_id') : js_cf('newId_', 'BCL')), 'bc_id' => js_get($bc, 'bc_id'), 'produit_id' => js_get($l, 'produit_id'), 'quantite' => js_get($l, 'quantite'), 'prix_unitaire' => js_get($l, 'prix_unitaire'), 'qte_recue' => '']);
})));
js_cf('audit_', $s, (js_truthy(js_get($p, 'bc_id')) ? 'UPDATE' : 'CREATE'), 'Bons_Commande', js_get($bc, 'bc_id'), js_obj(['lignes' => js_len($lignes)]));
return js_obj(['bc_id' => js_get($bc, 'bc_id'), 'numero' => js_get($bc, 'numero')]);
}), 'remove' => new JsFn(function($__this, $s = null, $p = null) {
js_cf('assertRole_', $s, $GLOBALS['BC_ACHETEUR_'], 'Seul l\'acheteur supprime un brouillon.');
$bc = js_call($__this, 'get_', js_get($p, 'bc_id'));
if (!js_seq(js_get($bc, 'statut'), 'BROUILLON')) {
js_cf('fail_', 'Seul un brouillon peut être supprimé. Un bon déjà soumis ou envoyé s\'annule.');
}
js_call($GLOBALS['Db_'], 'replace', 'Bons_Commande_Lignes', new JsFn(function($__this, $o = null) use ($bc) {
return js_seq(js_get($o, 'bc_id'), js_get($bc, 'bc_id'));
}), js_arr([]));
js_call($GLOBALS['Db_'], 'replace', 'Bons_Commande_Sources', new JsFn(function($__this, $o = null) use ($bc) {
return js_seq(js_get($o, 'bc_id'), js_get($bc, 'bc_id'));
}), js_arr([]));
js_call($GLOBALS['Db_'], 'replace', 'Bons_Commande', new JsFn(function($__this, $o = null) use ($bc) {
return js_seq(js_get($o, 'bc_id'), js_get($bc, 'bc_id'));
}), js_arr([]));
js_cf('audit_', $s, 'DELETE', 'Bons_Commande', js_get($bc, 'bc_id'), js_obj(['numero' => js_get($bc, 'numero')]));
return true;
}), 'submit' => new JsFn(function($__this, $s = null, $p = null) {
js_cf('assertRole_', $s, $GLOBALS['BC_ACHETEUR_'], 'Seul l\'acheteur soumet un bon à la cellule opération.');
$bc = js_call($__this, 'get_', js_get($p, 'bc_id'));
if (!js_seq(js_get($bc, 'statut'), 'BROUILLON')) {
js_cf('fail_', 'Ce bon n\'est plus en brouillon.');
}
if (!js_truthy(js_get($bc, 'fournisseur_id'))) {
js_cf('fail_', js_add((js_truthy($__t0 = js_get($bc, 'numero')) ? $__t0 : 'Ce bon'), ' : choisissez le fournisseur avant de soumettre.'));
}
$total = js_call($__this, 'total_', js_get($bc, 'bc_id'));
if (!js_gt($total, 0)) {
js_cf('fail_', js_add((js_truthy($__t1 = js_get($bc, 'numero')) ? $__t1 : 'Ce bon'), ' : renseignez les prix, le montant doit être supérieur à 0 pour être validé.'));
}
js_call($GLOBALS['Db_'], 'update', 'Bons_Commande', 'bc_id', js_get($bc, 'bc_id'), js_call($GLOBALS['Object'], 'assign', js_obj(['statut' => 'A_VALIDER', 'soumis_par' => js_get($s, 'user_id'), 'date_soumission' => js_cf('now_'), 'motif_rejet' => '', 'rejete_par' => '', 'updated_at' => js_cf('now_')]), $GLOBALS['BC_RAZ_VALIDATION_']));
js_cf('audit_', $s, 'SUBMIT', 'Bons_Commande', js_get($bc, 'bc_id'), js_obj(['total' => $total]));
return js_obj(['total' => $total]);
}), 'submitAll' => new JsFn(function($__this, $s = null) {
js_cf('assertRole_', $s, $GLOBALS['BC_ACHETEUR_'], 'Seul l\'acheteur soumet des bons à la cellule opération.');
$self = $__this;
$refuses = js_arr([]);
$ok = 0;
js_call(js_call(js_call($GLOBALS['Db_'], 'all', 'Bons_Commande'), 'filter', new JsFn(function($__this, $b = null) {
return js_seq(js_get($b, 'statut'), 'BROUILLON');
})), 'forEach', new JsFn(function($__this, $b = null) use ($self, $s, &$ok, $refuses) {
try {
js_call($self, 'submit', $s, js_obj(['bc_id' => js_get($b, 'bc_id')]));
($ok++);
} catch (\Throwable $__ex) {
$e = js_err($__ex);
if (js_instanceof($e, 'UserError_')) {
js_call($refuses, 'push', js_obj(['numero' => js_get($b, 'numero'), 'raison' => js_get($e, 'message')]));
} else {
throw new JsThrow($e);
}
}
}));
return js_obj(['soumis' => $ok, 'refuses' => $refuses]);
}), 'validateOps' => new JsFn(function($__this, $s = null, $p = null) {
js_cf('assertRole_', $s, $GLOBALS['BC_OPERATION_'], 'Seule la cellule opération valide un bon soumis par l\'acheteur.');
$bc = js_call($__this, 'get_', js_get($p, 'bc_id'));
if (!js_seq(js_get($bc, 'statut'), 'A_VALIDER')) {
js_cf('fail_', 'Ce bon n\'est pas en attente de validation par la cellule opération.');
}
$total = js_call($__this, 'total_', js_get($bc, 'bc_id'));
$seuil = js_call($__this, 'seuil_');
$gerant = js_gt($total, $seuil);
js_call($GLOBALS['Db_'], 'update', 'Bons_Commande', 'bc_id', js_get($bc, 'bc_id'), js_obj(['statut' => (js_truthy($gerant) ? 'ATTENTE_GERANT' : 'VALIDE'), 'valide_ops_par' => js_get($s, 'user_id'), 'date_valide_ops' => js_cf('now_'), 'montant_valide' => $total, 'gerant_requis' => $gerant, 'updated_at' => js_cf('now_')]));
js_cf('audit_', $s, 'VALIDATE_OPS', 'Bons_Commande', js_get($bc, 'bc_id'), js_obj(['total' => $total, 'seuil' => $seuil, 'gerant_requis' => $gerant]));
return js_obj(['statut' => (js_truthy($gerant) ? 'ATTENTE_GERANT' : 'VALIDE'), 'gerant_requis' => $gerant, 'total' => $total, 'seuil' => $seuil]);
}), 'approveGerant' => new JsFn(function($__this, $s = null, $p = null) {
js_cf('assertRole_', $s, js_arr(['ADMIN']), 'Seul le Gérant approuve un bon dont le montant dépasse le seuil.');
$bc = js_call($__this, 'get_', js_get($p, 'bc_id'));
if (!js_seq(js_get($bc, 'statut'), 'ATTENTE_GERANT')) {
js_cf('fail_', 'Ce bon n\'est pas en attente d\'approbation du Gérant.');
}
js_call($GLOBALS['Db_'], 'update', 'Bons_Commande', 'bc_id', js_get($bc, 'bc_id'), js_obj(['statut' => 'VALIDE', 'approuve_gerant_par' => js_get($s, 'user_id'), 'date_approbation_gerant' => js_cf('now_'), 'updated_at' => js_cf('now_')]));
js_cf('audit_', $s, 'APPROVE_GERANT', 'Bons_Commande', js_get($bc, 'bc_id'), js_obj(['total' => js_call($__this, 'total_', js_get($bc, 'bc_id'))]));
return true;
}), 'returnBc' => new JsFn(function($__this, $s = null, $p = null) {
$bc = js_call($__this, 'get_', js_get($p, 'bc_id'));
$motif = js_cf('str_', js_get($p, 'motif'));
if (js_seq(js_get($bc, 'statut'), 'A_VALIDER')) {
js_cf('assertRole_', $s, $GLOBALS['BC_OPERATION_'], 'Seule la cellule opération renvoie un bon en validation.');
} else {
if (js_seq(js_get($bc, 'statut'), 'ATTENTE_GERANT')) {
js_cf('assertRole_', $s, js_arr(['ADMIN']), 'Seul le Gérant renvoie un bon en attente de son approbation.');
} else {
js_cf('fail_', 'Ce bon n\'est pas en cours de validation.');
}
}
if (!js_truthy($motif)) {
js_cf('fail_', 'Indiquez le motif du renvoi : l\'acheteur doit savoir quoi corriger.');
}
js_call($GLOBALS['Db_'], 'update', 'Bons_Commande', 'bc_id', js_get($bc, 'bc_id'), js_call($GLOBALS['Object'], 'assign', js_obj(['statut' => 'BROUILLON', 'motif_rejet' => $motif, 'rejete_par' => js_get($s, 'user_id'), 'updated_at' => js_cf('now_')]), $GLOBALS['BC_RAZ_VALIDATION_']));
js_cf('audit_', $s, 'RETURN', 'Bons_Commande', js_get($bc, 'bc_id'), js_obj(['motif' => $motif]));
return true;
}), 'reopen' => new JsFn(function($__this, $s = null, $p = null) {
js_cf('assertRole_', $s, $GLOBALS['BC_ACHETEUR_'], 'Seul l\'acheteur rappelle un bon en brouillon.');
$bc = js_call($__this, 'get_', js_get($p, 'bc_id'));
if (js_lt(js_call(js_arr(['A_VALIDER', 'ATTENTE_GERANT', 'VALIDE']), 'indexOf', js_get($bc, 'statut')), 0)) {
js_cf('fail_', 'Ce bon ne peut pas être rappelé : il est en brouillon, ou déjà envoyé au fournisseur.');
}
js_call($GLOBALS['Db_'], 'update', 'Bons_Commande', 'bc_id', js_get($bc, 'bc_id'), js_call($GLOBALS['Object'], 'assign', js_obj(['statut' => 'BROUILLON', 'updated_at' => js_cf('now_')]), $GLOBALS['BC_RAZ_VALIDATION_']));
js_cf('audit_', $s, 'REOPEN', 'Bons_Commande', js_get($bc, 'bc_id'));
return true;
}), 'send' => new JsFn(function($__this, $s = null, $p = null) {
js_cf('assertRole_', $s, $GLOBALS['BC_ACHETEUR_'], 'Seul l\'acheteur transmet un bon au fournisseur.');
$bc = js_call($__this, 'get_', js_get($p, 'bc_id'));
if (!js_seq(js_get($bc, 'statut'), 'VALIDE')) {
js_cf('fail_', js_add('Ce bon ne peut être envoyé au fournisseur qu\'après validation de la cellule opération', (js_gt(js_call($__this, 'total_', js_get($bc, 'bc_id')), js_call($__this, 'seuil_')) ? ' et approbation du Gérant (montant supérieur au seuil).' : '.')));
}
if ((js_truthy(js_cf('toBool_', js_get($bc, 'gerant_requis'))) && !js_truthy(js_get($bc, 'approuve_gerant_par')))) {
js_cf('fail_', 'L\'approbation du Gérant est requise pour ce montant.');
}
if (!js_truthy(js_get($bc, 'fournisseur_id'))) {
js_cf('fail_', 'Ce bon n\'a pas de fournisseur.');
}
js_call($GLOBALS['Db_'], 'update', 'Bons_Commande', 'bc_id', js_get($bc, 'bc_id'), js_obj(['statut' => 'COMMANDE', 'date_envoi' => js_cf('today_'), 'updated_at' => js_cf('now_')]));
js_cf('audit_', $s, 'SEND', 'Bons_Commande', js_get($bc, 'bc_id'));
return true;
}), 'cancel' => new JsFn(function($__this, $s = null, $p = null) {
js_cf('assertRole_', $s, $GLOBALS['BC_ACHETEUR_'], 'Seul l\'acheteur annule un bon.');
$bc = js_call($__this, 'get_', js_get($p, 'bc_id'));
if (js_seq(js_get($bc, 'statut'), 'PARTIEL')) {
js_cf('fail_', 'Une livraison a déjà eu lieu : clôturez le reliquat au lieu d\'annuler le bon.');
}
if (js_lt(js_call(js_arr(['BROUILLON', 'A_VALIDER', 'ATTENTE_GERANT', 'VALIDE', 'COMMANDE']), 'indexOf', js_get($bc, 'statut')), 0)) {
js_cf('fail_', 'Ce bon ne peut plus être annulé.');
}
js_call($GLOBALS['Db_'], 'replace', 'Bons_Commande_Sources', new JsFn(function($__this, $o = null) use ($bc) {
return js_seq(js_get($o, 'bc_id'), js_get($bc, 'bc_id'));
}), js_arr([]));
js_call($GLOBALS['Db_'], 'update', 'Bons_Commande', 'bc_id', js_get($bc, 'bc_id'), js_obj(['statut' => 'ANNULE', 'updated_at' => js_cf('now_')]));
js_cf('audit_', $s, 'CANCEL', 'Bons_Commande', js_get($bc, 'bc_id'), js_obj(['motif' => js_cf('str_', js_get($p, 'motif'))]));
return true;
}), 'receive' => new JsFn(function($__this, $s = null, $p = null) {
js_cf('assertRole_', $s, $GLOBALS['BC_ACHETEUR_'], 'Seul l\'acheteur réceptionne la marchandise des bons de commande.');
$bc = js_call($__this, 'get_', js_get($p, 'bc_id'));
if ((!js_seq(js_get($bc, 'statut'), 'COMMANDE') && !js_seq(js_get($bc, 'statut'), 'PARTIEL'))) {
js_cf('fail_', 'Seul un bon commandé (ou partiellement reçu) peut être réceptionné.');
}
$lignes = js_call(js_call($GLOBALS['Db_'], 'all', 'Bons_Commande_Lignes'), 'filter', new JsFn(function($__this, $l = null) use ($bc) {
return js_seq(js_get($l, 'bc_id'), js_get($bc, 'bc_id'));
}));
$inp = js_obj([]);
js_call((js_truthy($__t0 = js_get($p, 'lignes')) ? $__t0 : js_arr([])), 'forEach', new JsFn(function($__this, $l = null) use ($inp) {
js_set($inp, js_get($l, 'ligne_id'), $l);
}));
$val = new JsFn(function($__this, $v = null, $def = null, $label = null) {
if ((js_seq($v, '') || js_eq($v, null))) {
return $def;
}
$n = js_cf('Number', js_call(js_cf('String', $v), 'replace', ',', '.'));
if ((js_truthy(js_cf('isNaN', $n)) || js_lt($n, 0))) {
js_cf('fail_', js_add($label, ' invalide.'));
}
return $n;
});
$achatLignes = js_arr([]);
$maj = js_call($lignes, 'map', new JsFn(function($__this, $l = null, $i = null) use ($inp, $val, $achatLignes) {
$deja = js_cf('Number', (js_truthy($__t0 = js_get($l, 'qte_recue')) ? $__t0 : 0));
$reste = js_call($GLOBALS['Math'], 'max', 0, js_cf('round2_', js_sub(js_cf('Number', js_get($l, 'quantite')), $deja)));
$x = (js_truthy($__t1 = js_get($inp, js_get($l, 'ligne_id'))) ? $__t1 : js_obj([]));
$q = js_callf($val, js_get($x, 'quantite'), $reste, js_add(js_add('Ligne ', js_add($i, 1)), ' : la quantité reçue'));
$pu = js_callf($val, js_get($x, 'prix_achat_reel'), js_cf('Number', js_get($l, 'prix_unitaire')), js_add(js_add('Ligne ', js_add($i, 1)), ' : le prix'));
if (js_gt($q, 0)) {
js_call($achatLignes, 'push', js_obj(['produit_id' => js_get($l, 'produit_id'), 'quantite' => $q, 'prix_achat_reel' => $pu]));
}
return js_call($GLOBALS['Object'], 'assign', js_obj([]), $l, js_obj(['qte_recue' => js_cf('round2_', js_add($deja, $q))]));
}));
if (!js_truthy(js_len($achatLignes))) {
js_cf('fail_', 'Aucune quantité reçue : saisissez au moins une quantité, ou annulez le bon si rien n\'a été livré.');
}
js_cf('createSheetIfMissing_', 'Bons_Commande_Receptions', js_get($GLOBALS['SCHEMA_'], 'Bons_Commande_Receptions'));
$r = js_call($GLOBALS['Achats_'], 'save', $s, js_obj(['date' => js_get($p, 'date'), 'type_achat' => 'CENTRAL', 'fournisseur_id' => js_get($bc, 'fournisseur_id'), 'num_document' => js_get($p, 'num_document'), 'lignes' => $achatLignes]));
$complet = js_call($maj, 'every', new JsFn(function($__this, $l = null) {
return js_ge(js_cf('Number', js_get($l, 'qte_recue')), js_sub(js_cf('Number', js_get($l, 'quantite')), 0.001));
}));
js_call($GLOBALS['Db_'], 'replace', 'Bons_Commande_Lignes', new JsFn(function($__this, $o = null) use ($bc) {
return js_seq(js_get($o, 'bc_id'), js_get($bc, 'bc_id'));
}), $maj);
js_call($GLOBALS['Db_'], 'insert', 'Bons_Commande_Receptions', js_obj(['rec_id' => js_cf('newId_', 'BCR'), 'bc_id' => js_get($bc, 'bc_id'), 'date' => js_get($p, 'date'), 'achat_id' => js_get($r, 'achat_id'), 'num_document' => js_cf('str_', js_get($p, 'num_document')), 'total' => js_get($r, 'total')]));
js_call($GLOBALS['Db_'], 'update', 'Bons_Commande', 'bc_id', js_get($bc, 'bc_id'), js_obj(['statut' => (js_truthy($complet) ? 'RECU' : 'PARTIEL'), 'achat_id' => js_get($r, 'achat_id'), 'updated_at' => js_cf('now_')]));
js_cf('audit_', $s, 'RECEIVE', 'Bons_Commande', js_get($bc, 'bc_id'), js_obj(['achat' => js_get($r, 'achat_id'), 'total' => js_get($r, 'total'), 'complet' => $complet]));
return js_obj(['achat_id' => js_get($r, 'achat_id'), 'total' => js_get($r, 'total'), 'complet' => $complet]);
}), 'close' => new JsFn(function($__this, $s = null, $p = null) {
js_cf('assertRole_', $s, $GLOBALS['BC_ACHETEUR_'], 'Seul l\'acheteur clôture le reliquat d\'un bon.');
$bc = js_call($__this, 'get_', js_get($p, 'bc_id'));
if (!js_seq(js_get($bc, 'statut'), 'PARTIEL')) {
js_cf('fail_', 'Seul un bon partiellement reçu peut être clôturé.');
}
js_call($GLOBALS['Db_'], 'update', 'Bons_Commande', 'bc_id', js_get($bc, 'bc_id'), js_obj(['statut' => 'CLOS', 'updated_at' => js_cf('now_')]));
js_cf('audit_', $s, 'CLOSE', 'Bons_Commande', js_get($bc, 'bc_id'), js_obj(['motif' => js_cf('str_', js_get($p, 'motif'))]));
return true;
}), 'saveRegle' => new JsFn(function($__this, $s = null, $p = null) {
js_cf('assertRole_', $s, $GLOBALS['BC_ACHETEUR_'], 'Seul l\'acheteur définit les fournisseurs habituels.');
$portee = js_get($p, 'portee');
$cible = js_cf('str_', js_get($p, 'cible_id'));
$fid = js_cf('str_', js_get($p, 'fournisseur_id'));
if ((!js_seq($portee, 'FAMILLE') && !js_seq($portee, 'PRODUIT'))) {
js_cf('fail_', 'Type de règle invalide.');
}
$existe = (js_seq($portee, 'FAMILLE') ? js_call($GLOBALS['Db_'], 'find', 'Categories', new JsFn(function($__this, $c = null) use ($cible) {
return js_seq(js_get($c, 'categorie_id'), $cible);
})) : js_call($GLOBALS['Db_'], 'find', 'Catalogue_Produits', new JsFn(function($__this, $x = null) use ($cible) {
return js_seq(js_get($x, 'produit_id'), $cible);
})));
if (!js_truthy($existe)) {
js_cf('fail_', (js_seq($portee, 'FAMILLE') ? 'Famille introuvable.' : 'Produit introuvable.'));
}
$cur = js_call($GLOBALS['Db_'], 'find', 'Regles_Fournisseur', new JsFn(function($__this, $r = null) use ($portee, $cible) {
return (js_truthy($__t0 = js_seq(js_get($r, 'portee'), $portee)) ? js_seq(js_get($r, 'cible_id'), $cible) : $__t0);
}));
if (!js_truthy($fid)) {
if (js_truthy($cur)) {
js_call($GLOBALS['Db_'], 'replace', 'Regles_Fournisseur', new JsFn(function($__this, $o = null) use ($cur) {
return js_seq(js_get($o, 'regle_id'), js_get($cur, 'regle_id'));
}), js_arr([]));
}
js_cf('audit_', $s, 'DELETE', 'Regles_Fournisseur', (js_truthy($cur) ? js_get($cur, 'regle_id') : ''), js_obj(['portee' => $portee, 'cible' => $cible]));
return true;
}
$f = js_call($GLOBALS['Db_'], 'find', 'Fournisseurs', new JsFn(function($__this, $x = null) use ($fid) {
return js_seq(js_get($x, 'fournisseur_id'), $fid);
}));
if ((!js_truthy($f) || !js_truthy(js_cf('toBool_', js_get($f, 'actif'))))) {
js_cf('fail_', 'Choisissez un fournisseur actif.');
}
if (js_truthy($cur)) {
js_call($GLOBALS['Db_'], 'update', 'Regles_Fournisseur', 'regle_id', js_get($cur, 'regle_id'), js_obj(['fournisseur_id' => $fid, 'actif' => true]));
} else {
js_call($GLOBALS['Db_'], 'insert', 'Regles_Fournisseur', js_obj(['regle_id' => js_cf('newId_', 'RGL'), 'portee' => $portee, 'cible_id' => $cible, 'fournisseur_id' => $fid, 'actif' => true]));
}
js_cf('audit_', $s, 'SAVE', 'Regles_Fournisseur', (js_truthy($cur) ? js_get($cur, 'regle_id') : ''), js_obj(['portee' => $portee, 'cible' => $cible, 'fournisseur' => $fid]));
return true;
})]);
}];
