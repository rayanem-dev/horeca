# Application installable (PWA)

Ce dossier est un petit site statique (HTML/JS, sans framework) qui ouvre votre application Apps Script en plein écran et propose de l'installer sur l'écran d'accueil.

1. **Adresse de l'application** : dans `config.js`, remplacez `APP_URL` par l'URL « Application Web » du déploiement (elle se termine par `/exec`).
2. **Icônes de votre logo** : Configuration → Entreprise → « Application installable » → *Télécharger les icônes et le manifest*, puis remplacez `icon-192.png`, `icon-512.png` et `manifest.json` de ce dossier. (Ou en ligne de commande : `node outils/pwa_icones.cjs logo.png`.)
3. **Publier en HTTPS** : GitHub Pages → Settings → Pages → Source : branche `main`, dossier `/docs`. `index.html`, `manifest.json`, `sw.js` et les icônes doivent rester au même niveau.
4. **Installer** : Chrome / Edge / Android affichent la bande « Installer » (bouton natif). Sur iPhone et iPad, seul Safari permet l'ajout, sans bouton natif : la bande affiche la marche à suivre (Partager → « Sur l'écran d'accueil »).

Remarques : le service worker (`sw.js`) ne met rien en cache, les données viennent toujours du serveur. L'application Apps Script autorise l'affichage dans un cadre (`ALLOWALL` dans `doGet`). Google peut afficher son propre bandeau « application créée par un utilisateur Google Apps Script » en haut du cadre selon le type de compte.
