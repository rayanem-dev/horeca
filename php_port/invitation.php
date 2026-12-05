<?php
/**
 * invitation.php — lien d'invitation d'un nouveau client : choisir le mot de passe du compte « admin » (une seule fois).
 * Le lien est envoyé par e-mail à la création de l'espace d'essai ; seul un hachage du jeton est conservé ; aucun mot de passe ne circule.
 */
define('APP_ROOT', __DIR__);
header('Content-Type: text/html; charset=utf-8'); header('Cache-Control: no-store'); header('X-Robots-Tag: noindex'); header('Referrer-Policy: no-referrer');
if (!is_file(APP_ROOT . '/config.php')) { http_response_code(404); exit; }
require APP_ROOT . '/config.php';
require_once APP_ROOT . '/runtime/ms.php';
if (!defined('APP_TZ')) define('APP_TZ', 'Africa/Algiers'); date_default_timezone_set(APP_TZ);
$h = function ($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); };
$code = strtolower((string)($_GET['c'] ?? $_POST['c'] ?? '')); $jeton = (string)($_GET['t'] ?? $_POST['t'] ?? '');
$page = function ($corps) use ($h) { echo '<!doctype html><html lang="fr"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Choisir votre mot de passe</title><style>body{font:16px/1.5 system-ui,Segoe UI,Arial,sans-serif;max-width:460px;margin:3rem auto;padding:0 1rem;color:#16202b;background:#f3f6f8}h1{color:#1d4e5f;font-size:1.4rem}.card{background:#fff;border:1px solid #d9e0e7;border-radius:12px;padding:1.2rem}input,button{font:inherit;padding:.6rem .8rem;border-radius:8px;border:1px solid #9fb0bd;width:100%;box-sizing:border-box;margin:.2rem 0 .8rem}button{background:#1d4e5f;color:#fff;border-color:#1d4e5f;cursor:pointer}.ko{color:#b42318}.ok{color:#14803c}</style><body><div class="card">' . $corps . '</div></body></html>'; };
$invalide = function () use ($page) { sleep(1); http_response_code(404); $page('<h1>Lien invalide</h1><p>Ce lien n\'existe pas, a expiré ou a déjà été utilisé. Demandez une nouvelle invitation à votre fournisseur.</p>'); exit; };
if (!ms_valid_code($code) || !preg_match('/^[a-f0-9]{48}$/', $jeton) || !Ms::exists()) $invalide();
$inv = Ms::q('SELECT * FROM _ms_invites WHERE code = ?', [$code])->fetch();
if (!$inv || $inv['used'] || $inv['exp'] < time() || !hash_equals($inv['token_hash'], hash('sha256', $jeton))) $invalide();
$cl = Ms::client($code); if (!$cl || !empty($cl['archive']) || $cl['statut'] === 'suspendu') $invalide();
$err = '';
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $a = (string)($_POST['pw'] ?? ''); $b = (string)($_POST['pw2'] ?? '');
    if ($a !== $b) $err = 'Les deux mots de passe ne sont pas identiques.';
    else {
        try {
            require_once APP_ROOT . '/runtime/boot.php';
            Store::useTenant($code, $cl['prefix'], $cl['db_name'], false);
            $GLOBALS['checkPassword_']->call(null, [js_from_php($a)]); // règles de l'application (longueur, complexité)
            $salt = bin2hex(random_bytes(16));
            $hash = js_call($GLOBALS['Auth_'], 'hash_', $a, $salt);
            Store::update('Users', 'login', 'admin', new JsObj(['salt' => $salt, 'password_hash' => $hash, 'must_change_pw' => false, 'actif' => true]));
            Ms::q('UPDATE _ms_invites SET used = 1 WHERE code = ?', [$code]); Ms::audit('invitation', 'mot_de_passe_choisi', $code);
            $base = rtrim(defined('APP_URL') && APP_URL ? APP_URL : '', '/') . '/';
            $page('<h1>Mot de passe enregistré</h1><p class="ok">Votre espace est prêt.</p><p>Connectez-vous avec :<br>Code entreprise : <b>' . $h($code) . '</b><br>Identifiant : <b>admin</b></p><p><a href="' . $h($base) . '?c=' . $h($code) . '">Ouvrir l\'application</a></p>'); exit;
        } catch (Throwable $e) { $err = $e instanceof JsThrow ? js_str($e->v instanceof JsObj ? ($e->v->p['message'] ?? 'Mot de passe refusé.') : $e->v) : 'Impossible d\'enregistrer le mot de passe.'; if (!($e instanceof JsThrow)) error_log('[horeca] invitation ' . $e->getMessage()); }
    }
}
$page('<h1>Choisissez votre mot de passe</h1><p>Espace : <b>' . $h($cl['nom']) . '</b></p>' . ($err ? '<p class="ko">' . $h($err) . '</p>' : '') . '<form method="post" autocomplete="off"><input type="hidden" name="c" value="' . $h($code) . '"><input type="hidden" name="t" value="' . $h($jeton) . '"><label>Mot de passe<br><input type="password" name="pw" required autocomplete="new-password"></label><label>Confirmer<br><input type="password" name="pw2" required autocomplete="new-password"></label><button>Enregistrer</button></form>');
