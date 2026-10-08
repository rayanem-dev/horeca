<?php http_response_code(404); exit; ?>
<div id="fin-root">
  <div class="flex flex-wrap items-end justify-between gap-3 mb-5">
    <div>
      <h1 class="display text-2xl">Finances et paiements</h1>
      <p class="hint" id="fin-sub"></p>
    </div>
    <button class="btn" id="fin-xl">Exporter Excel</button>
  </div>
  <div id="fin-tabs" role="tablist" class="flex flex-wrap border-b mb-5" style="border-color:var(--line)"></div>
  <div id="fin-panel"></div>
</div>

<script>
(function () {
  let D = null, tab = 'synthese', ouvertes = true, catalogue = null;
  const PAY = ['Virement', 'Chèque', 'Espèces', 'Autre'];
  const $f = function (id) { return document.getElementById(id); };
  const STF = { PAYE: ['Payée', ''], PARTIEL: ['Paiement partiel', 'warn'], A_PAYER: ['À payer', 'warn'] };
  const pill = function (st) { const b = STF[st] || ['', '']; return '<span class="badge"' + (b[1] === 'warn' ? ' style="background:#f6e7c8;color:#7a5410"' : '') + '>' + b[0] + '</span>'; };

  window.moduleInit = async function () { $f('fin-xl').onclick = function () { xlsxDownload(xlFinances()); }; await reload(); };
  async function reload() {
    D = await api('paiements.bootstrap');
    $f('fin-sub').textContent = D.canPay ? 'Vue globale des flux financiers. Vous êtes le seul profil habilité à enregistrer les paiements aux fournisseurs.'
      : 'Vue globale des flux financiers, en lecture. Seul le service DAF enregistre les paiements aux fournisseurs.';
    render();
    if (window.refreshBadges) refreshBadges();
  }
  function render() {
    const s = D.synthese;
    $f('fin-tabs').innerHTML = [['synthese', 'Synthèse'], ['factures', 'Factures et dettes' + (s.echeances_depassees ? ' (' + s.echeances_depassees + ' en retard)' : '')], ['paiements', 'Paiements effectués'], ['engagements', 'Engagements de dépenses']]
      .map(function (t) { return '<button class="tab" role="tab" data-t="' + t[0] + '" aria-selected="' + (tab === t[0]) + '">' + t[1] + '</button>'; }).join('');
    document.querySelectorAll('#fin-tabs [data-t]').forEach(function (b) { b.onclick = function () { tab = b.dataset.t; render(); }; });
    ({ synthese: viewSynthese, factures: viewFactures, paiements: viewPaiements, engagements: viewEngagements })[tab]();
  }
  const tile = function (titre, val, note, alerte) {
    return '<div class="panel p-4"><div class="hint">' + titre + '</div><div class="display text-xl"' + (alerte ? ' style="color:var(--danger)"' : '') + '>' + val + '</div>' + (note ? '<div class="hint">' + note + '</div>' : '') + '</div>';
  };

  // ───────────── Synthèse ─────────────
  function viewSynthese() {
    const s = D.synthese;
    $f('fin-panel').innerHTML = '<div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-4 mb-5">' +
      tile('Achats du mois', money(s.achats_mois), 'Total depuis le début : ' + money(s.achats_total)) + tile('Dettes fournisseurs ouvertes', money(s.dettes), 'Factures non soldées') +
      tile('Échéances dépassées', s.echeances_depassees + ' facture(s)', money(s.montant_en_retard) + ' à régler', s.echeances_depassees > 0) +
      tile('Engagements de dépenses', money(s.engagements), 'Bons de commande pas encore livrés') + tile('Valeur du stock', money(s.stock), 'Magasin Central et sites, au coût moyen') + tile('Payé ce mois', money(s.paye_mois), '') + '</div>' +
      '<div class="grid lg:grid-cols-2 gap-5"><div class="panel"><div class="px-4 pt-3"><h3 class="display">Par fournisseur</h3></div><div class="overflow-x-auto"><table class="tbl"><thead><tr><th>Fournisseur</th><th class="text-right">Achats</th><th class="text-right">Payé</th><th class="text-right">Reste à payer</th><th class="text-right">Engagé</th></tr></thead><tbody>' +
      (D.par_fournisseur.length ? D.par_fournisseur.map(function (f) { return '<tr><td class="font-semibold">' + esc(f.fournisseur) + '</td><td class="text-right">' + money(f.achats) + '</td><td class="text-right">' + money(f.paye) + '</td><td class="text-right">' + money(f.reste) + '</td><td class="text-right">' + money(f.engage) + '</td></tr>'; }).join('')
        : '<tr><td colspan="5" class="text-center py-8 hint">Aucun achat pour le moment.</td></tr>') + '</tbody></table></div></div>' +
      '<div class="panel"><div class="px-4 pt-3"><h3 class="display">Valorisation du stock</h3></div><div class="overflow-x-auto"><table class="tbl"><thead><tr><th>Emplacement</th><th class="text-right">Valeur</th></tr></thead><tbody>' +
      D.valorisation.map(function (v) { return '<tr><td>' + esc(v.lieu) + '</td><td class="text-right">' + money(v.valeur) + '</td></tr>'; }).join('') +
      '<tr><td class="font-semibold">Valeur globale</td><td class="text-right font-semibold">' + money(s.stock) + '</td></tr></tbody></table></div></div></div>';
  }

  // ───────────── Factures et dettes ─────────────
  function viewFactures() {
    const list = D.factures.filter(function (f) { return !ouvertes || f.reste > 0; }).sort(function (a, b) { return ouvertes ? ((a.echeance || '9999') < (b.echeance || '9999') ? -1 : 1) : (b.date < a.date ? -1 : 1); });
    $f('fin-panel').innerHTML = '<div class="flex flex-wrap items-end justify-between gap-3 mb-4"><div class="w-full sm:w-64">' + uiSel('Afficher', 'fin-f', [['1', 'Factures ouvertes (reste à payer)'], ['0', 'Toutes les factures']], ouvertes ? '1' : '0') + '</div></div>' +
      '<div class="panel overflow-x-auto"><table class="tbl"><thead><tr><th>Échéance</th><th>Fournisseur</th><th>N° document</th><th>Destination</th><th class="text-right">Total</th><th class="text-right">Payé</th><th class="text-right">Reste</th><th>Statut</th><th></th></tr></thead><tbody>' +
      (list.length ? list.map(function (f) {
        return '<tr><td class="whitespace-nowrap"' + (f.en_retard ? ' style="color:var(--danger);font-weight:600"' : '') + '>' + (f.echeance ? dateFr(f.echeance) : '—') + '</td><td class="font-semibold">' + esc(f.fournisseur_nom) + '</td><td>' + esc(f.num_document || '—') + '</td><td>' + esc(f.destination) + '</td>' +
          '<td class="text-right">' + money(f.total) + '</td><td class="text-right">' + money(f.paye) + '</td><td class="text-right">' + money(f.reste) + '</td><td>' + pill(f.statut) + '</td>' +
          '<td class="text-right whitespace-nowrap">' + (D.canPay && f.reste > 0 ? '<button class="btn btn-sm btn-primary" data-pay="' + esc(f.achat_id) + '">Régler</button> ' : '') + '<button class="btn btn-sm" data-fa="' + esc(f.achat_id) + '">PDF</button></td></tr>';
      }).join('') : '<tr><td colspan="9" class="text-center py-10 hint">' + (ouvertes ? 'Aucune dette en cours.' : 'Aucune facture.') + '</td></tr>') + '</tbody></table></div>';
    $f('fin-f').onchange = function (e) { ouvertes = e.target.value === '1'; viewFactures(); };
    document.querySelectorAll('#fin-panel [data-pay]').forEach(function (b) { b.onclick = function () { payModal(D.factures.find(function (f) { return f.achat_id === b.dataset.pay; })); }; });
    document.querySelectorAll('#fin-panel [data-fa]').forEach(function (b) { b.onclick = function (ev) { uiGuard(ev.target, function () { return pdfFacture(D.factures.find(function (f) { return f.achat_id === b.dataset.fa; })); }); }; });
  }

  // Enregistrement d'un paiement : seul le DAF (le serveur refuse tout autre profil, y compris le Gérant)
  function payModal(f) {
    const p = openModal({ title: 'Régler ' + (f.num_document || 'la facture') + ' — ' + f.fournisseur_nom,
      body: '<div class="grid sm:grid-cols-3 gap-3 text-sm py-2"><div><div class="hint">Total</div><b>' + money(f.total) + '</b></div><div><div class="hint">Déjà payé</div><b>' + money(f.paye) + '</b></div><div><div class="hint">Reste à payer</div><b>' + money(f.reste) + '</b></div></div>' +
        '<form class="grid md:grid-cols-2 gap-4 py-2" novalidate>' + uiFld('Date du paiement', 'py_date', todayIso(), { type: 'date' }) + uiFld('Montant', 'py_m', f.reste, { type: 'number', hint: 'Un paiement partiel est possible : le reste demeure dû.' }) +
        uiSel('Mode de paiement', 'py_mode', PAY.map(function (m) { return [m, m]; }), 'Virement') + uiFld('N° de pièce', 'py_piece', '', { hint: 'Référence du virement ou du chèque.' }) + '</form>',
      footer: '<button class="btn" data-c2>Annuler</button><button class="btn btn-primary" id="py-ok">Enregistrer le paiement</button>' });
    p.querySelector('[data-c2]').onclick = closeModal;
    p.querySelector('#py-ok').onclick = function (ev) {
      uiGuard(ev.target, async function () {
        const v = function (i) { return p.querySelector('#' + i).value; };
        const r = await api('achats.addReglement', { achat_id: f.achat_id, date: v('py_date'), montant: v('py_m'), mode_paiement: v('py_mode'), num_piece: v('py_piece') });
        closeModal(); toast('Paiement enregistré.' + (r.reste > 0 ? ' Reste à payer : ' + money(r.reste) + '.' : ' Facture soldée.')); await reload();
      });
    };
  }

  // Facture fournisseur (PDF) : lignes de l'achat + règlements
  async function pdfFacture(f) {
    if (!catalogue) catalogue = (await api('catalogue.list')).produits;
    const r = await api('achats.detail', { achat_id: f.achat_id }), prod = {}; catalogue.forEach(function (x) { prod[x.produit_id] = x; });
    await printDoc({ titre: 'Facture fournisseur', numero: f.num_document, fichier: docFileName('FACT', f.num_document || f.achat_id), date: f.date, statut: STF[f.statut][0],
      meta: [['Fournisseur', f.fournisseur_nom], ['Destination', f.destination], ['Échéance', f.echeance ? dateFr(f.echeance) : '']],
      tables: [{ cols: [{ h: 'Désignation' }, { h: 'Quantité', r: true }, { h: 'Prix unitaire', r: true }, { h: 'Montant', r: true }],
          rows: r.lignes.map(function (l) { const pr = prod[l.produit_id]; return [pr ? pr.designation : l.produit_id, l.quantite + ' ' + (pr ? pr.unite : ''), money(l.prix_achat_reel), money(l.montant)]; }) },
        { titre: 'Règlements', cols: [{ h: 'Date' }, { h: 'Mode' }, { h: 'N° de pièce' }, { h: 'Montant', r: true }], rows: r.reglements.filter(function (g) { return g.statut === 'PAYE'; }).map(function (g) { return [dateFr(g.date), g.mode_paiement, g.num_piece, money(g.montant)]; }) }],
      totaux: [['Total facture', money(f.total)], ['Payé', money(f.paye)], ['Reste à payer', money(f.reste)]], signatures: ['Service DAF', 'Visa de la direction'] });
  }

  // ───────────── Paiements effectués ─────────────
  function viewPaiements() {
    $f('fin-panel').innerHTML = '<div class="panel overflow-x-auto"><table class="tbl"><thead><tr><th>Date</th><th>Fournisseur</th><th>N° document</th><th>Mode</th><th>N° de pièce</th><th class="text-right">Montant</th><th>Saisi par</th><th></th></tr></thead><tbody>' +
      (D.reglements.length ? D.reglements.map(function (g) {
        return '<tr><td class="whitespace-nowrap">' + dateFr(g.date) + '</td><td class="font-semibold">' + esc(g.fournisseur_nom) + '</td><td>' + esc(g.num_document || '—') + '</td><td>' + esc(g.mode_paiement) + '</td><td>' + esc(g.num_piece) + '</td><td class="text-right">' + money(g.montant) + '</td><td>' + esc(g.saisi_par_nom) +
          '</td><td class="text-right"><button class="btn btn-sm" data-rc="' + esc(g.reglement_id) + '">Reçu PDF</button></td></tr>';
      }).join('') : '<tr><td colspan="8" class="text-center py-10 hint">Aucun paiement enregistré.</td></tr>') + '</tbody></table></div>';
    document.querySelectorAll('#fin-panel [data-rc]').forEach(function (b) {
      b.onclick = function () {
        const g = D.reglements.find(function (x) { return x.reglement_id === b.dataset.rc; }), f = D.factures.find(function (x) { return x.achat_id === g.achat_id; }) || {};
        printDoc({ titre: 'Reçu de règlement', numero: g.num_piece, fichier: docFileName('FACT', g.num_document || g.achat_id) + '-RECU', date: g.date,
          meta: [['Fournisseur', g.fournisseur_nom], ['Facture', g.num_document], ['Mode de paiement', g.mode_paiement], ['N° de pièce', g.num_piece], ['Enregistré par', g.saisi_par_nom]],
          cols: [{ h: 'Désignation' }, { h: 'Montant', r: true }], rows: [['Règlement de la facture ' + (g.num_document || '') + ' de ' + g.fournisseur_nom, money(g.montant)]],
          totaux: [['Montant réglé', money(g.montant)]].concat(f.total != null ? [['Reste dû sur la facture', money(f.reste)]] : []), signatures: ['Service DAF', 'Le fournisseur (bon pour acquit)'] });
      };
    });
  }

  // ───────────── Engagements de dépenses ─────────────
  function viewEngagements() {
    const total = D.engagements.reduce(function (t, e) { return t + e.engage; }, 0);
    $f('fin-panel').innerHTML = '<p class="hint mb-3" style="max-width:46rem">Un engagement est un bon de commande en cours de validation, validé ou commandé et pas encore livré. Pour un bon partiellement livré, seul le reste à recevoir est engagé. Au-delà de ' + esc(money(D.seuil)) + ', un bon exige l\'approbation du Gérant.</p>' +
      '<div class="panel overflow-x-auto"><table class="tbl"><thead><tr><th>Bon</th><th>Date</th><th>Fournisseur</th><th>Statut</th><th class="text-right">Montant du bon</th><th class="text-right">Engagé</th></tr></thead><tbody>' +
      (D.engagements.length ? D.engagements.map(function (e) {
        return '<tr><td class="font-semibold whitespace-nowrap">' + esc(e.numero) + '</td><td>' + dateFr(e.date) + '</td><td>' + esc(e.fournisseur_nom || '—') + '</td><td>' + esc(e.statut_libelle) + (e.gerant_requis ? '<br><span class="hint">Approbation Gérant requise</span>' : '') + '</td><td class="text-right">' + money(e.montant) + '</td><td class="text-right">' + money(e.engage) + '</td></tr>';
      }).join('') + '<tr><td colspan="5" class="font-semibold">Total des engagements</td><td class="text-right font-semibold">' + money(total) + '</td></tr>' : '<tr><td colspan="6" class="text-center py-10 hint">Aucun engagement en cours.</td></tr>') + '</tbody></table></div>';
  }

  // ───────────── Export Excel : tout ce que le DAF pilote ─────────────
  function xlFinances() {
    const s = D.synthese, d10 = function (v) { return v ? String(v).slice(0, 10) : ''; }, tot = function (n, pos, txt, vals) { const r = new Array(n).fill(''); r[pos] = txt; Object.keys(vals).forEach(function (k) { r[k] = vals[k]; }); return r; };
    const somme = function (arr, f) { return Math.round(arr.reduce(function (t, x) { return t + f(x); }, 0) * 100) / 100; };
    return { fichier: 'FINANCES-' + todayIso(), feuilles: [
      { nom: 'Synthèse', titre: 'Synthèse financière', sousTitre: 'Édité le ' + dateFr(todayIso()), cols: [{ h: 'Indicateur', t: 'gras' }, { h: 'Valeur', t: 'money' }],
        rows: [['Achats du mois', s.achats_mois], ['Achats depuis le début', s.achats_total], ['Dettes fournisseurs ouvertes', s.dettes], ['Dont échéances dépassées', s.montant_en_retard], ['Engagements de dépenses (bons non livrés)', s.engagements], ['Valeur du stock (Magasin Central et sites)', s.stock], ['Payé ce mois', s.paye_mois]] },
      { nom: 'Dettes fournisseurs', titre: 'État des factures et dettes fournisseurs', sousTitre: 'Édité le ' + dateFr(todayIso()),
        cols: [{ h: 'Échéance', t: 'date' }, { h: 'Date facture', t: 'date' }, { h: 'Fournisseur', t: 'gras' }, { h: 'N° document' }, { h: 'Destination' }, { h: 'Total', t: 'money' }, { h: 'Payé', t: 'money' }, { h: 'Reste à payer', t: 'money' }, { h: 'Statut' }, { h: 'En retard' }],
        rows: D.factures.map(function (f) { return [d10(f.echeance), f.date, f.fournisseur_nom, f.num_document, f.destination, f.total, f.paye, f.reste, STF[f.statut][0], f.en_retard ? 'Oui' : 'Non']; }),
        totaux: [tot(10, 2, 'TOTAL', { 5: somme(D.factures, function (f) { return f.total; }), 6: somme(D.factures, function (f) { return f.paye; }), 7: somme(D.factures, function (f) { return f.reste; }) })] },
      { nom: 'Paiements', titre: 'Paiements effectués', cols: [{ h: 'Date', t: 'date' }, { h: 'Fournisseur', t: 'gras' }, { h: 'N° document' }, { h: 'Mode' }, { h: 'N° de pièce' }, { h: 'Montant', t: 'money' }, { h: 'Saisi par' }],
        rows: D.reglements.map(function (g) { return [g.date, g.fournisseur_nom, g.num_document, g.mode_paiement, g.num_piece, g.montant, g.saisi_par_nom]; }), totaux: [tot(7, 1, 'TOTAL', { 5: somme(D.reglements, function (g) { return g.montant; }) })] },
      { nom: 'Engagements', titre: 'Engagements de dépenses (bons de commande non livrés)', sousTitre: 'Seuil d\'approbation du Gérant : ' + money(D.seuil),
        cols: [{ h: 'Bon' }, { h: 'Date', t: 'date' }, { h: 'Fournisseur', t: 'gras' }, { h: 'Statut' }, { h: 'Approbation Gérant requise' }, { h: 'Montant du bon', t: 'money' }, { h: 'Engagé', t: 'money' }],
        rows: D.engagements.map(function (e) { return [e.numero, e.date, e.fournisseur_nom, e.statut_libelle, e.gerant_requis ? 'Oui' : 'Non', e.montant, e.engage]; }), totaux: [tot(7, 2, 'TOTAL', { 6: somme(D.engagements, function (e) { return e.engage; }) })] },
      { nom: 'Par fournisseur', titre: 'Situation par fournisseur', cols: [{ h: 'Fournisseur', t: 'gras' }, { h: 'Achats', t: 'money' }, { h: 'Payé', t: 'money' }, { h: 'Reste à payer', t: 'money' }, { h: 'Engagé', t: 'money' }],
        rows: D.par_fournisseur.map(function (f) { return [f.fournisseur, f.achats, f.paye, f.reste, f.engage]; }) },
      { nom: 'Valorisation du stock', titre: 'Valorisation du stock', cols: [{ h: 'Emplacement', t: 'gras' }, { h: 'Valeur', t: 'money' }], rows: D.valorisation.map(function (v) { return [v.lieu, v.valeur]; }), totaux: [['VALEUR GLOBALE', s.stock]] }] };
  }
})();
</script>
