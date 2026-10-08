<?php http_response_code(404); exit; ?>
<div id="so-root">
  <div class="mb-5"><h1 class="display text-2xl">Sortie libre</h1><p class="hint">Sorties de stock hors menu (produits d'entretien, eau, dépannage). Pour les repas, utilisez « Menus et bons de sortie » : les quantités se calculent depuis les recettes.</p></div>
  <div class="panel p-4 mb-5 flex flex-wrap items-end gap-3">
    <div id="so-site-box" class="hidden"><label class="label" for="so-site">Site</label><select class="input" id="so-site"></select></div>
    <div><label class="label" for="so-date">Date</label><input class="input" id="so-date" type="date"></div>
  </div>
  <div id="so-form"></div>
  <h2 class="display text-lg mt-8 mb-3">Sorties du jour (menus et sorties libres)</h2>
  <div id="so-list"></div>
</div>

<script>
(function () {
  let D = null, canEdit = false;
  const $s = function (id) { return document.getElementById(id); };
  const byLabel = {};

  window.moduleInit = async function (o) { canEdit = o.canEdit; await reload({}); };
  async function reload(p) { D = await api('sorties.bootstrap', p); render(); }

  function render() {
    const box = $s('so-site-box');
    if (D.sites.length > 1) {
      box.classList.remove('hidden');
      $s('so-site').innerHTML = D.sites.map(function (x) { return '<option value="' + esc(x.site_id) + '"' + (x.site_id === D.site_id ? ' selected' : '') + '>' + esc(x.nom) + '</option>'; }).join('');
      $s('so-site').onchange = function (e) { reload({ site_id: e.target.value, date: $s('so-date').value }); };
    } else box.classList.add('hidden');
    $s('so-date').value = D.date;
    $s('so-date').onchange = function (e) { reload({ site_id: D.site_id, date: e.target.value }); };

    D.produits.forEach(function (p) { byLabel[p.code + ' - ' + p.designation] = p; });
    if (canEdit) {
      $s('so-form').innerHTML = '<datalist id="dl-sprod">' + D.produits.map(function (x) { return '<option value="' + esc(x.code + ' - ' + x.designation) + '">'; }).join('') + '</datalist>' +
        '<div class="panel p-5"><div class="overflow-x-auto"><table class="tbl"><thead><tr><th>Produit</th><th style="width:9rem">Repas</th><th style="width:8rem">Quantité</th><th></th></tr></thead><tbody id="so-body"></tbody></table></div>' +
        '<div class="flex items-center justify-between mt-3"><button type="button" class="btn btn-sm" id="so-add">Ajouter une ligne</button><button class="btn btn-primary" id="so-save">Enregistrer les sorties</button></div></div>';
      addLine(); addLine();
      $s('so-add').onclick = addLine;
      $s('so-save').onclick = save;
    } else $s('so-form').innerHTML = '<p class="hint">Lecture seule.</p>';
    listSorties();
  }

  function addLine() {
    const tr = document.createElement('tr');
    tr.innerHTML = '<td><input class="input so-p" list="dl-sprod" aria-label="Produit"><span class="hint so-stock"></span></td>' +
      '<td><select class="input so-r">' + D.repas.map(function (r) { return '<option value="' + esc(r.code) + '">' + esc(r.libelle) + '</option>'; }).join('') + '</select></td>' +
      '<td><input class="input so-q" type="number" min="0" step="any" aria-label="Quantité"></td><td><button type="button" class="btn btn-sm btn-danger so-x">Retirer</button></td>';
    $s('so-body').appendChild(tr);
    tr.querySelector('.so-p').onchange = function (e) {
      const pr = byLabel[e.target.value], stock = pr ? (D.stock[pr.produit_id] || 0) : null;
      tr.querySelector('.so-stock').textContent = pr ? 'Stock : ' + stock + ' ' + pr.unite : '';
    };
    tr.querySelector('.so-x').onclick = function () { tr.remove(); };
  }

  function save(ev) {
    uiGuard(ev.target, async function () {
      const lignes = [];
      document.querySelectorAll('#so-body tr').forEach(function (tr) {
        const pv = tr.querySelector('.so-p').value.trim(), qv = tr.querySelector('.so-q').value;
        if (!pv && !qv) return;
        const pr = byLabel[pv]; if (!pr) throw new Error('Choisissez un produit dans la liste proposée.');
        lignes.push({ produit_id: pr.produit_id, repas_type: tr.querySelector('.so-r').value, quantite: qv });
      });
      if (!lignes.length) throw new Error('Ajoutez au moins une ligne.');
      await api('sorties.save', { site_id: D.site_id, date: D.date, lignes: lignes });
      toast('Sorties enregistrées.'); await reload({ site_id: D.site_id, date: D.date });
    });
  }

  function listSorties() {
    const repasName = {}; D.repas.forEach(function (r) { repasName[r.code] = r.libelle; });
    $s('so-list').innerHTML = D.sorties.length ? '<div class="panel overflow-x-auto"><table class="tbl"><thead><tr><th>Produit</th><th>Repas</th><th class="text-right">Quantité</th><th class="text-right">Valeur</th></tr></thead><tbody>' +
      D.sorties.map(function (m) {
        const pr = D.produits.find(function (x) { return x.produit_id === m.produit_id; });
        return '<tr><td>' + esc(pr ? pr.designation : m.produit_id) + '</td><td>' + esc(repasName[m.repas_type] || m.repas_type) + '</td><td class="text-right">' + Math.abs(m.quantite) + ' ' + esc(pr ? pr.unite : '') + '</td><td class="text-right">' + money(Math.abs(m.montant)) + '</td></tr>';
      }).join('') + '</tbody></table></div>' : '<p class="hint">Aucune sortie saisie pour cette date.</p>';
  }
})();
</script>
