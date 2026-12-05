<?php
/**
 * jawla-admin.php — route d'administration en LECTURE SEULE pour la console jawladev.com/admin (serveur à serveur).
 *   GET /jawla-admin/v1/ping     → {"api":1,"app":"horeca","version":"…"}
 *   GET /jawla-admin/v1/clients  → liste des clients et licences (contrat figé : aucune autre donnée).
 * Signature HMAC-SHA256 avec la clé secrète JAWLA_ADMIN_KEY (variable d'environnement ou config.php générée depuis un secret), nonce à usage unique, 30 appels / minute.
 * Aucune écriture dans les données des clients ; ne touche ni à l'authentification de l'application ni au compte suprême.
 */
define('APP_ROOT', __DIR__);
header('Cache-Control: no-store'); header('Content-Type: application/json; charset=utf-8'); header('X-Content-Type-Options: nosniff');
$fin = function (int $code, $body = null, string $res = '') { http_response_code($code); if ($body !== null) echo json_encode($body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); if ($res !== '') $GLOBALS['__res'] = $res; exit; };
if (!is_file(APP_ROOT . '/config.php')) $fin(404);
require APP_ROOT . '/config.php';
require_once APP_ROOT . '/runtime/ms.php';
date_default_timezone_set(defined('APP_TZ') ? APP_TZ : 'Africa/Algiers');
$route = (string)($_GET['r'] ?? '');
$https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
register_shutdown_function(function () use (&$route) { // journal des appels (date, résultat ; jamais la clé)
    try { if (!Ms::exists()) return; $code = http_response_code(); Ms::q('INSERT INTO _ms_calls (at, ts, ip, route, result) VALUES (NOW(), ?, ?, ?, ?)', [time(), substr(hash('sha256', (string)($_SERVER['REMOTE_ADDR'] ?? '')), 0, 12), substr($route, 0, 20), $GLOBALS['__res'] ?? (string)$code]); } catch (Throwable $e) {}
});
if (!$https) $fin(403);
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'GET') $fin(405);
if (!in_array($route, ['ping', 'clients'], true)) $fin(404);
$cle = (string)(getenv('JAWLA_ADMIN_KEY') ?: (defined('JAWLA_ADMIN_KEY') ? JAWLA_ADMIN_KEY : ''));
if (strlen($cle) < 32) $fin(503, null, '503');
try {
    Ms::schema();
    // limite : 30 appels par minute
    if ((int)Ms::q('SELECT COUNT(*) FROM _ms_calls WHERE ts > ?', [time() - 60])->fetchColumn() >= 30) { header('Retry-After: 30'); $fin(429, null, '429'); }
    // authentification
    $t = (int)($_SERVER['HTTP_X_JD_TIME'] ?? 0); $n = (string)($_SERVER['HTTP_X_JD_NONCE'] ?? ''); $s = (string)($_SERVER['HTTP_X_JD_SIG'] ?? '');
    if (abs(time() - $t) > 120 || !preg_match('/^[a-f0-9]{16,64}$/', $n) || !preg_match('/^[a-f0-9]{64}$/', $s)) $fin(401, null, '401');
    $corps = (string)file_get_contents('php://input'); $chemin = parse_url((string)($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH);
    $attendu = hash_hmac('sha256', $_SERVER['REQUEST_METHOD'] . "\n" . $chemin . "\n" . $t . "\n" . $n . "\n" . hash('sha256', $corps), $cle);
    if (!hash_equals($attendu, $s)) $fin(401, null, '401');
    // anti-rejeu : un nonce ne sert qu'une fois (conservé 5 minutes)
    Ms::q('DELETE FROM _ms_nonces WHERE exp < ?', [time()]);
    try { Ms::q('INSERT INTO _ms_nonces (nonce, exp) VALUES (?, ?)', [$n, time() + 300]); } catch (PDOException $e) { $fin(401, null, '401'); }
    $ver = '0'; $vf = @json_decode((string)@file_get_contents(APP_ROOT . '/version.json'), true); if (is_array($vf) && isset($vf['version'])) $ver = (string)$vf['version'];
    if ($route === 'ping') $fin(200, ['api' => 1, 'app' => 'horeca', 'version' => $ver], 'ok');
    // liste des clients : uniquement les champs du contrat
    $today = date('Y-m-d'); $out = [];
    foreach (array_slice(Ms::clients(), 0, 2000) as $c) {
        $st = ms_state($c, $today); $s = Ms::stats($c);
        $debut = Ms::q('SELECT MIN(period_from) FROM _ms_payments WHERE code = ?', [$c['code']])->fetchColumn() ?: $c['created_at'];
        $mods = null; try { $pre = $c['db_name'] ? '' : $c['prefix']; $pdo = Ms::db(); if ($c['db_name']) $pdo = new PDO('mysql:host=' . DB_HOST . ';port=' . (defined('DB_PORT') ? DB_PORT : 3306) . ';dbname=' . $c['db_name'] . ';charset=utf8mb4', DB_USER, DB_PASS, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]); $mods = array_values($pdo->query('SELECT code FROM `' . $pre . "Modules` WHERE type = 'module' ORDER BY ordre+0")->fetchAll(PDO::FETCH_COLUMN)); } catch (Throwable $e) {}
        $lc = $s['derniere_connexion']; if ($lc && substr($lc, -1) !== 'Z') $lc .= 'Z';
        $out[] = ['id' => $c['code'], 'nom' => $c['nom'], 'contact_email' => $c['contact_email'] ?: null,
            'licence' => ['type' => $c['licence_type'], 'debut' => $debut ?: null, 'fin' => $st['fin'], 'statut' => $st['statut']],
            'utilisateurs' => $s['utilisateurs'], 'limite_utilisateurs' => $c['limite_utilisateurs'] !== null ? (int)$c['limite_utilisateurs'] : null,
            'modules' => $mods, 'cree' => $c['created_at'], 'derniere_connexion' => $lc ?: null];
    }
    $fin(200, ['api' => 1, 'app' => 'horeca', 'version' => $ver, 'generated' => gmdate('c'), 'clients' => $out], 'ok');
} catch (Throwable $e) { error_log('[horeca] jawla-admin ' . $e->getMessage()); $fin(500, null, '500'); }
