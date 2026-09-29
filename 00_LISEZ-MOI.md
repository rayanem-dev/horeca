# Horeca Multicatering — socle + Module 1

## Architecture des fichiers Apps Script
| Fichier | Rôle |
|---|---|
| `Code.gs` | `doGet`, registre `ACTIONS_` (module + niveau requis par action), `apiCall`, `apiView` |
| `Auth.gs` | Hash des mots de passe, sessions (CacheService), permissions, `apiLogin`, `apiLogout` |
| `Service.gs` | Utilitaires, couche d'accès Sheets `Db_`, service `Config_` (Module 1) |
| `Achats.gs` | Services `Catalogue_`, `Fournisseurs_`, `Achats_` (Module 2) |
| `Logistique.gs` | `Stock_` (solde calculé), `Commandes_`, `Receptions_` (Modules 3 et 4 : commandes → expédition → réception) |
| `BonsCommande.gs` | `BonsCommande_` : bons de commande fournisseurs générés depuis les demandes d'achat approuvées (règles fournisseur, regroupement multi-sites, édition, réception → achat) |
| `Exploitation.gs` | `Sorties_`, `Effectifs_`, `PRJ_` (Module 4 : sorties par repas, registre des effectifs, jauge PRJ en direct) |
| `Inventaires.gs` | `Inventaires_` (comptage par famille, validation Opérations), `Cessions_` (transfert inter-sites) — Module 3 |
| `Rapports.gs` | `Attachements_` (journalier en direct, mensuel par méthode inventaire), `Dashboard_` (KPI multi-sites, export CSV) — Module 5 |
| `Bdd.gs` | `Bdd_` — sauvegarde/restauration/vidage de la base (Gérant uniquement) |
| `Setup.gs` | `setup()` : crée les 36 onglets, données de départ, compte `admin` |
| `Index_UI.html` | Coquille : styles, menu latéral, modale |
| `Login_UI.html` | Connexion + changement obligatoire du mot de passe temporaire |
| `Client_Core_UI.html` | Session, `api()`, menu dynamique, chargement des modules, aides de formulaire partagées |
| `Config_UI.html` | Module 1 (Entreprise, Sites et personnel, Utilisateurs et droits, Finance) |
| `Catalogue_UI.html` | Module 2 : catalogue produits |
| `Achats_UI.html` | Module 2 : achats fournisseurs, règlements, dettes |
| `Magasin_UI.html` | Module 2 : consultation du stock du Magasin Central (module `MAGASIN`, oublié dans la première livraison) |
| `Commandes_UI.html` | Modules 3/4 : commandes — vue intendant (créer/suivre) et vue Opérations (valider/expédier), partagée entre `PORTAIL_COMMANDES` et `OPS_COMMANDES` |
| `Receptions_UI.html` | Modules 3/4 : réceptions — vue intendant (réceptionner) et vue Opérations (historique/écarts), partagée entre `PORTAIL_RECEPTIONS` et `OPS_RECEPTIONS` |
| `Sorties_UI.html` | Module 4 : saisie des sorties de stock par repas, avec stock du site affiché en direct |
| `Effectifs_UI.html` | Module 4 : registre des effectifs (prévu/préparé/servi/facturé) par repas et par date |
| `PRJ_UI.html` | Module 4 : jauge PRJ du jour (barre visuelle, écart à l'objectif) |
| `Inventaires_UI.html` | Module 3 : inventaires — vue intendant (compter/soumettre) et vue Opérations (valider/rejeter), partagée entre `PORTAIL_INVENTAIRES` et `OPS_INVENTAIRES` |
| `Cessions_UI.html` | Module 3 : cessions inter-sites (Opérations uniquement) |
| `BonsCommande_UI.html` | Module 2 : bons de commande — à commander, bons éditables, règles fournisseur, réception |
| `DemandesAchat_UI.html` | Module 3 : demandes d'achat (pénurie au Magasin Central) — approbation Gérant, visibilité Opérations/Achat |
| `Attachements_UI.html` | Module 5 : attachement journalier (direct) et mensuel (génération/validation/commentaire) |
| `Dashboard_UI.html` | Module 5 : tableau de bord consolidé du Gérant (PRJ moyen, conformité, stock, dettes) |
| `Reporting_UI.html` | Module 5 : export CSV des mouvements de stock, filtrable site/famille/période |
| `appsscript.json` | Manifeste (fuseau Alger, déploiement web) |

**Important — noms de fichiers Apps Script :** un `.gs` et un `.html` ne peuvent pas porter le même nom dans un même projet (Apps Script ignore l'extension pour l'unicité). C'est pourquoi les vues HTML sont suffixées `_UI` (`Achats_UI.html` à côté de `Achats.gs`, etc.). Gardez cette convention pour les prochains modules.

Ajouter un module = 1 ligne dans `MODULES_` (Setup.gs) + 1 ligne dans `VIEWS_` (Code.gs) + ses actions dans `ACTIONS_` + son fichier HTML.
Deux codes de module peuvent pointer vers le même fichier de vue (ex. `PORTAIL_COMMANDES` et `OPS_COMMANDES` → `Commandes_UI.html`) : le script y détecte le rôle avec `can('OPS_COMMANDES')` et adapte l'affichage. Une action « bootstrap » commune aux deux vues peut omettre `module` dans `ACTIONS_` (pas de garde automatique) à condition de vérifier elle-même les droits avec `Auth_.can_` — comme le font `Commandes_.bootstrap` et `Receptions_.bootstrap`.

## Installation
1. Créez un Google Sheet vide → Extensions > Apps Script (script lié au classeur).
2. Créez les 4 fichiers `.gs` et les 4 fichiers `.html` avec les mêmes noms ; remplacez `appsscript.json` (Paramètres du projet > afficher le manifeste).
3. Exécutez `setup()`, autorisez l'accès (Sheets, Drive pour le logo), puis lisez le mot de passe temporaire de `admin` dans le journal d'exécution.
4. Importez `Catalogue_Produits.csv` : sélectionnez l'onglet `Catalogue_Produits` > Fichier > Importer > Importer > « Remplacer la feuille actuelle » (le CSV contient les mêmes en-têtes que l'onglet).
5. Déployer > Nouveau déploiement > Application Web : exécuter en tant que **moi**, accès **tout le monde**. Après chaque modification du code, créez une nouvelle version du déploiement.
6. Oubli du mot de passe admin : exécutez `resetAdminPassword()`.

## Mise à jour v4 : bons de commande fournisseurs

Une demande d'achat approuvée par le Gérant n'est plus une simple liste : le Service Achat la transforme
en **bons de commande**.

- **Regroupement multi-sites** : toutes les demandes approuvées (Alger, Oran…) sont additionnées par produit.
- **Un bon par fournisseur** : chaque produit va chez son fournisseur habituel selon les **règles**
  (onglet « Règles fournisseur ») — une règle par famille, avec des exceptions par produit. Une règle produit
  l'emporte sur celle de sa famille. Sans règle, le bon est regroupé **par famille** (viandes, entretien…) et
  vous choisissez le fournisseur dans le bon.
- **Modifiable** : un bon en brouillon accepte l'ajout, la modification et la suppression de lignes, le
  changement de fournisseur et de prix (proposés : dernier prix payé à ce fournisseur, sinon prix de référence).
  On peut aussi créer un bon manuel.
- **Cycle de vie** : Brouillon → Commandé (rouvrable) → Partiellement reçu → Reçu, ou Annulé / Clos.
  « Réceptionner » saisit les quantités et prix réels de la livraison et crée l'**achat du Magasin Central**
  (entrée en stock, règlement) : Opérations peut alors compléter la commande.
- **Rien n'est commandé deux fois** : chaque ligne de demande n'est reprise que dans un seul bon. Retirer une
  ligne, supprimer un brouillon ou annuler un bon remet les demandes concernées dans « À commander ».
- Une pastille au menu indique le nombre de demandes approuvées qui attendent d'être commandées.
- **Livraison incomplète** : le bon passe à « Partiellement reçu » et reste ouvert, avec le **reste à recevoir** par
  ligne. « Réceptionner la suite » enregistre la livraison suivante (chaque livraison = un achat distinct, avec son
  n° de facture) jusqu'à ce que tout soit reçu. Si le fournisseur ne livrera jamais le reste, « Clôturer le reliquat »
  ferme le bon (statut Clos) ; le reliquat abandonné n'est alors plus suivi. Un bon partiellement reçu ne s'annule pas.
  La pastille du menu compte aussi les bons partiels qui attendent leur suite.

Mise à jour d'une installation existante :
1. Remplacez `Setup.gs`, `Code.gs`, `Service.gs`, `Logistique.gs`, `Auth.gs`, `Bdd.gs` et toutes les vues `_UI.html` (l'impression touche la plupart d'entre elles).
2. Ajoutez les nouveaux fichiers `BonsCommande.gs` et `BonsCommande_UI.html`.
3. Exécutez `migrateV4` dans l'éditeur Apps Script (crée les 5 onglets et le module, donne le droit aux comptes Achat ;
   sans effet si relancée). Pour un autre profil (ex. Opérations), accordez le module « Bons de commande » dans
   Configuration → Utilisateurs et droits ; le droit « Voir les prix d'achat » est requis.
4. Nouvelle version du déploiement.

### Impression / PDF des documents

Un bouton **Imprimer / PDF** figure sur : bon de commande fournisseur, commande (fiche), **bon de livraison**
(depuis la commande et depuis « Réceptions »), **bon de réception**, **bon d'anomalie**, bon de cession, demande
d'achat, fiche d'inventaire (et **fiche de comptage vierge** à remplir à la main), fiche d'achat, état du stock du
Magasin Central, attachements journalier et mensuel. Chaque document reprend le logo et les mentions légales de
l'entreprise (Configuration → Entreprise), un tableau, les totaux et des cases de signature.
Le bouton ouvre la fenêtre d'impression du navigateur : choisissez une imprimante, ou **« Enregistrer au format PDF »**
comme destination pour obtenir un fichier. Rien n'est stocké côté serveur.
Un intendant n'a jamais accès aux prix d'achat : ses bons de livraison ne montrent que les prix facturés au site.
Correctif lié : une commande « En cours » n'est plus clôturée dès la réception de sa première livraison.

`Vider les données de test` efface désormais aussi les demandes d'achat et les bons de commande (les règles
fournisseur, elles, sont de la configuration et sont conservées).

## Mise à jour v2 → v3 : demandes d'achat (expédition partielle)

Nouveau flux, décrit par le client : si le Magasin Central n'a pas assez de stock pour UNE PARTIE
d'une commande validée, l'expédition n'échoue plus en bloc. Elle livre ce qui est disponible tout
de suite, et crée automatiquement une **demande d'achat** pour le reste — que le Gérant doit
approuver avant que le Service Achat ne l'intègre à ses achats normaux. Une fois ce stock reçu,
Opérations retourne sur la même commande et relance l'expédition pour compléter.

1. Remplacez `Logistique.gs`, `Code.gs`, `Setup.gs`, `Commandes_UI.html`.
2. Ajoutez le nouveau fichier `DemandesAchat_UI.html`.
3. Exécutez `migrateV2` si ce n'est pas déjà fait (elle crée aussi les onglets `Demandes_Achat` /
   `Demandes_Achat_Lignes` et le module correspondant pour une base déjà en service).
4. Nouvelle version du déploiement.

Un statut de commande **« En cours »** apparaît désormais entre Validée et Expédiée : il signale
qu'une partie est partie, et que le reste attend une demande d'achat.

## Mise à jour d'une installation déjà déployée (v1 → v2)

Si `setup()` a déjà été exécuté et que l'application tourne déjà, suivez ces étapes pour intégrer
les mentions légales de l'entreprise et la gestion Base de données sans rien casser :

1. Remplacez le contenu de `Setup.gs`, `Service.gs`, `Code.gs`, `Config_UI.html` par les nouvelles
   versions.
2. Ajoutez le nouveau fichier `Bdd.gs`.
3. Dans l'éditeur Apps Script, sélectionnez la fonction `migrateV2` dans le menu déroulant en haut
   (à côté du bouton Exécuter), puis cliquez sur Exécuter. Elle ajoute les colonnes manquantes
   (`fax`, `mobile`, `rc`, `article_imposition`) à l'onglet `Entreprise` sans toucher aux données
   existantes. Sans risque, et sans effet si vous la relancez par erreur.
4. Créez une **nouvelle version** du déploiement (comme d'habitude après toute modification de code).
5. Dans Configuration → Entreprise, complétez les nouveaux champs (adresse, RC, matricule fiscal,
   article d'imposition, fax, mobile).

## Statut du projet

Les 5 modules du cahier des charges sont livrés et testés (plus de 200 vérifications automatiques au total,
détaillées dans les échanges de développement) :
1. Configuration (entreprise, sites, personnel, utilisateurs et droits, finance)
2. Magasin Central (catalogue, fournisseurs, achats, règlements, dettes)
3. Opérations & Logistique (commandes → validation → expédition, réceptions avec bons d'anomalie automatiques,
   inventaires physiques avec validation centrale, cessions inter-sites)
4. Portail Intendant (commandes, réceptions, sorties par repas, effectifs, jauge PRJ en direct)
5. Attachements, Reporting & Tableau de bord (attachement journalier en direct, attachement mensuel par la
   méthode inventaire avec validation définitive, tableau de bord Gérant multi-sites, export CSV filtrable)

Import du catalogue produits (`Catalogue_Produits.csv`, 219 articles) à faire une fois après `setup()` — voir
l'étape 4 plus haut. Les unités, grammages et prix de ce fichier sont à vérifier et compléter (voir les limites
listées dans les échanges de développement).

Pistes d'évolution non couvertes ici : trigger horaire pour figer automatiquement l'attachement journalier
chaque soir, dotations et repas spéciaux (f'tour/s'hour déjà présents comme types de repas mais sans écran
dédié), gestion d'un prix de vente/contrat pour un vrai ratio food cost, valorisation du stock à coût historique
plutôt qu'au coût moyen actuel.

## Sécurité : ce qu'il faut savoir
- Déploiement « tout le monde » : la seule protection est le jeton de session. Toute donnée passe par `apiCall`, qui vérifie session, rôle, droit sur le module. Les fonctions internes finissent par `_` et ne sont pas appelables depuis le navigateur.
- Les droits sont relus côté serveur à chaque appel ; masquer un menu n'est qu'un confort d'affichage. Le HTML d'un module interdit n'est jamais envoyé.
- Les sessions durent 6 h au maximum (limite du cache Google). Une modification de droits par le Gérant s'applique à la session ouverte au prochain clic ; désactivation ou réinitialisation de mot de passe ferment les sessions.
- Le classeur contient les hachages : partagez-le uniquement avec le Gérant. Les mots de passe sont salés et poivrés (poivre dans les propriétés du script, hors classeur).
- Pour tous les futurs services par site : filtrer avec `Auth_.visibleSites_(s)` / `Auth_.assertSite_(s, site_id)`.
