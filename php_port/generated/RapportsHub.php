<?php
// Fichier généré à partir de RapportsHub.gs par outils/php_transpile.cjs — ne pas modifier à la main.
return ['decl' => function () {

}, 'run' => function () {
$GLOBALS['HUB_GROUPES_'] = js_arr(['Exploitation', 'Qualité et suivi', 'Attachements et facturation', 'Stock et achats', 'Caisse et achats locaux', 'Finance']);
$GLOBALS['HUB_'] = js_arr([js_arr(['att_jour', 'Attachements journaliers (listing)', 'Attachements et facturation', 'ATTACHEMENTS', js_arr(['periode', 'site', 'client']), 'Un attachement par jour, site et client : repas, statut, signataires (nom et poste).']), js_arr(['att_mois', 'Attachements mensuels', 'Attachements et facturation', 'ATTACHEMENTS', js_arr(['periode', 'site', 'client']), 'Mois validés ou en cours, avec les signataires du client et du prestataire.']), js_arr(['effectifs', 'Effectifs : prévus, préparés, servis', 'Exploitation', 'PORTAIL_EFFECTIFS', js_arr(['periode', 'site', 'client']), 'Par jour, site, client et repas.']), js_arr(['menus', 'Menus et bons de sortie', 'Exploitation', 'MENUS', js_arr(['periode', 'site']), 'Menus de la période, demandeur (nom et poste), sortie validée par, coût.']), js_arr(['rapport_quotidien', 'Rapports quotidiens des bases', 'Exploitation', 'RAPPORT_JOUR', js_arr(['periode', 'site']), 'Rapport transmis chaque jour par la base : effectifs, repas, incidents, ruptures, absents.']), js_arr(['incidents', 'Incidents et réclamations', 'Qualité et suivi', 'INCIDENTS', js_arr(['periode', 'site']), 'Déclarations, gravité, cause, statut et avancement des actions.']), js_arr(['actions', 'Actions correctives (suivi des échéances)', 'Qualité et suivi', 'INCIDENTS', js_arr(['periode', 'site']), 'Chaque action : responsable, échéance, retard, résultat.']), js_arr(['pertes', 'Pertes et gaspillage', 'Qualité et suivi', 'PERTES', js_arr(['periode', 'site']), 'Produits perdus par motif (périmé, surproduction, erreur…), quantités et valeur.']), js_arr(['prj', 'PRJ par site et par jour', 'Exploitation', 'DASHBOARD', js_arr(['periode', 'site']), 'Consommation valorisée par homme/jour, comparée à l\'objectif du site.']), js_arr(['ecarts', 'Écarts théorique / réel par produit', 'Exploitation', 'PREVISIONS', js_arr(['periode', 'site']), 'Quantités des recettes contre quantités réellement sorties.']), js_arr(['commandes', 'Commandes des sites', 'Stock et achats', 'PORTAIL_COMMANDES', js_arr(['periode', 'site']), 'Commandes envoyées, leur statut et le nombre de produits.']), js_arr(['receptions', 'Réceptions et anomalies', 'Stock et achats', 'PORTAIL_RECEPTIONS', js_arr(['periode', 'site']), 'Réceptions des sites, conformes ou avec écart.']), js_arr(['inventaires', 'Inventaires physiques', 'Stock et achats', 'PORTAIL_INVENTAIRES', js_arr(['periode', 'site']), 'Comptages, valeur des écarts et statut de validation.']), js_arr(['stock', 'État du stock (central + sites)', 'Stock et achats', 'MAGASIN', js_arr([]), 'Stock réel du Magasin Central et de chaque site.']), js_arr(['mouvements', 'Mouvements de stock', 'Stock et achats', 'REPORTING', js_arr(['periode', 'site']), 'Tous les mouvements (achats, expéditions, sorties, cessions, ajustements).']), js_arr(['achats', 'Achats fournisseurs', 'Stock et achats', 'ACHATS', js_arr(['periode', 'site']), 'Achats du Magasin Central et achats locaux.']), js_arr(['bons_commande', 'Bons de commande fournisseurs', 'Stock et achats', 'BONS_COMMANDE', js_arr(['periode']), 'Bons, fournisseur, montant et étape de validation.']), js_arr(['caisse_demandes', 'Demandes d\'alimentation de caisse', 'Caisse et achats locaux', 'CAISSE', js_arr(['periode', 'site']), 'Chaîne complète : demande, validation, versement, dépenses, clôture.']), js_arr(['caisse_depenses', 'Dépenses de caisse (achats locaux)', 'Caisse et achats locaux', 'CAISSE', js_arr(['periode', 'site']), 'Chaque dépense avec sa demande, son fournisseur et sa pièce.']), js_arr(['paiements', 'Règlements et dettes fournisseurs', 'Finance', 'VOIR_FINANCES', js_arr(['periode']), 'Factures, payé, reste à payer et échéance.'])]);
$GLOBALS['Hub_'] = js_obj(['catalogue' => new JsFn(function($__this, $s = null) {
return js_call(js_call($GLOBALS['HUB_'], 'filter', new JsFn(function($__this, $r = null) use ($s) {
return js_call($GLOBALS['Auth_'], 'can_', $s, js_get($r, 3), 'view');
})), 'map', new JsFn(function($__this, $r = null) {
return js_obj(['id' => js_get($r, 0), 'libelle' => js_get($r, 1), 'groupe' => js_get($r, 2), 'filtres' => js_get($r, 4), 'aide' => js_get($r, 5)]);
}));
}), 'bootstrap' => new JsFn(function($__this, $s = null) {
$debut = js_add(js_call(js_cf('today_'), 'slice', 0, 8), '01');
return js_obj(['groupes' => $GLOBALS['HUB_GROUPES_'], 'rapports' => js_call($__this, 'catalogue', $s), 'du' => $debut, 'au' => js_cf('today_'), 'sites' => js_call(js_call(js_call($GLOBALS['Auth_'], 'visibleSites_', $s), 'filter', new JsFn(function($__this, $x = null) {
return js_cf('toBool_', js_get($x, 'actif'));
})), 'map', new JsFn(function($__this, $x = null) {
return js_obj(['site_id' => js_get($x, 'site_id'), 'nom' => js_get($x, 'nom')]);
})), 'clients' => js_call(js_call(js_call($GLOBALS['Db_'], 'all', 'Clients'), 'filter', new JsFn(function($__this, $c = null) {
return js_cf('toBool_', js_get($c, 'actif'));
})), 'map', new JsFn(function($__this, $c = null) {
return js_obj(['client_id' => js_get($c, 'client_id'), 'nom' => js_get($c, 'nom')]);
}))]);
}), 'run' => new JsFn(function($__this, $s = null, $p = null) {
js_cf('ensureAttSheets_');
$def = js_call($GLOBALS['HUB_'], 'find', new JsFn(function($__this, $r = null) use ($p) {
return js_seq(js_get($r, 0), js_get($p, 'rapport'));
}));
if (!js_truthy($def)) {
js_cf('fail_', 'Choisissez un rapport.');
}
if (!js_truthy(js_call($GLOBALS['Auth_'], 'can_', $s, js_get($def, 3), 'view'))) {
js_cf('fail_', 'Vous n\'avez pas le droit de consulter ce rapport.');
}
$du = (js_truthy(js_cf('isDate_', js_get($p, 'du'))) ? js_get($p, 'du') : js_add(js_call(js_cf('today_'), 'slice', 0, 8), '01'));
$au = (js_truthy(js_cf('isDate_', js_get($p, 'au'))) ? js_get($p, 'au') : js_cf('today_'));
if (js_lt($au, $du)) {
js_cf('fail_', 'La date de fin doit être postérieure à la date de début.');
}
$vis = js_call(js_call($GLOBALS['Auth_'], 'visibleSites_', $s), 'map', new JsFn(function($__this, $x = null) {
return js_get($x, 'site_id');
}));
$siteId = js_cf('str_', js_get($p, 'site_id'));
if (js_truthy($siteId)) {
js_call($GLOBALS['Auth_'], 'assertSite_', $s, $siteId);
}
$sites = (js_truthy($siteId) ? js_arr([$siteId]) : $vis);
$names = js_obj([]);
js_call(js_call($GLOBALS['Db_'], 'all', 'Sites'), 'forEach', new JsFn(function($__this, $x = null) use ($names) {
js_set($names, js_get($x, 'site_id'), js_get($x, 'nom'));
}));
$f = js_obj(['du' => $du, 'au' => $au, 'sites' => $sites, 'names' => $names, 'client_id' => js_cf('str_', js_get($p, 'client_id')), 'showPrix' => js_call($GLOBALS['Auth_'], 'can_', $s, 'VOIR_PRIX_ACHAT', 'view'), 'finance' => js_call($GLOBALS['Auth_'], 'can_', $s, 'VOIR_FINANCES', 'view'), 'central' => !js_truthy(js_get($s, 'sites')), 'users' => js_call($GLOBALS['Db_'], 'all', 'Users'), 'clients' => js_obj([]), 'refs' => js_arr([])]);
js_call(js_call($GLOBALS['Db_'], 'all', 'Clients'), 'forEach', new JsFn(function($__this, $c = null) use ($f) {
js_set(js_get($f, 'clients'), js_get($c, 'client_id'), js_get($c, 'nom'));
}));
$out = js_call($__this, js_key(js_add('r_', js_get($def, 0))), $s, $f);
js_set($out, 'id', js_get($def, 0));
js_set($out, 'titre', js_get($def, 1));
js_set($out, 'groupe', js_get($def, 2));
js_set($out, 'refs', (js_seq(js_len(js_get($f, 'refs')), js_len(js_get($out, 'rows'))) ? js_get($f, 'refs') : js_arr([])));
js_set($out, 'filtres', js_obj(['du' => $du, 'au' => $au, 'site' => (js_truthy($siteId) ? js_get($names, $siteId) : (js_truthy(js_get($s, 'sites')) ? 'Mes sites' : 'Tous les sites')), 'client' => (js_truthy(js_get($f, 'client_id')) ? js_get(js_get($f, 'clients'), js_get($f, 'client_id')) : '')]));
js_set($out, 'nb', js_len(js_get($out, 'rows')));
js_cf('audit_', $s, 'REPORT', 'Rapports', js_get($def, 0), js_obj(['du' => $du, 'au' => $au, 'site' => $siteId, 'lignes' => js_len(js_get($out, 'rows'))]));
return $out;
}), 'DOCS_' => js_obj(['att_jour' => 'ATTACHEMENTS', 'att_mois' => 'ATTACHEMENTS', 'menu' => 'MENUS', 'rapport_jour' => 'RAPPORT_JOUR', 'incident' => 'INCIDENTS', 'commande' => 'PORTAIL_COMMANDES', 'reception' => 'PORTAIL_RECEPTIONS', 'inventaire' => 'PORTAIL_INVENTAIRES', 'achat' => 'ACHATS', 'bon_commande' => 'BONS_COMMANDE', 'caisse' => 'CAISSE']), 'document' => new JsFn(function($__this, $s = null, $p = null) {
js_cf('ensureAttSheets_');
$ref = js_cf('str_', (js_truthy($__t0 = $p) ? js_get($p, 'ref') : $__t0));
$i = js_call($ref, 'indexOf', ':');
$type = js_call($ref, 'slice', 0, $i);
$id = js_call($ref, 'slice', js_add($i, 1));
$mod = js_get(js_get($__this, 'DOCS_'), $type);
if (!js_truthy($mod)) {
js_cf('fail_', 'Document inconnu.');
}
if (!js_truthy(js_call($GLOBALS['Auth_'], 'can_', $s, $mod, 'view'))) {
js_cf('fail_', 'Vous n\'avez pas le droit de consulter ce document.');
}
$users = js_call($GLOBALS['Db_'], 'all', 'Users');
$names = js_obj([]);
js_call(js_call($GLOBALS['Db_'], 'all', 'Sites'), 'forEach', new JsFn(function($__this, $x = null) use ($names) {
js_set($names, js_get($x, 'site_id'), js_get($x, 'nom'));
}));
$dev = (js_seq((js_truthy($__t1 = js_get((js_truthy($__t2 = js_get(js_call($GLOBALS['Db_'], 'all', 'Entreprise'), 0)) ? $__t2 : js_obj([])), 'devise')) ? $__t1 : 'DZD'), 'DZD') ? 'DA' : js_get((js_truthy($__t3 = js_get(js_call($GLOBALS['Db_'], 'all', 'Entreprise'), 0)) ? $__t3 : js_obj([])), 'devise'));
$money2_ = new JsFn(function($__this, $v = null) use ($dev) {
return js_add(js_add(js_call(js_call(js_cf('Number', (js_truthy($__t0 = $v) ? $__t0 : 0)), 'toFixed', 2), 'replace', js_regex('\\B(?=(\\d{3})+(?!\\d))', 'g'), ' '), ' '), $dev);
});
$prods = js_obj([]);
js_call(js_call($GLOBALS['Db_'], 'all', 'Catalogue_Produits'), 'forEach', new JsFn(function($__this, $x = null) use ($prods) {
js_set($prods, js_get($x, 'produit_id'), $x);
}));
$prix = (js_truthy($__t4 = js_call($GLOBALS['Auth_'], 'can_', $s, 'VOIR_PRIX_ACHAT', 'view')) ? $__t4 : js_call($GLOBALS['Auth_'], 'can_', $s, 'VOIR_FINANCES', 'view'));
$fin = js_call($GLOBALS['Auth_'], 'can_', $s, 'VOIR_FINANCES', 'view');
$four = js_obj([]);
js_call(js_call($GLOBALS['Db_'], 'all', 'Fournisseurs'), 'forEach', new JsFn(function($__this, $x = null) use ($four) {
js_set($four, js_get($x, 'fournisseur_id'), js_get($x, 'nom'));
}));
$one = new JsFn(function($__this, $sheet = null, $col = null) use ($id) {
$r = js_call($GLOBALS['Db_'], 'find', $sheet, new JsFn(function($__this, $x = null) use ($col, $id) {
return js_seq(js_get($x, $col), $id);
}));
if (!js_truthy($r)) {
js_cf('fail_', 'Document introuvable.');
}
return $r;
});
$site = new JsFn(function($__this, $r = null) use ($s, $names) {
if (js_truthy(js_get($r, 'site_id'))) {
js_call($GLOBALS['Auth_'], 'assertSite_', $s, js_get($r, 'site_id'));
}
return (js_truthy($__t0 = (js_truthy($__t1 = js_get($names, js_get($r, 'site_id'))) ? $__t1 : js_get($r, 'site_id'))) ? $__t0 : '');
});
$pn = new JsFn(function($__this, $l = null) use ($prods) {
$pr = (js_truthy($__t0 = js_get($prods, js_get($l, 'produit_id'))) ? $__t0 : js_obj([]));
return (js_truthy($__t1 = js_get($pr, 'designation')) ? $__t1 : js_get($l, 'produit_id'));
});
$pu = new JsFn(function($__this, $l = null) use ($prods) {
return (js_truthy($__t0 = js_get((js_truthy($__t1 = js_get($prods, js_get($l, 'produit_id'))) ? $__t1 : js_obj([])), 'unite')) ? $__t0 : '');
});
$d10 = new JsFn(function($__this, $v = null) {
return (js_truthy($v) ? js_call(js_cf('String', $v), 'slice', 0, 10) : '');
});
$qty = 'qty';
$T = js_obj(['text' => '', 'money' => 'money', 'qty' => 'qty', 'int' => 'int']);
$o = null;
if (js_seq($type, 'reception')) {
$r = js_callf($one, 'Receptions', 'reception_id');
$bl = (js_truthy($__t5 = js_call($GLOBALS['Db_'], 'find', 'Livraisons', new JsFn(function($__this, $x = null) use (&$r) {
return js_seq(js_get($x, 'bl_id'), js_get($r, 'bl_id'));
}))) ? $__t5 : js_obj([]));
($o = js_obj(['titre' => js_add('Réception ', (js_truthy($__t6 = js_get($bl, 'numero')) ? $__t6 : '')), 'meta' => js_arr([js_arr(['Site', js_callf($site, $r)]), js_arr(['Date', js_callf($d10, js_get($r, 'date'))]), js_arr(['Bon de livraison', (js_truthy($__t7 = js_get($bl, 'numero')) ? $__t7 : '')]), js_arr(['Réceptionné par', js_cf('userName_', $users, js_get($r, 'receptionnaire_id'))]), js_arr(['Statut', (js_seq(js_get($r, 'statut'), 'CONFORME') ? 'Conforme' : 'Écart signalé')])]), 'cols' => js_arr([js_obj(['h' => 'Produit']), js_obj(['h' => 'Unité']), js_obj(['h' => 'Livré', 't' => $qty]), js_obj(['h' => 'Reçu', 't' => $qty]), js_obj(['h' => 'Conforme', 't' => $qty]), js_obj(['h' => 'Anomalie'])]), 'rows' => js_call(js_call(js_call($GLOBALS['Db_'], 'all', 'Receptions_Lignes'), 'filter', new JsFn(function($__this, $l = null) use ($id) {
return js_seq(js_get($l, 'reception_id'), $id);
})), 'map', new JsFn(function($__this, $l = null) use ($pn, $pu) {
return js_arr([js_callf($pn, $l), js_callf($pu, $l), js_cf('Number', js_get($l, 'qte_livree')), js_cf('Number', js_get($l, 'qte_recue')), js_cf('Number', js_get($l, 'qte_conforme')), (js_truthy($__t0 = js_get($l, 'anomalie')) ? $__t0 : '')]);
})), 'notes' => (js_truthy($__t8 = js_get($r, 'commentaire')) ? $__t8 : ''), 'signatures' => js_arr(['Réceptionnaire — nom et signature', 'Responsable de base'])]));
} else {
if (js_seq($type, 'commande')) {
$c = js_callf($one, 'Commandes', 'commande_id');
($o = js_obj(['titre' => js_add('Commande ', js_get($c, 'numero')), 'meta' => js_arr([js_arr(['Site', js_callf($site, $c)]), js_arr(['Date', js_callf($d10, js_get($c, 'date'))]), js_arr(['Statut', js_get($c, 'statut')]), js_arr(['Demandeur', js_cf('userName_', $users, js_get($c, 'demandeur_id'))]), js_arr(['Validée par', js_cf('userName_', $users, js_get($c, 'valide_par'))]), js_arr(['Livraison prévue', js_callf($d10, js_get($c, 'date_livraison'))])]), 'cols' => js_arr([js_obj(['h' => 'Produit']), js_obj(['h' => 'Unité']), js_obj(['h' => 'Demandée', 't' => $qty]), js_obj(['h' => 'Validée', 't' => $qty]), js_obj(['h' => 'Stock du site', 't' => $qty]), js_obj(['h' => 'Motif d\'ajustement'])]), 'rows' => js_call(js_call(js_call($GLOBALS['Db_'], 'all', 'Commandes_Lignes'), 'filter', new JsFn(function($__this, $l = null) use ($id) {
return js_seq(js_get($l, 'commande_id'), $id);
})), 'map', new JsFn(function($__this, $l = null) use ($pn, $pu) {
return js_arr([js_callf($pn, $l), js_callf($pu, $l), js_cf('Number', js_get($l, 'qte_demandee')), (js_seq(js_get($l, 'qte_validee'), '') ? '' : js_cf('Number', js_get($l, 'qte_validee'))), (js_seq(js_get($l, 'stock_site'), '') ? '' : js_cf('Number', js_get($l, 'stock_site'))), (js_truthy($__t0 = js_get($l, 'motif_ajustement')) ? $__t0 : '')]);
})), 'notes' => (js_truthy($__t9 = js_get($c, 'commentaire')) ? $__t9 : ''), 'signatures' => js_arr(['Responsable de base', 'Cellule opération'])]));
} else {
if (js_seq($type, 'bon_commande')) {
$b = js_callf($one, 'Bons_Commande', 'bc_id');
$ls = js_call(js_call($GLOBALS['Db_'], 'all', 'Bons_Commande_Lignes'), 'filter', new JsFn(function($__this, $l = null) use ($id) {
return js_seq(js_get($l, 'bc_id'), $id);
}));
$m = $prix;
($o = js_obj(['titre' => js_add('Bon de commande ', js_get($b, 'numero')), 'meta' => js_arr([js_arr(['Fournisseur', (js_truthy($__t10 = js_get($four, js_get($b, 'fournisseur_id'))) ? $__t10 : '')]), js_arr(['Date', js_callf($d10, js_get($b, 'date'))]), js_arr(['Étape', (js_truthy($__t11 = js_get($GLOBALS['BC_ETAPES_'], js_get($b, 'statut'))) ? $__t11 : js_get($b, 'statut'))]), js_arr(['Validé (cellule opération)', js_cf('userName_', $users, js_get($b, 'valide_ops_par'))]), js_arr(['Approuvé (Gérant)', js_cf('userName_', $users, js_get($b, 'approuve_gerant_par'))])]), 'cols' => js_call(js_arr([js_obj(['h' => 'Produit']), js_obj(['h' => 'Unité']), js_obj(['h' => 'Quantité', 't' => $qty]), js_obj(['h' => 'Reçue', 't' => $qty])]), 'concat', (js_truthy($m) ? js_arr([js_obj(['h' => 'Prix unitaire', 't' => 'money']), js_obj(['h' => 'Montant', 't' => 'money'])]) : js_arr([]))), 'rows' => js_call($ls, 'map', new JsFn(function($__this, $l = null) use ($pn, $pu, &$m) {
return js_call(js_arr([js_callf($pn, $l), js_callf($pu, $l), js_cf('Number', js_get($l, 'quantite')), js_cf('Number', (js_truthy($__t0 = js_get($l, 'qte_recue')) ? $__t0 : 0))]), 'concat', (js_truthy($m) ? js_arr([js_cf('Number', (js_truthy($__t1 = js_get($l, 'prix_unitaire')) ? $__t1 : 0)), js_cf('round2_', js_mul(js_cf('Number', js_get($l, 'quantite')), js_cf('Number', (js_truthy($__t2 = js_get($l, 'prix_unitaire')) ? $__t2 : 0))))]) : js_arr([])));
})), 'notes' => (js_truthy($__t12 = js_get($b, 'commentaire')) ? $__t12 : ''), 'signatures' => js_arr(['Acheteur', 'Cellule opération'])]));
} else {
if (js_seq($type, 'menu')) {
$m = js_callf($one, 'Menus', 'menu_id');
$rep = js_call($GLOBALS['Db_'], 'find', 'Types_Repas', new JsFn(function($__this, $x = null) use (&$m) {
return js_seq(js_get($x, 'code'), js_get($m, 'repas_type'));
}));
$pl = js_call(js_call(js_call(js_call($GLOBALS['Db_'], 'all', 'Menus_Plats'), 'filter', new JsFn(function($__this, $x = null) use ($id) {
return js_seq(js_get($x, 'menu_id'), $id);
})), 'map', new JsFn(function($__this, $x = null) {
$r = js_call($GLOBALS['Db_'], 'find', 'Recettes', new JsFn(function($__this, $y = null) use ($x) {
return js_seq(js_get($y, 'recette_id'), js_get($x, 'recette_id'));
}));
return (js_truthy($r) ? js_get($r, 'nom') : '');
})), 'filter', $GLOBALS['Boolean']);
($o = js_obj(['titre' => js_add('Bon de sortie ', (js_truthy($__t13 = js_get($m, 'numero')) ? $__t13 : '')), 'meta' => js_arr([js_arr(['Site', js_callf($site, $m)]), js_arr(['Date', js_callf($d10, js_get($m, 'date'))]), js_arr(['Repas', (js_truthy($rep) ? js_get($rep, 'libelle') : js_get($m, 'repas_type'))]), js_arr(['Personnes', js_get($m, 'personnes')]), js_arr(['Plats', js_call($pl, 'join', ', ')]), js_arr(['Demandeur', js_add((js_truthy($__t14 = js_get($m, 'signe_nom')) ? $__t14 : js_cf('userName_', $users, js_get($m, 'signe_par'))), (js_truthy(js_get($m, 'signe_poste')) ? js_add(' — ', js_get($m, 'signe_poste')) : ''))]), js_arr(['Sortie validée par', js_add((js_truthy($__t15 = js_get($m, 'sorti_nom')) ? $__t15 : js_cf('userName_', $users, js_get($m, 'sorti_par'))), (js_truthy(js_get($m, 'sorti_poste')) ? js_add(' — ', js_get($m, 'sorti_poste')) : ''))])]), 'cols' => js_call(js_arr([js_obj(['h' => 'Produit']), js_obj(['h' => 'Unité']), js_obj(['h' => 'Théorique', 't' => $qty]), js_obj(['h' => 'Demandée', 't' => $qty]), js_obj(['h' => 'Sortie', 't' => $qty])]), 'concat', (js_truthy($prix) ? js_arr([js_obj(['h' => 'Valeur sortie', 't' => 'money'])]) : js_arr([]))), 'rows' => js_call(js_call(js_call($GLOBALS['Db_'], 'all', 'Menus_Lignes'), 'filter', new JsFn(function($__this, $l = null) use ($id) {
return js_seq(js_get($l, 'menu_id'), $id);
})), 'map', new JsFn(function($__this, $l = null) use ($pn, $pu, $prix) {
return js_call(js_arr([js_callf($pn, $l), js_callf($pu, $l), js_cf('Number', (js_truthy($__t0 = js_get($l, 'qte_theorique')) ? $__t0 : 0)), js_cf('Number', (js_truthy($__t1 = js_get($l, 'qte_demandee')) ? $__t1 : 0)), (js_seq(js_get($l, 'qte_sortie'), '') ? '' : js_cf('Number', js_get($l, 'qte_sortie')))]), 'concat', (js_truthy($prix) ? js_arr([(js_seq(js_get($l, 'qte_sortie'), '') ? '' : js_cf('round2_', js_mul(js_cf('Number', js_get($l, 'qte_sortie')), js_cf('Number', (js_truthy($__t2 = js_get($l, 'pu')) ? $__t2 : 0)))))]) : js_arr([])));
})), 'signatures' => js_arr([js_obj(['label' => 'Demandeur', 'nom' => js_get($m, 'signe_nom'), 'poste' => js_get($m, 'signe_poste')]), js_obj(['label' => 'Magasinier — sortie', 'nom' => js_get($m, 'sorti_nom'), 'poste' => js_get($m, 'sorti_poste')])])]));
} else {
if (js_seq($type, 'inventaire')) {
$v = js_callf($one, 'Inventaires', 'inventaire_id');
$cat = js_call($GLOBALS['Db_'], 'find', 'Categories', new JsFn(function($__this, $x = null) use ($v) {
return js_seq(js_get($x, 'categorie_id'), js_get($v, 'categorie_id'));
}));
($o = js_obj(['titre' => 'Inventaire physique', 'meta' => js_arr([js_arr(['Site', js_callf($site, $v)]), js_arr(['Date', js_callf($d10, js_get($v, 'date'))]), js_arr(['Famille', (js_truthy($cat) ? js_get($cat, 'libelle') : '')]), js_arr(['Statut', js_get($v, 'statut')]), js_arr(['Validé par', js_cf('userName_', $users, js_get($v, 'valide_par'))])]), 'cols' => js_call(js_arr([js_obj(['h' => 'Produit']), js_obj(['h' => 'Unité']), js_obj(['h' => 'Théorique', 't' => $qty]), js_obj(['h' => 'Compté', 't' => $qty]), js_obj(['h' => 'Écart', 't' => $qty])]), 'concat', (js_truthy($prix) ? js_arr([js_obj(['h' => 'Valeur de l\'écart', 't' => 'money'])]) : js_arr([]))), 'rows' => js_call(js_call(js_call($GLOBALS['Db_'], 'all', 'Inventaires_Lignes'), 'filter', new JsFn(function($__this, $l = null) use ($id) {
return js_seq(js_get($l, 'inventaire_id'), $id);
})), 'map', new JsFn(function($__this, $l = null) use ($pn, $pu, $prix) {
return js_call(js_arr([js_callf($pn, $l), js_callf($pu, $l), js_cf('Number', (js_truthy($__t0 = js_get($l, 'qte_theorique')) ? $__t0 : 0)), (js_seq(js_get($l, 'qte_comptee'), '') ? '' : js_cf('Number', js_get($l, 'qte_comptee'))), js_cf('Number', (js_truthy($__t1 = js_get($l, 'ecart')) ? $__t1 : 0))]), 'concat', (js_truthy($prix) ? js_arr([js_cf('round2_', js_mul(js_cf('Number', (js_truthy($__t2 = js_get($l, 'ecart')) ? $__t2 : 0)), js_cf('Number', (js_truthy($__t3 = js_get($l, 'pu')) ? $__t3 : 0))))]) : js_arr([])));
})), 'signatures' => js_arr(['Responsable de base', 'Cellule opération'])]));
} else {
if (js_seq($type, 'achat')) {
$a = js_callf($one, 'Achats', 'achat_id');
if (!js_truthy(js_call($GLOBALS['Achats_'], 'visible_', $s, $a))) {
js_cf('fail_', 'Document introuvable.');
}
if (js_truthy(js_get($a, 'site_id'))) {
js_callf($site, $a);
}
($o = js_obj(['titre' => js_add('Achat ', (js_truthy($__t16 = js_get($a, 'num_document')) ? $__t16 : '')), 'meta' => js_arr([js_arr(['Fournisseur', (js_truthy($__t17 = js_get($four, js_get($a, 'fournisseur_id'))) ? $__t17 : '')]), js_arr(['Date', js_callf($d10, js_get($a, 'date'))]), js_arr(['Destination', (js_seq(js_get($a, 'type_achat'), 'CENTRAL') ? 'Magasin Central' : js_add('Achat local · ', (js_truthy($__t18 = js_get($names, js_get($a, 'site_id'))) ? $__t18 : '')))]), js_arr(['Règlement', js_get($a, 'statut_reglement')])]), 'cols' => js_call(js_arr([js_obj(['h' => 'Produit']), js_obj(['h' => 'Unité']), js_obj(['h' => 'Quantité', 't' => $qty])]), 'concat', (js_truthy($prix) ? js_arr([js_obj(['h' => 'Prix unitaire', 't' => 'money']), js_obj(['h' => 'Montant', 't' => 'money'])]) : js_arr([]))), 'rows' => js_call(js_call(js_call($GLOBALS['Db_'], 'all', 'Achats_Lignes'), 'filter', new JsFn(function($__this, $l = null) use ($id) {
return js_seq(js_get($l, 'achat_id'), $id);
})), 'map', new JsFn(function($__this, $l = null) use ($pn, $pu, $prix) {
return js_call(js_arr([js_callf($pn, $l), js_callf($pu, $l), js_cf('Number', js_get($l, 'quantite'))]), 'concat', (js_truthy($prix) ? js_arr([js_cf('Number', (js_truthy($__t0 = js_get($l, 'prix_achat_reel')) ? $__t0 : 0)), js_cf('Number', (js_truthy($__t1 = js_get($l, 'montant')) ? $__t1 : 0))]) : js_arr([])));
})), 'signatures' => js_arr([])]));
} else {
if (js_seq($type, 'incident')) {
$n = js_callf($one, 'Incidents', 'inc_id');
($o = js_obj(['titre' => js_add(js_add(js_get($GLOBALS['INC_TYPES_'], js_get($n, 'type')), ' '), js_get($n, 'numero')), 'meta' => js_arr([js_arr(['Site', js_callf($site, $n)]), js_arr(['Date', js_callf($d10, js_get($n, 'date'))]), js_arr(['Catégorie', js_get($n, 'categorie')]), js_arr(['Gravité', (js_truthy($__t19 = js_get($GLOBALS['INC_GRAVITES_'], js_get($n, 'gravite'))) ? $__t19 : js_get($n, 'gravite'))]), js_arr(['Statut', (js_truthy($__t20 = js_get($GLOBALS['INC_STATUTS_'], js_get($n, 'statut'))) ? $__t20 : js_get($n, 'statut'))]), js_arr(['Déclaré par', js_add(js_get($n, 'declare_nom'), (js_truthy(js_get($n, 'declare_poste')) ? js_add(' — ', js_get($n, 'declare_poste')) : ''))]), js_arr(['Client', js_get($n, 'client_nom')]), js_arr(['Description', js_get($n, 'description')]), js_arr(['Cause', js_get($n, 'cause')])]), 'cols' => js_arr([js_obj(['h' => 'Action corrective']), js_obj(['h' => 'Responsable']), js_obj(['h' => 'Échéance', 't' => 'date']), js_obj(['h' => 'État']), js_obj(['h' => 'Résultat'])]), 'rows' => js_call(js_call(js_call($GLOBALS['Db_'], 'all', 'Incidents_Actions'), 'filter', new JsFn(function($__this, $l = null) use ($id) {
return js_seq(js_get($l, 'inc_id'), $id);
})), 'map', new JsFn(function($__this, $l = null) use ($d10) {
return js_arr([js_get($l, 'action'), js_get($l, 'responsable'), js_callf($d10, js_get($l, 'echeance')), (js_seq(js_get($l, 'statut'), 'FAITE') ? 'Faite' : 'À faire'), (js_truthy($__t0 = js_get($l, 'resultat')) ? $__t0 : '')]);
})), 'notes' => (js_truthy(js_get($n, 'controle_note')) ? js_add('Contrôle : ', js_get($n, 'controle_note')) : ''), 'signatures' => js_arr(['Déclarant', 'Direction des opérations'])]));
} else {
if (js_seq($type, 'caisse')) {
$c = js_callf($one, 'Caisse_Demandes', 'caisse_id');
$deps = js_call($GLOBALS['Db_'], 'all', 'Caisse_Depenses');
$k = js_call($GLOBALS['Caisse_'], 'calc_', $c, $deps);
($o = js_obj(['titre' => js_add('Caisse — demande ', js_get($c, 'numero')), 'meta' => js_arr([js_arr(['Site', js_callf($site, $c)]), js_arr(['Date', js_callf($d10, js_get($c, 'date'))]), js_arr(['Statut', (js_truthy($__t21 = js_get($GLOBALS['CAISSE_STATUTS_'], js_get($c, 'statut'))) ? $__t21 : js_get($c, 'statut'))]), js_arr(['Motif', js_get($c, 'motif')]), js_arr(['Demandé', js_callf($money2_, js_get($c, 'montant_demande'))]), js_arr(['Validé', (js_seq(js_get($c, 'montant_valide'), '') ? '' : js_callf($money2_, js_get($c, 'montant_valide')))]), js_arr(['Versé', js_callf($money2_, js_get($k, 'verse'))]), js_arr(['Dépensé', js_callf($money2_, js_get($k, 'depense'))]), js_arr(['Reste en caisse', js_callf($money2_, js_get($k, 'reste'))]), js_arr(['Demandeur', js_add(js_get($c, 'demandeur_nom'), (js_truthy(js_get($c, 'demandeur_poste')) ? js_add(' — ', js_get($c, 'demandeur_poste')) : ''))]), js_arr(['Versé par', js_cf('userName_', $users, js_get($c, 'verse_par'))])]), 'cols' => js_arr([js_obj(['h' => 'Date', 't' => 'date']), js_obj(['h' => 'Fournisseur']), js_obj(['h' => 'Pièce']), js_obj(['h' => 'Achats']), js_obj(['h' => 'Statut']), js_obj(['h' => 'Montant', 't' => 'money'])]), 'rows' => js_call(js_call($deps, 'filter', new JsFn(function($__this, $x = null) use ($id) {
return js_seq(js_get($x, 'caisse_id'), $id);
})), 'map', new JsFn(function($__this, $x = null) use ($d10) {
return js_arr([js_callf($d10, js_get($x, 'date')), js_get($x, 'fournisseur_nom'), (js_truthy($__t0 = js_get($x, 'num_piece')) ? $__t0 : ''), js_get($x, 'resume'), (js_seq(js_get($x, 'statut'), 'ANNULE') ? 'Annulée' : 'Valide'), js_cf('Number', (js_truthy($__t1 = js_get($x, 'total')) ? $__t1 : 0))]);
})), 'signatures' => js_arr(['Demandeur', 'Direction des opérations', 'Service financier'])]));
} else {
if (js_seq($type, 'att_jour')) {
$a = js_callf($one, 'Att_Client_Jours', 'attc_id');
$cl = js_call($GLOBALS['AttClient_'], 'rowClient_', $a);
$lab = js_obj([]);
js_call($GLOBALS['ATT_DESIGNATIONS_'], 'forEach', new JsFn(function($__this, $x = null) use ($lab) {
js_set($lab, js_get($x, 'code'), js_get($x, 'fr'));
}));
($o = js_obj(['titre' => 'Attachement journalier', 'meta' => js_arr([js_arr(['Site', js_callf($site, $a)]), js_arr(['Client', (js_truthy($__t22 = js_get((js_truthy($__t23 = js_call($GLOBALS['Db_'], 'find', 'Clients', new JsFn(function($__this, $x = null) use (&$cl) {
return js_seq(js_get($x, 'client_id'), $cl);
}))) ? $__t23 : js_obj([])), 'nom')) ? $__t22 : '')]), js_arr(['Date', js_callf($d10, js_get($a, 'date'))]), js_arr(['Statut', (js_seq(js_get($a, 'statut'), 'SIGNE') ? 'Signé' : 'Brouillon')]), js_arr(['Signé pour le client', js_add((js_truthy($__t24 = js_get($a, 'signe_client_nom')) ? $__t24 : ''), (js_truthy(js_get($a, 'signe_client_qualite')) ? js_add(' — ', js_get($a, 'signe_client_qualite')) : ''))]), js_arr(['Représentant du prestataire', js_add((js_truthy($__t25 = js_get($a, 'presta_nom')) ? $__t25 : ''), (js_truthy(js_get($a, 'presta_poste')) ? js_add(' — ', js_get($a, 'presta_poste')) : ''))])]), 'cols' => js_call(js_call(js_arr([js_obj(['h' => 'Désignation']), js_obj(['h' => 'Nombre', 't' => 'int'])]), 'concat', (js_truthy($fin) ? js_arr([js_obj(['h' => 'Prix unitaire', 't' => 'money']), js_obj(['h' => 'Montant', 't' => 'money'])]) : js_arr([]))), 'concat', js_arr([js_obj(['h' => 'Observation'])])), 'rows' => js_call(js_call(js_call($GLOBALS['Db_'], 'all', 'Att_Client_Lignes'), 'filter', new JsFn(function($__this, $l = null) use ($id) {
return js_seq(js_get($l, 'attc_id'), $id);
})), 'map', new JsFn(function($__this, $l = null) use ($lab, $fin) {
return js_call(js_arr([(js_truthy($__t0 = js_get($lab, js_get($l, 'repas_type'))) ? $__t0 : js_get($l, 'repas_type')), js_cf('Number', (js_truthy($__t1 = js_get($l, 'nombre')) ? $__t1 : 0))]), 'concat', (js_truthy($fin) ? js_arr([(js_seq(js_get($l, 'prix_unitaire'), '') ? '' : js_cf('Number', js_get($l, 'prix_unitaire'))), (js_seq(js_get($l, 'montant'), '') ? '' : js_cf('Number', js_get($l, 'montant')))]) : js_arr([])), js_arr([(js_truthy($__t2 = js_get($l, 'observation')) ? $__t2 : '')]));
})), 'notes' => js_call(js_call(js_arr([(js_truthy($__t26 = js_get($a, 'obs_client')) ? js_add('Observation du client : ', js_get($a, 'obs_client')) : $__t26), (js_truthy($__t27 = js_get($a, 'obs_prestataire')) ? js_add('Observation du prestataire : ', js_get($a, 'obs_prestataire')) : $__t27)]), 'filter', $GLOBALS['Boolean']), 'join', '
'), 'signatures' => js_arr([js_obj(['label' => 'Pour le client', 'nom' => js_get($a, 'signe_client_nom'), 'poste' => js_get($a, 'signe_client_qualite')]), js_obj(['label' => 'Pour le prestataire', 'nom' => js_get($a, 'presta_nom'), 'poste' => js_get($a, 'presta_poste')])])]));
} else {
if (js_seq($type, 'att_mois')) {
$a = js_callf($one, 'Att_Client_Mois', 'attm_id');
$cl = js_call($GLOBALS['AttClient_'], 'rowClient_', $a);
($o = js_obj(['titre' => js_add('Attachement mensuel ', js_get($a, 'mois')), 'meta' => js_arr([js_arr(['Site', js_callf($site, $a)]), js_arr(['Client', (js_truthy($__t28 = js_get((js_truthy($__t29 = js_call($GLOBALS['Db_'], 'find', 'Clients', new JsFn(function($__this, $x = null) use (&$cl) {
return js_seq(js_get($x, 'client_id'), $cl);
}))) ? $__t29 : js_obj([])), 'nom')) ? $__t28 : '')]), js_arr(['Mois', js_get($a, 'mois')]), js_arr(['Statut', (js_seq(js_get($a, 'statut'), 'VALIDE') ? 'Validé' : 'Brouillon')])]), 'cols' => js_arr([js_obj(['h' => 'Indicateur']), js_obj(['h' => 'Valeur'])]), 'rows' => js_call(js_arr([js_arr(['Total repas', js_cf('Number', (js_truthy($__t30 = js_get($a, 'total_repas')) ? $__t30 : 0))])]), 'concat', (js_truthy($fin) ? js_arr([js_arr(['Montant total', js_callf($money2_, js_get($a, 'montant_total'))])]) : js_arr([])), js_arr([js_arr(['Signataire du client', js_add((js_truthy($__t31 = js_get($a, 'client_signataire')) ? $__t31 : ''), (js_truthy(js_get($a, 'client_qualite')) ? js_add(' — ', js_get($a, 'client_qualite')) : ''))]), js_arr(['Représentant du prestataire', js_add((js_truthy($__t32 = js_get($a, 'presta_nom')) ? $__t32 : ''), (js_truthy(js_get($a, 'presta_poste')) ? js_add(' — ', js_get($a, 'presta_poste')) : ''))]), js_arr(['Validé par', (js_seq(js_get($a, 'statut'), 'VALIDE') ? js_cf('userName_', $users, js_get($a, 'valide_par')) : '')]), js_arr(['Validé le', js_callf($d10, js_get($a, 'date_validation'))])])), 'notes' => 'Le détail jour par jour et le formulaire signé sont dans Attachements clients → Mois.', 'signatures' => js_arr([js_obj(['label' => 'Pour le client', 'nom' => js_get($a, 'client_signataire'), 'poste' => js_get($a, 'client_qualite')]), js_obj(['label' => 'Pour le prestataire', 'nom' => js_get($a, 'presta_nom'), 'poste' => js_get($a, 'presta_poste')])])]));
} else {
$r = js_callf($one, 'Rapports_Jour', 'rj_id');
$a = (js_truthy(js_get($r, 'snapshot_json')) ? js_call($GLOBALS['JSON'], 'parse', js_get($r, 'snapshot_json')) : js_obj([]));
$L = js_arr([js_arr(['Effectif prévu', js_get($a, 'effectif_prevu')]), js_arr(['Effectif réel', js_get($a, 'effectif_reel')]), js_arr(['Petit-déjeuner', js_get($a, 'petit_dejeuner')]), js_arr(['Déjeuner', js_get($a, 'dejeuner')]), js_arr(['Dîner', js_get($a, 'diner')]), js_arr(['Repas total', js_get($a, 'repas_total')]), js_arr(['Incidents déclarés', js_get($a, 'incidents')]), js_arr(['Réclamations', js_get($a, 'reclamations')]), js_arr(['Ruptures', js_get($a, 'nb_ruptures')]), js_arr(['Personnel absent', js_get($r, 'personnel_absent')])]);
($o = js_obj(['titre' => 'Rapport quotidien de la base', 'meta' => js_arr([js_arr(['Site', js_callf($site, $r)]), js_arr(['Journée du', js_callf($d10, js_get($r, 'date'))]), js_arr(['Statut', (js_seq(js_get($r, 'statut'), 'TRANSMIS') ? 'Transmis' : 'Brouillon')]), js_arr(['Rédigé par', js_add((js_truthy($__t33 = js_get($r, 'redige_nom')) ? $__t33 : ''), (js_truthy(js_get($r, 'redige_poste')) ? js_add(' — ', js_get($r, 'redige_poste')) : ''))])]), 'cols' => js_arr([js_obj(['h' => 'Indicateur']), js_obj(['h' => 'Résultat'])]), 'rows' => js_call($L, 'map', new JsFn(function($__this, $x = null) {
return js_arr([js_get($x, 0), ((js_seq(js_get($x, 1), null) || js_seq(js_get($x, 1), '')) ? '—' : js_get($x, 1))]);
})), 'notes' => js_call(js_call(js_arr([(js_truthy($__t34 = js_get($r, 'absents_detail')) ? js_add('Absents : ', js_get($r, 'absents_detail')) : $__t34), (js_truthy($__t35 = js_get($r, 'commentaire')) ? js_add('Commentaire : ', js_get($r, 'commentaire')) : $__t35), (js_truthy($__t36 = js_get($r, 'actions')) ? js_add('Actions correctives : ', js_get($r, 'actions')) : $__t36)]), 'filter', $GLOBALS['Boolean']), 'join', '
'), 'signatures' => js_arr([js_obj(['label' => 'Responsable de base', 'nom' => js_get($r, 'redige_nom'), 'poste' => js_get($r, 'redige_poste')]), 'Direction des opérations — visa'])]));
}
}
}
}
}
}
}
}
}
}
$SC = js_obj(['att_jour' => 'att_jour', 'att_mois' => 'att_mois', 'menu' => 'menu', 'rapport_jour' => 'rapport_jour', 'incident' => 'incident', 'caisse' => 'caisse']);
js_set($o, 'sceaux', (js_truthy(js_get($SC, $type)) ? js_call($GLOBALS['ESign_'], 'pour', js_get($SC, $type), $id) : js_arr([])));
js_set($o, 'type', $type);
js_set($o, 'id', $id);
js_set($o, 'fichier', js_add(js_add(js_call($type, 'toUpperCase'), '-'), js_call($id, 'slice', (-8))));
js_set($o, 'date', js_cf('today_'));
js_cf('audit_', $s, 'REPORT_DOC', $type, $id, js_obj([]));
return $o;
}), 'in_' => new JsFn(function($__this, $f = null, $d = null) {
($d = js_call(js_cf('String', $d), 'slice', 0, 10));
return (js_truthy($__t0 = js_ge($d, js_get($f, 'du'))) ? js_le($d, js_get($f, 'au')) : $__t0);
}), 'cli_' => new JsFn(function($__this, $f = null, $x = null) {
return (js_truthy($__t0 = js_call($GLOBALS['AttClient_'], 'rowClient_', $x)) ? $__t0 : '');
}), 'clientOk_' => new JsFn(function($__this, $f = null, $x = null) {
return (js_truthy($__t0 = !js_truthy(js_get($f, 'client_id'))) ? $__t0 : js_seq(js_call($GLOBALS['AttClient_'], 'rowClient_', $x), js_get($f, 'client_id')));
}), 'sum_' => new JsFn(function($__this, $rows = null, $i = null) {
return js_cf('round2_', js_call($rows, 'reduce', new JsFn(function($__this, $t = null, $r = null) use ($i) {
return js_add($t, (js_truthy($__t0 = js_cf('Number', js_get($r, $i))) ? $__t0 : 0));
}), 0));
}), 'r_att_jour' => new JsFn(function($__this, $s = null, $f = null) {
$self = $__this;
$boisson = js_obj([]);
js_call($GLOBALS['ATT_DESIGNATIONS_'], 'forEach', new JsFn(function($__this, $d = null) use ($boisson) {
js_set($boisson, js_get($d, 'code'), !!js_truthy(js_get($d, 'boisson')));
}));
$lg = js_obj([]);
js_call(js_call($GLOBALS['Db_'], 'all', 'Att_Client_Lignes'), 'forEach', new JsFn(function($__this, $l = null) use ($lg) {
js_call(js_set($lg, js_get($l, 'attc_id'), (js_truthy($__t0 = js_get($lg, js_get($l, 'attc_id'))) ? $__t0 : js_arr([]))), 'push', $l);
}));
$money = js_get($f, 'finance');
$rows = js_arr([]);
js_call(js_call(js_call(js_call($GLOBALS['Db_'], 'all', 'Att_Client_Jours'), 'filter', new JsFn(function($__this, $a = null) use ($self, $f) {
return (js_truthy($__t0 = (js_truthy($__t1 = js_call($self, 'in_', $f, js_get($a, 'date'))) ? js_ge(js_call(js_get($f, 'sites'), 'indexOf', js_get($a, 'site_id')), 0) : $__t1)) ? js_call($self, 'clientOk_', $f, $a) : $__t0);
})), 'sort', new JsFn(function($__this, $a = null, $b = null) {
return (js_lt(js_cf('String', js_get($a, 'date')), js_cf('String', js_get($b, 'date'))) ? (-1) : 1);
})), 'forEach', new JsFn(function($__this, $a = null) use ($f, $lg, $boisson, $rows, $money) {
js_call(js_get($f, 'refs'), 'push', js_add('att_jour:', js_get($a, 'attc_id')));
$ls = (js_truthy($__t0 = js_get($lg, js_get($a, 'attc_id'))) ? $__t0 : js_arr([]));
$tot = js_call($ls, 'reduce', new JsFn(function($__this, $t = null, $l = null) use ($boisson) {
return (js_truthy(js_get($boisson, js_get($l, 'repas_type'))) ? $t : js_add($t, js_cf('Number', (js_truthy($__t0 = js_get($l, 'nombre')) ? $__t0 : 0))));
}), 0);
$mt = js_call($ls, 'reduce', new JsFn(function($__this, $t = null, $l = null) {
return js_add($t, js_cf('Number', (js_truthy($__t0 = js_get($l, 'montant')) ? $__t0 : 0)));
}), 0);
js_call($rows, 'push', js_call(js_arr([js_call(js_cf('String', js_get($a, 'date')), 'slice', 0, 10), (js_truthy($__t1 = js_get(js_get($f, 'names'), js_get($a, 'site_id'))) ? $__t1 : js_get($a, 'site_id')), (js_truthy($__t2 = js_get(js_get($f, 'clients'), js_call($GLOBALS['AttClient_'], 'rowClient_', $a))) ? $__t2 : ''), (js_seq(js_get($a, 'statut'), 'SIGNE') ? 'Signé' : 'Brouillon'), $tot]), 'concat', (js_truthy($money) ? js_arr([(js_seq(js_get($a, 'statut'), 'SIGNE') ? js_cf('round2_', $mt) : '')]) : js_arr([])), js_arr([(js_truthy($__t3 = js_get($a, 'signe_client_nom')) ? $__t3 : ''), (js_truthy($__t4 = js_get($a, 'signe_client_qualite')) ? $__t4 : ''), (js_truthy($__t5 = js_get($a, 'presta_nom')) ? $__t5 : ''), (js_truthy($__t6 = js_get($a, 'presta_poste')) ? $__t6 : '')])));
}));
$cols = js_call(js_arr([js_obj(['h' => 'Date', 't' => 'date']), js_obj(['h' => 'Site', 't' => 'gras']), js_obj(['h' => 'Client']), js_obj(['h' => 'Statut']), js_obj(['h' => 'Repas (hors eau)', 't' => 'int'])]), 'concat', (js_truthy($money) ? js_arr([js_obj(['h' => 'Montant', 't' => 'money'])]) : js_arr([])), js_arr([js_obj(['h' => 'Signé pour le client par']), js_obj(['h' => 'Poste (client)']), js_obj(['h' => 'Signé pour le prestataire par']), js_obj(['h' => 'Poste (prestataire)'])]));
$tot = js_call(js_new('Array', [js_len($cols)]), 'fill', '');
js_set($tot, 1, 'TOTAL');
js_set($tot, 4, js_call($__this, 'sum_', $rows, 4));
if (js_truthy($money)) {
js_set($tot, 5, js_call($__this, 'sum_', $rows, 5));
}
return js_obj(['cols' => $cols, 'rows' => $rows, 'totaux' => (js_truthy(js_len($rows)) ? js_arr([$tot]) : js_arr([]))]);
}), 'r_att_mois' => new JsFn(function($__this, $s = null, $f = null) {
$self = $__this;
$m1 = js_call(js_get($f, 'du'), 'slice', 0, 7);
$m2 = js_call(js_get($f, 'au'), 'slice', 0, 7);
$money = js_get($f, 'finance');
$rows = js_arr([]);
js_call(js_call(js_call(js_call($GLOBALS['Db_'], 'all', 'Att_Client_Mois'), 'filter', new JsFn(function($__this, $m = null) use ($m1, $m2, $f, $self) {
return (js_truthy($__t0 = (js_truthy($__t1 = (js_truthy($__t2 = js_ge(js_get($m, 'mois'), $m1)) ? js_le(js_get($m, 'mois'), $m2) : $__t2)) ? js_ge(js_call(js_get($f, 'sites'), 'indexOf', js_get($m, 'site_id')), 0) : $__t1)) ? js_call($self, 'clientOk_', $f, $m) : $__t0);
})), 'sort', new JsFn(function($__this, $a = null, $b = null) {
return (js_lt(js_get($a, 'mois'), js_get($b, 'mois')) ? (-1) : 1);
})), 'forEach', new JsFn(function($__this, $m = null) use ($f, $rows, $money) {
js_call(js_get($f, 'refs'), 'push', js_add('att_mois:', js_get($m, 'attm_id')));
js_call($rows, 'push', js_call(js_arr([js_get($m, 'mois'), (js_truthy($__t0 = js_get(js_get($f, 'names'), js_get($m, 'site_id'))) ? $__t0 : js_get($m, 'site_id')), (js_truthy($__t1 = js_get(js_get($f, 'clients'), js_call($GLOBALS['AttClient_'], 'rowClient_', $m))) ? $__t1 : ''), (js_seq(js_get($m, 'statut'), 'VALIDE') ? 'Validé' : 'Brouillon'), js_cf('Number', (js_truthy($__t2 = js_get($m, 'total_repas')) ? $__t2 : 0))]), 'concat', (js_truthy($money) ? js_arr([js_cf('Number', (js_truthy($__t3 = js_get($m, 'montant_total')) ? $__t3 : 0))]) : js_arr([])), js_arr([(js_truthy($__t4 = js_get($m, 'client_signataire')) ? $__t4 : ''), (js_truthy($__t5 = js_get($m, 'client_qualite')) ? $__t5 : ''), (js_truthy($__t6 = js_get($m, 'presta_nom')) ? $__t6 : ''), (js_truthy($__t7 = js_get($m, 'presta_poste')) ? $__t7 : ''), (js_seq(js_get($m, 'statut'), 'VALIDE') ? js_cf('userName_', js_get($f, 'users'), js_get($m, 'valide_par')) : ''), (js_seq(js_get($m, 'statut'), 'VALIDE') ? js_call(js_cf('String', js_get($m, 'date_validation')), 'slice', 0, 10) : '')])));
}));
$cols = js_call(js_arr([js_obj(['h' => 'Mois']), js_obj(['h' => 'Site', 't' => 'gras']), js_obj(['h' => 'Client']), js_obj(['h' => 'Statut']), js_obj(['h' => 'Repas', 't' => 'int'])]), 'concat', (js_truthy($money) ? js_arr([js_obj(['h' => 'Montant', 't' => 'money'])]) : js_arr([])), js_arr([js_obj(['h' => 'Signataire du client']), js_obj(['h' => 'Poste (client)']), js_obj(['h' => 'Représentant du prestataire']), js_obj(['h' => 'Poste (prestataire)']), js_obj(['h' => 'Validé par']), js_obj(['h' => 'Validé le', 't' => 'date'])]));
$tot = js_call(js_new('Array', [js_len($cols)]), 'fill', '');
js_set($tot, 1, 'TOTAL');
js_set($tot, 4, js_call($__this, 'sum_', $rows, 4));
if (js_truthy($money)) {
js_set($tot, 5, js_call($__this, 'sum_', $rows, 5));
}
return js_obj(['cols' => $cols, 'rows' => $rows, 'totaux' => (js_truthy(js_len($rows)) ? js_arr([$tot]) : js_arr([]))]);
}), 'r_effectifs' => new JsFn(function($__this, $s = null, $f = null) {
$self = $__this;
$rep = js_obj([]);
js_call(js_call($GLOBALS['Db_'], 'all', 'Types_Repas'), 'forEach', new JsFn(function($__this, $r = null) use ($rep) {
js_set($rep, js_get($r, 'code'), js_get($r, 'libelle'));
}));
$rows = js_call(js_call(js_call(js_call($GLOBALS['Db_'], 'all', 'Effectifs_Journaliers'), 'filter', new JsFn(function($__this, $e = null) use ($self, $f) {
return (js_truthy($__t0 = (js_truthy($__t1 = js_call($self, 'in_', $f, js_get($e, 'date'))) ? js_ge(js_call(js_get($f, 'sites'), 'indexOf', js_get($e, 'site_id')), 0) : $__t1)) ? js_call($self, 'clientOk_', $f, $e) : $__t0);
})), 'sort', new JsFn(function($__this, $a = null, $b = null) {
return (js_lt(js_cf('String', js_get($a, 'date')), js_cf('String', js_get($b, 'date'))) ? (-1) : 1);
})), 'map', new JsFn(function($__this, $e = null) use ($f, $rep) {
return js_arr([js_call(js_cf('String', js_get($e, 'date')), 'slice', 0, 10), (js_truthy($__t0 = js_get(js_get($f, 'names'), js_get($e, 'site_id'))) ? $__t0 : js_get($e, 'site_id')), (js_truthy($__t1 = js_get(js_get($f, 'clients'), js_call($GLOBALS['AttClient_'], 'rowClient_', $e))) ? $__t1 : ''), (js_truthy($__t2 = js_get($rep, js_get($e, 'repas_type'))) ? $__t2 : js_get($e, 'repas_type')), js_cf('Number', (js_truthy($__t3 = js_get($e, 'prevus')) ? $__t3 : 0)), js_cf('Number', (js_truthy($__t4 = js_get($e, 'prepares')) ? $__t4 : 0)), js_cf('Number', (js_truthy($__t5 = js_get($e, 'servis')) ? $__t5 : 0)), js_cf('Number', (js_truthy($__t6 = js_get($e, 'factures')) ? $__t6 : 0))]);
}));
$cols = js_arr([js_obj(['h' => 'Date', 't' => 'date']), js_obj(['h' => 'Site', 't' => 'gras']), js_obj(['h' => 'Client']), js_obj(['h' => 'Repas']), js_obj(['h' => 'Prévus', 't' => 'int']), js_obj(['h' => 'Préparés', 't' => 'int']), js_obj(['h' => 'Servis', 't' => 'int']), js_obj(['h' => 'Facturés', 't' => 'int'])]);
return js_obj(['cols' => $cols, 'rows' => $rows, 'totaux' => (js_truthy(js_len($rows)) ? js_arr([js_arr(['', 'TOTAL', '', '', js_call($__this, 'sum_', $rows, 4), js_call($__this, 'sum_', $rows, 5), js_call($__this, 'sum_', $rows, 6), js_call($__this, 'sum_', $rows, 7)])]) : js_arr([]))]);
}), 'r_menus' => new JsFn(function($__this, $s = null, $f = null) {
$self = $__this;
$rep = js_obj([]);
js_call(js_call($GLOBALS['Db_'], 'all', 'Types_Repas'), 'forEach', new JsFn(function($__this, $r = null) use ($rep) {
js_set($rep, js_get($r, 'code'), js_get($r, 'libelle'));
}));
$lg = js_obj([]);
js_call(js_call($GLOBALS['Db_'], 'all', 'Menus_Lignes'), 'forEach', new JsFn(function($__this, $l = null) use ($lg) {
js_call(js_set($lg, js_get($l, 'menu_id'), (js_truthy($__t0 = js_get($lg, js_get($l, 'menu_id'))) ? $__t0 : js_arr([]))), 'push', $l);
}));
$money = (js_truthy($__t0 = js_get($f, 'showPrix')) ? $__t0 : js_call($GLOBALS['Auth_'], 'can_', $s, 'MENUS', 'edit'));
$ST = js_obj(['BROUILLON' => 'Brouillon', 'SIGNE' => 'Signé', 'SORTI' => 'Sortie faite']);
$rows = js_call(js_call(js_call(js_call($GLOBALS['Db_'], 'all', 'Menus'), 'filter', new JsFn(function($__this, $m = null) use ($self, $f) {
return (js_truthy($__t0 = js_call($self, 'in_', $f, js_get($m, 'date'))) ? js_ge(js_call(js_get($f, 'sites'), 'indexOf', js_get($m, 'site_id')), 0) : $__t0);
})), 'sort', new JsFn(function($__this, $a = null, $b = null) {
return (js_lt(js_cf('String', js_get($a, 'date')), js_cf('String', js_get($b, 'date'))) ? (-1) : 1);
})), 'map', new JsFn(function($__this, $m = null) use ($f, $lg, $rep, $ST, $money) {
js_call(js_get($f, 'refs'), 'push', js_add('menu:', js_get($m, 'menu_id')));
$cout = js_call((js_truthy($__t0 = js_get($lg, js_get($m, 'menu_id'))) ? $__t0 : js_arr([])), 'reduce', new JsFn(function($__this, $t = null, $l = null) {
return js_add($t, js_mul(js_cf('Number', (js_seq(js_get($l, 'qte_sortie'), '') ? 0 : js_get($l, 'qte_sortie'))), js_cf('Number', (js_truthy($__t0 = js_get($l, 'pu')) ? $__t0 : 0))));
}), 0);
return js_call(js_arr([js_call(js_cf('String', js_get($m, 'date')), 'slice', 0, 10), (js_truthy($__t1 = js_get(js_get($f, 'names'), js_get($m, 'site_id'))) ? $__t1 : js_get($m, 'site_id')), (js_truthy($__t2 = js_get($rep, js_get($m, 'repas_type'))) ? $__t2 : js_get($m, 'repas_type')), (js_truthy($__t3 = js_get($m, 'numero')) ? $__t3 : ''), js_cf('Number', (js_truthy($__t4 = js_get($m, 'personnes')) ? $__t4 : 0)), (js_truthy($__t5 = js_get($ST, js_get($m, 'statut'))) ? $__t5 : js_get($m, 'statut')), (js_truthy($__t6 = js_get($m, 'signe_nom')) ? $__t6 : js_cf('userName_', js_get($f, 'users'), js_get($m, 'signe_par'))), (js_truthy($__t7 = js_get($m, 'signe_poste')) ? $__t7 : ''), (js_truthy($__t8 = js_get($m, 'sorti_nom')) ? $__t8 : js_cf('userName_', js_get($f, 'users'), js_get($m, 'sorti_par'))), (js_truthy($__t9 = js_get($m, 'sorti_poste')) ? $__t9 : '')]), 'concat', (js_truthy($money) ? js_arr([(js_seq(js_get($m, 'statut'), 'SORTI') ? js_cf('round2_', $cout) : '')]) : js_arr([])));
}));
$cols = js_call(js_arr([js_obj(['h' => 'Date', 't' => 'date']), js_obj(['h' => 'Site', 't' => 'gras']), js_obj(['h' => 'Repas']), js_obj(['h' => 'Bon n°']), js_obj(['h' => 'Personnes', 't' => 'int']), js_obj(['h' => 'Statut']), js_obj(['h' => 'Demandeur']), js_obj(['h' => 'Poste du demandeur']), js_obj(['h' => 'Sortie validée par']), js_obj(['h' => 'Poste'])]), 'concat', (js_truthy($money) ? js_arr([js_obj(['h' => 'Coût de la sortie', 't' => 'money'])]) : js_arr([])));
$tot = js_call(js_new('Array', [js_len($cols)]), 'fill', '');
js_set($tot, 1, 'TOTAL');
js_set($tot, 4, js_call($__this, 'sum_', $rows, 4));
if (js_truthy($money)) {
js_set($tot, 10, js_call($__this, 'sum_', $rows, 10));
}
return js_obj(['cols' => $cols, 'rows' => $rows, 'totaux' => (js_truthy(js_len($rows)) ? js_arr([$tot]) : js_arr([]))]);
}), 'r_rapport_quotidien' => new JsFn(function($__this, $s = null, $f = null) {
$self = $__this;
$rows = js_call(js_call(js_call(js_call($GLOBALS['Db_'], 'all', 'Rapports_Jour'), 'filter', new JsFn(function($__this, $r = null) use ($self, $f) {
return (js_truthy($__t0 = js_call($self, 'in_', $f, js_get($r, 'date'))) ? js_ge(js_call(js_get($f, 'sites'), 'indexOf', js_get($r, 'site_id')), 0) : $__t0);
})), 'sort', new JsFn(function($__this, $a = null, $b = null) {
return (js_lt(js_cf('String', js_get($a, 'date')), js_cf('String', js_get($b, 'date'))) ? (-1) : 1);
})), 'map', new JsFn(function($__this, $r = null) use ($f) {
js_call(js_get($f, 'refs'), 'push', js_add('rapport_jour:', js_get($r, 'rj_id')));
$a = (js_truthy(js_get($r, 'snapshot_json')) ? js_call($GLOBALS['JSON'], 'parse', js_get($r, 'snapshot_json')) : null);
return js_arr([js_call(js_cf('String', js_get($r, 'date')), 'slice', 0, 10), (js_truthy($__t0 = js_get(js_get($f, 'names'), js_get($r, 'site_id'))) ? $__t0 : js_get($r, 'site_id')), (js_seq(js_get($r, 'statut'), 'TRANSMIS') ? 'Transmis' : 'Brouillon'), (js_truthy($a) ? js_get($a, 'effectif_prevu') : ''), (js_truthy($a) ? js_get($a, 'effectif_reel') : ''), (js_truthy($a) ? js_get($a, 'petit_dejeuner') : ''), (js_truthy($a) ? js_get($a, 'dejeuner') : ''), (js_truthy($a) ? js_get($a, 'diner') : ''), (js_truthy($a) ? js_get($a, 'repas_total') : ''), (js_truthy($a) ? js_get($a, 'incidents') : ''), (js_truthy($a) ? js_get($a, 'reclamations') : ''), (js_truthy($a) ? js_get($a, 'nb_ruptures') : ''), (js_seq(js_get($r, 'personnel_absent'), '') ? '' : js_cf('Number', js_get($r, 'personnel_absent'))), (js_truthy(js_get($r, 'redige_nom')) ? js_add(js_get($r, 'redige_nom'), (js_truthy(js_get($r, 'redige_poste')) ? js_add(js_add(' (', js_get($r, 'redige_poste')), ')') : '')) : ''), (js_truthy($__t1 = js_get($r, 'commentaire')) ? $__t1 : '')]);
}));
return js_obj(['cols' => js_arr([js_obj(['h' => 'Date', 't' => 'date']), js_obj(['h' => 'Site', 't' => 'gras']), js_obj(['h' => 'Statut']), js_obj(['h' => 'Effectif prévu', 't' => 'int']), js_obj(['h' => 'Effectif réel', 't' => 'int']), js_obj(['h' => 'Petit-déj.', 't' => 'int']), js_obj(['h' => 'Déjeuner', 't' => 'int']), js_obj(['h' => 'Dîner', 't' => 'int']), js_obj(['h' => 'Repas total', 't' => 'int']), js_obj(['h' => 'Incidents', 't' => 'int']), js_obj(['h' => 'Réclamations', 't' => 'int']), js_obj(['h' => 'Ruptures', 't' => 'int']), js_obj(['h' => 'Personnel absent', 't' => 'int']), js_obj(['h' => 'Transmis par']), js_obj(['h' => 'Commentaire'])]), 'rows' => $rows, 'totaux' => (js_truthy(js_len($rows)) ? js_arr([js_arr(['', 'TOTAL', '', js_call($__this, 'sum_', $rows, 3), js_call($__this, 'sum_', $rows, 4), js_call($__this, 'sum_', $rows, 5), js_call($__this, 'sum_', $rows, 6), js_call($__this, 'sum_', $rows, 7), js_call($__this, 'sum_', $rows, 8), js_call($__this, 'sum_', $rows, 9), js_call($__this, 'sum_', $rows, 10), js_call($__this, 'sum_', $rows, 11), js_call($__this, 'sum_', $rows, 12), '', ''])]) : js_arr([]))]);
}), 'r_incidents' => new JsFn(function($__this, $s = null, $f = null) {
$self = $__this;
$acts = js_obj([]);
js_call(js_call($GLOBALS['Db_'], 'all', 'Incidents_Actions'), 'forEach', new JsFn(function($__this, $a = null) use ($acts) {
$o = (js_truthy($__t0 = js_get($acts, js_get($a, 'inc_id'))) ? $__t0 : js_set($acts, js_get($a, 'inc_id'), js_obj(['n' => 0, 'faites' => 0])));
js_upd($o, 'n', 1, false);
if (js_seq(js_get($a, 'statut'), 'FAITE')) {
js_upd($o, 'faites', 1, false);
}
}));
$rows = js_call(js_call(js_call(js_call($GLOBALS['Db_'], 'all', 'Incidents'), 'filter', new JsFn(function($__this, $i = null) use ($self, $f) {
return (js_truthy($__t0 = js_call($self, 'in_', $f, js_get($i, 'date'))) ? js_ge(js_call(js_get($f, 'sites'), 'indexOf', js_get($i, 'site_id')), 0) : $__t0);
})), 'sort', new JsFn(function($__this, $a = null, $b = null) {
return (js_lt(js_cf('String', js_get($a, 'numero')), js_cf('String', js_get($b, 'numero'))) ? (-1) : 1);
})), 'map', new JsFn(function($__this, $i = null) use ($f, $acts) {
js_call(js_get($f, 'refs'), 'push', js_add('incident:', js_get($i, 'inc_id')));
$a = (js_truthy($__t0 = js_get($acts, js_get($i, 'inc_id'))) ? $__t0 : js_obj(['n' => 0, 'faites' => 0]));
return js_arr([js_call(js_cf('String', js_get($i, 'date')), 'slice', 0, 10), (js_truthy($__t1 = js_get(js_get($f, 'names'), js_get($i, 'site_id'))) ? $__t1 : js_get($i, 'site_id')), js_get($i, 'numero'), (js_truthy($__t2 = js_get($GLOBALS['INC_TYPES_'], js_get($i, 'type'))) ? $__t2 : js_get($i, 'type')), js_get($i, 'categorie'), (js_truthy($__t3 = js_get($GLOBALS['INC_GRAVITES_'], js_get($i, 'gravite'))) ? $__t3 : js_get($i, 'gravite')), (js_truthy($__t4 = js_get($GLOBALS['INC_STATUTS_'], js_get($i, 'statut'))) ? $__t4 : js_get($i, 'statut')), js_get($i, 'description'), (js_truthy($__t5 = js_get($i, 'cause')) ? $__t5 : ''), js_add(js_add(js_get($a, 'faites'), '/'), js_get($a, 'n')), js_add(js_get($i, 'declare_nom'), (js_truthy(js_get($i, 'declare_poste')) ? js_add(js_add(' (', js_get($i, 'declare_poste')), ')') : '')), (js_truthy(js_get($i, 'date_cloture')) ? js_call(js_cf('String', js_get($i, 'date_cloture')), 'slice', 0, 10) : '')]);
}));
return js_obj(['cols' => js_arr([js_obj(['h' => 'Date', 't' => 'date']), js_obj(['h' => 'Site', 't' => 'gras']), js_obj(['h' => 'N°']), js_obj(['h' => 'Type']), js_obj(['h' => 'Catégorie']), js_obj(['h' => 'Gravité']), js_obj(['h' => 'Statut']), js_obj(['h' => 'Description']), js_obj(['h' => 'Cause']), js_obj(['h' => 'Actions faites']), js_obj(['h' => 'Déclaré par']), js_obj(['h' => 'Clos le', 't' => 'date'])]), 'rows' => $rows, 'totaux' => js_arr([])]);
}), 'r_actions' => new JsFn(function($__this, $s = null, $f = null) {
$self = $__this;
$inc = js_obj([]);
js_call(js_call($GLOBALS['Db_'], 'all', 'Incidents'), 'forEach', new JsFn(function($__this, $i = null) use ($inc) {
js_set($inc, js_get($i, 'inc_id'), $i);
}));
$rows = js_call(js_call(js_call(js_call($GLOBALS['Db_'], 'all', 'Incidents_Actions'), 'filter', new JsFn(function($__this, $a = null) use ($inc, $f, $self) {
$i = js_get($inc, js_get($a, 'inc_id'));
return (js_truthy($__t0 = (js_truthy($__t1 = $i) ? js_ge(js_call(js_get($f, 'sites'), 'indexOf', js_get($i, 'site_id')), 0) : $__t1)) ? (js_truthy($__t2 = js_call($self, 'in_', $f, js_get($i, 'date'))) ? $__t2 : js_call($self, 'in_', $f, (js_truthy($__t3 = js_get($a, 'echeance')) ? $__t3 : js_get($i, 'date')))) : $__t0);
})), 'sort', new JsFn(function($__this, $a = null, $b = null) {
return (js_lt(js_cf('String', js_get($a, 'echeance')), js_cf('String', js_get($b, 'echeance'))) ? (-1) : 1);
})), 'map', new JsFn(function($__this, $a = null) use ($f, $inc) {
js_call(js_get($f, 'refs'), 'push', js_add('incident:', js_get($a, 'inc_id')));
$i = js_get($inc, js_get($a, 'inc_id'));
$retard = (js_truthy($__t0 = (js_truthy($__t1 = !js_seq(js_get($a, 'statut'), 'FAITE')) ? js_get($a, 'echeance') : $__t1)) ? js_lt(js_call(js_cf('String', js_get($a, 'echeance')), 'slice', 0, 10), js_cf('today_')) : $__t0);
return js_arr([js_call(js_cf('String', (js_truthy($__t2 = js_get($a, 'echeance')) ? $__t2 : '')), 'slice', 0, 10), (js_truthy($__t3 = js_get(js_get($f, 'names'), js_get($i, 'site_id'))) ? $__t3 : js_get($i, 'site_id')), js_get($i, 'numero'), js_get($a, 'action'), js_get($a, 'responsable'), (js_seq(js_get($a, 'statut'), 'FAITE') ? 'Faite' : (js_truthy($retard) ? 'En retard' : 'À faire')), (js_truthy(js_get($a, 'date_faite')) ? js_call(js_cf('String', js_get($a, 'date_faite')), 'slice', 0, 10) : ''), (js_truthy($__t4 = js_get($a, 'resultat')) ? $__t4 : ''), (js_truthy($__t5 = js_get($GLOBALS['INC_STATUTS_'], js_get($i, 'statut'))) ? $__t5 : js_get($i, 'statut'))]);
}));
return js_obj(['cols' => js_arr([js_obj(['h' => 'Échéance', 't' => 'date']), js_obj(['h' => 'Site', 't' => 'gras']), js_obj(['h' => 'Incident']), js_obj(['h' => 'Action corrective']), js_obj(['h' => 'Responsable']), js_obj(['h' => 'État']), js_obj(['h' => 'Faite le', 't' => 'date']), js_obj(['h' => 'Résultat']), js_obj(['h' => 'Statut de l\'incident'])]), 'rows' => $rows, 'totaux' => js_arr([])]);
}), 'r_pertes' => new JsFn(function($__this, $s = null, $f = null) {
$self = $__this;
$prods = js_obj([]);
js_call(js_call($GLOBALS['Db_'], 'all', 'Catalogue_Produits'), 'forEach', new JsFn(function($__this, $x = null) use ($prods) {
js_set($prods, js_get($x, 'produit_id'), $x);
}));
$money = (js_truthy($__t0 = (js_truthy($__t1 = js_get($f, 'showPrix')) ? $__t1 : js_get($f, 'finance'))) ? $__t0 : js_call($GLOBALS['Auth_'], 'can_', $s, 'PERTES', 'edit'));
$recs = js_obj([]);
js_call(js_call($GLOBALS['Db_'], 'all', 'Recettes'), 'forEach', new JsFn(function($__this, $x = null) use ($recs) {
js_set($recs, js_get($x, 'recette_id'), js_get($x, 'nom'));
}));
$rows = js_call(js_call(js_call(js_call($GLOBALS['Db_'], 'all', 'Pertes'), 'filter', new JsFn(function($__this, $x = null) use ($self, $f) {
return (js_truthy($__t0 = js_call($self, 'in_', $f, js_get($x, 'date'))) ? js_ge(js_call(js_get($f, 'sites'), 'indexOf', js_get($x, 'site_id')), 0) : $__t0);
})), 'sort', new JsFn(function($__this, $a = null, $b = null) {
return (js_lt(js_cf('String', js_get($a, 'date')), js_cf('String', js_get($b, 'date'))) ? (-1) : 1);
})), 'map', new JsFn(function($__this, $x = null) use ($prods, $f, $recs, $money) {
$pr = (js_truthy($__t0 = js_get($prods, js_get($x, 'produit_id'))) ? $__t0 : js_obj([]));
return js_call(js_call(js_arr([js_call(js_cf('String', js_get($x, 'date')), 'slice', 0, 10), (js_truthy($__t1 = js_get(js_get($f, 'names'), js_get($x, 'site_id'))) ? $__t1 : js_get($x, 'site_id')), (js_truthy(js_get($x, 'recette_id')) ? js_add('Plat : ', (js_truthy($__t2 = js_get($recs, js_get($x, 'recette_id'))) ? $__t2 : js_get($x, 'recette_id'))) : (js_truthy($__t3 = js_get($pr, 'designation')) ? $__t3 : js_get($x, 'produit_id'))), (js_truthy(js_get($x, 'recette_id')) ? 'portion(s)' : (js_truthy($__t4 = js_get($pr, 'unite')) ? $__t4 : '')), js_cf('Number', js_get($x, 'quantite')), (js_truthy($__t5 = js_get($GLOBALS['PERTE_MOTIFS_'], js_get($x, 'motif'))) ? $__t5 : js_get($x, 'motif')), (js_truthy($__t6 = js_get($x, 'commentaire')) ? $__t6 : '')]), 'concat', (js_truthy($money) ? js_arr([js_cf('Number', (js_truthy($__t7 = js_get($x, 'montant')) ? $__t7 : 0))]) : js_arr([]))), 'concat', js_arr([js_cf('userName_', js_get($f, 'users'), js_get($x, 'saisi_par'))]));
}));
$cols = js_call(js_arr([js_obj(['h' => 'Date', 't' => 'date']), js_obj(['h' => 'Site', 't' => 'gras']), js_obj(['h' => 'Produit']), js_obj(['h' => 'Unité']), js_obj(['h' => 'Quantité', 't' => 'qty']), js_obj(['h' => 'Motif']), js_obj(['h' => 'Commentaire'])]), 'concat', (js_truthy($money) ? js_arr([js_obj(['h' => 'Valeur', 't' => 'money'])]) : js_arr([])), js_arr([js_obj(['h' => 'Saisi par'])]));
return js_obj(['cols' => $cols, 'rows' => $rows, 'totaux' => ((js_truthy($money) && js_truthy(js_len($rows))) ? js_arr([js_arr(['', 'TOTAL', '', '', '', '', '', js_call($__this, 'sum_', $rows, 7), ''])]) : js_arr([]))]);
}), 'r_prj' => new JsFn(function($__this, $s = null, $f = null) {
$days = js_arr([]);
for ($d = js_get($f, 'du'), $n = 0; (js_le($d, js_get($f, 'au')) && js_lt($n, 93)); ($d = js_cf('addDaysStr_', $d, 1)), ($n++)) {
js_call($days, 'push', $d);
}
$rows = js_arr([]);
js_call(js_get($f, 'sites'), 'forEach', new JsFn(function($__this, $sid = null) use ($days, $rows) {
$site = js_call($GLOBALS['Db_'], 'find', 'Sites', new JsFn(function($__this, $x = null) use ($sid) {
return js_seq(js_get($x, 'site_id'), $sid);
}));
if (!js_truthy($site)) {
return null;
}
$obj = js_cf('objectifSite_', $site);
js_call($days, 'forEach', new JsFn(function($__this, $d = null) use ($sid, $rows, $site, $obj) {
$h = js_cf('hommeJour_', $sid, $d, $d);
if (!js_truthy(js_get($h, 'hj'))) {
return null;
}
$c = js_cf('movementsValByType_', $sid, $d, $d, js_arr(['SORTIE_CONSO']));
$conso = js_cf('round2_', js_add(js_get($c, 'denrees'), js_get($c, 'boissons')));
$prj = js_cf('round2_', js_div($conso, js_get($h, 'hj')));
js_call($rows, 'push', js_arr([$d, js_get($site, 'nom'), js_get($h, 'hj'), $conso, $prj, (js_truthy($__t0 = $obj) ? $__t0 : ''), (js_truthy($obj) ? (js_gt($prj, $obj) ? 'Dépassé' : 'Dans l\'objectif') : '—')]));
}));
}));
$cols = js_arr([js_obj(['h' => 'Date', 't' => 'date']), js_obj(['h' => 'Site', 't' => 'gras']), js_obj(['h' => 'Homme/jour', 't' => 'qty']), js_obj(['h' => 'Consommation', 't' => 'money']), js_obj(['h' => 'PRJ', 't' => 'money']), js_obj(['h' => 'Objectif', 't' => 'money']), js_obj(['h' => 'Situation'])]);
if ((!js_truthy(js_get($f, 'showPrix')) && !js_truthy(js_get($f, 'finance')))) {
return js_obj(['cols' => js_arr([js_obj(['h' => 'Information'])]), 'rows' => js_arr([js_arr(['Ce rapport valorise des coûts : il demande le droit « Voir les prix d\'achat ».'])]), 'totaux' => js_arr([])]);
}
$hj = js_call($__this, 'sum_', $rows, 2);
$cs = js_call($__this, 'sum_', $rows, 3);
return js_obj(['cols' => $cols, 'rows' => $rows, 'totaux' => (js_truthy(js_len($rows)) ? js_arr([js_arr(['', 'TOTAL / PRJ moyen', $hj, $cs, (js_gt($hj, 0) ? js_cf('round2_', js_div($cs, $hj)) : ''), '', ''])]) : js_arr([]))]);
}), 'r_ecarts' => new JsFn(function($__this, $s = null, $f = null) {
if (!(js_truthy(js_get($f, 'showPrix')) || js_truthy(js_get($f, 'finance')))) {
return js_obj(['cols' => js_arr([js_obj(['h' => 'Information'])]), 'rows' => js_arr([js_arr(['Ce rapport valorise des écarts : il demande le droit « Voir les prix d\'achat ».'])]), 'totaux' => js_arr([])]);
}
$e = js_call($GLOBALS['Previsions_'], 'ecarts', $s, js_obj(['site_id' => (js_seq(js_len(js_get($f, 'sites')), 1) ? js_get(js_get($f, 'sites'), 0) : 'ALL'), 'du' => js_get($f, 'du'), 'au' => js_get($f, 'au'), 'start' => js_get($f, 'du'), 'end' => js_get($f, 'au')]));
$rows = js_call((js_truthy($__t0 = js_get($e, 'produits')) ? $__t0 : js_arr([])), 'map', new JsFn(function($__this, $x = null) {
return js_arr([js_get($x, 'designation'), js_get($x, 'unite'), js_cf('Number', js_get($x, 'theo')), js_cf('Number', js_get($x, 'reel')), js_cf('Number', js_get($x, 'ecart')), js_cf('Number', js_get($x, 'ecart_pct')), js_cf('Number', (js_truthy($__t0 = js_get($x, 'valeur_ecart')) ? $__t0 : 0))]);
}));
return js_obj(['cols' => js_arr([js_obj(['h' => 'Produit', 't' => 'gras']), js_obj(['h' => 'Unité']), js_obj(['h' => 'Théorique', 't' => 'qty']), js_obj(['h' => 'Réel', 't' => 'qty']), js_obj(['h' => 'Écart', 't' => 'qty']), js_obj(['h' => 'Écart %', 't' => 'qty']), js_obj(['h' => 'Valeur de l\'écart', 't' => 'money'])]), 'rows' => $rows, 'totaux' => (js_truthy(js_len($rows)) ? js_arr([js_arr(['TOTAL', '', '', '', '', '', js_call($__this, 'sum_', $rows, 6)])]) : js_arr([]))]);
}), 'r_commandes' => new JsFn(function($__this, $s = null, $f = null) {
$self = $__this;
$n = js_obj([]);
js_call(js_call($GLOBALS['Db_'], 'all', 'Commandes_Lignes'), 'forEach', new JsFn(function($__this, $l = null) use ($n) {
js_set($n, js_get($l, 'commande_id'), js_add((js_truthy($__t0 = js_get($n, js_get($l, 'commande_id'))) ? $__t0 : 0), 1));
}));
$ST = js_obj(['EN_ATTENTE' => 'En attente', 'VALIDEE' => 'Validée', 'EN_COURS' => 'En cours (achat en attente)', 'REJETEE' => 'Rejetée', 'EXPEDIEE' => 'Expédiée', 'CLOTUREE' => 'Clôturée']);
$rows = js_call(js_call(js_call(js_call($GLOBALS['Db_'], 'all', 'Commandes'), 'filter', new JsFn(function($__this, $c = null) use ($self, $f) {
return (js_truthy($__t0 = js_call($self, 'in_', $f, js_get($c, 'date'))) ? js_ge(js_call(js_get($f, 'sites'), 'indexOf', js_get($c, 'site_id')), 0) : $__t0);
})), 'sort', new JsFn(function($__this, $a = null, $b = null) {
return (js_lt(js_cf('String', js_get($a, 'date')), js_cf('String', js_get($b, 'date'))) ? (-1) : 1);
})), 'map', new JsFn(function($__this, $c = null) use ($f, $ST, $n) {
js_call(js_get($f, 'refs'), 'push', js_add('commande:', js_get($c, 'commande_id')));
return js_arr([js_call(js_cf('String', js_get($c, 'date')), 'slice', 0, 10), (js_truthy($__t0 = js_get(js_get($f, 'names'), js_get($c, 'site_id'))) ? $__t0 : js_get($c, 'site_id')), js_get($c, 'numero'), (js_truthy($__t1 = js_get($ST, js_get($c, 'statut'))) ? $__t1 : js_get($c, 'statut')), (js_truthy($__t2 = js_get($n, js_get($c, 'commande_id'))) ? $__t2 : 0), js_cf('userName_', js_get($f, 'users'), js_get($c, 'demandeur_id')), js_cf('userName_', js_get($f, 'users'), js_get($c, 'valide_par'))]);
}));
return js_obj(['cols' => js_arr([js_obj(['h' => 'Date', 't' => 'date']), js_obj(['h' => 'Site', 't' => 'gras']), js_obj(['h' => 'Commande n°']), js_obj(['h' => 'Statut']), js_obj(['h' => 'Produits', 't' => 'int']), js_obj(['h' => 'Demandeur']), js_obj(['h' => 'Validée par'])]), 'rows' => $rows, 'totaux' => js_arr([])]);
}), 'r_receptions' => new JsFn(function($__this, $s = null, $f = null) {
$self = $__this;
$bls = js_obj([]);
js_call(js_call($GLOBALS['Db_'], 'all', 'Livraisons'), 'forEach', new JsFn(function($__this, $b = null) use ($bls) {
js_set($bls, js_get($b, 'bl_id'), $b);
}));
$nb = js_obj([]);
$ecart = js_obj([]);
js_call(js_call($GLOBALS['Db_'], 'all', 'Receptions_Lignes'), 'forEach', new JsFn(function($__this, $l = null) use ($nb, $ecart) {
js_set($nb, js_get($l, 'reception_id'), js_add((js_truthy($__t0 = js_get($nb, js_get($l, 'reception_id'))) ? $__t0 : 0), 1));
if (!js_seq(js_cf('Number', js_get($l, 'qte_livree')), js_cf('Number', js_get($l, 'qte_conforme')))) {
js_set($ecart, js_get($l, 'reception_id'), js_add((js_truthy($__t1 = js_get($ecart, js_get($l, 'reception_id'))) ? $__t1 : 0), 1));
}
}));
$rows = js_call(js_call(js_call(js_call($GLOBALS['Db_'], 'all', 'Receptions'), 'filter', new JsFn(function($__this, $r = null) use ($self, $f) {
return (js_truthy($__t0 = js_call($self, 'in_', $f, js_get($r, 'date'))) ? js_ge(js_call(js_get($f, 'sites'), 'indexOf', js_get($r, 'site_id')), 0) : $__t0);
})), 'sort', new JsFn(function($__this, $a = null, $b = null) {
return (js_lt(js_cf('String', js_get($a, 'date')), js_cf('String', js_get($b, 'date'))) ? (-1) : 1);
})), 'map', new JsFn(function($__this, $r = null) use ($f, $bls, $nb, $ecart) {
js_call(js_get($f, 'refs'), 'push', js_add('reception:', js_get($r, 'reception_id')));
return js_arr([js_call(js_cf('String', js_get($r, 'date')), 'slice', 0, 10), (js_truthy($__t0 = js_get(js_get($f, 'names'), js_get($r, 'site_id'))) ? $__t0 : js_get($r, 'site_id')), (js_truthy($__t1 = js_get((js_truthy($__t2 = js_get($bls, js_get($r, 'bl_id'))) ? $__t2 : js_obj([])), 'numero')) ? $__t1 : ''), js_cf('userName_', js_get($f, 'users'), js_get($r, 'receptionnaire_id')), (js_seq(js_get($r, 'statut'), 'CONFORME') ? 'Conforme' : 'Écart signalé'), (js_truthy($__t3 = js_get($nb, js_get($r, 'reception_id'))) ? $__t3 : 0), (js_truthy($__t4 = js_get($ecart, js_get($r, 'reception_id'))) ? $__t4 : 0), (js_truthy($__t5 = js_get($r, 'commentaire')) ? $__t5 : '')]);
}));
return js_obj(['cols' => js_arr([js_obj(['h' => 'Date', 't' => 'date']), js_obj(['h' => 'Site', 't' => 'gras']), js_obj(['h' => 'Bon de livraison']), js_obj(['h' => 'Réceptionné par']), js_obj(['h' => 'Statut']), js_obj(['h' => 'Produits', 't' => 'int']), js_obj(['h' => 'Avec écart', 't' => 'int']), js_obj(['h' => 'Commentaire'])]), 'rows' => $rows, 'totaux' => (js_truthy(js_len($rows)) ? js_arr([js_arr(['', 'TOTAL', '', '', '', js_call($__this, 'sum_', $rows, 5), js_call($__this, 'sum_', $rows, 6), ''])]) : js_arr([]))]);
}), 'r_inventaires' => new JsFn(function($__this, $s = null, $f = null) {
$self = $__this;
$cats = js_obj([]);
js_call(js_call($GLOBALS['Db_'], 'all', 'Categories'), 'forEach', new JsFn(function($__this, $c = null) use ($cats) {
js_set($cats, js_get($c, 'categorie_id'), js_get($c, 'libelle'));
}));
$ST = js_obj(['SOUMIS' => 'Soumis', 'VALIDE' => 'Validé', 'REJETE' => 'Rejeté']);
$money = (js_truthy($__t0 = js_get($f, 'showPrix')) ? $__t0 : js_get($f, 'finance'));
$rows = js_call(js_call(js_call(js_call($GLOBALS['Db_'], 'all', 'Inventaires'), 'filter', new JsFn(function($__this, $i = null) use ($self, $f) {
return (js_truthy($__t0 = js_call($self, 'in_', $f, js_get($i, 'date'))) ? js_ge(js_call(js_get($f, 'sites'), 'indexOf', js_get($i, 'site_id')), 0) : $__t0);
})), 'sort', new JsFn(function($__this, $a = null, $b = null) {
return (js_lt(js_cf('String', js_get($a, 'date')), js_cf('String', js_get($b, 'date'))) ? (-1) : 1);
})), 'map', new JsFn(function($__this, $i = null) use ($f, $cats, $ST, $money) {
js_call(js_get($f, 'refs'), 'push', js_add('inventaire:', js_get($i, 'inventaire_id')));
return js_call(js_arr([js_call(js_cf('String', js_get($i, 'date')), 'slice', 0, 10), (js_truthy($__t0 = js_get(js_get($f, 'names'), js_get($i, 'site_id'))) ? $__t0 : js_get($i, 'site_id')), (js_truthy($__t1 = js_get($cats, js_get($i, 'categorie_id'))) ? $__t1 : js_get($i, 'categorie_id')), (js_truthy($__t2 = js_get($ST, js_get($i, 'statut'))) ? $__t2 : js_get($i, 'statut')), js_cf('userName_', js_get($f, 'users'), js_get($i, 'valide_par'))]), 'concat', (js_truthy($money) ? js_arr([js_cf('Number', (js_truthy($__t3 = js_get($i, 'total')) ? $__t3 : 0))]) : js_arr([])));
}));
return js_obj(['cols' => js_call(js_arr([js_obj(['h' => 'Date', 't' => 'date']), js_obj(['h' => 'Site', 't' => 'gras']), js_obj(['h' => 'Famille']), js_obj(['h' => 'Statut']), js_obj(['h' => 'Validé par'])]), 'concat', (js_truthy($money) ? js_arr([js_obj(['h' => 'Valeur des écarts', 't' => 'money'])]) : js_arr([]))), 'rows' => $rows, 'totaux' => ((js_truthy($money) && js_truthy(js_len($rows))) ? js_arr([js_arr(['', 'TOTAL', '', '', '', js_call($__this, 'sum_', $rows, 5)])]) : js_arr([]))]);
}), 'r_stock' => new JsFn(function($__this, $s = null, $f = null) {
$g = (js_truthy(js_get($f, 'central')) ? js_call($GLOBALS['Magasin_'], 'global', $s) : null);
if (js_truthy($g)) {
$rows = js_call(js_get($g, 'produits'), 'map', new JsFn(function($__this, $p = null) use ($g) {
return js_call(js_arr([js_get($p, 'code'), js_get($p, 'designation'), js_get($p, 'categorie'), js_get($p, 'unite')]), 'concat', js_get($p, 'quantites'), js_arr([js_get($p, 'total')]), (js_truthy(js_get($g, 'showPrix')) ? js_arr([js_get($p, 'valeur')]) : js_arr([])));
}));
$cols = js_call(js_arr([js_obj(['h' => 'Code']), js_obj(['h' => 'Produit', 't' => 'gras']), js_obj(['h' => 'Famille']), js_obj(['h' => 'Unité'])]), 'concat', js_call(js_get($g, 'lieux'), 'map', new JsFn(function($__this, $l = null) {
return js_obj(['h' => js_get($l, 'nom'), 't' => 'qty']);
})), js_arr([js_obj(['h' => 'Total', 't' => 'qty'])]), (js_truthy(js_get($g, 'showPrix')) ? js_arr([js_obj(['h' => 'Valeur', 't' => 'money'])]) : js_arr([])));
$tot = js_call(js_new('Array', [js_len($cols)]), 'fill', '');
js_set($tot, 1, 'VALEUR GLOBALE');
if (js_truthy(js_get($g, 'showPrix'))) {
js_set($tot, js_sub(js_len($cols), 1), js_get($g, 'valeur_globale'));
}
return js_obj(['cols' => $cols, 'rows' => $rows, 'totaux' => ((js_truthy(js_get($g, 'showPrix')) && js_truthy(js_len($rows))) ? js_arr([$tot]) : js_arr([]))]);
}
$prods = js_call($GLOBALS['Db_'], 'all', 'Catalogue_Produits');
$cats = js_obj([]);
js_call(js_call($GLOBALS['Db_'], 'all', 'Categories'), 'forEach', new JsFn(function($__this, $c = null) use ($cats) {
js_set($cats, js_get($c, 'categorie_id'), js_get($c, 'libelle'));
}));
$pos = js_call($GLOBALS['Stock_'], 'positions');
$rows = js_arr([]);
js_call(js_get($f, 'sites'), 'forEach', new JsFn(function($__this, $sid = null) use ($pos, $prods, $cats, $f, &$rows) {
js_call(js_call($GLOBALS['Magasin_'], 'lignes_', (js_truthy($__t0 = js_get($pos, js_add('SITE|', $sid))) ? $__t0 : js_obj([])), $prods, $cats, js_get($f, 'showPrix')), 'forEach', new JsFn(function($__this, $l = null) use (&$rows, $f, $sid) {
js_call($rows, 'push', js_call(js_arr([(js_truthy($__t0 = js_get(js_get($f, 'names'), $sid)) ? $__t0 : $sid), js_get($l, 'code'), js_get($l, 'designation'), js_get($l, 'categorie'), js_get($l, 'unite'), js_get($l, 'quantite')]), 'concat', (js_truthy(js_get($f, 'showPrix')) ? js_arr([js_get($l, 'valeur')]) : js_arr([]))));
}));
}));
return js_obj(['cols' => js_call(js_arr([js_obj(['h' => 'Site', 't' => 'gras']), js_obj(['h' => 'Code']), js_obj(['h' => 'Produit']), js_obj(['h' => 'Famille']), js_obj(['h' => 'Unité']), js_obj(['h' => 'Quantité', 't' => 'qty'])]), 'concat', (js_truthy(js_get($f, 'showPrix')) ? js_arr([js_obj(['h' => 'Valeur', 't' => 'money'])]) : js_arr([]))), 'rows' => $rows, 'totaux' => js_arr([])]);
}), 'r_mouvements' => new JsFn(function($__this, $s = null, $f = null) {
$c = js_call($GLOBALS['Dashboard_'], 'mouvements_', $s, js_obj(['start' => js_get($f, 'du'), 'end' => js_get($f, 'au'), 'site_id' => (js_seq(js_len(js_get($f, 'sites')), 1) ? js_get(js_get($f, 'sites'), 0) : '')]));
$TYPES = js_obj(['ACHAT' => 'Achat (Magasin Central)', 'ACHAT_LOCAL' => 'Achat local', 'ANNULATION_ACHAT' => 'Annulation d\'achat', 'SORTIE_DISPATCH' => 'Expédition vers un site', 'RECEPTION' => 'Réception sur site', 'SORTIE_CONSO' => 'Consommation (sortie par repas)', 'CESSION_SORTIE' => 'Cession sortante', 'CESSION_ENTREE' => 'Cession entrante', 'AJUSTEMENT_INVENTAIRE' => 'Ajustement d\'inventaire']);
$money = js_get($f, 'showPrix');
$rows = js_call(js_call(js_get($c, 'rows'), 'map', new JsFn(function($__this, $m = null) use ($c, $TYPES, $money) {
$pr = (js_truthy($__t0 = js_get(js_get($c, 'prods'), js_get($m, 'produit_id'))) ? $__t0 : js_obj([]));
return js_call(js_arr([js_call(js_cf('String', js_get($m, 'date')), 'slice', 0, 10), (js_seq(js_get($m, 'lieu_type'), 'SITE') ? (js_truthy($__t1 = js_get(js_get($c, 'siteNames'), js_get($m, 'site_id'))) ? $__t1 : js_get($m, 'site_id')) : 'Magasin Central'), (js_truthy($__t2 = js_get($pr, 'designation')) ? $__t2 : js_get($m, 'produit_id')), (js_truthy($__t3 = js_get($pr, 'unite')) ? $__t3 : ''), (js_truthy($__t4 = js_get($TYPES, js_get($m, 'type_mvt'))) ? $__t4 : js_get($m, 'type_mvt')), js_cf('Number', js_get($m, 'quantite'))]), 'concat', (js_truthy($money) ? js_arr([js_cf('Number', (js_truthy($__t5 = js_get($m, 'montant')) ? $__t5 : 0))]) : js_arr([])));
})), 'sort', new JsFn(function($__this, $a = null, $b = null) {
return (js_lt(js_get($a, 0), js_get($b, 0)) ? (-1) : (js_gt(js_get($a, 0), js_get($b, 0)) ? 1 : 0));
}));
return js_obj(['cols' => js_call(js_arr([js_obj(['h' => 'Date', 't' => 'date']), js_obj(['h' => 'Lieu', 't' => 'gras']), js_obj(['h' => 'Produit']), js_obj(['h' => 'Unité']), js_obj(['h' => 'Type de mouvement']), js_obj(['h' => 'Quantité', 't' => 'qty'])]), 'concat', (js_truthy($money) ? js_arr([js_obj(['h' => 'Montant', 't' => 'money'])]) : js_arr([]))), 'rows' => $rows, 'totaux' => ((js_truthy($money) && js_truthy(js_len($rows))) ? js_arr([js_arr(['', 'TOTAL', '', '', '', '', js_call($__this, 'sum_', $rows, 6)])]) : js_arr([]))]);
}), 'r_achats' => new JsFn(function($__this, $s = null, $f = null) {
$self = $__this;
$four = js_obj([]);
js_call(js_call($GLOBALS['Db_'], 'all', 'Fournisseurs'), 'forEach', new JsFn(function($__this, $x = null) use ($four) {
js_set($four, js_get($x, 'fournisseur_id'), js_get($x, 'nom'));
}));
$ST = js_obj(['A_TERME' => 'À terme', 'PARTIEL' => 'Paiement partiel', 'PAYE' => 'Payé', 'ANNULE' => 'Annulé']);
$money = (js_truthy($__t0 = js_get($f, 'showPrix')) ? $__t0 : js_get($f, 'finance'));
$rows = js_call(js_call(js_call(js_call($GLOBALS['Db_'], 'all', 'Achats'), 'filter', new JsFn(function($__this, $a = null) use ($self, $f, $s) {
return (js_truthy($__t0 = (js_truthy($__t1 = js_call($self, 'in_', $f, js_get($a, 'date'))) ? js_call($GLOBALS['Achats_'], 'visible_', $s, $a) : $__t1)) ? (js_seq(js_get($a, 'type_achat'), 'CENTRAL') ? true : js_ge(js_call(js_get($f, 'sites'), 'indexOf', js_get($a, 'site_id')), 0)) : $__t0);
})), 'sort', new JsFn(function($__this, $a = null, $b = null) {
return (js_lt(js_cf('String', js_get($a, 'date')), js_cf('String', js_get($b, 'date'))) ? (-1) : 1);
})), 'map', new JsFn(function($__this, $a = null) use ($f, $four, $ST, $money) {
js_call(js_get($f, 'refs'), 'push', js_add('achat:', js_get($a, 'achat_id')));
return js_call(js_arr([js_call(js_cf('String', js_get($a, 'date')), 'slice', 0, 10), (js_truthy($__t0 = js_get($four, js_get($a, 'fournisseur_id'))) ? $__t0 : ''), (js_truthy($__t1 = js_get($a, 'num_document')) ? $__t1 : ''), (js_seq(js_get($a, 'type_achat'), 'CENTRAL') ? 'Magasin Central' : js_add('Achat local · ', (js_truthy($__t2 = js_get(js_get($f, 'names'), js_get($a, 'site_id'))) ? $__t2 : js_get($a, 'site_id')))), (js_truthy($__t3 = js_get($ST, js_get($a, 'statut_reglement'))) ? $__t3 : js_get($a, 'statut_reglement'))]), 'concat', (js_truthy($money) ? js_arr([js_cf('Number', (js_truthy($__t4 = js_get($a, 'total')) ? $__t4 : 0))]) : js_arr([])));
}));
return js_obj(['cols' => js_call(js_arr([js_obj(['h' => 'Date', 't' => 'date']), js_obj(['h' => 'Fournisseur', 't' => 'gras']), js_obj(['h' => 'N° document']), js_obj(['h' => 'Destination']), js_obj(['h' => 'Règlement'])]), 'concat', (js_truthy($money) ? js_arr([js_obj(['h' => 'Total', 't' => 'money'])]) : js_arr([]))), 'rows' => $rows, 'totaux' => ((js_truthy($money) && js_truthy(js_len($rows))) ? js_arr([js_arr(['', 'TOTAL', '', '', '', js_call($__this, 'sum_', $rows, 5)])]) : js_arr([]))]);
}), 'r_bons_commande' => new JsFn(function($__this, $s = null, $f = null) {
$self = $__this;
$four = js_obj([]);
js_call(js_call($GLOBALS['Db_'], 'all', 'Fournisseurs'), 'forEach', new JsFn(function($__this, $x = null) use ($four) {
js_set($four, js_get($x, 'fournisseur_id'), js_get($x, 'nom'));
}));
$lg = js_obj([]);
js_call(js_call($GLOBALS['Db_'], 'all', 'Bons_Commande_Lignes'), 'forEach', new JsFn(function($__this, $l = null) use ($lg) {
js_set($lg, js_get($l, 'bc_id'), js_add((js_truthy($__t0 = js_get($lg, js_get($l, 'bc_id'))) ? $__t0 : 0), js_mul(js_cf('Number', (js_truthy($__t1 = js_get($l, 'quantite')) ? $__t1 : 0)), js_cf('Number', (js_truthy($__t2 = js_get($l, 'prix_unitaire')) ? $__t2 : 0)))));
}));
$rows = js_call(js_call(js_call(js_call($GLOBALS['Db_'], 'all', 'Bons_Commande'), 'filter', new JsFn(function($__this, $b = null) use ($self, $f) {
return js_call($self, 'in_', $f, js_get($b, 'date'));
})), 'sort', new JsFn(function($__this, $a = null, $b = null) {
return (js_lt(js_cf('String', js_get($a, 'date')), js_cf('String', js_get($b, 'date'))) ? (-1) : 1);
})), 'map', new JsFn(function($__this, $b = null) use ($f, $four, $lg) {
js_call(js_get($f, 'refs'), 'push', js_add('bon_commande:', js_get($b, 'bc_id')));
return js_arr([js_call(js_cf('String', js_get($b, 'date')), 'slice', 0, 10), js_get($b, 'numero'), (js_truthy($__t0 = js_get($four, js_get($b, 'fournisseur_id'))) ? $__t0 : ''), (js_truthy($__t1 = js_get($GLOBALS['BC_ETAPES_'], js_get($b, 'statut'))) ? $__t1 : js_get($b, 'statut')), js_cf('round2_', (js_truthy($__t2 = js_get($lg, js_get($b, 'bc_id'))) ? $__t2 : 0)), js_cf('userName_', js_get($f, 'users'), js_get($b, 'valide_ops_par')), js_cf('userName_', js_get($f, 'users'), js_get($b, 'approuve_gerant_par'))]);
}));
return js_obj(['cols' => js_arr([js_obj(['h' => 'Date', 't' => 'date']), js_obj(['h' => 'Bon n°', 't' => 'gras']), js_obj(['h' => 'Fournisseur']), js_obj(['h' => 'Étape']), js_obj(['h' => 'Montant', 't' => 'money']), js_obj(['h' => 'Validé (cellule opération)']), js_obj(['h' => 'Approuvé (Gérant)'])]), 'rows' => $rows, 'totaux' => (js_truthy(js_len($rows)) ? js_arr([js_arr(['', 'TOTAL', '', '', js_call($__this, 'sum_', $rows, 4), '', ''])]) : js_arr([]))]);
}), 'r_caisse_demandes' => new JsFn(function($__this, $s = null, $f = null) {
$self = $__this;
$users = js_get($f, 'users');
$deps = js_call($GLOBALS['Db_'], 'all', 'Caisse_Depenses');
$rows = js_arr([]);
js_call(js_call(js_call(js_call($GLOBALS['Db_'], 'all', 'Caisse_Demandes'), 'filter', new JsFn(function($__this, $d = null) use ($self, $f) {
return (js_truthy($__t0 = js_call($self, 'in_', $f, js_get($d, 'date'))) ? js_ge(js_call(js_get($f, 'sites'), 'indexOf', js_get($d, 'site_id')), 0) : $__t0);
})), 'sort', new JsFn(function($__this, $a = null, $b = null) {
return (js_lt(js_cf('String', js_get($a, 'numero')), js_cf('String', js_get($b, 'numero'))) ? (-1) : 1);
})), 'forEach', new JsFn(function($__this, $d = null) use ($f, $deps, $rows, $users) {
js_call(js_get($f, 'refs'), 'push', js_add('caisse:', js_get($d, 'caisse_id')));
$c = js_call($GLOBALS['Caisse_'], 'calc_', $d, $deps);
js_call($rows, 'push', js_arr([js_call(js_cf('String', js_get($d, 'date')), 'slice', 0, 10), (js_truthy($__t0 = js_get(js_get($f, 'names'), js_get($d, 'site_id'))) ? $__t0 : js_get($d, 'site_id')), js_get($d, 'numero'), (js_truthy($__t1 = js_get($GLOBALS['CAISSE_STATUTS_'], js_get($d, 'statut'))) ? $__t1 : js_get($d, 'statut')), js_cf('Number', (js_truthy($__t2 = js_get($d, 'montant_demande')) ? $__t2 : 0)), (js_seq(js_get($d, 'montant_valide'), '') ? '' : js_cf('Number', js_get($d, 'montant_valide'))), js_get($c, 'verse'), js_get($c, 'depense'), js_get($c, 'reste'), js_get($c, 'restitue'), js_add(js_get($d, 'demandeur_nom'), (js_truthy(js_get($d, 'demandeur_poste')) ? js_add(js_add(' (', js_get($d, 'demandeur_poste')), ')') : '')), js_cf('userName_', $users, js_get($d, 'valide_par')), js_cf('userName_', $users, js_get($d, 'verse_par')), (js_truthy(js_get($d, 'date_versement')) ? js_call(js_cf('String', js_get($d, 'date_versement')), 'slice', 0, 10) : ''), js_get($d, 'motif')]));
}));
$cols = js_arr([js_obj(['h' => 'Date', 't' => 'date']), js_obj(['h' => 'Site', 't' => 'gras']), js_obj(['h' => 'Demande n°']), js_obj(['h' => 'Statut']), js_obj(['h' => 'Demandé', 't' => 'money']), js_obj(['h' => 'Validé', 't' => 'money']), js_obj(['h' => 'Versé', 't' => 'money']), js_obj(['h' => 'Dépensé', 't' => 'money']), js_obj(['h' => 'Reste en caisse', 't' => 'money']), js_obj(['h' => 'Reliquat rendu', 't' => 'money']), js_obj(['h' => 'Demandeur']), js_obj(['h' => 'Validé par']), js_obj(['h' => 'Versé par']), js_obj(['h' => 'Versé le', 't' => 'date']), js_obj(['h' => 'Motif'])]);
return js_obj(['cols' => $cols, 'rows' => $rows, 'totaux' => (js_truthy(js_len($rows)) ? js_arr([js_arr(['', 'TOTAL', '', '', js_call($__this, 'sum_', $rows, 4), js_call($__this, 'sum_', $rows, 5), js_call($__this, 'sum_', $rows, 6), js_call($__this, 'sum_', $rows, 7), js_call($__this, 'sum_', $rows, 8), js_call($__this, 'sum_', $rows, 9), '', '', '', '', ''])]) : js_arr([]))]);
}), 'r_caisse_depenses' => new JsFn(function($__this, $s = null, $f = null) {
$self = $__this;
$num = js_obj([]);
js_call(js_call($GLOBALS['Db_'], 'all', 'Caisse_Demandes'), 'forEach', new JsFn(function($__this, $d = null) use ($num) {
js_set($num, js_get($d, 'caisse_id'), js_get($d, 'numero'));
}));
$rows = js_call(js_call(js_call(js_call($GLOBALS['Db_'], 'all', 'Caisse_Depenses'), 'filter', new JsFn(function($__this, $x = null) use ($self, $f) {
return (js_truthy($__t0 = js_call($self, 'in_', $f, js_get($x, 'date'))) ? js_ge(js_call(js_get($f, 'sites'), 'indexOf', js_get($x, 'site_id')), 0) : $__t0);
})), 'sort', new JsFn(function($__this, $a = null, $b = null) {
return (js_lt(js_cf('String', js_get($a, 'date')), js_cf('String', js_get($b, 'date'))) ? (-1) : 1);
})), 'map', new JsFn(function($__this, $x = null) use ($f, $num) {
js_call(js_get($f, 'refs'), 'push', js_add('caisse:', js_get($x, 'caisse_id')));
return js_arr([js_call(js_cf('String', js_get($x, 'date')), 'slice', 0, 10), (js_truthy($__t0 = js_get(js_get($f, 'names'), js_get($x, 'site_id'))) ? $__t0 : js_get($x, 'site_id')), (js_truthy($__t1 = js_get($num, js_get($x, 'caisse_id'))) ? $__t1 : ''), js_get($x, 'fournisseur_nom'), (js_truthy($__t2 = js_get($x, 'num_piece')) ? $__t2 : ''), js_get($x, 'resume'), (js_seq(js_get($x, 'statut'), 'ANNULE') ? 'Annulée' : 'Valide'), js_cf('Number', (js_truthy($__t3 = js_get($x, 'total')) ? $__t3 : 0)), js_cf('userName_', js_get($f, 'users'), js_get($x, 'saisi_par'))]);
}));
$ok = js_call($rows, 'filter', new JsFn(function($__this, $r = null) {
return js_seq(js_get($r, 6), 'Valide');
}));
return js_obj(['cols' => js_arr([js_obj(['h' => 'Date', 't' => 'date']), js_obj(['h' => 'Site', 't' => 'gras']), js_obj(['h' => 'Demande n°']), js_obj(['h' => 'Fournisseur']), js_obj(['h' => 'Pièce']), js_obj(['h' => 'Achats']), js_obj(['h' => 'Statut']), js_obj(['h' => 'Montant', 't' => 'money']), js_obj(['h' => 'Saisi par'])]), 'rows' => $rows, 'totaux' => (js_truthy(js_len($rows)) ? js_arr([js_arr(['', 'TOTAL (dépenses valides)', '', '', '', '', '', js_call($__this, 'sum_', $ok, 7), ''])]) : js_arr([]))]);
}), 'r_paiements' => new JsFn(function($__this, $s = null, $f = null) {
$self = $__this;
$four = js_obj([]);
js_call(js_call($GLOBALS['Db_'], 'all', 'Fournisseurs'), 'forEach', new JsFn(function($__this, $x = null) use ($four) {
js_set($four, js_get($x, 'fournisseur_id'), js_get($x, 'nom'));
}));
$regs = js_call($GLOBALS['Db_'], 'all', 'Reglements');
$rows = js_arr([]);
js_call(js_call(js_call(js_call($GLOBALS['Db_'], 'all', 'Achats'), 'filter', new JsFn(function($__this, $a = null) use ($self, $f, $s) {
return (js_truthy($__t0 = (js_truthy($__t1 = js_call($self, 'in_', $f, js_get($a, 'date'))) ? !js_seq(js_get($a, 'statut_reglement'), 'ANNULE') : $__t1)) ? js_call($GLOBALS['Achats_'], 'visible_', $s, $a) : $__t0);
})), 'sort', new JsFn(function($__this, $a = null, $b = null) {
return (js_lt(js_cf('String', js_get($a, 'date')), js_cf('String', js_get($b, 'date'))) ? (-1) : 1);
})), 'forEach', new JsFn(function($__this, $a = null) use ($f, $regs, $rows, $four) {
js_call(js_get($f, 'refs'), 'push', js_add('achat:', js_get($a, 'achat_id')));
$paye = js_call($GLOBALS['Achats_'], 'paid_', $regs, js_get($a, 'achat_id'));
$ech = (js_truthy($__t0 = js_get(js_call(js_call(js_call($regs, 'filter', new JsFn(function($__this, $r = null) use ($a) {
return (js_truthy($__t0 = js_seq(js_get($r, 'achat_id'), js_get($a, 'achat_id'))) ? js_seq(js_get($r, 'statut'), 'PREVU') : $__t0);
})), 'map', new JsFn(function($__this, $r = null) {
return js_call(js_cf('String', js_get($r, 'echeance')), 'slice', 0, 10);
})), 'sort'), 0)) ? $__t0 : '');
js_call($rows, 'push', js_arr([js_call(js_cf('String', js_get($a, 'date')), 'slice', 0, 10), (js_truthy($__t1 = js_get($four, js_get($a, 'fournisseur_id'))) ? $__t1 : ''), (js_truthy($__t2 = js_get($a, 'num_document')) ? $__t2 : ''), js_cf('Number', (js_truthy($__t3 = js_get($a, 'total')) ? $__t3 : 0)), js_cf('round2_', $paye), js_cf('round2_', js_sub(js_cf('Number', js_get($a, 'total')), $paye)), (js_gt(js_cf('round2_', js_sub(js_cf('Number', js_get($a, 'total')), $paye)), 0) ? $ech : '')]));
}));
return js_obj(['cols' => js_arr([js_obj(['h' => 'Date', 't' => 'date']), js_obj(['h' => 'Fournisseur', 't' => 'gras']), js_obj(['h' => 'N° document']), js_obj(['h' => 'Total', 't' => 'money']), js_obj(['h' => 'Payé', 't' => 'money']), js_obj(['h' => 'Reste à payer', 't' => 'money']), js_obj(['h' => 'Échéance', 't' => 'date'])]), 'rows' => $rows, 'totaux' => (js_truthy(js_len($rows)) ? js_arr([js_arr(['', 'TOTAL', '', js_call($__this, 'sum_', $rows, 3), js_call($__this, 'sum_', $rows, 4), js_call($__this, 'sum_', $rows, 5), ''])]) : js_arr([]))]);
})]);
}];
