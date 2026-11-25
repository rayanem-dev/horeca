<?php
/** brand.php — identité de l'entreprise (nom, logo, couleurs) en JavaScript : script externe, la CSP interdit les scripts écrits dans la page. */
define('APP_ROOT', __DIR__);
header('Content-Type: application/javascript; charset=utf-8');
header('Cache-Control: no-cache');
header('X-Content-Type-Options: nosniff');
try {
    require __DIR__ . '/runtime/boot.php';
    $b = js_cf('brandingJson_', js_obj(['pwa' => isset($_GET['pwa']) && $_GET['pwa'] !== '']));
    echo 'window.BRAND = ', is_string($b) ? $b : 'null', ';';
} catch (Throwable $e) {
    error_log('[horeca] brand ' . $e->getMessage());
    echo 'window.BRAND = null;';
}
