<?php http_response_code(404); exit; ?>
<div id="ef-root">
  <div class="mb-5"><h1 class="display text-2xl">Effectifs</h1>
    <p class="hint">Prévus : effectif par défaut du site, modifiable chaque jour. Préparés : pré-remplis avec les prévus, ils servent de base aux sorties de stock et à l'attachement du client. Servis et facturés : repris automatiquement de l'attachement signé.</p></div>
  <div class="panel p-4 mb-5 flex flex-wrap items-end gap-3">
    <div id="ef-site-box" class="hidden"><label class="label" for="ef-site">Site</label><select class="input" id="ef-site"></select></div>
    <div><label class="label" for="ef-date">Date</label><input class="input" id="ef-date" type="date"></div>
    <label class="flex items-center gap-2 mb-2"><input type="checkbox" id="ef-all"> <span class="text-sm">Afficher tous les repas</span></label>
  </div>
  <div id="ef-form"></div>
</div>

<script>
(function () {
  let D = null, canEdit = false, tous = false;
  const $e = function (id) { return document.getElementById(id); };

  window.moduleInit = async function (o) { canEdit = o.canEdit; await reload({}); };
  async function reload(p) { D = await api('effectifs.bootstrap', p); canEdit = canEdit && D.canEdit; render(); }

  function render() {
    const box = $e('ef-site-box');
    if (D.sites.length > 1) {
      box.classList.remove('hidden');
      $e('ef-site').innerHTML = D.sites.map(function (x) { return '<option value="' + esc(x.site_id) + '"' + (x.site_id === D.site_id ? ' selected' : '') + '>' + esc(x.nom) + '</option>'; }).join('');
      $e('ef-site').onchange = function (e) { reload({ site_id: e.target.value, date: $e('ef-date').value }); };
    } else box.classList.add('hidden');
    $e('ef-date').value = D.date; $e('ef-date').onchange = function (e) { reload({ site_id: D.site_id, date: e.target.value }); };
    $e('ef-all').checked = tous; $e('ef-all').onchange = function (e) { tous = e.target.checked; render(); };
    const futur = D.date > todayIso();
    $e('ef-form').innerHTML = D.clients.map(function (c, ci) {
      const lignes = c.lignes.filter(function (l) { return tous || l.prevus !== '' || l.prepares !== '' || l.servis != null; });
      const inp = function (id, v, off) { return '<input class="input ef-n" type="number" min="0" step="1" id="' + id + '" value="' + (v === '' || v == null ? '' : v) + '"' + (canEdit && !off ? '' : ' disabled') + '>'; };
      return '<div class="panel p-5 mb-4" data-c="' + esc(c.client_id) + '"><div class="flex flex-wrap items-center justify-between gap-2 mb-3"><h2 class="display text-lg">' + (D.clients.length > 1 || c.nom ? 'Client : ' + esc(c.nom) : 'Effectifs') + '</h2>' +
        '<span class="badge">' + (c.signe ? 'Attachement signé : chiffres définitifs' : 'Attachement non signé : chiffres provisoires') + '</span></div>' +
        (lignes.length ? '<div class="overflow-x-auto"><table class="tbl"><thead><tr><th>Repas</th><th style="width:8rem">Prévus</th><th style="width:8rem">Préparés</th><th style="width:11rem" class="text-right">Servis et facturés</th><th style="width:7rem" class="text-right">Écart</th></tr></thead><tbody>' +
          lignes.map(function (l) {
            const ecart = l.servis != null && l.prepares !== '' ? l.servis - l.prepares : null;
            return '<tr data-r="' + esc(l.repas_type) + '"><td>' + esc(l.libelle) + (l.prevus_defaut !== '' ? ' <span class="hint">défaut ' + l.prevus_defaut + '</span>' : '') + '</td><td>' + inp('p-' + ci + '-' + l.repas_type, l.prevus) + '</td><td>' + inp('a-' + ci + '-' + l.repas_type, l.prepares, futur) + '</td>' +
              '<td class="text-right">' + (l.servis == null ? '<span class="hint">à la signature</span>' : '<b>' + l.servis + '</b>') + '</td><td class="text-right" style="color:' + (ecart ? 'var(--danger)' : 'inherit') + '">' + (ecart == null ? '' : (ecart > 0 ? '+' : '') + ecart) + '</td></tr>';
          }).join('') + '</tbody></table></div>' : '<p class="hint py-3">Aucun effectif prévu pour ce client. Renseignez l\'effectif par défaut dans Configuration → Sites et personnel, ou cochez « Afficher tous les repas ».</p>') + '</div>';
    }).join('') + (canEdit ? '<div class="flex justify-end"><button class="btn btn-primary" id="ef-save">Enregistrer</button></div>' : '');
    if (canEdit) $e('ef-save').onclick = save;
  }

  function save(ev) {
    uiGuard(ev.target, async function () {
      const clients = D.clients.map(function (c, ci) {
        return { client_id: c.client_id, lignes: c.lignes.map(function (l) {
          const p = $e('p-' + ci + '-' + l.repas_type), a = $e('a-' + ci + '-' + l.repas_type);
          return p || a ? { repas_type: l.repas_type, prevus: p ? p.value : '', prepares: a && !a.disabled ? a.value : '' } : null;
        }).filter(Boolean) };
      });
      await api('effectifs.save', { site_id: D.site_id, date: D.date, clients: clients });
      toast('Effectifs enregistrés.'); await reload({ site_id: D.site_id, date: D.date });
    });
  }
})();
</script>
