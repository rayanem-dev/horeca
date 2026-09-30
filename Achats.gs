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
// Colonnes ajoutées après coup (seuils d'alerte, nom en arabe) et unités des fiches d'inventaire : créées au premier usage si migrateV9 n'a pas été lancée
const CAT_VERIFIE_ = {};
function ensureCatalogue_() {
  if (CAT_VERIFIE_.ok) return;
  ensureColumns_('Catalogue_Produits', ['seuil_alerte', 'qte_reappro', 'designation_ar']);
  const codes = {}; Db_.all('Unites').forEach(function (u) { codes[u.code] = true; });
  UNITES_.forEach(function (u) { if (!codes[u[0]]) Db_.insert('Unites', { code: u[0], libelle: u[1] }); });
  CAT_VERIFIE_.ok = true;
}
// Import et export Excel du catalogue (mise à jour rapide des prix) : Cellule Opération, DAF et Gérant. Les autres exportent en PDF.
const CAT_EXCEL_ROLES_ = ['OPERATIONS', 'DAF', 'ADMIN'];
function catNorm_(v) { return String(v == null ? '' : v).normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase().replace(/[^a-z0-9]+/g, ' ').trim(); }

const Catalogue_ = {
  list(s) {
    ensureCatalogue_();
    const showPrix = Auth_.can_(s, 'VOIR_PRIX_ACHAT', 'view');
    const produits = Db_.all('Catalogue_Produits').map(function (p) { if (!showPrix) p.prix_reference = ''; return p; });
    return {
      showPrix: showPrix,
      produits: produits,
      categories: Db_.all('Categories').filter(function (c) { return toBool_(c.actif); }).sort(function (a, b) { return a.ordre - b.ordre; }),
      unites: Db_.all('Unites'),
      canExcel: CAT_EXCEL_ROLES_.indexOf(s.role) >= 0
    };
  },
  save(s, p) {
    ensureCatalogue_();
    const des = str_(p.designation);
    if (!des) fail_('La désignation est obligatoire.');
    const cat = Db_.find('Categories', function (c) { return c.categorie_id === p.categorie_id; });
    if (!cat) fail_('Catégorie invalide.');
    if (!Db_.find('Unites', function (u) { return u.code === p.unite; })) fail_('Unité invalide.');
    const all = Db_.all('Catalogue_Produits');
    if (all.some(function (x) { return x.produit_id !== p.produit_id && x.categorie_id === cat.categorie_id && String(x.designation).toLowerCase() === des.toLowerCase(); }))
      fail_('Ce produit existe déjà dans cette catégorie.');
    const rec = { designation: des, designation_ar: str_(p.designation_ar), categorie_id: cat.categorie_id, sous_categorie: str_(p.sous_categorie), conservation: str_(p.conservation),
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
  },

  // Import Excel : met à jour les produits existants (code, sinon désignation) et crée les nouveaux si p.creer.
  // Une cellule vide laisse la valeur actuelle inchangée. p.apply = false : simple aperçu des changements, rien n'est écrit.
  import(s, p) {
    assertRole_(s, CAT_EXCEL_ROLES_, 'L\'import Excel du catalogue est réservé à la Cellule Opération, au DAF et au Gérant.');
    ensureCatalogue_();
    const lignes = Array.isArray(p.rows) ? p.rows : [];
    if (!lignes.length) fail_('Le fichier ne contient aucune ligne à importer.');
    if (lignes.length > 1500) fail_('Fichier trop volumineux : 1 500 lignes au maximum par import.');
    const cats = Db_.all('Categories'), unites = Db_.all('Unites'), showPrix = Auth_.can_(s, 'VOIR_PRIX_ACHAT', 'view'), creer = !!p.creer;
    // Famille : identifiant, code ou libellé exact ; à défaut un libellé qui commence par la saisie (ou l'inverse) s'il n'y en a qu'un (« Produits dépensables » → « Produits dépensables & entretien »)
    const findCat = function (v) {
      const n = catNorm_(v); if (!n) return null;
      const ex = cats.find(function (c) { return catNorm_(c.categorie_id) === n || catNorm_(c.code) === n || catNorm_(c.libelle) === n; });
      if (ex) return ex;
      const pr = cats.filter(function (c) { const l = catNorm_(c.libelle); return l.indexOf(n) === 0 || (l && n.indexOf(l) === 0); });
      return pr.length === 1 ? pr[0] : null;
    };
    const famillesTxt = function () { return cats.map(function (c) { return c.libelle; }).join(' / '); };
    // Abréviations courantes acceptées : GR → G, LT → L, PCE/PIECE → U, BOITE → BTE…
    const ALIAS_UNITE = { gr: 'g', grs: 'g', gramme: 'g', kgs: 'kg', kilo: 'kg', lt: 'l', ltr: 'l', litres: 'l', pce: 'u', pc: 'u', piece: 'u', pieces: 'u', unites: 'u', boite: 'bte', boites: 'bte', paq: 'pqt', paquets: 'pqt', ctn: 'crt', cartons: 'crt' };
    const findUnite = function (v) { let n = catNorm_(v); n = ALIAS_UNITE[n] || n; return unites.find(function (u) { return catNorm_(u.code) === n || catNorm_(u.libelle) === n; }); };
    const nombre = function (v, label) {
      if (v === '' || v == null) return '';
      const n = Number(String(v).replace(/\s/g, '').replace(',', '.'));
      if (isNaN(n) || n < 0) throw new Error(label + ' invalide (« ' + v + ' »)');
      return n;
    };
    const oui = function (v) { const n = catNorm_(v); if (['oui', 'true', '1', 'actif', 'vrai', 'yes'].indexOf(n) >= 0) return true; if (['non', 'false', '0', 'inactif', 'faux', 'no'].indexOf(n) >= 0) return false; throw new Error('Actif invalide (« ' + v + ' »)'); };
    const tous = Db_.all('Catalogue_Produits'), parCode = {}, parNom = {};
    tous.forEach(function (x) { parCode[catNorm_(x.code)] = x; (parNom[catNorm_(x.designation)] = parNom[catNorm_(x.designation)] || []).push(x); });
    const seq = {}; cats.forEach(function (c) { seq[c.categorie_id] = nextSeq_(tous.filter(function (x) { return x.categorie_id === c.categorie_id; }), 'code', c.code + '-') - 1; });
    let idSeq = nextSeq_(tous, 'produit_id', 'PRD-') - 1;
    // Codes déjà donnés dans le fichier : un code généré pour un produit sans code ne doit jamais les reprendre
    const reserves = {}; lignes.forEach(function (l) { if (str_(l.code)) reserves[catNorm_(str_(l.code))] = true; });
    const codeLibre = function (c) { let n = (seq[c.categorie_id] || 0) + 1, cd = c.code + '-' + pad_(n, 3); while (parCode[catNorm_(cd)] || reserves[catNorm_(cd)]) { n++; cd = c.code + '-' + pad_(n, 3); } seq[c.categorie_id] = n - 1; return cd; };
    const sortie = [], out = [], vus = {}; let modifies = 0, nouveaux = 0, inchanges = 0, erreurs = 0, ignores = 0;
    const CH = [['designation_ar', 'Désignation (arabe)'], ['sous_categorie', 'Sous-famille'], ['conservation', 'Conservation'], ['conditionnement', 'Conditionnement'], ['grammage_ref_g', 'Grammage (g)'],
      ['prix_reference', 'Prix de référence'], ['seuil_alerte', 'Seuil d\'alerte'], ['qte_reappro', 'Qté de réappro']];
    lignes.forEach(function (l, i) {
      const num = l._ligne || i + 2, res = { ligne: num, statut: '', code: '', designation: '', changes: [], erreur: '' };
      const g = function (k) { return str_(l[k]); };
      if (!g('code') && !g('designation')) return; // ligne vide
      try {
        let x = null;
        let codeDonne = '';
        if (g('code')) {
          x = parCode[catNorm_(g('code'))];
          // Code absent de la base : on cherche le produit par son nom, sinon c'est un nouveau produit qui garde le code du fichier
          if (!x) { if (!g('designation')) throw new Error('Code inconnu : ' + g('code') + ' (et pas de désignation pour le créer)'); codeDonne = g('code'); }
        }
        if (!x) {
          const fam = g('categorie') ? findCat(g('categorie')) : null; if (g('categorie') && !fam) throw new Error('Famille inconnue : ' + g('categorie') + ' (familles existantes : ' + famillesTxt() + ')');
          const cand = (parNom[catNorm_(g('designation'))] || []).filter(function (c) { return !fam || c.categorie_id === fam.categorie_id; });
          if (cand.length > 1) throw new Error('Plusieurs produits portent ce nom : indiquez le code ou la famille.');
          x = cand[0] || null;
        }
        if (x) {
          if (!tous.some(function (t) { return t.produit_id === x.produit_id; })) throw new Error('Ce produit est déjà créé plus haut dans le fichier.');
          if (vus[x.produit_id]) throw new Error('Ce produit figure déjà à la ligne ' + vus[x.produit_id] + '.');
          vus[x.produit_id] = num;
          res.code = x.code; res.designation = x.designation;
          const nx = Object.assign({}, x), ch = [];
          const set = function (k, label, v) { if (String(x[k] == null ? '' : x[k]) !== String(v)) { ch.push({ champ: label, avant: x[k] == null ? '' : x[k], apres: v }); nx[k] = v; } };
          if (g('designation') && g('designation') !== String(x.designation)) {
            if (Db_.all('Catalogue_Produits').some(function (y) { return y.produit_id !== x.produit_id && y.categorie_id === x.categorie_id && catNorm_(y.designation) === catNorm_(g('designation')); })) throw new Error('Ce nom existe déjà dans la famille.');
            set('designation', 'Désignation', g('designation'));
          }
          if (g('categorie')) { const c = findCat(g('categorie')); if (!c) throw new Error('Famille inconnue : ' + g('categorie') + ' (familles existantes : ' + famillesTxt() + ')'); if (c.categorie_id !== x.categorie_id) set('categorie_id', 'Famille', c.categorie_id); } // le code du produit est conservé
          if (g('unite')) { const u = findUnite(g('unite')); if (!u) throw new Error('Unité inconnue : ' + g('unite') + ' (unités existantes : ' + unites.map(function (u) { return u.code; }).join(', ') + ')'); set('unite', 'Unité', u.code); }
          ['designation_ar', 'sous_categorie', 'conservation', 'conditionnement'].forEach(function (k) { if (g(k)) set(k, CH.find(function (c) { return c[0] === k; })[1], g(k)); });
          [['grammage_ref_g', 'Grammage (g)'], ['seuil_alerte', 'Seuil d\'alerte'], ['qte_reappro', 'Qté de réappro']].forEach(function (c) { const v = nombre(l[c[0]], c[1]); if (v !== '') set(c[0], c[1], v); });
          if (g('prix_reference') !== '') { if (!showPrix) throw new Error('Vous n\'avez pas le droit de modifier les prix.'); const v = nombre(l.prix_reference, 'Prix de référence'); if (v !== '') set('prix_reference', 'Prix de référence', v); }
          if (g('actif')) set('actif', 'Actif', oui(g('actif')));
          res.changes = ch;
          if (ch.length) { res.statut = 'MODIF'; modifies++; out.push(nx); } else { res.statut = 'INCHANGE'; inchanges++; }
        } else {
          if (!g('designation')) throw new Error('Désignation manquante.');
          const c = findCat(g('categorie')); if (!c) throw new Error(g('categorie') ? 'Famille inconnue : ' + g('categorie') + ' (familles existantes : ' + famillesTxt() + ')' : 'Famille obligatoire pour créer un produit.');
          const u = g('unite') ? findUnite(g('unite')) : findUnite('U'); if (!u) throw new Error('Unité inconnue : ' + g('unite') + ' (unités existantes : ' + unites.map(function (u) { return u.code; }).join(', ') + ')');
          res.designation = g('designation');
          const nv = { produit_id: 'PRD-' + pad_(idSeq + 1, 4), code: codeDonne || codeLibre(c), designation: g('designation'), designation_ar: g('designation_ar'), categorie_id: c.categorie_id,
            sous_categorie: g('sous_categorie'), conservation: g('conservation'), unite: u.code, conditionnement: g('conditionnement'), grammage_ref_g: nombre(l.grammage_ref_g, 'Grammage (g)'),
            prix_reference: showPrix ? nombre(l.prix_reference, 'Prix de référence') : '', actif: g('actif') ? oui(g('actif')) : true, seuil_alerte: nombre(l.seuil_alerte, 'Seuil d\'alerte'), qte_reappro: nombre(l.qte_reappro, 'Qté de réappro') };
          if (!creer) { res.statut = 'NOUVEAU_IGNORE'; res.code = ''; ignores++; }
          else { idSeq++; if (!codeDonne) seq[c.categorie_id] = (seq[c.categorie_id] || 0) + 1; parCode[catNorm_(nv.code)] = nv; res.statut = 'NOUVEAU'; res.code = nv.code; nouveaux++; out.push(nv); parNom[catNorm_(nv.designation)] = [nv]; }
        }
      } catch (e) { res.statut = 'ERREUR'; res.erreur = e.message; erreurs++; }
      sortie.push(res);
    });
    if (p.apply) {
      if (erreurs) fail_(erreurs + ' ligne(s) en erreur : corrigez le fichier ou retirez ces lignes avant d\'appliquer.');
      const maj = {}; out.forEach(function (o) { maj[o.produit_id] = o; });
      const nouveauxObjs = out.filter(function (o) { return !tous.some(function (t) { return t.produit_id === o.produit_id; }); });
      const modifsObjs = tous.map(function (t) { return maj[t.produit_id] || t; });
      Db_.replace('Catalogue_Produits', function () { return true; }, modifsObjs.concat(nouveauxObjs));
      audit_(s, 'IMPORT', 'Catalogue_Produits', '', { modifies: modifies, nouveaux: nouveaux });
    }
    return { applique: !!p.apply, resume: { modifies: modifies, nouveaux: nouveaux, inchanges: inchanges, erreurs: erreurs, nouveaux_ignores: ignores }, lignes: sortie.filter(function (x) { return x.statut !== 'INCHANGE'; }).slice(0, 600) };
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
    return { showPrix: showPrix, peutGlobal: !s.sites, produits: produits, alertes: produits.filter(function (p) { return p.etat === 'RUPTURE' || p.etat === 'SOUS_SEUIL'; }).length,
      valeur_totale: showPrix ? round2_(produits.reduce(function (t, p) { return t + p.valeur; }, 0)) : '' };
  },
  // Stock global réel = Magasin Central + chaque site actif, produit par produit (siège uniquement : les comptes de site ne voient que leur stock)
  global(s) {
    if (s.sites) fail_('La vue globale du stock est réservée au siège.');
    const showPrix = Auth_.can_(s, 'VOIR_PRIX_ACHAT', 'view'), pos = Stock_.positions(), self = this, prods = Db_.all('Catalogue_Produits');
    const cats = {}; Db_.all('Categories').forEach(function (c) { cats[c.categorie_id] = c.libelle; });
    const sites = Auth_.visibleSites_(s).filter(function (x) { return toBool_(x.actif); });
    const lieux = [{ cle: 'CENTRAL|', nom: 'Magasin Central' }].concat(sites.map(function (x) { return { cle: 'SITE|' + x.site_id, nom: x.nom }; }));
    const par = lieux.map(function (l) { const m = {}; self.lignes_(pos[l.cle] || {}, prods, cats, showPrix).forEach(function (r) { m[r.produit_id] = r; }); return m; });
    const produits = prods.filter(function (p) { return toBool_(p.actif); }).map(function (p) {
      const qtes = par.map(function (m) { return m[p.produit_id] ? m[p.produit_id].quantite : 0; });
      const total = round2_(qtes.reduce(function (t, q) { return t + q; }, 0));
      const valeur = showPrix ? round2_(par.reduce(function (t, m) { return t + (m[p.produit_id] ? m[p.produit_id].valeur : 0); }, 0)) : '';
      const seuil = p.seuil_alerte === '' || p.seuil_alerte == null ? '' : Number(p.seuil_alerte);
      return { produit_id: p.produit_id, code: p.code, designation: p.designation, categorie: cats[p.categorie_id] || p.categorie_id, unite: p.unite,
        quantites: qtes, total: total, seuil_alerte: seuil, etat: self.etat_(qtes[0], seuil), valeur: valeur };
    }).filter(function (l) { return l.quantites.some(function (q) { return Math.abs(q) > 0.001; }) || Number(l.seuil_alerte) > 0; }).sort(function (a, b) { return a.code < b.code ? -1 : 1; });
    const valeurs = par.map(function (m) { return showPrix ? round2_(Object.keys(m).reduce(function (t, k) { return t + m[k].valeur; }, 0)) : ''; });
    return { showPrix: showPrix, date: today_(), lieux: lieux.map(function (l, i) { return { nom: l.nom, valeur: valeurs[i] }; }), produits: produits,
      valeur_globale: showPrix ? round2_(valeurs.reduce(function (t, v) { return t + v; }, 0)) : '' };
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
