<?php http_response_code(404); exit; ?>
<div id="rp-root">
  <div class="mb-5"><h1 class="display text-2xl">Rapports</h1>
    <p class="hint">Choisissez un rapport, réglez la période, le site et le client, puis consultez-le à l'écran ou téléchargez-le en PDF (mise en page) ou en Excel (listing). Vous ne voyez que les rapports et les sites auxquels vous avez droit.</p></div>
  <div class="panel p-4 mb-4">
    <div class="grid md:grid-cols-5 gap-3 items-end">
      <div class="md:col-span-2"><label class="label" for="rp-rap">Rapport</label><select class="input" id="rp-rap"></select></div>
      <div><label class="label" for="rp-du">Du</label><input class="input" id="rp-du" type="date"></div>
      <div><label class="label" for="rp-au">Au</label><input class="input" id="rp-au" type="date"></div>
      <div id="rp-box-site"><label class="label" for="rp-site">Site</label><select class="input" id="rp-site"></select></div>
      <div id="rp-box-cli"><label class="label" for="rp-cli">Client</label><select class="input" id="rp-cli"></select></div>
      <div class="md:col-span-5 flex flex-wrap items-center gap-2"><button class="btn btn-primary" id="rp-go">Afficher</button><span class="hint" id="rp-aide"></span>
        <span class="ml-auto flex gap-2"><button class="btn" id="rp-pdf" disabled>Télécharger PDF</button><button class="btn" id="rp-xl" disabled>Télécharger Excel</button></span></div>
    </div>
  </div>
  <div id="rp-out"></div>
  <div class="panel p-4 mt-6"><h3 class="display text-base mb-1">Vérifier une signature électronique</h3><p class="hint mb-2">Saisissez le code imprimé sur un document (ex. 3FA9-01BC-77D2) : l'application confirme qui a signé, en quelle qualité et quand.</p>
    <div class="flex flex-wrap gap-2 items-end"><div><label class="label" for="rp-code">Code de la signature</label><input class="input" id="rp-code" placeholder="XXXX-XXXX-XXXX"></div><button class="btn" id="rp-verif">Vérifier</button></div><p class="mt-2 text-sm" id="rp-verif-res"></p></div>
</div>

<script>
(function () {
  let D = null, R = null;
  const $r = function (id) { return document.getElementById(id); };
  const cell = function (v, t) {
    if (v === '' || v == null) return '';
    if (t === 'date') return dateFr(v);
    if (t === 'money') return money(v);
    if (t === 'qty') return Number(v).toLocaleString('fr-FR', { maximumFractionDigits: 3 });
    if (t === 'int') return Number(v).toLocaleString('fr-FR', { maximumFractionDigits: 0 });
    return String(v);
  };

  const ROLE_SIG = { prestataire: 'représentant du prestataire', validation: 'validation', demandeur: 'demandeur', sortie: 'validation de la sortie', versement: 'versement', recu: 'réception des fonds', declarant: 'déclarant', redacteur: 'rédacteur' };

  window.moduleInit = async function () {
    D = await api('rapports.bootstrap');
    if (!D.rapports.length) { $r('rp-out').innerHTML = '<div class="panel p-8 text-center hint">Aucun rapport n\'est ouvert à votre profil. Contactez le Gérant.</div>'; $r('rp-go').disabled = true; return; }
    $r('rp-rap').innerHTML = D.groupes.map(function (g) {
      const l = D.rapports.filter(function (r) { return r.groupe === g; });
      return l.length ? '<optgroup label="' + esc(g) + '">' + l.map(function (r) { return '<option value="' + esc(r.id) + '">' + esc(r.libelle) + '</option>'; }).join('') + '</optgroup>' : '';
    }).join('');
    $r('rp-site').innerHTML = (D.sites.length > 1 ? '<option value="">Tous mes sites</option>' : '') + D.sites.map(function (x) { return '<option value="' + esc(x.site_id) + '">' + esc(x.nom) + '</option>'; }).join('');
    $r('rp-cli').innerHTML = '<option value="">Tous les clients</option>' + D.clients.map(function (x) { return '<option value="' + esc(x.client_id) + '">' + esc(x.nom) + '</option>'; }).join('');
    $r('rp-du').value = D.du; $r('rp-au').value = D.au;
    $r('rp-rap').onchange = filtres; filtres();
    $r('rp-verif').onclick = function (ev) { uiGuard(ev.target, async function () { const r = await api('signature.verifier', { code: $r('rp-code').value }); $r('rp-verif-res').innerHTML = r.valide ? '<b style="color:#1a6b4a">Signature authentique</b> : ' + esc(r.nom) + ' (' + esc(r.poste) + '), ' + esc(ROLE_SIG[r.role] || r.role) + ', le ' + esc(dateFr(r.date)) + '.' : '<b style="color:var(--danger)">Code inconnu ou signature altérée.</b>'; }); };
    $r('rp-go').onclick = go; $r('rp-pdf').onclick = pdf; $r('rp-xl').onclick = excel;
  };

  // Seuls les filtres utiles au rapport choisi sont proposés
  function filtres() {
    const r = D.rapports.find(function (x) { return x.id === $r('rp-rap').value; }) || { filtres: [], aide: '' };
    const on = function (k) { return r.filtres.indexOf(k) >= 0; };
    $r('rp-du').parentNode.style.display = $r('rp-au').parentNode.style.display = on('periode') ? '' : 'none';
    $r('rp-box-site').style.display = on('site') && D.sites.length ? '' : 'none';
    $r('rp-box-cli').style.display = on('client') ? '' : 'none';
    $r('rp-aide').textContent = r.aide; R = null; $r('rp-pdf').disabled = $r('rp-xl').disabled = true; $r('rp-out').innerHTML = '';
  }

  function go(ev) {
    uiGuard(ev.target, async function () {
      R = await api('rapports.run', { rapport: $r('rp-rap').value, du: $r('rp-du').value, au: $r('rp-au').value, site_id: $r('rp-box-site').style.display === 'none' ? '' : $r('rp-site').value, client_id: $r('rp-box-cli').style.display === 'none' ? '' : $r('rp-cli').value });
      draw(); $r('rp-pdf').disabled = $r('rp-xl').disabled = !R.rows.length;
    });
  }

  const sousTitre = function () {
    const f = R.filtres, o = [];
    if ($r('rp-du').parentNode.style.display !== 'none') o.push('du ' + dateFr(f.du) + ' au ' + dateFr(f.au));
    if ($r('rp-box-site').style.display !== 'none') o.push(f.site);
    if (f.client) o.push('client : ' + f.client);
    return o.join(' · ');
  };

  function draw() {
    $r('rp-out').innerHTML = '<div class="panel p-4 mb-3"><h2 class="display text-lg">' + esc(R.titre) + '</h2><p class="hint">' + esc(sousTitre()) + ' · ' + R.nb + ' ligne(s)</p></div>' +
      (R.refs && R.refs.length ? '<p class="hint mb-2">Cliquez sur une ligne pour ouvrir le document (bon, fiche) et le télécharger en PDF.</p>' : '') + (R.rows.length ? '<div class="panel overflow-x-auto"><table class="tbl"><thead><tr>' + R.cols.map(function (c) { return '<th' + (/^(money|qty|int)$/.test(c.t) ? ' class="text-right"' : '') + '>' + esc(c.h) + '</th>'; }).join('') + '</tr></thead><tbody>' +
        R.rows.map(function (r, ri) { const ref = (R.refs || [])[ri]; return '<tr' + (ref ? ' class="rp-open" data-ref="' + esc(ref) + '" tabindex="0" title="Ouvrir le document" style="cursor:pointer"' : '') + '>' + R.cols.map(function (c, i) { const num = /^(money|qty|int)$/.test(c.t); return '<td' + (num ? ' class="text-right"' : c.t === 'gras' ? ' class="font-semibold"' : '') + '>' + esc(cell(r[i], c.t)) + '</td>'; }).join('') + '</tr>'; }).join('') + '</tbody>' +
        (R.totaux.length ? '<tfoot>' + R.totaux.map(function (r) { return '<tr>' + R.cols.map(function (c, i) { const num = /^(money|qty|int)$/.test(c.t); return '<td class="font-semibold' + (num ? ' text-right' : '') + '">' + esc(r[i] === '' ? '' : (num ? cell(r[i], c.t) : r[i])) + '</td>'; }).join('') + '</tr>'; }).join('') + '</tfoot>' : '') + '</table></div>'
        : '<div class="panel p-8 text-center hint">Aucune donnée pour ces filtres.</div>');
  }

  document.addEventListener('click', function (e) { const tr = e.target.closest && e.target.closest('#rp-out tr.rp-open'); if (tr) ouvrir(tr.dataset.ref); });
  document.addEventListener('keydown', function (e) { if (e.key === 'Enter') { const tr = e.target.closest && e.target.closest('#rp-out tr.rp-open'); if (tr) ouvrir(tr.dataset.ref); } });

  // Fiche du document (bon de livraison, commande, attachement…) avec son PDF ; le serveur revérifie les droits
  async function ouvrir(ref) {
    let d; try { d = await api('rapports.document', { ref: ref }); } catch (e) { toast(e.message, 'error'); return; }
    const num = function (c) { return /^(money|qty|int)$/.test(c.t); }, mv = function (v) { v = String(v); return /^\d{4}-\d{2}-\d{2}$/.test(v) ? dateFr(v) : v; };
    const m = openModal({ title: d.titre, wide: true,
      body: '<div class="grid sm:grid-cols-2 gap-x-6 gap-y-1 mb-3 text-sm">' + d.meta.filter(function (x) { return x[1] !== '' && x[1] != null; }).map(function (x) { return '<div><span class="hint">' + esc(x[0]) + ' : </span><b>' + esc(String(x[1])) + '</b></div>'; }).join('') + '</div>' +
        (d.rows.length ? '<div class="overflow-x-auto"><table class="tbl"><thead><tr>' + d.cols.map(function (c) { return '<th' + (num(c) ? ' class="text-right"' : '') + '>' + esc(c.h) + '</th>'; }).join('') + '</tr></thead><tbody>' +
          d.rows.map(function (r) { return '<tr>' + d.cols.map(function (c, i) { return '<td' + (num(c) ? ' class="text-right"' : '') + '>' + esc(cell(r[i], c.t)) + '</td>'; }).join('') + '</tr>'; }).join('') + '</tbody></table></div>' : '<p class="hint">Aucune ligne.</p>') +
        (d.notes ? '<p class="mt-3 text-sm" style="white-space:pre-line">' + esc(d.notes) + '</p>' : '') +
        ((d.sceaux || []).length ? '<div class="mt-3 text-sm"><b>Signatures électroniques</b><ul class="mt-1">' + d.sceaux.map(function (x) { return '<li>' + esc(x.nom) + ' (' + esc(x.poste) + ') — ' + esc(ROLE_SIG[x.role] || x.role) + ', le ' + esc(dateFr(x.date)) + ' · code <b>' + esc(x.code) + '</b></li>'; }).join('') + '</ul></div>' : ''),
      footer: '<button class="btn" data-no>Fermer</button><button class="btn btn-primary" id="rp-doc-pdf">Télécharger PDF</button>' });
    m.querySelector('[data-no]').onclick = closeModal;
    m.querySelector('#rp-doc-pdf').onclick = function () {
      printDoc({ titre: d.titre, fichier: d.fichier, date: d.date, meta: d.meta.filter(function (x) { return x[1] !== '' && x[1] != null; }).map(function (x) { return [x[0], mv(x[1])]; }),
        cols: d.cols.map(function (c) { return { h: c.h, r: num(c) }; }), rows: d.rows.map(function (r) { return d.cols.map(function (c, i) { return cell(r[i], c.t); }); }), notes: [d.notes || '', (d.sceaux || []).map(function (x) { return 'Signé électroniquement : ' + x.nom + ' (' + x.poste + '), ' + (ROLE_SIG[x.role] || x.role) + ', le ' + dateFr(x.date) + ' · code ' + x.code; }).join('\n')].filter(Boolean).join('\n'), signatures: d.signatures || [] });
    };
  }

  const fichier = function () { return 'RAPPORT-' + R.id + '-' + R.filtres.du + '_' + R.filtres.au; };

  function pdf() {
    if (!R) return;
    const n = R.cols.length, S = sousTitre();
    // Au-delà de 9 colonnes, le PDF A4 devient illisible : on garde les colonnes principales et l'on renvoie le détail vers l'Excel
    const idx = R.cols.map(function (c, i) { return i; }).slice(0, 9);
    printDoc({ titre: R.titre, fichier: fichier(), date: todayIso(), meta: [['Période', $r('rp-du').parentNode.style.display === 'none' ? 'Situation du jour' : dateFr(R.filtres.du) + ' au ' + dateFr(R.filtres.au)], ['Site', R.filtres.site]].concat(R.filtres.client ? [['Client', R.filtres.client]] : [], [['Lignes', String(R.nb)]]),
      cols: idx.map(function (i) { return { h: R.cols[i].h, r: /^(money|qty|int)$/.test(R.cols[i].t) }; }),
      rows: R.rows.map(function (r) { return idx.map(function (i) { return cell(r[i], R.cols[i].t); }); }),
      totaux: [],
      notes: (n > idx.length ? 'Ce document présente les ' + idx.length + ' premières colonnes ; le listing complet est disponible en Excel.\n' : '') + (R.totaux.length ? 'Totaux : ' + R.cols.map(function (c, i) { const v = R.totaux[0][i]; return v !== '' && i > 1 && /^(money|qty|int)$/.test(c.t) ? c.h + ' = ' + cell(v, c.t) : ''; }).filter(Boolean).join(' · ') : ''),
      signatures: [] });
  }

  function excel() {
    if (!R) return;
    xlsxDownload({ fichier: fichier(), feuilles: [{ nom: R.titre.slice(0, 28), titre: R.titre, sousTitre: 'Édité le ' + dateFr(todayIso()) + ' · ' + sousTitre(), cols: R.cols, rows: R.rows, totaux: R.totaux }] });
  }
})();
</script>
