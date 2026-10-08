<?php http_response_code(404); exit; ?>
<div id="mn-root">
  <div class="mb-5"><h1 class="display text-2xl">Menus et bons de sortie</h1>
    <p class="hint">Choisissez les plats de chaque repas : les quantités à sortir du stock se calculent depuis les recettes et le nombre de personnes. Le chef signe le bon, puis l'intendant valide la sortie.</p></div>
  <div id="mn-tabs" role="tablist" class="flex flex-wrap border-b mb-4" style="border-color:var(--line)"></div>
  <div class="panel p-4 mb-4 flex flex-wrap items-end gap-3" id="mn-filters">
    <div id="mn-site-box" class="hidden"><label class="label" for="mn-site">Site</label><select class="input" id="mn-site"></select></div>
    <div><label class="label" for="mn-date">Date</label><input class="input" id="mn-date" type="date"></div>
    <div class="ml-auto text-sm" id="mn-info"></div>
  </div>
  <div id="mn-body"></div>
  <datalist id="dl-mnprod"></datalist>
</div>

<script>
(function () {
  let D = null, W = null, canEdit = false, vue = 'jour';
  const $m = function (id) { return document.getElementById(id); };
  const n3 = function (v) { return v === '' || v == null ? '' : Number(v).toLocaleString('fr-FR', { maximumFractionDigits: 3 }); };
  const STAT = { BROUILLON: 'Brouillon', SIGNE: 'Signé par le chef', SORTI: 'Sortie faite' };
  const recName = function (id) { const r = D.recettes.find(function (x) { return x.recette_id === id; }); return r ? r.nom : 'Plat désactivé'; };
  const depasse = function (theo, q) { return Number(q) > 0.0005 && Number(q) > Number(theo) * (1 + D.seuil_ecart / 100) + 0.0005; };

  window.moduleInit = async function (o) { canEdit = o.canEdit; await load({}); };
  async function load(p) { D = await api('menus.day', p); render(); }
  function render() {
    $m('mn-tabs').innerHTML = [['jour', 'Jour'], ['semaine', 'Semaine']].map(function (t) { return '<button class="tab" role="tab" data-v="' + t[0] + '" aria-selected="' + (vue === t[0]) + '">' + t[1] + '</button>'; }).join('');
    document.querySelectorAll('#mn-tabs [data-v]').forEach(function (b) { b.onclick = function () { vue = b.dataset.v; if (vue === 'semaine') loadSemaine({ site_id: D ? D.site_id : '', date: D ? D.date : '' }); else render(); }; });
    if (vue === 'semaine') { $m('mn-filters').classList.add('hidden'); if (W) renderSemaine(); return; }
    $m('mn-filters').classList.remove('hidden'); renderJour();
  }

  // ───────────── Planning de la semaine ─────────────
  const JOURS = ['Dim', 'Lun', 'Mar', 'Mer', 'Jeu', 'Ven', 'Sam'];
  const jourLib = function (iso) { const d = new Date(iso + 'T12:00:00'); return JOURS[d.getDay()] + ' ' + dateFr(iso).slice(0, 5); };
  async function loadSemaine(p) { W = await api('menus.semaine', p); vue = 'semaine'; render(); }
  function renderSemaine() {
    const w = W, ST = { BROUILLON: ['Brouillon', 'var(--saffron)'], SIGNE: ['Signé', 'var(--sage)'], SORTI: ['Sorti', 'var(--ok)'] };
    const site = w.sites.length > 1 ? '<div><label class="label" for="sm-site">Site</label><select class="input" id="sm-site">' + w.sites.map(function (x) { return '<option value="' + esc(x.site_id) + '"' + (x.site_id === w.site_id ? ' selected' : '') + '>' + esc(x.nom) + '</option>'; }).join('') + '</select></div>' : '';
    $m('mn-body').innerHTML = '<div class="panel p-4 mb-4 flex flex-wrap items-end gap-3">' + site + '<div class="flex gap-2"><button class="btn" id="sm-prev">Semaine précédente</button><button class="btn" id="sm-today">Cette semaine</button><button class="btn" id="sm-next">Semaine suivante</button></div>' +
        '<div class="ml-auto text-sm"><b>' + esc(w.site_nom || '') + '</b> · du ' + esc(dateFr(w.lundi)) + ' au ' + esc(dateFr(w.fin)) + '</div></div>' +
      '<div class="flex flex-wrap gap-3 mb-3 text-sm"><span class="badge">' + w.resume.menus + ' menu(s)</span><span class="badge">' + w.resume.brouillons + ' brouillon(s)</span><span class="badge">' + w.resume.signes + ' signé(s)</span><span class="badge">' + w.resume.sortis + ' sorti(s)</span>' +
        (canEdit ? '<button class="btn btn-sm ml-auto" id="sm-copy">Copier la semaine précédente ici</button>' : '') + '</div>' +
      (w.repas.length ? '<div class="panel overflow-x-auto"><table class="tbl"><thead><tr><th>Jour</th>' + w.repas.map(function (r) { return '<th>' + esc(r.libelle) + '</th>'; }).join('') + '</tr></thead><tbody>' +
        w.jours.map(function (j) {
          return '<tr><td class="whitespace-nowrap font-semibold">' + esc(jourLib(j.date)) + '</td>' + w.repas.map(function (r) {
            const c = j.repas.find(function (x) { return x.code === r.code; }) || {}, m = c.menu;
            const inner = m ? '<span class="badge" style="background:' + ST[m.statut][1] + ';color:#fff">' + ST[m.statut][0] + '</span> <span class="hint">' + m.personnes + ' pers.</span><div class="text-sm">' + (m.plats.length ? m.plats.map(esc).join(', ') : '<span class="hint">sans plat</span>') + '</div>'
              : (c.effectif ? '<span class="hint">' + c.effectif + ' pers. attendues</span><div>' + (canEdit ? '<span class="text-sm" style="color:var(--sage)">+ Créer le menu</span>' : '') + '</div>' : '<span class="hint">—</span>');
            return '<td style="min-width:9rem;cursor:pointer" data-d="' + j.date + '" data-r="' + esc(r.code) + '" tabindex="0" role="button">' + inner + '</td>';
          }).join('') + '</tr>';
        }).join('') + '</tbody></table></div>' : '<div class="panel p-8 text-center hint">Aucun repas attendu cette semaine : renseignez les effectifs par défaut du site (Configuration) ou créez un premier menu dans l\'onglet Jour.</div>');
    const nav = function (n) { loadSemaine({ site_id: w.site_id, date: addDays(w.lundi, n) }); };
    $m('sm-prev').onclick = function () { nav(-7); }; $m('sm-next').onclick = function () { nav(7); }; $m('sm-today').onclick = function () { loadSemaine({ site_id: w.site_id, date: todayIso() }); };
    if ($m('sm-site')) $m('sm-site').onchange = function (e) { loadSemaine({ site_id: e.target.value, date: w.lundi }); };
    document.querySelectorAll('#mn-body [data-d]').forEach(function (td) {
      const ouvrir = async function () {
        await load({ site_id: w.site_id, date: td.dataset.d }); vue = 'jour'; render();
        const r = D.repas.find(function (x) { return x.code === td.dataset.r; }), m = D.menus.find(function (x) { return x.repas_type === td.dataset.r; });
        if (r && canEdit && (!m || m.statut === 'BROUILLON')) editor(r, m || null);
      };
      td.onclick = ouvrir; td.onkeydown = function (e) { if (e.key === 'Enter') ouvrir(); };
    });
    if ($m('sm-copy')) $m('sm-copy').onclick = async function (ev) {
      if (!(await ask('Copier les menus de la semaine du ' + dateFr(addDays(w.lundi, -7)) + ' vers cette semaine ? Les repas qui ont déjà un menu sont laissés tels quels ; les nouveaux menus sont créés au brouillon.', 'Copier'))) return;
      uiGuard(ev.target, async function () { const res = await api('menus.copierSemaine', { site_id: w.site_id, from: addDays(w.lundi, -7), to: w.lundi }); toast(res.crees + ' menu(s) créé(s)' + (res.ignores ? ', ' + res.ignores + ' ignoré(s) (déjà existants).' : '.')); loadSemaine({ site_id: w.site_id, date: w.lundi }); });
    };
  }

  function renderJour() {
    if (D.sites.length > 1) {
      $m('mn-site-box').classList.remove('hidden');
      $m('mn-site').innerHTML = D.sites.map(function (x) { return '<option value="' + esc(x.site_id) + '"' + (x.site_id === D.site_id ? ' selected' : '') + '>' + esc(x.nom) + '</option>'; }).join('');
      $m('mn-site').onchange = function (e) { load({ site_id: e.target.value, date: $m('mn-date').value }); };
    } else $m('mn-site-box').classList.add('hidden');
    $m('mn-date').value = D.date; $m('mn-date').onchange = function (e) { load({ site_id: D.site_id, date: e.target.value }); };
    const cj = D.cout_jour_personne, ob = D.objectif_prj;
    $m('mn-info').innerHTML = (D.menus.length ? printBtn('mn-jour-pdf', 'Menu du jour (PDF)') + ' &nbsp; ' : '') + (D.client_nom ? '<b>Client :</b> ' + esc(D.client_nom) : '') + (D.showPrix && cj ? ' &nbsp; <b>Coût du jour par personne :</b> <span style="color:' + (ob > 0 && cj > ob ? 'var(--danger)' : 'var(--ok)') + '">' + money(cj) + '</span>' + (ob > 0 ? ' <span class="hint">(objectif PRJ ' + money(ob) + ')</span>' : '') : '');
    $m('mn-body').innerHTML = D.repas.map(function (r) {
      const m = D.menus.find(function (x) { return x.repas_type === r.code; });
      return '<div class="panel p-4 mb-4" data-repas="' + esc(r.code) + '">' + (m ? card(r, m) : empty(r)) + '</div>';
    }).join('');
    onPrint($m('mn-info'), 'mn-jour-pdf', menuDuJour);
    $m('dl-mnprod').innerHTML = D.produits.map(function (x) { return '<option value="' + esc(x.code + ' - ' + x.designation) + '">'; }).join('');
    D.repas.forEach(function (r) {
      const box = document.querySelector('[data-repas="' + r.code + '"]'), m = D.menus.find(function (x) { return x.repas_type === r.code; });
      if (m) wire(box, r, m); else { const b = box.querySelector('[data-new]'); if (b) b.onclick = function () { editor(r, null); }; }
    });
  }

  // Fiche « Menu de la journée » : les menus de chaque repas, puis les sorties de la journée par repas ; signée par le demandeur (au choix) et le magasinier
  function menuDuJour() {
    const ms = D.menus.slice().sort(function (a, b) { return D.repas.findIndex(function (r) { return r.code === a.repas_type; }) - D.repas.findIndex(function (r) { return r.code === b.repas_type; }); });
    const lib = function (code) { const r = D.repas.find(function (x) { return x.code === code; }); return r ? r.libelle : code; };
    const dem = ms.find(function (m) { return m.signe_nom; }) || {}, mag = ms.find(function (m) { return m.sorti_nom; }) || {};
    return { titre: 'Menu de la journée et sorties', fichier: 'MENU-JOUR-' + docSlug(D.site_nom) + '-' + D.date, date: D.date,
      meta: [['Site', D.site_nom]].concat(clientMeta(D.site_id), [['Journée du', dateFr(D.date)]]),
      tables: [{ titre: '1 - Le menu de la journée', cols: [{ h: 'Repas' }, { h: 'Plats' }, { h: 'Personnes', r: true }, { h: 'Statut' }],
          rows: ms.map(function (m) { return [lib(m.repas_type), m.plat_ids.map(recName).join(' · ') || '—', String(m.personnes), STAT[m.statut]]; }) }]
        .concat(ms.map(function (m) { return { titre: '2 - Sorties de la journée : ' + lib(m.repas_type), cols: [{ h: 'Désignation' }, { h: 'Unité' }, { h: 'Qté', r: true }],
          rows: m.lignes.filter(function (l) { return Number(m.statut === 'SORTI' ? l.qte_sortie : l.qte_demandee) > 0; }).map(function (l) { return [l.designation, l.unite, n3(m.statut === 'SORTI' ? l.qte_sortie : l.qte_demandee)]; }) }; })),
      signatures: [{ label: 'Demandeur — nom, poste et signature', nom: dem.signe_nom, poste: dem.signe_poste, sceau: sceauTxt(D.sceaux, 'menu', dem.menu_id, 'demandeur') }, { label: 'Intendant / magasinier — nom, poste et signature', nom: mag.sorti_nom, poste: mag.sorti_poste, sceau: sceauTxt(D.sceaux, 'menu', mag.menu_id, 'sortie') }] };
  }

  function empty(r) {
    const n = D.prepares[r.code];
    return '<div class="flex flex-wrap items-center justify-between gap-3"><div><h2 class="display text-lg">' + esc(r.libelle) + '</h2><p class="hint">Pas de menu' + (n ? ' · ' + n + ' personnes prévues ou préparées' : '') + '</p></div>' +
      (canEdit ? '<button class="btn btn-primary" data-new="1">Créer le menu</button>' : '') + '</div>';
  }

  function card(r, m) {
    const brouillon = m.statut === 'BROUILLON', signe = m.statut === 'SIGNE', sorti = m.statut === 'SORTI', edSortie = signe && D.canSortir, edDem = brouillon && canEdit;
    const cols = '<th>Produit</th><th class="text-right">Recette</th><th class="text-right">Demandé</th>' + ((signe || sorti) ? '<th class="text-right">Sortie</th>' : '') + '<th class="text-right">Stock site</th><th>Motif</th>' + (D.showPrix ? '<th class="text-right">Montant</th>' : '');
    const rows = m.lignes.map(function (l) {
      const q = sorti ? l.qte_sortie : (signe ? (l.qte_sortie !== '' ? l.qte_sortie : l.qte_demandee) : l.qte_demandee);
      return '<tr data-p="' + esc(l.produit_id) + '" data-t="' + l.qte_theorique + '"><td>' + esc(l.designation) + '</td><td class="text-right hint">' + n3(l.qte_theorique) + ' ' + esc(l.unite) + '</td>' +
        '<td class="text-right" style="width:8rem">' + (edDem ? '<input class="input text-right mn-dem" type="number" min="0" step="any" value="' + l.qte_demandee + '" aria-label="Quantité demandée ' + esc(l.designation) + '">' : n3(l.qte_demandee) + ' ' + esc(l.unite)) + '</td>' +
        ((signe || sorti) ? '<td class="text-right" style="width:8rem">' + (edSortie ? '<input class="input text-right mn-sor" type="number" min="0" step="any" value="' + q + '" aria-label="Quantité sortie ' + esc(l.designation) + '">' : n3(l.qte_sortie) + ' ' + esc(l.unite)) + '</td>' : '') +
        '<td class="text-right hint">' + n3(l.stock) + '</td><td style="min-width:10rem">' + (edDem || edSortie ? '<input class="input mn-motif" value="' + esc(l.motif) + '" placeholder="Motif si écart" aria-label="Motif ' + esc(l.designation) + '">' : esc(l.motif)) + '</td>' +
        (D.showPrix ? '<td class="text-right">' + (l.montant === '' ? '' : money(l.montant)) + '</td>' : '') + '</tr>';
    }).join('');
    return '<div class="flex flex-wrap items-start justify-between gap-3 mb-3"><div><h2 class="display text-lg">' + esc(r.libelle) + ' <span class="badge">' + STAT[m.statut] + '</span>' + (m.numero ? ' <span class="hint">' + esc(m.numero) + '</span>' : '') + '</h2>' +
      '<p class="text-sm">' + m.plat_ids.map(function (id) { return '<span class="badge" style="margin-right:.25rem">' + esc(recName(id)) + '</span>'; }).join('') + '</p>' +
      '<p class="hint">' + m.personnes + ' personnes' + (m.cout_personne != null ? ' · coût par personne ' + money(m.cout_personne) + ' · total ' + money(m.cout_total) : '') +
        (m.signe_par_nom ? ' · signé numériquement par ' + esc(m.signe_par_nom) : '') + (m.sorti_par_nom ? ' · sortie validée par ' + esc(m.sorti_par_nom) : '') + '</p></div>' +
      '<div class="flex flex-wrap gap-2">' + printBtn('pdf-' + r.code) + (brouillon && canEdit ? '<button class="btn btn-sm" data-act="edit">Plats et personnes</button>' : '') + '</div></div>' +
      '<div class="overflow-x-auto"><table class="tbl"><thead><tr>' + cols + '</tr></thead><tbody>' + rows + '</tbody></table></div>' +
      '<p class="hint mt-2" data-alert></p>' +
      (edDem ? '<div class="mt-2"><input class="input" style="max-width:22rem;display:inline-block" list="dl-mnprod" id="add-' + r.code + '" placeholder="Ajouter un produit hors recette"> <button class="btn btn-sm" data-act="addline">Ajouter</button></div>' : '') +
      '<div class="flex flex-wrap justify-end gap-2 mt-3">' +
        (brouillon && canEdit ? '<button class="btn btn-danger btn-sm" data-act="del">Supprimer</button><button class="btn btn-sm" data-act="recalc">Recalculer depuis les recettes</button><button class="btn" data-act="save">Enregistrer</button><button class="btn btn-primary" data-act="sign">Signer le bon (chef)</button>' : '') +
        (signe && canEdit ? '<button class="btn" data-act="reopen">Rouvrir</button>' : '') + (edSortie ? '<button class="btn btn-primary" data-act="sortir">Valider la sortie du stock</button>' : '') +
        (signe && !D.canSortir ? '<span class="hint">En attente de la validation de la sortie par l\'intendant.</span>' : '') + '</div>';
  }

  function wire(box, r, m) {
    const gather = function (champ) {
      return Array.prototype.map.call(box.querySelectorAll('tbody tr'), function (tr) {
        const o = { produit_id: tr.dataset.p, motif: (tr.querySelector('.mn-motif') || {}).value };
        if (champ === 'dem') o.qte_demandee = (tr.querySelector('.mn-dem') || {}).value; else o.qte_sortie = (tr.querySelector('.mn-sor') || {}).value;
        return o;
      });
    };
    const check = function () {
      let manque = 0;
      box.querySelectorAll('tbody tr').forEach(function (tr) {
        const q = (tr.querySelector('.mn-sor') || tr.querySelector('.mn-dem') || {}).value, mo = tr.querySelector('.mn-motif');
        if (!mo) return; const need = depasse(tr.dataset.t, q); mo.style.borderColor = need && !mo.value.trim() ? 'var(--danger)' : ''; if (need && !mo.value.trim()) manque++;
      });
      const a = box.querySelector('[data-alert]'); if (a) a.textContent = manque ? manque + ' ligne(s) dépassent la recette de plus de ' + D.seuil_ecart + ' % : un motif est obligatoire.' : '';
      a && (a.style.color = manque ? 'var(--danger)' : '');
    };
    box.querySelectorAll('.mn-dem,.mn-sor,.mn-motif').forEach(function (i) { i.oninput = check; }); check();
    const base = { site_id: D.site_id, date: D.date, repas_type: r.code, personnes: m.personnes, plat_ids: m.plat_ids, menu_id: m.menu_id };
    const act = function (name, fn) { const b = box.querySelector('[data-act="' + name + '"]'); if (b) b.onclick = function (ev) { uiGuard(ev.target, fn); }; };
    const done = function (d, msg) { D = d; render(); toast(msg); };
    act('save', async function () { done(await api('menus.save', Object.assign({}, base, { lignes: gather('dem') })), 'Menu enregistré.'); });
    act('recalc', async function () { done(await api('menus.save', base), 'Quantités recalculées depuis les recettes.'); });
    act('sign', async function () {
      await api('menus.save', Object.assign({}, base, { lignes: gather('dem') }));
      const mo = openModal({ title: 'Signer le bon de sortie', body: '<p class="hint mb-3">Le bon est signé par le demandeur : chef cuisinier, responsable de base, intendant… Choisissez qui signe ; son nom et son poste figureront sur le bon.</p>' + sigBlock('mn-dem', 'Demandeur', D.signataires, null, true),
        footer: '<button class="btn" data-no>Annuler</button><button class="btn btn-primary" id="mn-sg-ok">Signer le bon</button>' });
      sigWire(mo, 'mn-dem', D.signataires);
      mo.querySelector('[data-no]').onclick = function () { closeModal(); render(); };
      mo.querySelector('#mn-sg-ok').onclick = function (e2) { uiGuard(e2.target, async function () { const g = sigRead(mo, 'mn-dem'); const r2 = await api('menus.sign', { menu_id: m.menu_id, signe_nom: g.nom, signe_poste: g.poste, esign_pw: g.pw }); closeModal(); done(r2, 'Bon signé.'); }); };
    });
    act('reopen', async function () { done(await api('menus.reopen', { menu_id: m.menu_id }), 'Bon rouvert.'); });
    act('sortir', async function () {
      const lignes = gather('sor');
      const mo = openModal({ title: 'Valider la sortie du stock', body: '<p class="hint mb-3">Le stock du site sera déduit des quantités sorties. Indiquez qui valide la sortie (intendant, magasinier…).</p>' + sigBlock('mn-mag', 'Magasinier / intendant', D.signataires, null, true),
        footer: '<button class="btn" data-no>Annuler</button><button class="btn btn-primary" id="mn-so-ok">Valider la sortie</button>' });
      sigWire(mo, 'mn-mag', D.signataires);
      mo.querySelector('[data-no]').onclick = closeModal;
      mo.querySelector('#mn-so-ok').onclick = function (e2) { uiGuard(e2.target, async function () { const g = sigRead(mo, 'mn-mag'); const r2 = await api('menus.sortir', { menu_id: m.menu_id, lignes: lignes, sorti_nom: g.nom, sorti_poste: g.poste, esign_pw: g.pw }); closeModal(); done(r2, 'Sortie de stock enregistrée.'); }); };
    });
    const del = box.querySelector('[data-act="del"]');
    if (del) del.onclick = async function (ev) { if (!(await ask('Supprimer ce menu ?', 'Supprimer'))) return; uiGuard(ev.target, async function () { done(await api('menus.remove', { menu_id: m.menu_id }), 'Menu supprimé.'); }); };
    const ed = box.querySelector('[data-act="edit"]'); if (ed) ed.onclick = function () { editor(r, m); };
    const add = box.querySelector('[data-act="addline"]');
    if (add) add.onclick = function () {
      const v = box.querySelector('#add-' + r.code).value.trim(), pr = D.produits.find(function (x) { return x.code + ' - ' + x.designation === v; });
      if (!pr) return toast('Choisissez un produit dans la liste proposée.', 'error');
      if (m.lignes.some(function (l) { return l.produit_id === pr.produit_id; })) return toast('Ce produit figure déjà dans le bon.', 'error');
      uiGuard(add, async function () { done(await api('menus.save', Object.assign({}, base, { lignes: gather('dem').concat([{ produit_id: pr.produit_id, qte_demandee: 0, motif: '' }]) })), 'Produit ajouté : indiquez la quantité et le motif.'); });
    };
    onPrint(box, 'pdf-' + r.code, function () {
      const sortie = m.statut === 'SORTI';
      return { titre: 'Bon de sortie magasin', numero: m.numero || '', fichier: m.numero ? docFileName('BS', m.numero) : 'BS-BROUILLON-' + docSlug(D.site_nom) + '-' + D.date + '-' + r.code, date: D.date, statut: STAT[m.statut],
        meta: [['Site', D.site_nom]].concat(clientMeta(D.site_id), [['Repas', r.libelle], ['Personnes', String(m.personnes)], ['Plats', m.plat_ids.map(recName).join(', ')]],
          m.signe_nom ? [['Demandeur (signataire)', m.signe_nom + (m.signe_poste ? ' — ' + m.signe_poste : '') + ' le ' + dateFr(m.date_signature)]] : [], m.sorti_nom ? [['Sortie validée par', m.sorti_nom + (m.sorti_poste ? ' — ' + m.sorti_poste : '')]] : []),
        cols: [{ h: 'Produit' }, { h: 'Recette', r: true }, { h: 'Demandé', r: true }].concat(sortie ? [{ h: 'Sorti', r: true }] : [], [{ h: 'Motif' }]),
        rows: m.lignes.map(function (l) { return [l.designation, n3(l.qte_theorique) + ' ' + l.unite, n3(l.qte_demandee) + ' ' + l.unite].concat(sortie ? [n3(l.qte_sortie) + ' ' + l.unite] : [], [l.motif || '']); }),
        totaux: m.cout_total != null ? [['Coût total', money(m.cout_total)], ['Coût par personne', money(m.cout_personne)]] : [],
        signatures: [{ label: 'Demandeur (chef cuisinier, responsable de base…) — nom, poste et signature', nom: m.signe_nom, poste: m.signe_poste, sceau: sceauTxt(D.sceaux, 'menu', m.menu_id, 'demandeur') }, { label: 'Intendant / magasinier — nom, poste et signature', nom: m.sorti_nom, poste: m.sorti_poste, sceau: sceauTxt(D.sceaux, 'menu', m.menu_id, 'sortie') }] };
    });
  }

  // Création ou modification du menu : nombre de personnes et choix des plats
  function editor(r, m) {
    const n = m ? m.personnes : (D.prepares[r.code] || ''), sel = m ? m.plat_ids : [];
    const cats = D.categories.filter(function (c) { return D.recettes.some(function (x) { return x.categorie === c; }); });
    const p = openModal({ title: (m ? 'Modifier le menu — ' : 'Menu — ') + esc(r.libelle), wide: true,
      body: '<form class="grid gap-4 py-2" novalidate>' + uiFld('Nombre de personnes', 'e_n', n, { type: 'number', hint: D.prepares[r.code] ? 'Proposé : ' + D.prepares[r.code] + ' (préparés ou prévus, tous clients).' : 'Saisissez le nombre de personnes à servir.' }) +
        (D.recettes.length ? cats.map(function (c) {
          return '<div><p class="label">' + esc(c) + '</p><div class="grid sm:grid-cols-2 gap-1">' + D.recettes.filter(function (x) { return x.categorie === c; }).map(function (x) {
            return '<label class="flex items-center gap-2"><input type="checkbox" name="e_plat" value="' + esc(x.recette_id) + '"' + (sel.indexOf(x.recette_id) >= 0 ? ' checked' : '') + '> <span>' + esc(x.nom) + '</span></label>';
          }).join('') + '</div></div>';
        }).join('') : '<p class="hint">Aucune recette : créez d\'abord les plats dans « Recettes ».</p>') + '</form>',
      footer: '<button class="btn" data-c2>Annuler</button><button class="btn btn-primary" id="e-ok">Calculer le bon de sortie</button>' });
    p.querySelector('[data-c2]').onclick = closeModal;
    p.querySelector('#e-ok').onclick = function (ev) {
      uiGuard(ev.target, async function () {
        const ids = Array.prototype.map.call(p.querySelectorAll('input[name=e_plat]:checked'), function (i) { return i.value; });
        D = await api('menus.save', { menu_id: m ? m.menu_id : '', site_id: D.site_id, date: D.date, repas_type: r.code, personnes: p.querySelector('#e_n').value, plat_ids: ids });
        closeModal(); render(); toast('Menu enregistré : quantités calculées depuis les recettes.');
      });
    };
  }
})();
</script>
