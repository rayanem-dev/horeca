<?php
/**
 * js.php — noyau d'exécution : reproduit en PHP les comportements de JavaScript dont le code de l'application a besoin
 * (objets, tableaux, fonctions, égalités, conversions, chaînes, dates, expressions régulières).
 * Le code métier PHP du dossier generated/ est produit automatiquement à partir des fichiers .gs : ne pas le modifier à la main.
 */
error_reporting(E_ALL & ~E_WARNING & ~E_NOTICE & ~E_DEPRECATED);
ini_set('precision', '-1');
ini_set('serialize_precision', '-1');
mb_internal_encoding('UTF-8');

final class JsThrow extends Exception {
    public $v;
    function __construct($v) { $this->v = $v; parent::__construct(is_object($v) && $v instanceof JsObj ? js_str($v->p['message'] ?? '') : js_str($v)); }
}

#[AllowDynamicProperties]
final class JsObj {
    public $p = [];
    public $cls = null;
    function __construct($p = [], $cls = null) { $this->p = $p; $this->cls = $cls; }
}

final class JsArr {
    public $a = [];
    function __construct($a = []) { $this->a = $a; }
}

final class JsFn {
    public $f;
    public $props = [];
    function __construct($f) { $this->f = $f; }
    function call($t, $args) { return ($this->f)($t, ...$args); }
}

final class JsRegExp {
    public $src, $flags, $pcre, $global;
    function __construct($src, $flags) {
        $this->src = $src; $this->flags = $flags; $this->global = strpos($flags, 'g') !== false;
        $p = preg_replace_callback('/\\\\u([0-9a-fA-F]{4})/', function ($m) { return '\\x{' . $m[1] . '}'; }, $src);
        $p = str_replace('~', '\\~', $p);
        $f = 'uD'; foreach (['i', 'm', 's'] as $c) if (strpos($flags, $c) !== false) $f .= $c;
        $this->pcre = '~' . $p . '~' . $f;
    }
}

final class JsDate {
    public $ms;
    function __construct($ms) { $this->ms = $ms; }
}

// ───────────────────────── Conversions ─────────────────────────
function js_truthy($v) {
    if ($v === null || $v === false || $v === '' || $v === 0) return false;
    if (is_float($v)) return !($v == 0 || is_nan($v));
    return true;
}
function js_isnum($v) { return is_int($v) || is_float($v); }
function js_numstr($v) {
    if (is_int($v)) return (string)$v;
    if (is_nan($v)) return 'NaN';
    if (is_infinite($v)) return $v > 0 ? 'Infinity' : '-Infinity';
    if ($v == floor($v) && abs($v) < 1e21) return $v == 0 ? '0' : sprintf('%.0f', $v);
    $s = (string)$v;
    if (strpos($s, 'E') !== false) {
        if (abs($v) >= 1e-6 && abs($v) < 1) return rtrim(rtrim(sprintf('%.20f', $v), '0'), '.');
        return strtolower(preg_replace('/\.0(?=E)/', '', $s));
    }
    return $s;
}
function js_str($v) {
    if (is_string($v)) return $v;
    if ($v === null) return 'undefined';
    if ($v === true) return 'true';
    if ($v === false) return 'false';
    if (is_int($v) || is_float($v)) return js_numstr($v);
    if ($v instanceof JsArr) return implode(',', array_map(function ($x) { return $x === null ? '' : js_str($x); }, $v->a));
    if ($v instanceof JsObj) {
        if ($v->cls === 'Error' || $v->cls === 'UserError_') return js_str($v->p['name'] ?? 'Error') . ': ' . js_str($v->p['message'] ?? '');
        $f = $v->p['toString'] ?? null; if ($f instanceof JsFn) return js_str($f->call($v, []));
        return '[object Object]';
    }
    if ($v instanceof JsDate) return js_date_str($v);
    if ($v instanceof JsFn) return 'function () { [native code] }';
    if ($v instanceof JsRegExp) return '/' . $v->src . '/' . $v->flags;
    return '';
}
function js_num($v) {
    if (is_int($v) || is_float($v)) return $v;
    if ($v === null) return NAN;
    if ($v === true) return 1;
    if ($v === false) return 0;
    if (is_string($v)) {
        $t = trim($v, " \t\n\r\0\x0B\xC2\xA0");
        if ($t === '') return 0;
        if (preg_match('/^[+-]?(\d+\.?\d*|\.\d+)([eE][+-]?\d+)?$/', $t)) return $t + 0;
        if (preg_match('/^0[xX][0-9a-fA-F]+$/', $t)) return hexdec($t);
        if ($t === 'Infinity' || $t === '+Infinity') return INF;
        if ($t === '-Infinity') return -INF;
        return NAN;
    }
    if ($v instanceof JsDate) return $v->ms;
    if ($v instanceof JsArr) { $n = count($v->a); return $n === 0 ? 0 : ($n === 1 ? js_num($v->a[0]) : NAN); }
    return NAN;
}
function js_toint($v) { $n = js_num($v); if (is_nan($n)) return 0; if (is_infinite($n)) return $n > 0 ? PHP_INT_MAX : PHP_INT_MIN; return (int)($n < 0 ? ceil($n) : floor($n)); }
function js_prim($v) { return $v instanceof JsDate ? $v->ms : $v; }

function js_add($a, $b) {
    if (is_int($a) && is_int($b)) return $a + $b;
    if ($a instanceof JsDate) $a = js_date_str($a);
    if ($b instanceof JsDate) $b = js_date_str($b);
    if (is_string($a) || is_string($b) || $a instanceof JsObj || $b instanceof JsObj || $a instanceof JsArr || $b instanceof JsArr || $a instanceof JsFn || $b instanceof JsFn) return js_str($a) . js_str($b);
    return js_num($a) + js_num($b);
}
function js_sub($a, $b) { return js_num($a) - js_num($b); }
function js_mul($a, $b) { return js_num($a) * js_num($b); }
function js_div($a, $b) { $x = js_num($a); $y = js_num($b); if ($y == 0) { if ($x == 0 || is_nan($x)) return NAN; return ($x > 0) === (is_float($y) ? (1 / $y > 0) : true) ? INF : -INF; } $r = $x / $y; return $r; }
function js_mod($a, $b) { $x = js_num($a); $y = js_num($b); if ($y == 0 || is_nan($x) || is_nan($y) || is_infinite($x)) return NAN; if (is_infinite($y)) return $x; if (is_int($x) && is_int($y)) return $x % $y; return fmod($x, $y); }
function js_neg($a) { $x = js_num($a); return is_int($x) ? ($x === 0 ? -0.0 : -$x) : -$x; }
function js_xor($a, $b) { return js_toint($a) ^ js_toint($b); }
function js_bor($a, $b) { return js_toint($a) | js_toint($b); }
function js_band($a, $b) { return js_toint($a) & js_toint($b); }
function js_shl($a, $b) { return js_toint($a) << (js_toint($b) & 31); }
function js_shr($a, $b) { return js_toint($a) >> (js_toint($b) & 31); }
function js_lt($a, $b) {
    $a = js_prim($a); $b = js_prim($b);
    if (is_string($a) && is_string($b)) return strcmp($a, $b) < 0;
    $x = js_num($a); $y = js_num($b); return $x < $y;
}
function js_gt($a, $b) { return js_lt($b, $a); }
function js_le($a, $b) {
    $a = js_prim($a); $b = js_prim($b);
    if (is_string($a) && is_string($b)) return strcmp($a, $b) <= 0;
    $x = js_num($a); $y = js_num($b); return $x <= $y;
}
function js_ge($a, $b) { return js_le($b, $a); }
function js_seq($a, $b) {
    if (is_string($a)) return is_string($b) && $a === $b;
    if (is_int($a) || is_float($a)) return (is_int($b) || is_float($b)) && $a == $b;
    if ($a === null) return $b === null;
    if (is_bool($a)) return $a === $b;
    return $a === $b;
}
function js_eq($a, $b) {
    if ($a === null || $b === null) return $a === null && $b === null;
    if (is_bool($a)) return js_eq($a ? 1 : 0, $b);
    if (is_bool($b)) return js_eq($a, $b ? 1 : 0);
    $ap = js_isnum($a) || is_string($a); $bp = js_isnum($b) || is_string($b);
    if ($ap && $bp) { if (is_string($a) && is_string($b)) return $a === $b; return js_num($a) == js_num($b); }
    if ($a instanceof JsDate && $bp) return js_eq($a->ms, $b);
    if ($b instanceof JsDate && $ap) return js_eq($a, $b->ms);
    if ($ap && !$bp) return js_eq($a, js_str($b));
    if (!$ap && $bp) return js_eq(js_str($a), $b);
    return $a === $b;
}
function js_typeof($v) {
    if ($v === null) return 'undefined';
    if (is_bool($v)) return 'boolean';
    if (is_int($v) || is_float($v)) return 'number';
    if (is_string($v)) return 'string';
    if ($v instanceof JsFn) return 'function';
    return 'object';
}
function js_typeof_g($name) { return isset($GLOBALS[$name]) ? js_typeof($GLOBALS[$name]) : 'undefined'; }
function js_instanceof($v, $cls) {
    if ($cls === 'Date') return $v instanceof JsDate;
    if ($cls === 'Array') return $v instanceof JsArr;
    if (!($v instanceof JsObj)) return false;
    for ($c = $v->cls; $c; $c = ($GLOBALS['__classes'][$c] ?? null)) if ($c === $cls) return true;
    return false;
}
function js_sequence(...$a) { return $a ? $a[count($a) - 1] : null; }

// ───────────────────────── Objets / tableaux ─────────────────────────
function js_obj($p = []) { return new JsObj($p); }
function js_arr($a = []) { return new JsArr($a); }
function js_key($k) {
    if (is_string($k) || is_int($k)) return $k;
    if (is_float($k)) return $k == floor($k) && abs($k) < 1e15 ? (int)$k : js_numstr($k);
    return js_str($k);
}
function js_idx($k) {
    if (is_int($k)) return $k;
    if (is_float($k)) return $k == floor($k) ? (int)$k : null;
    if (is_string($k) && $k !== '' && ctype_digit($k) && ($k === '0' || $k[0] !== '0')) return (int)$k;
    return null;
}
function js_len($v) {
    if ($v instanceof JsArr) return count($v->a);
    if (is_string($v)) return mb_strlen($v);
    if ($v instanceof JsObj) return $v->p['length'] ?? null;
    if ($v === null) throw js_typeerr("Cannot read properties of undefined (reading 'length')");
    return null;
}
function js_get($o, $k) {
    if ($o instanceof JsObj) { $k = js_key($k); return $o->p[$k] ?? null; }
    if ($o instanceof JsArr) {
        $i = js_idx($k); if ($i !== null) return $o->a[$i] ?? null;
        if ($k === 'length') return count($o->a);
        return null;
    }
    if (is_string($o)) {
        $i = js_idx($k); if ($i !== null) { return $i < mb_strlen($o) ? mb_substr($o, $i, 1) : null; }
        if ($k === 'length') return mb_strlen($o);
        return null;
    }
    if ($o === null) throw js_typeerr("Cannot read properties of undefined (reading '" . js_str($k) . "')");
    if ($o instanceof JsFn) return $o->props[js_key($k)] ?? null;
    if ($o instanceof JsRegExp) { if ($k === 'source') return $o->src; if ($k === 'lastIndex') return 0; }
    return null;
}
function js_set($o, $k, $v) {
    if ($o instanceof JsObj) { $o->p[js_key($k)] = $v; return $v; }
    if ($o instanceof JsArr) {
        $i = js_idx($k);
        if ($i !== null) { $n = count($o->a); if ($i > $n) for ($j = $n; $j < $i; $j++) $o->a[$j] = null; $o->a[$i] = $v; }
        elseif ($k === 'length') { $n = js_toint($v); $o->a = array_slice($o->a, 0, $n); for ($j = count($o->a); $j < $n; $j++) $o->a[$j] = null; }
        return $v;
    }
    if ($o instanceof JsFn) { $o->props[js_key($k)] = $v; return $v; }
    if ($o === null) throw js_typeerr("Cannot set properties of undefined (setting '" . js_str($k) . "')");
    return $v;
}
function js_upd($o, $k, $d, $prefix) { $old = js_num(js_get($o, $k)); $new = $old + $d; js_set($o, $k, $new); return $prefix ? $new : $old; }
function js_delete($o, $k) {
    if ($o instanceof JsObj) unset($o->p[js_key($k)]);
    elseif ($o instanceof JsArr) { $i = js_idx($k); if ($i !== null) $o->a[$i] = null; }
    return true;
}
function js_in($k, $o) {
    if ($o instanceof JsObj) return array_key_exists(js_key($k), $o->p);
    if ($o instanceof JsArr) { $i = js_idx($k); return $i !== null && $i < count($o->a); }
    return false;
}
function js_keys($o) {
    if ($o instanceof JsObj) { $out = []; foreach ($o->p as $k => $_) $out[] = (string)$k; return $out; }
    if ($o instanceof JsArr) return array_map('strval', array_keys($o->a));
    if (is_string($o)) return array_map('strval', array_keys(mb_str_split($o)));
    return [];
}
function js_typeerr($msg) { $e = new JsObj(['name' => 'TypeError', 'message' => $msg, 'stack' => ''], 'TypeError'); return new JsThrow($e); }
function js_mkerr($msg, $cls = 'Error') { return new JsObj(['name' => $cls === 'UserError_' ? 'Error' : $cls, 'message' => $msg, 'stack' => ''], $cls); }
function js_err($ex) {
    if ($ex instanceof JsThrow) return $ex->v;
    return js_mkerr($ex->getMessage() . ' @' . basename($ex->getFile()) . ':' . $ex->getLine(), 'Error');
}
function js_defclass($name, $parent) { $GLOBALS['__classes'][$name] = $parent; }
function js_new($name, $args) {
    switch ($name) {
        case 'Date': return js_date_new($args);
        case 'Error': return js_mkerr(js_str($args[0] ?? ''));
        case 'Array': { if (count($args) === 1 && js_isnum($args[0])) return new JsArr(array_fill(0, (int)$args[0], null)); return new JsArr($args); }
        case 'Object': return new JsObj();
        case 'RegExp': return new JsRegExp(js_str($args[0] ?? ''), js_str($args[1] ?? ''));
    }
    if (isset($GLOBALS['__classes'][$name])) return js_mkerr(js_str($args[0] ?? ''), $name);
    throw js_typeerr($name . ' is not a constructor');
}

// ───────────────────────── Appels ─────────────────────────
function js_callf($f, ...$args) {
    if ($f instanceof JsFn) return ($f->f)(null, ...$args);
    throw js_typeerr(js_typeof($f) . ' is not a function');
}
function js_cf($name, ...$args) {
    $f = $GLOBALS[$name] ?? null;
    if ($f instanceof JsFn) return ($f->f)(null, ...$args);
    throw js_typeerr($name . ' is not a function');
}
function js_call($o, $m, ...$args) {
    if ($o instanceof JsObj) {
        $f = $o->p[$m] ?? null;
        if ($f instanceof JsFn) return ($f->f)($o, ...$args);
        switch ($m) {
            case 'hasOwnProperty': return array_key_exists(js_key($args[0] ?? null), $o->p);
            case 'toString': return js_str($o);
        }
        throw js_typeerr(js_str($m) . ' is not a function');
    }
    if ($o instanceof JsArr) return js_arr_method($o, $m, $args);
    if (is_string($o)) return js_str_method($o, $m, $args);
    if (js_isnum($o)) return js_num_method($o, $m, $args);
    if ($o instanceof JsFn) {
        if ($m === 'call') return ($o->f)($args[0] ?? null, ...array_slice($args, 1));
        if ($m === 'apply') return ($o->f)($args[0] ?? null, ...(($args[1] ?? null) instanceof JsArr ? $args[1]->a : []));
        if ($m === 'bind') { $t = $args[0] ?? null; $pre = array_slice($args, 1); return new JsFn(function ($_t, ...$r) use ($o, $t, $pre) { return ($o->f)($t, ...$pre, ...$r); }); }
        $f = $o->props[$m] ?? null; if ($f instanceof JsFn) return ($f->f)($o, ...$args);
    }
    if ($o instanceof JsDate) return js_date_method($o, $m, $args);
    if ($o instanceof JsRegExp) {
        if ($m === 'test') return preg_match($o->pcre, js_str($args[0] ?? null)) === 1;
        if ($m === 'exec') return js_regex_exec($o, js_str($args[0] ?? null));
    }
    if (is_bool($o) && $m === 'toString') return $o ? 'true' : 'false';
    throw js_typeerr("Cannot read properties of " . ($o === null ? 'undefined' : 'value') . " (reading '" . js_str($m) . "')");
}

// ───────────────────────── Tableaux ─────────────────────────
function js_fncall($f, $args) { if (!($f instanceof JsFn)) throw js_typeerr(js_typeof($f) . ' is not a function'); return ($f->f)(null, ...$args); }
function js_arr_method(JsArr $o, $m, $args) {
    $a = &$o->a;
    switch ($m) {
        case 'push': foreach ($args as $x) $a[] = $x; return count($a);
        case 'pop': return array_pop($a);
        case 'shift': return array_shift($a);
        case 'unshift': array_unshift($a, ...$args); return count($a);
        case 'slice': { $n = count($a); $s = js_toint($args[0] ?? 0); $e = isset($args[1]) ? js_toint($args[1]) : $n; if ($s < 0) $s = max(0, $n + $s); if ($e < 0) $e = max(0, $n + $e); return new JsArr(array_values(array_slice($a, $s, max(0, $e - $s)))); }
        case 'splice': {
            $n = count($a); $s = js_toint($args[0] ?? 0); if ($s < 0) $s = max(0, $n + $s); if ($s > $n) $s = $n;
            $dc = array_key_exists(1, $args) ? max(0, min(js_toint($args[1]), $n - $s)) : $n - $s;
            $removed = array_slice($a, $s, $dc); array_splice($a, $s, $dc, array_slice($args, 2)); return new JsArr($removed);
        }
        case 'concat': { $out = $a; foreach ($args as $x) { if ($x instanceof JsArr) foreach ($x->a as $y) $out[] = $y; else $out[] = $x; } return new JsArr($out); }
        case 'join': { $sep = array_key_exists(0, $args) && $args[0] !== null ? js_str($args[0]) : ','; return implode($sep, array_map(function ($x) { return $x === null ? '' : js_str($x); }, $a)); }
        case 'indexOf': { $from = js_toint($args[1] ?? 0); foreach ($a as $i => $x) if ($i >= $from && js_seq($x, $args[0] ?? null)) return $i; return -1; }
        case 'lastIndexOf': { for ($i = count($a) - 1; $i >= 0; $i--) if (js_seq($a[$i], $args[0] ?? null)) return $i; return -1; }
        case 'includes': { $v = $args[0] ?? null; foreach ($a as $x) if (js_seq($x, $v) || (is_float($x) && is_float($v) && is_nan($x) && is_nan($v))) return true; return false; }
        case 'forEach': { $f = $args[0]; foreach ($a as $i => $x) js_fncall($f, [$x, $i, $o]); return null; }
        case 'map': { $f = $args[0]; $out = []; foreach ($a as $i => $x) $out[] = js_fncall($f, [$x, $i, $o]); return new JsArr($out); }
        case 'filter': { $f = $args[0]; $out = []; foreach ($a as $i => $x) if (js_truthy(js_fncall($f, [$x, $i, $o]))) $out[] = $x; return new JsArr($out); }
        case 'find': { $f = $args[0]; foreach ($a as $i => $x) if (js_truthy(js_fncall($f, [$x, $i, $o]))) return $x; return null; }
        case 'findIndex': { $f = $args[0]; foreach ($a as $i => $x) if (js_truthy(js_fncall($f, [$x, $i, $o]))) return $i; return -1; }
        case 'some': { $f = $args[0]; foreach ($a as $i => $x) if (js_truthy(js_fncall($f, [$x, $i, $o]))) return true; return false; }
        case 'every': { $f = $args[0]; foreach ($a as $i => $x) if (!js_truthy(js_fncall($f, [$x, $i, $o]))) return false; return true; }
        case 'reduce': {
            $f = $args[0]; $i = 0; $n = count($a);
            if (array_key_exists(1, $args)) $acc = $args[1]; else { if ($n === 0) throw js_typeerr('Reduce of empty array with no initial value'); $acc = $a[0]; $i = 1; }
            for (; $i < $n; $i++) $acc = js_fncall($f, [$acc, $a[$i], $i, $o]);
            return $acc;
        }
        case 'reverse': $a = array_reverse($a); return $o;
        case 'sort': {
            $f = $args[0] ?? null;
            if ($f instanceof JsFn) $a = js_timsort($a, function ($x, $y) use ($f) { $r = js_num(($f->f)(null, $x, $y)); return $r < 0; });
            else $a = js_timsort($a, function ($x, $y) { return strcmp(js_str($x), js_str($y)) < 0; });
            return $o;
        }
        case 'fill': { $v = $args[0] ?? null; foreach ($a as $i => $_) $a[$i] = $v; return $o; }
        case 'flat': { $out = []; foreach ($a as $x) { if ($x instanceof JsArr) foreach ($x->a as $y) $out[] = $y; else $out[] = $x; } return new JsArr($out); }
        case 'keys': return new JsArr(array_keys($a));
        case 'toString': return js_str($o);
    }
    throw js_typeerr('arr.' . $m . ' is not a function');
}

// ───────────────────────── Chaînes ─────────────────────────
function js_ws_trim($s, $l = true, $r = true) {
    $re = '[\s\x{00A0}\x{FEFF}\x{2028}\x{2029}]';
    if ($l) $s = preg_replace('/^' . $re . '+/u', '', $s);
    if ($r) $s = preg_replace('/' . $re . '+$/u', '', $s);
    return $s;
}
function js_str_method($s, $m, $args) {
    switch ($m) {
        case 'toLowerCase': return mb_strtolower($s);
        case 'toUpperCase': return mb_strtoupper($s);
        case 'trim': return js_ws_trim($s);
        case 'trimStart': return js_ws_trim($s, true, false);
        case 'trimEnd': return js_ws_trim($s, false, true);
        case 'indexOf': { $from = js_toint($args[1] ?? 0); $n = js_str($args[0] ?? null); $p = mb_strpos($s, $n, max(0, $from)); return $p === false ? -1 : $p; }
        case 'lastIndexOf': { $p = mb_strrpos($s, js_str($args[0] ?? null)); return $p === false ? -1 : $p; }
        case 'includes': return mb_strpos($s, js_str($args[0] ?? null)) !== false;
        case 'startsWith': { $n = js_str($args[0] ?? null); $from = js_toint($args[1] ?? 0); return mb_substr($s, $from, mb_strlen($n)) === $n; }
        case 'endsWith': { $n = js_str($args[0] ?? null); return $n === '' || mb_substr($s, -mb_strlen($n)) === $n; }
        case 'charAt': { $i = js_toint($args[0] ?? 0); return $i >= 0 && $i < mb_strlen($s) ? mb_substr($s, $i, 1) : ''; }
        case 'charCodeAt': { $i = js_toint($args[0] ?? 0); if ($i < 0 || $i >= mb_strlen($s)) return NAN; $c = mb_ord(mb_substr($s, $i, 1)); return $c > 0xFFFF ? 0xD800 + (($c - 0x10000) >> 10) : $c; }
        case 'slice': { $n = mb_strlen($s); $a = js_toint($args[0] ?? 0); $b = isset($args[1]) ? js_toint($args[1]) : $n; if ($a < 0) $a = max(0, $n + $a); if ($b < 0) $b = max(0, $n + $b); return $b > $a ? mb_substr($s, $a, $b - $a) : ''; }
        case 'substring': { $n = mb_strlen($s); $a = max(0, min($n, js_toint($args[0] ?? 0))); $b = isset($args[1]) ? max(0, min($n, js_toint($args[1]))) : $n; if ($a > $b) { $t = $a; $a = $b; $b = $t; } return mb_substr($s, $a, $b - $a); }
        case 'substr': { $n = mb_strlen($s); $a = js_toint($args[0] ?? 0); if ($a < 0) $a = max(0, $n + $a); $l = isset($args[1]) ? js_toint($args[1]) : $n - $a; return $l > 0 ? mb_substr($s, $a, $l) : ''; }
        case 'padStart': case 'padEnd': {
            $w = js_toint($args[0] ?? 0); $f = isset($args[1]) ? js_str($args[1]) : ' '; $n = mb_strlen($s);
            if ($w <= $n || $f === '') return $s;
            $pad = ''; while (mb_strlen($pad) < $w - $n) $pad .= $f; $pad = mb_substr($pad, 0, $w - $n);
            return $m === 'padStart' ? $pad . $s : $s . $pad;
        }
        case 'repeat': return str_repeat($s, max(0, js_toint($args[0] ?? 0)));
        case 'concat': return $s . implode('', array_map('js_str', $args));
        case 'toString': case 'valueOf': return $s;
        case 'localeCompare': { $o = js_str($args[0] ?? null); $a = mb_strtolower(js_unaccent($s)); $b = mb_strtolower(js_unaccent($o)); $c = strcmp($a, $b); if ($c === 0) $c = strcmp($s, $o); return $c < 0 ? -1 : ($c > 0 ? 1 : 0); }
        case 'normalize': return js_normalize($s, js_str($args[0] ?? 'NFC'));
        case 'split': return js_split($s, $args);
        case 'replace': return js_replace($s, $args[0] ?? null, $args[1] ?? null, false);
        case 'replaceAll': return js_replace($s, $args[0] ?? null, $args[1] ?? null, true);
        case 'match': return js_match($s, $args[0] ?? null);
        case 'search': { $r = $args[0]; if (!($r instanceof JsRegExp)) $r = new JsRegExp(preg_quote(js_str($r), '/'), ''); if (preg_match($r->pcre, $s, $mm, PREG_OFFSET_CAPTURE)) return mb_strlen(substr($s, 0, $mm[0][1])); return -1; }
    }
    throw js_typeerr('str.' . $m . ' is not a function');
}
const JS_COMBINING = ["À" => "A\u{0300}", "Á" => "A\u{0301}", "Â" => "A\u{0302}", "Ã" => "A\u{0303}", "Ä" => "A\u{0308}", "Å" => "A\u{030A}", "Ç" => "C\u{0327}", "È" => "E\u{0300}", "É" => "E\u{0301}", "Ê" => "E\u{0302}", "Ë" => "E\u{0308}", "Ì" => "I\u{0300}", "Í" => "I\u{0301}", "Î" => "I\u{0302}", "Ï" => "I\u{0308}", "Ñ" => "N\u{0303}", "Ò" => "O\u{0300}", "Ó" => "O\u{0301}", "Ô" => "O\u{0302}", "Õ" => "O\u{0303}", "Ö" => "O\u{0308}", "Ù" => "U\u{0300}", "Ú" => "U\u{0301}", "Û" => "U\u{0302}", "Ü" => "U\u{0308}", "Ý" => "Y\u{0301}", "à" => "a\u{0300}", "á" => "a\u{0301}", "â" => "a\u{0302}", "ã" => "a\u{0303}", "ä" => "a\u{0308}", "å" => "a\u{030A}", "ç" => "c\u{0327}", "è" => "e\u{0300}", "é" => "e\u{0301}", "ê" => "e\u{0302}", "ë" => "e\u{0308}", "ì" => "i\u{0300}", "í" => "i\u{0301}", "î" => "i\u{0302}", "ï" => "i\u{0308}", "ñ" => "n\u{0303}", "ò" => "o\u{0300}", "ó" => "o\u{0301}", "ô" => "o\u{0302}", "õ" => "o\u{0303}", "ö" => "o\u{0308}", "ù" => "u\u{0300}", "ú" => "u\u{0301}", "û" => "u\u{0302}", "ü" => "u\u{0308}", "ý" => "y\u{0301}", "ÿ" => "y\u{0308}"];
function js_normalize($s, $form) {
    if (class_exists('Normalizer')) return Normalizer::normalize($s, $form === 'NFD' ? Normalizer::FORM_D : ($form === 'NFKD' ? Normalizer::FORM_KD : Normalizer::FORM_C));
    return $form === 'NFD' || $form === 'NFKD' ? strtr($s, JS_COMBINING) : $s;
}
function js_unaccent($s) { return preg_replace('/[\x{0300}-\x{036f}]/u', '', js_normalize($s, 'NFD')); }
function js_split($s, $args) {
    $sep = $args[0] ?? null; $lim = isset($args[1]) ? js_toint($args[1]) : -1;
    if ($sep === null) return new JsArr([$s]);
    if ($sep instanceof JsRegExp) { $parts = preg_split($sep->pcre, $s); }
    else { $sep = js_str($sep); $parts = $sep === '' ? mb_str_split($s) : explode($sep, $s); }
    if ($s === '' && !($sep instanceof JsRegExp) && $sep !== '') $parts = [''];
    if ($lim >= 0) $parts = array_slice($parts, 0, $lim);
    return new JsArr(array_values($parts));
}
function js_expand_repl($rep, $m, $s) {
    return preg_replace_callback('/\$(\$|&|\d{1,2})/', function ($x) use ($m) {
        if ($x[1] === '$') return '$'; if ($x[1] === '&') return $m[0];
        $i = (int)$x[1]; return $m[$i] ?? $x[0];
    }, $rep);
}
function js_replace($s, $pat, $rep, $all) {
    $isFn = $rep instanceof JsFn; $rep = $isFn ? $rep : js_str($rep);
    if ($pat instanceof JsRegExp) {
        $limit = $pat->global ? -1 : 1;
        return preg_replace_callback($pat->pcre, function ($m) use ($isFn, $rep, $s) {
            if ($isFn) { $args = $m; $args[] = 0; $args[] = $s; return js_str(($rep->f)(null, ...$args)); }
            return js_expand_repl($rep, $m, $s);
        }, $s, $limit);
    }
    $pat = js_str($pat); $out = ''; $pos = 0;
    while (true) {
        $i = $pat === '' ? ($pos === 0 ? 0 : false) : strpos($s, $pat, $pos);
        if ($i === false) break;
        $out .= substr($s, $pos, $i - $pos);
        $out .= $isFn ? js_str(($rep->f)(null, $pat, $i, $s)) : js_expand_repl($rep, [$pat], $s);
        $pos = $i + strlen($pat);
        if (!$all) break;
        if ($pat === '') break;
    }
    return $out . substr($s, $pos);
}
function js_match($s, $r) {
    if (!($r instanceof JsRegExp)) $r = new JsRegExp(js_str($r), '');
    if ($r->global) { if (!preg_match_all($r->pcre, $s, $mm)) return null; return new JsArr($mm[0]); }
    return js_regex_exec($r, $s);
}
function js_regex_exec($r, $s) {
    if (!preg_match($r->pcre, $s, $m, PREG_OFFSET_CAPTURE)) return null;
    $out = []; foreach ($m as $g) $out[] = $g[0] === '' && $g[1] < 0 ? null : $g[0];
    $arr = new JsArr($out); return $arr;
}
function js_regex($src, $flags) { static $c = []; $k = $src . '/' . $flags; return $c[$k] ?? ($c[$k] = new JsRegExp($src, $flags)); }

// ───────────────────────── Nombres ─────────────────────────
function js_num_method($n, $m, $args) {
    switch ($m) {
        case 'toFixed': { $d = js_toint($args[0] ?? 0); if (is_nan($n) || is_infinite($n)) return js_numstr($n); $r = sprintf('%.' . $d . 'f', $n); return $r === '-0' || preg_match('/^-0\.0*$/', $r) ? ltrim($r, '-') : $r; }
        case 'toString': { $rad = js_toint($args[0] ?? 10); if ($rad === 10 || $rad === 0) return js_numstr($n); return base_convert((string)(int)$n, 10, $rad); }
        case 'toLocaleString': return number_format($n, 0, ',', ' ');
        case 'valueOf': return $n;
    }
    throw js_typeerr('number.' . $m . ' is not a function');
}

// ───────────────────────── Dates (heure locale = fuseau de l'application) ─────────────────────────
function js_tz() { static $z = null; return $z ?? ($z = new DateTimeZone(defined('APP_TZ') ? APP_TZ : 'Africa/Algiers')); }
function js_dt($ms, $tz = null) { $d = new DateTime('@' . (int)floor($ms / 1000)); $d->setTimezone($tz ?: js_tz()); return $d; }
function js_date_now() { return floor(microtime(true) * 1000); }
function js_date_parse($s) {
    $s = trim($s);
    if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $s, $m)) return js_utc_ms((int)$m[1], (int)$m[2], (int)$m[3], 0, 0, 0, 0);
    if (preg_match('/^(\d{4})-(\d{2})-(\d{2})[T ](\d{2}):(\d{2})(?::(\d{2})(?:\.(\d{1,3})\d*)?)?(Z|[+-]\d{2}:?\d{2})?$/', $s, $m)) {
        $ms = isset($m[7]) && $m[7] !== '' ? (int)str_pad($m[7], 3, '0') : 0;
        if (isset($m[8]) && $m[8] !== '') {
            $base = js_utc_ms((int)$m[1], (int)$m[2], (int)$m[3], (int)$m[4], (int)$m[5], (int)($m[6] ?? 0), $ms);
            if ($m[8] === 'Z') return $base;
            $sign = $m[8][0] === '-' ? -1 : 1; $hh = (int)substr($m[8], 1, 2); $mm = (int)substr(str_replace(':', '', $m[8]), 3, 2);
            return $base - $sign * ($hh * 60 + $mm) * 60000;
        }
        return js_local_ms((int)$m[1], (int)$m[2] - 1, (int)$m[3], (int)$m[4], (int)$m[5], (int)($m[6] ?? 0), $ms);
    }
    $t = strtotime($s);
    return $t === false ? NAN : $t * 1000;
}
function js_utc_ms($y, $mo, $d, $h, $mi, $s, $ms) { return gmmktime($h, $mi, $s, $mo, $d, $y) * 1000 + $ms; }
function js_local_ms($y, $mo0, $d, $h, $mi, $s, $ms) {
    $dt = new DateTime('now', js_tz()); $dt->setDate($y, $mo0 + 1, $d); $dt->setTime($h, $mi, $s);
    return $dt->getTimestamp() * 1000 + $ms;
}
function js_date_new($args) {
    $n = count($args);
    if ($n === 0) return new JsDate(js_date_now());
    if ($n === 1) {
        $a = $args[0];
        if ($a instanceof JsDate) return new JsDate($a->ms);
        if (is_string($a)) return new JsDate(js_date_parse($a));
        return new JsDate(js_num($a));
    }
    $g = function ($i, $d) use ($args) { return isset($args[$i]) ? js_toint($args[$i]) : $d; };
    return new JsDate(js_local_ms($g(0, 1970), $g(1, 0), $g(2, 1), $g(3, 0), $g(4, 0), $g(5, 0), $g(6, 0)));
}
function js_date_str($d) { if (is_nan($d->ms)) return 'Invalid Date'; return js_dt($d->ms)->format('D M d Y H:i:s') . ' GMT' . js_dt($d->ms)->format('O'); }
function js_date_method(JsDate $d, $m, $args) {
    if (is_nan($d->ms)) { if ($m === 'getTime' || $m === 'valueOf') return NAN; if (strpos($m, 'get') === 0) return NAN; if ($m === 'toISOString') throw js_typeerr('Invalid time value'); }
    $dt = js_dt($d->ms); $ms = (int)(fmod($d->ms, 1000) + 1000) % 1000;
    switch ($m) {
        case 'getTime': case 'valueOf': return $d->ms;
        case 'getFullYear': return (int)$dt->format('Y');
        case 'getMonth': return (int)$dt->format('n') - 1;
        case 'getDate': return (int)$dt->format('j');
        case 'getDay': return (int)$dt->format('w');
        case 'getHours': return (int)$dt->format('G');
        case 'getMinutes': return (int)$dt->format('i');
        case 'getSeconds': return (int)$dt->format('s');
        case 'getMilliseconds': return $ms;
        case 'getTimezoneOffset': return -$dt->getOffset() / 60;
        case 'toISOString': return gmdate('Y-m-d\TH:i:s', (int)floor($d->ms / 1000)) . sprintf('.%03dZ', $ms);
        case 'toJSON': return js_date_method($d, 'toISOString', []);
        case 'setDate': $dt->setDate((int)$dt->format('Y'), (int)$dt->format('n'), js_toint($args[0])); $d->ms = $dt->getTimestamp() * 1000 + $ms; return $d->ms;
        case 'setMonth': $dt->setDate((int)$dt->format('Y'), js_toint($args[0]) + 1, isset($args[1]) ? js_toint($args[1]) : (int)$dt->format('j')); $d->ms = $dt->getTimestamp() * 1000 + $ms; return $d->ms;
        case 'setFullYear': $dt->setDate(js_toint($args[0]), (int)$dt->format('n'), (int)$dt->format('j')); $d->ms = $dt->getTimestamp() * 1000 + $ms; return $d->ms;
        case 'setHours': $dt->setTime(js_toint($args[0]), isset($args[1]) ? js_toint($args[1]) : (int)$dt->format('i'), isset($args[2]) ? js_toint($args[2]) : (int)$dt->format('s')); $d->ms = $dt->getTimestamp() * 1000 + $ms; return $d->ms;
        case 'setTime': $d->ms = js_num($args[0]); return $d->ms;
        case 'toString': return js_date_str($d);
        case 'toLocaleDateString': return $dt->format('d/m/Y');
    }
    throw js_typeerr('date.' . $m . ' is not a function');
}

// Tri de V8 (TimSort) reproduit à l'identique : même ordre que Google Apps Script, y compris pour les comparateurs qui ne renvoient jamais 0.
function js_timsort(array $a, callable $lt) {
    $n = count($a); if ($n < 2) return $a;
    $a = array_values($a);
    $minrun = $n; if ($n >= 64) { $r = 0; $m = $n; while ($m >= 64) { $r |= $m & 1; $m >>= 1; } $minrun = $m + $r; }
    $runs = []; $lo = 0;
    $count_run = function ($lo) use (&$a, $n, $lt) {
        $hi = $lo + 1; if ($hi >= $n) return 1;
        $len = 2;
        if ($lt($a[$hi], $a[$lo])) { // strictement décroissant
            for ($i = $lo + 2; $i < $n; $i++) { if ($lt($a[$i], $a[$i - 1])) $len++; else break; }
            for ($i = $lo, $j = $lo + $len - 1; $i < $j; $i++, $j--) { $t = $a[$i]; $a[$i] = $a[$j]; $a[$j] = $t; }
        } else {
            for ($i = $lo + 2; $i < $n; $i++) { if (!$lt($a[$i], $a[$i - 1])) $len++; else break; }
        }
        return $len;
    };
    $binsort = function ($lo, $hi, $start) use (&$a, $lt) {
        if ($start === $lo) $start++;
        for (; $start < $hi; $start++) {
            $pivot = $a[$start]; $l = $lo; $r = $start;
            while ($l < $r) { $mid = $l + (($r - $l) >> 1); if ($lt($pivot, $a[$mid])) $r = $mid; else $l = $mid + 1; }
            for ($p = $start; $p > $l; $p--) $a[$p] = $a[$p - 1];
            $a[$l] = $pivot;
        }
    };
    $merge_at = function ($i) use (&$a, &$runs, $lt) {
        [$b1, $l1] = $runs[$i]; [$b2, $l2] = $runs[$i + 1];
        $left = array_slice($a, $b1, $l1); $right = array_slice($a, $b2, $l2); $k = $b1; $x = 0; $y = 0;
        while ($x < $l1 && $y < $l2) { if ($lt($right[$y], $left[$x])) $a[$k++] = $right[$y++]; else $a[$k++] = $left[$x++]; }
        while ($x < $l1) $a[$k++] = $left[$x++]; while ($y < $l2) $a[$k++] = $right[$y++];
        $runs[$i] = [$b1, $l1 + $l2]; array_splice($runs, $i + 1, 1);
    };
    $collapse = function () use (&$runs, $merge_at) {
        while (count($runs) > 1) {
            $m = count($runs) - 2;
            if (($m > 0 && $runs[$m - 1][1] <= $runs[$m][1] + $runs[$m + 1][1]) || ($m > 1 && $runs[$m - 2][1] <= $runs[$m - 1][1] + $runs[$m][1])) {
                if ($runs[$m - 1][1] < $runs[$m + 1][1]) $m--;
                $merge_at($m);
            } elseif ($runs[$m][1] <= $runs[$m + 1][1]) $merge_at($m); else break;
        }
    };
    while ($lo < $n) {
        $rl = $count_run($lo);
        if ($rl < $minrun) { $force = min($minrun, $n - $lo); $binsort($lo, $lo + $force, $lo + $rl); $rl = $force; }
        $runs[] = [$lo, $rl]; $collapse(); $lo += $rl;
    }
    while (count($runs) > 1) { $m = count($runs) - 2; if ($m > 0 && $runs[$m - 1][1] < $runs[$m + 1][1]) $m--; $merge_at($m); }
    return $a;
}
