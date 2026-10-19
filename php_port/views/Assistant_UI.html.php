<?php http_response_code(404); exit; ?>
<div id="as-root" style="max-width:46rem">
  <div class="mb-5"><h1 class="display text-2xl">Assistant d'installation</h1>
    <p class="hint">Quelques informations de base pour démarrer. Tout est facultatif : passez une étape quand vous voulez, tout se modifie plus tard dans Configuration.</p></div>
  <ol id="as-steps" class="flex flex-wrap gap-2 mb-4" aria-label="Étapes"></ol>
  <div class="panel p-5" id="as-body"></div>
</div>

<script>
(function () {
  const $s = function (id) { return document.getElementById(id); };
  const ETAPES = ['Entreprise', 'Couleurs', 'Premier site', 'Produits et utilisateurs', 'Terminé'];
  const DEVISES = [['DZD', 'Dinar algérien (DA)'], ['MAD', 'Dirham marocain'], ['TND', 'Dinar tunisien'], ['EUR', 'Euro'], ['USD', 'Dollar US']];
  let E = null, n = 0, logoData = '';

  window.moduleInit = async function () { E = await api('assistant.etat'); n = 0; draw(); };

  function dots() {
    $s('as-steps').innerHTML = ETAPES.map(function (t, i) {
      return '<li class="badge" style="' + (i === n ? 'background:var(--accent);color:var(--bark);font-weight:700' : (i < n ? '' : 'opacity:.7')) + '">' + (i + 1) + '. ' + esc(t) + '</li>';
    }).join('');
  }
  const nav = function (suivant, passer) {
    return '<div class="flex flex-wrap items-center justify-between gap-2 mt-5">' + (n > 0 ? '<button class="btn" id="as-prev">Précédent</button>' : '<span></span>') +
      '<span class="flex flex-wrap gap-2">' + (passer ? '<button class="btn" id="as-skip">Passer cette étape</button>' : '') + '<button class="btn btn-primary" id="as-next">' + esc(suivant) + '</button></span></div>';
  };
  function wire(save) {
    if ($s('as-prev')) $s('as-prev').onclick = function () { n--; draw(); };
    if ($s('as-skip')) $s('as-skip').onclick = function () { n++; draw(); };
    if ($s('as-next')) $s('as-next').onclick = function (ev) { uiGuard(ev.target, async function () { if (save) await save(); n++; draw(); }); };
  }

  function draw() {
    dots();
    const body = $s('as-body'), v = function (id) { return $s(id).value; };
    if (n === 0) {
      const e = E.entreprise;
      body.innerHTML = '<h2 class="display text-lg mb-1">Votre entreprise</h2><p class="hint mb-3">Ces informations s\'impriment sur les documents (en-tête et pied de page).</p>' +
        '<div class="grid sm:grid-cols-2 gap-3">' + uiFld('Raison sociale', 'as-nom', e.raison_sociale) + uiFld('Raison sociale en arabe', 'as-nomar', e.raison_sociale_ar, { ph: 'اسم الشركة بالعربية' }) +
        '<div class="sm:col-span-2">' + uiFld('Adresse du siège social', 'as-adr', e.adresse) + '</div>' + uiFld('Téléphone', 'as-tel', e.telephone) + uiFld('E-mail', 'as-mail', e.email) +
        uiFld('RC', 'as-rc', e.rc) + uiFld('Identifiant fiscal (NIF)', 'as-nif', e.identifiant_fiscal) + uiFld('Article d\'imposition', 'as-ai', e.article_imposition) +
        '<div><label class="label" for="as-dev">Devise</label><select class="input" id="as-dev">' + DEVISES.map(function (d) { return '<option value="' + d[0] + '"' + (d[0] === e.devise ? ' selected' : '') + '>' + esc(d[1]) + '</option>'; }).join('') + '</select></div></div>' +
        '<div class="mt-3"><label class="label" for="as-logo">Logo (PNG, JPEG ou WEBP, 300 Ko maximum)</label><input type="file" id="as-logo" accept="image/png,image/jpeg,image/webp"></div>' + nav('Enregistrer et continuer', true);
      $s('as-logo').onchange = function (ev) {
        const f = ev.target.files[0]; logoData = ''; if (!f) return;
        if (f.size > 300 * 1024) { toast('Logo trop lourd : 300 Ko maximum.', 'error'); ev.target.value = ''; return; }
        const rd = new FileReader(); rd.onload = function () { logoData = rd.result; }; rd.readAsDataURL(f);
      };
      wire(async function () {
        if (!v('as-nom').trim() && !v('as-tel') && !v('as-mail') && !logoData) return; // rien saisi : on passe
        await api('config.saveEntreprise', { raison_sociale: v('as-nom').trim() || 'Ma société', raison_sociale_ar: v('as-nomar'), adresse: v('as-adr'), telephone: v('as-tel'), email: v('as-mail'), rc: v('as-rc'), identifiant_fiscal: v('as-nif'), article_imposition: v('as-ai'),
          devise: v('as-dev'), fax: E.entreprise.fax, mobile: E.entreprise.mobile, entete_document: E.entreprise.entete_document });
        if (logoData) { await api('config.saveLogo', { dataUrl: logoData }); APP.ctx.logo = logoData; if (window.BRAND) window.BRAND.logo = logoData; const lg = $s('brand-logo'); lg.src = logoData; lg.classList.remove('hidden'); }
        if (v('as-nom').trim()) { APP.ctx.entreprise.raison_sociale = v('as-nom').trim(); $s('brand-name').textContent = v('as-nom').trim(); if (window.BRAND) window.BRAND.nom = v('as-nom').trim(); }
        APP.ctx.entreprise.devise = v('as-dev'); toast('Entreprise enregistrée.');
      });
    } else if (n === 1) {
      const t = E.theme;
      body.innerHTML = '<h2 class="display text-lg mb-1">Couleurs de l\'application</h2><p class="hint mb-3">Menu, boutons et accent. Vous pouvez les changer plus tard dans Configuration → Apparence.</p>' +
        '<div class="grid sm:grid-cols-3 gap-3">' + [['as-c1', 'Couleur du menu', t.couleur_menu], ['as-c2', 'Couleur des boutons', t.couleur_principale], ['as-c3', 'Couleur d\'accent', t.couleur_accent]].map(function (c) {
          return '<div><label class="label" for="' + c[0] + '">' + c[1] + '</label><input type="color" class="input" style="height:2.6rem;padding:.2rem" id="' + c[0] + '" value="' + esc(c[2]) + '"></div>'; }).join('') + '</div>' + nav('Enregistrer et continuer', true);
      wire(async function () {
        const th = { couleur_menu: v('as-c1'), couleur_principale: v('as-c2'), couleur_accent: v('as-c3') };
        await api('config.saveTheme', th); E.theme = th; try { window.applyTheme(th); } catch (e) {} toast('Couleurs enregistrées.');
      });
    } else if (n === 2) {
      body.innerHTML = '<h2 class="display text-lg mb-1">Votre premier site et son client</h2><p class="hint mb-3">Un site sert toujours au moins un client, avec un effectif prévu au contrat. Renseignez au moins un repas.</p>' +
        (E.nb.sites ? '<p class="mb-3" style="color:#2a8f6f"><b>' + esc(E.nb.sites) + ' site(s) déjà créé(s).</b> Vous pouvez en ajouter un autre ou passer.</p>' : '') +
        '<div class="grid sm:grid-cols-2 gap-3">' + uiFld('Nom du site', 'as-snom', '', { ph: 'Ex. Base de vie Nord' }) + uiFld('Code du site', 'as-scode', '', { ph: 'Ex. NORD' }) +
        '<div class="sm:col-span-2">' + uiFld('Adresse', 'as-sadr', '') + '</div>' + '<div class="sm:col-span-2">' + uiFld('Client servi', 'as-scli', '', { ph: 'Nom du client' }) + '</div></div>' +
        '<p class="label mt-3">Personnes prévues au contrat, par repas</p><div class="grid grid-cols-3 gap-3">' + E.repas.map(function (r) { return uiFld(r.libelle, 'as-e-' + r.code, '', { type: 'number' }); }).join('') + '</div>' + nav('Créer le site et continuer', true);
      wire(async function () {
        if (!v('as-snom').trim() && !v('as-scode').trim() && !v('as-scli').trim()) return;
        const eff = E.repas.map(function (r) { return { client_id: '__new', repas_type: r.code, effectif: v('as-e-' + r.code) }; });
        await api('config.saveSite', { code: v('as-scode'), nom: v('as-snom'), adresse: v('as-sadr'), client_ids: [], nouveau_client: v('as-scli'), effectifs: eff, objectif_prj: '', taux_majoration: '', actif: true });
        E.nb.sites++; toast('Site créé.');
      });
    } else if (n === 3) {
      body.innerHTML = '<h2 class="display text-lg mb-1">Produits et utilisateurs</h2><p class="hint mb-3">Ces deux étapes se font dans leurs écrans habituels.</p>' +
        '<div class="grid gap-3"><div class="panel p-4"><b>Produits</b> (' + esc(E.nb.produits) + ' dans le catalogue)<p class="hint">Importez votre liste depuis un fichier Excel : familles, unités, prix, seuils.</p><button class="btn" id="as-go-cat">Ouvrir le catalogue</button></div>' +
        '<div class="panel p-4"><b>Utilisateurs et droits</b> (' + esc(E.nb.utilisateurs) + ' compte(s))<p class="hint">Créez les comptes par rôle, rattachez-les à leurs sites et liez le personnel signataire à son compte pour la signature électronique.</p><button class="btn" id="as-go-cfg">Ouvrir la configuration</button></div></div>' + nav('Continuer', false);
      $s('as-go-cat').onclick = function () { openModule('CATALOGUE'); }; $s('as-go-cfg').onclick = function () { openModule('CONFIG'); };
      wire(null);
    } else {
      body.innerHTML = '<h2 class="display text-lg mb-1">C\'est prêt</h2><p class="mb-3">L\'installation de base est faite. Vous pouvez à tout moment compléter ou modifier ces informations dans <b>Configuration</b>, ou relancer cet assistant depuis Administration.</p>' +
        '<ul class="mb-3" style="list-style:disc;padding-left:1.2rem"><li>Pour tester avec des données d\'exemple : ouvrez la page install.php de votre serveur (la démonstration se charge et s\'efface depuis cette page).</li><li>Le manuel illustré et l\'aide sont dans « Aide et manuel ».</li></ul>' +
        '<div class="flex justify-between"><button class="btn" id="as-prev">Précédent</button><button class="btn btn-primary" id="as-end">Terminer et ouvrir le tableau de bord</button></div>';
      $s('as-prev').onclick = function () { n--; draw(); };
      $s('as-end').onclick = function (ev) { uiGuard(ev.target, async function () { await api('assistant.terminer'); APP.ctx.assistant = false; openModule('ACCUEIL'); }); };
    }
  }
})();
</script>
