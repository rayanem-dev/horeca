<?php
/** boot.php — charge la configuration, le noyau JavaScript→PHP, la couche MySQL puis le code métier généré. */
@ini_set('display_errors', '0'); @ini_set('log_errors', '1');
if (!defined('APP_ROOT')) define('APP_ROOT', dirname(__DIR__));
if (!defined('DB_HOST')) {
    $cfg = APP_ROOT . '/config.php';
    if (!is_file($cfg)) { http_response_code(500); header('Content-Type: text/plain; charset=utf-8'); exit("Fichier config.php introuvable : copiez config.php.sample en config.php et renseignez la base de données.\n"); }
    require $cfg;
}
if (!defined('APP_TZ')) define('APP_TZ', 'Africa/Algiers');
if (!defined('APP_STORAGE')) define('APP_STORAGE', APP_ROOT . '/storage');
if (!is_dir(APP_STORAGE)) @mkdir(APP_STORAGE, 0775, true);
@ini_set('memory_limit', '512M');
date_default_timezone_set(APP_TZ);

require_once __DIR__ . '/js.php';
require_once __DIR__ . '/builtins.php';
require_once __DIR__ . '/store.php';
require_once __DIR__ . '/ms.php';
js_install_builtins();
js_install_store();
require_once __DIR__ . '/sauvegardes_hote.php'; js_install_sauvegardes();

(function () {
    $order = require APP_ROOT . '/generated/_order.php';
    $units = [];
    foreach ($order as $f) $units[] = require APP_ROOT . '/generated/' . $f;
    foreach ($units as $u) $u['decl']();
    foreach ($units as $u) $u['run']();
})();

/** Appelle une fonction publique du code métier (apiCall, apiLogin…) avec des arguments décodés de JSON. */
function app_call($fn, $args) {
    $f = $GLOBALS[$fn] ?? null;
    if (!($f instanceof JsFn)) throw new Exception('Fonction inconnue : ' . $fn);
    return $f->call(null, array_map('js_from_php', $args));
}
