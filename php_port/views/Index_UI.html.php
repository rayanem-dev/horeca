<?php http_response_code(404); exit; ?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <base target="_top">
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:wght@500;700&family=Figtree:wght@400;500;600&family=Noto+Sans+Arabic:wght@400;500;700&display=swap" rel="stylesheet">
  <script src="https://cdn.tailwindcss.com"></script>
  <style>
    :root { --ink:#16202b; --bark:#08466f; --bark-2:#1d5d87; --sage:#0a68a8; --sage-d:#08558a; --accent:#6cc1f0; --saffron:#d9911a; --ok:#3d7a4a; --paper:#f2f5f8; --line:#d9e0e7; --muted:#64717f; --danger:#b4432f; }
    /* --bark = menu, --sage = boutons, --accent = repères actifs : ces 3 couleurs se règlent dans Configuration → Apparence.
       --saffron (alerte) et --ok (bon état) gardent un sens fixe. */
    html, body { height: 100%; }
    body { font-family: 'Figtree', system-ui, sans-serif; color: var(--ink); background: var(--paper); font-size: 15px; }
    h1, h2, h3, .display { font-family: 'Bricolage Grotesque', 'Figtree', sans-serif; letter-spacing: -.01em; }
    :focus-visible { outline: 2px solid var(--accent); outline-offset: 2px; }
    .btn { display:inline-flex; align-items:center; justify-content:center; gap:.4rem; padding:.55rem .95rem; border-radius:.5rem; font-weight:600; border:1px solid var(--line); background:#fff; color:var(--ink); cursor:pointer; transition: background .15s; }
    .btn:hover { background:#eef2f6; }
    .btn:disabled { opacity:.5; cursor:not-allowed; }
    .btn-primary { background:var(--sage); border-color:var(--sage); color:#fff; }
    .btn-primary:hover { background:var(--sage-d); }
    .btn-danger { color:var(--danger); border-color:#e4c2ba; }
    .btn-sm { padding:.3rem .6rem; font-size:.85rem; }
    .input { width:100%; padding:.55rem .7rem; border:1px solid var(--line); border-radius:.5rem; background:#fff; }
    .input:disabled { background:#eef2f6; color:var(--muted); }
    .label { display:block; font-size:.85rem; font-weight:600; margin-bottom:.25rem; color:#38423b; }
    .hint { font-size:.8rem; color:var(--muted); margin-top:.2rem; }
    .panel { background:#fff; border:1px solid var(--line); border-radius:.75rem; }
    .nav-item { display:flex; align-items:center; width:100%; text-align:left; padding:.5rem .75rem; border-radius:.4rem; color:#d6e3ee; border-left:3px solid transparent; }
    .nav-item:hover { background:var(--bark-2); color:#fff; }
    .nav-item[aria-current="page"] { background:var(--bark-2); color:#fff; border-left-color:var(--accent); font-weight:600; }
    #install-bar { display:flex; align-items:center; gap:12px; margin:10px 16px 0; padding:10px 14px; border-radius:14px; color:#fff; background:linear-gradient(110deg, var(--bark), var(--sage)); box-shadow:0 2px 10px rgba(0,0,0,.18); }
    #install-bar[hidden] { display:none; }
    #install-ico { border-radius:10px; background:#fff; object-fit:contain; flex:0 0 auto; }
    #install-bar .install-text { flex:1; min-width:0; line-height:1.25; } #install-bar .install-text b { display:block; } #install-bar .install-sub { display:block; font-size:.82rem; opacity:.9; }
    #install-btn { flex:0 0 auto; border:0; border-radius:10px; background:#fff; color:var(--bark); font-weight:700; padding:8px 16px; cursor:pointer; }
    #install-x { flex:0 0 auto; border:0; background:transparent; color:#fff; opacity:.7; font-size:1.3rem; line-height:1; padding:4px 6px; cursor:pointer; } #install-x:hover { opacity:1; }
    #install-btn:focus-visible, #install-x:focus-visible { outline:2px solid var(--accent); outline-offset:2px; }
    @media (max-width: 640px) { #install-bar .install-sub { display:none; } }
    .nav-ghead { display:flex; align-items:center; gap:.4rem; width:100%; text-align:left; padding:.45rem .75rem; margin-top:.15rem; font-size:.74rem; letter-spacing:.04em; text-transform:uppercase; color:#8ea093; border-radius:.4rem; }
    .nav-ghead:hover { background:var(--bark-2); color:#fff; }
    .nav-ghead .nav-chev { margin-left:auto; transition:transform .15s ease; }
    .nav-group:not(.closed) .nav-chev { transform:rotate(90deg); }
    .nav-gbadge[hidden] { display:none; }
    .nav-gbadge { background:var(--accent); color:var(--bark); font-size:.68rem; font-weight:700; line-height:1; border-radius:999px; padding:2px 6px; text-transform:none; letter-spacing:0; }
    .nav-group.closed .nav-item:not(.has-badge) { display:none; }
    .nav-group.closed .nav-item.has-badge { padding-left:1.25rem; }
    html[dir="rtl"] .nav-ghead { text-align:right; } html[dir="rtl"] .nav-ghead .nav-chev { margin-left:0; margin-right:auto; transform:scaleX(-1); } html[dir="rtl"] .nav-group:not(.closed) .nav-chev { transform:scaleX(-1) rotate(90deg); }
    @media (prefers-reduced-motion: reduce) { .nav-ghead .nav-chev { transition:none; } }
    .nav-badge { margin-left:auto; background:var(--accent); color:var(--bark); font-size:.72rem; font-weight:700; line-height:1; border-radius:999px; padding:3px 7px; }
    .tab { padding:.6rem 1rem; border-bottom:2px solid transparent; color:var(--muted); font-weight:600; }
    .tab[aria-selected="true"] { color:var(--ink); border-bottom-color:var(--accent); }
    table.tbl { width:100%; border-collapse:collapse; }
    table.tbl th { text-align:left; font-size:.82rem; color:var(--muted); font-weight:600; padding:.5rem .75rem; border-bottom:1px solid var(--line); }
    table.tbl td { padding:.6rem .75rem; border-bottom:1px solid #edf1f5; vertical-align:middle; }
    .badge { display:inline-block; padding:.1rem .5rem; border-radius:999px; font-size:.78rem; font-weight:600; background:color-mix(in srgb, var(--sage) 14%, white); color:var(--sage-d); }
    .badge-off { background:#f0e3df; color:#8a3a2a; }
    .brand-plate { background:#fff; border-radius:.75rem; padding:.6rem .8rem; display:inline-flex; box-shadow:0 6px 24px rgba(0,0,0,.18); }
    /* Langues : sélecteur (icône globe) et arabe en écriture de droite à gauche */
    .lang-btn { display:inline-flex; align-items:center; gap:.3rem; padding:.3rem .5rem; border-radius:.45rem; border:1px solid currentColor; opacity:.85; cursor:pointer; font-size:.78rem; font-weight:600; line-height:1; }
    .lang-btn:hover { opacity:1; background:rgba(127,127,127,.15); }
    html[dir="rtl"] body, html[dir="rtl"] h1, html[dir="rtl"] h2, html[dir="rtl"] h3, html[dir="rtl"] .display { font-family:'Noto Sans Arabic','Figtree',system-ui,sans-serif; letter-spacing:0; }
    html[dir="rtl"] .nav-item { text-align:right; border-left:0; border-right:3px solid transparent; }
    html[dir="rtl"] .nav-item[aria-current="page"] { border-right-color:var(--accent); }
    html[dir="rtl"] .nav-badge { margin-left:0; margin-right:auto; }
    html[dir="rtl"] table.tbl th { text-align:right; }
    html[dir="rtl"] .text-left { text-align:right; }
    html[dir="rtl"] #toasts { right:auto; left:1rem; }
    @media (prefers-reduced-motion: reduce) { * { transition: none !important; } }
  </style>
  <script>
    /* Identité de l'entreprise (nom, logo, couleurs) fournie par le serveur : disponible dès la page de connexion. */
    window.BRAND = <?!= brand ?>;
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
  </script>
</head>
<body>

  <!-- Écran de connexion -->
  <div id="view-login"><?!= include_('Login_UI') ?></div>

  <!-- Application -->
  <div id="view-app" class="hidden h-full flex">
    <aside id="sidebar" class="hidden lg:flex flex-col w-64 shrink-0 h-full overflow-y-auto" style="background:var(--bark)">
      <div class="px-4 py-5 flex items-center gap-3 border-b" style="border-color:var(--bark-2)">
        <img id="brand-logo" alt="" class="hidden h-10 w-16 shrink-0 rounded object-contain bg-white p-0.5">
        <div class="min-w-0">
          <div id="brand-name" class="display text-white text-lg leading-tight truncate"></div>
          <div id="brand-product" class="text-xs" style="color:#b9cfe0"></div>
        </div>
      </div>
      <nav id="menu" class="flex-1 p-3 space-y-4" aria-label="Modules"></nav>
      <div class="p-3 border-t" style="border-color:var(--bark-2)">
        <div class="flex items-center justify-between gap-2">
          <div id="user-name" class="text-white font-semibold truncate"></div>
          <button type="button" class="lang-btn text-white shrink-0" title="Langue" aria-label="Langue" aria-haspopup="menu"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3c2.6 2.7 3.9 5.7 3.9 9s-1.3 6.3-3.9 9c-2.6-2.7-3.9-5.7-3.9-9S9.4 5.7 12 3z"/></svg><span class="lang-code">FR</span></button>
        </div>
        <div id="user-role" class="text-xs mb-2" style="color:#b9cfe0"></div>
        <button id="btn-logout" class="nav-item">Se déconnecter</button>
        <div id="side-copy" class="text-xs mt-2 px-3" style="color:#b9cfe0" data-notranslate></div>
      </div>
    </aside>
    <div class="flex-1 min-w-0 h-full overflow-y-auto">
      <header class="lg:hidden sticky top-0 z-10 flex items-center gap-3 px-4 py-3 text-white" style="background:var(--bark)">
        <button id="btn-burger" class="btn btn-sm" aria-label="Ouvrir le menu">Menu</button>
        <span id="mobile-title" class="display truncate flex-1"></span>
        <button type="button" class="lang-btn shrink-0" title="Langue" aria-label="Langue" aria-haspopup="menu"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3c2.6 2.7 3.9 5.7 3.9 9s-1.3 6.3-3.9 9c-2.6-2.7-3.9-5.7-3.9-9S9.4 5.7 12 3z"/></svg><span class="lang-code">FR</span></button>
      </header>
      <div id="install-bar" hidden role="region" aria-label="Installer l'application"><img id="install-ico" alt="" width="40" height="40"><div class="install-text"><b>Installer l'application</b><span class="install-sub">Accès direct depuis l'écran d'accueil.</span></div><button type="button" id="install-btn">Installer</button><button type="button" id="install-x" aria-label="Fermer">×</button></div>
      <main id="content" class="p-4 md:p-8 max-w-6xl mx-auto"></main>
    </div>
  </div>

  <!-- Fenêtre modale -->
  <div id="modal" class="hidden fixed inset-0 z-40 flex items-start justify-center overflow-y-auto p-4" style="background:rgba(20,28,22,.55)">
    <div id="modal-panel" class="panel w-full my-8" role="dialog" aria-modal="true" aria-labelledby="modal-title"></div>
  </div>
  <div id="toasts" class="fixed bottom-4 right-4 z-50 space-y-2"></div>

  <script>(function () { var e = document.getElementById('brand-product'); if (e) e.textContent = (window.BRAND || {}).produit || ''; var c = document.getElementById('side-copy'); if (c) c.textContent = (window.BRAND || {}).copyright || ''; })();</script>
  <?!= include_('Client_Core_UI') ?>
  <?!= include_('Export_UI') ?>
  <?!= include_('I18n_UI') ?>
</body>
</html>
