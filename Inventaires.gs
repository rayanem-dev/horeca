/**
 * Inventaires.gs — Module 3 : inventaires physiques et cessions inter-sites.
 *
 * Inventaires : l'intendant compte une famille de produits sur son site ; l'écart théorique/compté est figé
 * au moment de la soumission. Les Opérations valident ou rejettent ; seule la validation ajuste le stock
 * (Mouvements_Stock). Limite connue : si d'autres mouvements de stock surviennent entre la soumission et la
 * validation, l'écart figé peut ne plus refléter exactement le stock du moment de la validation — cas rare
 * pour un contrôle périodique, mais à garder en tête.
 *
 * Cessions : transfert immédiat entre deux sites, réservé aux Opérations (visibilité multi-sites). Les deux
 * mouvements (sortie source / entrée destination) sont posés ensemble, sans étape de confirmation séparée.
 */

// ─────────────── Inventaires physiques ───────────────
const Inventaires_ = {
  bootstrap(s) {
    const opsView = Auth_.can_(s, 'OPS_INVENTAIRES', 'view'), siteView = Auth_.can_(s, 'PORTAIL_INVENTAIRES', 'view');
    if (!opsView && !siteView) fail_('Accès refusé.');
    const sites = Auth_.visibleSites_(s).filter(function (x) { return toBool_(x.actif); }), siteIds = sites.map(function (x) { return x.site_id; });
    const cats = {}; Db_.all('Categories').forEach(function (c) { cats[c.categorie_id] = c.libelle; });
    const users = Db_.all('Users'), lignes = Db_.all('Inventaires_Lignes');
    let list = Db_.all('Inventaires');
    if (!opsView) list = list.filter(function (x) { return siteIds.indexOf(x.site_id) >= 0; });
    list = list.sort(function (a, b) { return String(b.date) < String(a.date) ? -1 : 1; }).slice(0, 150)
      .map(function (inv) {
        return Object.assign({}, inv, { site_nom: (sites.find(function (x) { return x.site_id === inv.site_id; }) || {}).nom || inv.site_id,
          categorie_nom: cats[inv.categorie_id] || inv.categorie_id, valide_par_nom: userName_(users, inv.valide_par),
          lignes: lignes.filter(function (l) { return l.inventaire_id === inv.inventaire_id; }) });
      });
    return { opsView: opsView, sites: sites.map(function (x) { return { site_id: x.site_id, nom: x.nom }; }),
      categories: Db_.all('Categories').filter(function (c) { return toBool_(c.actif); }).sort(function (a, b) { return a.ordre - b.ordre; }),
      produits: Db_.all('Catalogue_Produits').map(function (x) { return { produit_id: x.produit_id, designation: x.designation, unite: x.unite }; }),
      inventaires: list };
  },

  // Aperçu du stock théorique pour une famille, avant comptage (rien n'est enregistré ici).
  start(s, p) {
    const siteId = str_(p.site_id); Auth_.assertSite_(s, siteId);
    if (!Db_.find('Sites', function (x) { return x.site_id === siteId; })) fail_('Site invalide.');
    const cat = Db_.find('Categories', function (c) { return c.categorie_id === p.categorie_id; }); if (!cat) fail_('Catégorie invalide.');
    const bal = Stock_.balance('SITE', siteId);
    const produits = Db_.all('Catalogue_Produits').filter(function (x) { return toBool_(x.actif) && x.categorie_id === cat.categorie_id; })
      .map(function (x) { return { produit_id: x.produit_id, code: x.code, designation: x.designation, unite: x.unite, qte_theorique: round2_(bal[x.produit_id] || 0) }; });
    return { site_id: siteId, categorie_id: cat.categorie_id, produits: produits };
  },

  submit(s, p) {
    const siteId = str_(p.site_id); Auth_.assertSite_(s, siteId);
    if (!Db_.find('Sites', function (x) { return x.site_id === siteId; })) fail_('Site invalide.');
    const cat = Db_.find('Categories', function (c) { return c.categorie_id === p.categorie_id; }); if (!cat) fail_('Catégorie invalide.');
    const date = p.date; if (!isDate_(date)) fail_('Date invalide.'); if (date > today_()) fail_('La date ne peut pas être dans le futur.');
    if (!Array.isArray(p.lignes) || !p.lignes.length) fail_('Aucune ligne à soumettre.');
    const bal = Stock_.balance('SITE', siteId);
    const prods = {}; Db_.all('Catalogue_Produits').forEach(function (x) { prods[x.produit_id] = x; });
    const lignes = p.lignes.map(function (l, i) {
      const pr = prods[l.produit_id];
      if (!pr || pr.categorie_id !== cat.categorie_id) fail_('Ligne ' + (i + 1) + ' : produit hors de cette famille.');
      const theo = round2_(bal[pr.produit_id] || 0), comptee = num_(l.qte_comptee, 'Ligne ' + (i + 1) + ' : la quantité comptée');
      if (comptee === '') fail_('Ligne ' + (i + 1) + ' : quantité comptée obligatoire.');
      const pu = Stock_.avgCost('SITE', siteId, pr.produit_id);
      return { produit_id: pr.produit_id, qte_theorique: theo, qte_comptee: comptee, ecart: round2_(comptee - theo), pu: pu != null ? pu : Number(pr.prix_reference || 0) };
    });
    const id = newId_('INV'), total = round2_(lignes.reduce(function (t, l) { return t + Math.abs(round2_(l.ecart * l.pu)); }, 0));
    Db_.insert('Inventaires', { inventaire_id: id, date: date, site_id: siteId, categorie_id: cat.categorie_id, statut: 'SOUMIS', total: total });
    Db_.insertMany('Inventaires_Lignes', lignes.map(function (l) { return Object.assign({ ligne_id: newId_('IL'), inventaire_id: id }, l); }));
    const ecarts = lignes.filter(function (l) { return l.ecart !== 0; }).length;
    audit_(s, 'CREATE', 'Inventaires', id, { site: siteId, categorie: cat.categorie_id, ecarts: ecarts });
    return { inventaire_id: id, ecarts: ecarts };
  },

  validate(s, p) {
    const inv = Db_.find('Inventaires', function (x) { return x.inventaire_id === p.inventaire_id; });
    if (!inv) fail_('Inventaire introuvable.');
    if (inv.statut !== 'SOUMIS') fail_('Cet inventaire a déjà été traité.');
    const approve = !!p.approve;
    if (approve) {
      const lignes = Db_.all('Inventaires_Lignes').filter(function (l) { return l.inventaire_id === inv.inventaire_id && Number(l.ecart) !== 0; });
      const d = today_();
      Db_.insertMany('Mouvements_Stock', lignes.map(function (l) {
        return { mvt_id: newId_('MVT'), date: d, lieu_type: 'SITE', site_id: inv.site_id, produit_id: l.produit_id, type_mvt: 'AJUSTEMENT_INVENTAIRE',
          quantite: l.ecart, prix_unitaire: l.pu, montant: round2_(l.ecart * l.pu), doc_type: 'INVENTAIRE', doc_id: inv.inventaire_id };
      }));
    }
    Db_.update('Inventaires', 'inventaire_id', inv.inventaire_id, { statut: approve ? 'VALIDE' : 'REJETE', valide_par: s.user_id });
    audit_(s, approve ? 'VALIDATE' : 'REJECT', 'Inventaires', inv.inventaire_id);
    return true;
  }
};

// ─────────────── Cessions inter-sites ───────────────
const Cessions_ = {
  bootstrap(s) {
    const sites = Auth_.visibleSites_(s).filter(function (x) { return toBool_(x.actif); });
    const siteName = function (id) { return (sites.find(function (x) { return x.site_id === id; }) || {}).nom || id; };
    const lignes = Db_.all('Cessions_Lignes');
    const list = Db_.all('Cessions').sort(function (a, b) { return String(b.date) < String(a.date) ? -1 : 1; }).slice(0, 150)
      .map(function (c) { return Object.assign({}, c, { site_source_nom: siteName(c.site_source_id), site_dest_nom: siteName(c.site_dest_id), lignes: lignes.filter(function (l) { return l.cession_id === c.cession_id; }) }); });
    return { sites: sites.map(function (x) { return { site_id: x.site_id, nom: x.nom }; }),
      produits: Db_.all('Catalogue_Produits').filter(function (x) { return toBool_(x.actif); }).map(function (x) { return { produit_id: x.produit_id, code: x.code, designation: x.designation, unite: x.unite }; }),
      cessions: list };
  },

  create(s, p) {
    const src = str_(p.site_source_id), dst = str_(p.site_dest_id);
    if (!src || !dst) fail_('Choisissez les deux sites.');
    if (src === dst) fail_('Le site source et le site destinataire doivent être différents.');
    if (!Db_.find('Sites', function (x) { return x.site_id === src; })) fail_('Site source invalide.');
    if (!Db_.find('Sites', function (x) { return x.site_id === dst; })) fail_('Site destinataire invalide.');
    if (!Array.isArray(p.lignes) || !p.lignes.length) fail_('Ajoutez au moins un produit.');
    const prods = {}; Db_.all('Catalogue_Produits').forEach(function (x) { prods[x.produit_id] = x; });
    const bal = Stock_.balance('SITE', src), consumed = {};
    const lignes = p.lignes.map(function (l, i) {
      const pr = prods[l.produit_id]; if (!pr || !toBool_(pr.actif)) fail_('Ligne ' + (i + 1) + ' : produit invalide.');
      const q = pos_(l.quantite, 'Ligne ' + (i + 1) + ' : la quantité');
      const deja = consumed[pr.produit_id] || 0, dispo = round2_((bal[pr.produit_id] || 0) - deja);
      if (q > dispo + 0.005) fail_('Stock insuffisant sur le site source pour « ' + pr.designation + ' » (' + dispo + ' ' + pr.unite + ' disponible).');
      consumed[pr.produit_id] = round2_(deja + q);
      const pu = Stock_.avgCost('SITE', src, pr.produit_id);
      return { produit_id: pr.produit_id, quantite: q, pu: pu != null ? pu : Number(pr.prix_reference || 0) };
    });
    const total = round2_(lignes.reduce(function (t, l) { return t + round2_(l.quantite * l.pu); }, 0));
    const id = newId_('CES'), numero = 'CES-' + pad_(nextSeq_(Db_.all('Cessions'), 'numero', 'CES-'), 6), d = today_();
    Db_.insert('Cessions', { cession_id: id, numero: numero, date: d, site_source_id: src, site_dest_id: dst, statut: 'TRANSFEREE', total: total });
    Db_.insertMany('Cessions_Lignes', lignes.map(function (l) { return { ligne_id: newId_('CSL'), cession_id: id, produit_id: l.produit_id, quantite: l.quantite, pu: l.pu, montant: round2_(l.quantite * l.pu) }; }));
    Db_.insertMany('Mouvements_Stock', lignes.map(function (l) {
      return { mvt_id: newId_('MVT'), date: d, lieu_type: 'SITE', site_id: src, produit_id: l.produit_id, type_mvt: 'CESSION_SORTIE', quantite: -l.quantite, prix_unitaire: l.pu, montant: round2_(-l.quantite * l.pu), doc_type: 'CESSION', doc_id: id };
    }));
    Db_.insertMany('Mouvements_Stock', lignes.map(function (l) {
      return { mvt_id: newId_('MVT'), date: d, lieu_type: 'SITE', site_id: dst, produit_id: l.produit_id, type_mvt: 'CESSION_ENTREE', quantite: l.quantite, prix_unitaire: l.pu, montant: round2_(l.quantite * l.pu), doc_type: 'CESSION', doc_id: id };
    }));
    audit_(s, 'CREATE', 'Cessions', id, { source: src, dest: dst, total: total });
    return { cession_id: id, numero: numero };
  }
};
