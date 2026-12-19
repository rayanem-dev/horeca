<?php
/**
 * admin.php — console du compte suprême (éditeur) : clients, licences, paiements, journal.
 * Compte distinct de ceux des clients (table _ms_super). Création du compte suprême protégée par INSTALL_KEY.
 * Chaque client a ses propres tables (ou sa propre base) : cette console n'ouvre jamais leurs données métier, seulement leur état de licence.
 */
define('APP_ROOT', __DIR__);
header('Content-Type: text/html; charset=utf-8'); header('Cache-Control: no-store'); header('X-Robots-Tag: noindex'); header('X-Frame-Options: DENY');
if (!is_file(APP_ROOT . '/config.php')) { http_response_code(404); exit; }
require APP_ROOT . '/config.php';
@ini_set('display_errors', '0');
session_name('ms_admin'); session_set_cookie_params(['lifetime' => 0, 'path' => '/', 'secure' => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https'), 'httponly' => true, 'samesite' => 'Strict']); session_start();
require_once APP_ROOT . '/runtime/ms.php'; // aucune dépendance sur le noyau de l'application (chargé seulement pour créer un client)
if (!defined('APP_TZ')) define('APP_TZ', 'Africa/Algiers'); date_default_timezone_set(APP_TZ);
$h = function ($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); };
$msg = ''; $err = ''; $secret = '';
Ms::schema();
if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16));
$post = ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST'; $act = $post ? (string)($_POST['act'] ?? '') : '';
if ($post && $act !== 'login' && $act !== 'init' && !hash_equals($_SESSION['csrf'], (string)($_POST['csrf'] ?? ''))) { http_response_code(400); exit('Requête refusée.'); }
$hasSuper = (bool)Ms::q('SELECT 1 FROM _ms_super LIMIT 1')->fetchColumn();
$strongKey = defined('INSTALL_KEY') && strlen((string)INSTALL_KEY) >= 12;

// ── Création du compte suprême / connexion ──
if ($post && $act === 'init' && !$hasSuper) {
    sleep(1);
    if (!$strongKey || !hash_equals((string)INSTALL_KEY, (string)($_POST['key'] ?? ''))) $err = 'Clé d\'installation incorrecte.';
    elseif (!preg_match('/^[a-z0-9._-]{3,40}$/', (string)($_POST['login'] ?? ''))) $err = 'Identifiant : 3 à 40 caractères (lettres, chiffres, . _ -).';
    elseif (strlen((string)($_POST['pw'] ?? '')) < 12) $err = 'Mot de passe : 12 caractères minimum.';
    else { Ms::q('INSERT INTO _ms_super (login, hash, created_at) VALUES (?, ?, NOW())', [$_POST['login'], password_hash((string)$_POST['pw'], PASSWORD_DEFAULT)]); Ms::audit($_POST['login'], 'super_cree'); $msg = 'Compte suprême créé. Connectez-vous.'; $hasSuper = true; }
}
if ($post && $act === 'login') {
    sleep(1); $_SESSION['fails'] = ($_SESSION['fails'] ?? 0) + 1;
    if ($_SESSION['fails'] > 8) { sleep(5); }
    $r = Ms::q('SELECT * FROM _ms_super WHERE login = ?', [(string)($_POST['login'] ?? '')])->fetch();
    if ($r && password_verify((string)($_POST['pw'] ?? ''), $r['hash'])) { session_regenerate_id(true); $_SESSION['super'] = $r['login']; $_SESSION['fails'] = 0; $_SESSION['csrf'] = bin2hex(random_bytes(16)); Ms::audit($r['login'], 'connexion'); header('Location: admin.php'); exit; }
    $err = 'Identifiant ou mot de passe incorrect.'; Ms::audit('?', 'connexion_refusee');
}
if ($post && $act === 'logout') { $_SESSION = []; session_destroy(); header('Location: admin.php'); exit; }
$who = $_SESSION['super'] ?? '';

function page_head($h, $title) { echo '<!doctype html><html lang="fr"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>' . $h($title) . '</title><style>body{font:15px/1.5 system-ui,Segoe UI,Arial,sans-serif;max-width:1100px;margin:1.5rem auto;padding:0 1rem;color:#16202b;background:#f3f6f8}h1{color:#1d4e5f;font-size:1.4rem}h2{font-size:1.1rem;color:#1d4e5f}.card{background:#fff;border:1px solid #d9e0e7;border-radius:12px;padding:1rem;margin:1rem 0}table{border-collapse:collapse;width:100%}th,td{padding:.45rem .6rem;border-bottom:1px solid #e2e8ee;text-align:left;font-size:.92rem}th{color:#51606e}input,select,button{font:inherit;padding:.45rem .7rem;border-radius:8px;border:1px solid #9fb0bd}button{background:#1d4e5f;color:#fff;border-color:#1d4e5f;cursor:pointer}button.sec{background:#fff;color:#1d4e5f}button.red{background:#b42318;border-color:#b42318}.ok{color:#14803c}.ko{color:#b42318}.tag{display:inline-block;padding:.1rem .55rem;border-radius:999px;font-size:.78rem;background:#e2e8ee}.t-actif{background:#d9f2e3}.t-essai{background:#dbeafe}.t-lecture_seule{background:#fde8c8}.t-suspendu,.t-expire,.t-archive{background:#fbd5d0}form.in{display:inline}.row{display:flex;gap:.6rem;flex-wrap:wrap;align-items:end}.row label{display:block;font-size:.8rem;color:#51606e}small{color:#51606e}pre{background:#f3f6f8;padding:.7rem;border-radius:8px;white-space:pre-wrap}</style><body>'; }

// ── Pages publiques de la console ──
if (!$who) {
    page_head($h, 'Console de l\'éditeur'); echo '<h1>Console de l\'éditeur</h1>';
    if ($msg) echo '<p class="ok">' . $h($msg) . '</p>'; if ($err) echo '<p class="ko">' . $h($err) . '</p>';
    if (!$hasSuper) echo '<div class="card"><h2>Créer le compte suprême</h2><form method="post"><input type="hidden" name="act" value="init"><p><label>Clé d\'installation (INSTALL_KEY)<br><input type="password" name="key" required autocomplete="off"></label></p><p><label>Identifiant<br><input name="login" required autocomplete="username"></label></p><p><label>Mot de passe (12 caractères minimum)<br><input type="password" name="pw" required autocomplete="new-password"></label></p><button>Créer</button></form></div>';
    else echo '<div class="card"><form method="post"><input type="hidden" name="act" value="login"><p><label>Identifiant<br><input name="login" required autocomplete="username"></label></p><p><label>Mot de passe<br><input type="password" name="pw" required autocomplete="current-password"></label></p><button>Se connecter</button></form></div>';
    echo '</body></html>'; exit;
}

// ── Actions du compte suprême ──
$csrf = $_SESSION['csrf']; $today = Ms::today();
function rd($code) { return $code ? 'client=' . urlencode($code) : ''; }
/** Sauvegardes (brique commune) : charge l'application seulement quand la section est utilisée. La console ne voit que les métadonnées ; les fichiers sont chiffrés. */
function sauv() { static $ok = false; if (!$ok) { require_once APP_ROOT . '/runtime/boot.php'; $ok = true; } }
function sauv_table($h, $csrf, $esp) {
    sauv(); $l = Sauvegardes::lister($esp); $o = '<table><tr><th>Date (UTC)</th><th>Type</th><th>Taille</th><th></th></tr>';
    foreach (array_slice($l, 0, 15) as $m) $o .= '<tr><td>' . $h($m['date']) . '</td><td>' . $h($m['type']) . '</td><td>' . (int)$m['taille'] . ' o</td><td><form method="post" style="display:inline"><input type="hidden" name="csrf" value="' . $h($csrf) . '"><input type="hidden" name="act" value="sv_dl"><input type="hidden" name="id" value="' . $h($m['id']) . '"><button>Télécharger</button></form></td></tr>';
    if (!$l) $o .= '<tr><td colspan="4"><small>Aucune sauvegarde.</small></td></tr>';
    return $o . '</table><form method="post" class="row" style="margin-top:.6rem"><input type="hidden" name="csrf" value="' . $h($csrf) . '"><input type="hidden" name="act" value="sv_new"><input type="hidden" name="esp" value="' . $h($esp) . '"><button>Sauvegarder maintenant</button></form>'
        . '<small>Sauvegarde automatique chaque nuit par la console JawlaDev. La restauration se fait depuis la console JawlaDev (un espace à la fois) ou, pour un client, depuis son écran Sauvegardes.</small>';
}
if ($post) {
    $code = strtolower(trim((string)($_POST['code'] ?? '')));
    try {
        if ($act === 'sv_dl') {
            sauv(); $m = Sauvegardes::trouver((string)($_POST['id'] ?? '')); $f = Sauvegardes::fichier($m['id'], $m['espace']); Ms::audit($who, 'sauvegarde_telechargee', strtolower($m['espace']), $m['id']);
            header_remove('Content-Type'); header('Content-Type: application/octet-stream'); header('Content-Disposition: attachment; filename="' . $f['nom'] . '"'); echo base64_decode($f['base64']); exit;
        } elseif ($act === 'sv_new') {
            sauv(); $esp = strtoupper(trim((string)($_POST['esp'] ?? ''))); if (!isset(Sauvegardes::espaces()[$esp])) throw new Exception('Espace inconnu (la démonstration n\'est pas sauvegardée).');
            set_time_limit(300); Sauvegardes::creer($esp, 'manuelle', (string)$who); Ms::audit($who, 'sauvegarde_creee', strtolower($esp)); $msg = 'Sauvegarde créée.';
        } elseif ($act === 'create') {
            $nom = trim((string)($_POST['nom'] ?? '')); $mail = trim((string)($_POST['contact_email'] ?? '')); $dbn = trim((string)($_POST['db_name'] ?? ''));
            $type = in_array($_POST['licence_type'] ?? '', ['essai', 'mensuel', 'annuel', 'gratuit', 'autre'], true) ? $_POST['licence_type'] : 'essai';
            if (!ms_valid_code($code)) throw new Exception('Code invalide : 2 à 20 caractères (a-z, 0-9, - _), non réservé.');
            if ($nom === '') throw new Exception('Le nom de l\'entreprise est obligatoire.');
            if ($mail !== '' && !filter_var($mail, FILTER_VALIDATE_EMAIL)) throw new Exception('Adresse e-mail invalide.');
            if ($dbn !== '' && !preg_match('/^[A-Za-z0-9_]{1,64}$/', $dbn)) throw new Exception('Nom de base invalide.');
            if (Ms::client($code)) throw new Exception('Ce code existe déjà.');
            $prefix = $dbn !== '' ? '' : '_t_' . $code . '_';
            if ($prefix !== '') { foreach (Ms::q('SELECT table_name AS n FROM information_schema.tables WHERE table_schema = DATABASE()')->fetchAll(PDO::FETCH_COLUMN) as $t) if (strpos($t, $prefix) === 0) throw new Exception('Des tables existent déjà pour ce code.'); }
            $essaiJours = (int)Ms::config('essai_jours', 14); $fin = null; $essaiFin = null; $statut = 'actif';
            if ($type === 'essai') { $statut = 'essai'; $essaiFin = date('Y-m-d', strtotime("+$essaiJours days")); }
            elseif ($type === 'mensuel') $fin = ms_extend(null, $today, 1); elseif ($type === 'annuel') $fin = ms_extend(null, $today, 12);
            // 1) provisionner les tables du client avec l'application elle-même (schéma, rôles, compte Gérant temporaire)
            require_once APP_ROOT . '/runtime/boot.php';
            Store::useTenant($code, $prefix, $dbn ?: null, false);
            $GLOBALS['DEMO_AUTO_'] = true; $GLOBALS['__LOG'] = [];
            app_call('setup', []);
            Store::update('Entreprise', 'ent_id', 'ENT', new JsObj(['raison_sociale' => $nom, 'email' => $mail]));
            foreach ($GLOBALS['__LOG'] as $l) if (preg_match('/mot de passe temporaire : (\S+)/', $l, $m)) $secret = $m[1];
            // 2) enregistrer dans l'annuaire
            Ms::q('INSERT INTO _ms_clients (code, nom, contact_email, licence_type, statut, essai_fin, licence_fin, db_name, prefix, created_at) VALUES (?,?,?,?,?,?,?,?,?,CURDATE())', [$code, $nom, $mail ?: null, $type, $statut, $essaiFin, $fin, $dbn ?: null, $prefix]);
            Ms::audit($who, 'client_cree', $code, $nom); $msg = 'Client « ' . $nom . ' » créé. Adresse : ' . (defined('APP_URL') && APP_URL ? rtrim(APP_URL, '/') : '') . '/?c=' . $code;
        } elseif (in_array($act, ['save', 'extend', 'suspend', 'resume', 'archive', 'delete'], true)) {
            $c = Ms::client($code); if (!$c) throw new Exception('Client introuvable.');
            if ($act === 'save') {
                $type = in_array($_POST['licence_type'] ?? '', ['essai', 'mensuel', 'annuel', 'gratuit', 'autre'], true) ? $_POST['licence_type'] : $c['licence_type'];
                $date = function ($k) { $v = trim((string)($_POST[$k] ?? '')); if ($v === '') return null; if (!preg_match('/^\d{4}-\d\d-\d\d$/', $v)) throw new Exception('Date invalide (AAAA-MM-JJ).'); return $v; };
                $lim = trim((string)($_POST['limite_utilisateurs'] ?? '')); if ($lim !== '' && !ctype_digit($lim)) throw new Exception('Limite d\'utilisateurs invalide.');
                $mail = trim((string)($_POST['contact_email'] ?? '')); if ($mail !== '' && !filter_var($mail, FILTER_VALIDATE_EMAIL)) throw new Exception('Adresse e-mail invalide.');
                $statut = in_array($_POST['statut'] ?? '', ['essai', 'actif'], true) ? $_POST['statut'] : $c['statut'];
                Ms::q('UPDATE _ms_clients SET nom = ?, contact_email = ?, licence_type = ?, statut = ?, essai_fin = ?, licence_fin = ?, limite_utilisateurs = ?, note = ? WHERE code = ?', [trim((string)$_POST['nom']) ?: $c['nom'], $mail ?: null, $type, $statut, $date('essai_fin'), $date('licence_fin'), $lim === '' ? null : (int)$lim, mb_substr(trim((string)($_POST['note'] ?? '')), 0, 500) ?: null, $code]);
                Ms::audit($who, 'client_modifie', $code); $msg = 'Modifications enregistrées.';
            } elseif ($act === 'extend') {
                $mo = max(1, min(60, (int)($_POST['months'] ?? 1))); $amount = max(0, (int)($_POST['amount'] ?? 0));
                $from = ($c['licence_fin'] && $c['licence_fin'] >= $today) ? $c['licence_fin'] : $today; $to = ms_extend($c['licence_fin'], $today, $mo);
                Ms::q("UPDATE _ms_clients SET licence_fin = ?, statut = 'actif', licence_type = IF(licence_type IN ('essai','gratuit'), 'mensuel', licence_type) WHERE code = ?", [$to, $code]);
                Ms::q('INSERT INTO _ms_payments (code, amount, months, paid_at, period_from, period_to, note) VALUES (?,?,?,CURDATE(),?,?,?)', [$code, $amount, $mo, $from, $to, mb_substr(trim((string)($_POST['note'] ?? '')), 0, 255) ?: null]);
                Ms::audit($who, 'licence_prolongee', $code, "$mo mois, $amount DA, jusqu'au $to"); $msg = "Licence prolongée jusqu'au $to.";
            } elseif ($act === 'suspend') { Ms::q("UPDATE _ms_clients SET statut = 'suspendu' WHERE code = ?", [$code]); Ms::audit($who, 'client_suspendu', $code); $msg = 'Client suspendu : plus aucun accès.'; }
            elseif ($act === 'resume') { $essai = $c['licence_type'] === 'essai'; Ms::q('UPDATE _ms_clients SET statut = ?, archive = 0 WHERE code = ?', [$essai ? 'essai' : 'actif', $code]); Ms::audit($who, 'client_reactive', $code); $msg = 'Client réactivé.'; }
            elseif ($act === 'archive') { Ms::q('UPDATE _ms_clients SET archive = 1 WHERE code = ?', [$code]); Ms::audit($who, 'client_archive', $code); $msg = 'Client archivé (données conservées).'; }
            elseif ($act === 'delete') {
                if (($_POST['confirm'] ?? '') !== $code) throw new Exception('Saisissez le code du client pour confirmer la suppression.');
                if ($c['prefix'] === '' || $c['db_name']) throw new Exception('Ce client n\'a pas de tables dédiées dans la base principale : supprimez-les manuellement dans MySQL.');
                if (!$c['archive']) throw new Exception('Archivez d\'abord le client.');
                foreach (Ms::q('SELECT table_name AS n FROM information_schema.tables WHERE table_schema = DATABASE()')->fetchAll(PDO::FETCH_COLUMN) as $t) if (strpos($t, $c['prefix']) === 0) Ms::db()->exec('DROP TABLE `' . str_replace('`', '', $t) . '`');
                Ms::q('DELETE FROM _ms_clients WHERE code = ?', [$code]); Ms::audit($who, 'client_supprime', $code, $c['nom']); $msg = 'Client supprimé avec toutes ses données.';
            }
        }
    } catch (Throwable $e) { $err = $e instanceof JsThrow ? 'Erreur de création.' : $e->getMessage(); }
}

// ── Affichage ──
page_head($h, 'Console de l\'éditeur');
echo '<div class="row" style="justify-content:space-between"><h1>Console de l\'éditeur</h1><form method="post"><input type="hidden" name="act" value="logout"><input type="hidden" name="csrf" value="' . $h($csrf) . '"><small>' . $h($who) . '</small> <button class="sec">Se déconnecter</button></form></div>';
if ($msg) echo '<p class="ok">' . $h($msg) . '</p>'; if ($err) echo '<p class="ko">' . $h($err) . '</p>';
if ($secret) echo '<div class="card"><b>Compte Gérant du client (notez-le maintenant, il n\'est affiché qu\'une fois)</b><pre>Identifiant : admin' . "\n" . 'Mot de passe temporaire : ' . $h($secret) . '</pre></div>';
$sel = strtolower((string)($_GET['client'] ?? '')); $cl = $sel ? Ms::client($sel) : null;
$field = function ($name, $label, $val = '', $extra = '') use ($h) { return '<div><label>' . $h($label) . '</label><input name="' . $name . '" value="' . $h($val) . '" ' . $extra . '></div>'; };
if ($cl) {
    $st = ms_state($cl, $today); $s = Ms::stats($cl);
    echo '<p><a href="admin.php">← Tous les clients</a></p><h2>' . $h($cl['nom']) . ' <small>(' . $h($cl['code']) . ')</small> <span class="tag t-' . $h($st['statut']) . '">' . $h($st['statut']) . '</span></h2>';
    echo '<div class="card"><p>Utilisateurs actifs : <b>' . ($s['utilisateurs'] ?? '—') . '</b>' . ($cl['limite_utilisateurs'] ? ' / ' . (int)$cl['limite_utilisateurs'] : '') . ' · dernière connexion : <b>' . $h($s['derniere_connexion'] ?? '—') . '</b> · adresse : <code>?c=' . $h($cl['code']) . '</code> · ' . ($cl['db_name'] ? 'base ' . $h($cl['db_name']) : 'tables ' . $h($cl['prefix'] ?: '(principales)') . '…') . '</p></div>';
    echo '<div class="card"><h2>Licence et informations</h2><form method="post" class="row"><input type="hidden" name="act" value="save"><input type="hidden" name="csrf" value="' . $h($csrf) . '"><input type="hidden" name="code" value="' . $h($cl['code']) . '">'
        . $field('nom', 'Entreprise', $cl['nom'], 'required') . $field('contact_email', 'E-mail professionnel', $cl['contact_email'] ?? '', 'type="email"')
        . '<div><label>Type</label><select name="licence_type">' . implode('', array_map(function ($t) use ($cl) { return '<option' . ($cl['licence_type'] === $t ? ' selected' : '') . '>' . $t . '</option>'; }, ['essai', 'mensuel', 'annuel', 'gratuit', 'autre'])) . '</select></div>'
        . '<div><label>Statut</label><select name="statut"><option value="actif"' . ($cl['statut'] === 'actif' ? ' selected' : '') . '>actif</option><option value="essai"' . ($cl['statut'] === 'essai' ? ' selected' : '') . '>essai</option></select></div>'
        . $field('essai_fin', 'Fin d\'essai (AAAA-MM-JJ)', $cl['essai_fin'] ?? '') . $field('licence_fin', 'Fin de licence (AAAA-MM-JJ)', $cl['licence_fin'] ?? '') . $field('limite_utilisateurs', 'Limite d\'utilisateurs', $cl['limite_utilisateurs'] ?? '', 'type="number" min="0"') . $field('note', 'Note', $cl['note'] ?? '') . '<button>Enregistrer</button></form><small>Sans date de fin : illimité. Après la fin : 7 jours en lecture seule, puis accès refusé.</small></div>';
    echo '<div class="card"><h2>Prolonger (enregistre un paiement)</h2><form method="post" class="row"><input type="hidden" name="act" value="extend"><input type="hidden" name="csrf" value="' . $h($csrf) . '"><input type="hidden" name="code" value="' . $h($cl['code']) . '">' . $field('months', 'Mois', '1', 'type="number" min="1" max="60"') . $field('amount', 'Montant (DA)', '0', 'type="number" min="0"') . $field('note', 'Note', '') . '<button>Prolonger</button></form>';
    $pay = Ms::q('SELECT * FROM _ms_payments WHERE code = ? ORDER BY id DESC LIMIT 20', [$cl['code']])->fetchAll();
    if ($pay) { echo '<table><tr><th>Date</th><th>Période</th><th>Mois</th><th>Montant</th><th>Note</th></tr>'; foreach ($pay as $p) echo '<tr><td>' . $h($p['paid_at']) . '</td><td>' . $h($p['period_from'] . ' → ' . $p['period_to']) . '</td><td>' . (int)$p['months'] . '</td><td>' . (int)$p['amount'] . ' DA</td><td>' . $h($p['note']) . '</td></tr>'; echo '</table>'; }
    echo '</div><div class="card row"><form method="post">' . '<input type="hidden" name="csrf" value="' . $h($csrf) . '"><input type="hidden" name="code" value="' . $h($cl['code']) . '">'
        . ($cl['statut'] === 'suspendu' || $cl['archive'] ? '<button name="act" value="resume">Réactiver</button>' : '<button name="act" value="suspend" class="red">Suspendre</button> <button name="act" value="archive" class="sec">Archiver</button>')
        . '</form>' . ($cl['archive'] ? '<form method="post" class="row"><input type="hidden" name="act" value="delete"><input type="hidden" name="csrf" value="' . $h($csrf) . '"><input type="hidden" name="code" value="' . $h($cl['code']) . '"><input name="confirm" placeholder="Saisir le code pour supprimer" autocomplete="off"><button class="red">Supprimer définitivement</button></form>' : '') . '</div>';
    if ($cl['code'] !== 'demo' && (string)$cl['prefix'] !== '') { try { echo '<div class="card"><h2>Sauvegardes</h2>' . sauv_table($h, $csrf, strtoupper($cl['code'])) . '</div>'; } catch (Throwable $e) { echo '<div class="card"><h2>Sauvegardes</h2><p class="ko">Indisponible.</p></div>'; } }
    $au = Ms::q('SELECT * FROM _ms_audit WHERE code = ? ORDER BY id DESC LIMIT 15', [$cl['code']])->fetchAll();
    if ($au) { echo '<div class="card"><h2>Journal</h2><table>'; foreach ($au as $a) echo '<tr><td>' . $h($a['at']) . '</td><td>' . $h($a['who']) . '</td><td>' . $h($a['event']) . '</td><td>' . $h($a['detail']) . '</td></tr>'; echo '</table></div>'; }
} else {
    $all = Ms::clients(); echo '<div class="card"><h2>Clients (' . count($all) . ')</h2>';
    if (!$all) echo '<p><small>Aucun client. Tant que la liste est vide, l\'application fonctionne en mode simple (une seule entreprise, sans code d\'entreprise).</small></p>';
    else { echo '<table><tr><th>Code</th><th>Entreprise</th><th>Statut</th><th>Licence</th><th>Utilisateurs</th><th>Dernière connexion</th></tr>';
        foreach ($all as $c) { $st = ms_state($c, $today); $s = Ms::stats($c); echo '<tr><td><a href="admin.php?client=' . $h(urlencode($c['code'])) . '">' . $h($c['code']) . '</a></td><td>' . $h($c['nom']) . '</td><td><span class="tag t-' . $h($st['statut']) . '">' . $h($st['statut']) . '</span></td><td>' . $h($c['licence_type']) . ' · ' . $h($st['fin'] ?? '∞') . '</td><td>' . ($s['utilisateurs'] ?? '—') . '</td><td>' . $h($s['derniere_connexion'] ?? '—') . '</td></tr>'; }
        echo '</table>'; }
    echo '</div><div class="card"><h2>Nouveau client</h2><form method="post" class="row"><input type="hidden" name="act" value="create"><input type="hidden" name="csrf" value="' . $h($csrf) . '">'
        . $field('code', 'Code (a-z 0-9 - _)', '', 'required pattern="[a-z0-9][a-z0-9_-]{1,19}" autocapitalize="none"') . $field('nom', 'Entreprise', '', 'required') . $field('contact_email', 'E-mail du responsable', '', 'type="email"')
        . '<div><label>Licence</label><select name="licence_type"><option value="essai">essai (' . (int)Ms::config('essai_jours', 14) . ' jours)</option><option value="mensuel">mensuel (1 mois)</option><option value="annuel">annuel</option><option value="gratuit">gratuit (illimité)</option></select></div>'
        . $field('db_name', 'Base MySQL dédiée (facultatif)', '', 'autocapitalize="none"') . '<button>Créer le client</button></form><small>Par défaut les tables du client sont créées dans la base principale avec un préfixe propre. Une base dédiée doit exister déjà et être accessible avec le même compte MySQL. Création : environ 10 à 20 secondes.</small></div>';
    try { echo '<div class="card"><h2>Sauvegardes de l\'éditeur (réglages et compte suprême)</h2>' . sauv_table($h, $csrf, 'ADMIN') . '</div>'; } catch (Throwable $e) { echo '<div class="card"><h2>Sauvegardes</h2><p class="ko">Indisponible.</p></div>'; }
    $au = Ms::q('SELECT * FROM _ms_audit ORDER BY id DESC LIMIT 15')->fetchAll();
    if ($au) { echo '<div class="card"><h2>Journal récent</h2><table>'; foreach ($au as $a) echo '<tr><td>' . $h($a['at']) . '</td><td>' . $h($a['who']) . '</td><td>' . $h($a['event']) . '</td><td>' . $h($a['code']) . '</td><td>' . $h($a['detail']) . '</td></tr>'; echo '</table></div>'; }
}
echo '</body></html>';
