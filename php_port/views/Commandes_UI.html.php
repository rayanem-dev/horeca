<?php http_response_code(404); exit; ?>
<div id="cmd-root">
  <div class="flex flex-wrap items-center justify-between gap-3 mb-5">
    <div><h1 class="display text-2xl" id="cmd-title"></h1><p class="hint" id="cmd-sub"></p></div>
    <div class="flex flex-wrap gap-2"><button class="btn hidden" id="cmd-fiche" title="Formulaire papier Inventaire / Commande, prérempli avec le stock du site">Fiche inventaire / commande (PDF)</button>
      <button class="btn hidden" id="cmd-auto" title="Calcule ce qu'il faut commander (stock épuisé, menus à venir, consommation) et envoie la commande">Générer la commande depuis le stock</button>
      <button class="btn btn-primary hidden" id="cmd-new">Nouvelle commande</button></div>
  </div>
  <div id="cmd-tabs" role="tablist" class="hidden flex flex-wrap border-b mb-5" style="border-color:var(--line)"></div>
  <div id="cmd-panel"></div>
</div>

<script>
(function () {
  let D = null, canEdit = false, ops = false, tab = 'attente';
  // Rôles : la cellule opération valide les commandes des sites ; l'acheteur (comme la cellule opération) expédie vers les sites ; le DAF consulte.
  const role = function () { return APP.ctx.user.role; };
  const peutValider = function () { return canEdit && (role() === 'OPERATIONS' || role() === 'ADMIN'); };
  const peutExpedier = function () { return canEdit && (role() === 'OPERATIONS' || role() === 'ACHAT' || role() === 'ADMIN'); };
  const aExpedier = function (c) { return c.statut === 'VALIDEE' || c.statut === 'EN_COURS'; };
  const $c = function (id) { return document.getElementById(id); };
  const STAT = { EN_ATTENTE: ['En attente', ''], VALIDEE: ['Validée', ''], EN_COURS: ['En cours (achat en attente)', 'warn'], REJETEE: ['Rejetée', 'off'], DISPATCHEE: ['Expédiée', ''], CLOTUREE: ['Clôturée', ''] };
  function badge(st) { const b = STAT[st] || ['', '']; const style = b[1] === 'warn' ? ' style="background:#f6e7c8;color:#7a5410"' : ''; return '<span class="badge' + (b[1] === 'off' ? ' badge-off' : '') + '"' + style + '>' + esc(b[0]) + '</span>'; }

  window.moduleInit = async function (o) { canEdit = o.canEdit; ops = can('OPS_COMMANDES'); D = await api('commandes.bootstrap'); render(); };
  async function reload() { D = await api('commandes.bootstrap'); render(); }

  function render() {
    $c('cmd-title').textContent = ops ? 'Commandes des sites' : 'Mes commandes';
    $c('cmd-sub').textContent = ops ? 'Validez les expressions de besoin et expédiez depuis le Magasin Central.' : 'Suivez vos commandes et leur validation par le siège.';
    const nb = $c('cmd-new');
    if (!ops && canEdit && D.sites.length) { nb.classList.remove('hidden'); nb.onclick = function () { newCommande(); }; } else nb.classList.add('hidden');
    const au = $c('cmd-auto'), fi = $c('cmd-fiche');
    if (!ops && D.sites.length) { fi.classList.remove('hidden'); fi.onclick = function (ev) { uiGuard(ev.target, ficheInv); }; } else fi.classList.add('hidden');
    if (!ops && canEdit && D.sites.length) { au.classList.remove('hidden'); au.onclick = function (ev) { uiGuard(ev.target, depuisStock); }; } else au.classList.add('hidden');
    if (ops) {
      $c('cmd-tabs').classList.remove('hidden');
      $c('cmd-tabs').innerHTML = [['attente', role() === 'ACHAT' ? 'À expédier aux sites' : 'À traiter'], ['historique', 'Historique']]
        .map(function (t) { return '<button class="tab" role="tab" data-t="' + t[0] + '" aria-selected="' + (tab === t[0]) + '">' + t[1] + '</button>'; }).join('');
      document.querySelectorAll('#cmd-tabs [data-t]').forEach(function (b) { b.onclick = function () { tab = b.dataset.t; render(); }; });
    } else $c('cmd-tabs').classList.add('hidden');
    list();
  }

  function list() {
    let rows = D.commandes;
    const aTraiterC = function (c) { return role() === 'ACHAT' ? aExpedier(c) : c.statut === 'EN_ATTENTE'; };
    if (ops) rows = rows.filter(function (c) { return tab === 'attente' ? aTraiterC(c) : !aTraiterC(c); });
    const cols = ops ? 6 : 5;
    $c('cmd-panel').innerHTML = '<div class="panel overflow-x-auto"><table class="tbl"><thead><tr><th>N°</th><th>Date</th>' + (ops ? '<th>Site</th>' : '') + '<th>Demandeur</th><th>Statut</th><th></th></tr></thead><tbody id="cmd-body"></tbody></table></div>';
    $c('cmd-body').innerHTML = rows.length ? rows.map(function (c) {
      return '<tr><td class="whitespace-nowrap">' + esc(c.numero) + '</td><td>' + dateFr(c.date) + '</td>' + (ops ? '<td>' + esc(c.site_nom) + '</td>' : '') +
        '<td>' + esc(c.demandeur_nom) + '</td><td>' + badge(c.statut) + '</td><td class="text-right"><button class="btn btn-sm" data-c="' + esc(c.commande_id) + '">' +
        (ops && peutValider() && c.statut === 'EN_ATTENTE' ? 'Traiter' : ops && peutExpedier() && aExpedier(c) ? 'Expédier' : 'Détail') + '</button></td></tr>';
    }).join('') : '<tr><td colspan="' + cols + '" class="text-center py-10 hint">' + (ops ? (role() === 'ACHAT' ? 'Aucune commande à expédier.' : 'Aucune commande à traiter.') : 'Aucune commande. Créez la première.') + '</td></tr>';
    document.querySelectorAll('#cmd-body [data-c]').forEach(function (b) { b.onclick = function () { detail(D.commandes.find(function (c) { return c.commande_id === b.dataset.c; })); }; });
  }

  // Fiche « Inventaire / Commande » : tous les produits par famille, stock du site prérempli et quantité proposée
  async function ficheInv() {
    const F = await api('commandes.fiche', { site_id: D.sites.length > 1 ? (await choisirSite()) : D.sites[0].site_id });
    await ficheInventaireDownload(F);
  }
  function choisirSite() {
    if (D.sites.length < 2) return Promise.resolve(D.sites[0].site_id);
    return new Promise(function (resolve) {
      const m = openModal({ title: 'Quel site ?', body: '<div class="py-2">' + uiSel('Site', 'cs-s', D.sites.map(function (x) { return [x.site_id, x.nom]; }), D.sites[0].site_id) + '</div>', footer: '<button class="btn btn-primary" id="cs-ok">Continuer</button>' });
      m.querySelector('[data-close]').onclick = function () { closeModal(); resolve(D.sites[0].site_id); };
      m.querySelector('#cs-ok').onclick = function () { const v = m.querySelector('#cs-s').value; closeModal(); resolve(v); };
    });
  }

  // Un seul clic : proposition calculée depuis le stock, contrôle rapide, envoi
  async function depuisStock() {
    const sid = D.sites.length > 1 ? await choisirSite() : D.sites[0].site_id;
    let jours = 7, P = await api('commandes.proposition', { site_id: sid, jours: jours });
    const afficher = function () {
      const m = openModal({ title: 'Commande depuis le stock — ' + P.site_nom, wide: true,
        body: '<div class="flex flex-wrap items-end gap-3 mb-3">' + uiFld('Couverture (jours)', 'ds-j', P.jours, { type: 'number', cls: 'w-32' }) + uiFld('Date de livraison prévue', 'ds-d', '', { type: 'date' }) + '<button class="btn btn-sm" id="ds-calc">Recalculer</button></div>' +
          (P.lignes.length ? '<p class="hint mb-2"><b>' + P.lignes.length + '</b> produit(s) à commander, dont <b>' + P.epuises + '</b> épuisé(s). Quantité = besoin des menus à venir ou consommation moyenne × jours, moins le stock et ce qui est déjà en route.</p>' +
            '<div class="overflow-x-auto" style="max-height:20rem"><table class="tbl"><thead><tr><th>Produit</th><th class="text-right">Stock</th><th class="text-right">En route</th><th>Raison</th><th class="text-right">À commander</th></tr></thead><tbody>' +
            P.lignes.map(function (l) { return '<tr><td>' + esc(l.designation) + '</td><td class="text-right">' + esc(l.stock) + '</td><td class="text-right">' + esc(l.en_route || '') + '</td><td>' + esc(l.motif) + '</td><td class="text-right font-semibold">' + esc(l.quantite) + ' ' + esc(l.unite) + '</td></tr>'; }).join('') + '</tbody></table></div>'
            : '<p class="py-6 text-center hint">Rien à commander : le stock couvre les ' + P.jours + ' prochains jours.</p>'),
        footer: '<button class="btn" data-no>Annuler</button>' + (P.lignes.length ? '<button class="btn" id="ds-edit">Modifier avant d\'envoyer</button><button class="btn btn-primary" id="ds-go">Envoyer la commande</button>' : '') });
      m.querySelector('[data-no]').onclick = closeModal;
      m.querySelector('#ds-calc').onclick = function (ev) { uiGuard(ev.target, async function () { jours = Number(m.querySelector('#ds-j').value) || 7; P = await api('commandes.proposition', { site_id: sid, jours: jours }); afficher(); }); };
      if (P.lignes.length) {
        m.querySelector('#ds-edit').onclick = function () { closeModal(); newCommande({ site_id: sid, date_livraison: m.querySelector('#ds-d').value, commentaire: 'Générée depuis le stock (couverture ' + P.jours + ' j)', lignes: P.lignes.map(function (l) { return { produit_id: l.produit_id, quantite: l.quantite }; }) }); };
        m.querySelector('#ds-go').onclick = function (ev) { uiGuard(ev.target, async function () { const r = await api('commandes.depuisStock', { site_id: sid, jours: P.jours, date_livraison: m.querySelector('#ds-d').value }); closeModal(); toast('Commande ' + r.numero + ' envoyée (' + r.nb + ' produits).'); await reload(); }); };
      }
    };
    afficher();
  }

  function newCommande(preset) {
    if (!D.produits.length) { toast('Le catalogue est vide : demandez au Gérant d\'ajouter des produits.', 'error'); return; }
    preset = preset || null; const site = preset ? (D.sites.find(function (x) { return x.site_id === preset.site_id; }) || D.sites[0]) : D.sites[0];
    const siteField = D.sites.length > 1 ? uiSel('Site', 'k_site', D.sites.map(function (s) { return [s.site_id, s.nom]; }), site.site_id) : '';
    const byLabel = {}; D.produits.forEach(function (p) { byLabel[p.code + ' - ' + p.designation] = p; });
    const p = openModal({ title: 'Nouvelle commande', wide: true,
      body: '<datalist id="dl-cprod">' + D.produits.map(function (x) { return '<option value="' + esc(x.code + ' - ' + x.designation) + '">'; }).join('') + '</datalist><form novalidate>' +
        '<div class="grid md:grid-cols-3 gap-4 mb-3">' + siteField + uiFld('Date de livraison prévue', 'k_livr', preset ? preset.date_livraison : '', { type: 'date' }) + uiFld('Commentaire (facultatif)', 'k_com', preset ? preset.commentaire : '') + '</div>' +
        '<div class="overflow-x-auto"><table class="tbl"><thead><tr><th>Produit</th><th style="width:8rem">Quantité demandée</th><th></th></tr></thead><tbody id="k-body"></tbody></table></div>' +
        '<button type="button" class="btn btn-sm mt-2" id="k-add">Ajouter une ligne</button></form>',
      footer: '<button class="btn" data-c2>Annuler</button><button class="btn btn-primary" id="k-save">Envoyer la commande</button>' });
    p.querySelector('[data-c2]').onclick = closeModal;
    function addLine() {
      const tr = document.createElement('tr');
      tr.innerHTML = '<td><input class="input k-p" list="dl-cprod" aria-label="Produit"><span class="hint k-un"></span></td>' +
        '<td><input class="input k-q" type="number" min="0" step="any" aria-label="Quantité"></td><td><button type="button" class="btn btn-sm btn-danger k-x">Retirer</button></td>';
      p.querySelector('#k-body').appendChild(tr);
      tr.querySelector('.k-p').onchange = function (e) { const pr = byLabel[e.target.value]; tr.querySelector('.k-un').textContent = pr ? 'Unité : ' + pr.unite : ''; };
      tr.querySelector('.k-x').onclick = function () { tr.remove(); };
    }
    if (preset) preset.lignes.forEach(function (l) { addLine(); const tr = p.querySelector('#k-body').lastChild, pr = D.produits.find(function (x) { return x.produit_id === l.produit_id; }); if (pr) { tr.querySelector('.k-p').value = pr.code + ' - ' + pr.designation; tr.querySelector('.k-un').textContent = 'Unité : ' + pr.unite; } tr.querySelector('.k-q').value = l.quantite; });
    else { addLine(); addLine(); addLine(); }
    p.querySelector('#k-add').onclick = addLine;
    p.querySelector('#k-save').onclick = function (ev) {
      uiGuard(ev.target, async function () {
        const lignes = [];
        p.querySelectorAll('#k-body tr').forEach(function (tr) {
          const pv = tr.querySelector('.k-p').value.trim(), qv = tr.querySelector('.k-q').value;
          if (!pv && !qv) return;
          const pr = byLabel[pv]; if (!pr) throw new Error('Choisissez un produit dans la liste proposée.');
          lignes.push({ produit_id: pr.produit_id, qte_demandee: qv });
        });
        const siteId = D.sites.length > 1 ? p.querySelector('#k_site').value : site.site_id;
        await api('commandes.save', { site_id: siteId, commentaire: p.querySelector('#k_com').value, date_livraison: p.querySelector('#k_livr').value, lignes: lignes });
        closeModal(); toast('Commande envoyée.'); await reload();
      });
    };
  }

  // Fiche de commande imprimable (quantités demandées et validées)
  function docCommande(c) {
    const validated = c.statut !== 'EN_ATTENTE';
    return { titre: 'Commande', numero: c.numero, fichier: docFileName('CMD', c.numero), date: c.date, statut: (STAT[c.statut] || [c.statut])[0],
      meta: [['Site', c.site_nom]].concat(clientMeta(c.site_nom), [['Demandeur', c.demandeur_nom], ['Validée par', c.valide_par_nom]], c.date_livraison ? [['Livraison prévue', dateFr(c.date_livraison)]] : []),
      cols: [{ h: 'Code' }, { h: 'Désignation' }, { h: 'Demandé', r: true }].concat(validated ? [{ h: 'Validé', r: true }, { h: 'Motif de l\'écart' }] : []),
      rows: c.lignes.map(function (l) {
        const pr = D.produits.find(function (x) { return x.produit_id === l.produit_id; }) || {}, u = ' ' + (pr.unite || '');
        return [pr.code || '', pr.designation || l.produit_id, l.qte_demandee + u].concat(validated ? [l.qte_validee === '' ? '—' : l.qte_validee + u, l.motif_ajustement || ''] : []);
      }),
      notes: c.commentaire, signatures: ['Demandeur (site)', 'Cellule Opérations'] };
  }

  function detail(c) {
    const canValidate = ops && peutValider() && c.statut === 'EN_ATTENTE';
    const canDispatch = ops && peutExpedier() && aExpedier(c);
    const canRevert = ops && peutValider() && c.statut === 'VALIDEE';
    const showValidated = c.statut !== 'EN_ATTENTE';
    const activeDemande = (c.demandes || []).find(function (d) { return d.statut === 'EN_ATTENTE_APPROBATION' || d.statut === 'APPROUVEE'; });
    const p = openModal({ title: 'Commande ' + c.numero, wide: true,
      body: '<div class="grid md:grid-cols-3 gap-3 text-sm py-2">' + (ops ? '<div><div class="hint">Site</div><b>' + esc(c.site_nom) + '</b></div>' : '') +
        '<div><div class="hint">Demandeur</div><b>' + esc(c.demandeur_nom) + '</b></div><div><div class="hint">Statut</div>' + badge(c.statut) + '</div></div>' +
        (c.commentaire ? '<p class="hint mb-2">' + esc(c.commentaire) + '</p>' : '') +
        (activeDemande ? '<div class="panel p-4 mb-3" style="background:#f6e7c8;border-color:#e8d19a">' +
          '<p class="text-sm"><b>Demande d\'achat ' + esc(activeDemande.numero) + '</b> — ' +
          (activeDemande.statut === 'EN_ATTENTE_APPROBATION' ? 'en attente d\'approbation du Gérant' : 'approuvée, en attente d\'achat par le Service Achat') +
          ' pour : ' + activeDemande.lignes.map(function (l) { return esc(l.designation) + ' (' + esc(l.quantite) + ' ' + esc(l.unite) + ')'; }).join(', ') + '.</p></div>' : '') +
        (c.livraisons && c.livraisons.length ? '<h3 class="display mb-2">Bons de livraison</h3><div class="mb-3">' + c.livraisons.map(function (bl) {
          return '<div class="flex flex-wrap items-center justify-between gap-2 py-1"><span><b>' + esc(bl.numero) + '</b> <span class="hint">' + dateFr(bl.date) + ' · ' + bl.lignes.length + ' produit(s) · ' + (bl.statut === 'RECEPTIONNEE' ? 'réceptionné' : 'en transit') + '</span></span>' +
            '<button class="btn btn-sm" data-bl="' + esc(bl.bl_id) + '">Imprimer le bon</button></div>'; }).join('') + '</div>' : '') +
        '<div class="overflow-x-auto"><table class="tbl"><thead><tr><th>Produit</th><th class="text-right">Demandé</th>' +
        (canValidate ? '<th style="width:9rem">Validé</th><th>Motif si écart</th>' : showValidated ? '<th class="text-right">Validé</th>' : '') + '</tr></thead><tbody id="d-body">' +
        c.lignes.map(function (l) {
          const pr = D.produits.find(function (x) { return x.produit_id === l.produit_id; }), name = pr ? pr.code + ' - ' + pr.designation : l.produit_id;
          return '<tr data-l="' + esc(l.ligne_id) + '"><td>' + esc(name) + '<span class="hint"> (' + esc(l.stock_site) + ' ' + esc(pr ? pr.unite : '') + ' en stock au moment de la demande)</span></td>' +
            '<td class="text-right">' + esc(l.qte_demandee) + '</td>' +
            (canValidate ? '<td><input class="input v-q" type="number" min="0" step="any" value="' + esc(l.qte_demandee) + '" aria-label="Quantité validée pour ' + esc(name) + '"></td><td><input class="input v-m" placeholder="Si différent de la demande"></td>'
              : showValidated ? '<td class="text-right">' + (l.qte_validee === '' ? '—' : esc(l.qte_validee)) + '</td>' : '') + '</tr>';
        }).join('') + '</tbody></table></div>',
      footer: (canValidate ? '<button class="btn btn-danger mr-auto" id="d-reject">Tout rejeter</button><button class="btn btn-primary" id="d-validate">Valider</button>'
        : '') + (canRevert ? '<button class="btn btn-danger" id="d-revert">Annuler la validation</button>' : '')
        + (canDispatch ? '<button class="btn btn-primary" id="d-dispatch">Expédier ce qui est disponible</button>' : '') + '<button class="btn" data-c2>Fermer</button>' + printBtn('d-print') });
    p.querySelector('[data-c2]').onclick = closeModal;
    onPrint(p, 'd-print', function () { return docCommande(c); });
    p.querySelectorAll('[data-bl]').forEach(function (b) { b.onclick = function () { printDoc(docBL(c.livraisons.find(function (x) { return x.bl_id === b.dataset.bl; }), c.site_nom, c.numero)); }; });
    const dv = p.querySelector('#d-validate');
    if (dv) dv.onclick = function (ev) {
      uiGuard(ev.target, async function () {
        const lignes = []; p.querySelectorAll('#d-body tr').forEach(function (tr) { lignes.push({ ligne_id: tr.dataset.l, qte_validee: tr.querySelector('.v-q').value, motif_ajustement: tr.querySelector('.v-m').value }); });
        await api('commandes.validate', { commande_id: c.commande_id, lignes: lignes });
        closeModal(); toast('Commande traitée.'); await reload();
      });
    };
    const dr = p.querySelector('#d-reject');
    if (dr) dr.onclick = async function () {
      if (!(await ask('Rejeter entièrement cette commande ?', 'Rejeter'))) return;
      uiGuard(dr, async function () {
        const lignes = c.lignes.map(function (l) { return { ligne_id: l.ligne_id, qte_validee: 0, motif_ajustement: 'Rejetée' }; });
        await api('commandes.validate', { commande_id: c.commande_id, lignes: lignes });
        closeModal(); toast('Commande rejetée.'); await reload();
      });
    };
    const dd = p.querySelector('#d-dispatch');
    if (dd) dd.onclick = function (ev) {
      uiGuard(ev.target, async function () {
        const r = await api('commandes.dispatch', { commande_id: c.commande_id });
        closeModal();
        const parts = [];
        if (r.bl) parts.push('Bon de livraison ' + r.bl.numero + ' généré pour ce qui est disponible.');
        if (r.demande) parts.push(r.demande.existante ? 'Le reste est déjà couvert par la demande d\'achat ' + r.demande.numero + '.' : 'Demande d\'achat ' + r.demande.numero + ' créée pour : ' + r.manquants.join(', ') + ' — en attente d\'approbation du Gérant.');
        toast(parts.join(' ') || 'Rien de nouveau à expédier.');
        await reload();
      });
    };
    const dr2 = p.querySelector('#d-revert');
    if (dr2) dr2.onclick = async function () {
      if (!(await ask('Renvoyer cette commande en attente ? Les quantités validées seront à ressaisir.', 'Annuler la validation'))) return;
      uiGuard(dr2, async function () {
        await api('commandes.cancelValidation', { commande_id: c.commande_id });
        closeModal(); toast('Commande renvoyée en attente.'); await reload();
      });
    };
  }
})();
</script>
