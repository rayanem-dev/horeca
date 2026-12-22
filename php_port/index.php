<?php
/** index.php — page de l'application (équivalent de doGet) : assemble Index_UI.html et branche google.script.run sur api.php. */
define('APP_ROOT', __DIR__);
header('Content-Type: text/html; charset=utf-8');
header('X-Content-Type-Options: nosniff');
try {
    require __DIR__ . '/runtime/boot.php';
    $page = js_read_view(__DIR__ . '/views/Index_UI.html.php');
    $inc = function ($m) { return js_read_view(__DIR__ . '/views/' . basename($m[1]) . '.html.php'); };
    $page = preg_replace_callback('/<\?!= include_\(\'([A-Za-z0-9_]+)\'\) \?>/', $inc, $page);
    $q = []; if (isset($_GET['pwa']) && $_GET['pwa'] !== '') $q[] = 'pwa=1'; if (isset($_GET['c']) && preg_match('/^[A-Za-z0-9_-]{2,20}$/', (string)$_GET['c'])) $q[] = 'c=' . strtolower($_GET['c']);
    if ($q) $page = str_replace('src="brand.php"', 'src="brand.php?' . implode('&amp;', $q) . '"', $page);
    $nom = htmlspecialchars(js_str($GLOBALS['PRODUIT_NOM_'] ?? 'Gestion'), ENT_QUOTES, 'UTF-8');
    $v = '23';
    $vf = @json_decode((string)@file_get_contents(__DIR__ . '/version.json'), true); if (is_array($vf) && isset($vf['version'])) $v = rawurlencode((string)$vf['version']);
    $head = '<title>' . $nom . '</title><meta name="viewport" content="width=device-width, initial-scale=1"><link rel="manifest" href="manifest.json"><link rel="icon" href="icon-192.png"><link rel="apple-touch-icon" href="apple-touch-icon.png"><meta name="theme-color" content="#1d4e5f"><link rel="stylesheet" href="themedynamique.css?v=' . $v . '">'
        . '<script src="assets/shim.js?v=' . $v . '"></script><script src="boutoninstaller.js?v=' . $v . '"></script><script src="themedynamique.js?v=' . $v . '"></script><script src="naim.js?v=' . $v . '"></script>';
    $page = preg_replace('/<head>/', '<head>' . $head, $page, 1);
    if (function_exists('ob_gzhandler')) ob_start('ob_gzhandler');
    echo $page;
} catch (Throwable $e) {
    error_log('[horeca] ' . $e->getMessage() . ' @' . basename($e->getFile()) . ':' . $e->getLine());
    http_response_code(500);
    echo '<!doctype html><meta charset="utf-8"><p style="font:16px sans-serif;padding:2rem">Application indisponible. Vérifiez config.php et lancez install.php.</p>';
}
