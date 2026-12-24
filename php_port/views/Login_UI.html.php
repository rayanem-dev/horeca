<?php http_response_code(404); exit; ?>
<div class="min-h-screen grid lg:grid-cols-2">
  <section class="hidden lg:flex flex-col justify-between p-12 text-white" style="background:var(--bark)">
    <div>
      <div class="brand-plate"><img id="lg-logo" alt="" style="max-height:8rem;max-width:100%;object-fit:contain"></div>
      <div id="lg-company" class="display text-2xl mt-6 leading-tight"></div>
      <div id="lg-product" class="text-sm mt-1" style="color:#b9cfe0"></div>
      <div id="lg-slogan" class="text-sm mt-1" style="color:#b9cfe0"></div>
    </div>
    <div>
      <h1 class="display text-4xl leading-tight max-w-md">Approvisionnement, stocks et coûts de tous vos sites, au même endroit.</h1>
      <p class="mt-4 max-w-md" style="color:#d0e0ee">Suivez chaque commande jusqu'à l'attachement mensuel, et gardez le prix de revient journalier sous l'objectif.</p>
    </div>
    <div class="text-sm" style="color:#9fbbd2">Accès réservé aux utilisateurs enregistrés.</div>
    <div id="lg-copy" class="text-xs mt-1" style="color:#9fbbd2" data-notranslate></div>
  </section>

  <section class="flex items-center justify-center p-6 relative">
    <button type="button" class="lang-btn" style="position:absolute;top:1rem;inset-inline-end:1rem;color:var(--ink)" title="Langue / Language / اللغة" aria-label="Langue" aria-haspopup="menu"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3c2.6 2.7 3.9 5.7 3.9 9s-1.3 6.3-3.9 9c-2.6-2.7-3.9-5.7-3.9-9S9.4 5.7 12 3z"/></svg><span class="lang-code">FR</span></button>
    <!-- Étape 1 : connexion -->
    <form id="login-form" class="w-full max-w-sm" novalidate>
      <div class="lg:hidden mb-6 text-center">
        <div class="brand-plate" style="box-shadow:0 2px 12px rgba(0,0,0,.12)"><img id="lg-logo-m" alt="" style="max-height:5.5rem;max-width:100%;object-fit:contain"></div>
        <div id="lg-company-m" class="display text-xl mt-3 leading-tight"></div>
        <div id="lg-slogan-m" class="hint mt-1"></div>
      </div>
      <h2 class="display text-2xl mb-1">Connexion</h2>
      <p class="hint mb-6">Saisissez l'identifiant et le mot de passe fournis par le Gérant.</p>
      <div class="mb-4 hidden" id="lg-ent-box">
        <label class="label" for="lg-ent">Code entreprise</label>
        <input id="lg-ent" class="input" autocomplete="organization" autocapitalize="none" spellcheck="false" maxlength="20">
      </div>
      <div class="mb-4">
        <label class="label" for="lg-login">Identifiant</label>
        <input id="lg-login" class="input" autocomplete="username" autocapitalize="none" required>
      </div>
      <div class="mb-2">
        <label class="label" for="lg-pw">Mot de passe</label>
        <input id="lg-pw" type="password" class="input" autocomplete="current-password" required>
      </div>
      <p id="lg-error" class="text-sm min-h-[1.5rem] mb-2" style="color:var(--danger)" role="alert"></p>
      <button id="lg-submit" class="btn btn-primary w-full" type="submit">Se connecter</button>
      <p class="text-sm mt-4 text-center"><a href="https://jawladev.com/#horeca/essai" target="_blank" rel="noopener" style="color:var(--sage-d);text-decoration:underline">Pas encore client ? Essayer gratuitement</a></p>
      <div id="inst-login" class="mt-4 flex justify-center"></div>
    </form>

    <!-- Étape 2 : changement obligatoire du mot de passe temporaire -->
    <form id="pw-form" class="w-full max-w-sm hidden" novalidate>
      <h2 class="display text-2xl mb-1">Choisissez votre mot de passe</h2>
      <p class="hint mb-6">Le mot de passe temporaire ne peut pas être conservé. Choisissez-en un que vous seul connaissez.</p>
      <div class="mb-4">
        <label class="label" for="pw-new">Nouveau mot de passe</label>
        <input id="pw-new" type="password" class="input" autocomplete="new-password" required>
      </div>
      <div class="mb-2">
        <label class="label" for="pw-new2">Confirmer le mot de passe</label>
        <input id="pw-new2" type="password" class="input" autocomplete="new-password" required>
      </div>
      <p id="pw-error" class="text-sm min-h-[1.5rem] mb-2" style="color:var(--danger)" role="alert"></p>
      <button id="pw-submit" class="btn btn-primary w-full" type="submit">Enregistrer et continuer</button>
    </form>
  </section>
</div>

<script src="assets/js/Login_UI.1.js?v=2026.12.24.1"></script>
