<?php
// Fichier généré à partir de Achats.gs par outils/php_transpile.cjs — ne pas modifier à la main.
return ['decl' => function () {
$GLOBALS['round2_'] = new JsFn(function($__this, $n = null) {
return js_div(js_call($GLOBALS['Math'], 'round', js_mul($n, 100)), 100);
});
$GLOBALS['isDate_'] = new JsFn(function($__this, $d = null) {
return (js_truthy($__t0 = js_call(js_regex('^\\d{4}-\\d{2}-\\d{2}$', ''), 'test', js_cf('String', $d))) ? !js_truthy(js_cf('isNaN', js_new('Date', [$d]))) : $__t0);
});
$GLOBALS['pos_'] = new JsFn(function($__this, $v = null, $label = null) {
$n = js_cf('Number', js_call(js_cf('String', $v), 'replace', ',', '.'));
if (!js_gt($n, 0)) {
js_cf('fail_', js_add($label, ' doit être supérieur à 0.'));
}
return $n;
});
$GLOBALS['nextSeq_'] = new JsFn(function($__this, $rows = null, $col = null, $prefix = null) {
$m = 0;
js_call($rows, 'forEach', new JsFn(function($__this, $r = null) use ($col, $prefix, &$m) {
$x = js_cf('String', js_get($r, $col));
if (js_seq(js_call($x, 'indexOf', $prefix), 0)) {
$n = js_cf('parseInt', js_call($x, 'slice', js_len($prefix)), 10);
if (js_gt($n, $m)) {
($m = $n);
}
}
}));
return js_add($m, 1);
});
$GLOBALS['pad_'] = new JsFn(function($__this, $n = null, $w = null) {
return js_call(js_add('000000', $n), 'slice', js_neg($w));
});
$GLOBALS['statutReglement_'] = new JsFn(function($__this, $total = null, $paid = null) {
if (js_ge($paid, js_sub($total, 0.005))) {
return 'PAYE';
}
return (js_gt($paid, 0) ? 'PARTIEL' : 'A_TERME');
});
$GLOBALS['ensureCatalogue_'] = new JsFn(function($__this) {
if (js_truthy(js_get($GLOBALS['CAT_VERIFIE_'], 'ok'))) {
return null;
}
js_cf('ensureColumns_', 'Catalogue_Produits', js_arr(['seuil_alerte', 'qte_reappro', 'designation_ar']));
$codes = js_obj([]);
js_call(js_call($GLOBALS['Db_'], 'all', 'Unites'), 'forEach', new JsFn(function($__this, $u = null) use ($codes) {
js_set($codes, js_get($u, 'code'), true);
}));
js_call($GLOBALS['UNITES_'], 'forEach', new JsFn(function($__this, $u = null) use ($codes) {
if (!js_truthy(js_get($codes, js_get($u, 0)))) {
js_call($GLOBALS['Db_'], 'insert', 'Unites', js_obj(['code' => js_get($u, 0), 'libelle' => js_get($u, 1)]));
}
}));
js_set($GLOBALS['CAT_VERIFIE_'], 'ok', true);
});
$GLOBALS['catNorm_'] = new JsFn(function($__this, $v = null) {
return js_call(js_call(js_call(js_call(js_call(js_cf('String', (js_eq($v, null) ? '' : $v)), 'normalize', 'NFD'), 'replace', js_regex('[\\u0300-\\u036f]', 'g'), ''), 'toLowerCase'), 'replace', js_regex('[^a-z0-9]+', 'g'), ' '), 'trim');
});
}, 'run' => function () {
$GLOBALS['PAY_MODES_'] = js_arr(['Chèque', 'Espèces', 'Virement', 'Autre']);
$GLOBALS['CAT_VERIFIE_'] = js_obj([]);
$GLOBALS['CAT_EXCEL_ROLES_'] = js_arr(['OPERATIONS', 'DAF', 'ADMIN']);
$GLOBALS['Catalogue_'] = js_obj(['list' => new JsFn(function($__this, $s = null) {
js_cf('ensureCatalogue_');
$showPrix = js_call($GLOBALS['Auth_'], 'can_', $s, 'VOIR_PRIX_ACHAT', 'view');
$produits = js_call(js_call($GLOBALS['Db_'], 'all', 'Catalogue_Produits'), 'map', new JsFn(function($__this, $p = null) use ($showPrix) {
if (!js_truthy($showPrix)) {
js_set($p, 'prix_reference', '');
}
return $p;
}));
return js_obj(['showPrix' => $showPrix, 'produits' => $produits, 'categories' => js_call(js_call(js_call($GLOBALS['Db_'], 'all', 'Categories'), 'filter', new JsFn(function($__this, $c = null) {
return js_cf('toBool_', js_get($c, 'actif'));
})), 'sort', new JsFn(function($__this, $a = null, $b = null) {
return js_sub(js_get($a, 'ordre'), js_get($b, 'ordre'));
})), 'unites' => js_call($GLOBALS['Db_'], 'all', 'Unites'), 'canExcel' => js_ge(js_call($GLOBALS['CAT_EXCEL_ROLES_'], 'indexOf', js_get($s, 'role')), 0)]);
}), 'save' => new JsFn(function($__this, $s = null, $p = null) {
js_cf('ensureCatalogue_');
$des = js_cf('str_', js_get($p, 'designation'));
if (!js_truthy($des)) {
js_cf('fail_', 'La désignation est obligatoire.');
}
$cat = js_call($GLOBALS['Db_'], 'find', 'Categories', new JsFn(function($__this, $c = null) use ($p) {
return js_seq(js_get($c, 'categorie_id'), js_get($p, 'categorie_id'));
}));
if (!js_truthy($cat)) {
js_cf('fail_', 'Catégorie invalide.');
}
if (!js_truthy(js_call($GLOBALS['Db_'], 'find', 'Unites', new JsFn(function($__this, $u = null) use ($p) {
return js_seq(js_get($u, 'code'), js_get($p, 'unite'));
})))) {
js_cf('fail_', 'Unité invalide.');
}
$all = js_call($GLOBALS['Db_'], 'all', 'Catalogue_Produits');
if (js_truthy(js_call($all, 'some', new JsFn(function($__this, $x = null) use ($p, $cat, $des) {
return (js_truthy($__t0 = (js_truthy($__t1 = !js_seq(js_get($x, 'produit_id'), js_get($p, 'produit_id'))) ? js_seq(js_get($x, 'categorie_id'), js_get($cat, 'categorie_id')) : $__t1)) ? js_seq(js_call(js_cf('String', js_get($x, 'designation')), 'toLowerCase'), js_call($des, 'toLowerCase')) : $__t0);
})))) {
js_cf('fail_', 'Ce produit existe déjà dans cette catégorie.');
}
$rec = js_obj(['designation' => $des, 'designation_ar' => js_cf('str_', js_get($p, 'designation_ar')), 'categorie_id' => js_get($cat, 'categorie_id'), 'sous_categorie' => js_cf('str_', js_get($p, 'sous_categorie')), 'conservation' => js_cf('str_', js_get($p, 'conservation')), 'unite' => js_get($p, 'unite'), 'conditionnement' => js_cf('str_', js_get($p, 'conditionnement')), 'grammage_ref_g' => js_cf('num_', js_get($p, 'grammage_ref_g'), 'Le grammage'), 'actif' => !js_seq(js_get($p, 'actif'), false), 'seuil_alerte' => js_cf('num_', js_get($p, 'seuil_alerte'), 'Le seuil d\'alerte'), 'qte_reappro' => js_cf('num_', js_get($p, 'qte_reappro'), 'La quantité de réapprovisionnement')]);
if (js_truthy(js_call($GLOBALS['Auth_'], 'can_', $s, 'VOIR_PRIX_ACHAT', 'view'))) {
js_set($rec, 'prix_reference', js_cf('num_', js_get($p, 'prix_reference'), 'Le prix de référence'));
}
if (js_truthy(js_get($p, 'produit_id'))) {
if (!js_truthy(js_call($GLOBALS['Db_'], 'update', 'Catalogue_Produits', 'produit_id', js_get($p, 'produit_id'), $rec))) {
js_cf('fail_', 'Produit introuvable.');
}
js_cf('audit_', $s, 'UPDATE', 'Catalogue_Produits', js_get($p, 'produit_id'));
return js_get($p, 'produit_id');
}
$inCat = js_call($all, 'filter', new JsFn(function($__this, $x = null) use ($cat) {
return js_seq(js_get($x, 'categorie_id'), js_get($cat, 'categorie_id'));
}));
js_set($rec, 'produit_id', js_add('PRD-', js_cf('pad_', js_cf('nextSeq_', $all, 'produit_id', 'PRD-'), 4)));
js_set($rec, 'code', js_add(js_add(js_get($cat, 'code'), '-'), js_cf('pad_', js_cf('nextSeq_', $inCat, 'code', js_add(js_get($cat, 'code'), '-')), 3)));
js_call($GLOBALS['Db_'], 'insert', 'Catalogue_Produits', $rec);
js_cf('audit_', $s, 'CREATE', 'Catalogue_Produits', js_get($rec, 'produit_id'));
return js_get($rec, 'produit_id');
}), 'import' => new JsFn(function($__this, $s = null, $p = null) {
js_cf('assertRole_', $s, $GLOBALS['CAT_EXCEL_ROLES_'], 'L\'import Excel du catalogue est réservé à la Cellule Opération, au DAF et au Gérant.');
js_cf('ensureCatalogue_');
$lignes = (js_truthy(js_call($GLOBALS['Array'], 'isArray', js_get($p, 'rows'))) ? js_get($p, 'rows') : js_arr([]));
if (!js_truthy(js_len($lignes))) {
js_cf('fail_', 'Le fichier ne contient aucune ligne à importer.');
}
if (js_gt(js_len($lignes), 1500)) {
js_cf('fail_', 'Fichier trop volumineux : 1 500 lignes au maximum par import.');
}
$cats = js_call($GLOBALS['Db_'], 'all', 'Categories');
$unites = js_call($GLOBALS['Db_'], 'all', 'Unites');
$showPrix = js_call($GLOBALS['Auth_'], 'can_', $s, 'VOIR_PRIX_ACHAT', 'view');
$creer = !!js_truthy(js_get($p, 'creer'));
$findCat = new JsFn(function($__this, $v = null) use ($cats) {
$n = js_cf('catNorm_', $v);
if (!js_truthy($n)) {
return null;
}
$ex = js_call($cats, 'find', new JsFn(function($__this, $c = null) use ($n) {
return (js_truthy($__t0 = (js_truthy($__t1 = js_seq(js_cf('catNorm_', js_get($c, 'categorie_id')), $n)) ? $__t1 : js_seq(js_cf('catNorm_', js_get($c, 'code')), $n))) ? $__t0 : js_seq(js_cf('catNorm_', js_get($c, 'libelle')), $n));
}));
if (js_truthy($ex)) {
return $ex;
}
$pr = js_call($cats, 'filter', new JsFn(function($__this, $c = null) use ($n) {
$l = js_cf('catNorm_', js_get($c, 'libelle'));
return (js_truthy($__t0 = js_seq(js_call($l, 'indexOf', $n), 0)) ? $__t0 : (js_truthy($__t1 = $l) ? js_seq(js_call($n, 'indexOf', $l), 0) : $__t1));
}));
return (js_seq(js_len($pr), 1) ? js_get($pr, 0) : null);
});
$famillesTxt = new JsFn(function($__this) use ($cats) {
return js_call(js_call($cats, 'map', new JsFn(function($__this, $c = null) {
return js_get($c, 'libelle');
})), 'join', ' / ');
});
$ALIAS_UNITE = js_obj(['gr' => 'g', 'grs' => 'g', 'gramme' => 'g', 'kgs' => 'kg', 'kilo' => 'kg', 'lt' => 'l', 'ltr' => 'l', 'litres' => 'l', 'pce' => 'u', 'pc' => 'u', 'piece' => 'u', 'pieces' => 'u', 'unites' => 'u', 'boite' => 'bte', 'boites' => 'bte', 'paq' => 'pqt', 'paquets' => 'pqt', 'ctn' => 'crt', 'cartons' => 'crt']);
$findUnite = new JsFn(function($__this, $v = null) use ($ALIAS_UNITE, $unites) {
$n = js_cf('catNorm_', $v);
($n = (js_truthy($__t0 = js_get($ALIAS_UNITE, $n)) ? $__t0 : $n));
return js_call($unites, 'find', new JsFn(function($__this, $u = null) use (&$n) {
return (js_truthy($__t0 = js_seq(js_cf('catNorm_', js_get($u, 'code')), $n)) ? $__t0 : js_seq(js_cf('catNorm_', js_get($u, 'libelle')), $n));
}));
});
$nombre = new JsFn(function($__this, $v = null, $label = null) {
if ((js_seq($v, '') || js_eq($v, null))) {
return '';
}
$n = js_cf('Number', js_call(js_call(js_cf('String', $v), 'replace', js_regex('\\s', 'g'), ''), 'replace', ',', '.'));
if ((js_truthy(js_cf('isNaN', $n)) || js_lt($n, 0))) {
throw new JsThrow(js_new('Error', [js_add(js_add(js_add($label, ' invalide (« '), $v), ' »)')]));
}
return $n;
});
$oui = new JsFn(function($__this, $v = null) {
$n = js_cf('catNorm_', $v);
if (js_ge(js_call(js_arr(['oui', 'true', '1', 'actif', 'vrai', 'yes']), 'indexOf', $n), 0)) {
return true;
}
if (js_ge(js_call(js_arr(['non', 'false', '0', 'inactif', 'faux', 'no']), 'indexOf', $n), 0)) {
return false;
}
throw new JsThrow(js_new('Error', [js_add(js_add('Actif invalide (« ', $v), ' »)')]));
});
$tous = js_call($GLOBALS['Db_'], 'all', 'Catalogue_Produits');
$parCode = js_obj([]);
$parNom = js_obj([]);
js_call($tous, 'forEach', new JsFn(function($__this, $x = null) use ($parCode, $parNom) {
js_set($parCode, js_cf('catNorm_', js_get($x, 'code')), $x);
js_call(js_set($parNom, js_cf('catNorm_', js_get($x, 'designation')), (js_truthy($__t0 = js_get($parNom, js_cf('catNorm_', js_get($x, 'designation')))) ? $__t0 : js_arr([]))), 'push', $x);
}));
$seq = js_obj([]);
js_call($cats, 'forEach', new JsFn(function($__this, $c = null) use ($seq, $tous) {
js_set($seq, js_get($c, 'categorie_id'), js_sub(js_cf('nextSeq_', js_call($tous, 'filter', new JsFn(function($__this, $x = null) use ($c) {
return js_seq(js_get($x, 'categorie_id'), js_get($c, 'categorie_id'));
})), 'code', js_add(js_get($c, 'code'), '-')), 1));
}));
$idSeq = js_sub(js_cf('nextSeq_', $tous, 'produit_id', 'PRD-'), 1);
$reserves = js_obj([]);
js_call($lignes, 'forEach', new JsFn(function($__this, $l = null) use ($reserves) {
if (js_truthy(js_cf('str_', js_get($l, 'code')))) {
js_set($reserves, js_cf('catNorm_', js_cf('str_', js_get($l, 'code'))), true);
}
}));
$codeLibre = new JsFn(function($__this, $c = null) use ($seq, $parCode, $reserves) {
$n = js_add((js_truthy($__t0 = js_get($seq, js_get($c, 'categorie_id'))) ? $__t0 : 0), 1);
$cd = js_add(js_add(js_get($c, 'code'), '-'), js_cf('pad_', $n, 3));
while ((js_truthy(js_get($parCode, js_cf('catNorm_', $cd))) || js_truthy(js_get($reserves, js_cf('catNorm_', $cd))))) {
($n++);
($cd = js_add(js_add(js_get($c, 'code'), '-'), js_cf('pad_', $n, 3)));
}
js_set($seq, js_get($c, 'categorie_id'), js_sub($n, 1));
return $cd;
});
$sortie = js_arr([]);
$out = js_arr([]);
$vus = js_obj([]);
$modifies = 0;
$nouveaux = 0;
$inchanges = 0;
$erreurs = 0;
$ignores = 0;
$CH = js_arr([js_arr(['designation_ar', 'Désignation (arabe)']), js_arr(['sous_categorie', 'Sous-famille']), js_arr(['conservation', 'Conservation']), js_arr(['conditionnement', 'Conditionnement']), js_arr(['grammage_ref_g', 'Grammage (g)']), js_arr(['prix_reference', 'Prix de référence']), js_arr(['seuil_alerte', 'Seuil d\'alerte']), js_arr(['qte_reappro', 'Qté de réappro'])]);
js_call($lignes, 'forEach', new JsFn(function($__this, $l = null, $i = null) use ($parCode, $findCat, $famillesTxt, $parNom, $tous, $vus, $findUnite, $unites, $CH, $nombre, $showPrix, $oui, &$modifies, $out, &$inchanges, &$idSeq, $codeLibre, $creer, &$ignores, $seq, &$nouveaux, &$erreurs, $sortie) {
$num = (js_truthy($__t0 = js_get($l, '_ligne')) ? $__t0 : js_add($i, 2));
$res = js_obj(['ligne' => $num, 'statut' => '', 'code' => '', 'designation' => '', 'changes' => js_arr([]), 'erreur' => '']);
$g = new JsFn(function($__this, $k = null) use ($l) {
return js_cf('str_', js_get($l, $k));
});
if ((!js_truthy(js_callf($g, 'code')) && !js_truthy(js_callf($g, 'designation')))) {
return null;
}
try {
$x = null;
$codeDonne = '';
if (js_truthy(js_callf($g, 'code'))) {
($x = js_get($parCode, js_cf('catNorm_', js_callf($g, 'code'))));
if (!js_truthy($x)) {
if (!js_truthy(js_callf($g, 'designation'))) {
throw new JsThrow(js_new('Error', [js_add(js_add('Code inconnu : ', js_callf($g, 'code')), ' (et pas de désignation pour le créer)')]));
}
($codeDonne = js_callf($g, 'code'));
}
}
if (!js_truthy($x)) {
$fam = (js_truthy(js_callf($g, 'categorie')) ? js_callf($findCat, js_callf($g, 'categorie')) : null);
if ((js_truthy(js_callf($g, 'categorie')) && !js_truthy($fam))) {
throw new JsThrow(js_new('Error', [js_add(js_add(js_add(js_add('Famille inconnue : ', js_callf($g, 'categorie')), ' (familles existantes : '), js_callf($famillesTxt)), ')')]));
}
$cand = js_call((js_truthy($__t1 = js_get($parNom, js_cf('catNorm_', js_callf($g, 'designation')))) ? $__t1 : js_arr([])), 'filter', new JsFn(function($__this, $c = null) use ($fam) {
return (js_truthy($__t0 = !js_truthy($fam)) ? $__t0 : js_seq(js_get($c, 'categorie_id'), js_get($fam, 'categorie_id')));
}));
if (js_gt(js_len($cand), 1)) {
throw new JsThrow(js_new('Error', ['Plusieurs produits portent ce nom : indiquez le code ou la famille.']));
}
($x = (js_truthy($__t2 = js_get($cand, 0)) ? $__t2 : null));
}
if (js_truthy($x)) {
if (!js_truthy(js_call($tous, 'some', new JsFn(function($__this, $t = null) use (&$x) {
return js_seq(js_get($t, 'produit_id'), js_get($x, 'produit_id'));
})))) {
throw new JsThrow(js_new('Error', ['Ce produit est déjà créé plus haut dans le fichier.']));
}
if (js_truthy(js_get($vus, js_get($x, 'produit_id')))) {
throw new JsThrow(js_new('Error', [js_add(js_add('Ce produit figure déjà à la ligne ', js_get($vus, js_get($x, 'produit_id'))), '.')]));
}
js_set($vus, js_get($x, 'produit_id'), $num);
js_set($res, 'code', js_get($x, 'code'));
js_set($res, 'designation', js_get($x, 'designation'));
$nx = js_call($GLOBALS['Object'], 'assign', js_obj([]), $x);
$ch = js_arr([]);
$set = new JsFn(function($__this, $k = null, $label = null, $v = null) use (&$x, $ch, $nx) {
if (!js_seq(js_cf('String', (js_eq(js_get($x, $k), null) ? '' : js_get($x, $k))), js_cf('String', $v))) {
js_call($ch, 'push', js_obj(['champ' => $label, 'avant' => (js_eq(js_get($x, $k), null) ? '' : js_get($x, $k)), 'apres' => $v]));
js_set($nx, $k, $v);
}
});
if ((js_truthy(js_callf($g, 'designation')) && !js_seq(js_callf($g, 'designation'), js_cf('String', js_get($x, 'designation'))))) {
if (js_truthy(js_call(js_call($GLOBALS['Db_'], 'all', 'Catalogue_Produits'), 'some', new JsFn(function($__this, $y = null) use (&$x, $g) {
return (js_truthy($__t0 = (js_truthy($__t1 = !js_seq(js_get($y, 'produit_id'), js_get($x, 'produit_id'))) ? js_seq(js_get($y, 'categorie_id'), js_get($x, 'categorie_id')) : $__t1)) ? js_seq(js_cf('catNorm_', js_get($y, 'designation')), js_cf('catNorm_', js_callf($g, 'designation'))) : $__t0);
})))) {
throw new JsThrow(js_new('Error', ['Ce nom existe déjà dans la famille.']));
}
js_callf($set, 'designation', 'Désignation', js_callf($g, 'designation'));
}
if (js_truthy(js_callf($g, 'categorie'))) {
$c = js_callf($findCat, js_callf($g, 'categorie'));
if (!js_truthy($c)) {
throw new JsThrow(js_new('Error', [js_add(js_add(js_add(js_add('Famille inconnue : ', js_callf($g, 'categorie')), ' (familles existantes : '), js_callf($famillesTxt)), ')')]));
}
if (!js_seq(js_get($c, 'categorie_id'), js_get($x, 'categorie_id'))) {
js_callf($set, 'categorie_id', 'Famille', js_get($c, 'categorie_id'));
}
}
if (js_truthy(js_callf($g, 'unite'))) {
$u = js_callf($findUnite, js_callf($g, 'unite'));
if (!js_truthy($u)) {
throw new JsThrow(js_new('Error', [js_add(js_add(js_add(js_add('Unité inconnue : ', js_callf($g, 'unite')), ' (unités existantes : '), js_call(js_call($unites, 'map', new JsFn(function($__this, $u = null) {
return js_get($u, 'code');
})), 'join', ', ')), ')')]));
}
js_callf($set, 'unite', 'Unité', js_get($u, 'code'));
}
js_call(js_arr(['designation_ar', 'sous_categorie', 'conservation', 'conditionnement']), 'forEach', new JsFn(function($__this, $k = null) use ($g, $set, $CH) {
if (js_truthy(js_callf($g, $k))) {
js_callf($set, $k, js_get(js_call($CH, 'find', new JsFn(function($__this, $c = null) use ($k) {
return js_seq(js_get($c, 0), $k);
})), 1), js_callf($g, $k));
}
}));
js_call(js_arr([js_arr(['grammage_ref_g', 'Grammage (g)']), js_arr(['seuil_alerte', 'Seuil d\'alerte']), js_arr(['qte_reappro', 'Qté de réappro'])]), 'forEach', new JsFn(function($__this, $c = null) use ($nombre, $l, $set) {
$v = js_callf($nombre, js_get($l, js_get($c, 0)), js_get($c, 1));
if (!js_seq($v, '')) {
js_callf($set, js_get($c, 0), js_get($c, 1), $v);
}
}));
if (!js_seq(js_callf($g, 'prix_reference'), '')) {
if (!js_truthy($showPrix)) {
throw new JsThrow(js_new('Error', ['Vous n\'avez pas le droit de modifier les prix.']));
}
$v = js_callf($nombre, js_get($l, 'prix_reference'), 'Prix de référence');
if (!js_seq($v, '')) {
js_callf($set, 'prix_reference', 'Prix de référence', $v);
}
}
if (js_truthy(js_callf($g, 'actif'))) {
js_callf($set, 'actif', 'Actif', js_callf($oui, js_callf($g, 'actif')));
}
js_set($res, 'changes', $ch);
if (js_truthy(js_len($ch))) {
js_set($res, 'statut', 'MODIF');
($modifies++);
js_call($out, 'push', $nx);
} else {
js_set($res, 'statut', 'INCHANGE');
($inchanges++);
}
} else {
if (!js_truthy(js_callf($g, 'designation'))) {
throw new JsThrow(js_new('Error', ['Désignation manquante.']));
}
$c = js_callf($findCat, js_callf($g, 'categorie'));
if (!js_truthy($c)) {
throw new JsThrow(js_new('Error', [(js_truthy(js_callf($g, 'categorie')) ? js_add(js_add(js_add(js_add('Famille inconnue : ', js_callf($g, 'categorie')), ' (familles existantes : '), js_callf($famillesTxt)), ')') : 'Famille obligatoire pour créer un produit.')]));
}
$u = (js_truthy(js_callf($g, 'unite')) ? js_callf($findUnite, js_callf($g, 'unite')) : js_callf($findUnite, 'U'));
if (!js_truthy($u)) {
throw new JsThrow(js_new('Error', [js_add(js_add(js_add(js_add('Unité inconnue : ', js_callf($g, 'unite')), ' (unités existantes : '), js_call(js_call($unites, 'map', new JsFn(function($__this, $u = null) {
return js_get($u, 'code');
})), 'join', ', ')), ')')]));
}
js_set($res, 'designation', js_callf($g, 'designation'));
$nv = js_obj(['produit_id' => js_add('PRD-', js_cf('pad_', js_add($idSeq, 1), 4)), 'code' => (js_truthy($__t3 = $codeDonne) ? $__t3 : js_callf($codeLibre, $c)), 'designation' => js_callf($g, 'designation'), 'designation_ar' => js_callf($g, 'designation_ar'), 'categorie_id' => js_get($c, 'categorie_id'), 'sous_categorie' => js_callf($g, 'sous_categorie'), 'conservation' => js_callf($g, 'conservation'), 'unite' => js_get($u, 'code'), 'conditionnement' => js_callf($g, 'conditionnement'), 'grammage_ref_g' => js_callf($nombre, js_get($l, 'grammage_ref_g'), 'Grammage (g)'), 'prix_reference' => (js_truthy($showPrix) ? js_callf($nombre, js_get($l, 'prix_reference'), 'Prix de référence') : ''), 'actif' => (js_truthy(js_callf($g, 'actif')) ? js_callf($oui, js_callf($g, 'actif')) : true), 'seuil_alerte' => js_callf($nombre, js_get($l, 'seuil_alerte'), 'Seuil d\'alerte'), 'qte_reappro' => js_callf($nombre, js_get($l, 'qte_reappro'), 'Qté de réappro')]);
if (!js_truthy($creer)) {
js_set($res, 'statut', 'NOUVEAU_IGNORE');
js_set($res, 'code', '');
($ignores++);
} else {
($idSeq++);
if (!js_truthy($codeDonne)) {
js_set($seq, js_get($c, 'categorie_id'), js_add((js_truthy($__t4 = js_get($seq, js_get($c, 'categorie_id'))) ? $__t4 : 0), 1));
}
js_set($parCode, js_cf('catNorm_', js_get($nv, 'code')), $nv);
js_set($res, 'statut', 'NOUVEAU');
js_set($res, 'code', js_get($nv, 'code'));
($nouveaux++);
js_call($out, 'push', $nv);
js_set($parNom, js_cf('catNorm_', js_get($nv, 'designation')), js_arr([$nv]));
}
}
} catch (\Throwable $__ex) {
$e = js_err($__ex);
js_set($res, 'statut', 'ERREUR');
js_set($res, 'erreur', js_get($e, 'message'));
($erreurs++);
}
js_call($sortie, 'push', $res);
}));
if (js_truthy(js_get($p, 'apply'))) {
if (js_truthy($erreurs)) {
js_cf('fail_', js_add($erreurs, ' ligne(s) en erreur : corrigez le fichier ou retirez ces lignes avant d\'appliquer.'));
}
$maj = js_obj([]);
js_call($out, 'forEach', new JsFn(function($__this, $o = null) use ($maj) {
js_set($maj, js_get($o, 'produit_id'), $o);
}));
$nouveauxObjs = js_call($out, 'filter', new JsFn(function($__this, $o = null) use ($tous) {
return !js_truthy(js_call($tous, 'some', new JsFn(function($__this, $t = null) use ($o) {
return js_seq(js_get($t, 'produit_id'), js_get($o, 'produit_id'));
})));
}));
$modifsObjs = js_call($tous, 'map', new JsFn(function($__this, $t = null) use ($maj) {
return (js_truthy($__t0 = js_get($maj, js_get($t, 'produit_id'))) ? $__t0 : $t);
}));
js_call($GLOBALS['Db_'], 'replace', 'Catalogue_Produits', new JsFn(function($__this) {
return true;
}), js_call($modifsObjs, 'concat', $nouveauxObjs));
js_cf('audit_', $s, 'IMPORT', 'Catalogue_Produits', '', js_obj(['modifies' => $modifies, 'nouveaux' => $nouveaux]));
}
return js_obj(['applique' => !!js_truthy(js_get($p, 'apply')), 'resume' => js_obj(['modifies' => $modifies, 'nouveaux' => $nouveaux, 'inchanges' => $inchanges, 'erreurs' => $erreurs, 'nouveaux_ignores' => $ignores]), 'lignes' => js_call(js_call($sortie, 'filter', new JsFn(function($__this, $x = null) {
return !js_seq(js_get($x, 'statut'), 'INCHANGE');
})), 'slice', 0, 600)]);
})]);
$GLOBALS['Magasin_'] = js_obj(['etat_' => new JsFn(function($__this, $q = null, $seuil = null) {
if (!js_gt(js_cf('Number', $seuil), 0)) {
return (js_le($q, 0) ? '' : 'OK');
}
if (js_le($q, 0)) {
return 'RUPTURE';
}
return (js_lt($q, js_cf('Number', $seuil)) ? 'SOUS_SEUIL' : 'OK');
}), 'lignes_' => new JsFn(function($__this, $pos = null, $prods = null, $cats = null, $showPrix = null) {
return js_call(js_call(js_call(js_call($prods, 'filter', new JsFn(function($__this, $p = null) {
return js_cf('toBool_', js_get($p, 'actif'));
})), 'map', new JsFn(function($__this, $p = null) use ($pos, $cats, $showPrix) {
$x = (js_truthy($__t0 = js_get($pos, js_get($p, 'produit_id'))) ? $__t0 : js_obj(['q' => 0, 'pu' => null]));
$q = js_cf('round2_', js_get($x, 'q'));
$cost = (!js_eq(js_get($x, 'pu'), null) ? js_get($x, 'pu') : js_cf('Number', (js_truthy($__t1 = js_get($p, 'prix_reference')) ? $__t1 : 0)));
$seuil = ((js_seq(js_get($p, 'seuil_alerte'), '') || js_eq(js_get($p, 'seuil_alerte'), null)) ? '' : js_cf('Number', js_get($p, 'seuil_alerte')));
return js_obj(['produit_id' => js_get($p, 'produit_id'), 'code' => js_get($p, 'code'), 'designation' => js_get($p, 'designation'), 'categorie' => (js_truthy($__t2 = js_get($cats, js_get($p, 'categorie_id'))) ? $__t2 : js_get($p, 'categorie_id')), 'unite' => js_get($p, 'unite'), 'quantite' => $q, 'seuil_alerte' => $seuil, 'etat' => js_call($GLOBALS['Magasin_'], 'etat_', $q, $seuil), 'pu' => (js_truthy($showPrix) ? js_cf('round2_', $cost) : ''), 'valeur' => (js_truthy($showPrix) ? js_cf('round2_', js_mul($q, $cost)) : '')]);
})), 'filter', new JsFn(function($__this, $l = null) {
return (js_truthy($__t0 = js_gt(js_call($GLOBALS['Math'], 'abs', js_get($l, 'quantite')), 0.001)) ? $__t0 : js_gt(js_cf('Number', js_get($l, 'seuil_alerte')), 0));
})), 'sort', new JsFn(function($__this, $a = null, $b = null) {
return (js_lt(js_get($a, 'code'), js_get($b, 'code')) ? (-1) : 1);
}));
}), 'stock' => new JsFn(function($__this, $s = null) {
$showPrix = js_call($GLOBALS['Auth_'], 'can_', $s, 'VOIR_PRIX_ACHAT', 'view');
$pos = js_call($GLOBALS['Stock_'], 'positions');
$cats = js_obj([]);
js_call(js_call($GLOBALS['Db_'], 'all', 'Categories'), 'forEach', new JsFn(function($__this, $c = null) use ($cats) {
js_set($cats, js_get($c, 'categorie_id'), js_get($c, 'libelle'));
}));
$produits = js_call($__this, 'lignes_', (js_truthy($__t0 = js_get($pos, 'CENTRAL|')) ? $__t0 : js_obj([])), js_call($GLOBALS['Db_'], 'all', 'Catalogue_Produits'), $cats, $showPrix);
return js_obj(['showPrix' => $showPrix, 'peutGlobal' => !js_truthy(js_get($s, 'sites')), 'produits' => $produits, 'alertes' => js_len(js_call($produits, 'filter', new JsFn(function($__this, $p = null) {
return (js_truthy($__t0 = js_seq(js_get($p, 'etat'), 'RUPTURE')) ? $__t0 : js_seq(js_get($p, 'etat'), 'SOUS_SEUIL'));
}))), 'valeur_totale' => (js_truthy($showPrix) ? js_cf('round2_', js_call($produits, 'reduce', new JsFn(function($__this, $t = null, $p = null) {
return js_add($t, js_get($p, 'valeur'));
}), 0)) : '')]);
}), 'global' => new JsFn(function($__this, $s = null) {
if (js_truthy(js_get($s, 'sites'))) {
js_cf('fail_', 'La vue globale du stock est réservée au siège.');
}
$showPrix = js_call($GLOBALS['Auth_'], 'can_', $s, 'VOIR_PRIX_ACHAT', 'view');
$pos = js_call($GLOBALS['Stock_'], 'positions');
$self = $__this;
$prods = js_call($GLOBALS['Db_'], 'all', 'Catalogue_Produits');
$cats = js_obj([]);
js_call(js_call($GLOBALS['Db_'], 'all', 'Categories'), 'forEach', new JsFn(function($__this, $c = null) use ($cats) {
js_set($cats, js_get($c, 'categorie_id'), js_get($c, 'libelle'));
}));
$sites = js_call(js_call($GLOBALS['Auth_'], 'visibleSites_', $s), 'filter', new JsFn(function($__this, $x = null) {
return js_cf('toBool_', js_get($x, 'actif'));
}));
$lieux = js_call(js_arr([js_obj(['cle' => 'CENTRAL|', 'nom' => 'Magasin Central'])]), 'concat', js_call($sites, 'map', new JsFn(function($__this, $x = null) {
return js_obj(['cle' => js_add('SITE|', js_get($x, 'site_id')), 'nom' => js_get($x, 'nom')]);
})));
$par = js_call($lieux, 'map', new JsFn(function($__this, $l = null) use ($self, $pos, $prods, $cats, $showPrix) {
$m = js_obj([]);
js_call(js_call($self, 'lignes_', (js_truthy($__t0 = js_get($pos, js_get($l, 'cle'))) ? $__t0 : js_obj([])), $prods, $cats, $showPrix), 'forEach', new JsFn(function($__this, $r = null) use ($m) {
js_set($m, js_get($r, 'produit_id'), $r);
}));
return $m;
}));
$produits = js_call(js_call(js_call(js_call($prods, 'filter', new JsFn(function($__this, $p = null) {
return js_cf('toBool_', js_get($p, 'actif'));
})), 'map', new JsFn(function($__this, $p = null) use ($par, $showPrix, $cats, $self) {
$qtes = js_call($par, 'map', new JsFn(function($__this, $m = null) use ($p) {
return (js_truthy(js_get($m, js_get($p, 'produit_id'))) ? js_get(js_get($m, js_get($p, 'produit_id')), 'quantite') : 0);
}));
$total = js_cf('round2_', js_call($qtes, 'reduce', new JsFn(function($__this, $t = null, $q = null) {
return js_add($t, $q);
}), 0));
$valeur = (js_truthy($showPrix) ? js_cf('round2_', js_call($par, 'reduce', new JsFn(function($__this, $t = null, $m = null) use ($p) {
return js_add($t, (js_truthy(js_get($m, js_get($p, 'produit_id'))) ? js_get(js_get($m, js_get($p, 'produit_id')), 'valeur') : 0));
}), 0)) : '');
$seuil = ((js_seq(js_get($p, 'seuil_alerte'), '') || js_eq(js_get($p, 'seuil_alerte'), null)) ? '' : js_cf('Number', js_get($p, 'seuil_alerte')));
return js_obj(['produit_id' => js_get($p, 'produit_id'), 'code' => js_get($p, 'code'), 'designation' => js_get($p, 'designation'), 'categorie' => (js_truthy($__t0 = js_get($cats, js_get($p, 'categorie_id'))) ? $__t0 : js_get($p, 'categorie_id')), 'unite' => js_get($p, 'unite'), 'quantites' => $qtes, 'total' => $total, 'seuil_alerte' => $seuil, 'etat' => js_call($self, 'etat_', js_get($qtes, 0), $seuil), 'valeur' => $valeur]);
})), 'filter', new JsFn(function($__this, $l = null) {
return (js_truthy($__t0 = js_call(js_get($l, 'quantites'), 'some', new JsFn(function($__this, $q = null) {
return js_gt(js_call($GLOBALS['Math'], 'abs', $q), 0.001);
}))) ? $__t0 : js_gt(js_cf('Number', js_get($l, 'seuil_alerte')), 0));
})), 'sort', new JsFn(function($__this, $a = null, $b = null) {
return (js_lt(js_get($a, 'code'), js_get($b, 'code')) ? (-1) : 1);
}));
$valeurs = js_call($par, 'map', new JsFn(function($__this, $m = null) use ($showPrix) {
return (js_truthy($showPrix) ? js_cf('round2_', js_call(js_call($GLOBALS['Object'], 'keys', $m), 'reduce', new JsFn(function($__this, $t = null, $k = null) use ($m) {
return js_add($t, js_get(js_get($m, $k), 'valeur'));
}), 0)) : '');
}));
return js_obj(['showPrix' => $showPrix, 'date' => js_cf('today_'), 'lieux' => js_call($lieux, 'map', new JsFn(function($__this, $l = null, $i = null) use ($valeurs) {
return js_obj(['nom' => js_get($l, 'nom'), 'valeur' => js_get($valeurs, $i)]);
})), 'produits' => $produits, 'valeur_globale' => (js_truthy($showPrix) ? js_cf('round2_', js_call($valeurs, 'reduce', new JsFn(function($__this, $t = null, $v = null) {
return js_add($t, $v);
}), 0)) : '')]);
}), 'exportData' => new JsFn(function($__this, $s = null) {
$showPrix = js_call($GLOBALS['Auth_'], 'can_', $s, 'VOIR_PRIX_ACHAT', 'view');
$pos = js_call($GLOBALS['Stock_'], 'positions');
$prods = js_call($GLOBALS['Db_'], 'all', 'Catalogue_Produits');
$cats = js_obj([]);
js_call(js_call($GLOBALS['Db_'], 'all', 'Categories'), 'forEach', new JsFn(function($__this, $c = null) use ($cats) {
js_set($cats, js_get($c, 'categorie_id'), js_get($c, 'libelle'));
}));
$central = js_call($__this, 'lignes_', (js_truthy($__t0 = js_get($pos, 'CENTRAL|')) ? $__t0 : js_obj([])), $prods, $cats, $showPrix);
$self = $__this;
$sites = js_call(js_call(js_call($GLOBALS['Auth_'], 'visibleSites_', $s), 'filter', new JsFn(function($__this, $x = null) {
return js_cf('toBool_', js_get($x, 'actif'));
})), 'map', new JsFn(function($__this, $site = null) use ($self, $pos, $prods, $cats, $showPrix) {
$lignes = js_call($self, 'lignes_', (js_truthy($__t0 = js_get($pos, js_add('SITE|', js_get($site, 'site_id')))) ? $__t0 : js_obj([])), $prods, $cats, $showPrix);
return js_obj(['site_id' => js_get($site, 'site_id'), 'nom' => js_get($site, 'nom'), 'produits' => $lignes, 'valeur' => (js_truthy($showPrix) ? js_cf('round2_', js_call($lignes, 'reduce', new JsFn(function($__this, $t = null, $l = null) {
return js_add($t, js_get($l, 'valeur'));
}), 0)) : '')]);
}));
$vc = (js_truthy($showPrix) ? js_cf('round2_', js_call($central, 'reduce', new JsFn(function($__this, $t = null, $l = null) {
return js_add($t, js_get($l, 'valeur'));
}), 0)) : '');
return js_obj(['showPrix' => $showPrix, 'date' => js_cf('today_'), 'central' => $central, 'valeur_central' => $vc, 'sites' => $sites, 'valeur_globale' => (js_truthy($showPrix) ? js_cf('round2_', js_add($vc, js_call($sites, 'reduce', new JsFn(function($__this, $t = null, $x = null) {
return js_add($t, js_get($x, 'valeur'));
}), 0))) : '')]);
})]);
$GLOBALS['Fournisseurs_'] = js_obj(['save' => new JsFn(function($__this, $s = null, $p = null) {
$nom = js_cf('str_', js_get($p, 'nom'));
if (!js_truthy($nom)) {
js_cf('fail_', 'Le nom du fournisseur est obligatoire.');
}
if (js_truthy(js_call(js_call($GLOBALS['Db_'], 'all', 'Fournisseurs'), 'some', new JsFn(function($__this, $x = null) use ($p, $nom) {
return (js_truthy($__t0 = !js_seq(js_get($x, 'fournisseur_id'), js_get($p, 'fournisseur_id'))) ? js_seq(js_call(js_cf('String', js_get($x, 'nom')), 'toLowerCase'), js_call($nom, 'toLowerCase')) : $__t0);
})))) {
js_cf('fail_', 'Ce fournisseur existe déjà.');
}
$rec = js_obj(['nom' => $nom, 'contact' => js_cf('str_', js_get($p, 'contact')), 'telephone' => js_cf('str_', js_get($p, 'telephone')), 'adresse' => js_cf('str_', js_get($p, 'adresse')), 'delai_paiement_j' => js_cf('num_', js_get($p, 'delai_paiement_j'), 'Le délai de paiement'), 'actif' => !js_seq(js_get($p, 'actif'), false)]);
if (js_truthy(js_get($p, 'fournisseur_id'))) {
if (!js_truthy(js_call($GLOBALS['Db_'], 'update', 'Fournisseurs', 'fournisseur_id', js_get($p, 'fournisseur_id'), $rec))) {
js_cf('fail_', 'Fournisseur introuvable.');
}
return js_get($p, 'fournisseur_id');
}
js_set($rec, 'fournisseur_id', js_cf('newId_', 'FOU'));
js_call($GLOBALS['Db_'], 'insert', 'Fournisseurs', $rec);
js_cf('audit_', $s, 'CREATE', 'Fournisseurs', js_get($rec, 'fournisseur_id'));
return js_get($rec, 'fournisseur_id');
})]);
$GLOBALS['Achats_'] = js_obj(['visible_' => new JsFn(function($__this, $s = null, $a = null) {
if (js_seq(js_get($a, 'type_achat'), 'CENTRAL')) {
return !js_truthy(js_get($s, 'sites'));
}
return js_call(js_call($GLOBALS['Auth_'], 'visibleSites_', $s), 'some', new JsFn(function($__this, $x = null) use ($a) {
return js_seq(js_get($x, 'site_id'), js_get($a, 'site_id'));
}));
}), 'paid_' => new JsFn(function($__this, $regs = null, $id = null) {
return js_call(js_call($regs, 'filter', new JsFn(function($__this, $r = null) use ($id) {
return (js_truthy($__t0 = js_seq(js_get($r, 'achat_id'), $id)) ? js_seq(js_get($r, 'statut'), 'PAYE') : $__t0);
})), 'reduce', new JsFn(function($__this, $t = null, $r = null) {
return js_add($t, js_cf('Number', js_get($r, 'montant')));
}), 0);
}), 'enrich_' => new JsFn(function($__this, $s = null, $a = null, $regs = null, $finance = null) {
if (!js_truthy($finance)) {
js_delete($a, 'statut_reglement');
return $a;
}
$paid = js_call($__this, 'paid_', $regs, js_get($a, 'achat_id'));
$ech = (js_truthy($__t0 = js_get(js_call(js_call(js_call($regs, 'filter', new JsFn(function($__this, $r = null) use ($a) {
return (js_truthy($__t0 = js_seq(js_get($r, 'achat_id'), js_get($a, 'achat_id'))) ? js_seq(js_get($r, 'statut'), 'PREVU') : $__t0);
})), 'map', new JsFn(function($__this, $r = null) {
return js_call(js_cf('String', js_get($r, 'echeance')), 'slice', 0, 10);
})), 'sort'), 0)) ? $__t0 : '');
js_set($a, 'paye', js_cf('round2_', $paid));
js_set($a, 'reste', (js_seq(js_get($a, 'statut_reglement'), 'ANNULE') ? 0 : js_cf('round2_', js_sub(js_cf('Number', js_get($a, 'total')), $paid))));
js_set($a, 'echeance', (js_gt(js_get($a, 'reste'), 0) ? $ech : ''));
return $a;
}), 'bootstrap' => new JsFn(function($__this, $s = null) {
$finance = js_call($GLOBALS['Auth_'], 'can_', $s, 'VOIR_FINANCES', 'view');
$self = $__this;
$regs = (js_truthy($finance) ? js_call($GLOBALS['Db_'], 'all', 'Reglements') : js_arr([]));
$achats = js_call(js_call(js_call(js_call(js_call($GLOBALS['Db_'], 'all', 'Achats'), 'filter', new JsFn(function($__this, $a = null) use ($self, $s) {
return js_call($self, 'visible_', $s, $a);
})), 'sort', new JsFn(function($__this, $a = null, $b = null) {
return (js_lt(js_cf('String', js_get($b, 'date')), js_cf('String', js_get($a, 'date'))) ? (-1) : 1);
})), 'slice', 0, 300), 'map', new JsFn(function($__this, $a = null) use ($self, $s, $regs, $finance) {
return js_call($self, 'enrich_', $s, $a, $regs, $finance);
}));
return js_obj(['showFinance' => $finance, 'canPay' => js_seq(js_get($s, 'role'), 'DAF'), 'achats' => $achats, 'fournisseurs' => js_call($GLOBALS['Db_'], 'all', 'Fournisseurs'), 'produits' => js_call(js_call(js_call($GLOBALS['Db_'], 'all', 'Catalogue_Produits'), 'filter', new JsFn(function($__this, $p = null) {
return js_cf('toBool_', js_get($p, 'actif'));
})), 'map', new JsFn(function($__this, $p = null) {
return js_obj(['produit_id' => js_get($p, 'produit_id'), 'code' => js_get($p, 'code'), 'designation' => js_get($p, 'designation'), 'unite' => js_get($p, 'unite'), 'prix_reference' => js_get($p, 'prix_reference')]);
})), 'sites' => js_call(js_call(js_call($GLOBALS['Auth_'], 'visibleSites_', $s), 'filter', new JsFn(function($__this, $x = null) {
return js_cf('toBool_', js_get($x, 'actif'));
})), 'map', new JsFn(function($__this, $x = null) {
return js_obj(['site_id' => js_get($x, 'site_id'), 'nom' => js_get($x, 'nom'), 'code' => js_get($x, 'code')]);
}))]);
}), 'get_' => new JsFn(function($__this, $s = null, $id = null) {
$a = js_call($GLOBALS['Db_'], 'find', 'Achats', new JsFn(function($__this, $x = null) use ($id) {
return js_seq(js_get($x, 'achat_id'), $id);
}));
if ((!js_truthy($a) || !js_truthy(js_call($__this, 'visible_', $s, $a)))) {
js_cf('fail_', 'Achat introuvable.');
}
return $a;
}), 'detail' => new JsFn(function($__this, $s = null, $p = null) {
$finance = js_call($GLOBALS['Auth_'], 'can_', $s, 'VOIR_FINANCES', 'view');
$a = js_call($__this, 'get_', $s, js_get($p, 'achat_id'));
$regs = (js_truthy($finance) ? js_call(js_call($GLOBALS['Db_'], 'all', 'Reglements'), 'filter', new JsFn(function($__this, $r = null) use ($a) {
return js_seq(js_get($r, 'achat_id'), js_get($a, 'achat_id'));
})) : js_arr([]));
return js_obj(['achat' => js_call($__this, 'enrich_', $s, $a, $regs, $finance), 'lignes' => js_call(js_call($GLOBALS['Db_'], 'all', 'Achats_Lignes'), 'filter', new JsFn(function($__this, $l = null) use ($a) {
return js_seq(js_get($l, 'achat_id'), js_get($a, 'achat_id'));
})), 'reglements' => $regs]);
}), 'save' => new JsFn(function($__this, $s = null, $p = null) {
if (!js_truthy(js_cf('isDate_', js_get($p, 'date')))) {
js_cf('fail_', 'La date de l\'achat est invalide.');
}
$type = js_get($p, 'type_achat');
if ((!js_seq($type, 'CENTRAL') && !js_seq($type, 'LOCAL'))) {
js_cf('fail_', 'Type d\'achat invalide.');
}
$siteId = '';
if (js_seq($type, 'CENTRAL')) {
if (js_truthy(js_get($s, 'sites'))) {
js_cf('fail_', 'Les achats du Magasin Central ne sont pas accessibles à votre compte.');
}
} else {
($siteId = js_cf('str_', js_get($p, 'site_id')));
if ((!js_truthy($siteId) || !js_truthy(js_call($GLOBALS['Db_'], 'find', 'Sites', new JsFn(function($__this, $x = null) use (&$siteId) {
return js_seq(js_get($x, 'site_id'), $siteId);
}))))) {
js_cf('fail_', 'Choisissez le site concerné par cet achat local.');
}
js_call($GLOBALS['Auth_'], 'assertSite_', $s, $siteId);
}
$four = js_call($GLOBALS['Db_'], 'find', 'Fournisseurs', new JsFn(function($__this, $f = null) use ($p) {
return js_seq(js_get($f, 'fournisseur_id'), js_get($p, 'fournisseur_id'));
}));
if ((!js_truthy($four) || !js_truthy(js_cf('toBool_', js_get($four, 'actif'))))) {
js_cf('fail_', 'Choisissez un fournisseur actif.');
}
$numDoc = js_cf('str_', js_get($p, 'num_document'));
if ((js_truthy($numDoc) && js_truthy(js_call(js_call($GLOBALS['Db_'], 'all', 'Achats'), 'some', new JsFn(function($__this, $a = null) use ($four, $numDoc) {
return (js_truthy($__t0 = (js_truthy($__t1 = js_seq(js_get($a, 'fournisseur_id'), js_get($four, 'fournisseur_id'))) ? js_seq(js_cf('String', js_get($a, 'num_document')), $numDoc) : $__t1)) ? !js_seq(js_get($a, 'statut_reglement'), 'ANNULE') : $__t0);
}))))) {
js_cf('fail_', 'Ce numéro de document est déjà enregistré pour ce fournisseur.');
}
if ((!js_truthy(js_call($GLOBALS['Array'], 'isArray', js_get($p, 'lignes'))) || !js_truthy(js_len(js_get($p, 'lignes'))))) {
js_cf('fail_', 'Ajoutez au moins une ligne.');
}
$prods = js_obj([]);
js_call(js_call($GLOBALS['Db_'], 'all', 'Catalogue_Produits'), 'forEach', new JsFn(function($__this, $x = null) use ($prods) {
js_set($prods, js_get($x, 'produit_id'), $x);
}));
$lignes = js_call(js_get($p, 'lignes'), 'map', new JsFn(function($__this, $l = null, $i = null) use ($prods) {
$pr = js_get($prods, js_get($l, 'produit_id'));
if ((!js_truthy($pr) || !js_truthy(js_cf('toBool_', js_get($pr, 'actif'))))) {
js_cf('fail_', js_add(js_add('Ligne ', js_add($i, 1)), ' : produit inconnu ou inactif.'));
}
$q = js_cf('pos_', js_get($l, 'quantite'), js_add(js_add('Ligne ', js_add($i, 1)), ' : la quantité'));
$pu = js_cf('Number', js_call(js_cf('String', js_get($l, 'prix_achat_reel')), 'replace', ',', '.'));
if (((js_truthy(js_cf('isNaN', $pu)) || js_lt($pu, 0)) || js_seq(js_get($l, 'prix_achat_reel'), ''))) {
js_cf('fail_', js_add(js_add('Ligne ', js_add($i, 1)), ' : prix d\'achat invalide.'));
}
return js_obj(['produit_id' => js_get($pr, 'produit_id'), 'quantite' => $q, 'prix_achat_reel' => $pu, 'montant' => js_cf('round2_', js_mul($q, $pu))]);
}));
$total = js_cf('round2_', js_call($lignes, 'reduce', new JsFn(function($__this, $t = null, $l = null) {
return js_add($t, js_get($l, 'montant'));
}), 0));
if (!js_gt($total, 0)) {
js_cf('fail_', 'Le total de l\'achat doit être supérieur à 0.');
}
$delai = ((!js_seq(js_get($four, 'delai_paiement_j'), '') && !js_eq(js_get($four, 'delai_paiement_j'), null)) ? js_cf('Number', js_get($four, 'delai_paiement_j')) : 0);
$id = js_cf('newId_', 'ACH');
$central = js_seq($type, 'CENTRAL');
$regs = js_arr([js_obj(['reglement_id' => js_cf('newId_', 'REG'), 'achat_id' => $id, 'date' => js_get($p, 'date'), 'montant' => $total, 'echeance' => js_cf('addDaysIso_', js_get($p, 'date'), $delai), 'statut' => 'PREVU'])]);
js_call($GLOBALS['Db_'], 'insert', 'Achats', js_obj(['achat_id' => $id, 'date' => js_get($p, 'date'), 'fournisseur_id' => js_get($four, 'fournisseur_id'), 'num_document' => $numDoc, 'type_achat' => $type, 'site_id' => $siteId, 'total' => $total, 'statut_reglement' => 'A_TERME', 'created_by' => js_get($s, 'user_id')]));
js_call($GLOBALS['Db_'], 'insertMany', 'Achats_Lignes', js_call($lignes, 'map', new JsFn(function($__this, $l = null) use ($id) {
return js_call($GLOBALS['Object'], 'assign', js_obj(['ligne_id' => js_cf('newId_', 'AL'), 'achat_id' => $id]), $l);
})));
js_call($GLOBALS['Db_'], 'insertMany', 'Mouvements_Stock', js_call($lignes, 'map', new JsFn(function($__this, $l = null) use ($p, $central, &$siteId, $id) {
return js_obj(['mvt_id' => js_cf('newId_', 'MVT'), 'date' => js_get($p, 'date'), 'lieu_type' => (js_truthy($central) ? 'CENTRAL' : 'SITE'), 'site_id' => $siteId, 'produit_id' => js_get($l, 'produit_id'), 'type_mvt' => (js_truthy($central) ? 'ACHAT' : 'ACHAT_LOCAL'), 'quantite' => js_get($l, 'quantite'), 'prix_unitaire' => js_get($l, 'prix_achat_reel'), 'montant' => js_get($l, 'montant'), 'doc_type' => 'ACHAT', 'doc_id' => $id]);
})));
js_call($GLOBALS['Db_'], 'insertMany', 'Reglements', $regs);
js_cf('audit_', $s, 'CREATE', 'Achats', $id, js_obj(['total' => $total, 'type' => $type, 'lignes' => js_len($lignes)]));
return js_obj(['achat_id' => $id, 'total' => $total]);
}), 'addReglement' => new JsFn(function($__this, $s = null, $p = null) {
js_cf('assertRole_', $s, js_arr(['DAF']), 'Seul le service DAF peut enregistrer un paiement.');
js_cf('ensureColumns_', 'Reglements', js_arr(['saisi_par']));
$a = js_call($__this, 'get_', $s, js_get($p, 'achat_id'));
if (js_seq(js_get($a, 'statut_reglement'), 'ANNULE')) {
js_cf('fail_', 'Cet achat est annulé.');
}
if (!js_truthy(js_cf('isDate_', js_get($p, 'date')))) {
js_cf('fail_', 'La date du règlement est invalide.');
}
if (js_lt(js_call($GLOBALS['PAY_MODES_'], 'indexOf', js_cf('str_', js_get($p, 'mode_paiement'))), 0)) {
js_cf('fail_', 'Choisissez le mode de paiement.');
}
$regs = js_call($GLOBALS['Db_'], 'all', 'Reglements');
$reste = js_cf('round2_', js_sub(js_cf('Number', js_get($a, 'total')), js_call($__this, 'paid_', $regs, js_get($a, 'achat_id'))));
$m = js_cf('round2_', js_cf('pos_', js_get($p, 'montant'), 'Le montant'));
if (js_gt($m, js_add($reste, 0.005))) {
js_cf('fail_', js_add(js_add('Le montant dépasse le reste à payer (', $reste), ').'));
}
js_call($GLOBALS['Db_'], 'insert', 'Reglements', js_obj(['reglement_id' => js_cf('newId_', 'REG'), 'achat_id' => js_get($a, 'achat_id'), 'date' => js_get($p, 'date'), 'montant' => $m, 'mode_paiement' => js_cf('str_', js_get($p, 'mode_paiement')), 'num_piece' => js_cf('str_', js_get($p, 'num_piece')), 'statut' => 'PAYE', 'saisi_par' => js_get($s, 'user_id')]));
$newReste = js_cf('round2_', js_sub($reste, $m));
js_call($GLOBALS['Db_'], 'update', 'Achats', 'achat_id', js_get($a, 'achat_id'), js_obj(['statut_reglement' => js_cf('statutReglement_', js_cf('Number', js_get($a, 'total')), js_sub(js_cf('Number', js_get($a, 'total')), $newReste))]));
if (js_le($newReste, 0.005)) {
js_call($GLOBALS['Db_'], 'replace', 'Reglements', new JsFn(function($__this, $o = null) use ($a) {
return (js_truthy($__t0 = js_seq(js_get($o, 'achat_id'), js_get($a, 'achat_id'))) ? js_seq(js_get($o, 'statut'), 'PREVU') : $__t0);
}), js_arr([]));
}
js_cf('audit_', $s, 'PAYMENT', 'Achats', js_get($a, 'achat_id'), js_obj(['montant' => $m]));
return js_obj(['reste' => $newReste]);
}), 'cancel' => new JsFn(function($__this, $s = null, $p = null) {
$a = js_call($__this, 'get_', $s, js_get($p, 'achat_id'));
if (js_seq(js_get($a, 'statut_reglement'), 'ANNULE')) {
js_cf('fail_', 'Cet achat est déjà annulé.');
}
$central = js_seq(js_get($a, 'type_achat'), 'CENTRAL');
js_call($GLOBALS['Db_'], 'insertMany', 'Mouvements_Stock', js_call(js_call(js_call($GLOBALS['Db_'], 'all', 'Achats_Lignes'), 'filter', new JsFn(function($__this, $l = null) use ($a) {
return js_seq(js_get($l, 'achat_id'), js_get($a, 'achat_id'));
})), 'map', new JsFn(function($__this, $l = null) use ($p, $a, $central) {
return js_obj(['mvt_id' => js_cf('newId_', 'MVT'), 'date' => ((js_truthy(js_get($p, 'date')) && js_truthy(js_cf('isDate_', js_get($p, 'date')))) ? js_get($p, 'date') : js_get($a, 'date')), 'lieu_type' => (js_truthy($central) ? 'CENTRAL' : 'SITE'), 'site_id' => js_get($a, 'site_id'), 'produit_id' => js_get($l, 'produit_id'), 'type_mvt' => 'ANNULATION_ACHAT', 'quantite' => js_neg(js_cf('Number', js_get($l, 'quantite'))), 'prix_unitaire' => js_get($l, 'prix_achat_reel'), 'montant' => js_neg(js_cf('Number', js_get($l, 'montant'))), 'doc_type' => 'ACHAT', 'doc_id' => js_get($a, 'achat_id')]);
})));
js_call(js_call(js_call($GLOBALS['Db_'], 'all', 'Reglements'), 'filter', new JsFn(function($__this, $r = null) use ($a) {
return js_seq(js_get($r, 'achat_id'), js_get($a, 'achat_id'));
})), 'forEach', new JsFn(function($__this, $r = null) {
js_call($GLOBALS['Db_'], 'update', 'Reglements', 'reglement_id', js_get($r, 'reglement_id'), js_obj(['statut' => 'ANNULE']));
}));
js_call($GLOBALS['Db_'], 'update', 'Achats', 'achat_id', js_get($a, 'achat_id'), js_obj(['statut_reglement' => 'ANNULE']));
js_cf('audit_', $s, 'CANCEL', 'Achats', js_get($a, 'achat_id'), js_obj(['motif' => js_cf('str_', js_get($p, 'motif'))]));
return true;
})]);
}];
