/**
 * Previsions.gs — Besoins prévisionnels (issus des menus), commandes prévisionnelles et écarts entre le théorique (recettes) et le réel (sorties).
 *
 * BESOINS : quantités des menus à venir (brouillons et bons signés, pas encore sortis) sur une période, comparées au stock du site
 *   et à ce qui est déjà en route (commandes en attente, à expédier ou en transit). Le manque devient une commande du site (un clic).
 *   Vue « tous les sites » (personnel central) : le manque des sites, moins le stock du Magasin Central et les bons de commande en cours,
 *   donne ce qu'il reste à acheter ; l'option « previsionnel_a_commander » l'ajoute à la liste « À commander » de l'acheteur.
 * ÉCARTS : pour les sorties validées, théorique (recette × personnes) contre réel (sorti), en quantité, en valeur et en pourcentage,
 *   avec les motifs saisis, le coût par personne théorique et réel, les sorties hors menu et le respect du planning.
 */
function lundiDe_(date) { const d = new Date(date + 'T12:00:00'); return addDaysStr_(date, -((d.getDay() + 6) % 7)); }

const Previsions_ = {
  horizon_() { const h = Number(param_('horizon_previsionnel_j', 7)); return h >= 1 && h <= 60 ? Math.round(h) : 7; },
  safe_(n) { try { return Db_.all(n); } catch (e) { return []; } },

  // Ce qui arrive déjà à chaque site : commandes en attente (demandé), validées ou en cours (validé − déjà expédié), bons de livraison en transit
  entrant_() {
    const cmds = {}; this.safe_('Commandes').forEach(function (c) { cmds[c.commande_id] = c; });
    const bls = {}; this.safe_('Livraisons').forEach(function (b) { bls[b.bl_id] = b; });
    const expedie = {}, transit = {}, out = {};
    const add = function (site, pid, q) { if (!(q > 0)) return; ((out[site] = out[site] || {})[pid] = r3_(((out[site] || {})[pid] || 0) + q)); };
    this.safe_('Livraisons_Lignes').forEach(function (l) {
      const b = bls[l.bl_id]; if (!b) return;
      expedie[b.commande_id + '|' + l.produit_id] = (expedie[b.commande_id + '|' + l.produit_id] || 0) + Number(l.quantite);
      if (b.statut === 'EN_TRANSIT') add(b.site_id, l.produit_id, Number(l.quantite));
    });
    this.safe_('Commandes_Lignes').forEach(function (l) {
      const c = cmds[l.commande_id]; if (!c) return;
      if (c.statut === 'EN_ATTENTE') add(c.site_id, l.produit_id, Number(l.qte_demandee));
      else if (c.statut === 'VALIDEE' || c.statut === 'EN_COURS') add(c.site_id, l.produit_id, Number(l.qte_validee || 0) - (expedie[c.commande_id + '|' + l.produit_id] || 0));
    });
    return out;
  },

  // Besoins des menus à venir d'un site : { produit_id: { besoin, premier } }
  besoinsSite_(siteId, from, to) {
    const ids = {}; let nb = 0;
    this.safe_('Menus').forEach(function (m) {
      const d = String(m.date).slice(0, 10);
      if (m.site_id === siteId && d >= from && d <= to && (m.statut === 'BROUILLON' || m.statut === 'SIGNE')) { ids[m.menu_id] = d; nb++; }
    });
    const out = {};
    this.safe_('Menus_Lignes').forEach(function (l) {
      const d = ids[l.menu_id], q = Number(l.qte_demandee) || 0; if (!d || q <= 0) return;
      const o = out[l.produit_id] || (out[l.produit_id] = { besoin: 0, premier: d });
      o.besoin = r3_(o.besoin + q); if (d < o.premier) o.premier = d;
    });
    return { besoins: out, nb: nb };
  },

  // Repas attendus (effectif par défaut renseigné) et repas qui ont un menu, sur la période : indicateur de couverture du planning
  couverture_(siteIds, from, to) {
    const attendus = {}; this.safe_('Effectifs_Contrat').forEach(function (c) { if (siteIds.indexOf(c.site_id) >= 0 && Number(c.effectif) > 0) attendus[c.site_id + '|' + c.repas_type] = true; });
    const menus = {}; this.safe_('Menus').forEach(function (m) { const d = String(m.date).slice(0, 10); if (siteIds.indexOf(m.site_id) >= 0 && d >= from && d <= to) menus[m.site_id + '|' + d + '|' + m.repas_type] = true; });
    let total = 0, avec = 0;
    for (let d = from; d <= to; d = addDaysStr_(d, 1)) Object.keys(attendus).forEach(function (k) { total++; const p = k.split('|'); if (menus[p[0] + '|' + d + '|' + p[1]]) avec++; });
    return { attendus: total, avec_menu: avec };
  },

  // Cœur du calcul (sans contrôle de droits) : une ligne par produit
  calcul_(siteIds, from, to, agregat) {
    const entrant = this.entrant_(), prods = {}; Db_.all('Catalogue_Produits').forEach(function (x) { prods[x.produit_id] = x; });
    const pos = Stock_.positions(), lignes = {}; let nbMenus = 0;
    siteIds.forEach(function (siteId) {
      const b = Previsions_.besoinsSite_(siteId, from, to), bal = Stock_.balance('SITE', siteId), ent = entrant[siteId] || {}; nbMenus += b.nb;
      Object.keys(b.besoins).forEach(function (pid) {
        const x = b.besoins[pid], stock = r3_(bal[pid] || 0), en = r3_(ent[pid] || 0), manque = Math.max(0, r3_(x.besoin - stock - en));
        const o = lignes[pid] || (lignes[pid] = { produit_id: pid, besoin: 0, stock: 0, entrant: 0, manque: 0, premier: x.premier, par_site: {} });
        o.besoin = r3_(o.besoin + x.besoin); o.stock = r3_(o.stock + stock); o.entrant = r3_(o.entrant + en); o.manque = r3_(o.manque + manque);
        if (x.premier < o.premier) o.premier = x.premier;
        o.par_site[siteId] = manque;
      });
    });
    const out = { lignes: lignes, nb_menus: nbMenus };
    if (agregat) { // Magasin Central : stock et bons de commande en cours, pour connaître le reste à acheter
      const central = Stock_.balance('CENTRAL', ''), enBc = {}, ouverts = {};
      this.safe_('Bons_Commande').forEach(function (b) { if (BC_EN_COURS_.indexOf(b.statut) >= 0) ouverts[b.bc_id] = true; });
      this.safe_('Bons_Commande_Lignes').forEach(function (l) { if (ouverts[l.bc_id]) enBc[l.produit_id] = (enBc[l.produit_id] || 0) + Math.max(0, Number(l.quantite) - Number(l.qte_recue || 0)); });
      Object.keys(lignes).forEach(function (pid) {
        const o = lignes[pid]; o.stock_central = r3_(central[pid] || 0); o.bc_en_cours = r3_(enBc[pid] || 0);
        o.a_acheter = Math.max(0, r3_(o.manque - o.stock_central - o.bc_en_cours));
      });
    }
    out.pos = pos; out.prods = prods;
    return out;
  },

  // Produits à acheter selon les menus à venir, pour la liste « À commander » (option previsionnel_a_commander) : [{ produit_id, quantite }]
  aAcheter_() {
    if (Number(param_('previsionnel_a_commander', 1)) !== 1) return [];
    const from = today_(), to = addDaysStr_(from, this.horizon_() - 1);
    const sites = Db_.all('Sites').filter(function (x) { return toBool_(x.actif); }).map(function (x) { return x.site_id; });
    const c = this.calcul_(sites, from, to, true);
    return Object.keys(c.lignes).filter(function (pid) { return c.lignes[pid].a_acheter > 0; }).map(function (pid) { return { produit_id: pid, quantite: c.lignes[pid].a_acheter }; });
  },

  bootstrap(s) {
    const sites = Auth_.visibleSites_(s).filter(function (x) { return toBool_(x.actif); });
    return { sites: sites.map(function (x) { return { site_id: x.site_id, nom: x.nom }; }), central: !s.sites, horizon: this.horizon_(), showPrix: Auth_.can_(s, 'VOIR_PRIX_ACHAT', 'view') || Auth_.can_(s, 'VOIR_FINANCES', 'view'),
      canOrder: Auth_.can_(s, 'PORTAIL_COMMANDES', 'edit'), aAcheterActif: Number(param_('previsionnel_a_commander', 1)) === 1 };
  },

  besoins(s, p) {
    ensureAttSheets_();
    const tous = str_(p && p.site_id) === 'ALL';
    if (tous && s.sites) fail_('La vue « tous les sites » est réservée au personnel du siège.');
    const from = isDate_(p && p.from) ? p.from : today_(), jours = Math.min(60, Math.max(1, Math.round(Number(p && p.jours) || this.horizon_()))), to = addDaysStr_(from, jours - 1);
    const vis = Auth_.visibleSites_(s).filter(function (x) { return toBool_(x.actif); });
    const siteIds = tous ? vis.map(function (x) { return x.site_id; }) : [pickSite_(s, p)];
    const c = this.calcul_(siteIds, from, to, tous), showPrix = Auth_.can_(s, 'VOIR_PRIX_ACHAT', 'view') || Auth_.can_(s, 'VOIR_FINANCES', 'view');
    const cov = this.couverture_(siteIds, from, to);
    const noms = {}; vis.forEach(function (x) { noms[x.site_id] = x.nom; });
    const lignes = Object.keys(c.lignes).map(function (pid) {
      const o = c.lignes[pid], pr = c.prods[pid] || {}, pu = puProduit_(c.pos, tous ? '' : siteIds[0], pr), aCommander = tous ? o.a_acheter : o.manque;
      return Object.assign({}, o, { designation: pr.designation || pid, unite: pr.unite || '', code: pr.code || '', a_commander: aCommander, cout: showPrix ? r3_(aCommander * pu) : null,
        par_site: Object.keys(o.par_site).filter(function (k) { return o.par_site[k] > 0; }).map(function (k) { return { site: noms[k] || k, manque: o.par_site[k] }; }) });
    }).sort(function (a, b) { return String(a.premier) < String(b.premier) ? -1 : String(a.premier) > String(b.premier) ? 1 : (String(a.designation) < String(b.designation) ? -1 : 1); });
    return { site_id: tous ? 'ALL' : siteIds[0], tous: tous, from: from, to: to, jours: jours, nb_menus: c.nb_menus, couverture: cov, lignes: lignes, showPrix: showPrix,
      cout_total: showPrix ? r3_(lignes.reduce(function (t, l) { return t + (l.cout || 0); }, 0)) : null };
  },

  // Crée la commande du site (statut « en attente », à valider par la cellule opération) avec le manque calculé
  genererCommande(s, p) {
    ensureAttSheets_();
    if (str_(p && p.site_id) === 'ALL' || !str_(p && p.site_id)) fail_('Choisissez un site pour générer sa commande.');
    const r = this.besoins(s, p);
    const lignes = r.lignes.filter(function (l) { return l.manque > 0; }).map(function (l) { return { produit_id: l.produit_id, qte_demandee: l.manque }; });
    if (!lignes.length) fail_('Rien à commander : le stock et les commandes en cours couvrent les menus de la période.');
    const res = Commandes_.create(s, { site_id: r.site_id, lignes: lignes, commentaire: 'Commande prévisionnelle : menus du ' + dateFrServeur_(r.from) + ' au ' + dateFrServeur_(r.to) });
    audit_(s, 'CREATE', 'Commandes', res.commande_id, { previsionnel: true, lignes: lignes.length });
    return { numero: res.numero, lignes: lignes.length };
  },

  // Théorique contre réel sur les sorties validées d'une période
  ecarts(s, p) {
    ensureAttSheets_();
    const tous = str_(p && p.site_id) === 'ALL';
    if (tous && s.sites) fail_('La vue « tous les sites » est réservée au personnel du siège.');
    const mois = today_().slice(0, 7), rng = monthRange_(mois);
    const start = isDate_(p && p.start) ? p.start : rng.start, end = isDate_(p && p.end) ? p.end : rng.end;
    if (end < start) fail_('La date de fin doit être postérieure à la date de début.');
    const vis = Auth_.visibleSites_(s).filter(function (x) { return toBool_(x.actif); }), noms = {}; vis.forEach(function (x) { noms[x.site_id] = x.nom; });
    const siteIds = tous ? vis.map(function (x) { return x.site_id; }) : [pickSite_(s, p)];
    const showPrix = Auth_.can_(s, 'VOIR_PRIX_ACHAT', 'view') || Auth_.can_(s, 'VOIR_FINANCES', 'view');
    const prods = {}; Db_.all('Catalogue_Produits').forEach(function (x) { prods[x.produit_id] = x; });
    const recettes = {}; Db_.all('Recettes').forEach(function (r) { recettes[r.recette_id] = r.nom; });
    const platsDe = {}; this.safe_('Menus_Plats').forEach(function (x) { (platsDe[x.menu_id] = platsDe[x.menu_id] || []).push(recettes[x.recette_id] || 'Plat supprimé'); });
    const lignesDe = {}; this.safe_('Menus_Lignes').forEach(function (l) { (lignesDe[l.menu_id] = lignesDe[l.menu_id] || []).push(l); });
    const repas = {}; Db_.all('Types_Repas').forEach(function (r) { repas[r.code] = r.libelle; });
    const tousMenus = this.safe_('Menus').filter(function (m) { const d = String(m.date).slice(0, 10); return siteIds.indexOf(m.site_id) >= 0 && d >= start && d <= end; });
    const sortis = tousMenus.filter(function (m) { return m.statut === 'SORTI'; }), parProduit = {}, menus = [];
    let vTheo = 0, vReel = 0, nbMotifs = 0;
    sortis.forEach(function (m) {
      let t = 0, r = 0; const motifs = [];
      (lignesDe[m.menu_id] || []).forEach(function (l) {
        const pu = l.pu === '' ? 0 : Number(l.pu), theo = Number(l.qte_theorique) || 0, reel = Number(l.qte_sortie) || 0, pr = prods[l.produit_id] || {};
        t += theo * pu; r += reel * pu; if (str_(l.motif)) { nbMotifs++; motifs.push((pr.designation || l.produit_id) + ' : ' + l.motif); }
        const o = parProduit[l.produit_id] || (parProduit[l.produit_id] = { produit_id: l.produit_id, designation: pr.designation || l.produit_id, unite: pr.unite || '', theo: 0, reel: 0, valeur_ecart: 0 });
        o.theo = r3_(o.theo + theo); o.reel = r3_(o.reel + reel); o.valeur_ecart = r3_(o.valeur_ecart + (reel - theo) * pu);
      });
      vTheo += t; vReel += r; const n = Number(m.personnes) || 0;
      menus.push({ menu_id: m.menu_id, numero: m.numero, date: String(m.date).slice(0, 10), site: noms[m.site_id] || m.site_id, repas: repas[m.repas_type] || m.repas_type, plats: (platsDe[m.menu_id] || []).join(', '), personnes: n,
        cout_theo_personne: showPrix && n ? r3_(t / n) : null, cout_reel_personne: showPrix && n ? r3_(r / n) : null, ecart_pct: showPrix && t > 0 ? round2_((r - t) / t * 100) : null, motifs: motifs });
    });
    // Sorties hors menu (sorties libres) de la période : elles n'ont pas de recette mais comptent dans le PRJ
    let horsMenu = 0;
    this.safe_('Mouvements_Stock').forEach(function (m) {
      const d = String(m.date).slice(0, 10);
      if (m.type_mvt === 'SORTIE_CONSO' && m.lieu_type === 'SITE' && siteIds.indexOf(m.site_id) >= 0 && d >= start && d <= end && m.doc_type !== 'BON_SORTIE' && m.doc_type !== 'PERTE') horsMenu += Math.abs(Number(m.montant) || 0);
    });
    // Respect du planning : menus créés avant leur date, parmi ceux dont la date est passée, qui sont bien sortis
    const auj = today_(), planifies = tousMenus.filter(function (m) { return String(m.date).slice(0, 10) <= auj && String(m.date_creation).slice(0, 10) < String(m.date).slice(0, 10); });
    const realises = planifies.filter(function (m) { return m.statut === 'SORTI'; });
    const produits = Object.keys(parProduit).map(function (k) {
      const o = parProduit[k]; return Object.assign(o, { ecart: r3_(o.reel - o.theo), ecart_pct: o.theo > 0 ? round2_((o.reel - o.theo) / o.theo * 100) : (o.reel > 0 ? 100 : 0), valeur_ecart: showPrix ? o.valeur_ecart : null });
    }).sort(function (a, b) { return Math.abs(b.valeur_ecart || b.ecart) - Math.abs(a.valeur_ecart || a.ecart); });
    return { site_id: tous ? 'ALL' : siteIds[0], start: start, end: end, showPrix: showPrix, seuil: seuilEcart_(),
      resume: { nb_menus: sortis.length, valeur_theo: showPrix ? r3_(vTheo) : null, valeur_reel: showPrix ? r3_(vReel) : null, valeur_ecart: showPrix ? r3_(vReel - vTheo) : null,
        ecart_pct: showPrix && vTheo > 0 ? round2_((vReel - vTheo) / vTheo * 100) : null, hors_menu: showPrix ? r3_(horsMenu) : null, nb_motifs: nbMotifs,
        planifies: planifies.length, planifies_realises: realises.length, respect_planning_pct: planifies.length ? round2_(realises.length / planifies.length * 100) : null },
      produits: produits, menus: menus.sort(function (a, b) { return a.date < b.date ? -1 : 1; }) };
  }
};
function dateFrServeur_(iso) { return String(iso).slice(0, 10).split('-').reverse().join('/'); }
