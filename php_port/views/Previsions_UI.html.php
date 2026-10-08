<?php http_response_code(404); exit; ?>
<div id="pv-root">
  <div class="mb-5"><h1 class="display text-2xl">Prévisions et écarts</h1>
    <p class="hint">Besoins des menus à venir comparés au stock et aux commandes en cours, puis écart entre ce que disent les recettes et ce qui est réellement sorti du stock.</p></div>
  <div id="pv-tabs" role="tablist" class="flex flex-wrap border-b mb-5" style="border-color:var(--line)"></div>
  <div id="pv-body"></div>
</div>

<script>
(function () {
  let B = null, tab = 'besoins';
  const $p = function (id) { return document.getElementById(id); };
  const n3 = function (v) { return v === '' || v == null ? '' : Number(v).toLocaleString('fr-FR', { maximumFractionDigits: 3 }); };
  const pct = function (v) { return v == null ? '—' : (v > 0 ? '+' : '') + String(v).replace('.', ',') + ' %'; };

  window.moduleInit = async function () { B = await api('previsions.bootstrap'); render(); };
  function render() {
    $p('pv-tabs').innerHTML = [['besoins', 'Besoins prévisionnels'], ['ecarts', 'Écarts théorique / réel']].map(function (t) { return '<button class="tab" role="tab" data-t="' + t[0] + '" aria-selected="' + (tab === t[0]) + '">' + t[1] + '</button>'; }).join('');
    document.querySelectorAll('#pv-tabs [data-t]').forEach(function (b) { b.onclick = function () { tab = b.dataset.t; render(); }; });
    if (tab === 'besoins') besoins({}); else ecarts({});
  }
  const siteSel = function (id, cur) {
    return '<div><label class="label" for="' + id + '">Site</label><select class="input" id="' + id + '">' + (B.central ? '<option value="ALL"' + (cur === 'ALL' ? ' selected' : '') + '>Tous les sites (siège)</option>' : '') +
      B.sites.map(function (x) { return '<option value="' + esc(x.site_id) + '"' + (x.site_id === cur ? ' selected' : '') + '>' + esc(x.nom) + '</option>'; }).join('') + '</select></div>';
  };

  // ───────────── Besoins prévisionnels ─────────────
  async function besoins(p) {
    const box = $p('pv-body'); box.innerHTML = '<p class="hint py-8 text-center">Calcul en cours…</p>';
    const d = await api('previsions.besoins', p);
    const cov = d.couverture, manque = d.lignes.filter(function (l) { return l.a_commander > 0; }).length;
    const cols = d.tous ? '<th>Produit</th><th class="text-right">Besoin des menus</th><th class="text-right">Stock des sites</th><th class="text-right">En route</th><th class="text-right">Manque des sites</th><th class="text-right">Stock central</th><th class="text-right">Déjà en commande</th><th class="text-right">À acheter</th>'
      : '<th>Produit</th><th class="text-right">Besoin des menus</th><th class="text-right">Stock du site</th><th class="text-right">En route</th><th class="text-right">À commander</th>';
    box.innerHTML = '<div class="panel p-4 mb-4 flex flex-wrap items-end gap-3">' + siteSel('pv-site', d.site_id) + '<div><label class="label" for="pv-from">À partir du</label><input class="input" id="pv-from" type="date" value="' + d.from + '"></div>' +
        '<div><label class="label" for="pv-jours">Sur</label><select class="input" id="pv-jours">' + [3, 7, 14, 30].map(function (j) { return '<option value="' + j + '"' + (j === d.jours ? ' selected' : '') + '>' + j + ' jours</option>'; }).join('') + '</select></div>' +
        '<div class="ml-auto flex flex-wrap gap-2"><button class="btn" id="pv-pdf">Exporter PDF</button><button class="btn" id="pv-xl">Exporter Excel</button>' + (!d.tous && B.canOrder && manque ? '<button class="btn btn-primary" id="pv-cmd">Générer la commande du site</button>' : '') + '</div></div>' +
      '<div class="grid gap-3 sm:grid-cols-3 mb-4"><div class="panel p-4"><div class="hint">Menus pris en compte</div><div class="display text-xl">' + d.nb_menus + '</div><div class="hint">brouillons et bons signés, pas encore sortis</div></div>' +
        '<div class="panel p-4"><div class="hint">Repas couverts par un menu</div><div class="display text-xl" style="color:' + (cov.attendus && cov.avec_menu < cov.attendus ? 'var(--saffron)' : 'var(--ok)') + '">' + cov.avec_menu + ' / ' + cov.attendus + '</div><div class="hint">selon les effectifs par défaut des sites</div></div>' +
        '<div class="panel p-4"><div class="hint">Produits à ' + (d.tous ? 'acheter' : 'commander') + '</div><div class="display text-xl">' + manque + '</div><div class="hint">' + (d.showPrix && d.cout_total != null ? 'coût estimé ' + money(d.cout_total) : 'sur ' + d.lignes.length + ' produit(s) attendus') + '</div></div></div>' +
      (cov.attendus && cov.avec_menu < cov.attendus ? '<p class="hint mb-3">Des repas n\'ont pas encore de menu sur cette période : le besoin est sous-estimé. Complétez le planning dans « Menus et bons de sortie » (onglet Semaine).</p>' : '') +
      '<div class="panel overflow-x-auto"><table class="tbl"><thead><tr>' + cols + '<th>Premier besoin</th>' + (d.showPrix ? '<th class="text-right">Coût</th>' : '') + '</tr></thead><tbody>' +
      (d.lignes.length ? d.lignes.map(function (l) {
        const u = ' ' + esc(l.unite), rouge = l.a_commander > 0;
        return '<tr><td>' + esc(l.designation) + (d.tous && l.par_site.length ? '<div class="hint">' + l.par_site.map(function (x) { return esc(x.site) + ' : ' + n3(x.manque); }).join(' · ') + '</div>' : '') + '</td><td class="text-right">' + n3(l.besoin) + u + '</td>' +
          (d.tous ? '<td class="text-right hint">' + n3(l.stock) + '</td><td class="text-right hint">' + n3(l.entrant) + '</td><td class="text-right">' + n3(l.manque) + '</td><td class="text-right hint">' + n3(l.stock_central) + '</td><td class="text-right hint">' + n3(l.bc_en_cours) + '</td>'
            : '<td class="text-right hint">' + n3(l.stock) + '</td><td class="text-right hint">' + n3(l.entrant) + '</td>') +
          '<td class="text-right font-semibold" style="color:' + (rouge ? 'var(--danger)' : 'var(--ok)') + '">' + (rouge ? n3(l.a_commander) + u : 'Couvert') + '</td><td>' + esc(dateFr(l.premier)) + '</td>' + (d.showPrix ? '<td class="text-right">' + (l.cout ? money(l.cout) : '') + '</td>' : '') + '</tr>';
      }).join('') : '<tr><td colspan="9" class="text-center py-10 hint">Aucun menu à venir sur cette période. Planifiez les menus dans « Menus et bons de sortie ».</td></tr>') + '</tbody></table></div>' +
      (d.tous ? '<p class="hint mt-2">« À acheter » = manque des sites − stock du Magasin Central − bons de commande en cours.' + (B.aAcheterActif ? ' Ces quantités alimentent la liste « À commander » de l\'acheteur.' : ' Cette proposition est désactivée : « previsionnel_a_commander » vaut 0 (Configuration → Finance).') + '</p>' : '');
    const relance = function () { besoins({ site_id: $p('pv-site').value, from: $p('pv-from').value, jours: $p('pv-jours').value }); };
    ['pv-site', 'pv-from', 'pv-jours'].forEach(function (id) { $p(id).onchange = relance; });
    $p('pv-pdf').onclick = function () {
      const site = B.sites.find(function (x) { return x.site_id === d.site_id; });
      printDoc({ titre: 'Besoins prévisionnels', fichier: 'BESOINS-' + d.from + '-' + d.jours + 'J', date: d.from, meta: [['Site', d.tous ? 'Tous les sites' : (site ? site.nom : '')], ['Période', dateFr(d.from) + ' au ' + dateFr(d.to)], ['Menus pris en compte', String(d.nb_menus)]].concat(d.tous ? [] : clientMeta(d.site_id)),
        cols: [{ h: 'Produit' }, { h: 'Besoin', r: true }, { h: 'Stock', r: true }, { h: 'En route', r: true }, { h: d.tous ? 'À acheter' : 'À commander', r: true }, { h: 'Premier besoin' }],
        rows: d.lignes.map(function (l) { return [l.designation, n3(l.besoin) + ' ' + l.unite, n3(l.stock), n3(l.entrant), l.a_commander > 0 ? n3(l.a_commander) + ' ' + l.unite : 'Couvert', dateFr(l.premier)]; }) });
    };
    $p('pv-xl').onclick = function () {
      xlsxDownload({ fichier: 'BESOINS-' + d.from + '-' + d.jours + 'J', feuilles: [{ nom: 'Besoins', cols: [{ h: 'Code' }, { h: 'Produit' }, { h: 'Unité' }, { h: 'Besoin des menus', t: 'qty' }, { h: 'Stock', t: 'qty' }, { h: 'En route', t: 'qty' }, { h: d.tous ? 'À acheter' : 'À commander', t: 'qty' }, { h: 'Premier besoin', t: 'date' }].concat(d.showPrix ? [{ h: 'Coût estimé', t: 'money' }] : []),
        rows: d.lignes.map(function (l) { return [l.code, l.designation, l.unite, l.besoin, l.stock, l.entrant, l.a_commander, l.premier].concat(d.showPrix ? [l.cout] : []); }) }] });
    };
    if ($p('pv-cmd')) $p('pv-cmd').onclick = async function (ev) {
      if (!(await ask('Créer la commande du site avec les ' + manque + ' produit(s) en manque ? Elle sera transmise à la cellule opération pour validation.', 'Créer la commande'))) return;
      uiGuard(ev.target, async function () { const r = await api('previsions.genererCommande', { site_id: d.site_id, from: d.from, jours: d.jours }); toast('Commande ' + r.numero + ' créée (' + r.lignes + ' produit(s)).'); besoins({ site_id: d.site_id, from: d.from, jours: d.jours }); });
    };
  }

  // ───────────── Écarts théorique / réel ─────────────
  async function ecarts(p) {
    const box = $p('pv-body'); box.innerHTML = '<p class="hint py-8 text-center">Calcul en cours…</p>';
    const d = await api('previsions.ecarts', p), r = d.resume, prix = d.showPrix;
    const col = function (v, seuil) { return v == null ? 'inherit' : Math.abs(v) > seuil ? 'var(--danger)' : Math.abs(v) > seuil / 2 ? 'var(--saffron)' : 'var(--ok)'; };
    box.innerHTML = '<div class="panel p-4 mb-4 flex flex-wrap items-end gap-3">' + siteSel('ec-site', d.site_id) + '<div><label class="label" for="ec-s">Du</label><input class="input" id="ec-s" type="date" value="' + d.start + '"></div><div><label class="label" for="ec-e">Au</label><input class="input" id="ec-e" type="date" value="' + d.end + '"></div>' +
        '<div class="ml-auto flex flex-wrap gap-2"><button class="btn" id="ec-pdf">Exporter PDF</button><button class="btn" id="ec-xl">Exporter Excel</button></div></div>' +
      '<div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4 mb-4">' +
        '<div class="panel p-4"><div class="hint">Menus sortis</div><div class="display text-xl">' + r.nb_menus + '</div><div class="hint">' + r.nb_motifs + ' ligne(s) avec motif</div></div>' +
        (prix ? '<div class="panel p-4"><div class="hint">Écart sur les recettes</div><div class="display text-xl" style="color:' + col(r.ecart_pct, d.seuil) + '">' + pct(r.ecart_pct) + '</div><div class="hint">' + money(r.valeur_reel) + ' sorti pour ' + money(r.valeur_theo) + ' théorique (' + money(r.valeur_ecart) + ')</div></div>' +
          '<div class="panel p-4"><div class="hint">Sorties hors menu</div><div class="display text-xl">' + money(r.hors_menu) + '</div><div class="hint">sorties libres, comptées dans le PRJ</div></div>' : '') +
        '<div class="panel p-4"><div class="hint">Respect du planning</div><div class="display text-xl" style="color:' + (r.respect_planning_pct == null ? 'inherit' : r.respect_planning_pct >= 90 ? 'var(--ok)' : r.respect_planning_pct >= 70 ? 'var(--saffron)' : 'var(--danger)') + '">' + (r.respect_planning_pct == null ? '—' : String(r.respect_planning_pct).replace('.', ',') + ' %') + '</div><div class="hint">' + r.planifies_realises + ' menu(s) sorti(s) sur ' + r.planifies + ' planifié(s) à l\'avance</div></div></div>' +
      '<h2 class="display text-lg mb-2">Par produit</h2><div class="panel overflow-x-auto mb-5"><table class="tbl"><thead><tr><th>Produit</th><th class="text-right">Théorique</th><th class="text-right">Réel</th><th class="text-right">Écart</th><th class="text-right">Écart %</th>' + (prix ? '<th class="text-right">Valeur de l\'écart</th>' : '') + '</tr></thead><tbody>' +
      (d.produits.length ? d.produits.map(function (o) { return '<tr><td>' + esc(o.designation) + '</td><td class="text-right">' + n3(o.theo) + ' ' + esc(o.unite) + '</td><td class="text-right">' + n3(o.reel) + ' ' + esc(o.unite) + '</td><td class="text-right">' + (o.ecart > 0 ? '+' : '') + n3(o.ecart) + '</td><td class="text-right" style="color:' + col(o.ecart_pct, d.seuil) + '">' + pct(o.ecart_pct) + '</td>' + (prix ? '<td class="text-right">' + money(o.valeur_ecart) + '</td>' : '') + '</tr>'; }).join('') : '<tr><td colspan="6" class="text-center py-10 hint">Aucun menu sorti sur cette période.</td></tr>') + '</tbody></table></div>' +
      '<h2 class="display text-lg mb-2">Par menu</h2><div class="panel overflow-x-auto"><table class="tbl"><thead><tr><th>Date</th><th>Site</th><th>Repas et plats</th><th class="text-right">Personnes</th>' + (prix ? '<th class="text-right">Coût théorique / pers.</th><th class="text-right">Coût réel / pers.</th><th class="text-right">Écart</th>' : '') + '<th>Motifs</th></tr></thead><tbody>' +
      (d.menus.length ? d.menus.map(function (m) { return '<tr><td>' + esc(dateFr(m.date)) + '</td><td>' + esc(m.site) + '</td><td>' + esc(m.repas) + '<div class="hint">' + esc(m.plats) + '</div></td><td class="text-right">' + m.personnes + '</td>' + (prix ? '<td class="text-right">' + money(m.cout_theo_personne) + '</td><td class="text-right">' + money(m.cout_reel_personne) + '</td><td class="text-right" style="color:' + col(m.ecart_pct, d.seuil) + '">' + pct(m.ecart_pct) + '</td>' : '') + '<td class="text-sm">' + m.motifs.map(esc).join('<br>') + '</td></tr>'; }).join('') : '<tr><td colspan="8" class="text-center py-8 hint">Aucun menu.</td></tr>') + '</tbody></table></div>' +
      '<p class="hint mt-2">Le seuil d\'alerte (rouge) est l\'écart toléré des sorties : ' + d.seuil + ' %. Les quantités théoriques viennent des recettes × personnes.</p>';
    const relance = function () { ecarts({ site_id: $p('ec-site').value, start: $p('ec-s').value, end: $p('ec-e').value }); };
    ['ec-site', 'ec-s', 'ec-e'].forEach(function (id) { $p(id).onchange = relance; });
    $p('ec-pdf').onclick = function () {
      printDoc({ titre: 'Écarts théorique / réel', fichier: 'ECARTS-' + d.start + '_' + d.end, date: d.end, meta: [['Période', dateFr(d.start) + ' au ' + dateFr(d.end)], ['Menus sortis', String(r.nb_menus)]].concat(prix ? [['Écart sur les recettes', pct(r.ecart_pct) + ' (' + money(r.valeur_ecart) + ')'], ['Sorties hors menu', money(r.hors_menu)]] : []),
        tables: [{ titre: 'Par produit', cols: [{ h: 'Produit' }, { h: 'Théorique', r: true }, { h: 'Réel', r: true }, { h: 'Écart %', r: true }].concat(prix ? [{ h: 'Valeur', r: true }] : []),
            rows: d.produits.map(function (o) { return [o.designation, n3(o.theo) + ' ' + o.unite, n3(o.reel) + ' ' + o.unite, pct(o.ecart_pct)].concat(prix ? [money(o.valeur_ecart)] : []); }) },
          { titre: 'Par menu', cols: [{ h: 'Date' }, { h: 'Repas et plats' }, { h: 'Pers.', r: true }].concat(prix ? [{ h: 'Théorique / pers.', r: true }, { h: 'Réel / pers.', r: true }, { h: 'Écart', r: true }] : []),
            rows: d.menus.map(function (m) { return [dateFr(m.date), m.repas + ' : ' + m.plats, String(m.personnes)].concat(prix ? [money(m.cout_theo_personne), money(m.cout_reel_personne), pct(m.ecart_pct)] : []); }) }] });
    };
    $p('ec-xl').onclick = function () {
      xlsxDownload({ fichier: 'ECARTS-' + d.start + '_' + d.end, feuilles: [
        { nom: 'Par produit', cols: [{ h: 'Produit' }, { h: 'Unité' }, { h: 'Théorique', t: 'qty' }, { h: 'Réel', t: 'qty' }, { h: 'Écart', t: 'qty' }, { h: 'Écart %', t: 'qty' }].concat(prix ? [{ h: 'Valeur de l\'écart', t: 'money' }] : []),
          rows: d.produits.map(function (o) { return [o.designation, o.unite, o.theo, o.reel, o.ecart, o.ecart_pct].concat(prix ? [o.valeur_ecart] : []); }) },
        { nom: 'Par menu', cols: [{ h: 'Date', t: 'date' }, { h: 'Site' }, { h: 'Repas' }, { h: 'Plats' }, { h: 'Personnes', t: 'int' }].concat(prix ? [{ h: 'Coût théorique / pers.', t: 'money' }, { h: 'Coût réel / pers.', t: 'money' }, { h: 'Écart %', t: 'qty' }] : [], [{ h: 'Motifs' }]),
          rows: d.menus.map(function (m) { return [m.date, m.site, m.repas, m.plats, m.personnes].concat(prix ? [m.cout_theo_personne, m.cout_reel_personne, m.ecart_pct] : [], [m.motifs.join(' | ')]); }) }] });
    };
  }
})();
</script>
