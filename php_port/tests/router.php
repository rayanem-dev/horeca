<?php
// Routeur du serveur PHP intégré (tests locaux) : reproduit la règle de réécriture du .htaccess pour la route d'administration.
$p = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
if (preg_match('#^/jawla-admin/v1/(ping|clients|evaluation|licence)/?$#', $p, $m)) { $_GET['r'] = $m[1]; require dirname(__DIR__) . '/jawla-admin.php'; return true; }
return false;
