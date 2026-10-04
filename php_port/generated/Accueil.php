<?php
// Fichier généré à partir de Accueil.gs par outils/php_transpile.cjs — ne pas modifier à la main.
return ['decl' => function () {
$GLOBALS['money_'] = new JsFn(function($__this, $v = null) {
$e = (js_truthy($__t0 = js_get(js_call($GLOBALS['Db_'], 'all', 'Entreprise'), 0)) ? $__t0 : js_obj([]));
$dev = (js_seq((js_truthy($__t1 = js_get($e, 'devise')) ? $__t1 : 'DZD'), 'DZD') ? 'DA' : js_get($e, 'devise'));
return js_add(js_add(js_call(js_call(js_cf('Number', (js_truthy($__t2 = $v) ? $__t2 : 0)), 'toFixed', 2), 'replace', js_regex('\\B(?=(\\d{3})+(?!\\d))', 'g'), ' '), ' '), $dev);
});
}, 'run' => function () {
$GLOBALS['ACCUEIL_HINTS_'] = js_obj(['OPS_COMMANDES' => 'commande(s) de site à traiter', 'DEMANDES_ACHAT' => 'demande(s) d\'achat à approuver', 'OPS_INVENTAIRES' => 'inventaire(s) à valider', 'PORTAIL_RECEPTIONS' => 'livraison(s) à réceptionner', 'BONS_COMMANDE' => 'bon(s) de commande à traiter', 'INCIDENTS' => 'incident(s) ou réclamation(s) à suivre', 'PAIEMENTS' => 'échéance(s) dépassée(s)', 'CAISSE' => 'demande(s) de caisse à traiter', 'RAPPORT_JOUR' => 'rapport(s) quotidien(s) à transmettre ou à consulter']);
$GLOBALS['Accueil_'] = js_obj(['vue' => new JsFn(function($__this, $s = null) {
return ((js_truthy(js_cf('hasRole_', $s, js_arr(['ADMIN', 'DAF']))) && js_truthy(js_call($GLOBALS['Auth_'], 'can_', $s, 'DASHBOARD', 'view'))) ? 'Dashboard_UI' : 'Accueil_UI');
}), 'souSeuil_' => new JsFn(function($__this, $bal = null, $prods = null) {
$n = 0;
$noms = js_arr([]);
js_call($prods, 'forEach', new JsFn(function($__this, $p = null) use ($bal, &$n, $noms) {
$seuil = js_cf('Number', js_get($p, 'seuil_alerte'));
if ((js_gt($seuil, 0) && js_le((js_truthy($__t0 = js_get($bal, js_get($p, 'produit_id'))) ? $__t0 : 0), $seuil))) {
($n++);
if (js_lt(js_len($noms), 3)) {
js_call($noms, 'push', js_get($p, 'designation'));
}
}
}));
return js_obj(['n' => $n, 'noms' => $noms]);
}), 'summary' => new JsFn(function($__this, $s = null) {
js_cf('ensureAttSheets_');
$sites = js_call(js_call($GLOBALS['Auth_'], 'visibleSites_', $s), 'filter', new JsFn(function($__this, $x = null) {
return js_cf('toBool_', js_get($x, 'actif'));
}));
$ids = js_call($sites, 'map', new JsFn(function($__this, $x = null) {
return js_get($x, 'site_id');
}));
$auj = js_cf('today_');
$hier = js_cf('addDaysStr_', $auj, (-1));
$mois = js_add(js_call($auj, 'slice', 0, 8), '01');
$central = !js_truthy(js_get($s, 'sites'));
$can = new JsFn(function($__this, $m = null) use ($s) {
return js_call($GLOBALS['Auth_'], 'can_', $s, $m, 'view');
});
$prix = (js_truthy($__t0 = js_callf($can, 'VOIR_PRIX_ACHAT')) ? $__t0 : js_callf($can, 'VOIR_FINANCES'));
$counts = js_call($GLOBALS['Notifications_'], 'counts', $s);
$attente = js_call(js_call(js_call($GLOBALS['Object'], 'keys', $counts), 'filter', new JsFn(function($__this, $k = null) use ($counts) {
return js_gt(js_get($counts, $k), 0);
})), 'map', new JsFn(function($__this, $k = null) use ($counts) {
return js_obj(['module' => $k, 'n' => js_get($counts, $k), 'texte' => (js_truthy($__t0 = js_get($GLOBALS['ACCUEIL_HINTS_'], $k)) ? $__t0 : '')]);
}));
$kpis = js_arr([]);
$alertes = js_arr([]);
$bases = js_arr([]);
$recents = js_arr([]);
$k = new JsFn(function($__this, $label = null, $valeur = null, $detail = null, $ton = null, $module = null) use ($kpis) {
js_call($kpis, 'push', js_obj(['label' => $label, 'valeur' => $valeur, 'detail' => (js_truthy($__t0 = $detail) ? $__t0 : ''), 'ton' => (js_truthy($__t1 = $ton) ? $__t1 : ''), 'module' => (js_truthy($__t2 = $module) ? $__t2 : '')]));
});
$prods = js_call(js_call($GLOBALS['Db_'], 'all', 'Catalogue_Produits'), 'filter', new JsFn(function($__this, $p = null) {
return js_cf('toBool_', js_get($p, 'actif'));
}));
$rj = js_call(js_call($GLOBALS['Db_'], 'all', 'Rapports_Jour'), 'filter', new JsFn(function($__this, $x = null) use ($ids, $hier) {
return (js_truthy($__t0 = js_ge(js_call($ids, 'indexOf', js_get($x, 'site_id')), 0)) ? js_seq(js_call(js_cf('String', js_get($x, 'date')), 'slice', 0, 10), $hier) : $__t0);
}));
$transmis = js_obj([]);
js_call($rj, 'forEach', new JsFn(function($__this, $x = null) use ($transmis) {
if (js_seq(js_get($x, 'statut'), 'TRANSMIS')) {
js_set($transmis, js_get($x, 'site_id'), true);
}
}));
$sansRapport = js_call($sites, 'filter', new JsFn(function($__this, $x = null) use ($transmis) {
return !js_truthy(js_get($transmis, js_get($x, 'site_id')));
}));
$incOuverts = js_call(js_call($GLOBALS['Db_'], 'all', 'Incidents'), 'filter', new JsFn(function($__this, $i = null) use ($ids) {
return (js_truthy($__t0 = js_ge(js_call($ids, 'indexOf', js_get($i, 'site_id')), 0)) ? !js_seq(js_get($i, 'statut'), 'CLOS') : $__t0);
}));
$incIds = js_obj([]);
js_call($incOuverts, 'forEach', new JsFn(function($__this, $i = null) use ($incIds) {
js_set($incIds, js_get($i, 'inc_id'), true);
}));
$retard = js_len(js_call(js_call($GLOBALS['Db_'], 'all', 'Incidents_Actions'), 'filter', new JsFn(function($__this, $a = null) use ($incIds, $auj) {
return (js_truthy($__t0 = (js_truthy($__t1 = (js_truthy($__t2 = js_get($incIds, js_get($a, 'inc_id'))) ? !js_seq(js_get($a, 'statut'), 'FAITE') : $__t2)) ? js_get($a, 'echeance') : $__t1)) ? js_lt(js_call(js_cf('String', js_get($a, 'echeance')), 'slice', 0, 10), $auj) : $__t0);
})));
$cmds = js_call(js_call($GLOBALS['Db_'], 'all', 'Commandes'), 'filter', new JsFn(function($__this, $c = null) use ($ids) {
return js_ge(js_call($ids, 'indexOf', js_get($c, 'site_id')), 0);
}));
$enCours = js_len(js_call($cmds, 'filter', new JsFn(function($__this, $c = null) {
return js_ge(js_call(js_arr(['EN_ATTENTE', 'VALIDEE', 'EN_COURS', 'EXPEDIEE']), 'indexOf', js_get($c, 'statut')), 0);
})));
$transit = js_len(js_call(js_call($GLOBALS['Db_'], 'all', 'Livraisons'), 'filter', new JsFn(function($__this, $b = null) use ($ids) {
return (js_truthy($__t0 = js_seq(js_get($b, 'statut'), 'EN_TRANSIT')) ? js_ge(js_call($ids, 'indexOf', js_get($b, 'site_id')), 0) : $__t0);
})));
js_call($sites, 'forEach', new JsFn(function($__this, $x = null) use ($hier, $bases, $can, $transmis, $incOuverts) {
$h = js_cf('hommeJour_', js_get($x, 'site_id'), $hier, $hier);
$c = js_cf('movementsValByType_', js_get($x, 'site_id'), $hier, $hier, js_arr(['SORTIE_CONSO']));
$eff = js_call(js_call(js_call($GLOBALS['Db_'], 'all', 'Effectifs_Journaliers'), 'filter', new JsFn(function($__this, $e = null) use ($x, $hier) {
return (js_truthy($__t0 = js_seq(js_get($e, 'site_id'), js_get($x, 'site_id'))) ? js_seq(js_call(js_cf('String', js_get($e, 'date')), 'slice', 0, 10), $hier) : $__t0);
})), 'reduce', new JsFn(function($__this, $t = null, $e = null) {
return js_add($t, (js_truthy($__t0 = (js_truthy($__t1 = js_cf('Number', js_get($e, 'servis'))) ? $__t1 : js_cf('Number', js_get($e, 'prepares')))) ? $__t0 : 0));
}), 0);
$prj = (js_gt(js_get($h, 'hj'), 0) ? js_cf('round2_', js_div(js_add(js_get($c, 'denrees'), js_get($c, 'boissons')), js_get($h, 'hj'))) : null);
$obj = (js_truthy($__t0 = js_cf('objectifSite_', $x)) ? $__t0 : null);
js_call($bases, 'push', js_obj(['site_id' => js_get($x, 'site_id'), 'nom' => js_get($x, 'nom'), 'repas' => $eff, 'prj' => ((js_truthy(js_callf($can, 'PORTAIL_PRJ')) || js_truthy(js_callf($can, 'DASHBOARD'))) ? $prj : null), 'objectif' => $obj, 'rapport' => (js_truthy(js_get($transmis, js_get($x, 'site_id'))) ? 'Transmis' : 'Non transmis'), 'incidents' => js_len(js_call($incOuverts, 'filter', new JsFn(function($__this, $i = null) use ($x) {
return js_seq(js_get($i, 'site_id'), js_get($x, 'site_id'));
})))]));
}));
if (js_truthy($central)) {
if (js_truthy(js_callf($can, 'RAPPORT_JOUR'))) {
js_callf($k, 'Rapports d\'hier transmis', js_add(js_add(js_sub(js_len($sites), js_len($sansRapport)), ' / '), js_len($sites)), (js_truthy(js_len($sansRapport)) ? js_add('Manquant : ', js_call(js_call(js_call($sansRapport, 'slice', 0, 3), 'map', new JsFn(function($__this, $x = null) {
return js_get($x, 'nom');
})), 'join', ', ')) : 'Toutes les bases ont transmis'), (js_truthy(js_len($sansRapport)) ? 'alerte' : 'ok'), 'RAPPORT_JOUR');
}
if (js_truthy(js_callf($can, 'INCIDENTS'))) {
js_callf($k, 'Incidents ouverts', js_len($incOuverts), js_add(js_len(js_call($incOuverts, 'filter', new JsFn(function($__this, $i = null) {
return js_seq(js_get($i, 'statut'), 'A_CONTROLER');
}))), ' à contrôler'), (js_truthy(js_len($incOuverts)) ? 'attention' : 'ok'), 'INCIDENTS');
js_callf($k, 'Actions correctives en retard', $retard, '', (js_truthy($retard) ? 'alerte' : 'ok'), 'INCIDENTS');
}
if (js_truthy(js_callf($can, 'OPS_COMMANDES'))) {
js_callf($k, 'Commandes de sites en cours', $enCours, js_add(js_len(js_call($cmds, 'filter', new JsFn(function($__this, $c = null) {
return js_seq(js_get($c, 'statut'), 'EN_ATTENTE');
}))), ' à valider'), '', 'OPS_COMMANDES');
}
if (js_truthy(js_callf($can, 'OPS_RECEPTIONS'))) {
$d30 = js_cf('addDaysStr_', $auj, (-30));
$nb = js_len(js_call(js_call($GLOBALS['Db_'], 'all', 'Receptions'), 'filter', new JsFn(function($__this, $r = null) use ($d30) {
return (js_truthy($__t0 = js_ge(js_call(js_cf('String', js_get($r, 'date')), 'slice', 0, 10), $d30)) ? !js_seq(js_get($r, 'statut'), 'CONFORME') : $__t0);
})));
js_callf($k, 'Réceptions avec écart (30 j)', $nb, '', (js_truthy($nb) ? 'attention' : 'ok'), 'OPS_RECEPTIONS');
}
if (js_truthy(js_callf($can, 'CAISSE'))) {
$dm = js_len(js_call(js_call($GLOBALS['Db_'], 'all', 'Caisse_Demandes'), 'filter', new JsFn(function($__this, $d = null) {
return (js_truthy($__t0 = js_seq(js_get($d, 'statut'), 'DEMANDEE')) ? $__t0 : js_seq(js_get($d, 'statut'), 'VALIDEE'));
})));
js_callf($k, 'Demandes de caisse en attente', $dm, '', (js_truthy($dm) ? 'attention' : 'ok'), 'CAISSE');
}
if (js_truthy(js_callf($can, 'MAGASIN'))) {
$ss = js_call($__this, 'souSeuil_', js_call($GLOBALS['Stock_'], 'balance', 'CENTRAL', ''), $prods);
js_callf($k, 'Magasin Central sous le seuil', js_get($ss, 'n'), js_call(js_get($ss, 'noms'), 'join', ', '), (js_truthy(js_get($ss, 'n')) ? 'attention' : 'ok'), 'MAGASIN');
if (js_truthy(js_get($ss, 'n'))) {
js_call($alertes, 'push', js_obj(['ton' => 'attention', 'texte' => js_add(js_add(js_get($ss, 'n'), ' produit(s) sous le seuil d\'alerte au Magasin Central'), (js_truthy(js_len(js_get($ss, 'noms'))) ? js_add(' : ', js_call(js_get($ss, 'noms'), 'join', ', ')) : '')), 'module' => 'MAGASIN']));
}
}
if ((js_truthy(js_callf($can, 'BONS_COMMANDE')) && !js_eq(js_get($counts, 'BONS_COMMANDE'), null))) {
js_callf($k, 'Bons de commande à traiter', js_get($counts, 'BONS_COMMANDE'), '', (js_truthy(js_get($counts, 'BONS_COMMANDE')) ? 'attention' : 'ok'), 'BONS_COMMANDE');
}
} else {
$tot = js_call($bases, 'reduce', new JsFn(function($__this, $t = null, $b = null) {
return js_add($t, js_get($b, 'repas'));
}), 0);
$b0 = (js_truthy($__t1 = js_get($bases, 0)) ? $__t1 : js_obj([]));
js_callf($k, 'Repas servis hier', $tot, '', '', 'PORTAIL_EFFECTIFS');
if (js_truthy(js_call($bases, 'some', new JsFn(function($__this, $b = null) {
return !js_eq(js_get($b, 'prj'), null);
})))) {
js_callf($k, 'PRJ d\'hier', (js_eq(js_get($b0, 'prj'), null) ? '—' : js_cf('money_', js_get($b0, 'prj'))), (js_truthy(js_get($b0, 'objectif')) ? js_add('Objectif ', js_cf('money_', js_get($b0, 'objectif'))) : ''), (((!js_eq(js_get($b0, 'prj'), null) && js_truthy(js_get($b0, 'objectif'))) && js_gt(js_get($b0, 'prj'), js_get($b0, 'objectif'))) ? 'alerte' : 'ok'), 'PORTAIL_PRJ');
}
if (js_truthy(js_callf($can, 'PORTAIL_COMMANDES'))) {
js_callf($k, 'Commandes en cours', $enCours, '', '', 'PORTAIL_COMMANDES');
}
if (js_truthy(js_callf($can, 'PORTAIL_RECEPTIONS'))) {
js_callf($k, 'Livraisons à réceptionner', $transit, '', (js_truthy($transit) ? 'attention' : 'ok'), 'PORTAIL_RECEPTIONS');
}
if (((js_truthy(js_callf($can, 'MAGASIN')) || js_truthy(js_callf($can, 'PORTAIL_INVENTAIRES'))) || js_truthy(js_callf($can, 'PORTAIL_SORTIES')))) {
$bal = (js_seq(js_len($ids), 1) ? js_call($GLOBALS['Stock_'], 'balance', 'SITE', js_get($ids, 0)) : js_obj([]));
$ss = js_call($__this, 'souSeuil_', $bal, $prods);
js_callf($k, 'Produits sous le seuil', js_get($ss, 'n'), js_call(js_get($ss, 'noms'), 'join', ', '), (js_truthy(js_get($ss, 'n')) ? 'attention' : 'ok'), 'PORTAIL_SORTIES');
if (js_truthy(js_get($ss, 'n'))) {
js_call($alertes, 'push', js_obj(['ton' => 'attention', 'texte' => js_add(js_add(js_get($ss, 'n'), ' produit(s) sous le seuil d\'alerte'), (js_truthy(js_len(js_get($ss, 'noms'))) ? js_add(' : ', js_call(js_get($ss, 'noms'), 'join', ', ')) : '')), 'module' => 'PORTAIL_SORTIES']));
}
}
if (js_truthy(js_callf($can, 'INCIDENTS'))) {
js_callf($k, 'Incidents ouverts', js_len($incOuverts), (js_truthy($retard) ? js_add($retard, ' action(s) en retard') : ''), (js_truthy($retard) ? 'alerte' : (js_truthy(js_len($incOuverts)) ? 'attention' : 'ok')), 'INCIDENTS');
}
if (js_truthy(js_callf($can, 'CAISSE'))) {
$deps = js_call($GLOBALS['Db_'], 'all', 'Caisse_Depenses');
$ds = js_call(js_call($GLOBALS['Db_'], 'all', 'Caisse_Demandes'), 'filter', new JsFn(function($__this, $d = null) use ($ids) {
return js_ge(js_call($ids, 'indexOf', js_get($d, 'site_id')), 0);
}));
js_callf($k, 'Solde de caisse', js_cf('money_', js_call($ds, 'reduce', new JsFn(function($__this, $t = null, $d = null) use ($deps) {
return js_add($t, (js_seq(js_get($d, 'statut'), 'ALIMENTEE') ? js_get(js_call($GLOBALS['Caisse_'], 'calc_', $d, $deps), 'reste') : 0));
}), 0)), js_add(js_len(js_call($ds, 'filter', new JsFn(function($__this, $d = null) {
return (js_truthy($__t0 = js_seq(js_get($d, 'statut'), 'DEMANDEE')) ? $__t0 : js_seq(js_get($d, 'statut'), 'VALIDEE'));
}))), ' demande(s) en attente'), '', 'CAISSE');
}
if (js_truthy(js_callf($can, 'PERTES'))) {
$pt = js_call(js_call($GLOBALS['Db_'], 'all', 'Pertes'), 'filter', new JsFn(function($__this, $x = null) use ($ids, $mois) {
return (js_truthy($__t0 = js_ge(js_call($ids, 'indexOf', js_get($x, 'site_id')), 0)) ? js_ge(js_call(js_cf('String', js_get($x, 'date')), 'slice', 0, 10), $mois) : $__t0);
}));
js_callf($k, 'Pertes du mois', (js_truthy($prix) ? js_cf('money_', js_call($pt, 'reduce', new JsFn(function($__this, $t = null, $x = null) {
return js_add($t, js_cf('Number', (js_truthy($__t0 = js_get($x, 'montant')) ? $__t0 : 0)));
}), 0)) : js_len($pt)), (js_truthy($prix) ? js_add(js_len($pt), ' déclaration(s)') : 'déclaration(s)'), '', 'PERTES');
}
if ((js_truthy(js_callf($can, 'RAPPORT_JOUR')) && js_truthy(js_len($sansRapport)))) {
js_call($alertes, 'push', js_obj(['ton' => 'attention', 'texte' => js_add('Le rapport d\'hier n\'est pas transmis : ', js_call(js_call($sansRapport, 'map', new JsFn(function($__this, $x = null) {
return js_get($x, 'nom');
})), 'join', ', ')), 'module' => 'RAPPORT_JOUR']));
}
if (js_truthy(js_callf($can, 'MENUS'))) {
js_call($ids, 'forEach', new JsFn(function($__this, $id = null) use ($auj, $alertes) {
$m = js_call(js_call($GLOBALS['Db_'], 'all', 'Menus'), 'filter', new JsFn(function($__this, $x = null) use ($id, $auj) {
return (js_truthy($__t0 = js_seq(js_get($x, 'site_id'), $id)) ? js_seq(js_call(js_cf('String', js_get($x, 'date')), 'slice', 0, 10), $auj) : $__t0);
}));
if (!js_truthy(js_len($m))) {
js_call($alertes, 'push', js_obj(['ton' => 'info', 'texte' => 'Aucun menu créé pour aujourd\'hui', 'module' => 'MENUS']));
} else {
if (js_truthy(js_call($m, 'some', new JsFn(function($__this, $x = null) {
return js_seq(js_get($x, 'statut'), 'BROUILLON');
})))) {
js_call($alertes, 'push', js_obj(['ton' => 'attention', 'texte' => 'Menu du jour non signé : signez le bon de sortie', 'module' => 'MENUS']));
}
}
}));
}
}
if ((js_truthy($retard) && js_truthy(js_callf($can, 'INCIDENTS')))) {
js_call($alertes, 'push', js_obj(['ton' => 'alerte', 'texte' => js_add($retard, ' action(s) corrective(s) en retard'), 'module' => 'INCIDENTS']));
}
if (((js_truthy($central) && js_truthy(js_len($sansRapport))) && js_truthy(js_callf($can, 'RAPPORT_JOUR')))) {
js_call($alertes, 'push', js_obj(['ton' => 'attention', 'texte' => js_add('Rapport d\'hier non transmis : ', js_call(js_call(js_call($sansRapport, 'slice', 0, 5), 'map', new JsFn(function($__this, $x = null) {
return js_get($x, 'nom');
})), 'join', ', ')), 'module' => 'RAPPORT_JOUR']));
}
$nom = js_obj([]);
js_call($sites, 'forEach', new JsFn(function($__this, $x = null) use ($nom) {
js_set($nom, js_get($x, 'site_id'), js_get($x, 'nom'));
}));
$push = new JsFn(function($__this, $date = null, $texte = null, $module = null) use ($can, $recents) {
if (js_truthy(js_callf($can, $module))) {
js_call($recents, 'push', js_obj(['date' => js_call(js_cf('String', $date), 'slice', 0, 10), 'texte' => $texte, 'module' => $module]));
}
});
js_call(js_call(js_call(js_call($GLOBALS['Db_'], 'all', 'Commandes'), 'filter', new JsFn(function($__this, $c = null) use ($ids) {
return js_ge(js_call($ids, 'indexOf', js_get($c, 'site_id')), 0);
})), 'slice', (-4)), 'forEach', new JsFn(function($__this, $c = null) use ($push, $nom, $central) {
js_callf($push, js_get($c, 'date'), js_add(js_add(js_add('Commande ', js_get($c, 'numero')), ' — '), (js_truthy($__t0 = js_get($nom, js_get($c, 'site_id'))) ? $__t0 : '')), (js_truthy($central) ? 'OPS_COMMANDES' : 'PORTAIL_COMMANDES'));
}));
js_call(js_call(js_call(js_call($GLOBALS['Db_'], 'all', 'Livraisons'), 'filter', new JsFn(function($__this, $b = null) use ($ids) {
return js_ge(js_call($ids, 'indexOf', js_get($b, 'site_id')), 0);
})), 'slice', (-4)), 'forEach', new JsFn(function($__this, $b = null) use ($push, $nom, $central) {
js_callf($push, js_get($b, 'date'), js_add(js_add(js_add('Bon de livraison ', js_get($b, 'numero')), ' — '), (js_truthy($__t0 = js_get($nom, js_get($b, 'site_id'))) ? $__t0 : '')), (js_truthy($central) ? 'OPS_RECEPTIONS' : 'PORTAIL_RECEPTIONS'));
}));
js_call(js_call(js_call(js_call($GLOBALS['Db_'], 'all', 'Incidents'), 'filter', new JsFn(function($__this, $i = null) use ($ids) {
return js_ge(js_call($ids, 'indexOf', js_get($i, 'site_id')), 0);
})), 'slice', (-4)), 'forEach', new JsFn(function($__this, $i = null) use ($push, $nom) {
js_callf($push, js_get($i, 'date'), js_add(js_add(js_add(js_add((js_truthy($__t0 = js_get($GLOBALS['INC_TYPES_'], js_get($i, 'type'))) ? $__t0 : 'Incident'), ' '), js_get($i, 'numero')), ' — '), (js_truthy($__t1 = js_get($nom, js_get($i, 'site_id'))) ? $__t1 : '')), 'INCIDENTS');
}));
js_call(js_call(js_call(js_call($GLOBALS['Db_'], 'all', 'Caisse_Demandes'), 'filter', new JsFn(function($__this, $d = null) use ($ids) {
return js_ge(js_call($ids, 'indexOf', js_get($d, 'site_id')), 0);
})), 'slice', (-3)), 'forEach', new JsFn(function($__this, $d = null) use ($push) {
js_callf($push, js_get($d, 'date'), js_add(js_add(js_add('Caisse ', js_get($d, 'numero')), ' — '), (js_truthy($__t0 = js_get($GLOBALS['CAISSE_STATUTS_'], js_get($d, 'statut'))) ? $__t0 : js_get($d, 'statut'))), 'CAISSE');
}));
js_call(js_call(js_call(js_call($GLOBALS['Db_'], 'all', 'Pertes'), 'filter', new JsFn(function($__this, $x = null) use ($ids) {
return js_ge(js_call($ids, 'indexOf', js_get($x, 'site_id')), 0);
})), 'slice', (-3)), 'forEach', new JsFn(function($__this, $x = null) use ($push, $nom) {
js_callf($push, js_get($x, 'date'), js_add('Perte déclarée — ', (js_truthy($__t0 = js_get($nom, js_get($x, 'site_id'))) ? $__t0 : '')), 'PERTES');
}));
js_call($recents, 'sort', new JsFn(function($__this, $a = null, $b = null) {
return (js_lt(js_get($a, 'date'), js_get($b, 'date')) ? 1 : (-1));
}));
$me = (js_truthy($__t2 = js_call($GLOBALS['Db_'], 'find', 'Users', new JsFn(function($__this, $u = null) use ($s) {
return js_seq(js_get($u, 'user_id'), js_get($s, 'user_id'));
}))) ? $__t2 : js_obj([]));
return js_obj(['prenom' => (js_truthy($__t3 = js_get($me, 'prenom')) ? $__t3 : ''), 'role_label' => (js_truthy($__t4 = js_get($GLOBALS['ROLES_'], js_get($s, 'role'))) ? $__t4 : ''), 'date' => $auj, 'sites' => js_call($sites, 'map', new JsFn(function($__this, $x = null) {
return js_get($x, 'nom');
})), 'central' => $central, 'attente' => $attente, 'kpis' => $kpis, 'alertes' => js_call($alertes, 'slice', 0, 8), 'bases' => $bases, 'recents' => js_call($recents, 'slice', 0, 8), 'showPrj' => js_call($bases, 'some', new JsFn(function($__this, $b = null) {
return !js_eq(js_get($b, 'prj'), null);
}))]);
})]);
}];
