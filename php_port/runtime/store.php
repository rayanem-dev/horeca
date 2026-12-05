<?php
/**
 * store.php — couche MySQL qui remplace Google Sheets : chaque « onglet » devient une table, chaque ligne une ligne SQL.
 * Interface identique à celle que le code métier utilisait (Db_.all, find, insert, insertMany, update, replace, flush_).
 * Les cellules sont stockées en texte ; à la lecture, les nombres et les booléens retrouvent leur type (comme dans Sheets).
 */
final class Store {
    static $pdo = null;
    static $colsCache = [];
    static $memo = [];
    // ── Multisite : chaque client a son jeu de tables (préfixe) ou sa propre base ──
    static $prefix = null, $db = null, $readonly = false, $blocked = false, $tenant = '';
    static function pfx() { return self::$prefix !== null ? self::$prefix : self::pfx(); }
    /** Sélectionne le client servi par cette requête (avant tout accès aux données). */
    static function useTenant($code, $prefix, $db = null, $readonly = false) {
        self::$tenant = (string)$code; self::$prefix = (string)$prefix; self::$db = $db ?: null; self::$readonly = (bool)$readonly; self::$blocked = false;
        self::$pdo = null; self::$colsCache = []; self::$memo = [];
    }
    /** Lecture seule (licence en période de grâce) : seules les écritures techniques de connexion et de journal restent permises. */
    static function guard($name, $patch = null) {
        if (!self::$readonly) return;
        if ($name === 'Audit_Log') return;
        if ($name === 'Parametres' && $patch === 'insert') return 'skip'; // valeur par défaut créée à la première lecture : ignorée, l'application retombe sur sa valeur par défaut
        if ($name === 'Users' && is_array($patch) && !array_diff(array_map('strval', array_keys($patch)), ['last_login'])) return;
        self::$blocked = true; if (defined('MS_DEBUG')) error_log('[ms-guard] ' . $name . ' ' . json_encode($patch));
        throw new JsThrow(js_mkerr('Licence en lecture seule : modification impossible.'));
    }

    static function connect() {
        if (self::$pdo) return self::$pdo;
        $dsn = 'mysql:host=' . DB_HOST . ';port=' . (defined('DB_PORT') ? DB_PORT : 3306) . ';dbname=' . (self::$db ?: DB_NAME) . ';charset=utf8mb4';
        self::$pdo = new PDO($dsn, DB_USER, DB_PASS, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_NUM, PDO::ATTR_EMULATE_PREPARES => false, PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4, time_zone = '+00:00'"]);
        return self::$pdo;
    }
    static function tn($name) { return '`' . self::pfx() . str_replace('`', '', $name) . '`'; }
    static function q($sql, $params = []) { $st = self::connect()->prepare($sql); $st->execute($params); return $st; }
    static function exists($name) { return (bool)self::q('SELECT 1 FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = ?', [self::pfx() . $name])->fetchColumn(); }

    // ── Définition des tables ──
    static function colType($c) { return preg_match('/(^|_)id$|^code$|^login$|^cle$|^role$|^statut|^date$|^type|^mois$|^numero$|^num_|^repas_type$/', $c) ? 'VARCHAR(255) NOT NULL DEFAULT \'\'' : 'LONGTEXT NOT NULL'; }
    static function createTable($name, $cols) {
        if (self::exists($name)) return;
        $defs = ['`_rid` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY'];
        foreach ($cols as $i => $c) $defs[] = '`' . $c . '` ' . self::colType($c);
        $idx = [];
        foreach ($cols as $i => $c) if (($i === 0 || substr($c, -3) === '_id') && strpos(self::colType($c), 'VARCHAR') === 0) $idx[] = 'KEY `k_' . $c . '` (`' . $c . '`)';
        self::connect()->exec('CREATE TABLE ' . self::tn($name) . ' (' . implode(', ', array_merge($defs, array_slice($idx, 0, 8))) . ') ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin');
        unset(self::$colsCache[$name]);
    }
    static function addColumns($name, $cols) {
        $have = self::columns($name); $miss = array_values(array_diff($cols, $have));
        if (!$miss) return;
        foreach ($miss as $c) self::connect()->exec('ALTER TABLE ' . self::tn($name) . ' ADD COLUMN `' . $c . '` ' . self::colType($c));
        unset(self::$colsCache[$name]); unset(self::$memo[$name]);
    }
    static function columns($name) {
        if (isset(self::$colsCache[$name])) return self::$colsCache[$name];
        $rows = self::q('SELECT column_name FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = ? ORDER BY ordinal_position', [self::pfx() . $name])->fetchAll(PDO::FETCH_COLUMN);
        $rows = array_values(array_filter($rows, function ($c) { return $c !== '_rid'; }));
        if (!$rows) throw new JsThrow(js_mkerr('Table introuvable : ' . $name));
        return self::$colsCache[$name] = $rows;
    }
    static function appTables() {
        $pre = self::pfx();
        $all = self::q('SELECT table_name FROM information_schema.tables WHERE table_schema = DATABASE() ORDER BY table_name')->fetchAll(PDO::FETCH_COLUMN);
        $out = [];
        foreach ($all as $t) { if ($pre !== '' && strpos($t, $pre) !== 0) continue; $n = substr($t, strlen($pre)); if ($n !== '' && $n[0] !== '_') $out[] = $n; }
        return $out;
    }

    // ── Typage à la lecture (comme Google Sheets) ──
    static function textCol($c) { return (bool)preg_match('/^(telephone|code|login|numero|num_.*|salt|password_hash|cle)$/', $c); }
    static function coerce($c, $v) {
        if ($v === '' || $v === null) return '';
        if ($v === 'TRUE') return true; if ($v === 'FALSE') return false;
        if (self::textCol($c)) return $v;
        $l = strlen($v);
        if ($l < 16 && ($v[0] === '-' || ctype_digit($v[0]) || $v[0] === '.') && preg_match('/^-?(0|[1-9]\d*)(\.\d+)?([eE][+-]?\d+)?$/', $v)) return (strpos($v, '.') === false && stripos($v, 'e') === false) ? (int)$v : (float)$v;
        return $v;
    }
    static function cell($v) {
        if ($v === null) return '';
        if (is_bool($v)) return $v ? 'TRUE' : 'FALSE';
        if (is_int($v) || is_float($v)) return js_numstr($v);
        if ($v instanceof JsDate) return js_format_date($v, '', "yyyy-MM-dd'T'HH:mm:ss");
        return js_str($v);
    }

    // ── Lecture / écriture des lignes ──
    static function raw($name) {
        if (isset(self::$memo[$name])) return self::$memo[$name];
        $cols = self::columns($name);
        $rows = self::q('SELECT `' . implode('`,`', $cols) . '` FROM ' . self::tn($name) . ' ORDER BY _rid')->fetchAll();
        $out = [];
        foreach ($rows as $r) { $empty = true; foreach ($r as $x) if ($x !== '' && $x !== null) { $empty = false; break; } if (!$empty) $out[] = $r; }
        return self::$memo[$name] = ['h' => $cols, 'rows' => $out];
    }
    static function objs($name) {
        $c = self::raw($name); $h = $c['h']; $out = [];
        foreach ($c['rows'] as $r) { $p = []; foreach ($h as $i => $k) $p[$k] = self::coerce($k, $r[$i]); $out[] = new JsObj($p); }
        return $out;
    }
    static function insertMany($name, $objs) {
        if (!$objs) return;
        if (self::guard($name, 'insert') === 'skip') return;
        $cols = self::columns($name); $n = count($cols); $pdo = self::connect();
        $ins = 'INSERT INTO ' . self::tn($name) . ' (`' . implode('`,`', $cols) . '`) VALUES ';
        foreach (array_chunk($objs, max(1, (int)floor(60000 / $n)), false) as $chunk) {
            $ph = '(' . implode(',', array_fill(0, $n, '?')) . ')'; $params = [];
            foreach ($chunk as $o) foreach ($cols as $k) $params[] = self::cell($o instanceof JsObj ? ($o->p[$k] ?? null) : null);
            self::q($ins . implode(',', array_fill(0, count($chunk), $ph)), $params);
        }
        unset(self::$memo[$name]);
    }
    static function update($name, $idCol, $id, $patch) {
        self::guard($name, $patch->p);
        $cols = self::columns($name); if (!in_array($idCol, $cols, true)) return false;
        $rows = self::q('SELECT _rid, `' . $idCol . '` FROM ' . self::tn($name) . ' WHERE `' . $idCol . '` = ? ORDER BY _rid', [self::cell($id)])->fetchAll();
        foreach ($rows as $r) {
            if ((string)$r[1] !== js_str($id)) continue;
            $sets = []; $params = [];
            foreach ($patch->p as $k => $v) if (in_array((string)$k, $cols, true)) { $sets[] = '`' . $k . '` = ?'; $params[] = self::cell($v); }
            if ($sets) { $params[] = $r[0]; self::q('UPDATE ' . self::tn($name) . ' SET ' . implode(', ', $sets) . ' WHERE _rid = ?', $params); }
            unset(self::$memo[$name]); return true;
        }
        return false;
    }
    static function replace($name, $dropFn, $newObjs) {
        self::guard($name . '#replace');
        $cols = self::columns($name);
        $rows = self::q('SELECT _rid, `' . implode('`,`', $cols) . '` FROM ' . self::tn($name) . ' ORDER BY _rid')->fetchAll();
        $drop = [];
        foreach ($rows as $r) {
            $p = []; foreach ($cols as $i => $k) $p[$k] = self::coerce($k, $r[$i + 1]);
            if (js_truthy(($dropFn->f)(null, new JsObj($p)))) $drop[] = $r[0];
        }
        foreach (array_chunk($drop, 500) as $ch) self::q('DELETE FROM ' . self::tn($name) . ' WHERE _rid IN (' . implode(',', array_fill(0, count($ch), '?')) . ')', $ch);
        unset(self::$memo[$name]);
        self::insertMany($name, $newObjs);
    }
    static function count($name) { if (!self::exists($name)) return 0; return (int)self::q('SELECT COUNT(*) FROM ' . self::tn($name))->fetchColumn(); }
    static function truncate($name) { self::guard($name . '#truncate'); self::connect()->exec('TRUNCATE TABLE ' . self::tn($name)); unset(self::$memo[$name]); }
    static function flush($name = null) { if ($name) unset(self::$memo[$name]); else self::$memo = []; }

    // ── Propriétés, cache, fichiers ──
    static function sys() {
        static $ok = false; if ($ok) return; $ok = true; $p = self::connect();
        $p->exec('CREATE TABLE IF NOT EXISTS ' . self::tn('_props') . ' (k VARCHAR(190) NOT NULL PRIMARY KEY, v LONGTEXT NOT NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin');
        $p->exec('CREATE TABLE IF NOT EXISTS ' . self::tn('_cache') . ' (k VARCHAR(190) NOT NULL PRIMARY KEY, v LONGTEXT NOT NULL, exp BIGINT NOT NULL, KEY ke (exp)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin');
        $p->exec('CREATE TABLE IF NOT EXISTS ' . self::tn('_files') . ' (id VARCHAR(64) NOT NULL PRIMARY KEY, name VARCHAR(255) NOT NULL, mime VARCHAR(100) NOT NULL, data LONGBLOB NOT NULL, created_at BIGINT NOT NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
    }
    static function propGet($k) { self::sys(); $v = self::q('SELECT v FROM ' . self::tn('_props') . ' WHERE k = ?', [$k])->fetchColumn(); return $v === false ? null : $v; }
    static function propSet($k, $v) { self::sys(); self::q('REPLACE INTO ' . self::tn('_props') . ' (k, v) VALUES (?, ?)', [$k, $v]); }
    static function cacheGet($k) { self::sys(); $v = self::q('SELECT v FROM ' . self::tn('_cache') . ' WHERE k = ? AND exp > ?', [$k, time()])->fetchColumn(); return $v === false ? null : $v; }
    static function cachePut($k, $v, $ttl) { self::sys(); self::q('REPLACE INTO ' . self::tn('_cache') . ' (k, v, exp) VALUES (?, ?, ?)', [$k, $v, time() + max(1, $ttl)]); if (mt_rand(1, 50) === 1) self::q('DELETE FROM ' . self::tn('_cache') . ' WHERE exp < ?', [time()]); }
    static function cacheDel($k) { self::sys(); self::q('DELETE FROM ' . self::tn('_cache') . ' WHERE k = ?', [$k]); }
    static function fileCreate($bin, $mime, $name) { self::sys(); $id = bin2hex(random_bytes(16)); self::q('INSERT INTO ' . self::tn('_files') . ' (id, name, mime, data, created_at) VALUES (?, ?, ?, ?, ?)', [$id, $name, $mime, $bin, time()]); return $id; }
    static function fileExists($id) { self::sys(); return (bool)self::q('SELECT 1 FROM ' . self::tn('_files') . ' WHERE id = ?', [$id])->fetchColumn(); }
    static function fileGet($id) { self::sys(); $r = self::q('SELECT name, mime, data FROM ' . self::tn('_files') . ' WHERE id = ?', [$id])->fetch(PDO::FETCH_ASSOC); if (!$r) throw new JsThrow(js_mkerr('Fichier introuvable')); return $r; }
    static function fileDelete($id) { self::sys(); self::q('DELETE FROM ' . self::tn('_files') . ' WHERE id = ?', [$id]); }

    // ── Sauvegardes (fichiers JSON compressés dans storage/backups) ──
    static function backupDir() { $d = APP_STORAGE . '/backups' . (self::$tenant !== '' ? '/' . preg_replace('/[^a-z0-9_-]/', '', self::$tenant) : ''); if (!is_dir($d)) @mkdir($d, 0775, true); return $d; }
    static function backup($name) {
        $dump = ['version' => 1, 'created' => date('c'), 'tables' => []];
        foreach (self::appTables() as $t) { $cols = self::columns($t); $dump['tables'][$t] = ['cols' => $cols, 'rows' => self::q('SELECT `' . implode('`,`', $cols) . '` FROM ' . self::tn($t) . ' ORDER BY _rid')->fetchAll()]; }
        $dump['props'] = self::q('SELECT k, v FROM ' . self::tn('_props'))->fetchAll(); self::sys();
        $id = preg_replace('/[^A-Za-z0-9._-]+/', '_', $name) . '--' . bin2hex(random_bytes(6)); // suffixe aléatoire : le nom du fichier ne se devine pas
        file_put_contents(self::backupDir() . '/' . $id . '.json.gz', gzencode(json_encode($dump, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE), 6));
        return ['id' => $id, 'url' => ''];
    }
    static function listBackups() {
        $out = [];
        foreach (glob(self::backupDir() . '/*.json.gz') ?: [] as $f) { $b = basename($f, '.json.gz'); $out[] = new JsObj(['id' => $b, 'name' => preg_replace('/--[0-9a-f]{12}$/', '', $b), 'date' => gmdate('Y-m-d\TH:i:s.000\Z', filemtime($f)), 'url' => '']); }
        return new JsArr($out);
    }
    static function restore($id) {
        if (!preg_match('/^[A-Za-z0-9._-]+$/', $id)) return -1;
        $f = self::backupDir() . '/' . $id . '.json.gz'; if (!is_file($f)) return -1;
        $dump = json_decode(gzdecode(file_get_contents($f)), true); if (!$dump) return -1;
        $n = 0; $pdo = self::connect();
        foreach ($dump['tables'] as $t => $d) {
            if (!self::exists($t)) continue;
            $have = self::columns($t); $cols = array_values(array_intersect($d['cols'], $have)); if (!$cols) continue;
            $pdo->exec('DELETE FROM ' . self::tn($t));
            $idx = array_map(function ($c) use ($d) { return array_search($c, $d['cols']); }, $cols);
            foreach (array_chunk($d['rows'], max(1, (int)floor(60000 / count($cols)))) as $ch) {
                $ph = '(' . implode(',', array_fill(0, count($cols), '?')) . ')'; $params = [];
                foreach ($ch as $r) foreach ($idx as $i) $params[] = $r[$i];
                self::q('INSERT INTO ' . self::tn($t) . ' (`' . implode('`,`', $cols) . '`) VALUES ' . implode(',', array_fill(0, count($ch), $ph)), $params);
            }
            $n++;
        }
        self::$memo = []; self::$colsCache = [];
        return $n;
    }
    static function optimize() { $n = 0; foreach (self::appTables() as $t) { try { self::q('OPTIMIZE TABLE ' . self::tn($t))->fetchAll(); $n++; } catch (Exception $e) {} } return $n; }
    static function tables() {
        $out = [];
        foreach (self::appTables() as $t) $out[] = new JsObj(['name' => $t, 'lignes' => self::count($t), 'colonnes' => count(self::columns($t))]);
        return new JsArr($out);
    }
}

// ───────── Objets natifs exposés au code métier ─────────
function js_install_store() {
    
    $GLOBALS['Db_'] = nobj([
        'all' => function ($n = null) { return new JsArr(Store::objs(js_str($n))); },
        'find' => function ($n = null, $fn = null) { foreach (Store::objs(js_str($n)) as $i => $o) if (js_truthy(($fn->f)(null, $o, $i))) return $o; return null; },
        'insert' => function ($n = null, $o = null) { Store::insertMany(js_str($n), [$o]); },
        'insertMany' => function ($n = null, $a = null) { Store::insertMany(js_str($n), $a->a); },
        'update' => function ($n = null, $k = null, $v = null, $p = null) { return Store::update(js_str($n), js_str($k), $v, $p); },
        'replace' => function ($n = null, $drop = null, $add = null) { Store::replace(js_str($n), $drop, $add->a); },
        'flush_' => function ($n = null) { Store::flush($n === null ? null : js_str($n)); },
    ]);
    $GLOBALS['Store_'] = nobj([
        'count' => function ($n = null) { return Store::count(js_str($n)); },
        'truncate' => function ($n = null) { Store::truncate(js_str($n)); },
        'backup' => function ($n = null) { return new JsObj(Store::backup(js_str($n))); },
        'listBackups' => function () { return Store::listBackups(); },
        'restore' => function ($id = null) { return Store::restore(js_str($id)); },
        'optimize' => function () { return Store::optimize(); },
        'tables' => function () { return Store::tables(); },
    ]);
    $GLOBALS['createSheetIfMissing_'] = nfn(function ($n = null, $cols = null) { Store::createTable(js_str($n), explode(',', js_str($cols))); });
    $GLOBALS['addColumnsIfMissing_'] = nfn(function ($n = null, $cols = null) { Store::addColumns(js_str($n), $cols->a); });
}
