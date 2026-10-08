<?php http_response_code(404); exit; ?>
<div id="ce-root">
  <div class="flex flex-wrap items-center justify-between gap-3 mb-5">
    <div><h1 class="display text-2xl">Cessions inter-sites</h1><p class="hint">Transfert immédiat de stock d'un site vers un autre.</p></div>
    <button class="btn btn-primary hidden" id="ce-new">Nouvelle cession</button>
  </div>
  <div id="ce-panel"></div>
</div>

<script>
(function () {
  let D = null, canEdit = false;
  const $e = function (id) { return document.getElementById(id); };

  window.moduleInit = async function (o) { canEdit = o.canEdit; D = await api('cessions.bootstrap'); render(); };
  async function reload() { D = await api('cessions.bootstrap'); render(); }

  function render() {
    if (canEdit && D.sites.length > 1) { $e('ce-new').classList.remove('hidden'); $e('ce-new').onclick = newCession; } else $e('ce-new').classList.add('hidden');
    $e('ce-panel').innerHTML = '<div class="panel overflow-x-auto"><table class="tbl"><thead><tr><th>N°</th><th>Date</th><th>De</th><th>Vers</th><th class="text-right">Valeur</th><th></th></tr></thead><tbody id="ce-body"></tbody></table></div>';
    $e('ce-body').innerHTML = D.cessions.length ? D.cessions.map(function (c) {
      return '<tr><td class="whitespace-nowrap">' + esc(c.numero) + '</td><td>' + dateFr(c.date) + '</td><td>' + esc(c.site_source_nom) + '</td><td>' + esc(c.site_dest_nom) + '</td>' +
        '<td class="text-right">' + money(c.total) + '</td><td class="text-right"><button class="btn btn-sm" data-c="' + esc(c.cession_id) + '">Détail</button></td></tr>';
    }).join('') : '<tr><td colspan="6" class="text-center py-10 hint">' + (D.sites.length > 1 ? 'Aucune cession enregistrée.' : 'Il faut au moins deux sites actifs pour effectuer une cession.') + '</td></tr>';
    document.querySelectorAll('#ce-body [data-c]').forEach(function (b) { b.onclick = function () { detail(D.cessions.find(function (c) { return c.cession_id === b.dataset.c; })); }; });
  }

  function newCession() {
    if (!D.produits.length) { toast('Le catalogue est vide.', 'error'); return; }
    const byLabel = {}; D.produits.forEach(function (p) { byLabel[p.code + ' - ' + p.designation] = p; });
    const p = openModal({ title: 'Nouvelle cession', wide: true,
      body: '<datalist id="dl-ceprod">' + D.produits.map(function (x) { return '<option value="' + esc(x.code + ' - ' + x.designation) + '">'; }).join('') + '</datalist><form novalidate>' +
        '<div class="grid md:grid-cols-2 gap-4 mb-3">' + uiSel('Site source', 'c_src', D.sites.map(function (s) { return [s.site_id, s.nom]; }), D.sites[0].site_id) +
        uiSel('Site destinataire', 'c_dst', D.sites.map(function (s) { return [s.site_id, s.nom]; }), D.sites[1] ? D.sites[1].site_id : D.sites[0].site_id) + '</div>' +
        '<div class="overflow-x-auto"><table class="tbl"><thead><tr><th>Produit</th><th style="width:8rem">Quantité</th><th></th></tr></thead><tbody id="c-body"></tbody></table></div>' +
        '<button type="button" class="btn btn-sm mt-2" id="c-add">Ajouter une ligne</button></form>',
      footer: '<button class="btn" data-c2>Annuler</button><button class="btn btn-primary" id="c-save">Enregistrer la cession</button>' });
    p.querySelector('[data-c2]').onclick = closeModal;
    function addLine() {
      const tr = document.createElement('tr');
      tr.innerHTML = '<td><input class="input c-p" list="dl-ceprod" aria-label="Produit"><span class="hint c-un"></span></td><td><input class="input c-q" type="number" min="0" step="any" aria-label="Quantité"></td><td><button type="button" class="btn btn-sm btn-danger c-x">Retirer</button></td>';
      p.querySelector('#c-body').appendChild(tr);
      tr.querySelector('.c-p').onchange = function (e) { const pr = byLabel[e.target.value]; tr.querySelector('.c-un').textContent = pr ? 'Unité : ' + pr.unite : ''; };
      tr.querySelector('.c-x').onclick = function () { tr.remove(); };
    }
    addLine(); addLine();
    p.querySelector('#c-add').onclick = addLine;
    p.querySelector('#c-save').onclick = function (ev) {
      uiGuard(ev.target, async function () {
        const lignes = [];
        p.querySelectorAll('#c-body tr').forEach(function (tr) {
          const pv = tr.querySelector('.c-p').value.trim(), qv = tr.querySelector('.c-q').value;
          if (!pv && !qv) return;
          const pr = byLabel[pv]; if (!pr) throw new Error('Choisissez un produit dans la liste proposée.');
          lignes.push({ produit_id: pr.produit_id, quantite: qv });
        });
        const r = await api('cessions.create', { site_source_id: p.querySelector('#c_src').value, site_dest_id: p.querySelector('#c_dst').value, lignes: lignes });
        closeModal(); toast('Cession ' + r.numero + ' enregistrée.'); await reload();
      });
    };
  }

  function detail(c) {
    const p = openModal({ title: 'Cession ' + c.numero, wide: true,
      body: '<div class="grid grid-cols-2 gap-3 text-sm py-2"><div><div class="hint">De</div><b>' + esc(c.site_source_nom) + '</b></div><div><div class="hint">Vers</div><b>' + esc(c.site_dest_nom) + '</b></div></div>' +
        '<div class="overflow-x-auto"><table class="tbl"><thead><tr><th>Produit</th><th class="text-right">Quantité</th><th class="text-right">Valeur</th></tr></thead><tbody>' +
        c.lignes.map(function (l) {
          const pr = D.produits.find(function (x) { return x.produit_id === l.produit_id; });
          return '<tr><td>' + esc(pr ? pr.designation : l.produit_id) + '</td><td class="text-right">' + esc(l.quantite) + ' ' + esc(pr ? pr.unite : '') + '</td><td class="text-right">' + money(l.montant) + '</td></tr>';
        }).join('') + '</tbody></table></div>',
      footer: printBtn('c-print') + '<button class="btn btn-primary" data-c2>Fermer</button>' });
    p.querySelector('[data-c2]').onclick = closeModal;
    onPrint(p, 'c-print', function () {
      return { titre: 'Bon de cession', numero: c.numero, fichier: docFileName('CES', c.numero), date: c.date, statut: 'Transférée',
        meta: [['Site cédant', c.site_source_nom]].concat(clientMeta(c.site_source_nom, 'Client du site cédant'), [['Site destinataire', c.site_dest_nom]], clientMeta(c.site_dest_nom, 'Client du site destinataire')),
        cols: [{ h: 'Désignation' }, { h: 'Quantité', r: true }, { h: 'Valeur', r: true }],
        rows: c.lignes.map(function (l) { const pr = D.produits.find(function (x) { return x.produit_id === l.produit_id; }) || {}; return [pr.designation || l.produit_id, l.quantite + ' ' + (pr.unite || ''), money(l.montant)]; }),
        totaux: [['Valeur totale', money(c.total)]], signatures: ['Site cédant — nom et signature', 'Site destinataire — nom et signature', 'Cellule Opérations'] };
    });
  }
})();
</script>
