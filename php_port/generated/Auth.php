<?php
// Fichier généré à partir de Auth.gs par outils/php_transpile.cjs — ne pas modifier à la main.
return ['decl' => function () {
$GLOBALS['errorResult_'] = new JsFn(function($__this, $e = null) {
if (js_instanceof($e, 'UserError_')) {
return js_obj(['ok' => false, 'error' => js_get($e, 'message')]);
}
js_call($GLOBALS['console'], 'error', (js_truthy($__t0 = (js_truthy($__t1 = $e) ? js_get($e, 'stack') : $__t1)) ? $__t0 : $e));
return js_obj(['ok' => false, 'error' => 'Erreur serveur. Réessayez ou contactez l\'administrateur.']);
});
$GLOBALS['apiLogin'] = new JsFn(function($__this, $login = null, $password = null) {
try {
($login = js_call(js_cf('str_', $login), 'toLowerCase'));
($password = js_cf('String', (js_truthy($__t0 = $password) ? $__t0 : '')));
$c = js_call($GLOBALS['CacheService'], 'getScriptCache');
$fk = js_add('F:', js_call($login, 'slice', 0, 60));
$fails = js_cf('Number', (js_truthy($__t1 = js_call($c, 'get', $fk)) ? $__t1 : 0));
if (js_ge($fails, js_get($GLOBALS['AUTH_'], 'MAX_FAILS'))) {
return js_obj(['ok' => false, 'error' => 'Trop de tentatives. Réessayez dans 15 minutes.']);
}
$u = (js_truthy($login) ? js_call($GLOBALS['Db_'], 'find', 'Users', new JsFn(function($__this, $x = null) use (&$login) {
return js_seq(js_call(js_cf('String', js_get($x, 'login')), 'toLowerCase'), $login);
})) : null);
$ok = (js_truthy($__t2 = (js_truthy($__t3 = $u) ? js_cf('toBool_', js_get($u, 'actif')) : $__t3)) ? js_call($GLOBALS['Auth_'], 'same_', js_call($GLOBALS['Auth_'], 'hash_', $password, js_get($u, 'salt')), js_get($u, 'password_hash')) : $__t2);
if (!js_truthy($ok)) {
js_call($c, 'put', $fk, js_cf('String', js_add($fails, 1)), js_get($GLOBALS['AUTH_'], 'LOCK_SEC'));
js_call($GLOBALS['Utilities'], 'sleep', 300);
return js_obj(['ok' => false, 'error' => 'Identifiant ou mot de passe incorrect.']);
}
js_call($c, 'remove', $fk);
$created = js_call($GLOBALS['Auth_'], 'create_', $u);
js_call($GLOBALS['Db_'], 'update', 'Users', 'user_id', js_get($u, 'user_id'), js_obj(['last_login' => js_cf('now_')]));
js_cf('audit_', js_get($created, 'session'), 'LOGIN', 'Users', js_get($u, 'user_id'));
return js_obj(['ok' => true, 'data' => js_call($GLOBALS['Object'], 'assign', js_obj(['token' => js_get($created, 'token')]), js_call($GLOBALS['Auth_'], 'context_', js_get($created, 'session')))]);
} catch (\Throwable $__ex) {
$e = js_err($__ex);
return js_cf('errorResult_', $e);
}
});
$GLOBALS['apiLogout'] = new JsFn(function($__this, $token = null) {
try {
if (js_truthy($token)) {
js_call(js_call($GLOBALS['CacheService'], 'getScriptCache'), 'remove', js_add('S:', $token));
}
} catch (\Throwable $__ex) {
$e = js_err($__ex);

}
return js_obj(['ok' => true]);
});
}, 'run' => function () {
$GLOBALS['AUTH_'] = js_obj(['TTL' => 21600, 'MAX_FAILS' => 5, 'LOCK_SEC' => 900, 'ROUNDS' => 100]);
$GLOBALS['Auth_'] = js_obj(['cache_' => new JsFn(function($__this) {
return js_call($GLOBALS['CacheService'], 'getScriptCache');
}), 'pepper_' => new JsFn(function($__this) {
$p = js_call(js_call($GLOBALS['PropertiesService'], 'getScriptProperties'), 'getProperty', 'PEPPER');
if (!js_truthy($p)) {
js_cf('fail_', 'Application non initialisée : exécutez setup().');
}
return $p;
}), 'hex_' => new JsFn(function($__this, $bytes = null) {
return js_call(js_call($bytes, 'map', new JsFn(function($__this, $b = null) {
return js_call(js_add('0', js_call((js_lt($b, 0) ? js_add($b, 256) : $b), 'toString', 16)), 'slice', (-2));
})), 'join', '');
}), 'hash_' => new JsFn(function($__this, $pw = null, $salt = null) {
$key = js_call($__this, 'pepper_');
$h = js_add(js_add($salt, ':'), $pw);
for ($i = 0; js_lt($i, js_get($GLOBALS['AUTH_'], 'ROUNDS')); ($i++)) {
($h = js_call($__this, 'hex_', js_call($GLOBALS['Utilities'], 'computeHmacSha256Signature', js_add($h, $salt), $key)));
}
return $h;
}), 'same_' => new JsFn(function($__this, $a = null, $b = null) {
($a = js_cf('String', $a));
($b = js_cf('String', $b));
if (!js_seq(js_len($a), js_len($b))) {
return false;
}
$d = 0;
for ($i = 0; js_lt($i, js_len($a)); ($i++)) {
($d = js_bor($d, js_xor(js_call($a, 'charCodeAt', $i), js_call($b, 'charCodeAt', $i))));
}
return js_seq($d, 0);
}), 'build_' => new JsFn(function($__this, $u = null) {
$perms = js_obj([]);
js_call(js_call(js_call($GLOBALS['Db_'], 'all', 'Permissions'), 'filter', new JsFn(function($__this, $p = null) use ($u) {
return js_seq(js_get($p, 'user_id'), js_get($u, 'user_id'));
})), 'forEach', new JsFn(function($__this, $p = null) use ($perms) {
js_set($perms, js_get($p, 'module_code'), js_obj(['view' => js_cf('toBool_', js_get($p, 'can_view')), 'edit' => js_cf('toBool_', js_get($p, 'can_edit'))]));
}));
$sites = (js_ge(js_call($GLOBALS['SITE_ROLES_'], 'indexOf', js_get($u, 'role')), 0) ? js_call(js_call(js_call($GLOBALS['Db_'], 'all', 'User_Sites'), 'filter', new JsFn(function($__this, $x = null) use ($u) {
return js_seq(js_get($x, 'user_id'), js_get($u, 'user_id'));
})), 'map', new JsFn(function($__this, $x = null) {
return js_get($x, 'site_id');
})) : null);
return js_obj(['user_id' => js_get($u, 'user_id'), 'login' => js_get($u, 'login'), 'nom' => js_get($u, 'nom'), 'prenom' => js_get($u, 'prenom'), 'role' => js_get($u, 'role'), 'perms' => $perms, 'sites' => $sites, 'mustChange' => js_cf('toBool_', js_get($u, 'must_change_pw')), 'built' => js_call($GLOBALS['Date'], 'now')]);
}), 'create_' => new JsFn(function($__this, $u = null) {
$token = js_call(js_add(js_call($GLOBALS['Utilities'], 'getUuid'), js_call($GLOBALS['Utilities'], 'getUuid')), 'replace', js_regex('-', 'g'), '');
$s = js_call($__this, 'build_', $u);
js_set($s, 'issued', js_call($GLOBALS['Date'], 'now'));
js_call(js_call($__this, 'cache_'), 'put', js_add('S:', $token), js_call($GLOBALS['JSON'], 'stringify', $s), js_get($GLOBALS['AUTH_'], 'TTL'));
return js_obj(['token' => $token, 'session' => $s]);
}), 'session_' => new JsFn(function($__this, $token = null) {
if (((!js_truthy($token) || !js_seq(js_typeof($token), 'string')) || js_lt(js_len($token), 40))) {
return null;
}
$c = js_call($__this, 'cache_');
$raw = js_call($c, 'get', js_add('S:', $token));
if (!js_truthy($raw)) {
return null;
}
$s = js_call($GLOBALS['JSON'], 'parse', $raw);
$rev = js_call($c, 'get', js_add('R:', js_get($s, 'user_id')));
if (js_truthy($rev)) {
$r = js_call($GLOBALS['JSON'], 'parse', $rev);
if (js_gt(js_get($r, 'k'), js_get($s, 'issued'))) {
js_call($c, 'remove', js_add('S:', $token));
return null;
}
if (js_gt(js_get($r, 't'), js_get($s, 'built'))) {
$u = js_call($GLOBALS['Db_'], 'find', 'Users', new JsFn(function($__this, $x = null) use (&$s) {
return js_seq(js_get($x, 'user_id'), js_get($s, 'user_id'));
}));
if ((!js_truthy($u) || !js_truthy(js_cf('toBool_', js_get($u, 'actif'))))) {
js_call($c, 'remove', js_add('S:', $token));
return null;
}
$n = js_call($__this, 'build_', $u);
js_set($n, 'issued', js_get($s, 'issued'));
($s = $n);
js_call($c, 'put', js_add('S:', $token), js_call($GLOBALS['JSON'], 'stringify', $s), js_call($GLOBALS['Math'], 'max', 60, js_sub(js_get($GLOBALS['AUTH_'], 'TTL'), js_call($GLOBALS['Math'], 'floor', js_div(js_sub(js_call($GLOBALS['Date'], 'now'), js_get($s, 'issued')), 1000)))));
}
}
return $s;
}), 'revoke_' => new JsFn(function($__this, $uid = null, $kill = null) {
$c = js_call($__this, 'cache_');
$prev = js_call($c, 'get', js_add('R:', $uid));
$p = (js_truthy($prev) ? js_call($GLOBALS['JSON'], 'parse', $prev) : js_obj(['k' => 0]));
js_call($c, 'put', js_add('R:', $uid), js_call($GLOBALS['JSON'], 'stringify', js_obj(['t' => js_call($GLOBALS['Date'], 'now'), 'k' => (js_truthy($kill) ? js_call($GLOBALS['Date'], 'now') : js_get($p, 'k'))])), js_get($GLOBALS['AUTH_'], 'TTL'));
}), 'can_' => new JsFn(function($__this, $s = null, $code = null, $level = null) {
if (js_seq(js_get($s, 'role'), 'ADMIN')) {
return true;
}
if ((js_seq($code, 'AIDE') || js_seq($code, 'ACCUEIL'))) {
return !js_seq($level, 'edit');
}
$p = js_get(js_get($s, 'perms'), $code);
return (js_truthy($__t0 = !!js_truthy($p)) ? (js_seq($level, 'edit') ? js_get($p, 'edit') : js_get($p, 'view')) : $__t0);
}), 'assertSite_' => new JsFn(function($__this, $s = null, $siteId = null) {
if ((js_truthy(js_get($s, 'sites')) && js_lt(js_call(js_get($s, 'sites'), 'indexOf', $siteId), 0))) {
js_cf('fail_', 'Accès refusé à ce site.');
}
}), 'visibleSites_' => new JsFn(function($__this, $s = null) {
return js_call(js_call($GLOBALS['Db_'], 'all', 'Sites'), 'filter', new JsFn(function($__this, $x = null) use ($s) {
return (js_truthy($__t0 = !js_truthy(js_get($s, 'sites'))) ? $__t0 : js_ge(js_call(js_get($s, 'sites'), 'indexOf', js_get($x, 'site_id')), 0));
}));
}), 'logo_' => new JsFn(function($__this, $ent = null) {
if (!js_truthy(js_get($ent, 'logo_file_id'))) {
return '';
}
try {
$b = js_call(js_call($GLOBALS['DriveApp'], 'getFileById', js_get($ent, 'logo_file_id')), 'getBlob');
return js_add(js_add(js_add('data:', js_call($b, 'getContentType')), ';base64,'), js_call($GLOBALS['Utilities'], 'base64Encode', js_call($b, 'getBytes')));
} catch (\Throwable $__ex) {
$e = js_err($__ex);
return '';
}
}), 'context_' => new JsFn(function($__this, $s = null) {
$self = $__this;
$ent = (js_truthy($__t0 = js_get(js_call($GLOBALS['Db_'], 'all', 'Entreprise'), 0)) ? $__t0 : js_obj([]));
$base = js_obj(['assistant' => (js_truthy($__t1 = !js_truthy(js_get($s, 'mustChange'))) ? js_call($GLOBALS['Assistant_'], 'afficher_', $s) : $__t1), 'mustChange' => js_get($s, 'mustChange'), 'user' => js_obj(['user_id' => js_get($s, 'user_id'), 'nom' => js_get($s, 'nom'), 'prenom' => js_get($s, 'prenom'), 'login' => js_get($s, 'login'), 'role' => js_get($s, 'role'), 'role_label' => js_get($GLOBALS['ROLES_'], js_get($s, 'role')), 'site_restreint' => !!js_truthy(js_get($s, 'sites'))])]);
if (js_truthy(js_get($s, 'mustChange'))) {
return $base;
}
$mods = js_call(js_cf('modulesSorted_'), 'filter', new JsFn(function($__this, $m = null) use ($self, $s) {
return (js_truthy($__t0 = js_call($self, 'can_', $s, js_get($m, 'code'), 'view')) ? (js_truthy($__t1 = js_seq(js_get($s, 'role'), 'ADMIN')) ? $__t1 : !js_truthy(js_cf('toBool_', js_get($m, 'admin_only')))) : $__t0);
}));
return js_call($GLOBALS['Object'], 'assign', $base, js_obj(['modules' => js_call($mods, 'map', new JsFn(function($__this, $m = null) use ($mods, $s) {
return js_obj(['code' => js_get($m, 'code'), 'libelle' => js_get($m, 'libelle'), 'type' => js_get($m, 'type'), 'groupe' => js_get($m, 'groupe'), 'hidden' => !!js_truthy(js_cf('menuMasque_', js_get($m, 'code'), $mods, $s))]);
})), 'sites' => js_call(js_call(js_call($__this, 'visibleSites_', $s), 'filter', new JsFn(function($__this, $x = null) {
return js_cf('toBool_', js_get($x, 'actif'));
})), 'map', new JsFn(function($__this, $x = null) {
return js_obj(['site_id' => js_get($x, 'site_id'), 'code' => js_get($x, 'code'), 'nom' => js_get($x, 'nom'), 'objectif_prj' => js_get($x, 'objectif_prj'), 'client_nom' => (js_truthy($__t0 = (js_truthy($__t1 = js_call($GLOBALS['Clients_'], 'label_', js_get($x, 'site_id'))) ? $__t1 : js_get($x, 'client_nom'))) ? $__t0 : ''), 'clients' => js_call(js_call($GLOBALS['Clients_'], 'forSite_', js_get($x, 'site_id')), 'map', new JsFn(function($__this, $c = null) {
return js_get($c, 'nom');
}))]);
})), 'entreprise' => js_obj(['raison_sociale' => (js_truthy($__t2 = js_get($ent, 'raison_sociale')) ? $__t2 : ''), 'raison_sociale_ar' => (js_truthy($__t3 = js_get($ent, 'raison_sociale_ar')) ? $__t3 : ''), 'devise' => (js_truthy($__t4 = js_get($ent, 'devise')) ? $__t4 : 'DZD'), 'adresse' => (js_truthy($__t5 = js_get($ent, 'adresse')) ? $__t5 : ''), 'telephone' => (js_truthy($__t6 = js_get($ent, 'telephone')) ? $__t6 : ''), 'fax' => (js_truthy($__t7 = js_get($ent, 'fax')) ? $__t7 : ''), 'mobile' => (js_truthy($__t8 = js_get($ent, 'mobile')) ? $__t8 : ''), 'email' => (js_truthy($__t9 = js_get($ent, 'email')) ? $__t9 : ''), 'identifiant_fiscal' => (js_truthy($__t10 = js_get($ent, 'identifiant_fiscal')) ? $__t10 : ''), 'rc' => (js_truthy($__t11 = js_get($ent, 'rc')) ? $__t11 : ''), 'article_imposition' => (js_truthy($__t12 = js_get($ent, 'article_imposition')) ? $__t12 : ''), 'entete_document' => (js_truthy($__t13 = js_get($ent, 'entete_document')) ? $__t13 : '')]), 'logo' => js_call($__this, 'logo_', $ent)]));
}), 'changePassword' => new JsFn(function($__this, $s = null, $p = null) {
$u = js_call($GLOBALS['Db_'], 'find', 'Users', new JsFn(function($__this, $x = null) use ($s) {
return js_seq(js_get($x, 'user_id'), js_get($s, 'user_id'));
}));
if ((!js_truthy($u) || !js_truthy(js_call($__this, 'same_', js_call($__this, 'hash_', js_cf('String', (js_truthy($__t0 = js_get($p, 'old')) ? $__t0 : '')), js_get($u, 'salt')), js_get($u, 'password_hash'))))) {
js_cf('fail_', 'Mot de passe actuel incorrect.');
}
$np = js_cf('String', (js_truthy($__t1 = js_get($p, 'new')) ? $__t1 : ''));
js_cf('checkPassword_', $np);
if (js_seq($np, js_cf('String', js_get($p, 'old')))) {
js_cf('fail_', 'Le nouveau mot de passe doit être différent de l\'ancien.');
}
$salt = js_call($GLOBALS['Utilities'], 'getUuid');
js_call($GLOBALS['Db_'], 'update', 'Users', 'user_id', js_get($u, 'user_id'), js_obj(['salt' => $salt, 'password_hash' => js_call($__this, 'hash_', $np, $salt), 'must_change_pw' => false]));
js_call($__this, 'revoke_', js_get($u, 'user_id'), true);
$fresh = js_call($GLOBALS['Db_'], 'find', 'Users', new JsFn(function($__this, $x = null) use ($u) {
return js_seq(js_get($x, 'user_id'), js_get($u, 'user_id'));
}));
$created = js_call($__this, 'create_', $fresh);
js_cf('audit_', js_get($created, 'session'), 'CHANGE_PASSWORD', 'Users', js_get($u, 'user_id'));
return js_call($GLOBALS['Object'], 'assign', js_obj(['token' => js_get($created, 'token')]), js_call($__this, 'context_', js_get($created, 'session')));
})]);
}];
