<?php
// Version PHP/MySQL du même scénario (base vierge → setup → démonstration → mêmes appels).
define('APP_ROOT', dirname(__DIR__));
require '/tmp/cfg_test.php';
require APP_ROOT . '/runtime/boot.php';
set_time_limit(900);
app_call('setup', []);
$salt = 'sel-admin';
js_call($GLOBALS['Db_'], 'update', 'Users', 'login', 'admin', js_obj(['salt' => $salt, 'password_hash' => js_call($GLOBALS['Auth_'], 'hash_', 'Admin@2026', $salt), 'must_change_pw' => false]));
app_call('demoData', []);
js_call($GLOBALS['Db_'], 'update', 'Entreprise', 'ent_id', 'ENT', js_obj(['raison_sociale' => 'HORECA Algérie SARL', 'raison_sociale_ar' => 'أوريكا الجزائر ش.ذ.م.م', 'adresse' => 'Centre ville In Amenas, Local 01 — W. Illizi', 'telephone' => '023 87 39 42', 'email' => 'contact@horeca-dz.example', 'rc' => '11/B/0602140 33/00', 'identifiant_fiscal' => '001133060005530', 'article_imposition' => '33060002470']));
$names = js_keys(js_get($GLOBALS['ACTIONS_'] ?? null, null) ?? $GLOBALS['ACTIONS_']);
$users = [['admin', 'Admin@2026'], ['demo.dop', 'Demo@2026'], ['demo.rb1', 'Demo@2026'], ['demo.daf', 'Demo@2026'], ['demo.chef1', 'Demo@2026']];
$re = '/(list|liste|summary|bootstrap|get|stock|pilotage|besoins|ecarts|etat|stats|signataires|refs|global|catalogue|jour|semaine|vue|fiche|detail|proposition|aAcheter|suivi|rapport|document|verifier|sante)/i';
$out = [];
$J = function ($v) { return json_decode(js_json($v)); };
foreach ($users as [$u, $pw]) {
    $r = app_call('apiLogin', [$u, $pw]);
    if (!js_truthy(js_get($r, 'ok'))) { $out["$u|login"] = $J($r); continue; }
    $d = js_get($r, 'data'); $menu = js_get($d, 'modules');
    $out["$u|login"] = ['ok' => true, 'menu' => array_map(function ($m) { return js_get($m, 'code'); }, $menu->a), 'user' => js_get(js_get($d, 'user'), 'role')];
    $tk = js_get($d, 'token');
    foreach ($names as $n) { if (!preg_match($re, $n)) continue; $out["$u|$n"] = $J(app_call('apiCall', [$tk, $n, new stdClass()])); }
    $out["$u|views"] = new stdClass();
    foreach ($menu->a as $m) { $c = js_get($m, 'code'); $v = app_call('apiView', [$tk, $c]); $out["$u|view|$c"] = js_truthy(js_get($v, 'ok')) ? ['ok' => true, 'len' => mb_strlen(js_get(js_get($v, 'data'), 'html')), 'can_edit' => js_get(js_get($v, 'data'), 'can_edit')] : $J($v); }
}
$counts = []; foreach (Store::appTables() as $t) $counts[$t] = Store::count($t);
file_put_contents('/tmp/parity_php.json', json_encode(['out' => $out, 'counts' => $counts], JSON_UNESCAPED_UNICODE));
echo "php ok ", count($out), "\n";
