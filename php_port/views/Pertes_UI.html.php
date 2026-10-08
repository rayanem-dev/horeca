<?php http_response_code(404); exit; ?>
<div id="pt-root">
  <div class="flex flex-wrap items-end justify-between gap-3 mb-5">
    <div><h1 class="display text-2xl">Pertes et gaspillage</h1>
      <p class="hint">Déclarez ce qui est jeté ou perdu (périmé, retours assiettes, erreur de préparation…) ou un plat préparé non servi, avec son motif. Un produit perdu fait baisser le stock du site et son coût entre dans le PRJ ; un plat non servi est chiffré à la portion selon sa recette (ses denrées sont déjà comptées dans le PRJ).</p></div>
    <div class="flex gap-2"><span id="pt-pdf-box"></span><button class="btn btn-primary hidden" id="pt-new">Déclarer une perte</button></div>
  </div>
  <div class="panel p-4 mb-4 flex flex-wrap items-end gap-3" id="pt-filtres"></div>
  <div id="pt-kpi" class="grid sm:grid-cols-3 gap-4 mb-4"></div>
  <div id="pt-body"></div>
</div>

<script>
(function () {
  let D = null, fSite = '', du = '', au = '';
  const $p = function (id) { return document.getElementById(id); };
  const n3 = function (v) { return Number(v).toLocaleString('fr-FR', { maximumFractionDigits: 3 }); };

  window.moduleInit = async function () { await load({}); };
  async function load(p) { D = await api('pertes.bootstrap', p); du = D.du; au = D.au; render(); }

  function render() {
    const r = D.resume;
    $p('pt-filtres').innerHTML = (D.sites.length > 1 ? '<div><label class="label" for="pt-fs">Site</label><select class="input" id="pt-fs"><option value="">Tous les sites</option>' + D.sites.map(function (x) { return '<option value="' + esc(x.site_id) + '"' + (x.site_id === fSite ? ' selected' : '') + '>' + esc(x.nom) + '</option>'; }).join('') + '</select></div>' : '') +
      uiFld('Du', 'pt-du', du, { type: 'date' }) + uiFld('Au', 'pt-au', au, { type: 'date' }) + '<button class="btn" id="pt-go">Afficher</button>';
    $p('pt-go').onclick = function () { fSite = $p('pt-fs') ? $p('pt-fs').value : ''; load({ site_id: fSite, du: $p('pt-du').value, au: $p('pt-au').value }); };
    if (D.canEdit) { $p('pt-new').classList.remove('hidden'); $p('pt-new').onclick = saisie; }
    $p('pt-kpi').innerHTML = D.showPrix ? '<div class="panel p-4 flex items-center justify-between"><span class="hint">Valeur perdue sur la période</span><span class="display text-xl">' + money(r.total) + '</span></div>' +
      '<div class="panel p-4 flex items-center justify-between"><span class="hint">Part de la consommation</span><span class="display text-xl">' + (r.taux == null ? '—' : r.taux.toLocaleString('fr-FR') + ' %') + '</span></div>' +
      '<div class="panel p-4 flex items-center justify-between"><span class="hint">Déclarations</span><span class="display text-xl">' + r.nb + '</span></div>' : '<div class="panel p-4 flex items-center justify-between"><span class="hint">Déclarations</span><span class="display text-xl">' + r.nb + '</span></div>';
    $p('pt-body').innerHTML = (D.showPrix && r.par_motif.length ? '<div class="grid md:grid-cols-2 gap-4 mb-4"><div class="panel p-4"><h3 class="display text-base mb-2">Par motif</h3><table class="tbl"><tbody>' +
        r.par_motif.map(function (m) { return '<tr><td>' + esc(m.libelle) + '</td><td class="text-right hint">' + m.lignes + ' ligne(s)</td><td class="text-right font-semibold">' + money(m.valeur) + '</td></tr>'; }).join('') + '</tbody></table></div>' +
        '<div class="panel p-4"><h3 class="display text-base mb-2">Par site</h3><table class="tbl"><tbody>' + r.par_site.map(function (m) { return '<tr><td>' + esc(m.nom) + '</td><td class="text-right hint">' + m.lignes + ' ligne(s)</td><td class="text-right font-semibold">' + money(m.valeur) + '</td></tr>'; }).join('') + '</tbody></table></div></div>' : '') +
      (D.lignes.length ? '<div class="panel overflow-x-auto"><table class="tbl"><thead><tr><th>Date</th><th>Site</th><th>Produit</th><th class="text-right">Quantité</th><th>Motif</th><th>Commentaire</th>' + (D.showPrix ? '<th class="text-right">Valeur</th>' : '') + '<th>Saisi par</th></tr></thead><tbody>' +
        D.lignes.map(function (l) { return '<tr><td>' + esc(dateFr(l.date)) + '</td><td>' + esc(l.site_nom) + '</td><td>' + esc(l.produit) + '</td><td class="text-right">' + n3(l.quantite) + ' ' + esc(l.unite) + '</td><td>' + esc(l.motif_lib) + '</td><td>' + esc(l.commentaire) + '</td>' + (D.showPrix ? '<td class="text-right">' + money(l.montant) + '</td>' : '') + '<td>' + esc(l.saisi_par_nom) + '</td></tr>'; }).join('') + '</tbody></table></div>'
        : '<div class="panel p-8 text-center hint">Aucune perte déclarée sur cette période.</div>');
    $p('pt-pdf-box').innerHTML = D.lignes.length ? printBtn('pt-pdf') : '';
    onPrint($p('pt-pdf-box'), 'pt-pdf', function () {
      return { titre: 'Pertes et gaspillage', fichier: 'PERTES-' + D.du + '_' + D.au, date: todayIso(), meta: [['Période', dateFr(D.du) + ' au ' + dateFr(D.au)]].concat(D.showPrix ? [['Valeur perdue', money(r.total)], ['Part de la consommation', r.taux == null ? '—' : r.taux + ' %']] : []),
        cols: [{ h: 'Date' }, { h: 'Site' }, { h: 'Produit' }, { h: 'Quantité', r: true }, { h: 'Motif' }, { h: 'Commentaire' }].concat(D.showPrix ? [{ h: 'Valeur', r: true }] : []),
        rows: D.lignes.map(function (l) { return [dateFr(l.date), l.site_nom, l.produit, n3(l.quantite) + ' ' + l.unite, l.motif_lib, l.commentaire].concat(D.showPrix ? [money(l.montant)] : []); }), signatures: ['Responsable de base — nom et signature', 'Direction des opérations'] };
    });
  }

  const platLib = function (x) { return 'PLAT - ' + x.nom + ' (portions)'; };

  async function saisie() {
    const sid = fSite || D.sites[0].site_id; let stock = await api('pertes.stock', { site_id: sid });
    const opts = Object.keys(D.motifs).map(function (k) { return '<option value="' + k + '">' + esc(D.motifs[k]) + '</option>'; }).join('');
    const m = openModal({ title: 'Déclarer une perte', wide: true,
      body: '<datalist id="dl-ptprod">' + D.produits.map(function (x) { return '<option value="' + esc(x.code + ' - ' + x.designation) + '">'; }).join('') + D.plats.map(function (x) { return '<option value="' + esc(platLib(x)) + '">'; }).join('') + '</datalist><div class="grid gap-3 py-2"><div class="grid sm:grid-cols-2 gap-3">' +
        (D.sites.length > 1 ? uiSel('Site', 'ps-site', D.sites.map(function (x) { return [x.site_id, x.nom]; }), sid) : '<input type="hidden" id="ps-site" value="' + esc(sid) + '">') + uiFld('Date', 'ps-date', todayIso(), { type: 'date' }) + '</div>' +
        '<div id="ps-lines"></div><button class="btn btn-sm" id="ps-add" type="button">Ajouter un produit</button><p class="hint">Un produit ne peut pas dépasser le stock du site ; pour un plat préparé non servi, indiquez le nombre de portions. Le motif « Autre » demande une précision.</p></div>',
      footer: '<button class="btn" data-no>Annuler</button><button class="btn btn-primary" id="ps-ok">Enregistrer les pertes</button>' });
    const add = function () {
      const d = document.createElement('div'); d.className = 'grid grid-cols-12 gap-2 mb-2 ps-l';
      d.innerHTML = '<div class="col-span-4"><input class="input" list="dl-ptprod" placeholder="Produit ou plat non servi" data-p></div><div class="col-span-2"><input class="input text-right" type="number" min="0" step="any" placeholder="Qté" data-q></div><div class="col-span-3"><select class="input" data-m><option value="">Motif…</option>' + opts + '</select></div><div class="col-span-2"><input class="input" placeholder="Commentaire" data-c></div><div class="col-span-1"><button class="btn btn-sm" type="button" data-x aria-label="Retirer la ligne">×</button></div>';
      d.querySelector('[data-x]').onclick = function () { d.remove(); }; d.querySelector('[data-p]').onchange = function (e) { const pr = D.produits.find(function (x) { return x.code + ' - ' + x.designation === e.target.value; }); if (!pr && D.plats.some(function (x) { return platLib(x) === e.target.value; })) { d.querySelector('[data-q]').placeholder = 'Portions'; return; } d.querySelector('[data-q]').placeholder = pr ? 'Qté (stock ' + (stock[pr.produit_id] || 0) + ' ' + pr.unite + ')' : 'Qté'; };
      $p('ps-lines').appendChild(d);
    };
    add(); $p('ps-add').onclick = add; m.querySelector('[data-no]').onclick = closeModal;
    if ($p('ps-site').tagName === 'SELECT') $p('ps-site').onchange = async function (e) { stock = await api('pertes.stock', { site_id: e.target.value }); };
    $p('ps-ok').onclick = function (ev) { uiGuard(ev.target, async function () {
      const lignes = Array.prototype.map.call(m.querySelectorAll('.ps-l'), function (l) {
        const v = l.querySelector('[data-p]').value.trim(), pr = D.produits.find(function (x) { return x.code + ' - ' + x.designation === v; }), pl = D.plats.find(function (x) { return platLib(x) === v; });
        if (!v && !l.querySelector('[data-q]').value) return null; if (!pr && !pl) throw new Error('Choisissez chaque produit ou plat dans la liste proposée.');
        if (pl) return { recette_id: pl.recette_id, quantite: l.querySelector('[data-q]').value, motif: l.querySelector('[data-m]').value, commentaire: l.querySelector('[data-c]').value };
        return { produit_id: pr.produit_id, quantite: l.querySelector('[data-q]').value, motif: l.querySelector('[data-m]').value, commentaire: l.querySelector('[data-c]').value };
      }).filter(Boolean);
      const r = await api('pertes.saisir', { site_id: $p('ps-site').value, date: $p('ps-date').value, lignes: lignes });
      closeModal(); toast('Pertes enregistrées : ' + r.lignes + ' ligne(s)' + (r.valeur !== '' ? ', ' + money(r.valeur) : '') + '. Le stock du site est mis à jour.'); await load({ site_id: fSite, du: du, au: au });
    }); };
  }
})();
</script>
