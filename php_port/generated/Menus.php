<?php
// Fichier généré à partir de Menus.gs par outils/php_transpile.cjs — ne pas modifier à la main.
return ['decl' => function () {
$GLOBALS['seuilEcart_'] = new JsFn(function($__this) {
$v = js_cf('Number', js_cf('param_', 'seuil_ecart_sortie_pct', 5));
return ((js_truthy(js_cf('isNaN', $v)) || js_lt($v, 0)) ? 5 : $v);
});
$GLOBALS['r3_'] = new JsFn(function($__this, $n = null) {
return js_div(js_call($GLOBALS['Math'], 'round', js_mul(js_cf('Number', $n), 1000)), 1000);
});
$GLOBALS['puProduit_'] = new JsFn(function($__this, $pos = null, $siteId = null, $produit = null) {
$at = new JsFn(function($__this, $k = null) use ($pos, $produit) {
$x = js_get((js_truthy($__t0 = js_get($pos, $k)) ? $__t0 : js_obj([])), js_get($produit, 'produit_id'));
return ((js_truthy($x) && !js_eq(js_get($x, 'pu'), null)) ? js_cf('Number', js_get($x, 'pu')) : null);
});
$v = (js_truthy($siteId) ? js_callf($at, js_add('SITE|', $siteId)) : null);
if (!js_eq($v, null)) {
return $v;
}
$c = js_callf($at, 'CENTRAL|');
return (!js_eq($c, null) ? $c : js_cf('Number', (js_truthy($__t0 = js_get($produit, 'prix_reference')) ? $__t0 : 0)));
});
}, 'run' => function () {
$GLOBALS['RECETTE_CATEGORIES_'] = js_arr(['Entrée', 'Plat', 'Accompagnement', 'Dessert', 'Petit-déjeuner', 'Boisson', 'Autre']);
$GLOBALS['Recettes_'] = js_obj(['lignes_' => new JsFn(function($__this, $id = null) {
return js_call(js_call($GLOBALS['Db_'], 'all', 'Recettes_Lignes'), 'filter', new JsFn(function($__this, $l = null) use ($id) {
return js_seq(js_get($l, 'recette_id'), $id);
}));
}), 'bootstrap' => new JsFn(function($__this, $s = null) {
js_cf('ensureAttSheets_');
$prods = js_obj([]);
js_call(js_call($GLOBALS['Db_'], 'all', 'Catalogue_Produits'), 'forEach', new JsFn(function($__this, $p = null) use ($prods) {
js_set($prods, js_get($p, 'produit_id'), $p);
}));
$pos = js_call($GLOBALS['Stock_'], 'positions');
$showPrix = js_call($GLOBALS['Auth_'], 'can_', $s, 'VOIR_PRIX_ACHAT', 'view');
$all = js_call($GLOBALS['Db_'], 'all', 'Recettes_Lignes');
$recettes = js_call(js_call(js_call($GLOBALS['Db_'], 'all', 'Recettes'), 'map', new JsFn(function($__this, $r = null) use ($all, $prods, $showPrix, $pos) {
$base = (js_truthy($__t0 = js_cf('Number', js_get($r, 'base_personnes'))) ? $__t0 : 100);
$lignes = js_call(js_call($all, 'filter', new JsFn(function($__this, $l = null) use ($r) {
return js_seq(js_get($l, 'recette_id'), js_get($r, 'recette_id'));
})), 'map', new JsFn(function($__this, $l = null) use ($prods, $base, $showPrix, $pos) {
$pr = (js_truthy($__t0 = js_get($prods, js_get($l, 'produit_id'))) ? $__t0 : js_obj([]));
return js_obj(['produit_id' => js_get($l, 'produit_id'), 'designation' => (js_truthy($__t1 = js_get($pr, 'designation')) ? $__t1 : js_get($l, 'produit_id')), 'unite' => (js_truthy($__t2 = js_get($pr, 'unite')) ? $__t2 : ''), 'quantite' => js_cf('Number', js_get($l, 'quantite')), 'par_personne' => js_cf('r3_', js_div(js_cf('Number', js_get($l, 'quantite')), $base)), 'cout' => (js_truthy($showPrix) ? js_cf('r3_', js_mul(js_div(js_cf('Number', js_get($l, 'quantite')), $base), js_cf('puProduit_', $pos, '', $pr))) : null)]);
}));
return js_obj(['recette_id' => js_get($r, 'recette_id'), 'nom' => js_get($r, 'nom'), 'nom_ar' => js_get($r, 'nom_ar'), 'categorie' => js_get($r, 'categorie'), 'base_personnes' => $base, 'actif' => js_cf('toBool_', js_get($r, 'actif')), 'note' => js_get($r, 'note'), 'lignes' => $lignes, 'cout_personne' => (js_truthy($showPrix) ? js_cf('r3_', js_call($lignes, 'reduce', new JsFn(function($__this, $t = null, $l = null) {
return js_add($t, js_get($l, 'cout'));
}), 0)) : null)]);
})), 'sort', new JsFn(function($__this, $a = null, $b = null) {
return (js_lt(js_cf('String', js_get($a, 'nom')), js_cf('String', js_get($b, 'nom'))) ? (-1) : 1);
}));
return js_obj(['recettes' => $recettes, 'categories' => $GLOBALS['RECETTE_CATEGORIES_'], 'showPrix' => $showPrix, 'canEdit' => js_call($GLOBALS['Auth_'], 'can_', $s, 'RECETTES', 'edit'), 'produits' => js_call(js_call(js_call(js_call($GLOBALS['Object'], 'keys', $prods), 'map', new JsFn(function($__this, $k = null) use ($prods) {
return js_get($prods, $k);
})), 'filter', new JsFn(function($__this, $p = null) {
return js_cf('toBool_', js_get($p, 'actif'));
})), 'map', new JsFn(function($__this, $p = null) {
return js_obj(['produit_id' => js_get($p, 'produit_id'), 'code' => js_get($p, 'code'), 'designation' => js_get($p, 'designation'), 'unite' => js_get($p, 'unite')]);
}))]);
}), 'save' => new JsFn(function($__this, $s = null, $p = null) {
js_cf('ensureAttSheets_');
$nom = js_cf('str_', js_get($p, 'nom'));
if (!js_truthy($nom)) {
js_cf('fail_', 'Le nom du plat est obligatoire.');
}
$base = js_cf('Number', js_get($p, 'base_personnes'));
if (!js_gt($base, 0)) {
js_cf('fail_', 'La base de personnes doit être supérieure à 0.');
}
if (js_truthy(js_call(js_call($GLOBALS['Db_'], 'all', 'Recettes'), 'some', new JsFn(function($__this, $r = null) use ($nom, $p) {
return (js_truthy($__t0 = js_seq(js_call(js_cf('String', js_get($r, 'nom')), 'toLowerCase'), js_call($nom, 'toLowerCase'))) ? !js_seq(js_get($r, 'recette_id'), js_get($p, 'recette_id')) : $__t0);
})))) {
js_cf('fail_', 'Un plat porte déjà ce nom.');
}
$prods = js_obj([]);
js_call(js_call($GLOBALS['Db_'], 'all', 'Catalogue_Produits'), 'forEach', new JsFn(function($__this, $x = null) use ($prods) {
js_set($prods, js_get($x, 'produit_id'), $x);
}));
$vus = js_obj([]);
$lignes = js_call(js_call((js_truthy($__t0 = js_get($p, 'lignes')) ? $__t0 : js_arr([])), 'filter', new JsFn(function($__this, $l = null) {
return js_get($l, 'produit_id');
})), 'map', new JsFn(function($__this, $l = null, $i = null) use ($prods, $vus) {
if ((!js_truthy(js_get($prods, js_get($l, 'produit_id'))) || !js_truthy(js_cf('toBool_', js_get(js_get($prods, js_get($l, 'produit_id')), 'actif'))))) {
js_cf('fail_', js_add(js_add('Ligne ', js_add($i, 1)), ' : produit invalide.'));
}
if (js_truthy(js_get($vus, js_get($l, 'produit_id')))) {
js_cf('fail_', js_add(js_add('« ', js_get(js_get($prods, js_get($l, 'produit_id')), 'designation')), ' » figure deux fois : regroupez les quantités.'));
}
js_set($vus, js_get($l, 'produit_id'), true);
$q = js_cf('Number', js_call(js_cf('String', js_get($l, 'quantite')), 'replace', ',', '.'));
if (!js_gt($q, 0)) {
js_cf('fail_', js_add(js_add('Ligne ', js_add($i, 1)), ' : la quantité doit être supérieure à 0.'));
}
return js_obj(['produit_id' => js_get($l, 'produit_id'), 'quantite' => js_cf('r3_', $q)]);
}));
if (!js_truthy(js_len($lignes))) {
js_cf('fail_', 'Ajoutez au moins un ingrédient.');
}
$categorie = (js_ge(js_call($GLOBALS['RECETTE_CATEGORIES_'], 'indexOf', js_get($p, 'categorie')), 0) ? js_get($p, 'categorie') : 'Plat');
$rec = js_obj(['nom' => $nom, 'nom_ar' => js_cf('str_', js_get($p, 'nom_ar')), 'categorie' => $categorie, 'base_personnes' => $base, 'actif' => !js_seq(js_get($p, 'actif'), false), 'note' => js_cf('str_', js_get($p, 'note')), 'updated_at' => js_cf('now_')]);
$id = js_get($p, 'recette_id');
if (js_truthy($id)) {
if (!js_truthy(js_call($GLOBALS['Db_'], 'update', 'Recettes', 'recette_id', $id, $rec))) {
js_cf('fail_', 'Plat introuvable.');
}
} else {
($id = js_cf('newId_', 'REC'));
js_call($GLOBALS['Db_'], 'insert', 'Recettes', js_call($GLOBALS['Object'], 'assign', js_obj(['recette_id' => $id, 'created_by' => js_get($s, 'user_id')]), $rec));
}
js_call($GLOBALS['Db_'], 'replace', 'Recettes_Lignes', new JsFn(function($__this, $o = null) use (&$id) {
return js_seq(js_get($o, 'recette_id'), $id);
}), js_call($lignes, 'map', new JsFn(function($__this, $l = null) use (&$id) {
return js_obj(['ligne_id' => js_cf('newId_', 'RCL'), 'recette_id' => $id, 'produit_id' => js_get($l, 'produit_id'), 'quantite' => js_get($l, 'quantite')]);
})));
js_cf('audit_', $s, (js_seq($id, js_get($p, 'recette_id')) ? 'UPDATE' : 'CREATE'), 'Recettes', $id, js_obj(['nom' => $nom]));
return $id;
}), 'remove' => new JsFn(function($__this, $s = null, $p = null) {
js_cf('ensureAttSheets_');
$r = js_call($GLOBALS['Db_'], 'find', 'Recettes', new JsFn(function($__this, $x = null) use ($p) {
return js_seq(js_get($x, 'recette_id'), js_get($p, 'recette_id'));
}));
if (!js_truthy($r)) {
js_cf('fail_', 'Plat introuvable.');
}
$utilise = js_call(js_call($GLOBALS['Db_'], 'all', 'Menus_Plats'), 'some', new JsFn(function($__this, $m = null) use ($r) {
return js_seq(js_get($m, 'recette_id'), js_get($r, 'recette_id'));
}));
if (js_truthy($utilise)) {
js_call($GLOBALS['Db_'], 'update', 'Recettes', 'recette_id', js_get($r, 'recette_id'), js_obj(['actif' => false, 'updated_at' => js_cf('now_')]));
js_cf('audit_', $s, 'DISABLE', 'Recettes', js_get($r, 'recette_id'));
return 'desactive';
}
js_call($GLOBALS['Db_'], 'replace', 'Recettes_Lignes', new JsFn(function($__this, $o = null) use ($r) {
return js_seq(js_get($o, 'recette_id'), js_get($r, 'recette_id'));
}), js_arr([]));
js_call($GLOBALS['Db_'], 'replace', 'Recettes', new JsFn(function($__this, $o = null) use ($r) {
return js_seq(js_get($o, 'recette_id'), js_get($r, 'recette_id'));
}), js_arr([]));
js_cf('audit_', $s, 'DELETE', 'Recettes', js_get($r, 'recette_id'));
return 'supprime';
})]);
$GLOBALS['Menus_'] = js_obj(['theorique_' => new JsFn(function($__this, $platIds = null, $personnes = null) {
$out = js_obj([]);
$recettes = js_obj([]);
js_call(js_call($GLOBALS['Db_'], 'all', 'Recettes'), 'forEach', new JsFn(function($__this, $r = null) use ($recettes) {
js_set($recettes, js_get($r, 'recette_id'), $r);
}));
$lignes = js_call($GLOBALS['Db_'], 'all', 'Recettes_Lignes');
js_call($platIds, 'forEach', new JsFn(function($__this, $pid = null) use ($recettes, $lignes, $out, $personnes) {
$r = js_get($recettes, $pid);
if (!js_truthy($r)) {
return null;
}
$base = (js_truthy($__t0 = js_cf('Number', js_get($r, 'base_personnes'))) ? $__t0 : 100);
js_call($lignes, 'forEach', new JsFn(function($__this, $l = null) use ($pid, $out, $base, $personnes) {
if (js_seq(js_get($l, 'recette_id'), $pid)) {
js_set($out, js_get($l, 'produit_id'), js_add((js_truthy($__t0 = js_get($out, js_get($l, 'produit_id'))) ? $__t0 : 0), js_mul(js_div(js_cf('Number', js_get($l, 'quantite')), $base), $personnes)));
}
}));
}));
js_call(js_call($GLOBALS['Object'], 'keys', $out), 'forEach', new JsFn(function($__this, $k = null) use ($out) {
js_set($out, $k, js_cf('r3_', js_get($out, $k)));
}));
return $out;
}), 'menu_' => new JsFn(function($__this, $id = null) {
$m = js_call($GLOBALS['Db_'], 'find', 'Menus', new JsFn(function($__this, $x = null) use ($id) {
return js_seq(js_get($x, 'menu_id'), $id);
}));
if (!js_truthy($m)) {
js_cf('fail_', 'Menu introuvable.');
}
return $m;
}), 'assertSite_' => new JsFn(function($__this, $s = null, $siteId = null) {
if (!js_truthy(js_call($GLOBALS['Db_'], 'find', 'Sites', new JsFn(function($__this, $x = null) use ($siteId) {
return js_seq(js_get($x, 'site_id'), $siteId);
})))) {
js_cf('fail_', 'Site invalide.');
}
js_call($GLOBALS['Auth_'], 'assertSite_', $s, $siteId);
}), 'motifRequis_' => new JsFn(function($__this, $theo = null, $qte = null) {
$seuil = js_cf('seuilEcart_');
return (js_truthy($__t0 = js_gt($qte, 0.0005)) ? js_gt($qte, js_add(js_mul($theo, js_add(1, js_div($seuil, 100))), 0.0005)) : $__t0);
}), 'verifierMotifs_' => new JsFn(function($__this, $lignes = null, $champ = null, $prods = null, $quand = null) {
$self = $__this;
$seuil = js_cf('seuilEcart_');
js_call($lignes, 'forEach', new JsFn(function($__this, $l = null) use ($self, $champ, $prods, $seuil, $quand) {
if ((js_truthy(js_call($self, 'motifRequis_', js_cf('Number', js_get($l, 'qte_theorique')), js_cf('Number', js_get($l, $champ)))) && !js_truthy(js_cf('str_', js_get($l, 'motif'))))) {
$pr = (js_truthy($__t0 = js_get($prods, js_get($l, 'produit_id'))) ? $__t0 : js_obj([]));
js_cf('fail_', js_add(js_add(js_add(js_add(js_add(js_add('« ', (js_truthy($__t1 = js_get($pr, 'designation')) ? $__t1 : js_get($l, 'produit_id'))), ' » dépasse la recette de plus de '), $seuil), ' % : indiquez le motif '), $quand), '.'));
}
}));
}), 'prepares_' => new JsFn(function($__this, $siteId = null, $date = null) {
$par = js_obj([]);
$contrat = js_obj([]);
js_call(js_call($GLOBALS['Db_'], 'all', 'Effectifs_Contrat'), 'forEach', new JsFn(function($__this, $c = null) use ($siteId, $contrat) {
if (js_seq(js_get($c, 'site_id'), $siteId)) {
js_set($contrat, js_get($c, 'repas_type'), js_add((js_truthy($__t0 = js_get($contrat, js_get($c, 'repas_type'))) ? $__t0 : 0), js_cf('Number', (js_truthy($__t1 = js_get($c, 'effectif')) ? $__t1 : 0))));
}
}));
js_call(js_call($GLOBALS['Db_'], 'all', 'Effectifs_Journaliers'), 'forEach', new JsFn(function($__this, $e = null) use ($siteId, $date, $par) {
if ((!js_seq(js_get($e, 'site_id'), $siteId) || !js_seq(js_call(js_cf('String', js_get($e, 'date')), 'slice', 0, 10), $date))) {
return null;
}
$v = ((!js_seq(js_get($e, 'prepares'), '') && !js_eq(js_get($e, 'prepares'), null)) ? js_cf('Number', js_get($e, 'prepares')) : ((!js_seq(js_get($e, 'prevus'), '') && !js_eq(js_get($e, 'prevus'), null)) ? js_cf('Number', js_get($e, 'prevus')) : null));
if (!js_eq($v, null)) {
js_set($par, js_get($e, 'repas_type'), js_add((js_truthy($__t0 = js_get($par, js_get($e, 'repas_type'))) ? $__t0 : 0), $v));
}
}));
js_call(js_call($GLOBALS['Object'], 'keys', $contrat), 'forEach', new JsFn(function($__this, $k = null) use ($par, $contrat) {
if (js_eq(js_get($par, $k), null)) {
js_set($par, $k, js_get($contrat, $k));
}
}));
return $par;
}), 'day' => new JsFn(function($__this, $s = null, $p = null) {
js_cf('ensureAttSheets_');
$siteId = js_cf('pickSite_', $s, $p);
$date = js_cf('pickDate_', $p);
$site = js_call($GLOBALS['Db_'], 'find', 'Sites', new JsFn(function($__this, $x = null) use ($siteId) {
return js_seq(js_get($x, 'site_id'), $siteId);
}));
$prods = js_obj([]);
js_call(js_call($GLOBALS['Db_'], 'all', 'Catalogue_Produits'), 'forEach', new JsFn(function($__this, $x = null) use ($prods) {
js_set($prods, js_get($x, 'produit_id'), $x);
}));
$pos = js_call($GLOBALS['Stock_'], 'positions');
$showPrix = (js_truthy($__t0 = (js_truthy($__t1 = js_call($GLOBALS['Auth_'], 'can_', $s, 'VOIR_PRIX_ACHAT', 'view')) ? $__t1 : js_call($GLOBALS['Auth_'], 'can_', $s, 'VOIR_FINANCES', 'view'))) ? $__t0 : js_call($GLOBALS['Auth_'], 'can_', $s, 'MENUS', 'edit'));
$recettes = js_obj([]);
js_call(js_call($GLOBALS['Db_'], 'all', 'Recettes'), 'forEach', new JsFn(function($__this, $r = null) use ($recettes) {
js_set($recettes, js_get($r, 'recette_id'), $r);
}));
$users = js_call($GLOBALS['Db_'], 'all', 'Users');
$plats = js_call($GLOBALS['Db_'], 'all', 'Menus_Plats');
$lignes = js_call($GLOBALS['Db_'], 'all', 'Menus_Lignes');
$bal = js_call($GLOBALS['Stock_'], 'balance', 'SITE', $siteId);
$menus = js_call(js_call(js_call($GLOBALS['Db_'], 'all', 'Menus'), 'filter', new JsFn(function($__this, $m = null) use ($siteId, $date) {
return (js_truthy($__t0 = js_seq(js_get($m, 'site_id'), $siteId)) ? js_seq(js_call(js_cf('String', js_get($m, 'date')), 'slice', 0, 10), $date) : $__t0);
})), 'map', new JsFn(function($__this, $m = null) use ($lignes, $prods, $pos, $siteId, $bal, $showPrix, $users, $plats) {
$ls = js_call(js_call($lignes, 'filter', new JsFn(function($__this, $l = null) use ($m) {
return js_seq(js_get($l, 'menu_id'), js_get($m, 'menu_id'));
})), 'map', new JsFn(function($__this, $l = null) use ($prods, $m, $pos, $siteId, $bal, $showPrix) {
$pr = (js_truthy($__t0 = js_get($prods, js_get($l, 'produit_id'))) ? $__t0 : js_obj([]));
$pu = ((js_seq(js_get($m, 'statut'), 'SORTI') && !js_seq(js_get($l, 'pu'), '')) ? js_cf('Number', js_get($l, 'pu')) : js_cf('puProduit_', $pos, $siteId, $pr));
$qte = (js_seq(js_get($m, 'statut'), 'SORTI') ? js_cf('Number', js_get($l, 'qte_sortie')) : js_cf('Number', js_get($l, 'qte_demandee')));
return js_obj(['produit_id' => js_get($l, 'produit_id'), 'designation' => (js_truthy($__t1 = js_get($pr, 'designation')) ? $__t1 : js_get($l, 'produit_id')), 'unite' => (js_truthy($__t2 = js_get($pr, 'unite')) ? $__t2 : ''), 'qte_theorique' => js_cf('Number', js_get($l, 'qte_theorique')), 'qte_demandee' => js_cf('Number', js_get($l, 'qte_demandee')), 'qte_sortie' => (js_seq(js_get($l, 'qte_sortie'), '') ? '' : js_cf('Number', js_get($l, 'qte_sortie'))), 'motif' => js_get($l, 'motif'), 'stock' => js_cf('r3_', (js_truthy($__t3 = js_get($bal, js_get($l, 'produit_id'))) ? $__t3 : 0)), 'pu' => (js_truthy($showPrix) ? js_cf('r3_', $pu) : ''), 'montant' => (js_truthy($showPrix) ? js_cf('r3_', js_mul($qte, $pu)) : '')]);
}));
$total = js_call($ls, 'reduce', new JsFn(function($__this, $t = null, $l = null) {
return js_add($t, (js_truthy($__t0 = js_cf('Number', js_get($l, 'montant'))) ? $__t0 : 0));
}), 0);
$n = (js_truthy($__t0 = js_cf('Number', js_get($m, 'personnes'))) ? $__t0 : 0);
return js_obj(['menu_id' => js_get($m, 'menu_id'), 'numero' => js_get($m, 'numero'), 'repas_type' => js_get($m, 'repas_type'), 'personnes' => $n, 'statut' => js_get($m, 'statut'), 'cree_par_nom' => js_cf('userName_', $users, js_get($m, 'cree_par')), 'signe_par_nom' => js_cf('userName_', $users, js_get($m, 'signe_par')), 'date_signature' => js_get($m, 'date_signature'), 'signe_nom' => (js_truthy($__t1 = js_get($m, 'signe_nom')) ? $__t1 : js_cf('userName_', $users, js_get($m, 'signe_par'))), 'signe_poste' => (js_truthy($__t2 = js_get($m, 'signe_poste')) ? $__t2 : ''), 'sorti_nom' => (js_truthy($__t3 = js_get($m, 'sorti_nom')) ? $__t3 : js_cf('userName_', $users, js_get($m, 'sorti_par'))), 'sorti_poste' => (js_truthy($__t4 = js_get($m, 'sorti_poste')) ? $__t4 : ''), 'sorti_par_nom' => js_cf('userName_', $users, js_get($m, 'sorti_par')), 'date_sortie' => js_get($m, 'date_sortie'), 'plat_ids' => js_call(js_call($plats, 'filter', new JsFn(function($__this, $x = null) use ($m) {
return js_seq(js_get($x, 'menu_id'), js_get($m, 'menu_id'));
})), 'map', new JsFn(function($__this, $x = null) {
return js_get($x, 'recette_id');
})), 'lignes' => $ls, 'cout_total' => (js_truthy($showPrix) ? js_cf('r3_', $total) : null), 'cout_personne' => ((js_truthy($showPrix) && js_gt($n, 0)) ? js_cf('r3_', js_div($total, $n)) : null)]);
}));
$actifs = js_call(js_call(js_call(js_call($GLOBALS['Db_'], 'all', 'Recettes'), 'filter', new JsFn(function($__this, $r = null) {
return js_cf('toBool_', js_get($r, 'actif'));
})), 'map', new JsFn(function($__this, $r = null) {
return js_obj(['recette_id' => js_get($r, 'recette_id'), 'nom' => js_get($r, 'nom'), 'nom_ar' => js_get($r, 'nom_ar'), 'categorie' => js_get($r, 'categorie'), 'base_personnes' => (js_truthy($__t0 = js_cf('Number', js_get($r, 'base_personnes'))) ? $__t0 : 100)]);
})), 'sort', new JsFn(function($__this, $a = null, $b = null) {
return (js_lt(js_cf('String', js_get($a, 'nom')), js_cf('String', js_get($b, 'nom'))) ? (-1) : 1);
}));
$coutJour = js_call($menus, 'reduce', new JsFn(function($__this, $t = null, $m = null) {
return js_add($t, (js_truthy($__t0 = js_get($m, 'cout_personne')) ? $__t0 : 0));
}), 0);
return js_obj(['site_id' => $siteId, 'site_nom' => js_get($site, 'nom'), 'client_nom' => js_call($GLOBALS['Clients_'], 'label_', $siteId), 'sites' => js_cf('siteList_', $s), 'date' => $date, 'repas' => js_call(js_call(js_call(js_call($GLOBALS['Db_'], 'all', 'Types_Repas'), 'filter', new JsFn(function($__this, $x = null) {
return js_cf('toBool_', js_get($x, 'actif'));
})), 'sort', new JsFn(function($__this, $a = null, $b = null) {
return js_sub(js_get($a, 'ordre'), js_get($b, 'ordre'));
})), 'map', new JsFn(function($__this, $r = null) {
return js_obj(['code' => js_get($r, 'code'), 'libelle' => js_get($r, 'libelle')]);
})), 'produits' => js_call(js_call(js_call(js_call($GLOBALS['Object'], 'keys', $prods), 'map', new JsFn(function($__this, $k = null) use ($prods) {
return js_get($prods, $k);
})), 'filter', new JsFn(function($__this, $x = null) {
return js_cf('toBool_', js_get($x, 'actif'));
})), 'map', new JsFn(function($__this, $x = null) {
return js_obj(['produit_id' => js_get($x, 'produit_id'), 'code' => js_get($x, 'code'), 'designation' => js_get($x, 'designation'), 'unite' => js_get($x, 'unite')]);
})), 'recettes' => $actifs, 'categories' => $GLOBALS['RECETTE_CATEGORIES_'], 'prepares' => js_call($__this, 'prepares_', $siteId, $date), 'menus' => $menus, 'showPrix' => $showPrix, 'seuil_ecart' => js_cf('seuilEcart_'), 'cout_jour_personne' => (js_truthy($showPrix) ? js_cf('r3_', $coutJour) : null), 'objectif_prj' => js_cf('objectifSite_', $site), 'sceaux' => js_call($GLOBALS['ESign_'], 'tous', 'menu'), 'signataires' => js_call($GLOBALS['Signataires_'], 'liste', $s, $siteId), 'canEdit' => js_call($GLOBALS['Auth_'], 'can_', $s, 'MENUS', 'edit'), 'canSortir' => js_call($GLOBALS['Auth_'], 'can_', $s, 'PORTAIL_SORTIES', 'edit')]);
}), 'semaine' => new JsFn(function($__this, $s = null, $p = null) {
js_cf('ensureAttSheets_');
$siteId = js_cf('pickSite_', $s, $p);
$lundi = js_cf('lundiDe_', js_cf('pickDate_', $p));
$fin = js_cf('addDaysStr_', $lundi, 6);
$recettes = js_obj([]);
js_call(js_call($GLOBALS['Db_'], 'all', 'Recettes'), 'forEach', new JsFn(function($__this, $r = null) use ($recettes) {
js_set($recettes, js_get($r, 'recette_id'), js_get($r, 'nom'));
}));
$platsDe = js_obj([]);
js_call(js_call($GLOBALS['Db_'], 'all', 'Menus_Plats'), 'forEach', new JsFn(function($__this, $x = null) use ($platsDe, $recettes) {
js_call(js_set($platsDe, js_get($x, 'menu_id'), (js_truthy($__t0 = js_get($platsDe, js_get($x, 'menu_id'))) ? $__t0 : js_arr([]))), 'push', (js_truthy($__t1 = js_get($recettes, js_get($x, 'recette_id'))) ? $__t1 : 'Plat désactivé'));
}));
$menus = js_obj([]);
js_call(js_call($GLOBALS['Db_'], 'all', 'Menus'), 'forEach', new JsFn(function($__this, $m = null) use ($siteId, $lundi, $fin, $menus) {
$d = js_call(js_cf('String', js_get($m, 'date')), 'slice', 0, 10);
if (((js_seq(js_get($m, 'site_id'), $siteId) && js_ge($d, $lundi)) && js_le($d, $fin))) {
js_set($menus, js_add(js_add($d, '|'), js_get($m, 'repas_type')), $m);
}
}));
$repas = js_call(js_call(js_call($GLOBALS['Db_'], 'all', 'Types_Repas'), 'filter', new JsFn(function($__this, $x = null) {
return js_cf('toBool_', js_get($x, 'actif'));
})), 'sort', new JsFn(function($__this, $a = null, $b = null) {
return js_sub(js_get($a, 'ordre'), js_get($b, 'ordre'));
}));
$self = $__this;
$jours = js_arr([]);
$utiles = js_obj([]);
for ($d = $lundi; js_le($d, $fin); ($d = js_cf('addDaysStr_', $d, 1))) {
$pre = js_call($self, 'prepares_', $siteId, $d);
js_call($jours, 'push', js_obj(['date' => $d, 'repas' => js_call($repas, 'map', new JsFn(function($__this, $r = null) use ($menus, &$d, $pre, $utiles, $platsDe) {
$m = js_get($menus, js_add(js_add($d, '|'), js_get($r, 'code')));
if ((js_truthy($m) || js_truthy(js_get($pre, js_get($r, 'code'))))) {
js_set($utiles, js_get($r, 'code'), true);
}
return js_obj(['code' => js_get($r, 'code'), 'effectif' => (js_truthy($__t0 = js_get($pre, js_get($r, 'code'))) ? $__t0 : 0), 'menu' => (js_truthy($m) ? js_obj(['menu_id' => js_get($m, 'menu_id'), 'statut' => js_get($m, 'statut'), 'personnes' => js_cf('Number', js_get($m, 'personnes')), 'numero' => js_get($m, 'numero'), 'plats' => (js_truthy($__t1 = js_get($platsDe, js_get($m, 'menu_id'))) ? $__t1 : js_arr([]))]) : null)]);
}))]));
}
$liste = js_call(js_call($GLOBALS['Object'], 'keys', $menus), 'map', new JsFn(function($__this, $k = null) use ($menus) {
return js_get($menus, $k);
}));
return js_obj(['site_id' => $siteId, 'site_nom' => js_get((js_truthy($__t0 = js_call($GLOBALS['Db_'], 'find', 'Sites', new JsFn(function($__this, $x = null) use ($siteId) {
return js_seq(js_get($x, 'site_id'), $siteId);
}))) ? $__t0 : js_obj([])), 'nom'), 'sites' => js_cf('siteList_', $s), 'lundi' => $lundi, 'fin' => $fin, 'repas' => js_call(js_call($repas, 'filter', new JsFn(function($__this, $r = null) use ($utiles) {
return js_get($utiles, js_get($r, 'code'));
})), 'map', new JsFn(function($__this, $r = null) {
return js_obj(['code' => js_get($r, 'code'), 'libelle' => js_get($r, 'libelle')]);
})), 'jours' => $jours, 'resume' => js_obj(['menus' => js_len($liste), 'brouillons' => js_len(js_call($liste, 'filter', new JsFn(function($__this, $m = null) {
return js_seq(js_get($m, 'statut'), 'BROUILLON');
}))), 'signes' => js_len(js_call($liste, 'filter', new JsFn(function($__this, $m = null) {
return js_seq(js_get($m, 'statut'), 'SIGNE');
}))), 'sortis' => js_len(js_call($liste, 'filter', new JsFn(function($__this, $m = null) {
return js_seq(js_get($m, 'statut'), 'SORTI');
})))]), 'canEdit' => js_call($GLOBALS['Auth_'], 'can_', $s, 'MENUS', 'edit')]);
}), 'copierSemaine' => new JsFn(function($__this, $s = null, $p = null) {
js_cf('ensureAttSheets_');
$siteId = js_cf('str_', js_get($p, 'site_id'));
js_call($__this, 'assertSite_', $s, $siteId);
if ((!js_truthy(js_cf('isDate_', js_get($p, 'from'))) || !js_truthy(js_cf('isDate_', js_get($p, 'to'))))) {
js_cf('fail_', 'Dates invalides.');
}
$src = js_cf('lundiDe_', js_get($p, 'from'));
$dst = js_cf('lundiDe_', js_get($p, 'to'));
if (js_seq($src, $dst)) {
js_cf('fail_', 'La semaine source et la semaine cible sont identiques.');
}
$decal = js_call($GLOBALS['Math'], 'round', js_div(js_sub(js_new('Date', [js_add($dst, 'T12:00:00')]), js_new('Date', [js_add($src, 'T12:00:00')])), 86400000));
$sourceMenus = js_call(js_call($GLOBALS['Db_'], 'all', 'Menus'), 'filter', new JsFn(function($__this, $m = null) use ($siteId, $src) {
$d = js_call(js_cf('String', js_get($m, 'date')), 'slice', 0, 10);
return (js_truthy($__t0 = (js_truthy($__t1 = js_seq(js_get($m, 'site_id'), $siteId)) ? js_ge($d, $src) : $__t1)) ? js_le($d, js_cf('addDaysStr_', $src, 6)) : $__t0);
}));
if (!js_truthy(js_len($sourceMenus))) {
js_cf('fail_', 'La semaine source ne contient aucun menu.');
}
$platsDe = js_obj([]);
js_call(js_call($GLOBALS['Db_'], 'all', 'Menus_Plats'), 'forEach', new JsFn(function($__this, $x = null) use ($platsDe) {
js_call(js_set($platsDe, js_get($x, 'menu_id'), (js_truthy($__t0 = js_get($platsDe, js_get($x, 'menu_id'))) ? $__t0 : js_arr([]))), 'push', js_get($x, 'recette_id'));
}));
$actifs = js_obj([]);
js_call(js_call($GLOBALS['Db_'], 'all', 'Recettes'), 'forEach', new JsFn(function($__this, $r = null) use ($actifs) {
if (js_truthy(js_cf('toBool_', js_get($r, 'actif')))) {
js_set($actifs, js_get($r, 'recette_id'), true);
}
}));
$crees = 0;
$ignores = 0;
js_call($sourceMenus, 'forEach', new JsFn(function($__this, $m = null) use ($decal, $platsDe, $actifs, $siteId, &$ignores, $s, &$crees) {
$cible = js_cf('addDaysStr_', js_call(js_cf('String', js_get($m, 'date')), 'slice', 0, 10), $decal);
$plats = js_call((js_truthy($__t0 = js_get($platsDe, js_get($m, 'menu_id'))) ? $__t0 : js_arr([])), 'filter', new JsFn(function($__this, $id = null) use ($actifs) {
return js_get($actifs, $id);
}));
$existe = js_call($GLOBALS['Db_'], 'find', 'Menus', new JsFn(function($__this, $x = null) use ($siteId, $cible, $m) {
return (js_truthy($__t0 = (js_truthy($__t1 = js_seq(js_get($x, 'site_id'), $siteId)) ? js_seq(js_call(js_cf('String', js_get($x, 'date')), 'slice', 0, 10), $cible) : $__t1)) ? js_seq(js_get($x, 'repas_type'), js_get($m, 'repas_type')) : $__t0);
}));
if ((js_truthy($existe) || !js_truthy(js_len($plats)))) {
($ignores++);
return null;
}
$eff = (js_truthy($__t1 = js_get(js_call($GLOBALS['Menus_'], 'prepares_', $siteId, $cible), js_get($m, 'repas_type'))) ? $__t1 : js_cf('Number', js_get($m, 'personnes')));
js_call($GLOBALS['Menus_'], 'save', $s, js_obj(['site_id' => $siteId, 'date' => $cible, 'repas_type' => js_get($m, 'repas_type'), 'personnes' => $eff, 'plat_ids' => $plats]));
($crees++);
}));
js_cf('audit_', $s, 'COPY', 'Menus', '', js_obj(['site' => $siteId, 'de' => $src, 'vers' => $dst, 'crees' => $crees]));
return js_obj(['crees' => $crees, 'ignores' => $ignores]);
}), 'save' => new JsFn(function($__this, $s = null, $p = null) {
js_cf('ensureAttSheets_');
$siteId = js_cf('str_', js_get($p, 'site_id'));
$date = js_cf('str_', js_get($p, 'date'));
$repas = js_cf('str_', js_get($p, 'repas_type'));
js_call($__this, 'assertSite_', $s, $siteId);
if (!js_truthy(js_cf('isDate_', $date))) {
js_cf('fail_', 'Date invalide.');
}
if (!js_truthy(js_call($GLOBALS['Db_'], 'find', 'Types_Repas', new JsFn(function($__this, $x = null) use ($repas) {
return (js_truthy($__t0 = js_seq(js_get($x, 'code'), $repas)) ? js_cf('toBool_', js_get($x, 'actif')) : $__t0);
})))) {
js_cf('fail_', 'Repas invalide.');
}
$personnes = js_call($GLOBALS['Math'], 'round', js_cf('Number', js_get($p, 'personnes')));
if (!js_gt($personnes, 0)) {
js_cf('fail_', 'Indiquez le nombre de personnes.');
}
$platIds = js_call((js_truthy($__t0 = js_get($p, 'plat_ids')) ? $__t0 : js_arr([])), 'filter', new JsFn(function($__this, $id = null, $i = null, $a = null) {
return js_seq(js_call($a, 'indexOf', $id), $i);
}));
$recettes = js_obj([]);
js_call(js_call($GLOBALS['Db_'], 'all', 'Recettes'), 'forEach', new JsFn(function($__this, $r = null) use ($recettes) {
js_set($recettes, js_get($r, 'recette_id'), $r);
}));
js_call($platIds, 'forEach', new JsFn(function($__this, $id = null) use ($recettes) {
if ((!js_truthy(js_get($recettes, $id)) || !js_truthy(js_cf('toBool_', js_get(js_get($recettes, $id), 'actif'))))) {
js_cf('fail_', 'Un des plats choisis n\'existe plus ou est désactivé.');
}
}));
$m = (js_truthy(js_get($p, 'menu_id')) ? js_call($__this, 'menu_', js_get($p, 'menu_id')) : js_call($GLOBALS['Db_'], 'find', 'Menus', new JsFn(function($__this, $x = null) use ($siteId, $date, $repas) {
return (js_truthy($__t0 = (js_truthy($__t1 = js_seq(js_get($x, 'site_id'), $siteId)) ? js_seq(js_call(js_cf('String', js_get($x, 'date')), 'slice', 0, 10), $date) : $__t1)) ? js_seq(js_get($x, 'repas_type'), $repas) : $__t0);
})));
if ((js_truthy($m) && !js_seq(js_get($m, 'statut'), 'BROUILLON'))) {
js_cf('fail_', js_add('Ce menu est déjà ', (js_seq(js_get($m, 'statut'), 'SIGNE') ? 'signé : rouvrez-le pour le modifier.' : 'sorti du stock.')));
}
if ((!js_truthy(js_len($platIds)) && !js_truthy(js_len((js_truthy($__t1 = js_get($p, 'lignes')) ? $__t1 : js_arr([])))))) {
js_cf('fail_', 'Choisissez au moins un plat.');
}
$theo = js_call($__this, 'theorique_', $platIds, $personnes);
$prods = js_obj([]);
js_call(js_call($GLOBALS['Db_'], 'all', 'Catalogue_Produits'), 'forEach', new JsFn(function($__this, $x = null) use ($prods) {
js_set($prods, js_get($x, 'produit_id'), $x);
}));
$dem = js_obj([]);
$motifs = js_obj([]);
if (js_truthy(js_call($GLOBALS['Array'], 'isArray', js_get($p, 'lignes')))) {
js_call(js_get($p, 'lignes'), 'forEach', new JsFn(function($__this, $l = null) use ($prods, $dem, $motifs) {
if ((!js_truthy(js_get($prods, js_get($l, 'produit_id'))) || !js_truthy(js_cf('toBool_', js_get(js_get($prods, js_get($l, 'produit_id')), 'actif'))))) {
js_cf('fail_', 'Produit invalide dans le bon de sortie.');
}
$q = js_cf('Number', js_call(js_cf('String', js_get($l, 'qte_demandee')), 'replace', ',', '.'));
if ((js_truthy(js_cf('isNaN', $q)) || js_lt($q, 0))) {
js_cf('fail_', js_add(js_add('Quantité invalide pour « ', js_get(js_get($prods, js_get($l, 'produit_id')), 'designation')), ' ».'));
}
js_set($dem, js_get($l, 'produit_id'), js_cf('r3_', $q));
js_set($motifs, js_get($l, 'produit_id'), js_cf('str_', js_get($l, 'motif')));
}));
}
$ids = js_obj([]);
js_call(js_call($GLOBALS['Object'], 'keys', $theo), 'forEach', new JsFn(function($__this, $k = null) use ($ids) {
js_set($ids, $k, true);
}));
js_call(js_call($GLOBALS['Object'], 'keys', $dem), 'forEach', new JsFn(function($__this, $k = null) use ($ids) {
js_set($ids, $k, true);
}));
$head = js_obj(['site_id' => $siteId, 'date' => $date, 'repas_type' => $repas, 'personnes' => $personnes, 'updated_at' => js_cf('now_')]);
if (js_truthy($m)) {
js_call($GLOBALS['Db_'], 'update', 'Menus', 'menu_id', js_get($m, 'menu_id'), $head);
} else {
($m = js_call($GLOBALS['Object'], 'assign', js_obj(['menu_id' => js_cf('newId_', 'MNU'), 'numero' => '', 'statut' => 'BROUILLON', 'cree_par' => js_get($s, 'user_id'), 'date_creation' => js_cf('now_'), 'signe_par' => '', 'date_signature' => '', 'sorti_par' => '', 'date_sortie' => '']), $head));
js_call($GLOBALS['Db_'], 'insert', 'Menus', $m);
}
$id = js_get($m, 'menu_id');
js_call($GLOBALS['Db_'], 'replace', 'Menus_Plats', new JsFn(function($__this, $o = null) use ($id) {
return js_seq(js_get($o, 'menu_id'), $id);
}), js_call($platIds, 'map', new JsFn(function($__this, $pid = null) use ($id) {
return js_obj(['id' => js_cf('newId_', 'MNP'), 'menu_id' => $id, 'recette_id' => $pid]);
})));
js_call($GLOBALS['Db_'], 'replace', 'Menus_Lignes', new JsFn(function($__this, $o = null) use ($id) {
return js_seq(js_get($o, 'menu_id'), $id);
}), js_call(js_call($GLOBALS['Object'], 'keys', $ids), 'map', new JsFn(function($__this, $pid = null) use ($theo, $id, $dem, $motifs) {
$t = (js_truthy($__t0 = js_get($theo, $pid)) ? $__t0 : 0);
return js_obj(['ligne_id' => js_cf('newId_', 'MNL'), 'menu_id' => $id, 'produit_id' => $pid, 'qte_theorique' => $t, 'qte_demandee' => (!js_eq(js_get($dem, $pid), null) ? js_get($dem, $pid) : $t), 'qte_sortie' => '', 'pu' => '', 'motif' => (js_truthy($__t1 = js_get($motifs, $pid)) ? $__t1 : '')]);
})));
js_cf('audit_', $s, 'SAVE', 'Menus', $id, js_obj(['site' => $siteId, 'date' => $date, 'repas' => $repas, 'personnes' => $personnes]));
return js_call($__this, 'day', $s, js_obj(['site_id' => $siteId, 'date' => $date]));
}), 'sign' => new JsFn(function($__this, $s = null, $p = null) {
js_cf('ensureAttSheets_');
$m = js_call($__this, 'menu_', js_get($p, 'menu_id'));
js_call($__this, 'assertSite_', $s, js_get($m, 'site_id'));
if (!js_seq(js_get($m, 'statut'), 'BROUILLON')) {
js_cf('fail_', 'Ce bon est déjà signé ou sorti.');
}
$ls = js_call(js_call($GLOBALS['Db_'], 'all', 'Menus_Lignes'), 'filter', new JsFn(function($__this, $l = null) use ($m) {
return js_seq(js_get($l, 'menu_id'), js_get($m, 'menu_id'));
}));
if (!js_truthy(js_call($ls, 'some', new JsFn(function($__this, $l = null) {
return js_gt(js_cf('Number', js_get($l, 'qte_demandee')), 0);
})))) {
js_cf('fail_', 'Le bon de sortie est vide.');
}
$prods = js_obj([]);
js_call(js_call($GLOBALS['Db_'], 'all', 'Catalogue_Produits'), 'forEach', new JsFn(function($__this, $x = null) use ($prods) {
js_set($prods, js_get($x, 'produit_id'), $x);
}));
js_call($__this, 'verifierMotifs_', $ls, 'qte_demandee', $prods, 'avant de signer');
$dem = js_call($GLOBALS['ESign_'], 'exiger', $s, $p, js_get($m, 'site_id'), 'signe_nom', 'signe_poste', 'le demandeur qui signe le bon');
$numero = (js_truthy($__t0 = js_get($m, 'numero')) ? $__t0 : js_cf('numeroAnnuel_', 'BS', js_call($GLOBALS['Db_'], 'all', 'Menus')));
js_call($GLOBALS['Db_'], 'update', 'Menus', 'menu_id', js_get($m, 'menu_id'), js_obj(['statut' => 'SIGNE', 'numero' => $numero, 'signe_par' => js_get($s, 'user_id'), 'signe_nom' => js_get($dem, 'nom'), 'signe_poste' => js_get($dem, 'poste'), 'date_signature' => js_cf('now_'), 'updated_at' => js_cf('now_')]));
js_call($GLOBALS['ESign_'], 'sceller', $s, $dem, 'menu', js_get($m, 'menu_id'), 'demandeur');
js_cf('audit_', $s, 'SIGN', 'Menus', js_get($m, 'menu_id'), js_obj(['numero' => $numero]));
return js_call($__this, 'day', $s, js_obj(['site_id' => js_get($m, 'site_id'), 'date' => js_call(js_cf('String', js_get($m, 'date')), 'slice', 0, 10)]));
}), 'reopen' => new JsFn(function($__this, $s = null, $p = null) {
js_cf('ensureAttSheets_');
$m = js_call($__this, 'menu_', js_get($p, 'menu_id'));
js_call($__this, 'assertSite_', $s, js_get($m, 'site_id'));
if (!js_seq(js_get($m, 'statut'), 'SIGNE')) {
js_cf('fail_', (js_seq(js_get($m, 'statut'), 'SORTI') ? 'La sortie de stock est faite : ce bon ne peut plus être rouvert.' : 'Ce bon n\'est pas signé.'));
}
js_call($GLOBALS['Db_'], 'update', 'Menus', 'menu_id', js_get($m, 'menu_id'), js_obj(['statut' => 'BROUILLON', 'signe_par' => '', 'signe_nom' => '', 'signe_poste' => '', 'date_signature' => '', 'updated_at' => js_cf('now_')]));
js_cf('audit_', $s, 'REOPEN', 'Menus', js_get($m, 'menu_id'));
return js_call($__this, 'day', $s, js_obj(['site_id' => js_get($m, 'site_id'), 'date' => js_call(js_cf('String', js_get($m, 'date')), 'slice', 0, 10)]));
}), 'remove' => new JsFn(function($__this, $s = null, $p = null) {
js_cf('ensureAttSheets_');
$m = js_call($__this, 'menu_', js_get($p, 'menu_id'));
js_call($__this, 'assertSite_', $s, js_get($m, 'site_id'));
if (!js_seq(js_get($m, 'statut'), 'BROUILLON')) {
js_cf('fail_', 'Seul un menu au brouillon peut être supprimé.');
}
js_call(js_arr(['Menus_Plats', 'Menus_Lignes']), 'forEach', new JsFn(function($__this, $n = null) use ($m) {
js_call($GLOBALS['Db_'], 'replace', $n, new JsFn(function($__this, $o = null) use ($m) {
return js_seq(js_get($o, 'menu_id'), js_get($m, 'menu_id'));
}), js_arr([]));
}));
js_call($GLOBALS['Db_'], 'replace', 'Menus', new JsFn(function($__this, $o = null) use ($m) {
return js_seq(js_get($o, 'menu_id'), js_get($m, 'menu_id'));
}), js_arr([]));
js_cf('audit_', $s, 'DELETE', 'Menus', js_get($m, 'menu_id'));
return js_call($__this, 'day', $s, js_obj(['site_id' => js_get($m, 'site_id'), 'date' => js_call(js_cf('String', js_get($m, 'date')), 'slice', 0, 10)]));
}), 'sortir' => new JsFn(function($__this, $s = null, $p = null) {
js_cf('ensureAttSheets_');
$m = js_call($__this, 'menu_', js_get($p, 'menu_id'));
js_call($__this, 'assertSite_', $s, js_get($m, 'site_id'));
if (!js_seq(js_get($m, 'statut'), 'SIGNE')) {
js_cf('fail_', (js_seq(js_get($m, 'statut'), 'SORTI') ? 'La sortie est déjà faite.' : 'Le bon doit d\'abord être signé par le chef.'));
}
$date = js_call(js_cf('String', js_get($m, 'date')), 'slice', 0, 10);
if (js_gt($date, js_cf('today_'))) {
js_cf('fail_', 'La sortie ne peut pas être faite avant la date du repas.');
}
$mag = js_call($GLOBALS['ESign_'], 'exiger', $s, $p, js_get($m, 'site_id'), 'sorti_nom', 'sorti_poste', 'le magasinier qui valide la sortie');
$ls = js_call(js_call($GLOBALS['Db_'], 'all', 'Menus_Lignes'), 'filter', new JsFn(function($__this, $l = null) use ($m) {
return js_seq(js_get($l, 'menu_id'), js_get($m, 'menu_id'));
}));
$saisie = js_obj([]);
js_call((js_truthy($__t0 = js_get($p, 'lignes')) ? $__t0 : js_arr([])), 'forEach', new JsFn(function($__this, $l = null) use ($saisie) {
js_set($saisie, js_get($l, 'produit_id'), $l);
}));
$prods = js_obj([]);
js_call(js_call($GLOBALS['Db_'], 'all', 'Catalogue_Produits'), 'forEach', new JsFn(function($__this, $x = null) use ($prods) {
js_set($prods, js_get($x, 'produit_id'), $x);
}));
$pos = js_call($GLOBALS['Stock_'], 'positions');
$bal = js_call($GLOBALS['Stock_'], 'balance', 'SITE', js_get($m, 'site_id'));
$finales = js_call($ls, 'map', new JsFn(function($__this, $l = null) use ($saisie, $prods) {
$x = (js_truthy($__t0 = js_get($saisie, js_get($l, 'produit_id'))) ? $__t0 : js_obj([]));
$q = ((js_seq(js_get($x, 'qte_sortie'), null) || js_seq(js_get($x, 'qte_sortie'), '')) ? js_cf('Number', js_get($l, 'qte_demandee')) : js_cf('Number', js_call(js_cf('String', js_get($x, 'qte_sortie')), 'replace', ',', '.')));
if ((js_truthy(js_cf('isNaN', $q)) || js_lt($q, 0))) {
js_cf('fail_', js_add(js_add('Quantité invalide pour « ', (js_truthy($__t1 = js_get((js_truthy($__t2 = js_get($prods, js_get($l, 'produit_id'))) ? $__t2 : js_obj([])), 'designation')) ? $__t1 : js_get($l, 'produit_id'))), ' ».'));
}
return js_call($GLOBALS['Object'], 'assign', js_obj([]), $l, js_obj(['qte_sortie' => js_cf('r3_', $q), 'motif' => (!js_seq(js_get($x, 'motif'), null) ? js_cf('str_', js_get($x, 'motif')) : js_get($l, 'motif'))]));
}));
js_call($__this, 'verifierMotifs_', $finales, 'qte_sortie', $prods, 'pour valider la sortie');
js_call($finales, 'forEach', new JsFn(function($__this, $l = null) use ($bal, $prods) {
$dispo = js_cf('r3_', (js_truthy($__t0 = js_get($bal, js_get($l, 'produit_id'))) ? $__t0 : 0));
$pr = (js_truthy($__t1 = js_get($prods, js_get($l, 'produit_id'))) ? $__t1 : js_obj([]));
if (js_gt(js_get($l, 'qte_sortie'), js_add($dispo, 0.0005))) {
js_cf('fail_', js_add(js_add(js_add(js_add(js_add(js_add('Stock insuffisant pour « ', (js_truthy($__t2 = js_get($pr, 'designation')) ? $__t2 : js_get($l, 'produit_id'))), ' » ('), $dispo), ' '), (js_truthy($__t3 = js_get($pr, 'unite')) ? $__t3 : '')), ' disponible).'));
}
}));
$sorties = js_call(js_call($finales, 'filter', new JsFn(function($__this, $l = null) {
return js_gt(js_get($l, 'qte_sortie'), 0);
})), 'map', new JsFn(function($__this, $l = null) use ($pos, $m, $prods, $date) {
$pu = js_cf('puProduit_', $pos, js_get($m, 'site_id'), (js_truthy($__t0 = js_get($prods, js_get($l, 'produit_id'))) ? $__t0 : js_obj([])));
return js_obj(['mvt_id' => js_cf('newId_', 'MVT'), 'date' => $date, 'lieu_type' => 'SITE', 'site_id' => js_get($m, 'site_id'), 'produit_id' => js_get($l, 'produit_id'), 'type_mvt' => 'SORTIE_CONSO', 'quantite' => js_neg(js_get($l, 'qte_sortie')), 'prix_unitaire' => $pu, 'montant' => js_cf('round2_', js_mul(js_neg(js_get($l, 'qte_sortie')), $pu)), 'repas_type' => js_get($m, 'repas_type'), 'doc_type' => 'BON_SORTIE', 'doc_id' => js_get($m, 'menu_id')]);
}));
if (!js_truthy(js_len($sorties))) {
js_cf('fail_', 'Aucune quantité à sortir.');
}
js_call($GLOBALS['Db_'], 'insertMany', 'Mouvements_Stock', $sorties);
js_call($GLOBALS['Db_'], 'replace', 'Menus_Lignes', new JsFn(function($__this, $o = null) use ($m) {
return js_seq(js_get($o, 'menu_id'), js_get($m, 'menu_id'));
}), js_call($finales, 'map', new JsFn(function($__this, $l = null) use ($sorties) {
$mv = js_call($sorties, 'find', new JsFn(function($__this, $x = null) use ($l) {
return js_seq(js_get($x, 'produit_id'), js_get($l, 'produit_id'));
}));
return js_call($GLOBALS['Object'], 'assign', js_obj([]), $l, js_obj(['pu' => (js_truthy($mv) ? js_get($mv, 'prix_unitaire') : '')]));
})));
js_call($GLOBALS['Db_'], 'update', 'Menus', 'menu_id', js_get($m, 'menu_id'), js_obj(['statut' => 'SORTI', 'sorti_par' => js_get($s, 'user_id'), 'sorti_nom' => js_get($mag, 'nom'), 'sorti_poste' => js_get($mag, 'poste'), 'date_sortie' => js_cf('now_'), 'updated_at' => js_cf('now_')]));
js_call($GLOBALS['ESign_'], 'sceller', $s, $mag, 'menu', js_get($m, 'menu_id'), 'sortie');
js_cf('audit_', $s, 'SORTIE', 'Menus', js_get($m, 'menu_id'), js_obj(['numero' => js_get($m, 'numero'), 'lignes' => js_len($sorties)]));
return js_call($__this, 'day', $s, js_obj(['site_id' => js_get($m, 'site_id'), 'date' => $date]));
})]);
}];
