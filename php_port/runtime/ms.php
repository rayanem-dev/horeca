<?php
/**
 * ms.php — multisite : annuaire des clients, licences, journal, console de l'éditeur et route d'administration.
 * Chaque client a ses propres tables (préfixe « _t_<code>_ ») ou sa propre base MySQL ; l'annuaire vit dans la base principale (tables « _ms_… »).
 * Les tables « _ms_… » commencent par « _ » : la couche de données de l'application ne les voit jamais.
 */

// ───────── Règles de licence (fonctions pures, testées sans base) ─────────
const MS_GRACE_DEFAUT = 7;
/** Statut RÉEL appliqué : actif | essai | lecture_seule | suspendu | expire | archive, et l'accès correspondant (full | readonly | denied). */
function ms_state(array $c, string $today, int $grace = MS_GRACE_DEFAUT): array {
    if (!empty($c['archive'])) return ['statut' => 'archive', 'acces' => 'denied', 'fin' => null];
    if (($c['statut'] ?? '') === 'suspendu') return ['statut' => 'suspendu', 'acces' => 'denied', 'fin' => $c['licence_fin'] ?? null];
    $essai = ($c['statut'] ?? '') === 'essai';
    $fin = $essai ? ($c['essai_fin'] ?? null) : ($c['licence_fin'] ?? null);
    if (!$fin) return ['statut' => $essai ? 'essai' : 'actif', 'acces' => 'full', 'fin' => null]; // sans date : illimité
    if ($today <= $fin) return ['statut' => $essai ? 'essai' : 'actif', 'acces' => 'full', 'fin' => $fin];
    $limite = date('Y-m-d', strtotime($fin . ' +' . $grace . ' days'));
    if ($today <= $limite) return ['statut' => 'lecture_seule', 'acces' => 'readonly', 'fin' => $fin];
    return ['statut' => 'expire', 'acces' => 'denied', 'fin' => $fin];
}
function ms_valid_code(string $c): bool { return (bool)preg_match('/^[a-z0-9][a-z0-9_-]{1,19}$/', $c) && !in_array($c, ['admin', 'api', 'assets', 'ms', 'storage', 'support'], true); }
/** Prolonge une licence : depuis la fin en cours si elle n'est pas dépassée, sinon depuis aujourd'hui. */
function ms_extend(?string $fin, string $today, int $months): string { $base = ($fin && $fin >= $today) ? $fin : $today; return date('Y-m-d', strtotime($base . ' +' . $months . ' months')); }

final class Ms {
    static $pdo = null;
    static function db(): PDO {
        if (self::$pdo) return self::$pdo;
        $dsn = 'mysql:host=' . DB_HOST . ';port=' . (defined('DB_PORT') ? DB_PORT : 3306) . ';dbname=' . DB_NAME . ';charset=utf8mb4';
        return self::$pdo = new PDO($dsn, DB_USER, DB_PASS, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
    }
    static function q(string $sql, array $p = []): PDOStatement { $st = self::db()->prepare($sql); $st->execute($p); return $st; }
    static function schema(): void {
        static $done = false; if ($done) return; $done = true; $d = self::db(); $e = ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin';
        $d->exec("CREATE TABLE IF NOT EXISTS _ms_clients (code VARCHAR(20) NOT NULL PRIMARY KEY, nom VARCHAR(190) NOT NULL, contact_email VARCHAR(190) NULL, licence_type VARCHAR(12) NOT NULL DEFAULT 'essai', statut VARCHAR(12) NOT NULL DEFAULT 'essai', essai_fin DATE NULL, licence_fin DATE NULL, limite_utilisateurs INT NULL, db_name VARCHAR(64) NULL, prefix VARCHAR(40) NOT NULL DEFAULT '', note VARCHAR(500) NULL, archive TINYINT NOT NULL DEFAULT 0, created_at DATE NOT NULL)" . $e);
        $d->exec("CREATE TABLE IF NOT EXISTS _ms_config (k VARCHAR(40) NOT NULL PRIMARY KEY, v VARCHAR(255) NOT NULL)" . $e);
        $d->exec("CREATE TABLE IF NOT EXISTS _ms_super (login VARCHAR(40) NOT NULL PRIMARY KEY, hash VARCHAR(255) NOT NULL, created_at DATETIME NOT NULL)" . $e);
        $d->exec("CREATE TABLE IF NOT EXISTS _ms_audit (id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, at DATETIME NOT NULL, who VARCHAR(60) NOT NULL, event VARCHAR(40) NOT NULL, code VARCHAR(20) NOT NULL DEFAULT '', detail VARCHAR(255) NOT NULL DEFAULT '', KEY k_code (code))" . $e);
        $d->exec("CREATE TABLE IF NOT EXISTS _ms_payments (id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, code VARCHAR(20) NOT NULL, amount INT UNSIGNED NOT NULL DEFAULT 0, months TINYINT UNSIGNED NOT NULL DEFAULT 1, paid_at DATE NOT NULL, period_from DATE NOT NULL, period_to DATE NOT NULL, note VARCHAR(255) NULL, KEY k_code (code))" . $e);
        $d->exec("CREATE TABLE IF NOT EXISTS _ms_nonces (nonce VARCHAR(64) NOT NULL PRIMARY KEY, exp INT UNSIGNED NOT NULL, KEY k_exp (exp))" . $e);
        $d->exec("CREATE TABLE IF NOT EXISTS _ms_calls (id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, at DATETIME NOT NULL, ts INT UNSIGNED NOT NULL, ip VARCHAR(16) NOT NULL, route VARCHAR(20) NOT NULL, result VARCHAR(20) NOT NULL, KEY k_ts (ts))" . $e);
    }
    static function exists(): bool { try { return (bool)self::q("SELECT 1 FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = '_ms_clients'")->fetchColumn(); } catch (Throwable $e) { return false; } }
    /** Mode multisite actif : au moins un client est enregistré dans l'annuaire. */
    static function active(): bool { if (!self::exists()) return false; return (bool)self::q('SELECT 1 FROM _ms_clients WHERE archive = 0 LIMIT 1')->fetchColumn(); }
    static function client(string $code): ?array { if (!self::exists()) return null; $r = self::q('SELECT * FROM _ms_clients WHERE code = ?', [$code])->fetch(); return $r ?: null; }
    static function clients(bool $withArchived = true): array { self::schema(); return self::q('SELECT * FROM _ms_clients' . ($withArchived ? '' : ' WHERE archive = 0') . ' ORDER BY created_at DESC, code')->fetchAll(); }
    static function audit(string $who, string $event, string $code = '', string $detail = ''): void { try { self::schema(); self::q('INSERT INTO _ms_audit (at, who, event, code, detail) VALUES (NOW(), ?, ?, ?, ?)', [mb_substr($who, 0, 60), $event, $code, mb_substr($detail, 0, 255)]); } catch (Throwable $e) {} }
    static function config(string $k, $def = null) { try { return self::q('SELECT v FROM _ms_config WHERE k = ?', [$k])->fetchColumn() ?: $def; } catch (Throwable $e) { return $def; } }
    static function today(): string { return date('Y-m-d'); }
    /** Sélectionne le client pour la requête en cours ; renvoie [statut, message d'erreur éventuel]. */
    static function enter(string $code): array {
        $c = self::client($code);
        if (!$c) return [null, 'Entreprise inconnue.'];
        $st = ms_state($c, self::today());
        if ($st['acces'] === 'denied') return [$st, $st['statut'] === 'suspendu' ? 'Accès suspendu. Contactez votre fournisseur.' : 'Licence expirée. Contactez votre fournisseur pour la renouveler.'];
        Store::useTenant($code, $c['prefix'], $c['db_name'], $st['acces'] === 'readonly');
        return [$st, null];
    }
    // ── Statistiques d'un client, par SQL direct (sans charger l'application) ──
    static function stats(array $c): array {
        $out = ['utilisateurs' => null, 'derniere_connexion' => null];
        try {
            $pdo = self::db(); $pre = $c['prefix'];
            if (!empty($c['db_name'])) { $pdo = new PDO('mysql:host=' . DB_HOST . ';port=' . (defined('DB_PORT') ? DB_PORT : 3306) . ';dbname=' . $c['db_name'] . ';charset=utf8mb4', DB_USER, DB_PASS, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]); $pre = ''; }
            $t = '`' . $pre . 'Users`';
            $out['utilisateurs'] = (int)$pdo->query("SELECT COUNT(*) FROM $t WHERE actif = 'TRUE'")->fetchColumn();
            $m = $pdo->query("SELECT MAX(last_login) FROM $t")->fetchColumn();
            $out['derniere_connexion'] = $m ? (preg_match('/^\d{4}-\d\d-\d\dT[\d:.]+Z?$/', $m) ? $m : null) : null;
        } catch (Throwable $e) {}
        return $out;
    }
}
