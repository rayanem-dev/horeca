<?php
// Fichier généré à partir de Assistant.gs par outils/php_transpile.cjs — ne pas modifier à la main.
return ['decl' => function () {

}, 'run' => function () {
$GLOBALS['Assistant_'] = js_obj(['termine_' => new JsFn(function($__this) {
return js_seq(js_cf('str_', js_cf('param_', 'assistant_termine', '')), '1');
}), 'afficher_' => new JsFn(function($__this, $s = null) {
return (js_truthy($__t0 = (js_truthy($__t1 = js_seq(js_get($s, 'role'), 'ADMIN')) ? !js_truthy(js_call($__this, 'termine_')) : $__t1)) ? !js_truthy(js_len(js_call($GLOBALS['Db_'], 'all', 'Sites'))) : $__t0);
}), 'etat' => new JsFn(function($__this, $s = null) {
js_cf('assertAdmin_', $s);
$ent = (js_truthy($__t0 = js_get(js_call($GLOBALS['Db_'], 'all', 'Entreprise'), 0)) ? $__t0 : js_obj([]));
return js_obj(['termine' => js_call($__this, 'termine_'), 'entreprise' => js_obj(['raison_sociale' => (js_seq(js_get($ent, 'raison_sociale'), 'Ma société') ? '' : (js_truthy($__t1 = js_get($ent, 'raison_sociale')) ? $__t1 : '')), 'raison_sociale_ar' => (js_truthy($__t2 = js_get($ent, 'raison_sociale_ar')) ? $__t2 : ''), 'adresse' => (js_truthy($__t3 = js_get($ent, 'adresse')) ? $__t3 : ''), 'telephone' => (js_truthy($__t4 = js_get($ent, 'telephone')) ? $__t4 : ''), 'email' => (js_truthy($__t5 = js_get($ent, 'email')) ? $__t5 : ''), 'identifiant_fiscal' => (js_truthy($__t6 = js_get($ent, 'identifiant_fiscal')) ? $__t6 : ''), 'rc' => (js_truthy($__t7 = js_get($ent, 'rc')) ? $__t7 : ''), 'article_imposition' => (js_truthy($__t8 = js_get($ent, 'article_imposition')) ? $__t8 : ''), 'devise' => (js_truthy($__t9 = js_get($ent, 'devise')) ? $__t9 : 'DZD'), 'fax' => (js_truthy($__t10 = js_get($ent, 'fax')) ? $__t10 : ''), 'mobile' => (js_truthy($__t11 = js_get($ent, 'mobile')) ? $__t11 : ''), 'entete_document' => (js_truthy($__t12 = js_get($ent, 'entete_document')) ? $__t12 : '')]), 'theme' => js_cf('theme_'), 'repas' => js_call(js_call(js_call($GLOBALS['Db_'], 'all', 'Types_Repas'), 'filter', new JsFn(function($__this, $r = null) {
return (js_truthy($__t0 = js_cf('toBool_', js_get($r, 'actif'))) ? js_ge(js_call(js_arr(['PDJ', 'DEJ', 'DIN']), 'indexOf', js_get($r, 'code')), 0) : $__t0);
})), 'map', new JsFn(function($__this, $r = null) {
return js_obj(['code' => js_get($r, 'code'), 'libelle' => js_get($r, 'libelle')]);
})), 'nb' => js_obj(['sites' => js_len(js_call($GLOBALS['Db_'], 'all', 'Sites')), 'clients' => js_len(js_call($GLOBALS['Db_'], 'all', 'Clients')), 'produits' => js_len(js_call($GLOBALS['Db_'], 'all', 'Catalogue_Produits')), 'utilisateurs' => js_len(js_call($GLOBALS['Db_'], 'all', 'Users'))])]);
}), 'terminer' => new JsFn(function($__this, $s = null) {
js_cf('assertAdmin_', $s);
if (!js_truthy(js_call($GLOBALS['Db_'], 'update', 'Parametres', 'cle', 'assistant_termine', js_obj(['valeur' => '1'])))) {
js_call($GLOBALS['Db_'], 'insert', 'Parametres', js_obj(['cle' => 'assistant_termine', 'valeur' => '1', 'type' => 'text', 'groupe' => 'Système', 'libelle' => 'Assistant d\'installation terminé']));
}
js_cf('audit_', $s, 'UPDATE', 'Parametres', 'assistant_termine', js_obj([]));
return true;
})]);
}];
