<?php http_response_code(404); exit; ?>
<div id="rec-root">
  <div class="mb-5"><h1 class="display text-2xl" id="rec-title"></h1><p class="hint" id="rec-sub"></p></div>
  <div id="rec-panel"></div>
</div>

<script>
(function () {
  let D = null, canEdit = false, ops = false;
  const $r = function (id) { return document.getElementById(id); };

  window.moduleInit = async function (o) { canEdit = o.canEdit; ops = can('OPS_RECEPTIONS'); D = await api('receptions.bootstrap'); render(); };
  async function reload() { D = await api('receptions.bootstrap'); render(); }

  function render() {
    $r('rec-title').textContent = ops ? 'Réceptions et anomalies' : 'Réceptions';
    $r('rec-sub').textContent = ops ? 'Suivi des réceptions et des écarts sur vos sites.' : 'Bons de livraison en attente et réceptions passées.';
    let html = '';
    if (!ops) {
      html += '<h2 class="display text-lg mb-3">Livraisons en attente</h2>';
      html += D.pending.length ? '<div class="grid gap-3 mb-8">' + D.pending.map(function (b) {
        return '<div class="panel p-4 flex flex-wrap items-center justify-between gap-3"><div><b>' + esc(b.numero) + '</b> <span class="hint">' + dateFr(b.date) + ' · ' + b.lignes.length + ' produit(s)</span></div>' +
          '<span class="flex gap-2"><button class="btn btn-sm" data-blp="' + esc(b.bl_id) + '">Imprimer le BL</button>' + (canEdit ? '<button class="btn btn-primary btn-sm" data-bl="' + esc(b.bl_id) + '">Réceptionner</button>' : '') + '</span></div>';
      }).join('') + '</div>' : '<p class="hint mb-8">Aucune livraison en attente.</p>';
    }
    // Marchandise commandée au fournisseur pour ces sites : l'intendant sait ce qui arrive et où en est la validation
    const att = D.attendus || [];
    if (att.length) {
      html += '<h2 class="display text-lg mb-1">Marchandise attendue</h2><p class="hint mb-3">Produits manquants commandés au fournisseur pour ' + (ops ? 'les sites' : 'votre site') + '. Vous serez averti dès l\'expédition depuis le Magasin Central.</p>' +
        '<div class="panel overflow-x-auto mb-8"><table class="tbl"><thead><tr>' + (ops ? '<th>Site</th>' : '') + '<th>Produit</th><th class="text-right">Quantité</th><th>Où en est la commande</th><th>Bon</th></tr></thead><tbody>' +
        att.map(function (a) { return '<tr>' + (ops ? '<td>' + esc(a.site_nom) + '</td>' : '') + '<td>' + esc(a.designation) + '</td><td class="text-right whitespace-nowrap">' + esc(a.quantite) + ' ' + esc(a.unite) + '</td><td>' + esc(a.etape) + '</td><td>' + esc(a.bc_numero) + '</td></tr>'; }).join('') + '</tbody></table></div>';
    }
    html += '<h2 class="display text-lg mb-3">Historique</h2>';
    html += D.receptions.length ? '<div class="panel overflow-x-auto"><table class="tbl"><thead><tr><th>Date</th>' + (ops ? '<th>Site</th>' : '') + '<th>Reçu par</th><th>Statut</th><th></th></tr></thead><tbody>' +
      D.receptions.map(function (r) {
        return '<tr><td>' + dateFr(r.date) + '</td>' + (ops ? '<td>' + esc(r.site_nom) + '</td>' : '') + '<td>' + esc(r.receptionnaire_nom) + '</td>' +
          '<td>' + (r.statut === 'CONFORME' ? '<span class="badge">Conforme</span>' : '<span class="badge" style="background:#f6e7c8;color:#7a5410">Écart signalé</span>') + '</td>' +
          '<td class="text-right whitespace-nowrap"><button class="btn btn-sm" data-rp="' + esc(r.reception_id) + '">Bon de réception</button>' + (r.bon_anomalie ? ' <button class="btn btn-sm" data-ap="' + esc(r.reception_id) + '">Bon d\'anomalie</button>' : '') + '</td></tr>';
      }).join('') + '</tbody></table></div>' : '<p class="hint">Aucune réception enregistrée.</p>';
    $r('rec-panel').innerHTML = html;
    document.querySelectorAll('[data-bl]').forEach(function (b) { b.onclick = function () { modal(D.pending.find(function (x) { return x.bl_id === b.dataset.bl; })); }; });
    document.querySelectorAll('[data-blp]').forEach(function (b) { b.onclick = function () { const bl = D.pending.find(function (x) { return x.bl_id === b.dataset.blp; }); printDoc(docBL(bl, bl.site_nom, '')); }; });
    document.querySelectorAll('[data-rp]').forEach(function (b) { b.onclick = function () { printDoc(docReception(D.receptions.find(function (x) { return x.reception_id === b.dataset.rp; }))); }; });
    document.querySelectorAll('[data-ap]').forEach(function (b) { b.onclick = function () { printDoc(docAnomalie(D.receptions.find(function (x) { return x.reception_id === b.dataset.ap; }))); }; });
  }

  // Bon de réception : ce qui a été livré, reçu et jugé conforme, avec les écarts
  function docReception(r) {
    return { titre: 'Bon de réception', fichier: docFileName('BL', r.bl_numero || r.reception_id) + '-RECEPTION', date: r.date, statut: r.statut === 'CONFORME' ? 'Conforme' : 'Écart signalé',
      meta: [['Site', r.site_nom]].concat(clientMeta(r.site_nom), [['Bon de livraison', r.bl_numero], ['Réceptionné par', r.receptionnaire_nom]]),
      cols: [{ h: 'Désignation' }, { h: 'Livré', r: true }, { h: 'Reçu', r: true }, { h: 'Conforme', r: true }, { h: 'Écart', r: true }, { h: 'Motif' }],
      rows: r.lignes.map(function (l) { const u = ' ' + (l.unite || ''); return [l.designation || l.produit_id, l.qte_livree + u, l.qte_recue + u, l.qte_conforme + u, String(Math.round((Number(l.qte_livree) - Number(l.qte_conforme)) * 100) / 100), l.anomalie || '']; }),
      notes: r.commentaire, signatures: ['Réceptionnaire du site — nom et signature', 'Livreur / Magasin Central — nom et signature'] };
  }
  // Bon d'anomalie : les quantités non conformes, valorisées au prix facturé au site
  function docAnomalie(r) {
    const a = r.bon_anomalie;
    return { titre: 'Bon d\'anomalie', numero: a.numero, fichier: docFileName('ANO', a.numero), date: a.date, statut: a.statut === 'OUVERT' ? 'Ouvert' : a.statut,
      meta: [['Site', r.site_nom]].concat(clientMeta(r.site_nom), [['Bon de livraison', r.bl_numero], ['Motif', a.motif]]),
      cols: [{ h: 'Désignation' }, { h: 'Quantité', r: true }, { h: 'Prix unitaire', r: true }, { h: 'Montant', r: true }],
      rows: a.lignes.map(function (l) { return [l.designation || l.produit_id, l.quantite + ' ' + (l.unite || ''), money(l.pu), money(l.montant)]; }),
      totaux: [['Total de l\'anomalie', money(a.total)]], signatures: ['Intendant du site', 'Cellule Opérations'] };
  }

  function modal(b) {
    const p = openModal({ title: 'Réception — ' + b.numero, wide: true,
      body: '<form novalidate><div class="overflow-x-auto"><table class="tbl"><thead><tr><th>Produit</th><th class="text-right">Livré</th><th style="width:7rem">Reçu</th><th style="width:7rem">Conforme</th><th>Motif si écart</th></tr></thead><tbody>' +
        b.lignes.map(function (l) {
          return '<tr data-p="' + esc(l.produit_id) + '"><td>' + esc(l.designation) + '</td><td class="text-right">' + esc(l.quantite) + ' ' + esc(l.unite) + '</td>' +
            '<td><input class="input r-recu" type="number" min="0" step="any" value="' + esc(l.quantite) + '" aria-label="Quantité reçue pour ' + esc(l.designation) + '"></td>' +
            '<td><input class="input r-conf" type="number" min="0" step="any" value="' + esc(l.quantite) + '" aria-label="Quantité conforme pour ' + esc(l.designation) + '"></td>' +
            '<td><input class="input r-mot" placeholder="Si différent du livré"></td></tr>';
        }).join('') + '</tbody></table></div><div class="mt-3">' + uiFld('Commentaire (facultatif)', 'r_com', '') + '</div></form>',
      footer: '<button class="btn" data-c2>Annuler</button>' + printBtn('r-print') + '<button class="btn btn-primary" id="r-save">Enregistrer la réception</button>' });
    p.querySelector('[data-c2]').onclick = closeModal;
    onPrint(p, 'r-print', function () { return docBL(b, b.site_nom, ''); });
    p.querySelector('#r-save').onclick = function (ev) {
      uiGuard(ev.target, async function () {
        const lignes = [];
        p.querySelectorAll('tbody tr').forEach(function (tr) { lignes.push({ produit_id: tr.dataset.p, qte_recue: tr.querySelector('.r-recu').value, qte_conforme: tr.querySelector('.r-conf').value, anomalie: tr.querySelector('.r-mot').value }); });
        const r = await api('receptions.save', { bl_id: b.bl_id, lignes: lignes, commentaire: p.querySelector('#r_com').value });
        closeModal(); toast(r.ecarts ? 'Réception enregistrée avec ' + r.ecarts + ' écart(s) — bon d\'anomalie créé.' : 'Réception conforme enregistrée.'); await reload();
      });
    };
  }
})();
</script>
