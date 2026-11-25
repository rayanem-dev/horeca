/* Pied de page JawlaDev (brique basdepage de rayanem-dev/lib) : version, copyright, Actualiser. La langue reste gérée par l'interface (menu des langues) ; pas de thème sombre dans cette application. */
    (function () {
      var B = window.BRAND || {}, L = (window.i18n && window.i18n.lang) ? window.i18n.lang() : 'fr';
      BasDePage.monter({
        cible: '#lg-copy', nom: B.produit || '', version: B.version || '', comparer: B.version ? { urlSite: 'version.json' } : null,
        copyright: '© 2026 JawlaDev — Tous droits réservés', copyrightLien: { texte: 'JawlaDev', href: 'https://jawladev.com' },
        actualiser: function () { location.reload(); }, prefs: false, langue: L, cle: 'horeca'
      });
      // Le même pied de page se déplace entre l'écran de connexion et le menu latéral
      window.piedDePage_ = function (connecte) {
        var f = document.querySelector('.bdp-foot'), c = document.getElementById(connecte ? 'side-copy' : 'lg-copy'); if (f && c && f.parentNode !== c) c.appendChild(f);
      };
    })();
