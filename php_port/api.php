<?php
/** api.php — porte d'entrée unique du navigateur (remplace google.script.run). Reçoit {fn, args}, renvoie le résultat en JSON. */
define('APP_ROOT', __DIR__);
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') { http_response_code(405); echo '{"__error":"Méthode non autorisée"}'; exit; }
$req = json_decode(file_get_contents('php://input'));
$ALLOWED = ['apiCall', 'apiLogin', 'apiLogout', 'apiView'];
if (!$req || !isset($req->fn) || !in_array($req->fn, $ALLOWED, true) || !isset($req->args) || !is_array($req->args)) { http_response_code(400); echo '{"__error":"Requête invalide"}'; exit; }
set_time_limit(120);
try {
    require __DIR__ . '/runtime/boot.php';
    // ── Multisite : le client est désigné par le code saisi à la connexion, puis porté par le jeton (« code.jeton ») ──
    $tenant = ''; $fail = null;
    if (Ms::active()) {
        $args = $req->args;
        if ($req->fn === 'apiLogin') { $tenant = strtolower(trim((string)($req->t ?? ''))); }
        elseif (isset($args[0]) && is_string($args[0]) && preg_match('/^([a-z0-9][a-z0-9_-]{1,19})\.([a-f0-9]{16,128})$/', $args[0], $m)) { $tenant = $m[1]; $args[0] = $m[2]; $req->args = $args; }
        if ($tenant === '' || !ms_valid_code($tenant)) { $fail = $req->fn === 'apiLogin' ? 'Saisissez le code de votre entreprise.' : 'Session expirée. Reconnectez-vous.'; Store::useTenant('', '_t__none_'); }
        else { [$st, $err] = Ms::enter($tenant); if ($err) { $fail = $err; $tenant = ''; Store::useTenant('', '_t__none_'); } }
        if ($fail) { echo json_encode(['ok' => false, 'error' => $fail], JSON_UNESCAPED_UNICODE); exit; }
    }
    // Les écritures sont sérialisées (un seul appel à la fois par client) : numérotation des documents et soldes sans doublon, comme le verrou de la version Google.
    $lockName = 'hm_' . substr(md5(DB_NAME . '|' . (Store::$db ?: '') . '|' . Store::pfx()), 0, 16);
    $locked = in_array($req->fn, ['apiCall', 'apiLogin'], true);
    if ($locked) Store::q('SELECT GET_LOCK(?, 30)', [$lockName])->fetchColumn();
    try { $res = app_call($req->fn, $req->args); $out = js_json($res); }
    finally { if ($locked) { try { Store::q('SELECT RELEASE_LOCK(?)', [$lockName])->fetchColumn(); } catch (Throwable $e) {} } }
    if (Store::$blocked) { echo json_encode(['ok' => false, 'error' => 'Licence en lecture seule : modification impossible. Contactez votre fournisseur pour la renouveler.'], JSON_UNESCAPED_UNICODE); exit; }
    if ($tenant !== '' && is_string($out)) $out = preg_replace('/^(\{"ok":true,"data":\{"token":")([a-f0-9]+)"/', '$1' . $tenant . '.$2"', $out, 1); // le jeton porte le code du client
    echo $out === null ? 'null' : $out;
} catch (Throwable $e) {
    error_log('[horeca] ' . $e->getMessage() . ' @' . basename($e->getFile()) . ':' . $e->getLine());
    http_response_code(500);
    echo json_encode(['__error' => 'Erreur serveur. Réessayez ou contactez l\'administrateur.'], JSON_UNESCAPED_UNICODE);
}
