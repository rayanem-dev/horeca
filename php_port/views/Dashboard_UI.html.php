<?php http_response_code(404); exit; ?>
<style>
  .db-kpi { display:flex; flex-direction:column; gap:.15rem; padding:1rem; min-width:0; }
  .db-kpi .lbl { font-size:.8rem; color:var(--muted); font-weight:600; }
  .db-kpi .val { font-size:1.45rem; line-height:1.15; overflow-wrap:anywhere; }
  .db-kpi .sub { font-size:.78rem; color:var(--muted); }
  .db-kpi.ok { border-top:3px solid var(--ok); } .db-kpi.warn { border-top:3px solid var(--saffron); } .db-kpi.bad { border-top:3px solid var(--danger); } .db-kpi.neutral { border-top:3px solid var(--line); }
  .db-h { display:flex; align-items:baseline; justify-content:space-between; gap:.75rem; margin:1.6rem 0 .7rem; }
  .db-h h2 { font-size:1.05rem; }
  .db-h span { font-size:.8rem; color:var(--muted); }
  .db-act { display:flex; align-items:center; gap:.75rem; padding:.8rem 1rem; text-align:left; width:100%; min-width:0; }
  button.db-act { cursor:pointer; } button.db-act:hover { background:#f7f8f5; }
  .db-act .n { font-family:'Bricolage Grotesque','Figtree',sans-serif; font-size:1.5rem; min-width:2.2rem; text-align:center; }
  .db-act .t { font-size:.85rem; line-height:1.25; color:var(--ink); } .db-act .t small { display:block; color:var(--muted); font-size:.75rem; }
  .db-act.on .n { color:var(--saffron); } .db-act.crit .n { color:var(--danger); }
  .db-bar { height:.6rem; border-radius:999px; background:#e9ece5; overflow:hidden; }
  .db-bar > i { display:block; height:100%; border-radius:999px; }
  .db-row { display:grid; grid-template-columns:minmax(0,9rem) 1fr auto; align-items:center; gap:.6rem; padding:.3rem 0; font-size:.85rem; }
  .db-row .nm { overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
  .db-legend { display:flex; flex-wrap:wrap; gap:.4rem 1rem; font-size:.78rem; color:var(--muted); margin-top:.6rem; }
  .db-legend b { display:inline-block; width:.7rem; height:.7rem; border-radius:2px; margin-right:.35rem; vertical-align:-1px; }
  .db-gauges { display:grid; grid-template-columns:repeat(auto-fit,minmax(10.5rem,1fr)); gap:1rem; }
  .db-gauge { padding:.9rem .6rem .8rem; text-align:center; min-width:0; }
  .db-gauge svg { width:100%; max-width:9rem; height:auto; }
  .db-gauge .t { font-weight:600; font-size:.85rem; } .db-gauge .s { font-size:.75rem; color:var(--muted); margin-top:.1rem; }
  .db-pill { display:inline-block; font-size:.72rem; font-weight:700; padding:1px 8px; border-radius:999px; }
  .db-pill.ok { background:#e2ecdf; color:#2f4d32; } .db-pill.warn { background:#f7e7c6; color:#7a5410; } .db-pill.bad { background:#f3d9d2; color:#8a2e1c; }
  .db-chart { width:100%; height:auto; display:block; }
  .db-chart text { font-family:'Figtree',system-ui,sans-serif; fill:var(--muted); font-size:9px; }
</style>

<div id="db-root">
  <div class="mb-4 flex flex-wrap items-end justify-between gap-3">
    <div><h1 class="display text-2xl" id="db-hello">Tableau de bord</h1><p class="hint" id="db-date"></p></div>
    <button class="btn btn-sm" id="db-refresh">Actualiser</button>
  </div>
  <div id="db-pilot"><p class="hint py-10 text-center">Chargement de la vue d'ensemble…</p></div>

  <div class="db-h"><h2 class="display">Consommation et PRJ par site</h2><span>Période au choix</span></div>
  <div class="panel p-4 mb-4 flex flex-wrap items-end gap-3">
    <div><label class="label" for="db-start">Du</label><input class="input" id="db-start" type="date"></div>
    <div><label class="label" for="db-end">Au</label><input class="input" id="db-end" type="date"></div>
    <button class="btn btn-sm" id="db-go">Appliquer</button>
  </div>
  <div id="db-body"></div>
</div>

<script>
(function () {
  const C = { ok: 'var(--ok)', warn: 'var(--saffron)', bad: 'var(--danger)', line: 'var(--line)', ink: 'var(--ink)' };
  const num = function (n) { return Number(n || 0); };
  const compact = function (v) { v = Math.abs(v) >= 1e6 ? (v / 1e6).toFixed(1).replace('.', ',') + ' M' : Math.abs(v) >= 1e3 ? Math.round(v / 1e3) + ' k' : String(Math.round(v)); return v; };
  const MOIS = ['janv.', 'févr.', 'mars', 'avr.', 'mai', 'juin', 'juil.', 'août', 'sept.', 'oct.', 'nov.', 'déc.'];
  const moisCourt = function (m) { return MOIS[Number(m.slice(5, 7)) - 1] || m; };
  const pctOf = function (a, b) { return b > 0 ? Math.max(0, Math.min(100, a / b * 100)) : 0; };

  // Jauge en demi-cercle : pct de 0 à 100, ton = ok / warn / bad
  function gauge(pct, ton, centre) {
    const p = pct == null ? 0 : Math.max(0, Math.min(100, pct));
    return '<svg viewBox="0 0 120 74" role="img" aria-label="' + esc(centre) + '"><path d="M10 64 A50 50 0 0 1 110 64" fill="none" stroke="' + C.line + '" stroke-width="11" stroke-linecap="round"/>' +
      (pct == null ? '' : '<path d="M10 64 A50 50 0 0 1 110 64" fill="none" stroke="' + C[ton] + '" stroke-width="11" stroke-linecap="round" pathLength="100" stroke-dasharray="' + p.toFixed(1) + ' 100"/>') +
      '<text x="60" y="60" text-anchor="middle" style="font-family:\'Bricolage Grotesque\',sans-serif;font-size:19px;font-weight:700;fill:var(--ink)">' + esc(centre) + '</text></svg>';
  }
  function gaugeCard(titre, pct, ton, centre, sous) {
    return '<div class="panel db-gauge">' + gauge(pct, ton, centre) + '<div class="t">' + esc(titre) + '</div><div class="s">' + sous + '</div></div>';
  }
  function kpi(lbl, val, sub, ton) {
    return '<div class="panel db-kpi ' + (ton || 'neutral') + '"><div class="lbl">' + esc(lbl) + '</div><div class="val display">' + val + '</div><div class="sub">' + sub + '</div></div>';
  }
  function act(code, n, titre, sous, crit) {
    const inner = '<div class="n">' + (n == null ? '—' : n) + '</div><div class="t">' + esc(titre) + (sous ? '<small>' + esc(sous) + '</small>' : '') + '</div>';
    const cls = 'panel db-act' + (n > 0 ? (crit ? ' crit' : ' on') : '');
    return code && can(code) ? '<button class="' + cls + '" data-go="' + code + '">' + inner + '</button>' : '<div class="' + cls + '">' + inner + '</div>';
  }
  function hbars(items, couleur) {
    const max = Math.max.apply(null, items.map(function (i) { return i.v; }).concat([1]));
    return items.map(function (i) {
      return '<div class="db-row"><div class="nm" title="' + esc(i.l) + '">' + esc(i.l) + '</div><div class="db-bar"><i style="width:' + pctOf(i.v, max).toFixed(1) + '%;background:' + (i.c || couleur) + '"></i></div><div class="tabular-nums">' + money(i.v) + '</div></div>';
    }).join('');
  }

  // Histogramme groupé : achats du mois et paiements, sur 6 mois
  function chartMensuel(m) {
    const W = 360, H = 170, L = 34, B = 22, T = 10, max = Math.max.apply(null, m.map(function (x) { return Math.max(x.achats, x.paye); }).concat([1]));
    const step = Math.pow(10, Math.floor(Math.log10(max))), top = Math.ceil(max / step) * step, ih = H - B - T, bw = (W - L) / m.length;
    let g = '';
    [0, .5, 1].forEach(function (f) { const y = T + ih - ih * f; g += '<line x1="' + L + '" x2="' + W + '" y1="' + y + '" y2="' + y + '" stroke="' + C.line + '" stroke-width="1"/><text x="' + (L - 4) + '" y="' + (y + 3) + '" text-anchor="end">' + compact(top * f) + '</text>'; });
    m.forEach(function (x, i) {
      const x0 = L + i * bw + bw * .16, w = bw * .3, ha = ih * x.achats / top, hp = ih * x.paye / top;
      g += '<rect x="' + x0 + '" y="' + (T + ih - ha) + '" width="' + w + '" height="' + ha + '" rx="2" fill="' + C.ok + '"><title>' + esc(moisCourt(x.mois) + ' : achats ' + money(x.achats)) + '</title></rect>' +
        '<rect x="' + (x0 + w + 2) + '" y="' + (T + ih - hp) + '" width="' + w + '" height="' + hp + '" rx="2" fill="' + C.warn + '"><title>' + esc(moisCourt(x.mois) + ' : payé ' + money(x.paye)) + '</title></rect>' +
        '<text x="' + (L + i * bw + bw / 2) + '" y="' + (H - 6) + '" text-anchor="middle">' + moisCourt(x.mois) + '</text>';
    });
    return '<svg class="db-chart" viewBox="0 0 ' + W + ' ' + H + '" role="img" aria-label="Achats et paiements des 6 derniers mois">' + g + '</svg>' +
      '<div class="db-legend"><span><b style="background:' + C.ok + '"></b>Achats</span><span><b style="background:' + C.warn + '"></b>Payé</span></div>';
  }

  // Courbe PRJ quotidien avec l'objectif moyen en pointillé
  function chartPrj(t, objectif) {
    const pts = t.map(function (x, i) { return { i: i, v: x.prj, d: x.date }; }), vals = pts.filter(function (p) { return p.v != null; });
    if (vals.length < 2) return '<p class="hint py-6 text-center">Pas encore assez de jours avec effectifs et sorties saisis pour tracer la courbe.</p>';
    const W = 360, H = 150, L = 34, B = 20, T = 10, max = Math.max.apply(null, vals.map(function (p) { return p.v; }).concat([objectif || 0])) * 1.1 || 1, ih = H - B - T;
    const X = function (i) { return L + (W - L - 8) * i / (t.length - 1); }, Y = function (v) { return T + ih - ih * v / max; };
    let d = '', pen = false;
    pts.forEach(function (p) { if (p.v == null) { pen = false; return; } d += (pen ? 'L' : 'M') + X(p.i).toFixed(1) + ' ' + Y(p.v).toFixed(1); pen = true; });
    let g = [0, .5, 1].map(function (f) { const y = T + ih - ih * f; return '<line x1="' + L + '" x2="' + W + '" y1="' + y + '" y2="' + y + '" stroke="' + C.line + '"/><text x="' + (L - 4) + '" y="' + (y + 3) + '" text-anchor="end">' + Math.round(max * f) + '</text>'; }).join('');
    if (objectif) g += '<line x1="' + L + '" x2="' + W + '" y1="' + Y(objectif) + '" y2="' + Y(objectif) + '" stroke="' + C.warn + '" stroke-width="1.5" stroke-dasharray="4 3"/>';
    g += '<path d="' + d + '" fill="none" stroke="' + C.ok + '" stroke-width="2.2" stroke-linejoin="round" stroke-linecap="round"/>';
    const last = vals[vals.length - 1];
    g += '<circle cx="' + X(last.i) + '" cy="' + Y(last.v) + '" r="4" fill="' + (objectif && last.v > objectif ? C.bad : C.ok) + '"/>';
    g += '<text x="' + L + '" y="' + (H - 5) + '">' + esc(t[0].date.slice(8) + '/' + t[0].date.slice(5, 7)) + '</text><text x="' + (W - 8) + '" y="' + (H - 5) + '" text-anchor="end">' + esc(t[t.length - 1].date.slice(8) + '/' + t[t.length - 1].date.slice(5, 7)) + '</text>';
    return '<svg class="db-chart" viewBox="0 0 ' + W + ' ' + H + '" role="img" aria-label="PRJ quotidien sur 14 jours">' + g + '</svg>' +
      '<div class="db-legend"><span><b style="background:' + C.ok + '"></b>PRJ du jour</span>' + (objectif ? '<span><b style="background:' + C.warn + '"></b>Objectif moyen ' + money(objectif) + '</span>' : '') + '</div>';
  }

  function ageing(a) {
    const seg = [['À venir', a.a_venir, C.ok], ['1 à 30 j de retard', a.j1_30, C.warn], ['31 à 60 j', a.j31_60, '#c86b1a'], ['Plus de 60 j', a.j60p, C.bad]];
    const tot = seg.reduce(function (t, x) { return t + x[1]; }, 0);
    if (tot <= 0) return '<p class="hint py-4">Aucune dette ouverte.</p>';
    return '<div style="display:flex;height:.9rem;border-radius:999px;overflow:hidden;background:#e9ece5">' + seg.map(function (x) { return x[1] > 0 ? '<i style="width:' + (x[1] / tot * 100).toFixed(2) + '%;background:' + x[2] + '" title="' + esc(x[0] + ' : ' + money(x[1])) + '"></i>' : ''; }).join('') + '</div>' +
      '<div class="mt-3">' + seg.map(function (x) { return '<div class="db-row" style="grid-template-columns:1fr auto"><div><span class="db-legend" style="display:inline;margin:0"><b style="background:' + x[2] + '"></b></span>' + esc(x[0]) + '</div><div class="tabular-nums">' + money(x[1]) + '</div></div>'; }).join('') + '</div>';
  }

  function render(P) {
    const F = P.finance, A = P.achats, S = P.stock, O = P.operations, out = [];

    // ── 1. Synthèse financière
    if (F) {
      const y = F.synthese, tonEch = y.echeances_depassees > 0 ? 'bad' : 'ok';
      out.push('<div class="db-h" style="margin-top:0"><h2 class="display">Situation financière</h2><span>Achats, dettes, paiements et stock</span></div>' +
        '<div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-5">' +
        kpi('Achats du mois', money(y.achats_mois), 'Total depuis le début : ' + money(y.achats_total), 'ok') +
        kpi('Dettes fournisseurs ouvertes', money(y.dettes), F.nb_factures_ouvertes + ' facture(s) non soldée(s)', y.dettes > 0 ? 'warn' : 'ok') +
        kpi('Échéances dépassées', y.echeances_depassees + ' facture(s)', money(y.montant_en_retard) + ' à régler', tonEch) +
        kpi('Engagements de dépenses', money(y.engagements), 'Bons de commande pas encore livrés', 'neutral') +
        kpi('Valeur du stock', money(y.stock), 'Magasin Central et sites, au coût moyen', 'ok') +
        kpi('Payé ce mois', money(y.paye_mois), 'Règlements enregistrés par le DAF', 'ok') +
        kpi('Chiffre d\'affaires du mois', money(F.ca_mois), F.ca_mois > 0 ? 'Attachements clients signés × tarifs de vente' : 'Aucun attachement signé avec tarif ce mois-ci', F.ca_mois > 0 ? 'ok' : 'neutral') +
        kpi('Coût matière / chiffre d\'affaires', F.ca_mois > 0 ? (F.cout_mois / F.ca_mois * 100).toFixed(1).replace('.', ',') + ' %' : '—', 'Consommation du mois : ' + money(F.cout_mois), F.ca_mois <= 0 ? 'neutral' : (F.cout_mois / F.ca_mois > .6 ? 'bad' : F.cout_mois / F.ca_mois > .45 ? 'warn' : 'ok')) +
        kpi('Reste à financer', money(y.dettes + y.engagements), 'Dettes ouvertes + engagements', 'neutral') +
        kpi('Seuil d\'approbation du Gérant', money(F.seuil), 'Au-delà, un bon attend votre accord', 'neutral') +
        '</div>');
    }

    // ── 2. Jauges de pilotage
    const jg = [];
    if (F) {
      const y = F.synthese, dettePct = pctOf(y.montant_en_retard, y.dettes), payePct = pctOf(y.paye_mois, y.achats_mois);
      jg.push(gaugeCard('Dette échue', y.dettes > 0 ? dettePct : 0, dettePct > 25 ? 'bad' : dettePct > 0 ? 'warn' : 'ok', y.dettes > 0 ? Math.round(dettePct) + ' %' : '0 %', 'de la dette ouverte est en retard'));
      jg.push(gaugeCard('Paiements du mois', payePct, payePct >= 60 ? 'ok' : payePct >= 30 ? 'warn' : 'bad', y.achats_mois > 0 ? Math.round(y.paye_mois / y.achats_mois * 100) + ' %' : '—', 'payé par rapport aux achats du mois'));
    }
    if (S) {
      const ok = S.suivis - S.ruptures - S.sous_seuil, cPct = S.suivis > 0 ? ok / S.suivis * 100 : null;
      jg.push(gaugeCard('Santé du stock central', cPct, cPct == null ? 'ok' : cPct >= 90 ? 'ok' : cPct >= 70 ? 'warn' : 'bad', cPct == null ? '—' : Math.round(cPct) + ' %', S.suivis ? (S.ruptures + ' rupture(s), ' + S.sous_seuil + ' sous seuil sur ' + S.suivis + ' produit(s) suivis') : 'Aucun seuil d\'alerte défini au catalogue'));
    }
    if (O) {
      const conf = O.rec_30j > 0 ? (O.rec_30j - O.rec_ecarts_30j) / O.rec_30j * 100 : null;
      jg.push(gaugeCard('Conformité des réceptions', conf, conf == null ? 'ok' : conf >= 95 ? 'ok' : conf >= 85 ? 'warn' : 'bad', conf == null ? '—' : Math.round(conf) + ' %', O.rec_30j + ' réception(s) sur 30 jours, ' + O.rec_ecarts_30j + ' avec écart'));
    }
    const jours = P.tendance.filter(function (x) { return x.prj != null; });
    const objMoy = P.objectifMoyen;
    if (jours.length) {
      const dernier = jours[jours.length - 1].prj, ratio = objMoy ? dernier / objMoy * 100 : null;
      jg.push(gaugeCard('PRJ du dernier jour', ratio == null ? 0 : Math.min(ratio, 100), ratio == null ? 'ok' : ratio > 100 ? 'bad' : ratio > 90 ? 'warn' : 'ok', money(dernier).replace(/\s?DA$/, ''), objMoy ? 'objectif moyen ' + money(objMoy) : 'objectif non défini'));
    }
    if (jg.length) out.push('<div class="db-h"><h2 class="display">Jauges de pilotage</h2><span>Vert : dans la cible, orange : à surveiller, rouge : à traiter</span></div><div class="db-gauges">' + jg.join('') + '</div>');

    // ── 3. À traiter maintenant
    const todo = [];
    if (A) {
      todo.push(act('BONS_COMMANDE', A.a_commander, 'À commander', 'demandes des sites et produits sous seuil'));
      todo.push(act('BONS_COMMANDE', A.a_valider, 'Bons à valider', 'cellule opération'));
      todo.push(act('BONS_COMMANDE', A.attente_gerant, 'Bons à approuver par le Gérant', 'montant au-dessus du seuil', true));
      todo.push(act('BONS_COMMANDE', A.a_envoyer, 'Bons validés à envoyer', 'à transmettre au fournisseur'));
      todo.push(act('BONS_COMMANDE', A.commandes + A.partiels, 'Bons en attente de livraison', A.partiels + ' partiellement reçu(s)'));
      todo.push(act('DEMANDES_ACHAT', A.demandes_attente, 'Demandes d\'achat en attente', ''));
    }
    if (O) {
      todo.push(act('OPS_COMMANDES', O.cmd_attente, 'Commandes de sites à valider', 'cellule opération'));
      todo.push(act('OPS_COMMANDES', O.cmd_validees + O.cmd_en_cours, 'Commandes à expédier', O.cmd_en_cours + ' en cours (manque de stock)'));
      todo.push(act('OPS_INVENTAIRES', O.inv_a_valider, 'Inventaires à valider', 'comptages soumis par les sites'));
      todo.push(act('OPS_RECEPTIONS', O.rec_ecarts_30j, 'Réceptions avec écart', 'sur les 30 derniers jours', true));
    }
    if (F) todo.push(act('PAIEMENTS', F.synthese.echeances_depassees, 'Factures en retard de paiement', money(F.synthese.montant_en_retard), true));
    if (todo.length) out.push('<div class="db-h"><h2 class="display">À traiter maintenant</h2><span>Cliquez pour ouvrir l\'écran concerné</span></div><div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">' + todo.join('') + '</div>');

    // ── 4. Graphiques financiers
    if (F) {
      out.push('<div class="db-h"><h2 class="display">Flux financiers</h2><span>6 derniers mois</span></div><div class="grid gap-4 lg:grid-cols-2">' +
        '<div class="panel p-4"><div class="font-semibold mb-2">Achats et paiements par mois</div>' + chartMensuel(F.mensuel) + '</div>' +
        '<div class="panel p-4"><div class="font-semibold mb-2">Dettes par ancienneté</div>' + ageing(F.age) + '</div>' +
        '<div class="panel p-4"><div class="font-semibold mb-2">Fournisseurs : reste à payer</div>' +
          (F.par_fournisseur.filter(function (f) { return f.reste > 0; }).length ? hbars(F.par_fournisseur.filter(function (f) { return f.reste > 0; }).map(function (f) { return { l: f.fournisseur, v: f.reste }; }), C.warn) : '<p class="hint">Aucune dette ouverte.</p>') + '</div>' +
        '<div class="panel p-4"><div class="font-semibold mb-2">Valeur du stock par lieu</div>' + (F.valorisation.length ? hbars(F.valorisation.map(function (v) { return { l: v.lieu, v: v.valeur }; }), C.ok) : '<p class="hint">Aucun stock valorisé.</p>') + '</div>' +
        '</div>');
      if (F.prochaines.length) {
        out.push('<div class="panel overflow-x-auto mt-4"><div class="p-4 pb-2 font-semibold">Prochaines échéances à régler</div><table class="tbl"><thead><tr><th>Échéance</th><th>Fournisseur</th><th>Facture</th><th class="text-right">Reste à payer</th><th>État</th></tr></thead><tbody>' +
          F.prochaines.map(function (f) { return '<tr><td>' + esc(dateFr(f.echeance)) + '</td><td>' + esc(f.fournisseur) + '</td><td>' + esc(f.num) + '</td><td class="text-right tabular-nums">' + money(f.reste) + '</td><td>' + (f.en_retard ? '<span class="db-pill bad">En retard</span>' : '<span class="db-pill ok">À venir</span>') + '</td></tr>'; }).join('') + '</tbody></table></div>');
      }
    }

    // ── 5. Stock et exploitation
    const bloc = [];
    if (S) {
      bloc.push('<div class="panel p-4"><div class="font-semibold mb-1">Produits à réapprovisionner</div><div class="hint mb-2">Magasin Central, selon les seuils d\'alerte du catalogue</div>' +
        (S.alertes.length ? S.alertes.map(function (a) {
          return '<div class="db-row" style="grid-template-columns:minmax(0,1fr) 5rem auto"><div class="nm" title="' + esc(a.designation) + '">' + esc(a.designation) + '</div><div class="db-bar"><i style="width:' + Math.min(100, Math.max(a.taux * 100, 3)).toFixed(0) + '%;background:' + (a.etat === 'RUPTURE' ? C.bad : C.warn) + '"></i></div><div class="tabular-nums text-right" style="min-width:5.5rem">' + a.quantite + ' / ' + a.seuil + ' ' + esc(a.unite || '') + '</div></div>';
        }).join('') : '<p class="hint py-3">Tous les produits suivis sont au-dessus de leur seuil.</p>') + '</div>');
    }
    bloc.push('<div class="panel p-4"><div class="font-semibold mb-1">PRJ des 14 derniers jours</div><div class="hint mb-2">Consommation valorisée par homme/jour, tous sites</div>' + chartPrj(P.tendance, objMoy) + '</div>');
    out.push('<div class="db-h"><h2 class="display">Stock et exploitation</h2><span>Alertes et tendance</span></div><div class="grid gap-4 lg:grid-cols-2">' + bloc.join('') + '</div>');

    if (O) {
      out.push('<div class="db-h"><h2 class="display">Activité des 30 derniers jours</h2><span>Mouvements entre le Magasin Central et les sites</span></div>' +
        '<div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">' +
        (P.ecarts && P.ecarts.nb_menus > 0 && P.ecarts.valeur_ecart != null ? kpi('Sorties contre recettes (mois)', (P.ecarts.ecart_pct > 0 ? '+' : '') + (P.ecarts.ecart_pct == null ? '—' : String(P.ecarts.ecart_pct).replace('.', ',') + ' %'), money(P.ecarts.valeur_ecart) + ' sur ' + P.ecarts.nb_menus + ' menu(s) sorti(s)', P.ecarts.ecart_pct > 5 ? 'bad' : P.ecarts.ecart_pct > 2 ? 'warn' : 'ok') : '') +
        kpi('Réceptions sur site', String(O.rec_30j), O.rec_ecarts_30j + ' avec écart', O.rec_ecarts_30j > 0 ? 'warn' : 'ok') +
        kpi('Cessions inter-sites', String(O.cessions_30j), 'transferts entre sites', 'neutral') +
        kpi('Commandes en attente', String(O.cmd_attente), 'à valider par la cellule opération', O.cmd_attente > 0 ? 'warn' : 'ok') +
        kpi('Inventaires à valider', String(O.inv_a_valider), 'comptages soumis', O.inv_a_valider > 0 ? 'warn' : 'ok') + '</div>');
    }
    return out.join('');
  }

  let vue = 0;
  async function loadPilot() {
    const n = ++vue, box = document.getElementById('db-pilot');
    let P = null, D = null;
    try { P = await api('dashboard.pilotage'); } catch (e) { P = null; }
    try { D = await api('dashboard.summary', { start: document.getElementById('db-start').value, end: document.getElementById('db-end').value }); } catch (e) { D = null; }
    if (n !== vue || !document.getElementById('db-pilot')) return;
    if (!P) { box.innerHTML = '<p class="hint py-6">La vue d\'ensemble n\'a pas pu être chargée. Actualisez la page ou vérifiez que le script est à jour.</p>'; return; }
    P.objectifMoyen = D && D.objectif_moyen ? D.objectif_moyen : null;
    box.innerHTML = render(P);
    box.querySelectorAll('[data-go]').forEach(function (b) { b.onclick = function () { openModule(b.dataset.go); }; });
    document.getElementById('db-date').textContent = new Date().toLocaleDateString('fr-FR', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' });
    if (D) renderSites(D);
  }

  function renderSites(D) {
    const color = function (prj, obj) { if (prj == null || !obj) return 'inherit'; return prj > obj ? 'var(--danger)' : 'var(--ok)'; };
    document.getElementById('db-body').innerHTML =
      '<div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4 mb-4">' +
        kpi('PRJ moyen', D.prj_moyen == null ? '—' : money(D.prj_moyen), 'Objectif moyen : ' + (D.objectif_moyen == null ? '—' : money(D.objectif_moyen)), D.prj_moyen == null || !D.objectif_moyen ? 'neutral' : D.prj_moyen > D.objectif_moyen ? 'bad' : 'ok') +
        kpi('Conformité des réceptions', D.conformite_receptions_pct == null ? '—' : D.conformite_receptions_pct + ' %', D.receptions_total + ' réception(s) sur la période', D.conformite_receptions_pct == null ? 'neutral' : D.conformite_receptions_pct >= 95 ? 'ok' : 'warn') +
        kpi('Stock consolidé (valeur)', money(D.stock_total), 'Magasin Central + sites', 'ok') +
        kpi('Dettes fournisseurs', D.dettes_total == null ? 'Non visible' : money(D.dettes_total), 'toutes factures non soldées', 'neutral') +
      '</div>' +
      '<div class="panel overflow-x-auto"><table class="tbl"><thead><tr><th>Site</th><th class="text-right">Homme/jour</th><th class="text-right">PRJ</th><th class="text-right">Objectif</th><th style="min-width:9rem">PRJ / objectif</th><th class="text-right">Écart effectifs (servis − prévus)</th></tr></thead><tbody>' +
      (D.sites.length ? D.sites.map(function (s) {
        const r = s.prj != null && s.objectif_prj ? s.prj / s.objectif_prj * 100 : null;
        return '<tr><td class="font-semibold">' + esc(s.nom) + '</td><td class="text-right">' + s.homme_jour + '</td>' +
          '<td class="text-right" style="color:' + color(s.prj, s.objectif_prj) + '">' + (s.prj == null ? '—' : money(s.prj)) + '</td><td class="text-right">' + money(s.objectif_prj) + '</td>' +
          '<td>' + (r == null ? '<span class="hint">—</span>' : '<div class="db-bar"><i style="width:' + Math.min(100, r).toFixed(0) + '%;background:' + (r > 100 ? C.bad : r > 90 ? C.warn : C.ok) + '"></i></div>') + '</td>' +
          '<td class="text-right">' + (s.ecart_effectifs > 0 ? '+' : '') + s.ecart_effectifs + '</td></tr>';
      }).join('') : '<tr><td colspan="6" class="text-center py-10 hint">Aucun site actif.</td></tr>') + '</tbody></table></div>';
  }

  window.moduleInit = async function () {
    const now = new Date(), first = new Date(now.getFullYear(), now.getMonth(), 1);
    const iso = function (d) { return d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0'); };
    document.getElementById('db-start').value = iso(first); document.getElementById('db-end').value = todayIso();
    const u = APP.ctx && APP.ctx.user;
    document.getElementById('db-hello').textContent = u && u.prenom ? 'Bonjour ' + u.prenom + ', voici l\'activité' : 'Tableau de bord';
    document.getElementById('db-go').onclick = loadPilot; document.getElementById('db-refresh').onclick = loadPilot;
    await loadPilot();
  };
})();
</script>
