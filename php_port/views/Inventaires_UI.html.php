<?php http_response_code(404); exit; ?>
<div id="iv-root">
  <div class="flex flex-wrap items-center justify-between gap-3 mb-5">
    <div><h1 class="display text-2xl" id="iv-title"></h1><p class="hint" id="iv-sub"></p></div>
    <button class="btn btn-primary hidden" id="iv-new">Nouvel inventaire</button>
  </div>
  <div id="iv-tabs" role="tablist" class="hidden flex flex-wrap border-b mb-5" style="border-color:var(--line)"></div>
  <div id="iv-panel"></div>
</div>

<script>
(function () {
  let D = null, canEdit = false, ops = false, tab = 'attente';
  const $i = function (id) { return document.getElementById(id); };
  const STAT = { SOUMIS: ['Soumis', ''], VALIDE: ['Validé', ''], REJETE: ['Rejeté', 'off'] };
  function badge(st) { const b = STAT[st] || ['', '']; return '<span class="badge' + (b[1] === 'off' ? ' badge-off' : '') + '">' + esc(b[0]) + '</span>'; }

  window.moduleInit = async function (o) { canEdit = o.canEdit; ops = can('OPS_INVENTAIRES'); D = await api('inventaires.bootstrap'); render(); };
  async function reload() { D = await api('inventaires.bootstrap'); render(); }

  function render() {
    $i('iv-title').textContent = ops ? 'Inventaires physiques' : 'Mes inventaires';
    $i('iv-sub').textContent = ops ? 'Validez les comptages et les écarts de stock remontés par les sites.' : 'Comptez une famille de produits et soumettez le résultat au siège.';
    const nb = $i('iv-new');
    if (!ops && canEdit && D.sites.length) { nb.classList.remove('hidden'); nb.onclick = newInventaire; } else nb.classList.add('hidden');
    if (ops) {
      $i('iv-tabs').classList.remove('hidden');
      $i('iv-tabs').innerHTML = [['attente', 'À valider'], ['historique', 'Historique']].map(function (t) { return '<button class="tab" role="tab" data-t="' + t[0] + '" aria-selected="' + (tab === t[0]) + '">' + t[1] + '</button>'; }).join('');
      document.querySelectorAll('#iv-tabs [data-t]').forEach(function (b) { b.onclick = function () { tab = b.dataset.t; render(); }; });
    } else $i('iv-tabs').classList.add('hidden');
    list();
  }

  function list() {
    let rows = D.inventaires;
    if (ops) rows = rows.filter(function (c) { return tab === 'attente' ? c.statut === 'SOUMIS' : c.statut !== 'SOUMIS'; });
    const cols = ops ? 6 : 5;
    $i('iv-panel').innerHTML = '<div class="panel overflow-x-auto"><table class="tbl"><thead><tr><th>Date</th>' + (ops ? '<th>Site</th>' : '') + '<th>Famille</th><th class="text-right">Écarts (valeur)</th><th>Statut</th><th></th></tr></thead><tbody id="iv-body"></tbody></table></div>';
    $i('iv-body').innerHTML = rows.length ? rows.map(function (c) {
      return '<tr><td class="whitespace-nowrap">' + dateFr(c.date) + '</td>' + (ops ? '<td>' + esc(c.site_nom) + '</td>' : '') + '<td>' + esc(c.categorie_nom) + '</td>' +
        '<td class="text-right">' + money(c.total) + '</td><td>' + badge(c.statut) + '</td><td class="text-right"><button class="btn btn-sm" data-i="' + esc(c.inventaire_id) + '">' + (ops && c.statut === 'SOUMIS' ? 'Traiter' : 'Détail') + '</button></td></tr>';
    }).join('') : '<tr><td colspan="' + cols + '" class="text-center py-10 hint">' + (ops ? 'Aucun inventaire à valider.' : 'Aucun inventaire. Lancez le premier comptage.') + '</td></tr>';
    document.querySelectorAll('#iv-body [data-i]').forEach(function (b) { b.onclick = function () { detail(D.inventaires.find(function (c) { return c.inventaire_id === b.dataset.i; })); }; });
  }

  function newInventaire() {
    if (!D.categories.length) { toast('Aucune famille de produits disponible.', 'error'); return; }
    const site = D.sites[0];
    const p = openModal({ title: 'Nouvel inventaire', wide: true,
      body: '<form novalidate><div class="grid md:grid-cols-3 gap-4 mb-3">' +
        (D.sites.length > 1 ? uiSel('Site', 'v_site', D.sites.map(function (s) { return [s.site_id, s.nom]; }), site.site_id) : '') +
        uiSel('Famille', 'v_cat', D.categories.map(function (c) { return [c.categorie_id, c.libelle]; }), D.categories[0].categorie_id) +
        uiFld('Date du comptage', 'v_date', todayIso(), { type: 'date' }) + '</div>' +
        '<button type="button" class="btn btn-sm" id="v-load">Charger les produits</button><div id="v-table" class="mt-4"></div></form>',
      footer: '<button class="btn" data-c2>Annuler</button><button type="button" class="btn hidden" id="v-print" title="Feuille à remplir à la main, avec le stock théorique">Imprimer la fiche de comptage</button><button type="button" class="btn btn-primary hidden" id="v-save">Soumettre le comptage</button>' });
    p.querySelector('[data-c2]').onclick = closeModal;
    p.querySelector('#v-load').onclick = async function () {
      const siteId = D.sites.length > 1 ? p.querySelector('#v_site').value : site.site_id, catId = p.querySelector('#v_cat').value;
      try {
        const r = await api('inventaires.start', { site_id: siteId, categorie_id: catId });
        const sv = p.querySelector('#v-save');
        if (!r.produits.length) { p.querySelector('#v-table').innerHTML = '<p class="hint">Aucun produit actif dans cette famille.</p>'; sv.classList.add('hidden'); return; }
        p.querySelector('#v-table').innerHTML = '<div class="overflow-x-auto"><table class="tbl"><thead><tr><th>Produit</th><th class="text-right">Stock théorique</th><th style="width:9rem">Quantité comptée</th></tr></thead><tbody>' +
          r.produits.map(function (x) { return '<tr data-p="' + esc(x.produit_id) + '"><td>' + esc(x.designation) + '</td><td class="text-right">' + esc(x.qte_theorique) + ' ' + esc(x.unite) + '</td>' +
            '<td><input class="input v-q" type="number" min="0" step="any" value="' + esc(x.qte_theorique) + '" aria-label="Quantité comptée pour ' + esc(x.designation) + '"></td></tr>'; }).join('') + '</tbody></table></div>';
        sv.classList.remove('hidden'); sv.dataset.site = siteId; sv.dataset.cat = catId;
        const pb = p.querySelector('#v-print'); pb.classList.remove('hidden');
        pb.onclick = function () { // fiche vierge : colonne « Quantité comptée » à remplir à la main
          const site = D.sites.find(function (x) { return x.site_id === siteId; }) || {}, cat = D.categories.find(function (x) { return x.categorie_id === catId; }) || {};
          printDoc({ titre: 'Fiche de comptage', fichier: 'CPT-' + docSlug(site.nom) + '-' + docSlug(cat.libelle) + '-' + p.querySelector('#v_date').value, date: p.querySelector('#v_date').value, meta: [['Site', site.nom]].concat(clientMeta(site.nom), [['Famille', cat.libelle]]),
            cols: [{ h: 'Code' }, { h: 'Désignation' }, { h: 'Stock théorique', r: true }, { h: 'Quantité comptée', r: true }],
            rows: r.produits.map(function (x) { return [x.code || '', x.designation, x.qte_theorique + ' ' + x.unite, '']; }),
            signatures: ['Compté par — nom et signature', 'Contrôlé par — nom et signature'] });
        };
      } catch (e) { toast(e.message, 'error'); }
    };
    p.querySelector('#v-save').onclick = function (ev) {
      uiGuard(ev.target, async function () {
        const lignes = []; p.querySelectorAll('#v-table tr[data-p]').forEach(function (tr) { lignes.push({ produit_id: tr.dataset.p, qte_comptee: tr.querySelector('.v-q').value }); });
        const r = await api('inventaires.submit', { site_id: ev.target.dataset.site, categorie_id: ev.target.dataset.cat, date: p.querySelector('#v_date').value, lignes: lignes });
        closeModal(); toast(r.ecarts ? 'Comptage soumis avec ' + r.ecarts + ' écart(s) — en attente de validation.' : 'Comptage soumis, conforme au stock théorique.'); await reload();
      });
    };
  }

  function detail(c) {
    const canValidate = ops && canEdit && c.statut === 'SOUMIS';
    const p = openModal({ title: 'Inventaire ' + esc(c.categorie_nom) + ' — ' + dateFr(c.date), wide: true,
      body: '<div class="grid md:grid-cols-3 gap-3 text-sm py-2">' + (ops ? '<div><div class="hint">Site</div><b>' + esc(c.site_nom) + '</b></div>' : '') +
        '<div><div class="hint">Statut</div>' + badge(c.statut) + '</div><div><div class="hint">Valeur des écarts</div><b>' + money(c.total) + '</b></div></div>' +
        '<div class="overflow-x-auto"><table class="tbl"><thead><tr><th>Produit</th><th class="text-right">Théorique</th><th class="text-right">Compté</th><th class="text-right">Écart</th></tr></thead><tbody>' +
        c.lignes.map(function (l) {
          const pr = D.produits.find(function (x) { return x.produit_id === l.produit_id; });
          const color = Number(l.ecart) === 0 ? '' : Number(l.ecart) > 0 ? 'color:var(--ok)' : 'color:var(--danger)';
          return '<tr><td>' + esc(pr ? pr.designation : l.produit_id) + '</td><td class="text-right">' + esc(l.qte_theorique) + ' ' + esc(pr ? pr.unite : '') + '</td><td class="text-right">' + esc(l.qte_comptee) + ' ' + esc(pr ? pr.unite : '') + '</td><td class="text-right" style="' + color + '">' + (l.ecart > 0 ? '+' : '') + esc(l.ecart) + '</td></tr>';
        }).join('') + '</tbody></table></div>',
      footer: (canValidate ? '<button class="btn btn-danger mr-auto" id="i-reject">Rejeter</button><button class="btn btn-primary" id="i-approve">Valider et ajuster le stock</button>' : '') + '<button class="btn" data-c2>Fermer</button>' + printBtn('i-print') });
    p.querySelector('[data-c2]').onclick = closeModal;
    onPrint(p, 'i-print', function () {
      return { titre: 'Fiche d\'inventaire', numero: '', fichier: 'INV-' + docSlug(c.site_nom) + '-' + docSlug(c.categorie_nom) + '-' + String(c.date).slice(0, 10), date: c.date, statut: (STAT[c.statut] || [c.statut])[0],
        meta: [['Site', c.site_nom]].concat(clientMeta(c.site_nom), [['Famille', c.categorie_nom]]).concat([['Valeur des écarts', money(c.total)], ['Validé par', c.valide_par_nom]]),
        cols: [{ h: 'Désignation' }, { h: 'Théorique', r: true }, { h: 'Compté', r: true }, { h: 'Écart', r: true }],
        rows: c.lignes.map(function (l) { const pr = D.produits.find(function (x) { return x.produit_id === l.produit_id; }) || {}, u = ' ' + (pr.unite || ''); return [pr.designation || l.produit_id, l.qte_theorique + u, l.qte_comptee + u, (Number(l.ecart) > 0 ? '+' : '') + l.ecart]; }),
        totaux: [['Valeur des écarts', money(c.total)]], signatures: ['Intendant — nom et signature', 'Cellule Opérations — validation'] };
    });
    const ap = p.querySelector('#i-approve');
    if (ap) ap.onclick = function (ev) { uiGuard(ev.target, async function () { await api('inventaires.validate', { inventaire_id: c.inventaire_id, approve: true }); closeModal(); toast('Inventaire validé, stock ajusté.'); await reload(); }); };
    const rj = p.querySelector('#i-reject');
    if (rj) rj.onclick = async function () {
      if (!(await ask('Rejeter ce comptage ? Le stock ne sera pas modifié.', 'Rejeter'))) return;
      uiGuard(rj, async function () { await api('inventaires.validate', { inventaire_id: c.inventaire_id, approve: false }); closeModal(); toast('Inventaire rejeté.'); await reload(); });
    };
  }
})();
</script>
