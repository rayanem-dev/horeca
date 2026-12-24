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
      // Thème saisonnier discret (brique lib themedynamique 1.1.0) : « accueil » sur la connexion, « travail » dans l'application connectée
      (function () {
        if (!window.ThemeDynamique) return;
        var mode = null, vl = document.getElementById('view-login');
        function langue() { var l = 'fr'; try { l = localStorage.getItem('horeca_lang') || document.documentElement.lang || 'fr'; } catch (e) {} return String(l).slice(0, 2); }
        function monter() {
          var m = vl && !vl.classList.contains('hidden') ? 'accueil' : 'travail';
          if (m === mode) return; mode = m;
          try { ThemeDynamique.demonter(); } catch (e) {}
          ThemeDynamique.monter({ mode: m, langue: langue(), theme: { a: 'var(--sage)', b: 'var(--saffron)', c: 'var(--accent)' } });
        }
        monter();
        if (vl) new MutationObserver(monter).observe(vl, { attributes: true, attributeFilter: ['class'] });
        document.addEventListener('i18n:lang', function (ev) { try { ThemeDynamique.maj({ langue: ev.detail }); } catch (e) {} });
      })();
      // Assistant Naïm (brique lib naim 1.3.0, https://naim.jawladev.com/) : cherche dans l'aide publiée de CETTE application (naim-kb.json)
      (function () {
        if (!window.Naim) return;
        // Le bas de gauche est pris par le menu latéral sur ordinateur : l'assistant passe à droite (la pastille « Installer » est alors dans le menu)
        var pos = function () { var rtl = document.documentElement.dir === 'rtl'; return (window.innerWidth >= 1024) !== rtl ? 'droite' : 'gauche'; }; // « droite » = côté du contenu, à l'opposé du menu latéral
        try { Naim.monter({ app: 'horeca', nomApp: 'Tamwin', position: pos() }); } catch (e) {}
        window.addEventListener('resize', function () { try { Naim.maj({ position: pos() }); } catch (e) {} });
        document.addEventListener('i18n:lang', function () { setTimeout(function () { try { Naim.maj({ position: pos() }); } catch (e) {} }, 50); });
      })();
      // Pastille « Installer » (brique lib boutoninstaller 1.3.0) : visible tant que l'application n'est pas installée
      (function () {
        if (!window.BoutonInstaller) return;
        var lg = (document.documentElement.lang || 'fr').slice(0, 2);
        try { lg = localStorage.getItem('horeca_lang') || lg; } catch (e) {}
        BoutonInstaller.monter({ cible: '#installer-zone', nom: document.title, icone: 'icon-192.png', serviceWorker: 'sw.js', langue: lg });
        document.addEventListener('i18n:lang', function (ev) { try { BoutonInstaller.maj({ langue: ev.detail }); } catch (e) {} });
        // Emplacement de la pastille : sous le formulaire à la connexion, dans la barre du haut sur petit écran, en bas à droite sur ordinateur (jamais par-dessus le contenu)
        var vl = document.getElementById('view-login');
        function placer() {
          var pill = document.querySelector('#installer-zone .bi-pill, #inst-login .bi-pill, #inst-header .bi-pill'); if (!pill) return;
          var id = vl && !vl.classList.contains('hidden') ? 'inst-login' : (window.innerWidth < 1024 ? 'inst-header' : 'inst-side'), z = document.getElementById(id);
          if (z && pill.parentNode !== z) z.appendChild(pill);
        }
        placer(); window.addEventListener('resize', placer); window.setTimeout(placer, 300);
        if (vl) new MutationObserver(placer).observe(vl, { attributes: true, attributeFilter: ['class'] });
      })();
