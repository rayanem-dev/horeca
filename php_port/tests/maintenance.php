<?php
define('APP_ROOT', dirname(__DIR__)); require APP_ROOT . '/config.php'; require APP_ROOT . '/runtime/boot.php'; set_time_limit(600);
$J = function ($v) { return json_decode(js_json($v), true); };
$salt = 's'; js_call($GLOBALS['Db_'], 'update', 'Users', 'login', 'admin', js_obj(['salt' => $salt, 'password_hash' => js_call($GLOBALS['Auth_'], 'hash_', 'Admin@2026', $salt), 'must_change_pw' => false]));
$r = $J(app_call('apiLogin', ['admin', 'Admin@2026'])); $tk = $r['data']['token'];
$call = function ($a, $p = []) use ($tk, $J) { return $J(app_call("apiCall", [$tk, $a, json_decode(json_encode($p) === "[]" ? "{}" : json_encode($p))])); };
$png = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==';
echo 'logo: ', json_encode($call('config.saveLogo', ['dataUrl' => $png])), "\n";
$r = $J(app_call('apiLogin', ['admin', 'Admin@2026'])); echo 'logo in context: ', substr($r['data']['branding']['logo'] ?? ($r['data']['logo'] ?? 'n/a'), 0, 40), "\n";
echo 'sante: ', json_encode($call('bdd.sante'))[0] === '{' ? substr(json_encode($call('bdd.sante')), 0, 160) : '', "\n";
$b = $call('bdd.backup', ['label' => 'test']); echo 'backup: ', json_encode($b), "\n";
echo 'list: ', substr(json_encode($call('bdd.listBackups')), 0, 200), "\n";
echo 'optimiser: ', substr(json_encode($call('bdd.optimiser', [])), 0, 200), "\n";
$cnt = Store::count('Commandes');
echo 'clear: ', substr(json_encode($call('bdd.clear', ['confirm' => 'VIDER'])), 0, 120), " | Commandes avant=$cnt apres=", Store::count('Commandes'), "\n";
echo 'restore: ', substr(json_encode($call('bdd.restore', ['confirm' => 'RESTAURER', 'file_id' => $b['data']['id']])), 0, 140), " | Commandes=", Store::count('Commandes'), "\n";
echo 'reinit: ', substr(json_encode($call('bdd.reinitialiser', ['confirm' => 'REINITIALISER TOUT', 'password' => 'Admin@2026'])), 0, 200), "\n";
echo 'users apres reinit=', Store::count('Users'), ' sites=', Store::count('Sites'), "\n";
