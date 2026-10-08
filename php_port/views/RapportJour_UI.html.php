<?php http_response_code(404); exit; ?>
<div id="rj-root">
  <div class="flex flex-wrap items-end justify-between gap-3 mb-5">
    <div><h1 class="display text-2xl">Rapport quotidien</h1>
      <p class="hint">Chaque base transmet chaque jour son rapport à la Direction. Les chiffres viennent de l'application ; ajoutez le personnel absent, un commentaire et les actions correctives, puis transmettez.</p></div>
    <span id="rj-pdf-box"></span>
  </div>
  <div class="panel p-4 mb-4 flex flex-wrap items-end gap-3" id="rj-filtres"></div>
  <div id="rj-suivi"></div>
  <div id="rj-body"></div>
</div>

<script>
(function () {
  let D = null;
  const $r = function (id) { return document.getElementById(id); };
  const ST = { ABSENT: ['Non transmis', 'background:#f3d5cd;color:#8a2a17'], BROUILLON: ['Brouillon', 'background:#f6e7c8;color:#7a5410'], TRANSMIS: ['Transmis', ''] };
  const nb = function (v) { return v == null || v === '' ? '—' : Number(v).toLocaleString('fr-FR', { maximumFractionDigits: 2 }); };

  window.moduleInit = async function () { await load({}); };
  async function load(p) { D = await api('rapportJour.jour', p); render(); }

  function lignes() {
    const a = D.auto, s = D.saisie || {};
    return [['Effectif prévu', nb(a.effectif_prevu)], ['Effectif réel', nb(a.effectif_reel)], ['Petit-déjeuner', nb(a.petit_dejeuner)], ['Déjeuner', nb(a.dejeuner)], ['Dîner', nb(a.diner)], ['Repas total', nb(a.repas_total)],
      ['Incidents déclarés', nb(a.incidents)], ['Réclamations', nb(a.reclamations)], ['Incidents non clos / actions en retard', nb(a.incidents_ouverts) + ' / ' + nb(a.actions_en_retard)],
      ['Ruptures', a.nb_ruptures ? a.nb_ruptures + ' : ' + a.ruptures.join(', ') : 'Aucune'], ['Températures', a.temperatures],
      ['État des stocks', nb(a.stock_references) + ' référence(s) en stock · valeur ' + (a.stock_valeur === '' ? '—' : money(a.stock_valeur))], ['Pertes du jour', money(a.pertes_valeur)],
      ['PRJ du jour', a.prj == null ? '—' : money(a.prj) + (a.objectif_prj ? ' (objectif ' + money(a.objectif_prj) + ')' : '')], ['Personnel absent', s.personnel_absent === '' || s.personnel_absent == null ? '—' : nb(s.personnel_absent)]];
  }

  function render() {
    const s = D.saisie || {}, st = s.statut === 'TRANSMIS' ? 'TRANSMIS' : (s.statut === 'BROUILLON' ? 'BROUILLON' : 'ABSENT'), edit = D.canEdit && !D.fige;
    $r('rj-filtres').innerHTML = (D.sites.length > 1 ? '<div><label class="label" for="rj-site">Site</label><select class="input" id="rj-site">' + D.sites.map(function (x) { return '<option value="' + esc(x.site_id) + '"' + (x.site_id === D.site_id ? ' selected' : '') + '>' + esc(x.nom) + '</option>'; }).join('') + '</select></div>' : '') +
      uiFld('Date', 'rj-date', D.date, { type: 'date' }) + '<span class="badge ml-auto" style="' + ST[st][1] + '">' + ST[st][0] + '</span>';
    if ($r('rj-site')) $r('rj-site').onchange = function (e) { load({ site_id: e.target.value, date: $r('rj-date').value }); };
    $r('rj-date').onchange = function (e) { load({ site_id: D.site_id, date: e.target.value }); };
    $r('rj-suivi').innerHTML = D.suivi ? '<div class="panel p-4 mb-4"><h3 class="display text-base mb-2">Rapports du ' + esc(dateFr(D.date)) + ' par base</h3><div class="flex flex-wrap gap-2">' + D.suivi.map(function (x) { return '<button class="btn btn-sm" data-s="' + esc(x.site_id) + '">' + esc(x.nom) + ' <span class="badge" style="' + ST[x.statut][1] + '">' + ST[x.statut][0] + '</span></button>'; }).join('') + '</div></div>' : '';
    document.querySelectorAll('#rj-suivi [data-s]').forEach(function (b) { b.onclick = function () { load({ site_id: b.dataset.s, date: D.date }); }; });
    $r('rj-body').innerHTML = '<div class="panel mb-4"><table class="tbl"><thead><tr><th>Indicateur</th><th>Résultat</th></tr></thead><tbody>' + lignes().map(function (l) { return '<tr><td class="font-semibold">' + esc(l[0]) + '</td><td>' + esc(l[1]) + '</td></tr>'; }).join('') + '</tbody></table></div>' +
      '<div class="panel p-4 mb-4"><div class="grid md:grid-cols-3 gap-3 mb-3">' + uiFld('Personnel absent (nombre)', 'rj-abs', s.personnel_absent === '' || s.personnel_absent == null ? '' : s.personnel_absent, { type: 'number' }) + '<div class="md:col-span-2">' + uiFld('Noms / fonctions des absents', 'rj-absd', s.absents_detail || '') + '</div></div>' +
      '<div class="mb-3"><label class="label" for="rj-com">Commentaire de la journée</label><textarea class="input" id="rj-com" rows="3">' + esc(s.commentaire || '') + '</textarea></div>' +
      '<div><label class="label" for="rj-act">Actions correctives / décisions prises</label><textarea class="input" id="rj-act" rows="3">' + esc(s.actions || '') + '</textarea></div></div>' +
      (D.fige ? '<p class="text-sm mb-3">Transmis le ' + esc(dateFr(s.date_transmission)) + ' par <b>' + esc(s.redige_nom) + '</b> (' + esc(s.redige_poste) + ').</p>' : '') +
      '<div class="flex flex-wrap justify-end gap-2">' + (edit ? '<button class="btn" id="rj-save">Enregistrer le brouillon</button><button class="btn btn-primary" id="rj-send">Transmettre à la Direction</button>' : '') + (D.fige && D.canReopen ? '<button class="btn btn-danger" id="rj-reopen">Rouvrir le rapport</button>' : '') + '</div>';
    if (!edit) ['rj-abs', 'rj-absd', 'rj-com', 'rj-act'].forEach(function (i) { $r(i).disabled = true; });
    $r('rj-pdf-box').innerHTML = printBtn('rj-pdf');
    onPrint($r('rj-pdf-box'), 'rj-pdf', function () {
      return { titre: 'Rapport quotidien de la base', fichier: 'RAPPORT-JOUR-' + docSlug(D.site_nom) + '-' + D.date, date: D.date, statut: ST[st][0], meta: [['Site', D.site_nom]].concat(clientMeta(D.site_id), [['Journée du', dateFr(D.date)]]),
        cols: [{ h: 'Indicateur' }, { h: 'Résultat' }], rows: lignes(), notes: [(s.absents_detail ? 'Absents : ' + s.absents_detail : ''), (s.commentaire ? 'Commentaire : ' + s.commentaire : ''), (s.actions ? 'Actions correctives : ' + s.actions : '')].filter(Boolean).join('\n'),
        signatures: [{ label: 'Responsable de base — nom, poste et signature', nom: s.redige_nom, poste: s.redige_poste, sceau: sceauTxt(D.sceaux, 'rapport_jour', s.rj_id, 'redacteur') }, { label: 'Direction des opérations — visa' }] };
    });
    const payload = function () { return { site_id: D.site_id, date: D.date, personnel_absent: $r('rj-abs').value, absents_detail: $r('rj-absd').value, commentaire: $r('rj-com').value, actions: $r('rj-act').value }; };
    if ($r('rj-save')) $r('rj-save').onclick = function (ev) { uiGuard(ev.target, async function () { D = await api('rapportJour.save', payload()); toast('Brouillon enregistré.'); render(); }); };
    if ($r('rj-send')) $r('rj-send').onclick = function (ev) { uiGuard(ev.target, async function () {
      const m = openModal({ title: 'Transmettre le rapport', body: '<p class="hint mb-3">Les chiffres du jour seront figés et le rapport signé. Il ne pourra être modifié que par la Direction des opérations.</p>' + sigBlock('rj-sg', 'Rédacteur du rapport', D.signataires, null, true),
        footer: '<button class="btn" data-no>Annuler</button><button class="btn btn-primary" id="rj-ok">Transmettre</button>' });
      sigWire(m, 'rj-sg', D.signataires); m.querySelector('[data-no]').onclick = closeModal;
      m.querySelector('#rj-ok').onclick = function (e2) { uiGuard(e2.target, async function () { const g = sigRead(m, 'rj-sg'); D = await api('rapportJour.transmettre', Object.assign(payload(), { redige_nom: g.nom, redige_poste: g.poste, esign_pw: g.pw })); closeModal(); toast('Rapport transmis à la Direction.'); render(); }); };
    }); };
    if ($r('rj-reopen')) $r('rj-reopen').onclick = async function (ev) { if (!(await ask('Rouvrir ce rapport ? Les chiffres seront recalculés à la prochaine transmission.', 'Rouvrir'))) return; uiGuard(ev.target, async function () { D = await api('rapportJour.rouvrir', { site_id: D.site_id, date: D.date }); toast('Rapport rouvert.'); render(); }); };
  }
})();
</script>
