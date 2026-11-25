/* Identité de l'entreprise (nom, logo, couleurs) fournie par le serveur : disponible dès la page de connexion. */
    
    (function () {
      function hex(c) { return [1, 3, 5].map(function (i) { return parseInt(c.slice(i, i + 2), 16); }); }
      function css(r) { return '#' + r.map(function (v) { return Math.max(0, Math.min(255, Math.round(v))).toString(16).padStart(2, '0'); }).join(''); }
      function mix(a, b, t) { const x = hex(a), y = hex(b); return css(x.map(function (v, i) { return v + (y[i] - v) * t; })); }
      // Applique les 3 couleurs et en dérive les nuances (survol, éléments actifs du menu)
      window.applyTheme = function (t) {
        if (!t) return; const r = document.documentElement.style;
        r.setProperty('--bark', t.couleur_menu); r.setProperty('--bark-2', mix(t.couleur_menu, '#ffffff', .14));
        r.setProperty('--sage', t.couleur_principale); r.setProperty('--sage-d', mix(t.couleur_principale, '#000000', .18));
        r.setProperty('--accent', t.couleur_accent);
      };
      try { window.applyTheme(window.BRAND.theme); } catch (e) {}
    })();
