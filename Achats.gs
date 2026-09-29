/**
 * Achats.gs — Module 2 : catalogue produits, fournisseurs, achats, règlements.
 * Chaque achat enregistré alimente le registre Mouvements_Stock (le stock est calculé à partir de lui).
 */
const PAY_MODES_ = ['Chèque', 'Espèces', 'Virement', 'Autre'];

function round2_(n) { return Math.round(n * 100) / 100; }
function isDate_(d) { return /^\d{4}-\d{2}-\d{2}$/.test(String(d)) && !isNaN(new Date(d)); }
function pos_(v, label) {
  const n = Number(String(v).replace(',', '.'));
  if (!(n > 0)) fail_(label + ' doit être supérieur à 0.');
  return n;
}
function nextSeq_(rows, col, prefix) {
  let m = 0;
  rows.forEach(function (r) {
    const x = String(r[col]);
    if (x.indexOf(prefix) === 0) { const n = parseInt(x.slice(prefix.length), 10); if (n > m) m = n; }
  });
  return m + 1;
}
function pad_(n, w) { return ('000000' + n).slice(-w); }
function statutReglement_(total, paid) {
  if (paid >= total - 0.005) return 'PAYE';
  return paid > 0 ? 'PARTIEL' : 'A_TERME';
}

// ─────────────── Catalogue produits ───────────────
const Catalogue_ = {
  list(s) {
    const showPrix = Auth_.can_(s, 'VOIR_PRIX_ACHAT', 'view');
    const produits = Db_.all('Catalogue_Produits').map(function (p) { if (!showPrix) p.prix_reference = ''; return p; });
    return {
      showPrix: showPrix,
      produits: produits,
      categories: Db_.all('Categories').filter(function (c) { return toBool_(c.actif); }).sort(function (a, b) { return a.ordre - b.ordre; }),
      unites: Db_.all('Unites')
    };
  },
  save(s, p) {
    ensureColumns_('Catalogue_Produits', ['seuil_alerte', 'qte_reappro']);
    const des = str_(p.designation);
    if (!des) fail_('La désignation est obligatoire.');
    const cat = Db_.find('Categories', function (c) { return c.categorie_id === p.categorie_id; });
    if (!cat) fail_('Catégorie invalide.');
    if (!Db_.find('Unites', function (u) { return u.code === p.unite; })) fail_('Unité invalide.');
    const all = Db_.all('Catalogue_Produits');
    if (all.some(function (x) { return x.produit_id !== p.produit_id && x.categorie_id === cat.categorie_id && String(x.designation).toLowerCase() === des.toLowerCase(); }))
      fail_('Ce produit existe déjà dans cette catégorie.');
    const rec = { designation: des, categorie_id: cat.categorie_id, sous_categorie: str_(p.sous_categorie), conservation: str_(p.conservation),
      unite: p.unite, conditionnement: str_(p.conditionnement), grammage_ref_g: num_(p.grammage_ref_g, 'Le grammage'), actif: p.actif !== false,
      seuil_alerte: num_(p.seuil_alerte, 'Le seuil d\'alerte'), qte_reappro: num_(p.qte_reappro, 'La quantité de réapprovisionnement') };
    if (Auth_.can_(s, 'VOIR_PRIX_ACHAT', 'view')) rec.prix_reference = num_(p.prix_reference, 'Le prix de référence'); // sans ce droit, le prix n'est ni lu ni modifié
    if (p.produit_id) {
      if (!Db_.update('Catalogue_Produits', 'produit_id', p.produit_id, rec)) fail_('Produit introuvable.');
      audit_(s, 'UPDATE', 'Catalogue_Produits', p.produit_id);
      return p.produit_id;
    }
    const inCat = all.filter(function (x) { return x.categorie_id === cat.categorie_id; });
    rec.produit_id = 'PRD-' + pad_(nextSeq_(all, 'produit_id', 'PRD-'), 4);
    rec.code = cat.code + '-' + pad_(nextSeq_(inCat, 'code', cat.code + '-'), 3);
    Db_.insert('Catalogue_Produits', rec);
    audit_(s, 'CREATE', 'Catalogue_Produits', rec.produit_id);
    return rec.produit_id;
  }
};

// ─────────────── Stock du Magasin Central (consultation et export) ───────────────
// L'expédition vers un site se fait depuis « Traitement des commandes » ; ce service ne fait que lire.
const Magasin_ = {
  // État d'un produit par rapport à son seuil d'alerte
  etat_(q, seuil) {
    if (!(Number(seuil) > 0)) return q <= 0 ? '' : 'OK';
    if (q <= 0) return 'RUPTURE';
    return q < Number(seuil) ? 'SOUS_SEUIL' : 'OK';
  },
  // Lignes d'un lieu (Magasin Central ou un site) : tous les produits ayant du stock ou un seuil d'alerte
  lignes_(pos, prods, cats, showPrix) {
    return prods.filter(function (p) { return toBool_(p.actif); }).map(function (p) {
      const x = pos[p.produit_id] || { q: 0, pu: null }, q = round2_(x.q), cost = x.pu != null ? x.pu : Number(p.prix_reference || 0), seuil = p.seuil_alerte === '' || p.seuil_alerte == null ? '' : Number(p.seuil_alerte);
      return { produit_id: p.produit_id, code: p.code, designation: p.designation, categorie: cats[p.categorie_id] || p.categorie_id, unite: p.unite,
        quantite: q, seuil_alerte: seuil, etat: Magasin_.etat_(q, seuil), pu: showPrix ? round2_(cost) : '', valeur: showPrix ? round2_(q * cost) : '' };
    }).filter(function (l) { return Math.abs(l.quantite) > 0.001 || Number(l.seuil_alerte) > 0; }).sort(function (a, b) { return a.code < b.code ? -1 : 1; });
  },
  stock(s) {
    const showPrix = Auth_.can_(s, 'VOIR_PRIX_ACHAT', 'view'), pos = Stock_.positions();
    const cats = {}; Db_.all('Categories').forEach(function (c) { cats[c.categorie_id] = c.libelle; });
    const produits = this.lignes_(pos['CENTRAL|'] || {}, Db_.all('Catalogue_Produits'), cats, showPrix);
    return { showPrix: showPrix, produits: produits, alertes: produits.filter(function (p) { return p.etat === 'RUPTURE' || p.etat === 'SOUS_SEUIL'; }).length,
      valeur_totale: showPrix ? round2_(produits.reduce(function (t, p) { return t + p.valeur; }, 0)) : '' };
  },
  // Données de l'export Excel : Magasin Central + chaque site visible, avec valeur globale
  exportData(s) {
    const showPrix = Auth_.can_(s, 'VOIR_PRIX_ACHAT', 'view'), pos = Stock_.positions(), prods = Db_.all('Catalogue_Produits');
    const cats = {}; Db_.all('Categories').forEach(function (c) { cats[c.categorie_id] = c.libelle; });
    const central = this.lignes_(pos['CENTRAL|'] || {}, prods, cats, showPrix), self = this;
    const sites = Auth_.visibleSites_(s).filter(function (x) { return toBool_(x.actif); }).map(function (site) {
      const lignes = self.lignes_(pos['SITE|' + site.site_id] || {}, prods, cats, showPrix);
      return { site_id: site.site_id, nom: site.nom, produits: lignes, valeur: showPrix ? round2_(lignes.reduce(function (t, l) { return t + l.valeur; }, 0)) : '' };
    });
    const vc = showPrix ? round2_(central.reduce(function (t, l) { return t + l.valeur; }, 0)) : '';
    return { showPrix: showPrix, date: today_(), central: central, valeur_central: vc, sites: sites,
      valeur_globale: showPrix ? round2_(vc + sites.reduce(function (t, x) { return t + x.valeur; }, 0)) : '' };
  }
};

// ─────────────── Fournisseurs ───────────────
const Fournisseurs_ = {
  save(s, p) {
    const nom = str_(p.nom);
    if (!nom) fail_('Le nom du fournisseur est obligatoire.');
    if (Db_.all('Fournisseurs').some(function (x) { return x.fournisseur_id !== p.fournisseur_id && String(x.nom).toLowerCase() === nom.toLowerCase(); })) fail_('Ce fournisseur existe déjà.');
    const rec = { nom: nom, contact: str_(p.contact), telephone: str_(p.telephone), adresse: str_(p.adresse),
      delai_paiement_j: num_(p.delai_paiement_j, 'Le délai de paiement'), actif: p.actif !== false };
    if (p.fournisseur_id) {
      if (!Db_.update('Fournisseurs', 'fournisseur_id', p.fournisseur_id, rec)) fail_('Fournisseur introuvable.');
      return p.fournisseur_id;
    }
    rec.fournisseur_id = newId_('FOU');
    Db_.insert('Fournisseurs', rec);
    audit_(s, 'CREATE', 'Fournisseurs', rec.fournisseur_id);
    return rec.fournisseur_id;
  }
};

// ─────────────── Achats et règlements ───────────────
const Achats_ = {
  visible_(s, a) {
    if (a.type_achat === 'CENTRAL') return !s.sites; // achats du Magasin Central : jamais visibles d'un intendant
    return Auth_.visibleSites_(s).some(function (x) { return x.site_id === a.site_id; });
  },
  paid_(regs, id) {
    return regs.filter(function (r) { return r.achat_id === id && r.statut === 'PAYE'; }).reduce(function (t, r) { return t + Number(r.montant); }, 0);
  },
  enrich_(s, a, regs, finance) {
    if (!finance) { delete a.statut_reglement; return a; }
    const paid = this.paid_(regs, a.achat_id), ech = regs.filter(function (r) { return r.achat_id === a.achat_id && r.statut === 'PREVU'; })
      .map(function (r) { return String(r.echeance).slice(0, 10); }).sort()[0] || '';
    a.paye = round2_(paid);
    a.reste = a.statut_reglement === 'ANNULE' ? 0 : round2_(Number(a.total) - paid);
    a.echeance = a.reste > 0 ? ech : '';
    return a;
  },

  bootstrap(s) {
    const finance = Auth_.can_(s, 'VOIR_FINANCES', 'view'), self = this, regs = finance ? Db_.all('Reglements') : [];
    const achats = Db_.all('Achats').filter(function (a) { return self.visible_(s, a); })
      .sort(function (a, b) { return String(b.date) < String(a.date) ? -1 : 1; }).slice(0, 300)
      .map(function (a) { return self.enrich_(s, a, regs, finance); });
    return {
      showFinance: finance,
      canPay: s.role === 'DAF', // seul le service financier enregistre un paiement
      achats: achats,
      fournisseurs: Db_.all('Fournisseurs'),
      produits: Db_.all('Catalogue_Produits').filter(function (p) { return toBool_(p.actif); })
        .map(function (p) { return { produit_id: p.produit_id, code: p.code, designation: p.designation, unite: p.unite, prix_reference: p.prix_reference }; }),
      sites: Auth_.visibleSites_(s).filter(function (x) { return toBool_(x.actif); }).map(function (x) { return { site_id: x.site_id, nom: x.nom, code: x.code }; })
    };
  },

  get_(s, id) {
    const a = Db_.find('Achats', function (x) { return x.achat_id === id; });
    if (!a || !this.visible_(s, a)) fail_('Achat introuvable.');
    return a;
  },

  detail(s, p) {
    const finance = Auth_.can_(s, 'VOIR_FINANCES', 'view'), a = this.get_(s, p.achat_id);
    const regs = finance ? Db_.all('Reglements').filter(function (r) { return r.achat_id === a.achat_id; }) : [];
    return {
      achat: this.enrich_(s, a, regs, finance),
      lignes: Db_.all('Achats_Lignes').filter(function (l) { return l.achat_id === a.achat_id; }),
      reglements: regs
    };
  },

  save(s, p) {
    if (!isDate_(p.date)) fail_('La date de l\'achat est invalide.');
    const type = p.type_achat;
    if (type !== 'CENTRAL' && type !== 'LOCAL') fail_('Type d\'achat invalide.');
    let siteId = '';
    if (type === 'CENTRAL') {
      if (s.sites) fail_('Les achats du Magasin Central ne sont pas accessibles à votre compte.');
    } else {
      siteId = str_(p.site_id);
      if (!siteId || !Db_.find('Sites', function (x) { return x.site_id === siteId; })) fail_('Choisissez le site concerné par cet achat local.');
      Auth_.assertSite_(s, siteId);
    }
    const four = Db_.find('Fournisseurs', function (f) { return f.fournisseur_id === p.fournisseur_id; });
    if (!four || !toBool_(four.actif)) fail_('Choisissez un fournisseur actif.');
    const numDoc = str_(p.num_document);
    if (numDoc && Db_.all('Achats').some(function (a) { return a.fournisseur_id === four.fournisseur_id && String(a.num_document) === numDoc && a.statut_reglement !== 'ANNULE'; }))
      fail_('Ce numéro de document est déjà enregistré pour ce fournisseur.');

    if (!Array.isArray(p.lignes) || !p.lignes.length) fail_('Ajoutez au moins une ligne.');
    const prods = {};
    Db_.all('Catalogue_Produits').forEach(function (x) { prods[x.produit_id] = x; });
    const lignes = p.lignes.map(function (l, i) {
      const pr = prods[l.produit_id];
      if (!pr || !toBool_(pr.actif)) fail_('Ligne ' + (i + 1) + ' : produit inconnu ou inactif.');
      const q = pos_(l.quantite, 'Ligne ' + (i + 1) + ' : la quantité');
      const pu = Number(String(l.prix_achat_reel).replace(',', '.'));
      if (isNaN(pu) || pu < 0 || l.prix_achat_reel === '') fail_('Ligne ' + (i + 1) + ' : prix d\'achat invalide.');
      return { produit_id: pr.produit_id, quantite: q, prix_achat_reel: pu, montant: round2_(q * pu) };
    });
    const total = round2_(lignes.reduce(function (t, l) { return t + l.montant; }, 0));
    if (!(total > 0)) fail_('Le total de l\'achat doit être supérieur à 0.');

    // Aucun paiement à la saisie : l'Achat et les Opérations ne gèrent aucun règlement. L'achat est enregistré « à terme »,
    // l'échéance se déduit du délai de paiement du fournisseur, et seul le DAF enregistre ensuite les règlements.
    const delai = four.delai_paiement_j !== '' && four.delai_paiement_j != null ? Number(four.delai_paiement_j) : 0;
    const id = newId_('ACH'), central = type === 'CENTRAL';
    const regs = [{ reglement_id: newId_('REG'), achat_id: id, date: p.date, montant: total, echeance: addDaysIso_(p.date, delai), statut: 'PREVU' }];

    Db_.insert('Achats', { achat_id: id, date: p.date, fournisseur_id: four.fournisseur_id, num_document: numDoc, type_achat: type, site_id: siteId,
      total: total, statut_reglement: 'A_TERME', created_by: s.user_id });
    Db_.insertMany('Achats_Lignes', lignes.map(function (l) { return Object.assign({ ligne_id: newId_('AL'), achat_id: id }, l); }));
    Db_.insertMany('Mouvements_Stock', lignes.map(function (l) {
      return { mvt_id: newId_('MVT'), date: p.date, lieu_type: central ? 'CENTRAL' : 'SITE', site_id: siteId, produit_id: l.produit_id,
        type_mvt: central ? 'ACHAT' : 'ACHAT_LOCAL', quantite: l.quantite, prix_unitaire: l.prix_achat_reel, montant: l.montant, doc_type: 'ACHAT', doc_id: id };
    }));
    Db_.insertMany('Reglements', regs);
    audit_(s, 'CREATE', 'Achats', id, { total: total, type: type, lignes: lignes.length });
    return { achat_id: id, total: total };
  },

  addReglement(s, p) {
    assertRole_(s, ['DAF'], 'Seul le service DAF peut enregistrer un paiement.');
    ensureColumns_('Reglements', ['saisi_par']);
    const a = this.get_(s, p.achat_id);
    if (a.statut_reglement === 'ANNULE') fail_('Cet achat est annulé.');
    if (!isDate_(p.date)) fail_('La date du règlement est invalide.');
    if (PAY_MODES_.indexOf(str_(p.mode_paiement)) < 0) fail_('Choisissez le mode de paiement.');
    const regs = Db_.all('Reglements'), reste = round2_(Number(a.total) - this.paid_(regs, a.achat_id)), m = round2_(pos_(p.montant, 'Le montant'));
    if (m > reste + 0.005) fail_('Le montant dépasse le reste à payer (' + reste + ').');
    Db_.insert('Reglements', { reglement_id: newId_('REG'), achat_id: a.achat_id, date: p.date, montant: m, mode_paiement: str_(p.mode_paiement), num_piece: str_(p.num_piece), statut: 'PAYE', saisi_par: s.user_id });
    const newReste = round2_(reste - m);
    Db_.update('Achats', 'achat_id', a.achat_id, { statut_reglement: statutReglement_(Number(a.total), Number(a.total) - newReste) });
    if (newReste <= 0.005) Db_.replace('Reglements', function (o) { return o.achat_id === a.achat_id && o.statut === 'PREVU'; }, []);
    audit_(s, 'PAYMENT', 'Achats', a.achat_id, { montant: m });
    return { reste: newReste };
  },

  cancel(s, p) {
    const a = this.get_(s, p.achat_id);
    if (a.statut_reglement === 'ANNULE') fail_('Cet achat est déjà annulé.');
    const central = a.type_achat === 'CENTRAL';
    Db_.insertMany('Mouvements_Stock', Db_.all('Achats_Lignes').filter(function (l) { return l.achat_id === a.achat_id; }).map(function (l) {
      return { mvt_id: newId_('MVT'), date: p.date && isDate_(p.date) ? p.date : a.date, lieu_type: central ? 'CENTRAL' : 'SITE', site_id: a.site_id, produit_id: l.produit_id,
        type_mvt: 'ANNULATION_ACHAT', quantite: -Number(l.quantite), prix_unitaire: l.prix_achat_reel, montant: -Number(l.montant), doc_type: 'ACHAT', doc_id: a.achat_id };
    }));
    Db_.all('Reglements').filter(function (r) { return r.achat_id === a.achat_id; })
      .forEach(function (r) { Db_.update('Reglements', 'reglement_id', r.reglement_id, { statut: 'ANNULE' }); });
    Db_.update('Achats', 'achat_id', a.achat_id, { statut_reglement: 'ANNULE' });
    audit_(s, 'CANCEL', 'Achats', a.achat_id, { motif: str_(p.motif) });
    return true;
  }
};
