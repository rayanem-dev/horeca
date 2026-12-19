<?php
/**
 * sauvegardes_hote.php — adaptateur Horeca de la brique « sauvegardes » (cœur runtime/Sauvegardes.php, identique à Sijil 3.69.0 / lib sauvegardes 3.0.x).
 * Espace = un client de l'annuaire (tables « _t_<code>_ » de la base principale, ou sa propre base) ; espace éditeur « ADMIN » = réglages et compte suprême (_ms_config, _ms_super).
 * Jamais dans une sauvegarde : l'annuaire des clients (_ms_clients), les paiements, le journal, les invitations, le cache. La démonstration (code « demo ») est exclue : remise à zéro chaque nuit.
 * Contenu d'un espace = zip (database.sql + rien d'autre : les documents sont dans la table « _files ») encodé en base64. database.sql est validé instruction par instruction
 * avant d'être joué (liste blanche : DROP / CREATE / INSERT sur les seules tables de l'espace) ; les tables des autres clients ne sont jamais touchées.
 */
require_once __DIR__ . '/Sauvegardes.php';

final class SauvegardesHoteHoreca implements SauvegardesHote {
    const EDITEUR = ['_ms_config', '_ms_super'];
    public function application(): string { return 'horeca'; }
    public function version(): string { $v = @json_decode((string)@file_get_contents(APP_ROOT . '/version.json'), true); return is_array($v) && isset($v['version']) ? (string)$v['version'] : '0'; }
    public function schema(): int { return 1; }
    public function espaces(): array {
        $o = ['ADMIN' => ['code' => 'ADMIN', 'nom' => 'Éditeur', 'prefixe' => '', 'portee' => 'editeur']];
        foreach (Ms::clients(false) as $c) {
            if ($c['code'] === 'demo' || (string)$c['prefix'] === '') continue;
            $k = strtoupper($c['code']);
            $o[$k] = ['code' => $k, 'nom' => (string)$c['nom'], 'prefixe' => (string)$c['prefix'], 'portee' => 'espace', 'client' => (string)$c['code'], 'db' => (string)($c['db_name'] ?? '')];
        }
        return $o;
    }
    /** Connexion de l'espace : base principale (éditeur) ou celle du client ; sélectionne aussi le client dans Store. */
    private static function pdo(array $e): PDO {
        if ($e['portee'] === 'editeur') return Ms::db();
        Store::useTenant($e['client'], $e['prefixe'], $e['db'] ?: null, false); return Store::connect();
    }
    /** Tables de l'espace : celles qui portent son préfixe, sauf le cache et celles d'un autre client dont le préfixe prolonge le sien (« _t_a_ » / « _t_a_b_ »). */
    public static function tables(array $e, PDO $pdo): array {
        if ($e['portee'] === 'editeur') return self::EDITEUR;
        $pre = $e['prefixe']; $autres = [];
        foreach (Ms::clients(true) as $c) if ($c['code'] !== $e['client'] && (string)$c['prefix'] !== '' && strpos($c['prefix'], $pre) === 0 && ($c['db_name'] ?? '') === ($e['db'] ?: '')) $autres[] = $c['prefix'];
        $out = [];
        foreach ($pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN) as $t) {
            if (strpos($t, $pre) !== 0 || strlen($t) === strlen($pre) || $t === $pre . '_cache') continue;
            foreach ($autres as $a) if (strpos($t, $a) === 0) continue 2;
            $out[] = $t;
        }
        return $out;
    }
    public function exporter(array $e): array {
        if (!class_exists('ZipArchive')) throw new SauvegardesErreur("L'extension ZIP de PHP est absente du serveur : demandez son activation à l'hébergeur");
        $pdo = self::pdo($e); $permis = self::tables($e, $pdo); $existantes = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
        $tmp = tempnam(sys_get_temp_dir(), 'hmsql'); $fh = fopen($tmp, 'wb'); $nt = 0; $nl = 0;
        fwrite($fh, '-- ' . $this->version() . ' · ' . gmdate('c') . "\nSET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS=0;\n");
        foreach ($permis as $t) {
            if (!in_array($t, $existantes, true)) continue;
            $create = $pdo->query('SHOW CREATE TABLE `' . $t . '`')->fetch(PDO::FETCH_NUM)[1]; $nt++;
            fwrite($fh, 'DROP TABLE IF EXISTS `' . $t . "`;\n" . preg_replace('/[ \t]*[\r\n]+[ \t]*/', ' ', $create) . ";\n");
            $st = $pdo->query('SELECT * FROM `' . $t . '`', PDO::FETCH_NUM); $lot = [];
            while (($r = $st->fetch()) !== false) {
                $lot[] = '(' . implode(',', array_map(fn($v) => $v === null ? 'NULL' : $pdo->quote((string)$v), $r)) . ')'; $nl++;
                if (count($lot) >= 100) { fwrite($fh, 'INSERT INTO `' . $t . '` VALUES ' . implode(',', $lot) . ";\n"); $lot = []; }
            }
            if ($lot) fwrite($fh, 'INSERT INTO `' . $t . '` VALUES ' . implode(',', $lot) . ";\n");
        }
        fwrite($fh, "SET FOREIGN_KEY_CHECKS=1;\n"); fclose($fh);
        $zf = tempnam(sys_get_temp_dir(), 'hmzip'); $z = new ZipArchive();
        if ($z->open($zf, ZipArchive::OVERWRITE) !== true) { @unlink($tmp); @unlink($zf); throw new SauvegardesErreur('Sauvegarde impossible'); }
        $z->addFile($tmp, 'database.sql'); $ok = $z->close();
        $b64 = $ok && is_file($zf) ? base64_encode((string)file_get_contents($zf)) : ''; @unlink($tmp); @unlink($zf);
        if ($b64 === '') throw new SauvegardesErreur('Sauvegarde impossible');
        return ['format' => 'horeca-zip', 'zip' => $b64, 'tables' => $nt, 'lignes' => $nl, 'fichiers' => 0];
    }
    /** Remplace l'espace par le contenu : tout est validé AVANT de toucher à la base. */
    public function importer(array $e, array $c): array {
        if (($c['format'] ?? '') !== 'horeca-zip' || !class_exists('ZipArchive')) throw new SauvegardesErreur('Contenu de sauvegarde inattendu');
        $zf = tempnam(sys_get_temp_dir(), 'hmimp'); file_put_contents($zf, (string)base64_decode((string)($c['zip'] ?? ''), true));
        $z = new ZipArchive(); if ($z->open($zf) !== true) { @unlink($zf); throw new SauvegardesErreur('Sauvegarde illisible'); }
        try {
            $sql = $z->getFromName('database.sql'); if ($sql === false || $z->numFiles !== 1) throw new SauvegardesErreur('Sauvegarde refusée : contenu inattendu dans le fichier');
            $pdo = self::pdo($e); $lignes = self::instructions($sql, self::tables($e, $pdo)); unset($sql);   // 1) tout valider avant de toucher à quoi que ce soit
            $pdo->exec('SET FOREIGN_KEY_CHECKS=0'); $n = 0;
            try { foreach ($lignes as $l) { $pdo->exec($l); $n++; } } finally { $pdo->exec('SET FOREIGN_KEY_CHECKS=1'); }
        } finally { $z->close(); @unlink($zf); }
        if ($e['portee'] === 'espace') Store::useTenant($e['client'], $e['prefixe'], $e['db'] ?: null, false);   // vide les caches de la couche de données
        return ['tables' => (int)($c['tables'] ?? 0), 'instructions' => $n, 'fichiers' => 0];
    }
    /** Verrou d'écriture : un seul espace restauré à la fois. */
    public function exclusif(callable $f) {
        $pdo = Ms::db(); $verrou = 'horeca_write_' . substr(md5(DB_HOST . DB_NAME), 0, 8);
        if (!$pdo->query("SELECT GET_LOCK('$verrou', 25)")->fetchColumn()) throw new SauvegardesErreur('Le serveur est occupé, réessayez dans un instant');
        try { return $f(); } finally { $pdo->query("DO RELEASE_LOCK('$verrou')"); }
    }
    /** Nom de l'entreprise affiché dans l'application (« raison sociale »), accepté en plus du code et du nom d'annuaire. */
    public function nomsConfirmation(array $e): array {
        if ($e['portee'] !== 'espace') return [];
        try { $pdo = self::pdo($e); $r = $pdo->query('SELECT raison_sociale FROM `' . $e['prefixe'] . 'Entreprise` LIMIT 1')->fetchColumn(); return $r ? [(string)$r] : []; } catch (Throwable $x) { return []; }
    }
    public function dossierDonnees(): string { return APP_STORAGE; }
    public function urlBase(): string {
        $b = defined('APP_URL') ? rtrim((string)APP_URL, '/') : ''; if ($b !== '') return $b;
        $h = (string)($_SERVER['HTTP_HOST'] ?? ''); if ($h !== '' && preg_match('/^[A-Za-z0-9.-]+(:\d+)?$/', $h)) return 'https://' . $h;
        throw new SauvegardesErreur('Adresse publique inconnue : renseignez APP_URL dans la configuration');
    }
    public function cleConfiguree(): string { return defined('BACKUP_KEY') ? (string)BACKUP_KEY : (string)getenv('HORECA_BACKUP_KEY'); }

    /** Découpe et valide ; renvoie la liste des instructions ou lève une erreur (rien n'est exécuté). Reprise du moteur de la brique (lib sauvegardes/Backup.php) : noms de tables entre accents graves, tirets admis (codes clients). */
    public static function instructions(string $sql, array $permis): array {
        $out = []; $bon = fn(string $t) => in_array($t, $permis, true);
        foreach (explode("\n", $sql) as $l) {
            $l = trim($l); if ($l === '' || strpos($l, '--') === 0) continue; $ok = false;
            if (preg_match('/^SET NAMES utf8mb4;$|^SET FOREIGN_KEY_CHECKS=[01];$/', $l)) $ok = true;
            elseif (preg_match('/^DROP TABLE IF EXISTS `([A-Za-z0-9_-]+)`;$/', $l, $m)) $ok = $bon($m[1]);
            elseif (preg_match('/^CREATE TABLE `([A-Za-z0-9_-]+)` \(/', $l, $m)) $ok = $bon($m[1]) && substr_count($l, ';') === 1 && substr($l, -1) === ';' && !preg_match('/\b(DROP|GRANT|TRIGGER|PROCEDURE|FUNCTION|DATABASE|OUTFILE|LOAD_FILE)\b/i', $l);
            elseif (preg_match('/^INSERT INTO `([A-Za-z0-9_-]+)` VALUES /', $l, $m)) $ok = $bon($m[1]) && substr($l, -1) === ';' && self::valeursValides(substr($l, strlen($m[0]), -1));
            if (!$ok) throw new SauvegardesErreur('Sauvegarde refusée : contenu inattendu dans le fichier');
            $out[] = $l;
        }
        return $out;
    }
    /** Vrai si $s est une suite de n-uplets (valeurs) : NULL, nombres, chaînes entre apostrophes ; rien d'autre. */
    public static function valeursValides(string $s): bool {
        $n = strlen($s); $i = 0;
        if ($n === 0) return false;
        while (true) {
            if ($i >= $n || $s[$i] !== '(') return false; $i++;
            while (true) {
                if ($i >= $n) return false;
                if ($s[$i] === "'") {
                    $i++;
                    while (true) {
                        if ($i >= $n) return false;
                        if ($s[$i] === '\\') { $i += 2; continue; }
                        if ($s[$i] === "'") { if (($s[$i + 1] ?? '') === "'") { $i += 2; continue; } $i++; break; }
                        $i++;
                    }
                } elseif (substr($s, $i, 4) === 'NULL') { $i += 4; }
                else { if (!preg_match('/\G-?\d+(?:\.\d+)?(?:[eE][-+]?\d+)?/', $s, $m, 0, $i)) return false; $i += strlen($m[0]); }
                if ($i >= $n) return false;
                if ($s[$i] === ',') { $i++; continue; }
                if ($s[$i] === ')') { $i++; break; }
                return false;
            }
            if ($i < $n && $s[$i] === ',') { $i++; continue; }
            return $i === $n;
        }
    }
}

/** PHP → JavaScript : tableau associatif = objet, liste = tableau. */
function sv_js($v) { if (!is_array($v)) return $v; if (array_is_list($v)) return new JsArr(array_map('sv_js', $v)); $o = new JsObj(); foreach ($v as $k => $x) $o->p[$k] = sv_js($x); return $o; }
/** Fonctions exposées au code métier (Sauvegardes_.run) : sauvegardes de l'entreprise de la session en cours, depuis l'écran du Gérant. Toujours bornées à SON espace. */
function js_install_sauvegardes() {
    Sauvegardes::hote(new SauvegardesHoteHoreca());
    $GLOBALS['Sauvegardes_'] = nobj([
        'run' => function ($action = null, $login = null, $p = null) {
            $action = js_str($action); $login = js_str($login); $code = strtoupper((string)Store::$tenant);
            $etat = [Store::$tenant, Store::$prefix, Store::$db, Store::$readonly];
            try {
                if ($code === '' || !isset(Sauvegardes::espaces()[$code])) return sv_js(['erreur' => $code === 'DEMO' ? 'Les sauvegardes ne sont pas disponibles dans la démonstration.' : 'Les sauvegardes sont disponibles pour les entreprises clientes (mode multi-entreprises).']);
                $id = $p instanceof JsObj ? js_str($p->p['id'] ?? '') : '';
                if (in_array($action, ['creer', 'supprimer', 'restaurer'], true) && Store::$readonly) return sv_js(['erreur' => 'Licence en lecture seule : modification impossible. Contactez votre fournisseur pour la renouveler.']);
                switch ($action) {
                    case 'etat':
                        $liste = array_map(fn($m) => ['id' => $m['id'], 'date' => $m['date'], 'taille' => $m['taille'], 'type' => $m['type'], 'garde' => $m['garde'] ?? ''], Sauvegardes::lister($code));
                        $auto = array_values(array_filter($liste, fn($m) => $m['type'] === 'auto'));
                        return sv_js(['liste' => $liste, 'prochaine' => Sauvegardes::prochaine(), 'age_heures' => $auto ? max(0, (int)floor((time() - strtotime($auto[0]['date'])) / 3600)) : null]);
                    case 'creer': Sauvegardes::creer($code, 'manuelle', $login); return sv_js(['ok' => true]);
                    case 'telecharger': return sv_js(Sauvegardes::fichier($id, $code));
                    case 'supprimer': Sauvegardes::supprimer($id, $code); return sv_js(['ok' => true]);
                    case 'restaurer': $r = Sauvegardes::restaurer($id, $code, $p instanceof JsObj ? js_str($p->p['confirme'] ?? '') : '', $login); return sv_js(['ok' => true] + $r);
                }
                return sv_js(['erreur' => 'Action inconnue.']);
            } catch (SauvegardesErreur $e) { return sv_js(['erreur' => $e->getMessage()]); }
            finally { Store::useTenant($etat[0], $etat[1], $etat[2], $etat[3]); }
        },
    ]);
}
