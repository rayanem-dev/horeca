<?php http_response_code(404); exit; ?>
<div id="da-root">
  <div class="mb-5"><h1 class="display text-2xl">Demandes d'achat</h1>
    <p class="hint">Produits manquants au Magasin Central au moment d'expédier une commande. Elles sont validées d'office par la cellule opération, puis reprises par l'acheteur dans les bons de commande fournisseurs (le Gérant n'intervient qu'au-delà du seuil, sur le bon de commande).</p></div>
  <div id="da-panel"></div>
</div>

<script>
(function () {
  let D = null;
  const STAT = { EN_ATTENTE_APPROBATION: ['En attente d\'approbation', 'warn'], APPROUVEE: ['Validée', ''], REJETEE: ['Rejetée', 'off'] };
  function badge(st) {
    const b = STAT[st] || ['', '']; const style = b[1] === 'warn' ? ' style="background:#f6e7c8;color:#7a5410"' : '';
    return '<span class="badge' + (b[1] === 'off' ? ' badge-off' : '') + '"' + style + '>' + esc(b[0]) + '</span>';
  }

  window.moduleInit = async function () { D = await api('demandesAchat.bootstrap'); render(); };
  async function reload() { D = await api('demandesAchat.bootstrap'); render(); }

  function render() {
    const root = document.getElementById('da-panel');
    root.innerHTML = D.demandes.length ? '<div class="panel overflow-x-auto"><table class="tbl"><thead><tr><th>N°</th><th>Date</th><th>Site</th><th>Commande</th><th>Produits manquants</th>' + (D.showPrix ? '<th class="text-right">Valeur est.</th>' : '') + '<th>Statut</th><th></th></tr></thead><tbody id="da-body"></tbody></table></div>'
      : '<div class="panel p-8 text-center hint">Aucune demande d\'achat pour le moment — bon signe, le stock central suit la demande.</div>';
    if (!D.demandes.length) return;
    document.getElementById('da-body').innerHTML = D.demandes.map(function (d) {
      return '<tr><td class="whitespace-nowrap">' + esc(d.numero) + '</td><td>' + dateFr(d.date) + '</td><td>' + esc(d.site_nom) + '</td><td>' + esc(d.commande_numero) + '</td>' +
        '<td>' + d.lignes.map(function (l) { return esc(l.designation) + ' (' + esc(l.quantite) + ' ' + esc(l.unite) + ')'; }).join(', ') + '</td>' +
        (D.showPrix ? '<td class="text-right">' + money(d.valeur_totale_estimee) + '</td>' : '') +
        '<td>' + badge(d.statut) + (d.statut === 'APPROUVEE' ? '<br><span class="hint">' + (d.bons_commande.length ? 'Dans ' + esc(d.bons_commande.join(', ')) : 'Pas encore commandée') + '</span>' : '') + '</td><td class="text-right"><button class="btn btn-sm" data-d="' + esc(d.demande_id) + '">Détail</button></td></tr>';
    }).join('');
    document.querySelectorAll('#da-body [data-d]').forEach(function (b) { b.onclick = function () { detail(D.demandes.find(function (d) { return d.demande_id === b.dataset.d; })); }; });
  }

  function detail(d) {
    const canDecide = D.isAdmin && d.statut === 'EN_ATTENTE_APPROBATION';
    const p = openModal({ title: 'Demande ' + d.numero, wide: true,
      body: '<div class="grid sm:grid-cols-3 gap-3 text-sm py-2"><div><div class="hint">Site</div><b>' + esc(d.site_nom) + '</b></div>' +
        '<div><div class="hint">Commande liée</div><b>' + esc(d.commande_numero) + '</b></div><div><div class="hint">Statut</div>' + badge(d.statut) + '</div></div>' +
        '<div class="overflow-x-auto"><table class="tbl"><thead><tr><th>Produit</th><th class="text-right">Quantité manquante</th>' + (D.showPrix ? '<th class="text-right">Valeur estimée</th>' : '') + '</tr></thead><tbody>' +
        d.lignes.map(function (l) { return '<tr><td>' + esc(l.designation) + '</td><td class="text-right">' + esc(l.quantite) + ' ' + esc(l.unite) + '</td>' + (D.showPrix ? '<td class="text-right">' + money(l.valeur_estimee) + '</td>' : '') + '</tr>'; }).join('') +
        (D.showPrix ? '<tr><td class="font-semibold">Total estimé</td><td></td><td class="text-right font-semibold">' + money(d.valeur_totale_estimee) + '</td></tr>' : '') + '</tbody></table></div>' +
        (D.showPrix ? '<p class="hint mt-2">Estimation au coût moyen pondéré actuel du Magasin Central (ou au prix de référence à défaut d\'historique) — le prix réel dépendra de l\'achat effectif.</p>' : '') +
        (d.statut === 'REJETEE' && d.motif_rejet ? '<p class="mt-3"><span class="hint">Motif du rejet :</span> ' + esc(d.motif_rejet) + '</p>' : '') +
        (d.statut === 'APPROUVEE' ? '<p class="mt-3 hint">Validée par ' + esc(d.approuve_par_nom) + (d.bons_commande.length ? ' — reprise dans le bon de commande ' + esc(d.bons_commande.join(', ')) + '.' : ' — à reprendre dans un bon de commande (module « Bons de commande »).') + '</p>' : '') +
        (canDecide ? '<div class="mt-4"><label class="label" for="rej-motif">Motif si vous rejetez</label><input class="input" id="rej-motif" placeholder="Facultatif si vous approuvez"></div>' : ''),
      footer: (canDecide ? '<button class="btn btn-danger mr-auto" id="da-reject">Rejeter</button><button class="btn btn-primary" id="da-approve">Approuver</button>' : '') + '<button class="btn" data-c2>Fermer</button>' + printBtn('da-print') });
    p.querySelector('[data-c2]').onclick = closeModal;
    onPrint(p, 'da-print', function () {
      return { titre: 'Demande d\'achat', numero: d.numero, fichier: docFileName('BD', d.numero), date: d.date, statut: (STAT[d.statut] || [d.statut])[0],
        meta: [['Site demandeur', d.site_nom]].concat(clientMeta(d.site_nom), [['Commande liée', d.commande_numero], ['Décision', d.approuve_par_nom ? (d.statut === 'REJETEE' ? 'Rejetée' : 'Validée') + ' par ' + d.approuve_par_nom : ''], ['Bon de commande', (d.bons_commande || []).join(', ')]]),
        cols: [{ h: 'Désignation' }, { h: 'Quantité manquante', r: true }].concat(D.showPrix ? [{ h: 'Valeur estimée', r: true }] : []),
        rows: d.lignes.map(function (l) { return [l.designation, l.quantite + ' ' + (l.unite || '')].concat(D.showPrix ? [money(l.valeur_estimee)] : []); }),
        totaux: D.showPrix ? [['Total estimé', money(d.valeur_totale_estimee)]] : [], notes: d.motif_rejet ? 'Motif du rejet : ' + d.motif_rejet : '',
        signatures: ['Cellule Opérations', 'Gérant — approbation'] };
    });
    const ap = p.querySelector('#da-approve');
    if (ap) ap.onclick = function (ev) { uiGuard(ev.target, async function () { await api('demandesAchat.approve', { demande_id: d.demande_id }); closeModal(); toast('Demande approuvée.'); await reload(); }); };
    const rj = p.querySelector('#da-reject');
    if (rj) rj.onclick = function (ev) {
      uiGuard(ev.target, async function () {
        await api('demandesAchat.reject', { demande_id: d.demande_id, motif: p.querySelector('#rej-motif').value });
        closeModal(); toast('Demande rejetée.'); await reload();
      });
    };
  }
})();
</script>
