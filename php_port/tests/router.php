<?php
// Routeur du serveur PHP intégré (tests locaux) : reproduit la règle de réécriture du .htaccess pour la route d'administration.
$p = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
if (preg_match('#^/jawla-admin/v1/(ping|clients|evaluation|licence|sauvegardes|sauvegarde|restauration)/?$#', $p, $m)) { $_GET['r'] = $m[1]; require dirname(__DIR__) . '/jawla-admin.php'; return true; }
if (preg_match('#^/jawla-admin/v1/sauvegardes/(S\d{14}[a-f0-9]{8})/fichier/?$#', $p, $m)) { $_GET['r'] = 'fichier'; $_GET['id'] = $m[1]; require dirname(__DIR__) . '/jawla-admin.php'; return true; }
if (preg_match('#^/jawla-admin/v1/telechargement/([a-f0-9]{32})/?$#', $p, $m)) { $_GET['r'] = 'telechargement'; $_GET['j'] = $m[1]; require dirname(__DIR__) . '/jawla-admin.php'; return true; }
if ($p === '/themedynamique.json') { require dirname(__DIR__) . '/themedynamique.php'; return true; }
return false;
