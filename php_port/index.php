<?php
/** index.php — page de l'application (équivalent de doGet) : assemble Index_UI.html et branche google.script.run sur api.php. */
define('APP_ROOT', __DIR__);
header('Content-Type: text/html; charset=utf-8');
header('X-Content-Type-Options: nosniff');
try {
    require __DIR__ . '/runtime/boot.php';
    $brandJson = js_cf('brandingJson_', js_obj(['pwa' => isset($_GET['pwa']) && $_GET['pwa'] !== '']));
    $page = js_read_view(__DIR__ . '/views/Index_UI.html.php');
    $inc = function ($m) { return js_read_view(__DIR__ . '/views/' . basename($m[1]) . '.html.php'); };
    $page = preg_replace_callback('/<\?!= include_\(\'([A-Za-z_]+)\'\) \?>/', $inc, $page);
    $page = str_replace('<?!= brand ?>', is_string($brandJson) ? $brandJson : 'null', $page);
    $nom = htmlspecialchars(js_str($GLOBALS['PRODUIT_NOM_'] ?? 'Gestion'), ENT_QUOTES, 'UTF-8');
    $shim = '<title>' . $nom . '</title><meta name="viewport" content="width=device-width, initial-scale=1">'
        . '<script>window.google={script:{run:(function mk(ok,ko){return new Proxy({},{get:function(t,k){'
        . 'if(k==="withSuccessHandler")return function(f){return mk(f,ko)};if(k==="withFailureHandler")return function(f){return mk(ok,f)};'
        . 'return function(){var a=[].slice.call(arguments);fetch("api.php",{method:"POST",headers:{"Content-Type":"application/json"},body:JSON.stringify({fn:k,args:a})})'
        . '.then(function(r){return r.json().then(function(j){return{s:r.status,j:j}})})'
        . '.then(function(x){if(x.j&&x.j.__error){ko&&ko({message:x.j.__error})}else{ok&&ok(x.j)}})'
        . '.catch(function(e){ko&&ko({message:"Erreur réseau"})})}}})})()}};</script>';
    $page = preg_replace('/<head>/', '<head><link rel="manifest" href="manifest.json"><link rel="icon" href="icon-192.png">' . $shim, $page, 1);
    if (function_exists('ob_gzhandler')) ob_start('ob_gzhandler');
    echo $page;
} catch (Throwable $e) {
    error_log('[horeca] ' . $e->getMessage() . ' @' . basename($e->getFile()) . ':' . $e->getLine());
    http_response_code(500);
    echo '<!doctype html><meta charset="utf-8"><p style="font:16px sans-serif;padding:2rem">Application indisponible. Vérifiez config.php et lancez install.php.</p>';
}
