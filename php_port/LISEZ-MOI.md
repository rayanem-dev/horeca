# Gestion de restauration multi-sites — version PHP / MySQL

Même application que la version Google (mêmes écrans, mêmes rôles, mêmes calculs, mêmes documents PDF/Excel, mêmes langues français / anglais / arabe),
mais hébergée sur **un hébergement web classique (PHP + MySQL)** : aucun compte Google nécessaire.

> Version d'essai : elle reproduit fidèlement la version Google (comparaison réalisée sur 363 réponses de l'application pour 5 rôles, et démonstration complète de 97 étapes sans erreur).

## Ce qu'il faut
- Un hébergement avec **PHP 8.0 ou plus** (extensions `pdo_mysql`, `mbstring`, `json` — présentes par défaut chez les hébergeurs courants) ;
- Une base **MySQL 5.7+ ou MariaDB 10.2+** (vide) avec son utilisateur ;
- Un nom de domaine ou un sous-domaine en **https** (conseillé).

## Installation en 5 minutes
1. Envoyez le contenu de ce dossier sur l'hébergement (FTP ou gestionnaire de fichiers), par exemple dans `public_html/gestion/`.
2. Copiez `config.php.sample` en **`config.php`** et renseignez : serveur MySQL, nom de la base, utilisateur, mot de passe, et une **clé d'installation** longue et secrète de votre choix (`INSTALL_KEY`, 12 caractères minimum : une valeur trop courte est refusée).
3. Ouvrez `https://votre-domaine/gestion/install.php`. Les vérifications doivent toutes être au vert.
4. Saisissez la clé, puis **« 1. Installer »** : les tables sont créées et le compte **admin** est généré. **Notez son mot de passe temporaire** (affiché une seule fois ; à changer à la première connexion).
5. (Facultatif) **« 2. Charger la démonstration »** pour essayer l'application avec des données fictives ; **« Effacer la démonstration »** les retire.
6. Ouvrez `https://votre-domaine/gestion/` et connectez-vous. L'assistant d'installation guide la saisie de l'entreprise, du logo, des couleurs et du premier site.
7. Une fois l'installation faite, `install.php` se **verrouille tout seul** (fichier `storage/installed.lock`). Supprimez-le quand même du serveur.

## Au quotidien
- **Sauvegardes** : Configuration → Base de données → « Sauvegarder maintenant ». Les sauvegardes sont des fichiers compressés dans `storage/backups/` (pensez à les copier régulièrement hors du serveur). « Restaurer » les remet en place.
- **Optimisation, remise à zéro, mot de passe oublié** : mêmes boutons que dans la version Google (Configuration → Base de données ; `install.php` pour le mot de passe du compte admin).
- **Mises à jour** : remplacez les dossiers `runtime/`, `generated/` et `views/` (et `index.php`, `api.php`) par ceux de la nouvelle version ; vos données et `config.php` ne sont pas touchés, les nouvelles colonnes sont ajoutées automatiquement.
- **Installer sur téléphone / ordinateur** : depuis le navigateur (menu → « Ajouter à l'écran d'accueil » ou « Installer l'application »).

## Sécurité
- **Rien du code métier n'est envoyé au navigateur** : la logique (calculs, droits, accès aux données) reste en PHP sur le serveur ; le navigateur ne reçoit que les écrans et les résultats autorisés pour son rôle.
- **Placez le dossier des sauvegardes hors du site** si possible : dans `config.php`, `define('APP_STORAGE', '/chemin/hors/public_html/storage');`.
- Les dossiers `runtime/`, `generated/`, `views/` et `storage/` sont fermés au public par des fichiers `.htaccess` (Apache). Sur **nginx**, ajoutez à la configuration : `location ~ ^/(runtime|generated|views|storage|patches|tests)/ { deny all; }` et `location = /config.php { deny all; }`.
- Mots de passe stockés sous forme chiffrée (HMAC-SHA256 itéré, sel individuel) ; sessions limitées à 6 heures ; blocage 15 minutes après 5 échecs ; droits appliqués côté serveur à chaque appel.
- Utilisez **https** et un mot de passe MySQL fort.

## Contenu du dossier
| Élément | Rôle |
|---|---|
| `index.php`, `api.php` | page de l'application et point d'accès des données |
| `install.php` | installation et maintenance (protégé par `INSTALL_KEY`) |
| `config.php.sample` | modèle de configuration |
| `runtime/`, `generated/`, `views/` | moteur, code métier, écrans |
| `storage/` | sauvegardes et journal (non public) |

Support : Rayane Redha Madani — Rayane M. — 0670779792 — rayanem@gmail.com

## Démonstration en un clic (instance de démonstration uniquement)
Chargez la démonstration depuis `install.php`, puis planifiez chaque nuit : `0 3 * * * php /chemin/vers/gestion/demo_reset.php`.
La page de connexion affiche alors le bouton « Démonstration en un clic » (identifiant `demo`, mot de passe `demo`, droits Gérant, données fictives). Ne jamais le faire sur une installation réelle.

## Multisite (installation hébergée pour plusieurs entreprises)
- `admin.php` : console de l'éditeur (clients, licences, paiements). Première visite : créer le compte suprême avec `INSTALL_KEY`.
- Chaque client reçoit ses propres tables (préfixe `_t_<code>_`) ; une base dédiée est possible (elle doit exister et être accessible avec le même compte MySQL).
- Connexion des utilisateurs : code entreprise + identifiant + mot de passe (ou adresse `https://…/?c=<code>`).
- Route d'administration lecture seule : `/jawla-admin/v1/ping` et `/clients` (secret `JAWLA_ADMIN_KEY`).
