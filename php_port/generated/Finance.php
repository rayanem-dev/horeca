<?php
// Fichier généré à partir de Finance.gs par outils/php_transpile.cjs — ne pas modifier à la main.
return ['decl' => function () {

}, 'run' => function () {
$GLOBALS['BC_ENGAGES_'] = js_arr(['A_VALIDER', 'ATTENTE_GERANT', 'VALIDE', 'COMMANDE', 'PARTIEL']);
$GLOBALS['BC_STATUTS_LIBELLES_'] = js_obj(['BROUILLON' => 'Brouillon', 'A_VALIDER' => 'À valider (cellule opération)', 'ATTENTE_GERANT' => 'En attente d\'approbation du Gérant', 'VALIDE' => 'Validé, à envoyer', 'COMMANDE' => 'Commandé', 'PARTIEL' => 'Partiellement reçu', 'RECU' => 'Reçu', 'CLOS' => 'Clos (reliquat abandonné)', 'ANNULE' => 'Annulé']);
$GLOBALS['Paiements_'] = js_obj(['factures_' => new JsFn(function($__this) {
$fournisseurs = js_obj([]);
js_call(js_call($GLOBALS['Db_'], 'all', 'Fournisseurs'), 'forEach', new JsFn(function($__this, $f = null) use ($fournisseurs) {
js_set($fournisseurs, js_get($f, 'fournisseur_id'), $f);
}));
$sites = js_obj([]);
js_call(js_call($GLOBALS['Db_'], 'all', 'Sites'), 'forEach', new JsFn(function($__this, $x = null) use ($sites) {
js_set($sites, js_get($x, 'site_id'), js_get($x, 'nom'));
}));
$regs = js_call($GLOBALS['Db_'], 'all', 'Reglements');
$payes = js_obj([]);
$echeances = js_obj([]);
js_call($regs, 'forEach', new JsFn(function($__this, $r = null) use ($payes, $echeances) {
if (js_seq(js_get($r, 'statut'), 'PAYE')) {
js_set($payes, js_get($r, 'achat_id'), js_cf('round2_', js_add((js_truthy($__t0 = js_get($payes, js_get($r, 'achat_id'))) ? $__t0 : 0), js_cf('Number', js_get($r, 'montant')))));
} else {
if (js_seq(js_get($r, 'statut'), 'PREVU')) {
$e = js_call(js_cf('String', js_get($r, 'echeance')), 'slice', 0, 10);
if ((js_truthy($e) && (!js_truthy(js_get($echeances, js_get($r, 'achat_id'))) || js_lt($e, js_get($echeances, js_get($r, 'achat_id')))))) {
js_set($echeances, js_get($r, 'achat_id'), $e);
}
}
}
}));
$auj = js_cf('today_');
return js_call(js_call(js_call(js_call($GLOBALS['Db_'], 'all', 'Achats'), 'filter', new JsFn(function($__this, $a = null) {
return !js_seq(js_get($a, 'statut_reglement'), 'ANNULE');
})), 'map', new JsFn(function($__this, $a = null) use ($payes, $echeances, $fournisseurs, $sites, $auj) {
$paye = (js_truthy($__t0 = js_get($payes, js_get($a, 'achat_id'))) ? $__t0 : 0);
$reste = js_call($GLOBALS['Math'], 'max', 0, js_cf('round2_', js_sub(js_cf('Number', js_get($a, 'total')), $paye)));
$ech = (js_gt($reste, 0) ? (js_truthy($__t1 = js_get($echeances, js_get($a, 'achat_id'))) ? $__t1 : '') : '');
return js_obj(['achat_id' => js_get($a, 'achat_id'), 'date' => js_call(js_cf('String', js_get($a, 'date')), 'slice', 0, 10), 'fournisseur_id' => js_get($a, 'fournisseur_id'), 'fournisseur_nom' => (js_truthy($__t2 = js_get((js_truthy($__t3 = js_get($fournisseurs, js_get($a, 'fournisseur_id'))) ? $__t3 : js_obj([])), 'nom')) ? $__t2 : ''), 'num_document' => js_get($a, 'num_document'), 'destination' => (js_seq(js_get($a, 'type_achat'), 'CENTRAL') ? 'Magasin Central' : js_add('Achat local — ', (js_truthy($__t4 = js_get($sites, js_get($a, 'site_id'))) ? $__t4 : js_get($a, 'site_id')))), 'total' => js_cf('round2_', js_cf('Number', js_get($a, 'total'))), 'paye' => $paye, 'reste' => $reste, 'echeance' => $ech, 'en_retard' => (js_truthy($__t5 = (js_truthy($__t6 = js_gt($reste, 0)) ? !!js_truthy($ech) : $__t6)) ? js_lt($ech, $auj) : $__t5), 'statut' => (js_le($reste, 0.005) ? 'PAYE' : (js_gt($paye, 0) ? 'PARTIEL' : 'A_PAYER'))]);
})), 'sort', new JsFn(function($__this, $a = null, $b = null) {
return (js_lt(js_cf('String', js_get($b, 'date')), js_cf('String', js_get($a, 'date'))) ? (-1) : 1);
}));
}), 'echeancesDepassees_' => new JsFn(function($__this) {
return js_len(js_call(js_call($__this, 'factures_'), 'filter', new JsFn(function($__this, $f = null) {
return js_get($f, 'en_retard');
})));
}), 'bootstrap' => new JsFn(function($__this, $s = null) {
$factures = js_call($__this, 'factures_');
$users = js_call($GLOBALS['Db_'], 'all', 'Users');
$achats = js_obj([]);
js_call($factures, 'forEach', new JsFn(function($__this, $f = null) use ($achats) {
js_set($achats, js_get($f, 'achat_id'), $f);
}));
$reglements = js_call(js_call(js_call(js_call($GLOBALS['Db_'], 'all', 'Reglements'), 'filter', new JsFn(function($__this, $r = null) use ($achats) {
return (js_truthy($__t0 = js_seq(js_get($r, 'statut'), 'PAYE')) ? js_get($achats, js_get($r, 'achat_id')) : $__t0);
})), 'map', new JsFn(function($__this, $r = null) use ($achats, $users) {
$f = js_get($achats, js_get($r, 'achat_id'));
return js_obj(['reglement_id' => js_get($r, 'reglement_id'), 'achat_id' => js_get($r, 'achat_id'), 'date' => js_call(js_cf('String', js_get($r, 'date')), 'slice', 0, 10), 'montant' => js_cf('round2_', js_cf('Number', js_get($r, 'montant'))), 'mode_paiement' => js_get($r, 'mode_paiement'), 'num_piece' => js_get($r, 'num_piece'), 'fournisseur_nom' => js_get($f, 'fournisseur_nom'), 'num_document' => js_get($f, 'num_document'), 'total_facture' => js_get($f, 'total'), 'saisi_par_nom' => js_cf('userName_', $users, js_get($r, 'saisi_par'))]);
})), 'sort', new JsFn(function($__this, $a = null, $b = null) {
return (js_lt(js_cf('String', js_get($b, 'date')), js_cf('String', js_get($a, 'date'))) ? (-1) : 1);
}));
$fNom = js_obj([]);
js_call(js_call($GLOBALS['Db_'], 'all', 'Fournisseurs'), 'forEach', new JsFn(function($__this, $f = null) use ($fNom) {
js_set($fNom, js_get($f, 'fournisseur_id'), js_get($f, 'nom'));
}));
$engagements = js_arr([]);
try {
$lignes = js_call($GLOBALS['Db_'], 'all', 'Bons_Commande_Lignes');
($engagements = js_call(js_call(js_call(js_call($GLOBALS['Db_'], 'all', 'Bons_Commande'), 'filter', new JsFn(function($__this, $b = null) {
return js_ge(js_call($GLOBALS['BC_ENGAGES_'], 'indexOf', js_get($b, 'statut')), 0);
})), 'map', new JsFn(function($__this, $b = null) use ($lignes, $fNom) {
$ls = js_call($lignes, 'filter', new JsFn(function($__this, $l = null) use ($b) {
return js_seq(js_get($l, 'bc_id'), js_get($b, 'bc_id'));
}));
$total = js_cf('round2_', js_call($ls, 'reduce', new JsFn(function($__this, $t = null, $l = null) {
return js_add($t, js_mul(js_cf('Number', js_get($l, 'quantite')), js_cf('Number', (js_truthy($__t0 = js_get($l, 'prix_unitaire')) ? $__t0 : 0))));
}), 0));
$reste = js_cf('round2_', js_call($ls, 'reduce', new JsFn(function($__this, $t = null, $l = null) {
return js_add($t, js_mul(js_call($GLOBALS['Math'], 'max', 0, js_sub(js_cf('Number', js_get($l, 'quantite')), js_cf('Number', (js_truthy($__t0 = js_get($l, 'qte_recue')) ? $__t0 : 0)))), js_cf('Number', (js_truthy($__t1 = js_get($l, 'prix_unitaire')) ? $__t1 : 0))));
}), 0));
return js_obj(['bc_id' => js_get($b, 'bc_id'), 'numero' => js_get($b, 'numero'), 'date' => js_call(js_cf('String', js_get($b, 'date')), 'slice', 0, 10), 'fournisseur_nom' => (js_truthy($__t0 = js_get($fNom, js_get($b, 'fournisseur_id'))) ? $__t0 : ''), 'statut' => js_get($b, 'statut'), 'statut_libelle' => js_get($GLOBALS['BC_STATUTS_LIBELLES_'], js_get($b, 'statut')), 'montant' => $total, 'engage' => (js_seq(js_get($b, 'statut'), 'PARTIEL') ? $reste : $total), 'gerant_requis' => js_cf('toBool_', js_get($b, 'gerant_requis'))]);
})), 'sort', new JsFn(function($__this, $a = null, $b = null) {
return (js_lt(js_cf('String', js_get($b, 'numero')), js_cf('String', js_get($a, 'numero'))) ? (-1) : 1);
})));
} catch (\Throwable $__ex) {
$e = js_err($__ex);
($engagements = js_arr([]));
}
$pos = js_call($GLOBALS['Stock_'], 'positions');
$prods = js_obj([]);
js_call(js_call($GLOBALS['Db_'], 'all', 'Catalogue_Produits'), 'forEach', new JsFn(function($__this, $p = null) use ($prods) {
js_set($prods, js_get($p, 'produit_id'), $p);
}));
$valeur = new JsFn(function($__this, $b = null) use ($prods) {
return js_cf('round2_', js_call(js_call($GLOBALS['Object'], 'keys', (js_truthy($__t0 = $b) ? $__t0 : js_obj([]))), 'reduce', new JsFn(function($__this, $t = null, $pid = null) use ($b, $prods) {
$x = js_get($b, $pid);
$pr = (js_truthy($__t0 = js_get($prods, $pid)) ? $__t0 : js_obj([]));
return js_add($t, js_mul(js_get($x, 'q'), (!js_eq(js_get($x, 'pu'), null) ? js_get($x, 'pu') : js_cf('Number', (js_truthy($__t1 = js_get($pr, 'prix_reference')) ? $__t1 : 0)))));
}), 0));
});
$sitesNom = js_obj([]);
js_call(js_call($GLOBALS['Db_'], 'all', 'Sites'), 'forEach', new JsFn(function($__this, $x = null) use ($sitesNom) {
js_set($sitesNom, js_get($x, 'site_id'), js_get($x, 'nom'));
}));
$valorisation = js_arr([js_obj(['lieu' => 'Magasin Central', 'valeur' => js_callf($valeur, js_get($pos, 'CENTRAL|'))])]);
js_call(js_call(js_call($GLOBALS['Object'], 'keys', $pos), 'filter', new JsFn(function($__this, $k = null) {
return js_seq(js_call($k, 'indexOf', 'SITE|'), 0);
})), 'forEach', new JsFn(function($__this, $k = null) use ($valorisation, $sitesNom, $valeur, $pos) {
js_call($valorisation, 'push', js_obj(['lieu' => (js_truthy($__t0 = js_get($sitesNom, js_call($k, 'slice', 5))) ? $__t0 : js_call($k, 'slice', 5)), 'valeur' => js_callf($valeur, js_get($pos, $k))]));
}));
$mois = js_call(js_cf('today_'), 'slice', 0, 7);
$somme = new JsFn(function($__this, $arr = null, $f = null) {
return js_cf('round2_', js_call($arr, 'reduce', new JsFn(function($__this, $t = null, $x = null) use ($f) {
return js_add($t, js_callf($f, $x));
}), 0));
});
$parFour = js_obj([]);
js_call($factures, 'forEach', new JsFn(function($__this, $f = null) use ($parFour) {
$o = (js_truthy($__t0 = js_get($parFour, js_get($f, 'fournisseur_nom'))) ? $__t0 : js_set($parFour, js_get($f, 'fournisseur_nom'), js_obj(['fournisseur' => js_get($f, 'fournisseur_nom'), 'achats' => 0, 'paye' => 0, 'reste' => 0, 'engage' => 0])));
js_set($o, 'achats', js_cf('round2_', js_add(js_get($o, 'achats'), js_get($f, 'total'))));
js_set($o, 'paye', js_cf('round2_', js_add(js_get($o, 'paye'), js_get($f, 'paye'))));
js_set($o, 'reste', js_cf('round2_', js_add(js_get($o, 'reste'), js_get($f, 'reste'))));
}));
js_call($engagements, 'forEach', new JsFn(function($__this, $e = null) use ($parFour) {
$o = (js_truthy($__t0 = js_get($parFour, js_get($e, 'fournisseur_nom'))) ? $__t0 : js_set($parFour, js_get($e, 'fournisseur_nom'), js_obj(['fournisseur' => (js_truthy($__t1 = js_get($e, 'fournisseur_nom')) ? $__t1 : '—'), 'achats' => 0, 'paye' => 0, 'reste' => 0, 'engage' => 0])));
js_set($o, 'engage', js_cf('round2_', js_add(js_get($o, 'engage'), js_get($e, 'engage'))));
}));
return js_obj(['canPay' => js_seq(js_get($s, 'role'), 'DAF'), 'seuil' => js_call($GLOBALS['BonsCommande_'], 'seuil_'), 'synthese' => js_obj(['achats_mois' => js_callf($somme, js_call($factures, 'filter', new JsFn(function($__this, $f = null) use ($mois) {
return js_seq(js_call(js_get($f, 'date'), 'slice', 0, 7), $mois);
})), new JsFn(function($__this, $f = null) {
return js_get($f, 'total');
})), 'achats_total' => js_callf($somme, $factures, new JsFn(function($__this, $f = null) {
return js_get($f, 'total');
})), 'dettes' => js_callf($somme, $factures, new JsFn(function($__this, $f = null) {
return js_get($f, 'reste');
})), 'echeances_depassees' => js_len(js_call($factures, 'filter', new JsFn(function($__this, $f = null) {
return js_get($f, 'en_retard');
}))), 'montant_en_retard' => js_callf($somme, js_call($factures, 'filter', new JsFn(function($__this, $f = null) {
return js_get($f, 'en_retard');
})), new JsFn(function($__this, $f = null) {
return js_get($f, 'reste');
})), 'engagements' => js_callf($somme, $engagements, new JsFn(function($__this, $e = null) {
return js_get($e, 'engage');
})), 'stock' => js_callf($somme, $valorisation, new JsFn(function($__this, $v = null) {
return js_get($v, 'valeur');
})), 'paye_mois' => js_callf($somme, js_call($reglements, 'filter', new JsFn(function($__this, $r = null) use ($mois) {
return js_seq(js_call(js_get($r, 'date'), 'slice', 0, 7), $mois);
})), new JsFn(function($__this, $r = null) {
return js_get($r, 'montant');
}))]), 'factures' => $factures, 'reglements' => $reglements, 'engagements' => $engagements, 'valorisation' => $valorisation, 'par_fournisseur' => js_call(js_call(js_call($GLOBALS['Object'], 'keys', $parFour), 'map', new JsFn(function($__this, $k = null) use ($parFour) {
return js_get($parFour, $k);
})), 'sort', new JsFn(function($__this, $a = null, $b = null) {
return js_sub(js_sub(js_add(js_get($b, 'reste'), js_get($b, 'engage')), js_get($a, 'reste')), js_get($a, 'engage'));
}))]);
})]);
}];
