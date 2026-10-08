<?php
/** install.php — installation et maintenance (création des tables, compte admin, démonstration). Protégé par INSTALL_KEY de config.php. */
define('APP_ROOT', __DIR__);
header('Content-Type: text/html; charset=utf-8');
header('X-Robots-Tag: noindex');
$h = function ($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); };
$msgs = []; $log = []; $ok = true;
$cfg = __DIR__ . '/config.php';
echo '<!doctype html><html lang="fr"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Installation</title>
<style>body{font:15px/1.5 system-ui,Segoe UI,Arial,sans-serif;max-width:760px;margin:2rem auto;padding:0 1rem;color:#16202b}h1{color:#1d4e5f}.ok{color:#14803c}.ko{color:#b42318}pre{background:#f3f6f8;padding:.8rem;border-radius:8px;white-space:pre-wrap}button,input{font:inherit;padding:.55rem .9rem;border-radius:8px;border:1px solid #9fb0bd}button{background:#1d4e5f;color:#fff;border-color:#1d4e5f;cursor:pointer;margin:.2rem 0}.sec{background:#fff;border:1px solid #d9e0e7;border-radius:12px;padding:1rem;margin:1rem 0}</style><body><h1>Installation de l\'application</h1>';

// 1) Vérifications de l'environnement
$checks = [
    ['PHP 8.0 ou supérieur (' . PHP_VERSION . ')', version_compare(PHP_VERSION, '8.0.0', '>=')],
    ['Extension pdo_mysql', extension_loaded('pdo_mysql')],
    ['Extension mbstring', extension_loaded('mbstring')],
    ['Extension json', extension_loaded('json')],
    ['Fichier config.php présent', is_file($cfg)],
    ['Dossier storage/ inscriptible', (is_dir(__DIR__ . '/storage') || @mkdir(__DIR__ . '/storage', 0775, true)) && is_writable(__DIR__ . '/storage')],
];
echo '<div class="sec"><b>Vérifications</b><ul>';
foreach ($checks as $c) { echo '<li class="' . ($c[1] ? 'ok' : 'ko') . '">' . ($c[1] ? '✔ ' : '✘ ') . $h($c[0]) . '</li>'; if (!$c[1]) $ok = false; }
echo '</ul></div>';
if (!$ok) { echo '<p class="ko">Corrigez les points en rouge, puis rechargez cette page.</p></body></html>'; exit; }

require $cfg;
$strong = defined('INSTALL_KEY') && strlen((string)INSTALL_KEY) >= 12 && !in_array((string)INSTALL_KEY, ['changez-cette-cle', 'changez-cette-cle-secrete'], true);
$lock = (defined('APP_STORAGE') ? APP_STORAGE : __DIR__ . '/storage') . '/installed.lock';
if (!$strong) { echo '<p class="ko">✘ Choisissez une INSTALL_KEY de 12 caractères minimum dans config.php (la valeur d\'exemple est refusée).</p></body></html>'; exit; }
if (is_file($lock)) { echo '<p class="ok">✔ Installation terminée. Par sécurité cette page est verrouillée : supprimez le fichier storage/installed.lock pour la réactiver, ou supprimez install.php.</p></body></html>'; exit; }
$keyOk = isset($_POST['key']) && hash_equals((string)INSTALL_KEY, (string)$_POST['key']);
if (isset($_POST['key']) && !$keyOk) sleep(2);
$act = $_POST['act'] ?? '';
if ($act !== '' && !$keyOk) { echo '<p class="ko">Clé d\'installation incorrecte (INSTALL_KEY dans config.php).</p>'; $act = ''; }

// 2) Connexion à la base
try {
    $dsn = 'mysql:host=' . DB_HOST . ';port=' . (defined('DB_PORT') ? DB_PORT : 3306) . ';dbname=' . DB_NAME . ';charset=utf8mb4';
    new PDO($dsn, DB_USER, DB_PASS, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    echo '<p class="ok">✔ Connexion à la base « ' . $h(DB_NAME) . ' » réussie.</p>';
} catch (Throwable $e) { echo '<p class="ko">✘ Connexion à la base impossible : ' . $h($e->getMessage()) . '</p><p>Vérifiez DB_HOST, DB_NAME, DB_USER et DB_PASS dans config.php.</p></body></html>'; exit; }

// 3) Actions
if ($act !== '') {
    set_time_limit(600);
    try {
        require __DIR__ . '/runtime/boot.php';
        if ($act === 'install') { app_call('setup', []); }
        elseif ($act === 'demo') { app_call('setup', []); app_call('demoData', []); }
        elseif ($act === 'demo_clear') { app_call('demoClear', []); }
        elseif ($act === 'admin_pw') { app_call('resetAdminPassword', []); }
        $log = $GLOBALS['__LOG'];
        if ($act === 'install' || $act === 'demo') @file_put_contents($lock, date('c'));
        echo '<div class="sec"><b class="ok">✔ Opération terminée.</b>';
        if ($log) echo '<pre>' . $h(implode("\n", $log)) . '</pre><p><b>Notez ce mot de passe maintenant :</b> il n\'est affiché qu\'une fois.</p>';
        echo '<p><a href="index.php">Ouvrir l\'application →</a></p></div>';
    } catch (Throwable $e) {
        echo '<div class="sec ko"><b>✘ Erreur :</b> ' . $h($e instanceof JsThrow ? js_str($e->v) : $e->getMessage()) . '</div>';
    }
}

// 4) Formulaire
echo '<form method="post" class="sec"><p><b>Clé d\'installation</b> (INSTALL_KEY de config.php)</p><p><input type="password" name="key" required style="width:100%" autocomplete="off"></p>
<p><button name="act" value="install">1. Installer (créer les tables et le compte admin)</button><br><small>Sans risque si les tables existent déjà : seules les parties manquantes sont ajoutées.</small></p>
<p><button name="act" value="demo">2. Charger la démonstration complète (facultatif)</button> <button name="act" value="demo_clear">Effacer la démonstration</button></p>
<p><button name="act" value="admin_pw">Réinitialiser le mot de passe du compte admin</button></p></form>
<p><small>Après l\'installation, supprimez ou renommez install.php, ou gardez INSTALL_KEY secrète.</small></p></body></html>';
