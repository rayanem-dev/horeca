/* Pied de page JawlaDev (brique basdepage de rayanem-dev/lib) : version, copyright, Actualiser. La langue reste gérée par l'interface (menu des langues) ; pas de thème sombre dans cette application. */
    (function () {
      var B = window.BRAND || {}, L = (window.i18n && window.i18n.lang) ? window.i18n.lang() : 'fr';
      // Le pied de page est composé de plusieurs morceaux (lien JawlaDev au milieu) : sa ligne de copyright est donc fournie déjà traduite
      var CR = { fr: '© 2026 JawlaDev — Tous droits réservés', en: '© 2026 JawlaDev — All rights reserved', ar: '© 2026 JawlaDev — جميع الحقوق محفوظة' };
      BasDePage.monter({
        cible: '#lg-copy', nom: B.produit || '', version: B.version || '', comparer: B.version ? { urlSite: 'version.json' } : null,
        copyright: CR[L] || CR.fr, copyrightLien: { texte: 'JawlaDev', href: 'https://jawladev.com' },
        actualiser: function () { location.reload(); }, prefs: false, langue: L, cle: 'horeca',
        t: function (x) { try { return window.i18n.t(x); } catch (e) { return x; } }
      });
      document.addEventListener('i18n:lang', function (ev) { try { BasDePage.maj({ copyright: CR[ev.detail] || CR.fr }); window.piedDePage_(!document.getElementById('view-app').classList.contains('hidden')); } catch (e) { /* sans effet */ } });
      // Le même pied de page se déplace entre l'écran de connexion et le menu latéral
      window.piedDePage_ = function (connecte) {
        var f = document.querySelector('.bdp-foot'), c = document.getElementById(connecte ? 'page-foot' : 'lg-copy'); if (f && c && f.parentNode !== c) c.appendChild(f);
      };
    })();
      // Bandeau « Installer l'application » (brique lib boutoninstaller 1.1.1) : visible tant que l'application n'est pas installée
      (function () {
        if (!window.BoutonInstaller) return;
        var lg = (document.documentElement.lang || 'fr').slice(0, 2);
        try { lg = localStorage.getItem('horeca_lang') || lg; } catch (e) {}
        BoutonInstaller.monter({ mode: 'bandeau', nom: document.title, icone: 'icon-192.png', serviceWorker: 'sw.js', langue: lg });
        document.addEventListener('i18n:lang', function (ev) { try { BoutonInstaller.maj({ langue: ev.detail }); } catch (e) {} });
      })();
