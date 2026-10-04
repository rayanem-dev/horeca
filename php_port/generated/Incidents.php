<?php
// Fichier généré à partir de Incidents.gs par outils/php_transpile.cjs — ne pas modifier à la main.
return ['decl' => function () {

}, 'run' => function () {
$GLOBALS['INC_STATUTS_'] = js_obj(['OUVERT' => 'Ouvert', 'EN_COURS' => 'Action en cours', 'A_CONTROLER' => 'À contrôler', 'CLOS' => 'Clos']);
$GLOBALS['INC_TYPES_'] = js_obj(['INCIDENT' => 'Incident', 'RECLAMATION' => 'Réclamation']);
$GLOBALS['INC_GRAVITES_'] = js_obj(['MINEURE' => 'Mineure', 'MAJEURE' => 'Majeure', 'CRITIQUE' => 'Critique']);
$GLOBALS['INC_CATEGORIES_'] = js_obj(['INCIDENT' => js_arr(['Rupture de produit', 'Hygiène / sécurité alimentaire', 'Malaise / intoxication', 'Panne de matériel', 'Retard de livraison', 'Non-conformité à la réception', 'Personnel (absence, accident)', 'Autre']), 'RECLAMATION' => js_arr(['Qualité gustative / présentation', 'Quantité insuffisante', 'Retard de service', 'Propreté / hygiène', 'Menu non conforme au contrat', 'Autre'])]);
$GLOBALS['Incidents_'] = js_obj(['ensure_' => new JsFn(function($__this) {
js_cf('ensureAttSheets_');
}), 'ctrlRoles_' => js_arr(['OPERATIONS', 'SUPERVISEUR', 'ADMIN']), 'peutClore_' => new JsFn(function($__this, $s = null, $inc = null) {
return (js_truthy($__t0 = js_cf('hasRole_', $s, js_get($__this, 'ctrlRoles_'))) ? $__t0 : (js_truthy($__t1 = js_seq(js_get($s, 'role'), 'INTENDANT')) ? js_seq(js_get($inc, 'gravite'), 'MINEURE') : $__t1));
}), 'get_' => new JsFn(function($__this, $s = null, $id = null) {
$i = js_call($GLOBALS['Db_'], 'find', 'Incidents', new JsFn(function($__this, $x = null) use ($id) {
return js_seq(js_get($x, 'inc_id'), $id);
}));
if (!js_truthy($i)) {
js_cf('fail_', 'Incident introuvable.');
}
js_call($GLOBALS['Auth_'], 'assertSite_', $s, js_get($i, 'site_id'));
return $i;
}), 'vue_' => new JsFn(function($__this, $s = null, $i = null, $actions = null, $sites = null, $users = null) {
$acts = js_call(js_call($actions, 'filter', new JsFn(function($__this, $a = null) use ($i) {
return js_seq(js_get($a, 'inc_id'), js_get($i, 'inc_id'));
})), 'map', new JsFn(function($__this, $a = null) {
$retard = (js_truthy($__t0 = (js_truthy($__t1 = !js_seq(js_get($a, 'statut'), 'FAITE')) ? js_get($a, 'echeance') : $__t1)) ? js_lt(js_call(js_cf('String', js_get($a, 'echeance')), 'slice', 0, 10), js_cf('today_')) : $__t0);
return js_obj(['action_id' => js_get($a, 'action_id'), 'action' => js_get($a, 'action'), 'responsable' => js_get($a, 'responsable'), 'echeance' => (js_truthy(js_get($a, 'echeance')) ? js_call(js_cf('String', js_get($a, 'echeance')), 'slice', 0, 10) : ''), 'statut' => js_get($a, 'statut'), 'date_faite' => (js_truthy(js_get($a, 'date_faite')) ? js_call(js_cf('String', js_get($a, 'date_faite')), 'slice', 0, 10) : ''), 'resultat' => js_get($a, 'resultat'), 'retard' => !!js_truthy($retard)]);
}));
return js_obj(['inc_id' => js_get($i, 'inc_id'), 'numero' => js_get($i, 'numero'), 'type' => js_get($i, 'type'), 'type_lib' => (js_truthy($__t0 = js_get($GLOBALS['INC_TYPES_'], js_get($i, 'type'))) ? $__t0 : js_get($i, 'type')), 'site_id' => js_get($i, 'site_id'), 'site_nom' => (js_truthy($__t1 = js_get((js_truthy($__t2 = js_get($sites, js_get($i, 'site_id'))) ? $__t2 : js_obj([])), 'nom')) ? $__t1 : js_get($i, 'site_id')), 'date' => js_call(js_cf('String', js_get($i, 'date')), 'slice', 0, 10), 'categorie' => js_get($i, 'categorie'), 'gravite' => js_get($i, 'gravite'), 'gravite_lib' => (js_truthy($__t3 = js_get($GLOBALS['INC_GRAVITES_'], js_get($i, 'gravite'))) ? $__t3 : js_get($i, 'gravite')), 'description' => js_get($i, 'description'), 'client_nom' => (js_truthy($__t4 = js_get($i, 'client_nom')) ? $__t4 : ''), 'declare_nom' => js_get($i, 'declare_nom'), 'declare_poste' => js_get($i, 'declare_poste'), 'statut' => js_get($i, 'statut'), 'statut_lib' => (js_truthy($__t5 = js_get($GLOBALS['INC_STATUTS_'], js_get($i, 'statut'))) ? $__t5 : js_get($i, 'statut')), 'cause' => js_get($i, 'cause'), 'actions' => $acts, 'nb_retard' => js_len(js_call($acts, 'filter', new JsFn(function($__this, $a = null) {
return js_get($a, 'retard');
}))), 'controle_note' => js_get($i, 'controle_note'), 'clos_par_nom' => js_cf('userName_', $users, js_get($i, 'clos_par')), 'date_cloture' => (js_truthy(js_get($i, 'date_cloture')) ? js_call(js_cf('String', js_get($i, 'date_cloture')), 'slice', 0, 10) : ''), 'motif_renvoi' => (js_truthy($__t6 = js_get($i, 'motif_renvoi')) ? $__t6 : ''), 'peutClore' => js_call($__this, 'peutClore_', $s, $i)]);
}), 'bootstrap' => new JsFn(function($__this, $s = null) {
js_call($__this, 'ensure_');
$sites = js_call(js_call($GLOBALS['Auth_'], 'visibleSites_', $s), 'filter', new JsFn(function($__this, $x = null) {
return js_cf('toBool_', js_get($x, 'actif'));
}));
$ids = js_call($sites, 'map', new JsFn(function($__this, $x = null) {
return js_get($x, 'site_id');
}));
$byId = js_obj([]);
js_call(js_call($GLOBALS['Db_'], 'all', 'Sites'), 'forEach', new JsFn(function($__this, $x = null) use ($byId) {
js_set($byId, js_get($x, 'site_id'), $x);
}));
$actions = js_call($GLOBALS['Db_'], 'all', 'Incidents_Actions');
$users = js_call($GLOBALS['Db_'], 'all', 'Users');
$self = $__this;
$liste = js_call(js_call(js_call(js_call(js_call($GLOBALS['Db_'], 'all', 'Incidents'), 'filter', new JsFn(function($__this, $i = null) use ($ids) {
return js_ge(js_call($ids, 'indexOf', js_get($i, 'site_id')), 0);
})), 'sort', new JsFn(function($__this, $a = null, $b = null) {
return (js_lt(js_cf('String', js_get($b, 'numero')), js_cf('String', js_get($a, 'numero'))) ? (-1) : 1);
})), 'slice', 0, 400), 'map', new JsFn(function($__this, $i = null) use ($self, $s, $actions, $byId, $users) {
return js_call($self, 'vue_', $s, $i, $actions, $byId, $users);
}));
return js_obj(['sceaux' => js_call($GLOBALS['ESign_'], 'tous', 'incident'), 'statuts' => $GLOBALS['INC_STATUTS_'], 'types' => $GLOBALS['INC_TYPES_'], 'gravites' => $GLOBALS['INC_GRAVITES_'], 'categories' => $GLOBALS['INC_CATEGORIES_'], 'incidents' => $liste, 'canEdit' => js_call($GLOBALS['Auth_'], 'can_', $s, 'INCIDENTS', 'edit'), 'sites' => js_call($sites, 'map', new JsFn(function($__this, $x = null) {
return js_obj(['site_id' => js_get($x, 'site_id'), 'nom' => js_get($x, 'nom')]);
})), 'clients' => js_call(js_call(js_call($GLOBALS['Db_'], 'all', 'Clients'), 'filter', new JsFn(function($__this, $c = null) {
return js_cf('toBool_', js_get($c, 'actif'));
})), 'map', new JsFn(function($__this, $c = null) {
return js_obj(['client_id' => js_get($c, 'client_id'), 'nom' => js_get($c, 'nom')]);
})), 'signataires' => (js_truthy(js_get($sites, 0)) ? js_call($GLOBALS['Signataires_'], 'liste', $s, js_get(js_get($sites, 0), 'site_id')) : js_arr([])), 'resume' => js_obj(['ouverts' => js_len(js_call($liste, 'filter', new JsFn(function($__this, $i = null) {
return !js_seq(js_get($i, 'statut'), 'CLOS');
}))), 'en_retard' => js_len(js_call($liste, 'filter', new JsFn(function($__this, $i = null) {
return js_gt(js_get($i, 'nb_retard'), 0);
}))), 'a_controler' => js_len(js_call($liste, 'filter', new JsFn(function($__this, $i = null) {
return js_seq(js_get($i, 'statut'), 'A_CONTROLER');
})))])]);
}), 'save' => new JsFn(function($__this, $s = null, $p = null) {
js_call($__this, 'ensure_');
if (!js_truthy(js_call($GLOBALS['Auth_'], 'can_', $s, 'INCIDENTS', 'edit'))) {
js_cf('fail_', 'Vous n\'avez pas le droit de déclarer un incident.');
}
$type = js_cf('str_', js_get($p, 'type'));
if (!js_truthy(js_get($GLOBALS['INC_TYPES_'], $type))) {
js_cf('fail_', 'Choisissez : incident ou réclamation.');
}
$grav = js_cf('str_', js_get($p, 'gravite'));
if (!js_truthy(js_get($GLOBALS['INC_GRAVITES_'], $grav))) {
js_cf('fail_', 'Choisissez la gravité.');
}
$siteId = js_cf('str_', js_get($p, 'site_id'));
if (!js_truthy(js_call($GLOBALS['Db_'], 'find', 'Sites', new JsFn(function($__this, $x = null) use ($siteId) {
return js_seq(js_get($x, 'site_id'), $siteId);
})))) {
js_cf('fail_', 'Site invalide.');
}
js_call($GLOBALS['Auth_'], 'assertSite_', $s, $siteId);
$date = (js_truthy($__t0 = js_cf('str_', js_get($p, 'date'))) ? $__t0 : js_cf('today_'));
if (!js_truthy(js_cf('isDate_', $date))) {
js_cf('fail_', 'Date invalide.');
}
if (js_gt($date, js_cf('today_'))) {
js_cf('fail_', 'La date ne peut pas être dans le futur.');
}
$cat = js_cf('str_', js_get($p, 'categorie'));
if (js_lt(js_call(js_get($GLOBALS['INC_CATEGORIES_'], $type), 'indexOf', $cat), 0)) {
js_cf('fail_', 'Choisissez la catégorie.');
}
$desc = js_cf('str_', js_get($p, 'description'));
if (!js_truthy($desc)) {
js_cf('fail_', 'Décrivez le problème.');
}
$dec = js_call($GLOBALS['ESign_'], 'exiger', $s, $p, $siteId, 'declare_nom', 'declare_poste', 'le déclarant');
$cli = (js_truthy(js_cf('str_', js_get($p, 'client_id'))) ? js_call($GLOBALS['Db_'], 'find', 'Clients', new JsFn(function($__this, $c = null) use ($p) {
return js_seq(js_get($c, 'client_id'), js_get($p, 'client_id'));
})) : null);
$rec = js_obj(['type' => $type, 'site_id' => $siteId, 'date' => $date, 'categorie' => $cat, 'gravite' => $grav, 'description' => $desc, 'client_id' => (js_truthy($cli) ? js_get($cli, 'client_id') : ''), 'client_nom' => (js_truthy($cli) ? js_get($cli, 'nom') : ''), 'declare_nom' => js_get($dec, 'nom'), 'declare_poste' => js_get($dec, 'poste'), 'cause' => js_cf('str_', js_get($p, 'cause'))]);
if (js_truthy(js_get($p, 'inc_id'))) {
$i = js_call($__this, 'get_', $s, js_get($p, 'inc_id'));
if (js_seq(js_get($i, 'statut'), 'CLOS')) {
js_cf('fail_', 'Cet incident est clos : il ne peut plus être modifié.');
}
js_call($GLOBALS['Db_'], 'update', 'Incidents', 'inc_id', js_get($i, 'inc_id'), $rec);
js_call($GLOBALS['ESign_'], 'sceller', $s, $dec, 'incident', js_get($i, 'inc_id'), 'declarant');
js_cf('audit_', $s, 'UPDATE', 'Incidents', js_get($i, 'inc_id'));
return js_get($i, 'inc_id');
}
$numero = js_cf('numeroAnnuel_', (js_seq($type, 'INCIDENT') ? 'INC' : 'REC'), js_call($GLOBALS['Db_'], 'all', 'Incidents'));
$n = js_call($GLOBALS['Object'], 'assign', js_obj(['inc_id' => js_cf('newId_', 'INC'), 'numero' => $numero, 'statut' => 'OUVERT', 'declare_par' => js_get($s, 'user_id'), 'controle_note' => '', 'clos_par' => '', 'date_cloture' => '', 'motif_renvoi' => '', 'created_at' => js_cf('now_')]), $rec);
js_call($GLOBALS['Db_'], 'insert', 'Incidents', $n);
js_call($GLOBALS['ESign_'], 'sceller', $s, $dec, 'incident', js_get($n, 'inc_id'), 'declarant');
js_cf('audit_', $s, 'CREATE', 'Incidents', js_get($n, 'inc_id'), js_obj(['numero' => $numero, 'gravite' => $grav]));
return js_get($n, 'inc_id');
}), 'addAction' => new JsFn(function($__this, $s = null, $p = null) {
js_call($__this, 'ensure_');
if (!js_truthy(js_call($GLOBALS['Auth_'], 'can_', $s, 'INCIDENTS', 'edit'))) {
js_cf('fail_', 'Vous n\'avez pas le droit de saisir une action corrective.');
}
$i = js_call($__this, 'get_', $s, js_get($p, 'inc_id'));
if (js_seq(js_get($i, 'statut'), 'CLOS')) {
js_cf('fail_', 'Cet incident est clos.');
}
$action = js_cf('str_', js_get($p, 'action'));
if (!js_truthy($action)) {
js_cf('fail_', 'Décrivez l\'action corrective.');
}
$resp = js_cf('str_', js_get($p, 'responsable'));
if (!js_truthy($resp)) {
js_cf('fail_', 'Indiquez le responsable de l\'action.');
}
$ech = js_cf('str_', js_get($p, 'echeance'));
if (!js_truthy(js_cf('isDate_', $ech))) {
js_cf('fail_', 'Indiquez l\'échéance.');
}
if (js_truthy(js_cf('str_', js_get($p, 'cause')))) {
js_call($GLOBALS['Db_'], 'update', 'Incidents', 'inc_id', js_get($i, 'inc_id'), js_obj(['cause' => js_cf('str_', js_get($p, 'cause'))]));
}
js_call($GLOBALS['Db_'], 'insert', 'Incidents_Actions', js_obj(['action_id' => js_cf('newId_', 'ACT'), 'inc_id' => js_get($i, 'inc_id'), 'action' => $action, 'responsable' => $resp, 'echeance' => $ech, 'statut' => 'A_FAIRE', 'date_faite' => '', 'resultat' => '', 'created_at' => js_cf('now_')]));
js_call($GLOBALS['Db_'], 'update', 'Incidents', 'inc_id', js_get($i, 'inc_id'), js_obj(['statut' => 'EN_COURS', 'motif_renvoi' => '']));
js_cf('audit_', $s, 'CREATE', 'Incidents_Actions', js_get($i, 'inc_id'), js_obj(['action' => $action]));
return true;
}), 'actionFaite' => new JsFn(function($__this, $s = null, $p = null) {
js_call($__this, 'ensure_');
if (!js_truthy(js_call($GLOBALS['Auth_'], 'can_', $s, 'INCIDENTS', 'edit'))) {
js_cf('fail_', 'Vous n\'avez pas le droit de mettre à jour une action.');
}
$a = js_call($GLOBALS['Db_'], 'find', 'Incidents_Actions', new JsFn(function($__this, $x = null) use ($p) {
return js_seq(js_get($x, 'action_id'), js_get($p, 'action_id'));
}));
if (!js_truthy($a)) {
js_cf('fail_', 'Action introuvable.');
}
$i = js_call($__this, 'get_', $s, js_get($a, 'inc_id'));
if (js_seq(js_get($i, 'statut'), 'CLOS')) {
js_cf('fail_', 'Cet incident est clos.');
}
if (js_seq(js_get($a, 'statut'), 'FAITE')) {
js_cf('fail_', 'Cette action est déjà faite.');
}
js_call($GLOBALS['Db_'], 'update', 'Incidents_Actions', 'action_id', js_get($a, 'action_id'), js_obj(['statut' => 'FAITE', 'date_faite' => js_cf('today_'), 'resultat' => js_cf('str_', js_get($p, 'resultat'))]));
$restantes = js_len(js_call(js_call($GLOBALS['Db_'], 'all', 'Incidents_Actions'), 'filter', new JsFn(function($__this, $x = null) use ($i) {
return (js_truthy($__t0 = js_seq(js_get($x, 'inc_id'), js_get($i, 'inc_id'))) ? !js_seq(js_get($x, 'statut'), 'FAITE') : $__t0);
})));
if (!js_truthy($restantes)) {
js_call($GLOBALS['Db_'], 'update', 'Incidents', 'inc_id', js_get($i, 'inc_id'), js_obj(['statut' => 'A_CONTROLER']));
}
js_cf('audit_', $s, 'UPDATE', 'Incidents_Actions', js_get($a, 'action_id'), js_obj(['faite' => true]));
return js_obj(['a_controler' => !js_truthy($restantes)]);
}), 'controler' => new JsFn(function($__this, $s = null, $p = null) {
js_call($__this, 'ensure_');
$i = js_call($__this, 'get_', $s, js_get($p, 'inc_id'));
if (!js_truthy(js_call($__this, 'peutClore_', $s, $i))) {
js_cf('fail_', 'Seule la Cellule Opération, le Superviseur ou le Gérant contrôle et clôt cet incident.');
}
if (!js_seq(js_get($i, 'statut'), 'A_CONTROLER')) {
js_cf('fail_', (js_seq(js_get($i, 'statut'), 'CLOS') ? 'Cet incident est déjà clos.' : 'Toutes les actions correctives doivent être faites avant le contrôle.'));
}
$note = js_cf('str_', js_get($p, 'note'));
if (!js_truthy($note)) {
js_cf('fail_', 'Indiquez le résultat du contrôle.');
}
if (js_seq(js_get($p, 'accepte'), false)) {
js_call($GLOBALS['Db_'], 'update', 'Incidents', 'inc_id', js_get($i, 'inc_id'), js_obj(['statut' => 'EN_COURS', 'motif_renvoi' => $note]));
js_cf('audit_', $s, 'REJECT', 'Incidents', js_get($i, 'inc_id'), js_obj(['motif' => $note]));
return true;
}
js_call($GLOBALS['Db_'], 'update', 'Incidents', 'inc_id', js_get($i, 'inc_id'), js_obj(['statut' => 'CLOS', 'controle_note' => $note, 'clos_par' => js_get($s, 'user_id'), 'date_cloture' => js_cf('now_'), 'motif_renvoi' => '']));
js_cf('audit_', $s, 'CLOSE', 'Incidents', js_get($i, 'inc_id'), js_obj(['note' => $note]));
return true;
})]);
}];
