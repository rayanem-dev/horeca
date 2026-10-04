<?php
// Fichier généré à partir de Rapports.gs par outils/php_transpile.cjs — ne pas modifier à la main.
return ['decl' => function () {
$GLOBALS['monthRange_'] = new JsFn(function($__this, $mois = null) {
if (!js_truthy(js_call(js_regex('^\\d{4}-\\d{2}$', ''), 'test', $mois))) {
js_cf('fail_', 'Mois invalide (format AAAA-MM).');
}
$y = js_cf('Number', js_call($mois, 'slice', 0, 4));
$m = js_cf('Number', js_call($mois, 'slice', 5, 7));
$end = js_call($GLOBALS['Utilities'], 'formatDate', js_new('Date', [$y, $m, 0]), js_call($GLOBALS['Session'], 'getScriptTimeZone'), 'yyyy-MM-dd');
return js_obj(['start' => js_add($mois, '-01'), 'end' => $end]);
});
$GLOBALS['addDaysStr_'] = new JsFn(function($__this, $dateStr = null, $n = null) {
$d = js_new('Date', [js_add($dateStr, 'T12:00:00')]);
js_call($d, 'setDate', js_add(js_call($d, 'getDate'), $n));
return js_call($GLOBALS['Utilities'], 'formatDate', $d, js_call($GLOBALS['Session'], 'getScriptTimeZone'), 'yyyy-MM-dd');
});
$GLOBALS['prevMonth_'] = new JsFn(function($__this, $mois = null) {
$y = js_cf('Number', js_call($mois, 'slice', 0, 4));
$m = js_cf('Number', js_call($mois, 'slice', 5, 7));
return js_call($GLOBALS['Utilities'], 'formatDate', js_new('Date', [$y, js_sub($m, 2), 1]), js_call($GLOBALS['Session'], 'getScriptTimeZone'), 'yyyy-MM');
});
$GLOBALS['csvEsc_'] = new JsFn(function($__this, $v = null) {
($v = js_cf('String', (js_eq($v, null) ? '' : $v)));
return (js_truthy(js_call(js_regex('[;"\\n]', ''), 'test', $v)) ? js_add(js_add('"', js_call($v, 'replace', js_regex('"', 'g'), '""')), '"') : $v);
});
$GLOBALS['valorize_'] = new JsFn(function($__this, $bal = null, $lieuType = null, $siteId = null) {
$prods = js_obj([]);
js_call(js_call($GLOBALS['Db_'], 'all', 'Catalogue_Produits'), 'forEach', new JsFn(function($__this, $x = null) use ($prods) {
js_set($prods, js_get($x, 'produit_id'), $x);
}));
$groupe = js_obj([]);
js_call(js_call($GLOBALS['Db_'], 'all', 'Categories'), 'forEach', new JsFn(function($__this, $c = null) use ($groupe) {
js_set($groupe, js_get($c, 'categorie_id'), js_get($c, 'groupe_cout'));
}));
$denrees = 0;
$boissons = 0;
$pde = 0;
js_call(js_call($GLOBALS['Object'], 'keys', $bal), 'forEach', new JsFn(function($__this, $pid = null) use ($bal, $prods, $lieuType, $siteId, $groupe, &$boissons, &$pde, &$denrees) {
$q = js_get($bal, $pid);
if (!js_truthy($q)) {
return null;
}
$pr = js_get($prods, $pid);
if (!js_truthy($pr)) {
return null;
}
$pu = js_call($GLOBALS['Stock_'], 'avgCost', $lieuType, $siteId, $pid);
$cost = (!js_eq($pu, null) ? $pu : js_cf('Number', (js_truthy($__t0 = js_get($pr, 'prix_reference')) ? $__t0 : 0)));
$v = js_cf('round2_', js_mul($q, $cost));
$g = js_get($groupe, js_get($pr, 'categorie_id'));
if (js_seq($g, 'BOISSONS')) {
($boissons = js_add($boissons, $v));
} else {
if (js_seq($g, 'PDE')) {
($pde = js_add($pde, $v));
} else {
($denrees = js_add($denrees, $v));
}
}
}));
return js_obj(['denrees' => js_cf('round2_', $denrees), 'boissons' => js_cf('round2_', $boissons), 'pde' => js_cf('round2_', $pde), 'total' => js_cf('round2_', js_add(js_add($denrees, $boissons), $pde))]);
});
$GLOBALS['movementsValByType_'] = new JsFn(function($__this, $siteId = null, $start = null, $end = null, $types = null) {
$prods = js_obj([]);
js_call(js_call($GLOBALS['Db_'], 'all', 'Catalogue_Produits'), 'forEach', new JsFn(function($__this, $x = null) use ($prods) {
js_set($prods, js_get($x, 'produit_id'), $x);
}));
$groupe = js_obj([]);
js_call(js_call($GLOBALS['Db_'], 'all', 'Categories'), 'forEach', new JsFn(function($__this, $c = null) use ($groupe) {
js_set($groupe, js_get($c, 'categorie_id'), js_get($c, 'groupe_cout'));
}));
$denrees = 0;
$boissons = 0;
$pde = 0;
js_call(js_call($GLOBALS['Db_'], 'all', 'Mouvements_Stock'), 'forEach', new JsFn(function($__this, $m = null) use ($siteId, $start, $end, $types, $prods, $groupe, &$boissons, &$pde, &$denrees) {
if ((!js_seq(js_get($m, 'lieu_type'), 'SITE') || !js_seq(js_get($m, 'site_id'), $siteId))) {
return null;
}
$d = js_call(js_cf('String', js_get($m, 'date')), 'slice', 0, 10);
if (((js_lt($d, $start) || js_gt($d, $end)) || js_lt(js_call($types, 'indexOf', js_get($m, 'type_mvt')), 0))) {
return null;
}
$pr = js_get($prods, js_get($m, 'produit_id'));
if (!js_truthy($pr)) {
return null;
}
$v = js_call($GLOBALS['Math'], 'abs', js_cf('Number', js_get($m, 'montant')));
$g = js_get($groupe, js_get($pr, 'categorie_id'));
if (js_seq($g, 'BOISSONS')) {
($boissons = js_add($boissons, $v));
} else {
if (js_seq($g, 'PDE')) {
($pde = js_add($pde, $v));
} else {
($denrees = js_add($denrees, $v));
}
}
}));
return js_obj(['denrees' => js_cf('round2_', $denrees), 'boissons' => js_cf('round2_', $boissons), 'pde' => js_cf('round2_', $pde)]);
});
$GLOBALS['hommeJour_'] = new JsFn(function($__this, $siteId = null, $start = null, $end = null) {
$coeff = js_obj([]);
js_call(js_call($GLOBALS['Db_'], 'all', 'Types_Repas'), 'forEach', new JsFn(function($__this, $r = null) use ($coeff) {
js_set($coeff, js_get($r, 'code'), (js_truthy($__t0 = js_cf('Number', js_get($r, 'coeff_hj'))) ? $__t0 : 1));
}));
$hj = 0;
$ecart = 0;
js_call(js_call(js_call($GLOBALS['Db_'], 'all', 'Effectifs_Journaliers'), 'filter', new JsFn(function($__this, $e = null) use ($siteId, $start, $end) {
return (js_truthy($__t0 = (js_truthy($__t1 = js_seq(js_get($e, 'site_id'), $siteId)) ? js_ge(js_call(js_cf('String', js_get($e, 'date')), 'slice', 0, 10), $start) : $__t1)) ? js_le(js_call(js_cf('String', js_get($e, 'date')), 'slice', 0, 10), $end) : $__t0);
})), 'forEach', new JsFn(function($__this, $e = null) use (&$hj, $coeff, &$ecart) {
$v = (js_truthy($__t0 = (js_truthy($__t1 = js_cf('Number', js_get($e, 'servis'))) ? $__t1 : js_cf('Number', js_get($e, 'prepares')))) ? $__t0 : 0);
($hj = js_add($hj, js_mul($v, (js_truthy($__t2 = js_get($coeff, js_get($e, 'repas_type'))) ? $__t2 : 1))));
($ecart = js_add($ecart, js_sub($v, js_cf('Number', (js_truthy($__t3 = js_get($e, 'prevus')) ? $__t3 : 0)))));
}));
return js_obj(['hj' => js_cf('round2_', $hj), 'ecart' => js_cf('round2_', $ecart)]);
});
$GLOBALS['objectifSite_'] = new JsFn(function($__this, $site = null) {
return ((!js_seq(js_get($site, 'objectif_prj'), '') && !js_eq(js_get($site, 'objectif_prj'), null)) ? js_cf('Number', js_get($site, 'objectif_prj')) : js_cf('Number', js_cf('param_', 'objectif_prj_defaut', 0)));
});
$GLOBALS['ensureAttSheets_'] = new JsFn(function($__this) {
if (js_truthy(js_get($GLOBALS['ATT_SHEETS_VERIFIES_'], 'ok'))) {
return null;
}
js_call(js_arr(['Clients', 'Site_Clients', 'Tarifs_Repas', 'Att_Client_Jours', 'Att_Client_Lignes', 'Att_Client_Mois', 'Effectifs_Contrat', 'Recettes', 'Recettes_Lignes', 'Menus', 'Menus_Plats', 'Menus_Lignes', 'Caisse_Demandes', 'Caisse_Depenses', 'Signatures', 'Incidents', 'Incidents_Actions', 'Pertes', 'Rapports_Jour']), 'forEach', new JsFn(function($__this, $n = null) {
js_cf('createSheetIfMissing_', $n, js_get($GLOBALS['SCHEMA_'], $n));
}));
js_cf('addColumnsIfMissing_', 'Effectifs_Journaliers', js_arr(['client_id']));
js_call(js_arr([js_arr(['SAND', 'Sandwich']), js_arr(['COL', 'Collation']), js_arr(['FERIE', 'Spécial jours fériés (amélioré)'])]), 'forEach', new JsFn(function($__this, $t = null) {
if (!js_truthy(js_call($GLOBALS['Db_'], 'find', 'Types_Repas', new JsFn(function($__this, $x = null) use ($t) {
return js_seq(js_get($x, 'code'), js_get($t, 0));
})))) {
js_call($GLOBALS['Db_'], 'insert', 'Types_Repas', js_obj(['code' => js_get($t, 0), 'libelle' => js_get($t, 1), 'coeff_hj' => 1, 'ordre' => js_add(js_len(js_call($GLOBALS['Db_'], 'all', 'Types_Repas')), 1), 'actif' => true]));
}
}));
js_call(js_arr([js_arr(['horizon_previsionnel_j', 7, 'Horizon des besoins prévisionnels (jours)']), js_arr(['previsionnel_a_commander', 1, 'Ajouter les besoins des menus à venir à la liste « À commander » (1 = oui, 0 = non)'])]), 'forEach', new JsFn(function($__this, $x = null) {
if (!js_truthy(js_call($GLOBALS['Db_'], 'find', 'Parametres', new JsFn(function($__this, $y = null) use ($x) {
return js_seq(js_get($y, 'cle'), js_get($x, 0));
})))) {
js_call($GLOBALS['Db_'], 'insert', 'Parametres', js_obj(['cle' => js_get($x, 0), 'valeur' => js_get($x, 1), 'type' => 'number', 'groupe' => 'Exploitation', 'libelle' => js_get($x, 2)]));
}
}));
if (!js_truthy(js_call($GLOBALS['Db_'], 'find', 'Parametres', new JsFn(function($__this, $x = null) {
return js_seq(js_get($x, 'cle'), 'seuil_ecart_sortie_pct');
})))) {
js_call($GLOBALS['Db_'], 'insert', 'Parametres', js_obj(['cle' => 'seuil_ecart_sortie_pct', 'valeur' => 5, 'type' => 'number', 'groupe' => 'Exploitation', 'libelle' => 'Écart toléré entre la sortie de stock et la recette (%) : au-delà, un motif est obligatoire']));
}
js_call(js_arr(['Tarifs_Repas', 'Att_Client_Jours', 'Att_Client_Mois']), 'forEach', new JsFn(function($__this, $n = null) {
js_cf('addColumnsIfMissing_', $n, js_arr(['client_id']));
}));
js_cf('addColumnsIfMissing_', 'Att_Client_Jours', js_arr(['signe_client_qualite', 'presta_nom', 'presta_poste']));
js_cf('addColumnsIfMissing_', 'Att_Client_Mois', js_arr(['client_signataire', 'client_qualite', 'presta_nom', 'presta_poste', 'date_signature_mois']));
js_cf('addColumnsIfMissing_', 'Pertes', js_arr(['recette_id']));
js_cf('addColumnsIfMissing_', 'Personnel_Site', js_arr(['user_id']));
js_cf('addColumnsIfMissing_', 'Caisse_Demandes', js_arr(['recu_confirme_par', 'recu_confirme_le']));
js_cf('addColumnsIfMissing_', 'Menus', js_arr(['signe_nom', 'signe_poste', 'sorti_nom', 'sorti_poste']));
js_set($GLOBALS['ATT_SHEETS_VERIFIES_'], 'ok', true);
});
}, 'run' => function () {
$GLOBALS['Attachements_'] = js_obj(['dailyReport' => new JsFn(function($__this, $s = null, $p = null) {
$siteId = js_cf('pickSite_', $s, $p);
$date = js_cf('pickDate_', $p);
$site = js_call($GLOBALS['Db_'], 'find', 'Sites', new JsFn(function($__this, $x = null) use ($siteId) {
return js_seq(js_get($x, 'site_id'), $siteId);
}));
$entrees = js_cf('movementsValByType_', $siteId, $date, $date, js_arr(['RECEPTION', 'ACHAT_LOCAL', 'CESSION_ENTREE']));
$sorties = js_cf('movementsValByType_', $siteId, $date, $date, js_arr(['SORTIE_CONSO']));
$cessionsSortantes = js_cf('movementsValByType_', $siteId, $date, $date, js_arr(['CESSION_SORTIE']));
$eff = js_call(js_call($GLOBALS['Db_'], 'all', 'Effectifs_Journaliers'), 'filter', new JsFn(function($__this, $e = null) use ($siteId, $date) {
return (js_truthy($__t0 = js_seq(js_get($e, 'site_id'), $siteId)) ? js_seq(js_call(js_cf('String', js_get($e, 'date')), 'slice', 0, 10), $date) : $__t0);
}));
$h = js_cf('hommeJour_', $siteId, $date, $date);
$prj = (js_gt(js_get($h, 'hj'), 0) ? js_cf('round2_', js_div(js_add(js_get($sorties, 'denrees'), js_get($sorties, 'boissons')), js_get($h, 'hj'))) : null);
return js_obj(['site_id' => $siteId, 'sites' => js_cf('siteList_', $s), 'date' => $date, 'entrees' => $entrees, 'sorties' => $sorties, 'cessions_sortantes' => $cessionsSortantes, 'effectifs' => $eff, 'homme_jour' => js_get($h, 'hj'), 'prj' => $prj, 'objectif_prj' => js_cf('objectifSite_', $site)]);
}), 'bootstrap' => new JsFn(function($__this, $s = null) {
$sites = js_call(js_call($GLOBALS['Auth_'], 'visibleSites_', $s), 'filter', new JsFn(function($__this, $x = null) {
return js_cf('toBool_', js_get($x, 'actif'));
}));
$siteIds = js_call($sites, 'map', new JsFn(function($__this, $x = null) {
return js_get($x, 'site_id');
}));
$users = js_call($GLOBALS['Db_'], 'all', 'Users');
$list = js_call(js_call(js_call(js_call($GLOBALS['Db_'], 'all', 'Attachements_Mois'), 'filter', new JsFn(function($__this, $x = null) use ($siteIds) {
return js_ge(js_call($siteIds, 'indexOf', js_get($x, 'site_id')), 0);
})), 'sort', new JsFn(function($__this, $a = null, $b = null) {
return (js_lt(js_cf('String', js_get($b, 'mois')), js_cf('String', js_get($a, 'mois'))) ? (-1) : 1);
})), 'map', new JsFn(function($__this, $a = null) use ($sites, $users) {
return js_call($GLOBALS['Object'], 'assign', js_obj([]), $a, js_obj(['site_nom' => (js_truthy($__t0 = js_get((js_truthy($__t1 = js_call($sites, 'find', new JsFn(function($__this, $x = null) use ($a) {
return js_seq(js_get($x, 'site_id'), js_get($a, 'site_id'));
}))) ? $__t1 : js_obj([])), 'nom')) ? $__t0 : js_get($a, 'site_id')), 'valide_par_nom' => js_cf('userName_', $users, js_get($a, 'valide_par'))]));
}));
return js_obj(['sites' => js_call($sites, 'map', new JsFn(function($__this, $x = null) {
return js_obj(['site_id' => js_get($x, 'site_id'), 'nom' => js_get($x, 'nom')]);
})), 'attachements' => $list]);
}), 'generateMonth' => new JsFn(function($__this, $s = null, $p = null) {
if (js_truthy(js_get($s, 'sites'))) {
js_cf('fail_', 'Réservé au personnel central.');
}
$siteId = js_cf('str_', js_get($p, 'site_id'));
if (!js_truthy(js_call($GLOBALS['Db_'], 'find', 'Sites', new JsFn(function($__this, $x = null) use ($siteId) {
return js_seq(js_get($x, 'site_id'), $siteId);
})))) {
js_cf('fail_', 'Site invalide.');
}
js_call($GLOBALS['Auth_'], 'assertSite_', $s, $siteId);
$site = js_call($GLOBALS['Db_'], 'find', 'Sites', new JsFn(function($__this, $x = null) use ($siteId) {
return js_seq(js_get($x, 'site_id'), $siteId);
}));
$rng = js_cf('monthRange_', js_get($p, 'mois'));
$existing = js_call($GLOBALS['Db_'], 'find', 'Attachements_Mois', new JsFn(function($__this, $x = null) use ($siteId, $p) {
return (js_truthy($__t0 = js_seq(js_get($x, 'site_id'), $siteId)) ? js_seq(js_get($x, 'mois'), js_get($p, 'mois')) : $__t0);
}));
if ((js_truthy($existing) && js_seq(js_get($existing, 'statut'), 'VALIDE'))) {
js_cf('fail_', 'Cet attachement est déjà validé et ne peut plus être régénéré.');
}
$v0 = js_cf('valorize_', js_call($GLOBALS['Stock_'], 'balanceAsOf', 'SITE', $siteId, js_cf('addDaysStr_', js_get($rng, 'start'), (-1))), 'SITE', $siteId);
$v1 = js_cf('valorize_', js_call($GLOBALS['Stock_'], 'balanceAsOf', 'SITE', $siteId, js_get($rng, 'end')), 'SITE', $siteId);
$entrees = js_cf('movementsValByType_', $siteId, js_get($rng, 'start'), js_get($rng, 'end'), js_arr(['RECEPTION', 'ACHAT_LOCAL', 'CESSION_ENTREE']));
$cessionsOut = js_cf('movementsValByType_', $siteId, js_get($rng, 'start'), js_get($rng, 'end'), js_arr(['CESSION_SORTIE']));
$conso = js_cf('round2_', js_add(js_sub(js_sub(js_add(js_get($v0, 'denrees'), js_get($entrees, 'denrees')), js_get($cessionsOut, 'denrees')), js_get($v1, 'denrees')), js_sub(js_sub(js_add(js_get($v0, 'boissons'), js_get($entrees, 'boissons')), js_get($cessionsOut, 'boissons')), js_get($v1, 'boissons'))));
$h = js_cf('hommeJour_', $siteId, js_get($rng, 'start'), js_get($rng, 'end'));
$prj = (js_gt(js_get($h, 'hj'), 0) ? js_cf('round2_', js_div($conso, js_get($h, 'hj'))) : null);
$prev = js_call($GLOBALS['Db_'], 'find', 'Attachements_Mois', new JsFn(function($__this, $x = null) use ($siteId, $p) {
return (js_truthy($__t0 = js_seq(js_get($x, 'site_id'), $siteId)) ? js_seq(js_get($x, 'mois'), js_cf('prevMonth_', js_get($p, 'mois'))) : $__t0);
}));
$rec = js_obj(['mois' => js_get($p, 'mois'), 'site_id' => $siteId, 'inventaire_initial' => js_get($v0, 'total'), 'inventaire_final' => js_get($v1, 'total'), 'conso_reelle' => $conso, 'homme_mois' => js_get($h, 'hj'), 'prj_mensuel' => $prj, 'prj_mois_precedent' => (js_truthy($prev) ? js_get($prev, 'prj_mensuel') : ''), 'statut' => 'BROUILLON', 'food_cost_ratio' => js_callf(new JsFn(function($__this) use ($siteId, $p, $conso) {
$ca = js_call($GLOBALS['AttClient_'], 'caMois_', $siteId, js_get($p, 'mois'));
return (js_gt($ca, 0) ? js_cf('round2_', js_mul(js_div($conso, $ca), 100)) : '');
}))]);
if (js_truthy($existing)) {
js_call($GLOBALS['Db_'], 'update', 'Attachements_Mois', 'att_id', js_get($existing, 'att_id'), $rec);
} else {
js_call($GLOBALS['Db_'], 'insert', 'Attachements_Mois', js_call($GLOBALS['Object'], 'assign', js_obj(['att_id' => js_cf('newId_', 'ATM'), 'food_cost_ratio' => '', 'decision_dop' => '', 'commentaire_intendant' => '']), $rec));
}
js_cf('audit_', $s, (js_truthy($existing) ? 'UPDATE' : 'CREATE'), 'Attachements_Mois', (js_truthy($existing) ? js_get($existing, 'att_id') : ''), js_obj(['site' => $siteId, 'mois' => js_get($p, 'mois')]));
return js_call($__this, 'getMonth', $s, js_obj(['site_id' => $siteId, 'mois' => js_get($p, 'mois')]));
}), 'getMonth' => new JsFn(function($__this, $s = null, $p = null) {
$siteId = js_cf('str_', js_get($p, 'site_id'));
js_call($GLOBALS['Auth_'], 'assertSite_', $s, $siteId);
$att = js_call($GLOBALS['Db_'], 'find', 'Attachements_Mois', new JsFn(function($__this, $x = null) use ($siteId, $p) {
return (js_truthy($__t0 = js_seq(js_get($x, 'site_id'), $siteId)) ? js_seq(js_get($x, 'mois'), js_get($p, 'mois')) : $__t0);
}));
if (!js_truthy($att)) {
js_cf('fail_', 'Aucun attachement généré pour ce mois.');
}
return js_call($GLOBALS['Object'], 'assign', js_obj([]), $att, js_obj(['valide_par_nom' => js_cf('userName_', js_call($GLOBALS['Db_'], 'all', 'Users'), js_get($att, 'valide_par'))]));
}), 'validateMonth' => new JsFn(function($__this, $s = null, $p = null) {
if (js_truthy(js_get($s, 'sites'))) {
js_cf('fail_', 'Réservé au personnel central.');
}
$att = js_call($GLOBALS['Db_'], 'find', 'Attachements_Mois', new JsFn(function($__this, $x = null) use ($p) {
return js_seq(js_get($x, 'att_id'), js_get($p, 'att_id'));
}));
if (!js_truthy($att)) {
js_cf('fail_', 'Attachement introuvable.');
}
if (js_seq(js_get($att, 'statut'), 'VALIDE')) {
js_cf('fail_', 'Cet attachement est déjà validé.');
}
js_call($GLOBALS['Db_'], 'update', 'Attachements_Mois', 'att_id', js_get($att, 'att_id'), js_obj(['statut' => 'VALIDE', 'valide_par' => js_get($s, 'user_id'), 'decision_dop' => js_cf('str_', js_get($p, 'decision_dop'))]));
js_cf('audit_', $s, 'VALIDATE', 'Attachements_Mois', js_get($att, 'att_id'));
return true;
}), 'commentMonth' => new JsFn(function($__this, $s = null, $p = null) {
$att = js_call($GLOBALS['Db_'], 'find', 'Attachements_Mois', new JsFn(function($__this, $x = null) use ($p) {
return js_seq(js_get($x, 'att_id'), js_get($p, 'att_id'));
}));
if (!js_truthy($att)) {
js_cf('fail_', 'Attachement introuvable.');
}
js_call($GLOBALS['Auth_'], 'assertSite_', $s, js_get($att, 'site_id'));
if (js_seq(js_get($att, 'statut'), 'VALIDE')) {
js_cf('fail_', 'Cet attachement est déjà validé, il ne peut plus être commenté.');
}
js_call($GLOBALS['Db_'], 'update', 'Attachements_Mois', 'att_id', js_get($att, 'att_id'), js_obj(['commentaire_intendant' => js_cf('str_', js_get($p, 'commentaire'))]));
return true;
})]);
$GLOBALS['ATT_DESIGNATIONS_'] = js_arr([js_obj(['code' => 'PDJ', 'fr' => 'Petit Déjeuner', 'ar' => 'الفطور', 'src' => js_arr(['PDJ'])]), js_obj(['code' => 'DEJ', 'fr' => 'Déjeuner', 'ar' => 'الغداء', 'src' => js_arr(['DEJ'])]), js_obj(['code' => 'GOU', 'fr' => 'Goûter', 'ar' => 'وجبة خفيفة', 'src' => js_arr(['GOU'])]), js_obj(['code' => 'SAND', 'fr' => 'Sandwich', 'ar' => 'شطيرة', 'src' => js_arr(['SAND', 'CC'])]), js_obj(['code' => 'DIN', 'fr' => 'Dîner', 'ar' => 'العشاء', 'src' => js_arr(['DIN'])]), js_obj(['code' => 'COL', 'fr' => 'Collation', 'ar' => 'وجبة خفيفة', 'src' => js_arr(['COL'])]), js_obj(['code' => 'FTOUR', 'fr' => 'F\'Tour / Iftar', 'ar' => 'الإفطار', 'src' => js_arr(['FTOUR'])]), js_obj(['code' => 'SHOUR', 'fr' => 'S\'Hour / Suhoor', 'ar' => 'السحور', 'src' => js_arr(['SHOUR'])]), js_obj(['code' => 'FERIE', 'fr' => 'Spécial Jours Fériés (Amélioré)', 'ar' => 'وجبة خاصة في الأعياد والعطل - محسنة', 'src' => js_arr(['FERIE'])]), js_obj(['code' => 'EAU05', 'fr' => 'Eau Minérale (0,5 Litres)', 'ar' => 'مياه معدنية 0.5 لتر', 'src' => js_arr([]), 'boisson' => true]), js_obj(['code' => 'EAU15', 'fr' => 'Eau Minérale (1,5 Litres)', 'ar' => 'مياه معدنية 1.5 لتر', 'src' => js_arr([]), 'boisson' => true])]);
$GLOBALS['ATT_COLS_MOIS_'] = js_arr(['PDJ', 'DEJ', 'DIN', 'FTOUR', 'SHOUR']);
$GLOBALS['ATT_SHEETS_VERIFIES_'] = js_obj([]);
$GLOBALS['Signataires_'] = js_obj(['liste' => new JsFn(function($__this, $s = null, $siteId = null) {
$out = js_arr([]);
$users = js_call($GLOBALS['Db_'], 'all', 'Users');
js_call(js_call($GLOBALS['Db_'], 'all', 'Personnel_Site'), 'forEach', new JsFn(function($__this, $x = null) use ($siteId, $users, $out) {
if (((!js_seq(js_get($x, 'site_id'), $siteId) || !js_truthy(js_cf('toBool_', js_get($x, 'actif')))) || !js_truthy(js_cf('toBool_', js_get($x, 'est_signataire'))))) {
return null;
}
$u = (js_truthy(js_get($x, 'user_id')) ? js_call($users, 'find', new JsFn(function($__this, $y = null) use ($x) {
return (js_truthy($__t0 = js_seq(js_get($y, 'user_id'), js_get($x, 'user_id'))) ? js_cf('toBool_', js_get($y, 'actif')) : $__t0);
})) : null);
js_call($out, 'push', js_obj(['nom' => js_call(js_add(js_add((js_truthy($__t0 = js_get($x, 'prenom')) ? $__t0 : ''), ' '), js_get($x, 'nom')), 'trim'), 'poste' => js_cf('str_', js_get($x, 'fonction')), 'user_id' => (js_truthy($u) ? js_get($u, 'user_id') : ''), 'personnel_id' => js_get($x, 'personnel_id')]));
}));
$me = js_call($users, 'find', new JsFn(function($__this, $u = null) use ($s) {
return js_seq(js_get($u, 'user_id'), js_get($s, 'user_id'));
}));
$nom = (js_truthy($me) ? js_call(js_add(js_add((js_truthy($__t0 = js_get($me, 'prenom')) ? $__t0 : ''), ' '), js_get($me, 'nom')), 'trim') : '');
if ((js_truthy($nom) && !js_truthy(js_call($out, 'some', new JsFn(function($__this, $x = null) use ($s) {
return js_seq(js_get($x, 'user_id'), js_get($s, 'user_id'));
}))))) {
js_call($out, 'push', js_obj(['nom' => $nom, 'poste' => js_call((js_truthy($__t1 = js_get($GLOBALS['ROLES_'], js_get($s, 'role'))) ? $__t1 : ''), 'replace', js_regex('\\s*\\(.*$', ''), ''), 'user_id' => js_get($s, 'user_id'), 'personnel_id' => '']));
}
return $out;
}), 'exiger' => new JsFn(function($__this, $nom = null, $poste = null, $qui = null) {
($nom = js_cf('str_', $nom));
($poste = js_cf('str_', $poste));
if ((!js_truthy($nom) || !js_truthy($poste))) {
js_cf('fail_', js_add(js_add('Indiquez le nom et le poste ', $qui), '.'));
}
return js_obj(['nom' => $nom, 'poste' => $poste]);
})]);
$GLOBALS['ESign_'] = js_obj(['norm_' => new JsFn(function($__this, $x = null) {
return js_call(js_call(js_call(js_cf('String', (js_truthy($__t0 = $x) ? $__t0 : '')), 'toLowerCase'), 'replace', js_regex('\\s+', 'g'), ' '), 'trim');
}), 'exiger' => new JsFn(function($__this, $s = null, $p = null, $siteId = null, $cleNom = null, $clePoste = null, $qui = null) {
$nom = js_cf('str_', js_get($p, $cleNom));
if (!js_truthy($nom)) {
js_cf('fail_', js_add(js_add('Choisissez ', $qui), ' dans la liste des signataires.'));
}
$pw = js_cf('String', (js_truthy($__t0 = js_get($p, 'esign_pw')) ? $__t0 : ''));
if (!js_truthy($pw)) {
js_cf('fail_', 'Signature électronique : confirmez avec le mot de passe de votre compte.');
}
$cand = js_call(js_call($GLOBALS['Signataires_'], 'liste', $s, $siteId), 'filter', new JsFn(function($__this, $x = null) use ($nom) {
return js_seq(js_call($GLOBALS['ESign_'], 'norm_', js_get($x, 'nom')), js_call($GLOBALS['ESign_'], 'norm_', $nom));
}));
if (!js_truthy(js_len($cand))) {
js_cf('fail_', js_add(js_add('Choisissez ', $qui), ' dans la liste des signataires du site.'));
}
$mine = js_call($cand, 'find', new JsFn(function($__this, $x = null) use ($s) {
return js_seq(js_get($x, 'user_id'), js_get($s, 'user_id'));
}));
if (!js_truthy($mine)) {
js_cf('fail_', (js_truthy(js_get(js_get($cand, 0), 'user_id')) ? js_add(js_add('Seul(e) ', $nom), ' peut signer en son nom : la signature électronique se fait avec son propre compte.') : js_add($nom, ' n\'a pas de compte de connexion : liez cette personne à un compte (Configuration → Sites et personnel) pour qu\'elle puisse signer électroniquement.')));
}
js_call($__this, 'motDePasse_', $s, $pw);
return js_obj(['nom' => js_get($mine, 'nom'), 'poste' => js_get($mine, 'poste'), 'user_id' => js_get($s, 'user_id')]);
}), 'motDePasse_' => new JsFn(function($__this, $s = null, $pw = null) {
$c = js_call($GLOBALS['CacheService'], 'getScriptCache');
$k = js_add('E:', js_get($s, 'user_id'));
$n = js_cf('Number', (js_truthy($__t0 = js_call($c, 'get', $k)) ? $__t0 : 0));
if (js_ge($n, 5)) {
js_cf('fail_', 'Trop d\'essais de signature. Réessayez dans 15 minutes.');
}
$u = js_call($GLOBALS['Db_'], 'find', 'Users', new JsFn(function($__this, $x = null) use ($s) {
return js_seq(js_get($x, 'user_id'), js_get($s, 'user_id'));
}));
if ((!js_truthy($u) || !js_truthy(js_call($GLOBALS['Auth_'], 'same_', js_call($GLOBALS['Auth_'], 'hash_', js_cf('String', $pw), js_get($u, 'salt')), js_get($u, 'password_hash'))))) {
js_call($c, 'put', $k, js_cf('String', js_add($n, 1)), 900);
js_cf('fail_', 'Mot de passe incorrect : signature refusée.');
}
js_call($c, 'remove', $k);
}), 'moi' => new JsFn(function($__this, $s = null) {
$u = js_call($GLOBALS['Db_'], 'find', 'Users', new JsFn(function($__this, $x = null) use ($s) {
return js_seq(js_get($x, 'user_id'), js_get($s, 'user_id'));
}));
return js_obj(['nom' => (js_truthy($u) ? js_call(js_add(js_add((js_truthy($__t0 = js_get($u, 'prenom')) ? $__t0 : ''), ' '), js_get($u, 'nom')), 'trim') : ''), 'poste' => js_call((js_truthy($__t1 = js_get($GLOBALS['ROLES_'], js_get($s, 'role'))) ? $__t1 : ''), 'replace', js_regex('\\s*\\(.*$', ''), ''), 'user_id' => js_get($s, 'user_id')]);
}), 'sceller' => new JsFn(function($__this, $s = null, $sig = null, $type = null, $id = null, $role = null) {
$ts = js_cf('now_');
$emp = js_call($GLOBALS['Auth_'], 'hex_', js_call($GLOBALS['Utilities'], 'computeHmacSha256Signature', js_call(js_arr([$type, $id, $role, js_get($sig, 'user_id'), js_get($sig, 'nom'), js_get($sig, 'poste'), $ts]), 'join', '|'), js_call($GLOBALS['Auth_'], 'pepper_')));
$code = js_call(js_add(js_add(js_add(js_add(js_call($emp, 'slice', 0, 4), '-'), js_call($emp, 'slice', 4, 8)), '-'), js_call($emp, 'slice', 8, 12)), 'toUpperCase');
js_call($GLOBALS['Db_'], 'insert', 'Signatures', js_obj(['sig_id' => js_cf('newId_', 'SIG'), 'doc_type' => $type, 'doc_id' => $id, 'role' => $role, 'user_id' => js_get($sig, 'user_id'), 'nom' => js_get($sig, 'nom'), 'poste' => js_get($sig, 'poste'), 'date' => $ts, 'empreinte' => $emp, 'code' => $code]));
return $code;
}), 'tous' => new JsFn(function($__this, $type = null) {
$out = js_obj([]);
js_call(js_call(js_call(js_call($GLOBALS['Db_'], 'all', 'Signatures'), 'filter', new JsFn(function($__this, $x = null) use ($type) {
return js_seq(js_get($x, 'doc_type'), $type);
})), 'sort', new JsFn(function($__this, $a = null, $b = null) {
return (js_lt(js_cf('String', js_get($a, 'date')), js_cf('String', js_get($b, 'date'))) ? (-1) : 1);
})), 'forEach', new JsFn(function($__this, $x = null) use ($out, $type) {
js_set($out, js_add(js_add(js_add(js_add($type, ':'), js_get($x, 'doc_id')), ':'), js_get($x, 'role')), js_obj(['code' => js_get($x, 'code'), 'date' => js_call(js_cf('String', js_get($x, 'date')), 'slice', 0, 10), 'nom' => js_get($x, 'nom'), 'poste' => js_get($x, 'poste')]));
}));
return $out;
}), 'pour' => new JsFn(function($__this, $type = null, $id = null) {
$o = js_call($__this, 'tous', $type);
$out = js_arr([]);
js_call(js_call($GLOBALS['Object'], 'keys', $o), 'forEach', new JsFn(function($__this, $k = null) use ($type, $id, $out, $o) {
if (js_seq(js_call($k, 'indexOf', js_add(js_add(js_add($type, ':'), $id), ':')), 0)) {
js_call($out, 'push', js_call($GLOBALS['Object'], 'assign', js_obj(['role' => js_get(js_call($k, 'split', ':'), 2)]), js_get($o, $k)));
}
}));
return $out;
}), 'verifier' => new JsFn(function($__this, $s = null, $p = null) {
$code = js_call(js_call(js_cf('str_', (js_truthy($__t0 = $p) ? js_get($p, 'code') : $__t0)), 'toUpperCase'), 'replace', js_regex('\\s', 'g'), '');
if (!js_truthy($code)) {
js_cf('fail_', 'Saisissez le code de la signature.');
}
$x = js_call($GLOBALS['Db_'], 'find', 'Signatures', new JsFn(function($__this, $y = null) use ($code) {
return js_seq(js_call(js_cf('String', js_get($y, 'code')), 'toUpperCase'), $code);
}));
if (!js_truthy($x)) {
return js_obj(['valide' => false]);
}
$emp = js_call($GLOBALS['Auth_'], 'hex_', js_call($GLOBALS['Utilities'], 'computeHmacSha256Signature', js_call(js_arr([js_get($x, 'doc_type'), js_get($x, 'doc_id'), js_get($x, 'role'), js_get($x, 'user_id'), js_get($x, 'nom'), js_get($x, 'poste'), js_get($x, 'date')]), 'join', '|'), js_call($GLOBALS['Auth_'], 'pepper_')));
return js_obj(['valide' => js_seq($emp, js_get($x, 'empreinte')), 'nom' => js_get($x, 'nom'), 'poste' => js_get($x, 'poste'), 'role' => js_get($x, 'role'), 'doc_type' => js_get($x, 'doc_type'), 'doc_id' => js_get($x, 'doc_id'), 'date' => js_call(js_cf('String', js_get($x, 'date')), 'slice', 0, 10)]);
})]);
$GLOBALS['AttClient_'] = js_obj(['staff_' => new JsFn(function($__this, $s = null) {
return (js_truthy($__t0 = !js_truthy(js_get($s, 'sites'))) ? js_call($GLOBALS['Auth_'], 'can_', $s, 'ATTACHEMENTS', 'edit') : $__t0);
}), 'assertWrite_' => new JsFn(function($__this, $s = null, $siteId = null) {
js_call($GLOBALS['Auth_'], 'assertSite_', $s, $siteId);
if (!js_truthy(js_call($GLOBALS['Auth_'], 'can_', $s, 'ATTACHEMENTS', 'edit'))) {
js_cf('fail_', 'Vous n\'avez pas le droit de modifier les attachements (lecture seule).');
}
}), 'showPrix_' => new JsFn(function($__this, $s = null) {
return js_call($GLOBALS['Auth_'], 'can_', $s, 'VOIR_FINANCES', 'view');
}), 'site_' => new JsFn(function($__this, $siteId = null) {
$x = js_call($GLOBALS['Db_'], 'find', 'Sites', new JsFn(function($__this, $y = null) use ($siteId) {
return js_seq(js_get($y, 'site_id'), $siteId);
}));
if (!js_truthy($x)) {
js_cf('fail_', 'Site invalide.');
}
return $x;
}), 'client_' => new JsFn(function($__this, $siteId = null, $clientId = null) {
js_call($GLOBALS['Clients_'], 'sync_');
$l = js_call($GLOBALS['Clients_'], 'forSite_', $siteId);
if (!js_truthy(js_len($l))) {
js_cf('fail_', 'Aucun client n\'est rattaché à ce site : renseignez-le dans Configuration → Sites et personnel.');
}
if (!js_truthy($clientId)) {
return js_get($l, 0);
}
$c = js_call($l, 'find', new JsFn(function($__this, $x = null) use ($clientId) {
return js_seq(js_get($x, 'client_id'), $clientId);
}));
if (!js_truthy($c)) {
js_cf('fail_', 'Ce client ne fait pas partie des clients du site.');
}
return $c;
}), 'rowClient_' => new JsFn(function($__this, $row = null) {
return (js_truthy($__t0 = (js_truthy($__t1 = js_get($row, 'client_id')) ? $__t1 : js_get((js_truthy($__t2 = js_call($GLOBALS['Clients_'], 'principal_', js_get($row, 'site_id'))) ? $__t2 : js_obj([])), 'client_id'))) ? $__t0 : '');
}), 'dateKey_' => new JsFn(function($__this, $d = null) {
return js_call(js_cf('String', $d), 'slice', 0, 10);
}), 'locked_' => new JsFn(function($__this, $siteId = null, $mois = null, $clientId = null) {
$self = $__this;
return !!js_truthy(js_call($GLOBALS['Db_'], 'find', 'Att_Client_Mois', new JsFn(function($__this, $m = null) use ($siteId, $mois, $self, $clientId) {
return (js_truthy($__t0 = (js_truthy($__t1 = (js_truthy($__t2 = js_seq(js_get($m, 'site_id'), $siteId)) ? js_seq(js_get($m, 'mois'), $mois) : $__t2)) ? js_seq(js_get($m, 'statut'), 'VALIDE') : $__t1)) ? js_seq(js_call($self, 'rowClient_', $m), $clientId) : $__t0);
})));
}), 'tarifs_' => new JsFn(function($__this, $siteId = null, $clientId = null) {
$t = js_obj([]);
$self = $__this;
js_call(js_call($GLOBALS['Db_'], 'all', 'Tarifs_Repas'), 'forEach', new JsFn(function($__this, $x = null) use ($siteId, $self, $clientId, $t) {
if (((js_seq(js_get($x, 'site_id'), $siteId) && js_seq(js_call($self, 'rowClient_', $x), $clientId)) && !js_seq(js_get($x, 'prix_vente'), ''))) {
js_set($t, js_get($x, 'repas_type'), js_cf('Number', js_get($x, 'prix_vente')));
}
}));
return $t;
}), 'prepares_' => new JsFn(function($__this, $siteId = null, $clientId = null, $date = null, $avecDefaut = null) {
$par = js_obj([]);
$self = $__this;
$rows = js_arr([]);
$defaut = js_obj([]);
if (js_truthy($avecDefaut)) {
js_call(js_call($GLOBALS['Db_'], 'all', 'Effectifs_Contrat'), 'forEach', new JsFn(function($__this, $c = null) use ($siteId, $clientId, $defaut) {
if ((js_seq(js_get($c, 'site_id'), $siteId) && js_seq(js_get($c, 'client_id'), $clientId))) {
js_set($defaut, js_get($c, 'repas_type'), js_cf('Number', js_get($c, 'effectif')));
}
}));
}
js_call(js_call($GLOBALS['Db_'], 'all', 'Effectifs_Journaliers'), 'forEach', new JsFn(function($__this, $e = null) use ($siteId, $self, $date, $clientId, $rows) {
if (((js_seq(js_get($e, 'site_id'), $siteId) && js_seq(js_call($self, 'dateKey_', js_get($e, 'date')), $date)) && js_seq(js_call($self, 'rowClient_', $e), $clientId))) {
js_call($rows, 'push', $e);
}
}));
js_call($GLOBALS['ATT_DESIGNATIONS_'], 'forEach', new JsFn(function($__this, $d = null) use ($rows, $defaut, $par) {
$tot = null;
js_call($rows, 'forEach', new JsFn(function($__this, $e = null) use ($d, &$tot) {
if (js_lt(js_call((js_truthy($__t0 = js_get($d, 'src')) ? $__t0 : js_arr([])), 'indexOf', js_get($e, 'repas_type')), 0)) {
return null;
}
$v = ((!js_seq(js_get($e, 'prepares'), '') && !js_eq(js_get($e, 'prepares'), null)) ? js_cf('Number', js_get($e, 'prepares')) : ((!js_seq(js_get($e, 'prevus'), '') && !js_eq(js_get($e, 'prevus'), null)) ? js_cf('Number', js_get($e, 'prevus')) : null));
if (!js_eq($v, null)) {
($tot = js_add((js_truthy($__t1 = $tot) ? $__t1 : 0), $v));
}
}));
if (js_eq($tot, null)) {
js_call((js_truthy($__t0 = js_get($d, 'src')) ? $__t0 : js_arr([])), 'forEach', new JsFn(function($__this, $t = null) use ($defaut, &$tot) {
if (!js_eq(js_get($defaut, $t), null)) {
($tot = js_add((js_truthy($__t0 = $tot) ? $__t0 : 0), js_get($defaut, $t)));
}
}));
}
if (!js_eq($tot, null)) {
js_set($par, js_get($d, 'code'), $tot);
}
}));
return $par;
}), 'syncEffectifs_' => new JsFn(function($__this, $att = null, $lignes = null, $signe = null) {
$siteId = js_get($att, 'site_id');
$cid = js_call($__this, 'rowClient_', $att);
$date = js_call($__this, 'dateKey_', js_get($att, 'date'));
$self = $__this;
$nb = js_obj([]);
js_call($lignes, 'forEach', new JsFn(function($__this, $l = null) use ($nb) {
js_set($nb, js_get($l, 'repas_type'), (js_truthy($__t0 = js_cf('Number', js_get($l, 'nombre'))) ? $__t0 : 0));
}));
$rows = js_obj([]);
js_call(js_call($GLOBALS['Db_'], 'all', 'Effectifs_Journaliers'), 'forEach', new JsFn(function($__this, $e = null) use ($siteId, $self, $date, $cid, $rows) {
if (((js_seq(js_get($e, 'site_id'), $siteId) && js_seq(js_call($self, 'dateKey_', js_get($e, 'date')), $date)) && js_seq(js_call($self, 'rowClient_', $e), $cid))) {
js_set($rows, js_get($e, 'repas_type'), $e);
}
}));
$codes = js_obj([]);
js_call(js_call($GLOBALS['Db_'], 'all', 'Types_Repas'), 'forEach', new JsFn(function($__this, $t = null) use ($codes) {
js_set($codes, js_get($t, 'code'), true);
}));
js_call($GLOBALS['ATT_DESIGNATIONS_'], 'forEach', new JsFn(function($__this, $d = null) use ($codes, $signe, $nb, $rows, $cid, $date, $siteId) {
if ((js_truthy(js_get($d, 'boisson')) || !js_truthy(js_get($codes, js_get($d, 'code'))))) {
return null;
}
$v = (js_truthy($signe) ? (js_truthy($__t0 = js_get($nb, js_get($d, 'code'))) ? $__t0 : 0) : 0);
$ex = js_get($rows, js_get($d, 'code'));
if (js_truthy($ex)) {
js_call($GLOBALS['Db_'], 'update', 'Effectifs_Journaliers', 'eff_id', js_get($ex, 'eff_id'), js_obj(['client_id' => $cid, 'servis' => $v, 'factures' => $v, 'updated_at' => js_cf('now_')]));
} else {
if ((js_truthy($signe) && js_gt($v, 0))) {
js_call($GLOBALS['Db_'], 'insert', 'Effectifs_Journaliers', js_obj(['eff_id' => js_cf('newId_', 'EFF'), 'date' => $date, 'site_id' => $siteId, 'client_id' => $cid, 'repas_type' => js_get($d, 'code'), 'prevus' => '', 'prepares' => '', 'servis' => $v, 'factures' => $v, 'saisi_par' => '', 'updated_at' => js_cf('now_')]));
}
}
}));
}), 'findDay_' => new JsFn(function($__this, $siteId = null, $clientId = null, $date = null) {
$self = $__this;
return js_call($GLOBALS['Db_'], 'find', 'Att_Client_Jours', new JsFn(function($__this, $x = null) use ($siteId, $self, $clientId, $date) {
return (js_truthy($__t0 = (js_truthy($__t1 = js_seq(js_get($x, 'site_id'), $siteId)) ? js_seq(js_call($self, 'rowClient_', $x), $clientId) : $__t1)) ? js_seq(js_call($self, 'dateKey_', js_get($x, 'date')), $date) : $__t0);
}));
}), 'caMois_' => new JsFn(function($__this, $siteId = null, $mois = null) {
js_cf('ensureAttSheets_');
$rng = js_cf('monthRange_', $mois);
$self = $__this;
$ids = js_obj([]);
js_call(js_call($GLOBALS['Db_'], 'all', 'Att_Client_Jours'), 'forEach', new JsFn(function($__this, $a = null) use ($self, $siteId, $rng, $ids) {
$d = js_call($self, 'dateKey_', js_get($a, 'date'));
if ((((js_seq(js_get($a, 'site_id'), $siteId) && js_seq(js_get($a, 'statut'), 'SIGNE')) && js_ge($d, js_get($rng, 'start'))) && js_le($d, js_get($rng, 'end')))) {
js_set($ids, js_get($a, 'attc_id'), true);
}
}));
return js_cf('round2_', js_call(js_call($GLOBALS['Db_'], 'all', 'Att_Client_Lignes'), 'reduce', new JsFn(function($__this, $t = null, $l = null) use ($ids) {
return (js_truthy(js_get($ids, js_get($l, 'attc_id'))) ? js_add($t, js_cf('Number', (js_truthy($__t0 = js_get($l, 'montant')) ? $__t0 : 0))) : $t);
}), 0));
}), 'day' => new JsFn(function($__this, $s = null, $p = null) {
js_cf('ensureAttSheets_');
$siteId = js_cf('pickSite_', $s, $p);
$date = js_cf('pickDate_', $p);
$site = js_call($__this, 'site_', $siteId);
$showPrix = js_call($__this, 'showPrix_', $s);
$cli = js_call($__this, 'client_', $siteId, js_cf('str_', (js_truthy($__t0 = $p) ? js_get($p, 'client_id') : $__t0)));
$clients = js_call($GLOBALS['Clients_'], 'forSite_', $siteId);
$att = js_call($__this, 'findDay_', $siteId, js_get($cli, 'client_id'), $date);
$saved = js_obj([]);
$tarifs = js_call($__this, 'tarifs_', $siteId, js_get($cli, 'client_id'));
$pre = js_obj([]);
if (js_truthy($att)) {
js_call(js_call($GLOBALS['Db_'], 'all', 'Att_Client_Lignes'), 'forEach', new JsFn(function($__this, $l = null) use ($att, $saved) {
if (js_seq(js_get($l, 'attc_id'), js_get($att, 'attc_id'))) {
js_set($saved, js_get($l, 'repas_type'), $l);
}
}));
}
$prep = js_call($__this, 'prepares_', $siteId, js_get($cli, 'client_id'), $date, true);
if (!js_truthy($att)) {
js_call($GLOBALS['ATT_DESIGNATIONS_'], 'forEach', new JsFn(function($__this, $d = null) use ($prep, $pre) {
if (!js_eq(js_get($prep, js_get($d, 'code')), null)) {
js_set($pre, js_get($d, 'code'), js_get($prep, js_get($d, 'code')));
}
}));
}
$lignes = js_call($GLOBALS['ATT_DESIGNATIONS_'], 'map', new JsFn(function($__this, $d = null) use ($saved, $pre, $prep, $showPrix, $tarifs) {
$l = js_get($saved, js_get($d, 'code'));
return js_obj(['code' => js_get($d, 'code'), 'fr' => js_get($d, 'fr'), 'ar' => js_get($d, 'ar'), 'boisson' => !!js_truthy(js_get($d, 'boisson')), 'nombre' => (js_truthy($l) ? js_cf('Number', js_get($l, 'nombre')) : (js_truthy($__t0 = js_get($pre, js_get($d, 'code'))) ? $__t0 : 0)), 'prepares' => (!js_eq(js_get($prep, js_get($d, 'code')), null) ? js_get($prep, js_get($d, 'code')) : null), 'observation' => (js_truthy($l) ? js_get($l, 'observation') : ''), 'prix_unitaire' => (js_truthy($showPrix) ? ((js_truthy($l) && !js_seq(js_get($l, 'prix_unitaire'), '')) ? js_cf('Number', js_get($l, 'prix_unitaire')) : (!js_eq(js_get($tarifs, js_get($d, 'code')), null) ? js_get($tarifs, js_get($d, 'code')) : '')) : ''), 'montant' => ((js_truthy($showPrix) && js_truthy($l)) ? js_cf('Number', (js_truthy($__t1 = js_get($l, 'montant')) ? $__t1 : 0)) : '')]);
}));
$users = js_call($GLOBALS['Db_'], 'all', 'Users');
return js_obj(['site_id' => $siteId, 'site_nom' => js_get($site, 'nom'), 'client_id' => js_get($cli, 'client_id'), 'client_nom' => js_get($cli, 'nom'), 'clients' => $clients, 'sites' => js_cf('siteList_', $s), 'date' => $date, 'lignes' => $lignes, 'prerempli' => (js_truthy($__t1 = !js_truthy($att)) ? js_gt(js_len(js_call($GLOBALS['Object'], 'keys', $pre)), 0) : $__t1), 'showPrix' => $showPrix, 'att' => (js_truthy($att) ? js_obj(['attc_id' => js_get($att, 'attc_id'), 'statut' => js_get($att, 'statut'), 'obs_client' => js_get($att, 'obs_client'), 'obs_prestataire' => js_get($att, 'obs_prestataire'), 'sortie_extra' => js_get($att, 'sortie_extra'), 'signe_client_nom' => js_get($att, 'signe_client_nom'), 'signe_client_qualite' => (js_truthy($__t2 = js_get($att, 'signe_client_qualite')) ? $__t2 : ''), 'presta_nom' => (js_truthy($__t3 = js_get($att, 'presta_nom')) ? $__t3 : ''), 'presta_poste' => (js_truthy($__t4 = js_get($att, 'presta_poste')) ? $__t4 : ''), 'date_signature' => js_get($att, 'date_signature'), 'signe_par_nom' => js_cf('userName_', $users, js_get($att, 'signe_par'))]) : null), 'sceaux' => js_call($GLOBALS['ESign_'], 'tous', 'att_jour'), 'signataires' => js_call($GLOBALS['Signataires_'], 'liste', $s, $siteId), 'canWrite' => js_call($GLOBALS['Auth_'], 'can_', $s, 'ATTACHEMENTS', 'edit'), 'canReopen' => js_call($__this, 'staff_', $s), 'verrouille' => js_call($__this, 'locked_', $siteId, js_call($date, 'slice', 0, 7), js_get($cli, 'client_id')), 'total_repas' => js_call($lignes, 'reduce', new JsFn(function($__this, $t = null, $l = null) {
return (js_truthy(js_get($l, 'boisson')) ? $t : js_add($t, js_get($l, 'nombre')));
}), 0), 'montant' => (((js_truthy($showPrix) && js_truthy($att)) && js_seq(js_get($att, 'statut'), 'SIGNE')) ? js_cf('round2_', js_call($lignes, 'reduce', new JsFn(function($__this, $t = null, $l = null) {
return js_add($t, (js_truthy($__t0 = js_cf('Number', js_get($l, 'montant'))) ? $__t0 : 0));
}), 0)) : null)]);
}), 'saveDay' => new JsFn(function($__this, $s = null, $p = null) {
js_cf('ensureAttSheets_');
$siteId = js_cf('str_', js_get($p, 'site_id'));
$date = js_cf('str_', js_get($p, 'date'));
js_call($__this, 'site_', $siteId);
js_call($__this, 'assertWrite_', $s, $siteId);
$cli = js_call($__this, 'client_', $siteId, js_cf('str_', js_get($p, 'client_id')));
if (!js_truthy(js_cf('isDate_', $date))) {
js_cf('fail_', 'Date invalide.');
}
if (js_truthy(js_call($__this, 'locked_', $siteId, js_call($date, 'slice', 0, 7), js_get($cli, 'client_id')))) {
js_cf('fail_', 'Le mois est validé : cet attachement ne peut plus être modifié.');
}
$att = js_call($__this, 'findDay_', $siteId, js_get($cli, 'client_id'), $date);
if ((js_truthy($att) && js_seq(js_get($att, 'statut'), 'SIGNE'))) {
js_cf('fail_', 'Cet attachement est signé par le client : demandez sa réouverture au service habilité.');
}
$codes = js_obj([]);
js_call($GLOBALS['ATT_DESIGNATIONS_'], 'forEach', new JsFn(function($__this, $d = null) use ($codes) {
js_set($codes, js_get($d, 'code'), true);
}));
$lignes = js_call(js_call(js_call((js_truthy($__t0 = js_get($p, 'lignes')) ? $__t0 : js_arr([])), 'filter', new JsFn(function($__this, $l = null) use ($codes) {
return js_get($codes, js_get($l, 'repas_type'));
})), 'map', new JsFn(function($__this, $l = null) {
$n = js_cf('num_', js_get($l, 'nombre'), 'Nombre');
return js_obj(['repas_type' => js_get($l, 'repas_type'), 'nombre' => (js_seq($n, '') ? 0 : js_call($GLOBALS['Math'], 'round', $n)), 'observation' => js_cf('str_', js_get($l, 'observation'))]);
})), 'filter', new JsFn(function($__this, $l = null) {
return (js_truthy($__t0 = js_gt(js_get($l, 'nombre'), 0)) ? $__t0 : js_get($l, 'observation'));
}));
$head = js_obj(['obs_client' => js_cf('str_', js_get($p, 'obs_client')), 'obs_prestataire' => js_cf('str_', js_get($p, 'obs_prestataire')), 'sortie_extra' => js_cf('str_', js_get($p, 'sortie_extra')), 'updated_at' => js_cf('now_')]);
if (js_truthy($att)) {
js_call($GLOBALS['Db_'], 'update', 'Att_Client_Jours', 'attc_id', js_get($att, 'attc_id'), $head);
} else {
($att = js_call($GLOBALS['Object'], 'assign', js_obj(['attc_id' => js_cf('newId_', 'ATC'), 'date' => $date, 'site_id' => $siteId, 'client_id' => js_get($cli, 'client_id'), 'statut' => 'BROUILLON', 'signe_client_nom' => '', 'date_signature' => '', 'signe_par' => '', 'cree_par' => js_get($s, 'user_id')]), $head));
js_call($GLOBALS['Db_'], 'insert', 'Att_Client_Jours', $att);
}
js_call($GLOBALS['Db_'], 'replace', 'Att_Client_Lignes', new JsFn(function($__this, $o = null) use (&$att) {
return js_seq(js_get($o, 'attc_id'), js_get($att, 'attc_id'));
}), js_call($lignes, 'map', new JsFn(function($__this, $l = null) use (&$att) {
return js_obj(['ligne_id' => js_cf('newId_', 'ACL'), 'attc_id' => js_get($att, 'attc_id'), 'repas_type' => js_get($l, 'repas_type'), 'nombre' => js_get($l, 'nombre'), 'prix_unitaire' => '', 'montant' => '', 'observation' => js_get($l, 'observation')]);
})));
js_cf('audit_', $s, 'SAVE', 'Att_Client_Jours', js_get($att, 'attc_id'), js_obj(['site' => $siteId, 'client' => js_get($cli, 'nom'), 'date' => $date]));
return js_call($__this, 'day', $s, js_obj(['site_id' => $siteId, 'client_id' => js_get($cli, 'client_id'), 'date' => $date]));
}), 'signDay' => new JsFn(function($__this, $s = null, $p = null) {
js_cf('ensureAttSheets_');
$att = js_call($GLOBALS['Db_'], 'find', 'Att_Client_Jours', new JsFn(function($__this, $x = null) use ($p) {
return js_seq(js_get($x, 'attc_id'), js_get($p, 'attc_id'));
}));
if (!js_truthy($att)) {
js_cf('fail_', 'Attachement introuvable : enregistrez-le d\'abord.');
}
js_call($__this, 'assertWrite_', $s, js_get($att, 'site_id'));
$cid = js_call($__this, 'rowClient_', $att);
js_call($__this, 'client_', js_get($att, 'site_id'), $cid);
if (js_seq(js_get($att, 'statut'), 'SIGNE')) {
js_cf('fail_', 'Cet attachement est déjà signé.');
}
$mois = js_call(js_call($__this, 'dateKey_', js_get($att, 'date')), 'slice', 0, 7);
if (js_truthy(js_call($__this, 'locked_', js_get($att, 'site_id'), $mois, $cid))) {
js_cf('fail_', 'Le mois est validé.');
}
$nom = js_cf('str_', js_get($p, 'signe_client_nom'));
if (!js_truthy($nom)) {
js_cf('fail_', 'Indiquez le nom de la personne qui a signé pour le client.');
}
$presta = js_call($GLOBALS['ESign_'], 'exiger', $s, $p, js_get($att, 'site_id'), 'presta_nom', 'presta_poste', 'le représentant du prestataire qui signe');
$lignes = js_call(js_call($GLOBALS['Db_'], 'all', 'Att_Client_Lignes'), 'filter', new JsFn(function($__this, $l = null) use ($att) {
return js_seq(js_get($l, 'attc_id'), js_get($att, 'attc_id'));
}));
if (!js_truthy(js_call($lignes, 'some', new JsFn(function($__this, $l = null) {
return js_gt(js_cf('Number', js_get($l, 'nombre')), 0);
})))) {
js_cf('fail_', 'Aucun repas à signer : saisissez au moins un nombre.');
}
$prep = js_call($__this, 'prepares_', js_get($att, 'site_id'), $cid, js_call($__this, 'dateKey_', js_get($att, 'date')));
$parCode = js_obj([]);
js_call($lignes, 'forEach', new JsFn(function($__this, $l = null) use ($parCode) {
js_set($parCode, js_get($l, 'repas_type'), $l);
}));
js_call($GLOBALS['ATT_DESIGNATIONS_'], 'forEach', new JsFn(function($__this, $d = null) use ($prep, $parCode) {
if ((js_truthy(js_get($d, 'boisson')) || js_eq(js_get($prep, js_get($d, 'code')), null))) {
return null;
}
$l = js_get($parCode, js_get($d, 'code'));
$n = (js_truthy($l) ? js_cf('Number', js_get($l, 'nombre')) : 0);
if ((!js_seq($n, js_get($prep, js_get($d, 'code'))) && !js_truthy(js_cf('str_', (js_truthy($l) ? js_get($l, 'observation') : ''))))) {
js_cf('fail_', js_add(js_add(js_add(js_add(js_add(js_add('« ', js_get($d, 'fr')), ' » : '), $n), ' sur l\'attachement pour '), js_get($prep, js_get($d, 'code'))), ' préparés. Indiquez le motif de l\'écart dans l\'observation de la ligne.'));
}
}));
$tarifs = js_call($__this, 'tarifs_', js_get($att, 'site_id'), $cid);
js_call($GLOBALS['Db_'], 'replace', 'Att_Client_Lignes', new JsFn(function($__this, $o = null) use ($att) {
return js_seq(js_get($o, 'attc_id'), js_get($att, 'attc_id'));
}), js_call($lignes, 'map', new JsFn(function($__this, $l = null) use ($tarifs) {
$pu = (!js_eq(js_get($tarifs, js_get($l, 'repas_type')), null) ? js_get($tarifs, js_get($l, 'repas_type')) : '');
return js_call($GLOBALS['Object'], 'assign', js_obj([]), $l, js_obj(['prix_unitaire' => $pu, 'montant' => (js_seq($pu, '') ? 0 : js_cf('round2_', js_mul(js_cf('Number', js_get($l, 'nombre')), $pu)))]));
})));
js_call($GLOBALS['Db_'], 'update', 'Att_Client_Jours', 'attc_id', js_get($att, 'attc_id'), js_obj(['client_id' => $cid, 'statut' => 'SIGNE', 'signe_client_nom' => $nom, 'signe_client_qualite' => js_cf('str_', js_get($p, 'signe_client_qualite')), 'presta_nom' => js_get($presta, 'nom'), 'presta_poste' => js_get($presta, 'poste'), 'date_signature' => js_cf('now_'), 'signe_par' => js_get($s, 'user_id'), 'updated_at' => js_cf('now_')]));
js_call($GLOBALS['ESign_'], 'sceller', $s, $presta, 'att_jour', js_get($att, 'attc_id'), 'prestataire');
js_call($__this, 'syncEffectifs_', $att, $lignes, true);
js_cf('audit_', $s, 'SIGN', 'Att_Client_Jours', js_get($att, 'attc_id'), js_obj(['client' => $nom]));
return js_call($__this, 'day', $s, js_obj(['site_id' => js_get($att, 'site_id'), 'client_id' => $cid, 'date' => js_call($__this, 'dateKey_', js_get($att, 'date'))]));
}), 'reopenDay' => new JsFn(function($__this, $s = null, $p = null) {
js_cf('ensureAttSheets_');
if (!js_truthy(js_call($__this, 'staff_', $s))) {
js_cf('fail_', 'Vous n\'avez pas le droit de rouvrir un attachement signé.');
}
$att = js_call($GLOBALS['Db_'], 'find', 'Att_Client_Jours', new JsFn(function($__this, $x = null) use ($p) {
return js_seq(js_get($x, 'attc_id'), js_get($p, 'attc_id'));
}));
if (!js_truthy($att)) {
js_cf('fail_', 'Attachement introuvable.');
}
$cid = js_call($__this, 'rowClient_', $att);
if (js_truthy(js_call($__this, 'locked_', js_get($att, 'site_id'), js_call(js_call($__this, 'dateKey_', js_get($att, 'date')), 'slice', 0, 7), $cid))) {
js_cf('fail_', 'Le mois est validé : réouvrez d\'abord le mois (Gérant).');
}
js_call($GLOBALS['Db_'], 'update', 'Att_Client_Jours', 'attc_id', js_get($att, 'attc_id'), js_obj(['client_id' => $cid, 'statut' => 'BROUILLON', 'signe_client_nom' => '', 'signe_client_qualite' => '', 'presta_nom' => '', 'presta_poste' => '', 'date_signature' => '', 'signe_par' => '', 'updated_at' => js_cf('now_')]));
js_call($__this, 'syncEffectifs_', $att, js_call(js_call($GLOBALS['Db_'], 'all', 'Att_Client_Lignes'), 'filter', new JsFn(function($__this, $l = null) use ($att) {
return js_seq(js_get($l, 'attc_id'), js_get($att, 'attc_id'));
})), false);
js_cf('audit_', $s, 'REOPEN', 'Att_Client_Jours', js_get($att, 'attc_id'));
return js_call($__this, 'day', $s, js_obj(['site_id' => js_get($att, 'site_id'), 'client_id' => $cid, 'date' => js_call($__this, 'dateKey_', js_get($att, 'date'))]));
}), 'month' => new JsFn(function($__this, $s = null, $p = null) {
js_cf('ensureAttSheets_');
$siteId = js_cf('pickSite_', $s, $p);
$mois = (js_truthy(js_call(js_regex('^\\d{4}-\\d{2}$', ''), 'test', js_cf('str_', (js_truthy($__t0 = $p) ? js_get($p, 'mois') : $__t0)))) ? js_get($p, 'mois') : js_call(js_cf('today_'), 'slice', 0, 7));
$site = js_call($__this, 'site_', $siteId);
$showPrix = js_call($__this, 'showPrix_', $s);
$cli = js_call($__this, 'client_', $siteId, js_cf('str_', (js_truthy($__t1 = $p) ? js_get($p, 'client_id') : $__t1)));
$cid = js_get($cli, 'client_id');
$rng = js_cf('monthRange_', $mois);
$self = $__this;
$rec = js_call($GLOBALS['Db_'], 'find', 'Att_Client_Mois', new JsFn(function($__this, $m = null) use ($siteId, $mois, $self, $cid) {
return (js_truthy($__t0 = (js_truthy($__t1 = js_seq(js_get($m, 'site_id'), $siteId)) ? js_seq(js_get($m, 'mois'), $mois) : $__t1)) ? js_seq(js_call($self, 'rowClient_', $m), $cid) : $__t0);
}));
$users = js_call($GLOBALS['Db_'], 'all', 'Users');
$base = js_obj(['site_id' => $siteId, 'site_nom' => js_get($site, 'nom'), 'client_id' => $cid, 'client_nom' => js_get($cli, 'nom'), 'clients' => js_call($GLOBALS['Clients_'], 'forSite_', $siteId), 'sites' => js_cf('siteList_', $s), 'mois' => $mois, 'showPrix' => $showPrix, 'canValidate' => js_call($__this, 'staff_', $s), 'isAdmin' => js_seq(js_get($s, 'role'), 'ADMIN'), 'statut' => (js_truthy($rec) ? js_get($rec, 'statut') : 'BROUILLON'), 'decision' => (js_truthy($rec) ? js_get($rec, 'decision') : ''), 'attm_id' => (js_truthy($rec) ? js_get($rec, 'attm_id') : ''), 'sceaux' => js_call($GLOBALS['ESign_'], 'tous', 'att_mois'), 'signataires' => js_call($GLOBALS['Signataires_'], 'liste', $s, $siteId), 'client_signataire' => (js_truthy($rec) ? (js_truthy($__t2 = js_get($rec, 'client_signataire')) ? $__t2 : '') : ''), 'client_qualite' => (js_truthy($rec) ? (js_truthy($__t3 = js_get($rec, 'client_qualite')) ? $__t3 : '') : ''), 'presta_nom' => (js_truthy($rec) ? (js_truthy($__t4 = js_get($rec, 'presta_nom')) ? $__t4 : '') : ''), 'presta_poste' => (js_truthy($rec) ? (js_truthy($__t5 = js_get($rec, 'presta_poste')) ? $__t5 : '') : ''), 'date_validation' => (js_truthy($rec) ? js_get($rec, 'date_validation') : ''), 'valide_par_nom' => (js_truthy($rec) ? js_cf('userName_', $users, js_get($rec, 'valide_par')) : '')]);
if ((js_truthy($rec) && js_seq(js_get($rec, 'statut'), 'VALIDE'))) {
$g = js_call($GLOBALS['JSON'], 'parse', (js_truthy($__t6 = js_get($rec, 'grille_json')) ? $__t6 : '{}'));
return js_call($GLOBALS['Object'], 'assign', $base, $g, js_obj(['montant' => (js_truthy($showPrix) ? js_cf('Number', (js_truthy($__t7 = js_get($rec, 'montant_total')) ? $__t7 : 0)) : null), 'figee' => true]));
}
$jours = js_obj([]);
$ids = js_obj([]);
js_call(js_call($GLOBALS['Db_'], 'all', 'Att_Client_Jours'), 'forEach', new JsFn(function($__this, $a = null) use ($self, $siteId, $cid, $rng, $jours, $ids) {
$d = js_call($self, 'dateKey_', js_get($a, 'date'));
if ((((js_seq(js_get($a, 'site_id'), $siteId) && js_seq(js_call($self, 'rowClient_', $a), $cid)) && js_ge($d, js_get($rng, 'start'))) && js_le($d, js_get($rng, 'end')))) {
js_set($jours, $d, $a);
js_set($ids, js_get($a, 'attc_id'), $d);
}
}));
$cnt = js_obj([]);
$ligMontant = js_obj([]);
js_call(js_call($GLOBALS['Db_'], 'all', 'Att_Client_Lignes'), 'forEach', new JsFn(function($__this, $l = null) use ($ids, $jours, $cnt, $ligMontant) {
$d = js_get($ids, js_get($l, 'attc_id'));
if ((!js_truthy($d) || !js_seq(js_get(js_get($jours, $d), 'statut'), 'SIGNE'))) {
return null;
}
js_set(js_set($cnt, $d, (js_truthy($__t0 = js_get($cnt, $d)) ? $__t0 : js_obj([]))), js_get($l, 'repas_type'), js_add((js_truthy($__t1 = js_get(js_get($cnt, $d), js_get($l, 'repas_type'))) ? $__t1 : 0), js_cf('Number', (js_truthy($__t2 = js_get($l, 'nombre')) ? $__t2 : 0))));
js_set($ligMontant, $d, js_add((js_truthy($__t3 = js_get($ligMontant, $d)) ? $__t3 : 0), js_cf('Number', (js_truthy($__t4 = js_get($l, 'montant')) ? $__t4 : 0))));
}));
$totaux = js_obj([]);
$grille = js_arr([]);
$nSignes = 0;
$nBrouillon = 0;
$montant = 0;
for ($d = js_get($rng, 'start'); js_le($d, js_get($rng, 'end')); ($d = js_cf('addDaysStr_', $d, 1))) {
$a = js_get($jours, $d);
$c = (js_truthy($__t8 = js_get($cnt, $d)) ? $__t8 : js_obj([]));
if (js_truthy($a)) {
if (js_seq(js_get($a, 'statut'), 'SIGNE')) {
($nSignes++);
} else {
($nBrouillon++);
}
}
js_call(js_call($GLOBALS['Object'], 'keys', $c), 'forEach', new JsFn(function($__this, $k = null) use ($totaux, $c) {
js_set($totaux, $k, js_add((js_truthy($__t0 = js_get($totaux, $k)) ? $__t0 : 0), js_get($c, $k)));
}));
($montant = js_add($montant, (js_truthy($__t9 = js_get($ligMontant, $d)) ? $__t9 : 0)));
js_call($grille, 'push', js_obj(['date' => $d, 'statut' => (js_truthy($a) ? js_get($a, 'statut') : ''), 'compte' => $c, 'observation' => (js_truthy($a) ? js_get($a, 'obs_client') : '')]));
}
$colonnes = js_call(js_call($GLOBALS['ATT_DESIGNATIONS_'], 'filter', new JsFn(function($__this, $x = null) use ($totaux) {
return (js_truthy($__t0 = js_ge(js_call($GLOBALS['ATT_COLS_MOIS_'], 'indexOf', js_get($x, 'code')), 0)) ? $__t0 : js_gt(js_get($totaux, js_get($x, 'code')), 0));
})), 'map', new JsFn(function($__this, $x = null) {
return js_obj(['code' => js_get($x, 'code'), 'fr' => js_get($x, 'fr'), 'ar' => js_get($x, 'ar')]);
}));
$totalRepas = js_call($GLOBALS['ATT_DESIGNATIONS_'], 'reduce', new JsFn(function($__this, $t = null, $x = null) use ($totaux) {
return (js_truthy(js_get($x, 'boisson')) ? $t : js_add($t, (js_truthy($__t0 = js_get($totaux, js_get($x, 'code'))) ? $__t0 : 0)));
}), 0);
return js_call($GLOBALS['Object'], 'assign', $base, js_obj(['colonnes' => $colonnes, 'grille' => $grille, 'totaux' => $totaux, 'total_repas' => $totalRepas, 'jours_signes' => $nSignes, 'jours_brouillon' => $nBrouillon, 'montant' => (js_truthy($showPrix) ? js_cf('round2_', $montant) : null), 'figee' => false, 'montant_interne' => js_cf('round2_', $montant)]));
}), 'validateMonth' => new JsFn(function($__this, $s = null, $p = null) {
js_cf('ensureAttSheets_');
if (!js_truthy(js_call($__this, 'staff_', $s))) {
js_cf('fail_', 'Vous n\'avez pas le droit de valider les attachements.');
}
$siteId = js_cf('str_', js_get($p, 'site_id'));
$mois = js_cf('str_', js_get($p, 'mois'));
js_call($GLOBALS['Auth_'], 'assertSite_', $s, $siteId);
$m = js_call($__this, 'month', $s, js_obj(['site_id' => $siteId, 'client_id' => js_get($p, 'client_id'), 'mois' => $mois]));
$cid = js_get($m, 'client_id');
if (js_truthy(js_get($m, 'figee'))) {
js_cf('fail_', 'Ce mois est déjà validé.');
}
if (js_gt(js_get($m, 'jours_brouillon'), 0)) {
js_cf('fail_', js_add(js_get($m, 'jours_brouillon'), ' jour(s) ne sont pas encore signés par le client : signez-les ou supprimez leurs nombres avant de valider.'));
}
if (js_seq(js_get($m, 'jours_signes'), 0)) {
js_cf('fail_', 'Aucun attachement signé pour ce mois.');
}
$cl = js_call($GLOBALS['Signataires_'], 'exiger', js_get($p, 'client_signataire'), js_get($p, 'client_qualite'), 'du signataire du client (attachement mensuel)');
$pr = js_call($GLOBALS['ESign_'], 'exiger', $s, $p, $siteId, 'presta_nom', 'presta_poste', 'le représentant du prestataire (attachement mensuel)');
$rec = js_obj(['mois' => $mois, 'site_id' => $siteId, 'client_id' => $cid, 'statut' => 'VALIDE', 'total_repas' => js_get($m, 'total_repas'), 'montant_total' => js_get($m, 'montant_interne'), 'grille_json' => js_call($GLOBALS['JSON'], 'stringify', js_obj(['colonnes' => js_get($m, 'colonnes'), 'grille' => js_get($m, 'grille'), 'totaux' => js_get($m, 'totaux'), 'total_repas' => js_get($m, 'total_repas'), 'jours_signes' => js_get($m, 'jours_signes'), 'jours_brouillon' => 0])), 'valide_par' => js_get($s, 'user_id'), 'date_validation' => js_cf('now_'), 'decision' => js_cf('str_', js_get($p, 'decision')), 'genere_par' => js_get($s, 'user_id'), 'updated_at' => js_cf('now_'), 'client_signataire' => js_get($cl, 'nom'), 'client_qualite' => js_get($cl, 'poste'), 'presta_nom' => js_get($pr, 'nom'), 'presta_poste' => js_get($pr, 'poste'), 'date_signature_mois' => js_cf('now_')]);
$self = $__this;
$ex = js_call($GLOBALS['Db_'], 'find', 'Att_Client_Mois', new JsFn(function($__this, $x = null) use ($siteId, $mois, $self, $cid) {
return (js_truthy($__t0 = (js_truthy($__t1 = js_seq(js_get($x, 'site_id'), $siteId)) ? js_seq(js_get($x, 'mois'), $mois) : $__t1)) ? js_seq(js_call($self, 'rowClient_', $x), $cid) : $__t0);
}));
$attmId = (js_truthy($ex) ? js_get($ex, 'attm_id') : js_cf('newId_', 'ATM'));
if (js_truthy($ex)) {
js_call($GLOBALS['Db_'], 'update', 'Att_Client_Mois', 'attm_id', js_get($ex, 'attm_id'), $rec);
} else {
js_call($GLOBALS['Db_'], 'insert', 'Att_Client_Mois', js_call($GLOBALS['Object'], 'assign', js_obj(['attm_id' => $attmId]), $rec));
}
js_call($GLOBALS['ESign_'], 'sceller', $s, $pr, 'att_mois', $attmId, 'prestataire');
js_call($GLOBALS['ESign_'], 'sceller', $s, js_call($GLOBALS['ESign_'], 'moi', $s), 'att_mois', $attmId, 'validation');
js_cf('audit_', $s, 'VALIDATE', 'Att_Client_Mois', (js_truthy($ex) ? js_get($ex, 'attm_id') : ''), js_obj(['site' => $siteId, 'client' => js_get($m, 'client_nom'), 'mois' => $mois]));
return js_call($__this, 'month', $s, js_obj(['site_id' => $siteId, 'client_id' => $cid, 'mois' => $mois]));
}), 'reopenMonth' => new JsFn(function($__this, $s = null, $p = null) {
js_cf('ensureAttSheets_');
js_cf('assertAdmin_', $s);
$self = $__this;
$cid = js_get(js_call($__this, 'client_', js_get($p, 'site_id'), js_cf('str_', js_get($p, 'client_id'))), 'client_id');
$ex = js_call($GLOBALS['Db_'], 'find', 'Att_Client_Mois', new JsFn(function($__this, $x = null) use ($p, $self, $cid) {
return (js_truthy($__t0 = (js_truthy($__t1 = js_seq(js_get($x, 'site_id'), js_get($p, 'site_id'))) ? js_seq(js_get($x, 'mois'), js_get($p, 'mois')) : $__t1)) ? js_seq(js_call($self, 'rowClient_', $x), $cid) : $__t0);
}));
if (!js_truthy($ex)) {
js_cf('fail_', 'Ce mois n\'est pas validé.');
}
js_call($GLOBALS['Db_'], 'update', 'Att_Client_Mois', 'attm_id', js_get($ex, 'attm_id'), js_obj(['client_id' => $cid, 'statut' => 'BROUILLON', 'valide_par' => '', 'date_validation' => '', 'client_signataire' => '', 'client_qualite' => '', 'presta_nom' => '', 'presta_poste' => '', 'date_signature_mois' => '', 'updated_at' => js_cf('now_')]));
js_cf('audit_', $s, 'REOPEN', 'Att_Client_Mois', js_get($ex, 'attm_id'));
return js_call($__this, 'month', $s, js_obj(['site_id' => js_get($p, 'site_id'), 'client_id' => $cid, 'mois' => js_get($p, 'mois')]));
})]);
$GLOBALS['Dashboard_'] = js_obj(['summary' => new JsFn(function($__this, $s = null, $p = null) {
$sites = js_call(js_call($GLOBALS['Auth_'], 'visibleSites_', $s), 'filter', new JsFn(function($__this, $x = null) {
return js_cf('toBool_', js_get($x, 'actif'));
}));
$rng = (((((js_truthy($p) && js_truthy(js_get($p, 'start'))) && js_truthy(js_get($p, 'end'))) && js_truthy(js_cf('isDate_', js_get($p, 'start')))) && js_truthy(js_cf('isDate_', js_get($p, 'end')))) ? js_obj(['start' => js_get($p, 'start'), 'end' => js_get($p, 'end')]) : js_cf('monthRange_', js_call(js_cf('today_'), 'slice', 0, 7)));
$sitesPrj = js_call($sites, 'map', new JsFn(function($__this, $site = null) use ($rng) {
$h = js_cf('hommeJour_', js_get($site, 'site_id'), js_get($rng, 'start'), js_get($rng, 'end'));
$conso = js_cf('movementsValByType_', js_get($site, 'site_id'), js_get($rng, 'start'), js_get($rng, 'end'), js_arr(['SORTIE_CONSO']));
return js_obj(['site_id' => js_get($site, 'site_id'), 'nom' => js_get($site, 'nom'), 'homme_jour' => js_get($h, 'hj'), 'ecart_effectifs' => js_get($h, 'ecart'), 'prj' => (js_gt(js_get($h, 'hj'), 0) ? js_cf('round2_', js_div(js_add(js_get($conso, 'denrees'), js_get($conso, 'boissons')), js_get($h, 'hj'))) : null), 'objectif_prj' => js_cf('objectifSite_', $site)]);
}));
$withPrj = js_call($sitesPrj, 'filter', new JsFn(function($__this, $x = null) {
return !js_eq(js_get($x, 'prj'), null);
}));
$prjMoyen = (js_truthy(js_len($withPrj)) ? js_cf('round2_', js_div(js_call($withPrj, 'reduce', new JsFn(function($__this, $t = null, $x = null) {
return js_add($t, js_get($x, 'prj'));
}), 0), js_len($withPrj))) : null);
$objMoyen = (js_truthy(js_len($withPrj)) ? js_cf('round2_', js_div(js_call($withPrj, 'reduce', new JsFn(function($__this, $t = null, $x = null) {
return js_add($t, js_get($x, 'objectif_prj'));
}), 0), js_len($withPrj))) : null);
$recs = js_call(js_call($GLOBALS['Db_'], 'all', 'Receptions'), 'filter', new JsFn(function($__this, $r = null) use ($sites, $rng) {
return (js_truthy($__t0 = (js_truthy($__t1 = js_call($sites, 'some', new JsFn(function($__this, $x = null) use ($r) {
return js_seq(js_get($x, 'site_id'), js_get($r, 'site_id'));
}))) ? js_ge(js_call(js_cf('String', js_get($r, 'date')), 'slice', 0, 10), js_get($rng, 'start')) : $__t1)) ? js_le(js_call(js_cf('String', js_get($r, 'date')), 'slice', 0, 10), js_get($rng, 'end')) : $__t0);
}));
$conformite = (js_truthy(js_len($recs)) ? js_cf('round2_', js_mul(js_div(js_len(js_call($recs, 'filter', new JsFn(function($__this, $r = null) {
return js_seq(js_get($r, 'statut'), 'CONFORME');
}))), js_len($recs)), 100)) : null);
$stockTotal = js_get(js_cf('valorize_', js_call($GLOBALS['Stock_'], 'balance', 'CENTRAL', ''), 'CENTRAL', ''), 'total');
js_call($sites, 'forEach', new JsFn(function($__this, $site = null) use (&$stockTotal) {
($stockTotal = js_cf('round2_', js_add($stockTotal, js_get(js_cf('valorize_', js_call($GLOBALS['Stock_'], 'balance', 'SITE', js_get($site, 'site_id')), 'SITE', js_get($site, 'site_id')), 'total'))));
}));
$dettes = null;
if (js_truthy(js_call($GLOBALS['Auth_'], 'can_', $s, 'VOIR_FINANCES', 'view'))) {
$regs = js_call($GLOBALS['Db_'], 'all', 'Reglements');
($dettes = js_cf('round2_', js_call(js_call(js_call($GLOBALS['Db_'], 'all', 'Achats'), 'filter', new JsFn(function($__this, $a = null) {
return !js_seq(js_get($a, 'statut_reglement'), 'ANNULE');
})), 'reduce', new JsFn(function($__this, $t = null, $a = null) use ($regs) {
$paye = js_call(js_call($regs, 'filter', new JsFn(function($__this, $r = null) use ($a) {
return (js_truthy($__t0 = js_seq(js_get($r, 'achat_id'), js_get($a, 'achat_id'))) ? js_seq(js_get($r, 'statut'), 'PAYE') : $__t0);
})), 'reduce', new JsFn(function($__this, $x = null, $r = null) {
return js_add($x, js_cf('Number', js_get($r, 'montant')));
}), 0);
return js_add($t, js_call($GLOBALS['Math'], 'max', 0, js_cf('round2_', js_sub(js_cf('Number', js_get($a, 'total')), $paye))));
}), 0)));
}
return js_obj(['start' => js_get($rng, 'start'), 'end' => js_get($rng, 'end'), 'sites' => $sitesPrj, 'prj_moyen' => $prjMoyen, 'objectif_moyen' => $objMoyen, 'conformite_receptions_pct' => $conformite, 'receptions_total' => js_len($recs), 'stock_total' => $stockTotal, 'dettes_total' => $dettes]);
}), 'pilotage' => new JsFn(function($__this, $s = null) {
$central = !js_truthy(js_get($s, 'sites'));
$visIds = js_call(js_call($GLOBALS['Auth_'], 'visibleSites_', $s), 'map', new JsFn(function($__this, $x = null) {
return js_get($x, 'site_id');
}));
$safe = new JsFn(function($__this, $n = null) {
try {
return js_call($GLOBALS['Db_'], 'all', $n);
} catch (\Throwable $__ex) {
$e = js_err($__ex);
return js_arr([]);
}
});
$count = new JsFn(function($__this, $arr = null, $key = null) {
$o = js_obj([]);
js_call($arr, 'forEach', new JsFn(function($__this, $x = null) use ($o, $key) {
js_set($o, js_get($x, $key), js_add((js_truthy($__t0 = js_get($o, js_get($x, $key))) ? $__t0 : 0), 1));
}));
return $o;
});
$auj = js_cf('today_');
$out = js_obj(['central' => $central, 'date' => $auj]);
if ((js_truthy($central) && js_truthy(js_call($GLOBALS['Auth_'], 'can_', $s, 'VOIR_FINANCES', 'view')))) {
try {
$F = js_call($GLOBALS['Paiements_'], 'bootstrap', $s);
$age = js_obj(['a_venir' => 0, 'j1_30' => 0, 'j31_60' => 0, 'j60p' => 0]);
js_call(js_get($F, 'factures'), 'forEach', new JsFn(function($__this, $f = null) use ($age, $auj) {
if (js_le(js_get($f, 'reste'), 0.005)) {
return null;
}
if (!js_truthy(js_get($f, 'en_retard'))) {
js_set($age, 'a_venir', js_add(js_get($age, 'a_venir'), js_get($f, 'reste')));
return null;
}
$j = js_call($GLOBALS['Math'], 'round', js_div(js_sub(js_new('Date', [js_add($auj, 'T12:00:00')]), js_new('Date', [js_add(js_get($f, 'echeance'), 'T12:00:00')])), 86400000));
if (js_le($j, 30)) {
js_set($age, 'j1_30', js_add(js_get($age, 'j1_30'), js_get($f, 'reste')));
} else {
if (js_le($j, 60)) {
js_set($age, 'j31_60', js_add(js_get($age, 'j31_60'), js_get($f, 'reste')));
} else {
js_set($age, 'j60p', js_add(js_get($age, 'j60p'), js_get($f, 'reste')));
}
}
}));
js_call(js_call($GLOBALS['Object'], 'keys', $age), 'forEach', new JsFn(function($__this, $k = null) use ($age) {
js_set($age, $k, js_cf('round2_', js_get($age, $k)));
}));
$mois = js_arr([]);
$m0 = js_call($auj, 'slice', 0, 7);
$m = $m0;
for ($i = 0; js_lt($i, 6); ($i++)) {
js_call($mois, 'unshift', $m);
($m = js_cf('prevMonth_', $m));
}
$mensuel = js_call($mois, 'map', new JsFn(function($__this, $mm = null) use ($F) {
return js_obj(['mois' => $mm, 'achats' => js_cf('round2_', js_call(js_call(js_get($F, 'factures'), 'filter', new JsFn(function($__this, $f = null) use ($mm) {
return js_seq(js_call(js_get($f, 'date'), 'slice', 0, 7), $mm);
})), 'reduce', new JsFn(function($__this, $t = null, $f = null) {
return js_add($t, js_get($f, 'total'));
}), 0)), 'paye' => js_cf('round2_', js_call(js_call(js_get($F, 'reglements'), 'filter', new JsFn(function($__this, $r = null) use ($mm) {
return js_seq(js_call(js_get($r, 'date'), 'slice', 0, 7), $mm);
})), 'reduce', new JsFn(function($__this, $t = null, $r = null) {
return js_add($t, js_get($r, 'montant'));
}), 0))]);
}));
$prochaines = js_call(js_call(js_call(js_call(js_get($F, 'factures'), 'filter', new JsFn(function($__this, $f = null) {
return (js_truthy($__t0 = js_gt(js_get($f, 'reste'), 0.005)) ? js_get($f, 'echeance') : $__t0);
})), 'sort', new JsFn(function($__this, $a = null, $b = null) {
return (js_lt(js_get($a, 'echeance'), js_get($b, 'echeance')) ? (-1) : 1);
})), 'slice', 0, 5), 'map', new JsFn(function($__this, $f = null) {
return js_obj(['fournisseur' => js_get($f, 'fournisseur_nom'), 'num' => js_get($f, 'num_document'), 'echeance' => js_get($f, 'echeance'), 'reste' => js_get($f, 'reste'), 'en_retard' => js_get($f, 'en_retard')]);
}));
$ca = 0;
$cout = 0;
try {
$rm = js_cf('monthRange_', js_call($auj, 'slice', 0, 7));
js_call(js_call(js_call($GLOBALS['Auth_'], 'visibleSites_', $s), 'filter', new JsFn(function($__this, $x = null) {
return js_cf('toBool_', js_get($x, 'actif'));
})), 'forEach', new JsFn(function($__this, $site = null) use (&$ca, $auj, $rm, &$cout) {
($ca = js_add($ca, js_call($GLOBALS['AttClient_'], 'caMois_', js_get($site, 'site_id'), js_call($auj, 'slice', 0, 7))));
$c = js_cf('movementsValByType_', js_get($site, 'site_id'), js_get($rm, 'start'), js_get($rm, 'end'), js_arr(['SORTIE_CONSO']));
($cout = js_add($cout, js_add(js_get($c, 'denrees'), js_get($c, 'boissons'))));
}));
} catch (\Throwable $__ex) {
$e = js_err($__ex);
($ca = 0);
($cout = 0);
}
js_set($out, 'finance', js_obj(['ca_mois' => js_cf('round2_', $ca), 'cout_mois' => js_cf('round2_', $cout), 'synthese' => js_get($F, 'synthese'), 'seuil' => js_get($F, 'seuil'), 'age' => $age, 'mensuel' => $mensuel, 'par_fournisseur' => js_call(js_get($F, 'par_fournisseur'), 'slice', 0, 6), 'valorisation' => js_get($F, 'valorisation'), 'prochaines' => $prochaines, 'nb_factures_ouvertes' => js_len(js_call(js_get($F, 'factures'), 'filter', new JsFn(function($__this, $f = null) {
return js_gt(js_get($f, 'reste'), 0.005);
})))]));
} catch (\Throwable $__ex) {
$e = js_err($__ex);
js_set($out, 'finance', null);
}
}
if (js_truthy($central)) {
$bons = js_callf($count, js_callf($safe, 'Bons_Commande'), 'statut');
$get = new JsFn(function($__this, $k = null) use ($bons) {
return (js_truthy($__t0 = js_get($bons, $k)) ? $__t0 : 0);
});
$aCommander = null;
try {
($aCommander = js_add(js_len(js_call($GLOBALS['BonsCommande_'], 'pending_')), js_len(js_call($GLOBALS['BonsCommande_'], 'reappro_'))));
} catch (\Throwable $__ex) {
$e = js_err($__ex);
($aCommander = null);
}
js_set($out, 'achats', js_obj(['a_commander' => $aCommander, 'brouillon' => js_callf($get, 'BROUILLON'), 'a_valider' => js_callf($get, 'A_VALIDER'), 'attente_gerant' => js_callf($get, 'ATTENTE_GERANT'), 'a_envoyer' => js_callf($get, 'VALIDE'), 'commandes' => js_callf($get, 'COMMANDE'), 'partiels' => js_callf($get, 'PARTIEL'), 'recus' => js_callf($get, 'RECU')]));
$dem = js_callf($count, js_callf($safe, 'Demandes_Achat'), 'statut');
js_set(js_get($out, 'achats'), 'demandes_attente', (js_truthy($__t0 = js_get($dem, 'EN_ATTENTE_APPROBATION')) ? $__t0 : 0));
}
if (js_truthy($central)) {
$central0 = (js_truthy($__t1 = js_get(js_call($GLOBALS['Stock_'], 'positions'), 'CENTRAL|')) ? $__t1 : js_obj([]));
$cats = js_obj([]);
js_call(js_callf($safe, 'Categories'), 'forEach', new JsFn(function($__this, $c = null) use ($cats) {
js_set($cats, js_get($c, 'categorie_id'), js_get($c, 'libelle'));
}));
$suivis = js_call(js_callf($safe, 'Catalogue_Produits'), 'filter', new JsFn(function($__this, $p = null) {
return (js_truthy($__t0 = js_cf('toBool_', js_get($p, 'actif'))) ? js_gt(js_cf('Number', js_get($p, 'seuil_alerte')), 0) : $__t0);
}));
$liste = js_call($suivis, 'map', new JsFn(function($__this, $p = null) use ($central0) {
$q = js_cf('round2_', js_get((js_truthy($__t0 = js_get($central0, js_get($p, 'produit_id'))) ? $__t0 : js_obj(['q' => 0])), 'q'));
$seuil = js_cf('Number', js_get($p, 'seuil_alerte'));
return js_obj(['code' => js_get($p, 'code'), 'designation' => js_get($p, 'designation'), 'unite' => js_get($p, 'unite'), 'quantite' => $q, 'seuil' => $seuil, 'etat' => js_call($GLOBALS['Magasin_'], 'etat_', $q, $seuil), 'taux' => (js_gt($seuil, 0) ? js_div($q, $seuil) : 1)]);
}));
$alertes = js_call(js_call($liste, 'filter', new JsFn(function($__this, $x = null) {
return (js_truthy($__t0 = js_seq(js_get($x, 'etat'), 'RUPTURE')) ? $__t0 : js_seq(js_get($x, 'etat'), 'SOUS_SEUIL'));
})), 'sort', new JsFn(function($__this, $a = null, $b = null) {
return js_sub(js_get($a, 'taux'), js_get($b, 'taux'));
}));
js_set($out, 'stock', js_obj(['suivis' => js_len($liste), 'ruptures' => js_len(js_call($liste, 'filter', new JsFn(function($__this, $x = null) {
return js_seq(js_get($x, 'etat'), 'RUPTURE');
}))), 'sous_seuil' => js_len(js_call($liste, 'filter', new JsFn(function($__this, $x = null) {
return js_seq(js_get($x, 'etat'), 'SOUS_SEUIL');
}))), 'alertes' => js_call($alertes, 'slice', 0, 8)]));
}
$cmds = js_call(js_callf($safe, 'Commandes'), 'filter', new JsFn(function($__this, $c = null) use ($visIds) {
return js_ge(js_call($visIds, 'indexOf', js_get($c, 'site_id')), 0);
}));
$cs = js_callf($count, $cmds, 'statut');
$invs = js_call(js_callf($safe, 'Inventaires'), 'filter', new JsFn(function($__this, $i = null) use ($visIds) {
return js_ge(js_call($visIds, 'indexOf', js_get($i, 'site_id')), 0);
}));
$il30 = js_cf('addDaysStr_', $auj, (-30));
$recs30 = js_call(js_callf($safe, 'Receptions'), 'filter', new JsFn(function($__this, $r = null) use ($visIds, $il30) {
return (js_truthy($__t0 = js_ge(js_call($visIds, 'indexOf', js_get($r, 'site_id')), 0)) ? js_ge(js_call(js_cf('String', js_get($r, 'date')), 'slice', 0, 10), $il30) : $__t0);
}));
js_set($out, 'operations', js_obj(['cmd_attente' => (js_truthy($__t2 = js_get($cs, 'EN_ATTENTE')) ? $__t2 : 0), 'cmd_validees' => (js_truthy($__t3 = js_get($cs, 'VALIDEE')) ? $__t3 : 0), 'cmd_en_cours' => (js_truthy($__t4 = js_get($cs, 'EN_COURS')) ? $__t4 : 0), 'inv_a_valider' => js_len(js_call($invs, 'filter', new JsFn(function($__this, $i = null) {
return js_seq(js_get($i, 'statut'), 'SOUMIS');
}))), 'rec_30j' => js_len($recs30), 'rec_ecarts_30j' => js_len(js_call($recs30, 'filter', new JsFn(function($__this, $r = null) {
return js_seq(js_get($r, 'statut'), 'AVEC_ECART');
}))), 'cessions_30j' => js_len(js_call(js_callf($safe, 'Cessions'), 'filter', new JsFn(function($__this, $c = null) use ($il30, $visIds) {
return (js_truthy($__t0 = js_ge(js_call(js_cf('String', js_get($c, 'date')), 'slice', 0, 10), $il30)) ? (js_truthy($__t1 = js_ge(js_call($visIds, 'indexOf', js_get($c, 'site_source_id')), 0)) ? $__t1 : js_ge(js_call($visIds, 'indexOf', js_get($c, 'site_dest_id')), 0)) : $__t0);
})))]));
$debut = js_cf('addDaysStr_', $auj, (-13));
$coeff = js_obj([]);
js_call(js_callf($safe, 'Types_Repas'), 'forEach', new JsFn(function($__this, $r = null) use ($coeff) {
js_set($coeff, js_get($r, 'code'), (js_truthy($__t0 = js_cf('Number', js_get($r, 'coeff_hj'))) ? $__t0 : 1));
}));
$conso = js_obj([]);
$hj = js_obj([]);
js_call(js_callf($safe, 'Mouvements_Stock'), 'forEach', new JsFn(function($__this, $m = null) use ($debut, $auj, $visIds, $conso) {
$d = js_call(js_cf('String', js_get($m, 'date')), 'slice', 0, 10);
if (((((!js_seq(js_get($m, 'type_mvt'), 'SORTIE_CONSO') || !js_seq(js_get($m, 'lieu_type'), 'SITE')) || js_lt($d, $debut)) || js_gt($d, $auj)) || js_lt(js_call($visIds, 'indexOf', js_get($m, 'site_id')), 0))) {
return null;
}
js_set($conso, $d, js_add((js_truthy($__t0 = js_get($conso, $d)) ? $__t0 : 0), js_call($GLOBALS['Math'], 'abs', js_cf('Number', js_get($m, 'montant')))));
}));
js_call(js_callf($safe, 'Effectifs_Journaliers'), 'forEach', new JsFn(function($__this, $e = null) use ($debut, $auj, $visIds, $hj, $coeff) {
$d = js_call(js_cf('String', js_get($e, 'date')), 'slice', 0, 10);
if (((js_lt($d, $debut) || js_gt($d, $auj)) || js_lt(js_call($visIds, 'indexOf', js_get($e, 'site_id')), 0))) {
return null;
}
js_set($hj, $d, js_add((js_truthy($__t0 = js_get($hj, $d)) ? $__t0 : 0), js_mul((js_truthy($__t1 = (js_truthy($__t2 = js_cf('Number', js_get($e, 'servis'))) ? $__t2 : js_cf('Number', js_get($e, 'prepares')))) ? $__t1 : 0), (js_truthy($__t3 = js_get($coeff, js_get($e, 'repas_type'))) ? $__t3 : 1))));
}));
$jours = js_arr([]);
for ($i = 0; js_lt($i, 14); ($i++)) {
$d = js_cf('addDaysStr_', $debut, $i);
js_call($jours, 'push', js_obj(['date' => $d, 'conso' => js_cf('round2_', (js_truthy($__t5 = js_get($conso, $d)) ? $__t5 : 0)), 'hj' => js_cf('round2_', (js_truthy($__t6 = js_get($hj, $d)) ? $__t6 : 0)), 'prj' => (js_gt(js_get($hj, $d), 0) ? js_cf('round2_', js_div((js_truthy($__t7 = js_get($conso, $d)) ? $__t7 : 0), js_get($hj, $d))) : null)]));
}
if (js_truthy($central)) {
try {
$e = js_call($GLOBALS['Previsions_'], 'ecarts', $s, js_obj(['site_id' => 'ALL']));
js_set($out, 'ecarts', js_get($e, 'resume'));
} catch (\Throwable $__ex) {
$e = js_err($__ex);
js_set($out, 'ecarts', null);
}
}
js_set($out, 'tendance', $jours);
return $out;
}), 'mouvements_' => new JsFn(function($__this, $s = null, $p = null) {
$start = (js_truthy(js_cf('isDate_', js_get($p, 'start'))) ? js_get($p, 'start') : js_cf('today_'));
$end = (js_truthy(js_cf('isDate_', js_get($p, 'end'))) ? js_get($p, 'end') : js_cf('today_'));
if (js_lt($end, $start)) {
js_cf('fail_', 'La date de fin doit être postérieure à la date de début.');
}
$siteId = js_cf('str_', js_get($p, 'site_id'));
if (js_truthy($siteId)) {
js_call($GLOBALS['Auth_'], 'assertSite_', $s, $siteId);
}
$catId = js_cf('str_', js_get($p, 'categorie_id'));
$siteNames = js_obj([]);
js_call(js_call($GLOBALS['Db_'], 'all', 'Sites'), 'forEach', new JsFn(function($__this, $x = null) use ($siteNames) {
js_set($siteNames, js_get($x, 'site_id'), js_get($x, 'nom'));
}));
$prods = js_obj([]);
js_call(js_call($GLOBALS['Db_'], 'all', 'Catalogue_Produits'), 'forEach', new JsFn(function($__this, $x = null) use ($prods) {
js_set($prods, js_get($x, 'produit_id'), $x);
}));
$cats = js_obj([]);
js_call(js_call($GLOBALS['Db_'], 'all', 'Categories'), 'forEach', new JsFn(function($__this, $c = null) use ($cats) {
js_set($cats, js_get($c, 'categorie_id'), js_get($c, 'libelle'));
}));
$visIds = js_call(js_call($GLOBALS['Auth_'], 'visibleSites_', $s), 'map', new JsFn(function($__this, $x = null) {
return js_get($x, 'site_id');
}));
$rows = js_call(js_call($GLOBALS['Db_'], 'all', 'Mouvements_Stock'), 'filter', new JsFn(function($__this, $m = null) use ($start, $end, $visIds, $s, $siteId, $prods, $catId) {
$d = js_call(js_cf('String', js_get($m, 'date')), 'slice', 0, 10);
if ((js_lt($d, $start) || js_gt($d, $end))) {
return false;
}
if ((js_seq(js_get($m, 'lieu_type'), 'SITE') && js_lt(js_call($visIds, 'indexOf', js_get($m, 'site_id')), 0))) {
return false;
}
if ((js_seq(js_get($m, 'lieu_type'), 'CENTRAL') && js_truthy(js_get($s, 'sites')))) {
return false;
}
if ((js_truthy($siteId) && !js_seq(js_get($m, 'site_id'), $siteId))) {
return false;
}
$pr = js_get($prods, js_get($m, 'produit_id'));
if ((js_truthy($catId) && (!js_truthy($pr) || !js_seq(js_get($pr, 'categorie_id'), $catId)))) {
return false;
}
return true;
}));
return js_obj(['start' => $start, 'end' => $end, 'siteNames' => $siteNames, 'prods' => $prods, 'cats' => $cats, 'visIds' => $visIds, 'siteId' => $siteId, 'catId' => $catId, 'rows' => $rows]);
}), 'exportCsv' => new JsFn(function($__this, $s = null, $p = null) {
$c = js_call($__this, 'mouvements_', $s, $p);
$lines = js_arr([js_call(js_arr(['Date', 'Lieu', 'Site', 'Produit', 'Type', 'Quantité', 'Prix unitaire', 'Montant', 'Repas']), 'join', ';')]);
js_call(js_get($c, 'rows'), 'forEach', new JsFn(function($__this, $m = null) use ($c, $lines) {
$pr = js_get(js_get($c, 'prods'), js_get($m, 'produit_id'));
js_call($lines, 'push', js_call(js_call(js_arr([js_call(js_cf('String', js_get($m, 'date')), 'slice', 0, 10), js_get($m, 'lieu_type'), (js_seq(js_get($m, 'lieu_type'), 'SITE') ? (js_truthy($__t0 = js_get(js_get($c, 'siteNames'), js_get($m, 'site_id'))) ? $__t0 : js_get($m, 'site_id')) : 'Magasin Central'), (js_truthy($pr) ? js_get($pr, 'designation') : js_get($m, 'produit_id')), js_get($m, 'type_mvt'), js_get($m, 'quantite'), js_get($m, 'prix_unitaire'), js_get($m, 'montant'), (js_truthy($__t1 = js_get($m, 'repas_type')) ? $__t1 : '')]), 'map', $GLOBALS['csvEsc_']), 'join', ';'));
}));
js_cf('audit_', $s, 'EXPORT', 'Mouvements_Stock', '', js_obj(['start' => js_get($c, 'start'), 'end' => js_get($c, 'end'), 'lignes' => js_len(js_get($c, 'rows'))]));
return js_obj(['csv' => js_call($lines, 'join', '
'), 'count' => js_len(js_get($c, 'rows'))]);
}), 'exportData' => new JsFn(function($__this, $s = null, $p = null) {
$c = js_call($__this, 'mouvements_', $s, $p);
$showPrix = js_call($GLOBALS['Auth_'], 'can_', $s, 'VOIR_PRIX_ACHAT', 'view');
$TYPES = js_obj(['ACHAT' => 'Achat (Magasin Central)', 'ACHAT_LOCAL' => 'Achat local', 'ANNULATION_ACHAT' => 'Annulation d\'achat', 'SORTIE_DISPATCH' => 'Expédition vers un site', 'RECEPTION' => 'Réception sur site', 'SORTIE_CONSO' => 'Consommation (sortie par repas)', 'CESSION_SORTIE' => 'Cession sortante', 'CESSION_ENTREE' => 'Cession entrante', 'AJUSTEMENT_INVENTAIRE' => 'Ajustement d\'inventaire']);
$mouvements = js_call(js_call(js_get($c, 'rows'), 'map', new JsFn(function($__this, $m = null) use ($c, $TYPES, $showPrix) {
$pr = (js_truthy($__t0 = js_get(js_get($c, 'prods'), js_get($m, 'produit_id'))) ? $__t0 : js_obj([]));
return js_obj(['date' => js_call(js_cf('String', js_get($m, 'date')), 'slice', 0, 10), 'lieu' => (js_seq(js_get($m, 'lieu_type'), 'SITE') ? (js_truthy($__t1 = js_get(js_get($c, 'siteNames'), js_get($m, 'site_id'))) ? $__t1 : js_get($m, 'site_id')) : 'Magasin Central'), 'code' => (js_truthy($__t2 = js_get($pr, 'code')) ? $__t2 : ''), 'produit' => (js_truthy($__t3 = js_get($pr, 'designation')) ? $__t3 : js_get($m, 'produit_id')), 'famille' => (js_truthy($__t4 = js_get(js_get($c, 'cats'), js_get($pr, 'categorie_id'))) ? $__t4 : ''), 'unite' => (js_truthy($__t5 = js_get($pr, 'unite')) ? $__t5 : ''), 'type' => (js_truthy($__t6 = js_get($TYPES, js_get($m, 'type_mvt'))) ? $__t6 : js_get($m, 'type_mvt')), 'quantite' => js_cf('Number', js_get($m, 'quantite')), 'pu' => (js_truthy($showPrix) ? js_cf('Number', (js_truthy($__t7 = js_get($m, 'prix_unitaire')) ? $__t7 : 0)) : ''), 'montant' => (js_truthy($showPrix) ? js_cf('Number', (js_truthy($__t8 = js_get($m, 'montant')) ? $__t8 : 0)) : ''), 'repas' => (js_truthy($__t9 = js_get($m, 'repas_type')) ? $__t9 : '')]);
})), 'sort', new JsFn(function($__this, $a = null, $b = null) {
return (js_lt(js_get($a, 'date'), js_get($b, 'date')) ? (-1) : (js_gt(js_get($a, 'date'), js_get($b, 'date')) ? 1 : 0));
}));
$bls = js_obj([]);
js_call(js_call($GLOBALS['Db_'], 'all', 'Livraisons'), 'forEach', new JsFn(function($__this, $b = null) use ($bls) {
js_set($bls, js_get($b, 'bl_id'), $b);
}));
$users = js_call($GLOBALS['Db_'], 'all', 'Users');
$lignesRec = js_call($GLOBALS['Db_'], 'all', 'Receptions_Lignes');
$receptions = js_arr([]);
js_call(js_call(js_call($GLOBALS['Db_'], 'all', 'Receptions'), 'filter', new JsFn(function($__this, $r = null) use ($c) {
$d = js_call(js_cf('String', js_get($r, 'date')), 'slice', 0, 10);
return (js_truthy($__t0 = (js_truthy($__t1 = (js_truthy($__t2 = js_ge($d, js_get($c, 'start'))) ? js_le($d, js_get($c, 'end')) : $__t2)) ? js_ge(js_call(js_get($c, 'visIds'), 'indexOf', js_get($r, 'site_id')), 0) : $__t1)) ? (js_truthy($__t3 = !js_truthy(js_get($c, 'siteId'))) ? $__t3 : js_seq(js_get($r, 'site_id'), js_get($c, 'siteId'))) : $__t0);
})), 'forEach', new JsFn(function($__this, $r = null) use ($lignesRec, $c, $receptions, $bls, $users) {
js_call(js_call($lignesRec, 'filter', new JsFn(function($__this, $l = null) use ($r) {
return js_seq(js_get($l, 'reception_id'), js_get($r, 'reception_id'));
})), 'forEach', new JsFn(function($__this, $l = null) use ($c, $receptions, $r, $bls, $users) {
$pr = (js_truthy($__t0 = js_get(js_get($c, 'prods'), js_get($l, 'produit_id'))) ? $__t0 : js_obj([]));
if ((js_truthy(js_get($c, 'catId')) && !js_seq(js_get($pr, 'categorie_id'), js_get($c, 'catId')))) {
return null;
}
js_call($receptions, 'push', js_obj(['date' => js_call(js_cf('String', js_get($r, 'date')), 'slice', 0, 10), 'site' => (js_truthy($__t1 = js_get(js_get($c, 'siteNames'), js_get($r, 'site_id'))) ? $__t1 : js_get($r, 'site_id')), 'bl' => (js_truthy($__t2 = js_get((js_truthy($__t3 = js_get($bls, js_get($r, 'bl_id'))) ? $__t3 : js_obj([])), 'numero')) ? $__t2 : ''), 'receptionnaire' => js_cf('userName_', $users, js_get($r, 'receptionnaire_id')), 'statut' => (js_seq(js_get($r, 'statut'), 'CONFORME') ? 'Conforme' : 'Écart signalé'), 'code' => (js_truthy($__t4 = js_get($pr, 'code')) ? $__t4 : ''), 'produit' => (js_truthy($__t5 = js_get($pr, 'designation')) ? $__t5 : js_get($l, 'produit_id')), 'unite' => (js_truthy($__t6 = js_get($pr, 'unite')) ? $__t6 : ''), 'livre' => js_cf('Number', js_get($l, 'qte_livree')), 'recu' => js_cf('Number', js_get($l, 'qte_recue')), 'conforme' => js_cf('Number', js_get($l, 'qte_conforme')), 'ecart' => js_cf('round2_', js_sub(js_cf('Number', js_get($l, 'qte_livree')), js_cf('Number', js_get($l, 'qte_conforme')))), 'motif' => (js_truthy($__t7 = js_get($l, 'anomalie')) ? $__t7 : '')]));
}));
}));
js_call($receptions, 'sort', new JsFn(function($__this, $a = null, $b = null) {
return (js_lt(js_get($a, 'date'), js_get($b, 'date')) ? (-1) : (js_gt(js_get($a, 'date'), js_get($b, 'date')) ? 1 : 0));
}));
js_cf('audit_', $s, 'EXPORT', 'Mouvements_Stock', '', js_obj(['start' => js_get($c, 'start'), 'end' => js_get($c, 'end'), 'format' => 'xlsx', 'mouvements' => js_len($mouvements), 'receptions' => js_len($receptions)]));
return js_obj(['start' => js_get($c, 'start'), 'end' => js_get($c, 'end'), 'site' => (js_truthy(js_get($c, 'siteId')) ? (js_truthy($__t0 = js_get(js_get($c, 'siteNames'), js_get($c, 'siteId'))) ? $__t0 : js_get($c, 'siteId')) : 'Tous les sites'), 'showPrix' => $showPrix, 'mouvements' => $mouvements, 'receptions' => $receptions]);
})]);
}];
