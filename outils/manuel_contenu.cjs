/**
 * manuel_contenu.cjs — contenu unique du manuel : il alimente le manuel illustré (manuel/Manuel_Utilisateur.html et .pdf)
 * ET la rubrique « Aide et manuel » de l'application (Aide_UI.html, sans les captures).
 * Pour ajouter une fonction : ajouter un chapitre ici, puis lancer `node outils/manuel_build.cjs`.
 *
 * Chapitre : { id, titre, qui:[rôles], menu:'chemin dans le menu', but, etapes:[…], astuces:[…], captures:[{ fichier, legende, login, menu, clics:[sélecteurs Playwright], attente }] }
 */
const DEMO = 'Demo@2026';

module.exports = {
  titre: 'Gestion de restauration multi-sites — Manuel utilisateur',
  version: 'Version 15',
  intro: [
    'Ce manuel explique, pas à pas, comment utiliser l\'application au quotidien. Chaque chapitre indique qui utilise la fonction, où la trouver dans le menu, les étapes et les points d\'attention.',
    'Le menu de gauche est rangé par thème : Pilotage · Cuisine et menus · Commandes et livraisons · Achats et stock · Clients et finance · Qualité et suivi · Administration · Aide. Chacun ne voit que les modules auxquels il a droit.',
    'Langue : l\'icône globe (page de connexion et à côté de votre nom) permet de passer en français, anglais ou arabe.'
  ],
  roles: [
    ['Gérant (Direction Générale)', 'Voit et fait tout : configuration, utilisateurs, finances, sauvegardes.'],
    ['DOP — Directeur / Responsable des Opérations', 'Valide les commandes des sites, les bons de commande, les inventaires, les demandes de caisse et les incidents ; suit les rapports.'],
    ['Coordinateur / Superviseur', 'Contrôle les bases, lit les rapports, traite les anomalies de réception, contrôle et clôt les incidents.'],
    ['Acheteur', 'Gère le catalogue, les achats, les bons de commande fournisseurs et l\'expédition vers les sites.'],
    ['DAF — Service Financier', 'Enregistre les paiements fournisseurs, verse les alimentations de caisse, suit dettes et engagements.'],
    ['Responsable de base / Intendant (site)', 'Effectifs, commandes, réceptions, menus, attachements, caisse, incidents, pertes et rapport quotidien de SON site.'],
    ['Chef de cuisine (site)', 'Crée les menus et signe les bons de sortie ; déclare incidents et pertes.'],
    ['Magasinier (site)', 'Réceptions, sorties, inventaires, incidents et pertes de son site.']
  ],
  chapitres: [
    { id: 'connexion', titre: 'Se connecter et se repérer', qui: ['Tous'], menu: 'Page de connexion',
      but: 'Ouvrir votre session, changer votre mot de passe temporaire et choisir la langue.',
      etapes: ['Saisissez votre identifiant et votre mot de passe (fournis par le Gérant).', 'À la première connexion, choisissez un mot de passe que vous seul connaissez (8 caractères minimum).', 'L\'icône globe en haut à droite change la langue : Français, English, العربية.', 'Le menu de gauche liste vos modules ; le nom et le rôle sont rappelés en bas, avec « Se déconnecter ».'],
      astuces: ['Après 5 mauvais mots de passe, le compte est bloqué 15 minutes.', 'La session se ferme au bout de quelques heures : reconnectez-vous simplement.'],
      captures: [{ fichier: 'connexion', legende: 'Page de connexion avec le logo, le nom de l\'entreprise et le choix de la langue', login: null },
        { fichier: 'langue-arabe', legende: 'Interface en arabe (écriture de droite à gauche)', login: 'admin', pw: 'Admin@2026', menu: 'Tableau de bord', clics: ['js:window.i18n.setLang("ar")'], attente: 800 },
        { fichier: 'mobile', legende: 'Sur téléphone : le rapport quotidien', login: 'demo.rb1', clics: ['js:openModule("RAPPORT_JOUR")'], viewport: [390, 844], attente: 800 }] },

    { id: 'assistant', titre: 'Assistant d\'installation', qui: ['Gérant'], menu: 'Administration → Assistant d\'installation',
      but: 'Renseigner les informations de base à la première utilisation, étape par étape, sans rien d\'obligatoire.',
      etapes: ['À la première connexion du Gérant sur une installation vierge (aucun site), l\'assistant s\'ouvre tout seul.', 'Entreprise : raison sociale (aussi en arabe), adresse, téléphone, e-mail, RC, NIF, article d\'imposition, devise, logo.', 'Couleurs : menu, boutons, accent.', 'Premier site : nom, code, client servi et personnes prévues au contrat par repas.', 'Produits et utilisateurs : boutons vers le catalogue (import Excel) et la configuration (comptes, signataires).', '« Passer cette étape » est possible partout ; « Terminer » (ou passer) empêche son retour automatique.'],
      astuces: ['Il reste disponible dans Administration → Assistant d\'installation, et revient après « Réinitialiser tout ».', 'Une installation déjà en service (avec des sites) n\'est jamais dérangée.'],
      captures: [{ fichier: 'assistant-entreprise', legende: 'Assistant : l\'entreprise et son logo', login: 'admin', pw: 'Admin@2026', vierge: true, attente: 1200 },
        { fichier: 'assistant-site', legende: 'Assistant : premier site et son client', login: 'admin', pw: 'Admin@2026', vierge: true, clics: ['#as-skip', '#as-skip'], attente: 900 }] },
    { id: 'accueil', titre: 'Tableau de bord et menu', qui: ['Tous'], menu: 'Tableau de bord (première page)',
      but: 'Arriver sur une page à votre nom : ce qui attend votre action, vos chiffres, les alertes et les derniers mouvements.',
      etapes: ['À la connexion, vous arrivez sur votre « Tableau de bord ». Le Gérant et le DAF y retrouvent le tableau de bord financier ; les autres profils voient leurs propres chiffres (base, direction des opérations, achats…).', '« À traiter » liste ce qui attend votre action ; un clic ouvre l\'écran concerné. Les mêmes compteurs apparaissent à côté des écrans du menu.', 'Le menu de gauche est rangé par thème (Pilotage, Cuisine et menus, Commandes et livraisons…). Cliquez sur un thème pour le déplier ou le replier ; votre choix est mémorisé.', 'Un écran qui a une pastille (1) (2) reste visible même thème replié, et le thème affiche le total de ses pastilles. Le thème de l\'écran affiché reste ouvert.', '« Actualiser » recalcule la page.', 'Une bande « Installer l\'application » propose d\'ajouter l\'application à l\'écran d\'accueil : le bouton explique les étapes selon votre appareil (iPhone : Partager → Sur l\'écran d\'accueil ; Android et ordinateur : menu du navigateur) et copie l\'adresse. La croix la masque 7 jours.'],
      astuces: ['Personnel central : les écrans « site » (mes commandes, réceptions du site, inventaire du site) sont masqués quand l\'écran central équivalent est présent.'],
      captures: [{ fichier: 'accueil', legende: 'Tableau de bord d\'un responsable de base', login: 'demo.rb1', attente: 1200, replie: true },
        { fichier: 'installer', legende: 'Bande d\'invitation « Installer l\'application »', login: 'demo.rb1', attente: 1200, replie: true, invitation: true },
        { fichier: 'accueil-direction', legende: 'Tableau de bord de la direction des opérations, menu replié', login: 'demo.dop', attente: 1200, replie: true }] },
    { id: 'tableau-de-bord', titre: 'Tableau de bord du Gérant', qui: ['Gérant', 'DOP', 'DAF'], menu: 'Pilotage → Tableau de bord',
      but: 'Voir d\'un coup d\'œil l\'activité de toute l\'entreprise : achats, paiements, dettes, stock, PRJ des sites, points à traiter.',
      etapes: ['Ouvrez « Tableau de bord » : c\'est la page d\'accueil du Gérant.', 'Les tuiles du haut résument la situation financière (achats du mois, payé, dettes ouvertes, engagements, valeur du stock).', 'Les jauges de pilotage passent au vert, orange ou rouge ; cliquez sur un point « à traiter » pour ouvrir l\'écran concerné.', 'Les graphiques montrent les flux des 6 derniers mois, les dettes par ancienneté, la valeur du stock par lieu et le PRJ des 14 derniers jours.'],
      astuces: ['Le PRJ (prix de revient journalier) est la consommation valorisée par homme/jour ; il est comparé à l\'objectif de chaque site.'],
      captures: [{ fichier: 'dashboard', legende: 'Tableau de bord du Gérant', login: 'admin', pw: 'Admin@2026', menu: 'Tableau de bord', attente: 1200, plein: true }] },

    { id: 'configuration', titre: 'Configurer les sites, clients et utilisateurs', qui: ['Gérant'], menu: 'Administration → Configuration',
      but: 'Créer les sites avec leurs clients et effectifs contractuels, le personnel signataire, les utilisateurs et leurs droits.',
      etapes: ['Onglet « Sites et personnel » → « Nouveau site » : code, nom, adresse, objectif PRJ.', 'Cochez au moins un client (ou saisissez-en un nouveau) : un site ne peut pas exister sans client.', 'Sous chaque client apparaît la grille « Nombre de personnes prévu au contrat » par repas : renseignez au moins un repas.', 'Ajoutez le personnel du site (responsable de base, chef, magasinier) et cochez « Signataire » : ces personnes seront proposées sur les documents.', 'Onglet « Utilisateurs et droits » → « Nouvel utilisateur » : rôle, sites (pour les rôles de site) et droits par module (Voir / Modifier). Un mot de passe temporaire est affiché une seule fois : notez-le.', 'Onglets « Finance », « Tarifs de vente » (prix par repas, site et client), « Apparence » (logo, couleurs) et « Base de données » (sauvegardes, santé de la base et optimisation).'],
      astuces: ['Le bouton « Appliquer le modèle du rôle » remet les droits par défaut du rôle.', 'Faites une sauvegarde (onglet Base de données) avant tout changement important.', 'Base de données → « Réinitialiser tout » (Gérant) : efface absolument tout, y compris utilisateurs, sites, catalogue, nom et logo de l\'entreprise, et recrée un compte admin avec un nouveau mot de passe temporaire affiché une seule fois. Demande votre mot de passe et la saisie de REINITIALISER TOUT ; une sauvegarde complète est faite avant.', 'Base de données → « Optimiser maintenant » (Gérant) : purge le journal d\'audit ancien, supprime les lignes vides et les lignes ou colonnes en excès. Utile une fois par mois quand la base grossit ; une sauvegarde de sécurité est prise avant.'],
      captures: [{ fichier: 'config-sites', legende: 'Configuration : sites, clients et personnel signataire', login: 'admin', pw: 'Admin@2026', menu: 'Configuration', clics: ['text=Sites et personnel'], attente: 700 },
        { fichier: 'config-site-form', legende: 'Nouveau site : clients servis et nombre de personnes prévu au contrat', login: 'admin', pw: 'Admin@2026', menu: 'Configuration', clics: ['text=Sites et personnel', '#site-new'], attente: 700 },
        { fichier: 'config-users', legende: 'Utilisateurs et droits', login: 'admin', pw: 'Admin@2026', menu: 'Configuration', clics: ['text=Utilisateurs et droits'], attente: 700 },
        { fichier: 'config-bdd', legende: 'Base de données : santé, optimisation et sauvegardes', login: 'admin', pw: 'Admin@2026', menu: 'Configuration', clics: ['text=Base de données'], attente: 700 }] },

    { id: 'catalogue', titre: 'Catalogue produits et import Excel', qui: ['Gérant', 'DOP', 'DAF', 'Acheteur'], menu: 'Achats et stock → Catalogue produits',
      but: 'Tenir la liste unique des produits (familles, unités, noms en arabe, prix de référence, seuils d\'alerte) et la mettre à jour en Excel.',
      etapes: ['Ouvrez « Catalogue produits » : filtrez par famille ou par nom.', '« Nouveau produit » : désignation, famille, unité, nom arabe, conditionnement, prix de référence, seuil d\'alerte du stock central, quantité de réapprovisionnement.', 'Mise à jour rapide : « Exporter Excel », modifiez les prix, puis « Importer Excel » : l\'écran montre ce qui va changer (modifié, nouveau, erreur) et n\'applique rien avant votre confirmation.', 'Le bouton « Exporter PDF » est ouvert à tous les profils qui voient le catalogue.'],
      astuces: ['L\'import et l\'export Excel sont réservés à la Cellule Opération, au DAF et au Gérant.', 'Une cellule vide dans le fichier laisse la valeur actuelle inchangée.', 'Les familles doivent porter le nom existant ; en cas d\'erreur, le message liste les familles et unités valides.'],
      captures: [{ fichier: 'catalogue', legende: 'Catalogue produits', login: 'admin', pw: 'Admin@2026', menu: 'Catalogue produits', attente: 900 }] },

    { id: 'commandes-site', titre: 'Commander : Mes commandes et commande depuis le stock', qui: ['Responsable de base'], menu: 'Commandes et livraisons → Mes commandes (site)',
      but: 'Envoyer la commande du site au siège, en un clic depuis le stock ou en saisie libre.',
      etapes: ['« Générer la commande depuis le stock » : l\'application calcule, produit par produit, ce qu\'il faut commander (besoin des menus à venir ou consommation moyenne × jours de couverture, moins le stock et ce qui est déjà en route). Les produits épuisés sont proposés en priorité.', 'Réglez la couverture (jours) et la date de livraison prévue, puis « Envoyer la commande » ; ou « Modifier avant d\'envoyer » pour ajuster les quantités.', '« Nouvelle commande » : saisie libre produit par produit.', '« Fiche inventaire / commande (PDF) » : le formulaire papier par famille (noms en arabe, unité, stock, quantité proposée), prêt à imprimer pour l\'inventaire.', 'Suivez le statut : En attente → Validée → Expédiée (ou Rejetée avec motif).'],
      astuces: ['La commande part en « En attente » : elle n\'engage rien tant que la Cellule Opération ne l\'a pas validée.'],
      captures: [{ fichier: 'commandes-site', legende: 'Mes commandes : les trois boutons du haut', login: 'demo.rb1', menu: 'Mes commandes', attente: 900 },
        { fichier: 'commande-depuis-stock', legende: 'Commande depuis le stock : proposition calculée', login: 'demo.rb1', menu: 'Mes commandes', clics: ['#cmd-auto'], attente: 1200,
          prep: "T.Catalogue_Produits.slice(0, 10).forEach(function (p, i) { T.Mouvements_Stock.push({ mvt_id: 'DEMO-M-X' + i, date: addDaysStr_(today_(), -3), lieu_type: 'SITE', site_id: 'DEMO-S1', produit_id: p.produit_id, type_mvt: 'SORTIE_CONSO', quantite: -(i < 5 ? 30 : 18), prix_unitaire: p.prix_reference, montant: -(i < 5 ? 30 : 18) * p.prix_reference, repas_type: 'DEJ', doc_type: 'BON_SORTIE', doc_id: 'DEMO-X' + i }); });" }] },

    { id: 'traitement-commandes', titre: 'Valider et expédier les commandes des sites', qui: ['DOP', 'Acheteur'], menu: 'Commandes et livraisons → Traitement des commandes',
      but: 'Décider des quantités accordées puis expédier depuis le Magasin Central.',
      etapes: ['Onglet « À traiter » : ouvrez une commande.', 'Ajustez la quantité validée ligne par ligne (un motif est demandé en cas d\'écart), puis « Valider » ou « Tout rejeter ».', 'L\'Acheteur ou la Cellule Opération clique « Expédier ce qui est disponible » : un bon de livraison est créé, le stock central baisse.', 'Ce qui manque au Magasin Central devient une « demande d\'achat » (approbation du Gérant si nécessaire, puis reprise dans les bons de commande).'],
      astuces: ['« Imprimer le bon » donne le bon de livraison à signer par le livreur et le réceptionnaire.'],
      captures: [{ fichier: 'traitement-commandes', legende: 'Traitement des commandes (Cellule Opération)', login: 'demo.dop', menu: 'Traitement des commandes', attente: 900 }] },

    { id: 'receptions', titre: 'Réceptionner les livraisons', qui: ['Responsable de base', 'Magasinier'], menu: 'Commandes et livraisons → Réceptions du site',
      but: 'Contrôler ce qui arrive : quantité, qualité, et signaler tout écart.',
      etapes: ['Ouvrez « Réceptions du site » : les bons de livraison en transit sont listés.', '« Réceptionner » : pour chaque produit, saisissez la quantité reçue et la quantité conforme ; en cas d\'écart, indiquez le motif.', 'Validez : le stock du site augmente ; un « bon d\'anomalie » est créé si des écarts sont signalés.', 'La Cellule Opération et le Superviseur suivent les anomalies dans « Réceptions et litiges ».'],
      astuces: ['Aucune marchandise ne doit être réceptionnée sans contrôle (manuel des procédures, article 7).'],
      captures: [{ fichier: 'receptions', legende: 'Réceptions du site', login: 'demo.rb1', menu: 'Réceptions du site', attente: 900 }] },

    { id: 'effectifs', titre: 'Effectifs prévus, préparés, servis', qui: ['Responsable de base', 'Chef de cuisine'], menu: 'Cuisine et menus → Effectifs',
      but: 'Connaître le nombre de repas à produire et ce qui a réellement été servi.',
      etapes: ['Choisissez le site, le client et la date.', 'Les « prévus » sont pré-remplis avec l\'effectif du contrat ; corrigez au besoin.', 'Saisissez les « préparés » le jour même ; les « servis » et « facturés » sont repris automatiquement de l\'attachement signé du client.', 'Enregistrez : ces chiffres alimentent les menus, le PRJ et les rapports.'],
      astuces: ['Les préparés ne se saisissent pas à l\'avance ; seuls les prévus peuvent l\'être pour une date future.'],
      captures: [{ fichier: 'effectifs', legende: 'Effectifs par client et par repas', login: 'demo.rb1', menu: 'Effectifs', attente: 900 }] },

    { id: 'recettes', titre: 'Recettes (fiches techniques)', qui: ['Gérant', 'DOP', 'Chef de cuisine (lecture)'], menu: 'Cuisine et menus → Recettes',
      but: 'Décrire chaque plat : ingrédients et quantités pour une base de personnes (100 par défaut).',
      etapes: ['« Nouveau plat » : nom (et nom arabe), catégorie, base de personnes.', 'Ajoutez les ingrédients du catalogue avec la quantité pour la base.', 'Le coût par personne se calcule avec les prix du stock.', 'Un plat déjà utilisé dans un menu n\'est pas supprimé : il est désactivé.'],
      astuces: ['Les recettes servent à calculer automatiquement les sorties de stock des menus.'],
      captures: [{ fichier: 'recettes', legende: 'Recettes et coût par personne', login: 'demo.dop', menu: 'Recettes', attente: 900 }] },

    { id: 'menus', titre: 'Menus, bons de sortie et menu du jour', qui: ['Chef de cuisine', 'Responsable de base', 'Magasinier'], menu: 'Cuisine et menus → Menus et bons de sortie',
      but: 'Planifier les repas, générer le bon de sortie de stock et le faire signer.',
      etapes: ['Onglet « Jour » : pour chaque repas, « Créer le menu » : nombre de personnes (proposé depuis les effectifs) et plats.', 'Le bon de sortie est calculé depuis les recettes ; ajustez les quantités (un motif est demandé au-delà de 5 % d\'écart).', '« Signer le bon » : choisissez le demandeur (chef, responsable de base, intendant…) avec son nom et son poste.', 'À la sortie, le magasinier ou l\'intendant clique « Valider la sortie du stock » : le stock du site est déduit.', '« Menu du jour (PDF) » : la fiche de la journée (menus et sorties par repas) à faire signer.', 'Onglet « Semaine » : le planning lundi-dimanche ; « Copier la semaine précédente ici » gagne du temps.'],
      astuces: ['Un bon signé ne se modifie plus sans être rouvert ; un bon sorti est définitif.'],
      captures: [{ fichier: 'menus', legende: 'Menus du jour et bons de sortie', login: 'demo.chef1', menu: 'Menus et bons de sortie', attente: 1000, plein: true },
        { fichier: 'menus-semaine', legende: 'Planning de la semaine', login: 'demo.chef1', menu: 'Menus et bons de sortie', clics: ['[data-v="semaine"]'], attente: 1000 }] },

    { id: 'sortie-libre', titre: 'Sortie libre (hors menu)', qui: ['Responsable de base', 'Magasinier'], menu: 'Cuisine et menus → Sortie libre',
      but: 'Sortir du stock un produit d\'entretien, de l\'eau ou un dépannage qui n\'est pas dans un menu.',
      etapes: ['Choisissez la date, le repas concerné et les produits avec leurs quantités.', 'Enregistrez : le stock baisse et le coût entre dans le PRJ.'],
      astuces: ['Pour les repas, préférez « Menus et bons de sortie » : les quantités se calculent depuis les recettes.'], captures: [] },

    { id: 'attachements', titre: 'Attachements client : journalier et mensuel', qui: ['Responsable de base', 'DOP', 'DAF', 'Gérant'], menu: 'Clients et finance → Attachements clients',
      but: 'Constater avec le client les repas servis (base de la facturation) et signer chaque jour puis chaque mois.',
      etapes: ['Onglet « Client : jour » : choisissez le site, le client et la date. Les nombres sont repris des préparés ; ajoutez l\'eau minérale et les repas spéciaux ; tout écart doit être expliqué dans l\'observation de la ligne.', '« Marquer signé par le client » : saisissez le nom et le poste du signataire client ET le représentant du prestataire (nom et poste). Les prix de vente du jour sont alors figés.', '« Télécharger PDF » : le formulaire bilingue à imprimer, avec les noms et postes des deux signataires.', 'Onglet « Client : mois » : la grille du mois ne compte que les jours signés. « Valider le mois » exige les deux signataires (client et prestataire, nom + poste) ; le mois validé est verrouillé.', 'Onglets « Jour (coûts) » et « Mois (coûts) » : PRJ et attachement mensuel par la méthode inventaire.'],
      astuces: ['Un jour signé se rouvre par le service habilité ; un mois validé par le Gérant seulement.', 'Chaque client d\'un site a son propre attachement.'],
      captures: [{ fichier: 'pdf-attachement', legende: 'Attachement journalier bilingue, signé des deux parties', login: 'demo.rb1', menu: 'Attachements clients', clics: ['fill:#cj-date={avant}'], pdf: '#cj-pdf', dpi: 80, attente: 1200 },
        { fichier: 'attachement-jour', legende: 'Attachement journalier du client', login: 'demo.rb1', menu: 'Attachements clients', clics: ['text=Client : jour'], attente: 1000, plein: true },
        { fichier: 'attachement-mois', legende: 'Attachement mensuel du client', login: 'demo.rb1', menu: 'Attachements clients', clics: ['text=Client : mois'], attente: 1000 }] },

    { id: 'cessions', titre: 'Cessions entre sites', qui: ['DOP', 'Gérant'], menu: 'Commandes et livraisons → Cessions inter-sites',
      but: 'Transférer du stock d\'un site à un autre sans passer par le Magasin Central.',
      etapes: ['Choisissez le site qui cède et le site qui reçoit.', 'Ajoutez les produits et les quantités : on ne peut pas céder plus que le stock du site.', 'Enregistrez : le stock du site source baisse, celui du site destinataire augmente, et la cession est valorisée au coût moyen.'],
      astuces: ['Le document de cession se télécharge en PDF depuis la liste.'],
      captures: [{ fichier: 'cessions', legende: 'Cessions entre sites', login: 'demo.dop', menu: 'Cessions inter-sites', attente: 900 }] },
    { id: 'inventaires', titre: 'Inventaires physiques', qui: ['Responsable de base', 'Magasinier', 'DOP'], menu: 'Achats et stock → Inventaire du site / Inventaires physiques',
      but: 'Compter le stock d\'une famille et corriger les écarts après validation.',
      etapes: ['Site : « Nouvel inventaire » → famille et date → « Charger les produits » ; saisissez les quantités comptées ; « Imprimer la fiche de comptage » pour le papier.', '« Soumettre le comptage » : l\'écart avec le stock théorique est figé.', 'Cellule Opération : ouvrez l\'inventaire, « Valider et ajuster le stock » (ou rejeter) : seule la validation modifie le stock.'],
      astuces: ['Règle du manuel : stock théorique − stock réel = écart ; tout écart significatif doit être analysé.'],
      captures: [{ fichier: 'inventaires', legende: 'Inventaires du site', login: 'demo.rb1', menu: 'Inventaire du site', attente: 900 }] },

    { id: 'stock', titre: 'Stock central, stock des sites et stock global réel', qui: ['Gérant', 'DOP', 'DAF', 'Acheteur'], menu: 'Achats et stock → Stock (central, sites, global)',
      but: 'Connaître le stock réel : Magasin Central + chaque site, avec les alertes de seuil.',
      etapes: ['Onglet « Magasin Central » : quantités, seuils d\'alerte, état (Correct, Sous le seuil, Rupture).', 'Onglet « Stock global réel » : une colonne par emplacement (Magasin Central et chaque site actif), le total par produit et la valeur globale.', 'Filtres : recherche, famille, « sous le seuil ». PDF et Excel (feuille « Stock global » incluse).'],
      astuces: ['Chaque site tient son propre stock ; un responsable de base ne voit que le sien.', 'Les valeurs en argent demandent le droit « Voir les prix d\'achat ».'],
      captures: [{ fichier: 'stock-global', legende: 'Stock global réel', login: 'admin', pw: 'Admin@2026', menu: 'Stock (central, sites, global)', clics: ['text=Stock global réel (central + sites)'], attente: 1200, plein: true }] },

    { id: 'achats-bons', titre: 'Achats fournisseurs et bons de commande', qui: ['Acheteur', 'DOP', 'Gérant'], menu: 'Achats et stock → Bons de commande / Achats fournisseurs',
      but: 'Réapprovisionner le Magasin Central : de la liste « À commander » à la réception de la marchandise.',
      etapes: ['« Bons de commande » → « À commander » : les besoins des sites, les produits sous seuil et les besoins des menus à venir sont regroupés.', '« Générer et soumettre à la cellule opération » (ou en brouillons) : un bon par fournisseur selon les règles fournisseur.', 'La Cellule Opération valide ; le Gérant approuve au-delà du seuil d\'approbation.', 'L\'Acheteur envoie le bon au fournisseur (PDF) puis « Réceptionner la livraison » : les quantités réellement livrées entrent en stock.', '« Achats fournisseurs » : achats au prix réel, achats locaux d\'un site, règlements et échéances.'],
      astuces: ['Un bon partiellement livré reste ouvert ; « Clôturer le reliquat » abandonne ce qui ne viendra pas.'],
      captures: [{ fichier: 'bons-commande', legende: 'Bons de commande : produits à commander', login: 'demo.dop', menu: 'Bons de commande', attente: 1200 }] },

    { id: 'caisse', titre: 'Caisse du site : demande d\'alimentation et achats locaux', qui: ['Responsable de base', 'DOP', 'DAF'], menu: 'Commandes et livraisons → Caisse du site (achats locaux)',
      but: 'Financer les achats locaux d\'un site avec une caisse indépendante, tracée de la demande à la clôture, et reprendre leur coût dans le PRJ.',
      etapes: ['Responsable de base : « Nouvelle demande d\'alimentation » : montant, motif, nom et poste du demandeur.', 'Cellule Opération : ouvrez la demande → « Valider » (montant ajustable) ou « Rejeter » (motif).', 'DAF : « Verser la caisse » : montant, date, mode, pièce et personne qui reçoit les fonds. La caisse du site est alimentée.', 'Responsable de base : « Saisir une dépense » : fournisseur, pièce, produits, quantités et prix. Chaque produit entre en stock du site au prix payé ; le total ne peut pas dépasser le reste de la caisse.', 'Quand la caisse est terminée : « Demander la clôture » (justification) puis la Cellule Opération « Valide la clôture » : le reliquat est constaté rendu.', 'Onglet « Suivi par site » : versé, dépensé, solde et coût caisse dans le PRJ du mois.'],
      astuces: ['Seule la Cellule Opération, le DAF ou le Gérant annule une dépense (le stock est repris).', 'Le PDF de la demande porte quatre signatures nominatives (demandeur, Opération, DAF, réceptionnaire des fonds).'],
      captures: [{ fichier: 'pdf-caisse', legende: 'Demande de caisse : quatre signatures et leurs sceaux', login: 'demo.rb1', menu: 'Caisse du site (achats locaux)', clics: ['text=Ouvrir'], pdf: '#cs-pdf', dpi: 90, attente: 1000 },
        { fichier: 'caisse-demandes', legende: 'Caisse du site : demandes d\'alimentation', login: 'demo.rb1', menu: 'Caisse du site', attente: 900 },
        { fichier: 'caisse-detail', legende: 'Suivi d\'une demande : chronologie et dépenses', login: 'demo.rb1', menu: 'Caisse du site', clics: ['[data-open]'], attente: 800 },
        { fichier: 'caisse-suivi', legende: 'Suivi par site', login: 'demo.dop', menu: 'Caisse du site', clics: ['text=Suivi par site'], attente: 800 }] },

    { id: 'incidents', titre: 'Incidents et réclamations', qui: ['Responsable de base', 'Chef', 'Magasinier', 'DOP', 'Superviseur'], menu: 'Qualité et suivi → Incidents et réclamations',
      but: 'Suivre chaque problème jusqu\'à sa résolution : problème → cause → action → responsable → échéance → contrôle.',
      etapes: ['« Déclarer un incident ou une réclamation » : type, gravité, site, catégorie, description, et le déclarant (nom et poste). Pour une réclamation, précisez le client.', 'Ouvrez la fiche → « Ajouter une action corrective » : cause identifiée, action, responsable, échéance. L\'incident passe « Action en cours ».', 'Quand une action est faite, « Marquer faite » (résultat facultatif). Toutes les actions faites → l\'incident passe « À contrôler ».', 'Contrôle par la Cellule Opération, le Superviseur ou le Gérant (le responsable de base ne clôt que les incidents mineurs) : « Contrôler et clore », ou « Renvoyer » avec le motif.', 'Les actions en retard sont signalées en rouge ; la fiche se télécharge en PDF.'],
      astuces: ['Le rapport « Actions correctives (suivi des échéances) » dans Rapports liste toutes les échéances.'],
      captures: [{ fichier: 'incidents', legende: 'Incidents et réclamations', login: 'demo.rb1', menu: 'Incidents et réclamations', attente: 900 },
        { fichier: 'incident-fiche', legende: 'Fiche d\'un incident : cause et actions correctives', login: 'demo.rb1', menu: 'Incidents et réclamations', clics: ['[data-o]'], attente: 800 }] },

    { id: 'signature-electronique', titre: 'Signature électronique', qui: ['Responsable de base', 'Chef', 'Magasinier', 'DOP', 'Gérant'], menu: 'Configuration → Sites et personnel ; fenêtres de signature',
      but: 'Signer un document avec son propre compte : seule la personne choisie peut signer en son nom.',
      etapes: ['Le Gérant lie chaque personne signataire à son compte : Configuration → Sites et personnel → la personne → « Compte de connexion (signature électronique) ». Un compte ne peut être lié qu\'à une personne.', 'Au moment de signer (bon de sortie, sortie de stock, attachement, demande de caisse, incident, rapport quotidien), la fenêtre présélectionne votre nom ; les autres signataires sont grisés.', 'Saisissez le mot de passe de votre compte et validez : votre nom, votre poste, la date et un code de sceau (XXXX-XXXX-XXXX) sont enregistrés et imprimés sur le PDF.', 'Pour la caisse, la personne qui a reçu les fonds les confirme elle-même depuis sa session (bouton « Confirmer la réception des fonds »).', 'Pour contrôler un document : Rapports → « Vérifier une signature électronique », saisissez le code imprimé.'],
      astuces: ['Une personne sans compte apparaît « (sans compte) » et ne peut pas signer : liez-la à un compte.', 'Après 5 mots de passe erronés, la signature est bloquée 15 minutes.', 'Le signataire du client (personne extérieure) reste saisi par nom et poste : il signe sur le formulaire papier.'],
      captures: [{ fichier: 'signature-fenetre', legende: 'Fenêtre de déclaration : le signataire et le mot de passe de son compte', login: 'demo.rb1', menu: 'Incidents et réclamations', clics: ['#ic-new', 'js:document.querySelector("#modal-panel [data-esign]").scrollIntoView()'], attente: 900 },
        { fichier: 'pdf-bon-sortie', legende: 'Bon de sortie signé : signatures nominatives et codes de sceau', login: 'demo.chef1', menu: 'Menus et bons de sortie', pdf: '#pdf-DEJ', dpi: 90, attente: 1500 }] },
    { id: 'pertes', titre: 'Pertes et gaspillage', qui: ['Responsable de base', 'Chef', 'Magasinier', 'DOP', 'DAF (lecture)'], menu: 'Qualité et suivi → Pertes et gaspillage',
      but: 'Déclarer ce qui est jeté ou perdu — produits, mais aussi plats préparés non servis — avec son motif, pour maîtriser le coût matière.',
      etapes: ['« Déclarer une perte » : date, produits, quantités et motif (périmé, détérioré, surproduction, retours assiettes, plat préparé non servi, erreur de préparation, casse, autre — à préciser).', 'Pour un plat préparé mais non servi, choisissez le plat (« PLAT - … ») et saisissez le nombre de portions : la valeur est calculée avec le coût par portion de sa recette.', 'Enregistrez : pour un produit, le stock du site baisse et le coût entre dans la consommation donc dans le PRJ ; pour un plat non servi, les denrées sont déjà comptées (bon de sortie du menu) : rien n\'est compté deux fois, la valeur alimente seulement l\'état du gaspillage.', 'L\'écran montre la valeur perdue, sa part de la consommation, et le détail par motif et par site.'],
      astuces: ['On ne peut pas perdre plus que le stock du site : une erreur se corrige par un inventaire.'],
      captures: [{ fichier: 'pertes', legende: 'Pertes et gaspillage', login: 'demo.dop', menu: 'Pertes et gaspillage', attente: 900 }] },

    { id: 'rapport-quotidien', titre: 'Rapport quotidien de la base', qui: ['Responsable de base', 'DOP', 'Superviseur'], menu: 'Pilotage → Rapport quotidien',
      but: 'Transmettre chaque jour à la Direction le rapport prévu par le manuel de procédures.',
      etapes: ['Ouvrez « Rapport quotidien » : les indicateurs sont calculés (effectif prévu et réel, petit-déjeuner, déjeuner, dîner, repas total, incidents, réclamations, ruptures, état des stocks, pertes, PRJ).', 'Ajoutez le personnel absent, un commentaire et les actions correctives, puis « Enregistrer le brouillon ».', '« Transmettre à la Direction » : choisissez le rédacteur (nom et poste). Les chiffres sont figés ; le rapport se télécharge en PDF.', 'Direction : la bande « Rapports du jour par base » montre quelles bases ont transmis ou non ; « Rouvrir le rapport » renvoie un rapport à sa base.'],
      astuces: ['Les températures ne sont pas encore suivies dans l\'application (prévues plus tard).'],
      captures: [{ fichier: 'rapport-quotidien', legende: 'Rapport quotidien d\'une base', login: 'demo.rb1', menu: 'Rapport quotidien', clics: ['fill:#rj-date={hier}'], attente: 1200, plein: true },
        { fichier: 'rapport-quotidien-direction', legende: 'Vue Direction : quelles bases ont transmis', login: 'demo.dop', menu: 'Rapport quotidien', clics: ['fill:#rj-date={hier}'], attente: 1200 }] },

    { id: 'rapports', titre: 'Rapports : consulter, PDF et Excel', qui: ['Gérant', 'DOP', 'Superviseur', 'DAF', 'Acheteur', 'Responsable de base'], menu: 'Pilotage → Rapports',
      but: 'Retrouver au même endroit tous les états de l\'application.',
      etapes: ['Choisissez un rapport dans la liste (groupés : Exploitation, Qualité et suivi, Attachements et facturation, Stock et achats, Caisse et achats locaux, Finance).', 'Réglez la période, le site et le client (seuls les filtres utiles au rapport apparaissent), puis « Afficher ».', '« Télécharger PDF » pour la mise en page, « Télécharger Excel » pour le listing complet.', 'Cliquez sur une ligne du résultat pour ouvrir le document correspondant (bon de livraison, commande, bon de sortie, attachement, incident, demande de caisse…) avec ses lignes, puis « Télécharger PDF » pour l\'imprimer.'],
      astuces: ['Chaque rapport respecte vos droits : un compte de site ne voit que ses sites, et les montants demandent le droit prix ou finances.'],
      captures: [{ fichier: 'rapports', legende: 'Rapports : choix du rapport et filtres', login: 'demo.dop', menu: 'Rapports', attente: 900 },
        { fichier: 'rapports-resultat', legende: 'Rapport affiché avec ses totaux', login: 'demo.dop', menu: 'Rapports', clics: ['#rp-go'], attente: 1200 },
        { fichier: 'rapports-document', legende: 'Clic sur une ligne : le document et son PDF', login: 'demo.dop', menu: 'Rapports', clics: ['js:document.getElementById("rp-rap").value="menus"; document.getElementById("rp-rap").onchange()', '#rp-go', '#rp-out tr.rp-open'], attente: 1200 }] },

    { id: 'paiements', titre: 'Finances et paiements (DAF)', qui: ['DAF', 'Gérant'], menu: 'Clients et finance → Finances et paiements',
      but: 'Suivre factures, dettes, paiements et engagements ; enregistrer les règlements fournisseurs.',
      etapes: ['La synthèse montre le total à payer, les échéances dépassées et les engagements.', '« Factures et dettes » → « Régler » : date, mode, pièce et montant (un paiement partiel est possible).', '« Reçu PDF » du règlement et export Excel.'],
      astuces: ['Seul le DAF enregistre un paiement ; le Gérant consulte.'],
      captures: [{ fichier: 'paiements', legende: 'Finances et paiements', login: 'demo.daf', menu: 'Finances et paiements', attente: 1000 }] },

    { id: 'previsions', titre: 'Prévisions et écarts', qui: ['Gérant', 'DOP', 'Acheteur', 'Responsable de base'], menu: 'Pilotage → Prévisions et écarts',
      but: 'Anticiper les achats depuis les menus à venir, et comparer le théorique au réel.',
      etapes: ['Onglet « Besoins » : besoin des menus à venir, stock du site, en route, manque ; « Générer la commande du site » crée la commande des produits manquants.', 'Vue « tous les sites » (siège) : reste à acheter après le stock central et les bons en cours ; il alimente « À commander ».', 'Onglet « Écarts » : quantité et valeur théoriques (recettes) contre réelles (sorties), par produit et par menu, avec les motifs.'],
      astuces: ['Le seuil d\'alerte rouge est l\'écart toléré des sorties (5 % par défaut).'],
      captures: [{ fichier: 'previsions', legende: 'Besoins prévisionnels', login: 'demo.dop', menu: 'Prévisions et écarts', attente: 1200 }] },

    { id: 'aide', titre: 'Démarrer en quelques étapes', qui: ['Gérant'], menu: 'Administration → Assistant d\'installation',
      but: 'Mettre l\'application en service, de la première connexion au premier jour d\'exploitation.',
      etapes: ['1. Première connexion : l\'assistant d\'installation s\'ouvre. Renseignez l\'entreprise (nom, logo, adresse, devise), les couleurs et votre premier site avec son client.', '2. Importez vos produits : Catalogue → « Importer Excel » avec votre fichier (« Exporter Excel » donne le modèle).', '3. Créez vos utilisateurs par rôle, rattachez-les à leurs sites et liez le personnel signataire à son compte pour la signature électronique.', '4. Saisissez les tarifs de vente et les effectifs au contrat de chaque site.', '5. Formez les équipes avec ce manuel et faites une sauvegarde avant le premier jour.'],
      astuces: ['La rubrique « Aide et manuel » de l\'application reprend ce manuel, chapitre par chapitre.', 'Pour repartir de zéro à tout moment : Configuration → Base de données → « Réinitialiser tout ».'],
      captures: [{ fichier: 'aide', legende: 'Rubrique Aide et manuel dans l\'application', login: 'demo.rb1', menu: 'Aide et manuel', attente: 800 }] }
  ],
  faq: [
    ['Je ne vois pas un module.', 'Votre profil n\'y a pas droit. Demandez au Gérant d\'ajuster vos droits (Configuration → Utilisateurs et droits).'],
    ['Un montant en argent est masqué.', 'Il faut le droit « Voir les prix d\'achat » (ou « Voir règlements et dettes » pour les dettes).'],
    ['Je ne peux plus modifier un document.', 'Il est signé, validé ou clos. Demandez sa réouverture à la Direction des opérations (attachement jour : service habilité ; mois validé : Gérant).'],
    ['Le stock du site est insuffisant pour une sortie.', 'Réceptionnez d\'abord la livraison, ou corrigez le stock par un inventaire validé.'],
    ['Une erreur de saisie dans une perte ou un achat.', 'Achat : annulation par le Gérant. Perte : inventaire de correction. Dépense de caisse : annulation par Opération, DAF ou Gérant.'],
    ['Mot de passe oublié.', 'Le Gérant le réinitialise (Configuration → Utilisateurs). Pour le compte admin : exécuter « resetAdminPassword » dans l\'éditeur.']
  ],
  glossaire: [
    ['PRJ', 'Prix de revient journalier : consommation valorisée ÷ homme/jour, comparé à l\'objectif du site.'],
    ['Homme/jour', 'Un convive servi un jour (les repas ont des coefficients réglables).'],
    ['Attachement', 'Constat signé des repas servis à un client ; base de la facturation.'],
    ['Bon de sortie', 'Document de sortie de stock d\'un repas, calculé depuis les recettes et signé.'],
    ['Cession', 'Transfert de stock d\'un site à un autre.'],
    ['DOP', 'Directeur / Responsable des Opérations.'],
    ['DAF', 'Directeur administratif et financier (Service Financier).']
  ]
};
