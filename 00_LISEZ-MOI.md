# Tamwin (تموين, ex-Horeca) — socle + Module 1

## Architecture des fichiers Apps Script
| Fichier | Rôle |
|---|---|
| `Code.gs` | `doGet`, registre `ACTIONS_` (module + niveau requis par action), `apiCall`, `apiView` |
| `Auth.gs` | Hash des mots de passe, sessions (CacheService), permissions, `apiLogin`, `apiLogout` |
| `Service.gs` | Utilitaires, couche d'accès Sheets `Db_`, service `Config_` (Module 1) |
| `Achats.gs` | Services `Catalogue_`, `Fournisseurs_`, `Achats_` (Module 2) |
| `Logistique.gs` | `Stock_` (solde calculé), `Commandes_`, `Receptions_` (Modules 3 et 4 : commandes → expédition → réception) |
| `BonsCommande.gs` | `BonsCommande_` : bons de commande fournisseurs générés depuis les demandes d'achat approuvées (règles fournisseur, regroupement multi-sites, édition, réception → achat) |
| `Finance.gs` | `Paiements_` : synthèse financière du DAF (factures, dettes, paiements, engagements de dépenses, valorisation du stock) |
| `Exploitation.gs` | `Sorties_`, `Effectifs_`, `PRJ_` (Module 4 : sorties par repas, registre des effectifs, jauge PRJ en direct) |
| `Inventaires.gs` | `Inventaires_` (comptage par famille, validation Opérations), `Cessions_` (transfert inter-sites) — Module 3 |
| `Rapports.gs` | `Attachements_` (journalier en direct, mensuel par méthode inventaire), `Dashboard_` (KPI multi-sites, export CSV) — Module 5 |
| `Caisse.gs` | `Caisse_` : caisse de chaque site — demande d'alimentation, validation, versement, achats locaux, clôture (v13) |
| `RapportsHub.gs` | `Hub_` : onglet Rapports — 16 rapports filtrables (période, site, client), droits par rapport (v13) |
| `Incidents.gs` | `Incidents_` : incidents et réclamations, actions correctives, contrôle et clôture (v14) |
| `Pertes.gs` | `Pertes_` : pertes et gaspillage avec motif, coût repris dans le PRJ (v14) |
| `RapportJour.gs` | `RapportJour_` : rapport quotidien de la base, transmission signée (v14) |
| `Demo.gs` | `demoData()` / `demoClear()` : données de démonstration et leur effacement (v14) |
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
| `Paiements_UI.html` | Finances et paiements (DAF) : synthèse, factures et dettes, règlements, engagements, export Excel |
| `Export_UI.html` | Moteurs de génération des **PDF A4** et des **classeurs Excel (.xlsx)**, sans librairie externe ; noms de fichiers standardisés |
| `BonsCommande_UI.html` | Module 2 : bons de commande — à commander, bons éditables, règles fournisseur, réception |
| `DemandesAchat_UI.html` | Module 3 : demandes d'achat (pénurie au Magasin Central) — approbation Gérant, visibilité Opérations/Achat |
| `Attachements_UI.html` | Module 5 : attachement journalier (direct) et mensuel (génération/validation/commentaire) |
| `Dashboard_UI.html` | Module 5 : tableau de bord consolidé du Gérant (PRJ moyen, conformité, stock, dettes) |
| `Reporting_UI.html` | Onglet **Rapports** (v13) : choix du rapport, filtres, consultation, PDF et Excel |
| `Incidents_UI.html`, `Pertes_UI.html`, `RapportJour_UI.html` | Qualité et suivi : incidents, pertes et gaspillage, rapport quotidien (v14) |
| `Aide_UI.html` | Rubrique « Aide et manuel » (générée par `outils/manuel_build.cjs`, ne pas modifier à la main) |
| `Caisse_UI.html` | Caisse du site (v13) : demandes d'alimentation, dépenses (achats locaux), suivi par site |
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

## Mise à jour v5 : règles de gestion, DAF, PDF nommés et Excel

### Rôles (les codes internes n'ont pas changé)
| Rôle métier | Code en base | Fait quoi |
|---|---|---|
| **Gérant** | `ADMIN` | Approuve un bon de commande dont le montant dépasse le seuil ; configure l'application. **Ne paie pas.** |
| **Cellule Opération** | `OPERATIONS` | Valide les commandes des sites et les bons de commande soumis par l'acheteur |
| **Acheteur** | `ACHAT` | Génère (un clic) et soumet les bons, les envoie au fournisseur, réceptionne la marchandise et l'expédie vers les sites. **Aucun paiement.** |
| **DAF** (nouveau) | `DAF` | Visibilité financière globale ; **seul** habilité à enregistrer un paiement fournisseur |
| **Intendant** | `INTENDANT` | Commande, réceptionne sur son site, voit la marchandise qui lui est destinée |

Ces règles sont vérifiées **côté serveur** (pas seulement masquées à l'écran) : un compte qui n'a pas le rôle reçoit un refus, même s'il voit l'écran.

### Circuit d'un bon de commande
```
Acheteur ──► BROUILLON ──soumet──► À VALIDER ──Cellule opération valide──┬─ montant ≤ seuil ──────────► VALIDÉ
                 ▲                     │                                 └─ montant > seuil ─► ATTENTE GÉRANT ──Gérant approuve──► VALIDÉ
                 └─────── renvoyé avec motif (cellule opération ou Gérant) ──────────┘
Acheteur ──► envoie au fournisseur : COMMANDÉ ──► réceptionne : PARTIEL ──► REÇU   (ou CLOS = reliquat abandonné, ou ANNULÉ)
```
- **Seuil** : paramètre « Seuil d'approbation du Gérant » dans **Configuration → Finance** (1 000 000 DA par défaut). Un montant *égal* au seuil n'a pas besoin du Gérant ; seul un montant *strictement supérieur* l'exige.
- Un bon soumis n'est plus modifiable : l'acheteur doit le **rappeler en brouillon**, ce qui annule les validations déjà obtenues.
- **Rien ne part chez le fournisseur** avant le statut VALIDÉ (le bouton « Envoyer au fournisseur » n'existe pas avant, et le serveur refuse l'action).
- **Génération rapide** (onglet « À commander ») : en un clic, les demandes de stock manquant des sites (quantités additionnées) **et** les produits sous leur **seuil d'alerte** sont regroupés par fournisseur (règles famille / produit) avec les quantités par défaut. « Générer et soumettre » envoie directement les bons complets à la cellule opération. Le seuil d'alerte et le lot de réapprovisionnement se règlent dans le **Catalogue produits** ; un produit déjà en commande n'est pas recommandé deux fois.
- Les **demandes d'achat** créées à l'expédition d'une commande sont **validées d'office** par la cellule opération : le Gérant n'intervient plus qu'au niveau du bon de commande, au-delà du seuil.
- **Suivi** : pastilles du menu propres à chaque profil (à valider, à approuver, à envoyer / réceptionner, échéances dépassées). Les **intendants** voient, dans « Réceptions », la marchandise attendue pour **leur** site et où en est la commande.
- L'acheteur **expédie vers les sites** depuis « Traitement des commandes » (« À expédier aux sites ») ; la cellule opération reste seule à valider les commandes des sites.

### Paiements : uniquement le DAF
- L'achat créé par une réception (ou saisi à la main) est enregistré **« à terme »** ; l'échéance se déduit du délai de paiement du fournisseur. Plus aucun champ de règlement dans les écrans Achat.
- Le module **Finances et paiements** (DAF) regroupe : synthèse (achats, dettes, échéances dépassées, engagements, valeur du stock), factures et dettes (bouton **Régler**), paiements effectués (reçus PDF), engagements de dépenses (bons non livrés).
- Même le Gérant est refusé s'il tente d'enregistrer un paiement ; créez un compte au rôle DAF.

### PDF : vrais fichiers A4, noms standardisés
Le bouton **Télécharger PDF** génère un fichier PDF A4 (marges, en-tête entreprise + logo, tableau qui se répète sur plusieurs pages, totaux, cases de signature, pied de page avec RC / NIF / AI et pagination) et le télécharge sous son nom :
| Document | Nom du fichier |
|---|---|
| Bon de commande | `BC-2026-001.pdf` |
| Bon de livraison | `BL-2026-042.pdf` (réception : `BL-2026-042-RECEPTION.pdf`) |
| Bon de demande (demande d'achat) | `BD-2026-001.pdf` |
| Bon de reconstitution du stock (liste « À commander ») | `BR-2026-09-29-1435.pdf` (date et heure d'édition) |
| Facture fournisseur / reçu de règlement | `FACT-<n° de facture>.pdf` / `FACT-<n° de facture>-RECU.pdf` |
| Autres | `CMD-…` commande, `CES-…` cession, `ANO-…` anomalie, `INV-…` / `CPT-…` inventaire / comptage, `ATT-…` attachement, `STOCK-<date>.pdf` |

Les nouveaux numéros suivent le format **`BC-2026-001`**, **`BL-2026-001`**, **`BD-2026-001`** (séquence qui repart à 001 chaque année). Les anciens numéros (`BC-000001`…) restent valables. L'ancienne impression par le navigateur a été remplacée.
Un intendant n'a jamais accès aux prix d'achat : ses bons de livraison ne montrent que les prix facturés au site.

### Exports Excel (.xlsx)
Fichiers mis en forme : en-têtes en gras, largeur des colonnes ajustée, volets et filtres, montants alignés à droite au format **`# ##0,00 DA`**, dates au format `jj/mm/aaaa`.
| Écran | Bouton | Contenu |
|---|---|---|
| Stock du Magasin Central | Exporter Excel | `STOCK-<date>.xlsx` : Magasin Central (quantités, **seuils d'alerte**, état, valeur), **stock par site**, synthèse avec la **valeur globale** |
| Bons de commande | Exporter Excel | `JOURNAL-COMMANDES-ACHAT-<date>.xlsx` : journal des bons (statut, validations, montants) + détail des lignes |
| Achats fournisseurs | Exporter Excel | `JOURNAL-ACHATS-<date>.xlsx` |
| Finances et paiements | Exporter Excel | `FINANCES-<date>.xlsx` : synthèse, dettes, paiements, engagements, par fournisseur, valorisation du stock |
| Reporting | Télécharger Excel | `MOUVEMENTS-<du>_<au>.xlsx` : **mouvements de stock** et **réceptions par site** (mêmes filtres site / famille / période) |

### Attachements client et facturation (v6)
L'onglet **Attachements** compte maintenant deux choses : les **attachements clients** (base de facturation, formulaire papier bilingue) et les **coûts** (récapitulatif du jour et attachement mensuel par la méthode inventaire, inchangés).
- **Client : jour.** Le site prépare l'attachement du jour : nombre par désignation (petit-déjeuner, déjeuner, goûter, sandwich, dîner, collation, f'tour, s'hour, spécial jours fériés, eau minérale 0,5 L et 1,5 L), sortie en extra, observations. Les nombres sont repris des effectifs saisis (facturés, sinon servis ; le sandwich reprend le casse-croûte). Le PDF reproduit le formulaire papier en français et en arabe, à faire signer par le client. Après signature papier, « Marquer signé par le client » (nom du signataire) fige l'attachement et enregistre les **tarifs de vente** du jour.
- **Client : mois.** Grille par date et par désignation, construite à partir des jours **signés** uniquement, avec PDF au format du formulaire mensuel. « Valider le mois » est définitif et verrouille les jours ; seul le Gérant peut rouvrir un mois.
- **Tarifs de vente** : Configuration → Tarifs de vente (prix par désignation et par site). Le chiffre d'affaires du mois, le ratio coût matière / chiffre d'affaires (aussi dans l'attachement mensuel de coûts) et le tableau de bord en découlent. Les montants ne sont visibles qu'avec le droit « Voir règlements et dettes » (Gérant, DAF).
- **Droits.** Par défaut, la **Cellule Opération et le DAF ont les mêmes droits** sur Attachements (modification : valider un mois, rouvrir un jour signé). Le Gérant les ajuste dans Configuration → Utilisateurs et droits (modèle du rôle, ou compte par compte). Le droit affiché est le droit appliqué : l'**Intendant** a par défaut la **modification** sur Attachements, ce qui lui permet de préparer et faire signer l'attachement de **son site** seulement ; en **lecture seule**, il consulte sans rien modifier. Valider un mois, rouvrir un jour signé et générer ou valider l'attachement de coûts restent réservés aux comptes centraux, même si un compte de site reçoit la modification. Ces règles sont contrôlées côté serveur.
- **Entreprise.** Nouveau champ « Raison sociale en arabe » (Configuration → Entreprise), imprimé en en-tête des attachements.
- **Mise à jour :** remplacez `Setup.gs`, `Code.gs`, `Service.gs`, `Auth.gs`, `Bdd.gs`, `Rapports.gs` et les vues `Attachements_UI.html`, `Config_UI.html`, `Dashboard_UI.html`, `Export_UI.html`. Exécutez **`migrateV6`** une fois (crée les 4 onglets, donne les droits d'édition Attachements à la Cellule Opération, au DAF et à l'Intendant), puis créez une nouvelle version du déploiement.

### Import du catalogue : codes inconnus, familles, unités (v14b)
- Un **code absent de la base** n'est plus une erreur : le produit est retrouvé par son nom, sinon **créé avec le code du fichier** (case « Créer les produits absents » cochée).
- Le **changement de famille** par import est permis (le code du produit est conservé).
- Abréviations d'unités acceptées : GR → G, LT → L, PCE → U, BOITE → BTE…
- Un produit **sans code** reçoit le prochain code libre de sa famille, sans jamais reprendre un code du fichier.
- **Mise à jour :** remplacez `Achats.gs` ; nouveau déploiement.

### Incidents, rapport quotidien, pertes, aide, démonstration (v14)
- **Incidents et réclamations** (module `INCIDENTS`, groupe *Qualité et suivi*) : chaîne du manuel *problème → cause → action → responsable → échéance → contrôle*. Un incident passe Ouvert → Action en cours → À contrôler → Clos. Actions en retard signalées ; le contrôle est fait par la Cellule Opération, le Superviseur ou le Gérant (le responsable de base ne clôt que les incidents mineurs). Fiche PDF.
- **Pertes et gaspillage** (module `PERTES`) : sortie de stock avec motif obligatoire (périmé, détérioré, surproduction, retours assiettes, erreur de préparation, casse, autre à préciser). Le coût entre dans la consommation donc dans le **PRJ**, les attachements et le tableau de bord ; états par motif et par site, part de la consommation.
- **Rapport quotidien** (module `RAPPORT_JOUR`, groupe *Pilotage*) : effectif prévu et réel, petit-déjeuner / déjeuner / dîner, repas total, incidents, réclamations, ruptures, état des stocks, pertes, PRJ (calculés) + personnel absent, commentaire, actions correctives (saisis). « Transmettre à la Direction » fige les chiffres et signe (nom + poste) ; la Direction voit quelles bases ont transmis ; réouverture par la hiérarchie. Températures : non suivies (prévues plus tard).
- **Rapports** : 5 rapports en plus (rapports quotidiens, incidents, actions correctives, pertes et gaspillage…) — 20 au total.
- **Aide et manuel** (module `AIDE`, ouvert à tous) : mode d'emploi par chapitre avec recherche et filtre par rôle, questions fréquentes, glossaire. Le **manuel illustré** (`manuel/Manuel_Utilisateur_FR.pdf` et `_AR.pdf`, 46 captures) est régénéré à chaque version : `node outils/manuel_captures.cjs` puis `node outils/manuel_build.cjs` (le contenu est dans `outils/manuel_contenu.cjs`, un chapitre par fonction).
- **Démonstration** : dans l'éditeur Apps Script, `demoData()` crée 2 bases, 2 clients, 8 comptes (`demo.dop`, `demo.superviseur`, `demo.achat`, `demo.daf`, `demo.rb1`, `demo.chef1`, `demo.mag1`, `demo.rb2`, mot de passe **Demo@2026**), du stock, des effectifs, des menus, un attachement signé, une caisse alimentée, des incidents, une perte et un rapport transmis, à partir des produits de votre catalogue. `demoClear()` efface tout ce qui porte un identifiant « DEMO-… » sans toucher à vos données.
- **Mise en service conseillée** : 1) importer les produits (Catalogue → Importer Excel) ; 2) *facultatif* `demoData()` pour tester avec la checklist ; 3) `demoClear()` puis Configuration → Base de données → « Vider les données de test » ; 4) créer les vrais sites, clients (avec effectifs au contrat), personnel et utilisateurs ; 5) sauvegarde.
- **Outils de développement** (`outils/`) : `gas_local.cjs` exécute le vrai code serveur avec une base en mémoire ; `essai_bout_en_bout.js` vérifie les droits et les enchaînements avec les comptes de démonstration ; `manuel_*.js` fabriquent le manuel. Prérequis : Node, `playwright` et `tailwindcss@3`.
- **Mise à jour :** remplacez tous les fichiers, **ajoutez** `Incidents.gs`, `Pertes.gs`, `RapportJour.gs`, `Demo.gs`, `Incidents_UI.html`, `Pertes_UI.html`, `RapportJour_UI.html`, `Aide_UI.html` ; exécutez **`migrateV13`** une fois ; nouvelle version du déploiement.

### Signataires nominatifs, caisse du site, rapports, rôles du manuel (v13)
- **Signatures nominatives (nom + poste)** : l'**attachement journalier** est signé par le client (nom et poste) **et** par le représentant du prestataire (choisi dans le personnel signataire du site, avec son poste) ; l'**attachement mensuel** exige les deux signataires (client et prestataire, nom + poste) à la validation ; le **bon de sortie / menu** est signé par le **demandeur au choix** (chef, responsable de base, intendant…) et la sortie validée par le magasinier / intendant. Les noms et postes s'impriment sous les cases de signature des PDF.
- **Menu du jour (PDF)** : Menus et bons de sortie → bouton « Menu du jour (PDF) » : le menu de chaque repas puis les sorties du jour par repas, à signer.
- **Caisse du site** (module `CAISSE`, groupe Commandes et livraisons) : chaque site a sa propre caisse. Boucle : **demande** (responsable de base) → **validation** (Cellule Opération, montant ajustable) → **versement** (DAF, mode, pièce, personne qui reçoit) → **dépenses** (chaque dépense est un **achat local** payé comptant : entrée en stock au prix payé, donc coût repris dans le PRJ à la consommation) → **clôture** demandée par le site, validée par la Cellule Opération (reliquat constaté rendu). Une dépense ne peut pas dépasser le reste de la caisse ; l'annulation d'une dépense (Opération, DAF, Gérant) reprend le stock. Le suivi par site montre versé, dépensé, solde et le coût caisse dans le PRJ du mois.
- **Onglet Rapports** (module `REPORTING`, renommé) : 16 rapports au même endroit (attachements journaliers et mensuels, effectifs, menus, PRJ, écarts, commandes, réceptions, inventaires, stock, mouvements, achats, bons de commande, demandes et dépenses de caisse, règlements). Filtres période / site / client, consultation à l'écran, **PDF** et **Excel**. Chaque rapport respecte les droits du module concerné, VOIR_PRIX_ACHAT / VOIR_FINANCES pour les montants, et l'isolation par site.
- **Commande depuis le stock en 1 clic** (Mes commandes → « Générer la commande depuis le stock ») : pour chaque produit, cible = max(besoin des menus à venir, consommation moyenne des 28 derniers jours × jours de couverture) − stock du site − ce qui est en route ; les produits **épuisés** sont donc toujours proposés. Aperçu, choix de la date de livraison, envoi direct ou « Modifier avant d'envoyer ». Bouton **« Fiche inventaire / commande (PDF) »** : le formulaire papier (produits par famille avec nom arabe, unité, stock en gris, quantité à commander), multi-pages.
- **Rôles du manuel de procédures SOP-REST-001** : *Gérant (Direction Générale)* ; *DOP* (code `OPERATIONS`) ; **Coordinateur / Superviseur** (`SUPERVISEUR`, nouveau : lecture des bases, audit, traitement des anomalies de réception) ; *Responsable de base / Intendant* (`INTENDANT`) ; *Chef de cuisine* (`CHEF`) ; **Magasinier** (`MAGASINIER`, nouveau, rattaché à un site : réceptions, sorties, inventaires). L'Acheteur et le DAF restent (fonctions de l'entreprise hors manuel). Le *Personnel de service* n'a pas de compte : ses effectifs sont saisis par le responsable de base.
- **Mise à jour :** remplacez tous les fichiers (`Setup.gs`, `Code.gs`, `Service.gs`, `Rapports.gs`, `Menus.gs`, `Logistique.gs`, `Client_Core_UI.html`, `Export_UI.html`, `Attachements_UI.html`, `Menus_UI.html`, `Commandes_UI.html`, `Reporting_UI.html`, `Config_UI.html`, `I18n_UI.html`), **ajoutez** `Caisse.gs`, `RapportsHub.gs`, `Caisse_UI.html` ; exécutez **`migrateV12`** une fois ; nouvelle version du déploiement.

### Effectif du contrat dans la fiche client du site (v12b)
- Dans **Configuration → Sites et personnel → Nouveau site / Modifier le site**, chaque client coché affiche sa grille **« Nombre de personnes prévu au contrat (par repas) »**. Ces nombres pré-remplissent les effectifs prévus, la préparation des menus, les besoins et commandes prévisionnels et l'attachement ; ils restent modifiables au jour le jour.
- **Aucun site sans client** : impossible d'enregistrer un site sans client (message côté écran et refus côté serveur). Tout client ajouté à un site doit avoir au moins un repas avec un effectif au contrat ; un site existant dont un client n'a encore aucun effectif devra le renseigner à sa prochaine modification.
- Le tableau « Effectifs prévus par défaut » de la fiche du site reste disponible pour corriger les nombres.
- **Mise à jour :** remplacez `Service.gs`, `Config_UI.html`, `I18n_UI.html` ; nouveau déploiement (aucune migration).

### Langues : français, anglais, arabe (v12)
- **Icône globe** sur la page de connexion (en haut à droite) et **en face du nom de l'utilisateur** dans le menu de gauche (et dans l'en-tête sur téléphone) : Français (par défaut) · English · العربية. Le choix est mémorisé sur l'appareil.
- **Toute l'interface est traduite** : menus, écrans, boutons, messages et erreurs (environ 1 400 textes). L'arabe passe en écriture de **droite à gauche**.
- **Ne sont pas traduits** : les données saisies (noms de produits, clients, fournisseurs, observations) et les **documents PDF / Excel**, qui restent en français (les formulaires bilingues gardent leur double libellé français-arabe).
- Un texte nouveau ajouté plus tard reste en français tant qu'il n'est pas ajouté au dictionnaire de `I18n_UI.html`.
- **Mise à jour :** remplacez `Index_UI.html` et `Login_UI.html`, **ajoutez** `I18n_UI.html` ; nouveau déploiement (aucune migration).

### Menu par thème et stock global réel (v11)
- **Menu regroupé par thème** : *Pilotage* (Tableau de bord, Prévisions et écarts, Reporting) · *Cuisine et menus* (Recettes, Menus et bons de sortie, Effectifs, Sortie libre, Jauge PRJ) · *Commandes et livraisons* (commandes du site, traitement, réceptions, litiges, demandes d'achat, cessions) · *Achats et stock* (Catalogue, Bons de commande, Achats, Stock, inventaires) · *Clients et finance* (Attachements, Paiements) · *Administration* (Configuration). Chacun ne voit que les modules auxquels il a droit.
- **Stock par site** : chaque site tient son propre stock (calculé depuis ses réceptions, sorties et inventaires) ; l'Intendant ne voit que le sien.
- **Stock global réel** (module Stock, onglet du même nom, réservé au siège : Gérant, DOP, DAF, Acheteur) : Magasin Central + chaque site + total par produit, recherche, famille, « sous le seuil », valeur globale (si droit prix), PDF et Excel (feuille « Stock global » ajoutée).
- **« À commander »** alimenté par les menus à venir : **activé par défaut** (`previsionnel_a_commander` = 1).
- **Mise à jour :** remplacez `Setup.gs`, `Code.gs`, `Achats.gs`, `Rapports.gs`, `Previsions.gs`, `Magasin_UI.html`, `Previsions_UI.html` ; exécutez **`migrateV11`** une fois ; nouveau déploiement.

### Menus de la semaine, besoins prévisionnels et écarts théorique / réel (v10)
- **Planning de la semaine** (Menus et bons de sortie → onglet **Semaine**) : grille lundi à dimanche par repas, avec l'effectif attendu, le menu prévu (brouillon, signé, sorti) et ses plats. Un clic sur une case ouvre le menu du jour. **« Copier la semaine précédente ici »** recopie les menus au brouillon avec l'effectif de la nouvelle semaine ; les repas qui ont déjà un menu sont laissés tels quels, et un plat désactivé n'est pas recopié.
- **Besoins prévisionnels** (Opérations → **Prévisions et écarts**) : quantités des menus à venir (brouillons et bons signés non sortis) sur 3, 7, 14 ou 30 jours, comparées au **stock du site** et à ce qui est **déjà en route** (commandes en attente, à expédier ou en transit). Le manque devient une commande du site en un clic (**« Générer la commande du site »** : statut « en attente », à valider par la cellule opération). Un indicateur montre les repas qui n'ont pas encore de menu (le besoin est alors sous-estimé). Exports PDF et Excel.
- **Vue « tous les sites »** (siège) : manque des sites − stock du Magasin Central − bons de commande en cours = **reste à acheter**. Si le paramètre **`previsionnel_a_commander`** vaut 1 (Configuration → Finance, groupe Exploitation), ces quantités s'ajoutent à la liste « À commander » de l'acheteur (un produit déjà proposé par son seuil d'alerte garde la plus grande des deux quantités) ; `horizon_previsionnel_j` règle l'horizon (7 jours par défaut). **Activé par défaut** (mettre `previsionnel_a_commander` à 0 pour le désactiver).
- **Écarts théorique / réel** (même module, second onglet) : pour les sorties validées d'une période, quantité et valeur théoriques (recette × personnes) contre le réel, par produit et par menu, avec le coût par personne théorique et réel, les motifs saisis, les **sorties hors menu** (sorties libres, comptées dans le PRJ) et le **respect du planning** (menus planifiés à l'avance qui ont bien été sortis). Rouge au-delà de l'écart toléré (5 %). Les valeurs ne s'affichent qu'avec le droit de voir les prix. Le tableau de bord du Gérant affiche l'écart du mois.
- **Droits** : nouveau module `PREVISIONS` (lecture) pour la Cellule Opération, l'Acheteur, le DAF, l'Intendant et le Chef cuisinier ; un compte de site ne voit que son site, la vue « tous les sites » est réservée au siège ; générer la commande demande le droit de modification de « Mes commandes ».
- **Mise à jour :** remplacez `Setup.gs`, `Code.gs`, `Menus.gs`, `BonsCommande.gs`, `Rapports.gs`, `Menus_UI.html`, `Dashboard_UI.html` ; **ajoutez** `Previsions.gs` et `Previsions_UI.html` ; exécutez **`migrateV10`** une fois ; nouvelle version du déploiement.

### Catalogue fusionné, noms en arabe, unités et import / export Excel (v9)
- **Fusion avec votre inventaire** : `Catalogue_Produits.csv` compte maintenant **279 articles** (les 219 d'origine + 60 produits de votre fiche Inventaire / Commande qui n'existaient pas), tous avec la colonne `designation_ar` (nom en arabe) sauf 7 dont le terme est à confirmer (Semelle, Tende de tranche, Tranche grasse, Lahda, Corné Flex, grésil, nada). Les noms arabes des produits absents de votre fiche sont une proposition à faire relire.
- **Unités corrigées** selon votre fiche : nouvelles unités Botte, Bidon, Fardeau, Plateau, Barre, Bouteille, Sachet, Rouleau (en plus de KG, G, L, U, BTE, PQT, CRT). 30 produits changent d'unité (ex. Javel et Sanibon en bidon, œufs en plateau, eau minérale en fardeau, herbes en botte). Ce qui reste à confirmer : « Pois chiche » figure en bidon sur votre fiche ; les boissons sont rangées dans la famille Boissons (elles comptent dans le coût des boissons du PRJ) alors que la fiche les met dans « Agros ».
- **Pour une base déjà en ligne** : Catalogue → **Importer Excel** avec `Catalogue_Mise_a_jour.xlsx` (212 produits mis à jour, 60 créés). L'écran montre d'abord un **aperçu** des changements (rien n'est écrit avant « Appliquer »). Les prix déjà saisis ne sont pas touchés : une cellule vide laisse la valeur actuelle. Relancer le même fichier ne crée aucun doublon.
- **Mise à jour rapide des prix** : Catalogue → **Exporter Excel** (tout le catalogue, format d'import), remplir la colonne « Prix de référence », puis **Importer Excel**. L'import reconnaît les produits par leur code (sinon par leur nom), accepte les virgules décimales, un classeur .xlsx ou un CSV (point-virgule ou virgule), et signale chaque ligne en erreur (code inconnu, prix négatif, unité inconnue, changement de famille) : rien n'est appliqué tant qu'il reste une erreur.
- **Droits** : import et export Excel réservés à la **Cellule Opération, au DAF et au Gérant** (contrôle côté serveur pour l'import). Tous les autres profils exportent le catalogue en **PDF** (le prix n'y figure que pour ceux qui ont le droit de le voir).
- **Mise à jour :** remplacez `Setup.gs`, `Achats.gs`, `Code.gs`, `Catalogue_UI.html`, `Export_UI.html`, exécutez **`migrateV9`** une fois (ajoute la colonne du nom arabe et les unités), puis importez `Catalogue_Mise_a_jour.xlsx` et créez une nouvelle version du déploiement. Installation neuve : importez `Catalogue_Produits.csv` comme avant (l'onglet contient maintenant la colonne `designation_ar`).

### Recettes, menus, bons de sortie et effectifs (v8)
- **Recettes** (Opérations → Recettes) : fiche technique d'un plat, avec ses ingrédients pour une **base de personnes** (100 par défaut, modifiable plat par plat). Quantité par personne = quantité ÷ base. Le coût par personne s'affiche (coût moyen du stock, sinon prix de référence).
- **Menus et bons de sortie** (Mon site → Menus et bons de sortie) : pour chaque repas du jour, on choisit les plats et le nombre de personnes (proposé : les préparés). Les **quantités théoriques** se calculent depuis les recettes. Circuit : **Brouillon** → le **chef signe numériquement** le bon (numéro BS-AAAA-NNN ; le PDF se signe aussi sur papier) → l'**intendant valide la sortie** : le stock du site est déduit (sorties de consommation, donc PRJ). Le coût par personne du menu et du jour est comparé à l'objectif PRJ.
- **Motif obligatoire au-delà de 5 %** : toute quantité demandée ou sortie qui dépasse la recette de plus de 5 % (réglable : Configuration → Finance → « Écart toléré… ») exige un motif, ainsi que tout produit ajouté hors recette. Un menu signé n'est plus modifiable sans être rouvert ; une sortie faite est définitive.
- **Sortie libre** (ancien écran « Sorties par repas ») : pour les sorties hors menu (produits d'entretien, eau, dépannage).
- **Droits** (Configuration → Utilisateurs et droits, réglables compte par compte) : `RECETTES` (créer les plats), `MENUS` (créer un menu, signer le bon), `PORTAIL_SORTIES` en modification (valider la sortie du stock). Nouveau rôle **Chef cuisinier** (rattaché à des sites) : par défaut il crée les menus et signe les bons, sans valider la sortie ; l'Intendant et la Cellule Opération ont aussi `MENUS`.
- **Effectifs par client.** Effectif prévu par défaut : Configuration → Sites et personnel → « Effectifs prévus par défaut » (par client et par repas). Chaque journée : **prévus** (pré-remplis, modifiables) → **préparés** (pré-remplis avec les prévus, modifiables ; base des sorties de stock) → l'**attachement client** est pré-rempli avec les préparés et reste modifiable ; tout écart avec les préparés exige un motif dans l'observation de la ligne avant la signature. **Servis et facturés** ne se saisissent plus : c'est le nombre de l'attachement signé (un seul nombre). Avant la signature, le PRJ du jour utilise les préparés (provisoire).
- **Repas** : « Sandwich », « Collation » et « Spécial jours fériés (amélioré) » deviennent de vrais types de repas, communs aux effectifs, sorties, attachements et tarifs.
- **Mise à jour :** remplacez `Setup.gs`, `Service.gs`, `Auth.gs`, `Code.gs`, `Rapports.gs`, `Exploitation.gs` et les vues `Attachements_UI`, `Config_UI`, `Effectifs_UI`, `Sorties_UI` ; **ajoutez** `Menus.gs`, `Recettes_UI.html` et `Menus_UI.html` ; exécutez **`migrateV8`** une fois ; nouvelle version du déploiement.

### Clients par site (v7)
Chaque site sert **au moins un client**, et ce client figure sur les documents du site.
- **Fiches clients** : Configuration → Clients (nom, contact, téléphone, adresse). Dans « Sites et personnel », on choisit les clients servis par chaque site (au moins un, un principal) ou on en crée un à la volée. Un site sans client ne peut pas être enregistré, et les sites existants sans client sont signalés « Sans client ». On ne peut pas désactiver le seul client d'un site.
- **Attachements par client** : quand un site sert plusieurs clients, chaque attachement (journalier et mensuel) est établi, signé et validé **par client** (sélecteur « Client »). Les nombres ne sont pré-remplis depuis les effectifs que s'il n'y a qu'un client, car les effectifs se saisissent par site. Les tarifs de vente se règlent par site **et** par client (Configuration → Tarifs de vente). Les anciennes données (d'avant la v7) sont rattachées au client principal du site.
- **Documents où le client apparaît** : attachements clients (journalier et mensuel), attachements de coûts, commandes de site, bons de livraison et de réception, bons d'anomalie, fiches de comptage et d'inventaire, cessions (client de chaque site), demandes d'achat.
- **Mise à jour :** remplacez `Setup.gs`, `Service.gs`, `Auth.gs`, `Code.gs`, `Rapports.gs` et toutes les vues `_UI.html` modifiées (Attachements, Config, Client_Core, Commandes, Réceptions, Inventaires, Cessions, Demandes d'achat), exécutez **`migrateV7`** une fois (reprend le champ « Client » de chaque site en fiche client et liste dans le journal les sites encore sans client), puis créez une nouvelle version du déploiement.

### Identité visuelle : logo, nom de l'entreprise et couleurs
- La **page de connexion** affiche le **nom de l'entreprise** (raison sociale) et son **logo**, sur ordinateur comme sur téléphone. Le logo Horeca Algérie (`LogoDefaut.gs`) est utilisé tant qu'aucun autre logo n'est téléversé dans Configuration → Entreprise.
- Le produit s'appelle **Tamwin (تموين)** (onglet du navigateur, menu, PDF).
- **Couleurs par défaut : celles du logo** (bleu par défaut). Le Gérant les change dans **Configuration → Apparence** : trois couleurs (menu et bandeaux, boutons, accent), quatre thèmes prêts à l'emploi, aperçu immédiat, bouton « Enregistrer le thème ». Les autres utilisateurs voient le nouveau thème à leur prochaine connexion. Les couleurs de sens fixe (vert = bon état, orange = à surveiller, rouge = à traiter) ne changent pas.
- Fichiers concernés : `Service.gs`, `Code.gs`, `Index_UI.html`, `Login_UI.html`, `Client_Core_UI.html`, `Config_UI.html`, et le nouveau `LogoDefaut.gs` à ajouter. Aucune migration.

### Tableau de bord de pilotage (page d'accueil du Gérant)
À la connexion, le **Gérant arrive directement sur le tableau de bord** (les autres profils gardent leur premier module). Il regroupe :
- **Situation financière** : achats du mois, dettes ouvertes, échéances dépassées, engagements de dépenses, valeur du stock, payé du mois, reste à financer, seuil d'approbation (visible avec le droit « Voir règlements et dettes »).
- **Jauges** : dette échue, paiements du mois, santé du stock central (seuils d'alerte), conformité des réceptions, PRJ du dernier jour face à l'objectif.
- **À traiter maintenant** : bons à commander / valider / approuver / envoyer, commandes de sites, inventaires, écarts de réception, factures en retard ; chaque case ouvre l'écran concerné.
- **Graphiques** : achats et paiements sur 6 mois, dettes par ancienneté, reste à payer par fournisseur, valeur du stock par lieu, prochaines échéances, courbe PRJ sur 14 jours, produits à réapprovisionner.
- Le tableau par site (PRJ, objectif, effectifs) reste en bas, avec choix de période.
Nouvelle action serveur `dashboard.pilotage` (lecture seule) : remplacez `Code.gs`, `Rapports.gs`, `Client_Core_UI.html`, `Dashboard_UI.html`, puis créez une nouvelle version du déploiement. Aucune migration.

### Mise à jour d'une installation existante (après la v4)
1. Remplacez `Setup.gs`, `Code.gs`, `Service.gs`, `Logistique.gs`, `Achats.gs`, `Auth.gs`, `Bdd.gs`, `Rapports.gs`, `BonsCommande.gs` et **toutes** les vues `_UI.html`.
2. Ajoutez les nouveaux fichiers `Finance.gs`, `Paiements_UI.html` et `Export_UI.html`.
3. Exécutez `migrateV5` dans l'éditeur Apps Script (une seule fois ; sans effet si relancée) : ajoute les colonnes, le paramètre du seuil, le module « Finances et paiements », met à jour les modèles de droits et **relève** les droits des comptes Opération / Achat / DAF existants (aucun droit n'est retiré).
4. Créez les comptes **DAF** (Configuration → Utilisateurs et droits → rôle DAF → « Appliquer le modèle du rôle »).
5. Nouvelle version du déploiement.

`Vider les données de test` efface aussi les demandes d'achat et les bons de commande (les règles fournisseur, elles, sont de la configuration et sont conservées).

## Mise à jour v4 : bons de commande fournisseurs (historique)

Cette section décrit la première version des bons de commande ; le circuit de validation, les rôles et l'impression ont depuis évolué (voir la v5 ci-dessus).

- **Regroupement multi-sites** : toutes les demandes des sites (Alger, Oran…) sont additionnées par produit.
- **Un bon par fournisseur** : chaque produit va chez son fournisseur habituel selon les **règles**
  (onglet « Règles fournisseur ») : une règle par famille, avec des exceptions par produit. Une règle produit
  l'emporte sur celle de sa famille. Sans règle, le bon est regroupé **par famille** et l'acheteur choisit le fournisseur dans le bon.
- **Modifiable** : un bon en brouillon accepte l'ajout, la modification et la suppression de lignes, le changement de fournisseur et de prix
  (proposés : dernier prix payé à ce fournisseur, sinon prix de référence). On peut aussi créer un bon manuel.
- **Rien n'est commandé deux fois** : chaque ligne de demande n'est reprise que dans un seul bon. Retirer une ligne, supprimer un brouillon ou annuler un bon remet les demandes concernées dans « À commander ».
- **Livraison incomplète** : le bon passe à « Partiellement reçu » et reste ouvert, avec le **reste à recevoir** par ligne. « Réceptionner la suite » enregistre la livraison suivante (chaque livraison = un achat distinct, avec son n° de facture). Si le fournisseur ne livrera jamais le reste, « Clôturer le reliquat » ferme le bon (statut Clos).
- Migration : `migrateV4` (5 onglets et le module « Bons de commande »).
- Correctif : une commande « En cours » n'est plus clôturée dès la réception de sa première livraison.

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

## v14c — Aide, manuel et présentation « universels »
- Toutes les captures du manuel, l'aide intégrée (`Aide_UI.html`) et la présentation (`manuel/Presentation_Gestion_Restauration_Multi-sites.pptx`) utilisent des données de démonstration neutres : aucune marque, aucun client réel.
- Revendre l'application : changer `PRODUIT_NOM_` (Service.gs), `LogoDefaut.gs` et `THEME_DEFAUT_`, puis lancer `node outils/manuel_captures.cjs` et `node outils/manuel_build.cjs` pour régénérer manuel + aide.
- `outils/presentation_build.cjs` reconstruit la présentation (nécessite pptxgenjs, sharp, react-icons).

## v15 — Dinar algérien, copyright, plats non servis, optimisation de la base
- Devise : le défaut est le Dinar algérien (DZD, affiché « DA ») ; la démonstration, les captures et la présentation l'utilisent (prix du catalogue de démo en DA, tarifs de vente et attachement chiffrés).
- Copyright : `EDITEUR_` dans `Service.gs` (nom + e-mail, une seule ligne à changer). Affiché sur la page de connexion, en bas du menu, sur chaque page des PDF, dans le manuel et la présentation (à changer aussi dans `outils/presentation_build.cjs`).
- Pertes et gaspillage : on peut déclarer un **plat préparé non servi** (nombre de portions × coût par portion de la recette). Aucun mouvement de stock (les denrées sont déjà sorties avec le menu, donc déjà dans le PRJ) : pas de double comptage.
- Performance : chaque onglet n'est lu qu'une fois par requête (cache d'exécution invalidé à chaque écriture) ; les onglets se agrandissent automatiquement.
- Configuration → Base de données → **Santé et optimisation** : cellules utilisées / 10 millions, onglets les plus lourds, bouton « Optimiser maintenant » (purge du journal d'audit ancien, lignes vides, lignes/colonnes en excès ; sauvegarde de sécurité avant). « Vider » couvre aussi caisse, incidents, pertes, rapports quotidiens.

## v15b — Traductions de chaque nouvelle page (anglais / arabe)
- 171 textes ajoutés au dictionnaire de `I18n_UI.html` (messages d'erreur, aides, Base de données, Pertes, bons de commande…).
- **À chaque nouvelle page ou fonction**, deux commandes garantissent qu'aucun texte ne reste en français :
  1. `node outils/i18n_manquants.cjs --liste` : liste les textes français sans traduction (pages, scripts et messages serveur) ;
  2. ajoutez-les avec leurs deux traductions dans `outils/i18n_ajouts.json` (`"texte": ["English", "العربية"]`), puis `node outils/i18n_appliquer.cjs` met à jour `I18n_UI.html`.
  Le compte doit revenir à « 0 texte(s) sans traduction ». Les données saisies (noms de produits, clients…) ne sont jamais traduites. Mise à jour : remplacer `I18n_UI.html` ; nouveau déploiement.

## v15c — Rapports : ouvrir le document d'une ligne
- Dans Rapports, cliquer sur une ligne ouvre la fiche du document (réception / bon de livraison, commande, bon de commande, bon de sortie, inventaire, achat, attachement jour ou mois, incident ou action, demande de caisse, rapport quotidien) avec ses lignes, et **Télécharger PDF**.
- Le serveur (`rapports.document`) revérifie les droits : module du rapport, sites de l'utilisateur, montants selon les droits prix / finances.
- **Mise à jour :** remplacer `RapportsHub.gs`, `Code.gs`, `Reporting_UI.html`, `I18n_UI.html` ; nouveau déploiement (aucune migration).

## v16 — Signature électronique
- Chaque signature de personne (demandeur du bon de sortie, magasinier, prestataire sur l'attachement jour et mois, demandeur de caisse, déclarant d'incident, rédacteur du rapport quotidien) se fait **avec le compte de la personne choisie** et la confirmation de son mot de passe. Le poste vient de la fiche du signataire.
- Configuration → Sites et personnel : nouveau champ « Compte de connexion » (colonne `user_id` de `Personnel_Site`). Sans compte lié, la personne ne peut pas signer électroniquement. Le signataire du client reste nominatif (nom + poste).
- Onglet `Signatures` (créé tout seul) : document, rôle, signataire, date, empreinte HMAC et code de sceau imprimé sur les PDF. Rapports → « Vérifier une signature électronique » recalcule l'empreinte.
- Caisse : validation et versement sont scellés automatiquement (compte connecté) ; la personne qui reçoit les fonds les confirme avec son propre compte.
- Anti-devinette : 5 mots de passe erronés de suite bloquent la signature 15 minutes.
- **Mise à jour :** tous les fichiers .gs et *_UI.html modifiés (surtout `Rapports.gs`, `Menus.gs`, `Caisse.gs`, `Incidents.gs`, `RapportJour.gs`, `RapportsHub.gs`, `Service.gs`, `Auth.gs`, `Setup.gs`, `Bdd.gs`, `Code.gs`, `Client_Core_UI`, `Export_UI`, `I18n_UI` et les écrans concernés) ; aucune migration (onglet et colonnes créés au premier usage) ; nouveau déploiement. Base de démonstration : relancez `demoClear` puis `demoData` pour lier les comptes aux personnes.

## v17 — Tableau de bord par profil et menu replié
- **Première page = « Tableau de bord »** pour tous : le Gérant et le DAF gardent le tableau de bord financier ; les autres profils (DOP, Superviseur, Acheteur, Responsable de base, Chef, Magasinier) reçoivent une page à leurs chiffres avec « À traiter » (les mêmes compteurs que le menu, un clic ouvre l'écran), vos chiffres, alertes, derniers mouvements et, pour la direction, la situation des bases (`Accueil.gs`, `Accueil_UI.html`). Module `ACCUEIL` toujours ouvert, créé tout seul si absent ; le module `DASHBOARD` reste le droit du tableau financier et n'apparaît plus dans le menu.
- **Menu par thème, replié** : un clic déplie ou replie un thème (choix mémorisé) ; un écran qui a une pastille (1) (2) reste visible même thème replié, le thème affiche le total, et le thème de l'écran affiché reste ouvert. Un thème à un seul écran s'affiche sans en-tête.
- **Doublons** : un même module n'apparaît jamais deux fois ; pour le personnel central, les écrans « site » (mes commandes, réceptions du site, inventaire du site) sont masqués quand l'écran central équivalent est présent (les droits ne changent pas).
- Nouveaux compteurs : Caisse (à valider, à verser, réception à confirmer) et Rapport quotidien (bases sans rapport hier).
- **Mise à jour :** ajouter `Accueil.gs` et `Accueil_UI.html`, remplacer `Setup.gs`, `Service.gs`, `Auth.gs`, `Code.gs`, `Client_Core_UI.html`, `Index_UI.html`, `I18n_UI.html` ; exécuter `migrateV14` une fois (libellés et ordre des modules) ; nouveau déploiement.

## v18 — Réinitialiser tout (site vierge)
- Configuration → Base de données → bloc rouge **« Réinitialiser tout »** (Gérant seulement) : efface absolument tout (sites, clients, personnel, utilisateurs et droits, catalogue, fournisseurs, paramètres, nom et logo de l'entreprise, historique, journal, signatures), recrée les données de référence (modules, modèles de droits, familles, unités, types de repas, paramètres par défaut) et un compte **admin** neuf.
- Garde-fous : mot de passe actuel du Gérant + saisie de `REINITIALISER TOUT` + sauvegarde complète automatique avant. Le nouveau mot de passe temporaire s'affiche **une seule fois** (bouton Copier), puis le Gérant est déconnecté ; il le change à la première connexion.
- Différence avec « Vider les données de test » : ce dernier ne touche que l'historique (commandes, stock, achats…) et garde sites, utilisateurs, catalogue et paramètres.
- Le fichier du logo dans le Drive est mis à la corbeille. Pour restaurer, utiliser la sauvegarde `BACKUP-…-avant-reinitialisation`.
- **Mise à jour :** `Bdd.gs`, `Setup.gs`, `Code.gs`, `Config_UI.html`, `I18n_UI.html` ; nouveau déploiement (aucune migration).

## v18b — Installation vierge vraiment neutre
- Logo par défaut neutre (`LogoDefaut.gs`) et nom du produit « Gestion de restauration multi-sites » (`PRODUIT_NOM_`, `Service.gs`) : après « Réinitialiser tout », plus aucune trace de Horeca. Le logo et le nom d'une entreprise se règlent dans Configuration → Entreprise.
- Pour une installation à vos couleurs : remplacer `LOGO_DEFAUT_` et `PRODUIT_NOM_`, ou téléverser le logo dans l'application.

## v19 — Assistant d'installation
- À la première connexion du Gérant sur une base **sans aucun site** (installation neuve ou après « Réinitialiser tout »), l'écran **Assistant d'installation** s'ouvre : entreprise (nom, arabe, adresse, contacts, RC / NIF / AI, devise, logo), couleurs, premier site avec son client et ses effectifs contractuels, puis accès au catalogue et aux utilisateurs. Tout est facultatif (« Passer cette étape »).
- « Terminer » ou passer l'assistant enregistre `assistant_termine` (Parametres, groupe Système) : il ne revient plus seul. Il reste disponible dans Administration → Assistant d'installation. Une installation en service (avec des sites) n'est jamais dérangée.
- **Mise à jour :** ajouter `Assistant.gs` et `Assistant_UI.html`, remplacer `Code.gs`, `Auth.gs`, `Setup.gs`, `Service.gs`, `Client_Core_UI.html`, `Config_UI.html`, `I18n_UI.html` ; **nouveau déploiement** (le module s'ajoute tout seul, aucune migration).

## v20 — Application installable (PWA)
- Dossier **`docs/`** : site statique HTML/JS (sans framework) à publier en HTTPS (GitHub Pages, dossier `/docs`) : `index.html` (cadre plein écran vers l'application Apps Script + bande d'invitation « Installer »), `manifest.json`, `sw.js` (service worker sans cache), `icon-192.png`, `icon-512.png`, `config.js` (adresse `/exec` à renseigner), `LISEZ-MOI.md`.
- Une application Apps Script ne peut pas servir elle-même un manifest ni un service worker : c'est pourquoi l'installation passe par ce petit site qui l'affiche en plein écran.
- Chrome / Edge / Android : bouton natif « Installer » ; iPhone : instruction « Partager → Sur l'écran d'accueil » (Safari uniquement) ; la bande est mémorisée fermée 7 jours.
- **Logo → icônes** : Configuration → Entreprise → « Application installable » (aperçu + téléchargement des icônes 192 / 512 carrées avec marge de sécurité, et du manifest à votre nom) ; en ligne de commande `node outils/pwa_icones.cjs logo.png`.
- `.claspignore` ajouté : `clasp push` n'envoie plus que `appsscript.json`, `*.gs` et `*_UI.html` (le dossier `docs/`, `manuel/`, `outils/` restent hors d'Apps Script).
- **Mise à jour :** `Config_UI.html`, `Export_UI.html`, `I18n_UI.html` (+ nouveau déploiement) ; publier `docs/` séparément.

## v20b — Bouton « Installer l'application » dans l'application
- Bande d'invitation en haut de l'écran (dégradé aux couleurs du thème, icône = logo de l'entreprise, bouton blanc « Installer », croix masquant 7 jours) : `Index_UI.html`, `Client_Core_UI.html`. Le bouton guide selon l'appareil (iPhone : Safari → Partager → Sur l'écran d'accueil ; Android : menu ⋮ → Ajouter à l'écran d'accueil ; Chrome / Edge ordinateur : créer un raccourci / installer en tant qu'application) et copie l'adresse de l'application (`BRAND.url`).
- Limite de la plateforme : une application Apps Script s'affiche dans un cadre de la page Google, qui seule est lue par le navigateur pour le manifest : l'installation « native » en un clic n'est donc pas possible sans le dossier `docs/` (facultatif). Si l'application est ouverte depuis `docs/` (HTTPS), le même bouton lance l'installation native.
- **Mise à jour :** `Service.gs`, `Index_UI.html`, `Client_Core_UI.html`, `I18n_UI.html` ; nouveau déploiement.

## v20c — Installation native : via le site `docs/`
- Retrait du bloc « Application installable » de Configuration → Entreprise (le client n'a pas à le voir). Les icônes se fabriquent côté développeur : `node outils/pwa_icones.cjs logo.png`.
- Pour l'installation native en un clic (ordinateur et téléphone), publier `docs/` en HTTPS et y renseigner l'adresse `/exec` dans `config.js`. Le site ouvre l'application avec `?pwa=1` : la bande interne « Installer » (qui ne fait qu'expliquer) se masque et celle du site prend le relais. Ouverte directement, l'application garde sa bande explicative.
- **Mise à jour :** `Code.gs`, `Service.gs`, `Client_Core_UI.html`, `Config_UI.html` ; nouveau déploiement.

## v20d — demoData sur une base vide
- `demoData()` crée maintenant un mini-catalogue neutre de 45 produits (codes `DEMO-…`, prix en DA) quand le catalogue compte moins de 6 produits (cas d'une base vidée ou réinitialisée) ; `demoClear()` l'efface avec le reste. Avec un vrai catalogue, la démonstration utilise vos produits comme avant.
- **Mise à jour :** `Demo.gs` ; nouveau déploiement.

## v21 — Démonstration complète (parcours de bout en bout)
- `demoData()` crée toujours les données de base (sites, comptes, stock de départ…), puis **déroule un parcours complet avec les vrais services** (`DemoParcours.gs`, chaque étape avec le compte du rôle concerné) : effectifs ; commande de site → validation → expédition → bon de livraison + demande d'achat → réception avec écart et bon d'anomalie ; règle fournisseur, génération des bons de commande, prix, soumission, validation, approbation du Gérant au-delà du seuil, envoi, réception partielle puis complète ; paiements du DAF (partiel et soldé) ; inventaire avec écart validé ; cession entre sites ; recette, menus, signatures électroniques et sorties de stock ; caisse de la demande à la clôture (dont la confirmation de réception signée) ; incident et réclamation, pertes (produit et plat non servi), rapport quotidien ; attachement jour signé puis mois validé ; produit et fournisseur ajoutés, achats, annulations, sortie libre ; les 20 rapports et un document de chaque type ; vérification d'une signature.
- Les signatures électroniques créent de vrais sceaux (codes imprimés sur les PDF). Environ 90 étapes ; `demoEtapes()` affiche le bilan (étapes réussies / échecs) dans le journal. Une garde de temps interrompt proprement le parcours avant la limite de 6 minutes de Google.
- `demoClear()` efface aussi, en cascade, les lignes dépendantes (lignes de commande, mouvements de stock, sceaux, actions, règlements…) ; vérifié : il ne reste ni donnée de démonstration ni trace dans les onglets, vos produits réels sont conservés.
- **Mise à jour :** ajouter `DemoParcours.gs`, remplacer `Demo.gs` ; nouveau déploiement. Lancer `demoClear` puis `demoData` pour obtenir la nouvelle démonstration.

## v21b — Kit commercial (dossier `manuel/`)
- **Manuels PDF illustrés** (46 captures chacun) : `Manuel_Utilisateur_FR.pdf` et `Manuel_Utilisateur_AR.pdf` (arabe, de droite à gauche, captures de l'interface arabe dans `manuel/img_ar/`). Régénération : `node outils/manuel_captures.cjs` (+ `LANG_UI=ar SORTIE=manuel/img_ar`), puis `node outils/manuel_build.cjs`. Texte arabe : `outils/manuel_contenu_ar.cjs`.
- **Présentations PowerPoint** (18 diapositives) : `Presentation_Universelle.pptx` et `Presentation_Horeca.pptx` (logo et identité Horeca, captures dans `manuel/img_horeca/`). Nouvelles diapositives : signature électronique, assistant d'installation et accueil par profil, installation sur l'écran d'accueil, contact. Régénération : `node outils/presentation_build.cjs [horeca]`.
- **E-mails** : `manuel/kit_commercial/Emails_de_presentation.md` (premier contact universel, gérant Horeca, relance, message court).
- **Vidéo de visite guidée** (~1 min 30, sous-titrée) : `Video_Guide.webm` et `Video_Guide_Horeca.webm`, enregistrées avec le vrai code de l'application (`node outils/video_guide.cjs [horeca]`).
- Nom affiché partout : « Rayane M. » ; contact commercial : Rayane Redha Madani, 0670779792, rayanem@gmail.com.

## v22 — Version PHP / MySQL (essai) : `php_port/` et `dist/Gestion_Restauration_PHP_MySQL.zip`
- **La version Google (Apps Script) est conservée telle quelle.** La version PHP/MySQL est **générée automatiquement** à partir des mêmes fichiers `.gs` : `node outils/php_transpile.cjs` (nécessite le paquet `acorn`) convertit le code métier en PHP (`php_port/generated/`) et copie les écrans (`php_port/views/`) ; `python3 outils/php_zip.py` fabrique le zip. Les deux versions restent donc identiques à chaque évolution.
- Remplacements propres à PHP : couche de données MySQL (`php_port/runtime/store.php`, une table par ancien onglet, nombres et booléens retrouvés à la lecture comme dans Sheets), services Google réécrits (`builtins.php` : propriétés, cache de sessions, fichiers, formatage de dates, HMAC), sauvegardes en fichiers JSON compressés (`php_port/patches/Bdd.js`), tri identique à celui de V8 (TimSort) pour garder le même ordre qu'avec Google.
- Installation : `php_port/LISEZ-MOI.md` (config.php, install.php, clé d'installation).
- **Vérifications réalisées** (base MariaDB réelle) : démonstration complète de 97 étapes sans erreur ; 363 réponses de l'application (5 rôles, toutes les actions de lecture et tous les écrans) **identiques** à celles de la version Google ; 60 écrans ouverts dans un vrai navigateur sans erreur ; sauvegarde, restauration, vidage, optimisation, réinitialisation et logo vérifiés ; installation à blanc depuis le zip. Scripts : `php_port/tests/`.

## v23 — Démonstration en un clic
- Instance de démonstration (Apps Script) : lancer **une fois** `installerDemoUnClic()` dans l'éditeur. Cela charge les données fictives, crée le compte `demo` / `demo` (droits Gérant), affiche le bouton « Démonstration en un clic » sur la page de connexion et programme la remise à zéro chaque nuit vers 3 h (`demoNuit_`).
- Sans ce lancement, rien ne change : pas de compte `demo`, pas de bouton. `demoClear()` retire aussi le compte et le bouton.
- Version PHP / MySQL : tâche cron `demo_reset.php` (voir `php_port/LISEZ-MOI.md`).
- À ne pas faire sur l'installation d'un vrai client (le compte `demo` / `demo` est public par nature).

## v23.1 — Compatible avec la politique de sécurité (CSP) de jawladev.com
- Version PHP : plus aucun script écrit dans la page. Chaque script est un fichier `php_port/assets/js/*.js`, l'identité de l'entreprise vient de `brand.php`, le pont vers l'API de `assets/shim.js`. Les écrans chargés à la demande attendent leurs scripts avant de s'afficher.
- Tailwind (CDN) et Google Fonts remplacés par `assets/tailwind.css` et des polices hébergées avec le site : plus aucune origine externe.
- L'icône de la bannière « Installer l'application » n'utilise plus d'adresse `blob:`.
- Régénération : `bash outils/php_assets.sh` (CSS, polices) puis `node outils/php_transpile.cjs` (scripts, vues).
- Test : `node php_port/tests/csp_check.cjs` (Chromium avec la CSP du serveur : connexion démo, tous les écrans, FR / AR / EN, mobile, 8 profils).

## v23.2 — Pied de page JawlaDev
- Brique `basdepage` (rayanem-dev/lib) dans `BasDePage_UI.html` : « Gestion de restauration multi-sites · version 23.2 ✓ », « © 2026 JawlaDev — Tous droits réservés » (JawlaDev mène à https://jawladev.com), « ↻ Actualiser ». Affiché sous le formulaire de connexion et dans le menu latéral.
- Le ✓ / ⚠ compare la version de l'application à `version.json`. La version vient d'une seule ligne : `APP_VERSION_` dans `Service.gs` (le transpileur en tire `php_port/version.json`).
- Langue : le menu des langues de l'application est conservé ; pas de thème sombre dans cette application.

## v23.2 — Kit commercial mis à jour (adresse https://horeca.jawladev.com/)
- Manuels PDF FR / AR et présentations (universelle, Horeca) : page contact avec l'adresse, le QR code et l'accès démo `demo` / `demo`, copyright JawlaDev.
- `manuel/kit_commercial/` : e-mails HTML prêts à envoyer (`Emails_FR/EN/AR.html` : premier contact, direction, relance, message court WhatsApp / SMS), flyer A5 recto-verso et dépliant A4 à deux plis (`*_FR/EN/AR.pdf`), QR code (`qr_horeca.png` / `.svg`). Aucun nom de client réel.
- Régénération : `NODE_PATH=$(npm root -g) node outils/kit_supports.cjs`, `node outils/manuel_build.cjs`, `node outils/presentation_build.cjs [horeca]` (dépendances dans `/tmp/deck`).

## v23.3 — Correctif : traduction (anglais / arabe) en ligne
- Version PHP : le script de traduction n'était pas chargé (la page cherchait `include_('I18n_UI')` avec un motif qui refusait les chiffres du nom). Le menu des langues, l'anglais et l'arabe (droite à gauche) fonctionnent de nouveau.
- Le test `csp_check.cjs` vérifie maintenant la langue appliquée (attribut `lang`, sens d'écriture, texte du menu).
- Vidéos de démonstration FR / EN / AR enregistrées sur l'application en ligne (`manuel/Video_Guide_Horeca_*.webm`, script `outils/video_en_ligne.cjs`).

## v23.4 — Démonstration : société fictive
- La démonstration nomme la société « Société Démo » (et « شركة تجريبية » en arabe) au lieu de « Ma société ». Captures de l'application en ligne dans `manuel/captures_en_ligne/`.

## v23.5 — Menu plus lisible
- Un pictogramme (traits fins) devant chaque écran et chaque thème du menu latéral ; titres de thèmes plus contrastés ; éléments arrondis.
- Les thèmes sont dépliés à la première connexion (le choix de chacun est ensuite mémorisé).

## v23.6 — Menu : repli complet
- Un thème du menu peut être replié même si un de ses écrans porte une pastille « à traiter » : le total des pastilles reste affiché sur l'en-tête du thème.

## v23.7 — Pied de page sous le contenu
- La ligne « version · © JawlaDev · Actualiser » n'est plus au bas du menu latéral mais en pied de page de l'application, sous le contenu de chaque écran (sur l'écran de connexion elle reste en bas à gauche).

## v24.0 — Multisite : un client = ses propres données (version PHP / MySQL)
- Une seule installation peut servir plusieurs entreprises clientes ; chacune a ses propres tables (préfixe `_t_<code>_`) ou sa propre base MySQL, sans aucune donnée partagée.
- Console de l'éditeur `admin.php` : création d'un client (tables, compte Gérant temporaire), licence (essai, mensuel, annuel, gratuit), prolongation avec paiement, suspension, archivage, suppression, journal. Le compte suprême est créé la première fois avec `INSTALL_KEY`.
- Licence : essai ou période en cours = accès complet ; 7 jours après la fin = lecture seule ; au-delà ou suspendu = accès refusé.
- Connexion : un champ « Code entreprise » apparaît dès qu'un client est enregistré (adresse directe `?c=code`). Tant que la liste est vide, l'application reste en mode simple (une seule entreprise).
- La démonstration est le client `demo` (gratuit, remise à zéro chaque nuit).
- Route d'administration en lecture seule pour la console jawladev.com : `GET /jawla-admin/v1/ping` et `/clients`, signée (HMAC-SHA256, heure, nonce à usage unique, 30 appels par minute, journal). Active seulement si le secret `JAWLA_ADMIN_KEY` (32 caractères minimum) est configuré ; sinon réponse 503.
- Tests : `node php_port/tests/multisite.cjs` (isolation, licences, route signée).

## v24.1 — Licences : calcul de la brique comptespreme
- Le calcul des licences (essai, actif, période de grâce de 7 jours en lecture seule, suspension) est maintenant celui de la brique `comptespreme` de `lib` (version PHP, copiée sans modification dans `php_port/runtime/multisite_core.php`).
- La route d'administration redirige le HTTP clair vers HTTPS comme le reste du site, et ne redirige jamais en HTTPS.

## v24.2 — API d'administration : actions de la console (contrat v2)
- La console jawladev.com peut maintenant, par la route signée `/jawla-admin/v1/` : créer un espace d'essai (`POST /evaluation`, avec e-mail d'invitation contenant un lien pour choisir son mot de passe, valable 7 jours et à usage unique) et agir sur une licence (`POST /licence` : prolonger, fixer la fin, suspendre, réactiver, convertir en mensuel ou annuel).
- Chaque action est rejouable sans effet grâce à l'en-tête `X-JD-Idem`, ne touche qu'un client, ne supprime rien et est journalisée. Le compte suprême (`admin.php`) et la connexion des utilisateurs sont inchangés.
- Tests : `node php_port/tests/admin_actions.cjs` (contre l'application ou contre le serveur d'exemple de JawlaDev).

## v24.3 — Parcours complet avant présentation : corrections
- Démonstration : le produit ajouté par le parcours n'est plus laissé en place à chaque remise à zéro (le catalogue de la démo s'allongeait d'une ligne « Produit ajouté pendant la démonstration » chaque nuit) ; noms plus naturels (Base Nord / Base Sud, Client A / B, Fournisseur principal, utilisateurs avec de vrais noms), société avec adresse et coordonnées fictives, effectifs du jour déjà saisis (Jauge PRJ et Rapport quotidien affichent des chiffres), menus des deux prochains jours (Prévisions), commande de bout en bout (validation, expédition, réception avec écart).
- Écran « Base de données » (version PHP) : ne parle plus de « cellules » ni de limite de 10 millions héritées de Google.
- Anglais et arabe : ligne de copyright du pied de page, mois abrégés et date du tableau de bord, libellés « payé », « achats », « sur … menu(s) sorti(s) », produits et noms de la démonstration traduits.
- Écran « Sortie libre » : la liste des repas n'est plus coupée.

## v24.27 (2026.12.24.4) — Tout ce qui était « Horeca » devient « Tamwin »
- Textes visibles : traductions EN / AR du logo par défaut et du représentant du prestataire ; documents du kit renommés (`Presentation_Tamwin*.pptx`, `Video_Guide_Tamwin_*.webm`, `qr_tamwin.*`, dossiers de captures `manuel/img_tamwin*`) ; identifiant du paquet Android `com.jawladev.tamwin` (rien n'est encore publié).
- Restent `horeca` (identifiants techniques, à renommer avec le propriétaire) : sous-domaine `horeca.jawladev.com`, dépôt GitHub, `app: horeca` (console d'administration, Naïm, `naim-kb.json`), noms de fichiers de sauvegarde, clés de stockage du navigateur.

## v24.26 (2026.12.24.3) — Préparation Android (TWA)
- Plan validé par JawlaDev : habillage TWA (Bubblewrap) `com.jawladev.horeca`, nom « Tamwin ». Dossier `android/` (configuration, README, fiche Play FR / EN / AR), `php_port/.well-known/assetlinks.json` (empreinte vide à remplir, autorisé dans `.htaccess`), workflow manuel `android.yml` (secrets du propriétaire, non testé). Aucune clé dans le dépôt, rien de publié.
- Première langue : celle du téléphone / navigateur (fr, en, ar) si aucun choix mémorisé ; couleurs du manifeste : bleu marine du logo.

## v24.25 (2026.12.24.2)
- Connexion : sans nom d'entreprise, le nom du produit n'est plus répété sur deux lignes.

## v24.24 (2026.12.24.1) — Nouveau nom : Tamwin (تموين)
- Le produit s'appelle **Tamwin (تموين)**, slogan « Catering & restauration : zéro gaspillage, 100 % visibilité. » (`PRODUIT_NOM_` et `PRODUIT_SLOGAN_` dans `Service.gs`, repris par la connexion, le pied de page, les PDF, le manifeste et les e-mails). Nouveau logo : icônes de l'application (`icon-192.png`, `icon-512.png`, `icon-maskable-512.png`, `apple-touch-icon.png`) et logo par défaut (`LogoDefaut.gs`). L'adresse reste `https://horeca.jawladev.com/`.

## v24.23 (2026.12.23.2) — Vérification des recouvrements
- Mesure par rectangles sur le site en ligne (8 rôles, FR / AR / EN, clair / sombre, 390 px et ordinateur, tous les écrans, 837 mesures) : aucun élément fixed / sticky visible ne recouvre le bouton Naïm ; aucun débordement horizontal.
- Correction d'une erreur JS rare (arabe, changement d'écran rapide) : l'écran « Prévisions et écarts » n'écrit plus dans la page après un changement d'écran.

## v24.22 (2026.12.23.1) — Naïm 1.3.0
- Brique lib `naim` 1.3.0 recopiée telle quelle (bouton rond, icône seule ; action « Essayer gratuitement »). Même montage.

## v24.21 (2026.12.22.8) — Assistant Naïm
- Brique lib `naim` 1.0.0 (copiée telle quelle : `php_port/naim.js`), montée avec `Naim.monter({ app: 'horeca' })` : cherche dans `naim-kb.json`, moteur `https://naim.jawladev.com/api/ask` (CSP : `connect-src https://naim.jawladev.com`). Placement : à droite sur ordinateur (à gauche en arabe), à gauche sur petit écran ; la pastille « Installer » passe dans le menu latéral sur ordinateur.

## v24.20 (2026.12.22.7) — Sauvegardes 3.0.3
- Cœur `php_port/runtime/Sauvegardes.php` mis à jour en lib `sauvegardes` 3.0.3 (copie telle quelle : codes d'espace toujours en chaîne). Messages d'erreur du cœur ajoutés au dictionnaire EN / AR.

## v24.19 (2026.12.22.6) — Base de connaissances de Naïm
- `php_port/naim-kb.json` (https://horeca.jawladev.com/naim-kb.json) : base de connaissances de l'assistant Naïm, GÉNÉRÉE par `outils/naim_kb.cjs` depuis les sources du manuel (FR / EN / AR), même `version` que `version.json`, écrite par le transpileur ; contrôle bloquant (pas de contact, d'adresse externe, de nom propre). Le workflow vérifie qu'elle est servie avec le bon numéro. Liens directs vers l'aide : `https://horeca.jawladev.com/#aide-<chapitre>` (ouvre « Aide et manuel » sur le chapitre après connexion).

## v24.18 (2026.12.22.5) — Manuel anglais
- Manuel utilisateur en anglais (`manuel/Manuel_Utilisateur_EN.pdf`, contenu `outils/manuel_contenu_en.cjs`, captures `manuel/img_en`) ; le générateur produit FR / AR / EN. Textes de l'aide intégrée mis à jour (pastille « Installer »).

## v24.17 (2026.12.22.4) — Kit commercial refait
- Kit commercial refait avec le parcours de vente unique : QR codes et liens vers `https://jawladev.com/#horeca/essai` (jamais d'identifiants de démo dans les supports) ; captures reprises sur l'application actuelle (`outils/kit_captures.cjs`, FR / EN / AR) ; e-mails, flyers et dépliants FR / EN / AR ; manuels FR et AR ; présentations FR / EN / AR (`outils/presentation_build.cjs horeca [fr|en|ar]`, textes dans `outils/presentation_textes.cjs`).
- Une phrase de « Commande depuis le stock » ajoutée au dictionnaire EN / AR.

## v24.16 (2026.12.22.3)
- Le lien « Pas encore client ? Essayer gratuitement » pointe vers `https://jawladev.com/#horeca/essai` (formulaire d'essai de la vitrine).

## v24.15 (2026.12.22.2) — Menu plus lisible
- Titres de rubriques sur un bandeau, plus gras et plus clairs ; écrans de la rubrique dépliée en retrait avec un trait de repère.

## v24.14 (2026.12.22.1) — Parcours de vente unique
- Décision du propriétaire : plus de démonstration en un clic sur la page publique. La connexion seule, plus le lien « Pas encore client ? Essayer gratuitement » vers `https://jawladev.com/#horeca`. La démo (`demo` / `demo`, code entreprise `demo`, remise à zéro nocturne) reste ouverte et se donne sur demande (lien envoyé après inscription : `https://horeca.jawladev.com/?c=demo`).

## v24.13 (2026.12.21.2) — boutoninstaller 1.3.0
- Brique lib `boutoninstaller` 1.3.0 recopiée telle quelle (`sw.js` inchangé). La pastille est montée avec `cible` (emplacements `#inst-login`, `#inst-header`, `#installer-zone`) : `position` / `evite` sont alors sans effet, le placement local évite déjà tout recouvrement.

## v24.12 (2026.12.21.1) — Pastille « Installer » repositionnée
- La pastille se place sous le formulaire à la connexion, dans la barre du haut sur petit écran (< 1024 px), en bas à droite sur ordinateur : elle ne recouvre plus le contenu.

## v24.11 (2026.12.20.2) — Thème dynamique 1.1.0
- Brique lib `themedynamique` 1.1.0 (copiée telle quelle) : le mode « travail » ajoute une ligne de vœux, une neige très légère et quelques étoiles (fêtes islamiques et nationales).

## v24.10 (2026.12.20.1) — Thème dynamique
- Brique lib `themedynamique` 1.0.0 (copiée telle quelle : `themedynamique.js`, `themedynamique.css`) : mode « accueil » sur la connexion, « travail » (guirlande discrète, sans neige ni étoiles) une fois connecté ; langue suivie ; couleurs de l'application. Interrupteur facultatif `themedynamique.json` à la racine (non écrasé au déploiement). Aperçu : `?decor=ramadan`.

## v24.9 (2026.12.19.3) — Sauvegardes en arabe et en anglais
- Écran Sauvegardes (Gérant) et messages du cœur traduits dans le dictionnaire (`outils/i18n_ajouts.json`), tailles affichées en KB / MB.

## v24.8 (2026.12.19.2) — Écran Sauvegardes
- Configuration → Base de données : l'ancien bloc « Sauvegardes » (copie du classeur Google) est remplacé par l'écran de la brique commune : liste, sauvegarde manuelle, téléchargement, suppression, restauration de SON entreprise (nom retapé ; sauvegarde « avant restauration » automatique). Actions `sauvegardes.*` (Code.gs, `Sauvegardes.gs`) → `Sauvegardes_.run` (runtime/sauvegardes_hote.php).
- Console `admin.php` : section Sauvegardes par client et pour l'éditeur (liste, « Sauvegarder maintenant », téléchargement du fichier chiffré).

## v24.7 (2026.12.19.1) — Pastille « Installer »
- Brique lib `boutoninstaller` 1.2.0 (copiée telle quelle) : pastille arrondie avec l'icône de l'application (en bas à gauche), un clic = installation directe (Chrome / Edge / Android) ou infobulle de consigne (iPhone, autres navigateurs) ; masquée une fois installée.

## v24.6 (2026.12.12.2) — Sauvegardes pour la console
- Règle commune JawlaDev (brique lib `sauvegardes` 3.0.x, format de Sijil 3.69.0) : cœur `php_port/runtime/Sauvegardes.php` copié tel quel ; adaptateur `runtime/sauvegardes_hote.php` (espace = un client `_t_<code>_` ou sa base ; espace éditeur `ADMIN` = `_ms_config` + `_ms_super` ; jamais l'annuaire ni la démonstration).
- Routes signées ajoutées à `jawla-admin.php` : `GET /sauvegardes`, `POST /sauvegarde`, `GET /sauvegardes/<id>/fichier`, `GET /telechargement/<jeton>`, `POST /restauration` (idempotence `X-JD-Idem`, pas de restauration croisée). Fichiers chiffrés dans `storage/sauvegardes/` (exclu de la synchronisation FTP). Aucune tâche planifiée : la console déclenche.
- Test : `ADMINKEY=… node php_port/tests/sauvegardes.cjs`.

## v24.5 (2026.12.12.1) — Installation corrigée
- Brique lib `boutoninstaller` 1.1.1 (copiée telle quelle : `boutoninstaller.js`, `sw.js` à la racine) : bandeau « Installer l'application » toujours visible tant que l'appli n'est pas installée, repli « Menu du navigateur → Installer l'application ».
- `sw.js` (avec gestionnaire `fetch`) enfin publié ; manifeste avec icône `maskable` dédiée (`icon-maskable-512.png`), `apple-touch-icon.png` (180×180) ; `no-cache` sur `sw.js`.
- Ancienne barre d'installation de l'application supprimée.

## v24.4 (2026.12.08.2) — Notes de version publiques
- Les versions portent désormais un numéro daté `AAAA.MM.JJ.n` (par exemple 2026.12.08.2).
- `https://horeca.jawladev.com/nouveautes.json` publie les nouveautés des 20 dernières versions, en français, anglais et arabe, pour la vitrine. Il est généré depuis `outils/nouveautes.json` à chaque livraison et porte le même numéro que `version.json`.
