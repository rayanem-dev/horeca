<?php http_response_code(404); exit; ?>
<div id="mg-root">
  <div class="flex flex-wrap items-end justify-between gap-3 mb-5">
    <div>
      <h1 class="display text-2xl" id="mg-title">Stock du Magasin Central</h1>
      <p class="hint" id="mg-hint">Quantités disponibles au Magasin Central, avec leur seuil d'alerte. Pour expédier vers un site, utilisez <b>Traitement des commandes</b> une fois la commande validée.</p>
    </div>
    <div class="flex flex-wrap gap-2" id="mg-actions"></div>
  </div>
  <div class="flex gap-2 mb-4" id="mg-tabs" style="display:none"></div>
  <div id="mg-panel"></div>
</div>

<script>
(function () {
  let D = null;
  const ETAT = { RUPTURE: ['Rupture', 'danger'], SOUS_SEUIL: ['Sous le seuil', 'warn'], OK: ['Correct', ''], '': ['—', ''] };
  const etat = function (k) {
    const e = ETAT[k] || ETAT[''];
    return '<span class="badge' + (e[1] === 'danger' ? '' : '') + '"' + (e[1] === 'danger' ? ' style="background:#f3d5cd;color:#8a2a17"' : e[1] === 'warn' ? ' style="background:#f6e7c8;color:#7a5410"' : '') + '>' + e[0] + '</span>';
  };

  let G = null, vue = 'central', fq = '', ff = '', fs = false;
  window.moduleInit = async function () {
    D = await api('magasin.stock');
    if (D.peutGlobal) {
      const tabs = document.getElementById('mg-tabs'); tabs.style.display = '';
      tabs.innerHTML = '<button class="btn" data-v="central">Magasin Central</button><button class="btn" data-v="global">Stock global réel (central + sites)</button>';
      tabs.onclick = function (e) { const v = e.target.dataset && e.target.dataset.v; if (v) { vue = v; afficher(); } };
    }
    afficher();
  };
  async function afficher() {
    document.querySelectorAll('#mg-tabs button').forEach(function (b) { b.classList.toggle('btn-primary', b.dataset.v === vue); });
    const c = vue === 'central';
    document.getElementById('mg-title').textContent = c ? 'Stock du Magasin Central' : 'Stock global réel';
    document.getElementById('mg-hint').innerHTML = c ? 'Quantités disponibles au Magasin Central, avec leur seuil d\'alerte. Pour expédier vers un site, utilisez <b>Traitement des commandes</b> une fois la commande validée.'
      : 'Stock global réel = Magasin Central + stock de chaque site, produit par produit. Chaque site tient son propre stock (réceptions, sorties, inventaires) ; cette vue les additionne.';
    if (c) return centre();
    document.getElementById('mg-actions').innerHTML = printBtn('mg-print') + '<button class="btn" id="mg-xl">Exporter Excel</button>';
    document.getElementById('mg-xl').onclick = exporter;
    try { if (!G) G = await api('magasin.global'); } catch (e) { toast(e.message, 'error'); return; }
    global();
  }
  function global() {
    const root = document.getElementById('mg-panel');
    const cats = Array.from(new Set(G.produits.map(function (p) { return p.categorie; }))).sort();
    root.innerHTML = '<div class="panel p-4 mb-4 overflow-x-auto"><table class="tbl"><thead><tr><th>Emplacement</th>' + (G.showPrix ? '<th class="text-right">Valeur du stock</th>' : '') + '</tr></thead><tbody>' +
      G.lieux.map(function (l) { return '<tr><td class="font-semibold">' + esc(l.nom) + '</td>' + (G.showPrix ? '<td class="text-right">' + money(l.valeur) + '</td>' : '') + '</tr>'; }).join('') +
      (G.showPrix ? '<tr><td class="font-semibold">STOCK GLOBAL RÉEL</td><td class="text-right font-semibold">' + money(G.valeur_globale) + '</td></tr>' : '') + '</tbody></table></div>' +
      '<div class="flex flex-wrap gap-2 mb-3"><input class="input" style="max-width:18rem" id="mg-q" placeholder="Rechercher un produit" value="' + esc(fq) + '"><select class="input" style="max-width:16rem" id="mg-f"><option value="">Toutes les familles</option>' +
      cats.map(function (c) { return '<option' + (c === ff ? ' selected' : '') + '>' + esc(c) + '</option>'; }).join('') + '</select>' +
      '<label class="flex items-center gap-2 hint"><input type="checkbox" id="mg-s"' + (fs ? ' checked' : '') + '> Sous le seuil / rupture du central</label></div><div id="mg-gt"></div>';
    const maj = function () { fq = document.getElementById('mg-q').value; ff = document.getElementById('mg-f').value; fs = document.getElementById('mg-s').checked; tableau(); };
    ['mg-q', 'mg-f', 'mg-s'].forEach(function (i) { document.getElementById(i).oninput = maj; });
    tableau();
    onPrint(document.getElementById('mg-actions'), 'mg-print', function () {
      const L = lignesG();
      return { titre: 'Stock global réel — Magasin Central + sites', fichier: 'STOCK-GLOBAL-' + todayIso(), date: todayIso(),
        meta: [['Produits', String(L.length)], ['Emplacements', String(G.lieux.length)]].concat(G.showPrix ? [['Valeur globale', money(G.valeur_globale)]] : []),
        cols: [{ h: 'Produit' }].concat(G.lieux.map(function (l) { return { h: l.nom, r: true }; })).concat([{ h: 'Total', r: true }]).concat(G.showPrix ? [{ h: 'Valeur', r: true }] : []),
        rows: L.map(function (p) { return [p.designation].concat(p.quantites.map(function (q) { return String(q); })).concat([p.total + ' ' + p.unite]).concat(G.showPrix ? [money(p.valeur)] : []); }),
        totaux: G.showPrix ? [['Valeur globale du stock', money(G.valeur_globale)]] : [], signatures: ['DOP', 'DAF'] };
    });
  }
  function lignesG() {
    const q = fq.trim().toLowerCase();
    return G.produits.filter(function (p) { return (!q || (p.designation + ' ' + p.code).toLowerCase().indexOf(q) >= 0) && (!ff || p.categorie === ff) && (!fs || p.etat === 'RUPTURE' || p.etat === 'SOUS_SEUIL'); });
  }
  function tableau() {
    const L = lignesG();
    document.getElementById('mg-gt').innerHTML = '<div class="panel overflow-x-auto"><table class="tbl"><thead><tr><th>Produit</th>' + G.lieux.map(function (l) { return '<th class="text-right">' + esc(l.nom) + '</th>'; }).join('') +
      '<th class="text-right">Total</th>' + (G.showPrix ? '<th class="text-right">Valeur</th>' : '') + '</tr></thead><tbody>' +
      (L.length ? L.map(function (p) {
        return '<tr><td><span class="font-semibold">' + esc(p.designation) + '</span><br><span class="hint">' + esc(p.code) + ' · ' + esc(p.categorie) + '</span></td>' +
          p.quantites.map(function (q, i) { return '<td class="text-right"' + (i === 0 && p.etat !== 'OK' && p.etat !== '' ? ' style="color:var(--danger)"' : '') + '>' + esc(q) + '</td>'; }).join('') +
          '<td class="text-right font-semibold">' + esc(p.total) + ' ' + esc(p.unite) + '</td>' + (G.showPrix ? '<td class="text-right">' + money(p.valeur) + '</td>' : '') + '</tr>';
      }).join('') : '<tr><td colspan="' + (G.lieux.length + 3) + '" class="hint text-center p-4">Aucun produit.</td></tr>') + '</tbody></table></div>';
  }
  async function centre() {
    const root = document.getElementById('mg-panel');
    document.getElementById('mg-actions').innerHTML = printBtn('mg-print') + '<button class="btn" id="mg-xl">Exporter Excel</button>';
    document.getElementById('mg-xl').onclick = exporter;
    if (!D.produits.length) {
      root.innerHTML = '<div class="panel p-8 text-center hint">Aucun produit en stock au Magasin Central pour le moment.<br>Enregistrez un achat depuis « Achats fournisseurs » ou réceptionnez un bon de commande pour l\'alimenter.</div>';
      return;
    }
    root.innerHTML = '<div class="grid sm:grid-cols-2 gap-4 mb-4">' +
      (D.showPrix ? '<div class="panel p-4 flex items-center justify-between"><span class="hint">Valeur totale du stock central</span><span class="display text-xl">' + money(D.valeur_totale) + '</span></div>' : '') +
      '<div class="panel p-4 flex items-center justify-between"><span class="hint">Produits sous leur seuil d\'alerte</span><span class="display text-xl"' + (D.alertes ? ' style="color:var(--danger)"' : '') + '>' + D.alertes + '</span></div></div>' +
      '<div class="panel overflow-x-auto"><table class="tbl"><thead><tr><th>Code</th><th>Produit</th><th>Famille</th><th class="text-right">Quantité</th><th class="text-right">Seuil d\'alerte</th><th>État</th>' + (D.showPrix ? '<th class="text-right">Valeur</th>' : '') + '</tr></thead><tbody>' +
      D.produits.map(function (p) {
        return '<tr><td class="whitespace-nowrap">' + esc(p.code) + '</td><td class="font-semibold">' + esc(p.designation) + '</td><td>' + esc(p.categorie) + '</td>' +
          '<td class="text-right">' + esc(p.quantite) + ' ' + esc(p.unite) + '</td><td class="text-right">' + (p.seuil_alerte === '' ? '<span class="hint">—</span>' : esc(p.seuil_alerte) + ' ' + esc(p.unite)) + '</td><td>' + etat(p.etat) + '</td>' +
          (D.showPrix ? '<td class="text-right">' + money(p.valeur) + '</td>' : '') + '</tr>';
      }).join('') + '</tbody></table></div>';
    onPrint(document.getElementById('mg-actions'), 'mg-print', function () {
      return { titre: 'État du stock — Magasin Central', fichier: 'STOCK-' + todayIso(), date: todayIso(),
        meta: [['Produits', String(D.produits.length)], ['Sous le seuil d\'alerte', String(D.alertes)]].concat(D.showPrix ? [['Valeur du stock', money(D.valeur_totale)]] : []),
        cols: [{ h: 'Code' }, { h: 'Produit' }, { h: 'Famille' }, { h: 'Quantité', r: true }, { h: 'Seuil', r: true }, { h: 'État' }].concat(D.showPrix ? [{ h: 'Valeur', r: true }] : []),
        rows: D.produits.map(function (p) { return [p.code, p.designation, p.categorie, p.quantite + ' ' + p.unite, p.seuil_alerte === '' ? '—' : p.seuil_alerte + ' ' + p.unite, ETAT[p.etat][0]].concat(D.showPrix ? [money(p.valeur)] : []); }),
        totaux: D.showPrix ? [['Valeur totale du stock', money(D.valeur_totale)]] : [], signatures: ['Magasinier', 'Responsable Achat'] };
    });
  }

  // Export Excel : Magasin Central + stock de chaque site + synthèse avec la valeur globale
  async function exporter(ev) {
    const b = ev.target; b.disabled = true;
    try {
      const X = await api('magasin.export'), P = X.showPrix;
      const cols = function (avecSeuil) {
        return [{ h: 'Code' }, { h: 'Produit', t: 'gras' }, { h: 'Famille' }, { h: 'Unité' }, { h: 'Quantité', t: 'qty' }].concat(avecSeuil ? [{ h: 'Seuil d\'alerte', t: 'qty' }, { h: 'État' }] : [])
          .concat(P ? [{ h: 'Coût unitaire moyen', t: 'money' }, { h: 'Valeur', t: 'money' }] : []);
      };
      const ligne = function (l, avecSeuil) {
        return [l.code, l.designation, l.categorie, l.unite, l.quantite].concat(avecSeuil ? [l.seuil_alerte, ETAT[l.etat][0]] : []).concat(P ? [l.pu, l.valeur] : []);
      };
      // Ligne de total : libellé sous « Produit » (ou « Site »), montant dans la dernière colonne (Valeur)
      const total = function (n, pos, txt, v) { const r = new Array(n).fill(''); r[pos] = txt; r[n - 1] = v; return r; };
      const sites = [];
      X.sites.forEach(function (s) { s.produits.forEach(function (l) { sites.push([s.nom].concat(ligne(l, false))); }); });
      const sc = cols(false); sc.unshift({ h: 'Site' });
      const feuilles = [
        { nom: 'Magasin Central', titre: 'État du stock : Magasin Central', sousTitre: 'Édité le ' + dateFr(X.date) + (P ? ' · valeur du Magasin Central : ' + money(X.valeur_central) : ''), cols: cols(true),
          rows: X.central.map(function (l) { return ligne(l, true); }), totaux: P ? [total(cols(true).length, 1, 'TOTAL', X.valeur_central)] : [] },
        { nom: 'Stock par site', titre: 'Stock par site', sousTitre: 'Édité le ' + dateFr(X.date), cols: sc, rows: sites, totaux: P ? [total(sc.length, 0, 'TOTAL SITES', X.sites.reduce(function (t, s) { return t + s.valeur; }, 0))] : [] }];
      if (P) feuilles.push({ nom: 'Synthèse', titre: 'Valorisation du stock', sousTitre: 'Édité le ' + dateFr(X.date),
        cols: [{ h: 'Emplacement', t: 'gras' }, { h: 'Références en stock', t: 'int' }, { h: 'Valeur', t: 'money' }],
        rows: [['Magasin Central', X.central.filter(function (l) { return l.quantite > 0; }).length, X.valeur_central]].concat(X.sites.map(function (s) { return [s.nom, s.produits.filter(function (l) { return l.quantite > 0; }).length, s.valeur]; })),
        totaux: [['VALEUR GLOBALE DU STOCK', '', X.valeur_globale]] });
      if (D.peutGlobal) {
        const GL = await api('magasin.global');
        const gc = [{ h: 'Code' }, { h: 'Produit', t: 'gras' }, { h: 'Famille' }, { h: 'Unité' }].concat(GL.lieux.map(function (l) { return { h: l.nom, t: 'qty' }; })).concat([{ h: 'Total', t: 'qty' }]).concat(P ? [{ h: 'Valeur', t: 'money' }] : []);
        feuilles.unshift({ nom: 'Stock global', titre: 'Stock global réel : Magasin Central + sites', sousTitre: 'Édité le ' + dateFr(GL.date) + (P ? ' · valeur globale : ' + money(GL.valeur_globale) : ''), cols: gc,
          rows: GL.produits.map(function (p) { return [p.code, p.designation, p.categorie, p.unite].concat(p.quantites).concat([p.total]).concat(P ? [p.valeur] : []); }),
          totaux: P ? [(function () { const r = new Array(gc.length).fill(''); r[1] = 'VALEUR GLOBALE'; r[gc.length - 1] = GL.valeur_globale; return r; })()] : [] });
      }
      xlsxDownload({ fichier: 'STOCK-' + X.date, feuilles: feuilles });
    } catch (e) { toast(e.message, 'error'); } finally { b.disabled = false; }
  }
})();
</script>
