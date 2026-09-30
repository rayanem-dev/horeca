/**
 * Menus.gs — Recettes (fiches techniques), menus du jour et bons de sortie de stock.
 *
 * Une RECETTE liste les ingrédients d'un plat pour une base de personnes (100 par défaut, modifiable par recette) ;
 * la quantité par personne est quantité ÷ base. Un MENU est le choix des plats d'un repas (site, date, repas) pour un nombre de personnes ;
 * il produit un BON DE SORTIE (quantités théoriques = recettes × personnes) :
 *   BROUILLON → SIGNE (le chef signe numériquement le besoin ; le PDF se signe aussi sur papier) → SORTI (l'intendant/magasinier valide : le stock est déduit).
 * Toute quantité qui dépasse la quantité théorique de plus que le seuil (paramètre « seuil_ecart_sortie_pct », 5 % par défaut) exige un motif.
 * Droits : module RECETTES (bibliothèque de plats), module MENUS (créer un menu, signer), module PORTAIL_SORTIES en modification (valider la sortie).
 */

const RECETTE_CATEGORIES_ = ['Entrée', 'Plat', 'Accompagnement', 'Dessert', 'Petit-déjeuner', 'Boisson', 'Autre'];
function seuilEcart_() { const v = Number(param_('seuil_ecart_sortie_pct', 5)); return isNaN(v) || v < 0 ? 5 : v; }
function r3_(n) { return Math.round(Number(n) * 1000) / 1000; }

// Coût unitaire d'un produit : coût moyen du site, sinon du Magasin Central, sinon prix de référence du catalogue
function puProduit_(pos, siteId, produit) {
  const at = function (k) { const x = (pos[k] || {})[produit.produit_id]; return x && x.pu != null ? Number(x.pu) : null; };
  const v = siteId ? at('SITE|' + siteId) : null;
  if (v != null) return v;
  const c = at('CENTRAL|');
  return c != null ? c : Number(produit.prix_reference || 0);
}

const Recettes_ = {
  lignes_(id) { return Db_.all('Recettes_Lignes').filter(function (l) { return l.recette_id === id; }); },

  bootstrap(s) {
    ensureAttSheets_();
    const prods = {}; Db_.all('Catalogue_Produits').forEach(function (p) { prods[p.produit_id] = p; });
    const pos = Stock_.positions(), showPrix = Auth_.can_(s, 'VOIR_PRIX_ACHAT', 'view'), all = Db_.all('Recettes_Lignes');
    const recettes = Db_.all('Recettes').map(function (r) {
      const base = Number(r.base_personnes) || 100;
      const lignes = all.filter(function (l) { return l.recette_id === r.recette_id; }).map(function (l) {
        const pr = prods[l.produit_id] || {};
        return { produit_id: l.produit_id, designation: pr.designation || l.produit_id, unite: pr.unite || '', quantite: Number(l.quantite), par_personne: r3_(Number(l.quantite) / base),
          cout: showPrix ? r3_(Number(l.quantite) / base * puProduit_(pos, '', pr)) : null };
      });
      return { recette_id: r.recette_id, nom: r.nom, nom_ar: r.nom_ar, categorie: r.categorie, base_personnes: base, actif: toBool_(r.actif), note: r.note, lignes: lignes,
        cout_personne: showPrix ? r3_(lignes.reduce(function (t, l) { return t + l.cout; }, 0)) : null };
    }).sort(function (a, b) { return String(a.nom) < String(b.nom) ? -1 : 1; });
    return { recettes: recettes, categories: RECETTE_CATEGORIES_, showPrix: showPrix, canEdit: Auth_.can_(s, 'RECETTES', 'edit'),
      produits: Object.keys(prods).map(function (k) { return prods[k]; }).filter(function (p) { return toBool_(p.actif); })
        .map(function (p) { return { produit_id: p.produit_id, code: p.code, designation: p.designation, unite: p.unite }; }) };
  },

  save(s, p) {
    ensureAttSheets_();
    const nom = str_(p.nom); if (!nom) fail_('Le nom du plat est obligatoire.');
    const base = Number(p.base_personnes); if (!(base > 0)) fail_('La base de personnes doit être supérieure à 0.');
    if (Db_.all('Recettes').some(function (r) { return String(r.nom).toLowerCase() === nom.toLowerCase() && r.recette_id !== p.recette_id; })) fail_('Un plat porte déjà ce nom.');
    const prods = {}; Db_.all('Catalogue_Produits').forEach(function (x) { prods[x.produit_id] = x; });
    const vus = {};
    const lignes = (p.lignes || []).filter(function (l) { return l.produit_id; }).map(function (l, i) {
      if (!prods[l.produit_id] || !toBool_(prods[l.produit_id].actif)) fail_('Ligne ' + (i + 1) + ' : produit invalide.');
      if (vus[l.produit_id]) fail_('« ' + prods[l.produit_id].designation + ' » figure deux fois : regroupez les quantités.');
      vus[l.produit_id] = true;
      const q = Number(String(l.quantite).replace(',', '.'));
      if (!(q > 0)) fail_('Ligne ' + (i + 1) + ' : la quantité doit être supérieure à 0.');
      return { produit_id: l.produit_id, quantite: r3_(q) };
    });
    if (!lignes.length) fail_('Ajoutez au moins un ingrédient.');
    const categorie = RECETTE_CATEGORIES_.indexOf(p.categorie) >= 0 ? p.categorie : 'Plat';
    const rec = { nom: nom, nom_ar: str_(p.nom_ar), categorie: categorie, base_personnes: base, actif: p.actif !== false, note: str_(p.note), updated_at: now_() };
    let id = p.recette_id;
    if (id) { if (!Db_.update('Recettes', 'recette_id', id, rec)) fail_('Plat introuvable.'); }
    else { id = newId_('REC'); Db_.insert('Recettes', Object.assign({ recette_id: id, created_by: s.user_id }, rec)); }
    Db_.replace('Recettes_Lignes', function (o) { return o.recette_id === id; }, lignes.map(function (l) { return { ligne_id: newId_('RCL'), recette_id: id, produit_id: l.produit_id, quantite: l.quantite }; }));
    audit_(s, id === p.recette_id ? 'UPDATE' : 'CREATE', 'Recettes', id, { nom: nom });
    return id;
  },

  // Un plat déjà utilisé dans un menu n'est jamais effacé : il est désactivé (il n'apparaît plus dans les choix)
  remove(s, p) {
    ensureAttSheets_();
    const r = Db_.find('Recettes', function (x) { return x.recette_id === p.recette_id; });
    if (!r) fail_('Plat introuvable.');
    const utilise = Db_.all('Menus_Plats').some(function (m) { return m.recette_id === r.recette_id; });
    if (utilise) { Db_.update('Recettes', 'recette_id', r.recette_id, { actif: false, updated_at: now_() }); audit_(s, 'DISABLE', 'Recettes', r.recette_id); return 'desactive'; }
    Db_.replace('Recettes_Lignes', function (o) { return o.recette_id === r.recette_id; }, []);
    Db_.replace('Recettes', function (o) { return o.recette_id === r.recette_id; }, []);
    audit_(s, 'DELETE', 'Recettes', r.recette_id);
    return 'supprime';
  }
};

const Menus_ = {
  // Quantités théoriques par produit pour ces plats et ce nombre de personnes
  theorique_(platIds, personnes) {
    const out = {}, recettes = {}; Db_.all('Recettes').forEach(function (r) { recettes[r.recette_id] = r; });
    const lignes = Db_.all('Recettes_Lignes');
    platIds.forEach(function (pid) {
      const r = recettes[pid]; if (!r) return;
      const base = Number(r.base_personnes) || 100;
      lignes.forEach(function (l) { if (l.recette_id === pid) out[l.produit_id] = (out[l.produit_id] || 0) + Number(l.quantite) / base * personnes; });
    });
    Object.keys(out).forEach(function (k) { out[k] = r3_(out[k]); });
    return out;
  },
  menu_(id) { const m = Db_.find('Menus', function (x) { return x.menu_id === id; }); if (!m) fail_('Menu introuvable.'); return m; },
  assertSite_(s, siteId) { if (!Db_.find('Sites', function (x) { return x.site_id === siteId; })) fail_('Site invalide.'); Auth_.assertSite_(s, siteId); },
  // Un dépassement de plus de « seuil % » de la quantité théorique exige un motif (théorique 0 : toute quantité exige un motif)
  motifRequis_(theo, qte) { const seuil = seuilEcart_(); return qte > 0.0005 && qte > theo * (1 + seuil / 100) + 0.0005; },
  verifierMotifs_(lignes, champ, prods, quand) {
    const self = this, seuil = seuilEcart_();
    lignes.forEach(function (l) {
      if (self.motifRequis_(Number(l.qte_theorique), Number(l[champ])) && !str_(l.motif)) {
        const pr = prods[l.produit_id] || {};
        fail_('« ' + (pr.designation || l.produit_id) + ' » dépasse la recette de plus de ' + seuil + ' % : indiquez le motif ' + quand + '.');
      }
    });
  },

  // Population préparée par repas (somme des clients du site) pour proposer le nombre de personnes
  prepares_(siteId, date) {
    const par = {}, contrat = {};
    Db_.all('Effectifs_Contrat').forEach(function (c) { if (c.site_id === siteId) contrat[c.repas_type] = (contrat[c.repas_type] || 0) + Number(c.effectif || 0); });
    Db_.all('Effectifs_Journaliers').forEach(function (e) {
      if (e.site_id !== siteId || String(e.date).slice(0, 10) !== date) return;
      const v = e.prepares !== '' && e.prepares != null ? Number(e.prepares) : (e.prevus !== '' && e.prevus != null ? Number(e.prevus) : null);
      if (v != null) par[e.repas_type] = (par[e.repas_type] || 0) + v;
    });
    Object.keys(contrat).forEach(function (k) { if (par[k] == null) par[k] = contrat[k]; });
    return par;
  },

  day(s, p) {
    ensureAttSheets_();
    const siteId = pickSite_(s, p), date = pickDate_(p), site = Db_.find('Sites', function (x) { return x.site_id === siteId; });
    const prods = {}; Db_.all('Catalogue_Produits').forEach(function (x) { prods[x.produit_id] = x; });
    const pos = Stock_.positions(), showPrix = Auth_.can_(s, 'VOIR_PRIX_ACHAT', 'view') || Auth_.can_(s, 'VOIR_FINANCES', 'view') || Auth_.can_(s, 'MENUS', 'edit');
    const recettes = {}; Db_.all('Recettes').forEach(function (r) { recettes[r.recette_id] = r; });
    const users = Db_.all('Users'), plats = Db_.all('Menus_Plats'), lignes = Db_.all('Menus_Lignes'), bal = Stock_.balance('SITE', siteId);
    const menus = Db_.all('Menus').filter(function (m) { return m.site_id === siteId && String(m.date).slice(0, 10) === date; }).map(function (m) {
      const ls = lignes.filter(function (l) { return l.menu_id === m.menu_id; }).map(function (l) {
        const pr = prods[l.produit_id] || {}, pu = m.statut === 'SORTI' && l.pu !== '' ? Number(l.pu) : puProduit_(pos, siteId, pr);
        const qte = m.statut === 'SORTI' ? Number(l.qte_sortie) : Number(l.qte_demandee);
        return { produit_id: l.produit_id, designation: pr.designation || l.produit_id, unite: pr.unite || '', qte_theorique: Number(l.qte_theorique), qte_demandee: Number(l.qte_demandee),
          qte_sortie: l.qte_sortie === '' ? '' : Number(l.qte_sortie), motif: l.motif, stock: r3_(bal[l.produit_id] || 0), pu: showPrix ? r3_(pu) : '', montant: showPrix ? r3_(qte * pu) : '' };
      });
      const total = ls.reduce(function (t, l) { return t + (Number(l.montant) || 0); }, 0), n = Number(m.personnes) || 0;
      return { menu_id: m.menu_id, numero: m.numero, repas_type: m.repas_type, personnes: n, statut: m.statut, cree_par_nom: userName_(users, m.cree_par), signe_par_nom: userName_(users, m.signe_par),
        date_signature: m.date_signature, signe_nom: m.signe_nom || userName_(users, m.signe_par), signe_poste: m.signe_poste || '', sorti_nom: m.sorti_nom || userName_(users, m.sorti_par), sorti_poste: m.sorti_poste || '', sorti_par_nom: userName_(users, m.sorti_par), date_sortie: m.date_sortie,
        plat_ids: plats.filter(function (x) { return x.menu_id === m.menu_id; }).map(function (x) { return x.recette_id; }), lignes: ls,
        cout_total: showPrix ? r3_(total) : null, cout_personne: showPrix && n > 0 ? r3_(total / n) : null };
    });
    const actifs = Db_.all('Recettes').filter(function (r) { return toBool_(r.actif); }).map(function (r) { return { recette_id: r.recette_id, nom: r.nom, nom_ar: r.nom_ar, categorie: r.categorie, base_personnes: Number(r.base_personnes) || 100 }; })
      .sort(function (a, b) { return String(a.nom) < String(b.nom) ? -1 : 1; });
    const coutJour = menus.reduce(function (t, m) { return t + (m.cout_personne || 0); }, 0);
    return { site_id: siteId, site_nom: site.nom, client_nom: Clients_.label_(siteId), sites: siteList_(s), date: date,
      repas: Db_.all('Types_Repas').filter(function (x) { return toBool_(x.actif); }).sort(function (a, b) { return a.ordre - b.ordre; }).map(function (r) { return { code: r.code, libelle: r.libelle }; }),
      produits: Object.keys(prods).map(function (k) { return prods[k]; }).filter(function (x) { return toBool_(x.actif); }).map(function (x) { return { produit_id: x.produit_id, code: x.code, designation: x.designation, unite: x.unite }; }),
      recettes: actifs, categories: RECETTE_CATEGORIES_, prepares: this.prepares_(siteId, date), menus: menus, showPrix: showPrix, seuil_ecart: seuilEcart_(),
      cout_jour_personne: showPrix ? r3_(coutJour) : null, objectif_prj: objectifSite_(site),
      sceaux: ESign_.tous('menu'), signataires: Signataires_.liste(s, siteId), canEdit: Auth_.can_(s, 'MENUS', 'edit'), canSortir: Auth_.can_(s, 'PORTAIL_SORTIES', 'edit') };
  },

  // Planning de la semaine (lundi à dimanche) d'un site : pour chaque jour et chaque repas, le menu prévu et l'effectif attendu
  semaine(s, p) {
    ensureAttSheets_();
    const siteId = pickSite_(s, p), lundi = lundiDe_(pickDate_(p)), fin = addDaysStr_(lundi, 6);
    const recettes = {}; Db_.all('Recettes').forEach(function (r) { recettes[r.recette_id] = r.nom; });
    const platsDe = {}; Db_.all('Menus_Plats').forEach(function (x) { (platsDe[x.menu_id] = platsDe[x.menu_id] || []).push(recettes[x.recette_id] || 'Plat désactivé'); });
    const menus = {}; Db_.all('Menus').forEach(function (m) { const d = String(m.date).slice(0, 10); if (m.site_id === siteId && d >= lundi && d <= fin) menus[d + '|' + m.repas_type] = m; });
    const repas = Db_.all('Types_Repas').filter(function (x) { return toBool_(x.actif); }).sort(function (a, b) { return a.ordre - b.ordre; }), self = this, jours = [], utiles = {};
    for (let d = lundi; d <= fin; d = addDaysStr_(d, 1)) {
      const pre = self.prepares_(siteId, d);
      jours.push({ date: d, repas: repas.map(function (r) {
        const m = menus[d + '|' + r.code]; if (m || pre[r.code]) utiles[r.code] = true;
        return { code: r.code, effectif: pre[r.code] || 0, menu: m ? { menu_id: m.menu_id, statut: m.statut, personnes: Number(m.personnes), numero: m.numero, plats: platsDe[m.menu_id] || [] } : null };
      }) });
    }
    const liste = Object.keys(menus).map(function (k) { return menus[k]; });
    return { site_id: siteId, site_nom: (Db_.find('Sites', function (x) { return x.site_id === siteId; }) || {}).nom, sites: siteList_(s), lundi: lundi, fin: fin,
      repas: repas.filter(function (r) { return utiles[r.code]; }).map(function (r) { return { code: r.code, libelle: r.libelle }; }), jours: jours,
      resume: { menus: liste.length, brouillons: liste.filter(function (m) { return m.statut === 'BROUILLON'; }).length, signes: liste.filter(function (m) { return m.statut === 'SIGNE'; }).length, sortis: liste.filter(function (m) { return m.statut === 'SORTI'; }).length },
      canEdit: Auth_.can_(s, 'MENUS', 'edit') };
  },

  // Recopie le planning d'une semaine sur une autre (menus au brouillon ; les repas qui ont déjà un menu sont laissés tels quels)
  copierSemaine(s, p) {
    ensureAttSheets_();
    const siteId = str_(p.site_id); this.assertSite_(s, siteId);
    if (!isDate_(p.from) || !isDate_(p.to)) fail_('Dates invalides.');
    const src = lundiDe_(p.from), dst = lundiDe_(p.to); if (src === dst) fail_('La semaine source et la semaine cible sont identiques.');
    const decal = Math.round((new Date(dst + 'T12:00:00') - new Date(src + 'T12:00:00')) / 86400000);
    const sourceMenus = Db_.all('Menus').filter(function (m) { const d = String(m.date).slice(0, 10); return m.site_id === siteId && d >= src && d <= addDaysStr_(src, 6); });
    if (!sourceMenus.length) fail_('La semaine source ne contient aucun menu.');
    const platsDe = {}; Db_.all('Menus_Plats').forEach(function (x) { (platsDe[x.menu_id] = platsDe[x.menu_id] || []).push(x.recette_id); });
    const actifs = {}; Db_.all('Recettes').forEach(function (r) { if (toBool_(r.actif)) actifs[r.recette_id] = true; });
    let crees = 0, ignores = 0;
    sourceMenus.forEach(function (m) {
      const cible = addDaysStr_(String(m.date).slice(0, 10), decal), plats = (platsDe[m.menu_id] || []).filter(function (id) { return actifs[id]; });
      const existe = Db_.find('Menus', function (x) { return x.site_id === siteId && String(x.date).slice(0, 10) === cible && x.repas_type === m.repas_type; });
      if (existe || !plats.length) { ignores++; return; }
      const eff = Menus_.prepares_(siteId, cible)[m.repas_type] || Number(m.personnes);
      Menus_.save(s, { site_id: siteId, date: cible, repas_type: m.repas_type, personnes: eff, plat_ids: plats }); crees++;
    });
    audit_(s, 'COPY', 'Menus', '', { site: siteId, de: src, vers: dst, crees: crees });
    return { crees: crees, ignores: ignores };
  },

  // Crée ou met à jour le menu d'un repas. Sans p.lignes, le bon est recalculé depuis les recettes ; avec p.lignes, les quantités demandées sont celles saisies.
  save(s, p) {
    ensureAttSheets_();
    const siteId = str_(p.site_id), date = str_(p.date), repas = str_(p.repas_type);
    this.assertSite_(s, siteId);
    if (!isDate_(date)) fail_('Date invalide.');
    if (!Db_.find('Types_Repas', function (x) { return x.code === repas && toBool_(x.actif); })) fail_('Repas invalide.');
    const personnes = Math.round(Number(p.personnes)); if (!(personnes > 0)) fail_('Indiquez le nombre de personnes.');
    const platIds = (p.plat_ids || []).filter(function (id, i, a) { return a.indexOf(id) === i; });
    const recettes = {}; Db_.all('Recettes').forEach(function (r) { recettes[r.recette_id] = r; });
    platIds.forEach(function (id) { if (!recettes[id] || !toBool_(recettes[id].actif)) fail_('Un des plats choisis n\'existe plus ou est désactivé.'); });
    let m = p.menu_id ? this.menu_(p.menu_id) : Db_.find('Menus', function (x) { return x.site_id === siteId && String(x.date).slice(0, 10) === date && x.repas_type === repas; });
    if (m && m.statut !== 'BROUILLON') fail_('Ce menu est déjà ' + (m.statut === 'SIGNE' ? 'signé : rouvrez-le pour le modifier.' : 'sorti du stock.'));
    if (!platIds.length && !(p.lignes || []).length) fail_('Choisissez au moins un plat.');
    const theo = this.theorique_(platIds, personnes), prods = {}; Db_.all('Catalogue_Produits').forEach(function (x) { prods[x.produit_id] = x; });
    const dem = {}, motifs = {};
    if (Array.isArray(p.lignes)) p.lignes.forEach(function (l) {
      if (!prods[l.produit_id] || !toBool_(prods[l.produit_id].actif)) fail_('Produit invalide dans le bon de sortie.');
      const q = Number(String(l.qte_demandee).replace(',', '.')); if (isNaN(q) || q < 0) fail_('Quantité invalide pour « ' + prods[l.produit_id].designation + ' ».');
      dem[l.produit_id] = r3_(q); motifs[l.produit_id] = str_(l.motif);
    });
    const ids = {}; Object.keys(theo).forEach(function (k) { ids[k] = true; }); Object.keys(dem).forEach(function (k) { ids[k] = true; });
    const head = { site_id: siteId, date: date, repas_type: repas, personnes: personnes, updated_at: now_() };
    if (m) Db_.update('Menus', 'menu_id', m.menu_id, head);
    else { m = Object.assign({ menu_id: newId_('MNU'), numero: '', statut: 'BROUILLON', cree_par: s.user_id, date_creation: now_(), signe_par: '', date_signature: '', sorti_par: '', date_sortie: '' }, head); Db_.insert('Menus', m); }
    const id = m.menu_id;
    Db_.replace('Menus_Plats', function (o) { return o.menu_id === id; }, platIds.map(function (pid) { return { id: newId_('MNP'), menu_id: id, recette_id: pid }; }));
    Db_.replace('Menus_Lignes', function (o) { return o.menu_id === id; }, Object.keys(ids).map(function (pid) {
      const t = theo[pid] || 0;
      return { ligne_id: newId_('MNL'), menu_id: id, produit_id: pid, qte_theorique: t, qte_demandee: dem[pid] != null ? dem[pid] : t, qte_sortie: '', pu: '', motif: motifs[pid] || '' };
    }));
    audit_(s, 'SAVE', 'Menus', id, { site: siteId, date: date, repas: repas, personnes: personnes });
    return this.day(s, { site_id: siteId, date: date });
  },

  // Le chef signe numériquement le besoin ; le bon est numéroté (BS-2026-001) et ne peut plus être modifié sans être rouvert
  sign(s, p) {
    ensureAttSheets_();
    const m = this.menu_(p.menu_id); this.assertSite_(s, m.site_id);
    if (m.statut !== 'BROUILLON') fail_('Ce bon est déjà signé ou sorti.');
    const ls = Db_.all('Menus_Lignes').filter(function (l) { return l.menu_id === m.menu_id; });
    if (!ls.some(function (l) { return Number(l.qte_demandee) > 0; })) fail_('Le bon de sortie est vide.');
    const prods = {}; Db_.all('Catalogue_Produits').forEach(function (x) { prods[x.produit_id] = x; });
    this.verifierMotifs_(ls, 'qte_demandee', prods, 'avant de signer');
    const dem = ESign_.exiger(s, p, m.site_id, 'signe_nom', 'signe_poste', 'le demandeur qui signe le bon');
    const numero = m.numero || numeroAnnuel_('BS', Db_.all('Menus'));
    Db_.update('Menus', 'menu_id', m.menu_id, { statut: 'SIGNE', numero: numero, signe_par: s.user_id, signe_nom: dem.nom, signe_poste: dem.poste, date_signature: now_(), updated_at: now_() });
    ESign_.sceller(s, dem, 'menu', m.menu_id, 'demandeur');
    audit_(s, 'SIGN', 'Menus', m.menu_id, { numero: numero });
    return this.day(s, { site_id: m.site_id, date: String(m.date).slice(0, 10) });
  },

  reopen(s, p) {
    ensureAttSheets_();
    const m = this.menu_(p.menu_id); this.assertSite_(s, m.site_id);
    if (m.statut !== 'SIGNE') fail_(m.statut === 'SORTI' ? 'La sortie de stock est faite : ce bon ne peut plus être rouvert.' : 'Ce bon n\'est pas signé.');
    Db_.update('Menus', 'menu_id', m.menu_id, { statut: 'BROUILLON', signe_par: '', signe_nom: '', signe_poste: '', date_signature: '', updated_at: now_() });
    audit_(s, 'REOPEN', 'Menus', m.menu_id);
    return this.day(s, { site_id: m.site_id, date: String(m.date).slice(0, 10) });
  },

  remove(s, p) {
    ensureAttSheets_();
    const m = this.menu_(p.menu_id); this.assertSite_(s, m.site_id);
    if (m.statut !== 'BROUILLON') fail_('Seul un menu au brouillon peut être supprimé.');
    ['Menus_Plats', 'Menus_Lignes'].forEach(function (n) { Db_.replace(n, function (o) { return o.menu_id === m.menu_id; }, []); });
    Db_.replace('Menus', function (o) { return o.menu_id === m.menu_id; }, []);
    audit_(s, 'DELETE', 'Menus', m.menu_id);
    return this.day(s, { site_id: m.site_id, date: String(m.date).slice(0, 10) });
  },

  // Validation de la sortie par l'intendant / magasinier : les quantités réellement sorties déduisent le stock du site
  sortir(s, p) {
    ensureAttSheets_();
    const m = this.menu_(p.menu_id); this.assertSite_(s, m.site_id);
    if (m.statut !== 'SIGNE') fail_(m.statut === 'SORTI' ? 'La sortie est déjà faite.' : 'Le bon doit d\'abord être signé par le chef.');
    const date = String(m.date).slice(0, 10); if (date > today_()) fail_('La sortie ne peut pas être faite avant la date du repas.');
    const mag = ESign_.exiger(s, p, m.site_id, 'sorti_nom', 'sorti_poste', 'le magasinier qui valide la sortie');
    const ls = Db_.all('Menus_Lignes').filter(function (l) { return l.menu_id === m.menu_id; }), saisie = {};
    (p.lignes || []).forEach(function (l) { saisie[l.produit_id] = l; });
    const prods = {}; Db_.all('Catalogue_Produits').forEach(function (x) { prods[x.produit_id] = x; });
    const pos = Stock_.positions(), bal = Stock_.balance('SITE', m.site_id);
    const finales = ls.map(function (l) {
      const x = saisie[l.produit_id] || {}, q = x.qte_sortie === undefined || x.qte_sortie === '' ? Number(l.qte_demandee) : Number(String(x.qte_sortie).replace(',', '.'));
      if (isNaN(q) || q < 0) fail_('Quantité invalide pour « ' + ((prods[l.produit_id] || {}).designation || l.produit_id) + ' ».');
      return Object.assign({}, l, { qte_sortie: r3_(q), motif: x.motif !== undefined ? str_(x.motif) : l.motif });
    });
    this.verifierMotifs_(finales, 'qte_sortie', prods, 'pour valider la sortie');
    finales.forEach(function (l) {
      const dispo = r3_(bal[l.produit_id] || 0), pr = prods[l.produit_id] || {};
      if (l.qte_sortie > dispo + 0.0005) fail_('Stock insuffisant pour « ' + (pr.designation || l.produit_id) + ' » (' + dispo + ' ' + (pr.unite || '') + ' disponible).');
    });
    const sorties = finales.filter(function (l) { return l.qte_sortie > 0; }).map(function (l) {
      const pu = puProduit_(pos, m.site_id, prods[l.produit_id] || {});
      return { mvt_id: newId_('MVT'), date: date, lieu_type: 'SITE', site_id: m.site_id, produit_id: l.produit_id, type_mvt: 'SORTIE_CONSO', quantite: -l.qte_sortie,
        prix_unitaire: pu, montant: round2_(-l.qte_sortie * pu), repas_type: m.repas_type, doc_type: 'BON_SORTIE', doc_id: m.menu_id };
    });
    if (!sorties.length) fail_('Aucune quantité à sortir.');
    Db_.insertMany('Mouvements_Stock', sorties);
    Db_.replace('Menus_Lignes', function (o) { return o.menu_id === m.menu_id; }, finales.map(function (l) {
      const mv = sorties.find(function (x) { return x.produit_id === l.produit_id; });
      return Object.assign({}, l, { pu: mv ? mv.prix_unitaire : '' });
    }));
    Db_.update('Menus', 'menu_id', m.menu_id, { statut: 'SORTI', sorti_par: s.user_id, sorti_nom: mag.nom, sorti_poste: mag.poste, date_sortie: now_(), updated_at: now_() });
    ESign_.sceller(s, mag, 'menu', m.menu_id, 'sortie');
    audit_(s, 'SORTIE', 'Menus', m.menu_id, { numero: m.numero, lignes: sorties.length });
    return this.day(s, { site_id: m.site_id, date: date });
  }
};
