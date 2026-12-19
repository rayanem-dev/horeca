<?php
// Fichier généré à partir de Sauvegardes.gs par outils/php_transpile.cjs — ne pas modifier à la main.
return ['decl' => function () {

}, 'run' => function () {
$GLOBALS['SauvegardesApp_'] = js_obj(['run' => new JsFn(function($__this, $action = null, $s = null, $p = null) {
$r = js_call($GLOBALS['Sauvegardes_'], 'run', $action, js_get($s, 'login'), (js_truthy($__t0 = $p) ? $__t0 : js_obj([])));
if (js_truthy(js_get($r, 'erreur'))) {
js_cf('fail_', js_get($r, 'erreur'));
}
return $r;
})]);
}];
