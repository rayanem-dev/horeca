# Bascule vers https://tamwin.jawladev.com/

État : **tout est prêt côté code** ; la bascule se fait en une livraison, **le même jour** que la vitrine, la console et Naïm. Rien n'est changé tant que `tamwin.jawladev.com` n'existe pas.

## Ce que fait le propriétaire (hébergeur / DNS / GitHub)
1. **Recommandé (option A) : ajouter `tamwin.jawladev.com` comme domaine alias du MÊME dossier** que `horeca.jawladev.com` (même racine web). Rien à déplacer : `storage/` (sauvegardes chiffrées et sa clé `.cle`, verrou d'installation), la base et `FTP_DIR` restent identiques.
   - Option B (dossier séparé) : il faut d'abord **copier `storage/` de l'ancien dossier vers le nouveau** (sinon les sauvegardes et leur clé de chiffrement restent derrière), puis changer la variable GitHub `FTP_DIR`.
2. GitHub → Settings → Secrets and variables → Actions → **Variables** : créer `APP_HOST` = `tamwin.jawladev.com` (les workflows de publication et de remise à zéro nocturne l'utilisent ; sans elle ils gardent `horeca.jawladev.com`).
3. Certificat HTTPS du nouveau nom (automatique chez la plupart des hébergeurs).

## Ce que fait la session de développement (même jour, après accord de JawlaDev)
1. `bash outils/bascule_tamwin.sh` : remplace l'adresse dans le code (kit, Naïm, Android, documentation) et **active la redirection 301** `horeca.jawladev.com` → `tamwin.jawladev.com` (sauf `jawla-admin/`, `version.json`, `nouveautes.json`, `naim-kb.json`, `.well-known/`, lus par la vitrine pendant la transition).
2. Régénérer le kit (QR codes, supports, manuels, présentations, vidéos) et les captures ; pousser sur `main` (publication automatique).
3. Vérifier : accueil, `version.json`, `naim-kb.json`, `.well-known/assetlinks.json`, connexion `demo`, redirection de l'ancienne adresse.
4. Avec JawlaDev, **le même jour** : changer la clé `app` (`horeca` → `tamwin`) dans la console `jawla-admin`, Naïm (`Naim.monter({app})`, `naim-kb.json` `"appli"`), la vitrine (`#tamwin`). Les noms de fichiers de sauvegarde (`horeca-…sbk`) ne changent pas (compatibilité des sauvegardes existantes).

## Ce qui ne change pas
Le dépôt GitHub (`rayanem-dev/horeca`, renommage au choix du propriétaire : GitHub redirige l'ancien nom, mais secrets et workflows sont à revérifier), la base de données, les comptes et les données des clients.
