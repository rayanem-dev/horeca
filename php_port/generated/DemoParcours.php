<?php
// Fichier généré à partir de DemoParcours.gs par outils/php_transpile.cjs — ne pas modifier à la main.
return ['decl' => function () {
$GLOBALS['demoEtapes'] = new JsFn(function($__this) {
js_cf('ownerOnly_');
$ko = js_call($GLOBALS['DEMO_ETAPES_'], 'filter', new JsFn(function($__this, $e = null) {
return !js_truthy(js_get($e, 'ok'));
}));
js_call($GLOBALS['Logger'], 'log', js_add(js_add(js_add(js_add('Parcours de démonstration : ', js_sub(js_len($GLOBALS['DEMO_ETAPES_']), js_len($ko))), ' étape(s) réussie(s), '), js_len($ko)), ' échec(s).'));
js_call($ko, 'forEach', new JsFn(function($__this, $e = null) {
js_call($GLOBALS['Logger'], 'log', js_add(js_add(js_add('  ✗ ', js_get($e, 'libelle')), ' → '), js_get($e, 'erreur')));
}));
return $GLOBALS['DEMO_ETAPES_'];
});
$GLOBALS['demoParcours_'] = new JsFn(function($__this) {
js_set($GLOBALS['DEMO_ETAPES_'], 'length', 0);
$PW = $GLOBALS['DEMO_PW_'];
$S1 = 'DEMO-S1';
$S2 = 'DEMO-S2';
$C1 = 'DEMO-C1';
$auj = js_cf('today_');
$hier = js_cf('addDaysStr_', $auj, (-1));
$avant = js_cf('addDaysStr_', $auj, (-2));
$tok = js_obj([]);
js_call(js_arr(['dop', 'superviseur', 'achat', 'daf', 'rb1', 'chef1', 'mag1', 'rb2']), 'forEach', new JsFn(function($__this, $l = null) use ($tok) {
$u = js_call($GLOBALS['Db_'], 'find', 'Users', new JsFn(function($__this, $x = null) use ($l) {
return js_seq(js_get($x, 'login'), js_add('demo.', $l));
}));
if (js_truthy($u)) {
js_set($tok, $l, js_get(js_call($GLOBALS['Auth_'], 'create_', $u), 'token'));
}
}));
$adm = js_call($GLOBALS['Db_'], 'find', 'Users', new JsFn(function($__this, $x = null) {
return (js_truthy($__t0 = js_seq(js_get($x, 'role'), 'ADMIN')) ? js_cf('toBool_', js_get($x, 'actif')) : $__t0);
}));
$sGerant = null;
if (js_truthy($adm)) {
($sGerant = js_get(js_call($GLOBALS['Auth_'], 'create_', $adm), 'session'));
js_set($sGerant, 'mustChange', false);
js_set($tok, 'gerant', 'direct');
}
$t0 = js_call($GLOBALS['Date'], 'now');
$go = new JsFn(function($__this, $libelle = null, $who = null, $action = null, $payload = null) use ($t0, $tok, &$sGerant) {
try {
if (js_gt(js_sub(js_call($GLOBALS['Date'], 'now'), $t0), 270000)) {
throw new JsThrow(js_new('Error', ['temps d\'exécution Google presque écoulé : étape non faite']));
}
if (!js_truthy(js_get($tok, $who))) {
throw new JsThrow(js_new('Error', [js_add(js_add('compte « ', $who), ' » absent')]));
}
$data = null;
if (js_seq($who, 'gerant')) {
$a = js_get($GLOBALS['ACTIONS_'], $action);
if (!js_truthy($a)) {
throw new JsThrow(js_new('Error', ['action inconnue']));
}
($data = js_call($a, 'fn', $sGerant, (js_truthy($__t0 = $payload) ? $__t0 : js_obj([]))));
} else {
$r = js_cf('apiCall', js_get($tok, $who), $action, (js_truthy($__t1 = $payload) ? $__t1 : js_obj([])));
if (!js_truthy(js_get($r, 'ok'))) {
throw new JsThrow(js_new('Error', [js_get($r, 'error')]));
}
($data = js_get($r, 'data'));
}
js_call($GLOBALS['DEMO_ETAPES_'], 'push', js_obj(['ok' => true, 'libelle' => $libelle]));
return $data;
} catch (\Throwable $__ex) {
$e = js_err($__ex);
js_call($GLOBALS['DEMO_ETAPES_'], 'push', js_obj(['ok' => false, 'libelle' => $libelle, 'erreur' => js_get($e, 'message')]));
return null;
}
});
$nom = new JsFn(function($__this, $login = null) {
$u = js_call($GLOBALS['Db_'], 'find', 'Users', new JsFn(function($__this, $x = null) use ($login) {
return js_seq(js_get($x, 'login'), js_add('demo.', $login));
}));
return (js_truthy($u) ? js_call(js_add(js_add((js_truthy($__t0 = js_get($u, 'prenom')) ? $__t0 : ''), ' '), js_get($u, 'nom')), 'trim') : '');
});
$prods = js_call(js_call($GLOBALS['Db_'], 'all', 'Catalogue_Produits'), 'filter', new JsFn(function($__this, $p = null) {
return js_cf('toBool_', js_get($p, 'actif'));
}));
$P = js_call($prods, 'slice', 0, 12);
$PX = (js_gt(js_len($prods), 14) ? js_get($prods, 13) : null);
$id = new JsFn(function($__this, $p = null) {
return js_get($p, 'produit_id');
});
$prix = new JsFn(function($__this, $p = null) {
return (js_gt(js_cf('Number', js_get($p, 'prix_reference')), 0) ? js_cf('Number', js_get($p, 'prix_reference')) : 100);
});
$ligneCmd = new JsFn(function($__this, $c = null, $p = null) {
return js_call(js_get($c, 'lignes'), 'find', new JsFn(function($__this, $l = null) use ($p) {
return js_seq(js_get($l, 'produit_id'), $p);
}));
});
$ef = js_callf($go, 'Effectifs : lecture du jour', 'rb2', 'effectifs.bootstrap', js_obj(['site_id' => $S2, 'date' => $hier]));
if (js_truthy($ef)) {
js_callf($go, 'Effectifs : saisie des prévus, préparés et servis', 'rb2', 'effectifs.save', js_obj(['site_id' => $S2, 'date' => $hier, 'clients' => js_call(js_get($ef, 'clients'), 'map', new JsFn(function($__this, $c = null) {
return js_obj(['client_id' => js_get($c, 'client_id'), 'lignes' => js_call(js_get($c, 'lignes'), 'map', new JsFn(function($__this, $l = null) {
return js_obj(['repas_type' => js_get($l, 'repas_type'), 'prevus' => js_get($l, 'prevus'), 'prepares' => js_get($l, 'prevus'), 'servis' => js_call($GLOBALS['Math'], 'max', 0, js_sub(js_cf('Number', js_get($l, 'prevus')), 3))]);
}))]);
}))]));
}
$lignesC = js_call(js_arr([js_obj(['produit_id' => js_callf($id, js_get($P, 0)), 'qte_demandee' => 20]), js_obj(['produit_id' => js_callf($id, js_get($P, 1)), 'qte_demandee' => 12])]), 'concat', (js_truthy($PX) ? js_arr([js_obj(['produit_id' => js_callf($id, $PX), 'qte_demandee' => 15])]) : js_arr([])));
js_callf($go, 'Commande de site : création', 'rb1', 'commandes.save', js_obj(['site_id' => $S1, 'date_livraison' => js_cf('addDaysStr_', $auj, 1), 'commentaire' => 'Commande de la semaine', 'lignes' => $lignesC]));
$cb = js_callf($go, 'Commandes : lecture', 'dop', 'commandes.bootstrap');
$cmd = (js_truthy($__t0 = $cb) ? js_get(js_call(js_get($cb, 'commandes'), 'filter', new JsFn(function($__this, $c = null) {
return (js_truthy($__t0 = js_seq(js_get($c, 'statut'), 'EN_ATTENTE')) ? js_ge(js_call(js_get($c, 'commentaire'), 'indexOf', 'Commande de la semaine'), 0) : $__t0);
})), 0) : $__t0);
if (js_truthy($cmd)) {
js_callf($go, 'Commande : validation par la cellule opération', 'dop', 'commandes.validate', js_obj(['commande_id' => js_get($cmd, 'commande_id'), 'lignes' => js_call(js_get($cmd, 'lignes'), 'map', new JsFn(function($__this, $l = null) {
return js_obj(['ligne_id' => js_get($l, 'ligne_id'), 'qte_validee' => js_get($l, 'qte_demandee'), 'motif_ajustement' => '']);
}))]));
js_callf($go, 'Commande : expédition (bon de livraison, demande d\'achat pour le manquant)', 'dop', 'commandes.dispatch', js_obj(['commande_id' => js_get($cmd, 'commande_id')]));
}
$rb = js_callf($go, 'Réceptions du site : lecture', 'rb1', 'receptions.bootstrap');
if (((js_truthy($rb) && js_truthy(js_get($rb, 'pending'))) && js_truthy(js_len(js_get($rb, 'pending'))))) {
js_call(js_get($rb, 'pending'), 'forEach', new JsFn(function($__this, $bl = null, $i = null) use ($go) {
js_callf($go, js_add('Réception du bon de livraison ', (js_truthy($__t0 = js_get($bl, 'numero')) ? $__t0 : '')), 'rb1', 'receptions.save', js_obj(['bl_id' => js_get($bl, 'bl_id'), 'commentaire' => (js_seq($i, 0) ? 'Un colis abîmé' : ''), 'lignes' => js_call(js_get($bl, 'lignes'), 'map', new JsFn(function($__this, $l = null, $k = null) use ($i) {
$q = js_cf('Number', js_get($l, 'quantite'));
$ecart = (js_truthy($__t0 = js_seq($i, 0)) ? js_seq($k, 0) : $__t0);
return js_obj(['produit_id' => js_get($l, 'produit_id'), 'qte_recue' => $q, 'qte_conforme' => (js_truthy($ecart) ? js_call($GLOBALS['Math'], 'max', 0, js_sub($q, 2)) : $q), 'anomalie' => (js_truthy($ecart) ? 'Avarie à la livraison (2 unités)' : '')]);
}))]));
}));
}
js_callf($go, 'Bons de commande : fournisseur habituel de la famille Viandes et poissons', 'achat', 'bonsCommande.saveRegle', js_obj(['portee' => 'FAMILLE', 'cible_id' => 'VP', 'fournisseur_id' => 'DEMO-F1']));
js_callf($go, 'Bons de commande : génération à partir des demandes et des seuils', 'achat', 'bonsCommande.generate', js_obj(['soumettre' => false]));
$bb = js_callf($go, 'Bons de commande : lecture', 'achat', 'bonsCommande.bootstrap');
$brouillons = (js_truthy($bb) ? js_call(js_get($bb, 'bons'), 'filter', new JsFn(function($__this, $b = null) {
return js_seq(js_get($b, 'statut'), 'BROUILLON');
})) : js_arr([]));
js_call(js_call($brouillons, 'slice', 0, 2), 'forEach', new JsFn(function($__this, $b = null, $i = null) use ($go, $auj, $prods, $prix) {
js_callf($go, js_add(js_add('Bon ', (js_truthy($__t0 = js_get($b, 'numero')) ? $__t0 : js_add($i, 1))), ' : fournisseur et prix'), 'achat', 'bonsCommande.save', js_obj(['bc_id' => js_get($b, 'bc_id'), 'fournisseur_id' => 'DEMO-F1', 'date' => $auj, 'commentaire' => 'Réapprovisionnement', 'lignes' => js_call(js_get($b, 'lignes'), 'map', new JsFn(function($__this, $l = null) use ($prods, $prix) {
$pr = js_call($prods, 'find', new JsFn(function($__this, $x = null) use ($l) {
return js_seq(js_get($x, 'produit_id'), js_get($l, 'produit_id'));
}));
return js_obj(['produit_id' => js_get($l, 'produit_id'), 'quantite' => js_get($l, 'quantite'), 'prix_unitaire' => (js_truthy($pr) ? js_callf($prix, $pr) : 100)]);
}))]));
js_callf($go, js_add(js_add('Bon ', (js_truthy($__t1 = js_get($b, 'numero')) ? $__t1 : js_add($i, 1))), ' : soumission à la cellule opération'), 'achat', 'bonsCommande.submit', js_obj(['bc_id' => js_get($b, 'bc_id')]));
js_callf($go, js_add(js_add('Bon ', (js_truthy($__t2 = js_get($b, 'numero')) ? $__t2 : js_add($i, 1))), ' : validation par la cellule opération'), 'dop', 'bonsCommande.validateOps', js_obj(['bc_id' => js_get($b, 'bc_id')]));
}));
$gros = js_callf($go, 'Bon au-dessus du seuil : création', 'achat', 'bonsCommande.save', js_obj(['fournisseur_id' => 'DEMO-F1', 'date' => $auj, 'commentaire' => 'Commande groupée (au-dessus du seuil du Gérant)', 'lignes' => js_arr([js_obj(['produit_id' => js_callf($id, js_get($P, 2)), 'quantite' => 2500, 'prix_unitaire' => js_call($GLOBALS['Math'], 'max', js_callf($prix, js_get($P, 2)), 600)])])]));
$bb2 = js_callf($go, 'Bons de commande : relecture', 'achat', 'bonsCommande.bootstrap');
$bgros = (js_truthy($__t1 = $bb2) ? js_get(js_call(js_get($bb2, 'bons'), 'filter', new JsFn(function($__this, $b = null) {
return (js_truthy($__t0 = js_get($b, 'commentaire')) ? js_seq(js_call(js_get($b, 'commentaire'), 'indexOf', 'Commande groupée'), 0) : $__t0);
})), 0) : $__t1);
if (js_truthy($bgros)) {
js_callf($go, 'Gros bon : soumission', 'achat', 'bonsCommande.submit', js_obj(['bc_id' => js_get($bgros, 'bc_id')]));
js_callf($go, 'Gros bon : validation par la cellule opération', 'dop', 'bonsCommande.validateOps', js_obj(['bc_id' => js_get($bgros, 'bc_id')]));
js_callf($go, 'Gros bon : approbation du Gérant (montant au-dessus du seuil)', 'gerant', 'bonsCommande.approveGerant', js_obj(['bc_id' => js_get($bgros, 'bc_id')]));
js_callf($go, 'Gros bon : envoi au fournisseur', 'achat', 'bonsCommande.send', js_obj(['bc_id' => js_get($bgros, 'bc_id')]));
$lg = (js_truthy($__t2 = js_get($bgros, 'lignes')) ? $__t2 : js_arr([]));
js_callf($go, 'Gros bon : réception partielle', 'achat', 'bonsCommande.receive', js_obj(['bc_id' => js_get($bgros, 'bc_id'), 'date' => $auj, 'num_document' => 'FAC-DEMO-0001', 'lignes' => js_call($lg, 'map', new JsFn(function($__this, $l = null) {
return js_obj(['ligne_id' => js_get($l, 'ligne_id'), 'quantite' => js_call($GLOBALS['Math'], 'round', js_div(js_cf('Number', js_get($l, 'quantite')), 2))]);
}))]));
js_callf($go, 'Gros bon : réception de la suite', 'achat', 'bonsCommande.receive', js_obj(['bc_id' => js_get($bgros, 'bc_id'), 'date' => $auj, 'num_document' => 'FAC-DEMO-0002', 'lignes' => js_arr([])]));
}
js_call(js_call($brouillons, 'slice', 0, 2), 'forEach', new JsFn(function($__this, $b = null, $i = null) use ($go, $auj) {
js_callf($go, js_add(js_add('Bon ', (js_truthy($__t0 = js_get($b, 'numero')) ? $__t0 : js_add($i, 1))), ' : envoi au fournisseur'), 'achat', 'bonsCommande.send', js_obj(['bc_id' => js_get($b, 'bc_id')]));
js_callf($go, js_add(js_add('Bon ', (js_truthy($__t1 = js_get($b, 'numero')) ? $__t1 : js_add($i, 1))), ' : réception'), 'achat', 'bonsCommande.receive', js_obj(['bc_id' => js_get($b, 'bc_id'), 'date' => $auj, 'num_document' => js_add('FAC-DEMO-1', $i), 'lignes' => js_arr([])]));
}));
$pb = js_callf($go, 'Finances : lecture des factures', 'daf', 'paiements.bootstrap');
$factures = (js_truthy($pb) ? (js_truthy($__t3 = (js_truthy($__t4 = (js_truthy($__t5 = js_get($pb, 'factures')) ? $__t5 : js_get($pb, 'achats'))) ? $__t4 : js_get($pb, 'dettes'))) ? $__t3 : js_arr([])) : js_arr([]));
js_call(js_call($factures, 'slice', 0, 3), 'forEach', new JsFn(function($__this, $f = null, $i = null) use ($go, $auj) {
$reste = js_cf('Number', (!js_eq(js_get($f, 'reste'), null) ? js_get($f, 'reste') : js_get($f, 'total')));
if (!js_gt($reste, 0)) {
return null;
}
js_callf($go, js_add(js_add(js_add('Paiement ', (js_seq($i, 0) ? 'partiel' : 'soldé')), ' de la facture '), (js_truthy($__t0 = js_get($f, 'num_document')) ? $__t0 : '')), 'daf', 'achats.addReglement', js_obj(['achat_id' => js_get($f, 'achat_id'), 'date' => $auj, 'montant' => (js_seq($i, 0) ? js_div(js_call($GLOBALS['Math'], 'round', js_mul(js_div($reste, 2), 100)), 100) : $reste), 'mode_paiement' => (js_seq($i, 0) ? 'Virement' : 'Chèque'), 'num_piece' => js_add('PAY-DEMO-', js_add($i, 1))]));
}));
$iv = js_callf($go, 'Inventaire : chargement de la famille VP', 'rb1', 'inventaires.start', js_obj(['site_id' => $S1, 'categorie_id' => 'VP']));
if ((js_truthy($iv) && js_truthy(js_len(js_get($iv, 'produits'))))) {
js_callf($go, 'Inventaire : soumission du comptage (un écart)', 'rb1', 'inventaires.submit', js_obj(['site_id' => $S1, 'categorie_id' => 'VP', 'date' => $auj, 'lignes' => js_call(js_get($iv, 'produits'), 'map', new JsFn(function($__this, $l = null, $i = null) {
return js_obj(['produit_id' => js_get($l, 'produit_id'), 'qte_comptee' => (js_seq($i, 0) ? js_call($GLOBALS['Math'], 'max', 0, js_sub(js_cf('Number', js_get($l, 'qte_theorique')), 1.5)) : js_get($l, 'qte_theorique'))]);
}))]));
$ib = js_callf($go, 'Inventaires : lecture', 'dop', 'inventaires.bootstrap');
$inv = (js_truthy($__t6 = $ib) ? js_get(js_call((js_truthy($__t7 = (js_truthy($__t8 = js_get($ib, 'inventaires')) ? $__t8 : js_get($ib, 'list'))) ? $__t7 : js_arr([])), 'filter', new JsFn(function($__this, $x = null) use ($S1) {
return (js_truthy($__t0 = js_seq(js_get($x, 'statut'), 'SOUMIS')) ? js_seq(js_get($x, 'site_id'), $S1) : $__t0);
})), 0) : $__t6);
if (js_truthy($inv)) {
js_callf($go, 'Inventaire : validation et ajustement du stock', 'dop', 'inventaires.validate', js_obj(['inventaire_id' => js_get($inv, 'inventaire_id'), 'approve' => true]));
}
}
js_callf($go, 'Cession de produits entre le site Nord et le site Sud', 'dop', 'cessions.create', js_obj(['site_source_id' => $S1, 'site_dest_id' => $S2, 'lignes' => js_arr([js_obj(['produit_id' => js_callf($id, js_get($P, 3)), 'quantite' => 3]), js_obj(['produit_id' => js_callf($id, js_get($P, 4)), 'quantite' => 2])])]));
js_callf($go, 'Recette : création d\'une fiche technique', 'dop', 'recettes.save', js_obj(['nom' => 'Gratin de pâtes', 'nom_ar' => '', 'categorie' => 'Plat', 'base_personnes' => 100, 'actif' => true, 'note' => 'DEMO-recette', 'lignes' => js_arr([js_obj(['produit_id' => js_callf($id, js_get($P, 5)), 'quantite' => 12]), js_obj(['produit_id' => js_callf($id, js_get($P, 6)), 'quantite' => 8])])]));
$mj = js_callf($go, 'Menus du site Nord : lecture', 'chef1', 'menus.day', js_obj(['site_id' => $S1, 'date' => $auj]));
$mn = (js_truthy($__t9 = $mj) ? js_get(js_call(js_get($mj, 'menus'), 'filter', new JsFn(function($__this, $m = null) {
return js_seq(js_get($m, 'statut'), 'BROUILLON');
})), 0) : $__t9);
if (js_truthy($mn)) {
js_callf($go, 'Bon de sortie : signature électronique du chef (demandeur)', 'chef1', 'menus.sign', js_obj(['menu_id' => js_get($mn, 'menu_id'), 'signe_nom' => js_callf($nom, 'chef1'), 'signe_poste' => 'Chef de cuisine', 'esign_pw' => $PW]));
js_callf($go, 'Bon de sortie : validation de la sortie par le magasinier (signature électronique)', 'mag1', 'menus.sortir', js_obj(['menu_id' => js_get($mn, 'menu_id'), 'sorti_nom' => js_callf($nom, 'mag1'), 'sorti_poste' => 'Magasinier', 'esign_pw' => $PW, 'lignes' => js_call(js_get($mn, 'lignes'), 'map', new JsFn(function($__this, $l = null) {
return js_obj(['produit_id' => js_get($l, 'produit_id'), 'qte_sortie' => js_get($l, 'qte_demandee'), 'motif' => '']);
}))]));
}
js_callf($go, 'Menu du site Sud : création', 'rb2', 'menus.save', js_obj(['site_id' => $S2, 'date' => $hier, 'repas_type' => 'DEJ', 'personnes' => 150, 'plat_ids' => js_arr(['DEMO-R2'])]));
$m2 = js_callf($go, 'Menus du site Sud : lecture', 'rb2', 'menus.day', js_obj(['site_id' => $S2, 'date' => $hier]));
$mn2 = (js_truthy($__t10 = $m2) ? js_get(js_call(js_get($m2, 'menus'), 'filter', new JsFn(function($__this, $m = null) {
return js_seq(js_get($m, 'statut'), 'BROUILLON');
})), 0) : $__t10);
if (js_truthy($mn2)) {
js_callf($go, 'Menu du site Sud : signature électronique du responsable', 'rb2', 'menus.sign', js_obj(['menu_id' => js_get($mn2, 'menu_id'), 'signe_nom' => js_callf($nom, 'rb2'), 'signe_poste' => 'Responsable de base', 'esign_pw' => $PW]));
js_callf($go, 'Menu du site Sud : sortie de stock', 'rb2', 'menus.sortir', js_obj(['menu_id' => js_get($mn2, 'menu_id'), 'sorti_nom' => js_callf($nom, 'rb2'), 'sorti_poste' => 'Responsable de base', 'esign_pw' => $PW, 'lignes' => js_call(js_get($mn2, 'lignes'), 'map', new JsFn(function($__this, $l = null) {
return js_obj(['produit_id' => js_get($l, 'produit_id'), 'qte_sortie' => js_get($l, 'qte_demandee'), 'motif' => '']);
}))]));
}
js_callf($go, 'Menu de demain (déjeuner)', 'chef1', 'menus.save', js_obj(['site_id' => $S1, 'date' => js_cf('addDaysStr_', $auj, 1), 'repas_type' => 'DEJ', 'personnes' => 200, 'plat_ids' => js_arr(['DEMO-R1'])]));
js_callf($go, 'Menu de demain (dîner)', 'chef1', 'menus.save', js_obj(['site_id' => $S1, 'date' => js_cf('addDaysStr_', $auj, 1), 'repas_type' => 'DIN', 'personnes' => 180, 'plat_ids' => js_arr(['DEMO-R2'])]));
js_callf($go, 'Menu d\'après-demain (déjeuner)', 'chef1', 'menus.save', js_obj(['site_id' => $S1, 'date' => js_cf('addDaysStr_', $auj, 2), 'repas_type' => 'DEJ', 'personnes' => 200, 'plat_ids' => js_arr(['DEMO-R1'])]));
js_callf($go, 'Prévisions : besoins déduits des menus à venir', 'rb1', 'previsions.besoins', js_obj(['site_id' => $S1]));
js_callf($go, 'Prévisions : écarts entre théorique et réel', 'dop', 'previsions.ecarts', js_obj(['site_id' => $S1]));
$cid = js_callf($go, 'Caisse : demande d\'alimentation (signature électronique)', 'rb1', 'caisse.demander', js_obj(['site_id' => $S1, 'montant' => 30000, 'motif' => 'Achats locaux de la semaine (parcours)', 'demandeur_nom' => js_callf($nom, 'rb1'), 'demandeur_poste' => 'Responsable de base', 'esign_pw' => $PW]));
if (js_truthy($cid)) {
js_callf($go, 'Caisse : validation par la cellule opération', 'dop', 'caisse.valider', js_obj(['caisse_id' => $cid, 'montant' => 25000]));
js_callf($go, 'Caisse : versement par le DAF', 'daf', 'caisse.verser', js_obj(['caisse_id' => $cid, 'mode' => 'Espèces', 'num_piece' => 'DEMO-RECU-1', 'recu_nom' => js_callf($nom, 'rb1'), 'recu_poste' => 'Responsable de base']));
js_callf($go, 'Caisse : confirmation de la réception des fonds (signature électronique)', 'rb1', 'caisse.confirmerReception', js_obj(['caisse_id' => $cid, 'esign_pw' => $PW]));
js_callf($go, 'Caisse : dépense (achat local entré en stock)', 'rb1', 'caisse.depenser', js_obj(['caisse_id' => $cid, 'date' => $hier, 'fournisseur' => 'Fournisseur principal', 'num_piece' => 'DEMO-TK-1', 'lignes' => js_arr([js_obj(['produit_id' => js_callf($id, js_get($P, 7)), 'quantite' => 20, 'prix' => js_callf($prix, js_get($P, 7))]), js_obj(['produit_id' => js_callf($id, js_get($P, 8)), 'quantite' => 10, 'prix' => js_callf($prix, js_get($P, 8))])])]));
js_callf($go, 'Caisse : demande de clôture', 'rb1', 'caisse.demanderCloture', js_obj(['caisse_id' => $cid, 'justification' => 'Achats de la semaine justifiés, reliquat rendu']));
js_callf($go, 'Caisse : validation de la clôture', 'dop', 'caisse.validerCloture', js_obj(['caisse_id' => $cid]));
}
js_callf($go, 'Incident : déclaration (signature électronique)', 'rb1', 'incidents.save', js_obj(['type' => 'INCIDENT', 'gravite' => 'MAJEURE', 'site_id' => $S1, 'date' => $hier, 'categorie' => 'Panne de matériel', 'description' => 'Four n°2 en panne pendant le service du déjeuner', 'cause' => 'Résistance défectueuse', 'client_id' => '', 'declare_nom' => js_callf($nom, 'rb1'), 'declare_poste' => 'Responsable de base', 'esign_pw' => $PW]));
$ib2 = js_callf($go, 'Incidents : lecture', 'rb1', 'incidents.bootstrap');
$inc = (js_truthy($__t11 = $ib2) ? js_get(js_call(js_get($ib2, 'incidents'), 'filter', new JsFn(function($__this, $x = null) {
return js_seq(js_call(js_get($x, 'description'), 'indexOf', 'Four n°2'), 0);
})), 0) : $__t11);
if (js_truthy($inc)) {
js_callf($go, 'Incident : action corrective', 'rb1', 'incidents.addAction', js_obj(['inc_id' => js_get($inc, 'inc_id'), 'action' => 'Remplacer la résistance du four', 'responsable' => 'Maintenance', 'echeance' => js_cf('addDaysStr_', $auj, 2), 'cause' => 'Résistance défectueuse']));
$ib3 = js_callf($go, 'Incidents : relecture', 'rb1', 'incidents.bootstrap');
$i3 = (js_truthy($__t12 = $ib3) ? js_get(js_call(js_get($ib3, 'incidents'), 'filter', new JsFn(function($__this, $x = null) use ($inc) {
return js_seq(js_get($x, 'inc_id'), js_get($inc, 'inc_id'));
})), 0) : $__t12);
$act = (js_truthy($__t13 = $i3) ? js_get((js_truthy($__t14 = js_get($i3, 'actions')) ? $__t14 : js_arr([])), 0) : $__t13);
if (js_truthy($act)) {
js_callf($go, 'Incident : action réalisée', 'rb1', 'incidents.actionFaite', js_obj(['action_id' => js_get($act, 'action_id'), 'resultat' => 'Pièce remplacée, four remis en service']));
}
js_callf($go, 'Incident : contrôle et clôture', 'dop', 'incidents.controler', js_obj(['inc_id' => js_get($inc, 'inc_id'), 'accepte' => true, 'note' => 'Vérifié sur le service du lendemain']));
}
js_callf($go, 'Réclamation client : déclaration', 'rb1', 'incidents.save', js_obj(['type' => 'RECLAMATION', 'gravite' => 'MINEURE', 'site_id' => $S1, 'date' => $hier, 'categorie' => 'Quantité insuffisante', 'description' => 'Portions jugées légères au déjeuner', 'cause' => '', 'client_id' => $C1, 'declare_nom' => js_callf($nom, 'rb1'), 'declare_poste' => 'Responsable de base', 'esign_pw' => $PW]));
js_callf($go, 'Pertes : un produit périmé', 'mag1', 'pertes.saisir', js_obj(['site_id' => $S1, 'date' => $hier, 'lignes' => js_arr([js_obj(['produit_id' => js_callf($id, js_get($P, 9)), 'quantite' => 1.5, 'motif' => 'PERIME', 'commentaire' => 'DLC dépassée'])])]));
js_callf($go, 'Pertes : plat préparé non servi', 'chef1', 'pertes.saisir', js_obj(['site_id' => $S1, 'date' => $hier, 'lignes' => js_arr([js_obj(['recette_id' => 'DEMO-R1', 'quantite' => 8, 'motif' => 'NON_SERVI', 'commentaire' => 'Effectif du jour inférieur au prévu'])])]));
js_callf($go, 'Rapport quotidien du site Sud : brouillon', 'rb2', 'rapportJour.save', js_obj(['site_id' => $S2, 'date' => $hier, 'personnel_absent' => 1, 'absents_detail' => '1 agent de service', 'commentaire' => 'Journée normale', 'actions' => 'Aucune']));
js_callf($go, 'Rapport quotidien du site Sud : transmission (signature électronique)', 'rb2', 'rapportJour.transmettre', js_obj(['site_id' => $S2, 'date' => $hier, 'personnel_absent' => 1, 'absents_detail' => '1 agent de service', 'commentaire' => 'Journée normale', 'actions' => 'Aucune', 'redige_nom' => js_callf($nom, 'rb2'), 'redige_poste' => 'Responsable de base', 'esign_pw' => $PW]));
$ad = js_callf($go, 'Attachement du jour : lecture', 'rb1', 'attclient.day', js_obj(['site_id' => $S1, 'client_id' => $C1, 'date' => $avant]));
if (js_truthy($ad)) {
$sv = js_callf($go, 'Attachement du jour : enregistrement', 'rb1', 'attclient.saveDay', js_obj(['site_id' => $S1, 'client_id' => $C1, 'date' => $avant, 'obs_client' => 'RAS', 'obs_prestataire' => 'Service normal', 'sortie_extra' => '2 plateaux supplémentaires pour la visite', 'lignes' => js_call(js_get($ad, 'lignes'), 'map', new JsFn(function($__this, $l = null) {
return js_obj(['repas_type' => js_get($l, 'code'), 'nombre' => js_get($l, 'nombre'), 'observation' => '']);
}))]));
$day = js_callf($go, 'Attachement du jour : relecture', 'rb1', 'attclient.day', js_obj(['site_id' => $S1, 'client_id' => $C1, 'date' => $avant]));
if ((js_truthy($day) && js_truthy(js_get($day, 'att')))) {
js_callf($go, 'Attachement du jour : signature du client et du prestataire (signature électronique)', 'rb1', 'attclient.signDay', js_obj(['attc_id' => js_get(js_get($day, 'att'), 'attc_id'), 'signe_client_nom' => 'Karim Benali', 'signe_client_qualite' => 'Responsable base de vie', 'presta_nom' => js_callf($nom, 'rb1'), 'presta_poste' => 'Responsable de base', 'esign_pw' => $PW]));
}
}
js_callf($go, 'Attachement du mois : validation par la direction (signatures du client et du prestataire)', 'dop', 'attclient.validateMonth', js_obj(['site_id' => $S1, 'client_id' => $C1, 'mois' => js_call($hier, 'slice', 0, 7), 'decision' => 'Validé', 'client_signataire' => 'Karim Benali', 'client_qualite' => 'Responsable base de vie', 'presta_nom' => js_callf($nom, 'dop'), 'presta_poste' => 'Directeur des opérations', 'esign_pw' => $PW]));
$prodAjoute = js_callf($go, 'Catalogue : ajout d\'un produit', 'achat', 'catalogue.save', js_obj(['designation' => 'Huile d\'olive', 'code' => 'DEMO-NOUVEAU', 'categorie_id' => 'AG', 'unite' => 'KG', 'prix_reference' => 250, 'seuil_alerte' => 10, 'qte_reappro' => 20, 'actif' => true]));
if (js_truthy($prodAjoute)) {
js_call($GLOBALS['Db_'], 'update', 'Catalogue_Produits', 'produit_id', (js_seq(js_typeof($prodAjoute), 'string') ? $prodAjoute : js_get($prodAjoute, 'produit_id')), js_obj(['code' => 'DEMO-AG-046']));
}
js_callf($go, 'Fournisseurs : ajout d\'un fournisseur', 'achat', 'fournisseurs.save', js_obj(['nom' => 'Fournisseur secondaire', 'contact' => 'DEMO-contact', 'telephone' => '0550 00 00 00', 'adresse' => 'Zone industrielle', 'delai_paiement_j' => 15, 'actif' => true]));
$ach = js_callf($go, 'Achat direct au Magasin Central', 'achat', 'achats.save', js_obj(['date' => $auj, 'type_achat' => 'CENTRAL', 'fournisseur_id' => 'DEMO-F1', 'num_document' => 'BL-F-DEMO-5', 'lignes' => js_arr([js_obj(['produit_id' => js_callf($id, js_get($P, 10)), 'quantite' => 40, 'prix_achat_reel' => js_callf($prix, js_get($P, 10))])])]));
$ach2 = js_callf($go, 'Achat direct à annuler', 'achat', 'achats.save', js_obj(['date' => $auj, 'type_achat' => 'CENTRAL', 'fournisseur_id' => 'DEMO-F1', 'num_document' => 'BL-F-DEMO-6', 'lignes' => js_arr([js_obj(['produit_id' => js_callf($id, js_get($P, 11)), 'quantite' => 5, 'prix_achat_reel' => js_callf($prix, js_get($P, 11))])])]));
if ((js_truthy($ach2) && js_truthy(js_get($ach2, 'achat_id')))) {
js_callf($go, 'Achat : annulation avec motif (Gérant)', 'gerant', 'achats.cancel', js_obj(['achat_id' => js_get($ach2, 'achat_id'), 'motif' => 'Doublon de saisie']));
}
js_callf($go, 'Sortie libre de stock par le magasinier', 'mag1', 'sorties.save', js_obj(['site_id' => $S1, 'date' => $hier, 'lignes' => js_arr([js_obj(['produit_id' => js_callf($id, js_get($P, 9)), 'repas_type' => 'DEJ', 'quantite' => 1])])]));
js_callf($go, 'Commande de site à annuler : création', 'rb2', 'commandes.save', js_obj(['site_id' => $S2, 'date_livraison' => js_cf('addDaysStr_', $auj, 2), 'commentaire' => 'Commande à annuler', 'lignes' => js_arr([js_obj(['produit_id' => js_callf($id, js_get($P, 0)), 'qte_demandee' => 5])])]));
$cb2 = js_callf($go, 'Commandes : relecture', 'dop', 'commandes.bootstrap');
$c2 = (js_truthy($__t15 = $cb2) ? js_get(js_call(js_get($cb2, 'commandes'), 'filter', new JsFn(function($__this, $c = null) {
return (js_truthy($__t0 = js_seq(js_get($c, 'statut'), 'EN_ATTENTE')) ? js_ge(js_call(js_get($c, 'commentaire'), 'indexOf', 'contrôle'), 0) : $__t0);
})), 0) : $__t15);
if (js_truthy($c2)) {
js_callf($go, 'Commande : validation', 'dop', 'commandes.validate', js_obj(['commande_id' => js_get($c2, 'commande_id'), 'lignes' => js_call(js_get($c2, 'lignes'), 'map', new JsFn(function($__this, $l = null) {
return js_obj(['ligne_id' => js_get($l, 'ligne_id'), 'qte_validee' => js_get($l, 'qte_demandee'), 'motif_ajustement' => '']);
}))]));
js_callf($go, 'Commande : annulation de la validation', 'dop', 'commandes.cancelValidation', js_obj(['commande_id' => js_get($c2, 'commande_id')]));
}
js_callf($go, 'Bon de commande : création d\'un brouillon à renvoyer', 'achat', 'bonsCommande.save', js_obj(['fournisseur_id' => 'DEMO-F1', 'date' => $auj, 'commentaire' => 'Bon à renvoyer', 'lignes' => js_arr([js_obj(['produit_id' => js_callf($id, js_get($P, 4)), 'quantite' => 30, 'prix_unitaire' => js_callf($prix, js_get($P, 4))])])]));
$bb3 = js_callf($go, 'Bons de commande : relecture', 'achat', 'bonsCommande.bootstrap');
$brv = (js_truthy($__t16 = $bb3) ? js_get(js_call(js_get($bb3, 'bons'), 'filter', new JsFn(function($__this, $b = null) {
return (js_truthy($__t0 = js_get($b, 'commentaire')) ? js_seq(js_call(js_get($b, 'commentaire'), 'indexOf', 'Bon à renvoyer'), 0) : $__t0);
})), 0) : $__t16);
if (js_truthy($brv)) {
js_callf($go, 'Bon : soumission', 'achat', 'bonsCommande.submit', js_obj(['bc_id' => js_get($brv, 'bc_id')]));
js_callf($go, 'Bon : renvoi à l\'acheteur avec motif', 'dop', 'bonsCommande.returnBc', js_obj(['bc_id' => js_get($brv, 'bc_id'), 'motif' => 'Quantité à revoir']));
}
$rc = js_callf($go, 'Rapports : catalogue', 'dop', 'rapports.bootstrap');
if (js_truthy($rc)) {
$ok = 0;
$bad = js_arr([]);
$refs = js_obj([]);
js_call(js_get($rc, 'rapports'), 'forEach', new JsFn(function($__this, $r = null) use ($tok, $auj, &$ok, $refs, $bad) {
$out = js_cf('apiCall', js_get($tok, 'dop'), 'rapports.run', js_obj(['rapport' => js_get($r, 'id'), 'du' => js_cf('addDaysStr_', $auj, (-30)), 'au' => $auj]));
if (js_truthy(js_get($out, 'ok'))) {
($ok++);
js_call((js_truthy($__t0 = js_get(js_get($out, 'data'), 'refs')) ? $__t0 : js_arr([])), 'forEach', new JsFn(function($__this, $x = null) use ($refs) {
$t = js_get(js_call(js_cf('String', $x), 'split', ':'), 0);
if (!js_truthy(js_get($refs, $t))) {
js_set($refs, $t, $x);
}
}));
} else {
js_call($bad, 'push', js_add(js_add(js_add(js_get($r, 'libelle'), ' ('), js_get($out, 'error')), ')'));
}
}));
js_call($GLOBALS['DEMO_ETAPES_'], 'push', (js_truthy(js_len($bad)) ? js_obj(['ok' => false, 'libelle' => 'Rapports exécutés', 'erreur' => js_call($bad, 'join', ' ; ')]) : js_obj(['ok' => true, 'libelle' => js_add($ok, ' rapports exécutés')])));
js_call(js_call($GLOBALS['Object'], 'keys', $refs), 'forEach', new JsFn(function($__this, $t = null) use ($go, $refs) {
js_callf($go, js_add(js_add('Rapports : ouverture d\'un document « ', $t), ' »'), 'dop', 'rapports.document', js_obj(['ref' => js_get($refs, $t)]));
}));
}
$sg = js_get(js_call($GLOBALS['Db_'], 'all', 'Signatures'), 0);
if (js_truthy($sg)) {
js_callf($go, js_add('Signature électronique : vérification du code ', js_get($sg, 'code')), 'dop', 'signature.verifier', js_obj(['code' => js_get($sg, 'code')]));
}
js_callf($go, 'Stock global : central et sites', 'dop', 'magasin.global', js_obj([]));
js_callf($go, 'Tableau de bord financier : lecture', 'daf', 'dashboard.summary', js_obj([]));
return $GLOBALS['DEMO_ETAPES_'];
});
}, 'run' => function () {
$GLOBALS['DEMO_ETAPES_'] = js_arr([]);
}];
