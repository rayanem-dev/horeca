<?php
// Remise à zéro de la démonstration en un clic (identifiant demo / mot de passe demo).
// À planifier chaque nuit en ligne de commande, par exemple :  0 3 * * * php /chemin/vers/gestion/demo_reset.php
// Ne fait rien si l'installation n'a pas été chargée en mode démonstration (repère DEMO_ONECLICK absent).
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
define('APP_ROOT', __DIR__);
require APP_ROOT . '/config.php';
require APP_ROOT . '/runtime/boot.php';
set_time_limit(600);
app_call('demoNuit_', []);
echo date('c'), " démonstration remise à zéro\n";
