<?php http_response_code(404); exit; ?>
<div id="rc-root">
  <div class="mb-5 flex flex-wrap items-end justify-between gap-3">
    <div><h1 class="display text-2xl">Recettes</h1><p class="hint">Fiches techniques des plats : ingrédients et quantités pour une base de personnes (100 par défaut, modifiable). Elles servent à calculer les sorties de stock des menus et le coût par personne.</p></div>
    <button class="btn btn-primary hidden" id="rc-new">Nouveau plat</button>
  </div>
  <div class="panel p-3 mb-4 flex flex-wrap gap-3 items-end">
    <div><label class="label" for="rc-q">Rechercher</label><input class="input" id="rc-q" placeholder="Nom du plat"></div>
    <div><label class="label" for="rc-cat">Catégorie</label><select class="input" id="rc-cat"></select></div>
    <label class="flex items-center gap-2 mb-2"><input type="checkbox" id="rc-inactifs"> <span class="text-sm">Afficher les plats désactivés</span></label>
  </div>
  <div id="rc-list"></div>
</div>

<script>
(function () {
  let D = null, canEdit = false;
  const $r = function (id) { return document.getElementById(id); };
  const n3 = function (v) { return Number(v).toLocaleString('fr-FR', { maximumFractionDigits: 3 }); };
  window.moduleInit = async function (o) { canEdit = o.canEdit; D = await api('recettes.bootstrap'); canEdit = canEdit && D.canEdit; setup(); render(); };

  function setup() {
    $r('rc-cat').innerHTML = '<option value="">Toutes</option>' + D.categories.map(function (c) { return '<option>' + esc(c) + '</option>'; }).join('');
    ['rc-q', 'rc-cat', 'rc-inactifs'].forEach(function (id) { $r(id).oninput = render; });
    if (canEdit) { $r('rc-new').classList.remove('hidden'); $r('rc-new').onclick = function () { edit(null); }; }
  }

  function render() {
    const q = $r('rc-q').value.trim().toLowerCase(), cat = $r('rc-cat').value, inactifs = $r('rc-inactifs').checked;
    const rows = D.recettes.filter(function (r) { return (inactifs || r.actif) && (!cat || r.categorie === cat) && (!q || String(r.nom).toLowerCase().indexOf(q) >= 0); });
    $r('rc-list').innerHTML = rows.length ? '<div class="panel overflow-x-auto"><table class="tbl"><thead><tr><th>Plat</th><th>Catégorie</th><th class="text-right">Base</th><th class="text-right">Ingrédients</th>' + (D.showPrix ? '<th class="text-right">Coût / personne</th>' : '') + '<th></th></tr></thead><tbody>' +
      rows.map(function (r) {
        return '<tr><td class="font-semibold">' + esc(r.nom) + (r.nom_ar ? ' <span class="hint" dir="rtl">' + esc(r.nom_ar) + '</span>' : '') + (r.actif ? '' : ' <span class="badge badge-off">Désactivé</span>') + '</td><td>' + esc(r.categorie) + '</td><td class="text-right">' + r.base_personnes + ' pers.</td><td class="text-right">' + r.lignes.length + '</td>' +
          (D.showPrix ? '<td class="text-right">' + money(r.cout_personne) + '</td>' : '') + '<td class="text-right whitespace-nowrap"><button class="btn btn-sm" data-r="' + esc(r.recette_id) + '">' + (canEdit ? 'Modifier' : 'Voir') + '</button></td></tr>';
      }).join('') + '</tbody></table></div>' : '<div class="panel p-8 text-center hint">' + (D.recettes.length ? 'Aucun plat ne correspond à la recherche.' : 'Aucun plat pour le moment. ' + (canEdit ? 'Créez la première recette avec « Nouveau plat ».' : '')) + '</div>';
    document.querySelectorAll('#rc-list [data-r]').forEach(function (b) { b.onclick = function () { edit(D.recettes.find(function (r) { return r.recette_id === b.dataset.r; })); }; });
  }

  function edit(r) {
    const isNew = !r; r = r || { base_personnes: 100, categorie: 'Plat', actif: true, lignes: [] };
    const label = function (x) { return x.code + ' - ' + x.designation; }, byLabel = {}; D.produits.forEach(function (x) { byLabel[label(x)] = x; });
    const dis = canEdit ? '' : ' disabled';
    const p = openModal({ title: isNew ? 'Nouveau plat' : esc(r.nom), wide: true,
      body: '<datalist id="dl-rprod">' + D.produits.map(function (x) { return '<option value="' + esc(label(x)) + '">'; }).join('') + '</datalist>' +
        '<form class="grid gap-4 py-2" novalidate><div class="grid sm:grid-cols-2 gap-4">' + uiFld('Nom du plat', 'r_nom', r.nom || '') + uiFld('Nom en arabe (facultatif)', 'r_ar', r.nom_ar || '') + '</div>' +
        '<div class="grid sm:grid-cols-3 gap-4">' + uiSel('Catégorie', 'r_cat', D.categories.map(function (c) { return [c, c]; }), r.categorie) +
          uiFld('Quantités saisies pour (personnes)', 'r_base', r.base_personnes, { type: 'number', hint: '100 par défaut. Changez-le si vos chefs pensent pour 50 ou 200.' }) + '<div class="flex items-end pb-2">' + uiChk('r_actif', 'Plat actif', r.actif) + '</div></div>' +
        '<div class="overflow-x-auto"><table class="tbl"><thead><tr><th>Ingrédient</th><th style="width:9rem">Quantité</th><th style="width:5rem">Unité</th><th style="width:9rem" class="text-right">Par personne</th><th></th></tr></thead><tbody id="r-body"></tbody></table></div>' +
        (canEdit ? '<div><button type="button" class="btn btn-sm" id="r-add">Ajouter un ingrédient</button></div>' : '') +
        '<div>' + '<label class="label" for="r_note">Note de préparation (facultatif)</label><textarea class="input" id="r_note" rows="2"' + dis + '>' + esc(r.note || '') + '</textarea></div></form>',
      footer: '<button class="btn" data-c2>Fermer</button>' + (canEdit && !isNew ? '<button class="btn btn-danger" id="r-del">Supprimer</button>' : '') + (canEdit ? '<button class="btn btn-primary" id="r-save">Enregistrer</button>' : '') });
    const body = p.querySelector('#r-body'), base = function () { return Number(p.querySelector('#r_base').value) || 0; };
    function line(l) {
      const tr = document.createElement('tr'), pr = l && D.produits.find(function (x) { return x.produit_id === l.produit_id; });
      tr.innerHTML = '<td><input class="input r-p" list="dl-rprod" value="' + esc(pr ? label(pr) : '') + '" aria-label="Ingrédient"' + dis + '></td><td><input class="input r-q" type="number" min="0" step="any" value="' + (l ? l.quantite : '') + '" aria-label="Quantité"' + dis + '></td>' +
        '<td class="r-u hint">' + esc(pr ? pr.unite : '') + '</td><td class="text-right r-pp"></td><td>' + (canEdit ? '<button type="button" class="btn btn-sm btn-danger r-x">Retirer</button>' : '') + '</td>';
      body.appendChild(tr);
      const upd = function () {
        const pr2 = byLabel[tr.querySelector('.r-p').value], q = Number(tr.querySelector('.r-q').value), b = base();
        tr.querySelector('.r-u').textContent = pr2 ? pr2.unite : '';
        tr.querySelector('.r-pp').textContent = pr2 && q > 0 && b > 0 ? n3(q / b) + ' ' + pr2.unite : '';
      };
      tr.querySelector('.r-p').onchange = upd; tr.querySelector('.r-q').oninput = upd; upd();
      const x = tr.querySelector('.r-x'); if (x) x.onclick = function () { tr.remove(); };
    }
    r.lignes.forEach(line); if (canEdit && !r.lignes.length) { line(); line(); }
    p.querySelector('#r_base').oninput = function () { body.querySelectorAll('tr').forEach(function (tr) { tr.querySelector('.r-q').oninput(); }); };
    p.querySelector('[data-c2]').onclick = closeModal;
    if (canEdit) {
      p.querySelector('#r-add').onclick = function () { line(); };
      p.querySelector('#r-save').onclick = function (ev) {
        uiGuard(ev.target, async function () {
          const lignes = [];
          body.querySelectorAll('tr').forEach(function (tr) {
            const pv = tr.querySelector('.r-p').value.trim(), q = tr.querySelector('.r-q').value; if (!pv && !q) return;
            const pr = byLabel[pv]; if (!pr) throw new Error('Choisissez chaque ingrédient dans la liste proposée.');
            lignes.push({ produit_id: pr.produit_id, quantite: q });
          });
          await api('recettes.save', { recette_id: r.recette_id, nom: p.querySelector('#r_nom').value, nom_ar: p.querySelector('#r_ar').value, categorie: p.querySelector('#r_cat').value,
            base_personnes: p.querySelector('#r_base').value, actif: p.querySelector('#r_actif').checked, note: p.querySelector('#r_note').value, lignes: lignes });
          closeModal(); toast('Plat enregistré.'); D = await api('recettes.bootstrap'); render();
        });
      };
      const del = p.querySelector('#r-del');
      if (del) del.onclick = async function (ev) {
        if (!(await ask('Supprimer ce plat ? S\'il a déjà servi dans un menu, il sera seulement désactivé.', 'Supprimer'))) return;
        uiGuard(ev.target, async function () { const res = await api('recettes.remove', { recette_id: r.recette_id }); closeModal(); toast(res === 'desactive' ? 'Plat désactivé (déjà utilisé dans un menu).' : 'Plat supprimé.'); D = await api('recettes.bootstrap'); render(); });
      };
    }
  }
})();
</script>
