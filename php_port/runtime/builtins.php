<?php
/**
 * builtins.php — objets standards (Math, JSON, Object…) et services Apps Script réécrits pour PHP/MySQL
 * (Utilities, Session, PropertiesService, CacheService, LockService, DriveApp, HtmlService, Logger).
 */
function nfn($f) { return new JsFn(function ($t, ...$a) use ($f) { return $f(...$a); }); }
function nobj($methods) { $o = new JsObj(); foreach ($methods as $k => $f) $o->p[$k] = $f instanceof Closure ? nfn($f) : $f; return $o; }

// ───────── JSON ─────────
function js_from_php($v) {
    if ($v instanceof stdClass) { $o = new JsObj(); foreach (get_object_vars($v) as $k => $x) $o->p[$k] = js_from_php($x); return $o; }
    if (is_array($v)) return new JsArr(array_map('js_from_php', array_values($v)));
    return $v;
}
function js_json($v, $indent = '', $cur = '') {
    if ($v === null) return null;
    if ($v instanceof JsFn) return null; // les fonctions sont omises (comme JSON.stringify)
    if (is_bool($v)) return $v ? 'true' : 'false';
    if (is_int($v)) return (string)$v;
    if (is_float($v)) return is_nan($v) || is_infinite($v) ? 'null' : js_numstr($v);
    if (is_string($v)) return json_encode($v, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_LINE_TERMINATORS);
    if ($v instanceof JsDate) return is_nan($v->ms) ? 'null' : '"' . js_date_method($v, 'toISOString', []) . '"';
    $nl = $indent === '' ? '' : "\n"; $in = $cur . $indent; $sep = $indent === '' ? ',' : ',' . "\n" . $in; $col = $indent === '' ? ':' : ': ';
    if ($v instanceof JsArr) {
        if (!$v->a) return '[]';
        $parts = array_map(function ($x) use ($indent, $in) { $r = js_json($x, $indent, $in); return $r === null ? 'null' : $r; }, $v->a);
        return '[' . ($nl ? "\n" . $in : '') . implode($sep, $parts) . ($nl ? "\n" . $cur : '') . ']';
    }
    if ($v instanceof JsObj) {
        $parts = [];
        foreach ($v->p as $k => $x) { $r = js_json($x, $indent, $in); $parts[] = json_encode((string)$k, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . $col . ($r === null ? 'null' : $r); }
        if (!$parts) return '{}';
        return '{' . ($nl ? "\n" . $in : '') . implode($sep, $parts) . ($nl ? "\n" . $cur : '') . '}';
    }
    return null;
}

// ───────── Global objects ─────────
function js_install_builtins() {
    
    $GLOBALS['__classes'] = ['UserError_' => 'Error'];
    $num = function ($v) { return js_num($v); };
    $GLOBALS['Math'] = nobj([
        'round' => function ($x = null) { $x = js_num($x); if (is_nan($x) || is_infinite($x)) return $x; $r = floor($x + 0.5); return abs($r) < 9e15 ? (int)$r : $r; },
        'floor' => function ($x = null) { $x = js_num($x); if (is_nan($x) || is_infinite($x)) return $x; $r = floor($x); return abs($r) < 9e15 ? (int)$r : $r; },
        'ceil' => function ($x = null) { $x = js_num($x); if (is_nan($x) || is_infinite($x)) return $x; $r = ceil($x); return abs($r) < 9e15 ? (int)$r : $r; },
        'trunc' => function ($x = null) { $x = js_num($x); if (is_nan($x) || is_infinite($x)) return $x; return (int)$x; },
        'abs' => function ($x = null) { return abs(js_num($x)); },
        'sqrt' => function ($x = null) { return sqrt(js_num($x)); },
        'pow' => function ($a = null, $b = null) { return pow(js_num($a), js_num($b)); },
        'sign' => function ($x = null) { $x = js_num($x); return $x > 0 ? 1 : ($x < 0 ? -1 : $x); },
        'random' => function () { return mt_rand() / mt_getrandmax(); },
        'max' => function (...$a) { $m = -INF; foreach ($a as $x) { $x = js_num($x); if (is_nan($x)) return NAN; if ($x > $m) $m = $x; } return $m; },
        'min' => function (...$a) { $m = INF; foreach ($a as $x) { $x = js_num($x); if (is_nan($x)) return NAN; if ($x < $m) $m = $x; } return $m; },
        'PI' => M_PI,
    ]);
    $GLOBALS['Math']->p['PI'] = M_PI;
    $GLOBALS['JSON'] = nobj([
        'parse' => function ($s = null) { $r = json_decode(js_str($s)); if ($r === null && strtolower(trim(js_str($s))) !== 'null') throw new JsThrow(js_mkerr('Unexpected token in JSON', 'SyntaxError')); return js_from_php($r); },
        'stringify' => function ($v = null, $rep = null, $ind = null) { $i = is_int($ind) ? str_repeat(' ', $ind) : (is_string($ind) ? $ind : ''); return js_json($v, $i); },
    ]);
    $GLOBALS['Object'] = nobj([
        'keys' => function ($o = null) { return new JsArr(js_keys($o)); },
        'values' => function ($o = null) { return new JsArr($o instanceof JsObj ? array_values($o->p) : ($o instanceof JsArr ? $o->a : [])); },
        'entries' => function ($o = null) { $out = []; if ($o instanceof JsObj) foreach ($o->p as $k => $v) $out[] = new JsArr([(string)$k, $v]); return new JsArr($out); },
        'assign' => function ($t = null, ...$src) { foreach ($src as $s) if ($s instanceof JsObj) foreach ($s->p as $k => $v) $t->p[$k] = $v; return $t; },
        'freeze' => function ($o = null) { return $o; },
    ]);
    $GLOBALS['Array'] = new JsFn(function ($t, ...$a) { return js_new('Array', $a); });
    $GLOBALS['Array']->props['isArray'] = nfn(function ($v = null) { return $v instanceof JsArr; });
    $GLOBALS['Number'] = new JsFn(function ($t, $v = 0) { return js_num($v); });
    $GLOBALS['Number']->props = ['isFinite' => nfn(function ($v = null) { return js_isnum($v) && is_finite($v); }), 'isNaN' => nfn(function ($v = null) { return is_float($v) && is_nan($v); }),
        'isInteger' => nfn(function ($v = null) { return js_isnum($v) && is_finite($v) && floor($v) == $v; }), 'parseFloat' => nfn(function ($v = null) { return js_cf('parseFloat', $v); })];
    $GLOBALS['String'] = new JsFn(function ($t, $v = '') { return js_str($v); });
    $GLOBALS['Boolean'] = new JsFn(function ($t, $v = null) { return js_truthy($v); });
    $GLOBALS['Error'] = new JsFn(function ($t, $m = '') { return js_mkerr(js_str($m)); });
    $GLOBALS['Date'] = new JsFn(function ($t, ...$a) { return js_date_str(js_date_new([])); });
    $GLOBALS['Date']->props['now'] = nfn(function () { return js_date_now(); });
    $GLOBALS['isNaN'] = nfn(function ($v = null) { return is_nan(js_num($v)); });
    $GLOBALS['isFinite'] = nfn(function ($v = null) { return is_finite(js_num($v)); });
    $GLOBALS['parseFloat'] = nfn(function ($s = null) { if (preg_match('/^\s*([+-]?(?:\d+\.?\d*|\.\d+)(?:[eE][+-]?\d+)?)/', js_str($s), $m)) return $m[1] + 0; return NAN; });
    $GLOBALS['parseInt'] = nfn(function ($s = null, $radix = 10) {
        $s = trim(js_str($s)); $radix = $radix === null ? 10 : js_toint($radix); if ($radix === 0) $radix = 10;
        if ($radix === 16) $s = preg_replace('/^0[xX]/', '', $s);
        $digits = substr('0123456789abcdefghijklmnopqrstuvwxyz', 0, $radix);
        if (!preg_match('/^([+-]?)([' . $digits . ']+)/i', $s, $m)) return NAN;
        $v = intval($m[2], $radix); return $m[1] === '-' ? -$v : $v;
    });
    $GLOBALS['encodeURIComponent'] = nfn(function ($s = null) { return rawurlencode(js_str($s)); });
    $GLOBALS['decodeURIComponent'] = nfn(function ($s = null) { return rawurldecode(js_str($s)); });
    $GLOBALS['console'] = nobj(['error' => function (...$a) { error_log(implode(' ', array_map('js_str', $a))); }, 'log' => function (...$a) {}]);
    $GLOBALS['Logger'] = nobj(['log' => function ($m = null) { $line = js_str($m); $GLOBALS['__LOG'][] = $line; /* jamais écrit sur disque : il peut contenir un mot de passe temporaire */ }]);
    $GLOBALS['__LOG'] = [];

    // ── Apps Script : services réécrits ──
    $GLOBALS['Session'] = nobj(['getScriptTimeZone' => function () { return defined('APP_TZ') ? APP_TZ : 'Africa/Algiers'; },
        'getActiveUser' => function () { return nobj(['getEmail' => function () { return 'proprietaire'; }]); }, 'getEffectiveUser' => function () { return nobj(['getEmail' => function () { return 'proprietaire'; }]); }]);
    $GLOBALS['ScriptApp'] = nobj(['getService' => function () { return nobj(['getUrl' => function () { return defined('APP_URL') ? APP_URL : ''; }]); }]);
    $GLOBALS['LockService'] = nobj(['getScriptLock' => function () { return nobj(['waitLock' => function () {}, 'releaseLock' => function () {}]); }]);
    $GLOBALS['HtmlService'] = nobj(['createHtmlOutputFromFile' => function ($f = null) {
        $p = APP_ROOT . '/views/' . basename(js_str($f)) . '.html.php';
        return nobj(['getContent' => function () use ($p) { return js_read_view($p); }]);
    }]);
    $GLOBALS['PropertiesService'] = nobj(['getScriptProperties' => function () {
        return nobj(['getProperty' => function ($k = null) { return Store::propGet(js_str($k)); }, 'setProperty' => function ($k = null, $v = null) { Store::propSet(js_str($k), js_str($v)); }]);
    }]);
    $GLOBALS['CacheService'] = nobj(['getScriptCache' => function () {
        return nobj(['get' => function ($k = null) { return Store::cacheGet(js_str($k)); }, 'put' => function ($k = null, $v = null, $ttl = 600) { Store::cachePut(js_str($k), js_str($v), js_toint($ttl)); }, 'remove' => function ($k = null) { Store::cacheDel(js_str($k)); }]);
    }]);
    $bytes = function ($v) { if ($v instanceof JsArr) return implode('', array_map(function ($b) { return chr(((int)$b) & 255); }, $v->a)); return js_str($v); };
    $tobytes = function ($bin) { return new JsArr(array_map(function ($b) { return $b > 127 ? $b - 256 : $b; }, array_values(unpack('C*', $bin) ?: []))); };
    $GLOBALS['Utilities'] = nobj([
        'getUuid' => function () { $b = random_bytes(16); $b[6] = chr(ord($b[6]) & 0x0f | 0x40); $b[8] = chr(ord($b[8]) & 0x3f | 0x80); return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($b), 4)); },
        'sleep' => function ($ms = 0) { usleep(min(1000, js_toint($ms)) * 1000); },
        'base64Encode' => function ($v = null) use ($bytes) { return base64_encode($bytes($v)); },
        'base64Decode' => function ($s = null) use ($tobytes) { return $tobytes(base64_decode(js_str($s))); },
        'computeHmacSha256Signature' => function ($v = null, $k = null) use ($tobytes) { return $tobytes(hash_hmac('sha256', js_str($v), js_str($k), true)); },
        'newBlob' => function ($data = null, $type = 'application/octet-stream', $name = 'blob') use ($bytes) {
            $bin = $bytes($data); $t = js_str($type); $n = js_str($name);
            return nobj(['getBytes' => function () use ($data) { return $data; }, 'getContentType' => function () use ($t) { return $t; }, 'getName' => function () use ($n) { return $n; }, '__bin' => $bin]);
        },
        'formatDate' => function ($d = null, $tz = null, $fmt = 'yyyy-MM-dd') { return js_format_date($d, js_str($tz), js_str($fmt)); },
    ]);
    $GLOBALS['DriveApp'] = nobj([
        'createFile' => function ($blob = null) { $id = Store::fileCreate($blob->p['__bin'], js_str(js_call($blob, 'getContentType')), js_str(js_call($blob, 'getName'))); return js_drive_file($id); },
        'getFileById' => function ($id = null) { $id = js_str($id); if (!Store::fileExists($id)) throw new JsThrow(js_mkerr('Fichier introuvable : ' . $id)); return js_drive_file($id); },
    ]);
}
function js_drive_file($id) {
    return nobj([
        'getId' => function () use ($id) { return $id; },
        'getBlob' => function () use ($id) {
            $f = Store::fileGet($id); $bin = $f['data'];
            $bytes = new JsArr(array_map(function ($b) { return $b > 127 ? $b - 256 : $b; }, array_values(unpack('C*', $bin) ?: [])));
            return nobj(['getContentType' => function () use ($f) { return $f['mime']; }, 'getBytes' => function () use ($bytes) { return $bytes; }, 'getName' => function () use ($f) { return $f['name']; }]);
        },
        'setTrashed' => function () use ($id) { Store::fileDelete($id); },
        'getName' => function () use ($id) { return Store::fileGet($id)['name']; },
    ]);
}
function js_format_date($d, $tz, $fmt) {
    if (!($d instanceof JsDate)) $d = new JsDate(js_num($d));
    try { $zone = new DateTimeZone($tz ?: (defined('APP_TZ') ? APP_TZ : 'UTC')); } catch (Exception $e) { $zone = js_tz(); }
    $dt = js_dt($d->ms, $zone); $out = ''; $n = strlen($fmt); $i = 0;
    while ($i < $n) {
        $c = $fmt[$i];
        if ($c === "'") { $j = strpos($fmt, "'", $i + 1); if ($j === false) $j = $n; $lit = substr($fmt, $i + 1, $j - $i - 1); $out .= $lit === '' ? "'" : $lit; $i = $j + 1; continue; }
        if (ctype_alpha($c)) {
            $j = $i; while ($j < $n && $fmt[$j] === $c) $j++; $len = $j - $i;
            switch ($c) {
                case 'y': $out .= $len === 2 ? $dt->format('y') : $dt->format('Y'); break;
                case 'M': $out .= $len >= 3 ? $dt->format('M') : ($len === 2 ? $dt->format('m') : $dt->format('n')); break;
                case 'd': $out .= $len === 2 ? $dt->format('d') : $dt->format('j'); break;
                case 'H': $out .= $len === 2 ? $dt->format('H') : $dt->format('G'); break;
                case 'h': $out .= $len === 2 ? $dt->format('h') : $dt->format('g'); break;
                case 'm': $out .= $len === 2 ? $dt->format('i') : (string)(int)$dt->format('i'); break;
                case 's': $out .= $len === 2 ? $dt->format('s') : (string)(int)$dt->format('s'); break;
                case 'S': $out .= sprintf('%03d', (int)(fmod($d->ms, 1000) + 1000) % 1000); break;
                case 'E': $out .= $dt->format($len >= 4 ? 'l' : 'D'); break;
                case 'a': $out .= $dt->format('A'); break;
                case 'Z': $out .= $dt->format('O'); break;
                default: $out .= str_repeat($c, $len);
            }
            $i = $j; continue;
        }
        $out .= $c; $i++;
    }
    return $out;
}

/** Les écrans sont stockés en .html.php précédés d'une ligne qui interrompt l'exécution : une lecture directe par URL ne renvoie rien. */
function js_read_view($p) { if (!is_file($p)) return ''; $c = file_get_contents($p); return preg_replace('/^<\?php[^\n]*\?>\n/', '', $c, 1); }
