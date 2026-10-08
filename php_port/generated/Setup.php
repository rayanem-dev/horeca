<?php
// Fichier généré à partir de Setup.gs par outils/php_transpile.cjs — ne pas modifier à la main.
return ['decl' => function () {
$GLOBALS['setup'] = new JsFn(function($__this) {
$props = js_call($GLOBALS['PropertiesService'], 'getScriptProperties');
if (!js_truthy(js_call($props, 'getProperty', 'PEPPER'))) {
js_call($props, 'setProperty', 'PEPPER', js_add(js_call($GLOBALS['Utilities'], 'getUuid'), js_call($GLOBALS['Utilities'], 'getUuid')));
}
js_call(js_call($GLOBALS['Object'], 'keys', $GLOBALS['SCHEMA_']), 'forEach', new JsFn(function($__this, $name = null) {
js_cf('createSheetIfMissing_', $name, js_get($GLOBALS['SCHEMA_'], $name));
}));
js_cf('seedReference_');
if (!js_truthy(js_len(js_call($GLOBALS['Db_'], 'all', 'Users')))) {
$pw = js_cf('createAdmin_');
js_call($GLOBALS['Logger'], 'log', js_add(js_add('COMPTE ADMIN — identifiant : admin | mot de passe temporaire : ', $pw), ' (à changer à la première connexion)'));
}
js_call($GLOBALS['Logger'], 'log', js_add(js_add('Base initialisée : ', js_len(js_call($GLOBALS['Object'], 'keys', $GLOBALS['SCHEMA_']))), ' onglets.'));
});
$GLOBALS['seedReference_'] = new JsFn(function($__this) {
js_cf('seedIfEmpty_', 'Entreprise', js_arr([js_obj(['ent_id' => 'ENT', 'raison_sociale' => 'Ma société', 'devise' => 'DZD', 'updated_at' => js_cf('now_')])]));
js_cf('seedIfEmpty_', 'Parametres', js_arr([js_obj(['cle' => 'taux_majoration_defaut', 'valeur' => 0, 'type' => 'number', 'groupe' => 'Finance', 'libelle' => 'Taux de majoration par défaut (%)']), js_obj(['cle' => 'objectif_prj_defaut', 'valeur' => 0, 'type' => 'number', 'groupe' => 'Finance', 'libelle' => 'Objectif PRJ par défaut (par homme/jour)']), js_obj(['cle' => 'alerte_prj_pct', 'valeur' => 90, 'type' => 'number', 'groupe' => 'Finance', 'libelle' => 'Seuil d\'alerte PRJ (% de l\'objectif)']), js_obj(['cle' => 'seuil_approbation_gerant', 'valeur' => 1000000, 'type' => 'number', 'groupe' => 'Finance', 'libelle' => 'Seuil d\'approbation du Gérant pour un bon de commande (DA) : au-delà, le Gérant doit valider']), js_obj(['cle' => 'seuil_ecart_sortie_pct', 'valeur' => 5, 'type' => 'number', 'groupe' => 'Exploitation', 'libelle' => 'Écart toléré entre la sortie de stock et la recette (%) : au-delà, un motif est obligatoire']), js_obj(['cle' => 'mdp_longueur_min', 'valeur' => 8, 'type' => 'number', 'groupe' => 'Sécurité', 'libelle' => 'Longueur minimale des mots de passe'])]));
js_cf('seedIfEmpty_', 'Modules', js_call($GLOBALS['MODULES_'], 'map', new JsFn(function($__this, $m = null) {
return js_obj(['code' => js_get($m, 0), 'libelle' => js_get($m, 1), 'type' => js_get($m, 2), 'groupe' => js_get($m, 3), 'ordre' => js_get($m, 4), 'admin_only' => js_get($m, 5), 'actif' => true]);
})));
$rd = js_arr([]);
js_call(js_call($GLOBALS['Object'], 'keys', $GLOBALS['ROLE_DEFAULTS_']), 'forEach', new JsFn(function($__this, $role = null) use ($rd) {
$d = js_get($GLOBALS['ROLE_DEFAULTS_'], $role);
js_call(js_get($d, 'edit'), 'forEach', new JsFn(function($__this, $c = null) use ($rd, $role) {
js_call($rd, 'push', js_obj(['id' => js_cf('newId_', 'RD'), 'role' => $role, 'module_code' => $c, 'can_view' => true, 'can_edit' => true]));
}));
js_call(js_get($d, 'view'), 'forEach', new JsFn(function($__this, $c = null) use ($rd, $role) {
js_call($rd, 'push', js_obj(['id' => js_cf('newId_', 'RD'), 'role' => $role, 'module_code' => $c, 'can_view' => true, 'can_edit' => false]));
}));
}));
js_cf('seedIfEmpty_', 'Roles_Defaut', $rd);
js_cf('seedIfEmpty_', 'Categories', js_arr([js_obj(['categorie_id' => 'VP', 'code' => 'VP', 'libelle' => 'Viandes & Poissons', 'groupe_cout' => 'DENREES', 'ordre' => 1, 'actif' => true]), js_obj(['categorie_id' => 'FL', 'code' => 'FL', 'libelle' => 'Fruits & Légumes', 'groupe_cout' => 'DENREES', 'ordre' => 2, 'actif' => true]), js_obj(['categorie_id' => 'AG', 'code' => 'AG', 'libelle' => 'Alimentation générale', 'groupe_cout' => 'DENREES', 'ordre' => 3, 'actif' => true]), js_obj(['categorie_id' => 'BOF', 'code' => 'BOF', 'libelle' => 'BOF (beurre, œufs, fromages)', 'groupe_cout' => 'DENREES', 'ordre' => 4, 'actif' => true]), js_obj(['categorie_id' => 'BOI', 'code' => 'BOI', 'libelle' => 'Boissons', 'groupe_cout' => 'BOISSONS', 'ordre' => 5, 'actif' => true]), js_obj(['categorie_id' => 'PDE', 'code' => 'PDE', 'libelle' => 'Produits dépensables & entretien', 'groupe_cout' => 'PDE', 'ordre' => 6, 'actif' => true])]));
js_cf('seedIfEmpty_', 'Unites', js_call($GLOBALS['UNITES_'], 'map', new JsFn(function($__this, $u = null) {
return js_obj(['code' => js_get($u, 0), 'libelle' => js_get($u, 1)]);
})));
js_cf('seedIfEmpty_', 'Types_Repas', js_call(js_arr([js_arr(['PDJ', 'Petit-déjeuner']), js_arr(['DEJ', 'Déjeuner']), js_arr(['DIN', 'Dîner (+ repas emporté)']), js_arr(['GOU', 'Goûter']), js_arr(['FTOUR', 'F\'tour']), js_arr(['CC', 'Casse-croûte']), js_arr(['SHOUR', 'S\'hour']), js_arr(['AUT', 'Autres']), js_arr(['SAND', 'Sandwich']), js_arr(['COL', 'Collation']), js_arr(['FERIE', 'Spécial jours fériés (amélioré)'])]), 'map', new JsFn(function($__this, $t = null, $i = null) {
return js_obj(['code' => js_get($t, 0), 'libelle' => js_get($t, 1), 'coeff_hj' => 1, 'ordre' => js_add($i, 1), 'actif' => true]);
})));
});
$GLOBALS['createAdmin_'] = new JsFn(function($__this) {
$pw = js_cf('genPassword_');
$salt = js_call($GLOBALS['Utilities'], 'getUuid');
js_call($GLOBALS['Db_'], 'insert', 'Users', js_obj(['user_id' => js_cf('newId_', 'USR'), 'login' => 'admin', 'nom' => 'Gérant', 'prenom' => '', 'role' => 'ADMIN', 'salt' => $salt, 'password_hash' => js_call($GLOBALS['Auth_'], 'hash_', $pw, $salt), 'actif' => true, 'must_change_pw' => true, 'created_at' => js_cf('now_')]));
return $pw;
});
$GLOBALS['resetAdminPassword'] = new JsFn(function($__this) {
js_cf('ownerOnly_');
$u = js_call($GLOBALS['Db_'], 'find', 'Users', new JsFn(function($__this, $x = null) {
return js_seq(js_get($x, 'login'), 'admin');
}));
if (!js_truthy($u)) {
throw new JsThrow(js_new('Error', ['Compte admin introuvable : exécutez setup().']));
}
$pw = js_cf('genPassword_');
$salt = js_call($GLOBALS['Utilities'], 'getUuid');
js_call($GLOBALS['Db_'], 'update', 'Users', 'user_id', js_get($u, 'user_id'), js_obj(['salt' => $salt, 'password_hash' => js_call($GLOBALS['Auth_'], 'hash_', $pw, $salt), 'must_change_pw' => true, 'actif' => true]));
js_call($GLOBALS['Auth_'], 'revoke_', js_get($u, 'user_id'), true);
js_call($GLOBALS['Logger'], 'log', js_add('Nouveau mot de passe temporaire admin : ', $pw));
});
$GLOBALS['seedIfEmpty_'] = new JsFn(function($__this, $name = null, $rows = null) {
if (!js_truthy(js_len(js_call($GLOBALS['Db_'], 'all', $name)))) {
js_call($GLOBALS['Db_'], 'insertMany', $name, $rows);
}
});
$GLOBALS['migrateV2'] = new JsFn(function($__this) {
js_cf('ownerOnly_');
js_cf('addColumnsIfMissing_', 'Entreprise', js_arr(['fax', 'mobile', 'rc', 'article_imposition']));
js_cf('createSheetIfMissing_', 'Demandes_Achat', js_get($GLOBALS['SCHEMA_'], 'Demandes_Achat'));
js_cf('createSheetIfMissing_', 'Demandes_Achat_Lignes', js_get($GLOBALS['SCHEMA_'], 'Demandes_Achat_Lignes'));
if (!js_truthy(js_call($GLOBALS['Db_'], 'find', 'Modules', new JsFn(function($__this, $m = null) {
return js_seq(js_get($m, 'code'), 'DEMANDES_ACHAT');
})))) {
js_call($GLOBALS['Db_'], 'insert', 'Modules', js_obj(['code' => 'DEMANDES_ACHAT', 'libelle' => 'Demandes d\'achat', 'type' => 'module', 'groupe' => 'Opérations', 'ordre' => 44, 'actif' => true]));
}
js_call(js_call(js_call($GLOBALS['Db_'], 'all', 'Users'), 'filter', new JsFn(function($__this, $u = null) {
return (js_truthy($__t0 = js_seq(js_get($u, 'role'), 'OPERATIONS')) ? $__t0 : js_seq(js_get($u, 'role'), 'ACHAT'));
})), 'forEach', new JsFn(function($__this, $u = null) {
if (!js_truthy(js_call($GLOBALS['Db_'], 'find', 'Permissions', new JsFn(function($__this, $p = null) use ($u) {
return (js_truthy($__t0 = js_seq(js_get($p, 'user_id'), js_get($u, 'user_id'))) ? js_seq(js_get($p, 'module_code'), 'DEMANDES_ACHAT') : $__t0);
})))) {
js_call($GLOBALS['Db_'], 'insert', 'Permissions', js_obj(['perm_id' => js_cf('newId_', 'PRM'), 'user_id' => js_get($u, 'user_id'), 'module_code' => 'DEMANDES_ACHAT', 'can_view' => true, 'can_edit' => false]));
}
}));
js_call($GLOBALS['Logger'], 'log', 'Migration v2 terminée : mentions légales, module Demandes d\'achat, et droits de visibilité accordés aux comptes Opérations/Achat existants.');
});
$GLOBALS['migrateV4'] = new JsFn(function($__this) {
js_cf('ownerOnly_');
js_call(js_arr(['Regles_Fournisseur', 'Bons_Commande', 'Bons_Commande_Lignes', 'Bons_Commande_Sources', 'Bons_Commande_Receptions']), 'forEach', new JsFn(function($__this, $n = null) {
js_cf('createSheetIfMissing_', $n, js_get($GLOBALS['SCHEMA_'], $n));
}));
if (!js_truthy(js_call($GLOBALS['Db_'], 'find', 'Modules', new JsFn(function($__this, $m = null) {
return js_seq(js_get($m, 'code'), 'BONS_COMMANDE');
})))) {
js_call($GLOBALS['Db_'], 'insert', 'Modules', js_obj(['code' => 'BONS_COMMANDE', 'libelle' => 'Bons de commande', 'type' => 'module', 'groupe' => 'Magasin central', 'ordre' => 33, 'admin_only' => false, 'actif' => true]));
}
if (!js_truthy(js_call($GLOBALS['Db_'], 'find', 'Roles_Defaut', new JsFn(function($__this, $r = null) {
return (js_truthy($__t0 = js_seq(js_get($r, 'role'), 'ACHAT')) ? js_seq(js_get($r, 'module_code'), 'BONS_COMMANDE') : $__t0);
})))) {
js_call($GLOBALS['Db_'], 'insert', 'Roles_Defaut', js_obj(['id' => js_cf('newId_', 'RD'), 'role' => 'ACHAT', 'module_code' => 'BONS_COMMANDE', 'can_view' => true, 'can_edit' => true]));
}
js_call(js_call(js_call($GLOBALS['Db_'], 'all', 'Users'), 'filter', new JsFn(function($__this, $u = null) {
return js_seq(js_get($u, 'role'), 'ACHAT');
})), 'forEach', new JsFn(function($__this, $u = null) {
if (!js_truthy(js_call($GLOBALS['Db_'], 'find', 'Permissions', new JsFn(function($__this, $p = null) use ($u) {
return (js_truthy($__t0 = js_seq(js_get($p, 'user_id'), js_get($u, 'user_id'))) ? js_seq(js_get($p, 'module_code'), 'BONS_COMMANDE') : $__t0);
})))) {
js_call($GLOBALS['Db_'], 'insert', 'Permissions', js_obj(['perm_id' => js_cf('newId_', 'PRM'), 'user_id' => js_get($u, 'user_id'), 'module_code' => 'BONS_COMMANDE', 'can_view' => true, 'can_edit' => true]));
}
}));
js_call($GLOBALS['Logger'], 'log', 'Migration v4 terminée : bons de commande (5 onglets, module, droits des comptes Achat).');
});
$GLOBALS['migrateV5'] = new JsFn(function($__this) {
js_cf('ownerOnly_');
js_cf('addColumnsIfMissing_', 'Catalogue_Produits', js_arr(['seuil_alerte', 'qte_reappro']));
js_cf('addColumnsIfMissing_', 'Reglements', js_arr(['saisi_par']));
js_cf('addColumnsIfMissing_', 'Bons_Commande', js_arr(['soumis_par', 'date_soumission', 'valide_ops_par', 'date_valide_ops', 'montant_valide', 'gerant_requis', 'approuve_gerant_par', 'date_approbation_gerant', 'motif_rejet', 'rejete_par']));
if (!js_truthy(js_call($GLOBALS['Db_'], 'find', 'Parametres', new JsFn(function($__this, $x = null) {
return js_seq(js_get($x, 'cle'), 'seuil_approbation_gerant');
})))) {
js_call($GLOBALS['Db_'], 'insert', 'Parametres', js_obj(['cle' => 'seuil_approbation_gerant', 'valeur' => 1000000, 'type' => 'number', 'groupe' => 'Finance', 'libelle' => 'Seuil d\'approbation du Gérant pour un bon de commande (DA) : au-delà, le Gérant doit valider']));
}
if (!js_truthy(js_call($GLOBALS['Db_'], 'find', 'Modules', new JsFn(function($__this, $m = null) {
return js_seq(js_get($m, 'code'), 'PAIEMENTS');
})))) {
js_call($GLOBALS['Db_'], 'insert', 'Modules', js_obj(['code' => 'PAIEMENTS', 'libelle' => 'Finances & paiements', 'type' => 'module', 'groupe' => 'Finance', 'ordre' => 35, 'admin_only' => false, 'actif' => true]));
}
$roles = js_arr(['OPERATIONS', 'ACHAT', 'DAF']);
$rd = js_arr([]);
js_call($roles, 'forEach', new JsFn(function($__this, $role = null) use ($rd) {
$d = js_get($GLOBALS['ROLE_DEFAULTS_'], $role);
js_call(js_get($d, 'edit'), 'forEach', new JsFn(function($__this, $c = null) use ($rd, $role) {
js_call($rd, 'push', js_obj(['id' => js_cf('newId_', 'RD'), 'role' => $role, 'module_code' => $c, 'can_view' => true, 'can_edit' => true]));
}));
js_call(js_get($d, 'view'), 'forEach', new JsFn(function($__this, $c = null) use ($rd, $role) {
js_call($rd, 'push', js_obj(['id' => js_cf('newId_', 'RD'), 'role' => $role, 'module_code' => $c, 'can_view' => true, 'can_edit' => false]));
}));
}));
js_call($GLOBALS['Db_'], 'replace', 'Roles_Defaut', new JsFn(function($__this, $o = null) use ($roles) {
return js_ge(js_call($roles, 'indexOf', js_get($o, 'role')), 0);
}), $rd);
js_call(js_call(js_call($GLOBALS['Db_'], 'all', 'Users'), 'filter', new JsFn(function($__this, $u = null) use ($roles) {
return js_ge(js_call($roles, 'indexOf', js_get($u, 'role')), 0);
})), 'forEach', new JsFn(function($__this, $u = null) {
$d = js_get($GLOBALS['ROLE_DEFAULTS_'], js_get($u, 'role'));
js_call(js_get($d, 'edit'), 'forEach', new JsFn(function($__this, $c = null) use ($u) {
js_cf('ensurePerm_', js_get($u, 'user_id'), $c, true);
}));
js_call(js_get($d, 'view'), 'forEach', new JsFn(function($__this, $c = null) use ($u) {
js_cf('ensurePerm_', js_get($u, 'user_id'), $c, false);
}));
}));
js_call($GLOBALS['Logger'], 'log', js_add(js_add('Migration v5 terminée : circuit de validation, rôle DAF, seuil de ', js_cf('param_', 'seuil_approbation_gerant', 1000000)), ' DA, droits mis à jour.'));
});
$GLOBALS['migrateV6'] = new JsFn(function($__this) {
js_cf('ownerOnly_');
js_call(js_arr(['Tarifs_Repas', 'Att_Client_Jours', 'Att_Client_Lignes', 'Att_Client_Mois']), 'forEach', new JsFn(function($__this, $n = null) {
js_cf('createSheetIfMissing_', $n, js_get($GLOBALS['SCHEMA_'], $n));
}));
js_cf('addColumnsIfMissing_', 'Entreprise', js_arr(['raison_sociale_ar']));
$roles = js_arr(['OPERATIONS', 'DAF', 'INTENDANT']);
$rd = js_arr([]);
js_call($roles, 'forEach', new JsFn(function($__this, $role = null) use ($rd) {
$d = js_get($GLOBALS['ROLE_DEFAULTS_'], $role);
js_call(js_get($d, 'edit'), 'forEach', new JsFn(function($__this, $c = null) use ($rd, $role) {
js_call($rd, 'push', js_obj(['id' => js_cf('newId_', 'RD'), 'role' => $role, 'module_code' => $c, 'can_view' => true, 'can_edit' => true]));
}));
js_call(js_get($d, 'view'), 'forEach', new JsFn(function($__this, $c = null) use ($rd, $role) {
js_call($rd, 'push', js_obj(['id' => js_cf('newId_', 'RD'), 'role' => $role, 'module_code' => $c, 'can_view' => true, 'can_edit' => false]));
}));
}));
js_call($GLOBALS['Db_'], 'replace', 'Roles_Defaut', new JsFn(function($__this, $o = null) use ($roles) {
return js_ge(js_call($roles, 'indexOf', js_get($o, 'role')), 0);
}), $rd);
js_call(js_call(js_call($GLOBALS['Db_'], 'all', 'Users'), 'filter', new JsFn(function($__this, $u = null) use ($roles) {
return js_ge(js_call($roles, 'indexOf', js_get($u, 'role')), 0);
})), 'forEach', new JsFn(function($__this, $u = null) {
js_cf('ensurePerm_', js_get($u, 'user_id'), 'ATTACHEMENTS', true);
}));
js_call($GLOBALS['Logger'], 'log', 'Migration v6 terminée : attachements client, tarifs de vente, droits Opération, DAF et Intendant sur les attachements.');
});
$GLOBALS['migrateV7'] = new JsFn(function($__this) {
js_cf('ownerOnly_');
js_cf('ensureAttSheets_');
js_call($GLOBALS['Clients_'], 'sync_');
$sans = js_call(js_call($GLOBALS['Db_'], 'all', 'Sites'), 'filter', new JsFn(function($__this, $x = null) {
return (js_truthy($__t0 = js_cf('toBool_', js_get($x, 'actif'))) ? !js_truthy(js_len(js_call($GLOBALS['Clients_'], 'forSite_', js_get($x, 'site_id')))) : $__t0);
}));
js_call($GLOBALS['Logger'], 'log', js_add(js_add(js_add('Migration v7 terminée : ', js_len(js_call($GLOBALS['Db_'], 'all', 'Clients'))), ' client(s). '), (js_truthy(js_len($sans)) ? js_add('Sites SANS client à renseigner (Configuration → Sites et personnel) : ', js_call(js_call($sans, 'map', new JsFn(function($__this, $x = null) {
return js_get($x, 'nom');
})), 'join', ', ')) : 'Tous les sites actifs ont un client.')));
});
$GLOBALS['migrateV8'] = new JsFn(function($__this) {
js_cf('ownerOnly_');
js_cf('ensureAttSheets_');
$roles = js_arr(['OPERATIONS', 'ACHAT', 'INTENDANT', 'CHEF']);
$rd = js_arr([]);
js_call(js_arr(['RECETTES', 'MENUS']), 'forEach', new JsFn(function($__this, $code = null) {
$m = js_call($GLOBALS['MODULES_'], 'find', new JsFn(function($__this, $x = null) use ($code) {
return js_seq(js_get($x, 0), $code);
}));
if ((js_truthy($m) && !js_truthy(js_call($GLOBALS['Db_'], 'find', 'Modules', new JsFn(function($__this, $x = null) use ($code) {
return js_seq(js_get($x, 'code'), $code);
}))))) {
js_call($GLOBALS['Db_'], 'insert', 'Modules', js_obj(['code' => js_get($m, 0), 'libelle' => js_get($m, 1), 'type' => js_get($m, 2), 'groupe' => js_get($m, 3), 'ordre' => js_get($m, 4), 'admin_only' => js_get($m, 5), 'actif' => true]));
}
}));
js_call($GLOBALS['Db_'], 'update', 'Modules', 'code', 'PORTAIL_SORTIES', js_obj(['libelle' => 'Sortie libre']));
js_call($roles, 'forEach', new JsFn(function($__this, $role = null) use ($rd) {
$d = js_get($GLOBALS['ROLE_DEFAULTS_'], $role);
js_call(js_get($d, 'edit'), 'forEach', new JsFn(function($__this, $c = null) use ($rd, $role) {
js_call($rd, 'push', js_obj(['id' => js_cf('newId_', 'RD'), 'role' => $role, 'module_code' => $c, 'can_view' => true, 'can_edit' => true]));
}));
js_call(js_get($d, 'view'), 'forEach', new JsFn(function($__this, $c = null) use ($rd, $role) {
js_call($rd, 'push', js_obj(['id' => js_cf('newId_', 'RD'), 'role' => $role, 'module_code' => $c, 'can_view' => true, 'can_edit' => false]));
}));
}));
js_call($GLOBALS['Db_'], 'replace', 'Roles_Defaut', new JsFn(function($__this, $o = null) use ($roles) {
return js_ge(js_call($roles, 'indexOf', js_get($o, 'role')), 0);
}), $rd);
js_call(js_call(js_call($GLOBALS['Db_'], 'all', 'Users'), 'filter', new JsFn(function($__this, $u = null) use ($roles) {
return js_ge(js_call($roles, 'indexOf', js_get($u, 'role')), 0);
})), 'forEach', new JsFn(function($__this, $u = null) {
$d = js_get($GLOBALS['ROLE_DEFAULTS_'], js_get($u, 'role'));
js_call(js_arr(['RECETTES', 'MENUS']), 'forEach', new JsFn(function($__this, $c = null) use ($d, $u) {
if (js_ge(js_call(js_get($d, 'edit'), 'indexOf', $c), 0)) {
js_cf('ensurePerm_', js_get($u, 'user_id'), $c, true);
} else {
if (js_ge(js_call(js_get($d, 'view'), 'indexOf', $c), 0)) {
js_cf('ensurePerm_', js_get($u, 'user_id'), $c, false);
}
}
}));
}));
js_call($GLOBALS['Logger'], 'log', 'Migration v8 terminée : recettes, menus, bons de sortie, effectifs par client, rôle Chef cuisinier.');
});
$GLOBALS['migrateV9'] = new JsFn(function($__this) {
js_cf('ownerOnly_');
js_cf('ensureCatalogue_');
js_call($GLOBALS['Logger'], 'log', js_add(js_add('Migration v9 terminée : ', js_len(js_call($GLOBALS['Db_'], 'all', 'Unites'))), ' unités, colonne designation_ar ajoutée au catalogue.'));
});
$GLOBALS['migrateV10'] = new JsFn(function($__this) {
js_cf('ownerOnly_');
js_cf('ensureAttSheets_');
$m = js_call($GLOBALS['MODULES_'], 'find', new JsFn(function($__this, $x = null) {
return js_seq(js_get($x, 0), 'PREVISIONS');
}));
if (!js_truthy(js_call($GLOBALS['Db_'], 'find', 'Modules', new JsFn(function($__this, $x = null) {
return js_seq(js_get($x, 'code'), 'PREVISIONS');
})))) {
js_call($GLOBALS['Db_'], 'insert', 'Modules', js_obj(['code' => js_get($m, 0), 'libelle' => js_get($m, 1), 'type' => js_get($m, 2), 'groupe' => js_get($m, 3), 'ordre' => js_get($m, 4), 'admin_only' => js_get($m, 5), 'actif' => true]));
}
$roles = js_arr(['OPERATIONS', 'ACHAT', 'DAF', 'INTENDANT', 'CHEF']);
$rd = js_arr([]);
js_call($roles, 'forEach', new JsFn(function($__this, $role = null) use ($rd) {
$d = js_get($GLOBALS['ROLE_DEFAULTS_'], $role);
js_call(js_get($d, 'edit'), 'forEach', new JsFn(function($__this, $c = null) use ($rd, $role) {
js_call($rd, 'push', js_obj(['id' => js_cf('newId_', 'RD'), 'role' => $role, 'module_code' => $c, 'can_view' => true, 'can_edit' => true]));
}));
js_call(js_get($d, 'view'), 'forEach', new JsFn(function($__this, $c = null) use ($rd, $role) {
js_call($rd, 'push', js_obj(['id' => js_cf('newId_', 'RD'), 'role' => $role, 'module_code' => $c, 'can_view' => true, 'can_edit' => false]));
}));
}));
js_call($GLOBALS['Db_'], 'replace', 'Roles_Defaut', new JsFn(function($__this, $o = null) use ($roles) {
return js_ge(js_call($roles, 'indexOf', js_get($o, 'role')), 0);
}), $rd);
js_call(js_call(js_call($GLOBALS['Db_'], 'all', 'Users'), 'filter', new JsFn(function($__this, $u = null) use ($roles) {
return js_ge(js_call($roles, 'indexOf', js_get($u, 'role')), 0);
})), 'forEach', new JsFn(function($__this, $u = null) {
js_cf('ensurePerm_', js_get($u, 'user_id'), 'PREVISIONS', false);
}));
js_call($GLOBALS['Logger'], 'log', 'Migration v10 terminée : module Prévisions et écarts, droits de lecture pour Opération, Acheteur, DAF, Intendant et Chef cuisinier.');
});
$GLOBALS['migrateV11'] = new JsFn(function($__this) {
js_cf('ownerOnly_');
js_cf('ensureAttSheets_');
js_call($GLOBALS['MODULES_'], 'forEach', new JsFn(function($__this, $m = null) {
if (!js_truthy(js_call($GLOBALS['Db_'], 'find', 'Modules', new JsFn(function($__this, $x = null) use ($m) {
return js_seq(js_get($x, 'code'), js_get($m, 0));
})))) {
js_call($GLOBALS['Db_'], 'insert', 'Modules', js_obj(['code' => js_get($m, 0), 'libelle' => js_get($m, 1), 'type' => js_get($m, 2), 'groupe' => js_get($m, 3), 'ordre' => js_get($m, 4), 'admin_only' => js_get($m, 5), 'actif' => true]));
} else {
js_call($GLOBALS['Db_'], 'update', 'Modules', 'code', js_get($m, 0), js_obj(['libelle' => js_get($m, 1), 'groupe' => js_get($m, 3), 'ordre' => js_get($m, 4)]));
}
}));
js_call($GLOBALS['Db_'], 'update', 'Parametres', 'cle', 'previsionnel_a_commander', js_obj(['valeur' => 1]));
js_call($GLOBALS['Logger'], 'log', js_add(js_add('Migration v11 terminée : ', js_len($GLOBALS['MODULES_'])), ' modules regroupés par thème ; « À commander » alimenté par les menus.'));
});
$GLOBALS['migrateV12'] = new JsFn(function($__this) {
js_cf('ownerOnly_');
js_cf('ensureAttSheets_');
js_call($GLOBALS['MODULES_'], 'forEach', new JsFn(function($__this, $m = null) {
if (!js_truthy(js_call($GLOBALS['Db_'], 'find', 'Modules', new JsFn(function($__this, $x = null) use ($m) {
return js_seq(js_get($x, 'code'), js_get($m, 0));
})))) {
js_call($GLOBALS['Db_'], 'insert', 'Modules', js_obj(['code' => js_get($m, 0), 'libelle' => js_get($m, 1), 'type' => js_get($m, 2), 'groupe' => js_get($m, 3), 'ordre' => js_get($m, 4), 'admin_only' => js_get($m, 5), 'actif' => true]));
} else {
js_call($GLOBALS['Db_'], 'update', 'Modules', 'code', js_get($m, 0), js_obj(['libelle' => js_get($m, 1), 'groupe' => js_get($m, 3), 'ordre' => js_get($m, 4)]));
}
}));
$roles = js_call($GLOBALS['Object'], 'keys', $GLOBALS['ROLE_DEFAULTS_']);
$rd = js_arr([]);
js_call($roles, 'forEach', new JsFn(function($__this, $role = null) use ($rd) {
$d = js_get($GLOBALS['ROLE_DEFAULTS_'], $role);
js_call(js_get($d, 'edit'), 'forEach', new JsFn(function($__this, $c = null) use ($rd, $role) {
js_call($rd, 'push', js_obj(['id' => js_cf('newId_', 'RD'), 'role' => $role, 'module_code' => $c, 'can_view' => true, 'can_edit' => true]));
}));
js_call(js_get($d, 'view'), 'forEach', new JsFn(function($__this, $c = null) use ($rd, $role) {
js_call($rd, 'push', js_obj(['id' => js_cf('newId_', 'RD'), 'role' => $role, 'module_code' => $c, 'can_view' => true, 'can_edit' => false]));
}));
}));
js_call($GLOBALS['Db_'], 'replace', 'Roles_Defaut', new JsFn(function($__this, $o = null) use ($roles) {
return js_ge(js_call($roles, 'indexOf', js_get($o, 'role')), 0);
}), $rd);
js_call(js_call($GLOBALS['Db_'], 'all', 'Users'), 'forEach', new JsFn(function($__this, $u = null) {
$d = js_get($GLOBALS['ROLE_DEFAULTS_'], js_get($u, 'role'));
if (!js_truthy($d)) {
return null;
}
js_call(js_arr(['CAISSE', 'REPORTING']), 'forEach', new JsFn(function($__this, $c = null) use ($d, $u) {
if (js_ge(js_call(js_get($d, 'edit'), 'indexOf', $c), 0)) {
js_cf('ensurePerm_', js_get($u, 'user_id'), $c, true);
} else {
if (js_ge(js_call(js_get($d, 'view'), 'indexOf', $c), 0)) {
js_cf('ensurePerm_', js_get($u, 'user_id'), $c, false);
}
}
}));
}));
js_call($GLOBALS['Logger'], 'log', js_add(js_add('Migration v12 terminée : caisse du site, rapports, signataires nominatifs, rôles Superviseur et Magasinier (', js_len($roles)), ' rôles).'));
});
$GLOBALS['migrateV14'] = new JsFn(function($__this) {
js_cf('ownerOnly_');
js_cf('ensureAttSheets_');
js_call($GLOBALS['MODULES_'], 'forEach', new JsFn(function($__this, $m = null) {
if (!js_truthy(js_call($GLOBALS['Db_'], 'find', 'Modules', new JsFn(function($__this, $x = null) use ($m) {
return js_seq(js_get($x, 'code'), js_get($m, 0));
})))) {
js_call($GLOBALS['Db_'], 'insert', 'Modules', js_obj(['code' => js_get($m, 0), 'libelle' => js_get($m, 1), 'type' => js_get($m, 2), 'groupe' => js_get($m, 3), 'ordre' => js_get($m, 4), 'admin_only' => js_get($m, 5), 'actif' => true]));
} else {
js_call($GLOBALS['Db_'], 'update', 'Modules', 'code', js_get($m, 0), js_obj(['libelle' => js_get($m, 1), 'groupe' => js_get($m, 3), 'ordre' => js_get($m, 4)]));
}
}));
js_call($GLOBALS['Logger'], 'log', 'Migration v14 terminée : tableau de bord d\'accueil pour chaque profil, menu replié par thème.');
});
$GLOBALS['migrateV13'] = new JsFn(function($__this) {
js_cf('ownerOnly_');
js_cf('ensureAttSheets_');
js_call($GLOBALS['MODULES_'], 'forEach', new JsFn(function($__this, $m = null) {
if (!js_truthy(js_call($GLOBALS['Db_'], 'find', 'Modules', new JsFn(function($__this, $x = null) use ($m) {
return js_seq(js_get($x, 'code'), js_get($m, 0));
})))) {
js_call($GLOBALS['Db_'], 'insert', 'Modules', js_obj(['code' => js_get($m, 0), 'libelle' => js_get($m, 1), 'type' => js_get($m, 2), 'groupe' => js_get($m, 3), 'ordre' => js_get($m, 4), 'admin_only' => js_get($m, 5), 'actif' => true]));
} else {
js_call($GLOBALS['Db_'], 'update', 'Modules', 'code', js_get($m, 0), js_obj(['libelle' => js_get($m, 1), 'groupe' => js_get($m, 3), 'ordre' => js_get($m, 4)]));
}
}));
$roles = js_call($GLOBALS['Object'], 'keys', $GLOBALS['ROLE_DEFAULTS_']);
$rd = js_arr([]);
js_call($roles, 'forEach', new JsFn(function($__this, $role = null) use ($rd) {
$d = js_get($GLOBALS['ROLE_DEFAULTS_'], $role);
js_call(js_get($d, 'edit'), 'forEach', new JsFn(function($__this, $c = null) use ($rd, $role) {
js_call($rd, 'push', js_obj(['id' => js_cf('newId_', 'RD'), 'role' => $role, 'module_code' => $c, 'can_view' => true, 'can_edit' => true]));
}));
js_call(js_get($d, 'view'), 'forEach', new JsFn(function($__this, $c = null) use ($rd, $role) {
js_call($rd, 'push', js_obj(['id' => js_cf('newId_', 'RD'), 'role' => $role, 'module_code' => $c, 'can_view' => true, 'can_edit' => false]));
}));
}));
js_call($GLOBALS['Db_'], 'replace', 'Roles_Defaut', new JsFn(function($__this, $o = null) use ($roles) {
return js_ge(js_call($roles, 'indexOf', js_get($o, 'role')), 0);
}), $rd);
js_call(js_call($GLOBALS['Db_'], 'all', 'Users'), 'forEach', new JsFn(function($__this, $u = null) {
$d = js_get($GLOBALS['ROLE_DEFAULTS_'], js_get($u, 'role'));
if (!js_truthy($d)) {
return null;
}
js_call(js_arr(['INCIDENTS', 'PERTES', 'RAPPORT_JOUR']), 'forEach', new JsFn(function($__this, $c = null) use ($d, $u) {
if (js_ge(js_call(js_get($d, 'edit'), 'indexOf', $c), 0)) {
js_cf('ensurePerm_', js_get($u, 'user_id'), $c, true);
} else {
if (js_ge(js_call(js_get($d, 'view'), 'indexOf', $c), 0)) {
js_cf('ensurePerm_', js_get($u, 'user_id'), $c, false);
}
}
}));
}));
js_call($GLOBALS['Logger'], 'log', 'Migration v13 terminée : incidents et réclamations, pertes et gaspillage, rapport quotidien.');
});
$GLOBALS['ensurePerm_'] = new JsFn(function($__this, $userId = null, $code = null, $edit = null) {
$cur = js_call($GLOBALS['Db_'], 'find', 'Permissions', new JsFn(function($__this, $p = null) use ($userId, $code) {
return (js_truthy($__t0 = js_seq(js_get($p, 'user_id'), $userId)) ? js_seq(js_get($p, 'module_code'), $code) : $__t0);
}));
if (!js_truthy($cur)) {
js_call($GLOBALS['Db_'], 'insert', 'Permissions', js_obj(['perm_id' => js_cf('newId_', 'PRM'), 'user_id' => $userId, 'module_code' => $code, 'can_view' => true, 'can_edit' => !!js_truthy($edit)]));
return null;
}
if ((!js_truthy(js_cf('toBool_', js_get($cur, 'can_view'))) || (js_truthy($edit) && !js_truthy(js_cf('toBool_', js_get($cur, 'can_edit')))))) {
js_call($GLOBALS['Db_'], 'update', 'Permissions', 'perm_id', js_get($cur, 'perm_id'), js_obj(['can_view' => true, 'can_edit' => (js_truthy($edit) ? true : js_cf('toBool_', js_get($cur, 'can_edit')))]));
}
});
$GLOBALS['ensureColumns_'] = new JsFn(function($__this, $sheetName = null, $cols = null) {
if (js_truthy(js_get($GLOBALS['SCHEMA_VERIFIE_'], $sheetName))) {
return null;
}
js_cf('addColumnsIfMissing_', $sheetName, $cols);
js_set($GLOBALS['SCHEMA_VERIFIE_'], $sheetName, true);
});
}, 'run' => function () {
$GLOBALS['UNITES_'] = js_arr([js_arr(['KG', 'Kilogramme']), js_arr(['G', 'Gramme']), js_arr(['L', 'Litre']), js_arr(['U', 'Unité']), js_arr(['BTE', 'Boîte']), js_arr(['PQT', 'Paquet']), js_arr(['CRT', 'Carton']), js_arr(['BOT', 'Botte']), js_arr(['BID', 'Bidon']), js_arr(['FRD', 'Fardeau']), js_arr(['PLT', 'Plateau']), js_arr(['BAR', 'Barre']), js_arr(['BTL', 'Bouteille']), js_arr(['SAC', 'Sachet']), js_arr(['ROU', 'Rouleau'])]);
$GLOBALS['SCHEMA_'] = js_obj(['Entreprise' => 'ent_id,raison_sociale,raison_sociale_ar,adresse,telephone,fax,mobile,email,identifiant_fiscal,rc,article_imposition,devise,logo_file_id,entete_document,updated_at', 'Parametres' => 'cle,valeur,type,groupe,libelle', 'Sites' => 'site_id,code,nom,adresse,client_nom,contrat_id,objectif_prj,taux_majoration,actif,created_at', 'Contrats' => 'contrat_id,client_nom,libelle,date_debut,date_fin,mode_facturation,actif', 'Personnel_Site' => 'personnel_id,site_id,nom,prenom,fonction,est_signataire,actif,user_id', 'Users' => 'user_id,login,nom,prenom,email,role,password_hash,salt,actif,must_change_pw,last_login,created_at,created_by', 'User_Sites' => 'id,user_id,site_id', 'Modules' => 'code,libelle,type,groupe,ordre,admin_only,actif', 'Permissions' => 'perm_id,user_id,module_code,can_view,can_edit', 'Roles_Defaut' => 'id,role,module_code,can_view,can_edit', 'Audit_Log' => 'log_id,ts,user_id,action,entite,entite_id,detail', 'Categories' => 'categorie_id,code,libelle,groupe_cout,ordre,actif', 'Unites' => 'code,libelle', 'Catalogue_Produits' => 'produit_id,code,designation,categorie_id,sous_categorie,conservation,unite,conditionnement,grammage_ref_g,prix_reference,actif,seuil_alerte,qte_reappro,designation_ar', 'Fournisseurs' => 'fournisseur_id,nom,contact,telephone,adresse,delai_paiement_j,actif', 'Achats' => 'achat_id,date,fournisseur_id,num_document,type_achat,site_id,total,statut_reglement,created_by', 'Achats_Lignes' => 'ligne_id,achat_id,produit_id,quantite,prix_achat_reel,montant', 'Reglements' => 'reglement_id,achat_id,date,montant,mode_paiement,num_piece,echeance,statut,saisi_par', 'Mouvements_Stock' => 'mvt_id,date,lieu_type,site_id,produit_id,type_mvt,quantite,prix_unitaire,montant,repas_type,doc_type,doc_id', 'Commandes' => 'commande_id,numero,site_id,date,statut,demandeur_id,valide_par,date_validation,commentaire,date_livraison', 'Commandes_Lignes' => 'ligne_id,commande_id,produit_id,qte_demandee,qte_validee,stock_site,motif_ajustement', 'Livraisons' => 'bl_id,numero,date,site_id,commande_id,taux_majoration,total_achat,total_majore,statut', 'Livraisons_Lignes' => 'ligne_id,bl_id,produit_id,quantite,pu_achat,pu_majore,montant', 'Demandes_Achat' => 'demande_id,numero,commande_id,site_id,date,statut,approuve_par,date_approbation,motif_rejet', 'Demandes_Achat_Lignes' => 'ligne_id,demande_id,produit_id,quantite', 'Regles_Fournisseur' => 'regle_id,portee,cible_id,fournisseur_id,actif', 'Bons_Commande' => 'bc_id,numero,date,fournisseur_id,famille_id,statut,commentaire,date_envoi,achat_id,created_by,updated_at,soumis_par,date_soumission,valide_ops_par,date_valide_ops,montant_valide,gerant_requis,approuve_gerant_par,date_approbation_gerant,motif_rejet,rejete_par', 'Bons_Commande_Lignes' => 'ligne_id,bc_id,produit_id,quantite,prix_unitaire,qte_recue', 'Bons_Commande_Sources' => 'source_id,bc_id,demande_id,ligne_demande_id,produit_id,site_id,quantite', 'Bons_Commande_Receptions' => 'rec_id,bc_id,date,achat_id,num_document,total', 'Receptions' => 'reception_id,bl_id,site_id,date,receptionnaire_id,statut,commentaire', 'Receptions_Lignes' => 'ligne_id,reception_id,produit_id,qte_livree,qte_recue,qte_conforme,anomalie', 'Bons_Anomalies' => 'bon_id,type,numero,date,site_id,reception_id,motif,statut,total', 'Bons_Anomalies_Lignes' => 'ligne_id,bon_id,produit_id,quantite,pu,montant', 'Cessions' => 'cession_id,numero,date,site_source_id,site_dest_id,statut,total', 'Cessions_Lignes' => 'ligne_id,cession_id,produit_id,quantite,pu,montant', 'Inventaires' => 'inventaire_id,date,site_id,categorie_id,statut,valide_par,total', 'Inventaires_Lignes' => 'ligne_id,inventaire_id,produit_id,qte_theorique,qte_comptee,ecart,pu', 'Types_Repas' => 'code,libelle,coeff_hj,ordre,actif', 'Effectifs_Journaliers' => 'eff_id,date,site_id,client_id,repas_type,prevus,prepares,servis,factures,saisi_par,updated_at', 'PRJ_Journalier' => 'prj_id,date,site_id,conso_denrees,conso_boissons,conso_pde,homme_jour,prj,objectif_prj,ecart', 'Attachements_Jour' => 'att_id,date,site_id,homme_jour,montant_denrees,montant_boissons,montant_pde,montant_total,prj,statut', 'Effectifs_Contrat' => 'id,site_id,client_id,repas_type,effectif', 'Recettes' => 'recette_id,nom,nom_ar,categorie,base_personnes,actif,note,created_by,updated_at', 'Recettes_Lignes' => 'ligne_id,recette_id,produit_id,quantite', 'Menus' => 'menu_id,numero,site_id,date,repas_type,personnes,statut,cree_par,date_creation,signe_par,date_signature,sorti_par,date_sortie,updated_at,signe_nom,signe_poste,sorti_nom,sorti_poste', 'Menus_Plats' => 'id,menu_id,recette_id', 'Menus_Lignes' => 'ligne_id,menu_id,produit_id,qte_theorique,qte_demandee,qte_sortie,pu,motif', 'Clients' => 'client_id,nom,contact,telephone,adresse,actif', 'Site_Clients' => 'id,site_id,client_id,principal', 'Tarifs_Repas' => 'tarif_id,site_id,client_id,repas_type,prix_vente', 'Caisse_Demandes' => 'caisse_id,numero,site_id,date,statut,montant_demande,motif,demandeur_id,demandeur_nom,demandeur_poste,montant_valide,valide_par,date_validation,motif_rejet,montant_verse,verse_par,date_versement,mode_versement,num_piece,recu_nom,recu_poste,reliquat_restitue,justification,cloture_demandee_par,date_demande_cloture,cloture_par,date_cloture,created_at', 'Caisse_Depenses' => 'dep_id,caisse_id,site_id,date,fournisseur_id,fournisseur_nom,num_piece,achat_id,total,statut,resume,saisi_par,created_at', 'Incidents' => 'inc_id,numero,type,site_id,date,categorie,gravite,description,client_id,client_nom,declare_par,declare_nom,declare_poste,statut,cause,controle_note,clos_par,date_cloture,motif_renvoi,created_at', 'Incidents_Actions' => 'action_id,inc_id,action,responsable,echeance,statut,date_faite,resultat,created_at', 'Signatures' => 'sig_id,doc_type,doc_id,role,user_id,nom,poste,date,empreinte,code', 'Pertes' => 'perte_id,date,site_id,produit_id,quantite,motif,commentaire,pu,montant,saisi_par,created_at,recette_id', 'Rapports_Jour' => 'rj_id,site_id,date,statut,personnel_absent,absents_detail,commentaire,actions,redige_nom,redige_poste,transmis_par,date_transmission,snapshot_json,created_at,updated_at', 'Att_Client_Jours' => 'attc_id,date,site_id,client_id,statut,obs_client,obs_prestataire,sortie_extra,signe_client_nom,date_signature,signe_par,cree_par,updated_at,signe_client_qualite,presta_nom,presta_poste', 'Att_Client_Lignes' => 'ligne_id,attc_id,repas_type,nombre,prix_unitaire,montant,observation', 'Att_Client_Mois' => 'attm_id,mois,site_id,client_id,statut,total_repas,montant_total,grille_json,valide_par,date_validation,decision,genere_par,updated_at,client_signataire,client_qualite,presta_nom,presta_poste,date_signature_mois', 'Attachements_Mois' => 'att_id,mois,site_id,inventaire_initial,inventaire_final,conso_reelle,homme_mois,prj_mensuel,prj_mois_precedent,food_cost_ratio,statut,valide_par,commentaire_intendant,decision_dop']);
$GLOBALS['TEXT_COLS_'] = js_regex('^(telephone|code|login|numero|num_.*|salt|password_hash|cle)$', '');
$GLOBALS['MODULES_'] = js_arr([js_arr(['ACCUEIL', 'Tableau de bord', 'module', 'Pilotage', 9, false]), js_arr(['DASHBOARD', 'Tableau de bord financier (droit)', 'module', 'Pilotage', 10, false]), js_arr(['PREVISIONS', 'Prévisions et écarts', 'module', 'Pilotage', 11, false]), js_arr(['REPORTING', 'Rapports', 'module', 'Pilotage', 12, false]), js_arr(['RAPPORT_JOUR', 'Rapport quotidien', 'module', 'Pilotage', 13, false]), js_arr(['RECETTES', 'Recettes (fiches techniques)', 'module', 'Cuisine et menus', 20, false]), js_arr(['MENUS', 'Menus et bons de sortie', 'module', 'Cuisine et menus', 21, false]), js_arr(['PORTAIL_EFFECTIFS', 'Effectifs', 'module', 'Cuisine et menus', 22, false]), js_arr(['PORTAIL_SORTIES', 'Sortie libre', 'module', 'Cuisine et menus', 23, false]), js_arr(['PORTAIL_PRJ', 'Jauge PRJ', 'module', 'Cuisine et menus', 24, false]), js_arr(['PORTAIL_COMMANDES', 'Mes commandes (site)', 'module', 'Commandes et livraisons', 30, false]), js_arr(['OPS_COMMANDES', 'Traitement des commandes', 'module', 'Commandes et livraisons', 31, false]), js_arr(['PORTAIL_RECEPTIONS', 'Réceptions du site', 'module', 'Commandes et livraisons', 32, false]), js_arr(['OPS_RECEPTIONS', 'Réceptions et litiges', 'module', 'Commandes et livraisons', 33, false]), js_arr(['DEMANDES_ACHAT', 'Demandes d\'achat', 'module', 'Commandes et livraisons', 34, false]), js_arr(['CAISSE', 'Caisse du site (achats locaux)', 'module', 'Commandes et livraisons', 36, false]), js_arr(['OPS_CESSIONS', 'Cessions inter-sites', 'module', 'Commandes et livraisons', 35, false]), js_arr(['CATALOGUE', 'Catalogue produits', 'module', 'Achats et stock', 40, false]), js_arr(['BONS_COMMANDE', 'Bons de commande', 'module', 'Achats et stock', 41, false]), js_arr(['ACHATS', 'Achats fournisseurs', 'module', 'Achats et stock', 42, false]), js_arr(['MAGASIN', 'Stock (central, sites, global)', 'module', 'Achats et stock', 43, false]), js_arr(['PORTAIL_INVENTAIRES', 'Inventaire du site', 'module', 'Achats et stock', 44, false]), js_arr(['OPS_INVENTAIRES', 'Inventaires physiques', 'module', 'Achats et stock', 45, false]), js_arr(['ATTACHEMENTS', 'Attachements clients', 'module', 'Clients et finance', 60, false]), js_arr(['PAIEMENTS', 'Finances et paiements', 'module', 'Clients et finance', 61, false]), js_arr(['INCIDENTS', 'Incidents et réclamations', 'module', 'Qualité et suivi', 70, false]), js_arr(['PERTES', 'Pertes et gaspillage', 'module', 'Qualité et suivi', 71, false]), js_arr(['CONFIG', 'Configuration', 'module', 'Administration', 80, true]), js_arr(['ASSISTANT', 'Assistant d\'installation', 'module', 'Administration', 81, true]), js_arr(['AIDE', 'Aide et manuel', 'module', 'Aide', 95, false]), js_arr(['VOIR_PRIX_ACHAT', 'Voir les prix d\'achat fournisseurs', 'droit', 'Droits spécifiques', 90, false]), js_arr(['VOIR_FINANCES', 'Voir règlements et dettes', 'droit', 'Droits spécifiques', 91, false]), js_arr(['EXPORT_DONNEES', 'Exporter les reportings', 'droit', 'Droits spécifiques', 92, false])]);
$GLOBALS['ROLE_DEFAULTS_'] = js_obj(['OPERATIONS' => js_obj(['edit' => js_arr(['OPS_COMMANDES', 'OPS_RECEPTIONS', 'OPS_CESSIONS', 'OPS_INVENTAIRES', 'DEMANDES_ACHAT', 'BONS_COMMANDE', 'ATTACHEMENTS', 'RECETTES', 'MENUS', 'CAISSE', 'INCIDENTS']), 'view' => js_arr(['DASHBOARD', 'CATALOGUE', 'REPORTING', 'MAGASIN', 'VOIR_PRIX_ACHAT', 'PREVISIONS', 'PORTAIL_EFFECTIFS', 'PERTES', 'RAPPORT_JOUR'])]), 'SUPERVISEUR' => js_obj(['edit' => js_arr(['OPS_RECEPTIONS', 'INCIDENTS']), 'view' => js_arr(['DASHBOARD', 'REPORTING', 'PREVISIONS', 'RECETTES', 'MENUS', 'PORTAIL_EFFECTIFS', 'PORTAIL_PRJ', 'ATTACHEMENTS', 'OPS_COMMANDES', 'OPS_INVENTAIRES', 'OPS_CESSIONS', 'MAGASIN', 'CAISSE', 'DEMANDES_ACHAT', 'PERTES', 'RAPPORT_JOUR'])]), 'ACHAT' => js_obj(['edit' => js_arr(['CATALOGUE', 'ACHATS', 'MAGASIN', 'BONS_COMMANDE', 'OPS_COMMANDES']), 'view' => js_arr(['DASHBOARD', 'REPORTING', 'VOIR_PRIX_ACHAT', 'DEMANDES_ACHAT', 'OPS_RECEPTIONS', 'RECETTES', 'PREVISIONS', 'CAISSE', 'PERTES'])]), 'DAF' => js_obj(['edit' => js_arr(['PAIEMENTS', 'ATTACHEMENTS']), 'view' => js_arr(['DASHBOARD', 'CATALOGUE', 'ACHATS', 'MAGASIN', 'BONS_COMMANDE', 'DEMANDES_ACHAT', 'OPS_COMMANDES', 'OPS_RECEPTIONS', 'OPS_CESSIONS', 'REPORTING', 'PREVISIONS', 'CAISSE', 'PERTES', 'INCIDENTS', 'VOIR_PRIX_ACHAT', 'VOIR_FINANCES', 'EXPORT_DONNEES'])]), 'INTENDANT' => js_obj(['edit' => js_arr(['PORTAIL_COMMANDES', 'PORTAIL_RECEPTIONS', 'PORTAIL_SORTIES', 'PORTAIL_EFFECTIFS', 'PORTAIL_INVENTAIRES', 'ATTACHEMENTS', 'MENUS', 'CAISSE', 'INCIDENTS', 'PERTES', 'RAPPORT_JOUR']), 'view' => js_arr(['PORTAIL_PRJ', 'RECETTES', 'PREVISIONS', 'REPORTING'])]), 'CHEF' => js_obj(['edit' => js_arr(['MENUS', 'INCIDENTS', 'PERTES']), 'view' => js_arr(['RECETTES', 'PORTAIL_EFFECTIFS', 'PORTAIL_PRJ', 'PREVISIONS', 'RAPPORT_JOUR'])]), 'MAGASINIER' => js_obj(['edit' => js_arr(['PORTAIL_RECEPTIONS', 'PORTAIL_SORTIES', 'PORTAIL_INVENTAIRES', 'INCIDENTS', 'PERTES']), 'view' => js_arr(['MENUS', 'PORTAIL_COMMANDES', 'PORTAIL_EFFECTIFS', 'PORTAIL_PRJ', 'RECETTES', 'CAISSE', 'RAPPORT_JOUR'])])]);
$GLOBALS['SCHEMA_VERIFIE_'] = js_obj([]);
}];
