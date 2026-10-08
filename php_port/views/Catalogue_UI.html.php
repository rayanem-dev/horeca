<?php http_response_code(404); exit; ?>
<div id="cat-root">
  <div class="flex flex-wrap items-end justify-between gap-3 mb-5">
    <div>
      <h1 class="display text-2xl">Catalogue produits</h1>
      <p class="hint">Référentiel commun à tous les sites : familles, unités, conditionnements, grammages et noms en arabe.</p>
    </div>
    <div class="flex flex-wrap gap-2">
      <button class="btn" id="cat-pdf">Exporter PDF</button>
      <button class="btn hidden" id="cat-xl">Exporter Excel</button>
      <button class="btn hidden" id="cat-imp">Importer Excel</button>
      <button class="btn btn-primary hidden" id="cat-new">Nouveau produit</button>
    </div>
  </div>
  <div class="panel p-4 mb-4 grid md:grid-cols-4 gap-3 items-end">
    <div class="md:col-span-2"><label class="label" for="cat-q">Rechercher</label><input class="input" id="cat-q" placeholder="Code ou désignation"></div>
    <div><label class="label" for="cat-f">Famille</label><select class="input" id="cat-f"></select></div>
    <div class="pb-2"><label class="flex items-center gap-2"><input type="checkbox" id="cat-off"> <span>Afficher les inactifs</span></label></div>
  </div>
  <div class="panel overflow-x-auto"><table class="tbl"><thead id="cat-head"></thead><tbody id="cat-body"></tbody></table></div>
  <p class="hint mt-2" id="cat-count"></p>
</div>

<script>
(function () {
  let D = null, canEdit = false;
  const CONS = ['Frais', 'Surgelé', 'Sec', 'Ambiant', 'Non alimentaire'];
  const $c = function (id) { return document.getElementById(id); };
  const catName = function (id) { const c = D.categories.find(function (x) { return x.categorie_id === id; }); return c ? c.libelle : id; };
  const on = function (v) { return v === true || String(v).toLowerCase() === 'true'; };

  window.moduleInit = async function (o) {
    canEdit = o.canEdit;
    D = await api('catalogue.list');
    $c('cat-f').innerHTML = '<option value="">Toutes les familles</option>' + D.categories.map(function (c) { return '<option value="' + esc(c.categorie_id) + '">' + esc(c.libelle) + '</option>'; }).join('');
    $c('cat-head').innerHTML = '<tr><th>Code</th><th>Désignation</th><th>Famille</th><th>Unité</th><th>Conditionnement</th><th class="text-right">Grammage (g)</th><th class="text-right">Seuil d\'alerte</th>' +
      (D.showPrix ? '<th class="text-right">Prix réf.</th>' : '') + '<th>Statut</th><th></th></tr>';
    ['cat-q', 'cat-f', 'cat-off'].forEach(function (id) { $c(id).oninput = rows; $c(id).onchange = rows; });
    if (canEdit) { const b = $c('cat-new'); b.classList.remove('hidden'); b.onclick = function () { modal(null); }; }
    $c('cat-pdf').onclick = exportPdf;
    if (D.canExcel) { $c('cat-xl').classList.remove('hidden'); $c('cat-imp').classList.remove('hidden'); $c('cat-xl').onclick = exportExcel; $c('cat-imp').onclick = importExcel; }
    rows();
  };

  function rows() {
    const q = $c('cat-q').value.trim().toLowerCase(), f = $c('cat-f').value, off = $c('cat-off').checked;
    const list = D.produits.filter(function (p) {
      return (off || on(p.actif)) && (!f || p.categorie_id === f) && (!q || (String(p.code) + ' ' + String(p.designation)).toLowerCase().indexOf(q) >= 0);
    }).sort(function (a, b) { return String(a.code) < String(b.code) ? -1 : 1; });
    const cols = D.showPrix ? 10 : 9;
    $c('cat-body').innerHTML = list.length ? list.map(function (p) {
      return '<tr><td class="whitespace-nowrap">' + esc(p.code) + '</td><td class="font-semibold">' + esc(p.designation) + (p.designation_ar ? '<div class="hint" dir="rtl" style="text-align:left">' + esc(p.designation_ar) + '</div>' : '') + '</td><td>' + esc(catName(p.categorie_id)) +
        (p.conservation ? '<br><span class="hint">' + esc(p.conservation) + '</span>' : '') + '</td><td>' + esc(p.unite) + '</td><td>' + esc(p.conditionnement) + '</td>' +
        '<td class="text-right">' + esc(p.grammage_ref_g) + '</td><td class="text-right">' + esc(p.seuil_alerte) + '</td>' + (D.showPrix ? '<td class="text-right">' + (p.prix_reference === '' ? '' : money(p.prix_reference)) + '</td>' : '') +
        '<td>' + (on(p.actif) ? '<span class="badge">Actif</span>' : '<span class="badge badge-off">Inactif</span>') + '</td>' +
        '<td class="text-right">' + (canEdit ? '<button class="btn btn-sm" data-p="' + esc(p.produit_id) + '">Modifier</button>' : '') + '</td></tr>';
    }).join('') : '<tr><td colspan="' + cols + '" class="text-center py-10 hint">' +
      (D.produits.length ? 'Aucun produit ne correspond à ce filtre.' : 'Le catalogue est vide. ' + (D.canExcel ? 'Utilisez « Importer Excel » avec Catalogue_Mise_a_jour.xlsx, ou ajoutez' : 'Ajoutez') + ' un premier produit.') + '</td></tr>';
    $c('cat-count').textContent = list.length + ' produit(s) affiché(s) sur ' + D.produits.length;
    document.querySelectorAll('#cat-body [data-p]').forEach(function (b) { b.onclick = function () { modal(D.produits.find(function (p) { return p.produit_id === b.dataset.p; })); }; });
  }

  const uniteLib = function (code) { return code; };
  function liste() {
    const q = $c('cat-q').value.trim().toLowerCase(), f = $c('cat-f').value, off = $c('cat-off').checked;
    return D.produits.filter(function (p) { return (off || on(p.actif)) && (!f || p.categorie_id === f) && (!q || (String(p.code) + ' ' + String(p.designation)).toLowerCase().indexOf(q) >= 0); })
      .sort(function (a, b) { return String(a.code) < String(b.code) ? -1 : 1; });
  }
  // PDF pour tous les profils : le prix n'y figure que pour ceux qui ont le droit de le voir
  function exportPdf() {
    const l = liste(), f = $c('cat-f').value;
    printDoc({ titre: 'Catalogue produits', fichier: 'CATALOGUE-' + todayIso(), date: todayIso(), meta: [['Produits', String(l.length)]].concat(f ? [['Famille', catName(f)]] : []),
      cols: [{ h: 'Code' }, { h: 'Désignation' }, { h: 'Famille' }, { h: 'Unité' }, { h: 'Conditionnement' }].concat(D.showPrix ? [{ h: 'Prix réf.', r: true }] : []),
      rows: l.map(function (p) { return [p.code, p.designation, catName(p.categorie_id), p.unite, p.conditionnement || ''].concat(D.showPrix ? [p.prix_reference === '' ? '' : money(p.prix_reference)] : []); }) });
  }
  // Excel complet (actifs et inactifs, tous les filtres ignorés) : même format que l'import, pour mettre à jour les prix puis le réimporter
  function exportExcel() {
    const cols = [{ h: 'Code' }, { h: 'Désignation' }, { h: 'Désignation (arabe)' }, { h: 'Famille' }, { h: 'Sous-famille' }, { h: 'Conservation' }, { h: 'Unité' }, { h: 'Conditionnement' }, { h: 'Grammage (g)', t: 'qty' }]
      .concat(D.showPrix ? [{ h: 'Prix de référence', t: 'money' }] : [], [{ h: 'Seuil d\'alerte', t: 'qty' }, { h: 'Qté de réappro', t: 'qty' }, { h: 'Actif' }]);
    const rows = D.produits.slice().sort(function (a, b) { return String(a.code) < String(b.code) ? -1 : 1; }).map(function (p) {
      return [p.code, p.designation, p.designation_ar || '', catName(p.categorie_id), p.sous_categorie || '', p.conservation || '', p.unite, p.conditionnement || '', p.grammage_ref_g]
        .concat(D.showPrix ? [p.prix_reference] : [], [p.seuil_alerte, p.qte_reappro, on(p.actif) ? 'Oui' : 'Non']);
    });
    xlsxDownload({ fichier: 'CATALOGUE-' + todayIso(), feuilles: [{ nom: 'Catalogue', cols: cols, rows: rows }] });
  }
  const ALIAS = { code: ['code'], designation: ['designation', 'produit', 'libelle'], designation_ar: ['designation arabe', 'nom arabe', 'arabe'], categorie: ['famille', 'categorie'], sous_categorie: ['sous famille', 'sous categorie'],
    conservation: ['conservation'], unite: ['unite', 'unite de gestion'], conditionnement: ['conditionnement'], grammage_ref_g: ['grammage g', 'grammage', 'grammage de reference g par repas'],
    prix_reference: ['prix de reference', 'prix reference', 'prix ref', 'prix', 'pu'], seuil_alerte: ['seuil d alerte', 'seuil alerte', 'seuil'], qte_reappro: ['qte de reappro', 'quantite de reapprovisionnement', 'qte reappro'], actif: ['actif'] };
  const norm = function (v) { return String(v == null ? '' : v).normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase().replace(/[^a-z0-9]+/g, ' ').trim(); };
  // Repère la ligne d'en-têtes puis transforme chaque ligne en enregistrement
  function enregistrements(table) {
    let h = -1, map = {};
    for (let i = 0; i < Math.min(table.length, 15); i++) {
      const m = {}; (table[i] || []).forEach(function (c, j) { const n = norm(c); Object.keys(ALIAS).forEach(function (k) { if (ALIAS[k].indexOf(n) >= 0 && m[k] == null) m[k] = j; }); });
      if (m.designation != null || m.code != null) { if (Object.keys(m).length >= 2) { h = i; map = m; break; } }
    }
    if (h < 0) throw new Error('En-têtes introuvables : la première ligne doit contenir au moins « Code » ou « Désignation » et une autre colonne (voir « Exporter Excel »).');
    const out = [];
    for (let i = h + 1; i < table.length; i++) {
      const l = table[i] || [], o = { _ligne: i + 1 };
      Object.keys(map).forEach(function (k) { o[k] = String(l[map[k]] == null ? '' : l[map[k]]).trim(); });
      out.push(o);
    }
    return out;
  }
  function importExcel() {
    const p = openModal({ title: 'Importer un fichier Excel', wide: true,
      body: '<div class="grid gap-3 py-2"><p class="hint">Fichier Excel (.xlsx) ou CSV, au format de « Exporter Excel » (colonnes Code, Désignation, Désignation (arabe), Famille, Unité, Prix de référence…). Une cellule vide laisse la valeur actuelle inchangée. Rien n\'est modifié avant votre confirmation.</p>' +
        '<div><label class="label" for="im-f">Fichier</label><input type="file" id="im-f" accept=".xlsx,.csv,.txt"></div>' + uiChk('im-new', 'Créer les produits absents du catalogue (lignes sans code ou avec un nom inconnu)', true) + '<div id="im-res"></div></div>',
      footer: '<button class="btn" data-c2>Fermer</button><button class="btn" id="im-an">Analyser</button><button class="btn btn-primary hidden" id="im-ok">Appliquer les changements</button>' });
    p.querySelector('[data-c2]').onclick = closeModal;
    let rowsImp = null;
    const call = function (apply) { return api('catalogue.import', { rows: rowsImp, creer: p.querySelector('#im-new').checked, apply: apply }); };
    p.querySelector('#im-an').onclick = function (ev) {
      uiGuard(ev.target, async function () {
        p.querySelector('#im-ok').classList.add('hidden');
        rowsImp = enregistrements(await tableFromFile(p.querySelector('#im-f').files[0]));
        const r = await call(false), z = r.resume, ok = p.querySelector('#im-ok');
        const chip = { MODIF: 'Modifié', NOUVEAU: 'Nouveau', NOUVEAU_IGNORE: 'Nouveau (ignoré)', ERREUR: 'Erreur' };
        p.querySelector('#im-res').innerHTML = '<div class="panel p-3 text-sm mb-2"><b>' + z.modifies + '</b> modifié(s) · <b>' + z.nouveaux + '</b> nouveau(x) · ' + z.inchanges + ' inchangé(s)' + (z.nouveaux_ignores ? ' · ' + z.nouveaux_ignores + ' nouveau(x) ignoré(s) (case « Créer » décochée)' : '') +
          (z.erreurs ? ' · <b style="color:var(--danger)">' + z.erreurs + ' erreur(s)</b> : corrigez le fichier avant d\'appliquer' : '') + '</div>' +
          (r.lignes.length ? '<div class="overflow-x-auto" style="max-height:22rem;overflow-y:auto"><table class="tbl"><thead><tr><th>Ligne</th><th>Produit</th><th>État</th><th>Détail</th></tr></thead><tbody>' + r.lignes.map(function (l) {
            return '<tr><td>' + l.ligne + '</td><td>' + esc(l.code ? l.code + ' — ' : '') + esc(l.designation) + '</td><td><span class="badge' + (l.statut === 'ERREUR' ? ' badge-off' : '') + '">' + chip[l.statut] + '</span></td><td class="text-sm">' +
              (l.erreur ? esc(l.erreur) : l.changes.map(function (c) { return esc(c.champ) + ' : ' + (c.avant === '' ? '∅' : esc(c.avant)) + ' → ' + esc(c.apres); }).join(' · ')) + '</td></tr>';
          }).join('') + '</tbody></table></div>' : '<p class="hint">Aucun changement à appliquer.</p>');
        if ((z.modifies + z.nouveaux) > 0 && !z.erreurs) ok.classList.remove('hidden');
      });
    };
    p.querySelector('#im-ok').onclick = function (ev) {
      uiGuard(ev.target, async function () {
        const r = await call(true); closeModal();
        toast('Catalogue mis à jour : ' + r.resume.modifies + ' modifié(s), ' + r.resume.nouveaux + ' créé(s).'); D = await api('catalogue.list'); rows();
      });
    };
  }

  function modal(x) {
    const isNew = !x; x = x || { actif: true, categorie_id: D.categories.length ? D.categories[0].categorie_id : '', unite: 'KG' };
    const p = openModal({ title: isNew ? 'Nouveau produit' : 'Modifier le produit', wide: true,
      body: '<form class="grid md:grid-cols-2 gap-4 py-2" novalidate>' +
        uiFld('Désignation', 'c_des', x.designation) + uiFld('Désignation en arabe', 'c_ar', x.designation_ar, { hint: 'Imprimée sur les fiches bilingues.' }) +
        uiSel('Famille', 'c_cat', D.categories.map(function (c) { return [c.categorie_id, c.libelle]; }), x.categorie_id) +
        uiFld('Sous-famille', 'c_sub', x.sous_categorie, { hint: 'Ex. Viandes, Poissons, Légumes, Fruits.' }) +
        uiSel('Conservation', 'c_cons', [['', '—']].concat(CONS.map(function (c) { return [c, c]; })), x.conservation) +
        uiSel('Unité de gestion', 'c_uni', D.unites.map(function (u) { return [u.code, u.libelle + ' (' + u.code + ')']; }), x.unite) +
        uiFld('Conditionnement', 'c_cond', x.conditionnement, { hint: 'Ex. 5 l, 4/4, 1/6.' }) +
        uiFld('Grammage de référence (g par repas)', 'c_gram', x.grammage_ref_g, { type: 'number', hint: 'Sert à contrôler les commandes par rapport au contrat.' }) +
        uiFld('Seuil d\'alerte du stock central', 'c_seuil', x.seuil_alerte, { type: 'number', hint: 'Sous ce stock, le produit est proposé automatiquement dans « À commander ». Laissez vide pour ne pas l\'alerter.' }) +
        uiFld('Quantité de réapprovisionnement', 'c_reappro', x.qte_reappro, { type: 'number', hint: 'Lot minimum commandé quand le seuil est franchi (sinon : la quantité qui manque).' }) +
        (D.showPrix ? uiFld('Prix de référence', 'c_prix', x.prix_reference, { type: 'number', hint: 'Pré-remplit le prix lors d\'un achat.' }) : '') +
        '<div class="md:col-span-2">' + uiChk('c_actif', 'Produit actif (proposé dans les commandes et achats)', on(x.actif)) + '</div></form>',
      footer: '<button class="btn" data-c2>Annuler</button><button class="btn btn-primary" id="c-save">Enregistrer</button>' });
    p.querySelector('[data-c2]').onclick = closeModal;
    p.querySelector('#c-save').onclick = function (ev) {
      uiGuard(ev.target, async function () {
        const v = function (id) { return p.querySelector('#' + id).value; };
        await api('catalogue.save', { produit_id: x.produit_id, designation: v('c_des'), designation_ar: v('c_ar'), categorie_id: v('c_cat'), sous_categorie: v('c_sub'), conservation: v('c_cons'),
          unite: v('c_uni'), conditionnement: v('c_cond'), grammage_ref_g: v('c_gram'), seuil_alerte: v('c_seuil'), qte_reappro: v('c_reappro'), prix_reference: D.showPrix ? v('c_prix') : '', actif: p.querySelector('#c_actif').checked });
        closeModal(); toast('Produit enregistré.'); D = await api('catalogue.list'); rows();
      });
    };
  }
})();
</script>
