/* Service worker minimal, sans cache : il rend l'application installable (Chrome et Edge l'exigent) et laisse tout passer par le réseau.
   Les données restent toujours celles du serveur : rien n'est jamais servi « périmé » depuis un cache. */
self.addEventListener('install', function () { self.skipWaiting(); });
self.addEventListener('activate', function (e) { e.waitUntil(self.clients.claim()); });
self.addEventListener('fetch', function (e) { e.respondWith(fetch(e.request)); });
