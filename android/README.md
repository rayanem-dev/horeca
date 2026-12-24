# Tamwin (تموين) — application Android (TWA)

L'application Android est un **habillage TWA** (Trusted Web Activity, outil Bubblewrap) de l'application web : elle ouvre `https://horeca.jawladev.com/` en plein écran dans Chrome, sans réécriture. Le même code sert le web et Android (Naïm, boutons flottants, trois langues, mises à jour à chaque publication).

- Identifiant de paquet : `com.jawladev.tamwin` (ne se change plus après publication). Nom affiché : **Tamwin**.
- Rien n'est publié sans l'accord du propriétaire. **Aucune clé dans le dépôt ni dans une conversation.**

## Ce qui est prêt dans le dépôt
| Fichier | Rôle |
|---|---|
| `android/twa-manifest.json` | configuration Bubblewrap (paquet, nom, couleurs, icônes, URL de départ) |
| `php_port/.well-known/assetlinks.json` | lien de confiance application ↔ site : **l'empreinte SHA-256 est vide, à remplir** (voir ci-dessous) |
| `php_port/manifest.json` | nom, icônes 192 / 512 / maskable, couleurs, `start_url`, `scope`, `display: standalone` |
| `.github/workflows/android.yml` | construit le paquet signé (manuel uniquement, avec les secrets du propriétaire) — **non testé** |
| `android/play/` | textes de la fiche Play (FR / EN / AR) |

## Ce que fait le propriétaire (je ne vois jamais ces éléments)
1. Créer le **compte développeur Google Play** (paiement unique) — il n'existe pas encore.
2. Créer lui-même la **clé d'envoi** (keystore) et la garder (hors dépôt). Activer **Play App Signing** : Google signe l'application distribuée.
3. Dans Play Console → *Intégrité de l'application* → *Signature d'application* : copier l'**empreinte SHA-256 du certificat de signature** (valeur publique) et la donner à la session de développement pour `assetlinks.json` (si la clé d'envoi est aussi utilisée pour des essais locaux, ajouter également son empreinte).
4. Créer dans GitHub (Settings → Secrets and variables → Actions) : `ANDROID_KEYSTORE_B64` (keystore en base64), `ANDROID_KEYSTORE_PASSWORD`, `ANDROID_KEY_ALIAS`, `ANDROID_KEY_PASSWORD`.
5. Remplir la fiche Play : **politique de confidentialité** (adresse publique à fournir), sécurité des données, classification, captures (celles du kit commercial), visuel 1024×500, descriptions (`android/play/`).
6. **Accès à l'application pour les examinateurs Google** : saisir dans Play Console (champ « Accès à l'application », jamais dans le dépôt) un compte de démonstration : code entreprise `demo`, identifiant `demo`, mot de passe `demo`.
7. Lancer lui-même le workflow *Android* (Actions → Android → Run workflow, confirmation « OUI »), puis téléverser le `.aab` dans Play Console.

## Différences avec la PWA
- **PDF et Excel** : générés dans la page et téléchargés dans « Téléchargements » ; à tester sur appareil.
- **Signatures** : par mot de passe du compte (pas de dessin) : aucun changement.
- **Impression** : `window.print` n'est pas fiable en TWA ; l'application s'appuie sur les PDF.
- **Caméra** : non utilisée par l'application aujourd'hui (et refusée par l'en-tête Permissions-Policy du site).
- **Envoi de fichiers** (logo, import Excel) : via le sélecteur de fichiers d'Android.
- **Hors ligne** : l'application a besoin du réseau (le service worker ne met rien en cache) ; sans réseau Chrome affiche sa page d'erreur. Une page « hors ligne » pourra être ajoutée plus tard.
- **Langue** : au premier lancement, la langue du téléphone (français, anglais, arabe), sinon français ; le choix de l'utilisateur est ensuite mémorisé.
- **Mises à jour** : l'application web se met à jour seule à chaque publication ; une nouvelle version du paquet n'est nécessaire que pour changer le nom, l'icône ou la configuration.

## Vérifier après chaque changement
- `https://horeca.jawladev.com/.well-known/assetlinks.json` répond 200 en `application/json`, sans redirection, avec l'empreinte renseignée.
- L'outil *Digital Asset Links* de Google valide la relation (sinon l'application affiche une barre d'adresse Chrome).
