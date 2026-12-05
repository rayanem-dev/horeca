# horeca : consignes pour Claude

Répondre et écrire les commits en français.

## Migration vers jawladev.com : phase commerciale (à faire dans cette session)

**Décisions du propriétaire (novembre 2026).** Tout le code reste sur GitHub, en dépôt **privé** (à la fin de la migration, le propriétaire passe lui-même chaque dépôt de public à privé : ne le fais pas). Plus aucun site n'est servi par GitHub Pages : tout est publié sur l'hébergement **jawladev.com** par FTPS depuis un workflow GitHub Actions, avec des secrets GitHub (Settings → Secrets and variables → Actions). La vitrine commerciale est `https://jawladev.com/` (dépôt `rayanem-dev/JawlaDev`, traité dans une autre session : ne pas y toucher d'ici). Adresse de chaque application : `https://<nom>.jawladev.com/` (un sous-domaine par application).

**Contrat avec la vitrine** (à respecter pour que la vitrine puisse afficher et ouvrir cette appli) :
1. Le site répond en HTTPS sur son adresse `https://<nom>.jawladev.com/`.
2. À la racine du site publié : `version.json` (`{"version":"…"}`, toujours égal à la version courante) et `icon-512.png`.
3. `.htaccess` à la racine : HTTPS obligatoire, `Cache-Control: no-cache` sur `index.html`, `sw.js`, `version.json` et `manifest.json`, et `Access-Control-Allow-Origin: https://jawladev.com` sur `version.json` (sinon la vitrine ne peut pas lire la version). Modèle : `rayanem-dev/lib` → `hebergement/`.
4. **Aucune adresse `github.io` ni `raw.githubusercontent.com`** dans l'application, les e-mails, le kit commercial (manuel, présentation, flyers, QR codes) ni les liens du pied de page (le mot « JawlaDev » du copyright mène à `https://jawladev.com/` : recopier la brique `basdepage` à jour depuis `rayanem-dev/lib`, elle est déjà corrigée).
5. Une **démonstration en un clic** comme Sijil (identifiant `demo`, mot de passe `demo`, données fictives relatives à la date du jour, remise à zéro chaque nuit) et une page publique « essai gratuit » ; aucune donnée réelle dans la démo.
6. Un **parcours de test complet** (tous les écrans de tous les profils, FR / AR / EN, clair / sombre, mobile, zéro erreur JavaScript, zéro appel refusé), à rejouer après chaque correction.
7. Quand tout est vérifié : annoncer au propriétaire « prête pour la vitrine » avec l'adresse, la version et les captures. La vitrine ne bascule une appli en ligne qu'après cette annonce et une vérification de l'adresse.

**Ensuite (affinage)** : traductions (FR / AR / EN complètes, relues), kit commercial à jour (manuel, présentation, e-mails, flyer, dépliant, avec les adresses définitives et le QR code vers l'adresse `.jawladev.com`), kit réseaux sociaux si le propriétaire le demande.

### Spécifique à Horeca
- Pas encore en ligne sur jawladev.com (tuile grisée « Bientôt en ligne » sur la vitrine). Adresse cible : `https://horeca.jawladev.com/`.
- Ce dépôt n'a ni workflow de publication ni `CLAUDE.md` : en créer un (règles de langue, version, traductions, tests) et ajouter un workflow FTPS sur le modèle de `rayanem-dev/lib` → `hebergement/` ; trancher avec le propriétaire entre Apps Script et PHP / MySQL pour la version hébergée (voir Sijil, Pompa et Siraj : serveur `.gs` + port PHP, `deploy-php.yml`).
- Supprimer toute copie de données réelles (clients, sites, prix) ; la démo utilise une société fictive (« Société Démo ») avec identifiant `demo` / `demo`, remise à zéro nocturne.
- Kit commercial existant (`manuel/kit_commercial/`, présentations, vidéo) : à refaire avec l'adresse `https://horeca.jawladev.com/` et à compléter (FR / AR / EN). Supprimer `Emails_de_presentation.md` des textes contenant un nom de client réel.
- Parcours de test complet de tous les rôles (gérant, DOP, coordinateur, acheteur, DAF, responsable de base, chef de cuisine, magasinier), puis annoncer « prête pour la vitrine ».

## Règles permanentes (décidées par le propriétaire, novembre 2026)
- **Tout automatique, sans demander** : exécuter les étapes (corrections, tests, commits, push direct sur `main`, workflows) sans poser de questions de confirmation ; ne s'arrêter que pour ce qui exige une action du propriétaire (secrets GitHub, DNS, hébergeur), et le dire clairement et en peu de mots.
- **Dorénavant, seule la version PHP / MySQL est développée** (pour toutes les applications, sauf Dashboard-Infra-v2 qui reste tel quel). Les fichiers `.gs` restent la source : la version PHP est générée par `NODE_PATH=/tmp/tp/node_modules node outils/php_transpile.cjs` (installer `acorn` dans `/tmp/tp` si absent). Ne plus ajouter d'étapes de déploiement Apps Script.
- **Publication** : `.github/workflows/hebergement.yml` publie `php_port/` par FTPS sur `https://horeca.jawladev.com/` à chaque push sur `main`. Secrets : `FTP_USERNAME`, `FTP_PASSWORD`, `DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASS`, `INSTALL_KEY` (≥ 12 caractères). Variables : `FTP_DIR` (obligatoire, sans valeur par défaut), `DEMO_INSTANCE=1`.
- **Démonstration** : `demo` / `demo` ; `php_port/demo_reset.php` installe puis remet à zéro les données fictives ; appelé après chaque publication et chaque nuit par `.github/workflows/demo-nuit.yml`.
- **En-têtes de sécurité** : `php_port/.htaccess` suit `rayanem-dev/lib` → `hebergement/htaccess.modele` (HSTS, nosniff, X-Frame-Options, Referrer-Policy, Permissions-Policy, fichiers cachés refusés) ; CSP non activée (à tester avec le parcours complet).
- **CSP du serveur (jawladev.com)** : `script-src 'self'` : aucun `<script>` inline, aucun `on…=`, aucune ressource externe (Tailwind et polices sont locaux). Le transpileur extrait les scripts des vues dans `php_port/assets/js/` ; ne jamais écrire de script inline dans une vue ni de `blob:` pour une image. Après tout changement d'interface : `bash outils/php_assets.sh`, `node outils/php_transpile.cjs`, puis `node php_port/tests/csp_check.cjs` (doit afficher « erreurs : 0 »).
- **Multisite (v24.0)** : un client = ses propres tables (`_t_<code>_`) ou sa base ; annuaire et licences dans les tables `_ms_*` de la base principale ; console `php_port/admin.php` (compte suprême distinct, créé avec `INSTALL_KEY`) ; `Store::useTenant()` choisit le client avant tout accès aux données, `api.php` le déduit du code de connexion puis du jeton (`code.jeton`). Lecture seule en période de grâce = garde dans `Store::guard()`. Ne jamais lire ni écrire les tables d'un client depuis la console au-delà des statistiques de licence.
- **Route d'administration** : `php_port/jawla-admin.php` (`/jawla-admin/v1/ping` et `/clients`, lecture seule, signée). Secret `JAWLA_ADMIN_KEY` (GitHub Actions, copié dans `config.php` par le workflow, jamais dans le dépôt). Contrat de réponse figé : ne rien ajouter (ni mot de passe, ni liste d'utilisateurs, ni donnée métier). Test : `ADMINKEY=… node php_port/tests/multisite.cjs`.
- **Version** : une seule source, `APP_VERSION_` dans `Service.gs` (le transpileur écrit `php_port/version.json`) ; la mettre à jour à chaque livraison avec une entrée dans `00_LISEZ-MOI.md`.
- **Pied de page** : `BasDePage_UI.html` est la copie de `rayanem-dev/lib` → `basdepage/basdepage.js` ; à recopier telle quelle quand la brique est mise à jour.
