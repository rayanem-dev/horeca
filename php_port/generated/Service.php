<?php
// Fichier généré à partir de Service.gs par outils/php_transpile.cjs — ne pas modifier à la main.
return ['decl' => function () {
$GLOBALS['hasRole_'] = new JsFn(function($__this, $s = null, $roles = null) {
return js_ge(js_call($roles, 'indexOf', js_get($s, 'role')), 0);
});
$GLOBALS['assertRole_'] = new JsFn(function($__this, $s = null, $roles = null, $msg = null) {
if (!js_truthy(js_cf('hasRole_', $s, $roles))) {
js_cf('fail_', $msg);
}
});
$GLOBALS['numeroAnnuel_'] = new JsFn(function($__this, $prefix = null, $rows = null) {
$pre = js_add(js_add(js_add($prefix, '-'), js_call(js_cf('today_'), 'slice', 0, 4)), '-');
return js_add($pre, js_cf('pad_', js_cf('nextSeq_', $rows, 'numero', $pre), 3));
});
$GLOBALS['addDaysIso_'] = new JsFn(function($__this, $iso = null, $n = null) {
$d = js_new('Date', [js_add($iso, 'T12:00:00')]);
js_call($d, 'setDate', js_add(js_call($d, 'getDate'), js_cf('Number', (js_truthy($__t0 = $n) ? $__t0 : 0))));
return js_call($GLOBALS['Utilities'], 'formatDate', $d, js_call($GLOBALS['Session'], 'getScriptTimeZone'), 'yyyy-MM-dd');
});
$GLOBALS['ownerOnly_'] = new JsFn(function($__this) {
if ((!js_seq(js_typeof_g('DEMO_AUTO_'), 'undefined') && js_truthy($GLOBALS['DEMO_AUTO_']))) {
return null;
}
$a = '';
$e = '';
try {
($a = js_call(js_call($GLOBALS['Session'], 'getActiveUser'), 'getEmail'));
($e = js_call(js_call($GLOBALS['Session'], 'getEffectiveUser'), 'getEmail'));
} catch (\Throwable $__ex) {
$x = js_err($__ex);

}
if ((!js_truthy($a) || !js_seq($a, $e))) {
throw new JsThrow(js_new('Error', ['Fonction réservée au propriétaire du script.']));
}
});
$GLOBALS['fail_'] = new JsFn(function($__this, $msg = null) {
throw new JsThrow(js_new('UserError_', [$msg]));
});
$GLOBALS['now_'] = new JsFn(function($__this) {
return js_call(js_new('Date', []), 'toISOString');
});
$GLOBALS['today_'] = new JsFn(function($__this) {
return js_call($GLOBALS['Utilities'], 'formatDate', js_new('Date', []), js_call($GLOBALS['Session'], 'getScriptTimeZone'), 'yyyy-MM-dd');
});
$GLOBALS['newId_'] = new JsFn(function($__this, $p = null) {
return js_add(js_add($p, '-'), js_call(js_call(js_call($GLOBALS['Utilities'], 'getUuid'), 'slice', 0, 8), 'toUpperCase'));
});
$GLOBALS['toBool_'] = new JsFn(function($__this, $v = null) {
return (js_truthy($__t0 = (js_truthy($__t1 = (js_truthy($__t2 = js_seq($v, true)) ? $__t2 : js_seq($v, 1))) ? $__t1 : js_seq($v, '1'))) ? $__t0 : js_seq(js_call(js_cf('String', $v), 'toLowerCase'), 'true'));
});
$GLOBALS['str_'] = new JsFn(function($__this, $v = null) {
return (js_eq($v, null) ? '' : js_call(js_cf('String', $v), 'trim'));
});
$GLOBALS['num_'] = new JsFn(function($__this, $v = null, $label = null) {
if ((js_seq($v, '') || js_eq($v, null))) {
return '';
}
$n = js_cf('Number', js_call(js_cf('String', $v), 'replace', ',', '.'));
if ((js_truthy(js_cf('isNaN', $n)) || js_lt($n, 0))) {
js_cf('fail_', js_add($label, ' invalide.'));
}
return $n;
});
$GLOBALS['esc_'] = new JsFn(function($__this, $s = null) {
return js_call(js_cf('String', (js_eq($s, null) ? '' : $s)), 'replace', js_regex('[&<>"\']', 'g'), new JsFn(function($__this, $c = null) {
return js_get(js_obj(['&' => '&amp;', '<' => '&lt;', '>' => '&gt;', '"' => '&quot;', '\'' => '&#39;']), $c);
}));
});
$GLOBALS['genPassword_'] = new JsFn(function($__this) {
$A = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnopqrstuvwxyz23456789';
$h = js_call(js_add(js_call($GLOBALS['Utilities'], 'getUuid'), js_call($GLOBALS['Utilities'], 'getUuid')), 'replace', js_regex('-', 'g'), '');
$o = '';
for ($i = 0; js_lt($i, 12); ($i++)) {
($o = js_add($o, js_get($A, js_mod(js_cf('parseInt', js_call($h, 'substr', js_mul($i, 2), 2), 16), js_len($A)))));
}
return $o;
});
$GLOBALS['copyright_'] = new JsFn(function($__this) {
return '© 2026 JawlaDev — Tous droits réservés';
});
$GLOBALS['theme_'] = new JsFn(function($__this) {
$t = js_obj([]);
js_call(js_call($GLOBALS['Object'], 'keys', $GLOBALS['THEME_DEFAUT_']), 'forEach', new JsFn(function($__this, $k = null) use ($t) {
$v = '';
try {
($v = js_cf('String', js_cf('param_', $k, '')));
} catch (\Throwable $__ex) {
$e = js_err($__ex);

}
js_set($t, $k, (js_truthy(js_call(js_regex('^#[0-9a-fA-F]{6}$', ''), 'test', $v)) ? $v : js_get($GLOBALS['THEME_DEFAUT_'], $k)));
}));
return $t;
});
$GLOBALS['branding_'] = new JsFn(function($__this) {
$ent = js_obj([]);
try {
($ent = (js_truthy($__t0 = js_get(js_call($GLOBALS['Db_'], 'all', 'Entreprise'), 0)) ? $__t0 : js_obj([])));
} catch (\Throwable $__ex) {
$e = js_err($__ex);

}
$logo = '';
try {
($logo = js_call($GLOBALS['Auth_'], 'logo_', $ent));
} catch (\Throwable $__ex) {
$e = js_err($__ex);

}
$theme = $GLOBALS['THEME_DEFAUT_'];
try {
($theme = js_cf('theme_'));
} catch (\Throwable $__ex) {
$e = js_err($__ex);

}
$url = '';
try {
($url = js_call(js_call($GLOBALS['ScriptApp'], 'getService'), 'getUrl'));
} catch (\Throwable $__ex) {
$e = js_err($__ex);

}
return js_obj(['produit' => $GLOBALS['PRODUIT_NOM_'], 'slogan' => $GLOBALS['PRODUIT_SLOGAN_'], 'copyright' => js_cf('copyright_'), 'url' => $url, 'nom' => (js_truthy($__t1 = js_get($ent, 'raison_sociale')) ? $__t1 : ''), 'logo' => (js_truthy($__t2 = $logo) ? $__t2 : $GLOBALS['LOGO_DEFAUT_']), 'theme' => $theme, 'demo' => js_cf('demoOn_'), 'version' => $GLOBALS['APP_VERSION_']]);
});
$GLOBALS['demoOn_'] = new JsFn(function($__this) {
try {
return js_seq(js_cf('String', js_cf('param_', 'DEMO_ONECLICK', '')), '1');
} catch (\Throwable $__ex) {
$e = js_err($__ex);
return false;
}
});
$GLOBALS['brandingJson_'] = new JsFn(function($__this, $extra = null) {
return js_call(js_call(js_call(js_call($GLOBALS['JSON'], 'stringify', js_call($GLOBALS['Object'], 'assign', js_cf('branding_'), (js_truthy($__t0 = $extra) ? $__t0 : js_obj([])))), 'replace', js_regex('<', 'g'), '\\u003c'), 'replace', js_regex('\\u2028', 'g'), '\\u2028'), 'replace', js_regex('\\u2029', 'g'), '\\u2029');
});
$GLOBALS['param_'] = new JsFn(function($__this, $key = null, $def = null) {
$r = js_call($GLOBALS['Db_'], 'find', 'Parametres', new JsFn(function($__this, $x = null) use ($key) {
return js_seq(js_get($x, 'cle'), $key);
}));
return ((js_truthy($r) && !js_seq(js_get($r, 'valeur'), '')) ? js_get($r, 'valeur') : $def);
});
$GLOBALS['checkPassword_'] = new JsFn(function($__this, $pw = null) {
$min = js_cf('Number', js_cf('param_', 'mdp_longueur_min', 8));
if (js_lt(js_len(js_cf('String', $pw)), $min)) {
js_cf('fail_', js_add(js_add('Le mot de passe doit contenir au moins ', $min), ' caractères.'));
}
});
$GLOBALS['modulesSorted_'] = new JsFn(function($__this) {
$all = js_call($GLOBALS['Db_'], 'all', 'Modules');
js_call(js_arr([js_arr(['ACCUEIL', 'Tableau de bord', 'Pilotage', 9, false]), js_arr(['ASSISTANT', 'Assistant d\'installation', 'Administration', 81, true])]), 'forEach', new JsFn(function($__this, $x = null) use (&$all) {
if (!js_truthy(js_call($all, 'some', new JsFn(function($__this, $m = null) use ($x) {
return js_seq(js_get($m, 'code'), js_get($x, 0));
})))) {
js_call($GLOBALS['Db_'], 'insert', 'Modules', js_obj(['code' => js_get($x, 0), 'libelle' => js_get($x, 1), 'type' => 'module', 'groupe' => js_get($x, 2), 'ordre' => js_get($x, 3), 'admin_only' => js_get($x, 4), 'actif' => true]));
($all = js_call($GLOBALS['Db_'], 'all', 'Modules'));
}
}));
$vu = js_obj([]);
return js_call(js_call($all, 'filter', new JsFn(function($__this, $m = null) use ($vu) {
if ((!js_truthy(js_cf('toBool_', js_get($m, 'actif'))) || js_truthy(js_get($vu, js_get($m, 'code'))))) {
return false;
}
js_set($vu, js_get($m, 'code'), true);
return true;
})), 'sort', new JsFn(function($__this, $a = null, $b = null) {
return js_sub(js_get($a, 'ordre'), js_get($b, 'ordre'));
}));
});
$GLOBALS['menuMasque_'] = new JsFn(function($__this, $code = null, $mods = null, $s = null) {
$has = new JsFn(function($__this, $c = null) use ($mods) {
return js_call($mods, 'some', new JsFn(function($__this, $m = null) use ($c) {
return js_seq(js_get($m, 'code'), $c);
}));
});
if (js_seq($code, 'DASHBOARD')) {
return js_callf($has, 'ACCUEIL');
}
if (!js_truthy(js_get($s, 'sites'))) {
return (js_truthy($__t0 = (js_truthy($__t1 = (js_truthy($__t2 = js_seq($code, 'PORTAIL_COMMANDES')) ? js_callf($has, 'OPS_COMMANDES') : $__t2)) ? $__t1 : (js_truthy($__t3 = js_seq($code, 'PORTAIL_RECEPTIONS')) ? js_callf($has, 'OPS_RECEPTIONS') : $__t3))) ? $__t0 : (js_truthy($__t4 = js_seq($code, 'PORTAIL_INVENTAIRES')) ? js_callf($has, 'OPS_INVENTAIRES') : $__t4));
}
return false;
});
$GLOBALS['publicUser_'] = new JsFn(function($__this, $u = null) {
$c = js_call($GLOBALS['Object'], 'assign', js_obj([]), $u);
js_delete($c, 'password_hash');
js_delete($c, 'salt');
return $c;
});
$GLOBALS['audit_'] = new JsFn(function($__this, $s = null, $action = null, $entite = null, $id = null, $detail = null) {
try {
js_call($GLOBALS['Db_'], 'insert', 'Audit_Log', js_obj(['log_id' => js_cf('newId_', 'LOG'), 'ts' => js_cf('now_'), 'user_id' => (js_truthy($s) ? js_get($s, 'user_id') : ''), 'action' => $action, 'entite' => $entite, 'entite_id' => (js_truthy($__t0 = $id) ? $__t0 : ''), 'detail' => (js_truthy($detail) ? js_call(js_call($GLOBALS['JSON'], 'stringify', $detail), 'slice', 0, 500) : '')]));
} catch (\Throwable $__ex) {
$e = js_err($__ex);
js_call($GLOBALS['console'], 'error', $e);
}
});
}, 'run' => function () {
$GLOBALS['ROLES_'] = js_obj(['ADMIN' => 'Gérant (Direction Générale)', 'OPERATIONS' => 'Directeur / Responsable des Opérations (DOP)', 'SUPERVISEUR' => 'Coordinateur Opérations / Superviseur', 'ACHAT' => 'Acheteur (Achat & Magasin Central)', 'DAF' => 'DAF — Service Financier', 'INTENDANT' => 'Responsable de base / Intendant (site)', 'CHEF' => 'Chef de cuisine (site)', 'MAGASINIER' => 'Magasinier (site)']);
$GLOBALS['SITE_ROLES_'] = js_arr(['INTENDANT', 'CHEF', 'MAGASINIER']);
js_defclass('UserError_', 'Error');
$GLOBALS['PRODUIT_NOM_'] = 'Tamwin';
$GLOBALS['PRODUIT_SLOGAN_'] = 'Catering & restauration : zéro gaspillage, 100 % visibilité.';
$GLOBALS['EDITEUR_'] = js_obj(['nom' => 'Rayane M.', 'email' => 'rayanem@gmail.com']);
$GLOBALS['APP_VERSION_'] = '2026.12.24.1';
$GLOBALS['THEME_DEFAUT_'] = js_obj(['couleur_menu' => '#08466f', 'couleur_principale' => '#0a68a8', 'couleur_accent' => '#6cc1f0']);
$GLOBALS['Clients_'] = js_obj(['rows_' => new JsFn(function($__this, $n = null) {
try {
return js_call($GLOBALS['Db_'], 'all', $n);
} catch (\Throwable $__ex) {
$e = js_err($__ex);
return js_arr([]);
}
}), 'sync_' => new JsFn(function($__this) {
$sites = js_call($GLOBALS['Db_'], 'all', 'Sites');
$clients = js_call($__this, 'rows_', 'Clients');
$liens = js_call($__this, 'rows_', 'Site_Clients');
js_call($sites, 'forEach', new JsFn(function($__this, $site = null) use ($liens, $clients) {
$nom = js_cf('str_', js_get($site, 'client_nom'));
if ((!js_truthy($nom) || js_truthy(js_call($liens, 'some', new JsFn(function($__this, $l = null) use ($site) {
return js_seq(js_get($l, 'site_id'), js_get($site, 'site_id'));
}))))) {
return null;
}
$c = js_call($clients, 'find', new JsFn(function($__this, $x = null) use ($nom) {
return js_seq(js_call(js_cf('String', js_get($x, 'nom')), 'toLowerCase'), js_call($nom, 'toLowerCase'));
}));
if (!js_truthy($c)) {
($c = js_obj(['client_id' => js_cf('newId_', 'CLI'), 'nom' => $nom, 'contact' => '', 'telephone' => '', 'adresse' => '', 'actif' => true]));
js_call($GLOBALS['Db_'], 'insert', 'Clients', $c);
js_call($clients, 'push', $c);
}
js_call($GLOBALS['Db_'], 'insert', 'Site_Clients', js_obj(['id' => js_cf('newId_', 'SCL'), 'site_id' => js_get($site, 'site_id'), 'client_id' => js_get($c, 'client_id'), 'principal' => true]));
}));
}), 'forSite_' => new JsFn(function($__this, $siteId = null) {
$noms = js_obj([]);
js_call(js_call($__this, 'rows_', 'Clients'), 'forEach', new JsFn(function($__this, $c = null) use ($noms) {
if (js_truthy(js_cf('toBool_', js_get($c, 'actif')))) {
js_set($noms, js_get($c, 'client_id'), js_get($c, 'nom'));
}
}));
return js_call(js_call(js_call(js_call($__this, 'rows_', 'Site_Clients'), 'filter', new JsFn(function($__this, $l = null) use ($siteId, $noms) {
return (js_truthy($__t0 = js_seq(js_get($l, 'site_id'), $siteId)) ? js_get($noms, js_get($l, 'client_id')) : $__t0);
})), 'map', new JsFn(function($__this, $l = null) use ($noms) {
return js_obj(['client_id' => js_get($l, 'client_id'), 'nom' => js_get($noms, js_get($l, 'client_id')), 'principal' => js_cf('toBool_', js_get($l, 'principal'))]);
})), 'sort', new JsFn(function($__this, $a = null, $b = null) {
return js_sub((js_truthy(js_get($b, 'principal')) ? 1 : 0), (js_truthy(js_get($a, 'principal')) ? 1 : 0));
}));
}), 'principal_' => new JsFn(function($__this, $siteId = null) {
$l = js_call($__this, 'forSite_', $siteId);
return (js_truthy(js_len($l)) ? js_get($l, 0) : null);
}), 'label_' => new JsFn(function($__this, $siteId = null) {
return js_call(js_call(js_call($__this, 'forSite_', $siteId), 'map', new JsFn(function($__this, $c = null) {
return js_get($c, 'nom');
})), 'join', ' / ');
})]);
$GLOBALS['Config_'] = js_obj(['bootstrap' => new JsFn(function($__this, $s = null) {
return js_obj(['roles' => $GLOBALS['ROLES_'], 'entreprise' => (js_truthy($__t0 = js_get(js_call($GLOBALS['Db_'], 'all', 'Entreprise'), 0)) ? $__t0 : js_obj([])), 'parametres' => js_call($GLOBALS['Db_'], 'all', 'Parametres'), 'tarifs' => js_callf(new JsFn(function($__this) {
js_cf('ensureAttSheets_');
js_call($GLOBALS['Clients_'], 'sync_');
return js_call($GLOBALS['Db_'], 'all', 'Tarifs_Repas');
})), 'clients' => js_call($GLOBALS['Db_'], 'all', 'Clients'), 'siteClients' => js_call($GLOBALS['Db_'], 'all', 'Site_Clients'), 'effectifsContrat' => js_call($GLOBALS['Db_'], 'all', 'Effectifs_Contrat'), 'repas' => js_call(js_call(js_call($GLOBALS['Db_'], 'all', 'Types_Repas'), 'filter', new JsFn(function($__this, $x = null) {
return js_cf('toBool_', js_get($x, 'actif'));
})), 'sort', new JsFn(function($__this, $a = null, $b = null) {
return js_sub(js_get($a, 'ordre'), js_get($b, 'ordre'));
})), 'designations' => $GLOBALS['ATT_DESIGNATIONS_'], 'sites' => js_call($GLOBALS['Db_'], 'all', 'Sites'), 'personnel' => js_call($GLOBALS['Db_'], 'all', 'Personnel_Site'), 'users' => js_call(js_call($GLOBALS['Db_'], 'all', 'Users'), 'map', $GLOBALS['publicUser_']), 'userSites' => js_call($GLOBALS['Db_'], 'all', 'User_Sites'), 'permissions' => js_call($GLOBALS['Db_'], 'all', 'Permissions'), 'modules' => js_cf('modulesSorted_'), 'rolesDefaut' => js_call($GLOBALS['Db_'], 'all', 'Roles_Defaut')]);
}), 'saveEntreprise' => new JsFn(function($__this, $s = null, $p = null) {
js_cf('ensureColumns_', 'Entreprise', js_arr(['raison_sociale_ar']));
$raison = js_cf('str_', js_get($p, 'raison_sociale'));
if (!js_truthy($raison)) {
js_cf('fail_', 'La raison sociale est obligatoire.');
}
$patch = js_obj(['raison_sociale' => $raison, 'raison_sociale_ar' => js_cf('str_', js_get($p, 'raison_sociale_ar')), 'adresse' => js_cf('str_', js_get($p, 'adresse')), 'telephone' => js_cf('str_', js_get($p, 'telephone')), 'fax' => js_cf('str_', js_get($p, 'fax')), 'mobile' => js_cf('str_', js_get($p, 'mobile')), 'email' => js_cf('str_', js_get($p, 'email')), 'identifiant_fiscal' => js_cf('str_', js_get($p, 'identifiant_fiscal')), 'rc' => js_cf('str_', js_get($p, 'rc')), 'article_imposition' => js_cf('str_', js_get($p, 'article_imposition')), 'devise' => (js_truthy($__t0 = js_cf('str_', js_get($p, 'devise'))) ? $__t0 : 'DZD'), 'entete_document' => js_cf('str_', js_get($p, 'entete_document')), 'updated_at' => js_cf('now_')]);
if (!js_truthy(js_call($GLOBALS['Db_'], 'update', 'Entreprise', 'ent_id', 'ENT', $patch))) {
js_call($GLOBALS['Db_'], 'insert', 'Entreprise', js_call($GLOBALS['Object'], 'assign', js_obj(['ent_id' => 'ENT']), $patch));
}
js_cf('audit_', $s, 'UPDATE', 'Entreprise', 'ENT');
return true;
}), 'saveLogo' => new JsFn(function($__this, $s = null, $p = null) {
$m = js_call(js_regex('^data:(image\\/(png|jpeg|webp));base64,(.+)$', ''), 'exec', (js_truthy($__t0 = js_get($p, 'dataUrl')) ? $__t0 : ''));
if (!js_truthy($m)) {
js_cf('fail_', 'Format non supporté : utilisez un PNG, JPEG ou WEBP.');
}
$bytes = js_call($GLOBALS['Utilities'], 'base64Decode', js_get($m, 3));
if (js_gt(js_len($bytes), js_mul(300, 1024))) {
js_cf('fail_', 'Logo trop lourd (300 Ko maximum).');
}
$ent = (js_truthy($__t1 = js_get(js_call($GLOBALS['Db_'], 'all', 'Entreprise'), 0)) ? $__t1 : js_obj([]));
$file = js_call($GLOBALS['DriveApp'], 'createFile', js_call($GLOBALS['Utilities'], 'newBlob', $bytes, js_get($m, 1), 'logo_entreprise'));
if (js_truthy(js_get($ent, 'logo_file_id'))) {
try {
js_call(js_call($GLOBALS['DriveApp'], 'getFileById', js_get($ent, 'logo_file_id')), 'setTrashed', true);
} catch (\Throwable $__ex) {
$e = js_err($__ex);

}
}
js_call($GLOBALS['Db_'], 'update', 'Entreprise', 'ent_id', 'ENT', js_obj(['logo_file_id' => js_call($file, 'getId'), 'updated_at' => js_cf('now_')]));
js_cf('audit_', $s, 'UPDATE', 'Entreprise', 'ENT', js_obj(['logo' => true]));
return true;
}), 'saveClient' => new JsFn(function($__this, $s = null, $p = null) {
js_cf('ensureAttSheets_');
$nom = js_cf('str_', js_get($p, 'nom'));
if (!js_truthy($nom)) {
js_cf('fail_', 'Le nom du client est obligatoire.');
}
if (js_truthy(js_call(js_call($GLOBALS['Db_'], 'all', 'Clients'), 'some', new JsFn(function($__this, $c = null) use ($nom, $p) {
return (js_truthy($__t0 = js_seq(js_call(js_cf('String', js_get($c, 'nom')), 'toLowerCase'), js_call($nom, 'toLowerCase'))) ? !js_seq(js_get($c, 'client_id'), js_get($p, 'client_id')) : $__t0);
})))) {
js_cf('fail_', 'Ce client existe déjà.');
}
$rec = js_obj(['nom' => $nom, 'contact' => js_cf('str_', js_get($p, 'contact')), 'telephone' => js_cf('str_', js_get($p, 'telephone')), 'adresse' => js_cf('str_', js_get($p, 'adresse')), 'actif' => !js_seq(js_get($p, 'actif'), false)]);
if (js_truthy(js_get($p, 'client_id'))) {
if (js_seq(js_get($rec, 'actif'), false)) {
$bloque = js_call(js_call($GLOBALS['Db_'], 'all', 'Sites'), 'filter', new JsFn(function($__this, $x = null) use ($p) {
$l = js_call($GLOBALS['Clients_'], 'forSite_', js_get($x, 'site_id'));
return (js_truthy($__t0 = js_call($l, 'some', new JsFn(function($__this, $c = null) use ($p) {
return js_seq(js_get($c, 'client_id'), js_get($p, 'client_id'));
}))) ? js_seq(js_len($l), 1) : $__t0);
}));
if (js_truthy(js_len($bloque))) {
js_cf('fail_', js_add(js_add('Ce client est le seul client de : ', js_call(js_call($bloque, 'map', new JsFn(function($__this, $x = null) {
return js_get($x, 'nom');
})), 'join', ', ')), '. Ajoutez d\'abord un autre client à ce(s) site(s).'));
}
}
if (!js_truthy(js_call($GLOBALS['Db_'], 'update', 'Clients', 'client_id', js_get($p, 'client_id'), $rec))) {
js_cf('fail_', 'Client introuvable.');
}
js_cf('audit_', $s, 'UPDATE', 'Clients', js_get($p, 'client_id'));
js_call(js_call(js_call($GLOBALS['Db_'], 'all', 'Site_Clients'), 'filter', new JsFn(function($__this, $l = null) use ($p) {
return (js_truthy($__t0 = js_seq(js_get($l, 'client_id'), js_get($p, 'client_id'))) ? js_cf('toBool_', js_get($l, 'principal')) : $__t0);
})), 'forEach', new JsFn(function($__this, $l = null) use ($nom) {
js_call($GLOBALS['Db_'], 'update', 'Sites', 'site_id', js_get($l, 'site_id'), js_obj(['client_nom' => $nom]));
}));
return js_get($p, 'client_id');
}
js_set($rec, 'client_id', js_cf('newId_', 'CLI'));
js_call($GLOBALS['Db_'], 'insert', 'Clients', $rec);
js_cf('audit_', $s, 'CREATE', 'Clients', js_get($rec, 'client_id'));
return js_get($rec, 'client_id');
}), 'saveEffectifsContrat' => new JsFn(function($__this, $s = null, $p = null) {
js_cf('ensureAttSheets_');
$repas = js_obj([]);
js_call(js_call($GLOBALS['Db_'], 'all', 'Types_Repas'), 'forEach', new JsFn(function($__this, $t = null) use ($repas) {
js_set($repas, js_get($t, 'code'), true);
}));
$siteId = js_cf('str_', js_get($p, 'site_id'));
if (!js_truthy(js_call($GLOBALS['Db_'], 'find', 'Sites', new JsFn(function($__this, $x = null) use ($siteId) {
return js_seq(js_get($x, 'site_id'), $siteId);
})))) {
js_cf('fail_', 'Site invalide.');
}
$rows = js_arr([]);
js_call((js_truthy($__t0 = js_get($p, 'items')) ? $__t0 : js_arr([])), 'forEach', new JsFn(function($__this, $it = null) use ($repas, $siteId, $rows) {
if ((!js_truthy(js_get($repas, js_get($it, 'repas_type'))) || !js_truthy(js_call(js_call($GLOBALS['Clients_'], 'forSite_', $siteId), 'some', new JsFn(function($__this, $c = null) use ($it) {
return js_seq(js_get($c, 'client_id'), js_get($it, 'client_id'));
}))))) {
return null;
}
$v = js_cf('num_', js_get($it, 'effectif'), 'Effectif');
if ((js_seq($v, '') || js_seq($v, 0))) {
return null;
}
js_call($rows, 'push', js_obj(['id' => js_cf('newId_', 'EFC'), 'site_id' => $siteId, 'client_id' => js_get($it, 'client_id'), 'repas_type' => js_get($it, 'repas_type'), 'effectif' => js_call($GLOBALS['Math'], 'round', $v)]));
}));
js_call($GLOBALS['Db_'], 'replace', 'Effectifs_Contrat', new JsFn(function($__this, $o = null) use ($siteId) {
return js_seq(js_get($o, 'site_id'), $siteId);
}), $rows);
js_cf('audit_', $s, 'UPDATE', 'Effectifs_Contrat', '', js_obj(['lignes' => js_len($rows)]));
return js_len($rows);
}), 'saveTarifs' => new JsFn(function($__this, $s = null, $p = null) {
js_cf('ensureAttSheets_');
$sites = js_obj([]);
js_call(js_call($GLOBALS['Db_'], 'all', 'Sites'), 'forEach', new JsFn(function($__this, $x = null) use ($sites) {
js_set($sites, js_get($x, 'site_id'), true);
}));
$codes = js_obj([]);
js_call($GLOBALS['ATT_DESIGNATIONS_'], 'forEach', new JsFn(function($__this, $d = null) use ($codes) {
js_set($codes, js_get($d, 'code'), true);
}));
$rows = js_arr([]);
js_call((js_truthy($__t0 = js_get($p, 'items')) ? $__t0 : js_arr([])), 'forEach', new JsFn(function($__this, $it = null) use ($sites, $codes, $rows) {
if (((!js_truthy(js_get($sites, js_get($it, 'site_id'))) || !js_truthy(js_get($codes, js_get($it, 'repas_type')))) || !js_truthy(js_call(js_call($GLOBALS['Clients_'], 'forSite_', js_get($it, 'site_id')), 'some', new JsFn(function($__this, $c = null) use ($it) {
return js_seq(js_get($c, 'client_id'), js_get($it, 'client_id'));
}))))) {
return null;
}
$v = js_cf('num_', js_get($it, 'prix_vente'), 'Prix de vente');
if ((js_seq($v, '') || js_seq($v, 0))) {
return null;
}
js_call($rows, 'push', js_obj(['tarif_id' => js_cf('newId_', 'TAR'), 'site_id' => js_get($it, 'site_id'), 'client_id' => js_get($it, 'client_id'), 'repas_type' => js_get($it, 'repas_type'), 'prix_vente' => $v]));
}));
js_call($GLOBALS['Db_'], 'replace', 'Tarifs_Repas', new JsFn(function($__this) {
return true;
}), $rows);
js_cf('audit_', $s, 'UPDATE', 'Tarifs_Repas', '', js_obj(['lignes' => js_len($rows)]));
return js_len($rows);
}), 'saveTheme' => new JsFn(function($__this, $s = null, $p = null) {
$keys = js_call($GLOBALS['Object'], 'keys', $GLOBALS['THEME_DEFAUT_']);
$libelles = js_obj(['couleur_menu' => 'Couleur du menu', 'couleur_principale' => 'Couleur des boutons', 'couleur_accent' => 'Couleur d\'accent']);
js_call($keys, 'forEach', new JsFn(function($__this, $k = null) use ($p, $libelles) {
$v = js_cf('str_', js_get($p, $k));
if ((js_truthy($v) && !js_truthy(js_call(js_regex('^#[0-9a-fA-F]{6}$', ''), 'test', $v)))) {
js_cf('fail_', js_add(js_add('Couleur invalide : ', js_get($libelles, $k)), '.'));
}
$val = (js_truthy($v) ? js_call($v, 'toLowerCase') : '');
if (!js_truthy(js_call($GLOBALS['Db_'], 'update', 'Parametres', 'cle', $k, js_obj(['valeur' => $val])))) {
js_call($GLOBALS['Db_'], 'insert', 'Parametres', js_obj(['cle' => $k, 'valeur' => $val, 'type' => 'text', 'groupe' => 'Apparence', 'libelle' => js_get($libelles, $k)]));
}
}));
js_cf('audit_', $s, 'UPDATE', 'Parametres', '', js_obj(['theme' => true]));
return js_cf('theme_');
}), 'saveParams' => new JsFn(function($__this, $s = null, $p = null) {
$byKey = js_obj([]);
js_call(js_call($GLOBALS['Db_'], 'all', 'Parametres'), 'forEach', new JsFn(function($__this, $r = null) use ($byKey) {
js_set($byKey, js_get($r, 'cle'), $r);
}));
js_call((js_truthy($__t0 = js_get($p, 'items')) ? $__t0 : js_arr([])), 'forEach', new JsFn(function($__this, $it = null) use ($byKey) {
$r = js_get($byKey, js_get($it, 'cle'));
if (!js_truthy($r)) {
return null;
}
$v = (js_seq(js_get($r, 'type'), 'number') ? js_cf('num_', js_get($it, 'valeur'), js_get($r, 'libelle')) : (js_seq(js_get($r, 'type'), 'bool') ? !!js_truthy(js_get($it, 'valeur')) : js_cf('str_', js_get($it, 'valeur'))));
js_call($GLOBALS['Db_'], 'update', 'Parametres', 'cle', js_get($r, 'cle'), js_obj(['valeur' => $v]));
}));
js_cf('audit_', $s, 'UPDATE', 'Parametres', '', js_get($p, 'items'));
return true;
}), 'saveSite' => new JsFn(function($__this, $s = null, $p = null) {
$code = js_call(js_cf('str_', js_get($p, 'code')), 'toUpperCase');
$nom = js_cf('str_', js_get($p, 'nom'));
if ((!js_truthy($code) || !js_truthy($nom))) {
js_cf('fail_', 'Le code et le nom du site sont obligatoires.');
}
if (js_truthy(js_call(js_call($GLOBALS['Db_'], 'all', 'Sites'), 'some', new JsFn(function($__this, $x = null) use ($code, $p) {
return (js_truthy($__t0 = js_seq(js_cf('String', js_get($x, 'code')), $code)) ? !js_seq(js_get($x, 'site_id'), js_get($p, 'site_id')) : $__t0);
})))) {
js_cf('fail_', 'Ce code de site existe déjà.');
}
js_cf('ensureAttSheets_');
$actifs = js_obj([]);
js_call(js_call($GLOBALS['Db_'], 'all', 'Clients'), 'forEach', new JsFn(function($__this, $c = null) use ($actifs) {
if (js_truthy(js_cf('toBool_', js_get($c, 'actif')))) {
js_set($actifs, js_get($c, 'client_id'), $c);
}
}));
$ids = js_call((js_truthy($__t0 = js_get($p, 'client_ids')) ? $__t0 : js_arr([])), 'filter', new JsFn(function($__this, $id = null, $i = null, $a = null) use ($actifs) {
return (js_truthy($__t0 = js_get($actifs, $id)) ? js_seq(js_call($a, 'indexOf', $id), $i) : $__t0);
}));
$nouveau = js_cf('str_', js_get($p, 'nouveau_client'));
$repasOk = js_obj([]);
js_call(js_call($GLOBALS['Db_'], 'all', 'Types_Repas'), 'forEach', new JsFn(function($__this, $r = null) use ($repasOk) {
js_set($repasOk, js_get($r, 'code'), true);
}));
$effIn = (js_truthy(js_call($GLOBALS['Array'], 'isArray', js_get($p, 'effectifs'))) ? js_get($p, 'effectifs') : null);
$effRows = js_call((js_truthy($__t1 = $effIn) ? $__t1 : js_arr([])), 'filter', new JsFn(function($__this, $e = null) use ($repasOk) {
return (js_truthy($__t0 = js_get($repasOk, js_get($e, 'repas_type'))) ? js_gt(js_call($GLOBALS['Math'], 'round', js_cf('Number', js_get($e, 'effectif'))), 0) : $__t0);
}));
$dejaLies = (js_truthy(js_get($p, 'site_id')) ? js_call(js_call($GLOBALS['Clients_'], 'forSite_', js_get($p, 'site_id')), 'map', new JsFn(function($__this, $c = null) {
return js_get($c, 'client_id');
})) : js_arr([]));
js_call(js_call($ids, 'concat', (js_truthy($nouveau) ? js_arr(['__new']) : js_arr([]))), 'forEach', new JsFn(function($__this, $id = null) use ($effRows, $dejaLies, $effIn, $p, $nouveau, $actifs) {
$a = js_call($effRows, 'some', new JsFn(function($__this, $e = null) use ($id) {
return js_seq(js_get($e, 'client_id'), $id);
}));
$garde = (js_truthy($__t0 = (js_truthy($__t1 = (js_truthy($__t2 = !js_seq($id, '__new')) ? js_ge(js_call($dejaLies, 'indexOf', $id), 0) : $__t2)) ? (js_truthy($__t3 = js_seq($effIn, null)) ? $__t3 : !js_truthy(js_call($effIn, 'some', new JsFn(function($__this, $e = null) use ($id) {
return js_seq(js_get($e, 'client_id'), $id);
})))) : $__t1)) ? js_call(js_call($GLOBALS['Db_'], 'all', 'Effectifs_Contrat'), 'some', new JsFn(function($__this, $e = null) use ($p, $id) {
return (js_truthy($__t0 = (js_truthy($__t1 = js_seq(js_get($e, 'site_id'), js_get($p, 'site_id'))) ? js_seq(js_get($e, 'client_id'), $id) : $__t1)) ? js_gt(js_cf('Number', js_get($e, 'effectif')), 0) : $__t0);
})) : $__t0);
if ((!js_truthy($a) && !js_truthy($garde))) {
js_cf('fail_', js_add(js_add('Renseignez le nombre de personnes prévu au contrat pour le client « ', (js_seq($id, '__new') ? $nouveau : js_get(js_get($actifs, $id), 'nom'))), ' » (au moins un repas).'));
}
}));
if (js_truthy($nouveau)) {
$c = js_call($GLOBALS['Db_'], 'find', 'Clients', new JsFn(function($__this, $x = null) use ($nouveau) {
return js_seq(js_call(js_cf('String', js_get($x, 'nom')), 'toLowerCase'), js_call($nouveau, 'toLowerCase'));
}));
if (!js_truthy($c)) {
($c = js_obj(['client_id' => js_cf('newId_', 'CLI'), 'nom' => $nouveau, 'contact' => '', 'telephone' => '', 'adresse' => '', 'actif' => true]));
js_call($GLOBALS['Db_'], 'insert', 'Clients', $c);
} else {
if (!js_truthy(js_cf('toBool_', js_get($c, 'actif')))) {
js_call($GLOBALS['Db_'], 'update', 'Clients', 'client_id', js_get($c, 'client_id'), js_obj(['actif' => true]));
}
}
if (js_lt(js_call($ids, 'indexOf', js_get($c, 'client_id')), 0)) {
js_call($ids, 'push', js_get($c, 'client_id'));
}
js_set($actifs, js_get($c, 'client_id'), $c);
}
if (!js_truthy(js_len($ids))) {
js_cf('fail_', 'Un site doit avoir au moins un client : choisissez-en un ou saisissez un nouveau client.');
}
$principal = (js_ge(js_call($ids, 'indexOf', js_get($p, 'principal_id')), 0) ? js_get($p, 'principal_id') : js_get($ids, 0));
$rec = js_obj(['code' => $code, 'nom' => $nom, 'adresse' => js_cf('str_', js_get($p, 'adresse')), 'client_nom' => js_get(js_get($actifs, $principal), 'nom'), 'objectif_prj' => js_cf('num_', js_get($p, 'objectif_prj'), 'Objectif PRJ'), 'taux_majoration' => js_cf('num_', js_get($p, 'taux_majoration'), 'Taux de majoration'), 'actif' => !js_seq(js_get($p, 'actif'), false)]);
$siteId = js_get($p, 'site_id');
if (js_truthy($siteId)) {
if (!js_truthy(js_call($GLOBALS['Db_'], 'update', 'Sites', 'site_id', $siteId, $rec))) {
js_cf('fail_', 'Site introuvable.');
}
js_cf('audit_', $s, 'UPDATE', 'Sites', $siteId);
} else {
js_set($rec, 'site_id', ($siteId = js_cf('newId_', 'SITE')));
js_set($rec, 'created_at', js_cf('now_'));
js_call($GLOBALS['Db_'], 'insert', 'Sites', $rec);
js_cf('audit_', $s, 'CREATE', 'Sites', js_get($rec, 'site_id'));
}
js_call($GLOBALS['Db_'], 'replace', 'Site_Clients', new JsFn(function($__this, $o = null) use (&$siteId) {
return js_seq(js_get($o, 'site_id'), $siteId);
}), js_call($ids, 'map', new JsFn(function($__this, $id = null) use (&$siteId, $principal) {
return js_obj(['id' => js_cf('newId_', 'SCL'), 'site_id' => $siteId, 'client_id' => $id, 'principal' => js_seq($id, $principal)]);
})));
if (!js_seq($effIn, null)) {
$nid = (js_truthy($nouveau) ? js_get((js_truthy($__t2 = js_call($GLOBALS['Db_'], 'find', 'Clients', new JsFn(function($__this, $x = null) use ($nouveau) {
return js_seq(js_call(js_cf('String', js_get($x, 'nom')), 'toLowerCase'), js_call($nouveau, 'toLowerCase'));
}))) ? $__t2 : js_obj([])), 'client_id') : '');
$rows = js_call(js_call(js_call($effRows, 'map', new JsFn(function($__this, $e = null) use ($nid) {
return js_obj(['client_id' => (js_seq(js_get($e, 'client_id'), '__new') ? $nid : js_get($e, 'client_id')), 'repas_type' => js_get($e, 'repas_type'), 'effectif' => js_call($GLOBALS['Math'], 'round', js_cf('Number', js_get($e, 'effectif')))]);
})), 'filter', new JsFn(function($__this, $e = null) use ($ids) {
return js_ge(js_call($ids, 'indexOf', js_get($e, 'client_id')), 0);
})), 'map', new JsFn(function($__this, $e = null) use (&$siteId) {
return js_obj(['id' => js_cf('newId_', 'EFC'), 'site_id' => $siteId, 'client_id' => js_get($e, 'client_id'), 'repas_type' => js_get($e, 'repas_type'), 'effectif' => js_get($e, 'effectif')]);
}));
js_call($GLOBALS['Db_'], 'replace', 'Effectifs_Contrat', new JsFn(function($__this, $o = null) use (&$siteId) {
return js_seq(js_get($o, 'site_id'), $siteId);
}), $rows);
}
return $siteId;
}), 'savePersonnel' => new JsFn(function($__this, $s = null, $p = null) {
if (!js_truthy(js_call($GLOBALS['Db_'], 'find', 'Sites', new JsFn(function($__this, $x = null) use ($p) {
return js_seq(js_get($x, 'site_id'), js_get($p, 'site_id'));
})))) {
js_cf('fail_', 'Site invalide.');
}
if ((!js_truthy(js_cf('str_', js_get($p, 'nom'))) || !js_truthy(js_cf('str_', js_get($p, 'fonction'))))) {
js_cf('fail_', 'Le nom et la fonction sont obligatoires.');
}
$rec = js_obj(['site_id' => js_get($p, 'site_id'), 'nom' => js_cf('str_', js_get($p, 'nom')), 'prenom' => js_cf('str_', js_get($p, 'prenom')), 'fonction' => js_cf('str_', js_get($p, 'fonction')), 'est_signataire' => !js_seq(js_get($p, 'est_signataire'), false), 'actif' => !js_seq(js_get($p, 'actif'), false), 'user_id' => js_cf('str_', js_get($p, 'user_id'))]);
if (js_truthy(js_get($rec, 'user_id'))) {
if (!js_truthy(js_call($GLOBALS['Db_'], 'find', 'Users', new JsFn(function($__this, $u = null) use ($rec) {
return js_seq(js_get($u, 'user_id'), js_get($rec, 'user_id'));
})))) {
js_cf('fail_', 'Compte utilisateur introuvable.');
}
if (js_truthy(js_call(js_call($GLOBALS['Db_'], 'all', 'Personnel_Site'), 'some', new JsFn(function($__this, $x = null) use ($rec, $p) {
return (js_truthy($__t0 = (js_truthy($__t1 = js_seq(js_get($x, 'user_id'), js_get($rec, 'user_id'))) ? !js_seq(js_get($x, 'personnel_id'), js_get($p, 'personnel_id')) : $__t1)) ? js_cf('toBool_', js_get($x, 'actif')) : $__t0);
})))) {
js_cf('fail_', 'Ce compte est déjà lié à une autre personne.');
}
}
js_cf('ensureAttSheets_');
if (js_truthy(js_get($p, 'personnel_id'))) {
if (!js_truthy(js_call($GLOBALS['Db_'], 'update', 'Personnel_Site', 'personnel_id', js_get($p, 'personnel_id'), $rec))) {
js_cf('fail_', 'Personne introuvable.');
}
return js_get($p, 'personnel_id');
}
js_set($rec, 'personnel_id', js_cf('newId_', 'PER'));
js_call($GLOBALS['Db_'], 'insert', 'Personnel_Site', $rec);
return js_get($rec, 'personnel_id');
}), 'deletePersonnel' => new JsFn(function($__this, $s = null, $p = null) {
js_call($GLOBALS['Db_'], 'replace', 'Personnel_Site', new JsFn(function($__this, $o = null) use ($p) {
return js_seq(js_get($o, 'personnel_id'), js_get($p, 'personnel_id'));
}), js_arr([]));
js_cf('audit_', $s, 'DELETE', 'Personnel_Site', js_get($p, 'personnel_id'));
return true;
}), 'saveUser' => new JsFn(function($__this, $s = null, $p = null) {
$login = js_call(js_cf('str_', js_get($p, 'login')), 'toLowerCase');
if (!js_truthy(js_call(js_regex('^[a-z0-9._-]{3,30}$', ''), 'test', $login))) {
js_cf('fail_', 'Identifiant : 3 à 30 caractères (lettres, chiffres, point, tiret).');
}
if (!js_truthy(js_get($GLOBALS['ROLES_'], js_get($p, 'role')))) {
js_cf('fail_', 'Rôle invalide.');
}
if (!js_truthy(js_cf('str_', js_get($p, 'nom')))) {
js_cf('fail_', 'Le nom est obligatoire.');
}
$users = js_call($GLOBALS['Db_'], 'all', 'Users');
$existing = (js_truthy(js_get($p, 'user_id')) ? js_call($users, 'find', new JsFn(function($__this, $u = null) use ($p) {
return js_seq(js_get($u, 'user_id'), js_get($p, 'user_id'));
})) : null);
if ((js_truthy(js_get($p, 'user_id')) && !js_truthy($existing))) {
js_cf('fail_', 'Utilisateur introuvable.');
}
if (js_truthy(js_call($users, 'some', new JsFn(function($__this, $u = null) use ($login, $p) {
return (js_truthy($__t0 = js_seq(js_call(js_cf('String', js_get($u, 'login')), 'toLowerCase'), $login)) ? !js_seq(js_get($u, 'user_id'), js_get($p, 'user_id')) : $__t0);
})))) {
js_cf('fail_', 'Cet identifiant est déjà utilisé.');
}
$actif = !js_seq(js_get($p, 'actif'), false);
if (((js_truthy($existing) && js_seq(js_get($existing, 'role'), 'ADMIN')) && (!js_seq(js_get($p, 'role'), 'ADMIN') || !js_truthy($actif)))) {
$others = js_call($users, 'filter', new JsFn(function($__this, $u = null) use ($existing) {
return (js_truthy($__t0 = (js_truthy($__t1 = js_seq(js_get($u, 'role'), 'ADMIN')) ? js_cf('toBool_', js_get($u, 'actif')) : $__t1)) ? !js_seq(js_get($u, 'user_id'), js_get($existing, 'user_id')) : $__t0);
}));
if (!js_truthy(js_len($others))) {
js_cf('fail_', 'Il doit rester au moins un administrateur actif.');
}
}
if (((js_truthy($existing) && js_seq(js_get($existing, 'user_id'), js_get($s, 'user_id'))) && !js_truthy($actif))) {
js_cf('fail_', 'Vous ne pouvez pas désactiver votre propre compte.');
}
$siteIds = (js_ge(js_call($GLOBALS['SITE_ROLES_'], 'indexOf', js_get($p, 'role')), 0) ? (js_truthy($__t0 = js_get($p, 'site_ids')) ? $__t0 : js_arr([])) : js_arr([]));
if (js_ge(js_call($GLOBALS['SITE_ROLES_'], 'indexOf', js_get($p, 'role')), 0)) {
if (!js_truthy(js_len($siteIds))) {
js_cf('fail_', 'Un intendant ou un chef cuisinier doit être rattaché à au moins un site.');
}
$valid = js_call(js_call($GLOBALS['Db_'], 'all', 'Sites'), 'map', new JsFn(function($__this, $x = null) {
return js_get($x, 'site_id');
}));
if (js_truthy(js_call($siteIds, 'some', new JsFn(function($__this, $id = null) use ($valid) {
return js_lt(js_call($valid, 'indexOf', $id), 0);
})))) {
js_cf('fail_', 'Site invalide.');
}
}
$rec = js_obj(['login' => $login, 'nom' => js_cf('str_', js_get($p, 'nom')), 'prenom' => js_cf('str_', js_get($p, 'prenom')), 'email' => js_cf('str_', js_get($p, 'email')), 'role' => js_get($p, 'role'), 'actif' => $actif]);
$uid = null;
$tempPw = null;
if (js_truthy($existing)) {
($uid = js_get($existing, 'user_id'));
js_call($GLOBALS['Db_'], 'update', 'Users', 'user_id', $uid, $rec);
} else {
($uid = js_cf('newId_', 'USR'));
$given = js_cf('String', (js_truthy($__t1 = js_get($p, 'password')) ? $__t1 : ''));
if (js_truthy($given)) {
js_cf('checkPassword_', $given);
}
$pw = (js_truthy($__t2 = $given) ? $__t2 : ($tempPw = js_cf('genPassword_')));
$salt = js_call($GLOBALS['Utilities'], 'getUuid');
js_call($GLOBALS['Db_'], 'insert', 'Users', js_call($GLOBALS['Object'], 'assign', $rec, js_obj(['user_id' => $uid, 'salt' => $salt, 'password_hash' => js_call($GLOBALS['Auth_'], 'hash_', $pw, $salt), 'must_change_pw' => true, 'created_at' => js_cf('now_'), 'created_by' => js_get($s, 'user_id')])));
}
$perms = js_arr([]);
if (!js_seq(js_get($p, 'role'), 'ADMIN')) {
js_call(js_cf('modulesSorted_'), 'forEach', new JsFn(function($__this, $m = null) use ($p, $perms, &$uid) {
if (js_truthy(js_cf('toBool_', js_get($m, 'admin_only')))) {
return null;
}
$x = (js_truthy($__t0 = js_get((js_truthy($__t1 = js_get($p, 'perms')) ? $__t1 : js_obj([])), js_get($m, 'code'))) ? $__t0 : js_obj([]));
$edit = (js_truthy($__t2 = js_seq(js_get($m, 'type'), 'module')) ? !!js_truthy(js_get($x, 'edit')) : $__t2);
$view = (js_truthy($__t3 = !!js_truthy(js_get($x, 'view'))) ? $__t3 : $edit);
if (js_truthy($view)) {
js_call($perms, 'push', js_obj(['perm_id' => js_cf('newId_', 'PRM'), 'user_id' => $uid, 'module_code' => js_get($m, 'code'), 'can_view' => true, 'can_edit' => $edit]));
}
}));
}
js_call($GLOBALS['Db_'], 'replace', 'Permissions', new JsFn(function($__this, $o = null) use (&$uid) {
return js_seq(js_get($o, 'user_id'), $uid);
}), $perms);
js_call($GLOBALS['Db_'], 'replace', 'User_Sites', new JsFn(function($__this, $o = null) use (&$uid) {
return js_seq(js_get($o, 'user_id'), $uid);
}), js_call($siteIds, 'map', new JsFn(function($__this, $id = null) use (&$uid) {
return js_obj(['id' => js_cf('newId_', 'US'), 'user_id' => $uid, 'site_id' => $id]);
})));
js_call($GLOBALS['Auth_'], 'revoke_', $uid, !js_truthy($actif));
js_cf('audit_', $s, (js_truthy($existing) ? 'UPDATE' : 'CREATE'), 'Users', $uid, js_obj(['login' => $login, 'role' => js_get($p, 'role'), 'sites' => $siteIds]));
return js_obj(['user_id' => $uid, 'temp_password' => $tempPw]);
}), 'resetPassword' => new JsFn(function($__this, $s = null, $p = null) {
$u = js_call($GLOBALS['Db_'], 'find', 'Users', new JsFn(function($__this, $x = null) use ($p) {
return js_seq(js_get($x, 'user_id'), js_get($p, 'user_id'));
}));
if (!js_truthy($u)) {
js_cf('fail_', 'Utilisateur introuvable.');
}
$pw = js_cf('genPassword_');
$salt = js_call($GLOBALS['Utilities'], 'getUuid');
js_call($GLOBALS['Db_'], 'update', 'Users', 'user_id', js_get($u, 'user_id'), js_obj(['salt' => $salt, 'password_hash' => js_call($GLOBALS['Auth_'], 'hash_', $pw, $salt), 'must_change_pw' => true]));
js_call($GLOBALS['Auth_'], 'revoke_', js_get($u, 'user_id'), true);
js_cf('audit_', $s, 'RESET_PASSWORD', 'Users', js_get($u, 'user_id'));
return js_obj(['temp_password' => $pw]);
})]);
$GLOBALS['Notifications_'] = js_obj(['counts' => new JsFn(function($__this, $s = null) {
$out = js_obj([]);
if (js_truthy(js_call($GLOBALS['Auth_'], 'can_', $s, 'OPS_COMMANDES', 'view'))) {
js_set($out, 'OPS_COMMANDES', js_call($__this, 'commandesATraiter_', js_get($s, 'role')));
}
if ((js_truthy(js_call($GLOBALS['Auth_'], 'can_', $s, 'DEMANDES_ACHAT', 'view')) && js_truthy(js_cf('hasRole_', $s, js_arr(['OPERATIONS', 'ADMIN']))))) {
js_set($out, 'DEMANDES_ACHAT', js_len(js_call(js_call($GLOBALS['Db_'], 'all', 'Demandes_Achat'), 'filter', new JsFn(function($__this, $d = null) {
return js_seq(js_get($d, 'statut'), 'EN_ATTENTE_APPROBATION');
}))));
}
if (js_truthy(js_call($GLOBALS['Auth_'], 'can_', $s, 'OPS_INVENTAIRES', 'view'))) {
js_set($out, 'OPS_INVENTAIRES', js_len(js_call(js_call($GLOBALS['Db_'], 'all', 'Inventaires'), 'filter', new JsFn(function($__this, $i = null) {
return js_seq(js_get($i, 'statut'), 'SOUMIS');
}))));
}
if (js_truthy(js_call($GLOBALS['Auth_'], 'can_', $s, 'PORTAIL_RECEPTIONS', 'view'))) {
$siteIds = js_call(js_call($GLOBALS['Auth_'], 'visibleSites_', $s), 'map', new JsFn(function($__this, $x = null) {
return js_get($x, 'site_id');
}));
js_set($out, 'PORTAIL_RECEPTIONS', js_len(js_call(js_call($GLOBALS['Db_'], 'all', 'Livraisons'), 'filter', new JsFn(function($__this, $b = null) use ($siteIds) {
return (js_truthy($__t0 = js_seq(js_get($b, 'statut'), 'EN_TRANSIT')) ? js_ge(js_call($siteIds, 'indexOf', js_get($b, 'site_id')), 0) : $__t0);
}))));
}
if ((js_truthy(js_call($GLOBALS['Auth_'], 'can_', $s, 'BONS_COMMANDE', 'view')) && js_truthy(js_call($GLOBALS['Auth_'], 'can_', $s, 'VOIR_PRIX_ACHAT', 'view')))) {
try {
js_set($out, 'BONS_COMMANDE', js_call($__this, 'bonsATraiter_', $s));
} catch (\Throwable $__ex) {
$e = js_err($__ex);

}
}
if (js_truthy(js_call($GLOBALS['Auth_'], 'can_', $s, 'INCIDENTS', 'view'))) {
try {
$ids = js_call(js_call($GLOBALS['Auth_'], 'visibleSites_', $s), 'map', new JsFn(function($__this, $x = null) {
return js_get($x, 'site_id');
}));
$ouverts = js_call(js_call($GLOBALS['Db_'], 'all', 'Incidents'), 'filter', new JsFn(function($__this, $i = null) use (&$ids) {
return (js_truthy($__t0 = !js_seq(js_get($i, 'statut'), 'CLOS')) ? js_ge(js_call($ids, 'indexOf', js_get($i, 'site_id')), 0) : $__t0);
}));
js_set($out, 'INCIDENTS', (js_truthy(js_cf('hasRole_', $s, js_arr(['OPERATIONS', 'SUPERVISEUR', 'ADMIN']))) ? js_len(js_call($ouverts, 'filter', new JsFn(function($__this, $i = null) {
return js_seq(js_get($i, 'statut'), 'A_CONTROLER');
}))) : js_len($ouverts)));
} catch (\Throwable $__ex) {
$e = js_err($__ex);

}
}
if (js_truthy(js_call($GLOBALS['Auth_'], 'can_', $s, 'CAISSE', 'view'))) {
try {
$ids = js_call(js_call($GLOBALS['Auth_'], 'visibleSites_', $s), 'map', new JsFn(function($__this, $x = null) {
return js_get($x, 'site_id');
}));
$dm = js_call(js_call($GLOBALS['Db_'], 'all', 'Caisse_Demandes'), 'filter', new JsFn(function($__this, $d = null) use (&$ids) {
return js_ge(js_call($ids, 'indexOf', js_get($d, 'site_id')), 0);
}));
$ops = js_cf('hasRole_', $s, js_arr(['OPERATIONS', 'ADMIN']));
$daf = js_cf('hasRole_', $s, js_arr(['DAF', 'ADMIN']));
js_set($out, 'CAISSE', js_len(js_call($dm, 'filter', new JsFn(function($__this, $d = null) use ($ops, $daf, $s) {
return (js_truthy($__t0 = (js_truthy($__t1 = (js_truthy($__t2 = $ops) ? (js_truthy($__t3 = js_seq(js_get($d, 'statut'), 'DEMANDEE')) ? $__t3 : js_seq(js_get($d, 'statut'), 'A_CLOTURER')) : $__t2)) ? $__t1 : (js_truthy($__t4 = $daf) ? js_seq(js_get($d, 'statut'), 'VALIDEE') : $__t4))) ? $__t0 : (js_truthy($__t5 = (js_truthy($__t6 = (js_truthy($__t7 = (js_truthy($__t8 = !!js_truthy(js_get($s, 'sites'))) ? js_seq(js_get($d, 'statut'), 'ALIMENTEE') : $__t8)) ? js_get($d, 'recu_nom') : $__t7)) ? !js_truthy(js_get($d, 'recu_confirme_par')) : $__t6)) ? js_call(js_call($GLOBALS['Signataires_'], 'liste', $s, js_get($d, 'site_id')), 'some', new JsFn(function($__this, $x = null) use ($s, $d) {
return (js_truthy($__t0 = js_seq(js_get($x, 'user_id'), js_get($s, 'user_id'))) ? js_seq(js_call($GLOBALS['ESign_'], 'norm_', js_get($x, 'nom')), js_call($GLOBALS['ESign_'], 'norm_', js_get($d, 'recu_nom'))) : $__t0);
})) : $__t5));
}))));
} catch (\Throwable $__ex) {
$e = js_err($__ex);

}
}
if (js_truthy(js_call($GLOBALS['Auth_'], 'can_', $s, 'RAPPORT_JOUR', 'view'))) {
try {
$hier = js_cf('addDaysStr_', js_cf('today_'), (-1));
$sites = js_call(js_call($GLOBALS['Auth_'], 'visibleSites_', $s), 'filter', new JsFn(function($__this, $x = null) {
return js_cf('toBool_', js_get($x, 'actif'));
}));
$fait = js_obj([]);
js_call(js_call($GLOBALS['Db_'], 'all', 'Rapports_Jour'), 'forEach', new JsFn(function($__this, $r = null) use ($hier, $fait) {
if ((js_seq(js_call(js_cf('String', js_get($r, 'date')), 'slice', 0, 10), $hier) && js_seq(js_get($r, 'statut'), 'TRANSMIS'))) {
js_set($fait, js_get($r, 'site_id'), true);
}
}));
js_set($out, 'RAPPORT_JOUR', js_len(js_call($sites, 'filter', new JsFn(function($__this, $x = null) use ($fait) {
return !js_truthy(js_get($fait, js_get($x, 'site_id')));
}))));
} catch (\Throwable $__ex) {
$e = js_err($__ex);

}
}
if ((js_truthy(js_call($GLOBALS['Auth_'], 'can_', $s, 'PAIEMENTS', 'view')) && js_truthy(js_call($GLOBALS['Auth_'], 'can_', $s, 'VOIR_FINANCES', 'view')))) {
try {
js_set($out, 'PAIEMENTS', js_call($GLOBALS['Paiements_'], 'echeancesDepassees_'));
} catch (\Throwable $__ex) {
$e = js_err($__ex);

}
}
return $out;
}), 'bonsATraiter_' => new JsFn(function($__this, $s = null) {
$bcs = js_call($GLOBALS['Db_'], 'all', 'Bons_Commande');
$n = new JsFn(function($__this, $st = null) use ($bcs) {
return js_len(js_call($bcs, 'filter', new JsFn(function($__this, $b = null) use ($st) {
return js_seq(js_get($b, 'statut'), $st);
})));
});
$total = 0;
if (js_truthy(js_cf('hasRole_', $s, js_arr(['OPERATIONS', 'ADMIN'])))) {
($total = js_add($total, js_callf($n, 'A_VALIDER')));
}
if (js_seq(js_get($s, 'role'), 'ADMIN')) {
($total = js_add($total, js_callf($n, 'ATTENTE_GERANT')));
}
if (js_truthy(js_cf('hasRole_', $s, js_arr(['ACHAT', 'ADMIN'])))) {
($total = js_add($total, js_add(js_add(js_callf($n, 'VALIDE'), js_callf($n, 'PARTIEL')), js_len(js_call($bcs, 'filter', new JsFn(function($__this, $b = null) {
return (js_truthy($__t0 = js_seq(js_get($b, 'statut'), 'BROUILLON')) ? js_get($b, 'motif_rejet') : $__t0);
}))))));
$ids = js_obj([]);
js_call(js_call($GLOBALS['BonsCommande_'], 'pending_'), 'forEach', new JsFn(function($__this, $l = null) use ($ids) {
js_set($ids, js_get($l, 'demande_id'), true);
}));
($total = js_add($total, js_len(js_call($GLOBALS['Object'], 'keys', $ids))));
}
return $total;
}), 'commandesATraiter_' => new JsFn(function($__this, $role = null) {
$cmds = js_call($GLOBALS['Db_'], 'all', 'Commandes');
$acheteur = js_seq($role, 'ACHAT');
$n = js_len(js_call($cmds, 'filter', new JsFn(function($__this, $c = null) use ($acheteur) {
return (js_truthy($acheteur) ? js_seq(js_get($c, 'statut'), 'VALIDEE') : js_seq(js_get($c, 'statut'), 'EN_ATTENTE'));
})));
if (js_seq($role, 'DAF')) {
return 0;
}
$enCours = js_call($cmds, 'filter', new JsFn(function($__this, $c = null) {
return js_seq(js_get($c, 'statut'), 'EN_COURS');
}));
if (!js_truthy(js_len($enCours))) {
return $n;
}
$bal = js_call($GLOBALS['Stock_'], 'balance', 'CENTRAL', '');
$lignesTous = js_call($GLOBALS['Db_'], 'all', 'Commandes_Lignes');
js_call($enCours, 'forEach', new JsFn(function($__this, $c = null) use ($lignesTous, $bal, &$n) {
$dejaExp = js_call($GLOBALS['Commandes_'], 'dejaExpedie_', js_get($c, 'commande_id'));
$prete = js_call(js_call($lignesTous, 'filter', new JsFn(function($__this, $l = null) use ($c) {
return (js_truthy($__t0 = js_seq(js_get($l, 'commande_id'), js_get($c, 'commande_id'))) ? js_gt(js_cf('Number', js_get($l, 'qte_validee')), 0) : $__t0);
})), 'some', new JsFn(function($__this, $l = null) use ($dejaExp, $bal) {
$reste = js_cf('round2_', js_sub(js_cf('Number', js_get($l, 'qte_validee')), (js_truthy($__t0 = js_get($dejaExp, js_get($l, 'produit_id'))) ? $__t0 : 0)));
return (js_truthy($__t1 = js_gt($reste, 0.001)) ? js_ge((js_truthy($__t2 = js_get($bal, js_get($l, 'produit_id'))) ? $__t2 : 0), $reste) : $__t1);
}));
if (js_truthy($prete)) {
($n++);
}
}));
return $n;
})]);
}];
