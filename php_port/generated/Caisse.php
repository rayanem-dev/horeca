<?php
// Fichier généré à partir de Caisse.gs par outils/php_transpile.cjs — ne pas modifier à la main.
return ['decl' => function () {

}, 'run' => function () {
$GLOBALS['CAISSE_STATUTS_'] = js_obj(['DEMANDEE' => 'Demandée', 'VALIDEE' => 'Validée (à verser)', 'REJETEE' => 'Rejetée', 'ALIMENTEE' => 'Alimentée', 'A_CLOTURER' => 'Clôture demandée', 'CLOTUREE' => 'Clôturée']);
$GLOBALS['CAISSE_LIBRE_'] = 'Achats caisse (fournisseur local)';
$GLOBALS['Caisse_'] = js_obj(['ensure_' => new JsFn(function($__this) {
js_cf('ensureAttSheets_');
}), 'visibleSiteIds_' => new JsFn(function($__this, $s = null) {
return js_call(js_call($GLOBALS['Auth_'], 'visibleSites_', $s), 'map', new JsFn(function($__this, $x = null) {
return js_get($x, 'site_id');
}));
}), 'calc_' => new JsFn(function($__this, $d = null, $deps = null) {
$dep = js_call(js_call($deps, 'filter', new JsFn(function($__this, $x = null) use ($d) {
return (js_truthy($__t0 = js_seq(js_get($x, 'caisse_id'), js_get($d, 'caisse_id'))) ? !js_seq(js_get($x, 'statut'), 'ANNULE') : $__t0);
})), 'reduce', new JsFn(function($__this, $t = null, $x = null) {
return js_add($t, js_cf('Number', (js_truthy($__t0 = js_get($x, 'total')) ? $__t0 : 0)));
}), 0);
$verse = js_cf('Number', (js_truthy($__t0 = js_get($d, 'montant_verse')) ? $__t0 : 0));
$rest = js_cf('Number', (js_truthy($__t1 = js_get($d, 'reliquat_restitue')) ? $__t1 : 0));
return js_obj(['depense' => js_cf('round2_', $dep), 'reste' => (js_ge(js_call(js_arr(['ALIMENTEE', 'A_CLOTURER']), 'indexOf', js_get($d, 'statut')), 0) ? js_cf('round2_', js_sub($verse, $dep)) : 0), 'verse' => js_cf('round2_', $verse), 'restitue' => js_cf('round2_', $rest)]);
}), 'view_' => new JsFn(function($__this, $s = null, $d = null, $deps = null, $sitesById = null, $users = null) {
$c = js_call($__this, 'calc_', $d, $deps);
return js_obj(['caisse_id' => js_get($d, 'caisse_id'), 'numero' => js_get($d, 'numero'), 'site_id' => js_get($d, 'site_id'), 'site_nom' => (js_truthy($__t0 = js_get((js_truthy($__t1 = js_get($sitesById, js_get($d, 'site_id'))) ? $__t1 : js_obj([])), 'nom')) ? $__t0 : js_get($d, 'site_id')), 'date' => js_call(js_cf('String', js_get($d, 'date')), 'slice', 0, 10), 'statut' => js_get($d, 'statut'), 'statut_lib' => (js_truthy($__t2 = js_get($GLOBALS['CAISSE_STATUTS_'], js_get($d, 'statut'))) ? $__t2 : js_get($d, 'statut')), 'recu_confirme' => !!js_truthy(js_get($d, 'recu_confirme_par')), 'peut_confirmer' => (js_truthy($__t3 = (js_truthy($__t4 = !!js_truthy(js_get($d, 'recu_nom'))) ? !js_truthy(js_get($d, 'recu_confirme_par')) : $__t4)) ? js_call(js_call($GLOBALS['Signataires_'], 'liste', $s, js_get($d, 'site_id')), 'some', new JsFn(function($__this, $x = null) use ($s, $d) {
return (js_truthy($__t0 = js_seq(js_get($x, 'user_id'), js_get($s, 'user_id'))) ? js_seq(js_call($GLOBALS['ESign_'], 'norm_', js_get($x, 'nom')), js_call($GLOBALS['ESign_'], 'norm_', js_get($d, 'recu_nom'))) : $__t0);
})) : $__t3), 'montant_demande' => js_cf('Number', (js_truthy($__t5 = js_get($d, 'montant_demande')) ? $__t5 : 0)), 'montant_valide' => ((js_seq(js_get($d, 'montant_valide'), '') || js_eq(js_get($d, 'montant_valide'), null)) ? '' : js_cf('Number', js_get($d, 'montant_valide'))), 'motif' => js_get($d, 'motif'), 'demandeur_nom' => js_get($d, 'demandeur_nom'), 'demandeur_poste' => js_get($d, 'demandeur_poste'), 'valide_par_nom' => js_cf('userName_', $users, js_get($d, 'valide_par')), 'date_validation' => js_get($d, 'date_validation'), 'motif_rejet' => js_get($d, 'motif_rejet'), 'montant_verse' => js_get($c, 'verse'), 'verse_par_nom' => js_cf('userName_', $users, js_get($d, 'verse_par')), 'date_versement' => js_get($d, 'date_versement'), 'mode_versement' => js_get($d, 'mode_versement'), 'num_piece' => js_get($d, 'num_piece'), 'recu_nom' => js_get($d, 'recu_nom'), 'recu_poste' => js_get($d, 'recu_poste'), 'depense' => js_get($c, 'depense'), 'reste' => js_get($c, 'reste'), 'reliquat_restitue' => js_get($c, 'restitue'), 'justification' => js_get($d, 'justification'), 'cloture_demandee_par_nom' => js_cf('userName_', $users, js_get($d, 'cloture_demandee_par')), 'date_demande_cloture' => js_get($d, 'date_demande_cloture'), 'cloture_par_nom' => js_cf('userName_', $users, js_get($d, 'cloture_par')), 'date_cloture' => js_get($d, 'date_cloture')]);
}), 'get_' => new JsFn(function($__this, $s = null, $id = null) {
$d = js_call($GLOBALS['Db_'], 'find', 'Caisse_Demandes', new JsFn(function($__this, $x = null) use ($id) {
return js_seq(js_get($x, 'caisse_id'), $id);
}));
if (!js_truthy($d)) {
js_cf('fail_', 'Demande de caisse introuvable.');
}
js_call($GLOBALS['Auth_'], 'assertSite_', $s, js_get($d, 'site_id'));
return $d;
}), 'bootstrap' => new JsFn(function($__this, $s = null) {
js_call($__this, 'ensure_');
$ids = js_call($__this, 'visibleSiteIds_', $s);
$sites = js_call(js_call($GLOBALS['Auth_'], 'visibleSites_', $s), 'filter', new JsFn(function($__this, $x = null) {
return js_cf('toBool_', js_get($x, 'actif'));
}));
$sitesById = js_obj([]);
js_call(js_call($GLOBALS['Db_'], 'all', 'Sites'), 'forEach', new JsFn(function($__this, $x = null) use ($sitesById) {
js_set($sitesById, js_get($x, 'site_id'), $x);
}));
$users = js_call($GLOBALS['Db_'], 'all', 'Users');
$allDeps = js_call(js_call($GLOBALS['Db_'], 'all', 'Caisse_Depenses'), 'filter', new JsFn(function($__this, $x = null) use ($ids) {
return js_ge(js_call($ids, 'indexOf', js_get($x, 'site_id')), 0);
}));
$self = $__this;
$demandes = js_call(js_call(js_call(js_call($GLOBALS['Db_'], 'all', 'Caisse_Demandes'), 'filter', new JsFn(function($__this, $d = null) use ($ids) {
return js_ge(js_call($ids, 'indexOf', js_get($d, 'site_id')), 0);
})), 'sort', new JsFn(function($__this, $a = null, $b = null) {
return (js_lt(js_cf('String', js_get($b, 'numero')), js_cf('String', js_get($a, 'numero'))) ? (-1) : 1);
})), 'map', new JsFn(function($__this, $d = null) use ($self, $s, $allDeps, $sitesById, $users) {
return js_call($self, 'view_', $s, $d, $allDeps, $sitesById, $users);
}));
$depenses = js_call(js_call(js_call($allDeps, 'sort', new JsFn(function($__this, $a = null, $b = null) {
return (js_lt(js_cf('String', js_get($b, 'date')), js_cf('String', js_get($a, 'date'))) ? (-1) : 1);
})), 'slice', 0, 400), 'map', new JsFn(function($__this, $x = null) use ($sitesById, $users, $demandes) {
return js_obj(['dep_id' => js_get($x, 'dep_id'), 'caisse_id' => js_get($x, 'caisse_id'), 'site_id' => js_get($x, 'site_id'), 'site_nom' => (js_truthy($__t0 = js_get((js_truthy($__t1 = js_get($sitesById, js_get($x, 'site_id'))) ? $__t1 : js_obj([])), 'nom')) ? $__t0 : ''), 'date' => js_call(js_cf('String', js_get($x, 'date')), 'slice', 0, 10), 'fournisseur_nom' => js_get($x, 'fournisseur_nom'), 'num_piece' => js_get($x, 'num_piece'), 'total' => js_cf('Number', (js_truthy($__t2 = js_get($x, 'total')) ? $__t2 : 0)), 'lignes' => js_get($x, 'resume'), 'statut' => js_get($x, 'statut'), 'saisi_par_nom' => js_cf('userName_', $users, js_get($x, 'saisi_par')), 'achat_id' => js_get($x, 'achat_id'), 'numero_demande' => (js_truthy($__t3 = js_get((js_truthy($__t4 = js_call($demandes, 'find', new JsFn(function($__this, $d = null) use ($x) {
return js_seq(js_get($d, 'caisse_id'), js_get($x, 'caisse_id'));
}))) ? $__t4 : js_obj([])), 'numero')) ? $__t3 : '')]);
}));
$mois = js_call(js_cf('today_'), 'slice', 0, 7);
$rng = js_cf('monthRange_', $mois);
$soldes = js_call($sites, 'map', new JsFn(function($__this, $site = null) use ($demandes, $rng, $allDeps, $mois) {
$ds = js_call($demandes, 'filter', new JsFn(function($__this, $d = null) use ($site) {
return js_seq(js_get($d, 'site_id'), js_get($site, 'site_id'));
}));
$conso = js_cf('movementsValByType_', js_get($site, 'site_id'), js_get($rng, 'start'), js_get($rng, 'end'), js_arr(['ACHAT_LOCAL']));
$dm = js_call(js_call($allDeps, 'filter', new JsFn(function($__this, $x = null) use ($site, $mois) {
return (js_truthy($__t0 = (js_truthy($__t1 = js_seq(js_get($x, 'site_id'), js_get($site, 'site_id'))) ? !js_seq(js_get($x, 'statut'), 'ANNULE') : $__t1)) ? js_seq(js_call(js_cf('String', js_get($x, 'date')), 'slice', 0, 7), $mois) : $__t0);
})), 'reduce', new JsFn(function($__this, $t = null, $x = null) {
return js_add($t, js_cf('Number', (js_truthy($__t0 = js_get($x, 'total')) ? $__t0 : 0)));
}), 0);
$h = js_cf('hommeJour_', js_get($site, 'site_id'), js_get($rng, 'start'), js_get($rng, 'end'));
return js_obj(['site_id' => js_get($site, 'site_id'), 'nom' => js_get($site, 'nom'), 'verse' => js_cf('round2_', js_call($ds, 'reduce', new JsFn(function($__this, $t = null, $d = null) {
return js_add($t, js_get($d, 'montant_verse'));
}), 0)), 'depense' => js_cf('round2_', js_call($ds, 'reduce', new JsFn(function($__this, $t = null, $d = null) {
return js_add($t, js_get($d, 'depense'));
}), 0)), 'solde' => js_cf('round2_', js_call($ds, 'reduce', new JsFn(function($__this, $t = null, $d = null) {
return js_add($t, js_get($d, 'reste'));
}), 0)), 'en_attente' => js_len(js_call($ds, 'filter', new JsFn(function($__this, $d = null) {
return (js_truthy($__t0 = js_seq(js_get($d, 'statut'), 'DEMANDEE')) ? $__t0 : js_seq(js_get($d, 'statut'), 'VALIDEE'));
}))), 'mois_depense' => js_cf('round2_', $dm), 'mois_denrees' => js_get($conso, 'denrees'), 'mois_boissons' => js_get($conso, 'boissons'), 'mois_pde' => js_get($conso, 'pde'), 'homme_jour' => js_get($h, 'hj'), 'prj_caisse' => (js_gt(js_get($h, 'hj'), 0) ? js_cf('round2_', js_div(js_add(js_get($conso, 'denrees'), js_get($conso, 'boissons')), js_get($h, 'hj'))) : null)]);
}));
$four = js_call(js_call(js_call($GLOBALS['Db_'], 'all', 'Fournisseurs'), 'filter', new JsFn(function($__this, $f = null) {
return js_cf('toBool_', js_get($f, 'actif'));
})), 'map', new JsFn(function($__this, $f = null) {
return js_obj(['fournisseur_id' => js_get($f, 'fournisseur_id'), 'nom' => js_get($f, 'nom')]);
}));
$showPrix = js_call($GLOBALS['Auth_'], 'can_', $s, 'VOIR_PRIX_ACHAT', 'view');
return js_obj(['sceaux' => js_call($GLOBALS['ESign_'], 'tous', 'caisse'), 'moi' => js_get($s, 'user_id'), 'statuts' => $GLOBALS['CAISSE_STATUTS_'], 'sites' => js_call($sites, 'map', new JsFn(function($__this, $x = null) {
return js_obj(['site_id' => js_get($x, 'site_id'), 'nom' => js_get($x, 'nom')]);
})), 'demandes' => $demandes, 'depenses' => $depenses, 'soldes' => $soldes, 'fournisseurs' => $four, 'produits' => js_call(js_call(js_call($GLOBALS['Db_'], 'all', 'Catalogue_Produits'), 'filter', new JsFn(function($__this, $p = null) {
return js_cf('toBool_', js_get($p, 'actif'));
})), 'map', new JsFn(function($__this, $p = null) use ($showPrix) {
return js_obj(['produit_id' => js_get($p, 'produit_id'), 'code' => js_get($p, 'code'), 'designation' => js_get($p, 'designation'), 'unite' => js_get($p, 'unite'), 'prix_reference' => (js_truthy($showPrix) ? js_get($p, 'prix_reference') : '')]);
})), 'modes' => $GLOBALS['PAY_MODES_'], 'canEdit' => js_call($GLOBALS['Auth_'], 'can_', $s, 'CAISSE', 'edit'), 'canValidate' => js_cf('hasRole_', $s, js_arr(['OPERATIONS', 'ADMIN'])), 'canPay' => js_cf('hasRole_', $s, js_arr(['DAF', 'ADMIN'])), 'canCancel' => js_cf('hasRole_', $s, js_arr(['OPERATIONS', 'DAF', 'ADMIN'])), 'signataires' => (js_truthy(js_get($sites, 0)) ? js_call($GLOBALS['Signataires_'], 'liste', $s, js_get(js_get($sites, 0), 'site_id')) : js_arr([])), 'mois' => $mois]);
}), 'signataires' => new JsFn(function($__this, $s = null, $p = null) {
js_call($GLOBALS['Auth_'], 'assertSite_', $s, js_cf('str_', js_get($p, 'site_id')));
return js_call($GLOBALS['Signataires_'], 'liste', $s, js_cf('str_', js_get($p, 'site_id')));
}), 'demander' => new JsFn(function($__this, $s = null, $p = null) {
js_call($__this, 'ensure_');
if (!js_truthy(js_call($GLOBALS['Auth_'], 'can_', $s, 'CAISSE', 'edit'))) {
js_cf('fail_', 'Vous n\'avez pas le droit de demander une alimentation de caisse.');
}
$siteId = js_cf('str_', js_get($p, 'site_id'));
if (!js_truthy(js_call($GLOBALS['Db_'], 'find', 'Sites', new JsFn(function($__this, $x = null) use ($siteId) {
return (js_truthy($__t0 = js_seq(js_get($x, 'site_id'), $siteId)) ? js_cf('toBool_', js_get($x, 'actif')) : $__t0);
})))) {
js_cf('fail_', 'Site invalide.');
}
js_call($GLOBALS['Auth_'], 'assertSite_', $s, $siteId);
$montant = js_cf('round2_', js_cf('pos_', js_get($p, 'montant'), 'Le montant demandé'));
$motif = js_cf('str_', js_get($p, 'motif'));
if (!js_truthy($motif)) {
js_cf('fail_', 'Indiquez le motif de la demande (achats locaux prévus).');
}
$dem = js_call($GLOBALS['ESign_'], 'exiger', $s, $p, $siteId, 'demandeur_nom', 'demandeur_poste', 'le demandeur');
$numero = js_cf('numeroAnnuel_', 'CAI', js_call($GLOBALS['Db_'], 'all', 'Caisse_Demandes'));
$d = js_obj(['caisse_id' => js_cf('newId_', 'CAI'), 'numero' => $numero, 'site_id' => $siteId, 'date' => js_cf('today_'), 'statut' => 'DEMANDEE', 'montant_demande' => $montant, 'motif' => $motif, 'demandeur_id' => js_get($s, 'user_id'), 'demandeur_nom' => js_get($dem, 'nom'), 'demandeur_poste' => js_get($dem, 'poste'), 'montant_valide' => '', 'valide_par' => '', 'date_validation' => '', 'motif_rejet' => '', 'montant_verse' => '', 'verse_par' => '', 'date_versement' => '', 'mode_versement' => '', 'num_piece' => '', 'recu_nom' => '', 'recu_poste' => '', 'reliquat_restitue' => '', 'justification' => '', 'cloture_demandee_par' => '', 'date_demande_cloture' => '', 'cloture_par' => '', 'date_cloture' => '', 'created_at' => js_cf('now_')]);
js_call($GLOBALS['Db_'], 'insert', 'Caisse_Demandes', $d);
js_call($GLOBALS['ESign_'], 'sceller', $s, $dem, 'caisse', js_get($d, 'caisse_id'), 'demandeur');
js_cf('audit_', $s, 'CREATE', 'Caisse_Demandes', js_get($d, 'caisse_id'), js_obj(['numero' => $numero, 'site' => $siteId, 'montant' => $montant]));
return js_get($d, 'caisse_id');
}), 'valider' => new JsFn(function($__this, $s = null, $p = null) {
js_call($__this, 'ensure_');
js_cf('assertRole_', $s, js_arr(['OPERATIONS', 'ADMIN']), 'Seule la Cellule Opération (ou le Gérant) valide une demande d\'alimentation de caisse.');
$d = js_call($__this, 'get_', $s, js_get($p, 'caisse_id'));
if (!js_seq(js_get($d, 'statut'), 'DEMANDEE')) {
js_cf('fail_', 'Cette demande n\'est plus en attente de validation.');
}
$m = ((js_seq(js_get($p, 'montant'), null) || js_seq(js_get($p, 'montant'), '')) ? js_cf('Number', js_get($d, 'montant_demande')) : js_cf('round2_', js_cf('pos_', js_get($p, 'montant'), 'Le montant validé')));
if (js_gt($m, js_add(js_cf('Number', js_get($d, 'montant_demande')), 0.005))) {
js_cf('fail_', 'Le montant validé ne peut pas dépasser le montant demandé.');
}
js_call($GLOBALS['Db_'], 'update', 'Caisse_Demandes', 'caisse_id', js_get($d, 'caisse_id'), js_obj(['statut' => 'VALIDEE', 'montant_valide' => $m, 'valide_par' => js_get($s, 'user_id'), 'date_validation' => js_cf('now_')]));
js_call($GLOBALS['ESign_'], 'sceller', $s, js_call($GLOBALS['ESign_'], 'moi', $s), 'caisse', js_get($d, 'caisse_id'), 'validation');
js_cf('audit_', $s, 'APPROVE', 'Caisse_Demandes', js_get($d, 'caisse_id'), js_obj(['montant' => $m]));
return true;
}), 'rejeter' => new JsFn(function($__this, $s = null, $p = null) {
js_call($__this, 'ensure_');
js_cf('assertRole_', $s, js_arr(['OPERATIONS', 'ADMIN', 'DAF']), 'Vous ne pouvez pas rejeter cette demande.');
$d = js_call($__this, 'get_', $s, js_get($p, 'caisse_id'));
if (js_lt(js_call(js_arr(['DEMANDEE', 'VALIDEE']), 'indexOf', js_get($d, 'statut')), 0)) {
js_cf('fail_', 'Cette demande ne peut plus être rejetée.');
}
$motif = js_cf('str_', js_get($p, 'motif'));
if (!js_truthy($motif)) {
js_cf('fail_', 'Indiquez le motif du rejet.');
}
js_call($GLOBALS['Db_'], 'update', 'Caisse_Demandes', 'caisse_id', js_get($d, 'caisse_id'), js_obj(['statut' => 'REJETEE', 'motif_rejet' => $motif, 'valide_par' => js_get($s, 'user_id'), 'date_validation' => js_cf('now_')]));
js_cf('audit_', $s, 'REJECT', 'Caisse_Demandes', js_get($d, 'caisse_id'), js_obj(['motif' => $motif]));
return true;
}), 'verser' => new JsFn(function($__this, $s = null, $p = null) {
js_call($__this, 'ensure_');
js_cf('assertRole_', $s, js_arr(['DAF', 'ADMIN']), 'Seul le service DAF (ou le Gérant) verse l\'alimentation de la caisse.');
$d = js_call($__this, 'get_', $s, js_get($p, 'caisse_id'));
if (!js_seq(js_get($d, 'statut'), 'VALIDEE')) {
js_cf('fail_', 'Cette demande n\'est pas validée par la Cellule Opération.');
}
$date = (js_truthy($__t0 = js_cf('str_', js_get($p, 'date'))) ? $__t0 : js_cf('today_'));
if (!js_truthy(js_cf('isDate_', $date))) {
js_cf('fail_', 'La date du versement est invalide.');
}
if (js_lt(js_call($GLOBALS['PAY_MODES_'], 'indexOf', js_cf('str_', js_get($p, 'mode'))), 0)) {
js_cf('fail_', 'Choisissez le mode de versement.');
}
$m = ((js_seq(js_get($p, 'montant'), null) || js_seq(js_get($p, 'montant'), '')) ? js_cf('Number', js_get($d, 'montant_valide')) : js_cf('round2_', js_cf('pos_', js_get($p, 'montant'), 'Le montant versé')));
if (js_gt($m, js_add(js_cf('Number', js_get($d, 'montant_valide')), 0.005))) {
js_cf('fail_', js_add(js_add('Le montant versé ne peut pas dépasser le montant validé (', js_get($d, 'montant_valide')), ').'));
}
$rec = js_call($GLOBALS['Signataires_'], 'exiger', js_get($p, 'recu_nom'), js_get($p, 'recu_poste'), 'de la personne qui reçoit les fonds');
js_call($GLOBALS['Db_'], 'update', 'Caisse_Demandes', 'caisse_id', js_get($d, 'caisse_id'), js_obj(['statut' => 'ALIMENTEE', 'montant_verse' => $m, 'verse_par' => js_get($s, 'user_id'), 'date_versement' => $date, 'mode_versement' => js_cf('str_', js_get($p, 'mode')), 'num_piece' => js_cf('str_', js_get($p, 'num_piece')), 'recu_nom' => js_get($rec, 'nom'), 'recu_poste' => js_get($rec, 'poste')]));
js_call($GLOBALS['ESign_'], 'sceller', $s, js_call($GLOBALS['ESign_'], 'moi', $s), 'caisse', js_get($d, 'caisse_id'), 'versement');
js_cf('audit_', $s, 'PAYMENT', 'Caisse_Demandes', js_get($d, 'caisse_id'), js_obj(['montant' => $m]));
return true;
}), 'confirmerReception' => new JsFn(function($__this, $s = null, $p = null) {
js_call($__this, 'ensure_');
$d = js_call($__this, 'get_', $s, js_get($p, 'caisse_id'));
if (js_lt(js_call(js_arr(['ALIMENTEE', 'A_CLOTURER', 'CLOTUREE']), 'indexOf', js_get($d, 'statut')), 0)) {
js_cf('fail_', 'Aucun versement à confirmer.');
}
if (js_truthy(js_get($d, 'recu_confirme_par'))) {
js_cf('fail_', 'La réception des fonds est déjà confirmée.');
}
$sig = js_call($GLOBALS['ESign_'], 'exiger', $s, js_obj(['recu_nom' => js_get($d, 'recu_nom'), 'esign_pw' => js_get($p, 'esign_pw')]), js_get($d, 'site_id'), 'recu_nom', 'recu_poste', 'la personne qui a reçu les fonds');
js_call($GLOBALS['Db_'], 'update', 'Caisse_Demandes', 'caisse_id', js_get($d, 'caisse_id'), js_obj(['recu_confirme_par' => js_get($s, 'user_id'), 'recu_confirme_le' => js_cf('now_')]));
js_call($GLOBALS['ESign_'], 'sceller', $s, $sig, 'caisse', js_get($d, 'caisse_id'), 'recu');
js_cf('audit_', $s, 'CONFIRM', 'Caisse_Demandes', js_get($d, 'caisse_id'), js_obj([]));
return true;
}), 'depenser' => new JsFn(function($__this, $s = null, $p = null) {
js_call($__this, 'ensure_');
if (!js_truthy(js_call($GLOBALS['Auth_'], 'can_', $s, 'CAISSE', 'edit'))) {
js_cf('fail_', 'Vous n\'avez pas le droit de saisir une dépense de caisse.');
}
$d = js_call($__this, 'get_', $s, js_get($p, 'caisse_id'));
if (!js_seq(js_get($d, 'statut'), 'ALIMENTEE')) {
js_cf('fail_', ((js_seq(js_get($d, 'statut'), 'A_CLOTURER') || js_seq(js_get($d, 'statut'), 'CLOTUREE')) ? 'Cette caisse est en clôture : plus de dépense possible.' : 'Cette demande n\'a pas encore été alimentée par le DAF.'));
}
if (!js_truthy(js_cf('isDate_', js_get($p, 'date')))) {
js_cf('fail_', 'La date de la dépense est invalide.');
}
if (js_gt(js_get($p, 'date'), js_cf('today_'))) {
js_cf('fail_', 'La date ne peut pas être dans le futur.');
}
$nomF = (js_truthy($__t0 = js_cf('str_', js_get($p, 'fournisseur'))) ? $__t0 : $GLOBALS['CAISSE_LIBRE_']);
$pieceN = js_cf('str_', js_get($p, 'num_piece'));
if ((!js_truthy(js_call($GLOBALS['Array'], 'isArray', js_get($p, 'lignes'))) || !js_truthy(js_len(js_get($p, 'lignes'))))) {
js_cf('fail_', 'Ajoutez au moins un produit acheté.');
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
$pu = js_cf('Number', js_call(js_cf('String', js_get($l, 'prix')), 'replace', ',', '.'));
if ((((js_truthy(js_cf('isNaN', $pu)) || js_lt($pu, 0)) || js_seq(js_get($l, 'prix'), '')) || js_eq(js_get($l, 'prix'), null))) {
js_cf('fail_', js_add(js_add('Ligne ', js_add($i, 1)), ' : prix d\'achat invalide.'));
}
return js_obj(['produit_id' => js_get($pr, 'produit_id'), 'quantite' => $q, 'prix_achat_reel' => $pu, 'montant' => js_cf('round2_', js_mul($q, $pu)), 'designation' => js_get($pr, 'designation')]);
}));
$total = js_cf('round2_', js_call($lignes, 'reduce', new JsFn(function($__this, $t = null, $l = null) {
return js_add($t, js_get($l, 'montant'));
}), 0));
if (!js_gt($total, 0)) {
js_cf('fail_', 'Le total de la dépense doit être supérieur à 0.');
}
$c = js_call($__this, 'calc_', $d, js_call($GLOBALS['Db_'], 'all', 'Caisse_Depenses'));
if (js_gt($total, js_add(js_get($c, 'reste'), 0.005))) {
js_cf('fail_', js_add(js_add(js_add(js_add('Solde de caisse insuffisant : il reste ', js_get($c, 'reste')), ' sur la demande '), js_get($d, 'numero')), '. Demandez une nouvelle alimentation.'));
}
$four = js_call($GLOBALS['Db_'], 'find', 'Fournisseurs', new JsFn(function($__this, $f = null) use ($nomF) {
return js_seq(js_call(js_cf('String', js_get($f, 'nom')), 'toLowerCase'), js_call($nomF, 'toLowerCase'));
}));
if (!js_truthy($four)) {
($four = js_obj(['fournisseur_id' => js_cf('newId_', 'FOU'), 'nom' => $nomF, 'contact' => '', 'telephone' => '', 'adresse' => '', 'delai_paiement_j' => 0, 'actif' => true]));
js_call($GLOBALS['Db_'], 'insert', 'Fournisseurs', $four);
} else {
if (!js_truthy(js_cf('toBool_', js_get($four, 'actif')))) {
js_call($GLOBALS['Db_'], 'update', 'Fournisseurs', 'fournisseur_id', js_get($four, 'fournisseur_id'), js_obj(['actif' => true]));
}
}
if ((js_truthy($pieceN) && js_truthy(js_call(js_call($GLOBALS['Db_'], 'all', 'Achats'), 'some', new JsFn(function($__this, $a = null) use (&$four, $pieceN) {
return (js_truthy($__t0 = (js_truthy($__t1 = js_seq(js_get($a, 'fournisseur_id'), js_get($four, 'fournisseur_id'))) ? js_seq(js_cf('String', js_get($a, 'num_document')), $pieceN) : $__t1)) ? !js_seq(js_get($a, 'statut_reglement'), 'ANNULE') : $__t0);
}))))) {
js_cf('fail_', 'Ce numéro de pièce est déjà enregistré pour ce fournisseur.');
}
js_cf('ensureColumns_', 'Reglements', js_arr(['saisi_par']));
$achatId = js_cf('newId_', 'ACH');
js_call($GLOBALS['Db_'], 'insert', 'Achats', js_obj(['achat_id' => $achatId, 'date' => js_get($p, 'date'), 'fournisseur_id' => js_get($four, 'fournisseur_id'), 'num_document' => $pieceN, 'type_achat' => 'LOCAL', 'site_id' => js_get($d, 'site_id'), 'total' => $total, 'statut_reglement' => 'PAYE', 'created_by' => js_get($s, 'user_id')]));
js_call($GLOBALS['Db_'], 'insertMany', 'Achats_Lignes', js_call($lignes, 'map', new JsFn(function($__this, $l = null) use ($achatId) {
return js_obj(['ligne_id' => js_cf('newId_', 'AL'), 'achat_id' => $achatId, 'produit_id' => js_get($l, 'produit_id'), 'quantite' => js_get($l, 'quantite'), 'prix_achat_reel' => js_get($l, 'prix_achat_reel'), 'montant' => js_get($l, 'montant')]);
})));
js_call($GLOBALS['Db_'], 'insertMany', 'Mouvements_Stock', js_call($lignes, 'map', new JsFn(function($__this, $l = null) use ($p, $d, $achatId) {
return js_obj(['mvt_id' => js_cf('newId_', 'MVT'), 'date' => js_get($p, 'date'), 'lieu_type' => 'SITE', 'site_id' => js_get($d, 'site_id'), 'produit_id' => js_get($l, 'produit_id'), 'type_mvt' => 'ACHAT_LOCAL', 'quantite' => js_get($l, 'quantite'), 'prix_unitaire' => js_get($l, 'prix_achat_reel'), 'montant' => js_get($l, 'montant'), 'doc_type' => 'ACHAT', 'doc_id' => $achatId]);
})));
js_call($GLOBALS['Db_'], 'insert', 'Reglements', js_obj(['reglement_id' => js_cf('newId_', 'REG'), 'achat_id' => $achatId, 'date' => js_get($p, 'date'), 'montant' => $total, 'mode_paiement' => 'Espèces', 'num_piece' => js_get($d, 'numero'), 'statut' => 'PAYE', 'saisi_par' => js_get($s, 'user_id')]));
$dep = js_obj(['dep_id' => js_cf('newId_', 'DEP'), 'caisse_id' => js_get($d, 'caisse_id'), 'site_id' => js_get($d, 'site_id'), 'date' => js_get($p, 'date'), 'fournisseur_id' => js_get($four, 'fournisseur_id'), 'fournisseur_nom' => js_get($four, 'nom'), 'num_piece' => $pieceN, 'achat_id' => $achatId, 'total' => $total, 'statut' => 'VALIDE', 'resume' => js_call(js_call($lignes, 'map', new JsFn(function($__this, $l = null) {
return js_add(js_add(js_get($l, 'designation'), ' × '), js_get($l, 'quantite'));
})), 'join', ', '), 'saisi_par' => js_get($s, 'user_id'), 'created_at' => js_cf('now_')]);
js_call($GLOBALS['Db_'], 'insert', 'Caisse_Depenses', $dep);
js_cf('audit_', $s, 'CREATE', 'Caisse_Depenses', js_get($dep, 'dep_id'), js_obj(['caisse' => js_get($d, 'numero'), 'total' => $total, 'achat' => $achatId]));
return js_obj(['dep_id' => js_get($dep, 'dep_id'), 'reste' => js_cf('round2_', js_sub(js_get($c, 'reste'), $total))]);
}), 'annulerDepense' => new JsFn(function($__this, $s = null, $p = null) {
js_call($__this, 'ensure_');
js_cf('assertRole_', $s, js_arr(['OPERATIONS', 'DAF', 'ADMIN']), 'Seule la Cellule Opération, le DAF ou le Gérant annule une dépense de caisse.');
$x = js_call($GLOBALS['Db_'], 'find', 'Caisse_Depenses', new JsFn(function($__this, $y = null) use ($p) {
return js_seq(js_get($y, 'dep_id'), js_get($p, 'dep_id'));
}));
if (!js_truthy($x)) {
js_cf('fail_', 'Dépense introuvable.');
}
js_call($GLOBALS['Auth_'], 'assertSite_', $s, js_get($x, 'site_id'));
if (js_seq(js_get($x, 'statut'), 'ANNULE')) {
js_cf('fail_', 'Cette dépense est déjà annulée.');
}
$d = js_call($GLOBALS['Db_'], 'find', 'Caisse_Demandes', new JsFn(function($__this, $y = null) use ($x) {
return js_seq(js_get($y, 'caisse_id'), js_get($x, 'caisse_id'));
}));
if ((js_truthy($d) && js_seq(js_get($d, 'statut'), 'CLOTUREE'))) {
js_cf('fail_', 'La caisse est clôturée : la dépense ne peut plus être annulée.');
}
$motif = js_cf('str_', js_get($p, 'motif'));
if (!js_truthy($motif)) {
js_cf('fail_', 'Indiquez le motif de l\'annulation.');
}
js_call($GLOBALS['Achats_'], 'cancel', $s, js_obj(['achat_id' => js_get($x, 'achat_id'), 'motif' => $motif]));
js_call($GLOBALS['Db_'], 'update', 'Caisse_Depenses', 'dep_id', js_get($x, 'dep_id'), js_obj(['statut' => 'ANNULE']));
js_cf('audit_', $s, 'CANCEL', 'Caisse_Depenses', js_get($x, 'dep_id'), js_obj(['motif' => $motif]));
return true;
}), 'demanderCloture' => new JsFn(function($__this, $s = null, $p = null) {
js_call($__this, 'ensure_');
if (!js_truthy(js_call($GLOBALS['Auth_'], 'can_', $s, 'CAISSE', 'edit'))) {
js_cf('fail_', 'Vous n\'avez pas le droit de clôturer une caisse.');
}
$d = js_call($__this, 'get_', $s, js_get($p, 'caisse_id'));
if (!js_seq(js_get($d, 'statut'), 'ALIMENTEE')) {
js_cf('fail_', 'Seule une caisse alimentée peut être clôturée.');
}
js_call($GLOBALS['Db_'], 'update', 'Caisse_Demandes', 'caisse_id', js_get($d, 'caisse_id'), js_obj(['statut' => 'A_CLOTURER', 'justification' => js_cf('str_', js_get($p, 'justification')), 'cloture_demandee_par' => js_get($s, 'user_id'), 'date_demande_cloture' => js_cf('now_')]));
js_cf('audit_', $s, 'SUBMIT', 'Caisse_Demandes', js_get($d, 'caisse_id'), js_obj(['reste' => js_get(js_call($__this, 'calc_', $d, js_call($GLOBALS['Db_'], 'all', 'Caisse_Depenses')), 'reste')]));
return true;
}), 'validerCloture' => new JsFn(function($__this, $s = null, $p = null) {
js_call($__this, 'ensure_');
js_cf('assertRole_', $s, js_arr(['OPERATIONS', 'ADMIN']), 'Seule la Cellule Opération (ou le Gérant) valide la clôture d\'une caisse.');
$d = js_call($__this, 'get_', $s, js_get($p, 'caisse_id'));
if (!js_seq(js_get($d, 'statut'), 'A_CLOTURER')) {
js_cf('fail_', 'Cette caisse n\'est pas en attente de clôture.');
}
$reste = js_get(js_call($__this, 'calc_', $d, js_call($GLOBALS['Db_'], 'all', 'Caisse_Depenses')), 'reste');
js_call($GLOBALS['Db_'], 'update', 'Caisse_Demandes', 'caisse_id', js_get($d, 'caisse_id'), js_obj(['statut' => 'CLOTUREE', 'reliquat_restitue' => $reste, 'cloture_par' => js_get($s, 'user_id'), 'date_cloture' => js_cf('now_')]));
js_cf('audit_', $s, 'CLOSE', 'Caisse_Demandes', js_get($d, 'caisse_id'), js_obj(['reliquat' => $reste]));
return true;
}), 'rouvrirCloture' => new JsFn(function($__this, $s = null, $p = null) {
js_call($__this, 'ensure_');
js_cf('assertRole_', $s, js_arr(['OPERATIONS', 'ADMIN']), 'Seule la Cellule Opération (ou le Gérant) renvoie une clôture au site.');
$d = js_call($__this, 'get_', $s, js_get($p, 'caisse_id'));
if (!js_seq(js_get($d, 'statut'), 'A_CLOTURER')) {
js_cf('fail_', 'Cette caisse n\'est pas en attente de clôture.');
}
js_call($GLOBALS['Db_'], 'update', 'Caisse_Demandes', 'caisse_id', js_get($d, 'caisse_id'), js_obj(['statut' => 'ALIMENTEE', 'justification' => '', 'cloture_demandee_par' => '', 'date_demande_cloture' => '']));
js_cf('audit_', $s, 'REOPEN', 'Caisse_Demandes', js_get($d, 'caisse_id'));
return true;
})]);
}];
