<?php http_response_code(404); exit; ?>
<div id="bc-root">
  <div class="mb-5">
    <h1 class="display text-2xl">Bons de commande</h1>
    <p class="hint" id="bc-sub"></p>
  </div>
  <div id="bc-tabs" role="tablist" class="flex flex-wrap border-b mb-5" style="border-color:var(--line)"></div>
  <div id="bc-panel"></div>
</div>

<script>
(function () {
  let D = null, canEdit = false, tab = null, filtre = '';
  const STAT = { BROUILLON: ['Brouillon', 'warn'], A_VALIDER: ['À valider (cellule opération)', 'warn'], ATTENTE_GERANT: ['En attente du Gérant', 'warn'], VALIDE: ['Validé, à envoyer', ''],
    COMMANDE: ['Commandé', ''], PARTIEL: ['Partiellement reçu', 'warn'], RECU: ['Reçu', ''], CLOS: ['Clos (reliquat abandonné)', ''], ANNULE: ['Annulé', 'off'] };
  const on = function (v) { return v === true || String(v).toLowerCase() === 'true'; };
  const $b = function (id) { return document.getElementById(id); };
  const r2 = function (n) { return Math.round(n * 100) / 100; };
  const num = function (v) { return parseFloat(String(v).replace(',', '.')) || 0; };
  const four = function (id) { return D.fournisseurs.find(function (f) { return f.fournisseur_id === id; }); };
  const actifs = function () { return D.fournisseurs.filter(function (f) { return on(f.actif); }); };
  const label = function (p) { return p.code + ' - ' + p.designation; };
  const d10 = function (v) { return v ? String(v).slice(0, 10) : ''; };
  // Rôles : le serveur revérifie chaque action ; ici on n'affiche que les boutons utiles à la personne connectée
  const isAch = function () { return canEdit && (D.role === 'ACHAT' || D.role === 'ADMIN'); };
  const isOps = function () { return canEdit && (D.role === 'OPERATIONS' || D.role === 'ADMIN'); };
  const isGer = function () { return canEdit && D.role === 'ADMIN'; };
  const badge = function (st) {
    const b = STAT[st]; if (!b) return '';
    return '<span class="badge' + (b[1] === 'off' ? ' badge-off' : '') + '"' + (b[1] === 'warn' ? ' style="background:#f6e7c8;color:#7a5410"' : '') + '>' + b[0] + '</span>';
  };
  // Bons qui attendent une action de la personne connectée
  const aTraiter = function (b) {
    return (isOps() && b.statut === 'A_VALIDER') || (isGer() && b.statut === 'ATTENTE_GERANT') ||
      (isAch() && ((b.statut === 'BROUILLON' && b.motif_rejet) || b.statut === 'VALIDE' || b.statut === 'PARTIEL'));
  };
  function parSite(detail) {
    const m = {}, o = [];
    detail.forEach(function (d) { if (!(d.site_nom in m)) { m[d.site_nom] = 0; o.push(d.site_nom); } m[d.site_nom] = r2(m[d.site_nom] + Number(d.quantite)); });
    return o.map(function (n) { return esc(n) + ' : <b>' + m[n] + '</b>'; }).join(' · ');
  }

  window.moduleInit = async function (o) { canEdit = o.canEdit; await reload(); };
  async function reload() {
    D = await api('bonsCommande.bootstrap');
    const sub = { ACHAT: 'Générez en un clic le stock manquant, soumettez à la cellule opération, puis envoyez au fournisseur et réceptionnez la marchandise.',
      OPERATIONS: 'Validez les bons soumis par l\'acheteur. Au-delà de ' + money(D.seuil) + ', le bon passe ensuite au Gérant.',
      ADMIN: 'Approuvez les bons dont le montant dépasse ' + money(D.seuil) + ' (seuil configurable dans Configuration → Finance).' };
    $b('bc-sub').textContent = sub[D.role] || 'Suivi des bons de commande fournisseurs et de leur validation.';
    if (!tab) tab = isAch() && D.aCommander.length ? 'commander' : 'bons';
    if (tab === 'commander' && !isAch()) tab = 'bons';
    if (!filtre && !tab_init) { tab_init = true; if (D.bons.some(aTraiter)) filtre = 'MOI'; }
    render();
    if (window.refreshBadges) refreshBadges();
  }
  let tab_init = false;

  function render() {
    const tabs = (isAch() ? [['commander', 'À commander' + (D.aCommander.length ? ' (' + D.aCommander.length + ')' : '')]] : []).concat([['bons', 'Bons de commande'], ['regles', 'Règles fournisseur']]);
    $b('bc-tabs').innerHTML = tabs.map(function (t) { return '<button class="tab" role="tab" data-t="' + t[0] + '" aria-selected="' + (tab === t[0]) + '">' + t[1] + '</button>'; }).join('');
    document.querySelectorAll('#bc-tabs [data-t]').forEach(function (b) { b.onclick = function () { tab = b.dataset.t; render(); }; });
    ({ commander: viewCommander, bons: viewBons, regles: viewRegles })[tab]();
  }

  // ───────────── À commander (acheteur) ─────────────
  function viewCommander() {
    const g = D.aCommander;
    if (!g.length) {
      $b('bc-panel').innerHTML = '<div class="panel p-8 text-center hint">Rien à commander : toutes les demandes des sites sont déjà reprises dans un bon, et aucun produit n\'est sous son seuil d\'alerte. Les nouveaux besoins apparaîtront ici automatiquement.</div>';
      return;
    }
    $b('bc-panel').innerHTML = '<div class="panel p-4 mb-4"><p class="hint mb-3" style="max-width:48rem">Voici le stock manquant, avec les quantités par défaut : les demandes des sites (additionnées) et les produits sous leur seuil d\'alerte. Un bon par fournisseur selon vos règles ; sans règle, un bon par famille où vous choisirez le fournisseur. Rien ne part chez le fournisseur avant la validation de la cellule opération' +
      ' (et du Gérant au-delà de ' + esc(money(D.seuil)) + ').</p><div class="flex flex-wrap gap-2">' +
      '<button class="btn btn-primary" id="bc-gen-sub">Générer et soumettre à la cellule opération</button><button class="btn" id="bc-gen">Générer en brouillons seulement</button>' + printBtn('bc-br', 'Bon de reconstitution (PDF)') + '<button class="btn" id="bc-br-x">Excel</button></div></div>' +
      g.map(function (x) {
        const titre = x.fournisseur_id ? esc(x.fournisseur_nom) : 'Famille « ' + esc(x.famille_libelle) + ' » : fournisseur à choisir';
        const note = (x.fournisseur_id ? 'Fournisseur défini par vos règles.' : 'Aucune règle fournisseur pour ces produits.') + (x.fusion_avec ? ' Sera ajouté au brouillon existant <b>' + esc(x.fusion_avec) + '</b>.' : '');
        return '<div class="panel mb-4"><div class="px-4 pt-3"><h3 class="display">' + titre + '</h3><p class="hint">' + note + '</p></div><div class="overflow-x-auto"><table class="tbl"><thead><tr><th>Produit</th><th class="text-right">Quantité par défaut</th><th>Origine du besoin</th></tr></thead><tbody>' +
          x.lignes.map(function (l) {
            const das = []; l.detail.forEach(function (d) { if (das.indexOf(d.demande_numero) < 0 && d.demande_numero !== 'Seuil d\'alerte') das.push(d.demande_numero); });
            return '<tr><td>' + esc(l.designation) + '<br><span class="hint">' + esc(l.categorie) + '</span></td><td class="text-right whitespace-nowrap">' + esc(l.quantite) + ' ' + esc(l.unite) + '</td><td>' + parSite(l.detail) + (das.length ? '<br><span class="hint">' + esc(das.join(', ')) + '</span>' : '') + '</td></tr>';
          }).join('') + '</tbody></table></div></div>';
      }).join('');
    const lancer = function (soumettre) {
      return function (ev) {
        uiGuard(ev.target, async function () {
          const r = await api('bonsCommande.generate', { soumettre: soumettre });
          const parts = [];
          if (r.crees) parts.push(r.crees + ' bon(s) créé(s)');
          if (r.completes) parts.push(r.completes + ' brouillon(s) complété(s)');
          if (soumettre) parts.push(r.soumis + ' soumis à la cellule opération');
          let msg = parts.join(', ') + '.';
          if (soumettre && r.refuses && r.refuses.length) msg += ' À compléter avant de soumettre : ' + r.refuses.map(function (x) { return x.raison; }).join(' ; ');
          else if (!soumettre) msg += r.sans_fournisseur ? ' Choisissez le fournisseur des bons sans règle, vérifiez les prix, puis soumettez-les.' : ' Vérifiez les prix, puis soumettez-les.';
          toast(msg); tab = 'bons'; filtre = soumettre ? '' : 'BROUILLON'; await reload();
        });
      };
    };
    $b('bc-gen-sub').onclick = lancer(true); $b('bc-gen').onclick = lancer(false);
    onPrint($b('bc-panel'), 'bc-br', function () { return docReconstitution(); });
    $b('bc-br-x').onclick = function () { xlsxDownload(xlReconstitution()); };
  }

  // Bon de reconstitution du stock : la liste « À commander » telle qu'elle est au moment de l'édition
  function docReconstitution() {
    const now = new Date(), hhmm = String(now.getHours()).padStart(2, '0') + String(now.getMinutes()).padStart(2, '0');
    const rows = []; let n = 0;
    D.aCommander.forEach(function (x) {
      x.lignes.forEach(function (l) { n++; rows.push([x.fournisseur_id ? x.fournisseur_nom : 'Famille ' + x.famille_libelle + ' (à choisir)', (l.code ? l.code + ' - ' : '') + l.designation, l.quantite + ' ' + l.unite,
        l.detail.map(function (d) { return d.site_nom + ' ' + d.quantite; }).join(' ; ')]); });
    });
    return { titre: 'Bon de reconstitution du stock', numero: '', fichier: 'BR-' + todayIso() + '-' + hhmm, date: todayIso(), meta: [['Produits à commander', String(n)], ['Origine', 'Demandes des sites et seuils d\'alerte']],
      cols: [{ h: 'Fournisseur' }, { h: 'Désignation' }, { h: 'Quantité', r: true }, { h: 'Origine du besoin' }], rows: rows,
      notes: 'Quantités par défaut avant validation. Chaque bon de commande généré passe par la cellule opération (et le Gérant au-delà de ' + money(D.seuil) + ').',
      signatures: ['Établi par (acheteur)', 'Visa cellule opération'] };
  }
  function xlReconstitution() {
    const rows = [];
    D.aCommander.forEach(function (x) { x.lignes.forEach(function (l) { rows.push([x.fournisseur_id ? x.fournisseur_nom : 'À choisir (' + x.famille_libelle + ')', l.code, l.designation, l.categorie, l.unite, l.quantite, l.detail.map(function (d) { return d.site_nom + ' ' + d.quantite; }).join(' ; ')]); }); });
    return { fichier: 'BR-' + todayIso(), feuilles: [{ nom: 'Reconstitution', titre: 'Bon de reconstitution du stock', sousTitre: 'Édité le ' + dateFr(todayIso()) + ' · quantités par défaut avant validation',
      cols: [{ h: 'Fournisseur' }, { h: 'Code' }, { h: 'Produit', t: 'gras' }, { h: 'Famille' }, { h: 'Unité' }, { h: 'Quantité', t: 'qty' }, { h: 'Origine du besoin' }], rows: rows }] };
  }

  // ───────────── Liste des bons ─────────────
  function viewBons() {
    const nMoi = D.bons.filter(aTraiter).length;
    $b('bc-panel').innerHTML = '<div class="flex flex-wrap items-end justify-between gap-3 mb-4"><div class="w-full sm:w-72">' +
      uiSel('Afficher', 'bc-f', [['', 'Tous les bons'], ['MOI', 'À traiter par moi (' + nMoi + ')']].concat(Object.keys(STAT).map(function (k) { return [k, STAT[k][0]]; })), filtre) + '</div>' +
      '<div class="flex flex-wrap gap-2">' + (isAch() ? '<button class="btn" id="bc-subAll">Soumettre tous les brouillons prêts</button><button class="btn btn-primary" id="bc-new">Nouveau bon manuel</button>' : '') + '<button class="btn" id="bc-xl">Exporter Excel</button></div></div>' +
      '<div class="panel overflow-x-auto"><table class="tbl"><thead><tr><th>N°</th><th>Date</th><th>Fournisseur</th><th>Familles</th><th class="text-right">Lignes</th><th class="text-right">Montant</th><th>Statut</th><th></th></tr></thead><tbody id="bc-body"></tbody></table></div>';
    $b('bc-f').onchange = function (e) { filtre = e.target.value; rows(); };
    if (isAch()) {
      $b('bc-new').onclick = function () { bonModal(null); };
      $b('bc-subAll').onclick = function (ev) {
        uiGuard(ev.target, async function () {
          const r = await api('bonsCommande.submitAll');
          toast(r.soumis + ' bon(s) soumis à la cellule opération.' + (r.refuses.length ? ' À compléter : ' + r.refuses.map(function (x) { return x.raison; }).join(' ; ') : ''), r.refuses.length && !r.soumis ? 'error' : undefined);
          filtre = ''; await reload();
        });
      };
    }
    $b('bc-xl').onclick = function () { xlsxDownload(xlJournal()); };
    rows();
  }
  function rows() {
    const list = D.bons.filter(function (b) { return filtre === 'MOI' ? aTraiter(b) : (!filtre || b.statut === filtre); });
    $b('bc-body').innerHTML = list.length ? list.map(function (b) {
      const f = b.fournisseur_id ? esc(b.fournisseur_nom) : '<span class="hint">À choisir</span>';
      const note = b.statut === 'BROUILLON' && b.motif_rejet ? '<br><span class="hint" style="color:var(--danger)">Renvoyé : ' + esc(b.motif_rejet) + '</span>' : b.statut === 'ATTENTE_GERANT' ? '<br><span class="hint">Montant supérieur au seuil</span>' : '';
      const bt = aTraiter(b) ? 'Traiter' : (isAch() && b.statut === 'BROUILLON' ? 'Modifier' : 'Ouvrir');
      return '<tr><td class="whitespace-nowrap font-semibold">' + esc(b.numero) + '</td><td class="whitespace-nowrap">' + dateFr(b.date) + '</td><td>' + f + '</td><td>' + esc(b.familles.join(', ')) + '</td>' +
        '<td class="text-right">' + b.lignes.length + '</td><td class="text-right">' + money(b.total) + '</td><td>' + badge(b.statut) + note + '</td>' +
        '<td class="text-right"><button class="btn btn-sm' + (bt === 'Traiter' ? ' btn-primary' : '') + '" data-b="' + esc(b.bc_id) + '">' + bt + '</button></td></tr>';
    }).join('') : '<tr><td colspan="8" class="text-center py-10 hint">' + (D.bons.length ? 'Aucun bon ne correspond à ce filtre.' : 'Aucun bon de commande. ' + (isAch() ? 'Générez-les depuis l\'onglet « À commander », ou créez un bon manuel.' : '')) + '</td></tr>';
    document.querySelectorAll('#bc-body [data-b]').forEach(function (b) { b.onclick = function () { bonModal(D.bons.find(function (x) { return x.bc_id === b.dataset.b; })); }; });
  }

  // Journal des commandes d'achat (Excel) : un onglet par bon, un onglet par ligne
  function xlJournal() {
    const oui = function (v) { return on(v) ? 'Oui' : 'Non'; }, lignes = [];
    const bons = D.bons.map(function (b) {
      b.lignes.forEach(function (l) { lignes.push([b.numero, b.fournisseur_nom, STAT[b.statut][0], l.code, l.designation, l.categorie, l.unite, Number(l.quantite), Number(l.prix_unitaire), l.montant, l.recu, l.reste, l.repartition.map(function (x) { return x.site_nom + ' ' + x.quantite; }).join(' ; ')]); });
      return [b.numero, d10(b.date), b.fournisseur_nom, b.familles.join(', '), STAT[b.statut][0], b.lignes.length, b.total, d10(b.date_soumission), b.soumis_par_nom, d10(b.date_valide_ops), b.valide_ops_par_nom,
        b.statut === 'BROUILLON' || b.statut === 'A_VALIDER' ? (b.depasse_seuil ? 'Oui (montant > seuil)' : 'Non') : oui(b.gerant_requis), d10(b.date_approbation_gerant), b.approuve_gerant_par_nom, d10(b.date_envoi), b.motif_rejet];
    });
    return { fichier: 'JOURNAL-COMMANDES-ACHAT-' + todayIso(), feuilles: [
      { nom: 'Bons de commande', titre: 'Journal des bons de commande fournisseurs', sousTitre: 'Édité le ' + dateFr(todayIso()) + ' · seuil d\'approbation du Gérant : ' + money(D.seuil),
        cols: [{ h: 'N°' }, { h: 'Date', t: 'date' }, { h: 'Fournisseur' }, { h: 'Familles' }, { h: 'Statut' }, { h: 'Lignes', t: 'int' }, { h: 'Montant', t: 'money' }, { h: 'Soumis le', t: 'date' }, { h: 'Soumis par' },
          { h: 'Validé le (cellule opération)', t: 'date' }, { h: 'Validé par' }, { h: 'Approbation Gérant requise' }, { h: 'Approuvé le', t: 'date' }, { h: 'Approuvé par (Gérant)' }, { h: 'Envoyé le', t: 'date' }, { h: 'Dernier motif de renvoi' }],
        rows: bons, totaux: [['TOTAL', '', '', '', '', D.bons.reduce(function (t, b) { return t + b.lignes.length; }, 0), r2(D.bons.reduce(function (t, b) { return t + b.total; }, 0)), '', '', '', '', '', '', '', '', '']] },
      { nom: 'Lignes', titre: 'Détail des lignes de commande', cols: [{ h: 'Bon' }, { h: 'Fournisseur' }, { h: 'Statut' }, { h: 'Code' }, { h: 'Produit', t: 'gras' }, { h: 'Famille' }, { h: 'Unité' }, { h: 'Quantité', t: 'qty' }, { h: 'Prix unitaire', t: 'money' },
        { h: 'Montant', t: 'money' }, { h: 'Reçu', t: 'qty' }, { h: 'Reste à recevoir', t: 'qty' }, { h: 'Besoin par site' }], rows: lignes }] };
  }

  // ───────────── Fenêtre d'un bon ─────────────
  function circuitHtml(b) {
    const it = [];
    if (b.date_soumission) it.push('Soumis à la cellule opération par <b>' + esc(b.soumis_par_nom || '—') + '</b> le ' + dateFr(b.date_soumission));
    if (b.date_valide_ops) it.push('Validé par la cellule opération : <b>' + esc(b.valide_ops_par_nom || '—') + '</b> le ' + dateFr(b.date_valide_ops) + ' (' + esc(money(b.montant_valide)) + ')');
    if (on(b.gerant_requis)) it.push(b.approuve_gerant_par ? 'Approuvé par le Gérant : <b>' + esc(b.approuve_gerant_par_nom || '—') + '</b> le ' + dateFr(b.date_approbation_gerant)
      : '<b>Approbation du Gérant requise</b> : montant supérieur au seuil de ' + esc(money(D.seuil)));
    else if (b.date_valide_ops) it.push('Approbation du Gérant non requise (montant ≤ ' + esc(money(D.seuil)) + ')');
    if (b.statut === 'BROUILLON' && b.motif_rejet) return '<div class="panel p-3 mb-3" style="border-left:4px solid var(--danger)"><b>Renvoyé par ' + esc(b.rejete_par_nom || '—') + ' :</b> ' + esc(b.motif_rejet) + '</div>';
    return it.length ? '<div class="panel p-3 mb-3"><div class="hint mb-1">Suivi de validation</div><ul class="text-sm" style="list-style:disc;padding-left:1.1rem">' + it.map(function (x) { return '<li>' + x + '</li>'; }).join('') + '</ul></div>' : '';
  }

  function bonModal(b) {
    const isNew = !b, edit = isAch() && (isNew || b.statut === 'BROUILLON');
    const byLabel = {}; D.produits.forEach(function (x) { byLabel[label(x)] = x; });
    const byId = {}; D.produits.forEach(function (x) { byId[x.produit_id] = x; });
    const lignes = isNew ? [] : b.lignes, suivi = !isNew && ['PARTIEL', 'RECU', 'CLOS'].indexOf(b.statut) >= 0;
    const st = isNew ? 'BROUILLON' : b.statut;
    const entete = edit
      ? '<div class="grid md:grid-cols-3 gap-4 py-2">' + uiFld('Date', 'b_date', isNew ? todayIso() : d10(b.date), { type: 'date' }) +
        uiSel('Fournisseur', 'b_four', [['', '— À choisir —']].concat(actifs().map(function (f) { return [f.fournisseur_id, f.nom]; })), isNew ? '' : b.fournisseur_id) +
        uiFld('Commentaire', 'b_com', isNew ? '' : b.commentaire, { hint: 'Facultatif : conditions, livraison souhaitée…' }) + '</div>'
      : '<div class="grid md:grid-cols-4 gap-3 text-sm py-2"><div><div class="hint">Fournisseur</div><b>' + esc(b.fournisseur_nom || '—') + '</b></div><div><div class="hint">Date</div><b>' + dateFr(b.date) + '</b></div>' +
        '<div><div class="hint">Statut</div>' + badge(b.statut) + '</div><div><div class="hint">Montant</div><b>' + money(b.total) + '</b></div>' +
        (b.commentaire ? '<div class="md:col-span-4"><div class="hint">Commentaire</div>' + esc(b.commentaire) + '</div>' : '') + '</div>';
    const corps = edit
      ? '<datalist id="dl-bc">' + D.produits.map(function (x) { return '<option value="' + esc(label(x)) + '">'; }).join('') + '</datalist>' +
        '<div class="overflow-x-auto"><table class="tbl"><thead><tr><th>Produit</th><th style="width:8rem">Quantité</th><th style="width:9rem">Prix unitaire</th><th class="text-right" style="width:9rem">Montant</th><th></th></tr></thead><tbody id="ln-body"></tbody></table></div>' +
        '<div class="flex flex-wrap items-center justify-between gap-2 mt-2"><button type="button" class="btn btn-sm" id="ln-add">Ajouter une ligne</button><div class="display text-lg">Total : <span id="ln-total">0,00</span></div></div>' +
        '<p class="hint mt-1" id="ln-seuil"></p>' +
        (isNew ? '' : '<p class="hint mt-2">Retirer une ligne remet les demandes des sites correspondantes dans « À commander ». Modifier une quantité ne change pas les demandes d\'origine.</p>')
      : '<div class="overflow-x-auto"><table class="tbl"><thead><tr><th>Produit</th><th class="text-right">Quantité</th><th class="text-right">Prix unitaire</th><th class="text-right">Montant</th>' + (suivi ? '<th class="text-right">Reçu</th><th class="text-right">Reste</th>' : '') + '<th>Besoin par site</th></tr></thead><tbody>' +
        lignes.map(function (l) {
          return '<tr><td>' + esc(l.designation) + '</td><td class="text-right whitespace-nowrap">' + esc(l.quantite) + ' ' + esc(l.unite) + '</td><td class="text-right">' + money(l.prix_unitaire) + '</td><td class="text-right">' + money(l.montant) + '</td>' +
            (suivi ? '<td class="text-right">' + esc(l.recu) + '</td><td class="text-right"' + (l.reste > 0 ? ' style="color:var(--danger);font-weight:600"' : '') + '>' + esc(l.reste) + '</td>' : '') +
            '<td>' + (l.repartition.length ? l.repartition.map(function (x) { return esc(x.site_nom) + ' : <b>' + x.quantite + '</b>'; }).join(' · ') : '<span class="hint">—</span>') + '</td></tr>';
        }).join('') + '</tbody></table></div>' + livraisonsHtml(b);
    // Actions possibles selon le statut ET le rôle
    const peutRenvoyer = !isNew && ((st === 'A_VALIDER' && isOps()) || (st === 'ATTENTE_GERANT' && isGer()));
    const btn = [];
    if (edit) {
      if (!isNew) btn.push('<button class="btn btn-danger mr-auto" id="b-del">Supprimer le brouillon</button>');
      btn.push('<button class="btn" data-c2>Fermer</button>', printBtn('b-print'), '<button class="btn" id="b-save">Enregistrer</button>', '<button class="btn btn-primary" id="b-submit">Enregistrer et soumettre à la cellule opération</button>');
    } else {
      if (peutRenvoyer) btn.push('<button class="btn btn-danger mr-auto" id="b-return">Renvoyer à l\'acheteur</button>');
      else if (isAch() && ['COMMANDE', 'VALIDE', 'A_VALIDER', 'ATTENTE_GERANT'].indexOf(st) >= 0) btn.push('<button class="btn btn-danger mr-auto" id="b-cancel">Annuler le bon</button>');
      if (isAch() && st === 'PARTIEL') btn.push('<button class="btn btn-danger mr-auto" id="b-close">Clôturer le reliquat</button>');
      btn.push('<button class="btn" data-c2>Fermer</button>', printBtn('b-print'));
      if (isAch() && ['A_VALIDER', 'ATTENTE_GERANT', 'VALIDE'].indexOf(st) >= 0) btn.push('<button class="btn" id="b-reopen">Rappeler en brouillon</button>');
      if (st === 'A_VALIDER' && isOps()) btn.push('<button class="btn btn-primary" id="b-validate">Valider le bon</button>');
      if (st === 'ATTENTE_GERANT' && isGer()) btn.push('<button class="btn btn-primary" id="b-approve">Approuver (Gérant)</button>');
      if (st === 'VALIDE' && isAch()) btn.push('<button class="btn btn-primary" id="b-send">Envoyer au fournisseur</button>');
      if (st === 'COMMANDE' && isAch()) btn.push('<button class="btn btn-primary" id="b-recv">Réceptionner la livraison</button>');
      if (st === 'PARTIEL' && isAch()) btn.push('<button class="btn btn-primary" id="b-recv">Réceptionner la suite</button>');
    }
    const motif = peutRenvoyer ? '<div class="mt-4"><label class="label" for="b_motif">Motif si vous renvoyez le bon à l\'acheteur</label><input class="input" id="b_motif" placeholder="Obligatoire pour renvoyer, inutile pour valider"></div>' : '';
    const p = openModal({ title: isNew ? 'Nouveau bon de commande' : 'Bon ' + b.numero, wide: true, body: '<form novalidate>' + (isNew ? '' : circuitHtml(b)) + entete + corps + motif + '</form>', footer: btn.join('') });
    p.querySelector('[data-c2]').onclick = closeModal;
    const g = function (id) { return p.querySelector('#' + id); };
    const done = function (msg) { closeModal(); toast(msg); tab = 'bons'; filtre = ''; return reload(); };
    const act = function (id, fn) { const el = g(id); if (el) el.onclick = function (ev) { uiGuard(ev.target, fn); }; };

    if (edit) {
      const recalc = function () {
        let t = 0;
        p.querySelectorAll('#ln-body tr').forEach(function (tr) {
          const m = num(tr.querySelector('.ln-q').value) * num(tr.querySelector('.ln-u').value);
          tr.querySelector('.ln-m').textContent = m.toLocaleString('fr-FR', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); t += m;
        });
        g('ln-total').textContent = money(t);
        g('ln-seuil').textContent = t > D.seuil ? 'Ce montant dépasse ' + money(D.seuil) + ' : après la cellule opération, le bon devra être approuvé par le Gérant.' : 'Ce montant ne dépasse pas ' + money(D.seuil) + ' : la validation de la cellule opération suffira.';
      };
      const addLine = function (l) {
        const pr = l ? byId[l.produit_id] : null, tr = document.createElement('tr');
        tr.innerHTML = '<td><input class="input ln-p" list="dl-bc" placeholder="Code ou désignation" aria-label="Produit" value="' + esc(pr ? label(pr) : '') + '"><span class="hint ln-un">' +
          (pr ? 'Unité : ' + esc(pr.unite) : '') + (l && l.repartition && l.repartition.length ? ' · Besoin : ' + l.repartition.map(function (x) { return esc(x.site_nom) + ' ' + x.quantite; }).join(', ') : '') + '</span></td>' +
          '<td><input class="input ln-q" type="number" min="0" step="any" aria-label="Quantité" value="' + esc(l ? l.quantite : '') + '"></td>' +
          '<td><input class="input ln-u" type="number" min="0" step="any" aria-label="Prix unitaire" value="' + esc(l ? l.prix_unitaire : '') + '"></td>' +
          '<td class="text-right ln-m">0,00</td><td><button type="button" class="btn btn-sm btn-danger ln-x" aria-label="Retirer la ligne">Retirer</button></td>';
        g('ln-body').appendChild(tr);
        tr.oninput = recalc;
        tr.querySelector('.ln-p').onchange = function (e) {
          const x = byLabel[e.target.value], u = tr.querySelector('.ln-u');
          tr.querySelector('.ln-un').textContent = x ? 'Unité : ' + x.unite : '';
          if (x && u.value === '' && x.prix_reference !== '' && x.prix_reference != null) { u.value = x.prix_reference; recalc(); }
        };
        tr.querySelector('.ln-x').onclick = function () { tr.remove(); recalc(); };
      };
      lignes.forEach(addLine);
      if (isNew) { addLine(); addLine(); }
      recalc();
      g('ln-add').onclick = function () { addLine(); };
      const collect = function () {
        const out = [], trs = p.querySelectorAll('#ln-body tr');
        for (let i = 0; i < trs.length; i++) {
          const tr = trs[i], pv = tr.querySelector('.ln-p').value.trim(), qv = tr.querySelector('.ln-q').value, uv = tr.querySelector('.ln-u').value;
          if (!pv && !qv && !uv) continue;
          const x = byLabel[pv];
          if (!x) throw new Error('Ligne ' + (i + 1) + ' : choisissez le produit dans la liste proposée.');
          out.push({ produit_id: x.produit_id, quantite: qv, prix_unitaire: uv });
        }
        return { bc_id: isNew ? '' : b.bc_id, date: g('b_date').value, fournisseur_id: g('b_four').value, commentaire: g('b_com').value, lignes: out };
      };
      act('b-save', async function () { const r = await api('bonsCommande.save', collect()); await done('Bon ' + r.numero + ' enregistré.'); });
      act('b-submit', async function () {
        const r = await api('bonsCommande.save', collect());
        await api('bonsCommande.submit', { bc_id: r.bc_id });
        await done('Bon ' + r.numero + ' soumis à la cellule opération.');
      });
      onPrint(p, 'b-print', function () { const c = collect(); return docBC({ numero: isNew ? '' : b.numero, date: c.date, statut: 'Brouillon', fournisseur_id: c.fournisseur_id, commentaire: c.commentaire, lignes: c.lignes }); });
      const del = g('b-del');
      if (del) del.onclick = async function (ev) {
        if (!(await ask('Supprimer ce brouillon ? Les demandes des sites qu\'il couvrait retourneront dans « À commander ».', 'Supprimer'))) return;
        uiGuard(ev.target, async function () { await api('bonsCommande.remove', { bc_id: b.bc_id }); await done('Brouillon supprimé.'); });
      };
      return;
    }
    // Lecture ou action : le serveur revérifie le rôle et le statut de chaque action
    act('b-validate', async function () {
      const r = await api('bonsCommande.validateOps', { bc_id: b.bc_id });
      await done(r.gerant_requis ? 'Bon validé. Son montant (' + money(r.total) + ') dépasse ' + money(r.seuil) + ' : il est transmis au Gérant pour approbation.' : 'Bon validé : l\'acheteur peut l\'envoyer au fournisseur.');
    });
    act('b-approve', async function () { await api('bonsCommande.approveGerant', { bc_id: b.bc_id }); await done('Bon approuvé : l\'acheteur peut l\'envoyer au fournisseur.'); });
    act('b-return', async function () { await api('bonsCommande.returnBc', { bc_id: b.bc_id, motif: g('b_motif').value }); await done('Bon renvoyé à l\'acheteur avec votre motif.'); });
    act('b-reopen', async function () { await api('bonsCommande.reopen', { bc_id: b.bc_id }); await done('Bon rappelé en brouillon : les validations obtenues sont annulées.'); });
    act('b-send', async function () { await api('bonsCommande.send', { bc_id: b.bc_id }); await done('Bon marqué comme commandé : transmettez-le au fournisseur (PDF).'); });
    const rc = g('b-recv'); if (rc) rc.onclick = function () { closeModal(); receiveModal(b); };
    const cl = g('b-close');
    if (cl) cl.onclick = async function (ev) {
      if (!(await ask('Clôturer ce bon ? Le reste non livré (' + b.lignes.filter(function (l) { return l.reste > 0; }).length + ' ligne(s)) sera abandonné : il ne sera plus attendu ni recommandé automatiquement. Si vous en avez encore besoin, créez un nouveau bon.', 'Clôturer le reliquat'))) return;
      uiGuard(ev.target, async function () { await api('bonsCommande.close', { bc_id: b.bc_id }); await done('Bon clôturé.'); });
    };
    const ca = g('b-cancel');
    if (ca) ca.onclick = async function (ev) {
      if (!(await ask('Annuler ce bon de commande ? Les demandes des sites qu\'il couvrait retourneront dans « À commander ».', 'Annuler le bon'))) return;
      uiGuard(ev.target, async function () { await api('bonsCommande.cancel', { bc_id: b.bc_id }); await done('Bon annulé.'); });
    };
    onPrint(p, 'b-print', function () { return docBC({ numero: b.numero, date: b.date, statut: STAT[b.statut][0], fournisseur_id: b.fournisseur_id, commentaire: b.commentaire, lignes: b.lignes, suivi: suivi, bon: b }); });
  }

  // Bon de commande PDF (fonctionne aussi sur un brouillon non enregistré : il reprend ce qui est saisi)
  function docBC(o) {
    const f = four(o.fournisseur_id) || {}, byId = {}; D.produits.forEach(function (x) { byId[x.produit_id] = x; });
    let total = 0;
    const rows = o.lignes.map(function (l) {
      const pr = byId[l.produit_id] || {}, m = num(l.quantite) * num(l.prix_unitaire); total += m;
      return [pr.code || '', pr.designation || l.produit_id, l.quantite + ' ' + (pr.unite || ''), money(l.prix_unitaire), money(m)].concat(o.suivi ? [String(l.recu), String(l.reste)] : []);
    });
    const bn = o.bon || {}, meta = [['Fournisseur', f.nom || 'À définir'], ['Contact', [f.contact, f.telephone].filter(Boolean).join(' — ')], ['Adresse', f.adresse], ['Livraison', 'Magasin Central']];
    if (bn.date_valide_ops) meta.push(['Validé par la cellule opération', (bn.valide_ops_par_nom || '') + ' — ' + dateFr(bn.date_valide_ops)]);
    if (on(bn.gerant_requis)) meta.push(['Approbation du Gérant', bn.approuve_gerant_par ? (bn.approuve_gerant_par_nom || '') + ' — ' + dateFr(bn.date_approbation_gerant) : 'Requise (montant > ' + money(D.seuil) + ')']);
    const sign = ['Établi par (acheteur) — nom et signature', 'Visa de la cellule opération'].concat(on(bn.gerant_requis) ? ['Approbation du Gérant'] : []).concat(['Bon pour accord du fournisseur — cachet et signature']);
    return { titre: 'Bon de commande', numero: o.numero, fichier: docFileName('BC', o.numero), date: o.date, statut: o.statut, meta: meta,
      cols: [{ h: 'Code' }, { h: 'Désignation' }, { h: 'Quantité', r: true }, { h: 'Prix unitaire', r: true }, { h: 'Montant', r: true }].concat(o.suivi ? [{ h: 'Reçu', r: true }, { h: 'Reste', r: true }] : []),
      rows: rows, totaux: [['Total', money(total)]], notes: o.commentaire, signatures: sign };
  }

  // Historique des livraisons déjà reçues sur ce bon
  function livraisonsHtml(b) {
    if (!b.receptions || !b.receptions.length) return '';
    return '<h3 class="display mt-5 mb-2">Livraisons reçues</h3><table class="tbl"><thead><tr><th>Date</th><th>N° document</th><th class="text-right">Montant</th></tr></thead><tbody>' +
      b.receptions.map(function (x) { return '<tr><td>' + dateFr(x.date) + '</td><td>' + esc(x.num_document || '—') + '</td><td class="text-right">' + money(x.total) + '</td></tr>'; }).join('') + '</tbody></table>' +
      '<p class="hint mt-2">Chaque livraison est enregistrée comme un achat du Magasin Central : les produits sont entrés en stock, le règlement est du ressort du DAF.' +
      (b.statut === 'PARTIEL' ? ' Il reste des quantités à recevoir : réceptionnez la suite à l\'arrivée, ou clôturez le reliquat si le fournisseur ne livrera pas le reste.' : '') +
      (b.statut === 'CLOS' ? ' Le reliquat a été abandonné.' : '') + '</p>';
  }

  // ───────────── Réception de la livraison → achat du Magasin Central (aucun paiement ici) ─────────────
  function receiveModal(b) {
    const p = openModal({ title: 'Réceptionner ' + b.numero, wide: true,
      body: '<form novalidate><p class="hint py-1">Saisissez ce que le fournisseur a réellement livré <b>cette fois-ci</b> et facturé : cela crée l\'achat du Magasin Central et fait entrer les produits en stock. S\'il manque des quantités, le bon reste ouvert : vous réceptionnerez la suite plus tard. Vous pourrez ensuite expédier vers les sites depuis « Traitement des commandes ». Le paiement du fournisseur est enregistré par le service DAF.</p>' +
        '<div class="grid md:grid-cols-3 gap-4 py-2">' + uiFld('Date de réception', 'r_date', todayIso(), { type: 'date' }) + '<div><div class="hint">Fournisseur</div><b>' + esc(b.fournisseur_nom) + '</b></div>' +
        uiFld('N° du document fournisseur', 'r_doc', '', { hint: 'Facture ou bon de livraison.' }) + '</div>' +
        '<div class="overflow-x-auto"><table class="tbl"><thead><tr><th>Produit</th><th class="text-right">Commandé</th><th class="text-right">Déjà reçu</th><th style="width:8rem">Reçu cette fois</th><th style="width:9rem">Prix unitaire réel</th></tr></thead><tbody>' +
        b.lignes.map(function (l) {
          return '<tr data-l="' + esc(l.ligne_id) + '"><td>' + esc(l.designation) + '</td><td class="text-right whitespace-nowrap">' + esc(l.quantite) + ' ' + esc(l.unite) + '</td><td class="text-right">' + esc(l.recu) + '</td>' +
            '<td><input class="input rc-q" type="number" min="0" step="any" aria-label="Quantité reçue cette fois" value="' + esc(l.reste) + '"></td>' +
            '<td><input class="input rc-u" type="number" min="0" step="any" aria-label="Prix unitaire réel" value="' + esc(l.prix_unitaire) + '"></td></tr>';
        }).join('') + '</tbody></table></div></form>',
      footer: '<button class="btn" data-c2>Annuler</button><button class="btn btn-primary" id="r-ok">Enregistrer la réception</button>' });
    p.querySelector('[data-c2]').onclick = closeModal;
    const g = function (id) { return p.querySelector('#' + id); };
    g('r-ok').onclick = function (ev) {
      uiGuard(ev.target, async function () {
        const lignes = [];
        p.querySelectorAll('tr[data-l]').forEach(function (tr) { lignes.push({ ligne_id: tr.dataset.l, quantite: tr.querySelector('.rc-q').value, prix_achat_reel: tr.querySelector('.rc-u').value }); });
        const r = await api('bonsCommande.receive', { bc_id: b.bc_id, date: g('r_date').value, num_document: g('r_doc').value, lignes: lignes });
        closeModal(); toast('Réception enregistrée : ' + money(r.total) + '. ' + (r.complet ? 'Bon complet, les produits sont entrés en stock.' : 'Livraison partielle : le bon reste ouvert pour la suite.')); tab = 'bons'; filtre = ''; await reload();
      });
    };
  }

  // ───────────── Règles fournisseur ─────────────
  function viewRegles() {
    const rf = {}, rp = [], edit = isAch();
    D.regles.forEach(function (r) { if (r.portee === 'FAMILLE') rf[r.cible_id] = r.fournisseur_id; else rp.push(r); });
    const optsF = [['', '— Aucun (regrouper par famille) —']].concat(actifs().map(function (f) { return [f.fournisseur_id, f.nom]; }));
    const prod = function (id) { return D.produits.find(function (x) { return x.produit_id === id; }); };
    $b('bc-panel').innerHTML = '<p class="hint mb-4" style="max-width:46rem">Une règle indique quel fournisseur habituel commander pour une famille ou pour un produit précis. Un produit prioritaire sur sa famille : servez-vous des exceptions pour un produit acheté ailleurs. Les règles s\'appliquent aux <b>prochaines générations</b> ; les brouillons déjà créés ne changent pas.</p>' +
      (actifs().length ? '' : '<div class="panel p-4 mb-4" style="border-left:4px solid var(--danger)">Aucun fournisseur actif : créez-en d\'abord dans « Achats fournisseurs » &gt; Fournisseurs.</div>') +
      '<div class="panel mb-5"><div class="px-4 pt-3"><h3 class="display">Par famille de produits</h3></div><div class="overflow-x-auto"><table class="tbl"><thead><tr><th>Famille</th><th style="width:22rem">Fournisseur habituel</th></tr></thead><tbody>' +
      D.categories.map(function (c) {
        return '<tr><td class="font-semibold">' + esc(c.libelle) + '</td><td>' + (edit
          ? '<select class="input rg-f" data-c="' + esc(c.categorie_id) + '" aria-label="Fournisseur pour ' + esc(c.libelle) + '">' + optsF.map(function (o) { return '<option value="' + esc(o[0]) + '"' + (o[0] === (rf[c.categorie_id] || '') ? ' selected' : '') + '>' + esc(o[1]) + '</option>'; }).join('') + '</select>'
          : esc((four(rf[c.categorie_id]) || {}).nom || '—')) + '</td></tr>';
      }).join('') + '</tbody></table></div></div>' +
      '<div class="panel"><div class="px-4 pt-3"><h3 class="display">Exceptions par produit</h3></div><div class="overflow-x-auto"><table class="tbl"><thead><tr><th>Produit</th><th>Fournisseur</th><th></th></tr></thead><tbody>' +
      (rp.length ? rp.map(function (r) {
        const x = prod(r.cible_id);
        return '<tr><td>' + esc(x ? label(x) : r.cible_id) + '</td><td>' + esc((four(r.fournisseur_id) || {}).nom || '—') + '</td><td class="text-right">' + (edit ? '<button class="btn btn-sm btn-danger" data-x="' + esc(r.cible_id) + '">Retirer</button>' : '') + '</td></tr>';
      }).join('') : '<tr><td colspan="3" class="text-center py-6 hint">Aucune exception : chaque produit suit la règle de sa famille.</td></tr>') + '</tbody></table></div>' +
      (edit ? '<datalist id="dl-rg">' + D.produits.map(function (x) { return '<option value="' + esc(label(x)) + '">'; }).join('') + '</datalist>' +
        '<div class="grid md:grid-cols-3 gap-4 p-4 items-end">' + uiFld('Produit', 'rg_p', '', { list: 'dl-rg', ph: 'Code ou désignation' }) +
        uiSel('Fournisseur', 'rg_f', optsF.slice(1), '') + '<div><button class="btn btn-primary" id="rg-add">Ajouter l\'exception</button></div></div>' : '') + '</div>';
    if (!edit) return;
    const save = function (portee, cible, fid, msg) {
      return api('bonsCommande.saveRegle', { portee: portee, cible_id: cible, fournisseur_id: fid }).then(function () { toast(msg); return reload(); }).catch(function (e) { toast(e.message, 'error'); return reload(); });
    };
    document.querySelectorAll('#bc-panel .rg-f').forEach(function (s) { s.onchange = function () { save('FAMILLE', s.dataset.c, s.value, s.value ? 'Règle enregistrée.' : 'Règle retirée.'); }; });
    document.querySelectorAll('#bc-panel [data-x]').forEach(function (bt) { bt.onclick = function () { save('PRODUIT', bt.dataset.x, '', 'Exception retirée.'); }; });
    $b('rg-add').onclick = function () {
      const x = D.produits.find(function (q) { return label(q) === $b('rg_p').value.trim(); });
      if (!x) { toast('Choisissez le produit dans la liste proposée.', 'error'); return; }
      if (!$b('rg_f').value) { toast('Choisissez un fournisseur.', 'error'); return; }
      save('PRODUIT', x.produit_id, $b('rg_f').value, 'Exception enregistrée.');
    };
  }
})();
</script>
