<?php
/**
 * jawla-admin.php — API d'administration pour la console jawladev.com/admin (serveur à serveur), contrat v2 de docs/API-ADMIN-APPS.md (rayanem-dev/JawlaDev).
 *   GET  /jawla-admin/v1/ping        → {"api":1,"app":"horeca","version":"…"}
 *   GET  /jawla-admin/v1/clients     → clients et licences (champs du contrat uniquement)
 *   POST /jawla-admin/v1/evaluation  → {"nom","contact_email","jours"} : crée l'espace d'essai et envoie l'e-mail d'invitation (lien, jamais de mot de passe)
 *   POST /jawla-admin/v1/licence     → {"id","action":"prolonger|fin|suspendre|reactiver|convertir",…}
 *   Sauvegardes (règle commune, brique lib « sauvegardes », cœur runtime/Sauvegardes.php, adaptateur runtime/sauvegardes_hote.php) :
 *   GET /sauvegardes · POST /sauvegarde · GET /sauvegardes/<id>/fichier · GET /telechargement/<jeton> (sans signature, HTTPS, usage unique) · POST /restauration
 * Signature HMAC-SHA256 avec JAWLA_ADMIN_KEY, nonce à usage unique, 30 appels / minute, journal ; actions rejouables sans effet grâce à X-JD-Idem.
 * Une action ne touche qu'un client ; aucune suppression ; ne touche ni à l'authentification de l'application ni au compte suprême (admin.php).
 */
define('APP_ROOT', __DIR__);
header('Cache-Control: no-store'); header('Content-Type: application/json; charset=utf-8'); header('X-Content-Type-Options: nosniff');
class MsApiError extends Exception { public $http; function __construct(int $http, string $err) { parent::__construct($err); $this->http = $http; } }
/** Termine la requête : code HTTP, corps JSON {"ok":false,"err":…} pour une erreur, résultat pour le journal des appels. */
$fin = function (int $code, $body = null, string $res = '') { http_response_code($code); if ($body !== null) echo json_encode($body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); if ($res !== '') $GLOBALS['__res'] = $res; exit; };
$refus = function (int $code, string $err, string $res = '') use ($fin) { $fin($code, ['ok' => false, 'err' => $err], $res ?: (string)$code); };
if (!is_file(APP_ROOT . '/config.php')) $refus(404, 'absent');
require APP_ROOT . '/config.php';
require_once APP_ROOT . '/runtime/ms.php';
date_default_timezone_set(defined('APP_TZ') ? APP_TZ : 'Africa/Algiers');
$route = (string)($_GET['r'] ?? ''); $methode = (string)($_SERVER['REQUEST_METHOD'] ?? '');
$https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
register_shutdown_function(function () use (&$route) { // journal des appels (date, résultat ; jamais la clé)
    try { if (!Ms::exists()) return; $code = http_response_code(); Ms::q('INSERT INTO _ms_calls (at, ts, ip, route, result) VALUES (NOW(), ?, ?, ?, ?)', [time(), substr(hash('sha256', (string)($_SERVER['REMOTE_ADDR'] ?? '')), 0, 12), substr($route, 0, 20), $GLOBALS['__res'] ?? (string)$code]); } catch (Throwable $e) {}
});
if (!$https) $refus(403, 'https');
/** Sauvegardes : charge l'application (couche de données) et branche l'adaptateur sur le cœur commun. */
$sauv = function () { require_once APP_ROOT . '/runtime/boot.php'; require_once APP_ROOT . '/runtime/sauvegardes_hote.php'; Sauvegardes::hote(new SauvegardesHoteHoreca()); };
if ($route === 'telechargement' && $methode === 'GET') { // lien à usage unique (5 minutes) remis par GET /sauvegardes/<id>/fichier : pas de signature, jamais public
    $j = (string)($_GET['j'] ?? ''); $f = null;
    if (preg_match('/^[a-f0-9]{32}$/', $j)) { try { $sauv(); $f = Sauvegardes::fichierParJeton($j); } catch (Throwable $e) { $f = null; } }
    if (!$f) $refus(404, 'absent');
    header_remove('Content-Type'); header('Content-Type: application/octet-stream'); header('Content-Disposition: attachment; filename="' . $f['nom'] . '"'); header('Content-Length: ' . strlen($f['octets'])); header('X-Content-SHA256: ' . $f['sha256']);
    $GLOBALS['__res'] = 'ok'; echo $f['octets']; exit;
}
$GET = ['ping', 'clients', 'sauvegardes', 'fichier']; $POST = ['evaluation', 'licence', 'sauvegarde', 'restauration'];
if (!in_array($route, array_merge($GET, $POST), true)) $refus(404, 'absent');
if ($methode !== (in_array($route, $POST, true) ? 'POST' : 'GET')) $refus(405, 'methode');
$cle = (string)(getenv('JAWLA_ADMIN_KEY') ?: (defined('JAWLA_ADMIN_KEY') ? JAWLA_ADMIN_KEY : ''));
if (strlen($cle) < 32) $refus(503, 'non_configure', '503');
try {
    Ms::schema();
    // limite : 30 appels par minute
    if ((int)Ms::q('SELECT COUNT(*) FROM _ms_calls WHERE ts > ?', [time() - 60])->fetchColumn() >= 30) { header('Retry-After: 30'); $refus(429, 'limite', '429'); }
    // authentification (toute erreur → 401 sans détail)
    $t = (int)($_SERVER['HTTP_X_JD_TIME'] ?? 0); $n = (string)($_SERVER['HTTP_X_JD_NONCE'] ?? ''); $s = (string)($_SERVER['HTTP_X_JD_SIG'] ?? '');
    if (abs(time() - $t) > 120 || !preg_match('/^[a-f0-9]{16,64}$/', $n) || !preg_match('/^[a-f0-9]{64}$/', $s)) $refus(401, 'non_autorise', '401');
    $corps = (string)file_get_contents('php://input'); $chemin = parse_url((string)($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH);
    $attendu = hash_hmac('sha256', $methode . "\n" . $chemin . "\n" . $t . "\n" . $n . "\n" . hash('sha256', $corps), $cle);
    if (!hash_equals($attendu, $s)) $refus(401, 'non_autorise', '401');
    // anti-rejeu : un nonce ne sert qu'une fois (conservé 5 minutes)
    Ms::q('DELETE FROM _ms_nonces WHERE exp < ?', [time()]);
    try { Ms::q('INSERT INTO _ms_nonces (nonce, exp) VALUES (?, ?)', [$n, time() + 300]); } catch (PDOException $e) { $refus(401, 'non_autorise', '401'); }
    $ver = '0'; $vf = @json_decode((string)@file_get_contents(APP_ROOT . '/version.json'), true); if (is_array($vf) && isset($vf['version'])) $ver = (string)$vf['version'];
    $today = date('Y-m-d');
    if ($route === 'ping') $fin(200, ['api' => 1, 'app' => 'horeca', 'version' => $ver], 'ok');
    if ($route === 'clients') {
        $out = []; foreach (array_slice(Ms::clients(), 0, 2000) as $c) $out[] = ms_client_public($c, $today);
        $fin(200, ['api' => 1, 'app' => 'horeca', 'version' => $ver, 'generated' => gmdate('c'), 'clients' => $out], 'ok');
    }

    if ($route === 'sauvegardes' || $route === 'fichier') {
        try {
            $sauv();
            if ($route === 'fichier') { $id = (string)($_GET['id'] ?? ''); $rep = ['ok' => true] + Sauvegardes::lienFichier($id, time()); }
            else $rep = ['api' => 1, 'app' => Sauvegardes::application(), 'version' => Sauvegardes::version(), 'sauvegardes' => Sauvegardes::lister(), 'derniere_ok' => Sauvegardes::derniereOk(), 'prochaine' => Sauvegardes::prochaine(time())];
        } catch (SauvegardesErreur $e) { $h = $e->errCode === 'INTROUVABLE' ? 404 : 400; $refus($h, strtolower($e->errCode ?: 'echec'), (string)$h); }
        $fin(200, $rep, 'ok');
    }

    // ───────── Actions (contrat v2) ─────────
    $idem = (string)($_SERVER['HTTP_X_JD_IDEM'] ?? ''); if (!preg_match('/^[a-f0-9]{16,64}$/', $idem)) $refus(400, 'idem', '400');
    $b = json_decode($corps, true); if (!is_array($b) || array_is_list($b) && $b) $refus(400, 'corps', '400');
    // Idempotence : une action déjà vue renvoie le même résultat sans rien refaire
    if (!Ms::q('INSERT IGNORE INTO _ms_idem (idem, response, at) VALUES (?, NULL, NOW())', [$idem])->rowCount()) {
        $r = Ms::q('SELECT response FROM _ms_idem WHERE idem = ?', [$idem])->fetchColumn();
        if ($r !== false && $r !== null && $r !== '') { http_response_code(200); echo $r; $GLOBALS['__res'] = 'idem'; exit; }
        $refus(409, 'en_cours', '409');
    }
    $reussi = false;
    try {
        $date = function ($v, bool $futur = false) use ($today) { // AAAA-MM-JJ réel, entre 2020 et 2100
            if (!is_string($v) || !preg_match('/^(\d{4})-(\d\d)-(\d\d)$/', $v, $m) || !checkdate((int)$m[2], (int)$m[3], (int)$m[1]) || $m[1] < 2020 || $m[1] > 2100) throw new MsApiError(422, 'valeurs');
            if ($futur && $v <= $today) throw new MsApiError(422, 'valeurs'); return $v; };
        $entier = function ($v, int $min, int $max) { if (is_string($v) && ctype_digit($v)) $v = (int)$v; if (!is_int($v) || $v < $min || $v > $max) throw new MsApiError(422, 'valeurs'); return $v; };
        if ($route === 'sauvegarde') {   // {espace|"tous", type auto|manuelle}
            $esp = trim((string)($b['espace'] ?? '')); $type = (string)($b['type'] ?? 'auto');
            if ($esp === '' || !in_array($type, ['auto', 'manuelle'], true)) throw new MsApiError(400, 'corps');
            set_time_limit(600); $sauv(); $tous = strtolower($esp) === 'tous'; $cibles = $tous ? array_keys(Sauvegardes::espaces()) : [strtoupper($esp)];
            if (!$tous && !isset(Sauvegardes::espaces()[$cibles[0]])) throw new MsApiError(404, 'espace');
            $faites = []; $echecs = [];
            foreach ($cibles as $c) { try { $faites[] = Sauvegardes::creer($c, $type, 'console'); } catch (Throwable $e) { error_log('[horeca] sauvegarde ' . $c . ' : ' . $e->getMessage()); $echecs[] = ['espace' => $c, 'err' => 'echec']; } }
            if (!$faites) throw new MsApiError(500, 'echec');
            Ms::audit('console', 'api_sauvegarde', $tous ? 'tous' : strtolower($esp), 'idem=' . $idem . ' type=' . $type);
            $reponse = ['ok' => true, 'sauvegardes' => $faites, 'echecs' => $echecs];
        } elseif ($route === 'restauration') {   // {id, espace, confirme} : UN espace ; refus si le fichier n'appartient pas à l'espace cible
            $id = (string)($b['id'] ?? ''); $esp = strtoupper(trim((string)($b['espace'] ?? ''))); $conf = (string)($b['confirme'] ?? '');
            if ($id === '' || $esp === '' || $esp === 'TOUS' || $conf === '') throw new MsApiError(400, 'corps');
            set_time_limit(600); $sauv();
            try { $r = Sauvegardes::restaurer($id, $esp, $conf, 'console'); }
            catch (SauvegardesErreur $e) { throw new MsApiError(['INTROUVABLE' => 404, 'ESPACE' => 409, 'ALTEREE' => 409, 'CONFIRMATION' => 400, 'SCHEMA' => 422][$e->errCode] ?? 400, strtolower($e->errCode ?: 'echec')); }
            Ms::audit('console', 'api_restauration', strtolower($esp), 'idem=' . $idem);
            $reponse = ['ok' => true, 'restauration' => ['espace' => $esp, 'id' => $id] + $r];
        } elseif ($route === 'evaluation') {
            $nom = trim((string)($b['nom'] ?? '')); $mail = trim((string)($b['contact_email'] ?? '')); $jours = $entier($b['jours'] ?? null, 1, 60);
            if ($nom === '' || mb_strlen($nom) > 120 || !filter_var($mail, FILTER_VALIDATE_EMAIL) || mb_strlen($mail) > 190) throw new MsApiError(422, 'valeurs');
            for ($i = 0, $code = ''; $i < 5; $i++) { $code = ms_slug($nom); if (!Ms::client($code) && ms_valid_code($code)) break; $code = ''; }
            if ($code === '') throw new MsApiError(409, 'code_indisponible');
            set_time_limit(180);
            try { $prefix = ms_provision($code, $nom, $mail); }
            catch (Throwable $e) { // échec de création : on retire les tables à moitié créées, rien n'est enregistré
                foreach (Ms::q('SELECT table_name AS n FROM information_schema.tables WHERE table_schema = DATABASE()')->fetchAll(PDO::FETCH_COLUMN) as $tn) if (strpos($tn, '_t_' . $code . '_') === 0) Ms::db()->exec('DROP TABLE `' . str_replace('`', '', $tn) . '`');
                error_log('[horeca] evaluation ' . $e->getMessage()); throw new MsApiError(500, 'creation');
            }
            $fin_essai = date('Y-m-d', strtotime("+$jours days"));
            Ms::q("INSERT INTO _ms_clients (code, nom, contact_email, licence_type, statut, essai_fin, prefix, created_at) VALUES (?,?,?,'essai','essai',?,?,CURDATE())", [$code, $nom, $mail, $fin_essai, $prefix]);
            // invitation : lien à usage unique pour choisir son mot de passe (valable 7 jours) ; aucun mot de passe n'est créé ni transmis
            $jeton = bin2hex(random_bytes(24));
            Ms::q('REPLACE INTO _ms_invites (code, token_hash, exp, used) VALUES (?,?,?,0)', [$code, hash('sha256', $jeton), time() + 7 * 86400]);
            $base = rtrim(defined('APP_URL') && APP_URL ? APP_URL : 'https://' . ($_SERVER['HTTP_HOST'] ?? 'localhost'), '/');
            $corpsMail = "Bonjour,\n\nVotre espace d'essai « $nom » est prêt (essai de $jours jours).\n\nPour choisir votre mot de passe et vous connecter, ouvrez ce lien (valable 7 jours, à usage unique) :\n$base/invitation.php?c=$code&t=$jeton\n\nPar la suite, connectez-vous sur $base/ avec :\n  Code entreprise : $code\n  Identifiant : admin\n  Mot de passe : celui que vous aurez choisi\n\nCordialement,\nGestion de restauration multi-sites";
            $envoye = ms_send_mail($mail, 'Votre espace d\'essai est prêt', $corpsMail);
            Ms::audit('console', 'api_evaluation', $code, 'idem=' . $idem . ' jours=' . $jours . ($envoye ? '' : ' invitation=non_envoyee'));
            $reponse = ['ok' => true, 'client' => ms_client_public(Ms::client($code), $today), 'invitation' => $envoye ? 'envoyee' : 'non_envoyee'];
        } else { // licence
            $id = (string)($b['id'] ?? ''); $c = ms_valid_code($id) ? Ms::client($id) : null; if (!$c) throw new MsApiError(404, 'client');
            if (!empty($c['archive'])) throw new MsApiError(409, 'archive');
            $act = (string)($b['action'] ?? ''); $essai = $c['licence_type'] === 'essai'; $col = $c['statut'] === 'essai' ? 'essai_fin' : 'licence_fin';
            if ($act === 'prolonger') {
                $jours = $entier($b['jours'] ?? null, 1, 3650); $cur = $c[$col];
                if (!$cur) throw new MsApiError(409, 'illimitee');
                $new = date('Y-m-d', strtotime(max($cur, $today) . " +$jours days")); Ms::q("UPDATE _ms_clients SET $col = ? WHERE code = ?", [$new, $id]); $detail = "jours=$jours fin=$new";
            } elseif ($act === 'fin') {
                $d = $date($b['date'] ?? null); Ms::q("UPDATE _ms_clients SET $col = ? WHERE code = ?", [$d, $id]); $detail = "fin=$d";
            } elseif ($act === 'suspendre') {
                if ($c['statut'] === 'suspendu') throw new MsApiError(409, 'deja_suspendu');
                Ms::q("UPDATE _ms_clients SET statut = 'suspendu' WHERE code = ?", [$id]); $detail = '';
            } elseif ($act === 'reactiver') {
                if ($c['statut'] !== 'suspendu') throw new MsApiError(409, 'pas_suspendu');
                Ms::q('UPDATE _ms_clients SET statut = ? WHERE code = ?', [$essai ? 'essai' : 'actif', $id]); $detail = '';
            } elseif ($act === 'convertir') {
                if (!$essai) throw new MsApiError(409, 'deja_payant');
                $type = (string)($b['type'] ?? ''); if (!in_array($type, ['mensuel', 'annuel'], true)) throw new MsApiError(422, 'valeurs');
                $d = $date($b['fin'] ?? null, true); $lim = array_key_exists('limite_utilisateurs', $b) && $b['limite_utilisateurs'] !== null ? $entier($b['limite_utilisateurs'], 1, 100000) : $c['limite_utilisateurs'];
                Ms::q("UPDATE _ms_clients SET licence_type = ?, statut = IF(statut = 'suspendu', 'suspendu', 'actif'), licence_fin = ?, essai_fin = NULL, limite_utilisateurs = ? WHERE code = ?", [$type, $d, $lim, $id]); $detail = "type=$type fin=$d";
            } else throw new MsApiError(422, 'action');
            Ms::audit('console', 'api_' . $act, $id, trim('idem=' . $idem . ' ' . $detail));
            $reponse = ['ok' => true, 'client' => ms_client_public(Ms::client($id), $today)];
        }
        $json = json_encode($reponse, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        Ms::q('UPDATE _ms_idem SET response = ? WHERE idem = ?', [$json, $idem]); $reussi = true;
        http_response_code(200); echo $json; $GLOBALS['__res'] = 'ok'; exit;
    } catch (MsApiError $e) { $GLOBALS['__err'] = $e; }
    finally { if (!$reussi) { try { Ms::q('DELETE FROM _ms_idem WHERE idem = ?', [$idem]); } catch (Throwable $x) {} } } // une erreur n'est pas mémorisée : l'action pourra être renvoyée
    $e = $GLOBALS['__err']; $refus($e->http, $e->getMessage());
} catch (Throwable $e) { error_log('[horeca] jawla-admin ' . $e->getMessage()); $refus(500, 'erreur', '500'); }
