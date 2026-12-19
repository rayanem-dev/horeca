<?php
// Fichier généré à partir de Code.gs par outils/php_transpile.cjs — ne pas modifier à la main.
return ['decl' => function () {
$GLOBALS['include_'] = new JsFn(function($__this, $file = null) {
return js_call(js_call($GLOBALS['HtmlService'], 'createHtmlOutputFromFile', $file), 'getContent');
});
$GLOBALS['apiCall'] = new JsFn(function($__this, $token = null, $action = null, $payload = null) {
try {
$s = js_call($GLOBALS['Auth_'], 'session_', $token);
if (!js_truthy($s)) {
return js_obj(['ok' => false, 'code' => 'SESSION', 'error' => 'Session expirée. Veuillez vous reconnecter.']);
}
$a = js_get($GLOBALS['ACTIONS_'], $action);
if (!js_truthy($a)) {
return js_obj(['ok' => false, 'error' => 'Action inconnue.']);
}
if ((js_truthy(js_get($s, 'mustChange')) && !js_seq($action, 'auth.changePassword'))) {
return js_obj(['ok' => false, 'code' => 'MUST_CHANGE', 'error' => 'Changez votre mot de passe pour continuer.']);
}
if ((js_truthy(js_get($a, 'admin')) && !js_seq(js_get($s, 'role'), 'ADMIN'))) {
return js_obj(['ok' => false, 'error' => 'Accès réservé au Gérant.']);
}
if ((js_truthy(js_get($a, 'droit')) && !js_truthy(js_call($GLOBALS['Auth_'], 'can_', $s, js_get($a, 'droit'), 'view')))) {
return js_obj(['ok' => false, 'error' => 'Vous n\'avez pas le droit requis pour cette action.']);
}
if ((js_truthy(js_get($a, 'module')) && !js_truthy(js_call($GLOBALS['Auth_'], 'can_', $s, js_get($a, 'module'), (js_truthy($__t0 = js_get($a, 'level')) ? $__t0 : 'view'))))) {
return js_obj(['ok' => false, 'error' => 'Vous n\'avez pas le droit d\'effectuer cette action.']);
}
return js_obj(['ok' => true, 'data' => js_call($a, 'fn', $s, (js_truthy($__t1 = $payload) ? $__t1 : js_obj([])))]);
} catch (\Throwable $__ex) {
$e = js_err($__ex);
return js_cf('errorResult_', $e);
}
});
$GLOBALS['apiView'] = new JsFn(function($__this, $token = null, $code = null) {
try {
$s = js_call($GLOBALS['Auth_'], 'session_', $token);
if (!js_truthy($s)) {
return js_obj(['ok' => false, 'code' => 'SESSION', 'error' => 'Session expirée. Veuillez vous reconnecter.']);
}
if (js_truthy(js_get($s, 'mustChange'))) {
return js_obj(['ok' => false, 'code' => 'MUST_CHANGE', 'error' => 'Changez votre mot de passe pour continuer.']);
}
$m = js_call($GLOBALS['Db_'], 'find', 'Modules', new JsFn(function($__this, $x = null) use ($code) {
return (js_truthy($__t0 = (js_truthy($__t1 = js_seq(js_get($x, 'code'), $code)) ? js_seq(js_get($x, 'type'), 'module') : $__t1)) ? js_cf('toBool_', js_get($x, 'actif')) : $__t0);
}));
if (!js_truthy($m)) {
js_cf('fail_', 'Module inconnu.');
}
$allowed = (js_truthy(js_cf('toBool_', js_get($m, 'admin_only'))) ? js_seq(js_get($s, 'role'), 'ADMIN') : js_call($GLOBALS['Auth_'], 'can_', $s, $code, 'view'));
if (!js_truthy($allowed)) {
js_cf('fail_', 'Accès refusé à ce module.');
}
$vue = (js_seq($code, 'ACCUEIL') ? js_call($GLOBALS['Accueil_'], 'vue', $s) : js_get($GLOBALS['VIEWS_'], $code));
$html = (js_truthy($vue) ? js_cf('include_', $vue) : js_add(js_add('<div class="py-24 text-center text-stone-500"><h2 class="text-xl font-semibold text-stone-700">', js_cf('esc_', js_get($m, 'libelle'))), '</h2><p class="mt-2">Ce module sera livré à l\'étape suivante.</p></div>'));
return js_obj(['ok' => true, 'data' => js_obj(['html' => $html, 'can_edit' => js_call($GLOBALS['Auth_'], 'can_', $s, $code, 'edit')])]);
} catch (\Throwable $__ex) {
$e = js_err($__ex);
return js_cf('errorResult_', $e);
}
});
}, 'run' => function () {
$GLOBALS['VIEWS_'] = js_obj(['CONFIG' => 'Config_UI', 'CATALOGUE' => 'Catalogue_UI', 'ACHATS' => 'Achats_UI', 'MAGASIN' => 'Magasin_UI', 'OPS_COMMANDES' => 'Commandes_UI', 'PORTAIL_COMMANDES' => 'Commandes_UI', 'OPS_RECEPTIONS' => 'Receptions_UI', 'PORTAIL_RECEPTIONS' => 'Receptions_UI', 'PORTAIL_SORTIES' => 'Sorties_UI', 'PORTAIL_EFFECTIFS' => 'Effectifs_UI', 'PORTAIL_PRJ' => 'PRJ_UI', 'OPS_INVENTAIRES' => 'Inventaires_UI', 'PORTAIL_INVENTAIRES' => 'Inventaires_UI', 'OPS_CESSIONS' => 'Cessions_UI', 'ATTACHEMENTS' => 'Attachements_UI', 'DASHBOARD' => 'Dashboard_UI', 'REPORTING' => 'Reporting_UI', 'DEMANDES_ACHAT' => 'DemandesAchat_UI', 'BONS_COMMANDE' => 'BonsCommande_UI', 'PAIEMENTS' => 'Paiements_UI', 'RECETTES' => 'Recettes_UI', 'MENUS' => 'Menus_UI', 'PREVISIONS' => 'Previsions_UI', 'CAISSE' => 'Caisse_UI', 'INCIDENTS' => 'Incidents_UI', 'PERTES' => 'Pertes_UI', 'RAPPORT_JOUR' => 'RapportJour_UI', 'AIDE' => 'Aide_UI', 'ACCUEIL' => 'Accueil_UI', 'ASSISTANT' => 'Assistant_UI']);
$GLOBALS['ACTIONS_'] = js_obj(['auth.context' => js_obj(['fn' => new JsFn(function($__this, $s = null) {
return js_call($GLOBALS['Auth_'], 'context_', $s);
})]), 'auth.changePassword' => js_obj(['fn' => new JsFn(function($__this, $s = null, $p = null) {
return js_call($GLOBALS['Auth_'], 'changePassword', $s, $p);
})]), 'signataires.liste' => js_obj(['fn' => new JsFn(function($__this, $s = null, $p = null) {
js_call($GLOBALS['Auth_'], 'assertSite_', $s, js_cf('str_', js_get($p, 'site_id')));
return js_call($GLOBALS['Signataires_'], 'liste', $s, js_cf('str_', js_get($p, 'site_id')));
})]), 'assistant.etat' => js_obj(['admin' => true, 'fn' => new JsFn(function($__this, $s = null) {
return js_call($GLOBALS['Assistant_'], 'etat', $s);
})]), 'assistant.terminer' => js_obj(['admin' => true, 'fn' => new JsFn(function($__this, $s = null) {
return js_call($GLOBALS['Assistant_'], 'terminer', $s);
})]), 'accueil.summary' => js_obj(['fn' => new JsFn(function($__this, $s = null) {
return js_call($GLOBALS['Accueil_'], 'summary', $s);
})]), 'notifications.counts' => js_obj(['fn' => new JsFn(function($__this, $s = null) {
return js_call($GLOBALS['Notifications_'], 'counts', $s);
})]), 'config.bootstrap' => js_obj(['admin' => true, 'module' => 'CONFIG', 'level' => 'view', 'fn' => new JsFn(function($__this, $s = null) {
return js_call($GLOBALS['Config_'], 'bootstrap', $s);
})]), 'config.saveEntreprise' => js_obj(['admin' => true, 'module' => 'CONFIG', 'level' => 'edit', 'fn' => new JsFn(function($__this, $s = null, $p = null) {
return js_call($GLOBALS['Config_'], 'saveEntreprise', $s, $p);
})]), 'config.saveLogo' => js_obj(['admin' => true, 'module' => 'CONFIG', 'level' => 'edit', 'fn' => new JsFn(function($__this, $s = null, $p = null) {
return js_call($GLOBALS['Config_'], 'saveLogo', $s, $p);
})]), 'config.saveTheme' => js_obj(['admin' => true, 'module' => 'CONFIG', 'level' => 'edit', 'fn' => new JsFn(function($__this, $s = null, $p = null) {
return js_call($GLOBALS['Config_'], 'saveTheme', $s, $p);
})]), 'config.saveParams' => js_obj(['admin' => true, 'module' => 'CONFIG', 'level' => 'edit', 'fn' => new JsFn(function($__this, $s = null, $p = null) {
return js_call($GLOBALS['Config_'], 'saveParams', $s, $p);
})]), 'config.saveSite' => js_obj(['admin' => true, 'module' => 'CONFIG', 'level' => 'edit', 'fn' => new JsFn(function($__this, $s = null, $p = null) {
return js_call($GLOBALS['Config_'], 'saveSite', $s, $p);
})]), 'config.savePersonnel' => js_obj(['admin' => true, 'module' => 'CONFIG', 'level' => 'edit', 'fn' => new JsFn(function($__this, $s = null, $p = null) {
return js_call($GLOBALS['Config_'], 'savePersonnel', $s, $p);
})]), 'config.deletePersonnel' => js_obj(['admin' => true, 'module' => 'CONFIG', 'level' => 'edit', 'fn' => new JsFn(function($__this, $s = null, $p = null) {
return js_call($GLOBALS['Config_'], 'deletePersonnel', $s, $p);
})]), 'config.saveUser' => js_obj(['admin' => true, 'module' => 'CONFIG', 'level' => 'edit', 'fn' => new JsFn(function($__this, $s = null, $p = null) {
return js_call($GLOBALS['Config_'], 'saveUser', $s, $p);
})]), 'config.resetPassword' => js_obj(['admin' => true, 'module' => 'CONFIG', 'level' => 'edit', 'fn' => new JsFn(function($__this, $s = null, $p = null) {
return js_call($GLOBALS['Config_'], 'resetPassword', $s, $p);
})]), 'bdd.stats' => js_obj(['admin' => true, 'module' => 'CONFIG', 'level' => 'view', 'fn' => new JsFn(function($__this, $s = null) {
return js_call($GLOBALS['Bdd_'], 'stats', $s);
})]), 'sauvegardes.etat' => js_obj(['admin' => true, 'module' => 'CONFIG', 'level' => 'view', 'fn' => new JsFn(function($__this, $s = null, $p = null) {
return js_call($GLOBALS['SauvegardesApp_'], 'run', 'etat', $s, $p);
})]), 'sauvegardes.creer' => js_obj(['admin' => true, 'module' => 'CONFIG', 'level' => 'edit', 'fn' => new JsFn(function($__this, $s = null, $p = null) {
return js_call($GLOBALS['SauvegardesApp_'], 'run', 'creer', $s, $p);
})]), 'sauvegardes.telecharger' => js_obj(['admin' => true, 'module' => 'CONFIG', 'level' => 'edit', 'fn' => new JsFn(function($__this, $s = null, $p = null) {
return js_call($GLOBALS['SauvegardesApp_'], 'run', 'telecharger', $s, $p);
})]), 'sauvegardes.supprimer' => js_obj(['admin' => true, 'module' => 'CONFIG', 'level' => 'edit', 'fn' => new JsFn(function($__this, $s = null, $p = null) {
return js_call($GLOBALS['SauvegardesApp_'], 'run', 'supprimer', $s, $p);
})]), 'sauvegardes.restaurer' => js_obj(['admin' => true, 'module' => 'CONFIG', 'level' => 'edit', 'fn' => new JsFn(function($__this, $s = null, $p = null) {
return js_call($GLOBALS['SauvegardesApp_'], 'run', 'restaurer', $s, $p);
})]), 'bdd.backup' => js_obj(['admin' => true, 'module' => 'CONFIG', 'level' => 'edit', 'fn' => new JsFn(function($__this, $s = null, $p = null) {
return js_call($GLOBALS['Bdd_'], 'backup', $s, $p);
})]), 'bdd.listBackups' => js_obj(['admin' => true, 'module' => 'CONFIG', 'level' => 'view', 'fn' => new JsFn(function($__this, $s = null) {
return js_call($GLOBALS['Bdd_'], 'listBackups', $s);
})]), 'bdd.sante' => js_obj(['admin' => true, 'module' => 'CONFIG', 'level' => 'view', 'fn' => new JsFn(function($__this, $s = null) {
return js_call($GLOBALS['Bdd_'], 'sante', $s);
})]), 'bdd.optimiser' => js_obj(['admin' => true, 'module' => 'CONFIG', 'level' => 'edit', 'fn' => new JsFn(function($__this, $s = null, $p = null) {
return js_call($GLOBALS['Bdd_'], 'optimiser', $s, $p);
})]), 'bdd.clear' => js_obj(['admin' => true, 'module' => 'CONFIG', 'level' => 'edit', 'fn' => new JsFn(function($__this, $s = null, $p = null) {
return js_call($GLOBALS['Bdd_'], 'clear', $s, $p);
})]), 'bdd.reinitialiser' => js_obj(['admin' => true, 'module' => 'CONFIG', 'level' => 'edit', 'fn' => new JsFn(function($__this, $s = null, $p = null) {
return js_call($GLOBALS['Bdd_'], 'reinitialiser', $s, $p);
})]), 'bdd.restore' => js_obj(['admin' => true, 'module' => 'CONFIG', 'level' => 'edit', 'fn' => new JsFn(function($__this, $s = null, $p = null) {
return js_call($GLOBALS['Bdd_'], 'restore', $s, $p);
})]), 'catalogue.list' => js_obj(['module' => 'CATALOGUE', 'level' => 'view', 'fn' => new JsFn(function($__this, $s = null) {
return js_call($GLOBALS['Catalogue_'], 'list', $s);
})]), 'catalogue.import' => js_obj(['module' => 'CATALOGUE', 'level' => 'view', 'fn' => new JsFn(function($__this, $s = null, $p = null) {
return js_call($GLOBALS['Catalogue_'], 'import', $s, $p);
})]), 'catalogue.save' => js_obj(['module' => 'CATALOGUE', 'level' => 'edit', 'fn' => new JsFn(function($__this, $s = null, $p = null) {
return js_call($GLOBALS['Catalogue_'], 'save', $s, $p);
})]), 'achats.bootstrap' => js_obj(['module' => 'ACHATS', 'level' => 'view', 'droit' => 'VOIR_PRIX_ACHAT', 'fn' => new JsFn(function($__this, $s = null) {
return js_call($GLOBALS['Achats_'], 'bootstrap', $s);
})]), 'achats.detail' => js_obj(['module' => 'ACHATS', 'level' => 'view', 'droit' => 'VOIR_PRIX_ACHAT', 'fn' => new JsFn(function($__this, $s = null, $p = null) {
return js_call($GLOBALS['Achats_'], 'detail', $s, $p);
})]), 'achats.save' => js_obj(['module' => 'ACHATS', 'level' => 'edit', 'droit' => 'VOIR_PRIX_ACHAT', 'fn' => new JsFn(function($__this, $s = null, $p = null) {
return js_call($GLOBALS['Achats_'], 'save', $s, $p);
})]), 'achats.addReglement' => js_obj(['module' => 'PAIEMENTS', 'level' => 'edit', 'droit' => 'VOIR_FINANCES', 'fn' => new JsFn(function($__this, $s = null, $p = null) {
return js_call($GLOBALS['Achats_'], 'addReglement', $s, $p);
})]), 'paiements.bootstrap' => js_obj(['module' => 'PAIEMENTS', 'level' => 'view', 'droit' => 'VOIR_FINANCES', 'fn' => new JsFn(function($__this, $s = null) {
return js_call($GLOBALS['Paiements_'], 'bootstrap', $s);
})]), 'achats.cancel' => js_obj(['admin' => true, 'module' => 'ACHATS', 'level' => 'edit', 'fn' => new JsFn(function($__this, $s = null, $p = null) {
return js_call($GLOBALS['Achats_'], 'cancel', $s, $p);
})]), 'fournisseurs.save' => js_obj(['module' => 'ACHATS', 'level' => 'edit', 'droit' => 'VOIR_PRIX_ACHAT', 'fn' => new JsFn(function($__this, $s = null, $p = null) {
return js_call($GLOBALS['Fournisseurs_'], 'save', $s, $p);
})]), 'incidents.bootstrap' => js_obj(['module' => 'INCIDENTS', 'level' => 'view', 'fn' => new JsFn(function($__this, $s = null) {
return js_call($GLOBALS['Incidents_'], 'bootstrap', $s);
})]), 'incidents.save' => js_obj(['module' => 'INCIDENTS', 'level' => 'edit', 'fn' => new JsFn(function($__this, $s = null, $p = null) {
return js_call($GLOBALS['Incidents_'], 'save', $s, $p);
})]), 'incidents.addAction' => js_obj(['module' => 'INCIDENTS', 'level' => 'edit', 'fn' => new JsFn(function($__this, $s = null, $p = null) {
return js_call($GLOBALS['Incidents_'], 'addAction', $s, $p);
})]), 'incidents.actionFaite' => js_obj(['module' => 'INCIDENTS', 'level' => 'edit', 'fn' => new JsFn(function($__this, $s = null, $p = null) {
return js_call($GLOBALS['Incidents_'], 'actionFaite', $s, $p);
})]), 'incidents.controler' => js_obj(['module' => 'INCIDENTS', 'level' => 'edit', 'fn' => new JsFn(function($__this, $s = null, $p = null) {
return js_call($GLOBALS['Incidents_'], 'controler', $s, $p);
})]), 'pertes.bootstrap' => js_obj(['module' => 'PERTES', 'level' => 'view', 'fn' => new JsFn(function($__this, $s = null, $p = null) {
return js_call($GLOBALS['Pertes_'], 'bootstrap', $s, $p);
})]), 'pertes.stock' => js_obj(['module' => 'PERTES', 'level' => 'view', 'fn' => new JsFn(function($__this, $s = null, $p = null) {
return js_call($GLOBALS['Pertes_'], 'stock', $s, $p);
})]), 'pertes.saisir' => js_obj(['module' => 'PERTES', 'level' => 'edit', 'fn' => new JsFn(function($__this, $s = null, $p = null) {
return js_call($GLOBALS['Pertes_'], 'saisir', $s, $p);
})]), 'rapportJour.jour' => js_obj(['module' => 'RAPPORT_JOUR', 'level' => 'view', 'fn' => new JsFn(function($__this, $s = null, $p = null) {
return js_call($GLOBALS['RapportJour_'], 'jour', $s, $p);
})]), 'rapportJour.save' => js_obj(['module' => 'RAPPORT_JOUR', 'level' => 'edit', 'fn' => new JsFn(function($__this, $s = null, $p = null) {
return js_call($GLOBALS['RapportJour_'], 'save', $s, $p);
})]), 'rapportJour.transmettre' => js_obj(['module' => 'RAPPORT_JOUR', 'level' => 'edit', 'fn' => new JsFn(function($__this, $s = null, $p = null) {
return js_call($GLOBALS['RapportJour_'], 'transmettre', $s, $p);
})]), 'rapportJour.rouvrir' => js_obj(['module' => 'RAPPORT_JOUR', 'level' => 'view', 'fn' => new JsFn(function($__this, $s = null, $p = null) {
return js_call($GLOBALS['RapportJour_'], 'rouvrir', $s, $p);
})]), 'caisse.bootstrap' => js_obj(['module' => 'CAISSE', 'level' => 'view', 'fn' => new JsFn(function($__this, $s = null) {
return js_call($GLOBALS['Caisse_'], 'bootstrap', $s);
})]), 'caisse.signataires' => js_obj(['module' => 'CAISSE', 'level' => 'view', 'fn' => new JsFn(function($__this, $s = null, $p = null) {
return js_call($GLOBALS['Caisse_'], 'signataires', $s, $p);
})]), 'caisse.demander' => js_obj(['module' => 'CAISSE', 'level' => 'edit', 'fn' => new JsFn(function($__this, $s = null, $p = null) {
return js_call($GLOBALS['Caisse_'], 'demander', $s, $p);
})]), 'caisse.valider' => js_obj(['module' => 'CAISSE', 'level' => 'view', 'fn' => new JsFn(function($__this, $s = null, $p = null) {
return js_call($GLOBALS['Caisse_'], 'valider', $s, $p);
})]), 'caisse.rejeter' => js_obj(['module' => 'CAISSE', 'level' => 'view', 'fn' => new JsFn(function($__this, $s = null, $p = null) {
return js_call($GLOBALS['Caisse_'], 'rejeter', $s, $p);
})]), 'caisse.confirmerReception' => js_obj(['module' => 'CAISSE', 'level' => 'view', 'fn' => new JsFn(function($__this, $s = null, $p = null) {
return js_call($GLOBALS['Caisse_'], 'confirmerReception', $s, $p);
})]), 'signature.verifier' => js_obj(['fn' => new JsFn(function($__this, $s = null, $p = null) {
return js_call($GLOBALS['ESign_'], 'verifier', $s, $p);
})]), 'caisse.verser' => js_obj(['module' => 'CAISSE', 'level' => 'view', 'fn' => new JsFn(function($__this, $s = null, $p = null) {
return js_call($GLOBALS['Caisse_'], 'verser', $s, $p);
})]), 'caisse.depenser' => js_obj(['module' => 'CAISSE', 'level' => 'edit', 'fn' => new JsFn(function($__this, $s = null, $p = null) {
return js_call($GLOBALS['Caisse_'], 'depenser', $s, $p);
})]), 'caisse.annulerDepense' => js_obj(['module' => 'CAISSE', 'level' => 'view', 'fn' => new JsFn(function($__this, $s = null, $p = null) {
return js_call($GLOBALS['Caisse_'], 'annulerDepense', $s, $p);
})]), 'caisse.demanderCloture' => js_obj(['module' => 'CAISSE', 'level' => 'edit', 'fn' => new JsFn(function($__this, $s = null, $p = null) {
return js_call($GLOBALS['Caisse_'], 'demanderCloture', $s, $p);
})]), 'caisse.validerCloture' => js_obj(['module' => 'CAISSE', 'level' => 'view', 'fn' => new JsFn(function($__this, $s = null, $p = null) {
return js_call($GLOBALS['Caisse_'], 'validerCloture', $s, $p);
})]), 'caisse.rouvrirCloture' => js_obj(['module' => 'CAISSE', 'level' => 'view', 'fn' => new JsFn(function($__this, $s = null, $p = null) {
return js_call($GLOBALS['Caisse_'], 'rouvrirCloture', $s, $p);
})]), 'rapports.bootstrap' => js_obj(['module' => 'REPORTING', 'level' => 'view', 'fn' => new JsFn(function($__this, $s = null) {
return js_call($GLOBALS['Hub_'], 'bootstrap', $s);
})]), 'rapports.document' => js_obj(['module' => 'REPORTING', 'level' => 'view', 'fn' => new JsFn(function($__this, $s = null, $p = null) {
return js_call($GLOBALS['Hub_'], 'document', $s, $p);
})]), 'rapports.run' => js_obj(['module' => 'REPORTING', 'level' => 'view', 'fn' => new JsFn(function($__this, $s = null, $p = null) {
return js_call($GLOBALS['Hub_'], 'run', $s, $p);
})]), 'magasin.stock' => js_obj(['module' => 'MAGASIN', 'level' => 'view', 'fn' => new JsFn(function($__this, $s = null) {
return js_call($GLOBALS['Magasin_'], 'stock', $s);
})]), 'magasin.global' => js_obj(['module' => 'MAGASIN', 'level' => 'view', 'fn' => new JsFn(function($__this, $s = null) {
return js_call($GLOBALS['Magasin_'], 'global', $s);
})]), 'magasin.export' => js_obj(['module' => 'MAGASIN', 'level' => 'view', 'fn' => new JsFn(function($__this, $s = null) {
return js_call($GLOBALS['Magasin_'], 'exportData', $s);
})]), 'bonsCommande.bootstrap' => js_obj(['module' => 'BONS_COMMANDE', 'level' => 'view', 'droit' => 'VOIR_PRIX_ACHAT', 'fn' => new JsFn(function($__this, $s = null) {
return js_call($GLOBALS['BonsCommande_'], 'bootstrap', $s);
})]), 'bonsCommande.generate' => js_obj(['module' => 'BONS_COMMANDE', 'level' => 'edit', 'droit' => 'VOIR_PRIX_ACHAT', 'fn' => new JsFn(function($__this, $s = null, $p = null) {
return js_call($GLOBALS['BonsCommande_'], 'generate', $s, $p);
})]), 'bonsCommande.save' => js_obj(['module' => 'BONS_COMMANDE', 'level' => 'edit', 'droit' => 'VOIR_PRIX_ACHAT', 'fn' => new JsFn(function($__this, $s = null, $p = null) {
return js_call($GLOBALS['BonsCommande_'], 'save', $s, $p);
})]), 'bonsCommande.remove' => js_obj(['module' => 'BONS_COMMANDE', 'level' => 'edit', 'droit' => 'VOIR_PRIX_ACHAT', 'fn' => new JsFn(function($__this, $s = null, $p = null) {
return js_call($GLOBALS['BonsCommande_'], 'remove', $s, $p);
})]), 'bonsCommande.submit' => js_obj(['module' => 'BONS_COMMANDE', 'level' => 'edit', 'droit' => 'VOIR_PRIX_ACHAT', 'fn' => new JsFn(function($__this, $s = null, $p = null) {
return js_call($GLOBALS['BonsCommande_'], 'submit', $s, $p);
})]), 'bonsCommande.submitAll' => js_obj(['module' => 'BONS_COMMANDE', 'level' => 'edit', 'droit' => 'VOIR_PRIX_ACHAT', 'fn' => new JsFn(function($__this, $s = null) {
return js_call($GLOBALS['BonsCommande_'], 'submitAll', $s);
})]), 'bonsCommande.validateOps' => js_obj(['module' => 'BONS_COMMANDE', 'level' => 'edit', 'droit' => 'VOIR_PRIX_ACHAT', 'fn' => new JsFn(function($__this, $s = null, $p = null) {
return js_call($GLOBALS['BonsCommande_'], 'validateOps', $s, $p);
})]), 'bonsCommande.approveGerant' => js_obj(['module' => 'BONS_COMMANDE', 'level' => 'edit', 'droit' => 'VOIR_PRIX_ACHAT', 'fn' => new JsFn(function($__this, $s = null, $p = null) {
return js_call($GLOBALS['BonsCommande_'], 'approveGerant', $s, $p);
})]), 'bonsCommande.returnBc' => js_obj(['module' => 'BONS_COMMANDE', 'level' => 'edit', 'droit' => 'VOIR_PRIX_ACHAT', 'fn' => new JsFn(function($__this, $s = null, $p = null) {
return js_call($GLOBALS['BonsCommande_'], 'returnBc', $s, $p);
})]), 'bonsCommande.send' => js_obj(['module' => 'BONS_COMMANDE', 'level' => 'edit', 'droit' => 'VOIR_PRIX_ACHAT', 'fn' => new JsFn(function($__this, $s = null, $p = null) {
return js_call($GLOBALS['BonsCommande_'], 'send', $s, $p);
})]), 'bonsCommande.reopen' => js_obj(['module' => 'BONS_COMMANDE', 'level' => 'edit', 'droit' => 'VOIR_PRIX_ACHAT', 'fn' => new JsFn(function($__this, $s = null, $p = null) {
return js_call($GLOBALS['BonsCommande_'], 'reopen', $s, $p);
})]), 'bonsCommande.cancel' => js_obj(['module' => 'BONS_COMMANDE', 'level' => 'edit', 'droit' => 'VOIR_PRIX_ACHAT', 'fn' => new JsFn(function($__this, $s = null, $p = null) {
return js_call($GLOBALS['BonsCommande_'], 'cancel', $s, $p);
})]), 'bonsCommande.close' => js_obj(['module' => 'BONS_COMMANDE', 'level' => 'edit', 'droit' => 'VOIR_PRIX_ACHAT', 'fn' => new JsFn(function($__this, $s = null, $p = null) {
return js_call($GLOBALS['BonsCommande_'], 'close', $s, $p);
})]), 'bonsCommande.receive' => js_obj(['module' => 'BONS_COMMANDE', 'level' => 'edit', 'droit' => 'VOIR_PRIX_ACHAT', 'fn' => new JsFn(function($__this, $s = null, $p = null) {
return js_call($GLOBALS['BonsCommande_'], 'receive', $s, $p);
})]), 'bonsCommande.saveRegle' => js_obj(['module' => 'BONS_COMMANDE', 'level' => 'edit', 'droit' => 'VOIR_PRIX_ACHAT', 'fn' => new JsFn(function($__this, $s = null, $p = null) {
return js_call($GLOBALS['BonsCommande_'], 'saveRegle', $s, $p);
})]), 'commandes.bootstrap' => js_obj(['fn' => new JsFn(function($__this, $s = null) {
return js_call($GLOBALS['Commandes_'], 'bootstrap', $s);
})]), 'commandes.proposition' => js_obj(['module' => 'PORTAIL_COMMANDES', 'level' => 'view', 'fn' => new JsFn(function($__this, $s = null, $p = null) {
return js_call($GLOBALS['Commandes_'], 'proposition', $s, $p);
})]), 'commandes.fiche' => js_obj(['module' => 'PORTAIL_COMMANDES', 'level' => 'view', 'fn' => new JsFn(function($__this, $s = null, $p = null) {
return js_call($GLOBALS['Commandes_'], 'fiche', $s, $p);
})]), 'commandes.depuisStock' => js_obj(['module' => 'PORTAIL_COMMANDES', 'level' => 'edit', 'fn' => new JsFn(function($__this, $s = null, $p = null) {
return js_call($GLOBALS['Commandes_'], 'genererDepuisStock', $s, $p);
})]), 'commandes.save' => js_obj(['module' => 'PORTAIL_COMMANDES', 'level' => 'edit', 'fn' => new JsFn(function($__this, $s = null, $p = null) {
return js_call($GLOBALS['Commandes_'], 'create', $s, $p);
})]), 'commandes.validate' => js_obj(['module' => 'OPS_COMMANDES', 'level' => 'edit', 'fn' => new JsFn(function($__this, $s = null, $p = null) {
return js_call($GLOBALS['Commandes_'], 'validate', $s, $p);
})]), 'commandes.cancelValidation' => js_obj(['module' => 'OPS_COMMANDES', 'level' => 'edit', 'fn' => new JsFn(function($__this, $s = null, $p = null) {
return js_call($GLOBALS['Commandes_'], 'cancelValidation', $s, $p);
})]), 'demandesAchat.bootstrap' => js_obj(['module' => 'DEMANDES_ACHAT', 'level' => 'view', 'fn' => new JsFn(function($__this, $s = null) {
return js_call($GLOBALS['DemandesAchat_'], 'bootstrap', $s);
})]), 'demandesAchat.approve' => js_obj(['module' => 'DEMANDES_ACHAT', 'level' => 'edit', 'fn' => new JsFn(function($__this, $s = null, $p = null) {
return js_call($GLOBALS['DemandesAchat_'], 'approve', $s, $p);
})]), 'demandesAchat.reject' => js_obj(['module' => 'DEMANDES_ACHAT', 'level' => 'edit', 'fn' => new JsFn(function($__this, $s = null, $p = null) {
return js_call($GLOBALS['DemandesAchat_'], 'reject', $s, $p);
})]), 'commandes.dispatch' => js_obj(['module' => 'OPS_COMMANDES', 'level' => 'edit', 'droit' => 'VOIR_PRIX_ACHAT', 'fn' => new JsFn(function($__this, $s = null, $p = null) {
return js_call($GLOBALS['Commandes_'], 'dispatch', $s, $p);
})]), 'receptions.bootstrap' => js_obj(['fn' => new JsFn(function($__this, $s = null) {
return js_call($GLOBALS['Receptions_'], 'bootstrap', $s);
})]), 'receptions.save' => js_obj(['module' => 'PORTAIL_RECEPTIONS', 'level' => 'edit', 'fn' => new JsFn(function($__this, $s = null, $p = null) {
return js_call($GLOBALS['Receptions_'], 'save', $s, $p);
})]), 'sorties.bootstrap' => js_obj(['module' => 'PORTAIL_SORTIES', 'level' => 'view', 'fn' => new JsFn(function($__this, $s = null, $p = null) {
return js_call($GLOBALS['Sorties_'], 'bootstrap', $s, $p);
})]), 'sorties.save' => js_obj(['module' => 'PORTAIL_SORTIES', 'level' => 'edit', 'fn' => new JsFn(function($__this, $s = null, $p = null) {
return js_call($GLOBALS['Sorties_'], 'save', $s, $p);
})]), 'recettes.bootstrap' => js_obj(['module' => 'RECETTES', 'level' => 'view', 'fn' => new JsFn(function($__this, $s = null) {
return js_call($GLOBALS['Recettes_'], 'bootstrap', $s);
})]), 'recettes.save' => js_obj(['module' => 'RECETTES', 'level' => 'edit', 'fn' => new JsFn(function($__this, $s = null, $p = null) {
return js_call($GLOBALS['Recettes_'], 'save', $s, $p);
})]), 'recettes.remove' => js_obj(['module' => 'RECETTES', 'level' => 'edit', 'fn' => new JsFn(function($__this, $s = null, $p = null) {
return js_call($GLOBALS['Recettes_'], 'remove', $s, $p);
})]), 'menus.semaine' => js_obj(['module' => 'MENUS', 'level' => 'view', 'fn' => new JsFn(function($__this, $s = null, $p = null) {
return js_call($GLOBALS['Menus_'], 'semaine', $s, $p);
})]), 'menus.copierSemaine' => js_obj(['module' => 'MENUS', 'level' => 'edit', 'fn' => new JsFn(function($__this, $s = null, $p = null) {
return js_call($GLOBALS['Menus_'], 'copierSemaine', $s, $p);
})]), 'previsions.bootstrap' => js_obj(['module' => 'PREVISIONS', 'level' => 'view', 'fn' => new JsFn(function($__this, $s = null) {
return js_call($GLOBALS['Previsions_'], 'bootstrap', $s);
})]), 'previsions.besoins' => js_obj(['module' => 'PREVISIONS', 'level' => 'view', 'fn' => new JsFn(function($__this, $s = null, $p = null) {
return js_call($GLOBALS['Previsions_'], 'besoins', $s, $p);
})]), 'previsions.ecarts' => js_obj(['module' => 'PREVISIONS', 'level' => 'view', 'fn' => new JsFn(function($__this, $s = null, $p = null) {
return js_call($GLOBALS['Previsions_'], 'ecarts', $s, $p);
})]), 'previsions.genererCommande' => js_obj(['module' => 'PORTAIL_COMMANDES', 'level' => 'edit', 'fn' => new JsFn(function($__this, $s = null, $p = null) {
return js_call($GLOBALS['Previsions_'], 'genererCommande', $s, $p);
})]), 'menus.day' => js_obj(['module' => 'MENUS', 'level' => 'view', 'fn' => new JsFn(function($__this, $s = null, $p = null) {
return js_call($GLOBALS['Menus_'], 'day', $s, $p);
})]), 'menus.save' => js_obj(['module' => 'MENUS', 'level' => 'edit', 'fn' => new JsFn(function($__this, $s = null, $p = null) {
return js_call($GLOBALS['Menus_'], 'save', $s, $p);
})]), 'menus.sign' => js_obj(['module' => 'MENUS', 'level' => 'edit', 'fn' => new JsFn(function($__this, $s = null, $p = null) {
return js_call($GLOBALS['Menus_'], 'sign', $s, $p);
})]), 'menus.reopen' => js_obj(['module' => 'MENUS', 'level' => 'edit', 'fn' => new JsFn(function($__this, $s = null, $p = null) {
return js_call($GLOBALS['Menus_'], 'reopen', $s, $p);
})]), 'menus.remove' => js_obj(['module' => 'MENUS', 'level' => 'edit', 'fn' => new JsFn(function($__this, $s = null, $p = null) {
return js_call($GLOBALS['Menus_'], 'remove', $s, $p);
})]), 'menus.sortir' => js_obj(['module' => 'PORTAIL_SORTIES', 'level' => 'edit', 'fn' => new JsFn(function($__this, $s = null, $p = null) {
return js_call($GLOBALS['Menus_'], 'sortir', $s, $p);
})]), 'config.saveEffectifsContrat' => js_obj(['admin' => true, 'module' => 'CONFIG', 'level' => 'edit', 'fn' => new JsFn(function($__this, $s = null, $p = null) {
return js_call($GLOBALS['Config_'], 'saveEffectifsContrat', $s, $p);
})]), 'effectifs.bootstrap' => js_obj(['module' => 'PORTAIL_EFFECTIFS', 'level' => 'view', 'fn' => new JsFn(function($__this, $s = null, $p = null) {
return js_call($GLOBALS['Effectifs_'], 'bootstrap', $s, $p);
})]), 'effectifs.save' => js_obj(['module' => 'PORTAIL_EFFECTIFS', 'level' => 'edit', 'fn' => new JsFn(function($__this, $s = null, $p = null) {
return js_call($GLOBALS['Effectifs_'], 'save', $s, $p);
})]), 'prj.gauge' => js_obj(['module' => 'PORTAIL_PRJ', 'level' => 'view', 'fn' => new JsFn(function($__this, $s = null, $p = null) {
return js_call($GLOBALS['PRJ_'], 'gauge', $s, $p);
})]), 'inventaires.bootstrap' => js_obj(['fn' => new JsFn(function($__this, $s = null) {
return js_call($GLOBALS['Inventaires_'], 'bootstrap', $s);
})]), 'inventaires.start' => js_obj(['module' => 'PORTAIL_INVENTAIRES', 'level' => 'view', 'fn' => new JsFn(function($__this, $s = null, $p = null) {
return js_call($GLOBALS['Inventaires_'], 'start', $s, $p);
})]), 'inventaires.submit' => js_obj(['module' => 'PORTAIL_INVENTAIRES', 'level' => 'edit', 'fn' => new JsFn(function($__this, $s = null, $p = null) {
return js_call($GLOBALS['Inventaires_'], 'submit', $s, $p);
})]), 'inventaires.validate' => js_obj(['module' => 'OPS_INVENTAIRES', 'level' => 'edit', 'fn' => new JsFn(function($__this, $s = null, $p = null) {
return js_call($GLOBALS['Inventaires_'], 'validate', $s, $p);
})]), 'cessions.bootstrap' => js_obj(['module' => 'OPS_CESSIONS', 'level' => 'view', 'fn' => new JsFn(function($__this, $s = null) {
return js_call($GLOBALS['Cessions_'], 'bootstrap', $s);
})]), 'cessions.create' => js_obj(['module' => 'OPS_CESSIONS', 'level' => 'edit', 'fn' => new JsFn(function($__this, $s = null, $p = null) {
return js_call($GLOBALS['Cessions_'], 'create', $s, $p);
})]), 'attachements.daily' => js_obj(['module' => 'ATTACHEMENTS', 'level' => 'view', 'fn' => new JsFn(function($__this, $s = null, $p = null) {
return js_call($GLOBALS['Attachements_'], 'dailyReport', $s, $p);
})]), 'attachements.bootstrap' => js_obj(['module' => 'ATTACHEMENTS', 'level' => 'view', 'fn' => new JsFn(function($__this, $s = null) {
return js_call($GLOBALS['Attachements_'], 'bootstrap', $s);
})]), 'attachements.getMonth' => js_obj(['module' => 'ATTACHEMENTS', 'level' => 'view', 'fn' => new JsFn(function($__this, $s = null, $p = null) {
return js_call($GLOBALS['Attachements_'], 'getMonth', $s, $p);
})]), 'attachements.generateMonth' => js_obj(['module' => 'ATTACHEMENTS', 'level' => 'edit', 'fn' => new JsFn(function($__this, $s = null, $p = null) {
return js_call($GLOBALS['Attachements_'], 'generateMonth', $s, $p);
})]), 'attachements.validateMonth' => js_obj(['module' => 'ATTACHEMENTS', 'level' => 'edit', 'fn' => new JsFn(function($__this, $s = null, $p = null) {
return js_call($GLOBALS['Attachements_'], 'validateMonth', $s, $p);
})]), 'attclient.day' => js_obj(['module' => 'ATTACHEMENTS', 'level' => 'view', 'fn' => new JsFn(function($__this, $s = null, $p = null) {
return js_call($GLOBALS['AttClient_'], 'day', $s, $p);
})]), 'attclient.saveDay' => js_obj(['module' => 'ATTACHEMENTS', 'level' => 'edit', 'fn' => new JsFn(function($__this, $s = null, $p = null) {
return js_call($GLOBALS['AttClient_'], 'saveDay', $s, $p);
})]), 'attclient.signDay' => js_obj(['module' => 'ATTACHEMENTS', 'level' => 'edit', 'fn' => new JsFn(function($__this, $s = null, $p = null) {
return js_call($GLOBALS['AttClient_'], 'signDay', $s, $p);
})]), 'attclient.reopenDay' => js_obj(['module' => 'ATTACHEMENTS', 'level' => 'edit', 'fn' => new JsFn(function($__this, $s = null, $p = null) {
return js_call($GLOBALS['AttClient_'], 'reopenDay', $s, $p);
})]), 'attclient.month' => js_obj(['module' => 'ATTACHEMENTS', 'level' => 'view', 'fn' => new JsFn(function($__this, $s = null, $p = null) {
return js_call($GLOBALS['AttClient_'], 'month', $s, $p);
})]), 'attclient.validateMonth' => js_obj(['module' => 'ATTACHEMENTS', 'level' => 'edit', 'fn' => new JsFn(function($__this, $s = null, $p = null) {
return js_call($GLOBALS['AttClient_'], 'validateMonth', $s, $p);
})]), 'attclient.reopenMonth' => js_obj(['admin' => true, 'module' => 'ATTACHEMENTS', 'level' => 'edit', 'fn' => new JsFn(function($__this, $s = null, $p = null) {
return js_call($GLOBALS['AttClient_'], 'reopenMonth', $s, $p);
})]), 'config.saveClient' => js_obj(['admin' => true, 'module' => 'CONFIG', 'level' => 'edit', 'fn' => new JsFn(function($__this, $s = null, $p = null) {
return js_call($GLOBALS['Config_'], 'saveClient', $s, $p);
})]), 'config.saveTarifs' => js_obj(['admin' => true, 'module' => 'CONFIG', 'level' => 'edit', 'fn' => new JsFn(function($__this, $s = null, $p = null) {
return js_call($GLOBALS['Config_'], 'saveTarifs', $s, $p);
})]), 'attachements.commentMonth' => js_obj(['module' => 'ATTACHEMENTS', 'level' => 'view', 'fn' => new JsFn(function($__this, $s = null, $p = null) {
return js_call($GLOBALS['Attachements_'], 'commentMonth', $s, $p);
})]), 'dashboard.summary' => js_obj(['module' => 'DASHBOARD', 'level' => 'view', 'fn' => new JsFn(function($__this, $s = null, $p = null) {
return js_call($GLOBALS['Dashboard_'], 'summary', $s, $p);
})]), 'dashboard.pilotage' => js_obj(['module' => 'DASHBOARD', 'level' => 'view', 'fn' => new JsFn(function($__this, $s = null) {
return js_call($GLOBALS['Dashboard_'], 'pilotage', $s);
})]), 'reporting.bootstrap' => js_obj(['module' => 'REPORTING', 'level' => 'view', 'fn' => new JsFn(function($__this, $s = null) {
return js_obj(['sites' => js_call(js_call(js_call($GLOBALS['Auth_'], 'visibleSites_', $s), 'filter', new JsFn(function($__this, $x = null) {
return js_cf('toBool_', js_get($x, 'actif'));
})), 'map', new JsFn(function($__this, $x = null) {
return js_obj(['site_id' => js_get($x, 'site_id'), 'nom' => js_get($x, 'nom')]);
})), 'categories' => js_call(js_call(js_call($GLOBALS['Db_'], 'all', 'Categories'), 'filter', new JsFn(function($__this, $c = null) {
return js_cf('toBool_', js_get($c, 'actif'));
})), 'sort', new JsFn(function($__this, $a = null, $b = null) {
return js_sub(js_get($a, 'ordre'), js_get($b, 'ordre'));
}))]);
})]), 'reporting.export' => js_obj(['module' => 'REPORTING', 'level' => 'view', 'fn' => new JsFn(function($__this, $s = null, $p = null) {
return js_call($GLOBALS['Dashboard_'], 'exportCsv', $s, $p);
})]), 'reporting.exportData' => js_obj(['module' => 'REPORTING', 'level' => 'view', 'fn' => new JsFn(function($__this, $s = null, $p = null) {
return js_call($GLOBALS['Dashboard_'], 'exportData', $s, $p);
})])]);
}];
