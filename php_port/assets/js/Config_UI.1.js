(function () {
  let D = null, tab = 'entreprise', selSite = null;
  const TABS = [['entreprise', 'Entreprise'], ['sites', 'Sites et personnel'], ['clients', 'Clients'], ['users', 'Utilisateurs et droits'], ['finance', 'Finance'], ['tarifs', 'Tarifs de vente'], ['apparence', 'Apparence'], ['bdd', 'Base de données']];
  const SITE_ROLES = ['INTENDANT', 'CHEF', 'MAGASINIER']; // rôles rattachés à des sites
  const FONCTIONS = ['Intendant 1', 'Intendant 2', 'Chef cuisinier', 'Chef de salle', 'Chef de rang', 'Responsable de site'];
  const panel = function () { return document.getElementById('cfg-panel'); };
  const isOn = function (v) { return v === true || v === 1 || String(v).toLowerCase() === 'true'; };
  const fmtDate = function (iso) { return iso ? new Date(iso).toLocaleString('fr-FR', { dateStyle: 'short', timeStyle: 'short' }) : 'Jamais'; };
  const clientsOf = function (siteId) {
    const nom = {}; (D.clients || []).forEach(function (c) { nom[c.client_id] = c; });
    return (D.siteClients || []).filter(function (l) { return l.site_id === siteId && nom[l.client_id] && isOn(nom[l.client_id].actif); })
      .map(function (l) { return { client_id: l.client_id, nom: nom[l.client_id].nom, principal: isOn(l.principal) }; })
      .sort(function (a, b) { return (b.principal ? 1 : 0) - (a.principal ? 1 : 0); });
  };
  const siteName = function (id) { const s = D.sites.find(function (x) { return x.site_id === id; }); return s ? s.nom : '—'; };

  function fld(label, id, val, o) {
    o = o || {};
    return '<div class="' + (o.cls || '') + '"><label class="label" for="' + id + '">' + esc(label) + '</label>' +
      '<input class="input" id="' + id + '" name="' + id + '" type="' + (o.type || 'text') + '" value="' + esc(val) + '"' +
      (o.type === 'number' ? ' min="0" step="any"' : '') + (o.ph ? ' placeholder="' + esc(o.ph) + '"' : '') + (o.list ? ' list="' + o.list + '"' : '') + (o.req ? ' required' : '') + '>' +
      (o.hint ? '<p class="hint">' + esc(o.hint) + '</p>' : '') + '</div>';
  }
  function chk(id, label, on) {
    return '<label class="flex items-center gap-2"><input type="checkbox" id="' + id + '"' + (on ? ' checked' : '') + '> <span>' + esc(label) + '</span></label>';
  }
  async function guard(btn, fn) {
    if (btn) btn.disabled = true;
    try { await fn(); } catch (e) { toast(e.message, 'error'); } finally { if (btn) btn.disabled = false; }
  }
  async function reload() { D = await api('config.bootstrap'); render(); }

  window.moduleInit = async function () { D = await api('config.bootstrap'); render(); };

  function render() {
    document.getElementById('cfg-tabs').innerHTML = TABS.map(function (t) {
      return '<button class="tab" role="tab" data-tab="' + t[0] + '" aria-selected="' + (tab === t[0]) + '">' + t[1] + '</button>';
    }).join('');
    document.querySelectorAll('#cfg-tabs [data-tab]').forEach(function (b) { b.onclick = function () { tab = b.dataset.tab; render(); }; });
    ({ entreprise: viewEntreprise, sites: viewSites, clients: viewClients, users: viewUsers, finance: viewFinance, tarifs: viewTarifs, apparence: viewApparence, bdd: viewBdd })[tab]();
  }

  // ───────────── Entreprise ─────────────
  function viewEntreprise() {
    const e = D.entreprise;
    panel().innerHTML =
      '<form id="f-ent" class="panel p-6 grid md:grid-cols-2 gap-4" novalidate>' +
        fld('Raison sociale', 'raison_sociale', e.raison_sociale, { req: true }) +
        fld('Raison sociale en arabe', 'raison_sociale_ar', e.raison_sociale_ar, { ph: 'اسم الشركة بالعربية', hint: 'Imprimée sur les attachements bilingues.' }) +
        fld('Adresse du siège social', 'adresse', e.adresse, { cls: 'md:col-span-2' }) +
        fld('Téléphone', 'telephone', e.telephone) + fld('Fax', 'fax', e.fax) +
        fld('Mobile', 'mobile', e.mobile, { hint: 'Plusieurs numéros séparés par un tiret si besoin.' }) +
        fld('E-mail', 'email', e.email, { type: 'email' }) +
        '<div class="md:col-span-2"><p class="label mb-1">Identifiants légaux</p></div>' +
        fld('Registre de Commerce (R.C.)', 'rc', e.rc) +
        fld('Matricule Fiscal (M.F.)', 'identifiant_fiscal', e.identifiant_fiscal) +
        fld('Article d\'Imposition', 'article_imposition', e.article_imposition) +
        fld('Devise', 'devise', e.devise || 'DZD', { hint: 'Affichée à côté des montants.' }) +
        '<div class="md:col-span-2"><label class="label" for="entete_document">En-tête des documents</label>' +
          '<textarea class="input" id="entete_document" rows="3">' + esc(e.entete_document) + '</textarea>' +
          '<p class="hint">Texte imprimé en haut des bons et attachements.</p></div>' +
        '<div class="md:col-span-2 flex justify-end"><button class="btn btn-primary" type="submit">Enregistrer</button></div>' +
      '</form>' +
      '<div class="panel p-6 mt-4 flex flex-wrap items-center gap-5">' +
        '<div class="h-20 w-32 rounded border flex items-center justify-center overflow-hidden bg-white" style="border-color:var(--line)">' +
          '<img src="' + esc(APP.ctx.logo || (window.BRAND && window.BRAND.logo) || '') + '" alt="Logo actuel" class="max-h-full max-w-full">' + '</div>' +
        '<div><label class="label" for="logo-file">Logo de l\'entreprise</label><input id="logo-file" type="file" accept="image/png,image/jpeg,image/webp">' +
          '<p class="hint">PNG, JPEG ou WEBP, 300 Ko maximum. Il s\'affiche sur la page de connexion, dans le menu et sur les documents. Tant qu\'aucun logo n\'est ajouté, le logo par défaut est utilisé.</p></div>' +
      '</div>';

    document.getElementById('f-ent').onsubmit = function (ev) {
      ev.preventDefault();
      const f = ev.target, g = function (n) { return f.elements[n] ? f.elements[n].value : ''; };
      guard(f.querySelector('[type=submit]'), async function () {
        await api('config.saveEntreprise', { raison_sociale: g('raison_sociale'), raison_sociale_ar: g('raison_sociale_ar'), identifiant_fiscal: g('identifiant_fiscal'), adresse: g('adresse'),
          rc: g('rc'), article_imposition: g('article_imposition'), fax: g('fax'), mobile: g('mobile'),
          telephone: g('telephone'), email: g('email'), devise: g('devise'), entete_document: document.getElementById('entete_document').value });
        APP.ctx.entreprise.raison_sociale = g('raison_sociale'); if (window.BRAND) window.BRAND.nom = g('raison_sociale'); document.getElementById('brand-name').textContent = g('raison_sociale');
        toast('Informations de l\'entreprise enregistrées.'); await reload();
      });
    };
    document.getElementById('logo-file').onchange = function (ev) {
      const file = ev.target.files[0]; if (!file) return;
      if (file.size > 300 * 1024) { toast('Logo trop lourd : 300 Ko maximum.', 'error'); ev.target.value = ''; return; }
      const rd = new FileReader();
      rd.onload = function () {
        guard(null, async function () {
          await api('config.saveLogo', { dataUrl: rd.result });
          APP.ctx.logo = rd.result; if (window.BRAND) window.BRAND.logo = rd.result; const lg = document.getElementById('brand-logo'); lg.src = rd.result; lg.classList.remove('hidden');
          toast('Logo enregistré.'); render();
        });
      };
      rd.readAsDataURL(file);
    };
  }

  // ───────────── Tarifs de vente (attachements clients) ─────────────
  function viewTarifs() {
    const dev = esc(D.entreprise.devise === 'DZD' || !D.entreprise.devise ? 'DA' : D.entreprise.devise), cols = [];
    D.sites.filter(function (x) { return isOn(x.actif); }).forEach(function (site) { clientsOf(site.site_id).forEach(function (c) { cols.push({ site: site, client: c }); }); });
    const rowClient = function (t) { return t.client_id || ((clientsOf(t.site_id)[0] || {}).client_id) || ''; };
    const prix = function (col, code) { const t = (D.tarifs || []).find(function (x) { return x.site_id === col.site.site_id && rowClient(x) === col.client.client_id && x.repas_type === code; }); return t ? t.prix_vente : ''; };
    panel().innerHTML = '<form id="f-tar" class="panel p-6" novalidate><h2 class="display text-lg mb-1">Prix de vente par repas, par site et par client</h2>' +
      '<p class="hint mb-4">Prix unitaire facturé au client (' + dev + '). Ils servent à calculer le chiffre d\'affaires et le ratio coût matière / chiffre d\'affaires. Le prix est figé à la signature de chaque attachement journalier ; changer un tarif ne modifie pas les jours déjà signés. Une case vide signifie « pas de prix ».</p>' +
      (cols.length ? '<div class="overflow-x-auto"><table class="tbl"><thead><tr><th>Désignation</th>' + cols.map(function (c) { return '<th>' + esc(c.site.nom) + '<div class="hint" style="font-weight:400">' + esc(c.client.nom) + '</div></th>'; }).join('') + '</tr></thead><tbody>' +
        (D.designations || []).map(function (d) {
          return '<tr><td>' + esc(d.fr) + '</td>' + cols.map(function (c) {
            return '<td style="min-width:8rem"><input class="input" type="number" min="0" step="any" data-s="' + esc(c.site.site_id) + '" data-k="' + esc(c.client.client_id) + '" data-c="' + esc(d.code) + '" value="' + esc(prix(c, d.code)) + '" aria-label="' + esc(d.fr + ' — ' + c.site.nom + ' — ' + c.client.nom) + '"></td>';
          }).join('') + '</tr>';
        }).join('') + '</tbody></table></div>' : '<p class="hint">Créez d\'abord un site avec au moins un client.</p>') +
      '<div class="flex justify-end mt-5"><button class="btn btn-primary" type="submit">Enregistrer les tarifs</button></div></form>';
    document.getElementById('f-tar').onsubmit = function (ev) {
      ev.preventDefault();
      const items = Array.prototype.map.call(document.querySelectorAll('#f-tar input[data-s]'), function (i) { return { site_id: i.dataset.s, client_id: i.dataset.k, repas_type: i.dataset.c, prix_vente: i.value }; });
      guard(ev.target.querySelector('[type=submit]'), async function () { await api('config.saveTarifs', { items: items }); toast('Tarifs enregistrés.'); await reload(); });
    };
  }

  // ───────────── Apparence (couleurs de l'application) ─────────────
  const THEMES = [
    ['Bleu (thème historique)', { couleur_menu: '#08466f', couleur_principale: '#0a68a8', couleur_accent: '#6cc1f0' }],
    ['Vert forêt', { couleur_menu: '#1f2a22', couleur_principale: '#4f6f52', couleur_accent: '#d9911a' }],
    ['Anthracite et bleu', { couleur_menu: '#23272f', couleur_principale: '#2b6cb0', couleur_accent: '#f2b84b' }],
    ['Bordeaux', { couleur_menu: '#4a1c24', couleur_principale: '#8e2c3b', couleur_accent: '#e8b04a' }]
  ];
  const CHAMPS = [['couleur_menu', 'Menu et bandeaux', 'Fond du menu de gauche et de la page de connexion.'], ['couleur_principale', 'Boutons et liens', 'Boutons principaux, éléments actifs.'], ['couleur_accent', 'Accent', 'Repère de la page ouverte, pastilles de notification.']];
  function viewApparence() {
    const saved = (window.BRAND && window.BRAND.theme) || THEMES[0][1];
    let cur = Object.assign({}, saved);
    panel().innerHTML =
      '<div class="panel p-6 mb-4"><h2 class="display text-lg mb-1">Thème de l\'application</h2>' +
        '<p class="hint mb-4">Par défaut, l\'application reprend les couleurs du logo par défaut. Choisissez un thème prêt à l\'emploi ou réglez chaque couleur. L\'aperçu est immédiat ; rien n\'est changé pour les autres utilisateurs avant d\'enregistrer.</p>' +
        '<div class="flex flex-wrap gap-3 mb-5" id="th-presets">' +
          THEMES.map(function (t, i) {
            return '<button type="button" class="btn" data-preset="' + i + '" style="gap:.6rem"><span style="display:inline-flex"><i style="width:1rem;height:1rem;border-radius:3px 0 0 3px;background:' + t[1].couleur_menu + '"></i><i style="width:1rem;height:1rem;background:' + t[1].couleur_principale + '"></i><i style="width:1rem;height:1rem;border-radius:0 3px 3px 0;background:' + t[1].couleur_accent + '"></i></span>' + esc(t[0]) + '</button>';
          }).join('') + '</div>' +
        '<div class="grid md:grid-cols-3 gap-4">' +
          CHAMPS.map(function (c) {
            return '<div><label class="label" for="th-' + c[0] + '">' + c[1] + '</label><div class="flex items-center gap-2"><input type="color" id="th-' + c[0] + '" data-k="' + c[0] + '" style="width:3rem;height:2.4rem;padding:0;border:1px solid var(--line);border-radius:.4rem;background:#fff;cursor:pointer">' +
              '<code class="text-sm" id="th-v-' + c[0] + '"></code></div><p class="hint">' + c[2] + '</p></div>';
          }).join('') + '</div>' +
        '<div class="mt-5 flex flex-wrap items-center gap-3"><span class="hint" style="margin:0">Aperçu :</span><button type="button" class="btn btn-primary btn-sm" tabindex="-1">Bouton principal</button><span class="badge">Étiquette</span>' +
          '<span class="nav-badge" style="margin-left:0">3</span></div>' +
        '<div class="flex flex-wrap justify-end gap-3 mt-6"><button type="button" class="btn" id="th-cancel">Annuler les changements</button><button type="button" class="btn btn-primary" id="th-save">Enregistrer le thème</button></div>' +
      '</div>';
    const sync = function () {
      CHAMPS.forEach(function (c) { document.getElementById('th-' + c[0]).value = cur[c[0]]; document.getElementById('th-v-' + c[0]).textContent = cur[c[0]]; });
      window.applyTheme(cur);
    };
    panel().querySelectorAll('[data-preset]').forEach(function (b) { b.onclick = function () { cur = Object.assign({}, THEMES[Number(b.dataset.preset)][1]); sync(); }; });
    panel().querySelectorAll('input[data-k]').forEach(function (i) { i.oninput = function () { cur[i.dataset.k] = i.value; sync(); }; });
    document.getElementById('th-cancel').onclick = function () { cur = Object.assign({}, saved); sync(); };
    document.getElementById('th-save').onclick = function () {
      guard(document.getElementById('th-save'), async function () {
        const t = await api('config.saveTheme', cur);
        window.BRAND.theme = t; window.applyTheme(t);
        toast('Thème enregistré. Les autres utilisateurs le verront à leur prochaine connexion.'); render();
      });
    };
    sync();
  }

  // ───────────── Clients ─────────────
  function viewClients() {
    const cl = D.clients || [], sitesOf = function (id) { return D.sites.filter(function (x) { return clientsOf(x.site_id).some(function (c) { return c.client_id === id; }); }).map(function (x) { return x.nom; }).join(', '); };
    panel().innerHTML = '<div class="flex items-center justify-between mb-3"><div><h2 class="display text-lg">Clients</h2><p class="hint">Chaque site sert au moins un client. Rattachez les clients aux sites dans « Sites et personnel ».</p></div><button class="btn btn-primary" id="cl-new">Nouveau client</button></div>' +
      '<div class="panel overflow-x-auto"><table class="tbl"><thead><tr><th>Client</th><th>Contact</th><th>Téléphone</th><th>Sites servis</th><th></th></tr></thead><tbody>' +
      (cl.length ? cl.map(function (c) {
        return '<tr><td class="font-semibold">' + esc(c.nom) + (isOn(c.actif) ? '' : ' <span class="badge badge-off">Inactif</span>') + '</td><td>' + esc(c.contact) + '</td><td>' + esc(c.telephone) + '</td><td>' + esc(sitesOf(c.client_id) || '—') + '</td><td class="text-right"><button class="btn btn-sm" data-cl="' + esc(c.client_id) + '">Modifier</button></td></tr>';
      }).join('') : '<tr><td colspan="5" class="text-center py-8 hint">Aucun client. Ajoutez-en un ici ou depuis la fiche d\'un site.</td></tr>') + '</tbody></table></div>';
    document.getElementById('cl-new').onclick = function () { clientModal(null); };
    document.querySelectorAll('[data-cl]').forEach(function (b) { b.onclick = function () { clientModal(cl.find(function (c) { return c.client_id === b.dataset.cl; })); }; });
  }
  function clientModal(c) {
    const isNew = !c; c = c || { actif: true };
    const p = openModal({ title: isNew ? 'Nouveau client' : 'Modifier le client',
      body: '<form class="grid gap-4 py-2" novalidate>' + fld('Nom du client', 'c_nom', c.nom, { req: true }) + fld('Contact', 'c_contact', c.contact) + fld('Téléphone', 'c_tel', c.telephone) + fld('Adresse', 'c_adr', c.adresse) + chk('c_actif', 'Client actif', isOn(c.actif)) + '</form>',
      footer: '<button class="btn" data-close2>Annuler</button><button class="btn btn-primary" id="c-save">Enregistrer</button>' });
    p.querySelector('[data-close2]').onclick = closeModal;
    p.querySelector('#c-save').onclick = function (ev) {
      guard(ev.target, async function () {
        const v = function (id) { return p.querySelector('#' + id).value; };
        await api('config.saveClient', { client_id: c.client_id, nom: v('c_nom'), contact: v('c_contact'), telephone: v('c_tel'), adresse: v('c_adr'), actif: p.querySelector('#c_actif').checked });
        closeModal(); toast('Client enregistré.'); await reload();
      });
    };
  }

  // ───────────── Sites et personnel ─────────────
  function viewSites() {
    if (!selSite || !D.sites.some(function (s) { return s.site_id === selSite; })) selSite = D.sites.length ? D.sites[0].site_id : null;
    const list = D.sites.length ? D.sites.map(function (s) {
      return '<button data-site="' + esc(s.site_id) + '" class="w-full text-left px-3 py-2 rounded border mb-2 ' + (s.site_id === selSite ? 'border-[color:var(--saffron)] bg-white' : 'bg-white/60') + '" style="border-color:' + (s.site_id === selSite ? 'var(--saffron)' : 'var(--line)') + '">' +
        '<span class="font-semibold">' + esc(s.nom) + '</span> <span class="hint">' + esc(s.code) + '</span>' + (isOn(s.actif) ? '' : ' <span class="badge badge-off">Inactif</span>') + (clientsOf(s.site_id).length ? '' : ' <span class="badge badge-off">Sans client</span>') + '</button>';
    }).join('') : '<p class="hint py-2">Aucun site. Créez le premier pour commencer.</p>';

    panel().innerHTML = '<div class="grid lg:grid-cols-3 gap-6"><div>' +
      '<div class="flex items-center justify-between mb-3"><h2 class="display text-lg">Sites</h2><button class="btn btn-sm btn-primary" id="site-new">Nouveau site</button></div>' + list + '</div>' +
      '<div class="lg:col-span-2" id="site-detail"></div></div>';
    document.getElementById('site-new').onclick = function () { siteModal(null); };
    document.querySelectorAll('[data-site]').forEach(function (b) { b.onclick = function () { selSite = b.dataset.site; viewSites(); }; });
    if (selSite) siteDetail();
  }

  function siteDetail() {
    const s = D.sites.find(function (x) { return x.site_id === selSite; });
    const staff = D.personnel.filter(function (p) { return p.site_id === selSite; });
    document.getElementById('site-detail').innerHTML =
      '<div class="panel p-5 mb-4"><div class="flex items-start justify-between gap-3"><div><h2 class="display text-lg">' + esc(s.nom) + '</h2>' +
        '<p class="hint">' + esc(s.adresse || 'Adresse non renseignée') + (clientsOf(s.site_id).length ? ' · Client(s) : ' + esc(clientsOf(s.site_id).map(function (c) { return c.nom; }).join(' / ')) : ' · <b style="color:var(--danger)">Aucun client : à renseigner</b>') + '</p></div>' +
        '<button class="btn btn-sm" id="site-edit">Modifier</button></div>' +
        '<dl class="grid grid-cols-2 gap-3 mt-4 text-sm"><div><dt class="hint">Objectif PRJ</dt><dd class="font-semibold">' + (s.objectif_prj === '' ? 'Valeur par défaut' : esc(s.objectif_prj) + ' ' + esc(D.entreprise.devise || '')) + '</dd></div>' +
        '<div><dt class="hint">Majoration Magasin Central</dt><dd class="font-semibold">' + (s.taux_majoration === '' ? 'Taux par défaut' : esc(s.taux_majoration) + ' %') + '</dd></div></dl></div>' +
      effectifsPanel(s) + '<div class="panel p-5"><div class="flex items-center justify-between mb-3"><h3 class="display text-lg">Personnel clé et signataires</h3><button class="btn btn-sm btn-primary" id="per-new">Ajouter une personne</button></div>' +
      (staff.length ? '<table class="tbl"><thead><tr><th>Nom</th><th>Fonction</th><th>Signataire</th><th>Compte</th><th></th></tr></thead><tbody>' +
        staff.map(function (p) {
          return '<tr><td>' + esc((p.prenom + ' ' + p.nom).trim()) + (isOn(p.actif) ? '' : ' <span class="badge badge-off">Inactif</span>') + '</td><td>' + esc(p.fonction) + '</td><td>' + (isOn(p.est_signataire) ? 'Oui' : 'Non') + '</td><td>' + (p.user_id ? esc(((D.users.find(function (u) { return u.user_id === p.user_id; }) || {}).login) || '—') : '<span class="hint">aucun</span>') + '</td>' +
            '<td class="text-right whitespace-nowrap"><button class="btn btn-sm" data-pe="' + esc(p.personnel_id) + '">Modifier</button> <button class="btn btn-sm btn-danger" data-pd="' + esc(p.personnel_id) + '">Supprimer</button></td></tr>';
        }).join('') + '</tbody></table>' : '<p class="hint py-2">Aucune personne enregistrée pour ce site. Ajoutez l\'intendant et les chefs qui signent les bons.</p>') + '</div>';
    document.getElementById('site-edit').onclick = function () { siteModal(s); };
    wireEffectifs(s);
    document.getElementById('per-new').onclick = function () { persModal(null); };
    document.querySelectorAll('[data-pe]').forEach(function (b) { b.onclick = function () { persModal(D.personnel.find(function (p) { return p.personnel_id === b.dataset.pe; })); }; });
    document.querySelectorAll('[data-pd]').forEach(function (b) {
      b.onclick = async function () {
        if (!(await ask('Supprimer cette personne de la liste des signataires ?', 'Supprimer'))) return;
        guard(b, async function () { await api('config.deletePersonnel', { personnel_id: b.dataset.pd }); toast('Personne supprimée.'); await reload(); });
      };
    });
  }

  // Grille « personnes prévues au contrat » d'un client : un nombre par repas, visible dès que le client est coché
  function contratBox(key, s, on) {
    const val = function (code) { const x = (D.effectifsContrat || []).find(function (e) { return e.site_id === s.site_id && e.client_id === key && e.repas_type === code; }); return x ? x.effectif : ''; };
    return '<div class="cli-eff mt-2 mb-3 p-3 rounded" data-eff-for="' + esc(key) + '" style="background:#f2f5f8;' + (on ? '' : 'display:none') + '"><p class="label" style="margin-bottom:.4rem">Nombre de personnes prévu au contrat (par repas)</p>' +
      '<div class="grid grid-cols-2 sm:grid-cols-3 gap-2">' + (D.repas || []).map(function (rp) {
        return '<label class="text-xs">' + esc(rp.libelle) + '<input class="input" type="number" min="0" step="1" data-ce="' + esc(key) + '" data-cr="' + esc(rp.code) + '" value="' + esc(val(rp.code)) + '"></label>';
      }).join('') + '</div><p class="hint">Extrait du contrat. Il pré-remplit les effectifs prévus, la préparation des menus, les commandes et l\'attachement ; il reste modifiable au jour le jour.</p></div>';
  }

  // Clients servis : au moins un par site (un site ne se crée pas sans client) ; le principal apparaît en premier sur les documents
  function clientsField(s) {
    const cur = s.site_id ? clientsOf(s.site_id) : [], sel = {}; cur.forEach(function (c) { sel[c.client_id] = c; });
    const actifs = (D.clients || []).filter(function (c) { return isOn(c.actif); }), pri = (cur.find(function (c) { return c.principal; }) || {}).client_id || '';
    return '<div><p class="label">Clients servis (au moins un, obligatoire)</p>' +
      (actifs.length ? '<div class="mb-2">' + actifs.map(function (c) {
        return '<div><div class="flex items-center gap-3"><label class="flex items-center gap-2 flex-1"><input type="checkbox" name="s_cli" value="' + esc(c.client_id) + '"' + (sel[c.client_id] ? ' checked' : '') + '> <span>' + esc(c.nom) + '</span></label>' +
          '<label class="flex items-center gap-1 hint" style="margin:0"><input type="radio" name="s_pri" value="' + esc(c.client_id) + '"' + (c.client_id === pri ? ' checked' : '') + '> principal</label></div>' +
          contratBox(c.client_id, s, !!sel[c.client_id]) + '</div>';
      }).join('') + '</div>' : '<p class="hint mb-2">Aucun client enregistré : saisissez le premier ci-dessous.</p>') +
      fld('Nouveau client', 's_newcli', '', { ph: 'Nom du client à ajouter et à rattacher à ce site' }) + contratBox('__new', s, false) +
      '<p class="hint">Le client principal figure en premier sur les documents du site. Chaque client a son propre attachement et son propre effectif contractuel.</p></div>';
  }

  // Effectif prévu par défaut : par client et par repas, il pré-remplit les prévus de chaque journée (modifiables au jour le jour)
  function effectifsPanel(s) {
    const cl = clientsOf(s.site_id); if (!cl.length) return '';
    const val = function (cid, code) { const x = (D.effectifsContrat || []).find(function (e) { return e.site_id === s.site_id && e.client_id === cid && e.repas_type === code; }); return x ? x.effectif : ''; };
    return '<div class="panel p-5 mb-4"><h3 class="display text-lg mb-1">Effectifs prévus par défaut</h3><p class="hint mb-3">Nombre de personnes attendues par repas. Ils pré-remplissent les « prévus » de chaque journée, puis les préparés et l\'attachement ; ils restent modifiables au jour le jour.</p>' +
      '<div class="overflow-x-auto"><table class="tbl"><thead><tr><th>Repas</th>' + cl.map(function (c) { return '<th>' + esc(c.nom) + '</th>'; }).join('') + '</tr></thead><tbody>' +
      (D.repas || []).map(function (rp) { return '<tr><td>' + esc(rp.libelle) + '</td>' + cl.map(function (c) { return '<td style="min-width:7rem"><input class="input" type="number" min="0" step="1" data-ec="' + esc(c.client_id) + '" data-er="' + esc(rp.code) + '" value="' + esc(val(c.client_id, rp.code)) + '" aria-label="' + esc(rp.libelle + ' — ' + c.nom) + '"></td>'; }).join('') + '</tr>'; }).join('') +
      '</tbody></table></div><div class="flex justify-end mt-3"><button class="btn btn-sm btn-primary" id="ec-save">Enregistrer les effectifs par défaut</button></div></div>';
  }
  function wireEffectifs(s) {
    const b = document.getElementById('ec-save'); if (!b) return;
    b.onclick = function () {
      const items = Array.prototype.map.call(document.querySelectorAll('#site-detail input[data-ec]'), function (i) { return { client_id: i.dataset.ec, repas_type: i.dataset.er, effectif: i.value }; });
      guard(b, async function () { await api('config.saveEffectifsContrat', { site_id: s.site_id, items: items }); toast('Effectifs par défaut enregistrés.'); await reload(); });
    };
  }

  function siteModal(s) {
    const isNew = !s; s = s || { actif: true };
    const p = openModal({ title: isNew ? 'Nouveau site' : 'Modifier le site',
      body: '<form id="f-site" class="grid gap-4 py-2" novalidate>' + fld('Code du site', 's_code', s.code, { req: true, hint: 'Court et unique, par exemple ALP.' }) + fld('Nom du site', 's_nom', s.nom, { req: true }) +
        fld('Adresse', 's_adresse', s.adresse) + clientsField(s) +
        '<div class="grid grid-cols-2 gap-4">' + fld('Objectif PRJ max', 's_prj', s.objectif_prj, { type: 'number', hint: 'Par homme/jour. Vide = valeur par défaut.' }) +
        fld('Majoration (%)', 's_maj', s.taux_majoration, { type: 'number', hint: 'Vide = taux par défaut.' }) + '</div>' +
        chk('s_actif', 'Site actif', isOn(s.actif)) + '</form>',
      footer: '<button class="btn" data-close2>Annuler</button><button class="btn btn-primary" id="s-save">Enregistrer</button>' });
    p.querySelector('[data-close2]').onclick = closeModal;
    const showEff = function () {
      p.querySelectorAll('input[name=s_cli]').forEach(function (i) { const b = p.querySelector('[data-eff-for="' + i.value + '"]'); if (b) b.style.display = i.checked ? '' : 'none'; });
      const nb = p.querySelector('[data-eff-for="__new"]'); if (nb) nb.style.display = p.querySelector('#s_newcli').value.trim() ? '' : 'none';
    };
    p.querySelectorAll('input[name=s_cli]').forEach(function (i) { i.onchange = showEff; });
    p.querySelector('#s_newcli').oninput = showEff; showEff();
    p.querySelector('#s-save').onclick = function (ev) {
      guard(ev.target, async function () {
        const v = function (id) { return p.querySelector('#' + id).value; };
        const coches = Array.prototype.filter.call(p.querySelectorAll('input[name=s_cli]'), function (i) { return i.checked; }).map(function (i) { return i.value; });
        if (!coches.length && !v('s_newcli').trim()) throw new Error('Un site doit avoir au moins un client : cochez-en un ou saisissez un nouveau client.');
        const cles = coches.concat(v('s_newcli').trim() ? ['__new'] : []);
        const effectifs = Array.prototype.filter.call(p.querySelectorAll('input[data-ce]'), function (i) { return cles.indexOf(i.dataset.ce) >= 0; }).map(function (i) { return { client_id: i.dataset.ce, repas_type: i.dataset.cr, effectif: i.value }; });
        selSite = await api('config.saveSite', { site_id: s.site_id, code: v('s_code'), nom: v('s_nom'), adresse: v('s_adresse'), client_ids: Array.prototype.filter.call(p.querySelectorAll('input[name=s_cli]'), function (i) { return i.checked; }).map(function (i) { return i.value; }), principal_id: (p.querySelector('input[name=s_pri]:checked') || {}).value || '', nouveau_client: v('s_newcli'), effectifs: effectifs,
          objectif_prj: v('s_prj'), taux_majoration: v('s_maj'), actif: p.querySelector('#s_actif').checked });
        closeModal(); toast('Site enregistré.'); await reload();
      });
    };
  }

  function persModal(x) {
    const isNew = !x; x = x || { est_signataire: true, actif: true };
    const p = openModal({ title: isNew ? 'Ajouter une personne' : 'Modifier la personne',
      body: '<datalist id="dl-fonctions">' + FONCTIONS.map(function (f) { return '<option value="' + esc(f) + '">'; }).join('') + '</datalist>' +
        '<form class="grid gap-4 py-2" novalidate><div class="grid grid-cols-2 gap-4">' + fld('Nom', 'p_nom', x.nom, { req: true }) + fld('Prénom', 'p_prenom', x.prenom) + '</div>' +
        fld('Fonction', 'p_fonction', x.fonction, { req: true, list: 'dl-fonctions', hint: 'Choisissez dans la liste ou saisissez une autre fonction.' }) +
        '<div><label class="label" for="p_user">Compte de connexion (signature électronique)</label><select class="input" id="p_user"><option value="">— aucun compte : ne peut pas signer électroniquement —</option>' + D.users.filter(function (u) { return isOn(u.actif); }).map(function (u) { return '<option value="' + esc(u.user_id) + '"' + (u.user_id === x.user_id ? ' selected' : '') + '>' + esc((u.prenom + ' ' + u.nom).trim()) + ' (' + esc(u.login) + ')</option>'; }).join('') + '</select><p class="hint mt-1">Seule cette personne pourra signer en son nom, avec son propre compte et son mot de passe.</p></div>' + chk('p_sign', 'Signe les bons (sorties, réceptions, attachements)', isOn(x.est_signataire)) + chk('p_actif', 'Actif', isOn(x.actif)) + '</form>',
      footer: '<button class="btn" data-close2>Annuler</button><button class="btn btn-primary" id="p-save">Enregistrer</button>' });
    p.querySelector('[data-close2]').onclick = closeModal;
    p.querySelector('#p-save').onclick = function (ev) {
      guard(ev.target, async function () {
        const v = function (id) { return p.querySelector('#' + id).value; };
        await api('config.savePersonnel', { personnel_id: x.personnel_id, site_id: selSite, nom: v('p_nom'), prenom: v('p_prenom'), fonction: v('p_fonction'),
          est_signataire: p.querySelector('#p_sign').checked, actif: p.querySelector('#p_actif').checked, user_id: p.querySelector('#p_user').value });
        closeModal(); toast('Personne enregistrée.'); await reload();
      });
    };
  }

  // ───────────── Utilisateurs et droits ─────────────
  function viewUsers() {
    const rows = D.users.map(function (u) {
      const sites = SITE_ROLES.indexOf(u.role) >= 0 ? D.userSites.filter(function (x) { return x.user_id === u.user_id; }).map(function (x) { return siteName(x.site_id); }).join(', ') || '—' : 'Tous';
      return '<tr><td><span class="font-semibold">' + esc((u.prenom + ' ' + u.nom).trim()) + '</span><br><span class="hint">' + esc(u.login) + '</span></td><td>' + esc(D.roles[u.role] || u.role) + '</td><td>' + esc(sites) + '</td>' +
        '<td>' + (isOn(u.actif) ? '<span class="badge">Actif</span>' : '<span class="badge badge-off">Désactivé</span>') + '</td><td class="hint">' + fmtDate(u.last_login) + '</td>' +
        '<td class="text-right"><button class="btn btn-sm" data-u="' + esc(u.user_id) + '">Modifier</button></td></tr>';
    }).join('');
    panel().innerHTML = '<div class="panel p-5"><div class="flex items-center justify-between mb-3"><h2 class="display text-lg">Comptes utilisateurs</h2><button class="btn btn-sm btn-primary" id="u-new">Nouvel utilisateur</button></div>' +
      '<div class="overflow-x-auto"><table class="tbl"><thead><tr><th>Utilisateur</th><th>Rôle</th><th>Sites</th><th>Statut</th><th>Dernière connexion</th><th></th></tr></thead><tbody>' + rows + '</tbody></table></div></div>';
    document.getElementById('u-new').onclick = function () { userModal(null); };
    document.querySelectorAll('[data-u]').forEach(function (b) { b.onclick = function () { userModal(D.users.find(function (u) { return u.user_id === b.dataset.u; })); }; });
  }

  function matrixHtml() {
    const groups = {}, order = [];
    D.modules.filter(function (m) { return !isOn(m.admin_only) && m.code !== 'AIDE' && m.code !== 'ACCUEIL'; }).forEach(function (m) { (groups[m.groupe] = groups[m.groupe] || (order.push(m.groupe), [])).push(m); });
    return '<table class="tbl" id="u-matrix"><thead><tr><th>Module ou droit</th><th class="text-center w-20">Voir</th><th class="text-center w-24">Modifier</th></tr></thead><tbody>' +
      order.map(function (g) {
        return '<tr><td colspan="3" class="font-semibold text-sm" style="background:#f4f6f1">' + esc(g) + '</td></tr>' + groups[g].map(function (m) {
          return '<tr><td>' + esc(m.libelle) + '</td><td class="text-center"><input type="checkbox" data-m="' + esc(m.code) + '" data-k="view" aria-label="Voir : ' + esc(m.libelle) + '"></td>' +
            '<td class="text-center">' + (m.type === 'module' ? '<input type="checkbox" data-m="' + esc(m.code) + '" data-k="edit" aria-label="Modifier : ' + esc(m.libelle) + '">' : '<span class="hint">—</span>') + '</td></tr>';
        }).join('');
      }).join('') + '</tbody></table>';
  }

  function userModal(u) {
    const isNew = !u; u = u || { role: 'INTENDANT', actif: true };
    const mySites = D.userSites.filter(function (x) { return x.user_id === u.user_id; }).map(function (x) { return x.site_id; });
    const myPerms = {};
    D.permissions.filter(function (x) { return x.user_id === u.user_id; }).forEach(function (x) { myPerms[x.module_code] = { view: isOn(x.can_view), edit: isOn(x.can_edit) }; });

    const p = openModal({ title: isNew ? 'Nouvel utilisateur' : 'Modifier l\'utilisateur', wide: true,
      body: '<form class="py-2" novalidate><div class="grid md:grid-cols-2 gap-4">' +
        fld('Nom', 'u_nom', u.nom, { req: true }) + fld('Prénom', 'u_prenom', u.prenom) + fld('Identifiant de connexion', 'u_login', u.login, { req: true, hint: 'Minuscules, chiffres, point ou tiret.' }) +
        fld('E-mail', 'u_email', u.email, { type: 'email' }) +
        '<div><label class="label" for="u_role">Rôle</label><select class="input" id="u_role">' + Object.keys(D.roles).map(function (r) { return '<option value="' + r + '"' + (u.role === r ? ' selected' : '') + '>' + esc(D.roles[r]) + '</option>'; }).join('') + '</select></div>' +
        (isNew ? fld('Mot de passe temporaire', 'u_pw', '', { type: 'text', hint: 'Laissez vide pour en générer un. L\'utilisateur devra le changer à sa première connexion.' }) :
          '<div class="flex items-end"><button type="button" class="btn" id="u-reset">Réinitialiser le mot de passe</button></div>') + '</div>' +
        '<div class="mt-4">' + chk('u_actif', 'Compte actif', isOn(u.actif)) + '</div>' +
        '<fieldset id="u-sites-box" class="mt-5"><legend class="label">Sites accessibles</legend><div class="grid sm:grid-cols-2 gap-2">' +
          (D.sites.length ? D.sites.map(function (s) { return '<label class="flex items-center gap-2"><input type="checkbox" data-site-pick="' + esc(s.site_id) + '"' + (mySites.indexOf(s.site_id) >= 0 ? ' checked' : '') + '> ' + esc(s.nom) + '</label>'; }).join('') : '<span class="hint">Créez d\'abord un site.</span>') +
        '</div><p class="hint">L\'intendant ne voit que les données de ces sites.</p></fieldset>' +
        '<div class="mt-5"><div class="flex flex-wrap items-center justify-between gap-2 mb-2"><span class="label mb-0">Accès aux modules</span><button type="button" class="btn btn-sm" id="u-apply">Appliquer le modèle du rôle</button></div>' +
          '<p id="u-admin-note" class="hint hidden">Le Gérant a accès à tout : la matrice ne s\'applique pas.</p><div id="u-matrix-box" class="overflow-x-auto border rounded" style="border-color:var(--line)">' + matrixHtml() + '</div></div></form>',
      footer: '<button class="btn" data-close2>Annuler</button><button class="btn btn-primary" id="u-save">Enregistrer</button>' });
    p.querySelector('[data-close2]').onclick = closeModal;

    const roleSel = p.querySelector('#u_role');
    function setMatrix(map) {
      p.querySelectorAll('#u-matrix [data-m]').forEach(function (c) { const x = map[c.dataset.m] || {}; c.checked = !!x[c.dataset.k]; });
    }
    function defaults(role) {
      const m = {}; D.rolesDefaut.filter(function (r) { return r.role === role; }).forEach(function (r) { m[r.module_code] = { view: isOn(r.can_view), edit: isOn(r.can_edit) }; }); return m;
    }
    function syncRole() {
      const role = roleSel.value;
      p.querySelector('#u-sites-box').classList.toggle('hidden', SITE_ROLES.indexOf(role) < 0);
      p.querySelector('#u-admin-note').classList.toggle('hidden', role !== 'ADMIN');
      p.querySelector('#u-matrix-box').classList.toggle('hidden', role === 'ADMIN');
      p.querySelector('#u-apply').classList.toggle('hidden', role === 'ADMIN');
    }
    setMatrix(isNew ? defaults(u.role) : myPerms);
    syncRole();
    roleSel.onchange = function () { syncRole(); if (isNew) setMatrix(defaults(roleSel.value)); };
    p.querySelector('#u-apply').onclick = function () { setMatrix(defaults(roleSel.value)); toast('Modèle appliqué. Enregistrez pour valider.'); };
    p.querySelector('#u-matrix').onchange = function (ev) {
      const c = ev.target, code = c.dataset.m; if (!code) return;
      const row = c.closest('tr'), v = row.querySelector('[data-k=view]'), e = row.querySelector('[data-k=edit]');
      if (c.dataset.k === 'edit' && c.checked) v.checked = true;
      if (c.dataset.k === 'view' && !c.checked && e) e.checked = false;
    };
    if (!isNew) p.querySelector('#u-reset').onclick = async function (ev) {
      if (!(await ask('Réinitialiser le mot de passe de ' + u.login + ' ? Ses sessions ouvertes seront fermées.', 'Réinitialiser'))) return;
      guard(ev.target, async function () { const r = await api('config.resetPassword', { user_id: u.user_id }); showCredentials(u.login, r.temp_password); });
    };
    p.querySelector('#u-save').onclick = function (ev) {
      guard(ev.target, async function () {
        const v = function (id) { return p.querySelector('#' + id).value; }, perms = {};
        p.querySelectorAll('#u-matrix [data-m]').forEach(function (c) { perms[c.dataset.m] = perms[c.dataset.m] || {}; perms[c.dataset.m][c.dataset.k] = c.checked; });
        const r = await api('config.saveUser', { user_id: u.user_id, nom: v('u_nom'), prenom: v('u_prenom'), login: v('u_login'), email: v('u_email'), role: roleSel.value,
          actif: p.querySelector('#u_actif').checked, password: isNew ? v('u_pw') : '',
          site_ids: Array.prototype.map.call(p.querySelectorAll('[data-site-pick]:checked'), function (c) { return c.dataset.sitePick; }), perms: perms });
        await reload(); toast('Utilisateur enregistré.');
        if (r.temp_password) showCredentials(v('u_login').toLowerCase(), r.temp_password); else closeModal();
      });
    };
  }

  function showCredentials(login, pw) {
    const p = openModal({ title: 'Identifiants à transmettre',
      body: '<p class="py-2 text-sm">Notez ces identifiants maintenant : le mot de passe ne sera plus affiché. L\'utilisateur devra le changer à sa première connexion.</p>' +
        '<div class="grid gap-3 pb-2"><div><span class="label">Identifiant</span><input class="input" readonly value="' + esc(login) + '"></div>' +
        '<div><span class="label">Mot de passe temporaire</span><input class="input" id="cred-pw" readonly value="' + esc(pw) + '"></div></div>',
      footer: '<button class="btn btn-primary" data-close2>J\'ai noté les identifiants</button>' });
    p.querySelector('#cred-pw').onclick = function (e) { e.target.select(); };
    p.querySelector('[data-close2]').onclick = closeModal;
  }

  // ───────────── Finance ─────────────
  function viewFinance() {
    const params = D.parametres, dev = esc(D.entreprise.devise || '');
    const byG = {}, order = [];
    params.filter(function (x) { return x.groupe !== 'Apparence' && x.groupe !== 'Système'; }).forEach(function (x) { (byG[x.groupe] = byG[x.groupe] || (order.push(x.groupe), [])).push(x); });
    const dflt = function (k) { const x = params.find(function (q) { return q.cle === k; }); return x ? x.valeur : ''; };
    panel().innerHTML = '<form id="f-fin" novalidate>' +
      order.map(function (g) {
        return '<div class="panel p-6 mb-4"><h2 class="display text-lg mb-3">' + esc(g) + '</h2><div class="grid md:grid-cols-2 gap-4">' +
          byG[g].map(function (x) { return fld(x.libelle, 'prm_' + x.cle, x.valeur, { type: x.type === 'number' ? 'number' : 'text' }); }).join('') + '</div></div>';
      }).join('') +
      '<div class="panel p-6 mb-4"><h2 class="display text-lg">Objectif PRJ et majoration par site</h2><p class="hint mb-3">Laissez une case vide pour appliquer la valeur par défaut (' + esc(dflt('objectif_prj_defaut')) + ' ' + dev + ' · ' + esc(dflt('taux_majoration_defaut')) + ' %).</p>' +
      (D.sites.length ? '<div class="overflow-x-auto"><table class="tbl"><thead><tr><th>Site</th><th>Objectif PRJ (' + dev + ' par homme/jour)</th><th>Majoration (%)</th></tr></thead><tbody>' +
        D.sites.map(function (s) {
          return '<tr><td>' + esc(s.nom) + ' <span class="hint">' + esc(s.code) + '</span></td>' +
            '<td><input class="input" type="number" min="0" step="any" data-s="' + esc(s.site_id) + '" data-f="objectif_prj" value="' + esc(s.objectif_prj) + '" aria-label="Objectif PRJ ' + esc(s.nom) + '"></td>' +
            '<td><input class="input" type="number" min="0" step="any" data-s="' + esc(s.site_id) + '" data-f="taux_majoration" value="' + esc(s.taux_majoration) + '" aria-label="Majoration ' + esc(s.nom) + '"></td></tr>';
        }).join('') + '</tbody></table></div>' : '<p class="hint">Aucun site pour le moment.</p>') + '</div>' +
      '<div class="flex justify-end"><button class="btn btn-primary" type="submit">Enregistrer</button></div></form>';

    document.getElementById('f-fin').onsubmit = function (ev) {
      ev.preventDefault();
      guard(ev.target.querySelector('[type=submit]'), async function () {
        await api('config.saveParams', { items: params.filter(function (x) { return x.groupe !== 'Apparence' && x.groupe !== 'Système'; }).map(function (x) { return { cle: x.cle, valeur: document.getElementById('prm_' + x.cle).value }; }) });
        for (const s of D.sites) {
          const o = document.querySelector('[data-s="' + s.site_id + '"][data-f=objectif_prj]'), t = document.querySelector('[data-s="' + s.site_id + '"][data-f=taux_majoration]');
          if (String(o.value) !== String(s.objectif_prj) || String(t.value) !== String(s.taux_majoration)) {
            await api('config.saveSite', Object.assign({}, s, { objectif_prj: o.value, taux_majoration: t.value }));
          }
        }
        toast('Paramètres financiers enregistrés.'); await reload();
      });
    };
  }

  // ───────────── Base de données ─────────────
  function viewBdd() {
    panel().innerHTML = '<div class="panel p-6 text-center hint">Chargement…</div>';
    Promise.all([api('bdd.stats'), api('sauvegardes.etat').catch(function (e) { return { erreur: e.message }; }), api('bdd.sante')]).then(function (r) { renderBdd(r[0], r[1], r[2]); })
      .catch(function (e) { toast(e.message, 'error'); });
  }

  const nbf = function (v) { return Number(v).toLocaleString('fr-FR'); };
  function santeHtml(x) {
    const ok = x.etat === 'BON', top = x.sheets.slice(0, 6);
    return '<div class="panel p-6 mb-4"><h2 class="display text-lg mb-1">Santé et optimisation de la base</h2>' +
      '<p class="hint mb-3">Cette base MySQL supporte de très gros volumes. L\'application ne lit chaque table qu\'une seule fois par requête ; l\'optimisation purge le journal d\'audit ancien et défragmente les tables, sans toucher à vos données métier.</p>' +
      '<div class="flex flex-wrap items-center gap-3 mb-3"><span class="badge" style="' + (ok ? '' : 'background:#f6e7c8;color:#7a5410') + '">' + (ok ? 'Base en bonne santé' : 'À optimiser') + '</span>' +
      '<span>' + nbf(x.cellules) + ' valeurs enregistrées</span><span class="hint">Journal d\'audit : ' + nbf(x.audit_lignes) + ' ligne(s)</span></div>' +
      '<div class="overflow-x-auto mb-4"><table class="tbl"><thead><tr><th>Table la plus volumineuse</th><th class="text-right">Lignes</th><th class="text-right">Valeurs</th><th class="text-right">Lignes / colonnes vides en excès</th></tr></thead><tbody>' +
      top.map(function (t) { return '<tr><td>' + esc(t.sheet) + '</td><td class="text-right">' + nbf(t.lignes) + '</td><td class="text-right">' + nbf(t.cellules) + '</td><td class="text-right">' + nbf(t.lignes_vides) + ' / ' + t.colonnes_vides + '</td></tr>'; }).join('') + '</tbody></table></div>' +
      (x.lourds.length ? '<p class="mb-3" style="color:#8a2a17">Table(s) de plus de 20 000 lignes : ' + esc(x.lourds.join(', ')) + '. Créez une sauvegarde de l\'année écoulée puis videz l\'historique ancien.</p>' : '') +
      '<div class="flex flex-wrap items-end gap-3"><div style="width:14rem"><label class="label" for="opt-j">Garder le journal d\'audit (jours)</label><input class="input" id="opt-j" type="number" min="30" value="180"></div>' +
      '<button class="btn btn-primary" id="b-opt">Optimiser maintenant</button></div>' +
      '<p class="hint mt-2">Une sauvegarde de sécurité est créée avant. Purge du journal ancien, suppression des lignes vides et des lignes / colonnes en excès.</p></div>';
  }

  function renderBdd(stats, backups, sante) {
    panel().innerHTML =
      santeHtml(sante) +
      '<div class="panel p-6 mb-4" id="sv-card"></div>' +
      '<div class="panel p-6" style="border-color:#e4c2ba">' +
        '<h2 class="display text-lg mb-1" style="color:var(--danger)">Vider les données de test</h2>' +
        '<p class="hint mb-3">Remet à zéro tout l\'historique — achats, commandes, stock, effectifs, attachements — <b>sans toucher</b> aux sites, utilisateurs, catalogue ni paramètres. Une sauvegarde de sécurité est prise automatiquement avant.</p>' +
        '<div class="overflow-x-auto mb-4"><table class="tbl"><thead><tr><th>Onglet</th><th class="text-right">Lignes</th></tr></thead><tbody>' +
        stats.sheets.filter(function (x) { return x.lignes > 0; }).map(function (x) { return '<tr><td>' + esc(x.sheet) + '</td><td class="text-right">' + x.lignes + '</td></tr>'; }).join('') +
        '</tbody></table></div>' +
        '<p class="mb-3"><b>' + stats.total + '</b> ligne(s) au total seraient effacées.</p>' +
        '<button class="btn btn-danger" id="b-clear"' + (stats.total === 0 ? ' disabled' : '') + '>Vider les données de test</button>' +
      '</div>' +
      '<div class="panel p-6 mt-4" style="border:2px solid var(--danger)">' +
        '<h2 class="display text-lg mb-1" style="color:var(--danger)">Réinitialiser tout (site vierge)</h2>' +
        '<p class="hint mb-3">Efface <b>absolument tout</b> : sites, clients, personnel, utilisateurs et droits, catalogue, fournisseurs, paramètres, nom et logo de l\'entreprise, historique, journal et signatures. Le logiciel redevient comme à la première installation, avec un seul compte <b>admin</b> et un nouveau mot de passe temporaire affiché une seule fois. Une sauvegarde complète est créée avant. À utiliser pour repartir de zéro ou livrer une installation propre à un client.</p>' +
        '<button class="btn btn-danger" id="b-reset">Réinitialiser tout…</button>' +
      '</div>';

    renderSauvegardes(backups);
    document.getElementById('b-opt').onclick = function (ev) {
      uiGuard(ev.target, async function () { const r = await api('bdd.optimiser', { jours_audit: document.getElementById('opt-j').value }); toast('Optimisation terminée : ' + nbf(r.audit_purge) + ' ligne(s) de journal purgée(s), ' + nbf(r.cellules_avant - r.cellules_apres) + ' cellule(s) libérée(s).'); viewBdd(); });
    };
    document.getElementById('b-clear').onclick = function () { confirmClear(stats.total); };
    document.getElementById('b-reset').onclick = confirmReset;
  }

  function confirmReset() {
    const p = openModal({ title: 'Réinitialiser tout', wide: true,
      body: '<div class="py-2" style="border:1px solid var(--danger);border-radius:.5rem;padding:.8rem 1rem;margin-bottom:1rem;background:color-mix(in srgb, var(--danger) 8%, transparent)"><b style="color:var(--danger)">Attention : action irréversible.</b><br>Tout sera effacé, y compris tous les utilisateurs, vos sites, votre catalogue, le nom et le logo de l\'entreprise. Vous serez déconnecté et il ne restera que le compte admin, avec un nouveau mot de passe temporaire. Une sauvegarde complète est créée avant (dans le dossier storage/backups du serveur), mais la restaurer ensuite est un travail manuel.</div>' +
        '<p class="mb-2">1. Votre mot de passe actuel :</p><input class="input mb-3" type="password" id="rst-pw" autocomplete="current-password">' +
        '<p class="mb-2">2. Tapez <b>REINITIALISER TOUT</b> pour confirmer :</p><input class="input" id="rst-confirm" autocomplete="off">',
      footer: '<button class="btn" data-c2>Annuler</button><button class="btn btn-danger" id="rst-go">Réinitialiser définitivement</button>' });
    p.querySelector('[data-c2]').onclick = closeModal;
    p.querySelector('#rst-go').onclick = function (ev) {
      uiGuard(ev.target, async function () {
        const r = await api('bdd.reinitialiser', { password: p.querySelector('#rst-pw').value, confirm: p.querySelector('#rst-confirm').value });
        const m = openModal({ title: 'Site réinitialisé',
          body: '<p class="py-2">Tout a été effacé (' + esc(r.onglets_vides) + ' onglet(s) vidé(s)). Sauvegarde : <b>' + esc(r.sauvegarde.name) + '</b>.</p><p class="mb-2">Nouveau compte Gérant. <b>Notez-le maintenant : le mot de passe ne sera plus jamais affiché.</b></p>' +
            '<div class="panel p-4"><div>Identifiant : <b>' + esc(r.login) + '</b></div><div>Mot de passe temporaire : <b id="rst-newpw" style="user-select:all;font-size:1.2rem">' + esc(r.mot_de_passe) + '</b></div></div><p class="hint mt-2">Il devra être changé à la première connexion.</p>',
          footer: '<button class="btn" id="rst-copy">Copier le mot de passe</button><button class="btn btn-primary" id="rst-out">J\'ai noté le mot de passe, me déconnecter</button>' });
        m.querySelector('#rst-copy').onclick = function () { try { navigator.clipboard.writeText(r.mot_de_passe).then(function () { toast('Mot de passe copié.'); }); } catch (e) { toast('Sélectionnez le mot de passe et copiez-le.'); } };
        m.querySelector('#rst-out').onclick = function () { closeModal(); doLogout(); };
        m.querySelector('[data-close]').onclick = function () { /* pas de fermeture sans avoir vu le mot de passe */ };
      });
    };
  }

  function confirmClear(total) {
    const p = openModal({ title: 'Vider les données de test',
      body: '<p class="py-2">Vous êtes sur le point d\'effacer <b>' + total + '</b> ligne(s) de données transactionnelles (achats, commandes, stock, effectifs, attachements…). Les sites, utilisateurs, le catalogue et les paramètres ne seront pas touchés. Une sauvegarde de sécurité sera créée automatiquement juste avant.</p>' +
        '<p class="mb-2">Pour confirmer, tapez <b>VIDER</b> ci-dessous :</p><input class="input" id="clear-confirm" autocomplete="off">',
      footer: '<button class="btn" data-c2>Annuler</button><button class="btn btn-danger" id="clear-go">Vider définitivement</button>' });
    p.querySelector('[data-c2]').onclick = closeModal;
    p.querySelector('#clear-go').onclick = function (ev) {
      uiGuard(ev.target, async function () {
        const r = await api('bdd.clear', { confirm: p.querySelector('#clear-confirm').value });
        closeModal(); toast(r.onglets_vides + ' onglet(s) vidé(s). Sauvegarde de sécurité : ' + r.sauvegarde.name); viewBdd();
      });
    };
  }

  // ───────────── Sauvegardes de l'entreprise (fichiers chiffrés, propres à cette entreprise) ─────────────
  const SV_TYPES = { auto: 'Automatique', manuelle: 'Manuelle', avant_restauration: 'Avant une restauration' };
  const svTaille = function (n) { return n > 1048576 ? (n / 1048576).toLocaleString('fr-FR', { maximumFractionDigits: 1 }) + ' Mo' : Math.max(1, Math.round(n / 1024)) + ' Ko'; };
  const svDate = function (iso) { const d = new Date(iso); return isNaN(d) ? esc(iso) : d.toLocaleDateString('fr-FR') + ' ' + d.toLocaleTimeString('fr-FR', { hour: '2-digit', minute: '2-digit' }); };
  function renderSauvegardes(sv) {
    const c = document.getElementById('sv-card');
    if (!sv || sv.erreur) { c.innerHTML = '<h2 class="display text-lg mb-1">Sauvegardes</h2><p class="hint">' + esc(sv && sv.erreur ? sv.erreur : 'Indisponible.') + '</p>'; return; }
    const age = sv.age_heures === null || sv.age_heures === undefined ? '<span class="badge" style="background:#f6e7c8;color:#7a5410">Aucune sauvegarde automatique pour le moment</span>' : '<span class="badge">Dernière sauvegarde automatique il y a ' + (sv.age_heures < 1 ? 'moins d\'une heure' : sv.age_heures + ' h') + '</span>';
    c.innerHTML = '<h2 class="display text-lg mb-1">Sauvegardes</h2>' +
      '<p class="hint mb-3">Les données de votre entreprise sont sauvegardées automatiquement chaque nuit. Les fichiers sont chiffrés et ne concernent que votre entreprise. Vous pouvez en créer une à tout moment, la télécharger, ou remettre vos données dans l\'état d\'une sauvegarde.</p>' +
      '<div class="flex flex-wrap items-center gap-3 mb-3">' + age + '<button class="btn btn-primary" id="sv-new">Créer une sauvegarde maintenant</button></div>' +
      '<div class="overflow-x-auto"><table class="tbl"><thead><tr><th>Date</th><th>Type</th><th class="text-right">Taille</th><th></th></tr></thead><tbody>' +
      (sv.liste.length ? sv.liste.map(function (b) {
        return '<tr><td class="whitespace-nowrap">' + svDate(b.date) + '</td><td>' + esc(SV_TYPES[b.type] || b.type) + '</td><td class="text-right whitespace-nowrap">' + svTaille(b.taille) + '</td>' +
          '<td class="whitespace-nowrap text-right"><button class="btn btn-sm" data-sv-dl="' + esc(b.id) + '">Télécharger</button> <button class="btn btn-sm" data-sv-rs="' + esc(b.id) + '" data-d="' + esc(svDate(b.date)) + '">Restaurer</button> <button class="btn btn-sm" data-sv-del="' + esc(b.id) + '">Supprimer</button></td></tr>';
      }).join('') : '<tr><td colspan="4" class="text-center py-6 hint">Aucune sauvegarde pour le moment.</td></tr>') + '</tbody></table></div>';
    document.getElementById('sv-new').onclick = function (ev) { uiGuard(ev.target, async function () { await api('sauvegardes.creer'); toast('Sauvegarde créée.'); viewBdd(); }); };
    c.querySelectorAll('[data-sv-dl]').forEach(function (b) { b.onclick = function (ev) { uiGuard(ev.target, async function () {
      const r = await api('sauvegardes.telecharger', { id: b.dataset.svDl }), bin = atob(r.base64), u8 = new Uint8Array(bin.length);
      for (let i = 0; i < bin.length; i++) u8[i] = bin.charCodeAt(i);
      saveBlob_(new Blob([u8], { type: r.mime }), r.nom);
    }); }; });
    c.querySelectorAll('[data-sv-del]').forEach(function (b) { b.onclick = function (ev) { if (!confirm('Supprimer définitivement cette sauvegarde ?')) return; uiGuard(ev.target, async function () { await api('sauvegardes.supprimer', { id: b.dataset.svDel }); toast('Sauvegarde supprimée.'); viewBdd(); }); }; });
    c.querySelectorAll('[data-sv-rs]').forEach(function (b) { b.onclick = function () { confirmRestoreSv(b.dataset.svRs, b.dataset.d); }; });
  }
  function confirmRestoreSv(id, quand) {
    const nom = (D.entreprise && D.entreprise.raison_sociale) || '';
    const p = openModal({ title: 'Restaurer une sauvegarde', wide: true,
      body: '<p class="py-2">Toutes les données de votre entreprise seront remises dans l\'état du <b>' + esc(quand) + '</b>. Ce qui a été saisi depuis sera perdu. Une sauvegarde de l\'état actuel est créée automatiquement juste avant, pour pouvoir revenir en arrière.</p>' +
        '<p class="mb-2">Pour confirmer, retapez le nom de votre entreprise : <b>' + esc(nom) + '</b></p><input class="input" id="sv-confirm" autocomplete="off">',
      footer: '<button class="btn" data-c2>Annuler</button><button class="btn btn-danger" id="sv-go">Restaurer définitivement</button>' });
    p.querySelector('[data-c2]').onclick = closeModal;
    p.querySelector('#sv-go').onclick = function (ev) {
      uiGuard(ev.target, async function () {
        await api('sauvegardes.restaurer', { id: id, confirme: p.querySelector('#sv-confirm').value });
        closeModal(); toast('Sauvegarde restaurée.'); setTimeout(function () { location.reload(); }, 800);
      });
    };
  }
})();
