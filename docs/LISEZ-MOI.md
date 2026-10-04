# Application installable (PWA)

Ce dossier est un petit site statique (HTML/JS, sans framework) qui ouvre votre application Apps Script en plein écran et propose de l'installer sur l'écran d'accueil.

1. **Adresse de l'application** : dans `config.js`, remplacez `APP_URL` par l'URL « Application Web » du déploiement (elle se termine par `/exec`).
2. **Icônes du logo du client** : `node outils/pwa_icones.cjs logo.png` fabrique `icon-192.png` et `icon-512.png` (logo entier centré, marge de sécurité) ; adaptez `name`, `short_name` et `theme_color` dans `manifest.json`.
3. **Publier en HTTPS** : n'importe quel hébergeur statique (GitHub Pages sur dépôt public ou plan payant, Netlify, Cloudflare Pages, Vercel…) ; pour GitHub Pages : Settings → Pages → branche `main`, dossier `/docs`. `index.html`, `manifest.json`, `sw.js` et les icônes doivent rester au même niveau.
4. **Installer** : Chrome / Edge / Android affichent la bande « Installer » (bouton natif). Sur iPhone et iPad, seul Safari permet l'ajout, sans bouton natif : la bande affiche la marche à suivre (Partager → « Sur l'écran d'accueil »).

Remarques : le service worker (`sw.js`) ne met rien en cache, les données viennent toujours du serveur. L'application Apps Script autorise l'affichage dans un cadre (`ALLOWALL` dans `doGet`). Google peut afficher son propre bandeau « application créée par un utilisateur Google Apps Script » en haut du cadre selon le type de compte.

L'application est ouverte dans le cadre avec `?pwa=1` : elle masque alors sa propre bande « Installer » (celle de `index.html` fait déjà le travail).
