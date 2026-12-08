<?php
// Démonstration en un clic (identifiant demo / mot de passe demo) : (ré)installe puis remet à zéro les données fictives.
// Uniquement sur l'instance de démonstration (config.php : define('DEMO_INSTANCE', true)).
// Appel : en ligne de commande (cron), ou en POST avec le champ key = INSTALL_KEY (workflow GitHub Actions « demo-nuit »).
define('APP_ROOT', __DIR__);
header('X-Robots-Tag: noindex'); header('Content-Type: text/plain; charset=utf-8');
if (!is_file(APP_ROOT . '/config.php')) { http_response_code(404); exit; }
require APP_ROOT . '/config.php';
$cli = PHP_SAPI === 'cli';
if (!$cli) {
    $k = $_POST['key'] ?? '';
    if (!defined('INSTALL_KEY') || strlen((string)INSTALL_KEY) < 12 || !is_string($k) || !hash_equals((string)INSTALL_KEY, $k)) { sleep(2); http_response_code(404); exit; }
}
if (!defined('DEMO_INSTANCE') || !DEMO_INSTANCE) { http_response_code(403); echo "Instance non démo\n"; exit; }
set_time_limit(900);
require APP_ROOT . '/runtime/boot.php';
$GLOBALS['DEMO_AUTO_'] = true;
// Multisite : la démonstration est le client « demo » de l'annuaire (tables sans préfixe particulier, licence gratuite et illimitée)
Ms::schema();
$pre = defined('DB_PREFIX') ? DB_PREFIX : '';
Ms::q("INSERT IGNORE INTO _ms_clients (code, nom, licence_type, statut, prefix, note, created_at) VALUES ('demo', 'Société Démo', 'gratuit', 'actif', ?, 'Démonstration publique (remise à zéro chaque nuit)', CURDATE())", [$pre]);
Ms::q("UPDATE _ms_clients SET statut = 'actif', archive = 0, licence_fin = NULL, essai_fin = NULL WHERE code = 'demo'");
Store::useTenant('demo', $pre, null, false);
try {
    app_call('setup', []);
    // anciens produits ajoutés par le parcours de démonstration (avant la v24.3 ils n'étaient pas marqués « DEMO- » et s'accumulaient à chaque remise à zéro)
    Store::q('DELETE FROM ' . Store::tn('Catalogue_Produits') . ' WHERE designation IN (?, ?) AND produit_id LIKE ?', ['Produit ajouté pendant la démonstration', 'Huile d\'olive', 'PRD-%']);
    app_call('demoClear', []);
    app_call('demoData', []);
    $dir = defined('APP_STORAGE') ? APP_STORAGE : APP_ROOT . '/storage';
    @file_put_contents($dir . '/installed.lock', date('c')); // verrouille install.php
    echo date('c'), " démonstration remise à zéro\n";
} catch (Throwable $e) { http_response_code(500); echo "Erreur\n"; error_log('demo_reset: ' . $e->getMessage()); }
