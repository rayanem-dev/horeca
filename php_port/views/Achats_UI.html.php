<?php http_response_code(404); exit; ?>
<div id="ach-root">
  <div class="mb-5">
    <h1 class="display text-2xl">Achats fournisseurs</h1>
    <p class="hint">Achats au prix réel, fournisseurs, règlements et échéances. Chaque achat entre en stock.</p>
  </div>
  <div id="ach-tabs" role="tablist" class="flex flex-wrap border-b mb-5" style="border-color:var(--line)"></div>
  <div id="ach-panel"></div>
</div>

<script>
(function () {
  let D = null, canEdit = false, tab = 'achats', q = '';
  const PAY = ['Chèque', 'Espèces', 'Virement', 'Autre'];
  const STAT = { COMPTANT: ['Comptant', ''], PAYE: ['Payé', ''], A_TERME: ['À terme', 'warn'], PARTIEL: ['Paiement partiel', 'warn'], ANNULE: ['Annulé', 'off'] };
  const on = function (v) { return v === true || String(v).toLowerCase() === 'true'; };
  const $a = function (id) { return document.getElementById(id); };
  const four = function (id) { return D.fournisseurs.find(function (f) { return f.fournisseur_id === id; }); };
  const fName = function (id) { const f = four(id); return f ? f.nom : '—'; };
  const sName = function (id) { const s = D.sites.find(function (x) { return x.site_id === id; }); return s ? s.nom : ''; };
  const badge = function (st) {
    const b = STAT[st]; if (!b) return '';
    return '<span class="badge' + (b[1] === 'off' ? ' badge-off' : '') + '"' + (b[1] === 'warn' ? ' style="background:#f6e7c8;color:#7a5410"' : '') + '>' + b[0] + '</span>';
  };

  window.moduleInit = async function (o) { canEdit = o.canEdit; await reload(); };
  async function reload() { D = await api('achats.bootstrap'); render(); }

  function render() {
    const tabs = [['achats', 'Achats'], ['fournisseurs', 'Fournisseurs']].concat(D.showFinance ? [['dettes', 'Règlements et dettes']] : []);
    $a('ach-tabs').innerHTML = tabs.map(function (t) { return '<button class="tab" role="tab" data-t="' + t[0] + '" aria-selected="' + (tab === t[0]) + '">' + t[1] + '</button>'; }).join('');
    document.querySelectorAll('#ach-tabs [data-t]').forEach(function (b) { b.onclick = function () { tab = b.dataset.t; render(); }; });
    ({ achats: viewAchats, fournisseurs: viewFournisseurs, dettes: viewDettes })[tab]();
  }

  // ───────────── Liste des achats ─────────────
  function viewAchats() {
    $a('ach-panel').innerHTML = '<div class="flex flex-wrap items-end justify-between gap-3 mb-4"><div class="w-full sm:w-80"><label class="label" for="ach-q">Rechercher</label>' +
      '<input class="input" id="ach-q" placeholder="Fournisseur, n° de document, site" value="' + esc(q) + '"></div>' +
      '<div class="flex flex-wrap gap-2"><button class="btn" id="ach-xl">Exporter Excel</button>' + (canEdit ? '<button class="btn btn-primary" id="ach-new">Nouvel achat</button>' : '') + '</div></div>' +
      '<div class="panel overflow-x-auto"><table class="tbl"><thead><tr><th>Date</th><th>Fournisseur</th><th>N° document</th><th>Destination</th><th class="text-right">Total</th>' +
      (D.showFinance ? '<th>Règlement</th>' : '') + '<th></th></tr></thead><tbody id="ach-body"></tbody></table></div><p class="hint mt-2">Les 300 achats les plus récents.</p>';
    $a('ach-q').oninput = function (e) { q = e.target.value; achatRows(); };
    if (canEdit) $a('ach-new').onclick = newAchat;
    $a('ach-xl').onclick = function () { xlsxDownload(xlAchats()); };
    achatRows();
  }
  function achatRows() {
    const s = q.trim().toLowerCase();
    const list = D.achats.filter(function (a) { return !s || (fName(a.fournisseur_id) + ' ' + a.num_document + ' ' + sName(a.site_id)).toLowerCase().indexOf(s) >= 0; });
    $a('ach-body').innerHTML = list.length ? list.map(function (a) {
      return '<tr><td class="whitespace-nowrap">' + dateFr(a.date) + '</td><td class="font-semibold">' + esc(fName(a.fournisseur_id)) + '</td><td>' + esc(a.num_document) + '</td>' +
        '<td>' + (a.type_achat === 'CENTRAL' ? 'Magasin Central' : 'Achat local · ' + esc(sName(a.site_id))) + '</td><td class="text-right">' + money(a.total) + '</td>' +
        (D.showFinance ? '<td>' + badge(a.statut_reglement) + (a.reste > 0 ? '<br><span class="hint">Reste ' + money(a.reste) + '</span>' : '') + '</td>' : '') +
        '<td class="text-right"><button class="btn btn-sm" data-a="' + esc(a.achat_id) + '">Détail</button></td></tr>';
    }).join('') : '<tr><td colspan="7" class="text-center py-10 hint">' + (D.achats.length ? 'Aucun achat ne correspond à la recherche.' : 'Aucun achat enregistré. Ajoutez d\'abord un fournisseur, puis saisissez votre premier achat.') + '</td></tr>';
    document.querySelectorAll('#ach-body [data-a]').forEach(function (b) { b.onclick = function () { detail(b.dataset.a); }; });
  }

  // Journal des achats (Excel) : une ligne par achat ; règlement, payé et reste seulement pour ceux qui voient les finances
  function xlAchats() {
    const F = D.showFinance, label = { COMPTANT: 'Comptant', PAYE: 'Payé', A_TERME: 'À terme', PARTIEL: 'Paiement partiel', ANNULE: 'Annulé' };
    const cols = [{ h: 'Date', t: 'date' }, { h: 'Fournisseur', t: 'gras' }, { h: 'N° document' }, { h: 'Destination' }, { h: 'Total', t: 'money' }]
      .concat(F ? [{ h: 'Règlement' }, { h: 'Payé', t: 'money' }, { h: 'Reste à payer', t: 'money' }, { h: 'Échéance', t: 'date' }] : []);
    const rows = D.achats.map(function (a) {
      return [String(a.date).slice(0, 10), fName(a.fournisseur_id), a.num_document, a.type_achat === 'CENTRAL' ? 'Magasin Central' : 'Achat local — ' + sName(a.site_id), Number(a.total)]
        .concat(F ? [label[a.statut_reglement] || a.statut_reglement, a.paye, a.reste, a.echeance ? String(a.echeance).slice(0, 10) : ''] : []);
    });
    const tot = new Array(cols.length).fill(''); tot[1] = 'TOTAL'; tot[4] = D.achats.reduce(function (t, a) { return t + (a.statut_reglement === 'ANNULE' ? 0 : Number(a.total)); }, 0);
    if (F) { tot[6] = D.achats.reduce(function (t, a) { return t + (a.paye || 0); }, 0); tot[7] = D.achats.reduce(function (t, a) { return t + (a.reste || 0); }, 0); }
    return { fichier: 'JOURNAL-ACHATS-' + todayIso(), feuilles: [{ nom: 'Achats', titre: 'Journal des achats fournisseurs', sousTitre: 'Édité le ' + dateFr(todayIso()) + ' · les achats annulés ne sont pas comptés dans les totaux', cols: cols, rows: rows, totaux: [tot] }] };
  }

  // ───────────── Nouvel achat ─────────────
  function newAchat() {
    if (!D.fournisseurs.some(function (f) { return on(f.actif); })) { toast('Créez d\'abord un fournisseur (onglet Fournisseurs).', 'error'); return; }
    if (!D.produits.length) { toast('Le catalogue est vide : ajoutez des produits d\'abord.', 'error'); return; }
    const intendant = APP.ctx.user.role === 'INTENDANT', byLabel = {};
    const label = function (p) { return p.code + ' - ' + p.designation; };
    D.produits.forEach(function (p) { byLabel[label(p)] = p; });
    const typeOpts = (intendant ? [] : [['CENTRAL', 'Magasin Central']]).concat([['LOCAL', 'Achat local pour un site']]);
    const p = openModal({ title: 'Nouvel achat', wide: true,
      body: '<datalist id="dl-prod">' + D.produits.map(function (x) { return '<option value="' + esc(label(x)) + '">'; }).join('') + '</datalist><form novalidate>' +
        '<div class="grid md:grid-cols-4 gap-4 py-2">' + uiFld('Date', 'a_date', todayIso(), { type: 'date' }) + uiSel('Destination', 'a_type', typeOpts, typeOpts[0][0]) +
        uiSel('Site', 'a_site', D.sites.map(function (s) { return [s.site_id, s.nom]; }), '', { cls: 'hidden' }) +
        uiSel('Fournisseur', 'a_four', D.fournisseurs.filter(function (f) { return on(f.actif); }).map(function (f) { return [f.fournisseur_id, f.nom]; }), '') +
        uiFld('N° du document fournisseur', 'a_doc', '', { hint: 'Facture ou BL.' }) + '</div>' +
        '<div class="overflow-x-auto"><table class="tbl"><thead><tr><th>Produit</th><th style="width:8rem">Quantité</th><th style="width:9rem">Prix unitaire</th><th class="text-right" style="width:9rem">Montant</th><th></th></tr></thead><tbody id="ln-body"></tbody></table></div>' +
        '<div class="flex items-center justify-between mt-2"><button type="button" class="btn btn-sm" id="ln-add">Ajouter une ligne</button><div class="display text-lg">Total : <span id="ln-total">0,00</span></div></div>' +
        '<p class="hint mt-4">Aucun paiement n\'est saisi ici : l\'achat est enregistré à terme, l\'échéance se déduit du délai de paiement du fournisseur, et le service DAF enregistre ensuite le règlement.</p>' +
        '</form>',
      footer: '<button class="btn" data-c2>Annuler</button><button class="btn btn-primary" id="a-save">Enregistrer l\'achat</button>' });
    p.querySelector('[data-c2]').onclick = closeModal;
    const g = function (id) { return p.querySelector('#' + id); };

    function recalc() {
      let t = 0;
      p.querySelectorAll('#ln-body tr').forEach(function (tr) {
        const m = (parseFloat(String(tr.querySelector('.ln-q').value).replace(',', '.')) || 0) * (parseFloat(String(tr.querySelector('.ln-u').value).replace(',', '.')) || 0);
        tr.querySelector('.ln-m').textContent = m.toLocaleString('fr-FR', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); t += m;
      });
      g('ln-total').textContent = money(t);
    }
    function addLine() {
      const tr = document.createElement('tr');
      tr.innerHTML = '<td><input class="input ln-p" list="dl-prod" placeholder="Code ou désignation" aria-label="Produit"><span class="hint ln-un"></span></td>' +
        '<td><input class="input ln-q" type="number" min="0" step="any" aria-label="Quantité"></td><td><input class="input ln-u" type="number" min="0" step="any" aria-label="Prix unitaire"></td>' +
        '<td class="text-right ln-m">0,00</td><td><button type="button" class="btn btn-sm btn-danger ln-x" aria-label="Retirer la ligne">Retirer</button></td>';
      g('ln-body').appendChild(tr);
      tr.oninput = recalc;
      tr.querySelector('.ln-p').onchange = function (e) {
        const pr = byLabel[e.target.value], u = tr.querySelector('.ln-u');
        tr.querySelector('.ln-un').textContent = pr ? 'Unité : ' + pr.unite : '';
        if (pr && u.value === '' && pr.prix_reference !== '' && pr.prix_reference != null) { u.value = pr.prix_reference; recalc(); }
      };
      tr.querySelector('.ln-x').onclick = function () { tr.remove(); recalc(); };
    }
    addLine(); addLine(); addLine();
    g('ln-add').onclick = function () { addLine(); };

    function syncType() { const loc = g('a_type').value === 'LOCAL'; g('a_site').closest('div').classList.toggle('hidden', !loc); }
    g('a_type').onchange = syncType; syncType();
    g('a-save').onclick = function (ev) {
      uiGuard(ev.target, async function () {
        const lignes = [];
        const trs = p.querySelectorAll('#ln-body tr');
        for (let i = 0; i < trs.length; i++) {
          const tr = trs[i], pv = tr.querySelector('.ln-p').value.trim(), qv = tr.querySelector('.ln-q').value, uv = tr.querySelector('.ln-u').value;
          if (!pv && !qv && !uv) continue;
          const pr = byLabel[pv];
          if (!pr) throw new Error('Ligne ' + (i + 1) + ' : choisissez le produit dans la liste proposée.');
          lignes.push({ produit_id: pr.produit_id, quantite: qv, prix_achat_reel: uv });
        }
        const payload = { date: g('a_date').value, type_achat: g('a_type').value, site_id: g('a_site').value, fournisseur_id: g('a_four').value, num_document: g('a_doc').value, lignes: lignes };
        const r = await api('achats.save', payload);
        closeModal(); toast('Achat enregistré : ' + money(r.total) + '. Les produits sont entrés en stock.'); await reload();
      });
    };
  }

  // ───────────── Détail d'un achat ─────────────
  async function detail(id) {
    const r = await api('achats.detail', { achat_id: id }).catch(function (e) { toast(e.message, 'error'); return null; });
    if (!r) return;
    const a = r.achat, prod = {};
    D.produits.forEach(function (x) { prod[x.produit_id] = x; });
    const canPay = D.canPay && a.statut_reglement !== 'ANNULE' && a.reste > 0; // seul le DAF enregistre un paiement
    const p = openModal({ title: 'Achat du ' + dateFr(a.date), wide: true,
      body: '<div class="grid md:grid-cols-4 gap-3 text-sm py-2"><div><div class="hint">Fournisseur</div><b>' + esc(fName(a.fournisseur_id)) + '</b></div><div><div class="hint">N° document</div><b>' + esc(a.num_document || '—') + '</b></div>' +
        '<div><div class="hint">Destination</div><b>' + (a.type_achat === 'CENTRAL' ? 'Magasin Central' : esc(sName(a.site_id))) + '</b></div><div><div class="hint">Total</div><b>' + money(a.total) + '</b> ' + (D.showFinance ? badge(a.statut_reglement) : '') + '</div></div>' +
        '<div class="overflow-x-auto"><table class="tbl"><thead><tr><th>Produit</th><th class="text-right">Quantité</th><th class="text-right">Prix unitaire</th><th class="text-right">Montant</th></tr></thead><tbody>' +
        r.lignes.map(function (l) { const pr = prod[l.produit_id]; return '<tr><td>' + esc(pr ? pr.designation : l.produit_id) + '</td><td class="text-right">' + esc(l.quantite) + ' ' + esc(pr ? pr.unite : '') + '</td><td class="text-right">' + money(l.prix_achat_reel) + '</td><td class="text-right">' + money(l.montant) + '</td></tr>'; }).join('') + '</tbody></table></div>' +
        (D.showFinance ? '<h3 class="display mt-5 mb-2">Règlements</h3>' + (r.reglements.length ? '<table class="tbl"><thead><tr><th>Date</th><th>Statut</th><th>Mode</th><th>N° pièce</th><th class="text-right">Montant</th></tr></thead><tbody>' +
          r.reglements.map(function (g) { return '<tr><td>' + dateFr(g.statut === 'PREVU' ? g.echeance : g.date) + '</td><td>' + (g.statut === 'PREVU' ? 'Prévu (échéance)' : g.statut === 'PAYE' ? 'Payé' : 'Annulé') + '</td><td>' + esc(g.mode_paiement) + '</td><td>' + esc(g.num_piece) + '</td><td class="text-right">' + money(g.montant) + '</td></tr>'; }).join('') + '</tbody></table>' : '<p class="hint">Aucun règlement.</p>') +
          '<p class="mt-2 text-sm">Payé : <b>' + money(a.paye) + '</b> · Reste : <b>' + money(a.reste) + '</b></p>' : '') +
        (canPay ? '<div class="panel p-4 mt-4"><h3 class="display mb-3">Enregistrer un règlement</h3><div class="grid md:grid-cols-4 gap-3">' + uiFld('Date', 'r_date', todayIso(), { type: 'date' }) + uiFld('Montant', 'r_m', a.reste, { type: 'number' }) +
          uiSel('Mode', 'r_mode', PAY.map(function (m) { return [m, m]; }), 'Virement') + uiFld('N° de pièce', 'r_piece', '') + '</div><div class="mt-3 text-right"><button class="btn btn-primary" id="r-save">Enregistrer le règlement</button></div></div>' : ''),
      footer: (APP.ctx.user.role === 'ADMIN' && a.statut_reglement !== 'ANNULE' ? '<button class="btn btn-danger mr-auto" id="a-cancel">Annuler cet achat</button>' : '') + '<button class="btn btn-primary" data-c2>Fermer</button>' + printBtn('a-print') });
    p.querySelector('[data-c2]').onclick = closeModal;
    onPrint(p, 'a-print', function () {
      return { titre: 'Facture d\'achat', numero: a.num_document, fichier: docFileName('FACT', a.num_document || a.achat_id), date: a.date, statut: D.showFinance && STAT[a.statut_reglement] ? STAT[a.statut_reglement][0] : '',
        meta: [['Fournisseur', fName(a.fournisseur_id)], ['N° document fournisseur', a.num_document], ['Destination', a.type_achat === 'CENTRAL' ? 'Magasin Central' : 'Achat local — ' + sName(a.site_id)]],
        cols: [{ h: 'Désignation' }, { h: 'Quantité', r: true }, { h: 'Prix unitaire', r: true }, { h: 'Montant', r: true }],
        rows: r.lignes.map(function (l) { const pr = prod[l.produit_id]; return [pr ? pr.designation : l.produit_id, l.quantite + ' ' + (pr ? pr.unite : ''), money(l.prix_achat_reel), money(l.montant)]; }),
        totaux: [['Total', money(a.total)]].concat(D.showFinance ? [['Payé', money(a.paye)], ['Reste à payer', money(a.reste)]] : []),
        signatures: ['Établi par', 'Visa du responsable'] };
    });
    const rs = p.querySelector('#r-save');
    if (rs) rs.onclick = function (ev) {
      uiGuard(ev.target, async function () {
        const v = function (i) { return p.querySelector('#' + i).value; };
        await api('achats.addReglement', { achat_id: a.achat_id, date: v('r_date'), montant: v('r_m'), mode_paiement: v('r_mode'), num_piece: v('r_piece') });
        closeModal(); toast('Règlement enregistré.'); await reload();
      });
    };
    const ca = p.querySelector('#a-cancel');
    if (ca) ca.onclick = async function (ev) {
      if (!(await ask('Annuler cet achat ? Les quantités sortiront du stock et les règlements seront annulés. Cette action est tracée.', 'Annuler l\'achat'))) return;
      uiGuard(ev.target, async function () { await api('achats.cancel', { achat_id: a.achat_id }); closeModal(); toast('Achat annulé.'); await reload(); });
    };
  }

  // ───────────── Fournisseurs ─────────────
  function viewFournisseurs() {
    $a('ach-panel').innerHTML = '<div class="flex justify-end mb-4">' + (canEdit ? '<button class="btn btn-primary" id="f-new">Nouveau fournisseur</button>' : '') + '</div>' +
      '<div class="panel overflow-x-auto"><table class="tbl"><thead><tr><th>Fournisseur</th><th>Contact</th><th>Téléphone</th><th>Délai de paiement</th><th>Statut</th><th></th></tr></thead><tbody>' +
      (D.fournisseurs.length ? D.fournisseurs.map(function (f) {
        return '<tr><td class="font-semibold">' + esc(f.nom) + '<br><span class="hint">' + esc(f.adresse) + '</span></td><td>' + esc(f.contact) + '</td><td>' + esc(f.telephone) + '</td><td>' + (f.delai_paiement_j === '' ? '—' : esc(f.delai_paiement_j) + ' j') + '</td>' +
          '<td>' + (on(f.actif) ? '<span class="badge">Actif</span>' : '<span class="badge badge-off">Inactif</span>') + '</td><td class="text-right">' + (canEdit ? '<button class="btn btn-sm" data-f="' + esc(f.fournisseur_id) + '">Modifier</button>' : '') + '</td></tr>';
      }).join('') : '<tr><td colspan="6" class="text-center py-10 hint">Aucun fournisseur. Ajoutez le premier pour pouvoir saisir des achats.</td></tr>') + '</tbody></table></div>';
    if (canEdit) $a('f-new').onclick = function () { fModal(null); };
    document.querySelectorAll('#ach-panel [data-f]').forEach(function (b) { b.onclick = function () { fModal(four(b.dataset.f)); }; });
  }
  function fModal(x) {
    const isNew = !x; x = x || { actif: true };
    const p = openModal({ title: isNew ? 'Nouveau fournisseur' : 'Modifier le fournisseur',
      body: '<form class="grid gap-4 py-2" novalidate>' + uiFld('Nom', 'f_nom', x.nom) + uiFld('Personne à contacter', 'f_contact', x.contact) + uiFld('Téléphone', 'f_tel', x.telephone) + uiFld('Adresse', 'f_adr', x.adresse) +
        uiFld('Délai de paiement (jours)', 'f_delai', x.delai_paiement_j, { type: 'number', hint: 'Propose l\'échéance lors d\'un achat à terme.' }) + uiChk('f_actif', 'Fournisseur actif', on(x.actif)) + '</form>',
      footer: '<button class="btn" data-c2>Annuler</button><button class="btn btn-primary" id="f-save">Enregistrer</button>' });
    p.querySelector('[data-c2]').onclick = closeModal;
    p.querySelector('#f-save').onclick = function (ev) {
      uiGuard(ev.target, async function () {
        const v = function (i) { return p.querySelector('#' + i).value; };
        await api('fournisseurs.save', { fournisseur_id: x.fournisseur_id, nom: v('f_nom'), contact: v('f_contact'), telephone: v('f_tel'), adresse: v('f_adr'), delai_paiement_j: v('f_delai'), actif: p.querySelector('#f_actif').checked });
        closeModal(); toast('Fournisseur enregistré.'); await reload();
      });
    };
  }

  // ───────────── Règlements et dettes ─────────────
  function viewDettes() {
    const due = D.achats.filter(function (a) { return a.reste > 0; }).sort(function (a, b) { return (a.echeance || '9999') < (b.echeance || '9999') ? -1 : 1; });
    const t = todayIso(), total = due.reduce(function (s, a) { return s + a.reste; }, 0);
    const late = due.filter(function (a) { return a.echeance && a.echeance < t; });
    $a('ach-panel').innerHTML = '<div class="grid sm:grid-cols-3 gap-4 mb-5"><div class="panel p-4"><div class="hint">Total à payer</div><div class="display text-xl">' + money(total) + '</div></div>' +
      '<div class="panel p-4"><div class="hint">Échéances dépassées</div><div class="display text-xl" style="color:' + (late.length ? 'var(--danger)' : 'inherit') + '">' + late.length + ' facture(s)</div></div>' +
      '<div class="panel p-4"><div class="hint">Factures ouvertes</div><div class="display text-xl">' + due.length + '</div></div></div>' +
      '<div class="panel overflow-x-auto"><table class="tbl"><thead><tr><th>Échéance</th><th>Fournisseur</th><th>N° document</th><th class="text-right">Total</th><th class="text-right">Reste à payer</th><th></th></tr></thead><tbody>' +
      (due.length ? due.map(function (a) {
        return '<tr><td class="whitespace-nowrap"' + (a.echeance && a.echeance < t ? ' style="color:var(--danger);font-weight:600"' : '') + '>' + (a.echeance ? dateFr(a.echeance) : '—') + '</td><td class="font-semibold">' + esc(fName(a.fournisseur_id)) + '</td><td>' + esc(a.num_document) +
          '</td><td class="text-right">' + money(a.total) + '</td><td class="text-right">' + money(a.reste) + '</td><td class="text-right"><button class="btn btn-sm" data-a="' + esc(a.achat_id) + '">' + (D.canPay ? 'Régler' : 'Détail') + '</button></td></tr>';
      }).join('') : '<tr><td colspan="6" class="text-center py-10 hint">Aucune dette en cours.</td></tr>') + '</tbody></table></div>';
    document.querySelectorAll('#ach-panel [data-a]').forEach(function (b) { b.onclick = function () { detail(b.dataset.a); }; });
  }
})();
</script>
