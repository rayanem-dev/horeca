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
    // Les écritures sont sérialisées (un seul appel à la fois) : numérotation des documents et soldes sans doublon, comme le verrou de la version Google.
    $lockName = 'hm_' . substr(md5(DB_NAME . (defined('DB_PREFIX') ? DB_PREFIX : '')), 0, 16);
    $locked = in_array($req->fn, ['apiCall', 'apiLogin'], true);
    if ($locked) Store::q('SELECT GET_LOCK(?, 30)', [$lockName])->fetchColumn();
    try { $res = app_call($req->fn, $req->args); $out = js_json($res); }
    finally { if ($locked) { try { Store::q('SELECT RELEASE_LOCK(?)', [$lockName])->fetchColumn(); } catch (Throwable $e) {} } }
    echo $out === null ? 'null' : $out;
} catch (Throwable $e) {
    error_log('[horeca] ' . $e->getMessage() . ' @' . basename($e->getFile()) . ':' . $e->getLine());
    http_response_code(500);
    echo json_encode(['__error' => 'Erreur serveur. Réessayez ou contactez l\'administrateur.'], JSON_UNESCAPED_UNICODE);
}
