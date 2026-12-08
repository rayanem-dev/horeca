<?php
// Fichier généré à partir de Demo.gs par outils/php_transpile.cjs — ne pas modifier à la main.
return ['decl' => function () {
$GLOBALS['demoCatalogue_'] = new JsFn(function($__this) {
$cats = js_obj([]);
js_call(js_call($GLOBALS['Db_'], 'all', 'Categories'), 'forEach', new JsFn(function($__this, $c = null) use ($cats) {
js_set($cats, js_get($c, 'categorie_id'), true);
}));
js_call($GLOBALS['Db_'], 'insertMany', 'Catalogue_Produits', js_call(js_call($GLOBALS['DEMO_CATALOGUE_'], 'filter', new JsFn(function($__this, $r = null) use ($cats) {
return js_get($cats, js_get($r, 2));
})), 'map', new JsFn(function($__this, $r = null, $i = null) {
return js_obj(['produit_id' => js_add('DEMO-P', js_call(js_cf('String', js_add($i, 1)), 'padStart', 3, '0')), 'code' => js_add('DEMO-', js_get($r, 0)), 'designation' => js_get($r, 1), 'designation_ar' => '', 'categorie_id' => js_get($r, 2), 'sous_categorie' => '', 'conservation' => '', 'unite' => js_get($r, 3), 'conditionnement' => '', 'grammage_ref_g' => '', 'prix_reference' => js_get($r, 4), 'seuil_alerte' => ((js_seq(js_get($r, 0), 'VP-001') || js_seq(js_get($r, 0), 'AG-001')) ? 250 : ''), 'qte_reappro' => '', 'actif' => true]);
})));
});
$GLOBALS['demoData'] = new JsFn(function($__this) {
js_cf('ownerOnly_');
js_cf('ensureAttSheets_');
js_cf('ensureColumns_', 'Commandes', js_arr(['date_livraison']));
if (js_truthy(js_call($GLOBALS['Db_'], 'find', 'Sites', new JsFn(function($__this, $x = null) {
return js_seq(js_get($x, 'site_id'), 'DEMO-S1');
})))) {
js_call($GLOBALS['Logger'], 'log', 'Les données de démonstration existent déjà : lancez demoClear() pour les effacer.');
return null;
}
js_cf('ensureCatalogue_');
if (js_lt(js_len(js_call(js_call($GLOBALS['Db_'], 'all', 'Catalogue_Produits'), 'filter', new JsFn(function($__this, $p = null) {
return js_cf('toBool_', js_get($p, 'actif'));
}))), 6)) {
js_cf('demoCatalogue_');
}
$prods = js_call(js_call($GLOBALS['Db_'], 'all', 'Catalogue_Produits'), 'filter', new JsFn(function($__this, $p = null) {
return js_cf('toBool_', js_get($p, 'actif'));
}));
$P = js_call($prods, 'slice', 0, 12);
$pu = new JsFn(function($__this, $p = null) {
return (js_gt(js_cf('Number', js_get($p, 'prix_reference')), 0) ? js_cf('Number', js_get($p, 'prix_reference')) : 100);
});
$hier = js_cf('addDaysStr_', js_cf('today_'), (-1));
$avant = js_cf('addDaysStr_', js_cf('today_'), (-2));
$ins = new JsFn(function($__this, $n = null, $o = null) {
js_call($GLOBALS['Db_'], 'insert', $n, $o);
});
$D = 'DEMO-';
js_call(js_arr([js_arr(['S1', 'NORD', 'Base Nord']), js_arr(['S2', 'SUD', 'Base Sud'])]), 'forEach', new JsFn(function($__this, $x = null) use ($ins, $D) {
js_callf($ins, 'Sites', js_obj(['site_id' => js_add($D, js_get($x, 0)), 'code' => js_get($x, 1), 'nom' => js_get($x, 2), 'adresse' => 'Zone industrielle', 'client_nom' => 'Client A', 'contrat_id' => '', 'objectif_prj' => 450, 'taux_majoration' => '', 'actif' => true, 'created_at' => js_cf('now_')]));
}));
js_callf($ins, 'Clients', js_obj(['client_id' => js_add($D, 'C1'), 'nom' => 'Client A', 'contact' => '', 'telephone' => '', 'adresse' => '', 'actif' => true]));
js_callf($ins, 'Clients', js_obj(['client_id' => js_add($D, 'C2'), 'nom' => 'Client B', 'contact' => '', 'telephone' => '', 'adresse' => '', 'actif' => true]));
js_call(js_arr([js_arr(['S1', 'C1', true]), js_arr(['S2', 'C1', true]), js_arr(['S2', 'C2', false])]), 'forEach', new JsFn(function($__this, $l = null, $i = null) use ($ins, $D) {
js_callf($ins, 'Site_Clients', js_obj(['id' => js_add(js_add($D, 'SC'), $i), 'site_id' => js_add($D, js_get($l, 0)), 'client_id' => js_add($D, js_get($l, 1)), 'principal' => js_get($l, 2)]));
}));
js_call(js_arr([js_arr(['S1', 'C1', 'PDJ', 120]), js_arr(['S1', 'C1', 'DEJ', 200]), js_arr(['S1', 'C1', 'DIN', 180]), js_arr(['S2', 'C1', 'DEJ', 150]), js_arr(['S2', 'C2', 'DEJ', 80]), js_arr(['S2', 'C1', 'DIN', 100])]), 'forEach', new JsFn(function($__this, $e = null, $i = null) use ($ins, $D) {
js_callf($ins, 'Effectifs_Contrat', js_obj(['id' => js_add(js_add($D, 'EC'), $i), 'site_id' => js_add($D, js_get($e, 0)), 'client_id' => js_add($D, js_get($e, 1)), 'repas_type' => js_get($e, 2), 'effectif' => js_get($e, 3)]));
}));
js_call(js_arr([js_arr(['S1', 'Martin', 'Claire', 'Responsable de base']), js_arr(['S1', 'Durand', 'Paul', 'Chef de cuisine']), js_arr(['S1', 'Bernard', 'Sam', 'Magasinier']), js_arr(['S2', 'Petit', 'Camille', 'Responsable de base']), js_arr(['S2', 'Roux', 'Alex', 'Chef de cuisine'])]), 'forEach', new JsFn(function($__this, $x = null, $i = null) use ($ins, $D) {
js_callf($ins, 'Personnel_Site', js_obj(['personnel_id' => js_add(js_add($D, 'PS'), $i), 'site_id' => js_add($D, js_get($x, 0)), 'nom' => js_get($x, 1), 'prenom' => js_get($x, 2), 'fonction' => js_get($x, 3), 'est_signataire' => true, 'actif' => true, 'user_id' => js_get(js_arr([js_add($D, 'U4'), js_add($D, 'U5'), js_add($D, 'U6'), js_add($D, 'U7'), '']), $i)]));
}));
$salt = js_call($GLOBALS['Utilities'], 'getUuid');
$hash = js_call($GLOBALS['Auth_'], 'hash_', $GLOBALS['DEMO_PW_'], $salt);
js_call(js_arr([js_arr(['dop', 'OPERATIONS', 'Directeur des opérations', '']), js_arr(['superviseur', 'SUPERVISEUR', 'Superviseur', '']), js_arr(['achat', 'ACHAT', 'Acheteur', '']), js_arr(['daf', 'DAF', 'Directeur financier', '']), js_arr(['rb1', 'INTENDANT', 'Responsable site Nord', 'S1']), js_arr(['chef1', 'CHEF', 'Chef cuisine Nord', 'S1']), js_arr(['mag1', 'MAGASINIER', 'Magasinier Nord', 'S1']), js_arr(['rb2', 'INTENDANT', 'Responsable site Sud', 'S2'])]), 'forEach', new JsFn(function($__this, $u = null, $i = null) use ($D, $ins, $hash, $salt) {
$uid = js_add(js_add($D, 'U'), $i);
$def = js_get($GLOBALS['ROLE_DEFAULTS_'], js_get($u, 1));
js_callf($ins, 'Users', js_obj(['user_id' => $uid, 'login' => js_add('demo.', js_get($u, 0)), 'nom' => js_get(js_obj(['0' => 'Haddad', '1' => 'Meziane', '2' => 'Benali', '3' => 'Cherif', '4' => 'Martin', '5' => 'Durand', '6' => 'Bernard', '7' => 'Petit']), $i), 'prenom' => js_get(js_obj(['0' => 'Samir', '1' => 'Lynda', '2' => 'Karim', '3' => 'Nadia', '4' => 'Claire', '5' => 'Paul', '6' => 'Sam', '7' => 'Camille']), $i), 'email' => '', 'role' => js_get($u, 1), 'password_hash' => $hash, 'salt' => $salt, 'actif' => true, 'must_change_pw' => false, 'last_login' => '', 'created_at' => js_cf('now_'), 'created_by' => 'demo']));
if (js_truthy(js_get($u, 3))) {
js_callf($ins, 'User_Sites', js_obj(['id' => js_add(js_add($D, 'US'), $i), 'user_id' => $uid, 'site_id' => js_add($D, js_get($u, 3))]));
}
js_call(js_get($def, 'edit'), 'forEach', new JsFn(function($__this, $c = null, $k = null) use ($ins, $D, $i, $uid) {
js_callf($ins, 'Permissions', js_obj(['perm_id' => js_add(js_add(js_add(js_add($D, 'PE'), $i), '-'), $k), 'user_id' => $uid, 'module_code' => $c, 'can_view' => true, 'can_edit' => true]));
}));
js_call(js_get($def, 'view'), 'forEach', new JsFn(function($__this, $c = null, $k = null) use ($ins, $D, $i, $uid) {
js_callf($ins, 'Permissions', js_obj(['perm_id' => js_add(js_add(js_add(js_add($D, 'PV'), $i), '-'), $k), 'user_id' => $uid, 'module_code' => $c, 'can_view' => true, 'can_edit' => false]));
}));
}));
js_callf($ins, 'Fournisseurs', js_obj(['fournisseur_id' => js_add($D, 'F1'), 'nom' => 'Fournisseur principal', 'contact' => '', 'telephone' => '', 'adresse' => '', 'delai_paiement_j' => 30, 'actif' => true]));
js_callf($ins, 'Achats', js_obj(['achat_id' => js_add($D, 'ACH1'), 'date' => $avant, 'fournisseur_id' => js_add($D, 'F1'), 'num_document' => 'DEMO-FA-001', 'type_achat' => 'CENTRAL', 'site_id' => '', 'total' => js_cf('round2_', js_call($P, 'reduce', new JsFn(function($__this, $t = null, $p = null) use ($pu) {
return js_add($t, js_mul(js_callf($pu, $p), 400));
}), 0)), 'statut_reglement' => 'A_TERME', 'created_by' => js_add($D, 'U0')]));
js_call($P, 'forEach', new JsFn(function($__this, $p = null, $i = null) use ($ins, $D, $pu, $avant) {
js_callf($ins, 'Achats_Lignes', js_obj(['ligne_id' => js_add(js_add($D, 'AL'), $i), 'achat_id' => js_add($D, 'ACH1'), 'produit_id' => js_get($p, 'produit_id'), 'quantite' => 400, 'prix_achat_reel' => js_callf($pu, $p), 'montant' => js_mul(js_callf($pu, $p), 400)]));
js_callf($ins, 'Mouvements_Stock', js_obj(['mvt_id' => js_add(js_add($D, 'M-A'), $i), 'date' => $avant, 'lieu_type' => 'CENTRAL', 'site_id' => '', 'produit_id' => js_get($p, 'produit_id'), 'type_mvt' => 'ACHAT', 'quantite' => 400, 'prix_unitaire' => js_callf($pu, $p), 'montant' => js_mul(js_callf($pu, $p), 400), 'repas_type' => '', 'doc_type' => 'ACHAT', 'doc_id' => js_add($D, 'ACH1')]));
js_call(js_arr(['S1', 'S2']), 'forEach', new JsFn(function($__this, $sid = null) use ($ins, $D, $i, $avant, $p, $pu) {
js_callf($ins, 'Mouvements_Stock', js_obj(['mvt_id' => js_add(js_add(js_add($D, 'M-D'), $sid), $i), 'date' => $avant, 'lieu_type' => 'CENTRAL', 'site_id' => js_add($D, $sid), 'produit_id' => js_get($p, 'produit_id'), 'type_mvt' => 'SORTIE_DISPATCH', 'quantite' => (-100), 'prix_unitaire' => js_callf($pu, $p), 'montant' => js_mul((-100), js_callf($pu, $p)), 'repas_type' => '', 'doc_type' => 'DEMO', 'doc_id' => js_add(js_add($D, 'BL-'), $sid)]));
js_callf($ins, 'Mouvements_Stock', js_obj(['mvt_id' => js_add(js_add(js_add($D, 'M-R'), $sid), $i), 'date' => $avant, 'lieu_type' => 'SITE', 'site_id' => js_add($D, $sid), 'produit_id' => js_get($p, 'produit_id'), 'type_mvt' => 'RECEPTION', 'quantite' => 100, 'prix_unitaire' => js_callf($pu, $p), 'montant' => js_mul(100, js_callf($pu, $p)), 'repas_type' => '', 'doc_type' => 'DEMO', 'doc_id' => js_add(js_add($D, 'BL-'), $sid)]));
}));
}));
js_callf($ins, 'Reglements', js_obj(['reglement_id' => js_add($D, 'REG1'), 'achat_id' => js_add($D, 'ACH1'), 'date' => $avant, 'montant' => js_cf('round2_', js_call($P, 'reduce', new JsFn(function($__this, $t = null, $p = null) use ($pu) {
return js_add($t, js_mul(js_callf($pu, $p), 400));
}), 0)), 'echeance' => js_cf('addDaysStr_', $avant, 30), 'statut' => 'PREVU']));
js_call(js_arr([js_arr([$hier, 200, 195]), js_arr([$avant, 200, 198]), js_arr([js_cf('today_'), 200, 196])]), 'forEach', new JsFn(function($__this, $j = null, $i = null) use ($ins, $D) {
js_call(js_arr([js_arr(['PDJ', 120, 118]), js_arr(['DEJ', js_get($j, 1), js_get($j, 2)]), js_arr(['DIN', 180, 176])]), 'forEach', new JsFn(function($__this, $r = null, $k = null) use ($ins, $D, $i, $j) {
js_callf($ins, 'Effectifs_Journaliers', js_obj(['eff_id' => js_add(js_add(js_add($D, 'EF'), $i), $k), 'date' => js_get($j, 0), 'site_id' => js_add($D, 'S1'), 'client_id' => js_add($D, 'C1'), 'repas_type' => js_get($r, 0), 'prevus' => js_get($r, 1), 'prepares' => js_get($r, 2), 'servis' => js_get($r, 2), 'factures' => js_get($r, 2), 'saisi_par' => js_add($D, 'U4'), 'updated_at' => js_cf('now_')]));
}));
}));
$rec = js_arr([js_arr(['R1', 'Couscous au poulet', js_call($P, 'slice', 0, 3)]), js_arr(['R2', 'Gratin de légumes', js_call($P, 'slice', 3, 6)])]);
js_call($rec, 'forEach', new JsFn(function($__this, $r = null) use ($ins, $D) {
js_callf($ins, 'Recettes', js_obj(['recette_id' => js_add($D, js_get($r, 0)), 'nom' => js_get($r, 1), 'nom_ar' => '', 'categorie' => 'Plat', 'base_personnes' => 100, 'actif' => true, 'note' => '', 'created_by' => js_add($D, 'U0'), 'updated_at' => js_cf('now_')]));
js_call(js_get($r, 2), 'forEach', new JsFn(function($__this, $p = null, $k = null) use ($ins, $D, $r) {
js_callf($ins, 'Recettes_Lignes', js_obj(['ligne_id' => js_add(js_add(js_add($D, js_get($r, 0)), 'L'), $k), 'recette_id' => js_add($D, js_get($r, 0)), 'produit_id' => js_get($p, 'produit_id'), 'quantite' => js_add(10, js_mul($k, 2))]));
}));
}));
js_callf($ins, 'Menus', js_obj(['menu_id' => js_add($D, 'MN1'), 'numero' => 'BS-DEMO-001', 'site_id' => js_add($D, 'S1'), 'date' => $hier, 'repas_type' => 'DEJ', 'personnes' => 195, 'statut' => 'SORTI', 'cree_par' => js_add($D, 'U5'), 'date_creation' => $avant, 'signe_par' => js_add($D, 'U5'), 'date_signature' => $hier, 'sorti_par' => js_add($D, 'U4'), 'date_sortie' => $hier, 'updated_at' => js_cf('now_'), 'signe_nom' => 'Paul Durand', 'signe_poste' => 'Chef de cuisine', 'sorti_nom' => 'Sam Bernard', 'sorti_poste' => 'Magasinier']));
js_callf($ins, 'Menus_Plats', js_obj(['id' => js_add($D, 'MP1'), 'menu_id' => js_add($D, 'MN1'), 'recette_id' => js_add($D, 'R1')]));
js_call(js_call($P, 'slice', 0, 3), 'forEach', new JsFn(function($__this, $p = null, $k = null) use ($ins, $D, $pu, $hier) {
$q = js_cf('round2_', js_div(js_mul(js_add(10, js_mul($k, 2)), 195), 100));
js_callf($ins, 'Menus_Lignes', js_obj(['ligne_id' => js_add(js_add($D, 'ML'), $k), 'menu_id' => js_add($D, 'MN1'), 'produit_id' => js_get($p, 'produit_id'), 'qte_theorique' => $q, 'qte_demandee' => $q, 'qte_sortie' => $q, 'pu' => js_callf($pu, $p), 'motif' => '']));
js_callf($ins, 'Mouvements_Stock', js_obj(['mvt_id' => js_add(js_add($D, 'M-S'), $k), 'date' => $hier, 'lieu_type' => 'SITE', 'site_id' => js_add($D, 'S1'), 'produit_id' => js_get($p, 'produit_id'), 'type_mvt' => 'SORTIE_CONSO', 'quantite' => js_neg($q), 'prix_unitaire' => js_callf($pu, $p), 'montant' => js_neg(js_cf('round2_', js_mul($q, js_callf($pu, $p)))), 'repas_type' => 'DEJ', 'doc_type' => 'BON_SORTIE', 'doc_id' => js_add($D, 'MN1')]));
}));
js_callf($ins, 'Menus', js_obj(['menu_id' => js_add($D, 'MN2'), 'numero' => '', 'site_id' => js_add($D, 'S1'), 'date' => js_cf('today_'), 'repas_type' => 'DEJ', 'personnes' => 200, 'statut' => 'BROUILLON', 'cree_par' => js_add($D, 'U5'), 'date_creation' => $hier, 'signe_par' => '', 'date_signature' => '', 'sorti_par' => '', 'date_sortie' => '', 'updated_at' => js_cf('now_')]));
js_callf($ins, 'Menus_Plats', js_obj(['id' => js_add($D, 'MP2'), 'menu_id' => js_add($D, 'MN2'), 'recette_id' => js_add($D, 'R2')]));
js_call(js_call($P, 'slice', 3, 6), 'forEach', new JsFn(function($__this, $p = null, $k = null) use ($ins, $D) {
$q = js_cf('round2_', js_div(js_mul(js_add(10, js_mul($k, 2)), 200), 100));
js_callf($ins, 'Menus_Lignes', js_obj(['ligne_id' => js_add(js_add($D, 'ML2'), $k), 'menu_id' => js_add($D, 'MN2'), 'produit_id' => js_get($p, 'produit_id'), 'qte_theorique' => $q, 'qte_demandee' => $q, 'qte_sortie' => '', 'pu' => '', 'motif' => '']));
}));
js_callf($ins, 'Att_Client_Jours', js_obj(['attc_id' => js_add($D, 'AT1'), 'date' => $hier, 'site_id' => js_add($D, 'S1'), 'client_id' => js_add($D, 'C1'), 'statut' => 'SIGNE', 'obs_client' => '', 'obs_prestataire' => '', 'sortie_extra' => '', 'signe_client_nom' => 'Représentant du client', 'date_signature' => $hier, 'signe_par' => js_add($D, 'U4'), 'cree_par' => js_add($D, 'U4'), 'updated_at' => js_cf('now_'), 'signe_client_qualite' => 'Responsable base de vie', 'presta_nom' => 'Claire Martin', 'presta_poste' => 'Responsable de base']));
js_call(js_arr([js_arr(['PDJ', 118, 350]), js_arr(['DEJ', 195, 900]), js_arr(['DIN', 176, 800])]), 'forEach', new JsFn(function($__this, $l = null, $k = null) use ($ins, $D) {
js_callf($ins, 'Tarifs_Repas', js_obj(['tarif_id' => js_add(js_add($D, 'TR'), $k), 'site_id' => js_add($D, 'S1'), 'client_id' => js_add($D, 'C1'), 'repas_type' => js_get($l, 0), 'prix_vente' => js_get($l, 2)]));
js_callf($ins, 'Att_Client_Lignes', js_obj(['ligne_id' => js_add(js_add($D, 'ATL'), $k), 'attc_id' => js_add($D, 'AT1'), 'repas_type' => js_get($l, 0), 'nombre' => js_get($l, 1), 'prix_unitaire' => js_get($l, 2), 'montant' => js_mul(js_get($l, 1), js_get($l, 2)), 'observation' => '']));
}));
js_callf($ins, 'Commandes', js_obj(['commande_id' => js_add($D, 'CMD1'), 'numero' => 'CMD-DEMO-01', 'site_id' => js_add($D, 'S1'), 'date' => js_cf('today_'), 'statut' => 'EN_ATTENTE', 'demandeur_id' => js_add($D, 'U4'), 'valide_par' => '', 'date_validation' => '', 'commentaire' => 'Commande de démonstration', 'date_livraison' => js_cf('addDaysStr_', js_cf('today_'), 2)]));
js_call(js_call($P, 'slice', 6, 9), 'forEach', new JsFn(function($__this, $p = null, $k = null) use ($ins, $D) {
js_callf($ins, 'Commandes_Lignes', js_obj(['ligne_id' => js_add(js_add($D, 'CL'), $k), 'commande_id' => js_add($D, 'CMD1'), 'produit_id' => js_get($p, 'produit_id'), 'qte_demandee' => 20, 'qte_validee' => '', 'stock_site' => 30, 'motif_ajustement' => '']));
}));
js_callf($ins, 'Caisse_Demandes', js_obj(['caisse_id' => js_add($D, 'CA1'), 'numero' => 'CAI-DEMO-001', 'site_id' => js_add($D, 'S1'), 'date' => $avant, 'statut' => 'ALIMENTEE', 'montant_demande' => 20000, 'motif' => 'Achats locaux de la semaine', 'demandeur_id' => js_add($D, 'U4'), 'demandeur_nom' => 'Claire Martin', 'demandeur_poste' => 'Responsable de base', 'montant_valide' => 15000, 'valide_par' => js_add($D, 'U0'), 'date_validation' => $avant, 'motif_rejet' => '', 'montant_verse' => 15000, 'verse_par' => js_add($D, 'U3'), 'date_versement' => $avant, 'mode_versement' => 'Espèces', 'num_piece' => 'DEMO-R1', 'recu_nom' => 'Claire Martin', 'recu_poste' => 'Responsable de base', 'reliquat_restitue' => '', 'justification' => '', 'cloture_demandee_par' => '', 'date_demande_cloture' => '', 'cloture_par' => '', 'date_cloture' => '', 'created_at' => js_cf('now_')]));
js_callf($ins, 'Caisse_Demandes', js_obj(['caisse_id' => js_add($D, 'CA2'), 'numero' => 'CAI-DEMO-002', 'site_id' => js_add($D, 'S2'), 'date' => $hier, 'statut' => 'DEMANDEE', 'montant_demande' => 10000, 'motif' => 'Dépannage légumes frais', 'demandeur_id' => js_add($D, 'U7'), 'demandeur_nom' => 'Camille Petit', 'demandeur_poste' => 'Responsable de base', 'montant_valide' => '', 'valide_par' => '', 'date_validation' => '', 'motif_rejet' => '', 'montant_verse' => '', 'verse_par' => '', 'date_versement' => '', 'mode_versement' => '', 'num_piece' => '', 'recu_nom' => '', 'recu_poste' => '', 'reliquat_restitue' => '', 'justification' => '', 'cloture_demandee_par' => '', 'date_demande_cloture' => '', 'cloture_par' => '', 'date_cloture' => '', 'created_at' => js_cf('now_')]));
$dp = js_get($P, 9);
$tot = js_cf('round2_', js_mul(10, js_callf($pu, $dp)));
js_callf($ins, 'Achats', js_obj(['achat_id' => js_add($D, 'ACH2'), 'date' => $hier, 'fournisseur_id' => js_add($D, 'F1'), 'num_document' => 'DEMO-T-01', 'type_achat' => 'LOCAL', 'site_id' => js_add($D, 'S1'), 'total' => $tot, 'statut_reglement' => 'PAYE', 'created_by' => js_add($D, 'U4')]));
js_callf($ins, 'Achats_Lignes', js_obj(['ligne_id' => js_add($D, 'AL2'), 'achat_id' => js_add($D, 'ACH2'), 'produit_id' => js_get($dp, 'produit_id'), 'quantite' => 10, 'prix_achat_reel' => js_callf($pu, $dp), 'montant' => $tot]));
js_callf($ins, 'Mouvements_Stock', js_obj(['mvt_id' => js_add($D, 'M-L1'), 'date' => $hier, 'lieu_type' => 'SITE', 'site_id' => js_add($D, 'S1'), 'produit_id' => js_get($dp, 'produit_id'), 'type_mvt' => 'ACHAT_LOCAL', 'quantite' => 10, 'prix_unitaire' => js_callf($pu, $dp), 'montant' => $tot, 'repas_type' => '', 'doc_type' => 'ACHAT', 'doc_id' => js_add($D, 'ACH2')]));
js_callf($ins, 'Reglements', js_obj(['reglement_id' => js_add($D, 'REG2'), 'achat_id' => js_add($D, 'ACH2'), 'date' => $hier, 'montant' => $tot, 'mode_paiement' => 'Espèces', 'num_piece' => 'CAI-DEMO-001', 'statut' => 'PAYE', 'saisi_par' => js_add($D, 'U4')]));
js_callf($ins, 'Caisse_Depenses', js_obj(['dep_id' => js_add($D, 'DEP1'), 'caisse_id' => js_add($D, 'CA1'), 'site_id' => js_add($D, 'S1'), 'date' => $hier, 'fournisseur_id' => js_add($D, 'F1'), 'fournisseur_nom' => 'Fournisseur principal', 'num_piece' => 'DEMO-T-01', 'achat_id' => js_add($D, 'ACH2'), 'total' => $tot, 'statut' => 'VALIDE', 'resume' => js_add(js_get($dp, 'designation'), ' × 10'), 'saisi_par' => js_add($D, 'U4'), 'created_at' => js_cf('now_')]));
js_callf($ins, 'Incidents', js_obj(['inc_id' => js_add($D, 'INC1'), 'numero' => 'INC-DEMO-001', 'type' => 'INCIDENT', 'site_id' => js_add($D, 'S1'), 'date' => $avant, 'categorie' => 'Rupture de produit', 'gravite' => 'MAJEURE', 'description' => js_add(js_add('Rupture de ', js_get(js_get($P, 0), 'designation')), ' au déjeuner'), 'client_id' => '', 'client_nom' => '', 'declare_par' => js_add($D, 'U4'), 'declare_nom' => 'Claire Martin', 'declare_poste' => 'Responsable de base', 'statut' => 'EN_COURS', 'cause' => 'Stock minimum mal défini', 'controle_note' => '', 'clos_par' => '', 'date_cloture' => '', 'motif_renvoi' => '', 'created_at' => js_cf('now_')]));
js_callf($ins, 'Incidents_Actions', js_obj(['action_id' => js_add($D, 'ACT1'), 'inc_id' => js_add($D, 'INC1'), 'action' => 'Réviser le seuil de stock minimum', 'responsable' => 'Magasinier', 'echeance' => $hier, 'statut' => 'A_FAIRE', 'date_faite' => '', 'resultat' => '', 'created_at' => js_cf('now_')]));
js_callf($ins, 'Incidents', js_obj(['inc_id' => js_add($D, 'INC2'), 'numero' => 'REC-DEMO-002', 'type' => 'RECLAMATION', 'site_id' => js_add($D, 'S1'), 'date' => $avant, 'categorie' => 'Quantité insuffisante', 'gravite' => 'MINEURE', 'description' => 'Portions jugées légères au dîner', 'client_id' => js_add($D, 'C1'), 'client_nom' => 'Client A', 'declare_par' => js_add($D, 'U4'), 'declare_nom' => 'Claire Martin', 'declare_poste' => 'Responsable de base', 'statut' => 'CLOS', 'cause' => 'Grammage non respecté', 'controle_note' => 'Vérifié sur le service du lendemain', 'clos_par' => js_add($D, 'U1'), 'date_cloture' => $hier, 'motif_renvoi' => '', 'created_at' => js_cf('now_')]));
js_callf($ins, 'Incidents_Actions', js_obj(['action_id' => js_add($D, 'ACT2'), 'inc_id' => js_add($D, 'INC2'), 'action' => 'Rappel des grammages à l\'équipe', 'responsable' => 'Chef de cuisine', 'echeance' => $hier, 'statut' => 'FAITE', 'date_faite' => $hier, 'resultat' => 'Équipe briefée', 'created_at' => js_cf('now_')]));
$pp = js_get($P, 2);
$pq = 2;
js_callf($ins, 'Pertes', js_obj(['perte_id' => js_add($D, 'PT1'), 'date' => $hier, 'site_id' => js_add($D, 'S1'), 'produit_id' => js_get($pp, 'produit_id'), 'quantite' => $pq, 'motif' => 'PERIME', 'commentaire' => 'DLC dépassée', 'pu' => js_callf($pu, $pp), 'montant' => js_cf('round2_', js_mul($pq, js_callf($pu, $pp))), 'saisi_par' => js_add($D, 'U6'), 'created_at' => js_cf('now_')]));
js_callf($ins, 'Mouvements_Stock', js_obj(['mvt_id' => js_add($D, 'M-P1'), 'date' => $hier, 'lieu_type' => 'SITE', 'site_id' => js_add($D, 'S1'), 'produit_id' => js_get($pp, 'produit_id'), 'type_mvt' => 'SORTIE_CONSO', 'quantite' => js_neg($pq), 'prix_unitaire' => js_callf($pu, $pp), 'montant' => js_neg(js_cf('round2_', js_mul($pq, js_callf($pu, $pp)))), 'repas_type' => '', 'doc_type' => 'PERTE', 'doc_id' => js_add($D, 'PT1')]));
$pcost = (js_truthy($__t0 = js_call($GLOBALS['Pertes_'], 'coutPortion_', js_add($D, 'R1'), js_call($GLOBALS['Stock_'], 'positions'), js_callf(new JsFn(function($__this) use ($prods) {
$m = js_obj([]);
js_call($prods, 'forEach', new JsFn(function($__this, $x = null) use ($m) {
js_set($m, js_get($x, 'produit_id'), $x);
}));
return $m;
})))) ? $__t0 : 0);
js_callf($ins, 'Pertes', js_obj(['perte_id' => js_add($D, 'PT2'), 'date' => $hier, 'site_id' => js_add($D, 'S1'), 'produit_id' => '', 'recette_id' => js_add($D, 'R1'), 'quantite' => 12, 'motif' => 'NON_SERVI', 'commentaire' => 'Effectif du jour inférieur au prévu', 'pu' => $pcost, 'montant' => js_cf('round2_', js_mul(12, $pcost)), 'saisi_par' => js_add($D, 'U6'), 'created_at' => js_cf('now_')]));
$sd = js_call($GLOBALS['Utilities'], 'getUuid');
js_callf($ins, 'Users', js_obj(['user_id' => js_add($D, 'UADM'), 'login' => 'demo', 'nom' => 'Hadj', 'prenom' => 'Yacine', 'email' => '', 'role' => 'ADMIN', 'password_hash' => js_call($GLOBALS['Auth_'], 'hash_', 'demo', $sd), 'salt' => $sd, 'actif' => true, 'must_change_pw' => false, 'last_login' => '', 'created_at' => js_cf('now_'), 'created_by' => 'demo']));
if (!js_truthy(js_call($GLOBALS['Db_'], 'update', 'Parametres', 'cle', 'DEMO_ONECLICK', js_obj(['valeur' => '1'])))) {
js_call($GLOBALS['Db_'], 'insert', 'Parametres', js_obj(['cle' => 'DEMO_ONECLICK', 'valeur' => '1', 'type' => 'text', 'groupe' => 'Démonstration', 'libelle' => 'Bouton « Démonstration en un clic » sur la page de connexion (1 = oui)']));
}
try {
$e0 = js_get(js_call($GLOBALS['Db_'], 'all', 'Entreprise'), 0);
if (!js_truthy($e0)) {
js_call($GLOBALS['Db_'], 'insert', 'Entreprise', js_obj(['ent_id' => 'ENT', 'raison_sociale' => 'Société Démo', 'raison_sociale_ar' => 'شركة تجريبية', 'devise' => 'DZD']));
} else {
js_call($GLOBALS['Db_'], 'update', 'Entreprise', 'ent_id', js_get($e0, 'ent_id'), js_obj(['raison_sociale' => 'Société Démo', 'raison_sociale_ar' => 'شركة تجريبية', 'adresse' => 'Zone d\'activités, Rouïba, Alger', 'telephone' => '023 00 00 00', 'email' => 'contact@societe-demo.example', 'rc' => '00/00-0000000 B 00', 'identifiant_fiscal' => '000000000000000', 'article_imposition' => '00000000000']));
}
} catch (\Throwable $__ex) {
$e = js_err($__ex);

}
js_callf($ins, 'Rapports_Jour', js_obj(['rj_id' => js_add($D, 'RJ1'), 'site_id' => js_add($D, 'S1'), 'date' => $hier, 'statut' => 'TRANSMIS', 'personnel_absent' => 2, 'absents_detail' => '2 agents de service', 'commentaire' => 'Journée normale', 'actions' => 'Seuil de stock à réviser', 'redige_nom' => 'Claire Martin', 'redige_poste' => 'Responsable de base', 'transmis_par' => js_add($D, 'U4'), 'date_transmission' => js_cf('now_'), 'snapshot_json' => js_call($GLOBALS['JSON'], 'stringify', js_call($GLOBALS['RapportJour_'], 'auto_', js_add($D, 'S1'), $hier)), 'created_at' => js_cf('now_'), 'updated_at' => js_cf('now_')]));
try {
js_cf('demoParcours_');
} catch (\Throwable $__ex) {
$e = js_err($__ex);
js_call($GLOBALS['Logger'], 'log', js_add('Parcours de démonstration interrompu : ', js_get($e, 'message')));
}
js_cf('demoEtapes');
js_call($GLOBALS['Logger'], 'log', js_add(js_add('Démonstration créée : 2 sites (Base Nord, Base Sud), 8 comptes demo.* (mot de passe ', $GLOBALS['DEMO_PW_']), '), puis un parcours complet exécuté avec les vrais services (commande, livraison, réception, bons de commande, paiements, inventaire, cession, menus, caisse, incidents, pertes, attachements, signatures électroniques). Effacez avec demoClear().'));
});
$GLOBALS['demoClear'] = new JsFn(function($__this) {
js_cf('ownerOnly_');
$total = 0;
$gone = js_obj([]);
$noms = js_call($GLOBALS['Object'], 'keys', $GLOBALS['SCHEMA_']);
$premier = new JsFn(function($__this, $name = null) {
return js_get(js_call(js_get($GLOBALS['SCHEMA_'], $name), 'split', ','), 0);
});
js_call($noms, 'forEach', new JsFn(function($__this, $name = null) use ($premier, $gone, &$total) {
$idc = js_callf($premier, $name);
$n = 0;
try {
js_call($GLOBALS['Db_'], 'replace', $name, new JsFn(function($__this, $o = null) use (&$n, $idc, $gone) {
$hit = js_call(js_call($GLOBALS['Object'], 'keys', $o), 'some', new JsFn(function($__this, $k = null) use ($o) {
return (js_truthy($__t0 = js_seq(js_typeof(js_get($o, $k)), 'string')) ? js_seq(js_call(js_get($o, $k), 'indexOf', 'DEMO-'), 0) : $__t0);
}));
if (js_truthy($hit)) {
($n++);
if (js_truthy(js_get($o, $idc))) {
js_set($gone, js_get($o, $idc), true);
}
}
return $hit;
}), js_arr([]));
} catch (\Throwable $__ex) {
$e = js_err($__ex);
return null;
}
($total = js_add($total, $n));
}));
for ($passe = 0; js_lt($passe, 5); ($passe++)) {
$nouveau = 0;
js_call(js_call($GLOBALS['Object'], 'keys', $GLOBALS['DEMO_LIENS_']), 'forEach', new JsFn(function($__this, $name = null) use ($premier, $gone, &$nouveau) {
$idc = js_callf($premier, $name);
$cols = js_get($GLOBALS['DEMO_LIENS_'], $name);
try {
js_call($GLOBALS['Db_'], 'replace', $name, new JsFn(function($__this, $o = null) use ($cols, $gone, &$nouveau, $idc) {
$hit = js_call($cols, 'some', new JsFn(function($__this, $c = null) use ($o, $gone) {
return (js_truthy($__t0 = js_get($o, $c)) ? js_get($gone, js_get($o, $c)) : $__t0);
}));
if (js_truthy($hit)) {
($nouveau++);
if (js_truthy(js_get($o, $idc))) {
js_set($gone, js_get($o, $idc), true);
}
}
return $hit;
}), js_arr([]));
} catch (\Throwable $__ex) {
$e = js_err($__ex);

}
}));
($total = js_add($total, $nouveau));
if (!js_truthy($nouveau)) {
break;
}
}
try {
js_call($GLOBALS['Db_'], 'replace', 'Parametres', new JsFn(function($__this, $o = null) {
return js_seq(js_get($o, 'cle'), 'DEMO_ONECLICK');
}), js_arr([]));
} catch (\Throwable $__ex) {
$e = js_err($__ex);

}
js_call($GLOBALS['Logger'], 'log', js_add(js_add('Démonstration effacée : ', $total), ' ligne(s). Vos sites, comptes, catalogue et paramètres réels n\'ont pas été touchés.'));
});
$GLOBALS['demoNuit_'] = new JsFn(function($__this) {
if (!js_truthy(js_call($GLOBALS['Db_'], 'find', 'Parametres', new JsFn(function($__this, $x = null) {
return (js_truthy($__t0 = js_seq(js_get($x, 'cle'), 'DEMO_ONECLICK')) ? js_seq(js_cf('String', js_get($x, 'valeur')), '1') : $__t0);
})))) {
return null;
}
($GLOBALS['DEMO_AUTO_'] = true);
try {
js_cf('demoClear');
js_cf('demoData');
} finally {
($GLOBALS['DEMO_AUTO_'] = false);
}
});
$GLOBALS['installerDemoUnClic'] = new JsFn(function($__this) {
js_cf('ownerOnly_');
js_call(js_call($GLOBALS['ScriptApp'], 'getProjectTriggers'), 'forEach', new JsFn(function($__this, $t = null) {
if (js_seq(js_call($t, 'getHandlerFunction'), 'demoNuit_')) {
js_call($GLOBALS['ScriptApp'], 'deleteTrigger', $t);
}
}));
js_call(js_call(js_call(js_call(js_call($GLOBALS['ScriptApp'], 'newTrigger', 'demoNuit_'), 'timeBased'), 'everyDays', 1), 'atHour', 3), 'create');
js_cf('demoData');
js_call($GLOBALS['Logger'], 'log', 'Démonstration en un clic prête : identifiant demo / mot de passe demo. Remise à zéro chaque nuit vers 3 h.');
});
}, 'run' => function () {
$GLOBALS['DEMO_PW_'] = 'Demo@2026';
$GLOBALS['DEMO_CATALOGUE_'] = js_arr([js_arr(['VP-001', 'Poulet entier', 'VP', 'KG', 650]), js_arr(['VP-002', 'Bœuf haché', 'VP', 'KG', 1100]), js_arr(['VP-003', 'Filet de poisson blanc', 'VP', 'KG', 1400]), js_arr(['VP-004', 'Escalope de dinde', 'VP', 'KG', 950]), js_arr(['VP-005', 'Saucisse', 'VP', 'KG', 800]), js_arr(['AG-001', 'Riz long', 'AG', 'KG', 160]), js_arr(['AG-002', 'Pâtes', 'AG', 'KG', 140]), js_arr(['AG-003', 'Farine', 'AG', 'KG', 90]), js_arr(['AG-004', 'Huile de tournesol', 'AG', 'L', 240]), js_arr(['AG-005', 'Sucre', 'AG', 'KG', 110]), js_arr(['AG-006', 'Sel fin', 'AG', 'KG', 50]), js_arr(['AG-007', 'Lentilles', 'AG', 'KG', 220]), js_arr(['AG-008', 'Pois chiches', 'AG', 'KG', 250]), js_arr(['AG-009', 'Concentré de tomate', 'AG', 'BTE', 180]), js_arr(['AG-010', 'Semoule', 'AG', 'KG', 130]), js_arr(['AG-011', 'Café', 'AG', 'KG', 1200]), js_arr(['AG-012', 'Thé', 'AG', 'BTE', 320]), js_arr(['FL-001', 'Pommes de terre', 'FL', 'KG', 80]), js_arr(['FL-002', 'Carottes', 'FL', 'KG', 90]), js_arr(['FL-003', 'Oignons', 'FL', 'KG', 80]), js_arr(['FL-004', 'Tomates', 'FL', 'KG', 180]), js_arr(['FL-005', 'Courgettes', 'FL', 'KG', 170]), js_arr(['FL-006', 'Salade verte', 'FL', 'U', 90]), js_arr(['FL-007', 'Pommes', 'FL', 'KG', 190]), js_arr(['FL-008', 'Bananes', 'FL', 'KG', 170]), js_arr(['FL-009', 'Oranges', 'FL', 'KG', 160]), js_arr(['FL-010', 'Poivrons', 'FL', 'KG', 260]), js_arr(['FL-011', 'Ail', 'FL', 'KG', 600]), js_arr(['FL-012', 'Persil', 'FL', 'BOT', 70]), js_arr(['BOF-001', 'Lait', 'BOF', 'L', 100]), js_arr(['BOF-002', 'Œufs', 'BOF', 'U', 25]), js_arr(['BOF-003', 'Beurre', 'BOF', 'KG', 850]), js_arr(['BOF-004', 'Yaourt nature', 'BOF', 'U', 35]), js_arr(['BOF-005', 'Fromage râpé', 'BOF', 'KG', 900]), js_arr(['BOF-006', 'Crème fraîche', 'BOF', 'L', 400]), js_arr(['BOI-001', 'Eau minérale 1,5 L', 'BOI', 'BTL', 40]), js_arr(['BOI-002', 'Eau minérale 0,5 L', 'BOI', 'BTL', 25]), js_arr(['BOI-003', 'Jus d\'orange', 'BOI', 'L', 190]), js_arr(['BOI-004', 'Boisson gazeuse', 'BOI', 'BTL', 80]), js_arr(['PDE-001', 'Liquide vaisselle', 'PDE', 'BID', 500]), js_arr(['PDE-002', 'Désinfectant sols', 'PDE', 'BID', 900]), js_arr(['PDE-003', 'Sacs poubelle', 'PDE', 'ROU', 300]), js_arr(['PDE-004', 'Gants jetables', 'PDE', 'BTE', 450]), js_arr(['PDE-005', 'Papier essuie-tout', 'PDE', 'ROU', 220]), js_arr(['PDE-006', 'Éponges', 'PDE', 'PQT', 200])]);
$GLOBALS['DEMO_LIENS_'] = js_obj(['Achats_Lignes' => js_arr(['achat_id']), 'Reglements' => js_arr(['achat_id']), 'Commandes_Lignes' => js_arr(['commande_id']), 'Demandes_Achat' => js_arr(['commande_id']), 'Demandes_Achat_Lignes' => js_arr(['demande_id']), 'Livraisons' => js_arr(['commande_id']), 'Livraisons_Lignes' => js_arr(['bl_id']), 'Receptions' => js_arr(['bl_id']), 'Receptions_Lignes' => js_arr(['reception_id']), 'Bons_Anomalies' => js_arr(['reception_id']), 'Bons_Anomalies_Lignes' => js_arr(['bon_id']), 'Inventaires_Lignes' => js_arr(['inventaire_id']), 'Cessions_Lignes' => js_arr(['cession_id']), 'Menus_Lignes' => js_arr(['menu_id']), 'Menus_Plats' => js_arr(['menu_id']), 'Att_Client_Lignes' => js_arr(['attc_id']), 'Recettes_Lignes' => js_arr(['recette_id']), 'Incidents_Actions' => js_arr(['inc_id']), 'Caisse_Depenses' => js_arr(['caisse_id']), 'Bons_Commande_Lignes' => js_arr(['bc_id']), 'Bons_Commande_Sources' => js_arr(['bc_id', 'demande_id']), 'Bons_Commande_Receptions' => js_arr(['bc_id', 'achat_id']), 'Signatures' => js_arr(['doc_id']), 'Mouvements_Stock' => js_arr(['doc_id']), 'Audit_Log' => js_arr(['entite_id'])]);
$GLOBALS['DEMO_AUTO_'] = false;
}];
