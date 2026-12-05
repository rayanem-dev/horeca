<?php
/** brand.php — identité de l'entreprise (nom, logo, couleurs) en JavaScript : script externe, la CSP interdit les scripts écrits dans la page. */
define('APP_ROOT', __DIR__);
header('Content-Type: application/javascript; charset=utf-8');
header('Cache-Control: no-cache');
header('X-Content-Type-Options: nosniff');
try {
    require __DIR__ . '/runtime/boot.php';
    $ms = Ms::active(); $c = strtolower(trim((string)($_GET['c'] ?? '')));
    if ($ms) { // multisite : l'identité visible avant connexion est celle du client indiqué dans l'adresse (?c=code), sinon neutre
        $ok = false; if ($c !== '' && ms_valid_code($c)) { [$st, $err] = Ms::enter($c); $ok = !$err; }
        if (!$ok) { Store::useTenant('', '_t__none_'); $c = ''; }
    }
    $b = js_cf('brandingJson_', js_obj(['pwa' => isset($_GET['pwa']) && $_GET['pwa'] !== '']));
    if ($ms && is_string($b) && $b !== '' && $b[0] === '{') $b = '{"ms":true,"c":' . json_encode($c) . ',' . substr($b, 1);
    if ($ms && $c === '' && defined('DEMO_INSTANCE') && DEMO_INSTANCE && is_string($b) && substr($b, -1) === '}' && Ms::client('demo')) $b = substr($b, 0, -1) . ',"demo":true}'; // la démonstration publique reste proposée avant toute saisie de code
    echo 'window.BRAND = ', is_string($b) ? $b : 'null', ';';
} catch (Throwable $e) {
    error_log('[horeca] brand ' . $e->getMessage());
    echo 'window.BRAND = null;';
}
