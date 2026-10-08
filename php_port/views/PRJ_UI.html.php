<?php http_response_code(404); exit; ?>
<div id="pj-root">
  <div class="mb-5"><h1 class="display text-2xl">Jauge PRJ</h1><p class="hint">Prix de revient journalier du jour, comparé à l'objectif du site. Indicateur en direct — l'attachement mensuel fait foi.</p></div>
  <div class="panel p-4 mb-5 flex flex-wrap items-end gap-3">
    <div id="pj-site-box" class="hidden"><label class="label" for="pj-site">Site</label><select class="input" id="pj-site"></select></div>
    <div><label class="label" for="pj-date">Date</label><input class="input" id="pj-date" type="date"></div>
  </div>
  <div id="pj-body"></div>
</div>

<script>
(function () {
  let D = null;
  const $p = function (id) { return document.getElementById(id); };

  window.moduleInit = async function () { await reload({}); };
  async function reload(p) { D = await api('prj.gauge', p); render(); }

  function render() {
    const box = $p('pj-site-box');
    if (D.sites.length > 1) {
      box.classList.remove('hidden');
      $p('pj-site').innerHTML = D.sites.map(function (x) { return '<option value="' + esc(x.site_id) + '"' + (x.site_id === D.site_id ? ' selected' : '') + '>' + esc(x.nom) + '</option>'; }).join('');
      $p('pj-site').onchange = function (e) { reload({ site_id: e.target.value, date: $p('pj-date').value }); };
    } else box.classList.add('hidden');
    $p('pj-date').value = D.date;
    $p('pj-date').onchange = function (e) { reload({ site_id: D.site_id, date: e.target.value }); };

    if (D.homme_jour <= 0) {
      $p('pj-body').innerHTML = '<div class="panel p-8 text-center hint">Aucun effectif « servis » saisi pour cette date : la jauge ne peut pas être calculée.<br>Renseignez d\'abord les effectifs du jour.</div>';
      return;
    }
    const pct = D.pct_objectif == null ? 0 : Math.min(140, D.pct_objectif);
    const color = D.pct_objectif == null ? 'var(--ok)' : D.pct_objectif >= 100 ? 'var(--danger)' : D.pct_objectif >= D.seuil_alerte_pct ? 'var(--saffron)' : 'var(--ok)';
    $p('pj-body').innerHTML =
      '<div class="panel p-6 mb-5">' +
        '<div class="flex flex-wrap items-end justify-between gap-2 mb-2"><div><div class="hint">PRJ du jour</div><div class="display text-3xl" style="color:' + color + '">' + money(D.prj) + '</div></div>' +
        '<div class="text-right"><div class="hint">Objectif du site</div><div class="display text-xl">' + money(D.objectif_prj) + '</div></div></div>' +
        '<div class="rounded-full overflow-hidden" style="background:#e6e9e1;height:14px"><div style="width:' + pct + '%;background:' + color + ';height:100%;transition:width .3s"></div></div>' +
        '<p class="hint mt-2">' + (D.ecart == null ? 'Objectif non défini pour ce site.' : D.ecart > 0 ? 'Dépassement de ' + money(D.ecart) + ' par homme/jour.' : 'Marge de ' + money(-D.ecart) + ' par homme/jour.') + '</p>' +
      '</div>' +
      '<div class="grid sm:grid-cols-3 gap-4">' +
        '<div class="panel p-4"><div class="hint">Homme/jour (servis)</div><div class="display text-xl">' + D.homme_jour + '</div></div>' +
        '<div class="panel p-4"><div class="hint">Denrées</div><div class="display text-xl">' + money(D.conso_denrees) + '</div></div>' +
        '<div class="panel p-4"><div class="hint">Boissons</div><div class="display text-xl">' + money(D.conso_boissons) + '</div></div>' +
      '</div>' +
      (D.conso_pde > 0 ? '<p class="hint mt-3">Produits dépensables et entretien du jour (hors PRJ) : ' + money(D.conso_pde) + '</p>' : '');
  }
})();
</script>
