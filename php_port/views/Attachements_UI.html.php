<?php http_response_code(404); exit; ?>
<div id="at-root">
  <div class="mb-5"><h1 class="display text-2xl">Attachements</h1><p class="hint">Attachements clients signés (base de facturation) et suivi des coûts (récapitulatif du jour, attachement mensuel par la méthode inventaire).</p></div>
  <div id="at-tabs" role="tablist" class="flex flex-wrap border-b mb-5" style="border-color:var(--line)"></div>
  <div id="at-panel"></div>
</div>

<script>
(function () {
  let D = null, canEdit = false, tab = 'cjour', dayData = null, cj = null, cm = null;
  const $a = function (id) { return document.getElementById(id); };
  const STAT = { BROUILLON: ['Brouillon', ''], VALIDE: ['Validé', ''] };
  function badge(st) { const b = STAT[st] || ['', '']; return '<span class="badge">' + esc(b[0]) + '</span>'; }

  window.moduleInit = async function (o) { canEdit = o.canEdit && !(APP.ctx && APP.ctx.user && APP.ctx.user.site_restreint); D = await api('attachements.bootstrap'); await render(); };

  async function render() {
    $a('at-tabs').innerHTML = [['cjour', 'Client : jour'], ['cmois', 'Client : mois'], ['jour', 'Coûts du jour'], ['mois', 'Coûts du mois']].map(function (t) { return '<button class="tab" role="tab" data-t="' + t[0] + '" aria-selected="' + (tab === t[0]) + '">' + t[1] + '</button>'; }).join('');
    document.querySelectorAll('#at-tabs [data-t]').forEach(function (b) { b.onclick = async function () { tab = b.dataset.t; await render(); }; });
    if (tab === 'cjour') await renderCJ(); else if (tab === 'cmois') await renderCM(); else if (tab === 'jour') await renderJour(); else renderMois();
  }

  // ───────────── Attachement client : jour ─────────────
  const STAT_JOUR = { BROUILLON: 'Brouillon', SIGNE: 'Signé par le client' };
  async function renderCJ(p) {
    const d = cj = await api('attclient.day', p || {}), att = d.att, signe = !!att && att.statut === 'SIGNE', edit = d.canWrite && !d.verrouille && !signe;
    const site = d.sites.length > 1 ? '<div><label class="label" for="cj-site">Site</label><select class="input" id="cj-site">' + d.sites.map(function (x) { return '<option value="' + esc(x.site_id) + '"' + (x.site_id === d.site_id ? ' selected' : '') + '>' + esc(x.nom) + '</option>'; }).join('') + '</select></div>' : '';
    const cli = d.clients.length > 1 ? '<div><label class="label" for="cj-cli">Client</label><select class="input" id="cj-cli">' + d.clients.map(function (x) { return '<option value="' + esc(x.client_id) + '"' + (x.client_id === d.client_id ? ' selected' : '') + '>' + esc(x.nom) + '</option>'; }).join('') + '</select></div>' : '';
    const cell = function (l) {
      return '<tr><td>' + esc(l.fr) + '<div class="hint" dir="rtl" style="text-align:left">' + esc(l.ar) + '</div>' + (l.prepares != null ? '<div class="hint">Préparés : ' + l.prepares + (edit && Number(l.nombre) !== l.prepares ? ' · <b style="color:var(--danger)">écart : motif obligatoire à la signature</b>' : '') + '</div>' : '') + '</td>' +
        '<td style="width:8rem">' + (edit ? '<input class="input text-right" type="number" min="0" step="1" data-c="' + l.code + '" value="' + (l.nombre || '') + '" aria-label="Nombre ' + esc(l.fr) + '">' : '<div class="text-right font-semibold">' + (l.nombre || '') + '</div>') + '</td>' +
        '<td>' + (edit ? '<input class="input" data-o="' + l.code + '" value="' + esc(l.observation) + '" aria-label="Observation ' + esc(l.fr) + '">' : esc(l.observation)) + '</td>' +
        (d.showPrix ? '<td class="text-right hint" style="white-space:nowrap">' + (l.prix_unitaire === '' ? '—' : money(l.prix_unitaire)) + '</td><td class="text-right" style="white-space:nowrap">' + (signe && l.montant !== '' ? money(l.montant) : '') + '</td>' : '') + '</tr>';
    };
    const area = function (id, label, val) { return '<div><label class="label" for="' + id + '">' + label + '</label>' + (edit ? '<textarea class="input" id="' + id + '" rows="4">' + esc(val) + '</textarea>' : '<div class="panel p-3 text-sm" style="min-height:4rem;white-space:pre-wrap">' + esc(val) + '</div>') + '</div>'; };
    $a('at-panel').innerHTML = '<div class="panel p-4 mb-4 flex flex-wrap items-end gap-3">' + site + cli + '<div><label class="label" for="cj-date">Date</label><input class="input" id="cj-date" type="date" value="' + d.date + '"></div>' +
        '<div class="ml-auto flex flex-wrap items-center gap-2"><span class="text-sm"><b>Client :</b> ' + esc(d.client_nom) + '</span><span class="badge">' + esc(signe ? STAT_JOUR.SIGNE : att ? STAT_JOUR.BROUILLON : 'Non saisi') + '</span>' + printBtn('cj-pdf') + '</div></div>' +
      (d.verrouille ? '<p class="hint mb-3">Le mois est validé : cet attachement est verrouillé.</p>' : '') +
      (d.prerempli && edit ? '<p class="hint mb-3">Les nombres sont repris des effectifs préparés du client (à défaut, de l\'effectif par défaut du site). Ils restent modifiables : tout écart avec les préparés doit être expliqué dans l\'observation de la ligne avant la signature. Ajoutez l\'eau minérale et les repas spéciaux, puis enregistrez.</p>' : '') +
      (signe ? '<p class="mb-3 text-sm"><b>Signé pour le client par ' + esc(att.signe_client_nom) + (att.signe_client_qualite ? ' (' + esc(att.signe_client_qualite) + ')' : '') + '</b>' + (att.presta_nom ? ' et pour le prestataire par <b>' + esc(att.presta_nom) + ' (' + esc(att.presta_poste) + ')</b>' : '') + ', enregistré le ' + esc(dateFr(att.date_signature)) + ' par ' + esc(att.signe_par_nom) + '.</p>' : '') +
      '<div class="panel overflow-x-auto mb-4"><table class="tbl"><thead><tr><th>Désignation</th><th class="text-right">Nombre</th><th>Observation</th>' + (d.showPrix ? '<th class="text-right">Prix</th><th class="text-right">Montant</th>' : '') + '</tr></thead><tbody>' + d.lignes.map(cell).join('') + '</tbody>' +
        '<tfoot><tr><td class="font-semibold">Total repas (hors eau)</td><td class="text-right font-semibold" id="cj-total">' + d.total_repas + '</td><td></td>' + (d.showPrix ? '<td></td><td class="text-right font-semibold">' + (d.montant == null ? '' : money(d.montant)) + '</td>' : '') + '</tr></tfoot></table></div>' +
      '<div class="grid md:grid-cols-3 gap-4 mb-4">' + area('cj-extra', 'Sortie en extra', att ? att.sortie_extra : '') + area('cj-oc', 'Observation du client', att ? att.obs_client : '') + area('cj-op', 'Observation du prestataire', att ? att.obs_prestataire : '') + '</div>' +
      '<div class="flex flex-wrap justify-end gap-2">' +
        (edit ? '<button class="btn" id="cj-save">Enregistrer</button>' : '') + (edit && att ? '<button class="btn btn-primary" id="cj-sign">Marquer signé par le client</button>' : '') +
        (signe && d.canReopen && !d.verrouille ? '<button class="btn btn-danger" id="cj-reopen">Rouvrir</button>' : '') + '</div>';
    if (d.sites.length > 1) $a('cj-site').onchange = function (e) { renderCJ({ site_id: e.target.value, date: $a('cj-date').value }); };
    $a('cj-date').onchange = function (e) { renderCJ({ site_id: d.site_id, client_id: d.client_id, date: e.target.value }); };
    if (d.clients.length > 1) $a('cj-cli').onchange = function (e) { renderCJ({ site_id: d.site_id, client_id: e.target.value, date: $a('cj-date').value }); };
    $a('at-panel').querySelectorAll('[data-c]').forEach(function (i) { i.oninput = function () { let t = 0; d.lignes.forEach(function (l) { if (!l.boisson) t += Number(($a('at-panel').querySelector('[data-c="' + l.code + '"]') || {}).value) || 0; }); $a('cj-total').textContent = t; }; });
    const gather = function () {
      return { site_id: d.site_id, client_id: d.client_id, date: d.date, obs_client: ($a('cj-oc') || {}).value || '', obs_prestataire: ($a('cj-op') || {}).value || '', sortie_extra: ($a('cj-extra') || {}).value || '',
        lignes: d.lignes.map(function (l) { return { repas_type: l.code, nombre: (($a('at-panel').querySelector('[data-c="' + l.code + '"]') || {}).value) || 0, observation: (($a('at-panel').querySelector('[data-o="' + l.code + '"]') || {}).value) || '' }; }) };
    };
    if ($a('cj-save')) $a('cj-save').onclick = function (ev) { uiGuard(ev.target, async function () { await api('attclient.saveDay', gather()); toast('Attachement enregistré.'); await renderCJ({ site_id: d.site_id, client_id: d.client_id, date: d.date }); }); };
    if ($a('cj-sign')) $a('cj-sign').onclick = function (ev) {
      uiGuard(ev.target, async function () {
        await api('attclient.saveDay', gather());
        const m = openModal({ title: 'Signature du client', body: '<p class="hint mb-3">Le formulaire papier a été signé par le client. Indiquez le nom du signataire : l\'attachement sera figé et les tarifs de vente du jour enregistrés.</p>' + uiFld('Nom du signataire (client)', 'sg-nom', '') + uiFld('Poste du signataire (client)', 'sg-qual', '', { ph: 'Ex. Responsable base de vie' }) + sigBlock('sg-pr', 'Représentant du prestataire', d.signataires, null, true),
          footer: '<button class="btn" data-no>Annuler</button><button class="btn btn-primary" id="sg-ok">Figer l\'attachement</button>' });
        sigWire(m, 'sg-pr', d.signataires);
        m.querySelector('[data-no]').onclick = function () { closeModal(); renderCJ({ site_id: d.site_id, client_id: d.client_id, date: d.date }); };
        m.querySelector('#sg-ok').onclick = function (e2) { uiGuard(e2.target, async function () { await api('attclient.signDay', { attc_id: att ? att.attc_id : (await api('attclient.day', { site_id: d.site_id, client_id: d.client_id, date: d.date })).att.attc_id, signe_client_nom: m.querySelector('#sg-nom').value, signe_client_qualite: m.querySelector('#sg-qual').value, presta_nom: sigRead(m, 'sg-pr').nom, presta_poste: sigRead(m, 'sg-pr').poste, esign_pw: sigRead(m, 'sg-pr').pw }); closeModal(); toast('Attachement signé et figé.'); await renderCJ({ site_id: d.site_id, client_id: d.client_id, date: d.date }); }); };
      });
    };
    if ($a('cj-reopen')) $a('cj-reopen').onclick = async function (ev) { if (!(await ask('Rouvrir cet attachement signé ? Il redeviendra modifiable.', 'Rouvrir'))) return; uiGuard(ev.target, async function () { await api('attclient.reopenDay', { attc_id: att.attc_id }); toast('Attachement rouvert.'); await renderCJ({ site_id: d.site_id, client_id: d.client_id, date: d.date }); }); };
    $a('cj-pdf').onclick = function () { attFormDownload('jour', Object.assign({}, d, { att: att, lignes: d.lignes })); };
  }

  // ───────────── Attachement client : mois ─────────────
  async function renderCM(p) {
    const d = cm = await api('attclient.month', p || {}), valide = d.statut === 'VALIDE';
    const cli = d.clients.length > 1 ? '<div><label class="label" for="cm-cli">Client</label><select class="input" id="cm-cli">' + d.clients.map(function (x) { return '<option value="' + esc(x.client_id) + '"' + (x.client_id === d.client_id ? ' selected' : '') + '>' + esc(x.nom) + '</option>'; }).join('') + '</select></div>' : '';
    const site = d.sites.length > 1 ? '<div><label class="label" for="cm-site">Site</label><select class="input" id="cm-site">' + d.sites.map(function (x) { return '<option value="' + esc(x.site_id) + '"' + (x.site_id === d.site_id ? ' selected' : '') + '>' + esc(x.nom) + '</option>'; }).join('') + '</select></div>' : '';
    $a('at-panel').innerHTML = '<div class="panel p-4 mb-4 flex flex-wrap items-end gap-3">' + site + cli + '<div><label class="label" for="cm-mois">Mois</label><input class="input" id="cm-mois" type="month" value="' + d.mois + '"></div>' +
        '<div class="ml-auto flex flex-wrap items-center gap-2"><span class="text-sm"><b>Client :</b> ' + esc(d.client_nom) + '</span><span class="badge">' + (valide ? 'Validé' : 'Brouillon') + '</span>' + printBtn('cm-pdf') + '</div></div>' +
      '<div class="grid sm:grid-cols-3 gap-4 mb-4"><div class="panel p-4"><div class="hint">Repas du mois (hors eau)</div><div class="display text-xl">' + d.total_repas + '</div></div>' +
        '<div class="panel p-4"><div class="hint">Jours signés</div><div class="display text-xl">' + d.jours_signes + '</div><div class="hint">' + (d.jours_brouillon ? d.jours_brouillon + ' jour(s) non signé(s), non comptés' : 'Tous les jours saisis sont signés') + '</div></div>' +
        (d.showPrix ? '<div class="panel p-4"><div class="hint">Montant à facturer</div><div class="display text-xl">' + (d.montant == null ? '—' : money(d.montant)) + '</div><div class="hint">aux tarifs figés à chaque signature</div></div>' : '<div></div>') + '</div>' +
      '<div class="panel overflow-x-auto mb-4"><table class="tbl"><thead><tr><th>Date</th>' + d.colonnes.map(function (c) { return '<th class="text-right">' + esc(c.fr) + '</th>'; }).join('') + '<th>Observation</th></tr></thead><tbody>' +
        d.grille.map(function (g) { return '<tr' + (g.statut === '' ? ' style="color:var(--muted)"' : '') + '><td>' + esc(dateFr(g.date)) + (g.statut === 'BROUILLON' ? ' <span class="badge badge-off">non signé</span>' : '') + '</td>' + d.colonnes.map(function (c) { return '<td class="text-right">' + (g.compte[c.code] || '') + '</td>'; }).join('') + '<td>' + esc(g.observation) + '</td></tr>'; }).join('') + '</tbody>' +
        '<tfoot><tr><td class="font-semibold">Total</td>' + d.colonnes.map(function (c) { return '<td class="text-right font-semibold">' + (d.totaux[c.code] || 0) + '</td>'; }).join('') + '<td></td></tr></tfoot></table></div>' +
      (valide && d.presta_nom ? '<p class="text-sm mb-1">Signé pour le client par <b>' + esc(d.client_signataire) + ' (' + esc(d.client_qualite) + ')</b> et pour le prestataire par <b>' + esc(d.presta_nom) + ' (' + esc(d.presta_poste) + ')</b>.</p>' : '') + (valide ? '<p class="text-sm mb-3">Validé' + (d.valide_par_nom ? ' par ' + esc(d.valide_par_nom) : '') + ' le ' + esc(dateFr(d.date_validation)) + (d.decision ? '. Décision : ' + esc(d.decision) : '') + '.</p>' : '') +
      '<div class="flex flex-wrap justify-end gap-2">' + (d.canValidate && !valide ? '<div class="w-full grid md:grid-cols-2 gap-3 text-left">' + sigBlock('cm-cl', 'Signataire du client', [], { nom: d.client_signataire, poste: d.client_qualite }) + sigBlock('cm-pr', 'Représentant du prestataire', d.signataires, null, true) + '</div>' + uiFld('', 'cm-dec', '', { ph: 'Note de validation (facultatif)' }) + '<button class="btn btn-primary" id="cm-val">Valider le mois (définitif)</button>' : '') +
        (valide && d.isAdmin ? '<button class="btn btn-danger" id="cm-reopen">Rouvrir le mois (Gérant)</button>' : '') + '</div>';
    if (d.sites.length > 1) $a('cm-site').onchange = function (e) { renderCM({ site_id: e.target.value, mois: $a('cm-mois').value }); };
    $a('cm-mois').onchange = function (e) { if (e.target.value) renderCM({ site_id: d.site_id, client_id: d.client_id, mois: e.target.value }); };
    if (d.clients.length > 1) $a('cm-cli').onchange = function (e) { renderCM({ site_id: d.site_id, client_id: e.target.value, mois: $a('cm-mois').value }); };
    $a('cm-pdf').onclick = function () { attFormDownload('mois', d); };
    if ($a('cm-val')) sigWire($a('at-panel'), 'cm-pr', d.signataires);
    if ($a('cm-val')) $a('cm-val').onclick = async function (ev) {
      if (!(await ask('Valider définitivement le mois ? Les attachements journaliers signés seront verrouillés.', 'Valider'))) return;
      uiGuard(ev.target, async function () { await api('attclient.validateMonth', { site_id: d.site_id, client_id: d.client_id, mois: d.mois, decision: $a('cm-dec').value, client_signataire: sigRead($a('at-panel'), 'cm-cl').nom, client_qualite: sigRead($a('at-panel'), 'cm-cl').poste, presta_nom: sigRead($a('at-panel'), 'cm-pr').nom, presta_poste: sigRead($a('at-panel'), 'cm-pr').poste, esign_pw: sigRead($a('at-panel'), 'cm-pr').pw }); toast('Mois validé.'); await renderCM({ site_id: d.site_id, client_id: d.client_id, mois: d.mois }); });
    };
    if ($a('cm-reopen')) $a('cm-reopen').onclick = async function (ev) {
      if (!(await ask('Rouvrir ce mois validé ? Il redeviendra modifiable.', 'Rouvrir'))) return;
      uiGuard(ev.target, async function () { await api('attclient.reopenMonth', { site_id: d.site_id, client_id: d.client_id, mois: d.mois }); toast('Mois rouvert.'); await renderCM({ site_id: d.site_id, client_id: d.client_id, mois: d.mois }); });
    };
  }

  // ───────────── Jour (coûts) ─────────────
  async function renderJour(p) {
    dayData = await api('attachements.daily', p || {});
    const d = dayData, box = d.sites.length > 1
      ? '<div><label class="label" for="at-site">Site</label><select class="input" id="at-site">' + d.sites.map(function (x) { return '<option value="' + esc(x.site_id) + '"' + (x.site_id === d.site_id ? ' selected' : '') + '>' + esc(x.nom) + '</option>'; }).join('') + '</select></div>' : '';
    $a('at-panel').innerHTML = '<div class="panel p-4 mb-5 flex flex-wrap items-end gap-3">' + box +
      '<div><label class="label" for="at-date">Date</label><input class="input" id="at-date" type="date" value="' + d.date + '"></div><div class="ml-auto">' + printBtn('at-print') + '</div></div>' +
      '<div class="grid sm:grid-cols-3 gap-4 mb-5">' +
        '<div class="panel p-4"><div class="hint">PRJ du jour</div><div class="display text-xl">' + (d.prj == null ? '—' : money(d.prj)) + '</div><div class="hint">Objectif : ' + money(d.objectif_prj) + '</div></div>' +
        '<div class="panel p-4"><div class="hint">Homme/jour</div><div class="display text-xl">' + d.homme_jour + '</div></div>' +
        '<div class="panel p-4"><div class="hint">Sorties (denrées + boissons)</div><div class="display text-xl">' + money(d.sorties.denrees + d.sorties.boissons) + '</div></div>' +
      '</div>' +
      '<div class="grid md:grid-cols-2 gap-5">' +
        '<div class="panel p-5"><h3 class="display text-lg mb-3">Mouvements de stock du jour</h3><table class="tbl"><tbody>' +
          row_('Entrées (réceptions, achats locaux, cessions reçues)', d.entrees) + row_('Sorties de consommation', d.sorties) + row_('Cessions sorties', d.cessions_sortantes) +
        '</tbody></table></div>' +
        '<div class="panel p-5"><h3 class="display text-lg mb-3">Effectifs du jour</h3>' +
        (d.effectifs.length ? '<table class="tbl"><thead><tr><th>Repas</th><th class="text-right">Prévus</th><th class="text-right">Servis</th></tr></thead><tbody>' +
          d.effectifs.map(function (e) { return '<tr><td>' + esc(e.repas_type) + '</td><td class="text-right">' + esc(e.prevus) + '</td><td class="text-right">' + esc(e.servis) + '</td></tr>'; }).join('') + '</tbody></table>'
          : '<p class="hint">Aucun effectif saisi pour cette date.</p>') + '</div>' +
      '</div>';
    if (d.sites.length > 1) $a('at-site').onchange = function (e) { renderJour({ site_id: e.target.value, date: $a('at-date').value }); };
    $a('at-date').onchange = function (e) { renderJour({ site_id: d.site_id, date: e.target.value }); };
    onPrint($a('at-panel'), 'at-print', function () {
      const site = d.sites.find(function (x) { return x.site_id === d.site_id; }) || {}, tot = function (v) { return money(v.denrees + v.boissons + v.pde); };
      const mv = function (lib, v) { return [lib, money(v.denrees), money(v.boissons), money(v.pde), tot(v)]; };
      return { titre: 'Attachement journalier', fichier: 'ATT-' + docSlug(site.nom) + '-' + d.date, date: d.date, meta: [['Site', site.nom], ['PRJ du jour', d.prj == null ? '—' : money(d.prj)], ['Objectif PRJ', money(d.objectif_prj)], ['Homme/jour', String(d.homme_jour)]].concat(clientMeta(d.site_id)),
        tables: [{ titre: 'Mouvements de stock du jour', cols: [{ h: 'Mouvement' }, { h: 'Denrées', r: true }, { h: 'Boissons', r: true }, { h: 'Prod. dépensables', r: true }, { h: 'Total', r: true }],
            rows: [mv('Entrées (réceptions, achats locaux, cessions reçues)', d.entrees), mv('Sorties de consommation', d.sorties), mv('Cessions sorties', d.cessions_sortantes)] },
          { titre: 'Effectifs du jour', cols: [{ h: 'Repas' }, { h: 'Prévus', r: true }, { h: 'Servis', r: true }], rows: d.effectifs.map(function (e) { return [e.repas_type, String(e.prevus), String(e.servis)]; }) }],
        signatures: ['Intendant — nom et signature', 'Cellule Opérations'] };
    });
  }
  function row_(label, v) { return '<tr><td>' + label + '</td><td class="text-right">' + money(v.denrees + v.boissons + v.pde) + '</td></tr>'; }

  // ───────────── Mois ─────────────
  function renderMois() {
    $a('at-panel').innerHTML = (canEdit ? '<div class="flex justify-end mb-4"><button class="btn btn-primary" id="m-new">Générer un attachement mensuel</button></div>' : '') +
      '<div class="panel overflow-x-auto"><table class="tbl"><thead><tr><th>Mois</th><th>Site</th><th class="text-right">Conso. réelle</th><th class="text-right">PRJ mensuel</th><th>Statut</th><th></th></tr></thead><tbody id="m-body"></tbody></table></div>';
    if (canEdit) $a('m-new').onclick = newMonth;
    $a('m-body').innerHTML = D.attachements.length ? D.attachements.map(function (a) {
      return '<tr><td>' + esc(a.mois) + '</td><td>' + esc(a.site_nom) + '</td><td class="text-right">' + money(a.conso_reelle) + '</td><td class="text-right">' + (a.prj_mensuel === '' ? '—' : money(a.prj_mensuel)) + '</td><td>' + badge(a.statut) + '</td>' +
        '<td class="text-right"><button class="btn btn-sm" data-a="' + esc(a.att_id) + '">Détail</button></td></tr>';
    }).join('') : '<tr><td colspan="6" class="text-center py-10 hint">Aucun attachement mensuel généré.</td></tr>';
    document.querySelectorAll('#m-body [data-a]').forEach(function (b) { b.onclick = function () { detailMonth(D.attachements.find(function (a) { return a.att_id === b.dataset.a; })); }; });
  }

  function newMonth() {
    const now = new Date(), defMois = now.getFullYear() + '-' + String(now.getMonth() + 1).padStart(2, '0');
    const p = openModal({ title: 'Générer un attachement mensuel',
      body: '<form class="grid gap-4 py-2" novalidate>' + uiSel('Site', 'g_site', D.sites.map(function (s) { return [s.site_id, s.nom]; }), D.sites[0] ? D.sites[0].site_id : '') +
        uiFld('Mois', 'g_mois', defMois, { type: 'month' }) +
        '<p class="hint">Régénérer un mois déjà existant (encore au statut Brouillon) recalcule et remplace ses chiffres.</p></form>',
      footer: '<button class="btn" data-c2>Annuler</button><button class="btn btn-primary" id="g-save">Générer</button>' });
    p.querySelector('[data-c2]').onclick = closeModal;
    p.querySelector('#g-save').onclick = function (ev) {
      uiGuard(ev.target, async function () {
        await api('attachements.generateMonth', { site_id: p.querySelector('#g_site').value, mois: p.querySelector('#g_mois').value });
        closeModal(); toast('Attachement mensuel généré.'); D = await api('attachements.bootstrap'); renderMois();
      });
    };
  }

  function detailMonth(a) {
    const canValidate = canEdit && a.statut === 'BROUILLON';
    const canComment = a.statut === 'BROUILLON';
    const p = openModal({ title: 'Attachement ' + esc(a.mois) + ' — ' + esc(a.site_nom), wide: true,
      body: '<div class="grid sm:grid-cols-2 gap-4 py-2 text-sm">' +
        '<div><div class="hint">Stock initial</div><b>' + money(a.inventaire_initial) + '</b></div><div><div class="hint">Stock final</div><b>' + money(a.inventaire_final) + '</b></div>' +
        '<div><div class="hint">Consommation réelle</div><b>' + money(a.conso_reelle) + '</b></div><div><div class="hint">Homme/mois</div><b>' + a.homme_mois + '</b></div>' +
        '<div><div class="hint">PRJ mensuel</div><b>' + (a.prj_mensuel === '' ? '—' : money(a.prj_mensuel)) + '</b></div>' +
        '<div><div class="hint">PRJ mois précédent</div><b>' + (a.prj_mois_precedent === '' ? '—' : money(a.prj_mois_precedent)) + '</b></div></div>' +
        (a.decision_dop ? '<p class="mt-3"><span class="hint">Décision :</span> ' + esc(a.decision_dop) + '</p>' : '') +
        (canComment ? '<div class="mt-4"><label class="label" for="c-com">Commentaire (intendant)</label><textarea class="input" id="c-com" rows="3">' + esc(a.commentaire_intendant) + '</textarea>' +
          '<div class="text-right mt-2"><button class="btn btn-sm" id="c-save">Enregistrer le commentaire</button></div></div>'
          : a.commentaire_intendant ? '<p class="mt-3"><span class="hint">Commentaire intendant :</span> ' + esc(a.commentaire_intendant) + '</p>' : ''),
      footer: (canValidate ? uiFld('Décision', 'v-dec', '', { ph: 'Note de validation (facultatif)' }) + '<button class="btn btn-primary" id="v-approve">Valider (définitif)</button>' : '') + '<button class="btn" data-c2>Fermer</button>' + printBtn('m-print') });
    p.querySelector('[data-c2]').onclick = closeModal;
    onPrint(p, 'm-print', function () {
      const v = function (x) { return x === '' || x == null ? '—' : money(x); };
      return { titre: 'Attachement mensuel', numero: a.mois, fichier: 'ATT-' + docSlug(a.site_nom) + '-' + a.mois, statut: a.statut === 'VALIDE' ? 'Validé' : 'Brouillon', meta: [['Site', a.site_nom]].concat(clientMeta(a.site_id), [['Mois', a.mois]]),
        cols: [{ h: 'Désignation' }, { h: 'Valeur', r: true }],
        rows: [['Stock initial (inventaire)', v(a.inventaire_initial)], ['Stock final (inventaire)', v(a.inventaire_final)], ['Consommation réelle', v(a.conso_reelle)], ['Homme/mois', String(a.homme_mois)],
          ['PRJ mensuel', v(a.prj_mensuel)], ['PRJ du mois précédent', v(a.prj_mois_precedent)], ['Coût matière / chiffre d\'affaires', a.food_cost_ratio === '' || a.food_cost_ratio == null ? '—' : String(a.food_cost_ratio) + ' %']],
        notes: [a.commentaire_intendant ? 'Commentaire de l\'intendant : ' + a.commentaire_intendant : '', a.decision_dop ? 'Décision : ' + a.decision_dop : ''].filter(Boolean).join('\n'),
        signatures: ['Intendant du site', 'Direction des opérations', 'Client'] };
    });
    const cs = p.querySelector('#c-save');
    if (cs) cs.onclick = function (ev) { uiGuard(ev.target, async function () { await api('attachements.commentMonth', { att_id: a.att_id, commentaire: p.querySelector('#c-com').value }); toast('Commentaire enregistré.'); closeModal(); D = await api('attachements.bootstrap'); renderMois(); }); };
    const va = p.querySelector('#v-approve');
    if (va) va.onclick = async function () {
      if (!(await ask('Valider définitivement cet attachement ? Il ne pourra plus être régénéré.', 'Valider'))) return;
      uiGuard(va, async function () { await api('attachements.validateMonth', { att_id: a.att_id, decision_dop: p.querySelector('#v-dec').value }); closeModal(); toast('Attachement validé.'); D = await api('attachements.bootstrap'); renderMois(); });
    };
  }
})();
</script>
