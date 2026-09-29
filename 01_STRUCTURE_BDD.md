# Structure de la base Google Sheets

`*` = clé primaire · `→ Table` = clé étrangère. Les 36 onglets sont créés par `setup()` (Setup.gs). Modules : 1 Configuration · 2 Magasin/Achats · 3 Opérations · 4 Portail intendant · 5 Attachements/Reporting.


## Entreprise  _(module 1)_
Infos société (1 seule ligne, id ENT)

| Colonne | Clé |
|---|---|
| ent_id | PK |
| raison_sociale |  |
| adresse |  |
| telephone |  |
| email |  |
| identifiant_fiscal |  |
| devise |  |
| logo_file_id |  |
| entete_document |  |
| updated_at |  |

## Parametres  _(module 1)_
Paramètres globaux clé/valeur

| Colonne | Clé |
|---|---|
| cle | PK |
| valeur |  |
| type |  |
| groupe |  |
| libelle |  |

## Sites  _(module 1)_
Sites d'exploitation (objectif PRJ et majoration par site)

| Colonne | Clé |
|---|---|
| site_id | PK |
| code |  |
| nom |  |
| adresse |  |
| client_nom |  |
| contrat_id | → Contrats |
| objectif_prj |  |
| taux_majoration |  |
| actif |  |
| created_at |  |

## Contrats  _(module 1)_
Contrats clients (base de la réutilisation multi-contrats)

| Colonne | Clé |
|---|---|
| contrat_id | PK |
| client_nom |  |
| libelle |  |
| date_debut |  |
| date_fin |  |
| mode_facturation |  |
| actif |  |

## Personnel_Site  _(module 1)_
Signataires nominatifs par site

| Colonne | Clé |
|---|---|
| personnel_id | PK |
| site_id | → Sites |
| nom |  |
| prenom |  |
| fonction |  |
| est_signataire |  |
| actif |  |

## Users  _(module 1)_
Comptes (mot de passe haché + sel)

| Colonne | Clé |
|---|---|
| user_id | PK |
| login |  |
| nom |  |
| prenom |  |
| email |  |
| role |  |
| password_hash |  |
| salt |  |
| actif |  |
| must_change_pw |  |
| last_login |  |
| created_at |  |
| created_by |  |

## User_Sites  _(module 1)_
Rattachement intendant ↔ sites (N-N)

| Colonne | Clé |
|---|---|
| id | PK |
| user_id | → Users |
| site_id | → Sites |

## Modules  _(module 1)_
Registre des modules et droits : pilote le menu et la matrice

| Colonne | Clé |
|---|---|
| code | PK |
| libelle |  |
| type |  |
| groupe |  |
| ordre |  |
| admin_only |  |
| actif |  |

## Permissions  _(module 1)_
Matrice de droits par utilisateur

| Colonne | Clé |
|---|---|
| perm_id | PK |
| user_id | → Users |
| module_code | → Modules |
| can_view |  |
| can_edit |  |

## Roles_Defaut  _(module 1)_
Modèle de droits appliqué par rôle

| Colonne | Clé |
|---|---|
| id | PK |
| role |  |
| module_code | → Modules |
| can_view |  |
| can_edit |  |

## Audit_Log  _(module 1)_
Journal des actions sensibles

| Colonne | Clé |
|---|---|
| log_id | PK |
| ts |  |
| user_id | → Users |
| action |  |
| entite |  |
| entite_id |  |
| detail |  |

## Categories  _(module 2)_
Familles = colonnes du fichier (VP, FL, AG, BOF, BOI, PDE)

| Colonne | Clé |
|---|---|
| categorie_id | PK |
| code |  |
| libelle |  |
| groupe_cout |  |
| ordre |  |
| actif |  |

## Unites  _(module 2)_
Unités de mesure

| Colonne | Clé |
|---|---|
| code | PK |
| libelle |  |

## Catalogue_Produits  _(module 2)_
Catalogue issu de vos inventaires

| Colonne | Clé |
|---|---|
| produit_id | PK |
| code |  |
| designation |  |
| categorie_id | → Categories |
| sous_categorie |  |
| conservation |  |
| unite | → Unites |
| conditionnement |  |
| grammage_ref_g |  |
| prix_reference |  |
| actif |  |

## Fournisseurs  _(module 2)_
Fournisseurs

| Colonne | Clé |
|---|---|
| fournisseur_id | PK |
| nom |  |
| contact |  |
| telephone |  |
| adresse |  |
| delai_paiement_j |  |
| actif |  |

## Achats  _(module 2)_
Achats Magasin Central et achats locaux (prix d'achat réel)

| Colonne | Clé |
|---|---|
| achat_id | PK |
| date |  |
| fournisseur_id | → Fournisseurs |
| num_document |  |
| type_achat |  |
| site_id | → Sites |
| total |  |
| statut_reglement |  |
| created_by | → Users |

## Achats_Lignes  _(module 2)_
Lignes d'achat

| Colonne | Clé |
|---|---|
| ligne_id | PK |
| achat_id | → Achats |
| produit_id | → Catalogue_Produits |
| quantite |  |
| prix_achat_reel |  |
| montant |  |

## Reglements  _(module 2)_
Règlements et échéancier

| Colonne | Clé |
|---|---|
| reglement_id | PK |
| achat_id | → Achats |
| date |  |
| montant |  |
| mode_paiement |  |
| num_piece |  |
| echeance |  |
| statut |  |

## Mouvements_Stock  _(module 2-4)_
Registre unique : le stock est calculé (quantité signée +/−)

| Colonne | Clé |
|---|---|
| mvt_id | PK |
| date |  |
| lieu_type |  |
| site_id | → Sites |
| produit_id | → Catalogue_Produits |
| type_mvt |  |
| quantite |  |
| prix_unitaire |  |
| montant |  |
| repas_type | → Types_Repas |
| doc_type |  |
| doc_id |  |

## Commandes  _(module 3)_
Expressions de besoin des sites

| Colonne | Clé |
|---|---|
| commande_id | PK |
| numero |  |
| site_id | → Sites |
| date |  |
| statut |  |
| demandeur_id | → Users |
| valide_par | → Users |
| date_validation |  |
| commentaire |  |

## Commandes_Lignes  _(module 3)_
Lignes de commande

| Colonne | Clé |
|---|---|
| ligne_id | PK |
| commande_id | → Commandes |
| produit_id | → Catalogue_Produits |
| qte_demandee |  |
| qte_validee |  |
| stock_site |  |
| motif_ajustement |  |

## Livraisons  _(module 3)_
BL Magasin Central → site (prix majoré)

| Colonne | Clé |
|---|---|
| bl_id | PK |
| numero |  |
| date |  |
| site_id | → Sites |
| commande_id | → Commandes |
| taux_majoration |  |
| total_achat |  |
| total_majore |  |
| statut |  |

## Livraisons_Lignes  _(module 3)_
Lignes de BL

| Colonne | Clé |
|---|---|
| ligne_id | PK |
| bl_id | → Livraisons |
| produit_id | → Catalogue_Produits |
| quantite |  |
| pu_achat |  |
| pu_majore |  |
| montant |  |

## Receptions  _(module 3)_
Bons de réception sur site

| Colonne | Clé |
|---|---|
| reception_id | PK |
| bl_id | → Livraisons |
| site_id | → Sites |
| date |  |
| receptionnaire_id | → Users |
| statut |  |
| commentaire |  |

## Receptions_Lignes  _(module 3)_
Contrôle quantitatif/qualitatif

| Colonne | Clé |
|---|---|
| ligne_id | PK |
| reception_id | → Receptions |
| produit_id | → Catalogue_Produits |
| qte_livree |  |
| qte_recue |  |
| qte_conforme |  |
| anomalie |  |

## Bons_Anomalies  _(module 3)_
Retour, Avarie, PV de non-réception

| Colonne | Clé |
|---|---|
| bon_id | PK |
| type |  |
| numero |  |
| date |  |
| site_id | → Sites |
| reception_id | → Receptions |
| motif |  |
| statut |  |
| total |  |

## Bons_Anomalies_Lignes  _(module 3)_
Lignes des bons d'anomalie

| Colonne | Clé |
|---|---|
| ligne_id | PK |
| bon_id | → Bons_Anomalies |
| produit_id | → Catalogue_Produits |
| quantite |  |
| pu |  |
| montant |  |

## Cessions  _(module 3)_
Cessions inter-chantiers (IN/OUT)

| Colonne | Clé |
|---|---|
| cession_id | PK |
| numero |  |
| date |  |
| site_source_id | → Sites |
| site_dest_id | → Sites |
| statut |  |
| total |  |

## Cessions_Lignes  _(module 3)_
Lignes de cession

| Colonne | Clé |
|---|---|
| ligne_id | PK |
| cession_id | → Cessions |
| produit_id | → Catalogue_Produits |
| quantite |  |
| pu |  |
| montant |  |

## Inventaires  _(module 3)_
Inventaires physiques par catégorie

| Colonne | Clé |
|---|---|
| inventaire_id | PK |
| date |  |
| site_id | → Sites |
| categorie_id | → Categories |
| statut |  |
| valide_par | → Users |
| total |  |

## Inventaires_Lignes  _(module 3)_
Écart théorique/compté

| Colonne | Clé |
|---|---|
| ligne_id | PK |
| inventaire_id | → Inventaires |
| produit_id | → Catalogue_Produits |
| qte_theorique |  |
| qte_comptee |  |
| ecart |  |
| pu |  |

## Types_Repas  _(module 4)_
Types de repas et coefficient Homme/Jour

| Colonne | Clé |
|---|---|
| code | PK |
| libelle |  |
| coeff_hj |  |
| ordre |  |
| actif |  |

## Effectifs_Journaliers  _(module 4)_
Prévus / Préparés / Servis / Facturés

| Colonne | Clé |
|---|---|
| eff_id | PK |
| date |  |
| site_id | → Sites |
| repas_type | → Types_Repas |
| prevus |  |
| prepares |  |
| servis |  |
| factures |  |
| saisi_par | → Users |
| updated_at |  |

## PRJ_Journalier  _(module 4)_
PRJ calculé par jour et par site

| Colonne | Clé |
|---|---|
| prj_id | PK |
| date |  |
| site_id | → Sites |
| conso_denrees |  |
| conso_boissons |  |
| conso_pde |  |
| homme_jour |  |
| prj |  |
| objectif_prj |  |
| ecart |  |

## Attachements_Jour  _(module 5)_
Attachement journalier

| Colonne | Clé |
|---|---|
| att_id | PK |
| date |  |
| site_id | → Sites |
| homme_jour |  |
| montant_denrees |  |
| montant_boissons |  |
| montant_pde |  |
| montant_total |  |
| prj |  |
| statut |  |

## Attachements_Mois  _(module 5)_
Attachement mensuel (équivalent de la feuille A13)

| Colonne | Clé |
|---|---|
| att_id | PK |
| mois |  |
| site_id | → Sites |
| inventaire_initial |  |
| inventaire_final |  |
| conso_reelle |  |
| homme_mois |  |
| prj_mensuel |  |
| prj_mois_precedent |  |
| food_cost_ratio |  |
| statut |  |
| valide_par | → Users |
| commentaire_intendant |  |
| decision_dop |  |

## Regles_Fournisseur  _(module 2, configuration)_
Fournisseur habituel par famille ou par produit (le produit l'emporte sur la famille). Conservée par « Vider les données de test ».

| Colonne | Clé |
|---|---|
| regle_id | PK |
| portee | FAMILLE ou PRODUIT |
| cible_id | → Categories ou Catalogue_Produits |
| fournisseur_id | → Fournisseurs |
| actif |  |

## Bons_Commande  _(module 2)_
Bon de commande fournisseur. Statuts : BROUILLON → A_VALIDER (soumis à la cellule opération) → VALIDE, ou ATTENTE_GERANT si le montant dépasse le seuil (Parametres.seuil_approbation_gerant) puis VALIDE après approbation du Gérant → COMMANDE → PARTIEL → RECU ; ou ANNULE (avant toute livraison), CLOS (reliquat abandonné). Numéros : BC-AAAA-NNN. Les colonnes soumis_par… rejete_par tracent le circuit de validation (qui, quand, quel motif de renvoi). `famille_id` n'est renseigné que pour un bon regroupé par famille sans fournisseur.

| Colonne | Clé |
|---|---|
| bc_id | PK |
| numero | BC-AAAA-NNN (ex. BC-2026-001) |
| date |  |
| fournisseur_id | → Fournisseurs |
| famille_id | → Categories |
| statut |  |
| commentaire |  |
| date_envoi |  |
| achat_id | → Achats (créé à la réception) |
| created_by | → Users |
| updated_at |  |
| soumis_par | → Users (acheteur) |
| date_soumission |  |
| valide_ops_par | → Users (cellule opération) |
| date_valide_ops |  |
| montant_valide | montant au moment de la validation |
| gerant_requis | vrai si montant > seuil |
| approuve_gerant_par | → Users (Gérant) |
| date_approbation_gerant |  |
| motif_rejet | dernier motif de renvoi |
| rejete_par | → Users |

## Bons_Commande_Lignes  _(module 2)_
Lignes d'un bon. `qte_recue` est le cumul reçu sur toutes les livraisons (reste = quantite − qte_recue).

| Colonne | Clé |
|---|---|
| ligne_id | PK |
| bc_id | → Bons_Commande |
| produit_id | → Catalogue_Produits |
| quantite |  |
| prix_unitaire |  |
| qte_recue |  |

## Bons_Commande_Sources  _(module 2)_
Traçabilité : quelle ligne de demande d'achat (donc quel site) est reprise dans quel bon. Une ligne de demande n'apparaît qu'une fois ; supprimer la source la remet « à commander ».

| Colonne | Clé |
|---|---|
| source_id | PK |
| bc_id | → Bons_Commande |
| demande_id | → Demandes_Achat |
| ligne_demande_id | → Demandes_Achat_Lignes |
| produit_id | → Catalogue_Produits |
| site_id | → Sites |
| quantite |  |

## Bons_Commande_Receptions  _(module 2)_
Une ligne par livraison reçue sur un bon (un bon peut être livré en plusieurs fois). Chaque livraison crée un achat du Magasin Central.

| Colonne | Clé |
|---|---|
| rec_id | PK |
| bc_id | → Bons_Commande |
| date |  |
| achat_id | → Achats |
| num_document | facture / BL fournisseur |
| total |  |

## Évolutions v5 (colonnes ajoutées à des onglets existants)
| Onglet | Colonne | Rôle |
|---|---|---|
| Catalogue_Produits | `seuil_alerte` | Stock central sous lequel le produit est proposé automatiquement dans « À commander » |
| Catalogue_Produits | `qte_reappro` | Lot minimum commandé quand le seuil est franchi |
| Reglements | `saisi_par` | → Users : le DAF qui a enregistré le paiement |
| Parametres | ligne `seuil_approbation_gerant` | Seuil (DA) au-delà duquel le Gérant doit approuver un bon de commande |
| Demandes_Achat | numéros `BD-AAAA-NNN` | Bon de demande ; créées directement au statut APPROUVEE (validation d'office par la cellule opération) |
| Livraisons | numéros `BL-AAAA-NNN` | |

