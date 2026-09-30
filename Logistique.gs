/**
 * Logistique.gs — Modules 3 (Opérations) et 4 (Portail intendant), partie « approvisionnement ».
 * Flux : Commande (site) → Validation (Opérations) → Expédition/Bon de livraison (Magasin Central, prix majoré)
 *        → Réception (site) → entrée en stock + bon d'anomalie automatique en cas d'écart.
 * Le stock n'est jamais une colonne stockée : il est toujours recalculé depuis Mouvements_Stock (source unique de vérité).
 */

// ─────────────── Stock (calculé) ───────────────
const Stock_ = {
  // Solde par produit à un lieu donné : { produit_id: quantité }
  balance(lieuType, siteId) {
    const m = {};
    Db_.all('Mouvements_Stock').forEach(function (r) {
      if (r.lieu_type !== lieuType) return;
      if (lieuType === 'SITE' && r.site_id !== siteId) return;
      m[r.produit_id] = round2_((m[r.produit_id] || 0) + Number(r.quantite));
    });
    return m;
  },
  // Solde par produit à un lieu donné, arrêté à une date incluse (yyyy-MM-dd) — pour la méthode inventaire des attachements mensuels
  balanceAsOf(lieuType, siteId, date) {
    const m = {};
    Db_.all('Mouvements_Stock').forEach(function (r) {
      if (r.lieu_type !== lieuType) return;
      if (lieuType === 'SITE' && r.site_id !== siteId) return;
      if (String(r.date).slice(0, 10) > date) return;
      m[r.produit_id] = round2_((m[r.produit_id] || 0) + Number(r.quantite));
    });
    return m;
  },
  // Quantité et coût moyen de tous les produits, pour tous les lieux, en UNE lecture des mouvements
  // (avgCost relit tout l'onglet à chaque appel : trop lent pour valoriser un catalogue entier).
  // Renvoie { 'CENTRAL|': { produit_id: { q, pu } }, 'SITE|S1': {...} } ; pu = null sans entrée valorisée.
  positions() {
    const m = {};
    Db_.all('Mouvements_Stock').forEach(function (r) {
      const key = r.lieu_type + '|' + (r.lieu_type === 'SITE' ? r.site_id : '');
      const b = m[key] || (m[key] = {}), x = b[r.produit_id] || (b[r.produit_id] = { q: 0, pq: 0, pa: 0 }), q = Number(r.quantite);
      x.q += q; if (q > 0) { x.pq += q; x.pa += Number(r.montant); }
    });
    Object.keys(m).forEach(function (k) {
      Object.keys(m[k]).forEach(function (pid) { const x = m[k][pid]; m[k][pid] = { q: round2_(x.q), pu: x.pq > 0 ? round2_(x.pa / x.pq) : null }; });
    });
    return m;
  },
  avgCost(lieuType, siteId, produitId) {
    let qty = 0, amt = 0;
    Db_.all('Mouvements_Stock').forEach(function (r) {
      if (r.lieu_type !== lieuType || r.produit_id !== produitId || Number(r.quantite) <= 0) return;
      if (lieuType === 'SITE' && r.site_id !== siteId) return;
      qty += Number(r.quantite); amt += Number(r.montant);
    });
    return qty > 0 ? round2_(amt / qty) : null;
  }
};

// Bon de livraison prêt pour l'écran / l'impression. Les prix d'achat (avant majoration) restent réservés
// à ceux qui ont le droit VOIR_PRIX_ACHAT : un intendant ne reçoit que les prix facturés au site.
function blPublic_(s, b, blLignes, prods) {
  const prix = Auth_.can_(s, 'VOIR_PRIX_ACHAT', 'view');
  const out = { bl_id: b.bl_id, numero: b.numero, date: b.date, site_id: b.site_id, commande_id: b.commande_id, statut: b.statut, total_majore: b.total_majore,
    lignes: blLignes.filter(function (l) { return l.bl_id === b.bl_id; }).map(function (l) {
      const pr = prods[l.produit_id] || {};
      const o = { ligne_id: l.ligne_id, bl_id: l.bl_id, produit_id: l.produit_id, code: pr.code, designation: pr.designation, unite: pr.unite, quantite: l.quantite, pu_majore: l.pu_majore, montant: l.montant };
      if (prix) o.pu_achat = l.pu_achat;
      return o;
    }) };
  if (prix) { out.total_achat = b.total_achat; out.taux_majoration = b.taux_majoration; }
  return out;
}

// Marchandise attendue par les sites : produits d'une commande manquante repris dans un bon de commande fournisseur
// pas encore entièrement livré. Sert aux intendants à savoir ce qui arrive, et où en est la validation.
const BC_ETAPES_ = { BROUILLON: 'En préparation chez l\'acheteur', A_VALIDER: 'En validation (cellule opération)', ATTENTE_GERANT: 'En attente du Gérant',
  VALIDE: 'Validé, à envoyer au fournisseur', COMMANDE: 'Commandé au fournisseur', PARTIEL: 'Livraison partielle du fournisseur' };
function attendus_(siteIds, siteName, prods) {
  try {
    const bcs = {}; Db_.all('Bons_Commande').forEach(function (b) { if (BC_ETAPES_[b.statut]) bcs[b.bc_id] = b; });
    const agg = {};
    Db_.all('Bons_Commande_Sources').forEach(function (x) {
      const b = bcs[x.bc_id]; if (!b || siteIds.indexOf(x.site_id) < 0) return;
      const k = x.site_id + '|' + x.produit_id + '|' + b.bc_id;
      agg[k] = agg[k] || { site_id: x.site_id, site_nom: siteName(x.site_id), produit_id: x.produit_id, designation: (prods[x.produit_id] || {}).designation, unite: (prods[x.produit_id] || {}).unite,
        bc_numero: b.numero, statut: b.statut, etape: BC_ETAPES_[b.statut], quantite: 0 };
      agg[k].quantite = round2_(agg[k].quantite + Number(x.quantite));
    });
    return Object.keys(agg).map(function (k) { return agg[k]; });
  } catch (e) { return []; } // onglets des bons de commande absents : rien à annoncer
}

function userName_(users, id) { const u = users.find(function (x) { return x.user_id === id; }); return u ? ((u.prenom || '') + ' ' + u.nom).trim() : ''; }

// ─────────────── Commandes (expressions de besoin) ───────────────
const Commandes_ = {
  bootstrap(s) {
    const opsView = Auth_.can_(s, 'OPS_COMMANDES', 'view'), siteView = Auth_.can_(s, 'PORTAIL_COMMANDES', 'view');
    if (!opsView && !siteView) fail_('Accès refusé.');
    const sites = Auth_.visibleSites_(s).filter(function (x) { return toBool_(x.actif); });
    const siteIds = sites.map(function (x) { return x.site_id; });
    const produits = Db_.all('Catalogue_Produits').filter(function (p) { return toBool_(p.actif); })
      .map(function (p) { return { produit_id: p.produit_id, code: p.code, designation: p.designation, unite: p.unite }; });
    const users = Db_.all('Users'), lignes = Db_.all('Commandes_Lignes');
    const prods = {}; Db_.all('Catalogue_Produits').forEach(function (x) { prods[x.produit_id] = x; });
    const demandesAll = Db_.all('Demandes_Achat'), demandeLignesAll = Db_.all('Demandes_Achat_Lignes');
    const livraisonsAll = Db_.all('Livraisons'), blLignesAll = Db_.all('Livraisons_Lignes');
    let commandes = Db_.all('Commandes');
    if (!opsView) commandes = commandes.filter(function (c) { return siteIds.indexOf(c.site_id) >= 0; });
    commandes = commandes.sort(function (a, b) { return String(b.date) < String(a.date) ? -1 : 1; }).slice(0, 200)
      .map(function (c) {
        return Object.assign({}, c, {
          site_nom: (sites.find(function (x) { return x.site_id === c.site_id; }) || {}).nom || c.site_id,
          demandeur_nom: userName_(users, c.demandeur_id), valide_par_nom: userName_(users, c.valide_par),
          lignes: lignes.filter(function (l) { return l.commande_id === c.commande_id; }),
          livraisons: livraisonsAll.filter(function (b) { return b.commande_id === c.commande_id; }).map(function (b) { return blPublic_(s, b, blLignesAll, prods); }),
          demandes: demandesAll.filter(function (d) { return d.commande_id === c.commande_id; }).map(function (d) {
            return Object.assign({}, d, { lignes: demandeLignesAll.filter(function (l) { return l.demande_id === d.demande_id; })
              .map(function (l) { return Object.assign({}, l, { designation: (prods[l.produit_id] || {}).designation, unite: (prods[l.produit_id] || {}).unite }); }) });
          })
        });
      });
    return { opsView: opsView, sites: sites.map(function (x) { return { site_id: x.site_id, nom: x.nom }; }), produits: produits, commandes: commandes };
  },

  // « Commande depuis le stock » : ce qu'il faut commander pour couvrir les prochains jours, produit par produit.
  //   cible = le plus grand entre les besoins des menus à venir et la consommation moyenne des 28 derniers jours × jours de couverture
  //   à commander = cible − stock du site − marchandise déjà en route ou commandée (arrondi au-dessus)
  // Un produit épuisé (stock à zéro) qui se consomme normalement est donc toujours proposé.
  proposition(s, p) {
    const siteId = pickSite_(s, p), site = Db_.find('Sites', function (x) { return x.site_id === siteId; });
    const jours = Math.min(30, Math.max(1, Math.round(Number(p && p.jours) || Number(param_('couverture_stock_j', 7)) || 7)));
    const today = today_(), depuis = addDaysStr_(today, -28), conso = {};
    Db_.all('Mouvements_Stock').forEach(function (m) {
      const d = String(m.date).slice(0, 10);
      if (m.lieu_type === 'SITE' && m.site_id === siteId && m.type_mvt === 'SORTIE_CONSO' && d >= depuis && d <= today) conso[m.produit_id] = (conso[m.produit_id] || 0) + Math.abs(Number(m.quantite));
    });
    const menus = Previsions_.besoinsSite_(siteId, today, addDaysStr_(today, jours - 1)).besoins, bal = Stock_.balance('SITE', siteId), ent = Previsions_.entrant_()[siteId] || {};
    const cats = {}; Db_.all('Categories').forEach(function (c) { cats[c.categorie_id] = c; });
    const lignes = [];
    Db_.all('Catalogue_Produits').filter(function (x) { return toBool_(x.actif); }).forEach(function (pr) {
      const cj = (conso[pr.produit_id] || 0) / 28, bm = menus[pr.produit_id] ? menus[pr.produit_id].besoin : 0, cible = Math.max(cj * jours, bm);
      if (!(cible > 0)) return;
      const stock = r3_(bal[pr.produit_id] || 0), en = r3_(ent[pr.produit_id] || 0), manque = cible - stock - en;
      if (!(manque > 0.0005)) return;
      const entier = ['KG', 'G', 'L'].indexOf(pr.unite) < 0, q = entier ? Math.ceil(manque - 0.0005) : Math.ceil(manque * 10 - 0.005) / 10;
      lignes.push({ produit_id: pr.produit_id, code: pr.code, designation: pr.designation, designation_ar: pr.designation_ar || '', unite: pr.unite, categorie: (cats[pr.categorie_id] || {}).libelle || '',
        stock: stock, en_route: en, conso_jour: r3_(cj), besoin_menus: r3_(bm), quantite: q, motif: stock <= 0 ? 'Stock épuisé' : (bm > cj * jours ? 'Menus à venir' : 'Consommation') });
    });
    lignes.sort(function (a, b) { return a.categorie < b.categorie ? -1 : a.categorie > b.categorie ? 1 : a.designation < b.designation ? -1 : 1; });
    return { site_id: siteId, site_nom: site ? site.nom : '', jours: jours, lignes: lignes, epuises: lignes.filter(function (l) { return l.motif === 'Stock épuisé'; }).length };
  },

  // Un seul clic : calcule la proposition et envoie la commande du site (statut « en attente » de validation par la Cellule Opération)
  genererDepuisStock(s, p) {
    const pr = this.proposition(s, p);
    if (!pr.lignes.length) fail_('Rien à commander : le stock du site couvre les ' + pr.jours + ' prochains jours (consommation moyenne et menus à venir).');
    const r = this.create(s, { site_id: pr.site_id, date_livraison: p.date_livraison, commentaire: 'Générée depuis le stock (couverture ' + pr.jours + ' j) : ' + pr.lignes.length + ' produit(s), dont ' + pr.epuises + ' épuisé(s).' + (str_(p.commentaire) ? ' ' + str_(p.commentaire) : ''),
      lignes: pr.lignes.map(function (l) { return { produit_id: l.produit_id, qte_demandee: l.quantite }; }) });
    return Object.assign({ nb: pr.lignes.length, epuises: pr.epuises }, r);
  },

  // Fiche « Inventaire / Commande » (formulaire papier) : tous les produits par famille, avec le stock du site et la quantité proposée
  fiche(s, p) {
    const pr = this.proposition(s, p), prop = {}; pr.lignes.forEach(function (l) { prop[l.produit_id] = l.quantite; });
    const bal = Stock_.balance('SITE', pr.site_id), cats = {}, ordre = [];
    Db_.all('Categories').sort(function (a, b) { return Number(a.ordre) - Number(b.ordre); }).forEach(function (c) { cats[c.categorie_id] = { libelle: c.libelle, produits: [] }; ordre.push(c.categorie_id); });
    Db_.all('Catalogue_Produits').filter(function (x) { return toBool_(x.actif); }).sort(function (a, b) { return String(a.code) < String(b.code) ? -1 : 1; }).forEach(function (x) {
      if (cats[x.categorie_id]) cats[x.categorie_id].produits.push({ produit_id: x.produit_id, designation: x.designation, designation_ar: x.designation_ar || '', unite: x.unite, stock: r3_(bal[x.produit_id] || 0), commande: prop[x.produit_id] || '' });
    });
    return { site_id: pr.site_id, site_nom: pr.site_nom, jours: pr.jours, date: today_(), familles: ordre.map(function (id) { return cats[id]; }).filter(function (c) { return c.produits.length; }) };
  },

  create(s, p) {
    const siteId = str_(p.site_id);
    if (!Db_.find('Sites', function (x) { return x.site_id === siteId; })) fail_('Site invalide.');
    Auth_.assertSite_(s, siteId);
    if (!Array.isArray(p.lignes) || !p.lignes.length) fail_('Ajoutez au moins un produit à la commande.');
    const prods = {}; Db_.all('Catalogue_Produits').forEach(function (x) { prods[x.produit_id] = x; });
    const bal = Stock_.balance('SITE', siteId), seen = {};
    const lignes = p.lignes.map(function (l, i) {
      const pr = prods[l.produit_id];
      if (!pr || !toBool_(pr.actif)) fail_('Ligne ' + (i + 1) + ' : produit inconnu ou inactif.');
      if (seen[pr.produit_id]) fail_('Le produit « ' + pr.designation + ' » est en double dans la commande.');
      seen[pr.produit_id] = true;
      return { produit_id: pr.produit_id, qte_demandee: pos_(l.qte_demandee, 'Ligne ' + (i + 1) + ' : la quantité'), stock_site: round2_(bal[pr.produit_id] || 0) };
    });
    ensureColumns_('Commandes', ['date_livraison']);
    const livr = str_(p.date_livraison); if (livr && !isDate_(livr)) fail_('La date de livraison prévue est invalide.');
    const id = newId_('CMD'), numero = 'CMD-' + pad_(nextSeq_(Db_.all('Commandes'), 'numero', 'CMD-'), 6);
    Db_.insert('Commandes', { commande_id: id, numero: numero, site_id: siteId, date: today_(), statut: 'EN_ATTENTE', demandeur_id: s.user_id, commentaire: str_(p.commentaire), date_livraison: livr });
    Db_.insertMany('Commandes_Lignes', lignes.map(function (l) { return Object.assign({ ligne_id: newId_('CL'), commande_id: id, qte_validee: '', motif_ajustement: '' }, l); }));
    audit_(s, 'CREATE', 'Commandes', id, { site: siteId, lignes: lignes.length });
    return { commande_id: id, numero: numero };
  },

  validate(s, p) {
    assertRole_(s, ['OPERATIONS', 'ADMIN'], 'Seule la cellule opération valide les commandes des sites.');
    const c = Db_.find('Commandes', function (x) { return x.commande_id === p.commande_id; });
    if (!c) fail_('Commande introuvable.');
    if (c.statut !== 'EN_ATTENTE') fail_('Cette commande a déjà été traitée.');
    const existing = {};
    Db_.all('Commandes_Lignes').filter(function (l) { return l.commande_id === c.commande_id; }).forEach(function (l) { existing[l.ligne_id] = l; });
    if (!Array.isArray(p.lignes) || !p.lignes.length) fail_('Aucune ligne à valider.');
    let anyValidated = false;
    p.lignes.forEach(function (l) {
      const line = existing[l.ligne_id];
      if (!line) fail_('Ligne de commande introuvable.');
      const q = num_(l.qte_validee === '' || l.qte_validee == null ? 0 : l.qte_validee, 'La quantité validée');
      if (q > Number(line.qte_demandee) * 3) fail_('La quantité validée dépasse largement la demande pour un produit — vérifiez la saisie.');
      if (q > 0) anyValidated = true;
      Db_.update('Commandes_Lignes', 'ligne_id', line.ligne_id, { qte_validee: q, motif_ajustement: str_(l.motif_ajustement) });
    });
    Db_.update('Commandes', 'commande_id', c.commande_id, { statut: anyValidated ? 'VALIDEE' : 'REJETEE', valide_par: s.user_id, date_validation: now_() });
    audit_(s, anyValidated ? 'VALIDATE' : 'REJECT', 'Commandes', c.commande_id);
    return true;
  },

  // Renvoie une commande validée (mais pas encore expédiée) en attente, pour corriger les quantités —
  // utile si le stock central ne permettra jamais d'honorer la quantité validée telle quelle.
  cancelValidation(s, p) {
    assertRole_(s, ['OPERATIONS', 'ADMIN'], 'Seule la cellule opération peut annuler la validation d\'une commande.');
    const c = Db_.find('Commandes', function (x) { return x.commande_id === p.commande_id; });
    if (!c) fail_('Commande introuvable.');
    if (c.statut !== 'VALIDEE') fail_('Seule une commande validée et pas encore expédiée peut être renvoyée en attente.');
    Db_.all('Commandes_Lignes').filter(function (l) { return l.commande_id === c.commande_id; })
      .forEach(function (l) { Db_.update('Commandes_Lignes', 'ligne_id', l.ligne_id, { qte_validee: '', motif_ajustement: '' }); });
    Db_.update('Commandes', 'commande_id', c.commande_id, { statut: 'EN_ATTENTE', valide_par: '', date_validation: '' });
    audit_(s, 'REVERT', 'Commandes', c.commande_id);
    return true;
  },

  // Quantité déjà couverte par les BL déjà émis pour cette commande, par produit — pour ne jamais expédier deux fois la même quantité.
  dejaExpedie_(commandeId) {
    const bls = Db_.all('Livraisons').filter(function (b) { return b.commande_id === commandeId; }).map(function (b) { return b.bl_id; });
    const out = {};
    Db_.all('Livraisons_Lignes').filter(function (l) { return bls.indexOf(l.bl_id) >= 0; })
      .forEach(function (l) { out[l.produit_id] = round2_((out[l.produit_id] || 0) + Number(l.quantite)); });
    return out;
  },

  dispatch(s, p) {
    assertRole_(s, ['OPERATIONS', 'ACHAT', 'ADMIN'], 'Seuls la cellule opération et l\'acheteur expédient vers les sites.');
    const c = Db_.find('Commandes', function (x) { return x.commande_id === p.commande_id; });
    if (!c) fail_('Commande introuvable.');
    if (['VALIDEE', 'EN_COURS'].indexOf(c.statut) < 0) fail_('Seule une commande validée peut être expédiée.');
    const prods = {}; Db_.all('Catalogue_Produits').forEach(function (x) { prods[x.produit_id] = x; });
    const dejaExp = this.dejaExpedie_(c.commande_id);
    const aExpedier = Db_.all('Commandes_Lignes').filter(function (l) { return l.commande_id === c.commande_id && Number(l.qte_validee) > 0; })
      .map(function (l) { return { produit_id: l.produit_id, quantite: round2_(Number(l.qte_validee) - (dejaExp[l.produit_id] || 0)) }; })
      .filter(function (l) { return l.quantite > 0.001; });
    if (!aExpedier.length) fail_('Il n\'y a rien à expédier : cette commande est déjà entièrement couverte par une livraison, ou en attente d\'une demande d\'achat déjà en cours.');

    const bal = Stock_.balance('CENTRAL', '');
    const disponibles = aExpedier.filter(function (l) { return (bal[l.produit_id] || 0) >= l.quantite; });
    const manquants = aExpedier.filter(function (l) { return (bal[l.produit_id] || 0) < l.quantite; });

    let bl = null;
    if (disponibles.length) {
      const site = Db_.find('Sites', function (x) { return x.site_id === c.site_id; });
      const taux = site.taux_majoration !== '' && site.taux_majoration != null ? Number(site.taux_majoration) : Number(param_('taux_majoration_defaut', 0));
      let totalAchat = 0, totalMajore = 0;
      const lignesBL = disponibles.map(function (l) {
        const puAchat = Stock_.avgCost('CENTRAL', '', l.produit_id);
        const pu = puAchat != null ? puAchat : Number(prods[l.produit_id].prix_reference || 0);
        const puMajore = round2_(pu * (1 + taux / 100)), montant = round2_(l.quantite * puMajore);
        totalAchat = round2_(totalAchat + round2_(l.quantite * pu)); totalMajore = round2_(totalMajore + montant);
        return { produit_id: l.produit_id, quantite: l.quantite, pu_achat: pu, pu_majore: puMajore, montant: montant };
      });
      const id = newId_('BL'), numero = numeroAnnuel_('BL', Db_.all('Livraisons')), d = today_();
      Db_.insert('Livraisons', { bl_id: id, numero: numero, date: d, site_id: c.site_id, commande_id: c.commande_id, taux_majoration: taux, total_achat: totalAchat, total_majore: totalMajore, statut: 'EN_TRANSIT' });
      Db_.insertMany('Livraisons_Lignes', lignesBL.map(function (l) { return Object.assign({ ligne_id: newId_('BLL'), bl_id: id }, l); }));
      Db_.insertMany('Mouvements_Stock', lignesBL.map(function (l) {
        return { mvt_id: newId_('MVT'), date: d, lieu_type: 'CENTRAL', site_id: '', produit_id: l.produit_id, type_mvt: 'SORTIE_DISPATCH',
          quantite: -l.quantite, prix_unitaire: l.pu_achat, montant: round2_(-l.quantite * l.pu_achat), doc_type: 'LIVRAISON', doc_id: id };
      }));
      bl = { bl_id: id, numero: numero };
      audit_(s, 'DISPATCH', 'Livraisons', id, { commande: c.commande_id, total: totalMajore });
    }

    let demande = null;
    if (manquants.length) {
      const dejaDemande = Db_.find('Demandes_Achat', function (x) { return x.commande_id === c.commande_id && ['EN_ATTENTE_APPROBATION', 'APPROUVEE'].indexOf(x.statut) >= 0; });
      if (!dejaDemande) {
        const id = newId_('DA'), numero = numeroAnnuel_('BD', Db_.all('Demandes_Achat'));
        Db_.insert('Demandes_Achat', { demande_id: id, numero: numero, commande_id: c.commande_id, site_id: c.site_id, date: today_(), statut: 'APPROUVEE', approuve_par: s.user_id, date_approbation: now_() });
        Db_.insertMany('Demandes_Achat_Lignes', manquants.map(function (l) { return { ligne_id: newId_('DAL'), demande_id: id, produit_id: l.produit_id, quantite: l.quantite }; }));
        demande = { demande_id: id, numero: numero };
        audit_(s, 'CREATE', 'Demandes_Achat', id, { commande: c.commande_id, produits: manquants.length });
      } else {
        demande = { demande_id: dejaDemande.demande_id, numero: dejaDemande.numero, existante: true };
      }
    }

    Db_.update('Commandes', 'commande_id', c.commande_id, { statut: manquants.length ? 'EN_COURS' : 'DISPATCHEE' });
    return { bl: bl, demande: demande, manquants: manquants.map(function (l) { return prods[l.produit_id] ? prods[l.produit_id].designation : l.produit_id; }) };
  }
};

// ─────────────── Demandes d'achat (approbation Gérant, suite au manque de stock central) ───────────────
const DemandesAchat_ = {
  bootstrap(s) {
    if (!Auth_.can_(s, 'DEMANDES_ACHAT', 'view')) fail_('Accès refusé.');
    const showPrix = Auth_.can_(s, 'VOIR_PRIX_ACHAT', 'view');
    const prods = {}; Db_.all('Catalogue_Produits').forEach(function (x) { prods[x.produit_id] = x; });
    const sites = {}; Db_.all('Sites').forEach(function (x) { sites[x.site_id] = x.nom; });
    const commandes = {}; Db_.all('Commandes').forEach(function (x) { commandes[x.commande_id] = x.numero; });
    const users = Db_.all('Users');
    const lignes = Db_.all('Demandes_Achat_Lignes'), couverture = typeof BonsCommande_ !== 'undefined' ? BonsCommande_.couverture_() : {}; // tolère un projet où BonsCommande.gs n'est pas encore ajouté
    const estimateLigne_ = function (l) {
      if (!showPrix) return Object.assign({}, l, { designation: (prods[l.produit_id] || {}).designation, unite: (prods[l.produit_id] || {}).unite, valeur_estimee: '' });
      const pr = prods[l.produit_id] || {};
      const pu = Stock_.avgCost('CENTRAL', '', l.produit_id);
      const cost = pu != null ? pu : Number(pr.prix_reference || 0);
      return Object.assign({}, l, { designation: pr.designation, unite: pr.unite, valeur_estimee: round2_(Number(l.quantite) * cost) });
    };
    const list = Db_.all('Demandes_Achat').sort(function (a, b) { return String(b.date) < String(a.date) ? -1 : 1; })
      .map(function (d) {
        const lignesD = lignes.filter(function (l) { return l.demande_id === d.demande_id; }).map(estimateLigne_);
        return Object.assign({}, d, { site_nom: sites[d.site_id] || d.site_id, commande_numero: commandes[d.commande_id] || d.commande_id,
          approuve_par_nom: userName_(users, d.approuve_par), lignes: lignesD, bons_commande: (couverture[d.demande_id] || {}).numeros || [],
          valeur_totale_estimee: showPrix ? round2_(lignesD.reduce(function (t, l) { return t + l.valeur_estimee; }, 0)) : '' });
      });
    return { isAdmin: s.role === 'ADMIN' || s.role === 'OPERATIONS', showPrix: showPrix, demandes: list };
  },

  approve(s, p) {
    assertRole_(s, ['OPERATIONS', 'ADMIN'], 'Réservé à la cellule opération et au Gérant.');
    const d = Db_.find('Demandes_Achat', function (x) { return x.demande_id === p.demande_id; });
    if (!d) fail_('Demande introuvable.');
    if (d.statut !== 'EN_ATTENTE_APPROBATION') fail_('Cette demande a déjà été traitée.');
    Db_.update('Demandes_Achat', 'demande_id', d.demande_id, { statut: 'APPROUVEE', approuve_par: s.user_id, date_approbation: now_() });
    audit_(s, 'APPROVE', 'Demandes_Achat', d.demande_id);
    return true;
  },

  reject(s, p) {
    assertRole_(s, ['OPERATIONS', 'ADMIN'], 'Réservé à la cellule opération et au Gérant.');
    const d = Db_.find('Demandes_Achat', function (x) { return x.demande_id === p.demande_id; });
    if (!d) fail_('Demande introuvable.');
    if (d.statut !== 'EN_ATTENTE_APPROBATION') fail_('Cette demande a déjà été traitée.');
    const motif = str_(p.motif);
    if (!motif) fail_('Indiquez le motif du rejet.');
    Db_.update('Demandes_Achat', 'demande_id', d.demande_id, { statut: 'REJETEE', approuve_par: s.user_id, date_approbation: now_(), motif_rejet: motif });
    audit_(s, 'REJECT', 'Demandes_Achat', d.demande_id, { motif: motif });
    return true;
  }
};

// ─────────────── Réceptions ───────────────
const Receptions_ = {
  bootstrap(s) {
    const opsView = Auth_.can_(s, 'OPS_RECEPTIONS', 'view'), siteView = Auth_.can_(s, 'PORTAIL_RECEPTIONS', 'view');
    if (!opsView && !siteView) fail_('Accès refusé.');
    const sites = Auth_.visibleSites_(s).filter(function (x) { return toBool_(x.actif); }), siteIds = sites.map(function (x) { return x.site_id; });
    const prods = {}; Db_.all('Catalogue_Produits').forEach(function (x) { prods[x.produit_id] = x; });
    const siteName = function (id) { return (sites.find(function (x) { return x.site_id === id; }) || {}).nom || id; };
    const blLignes = Db_.all('Livraisons_Lignes');
    const pending = Db_.all('Livraisons').filter(function (b) { return siteIds.indexOf(b.site_id) >= 0 && b.statut === 'EN_TRANSIT'; })
      .map(function (b) { return Object.assign(blPublic_(s, b, blLignes, prods), { site_nom: siteName(b.site_id) }); });
    const users = Db_.all('Users'), recLignes = Db_.all('Receptions_Lignes'), bls = Db_.all('Livraisons'), anos = Db_.all('Bons_Anomalies'), anoLignes = Db_.all('Bons_Anomalies_Lignes');
    const receptions = Db_.all('Receptions').filter(function (r) { return siteIds.indexOf(r.site_id) >= 0; })
      .sort(function (a, b) { return String(b.date) < String(a.date) ? -1 : 1; }).slice(0, 100)
      .map(function (r) {
        const bl = bls.find(function (x) { return x.bl_id === r.bl_id; }) || {}, ano = anos.find(function (x) { return x.reception_id === r.reception_id; });
        return Object.assign({}, r, { site_nom: siteName(r.site_id), receptionnaire_nom: userName_(users, r.receptionnaire_id), bl_numero: bl.numero || '',
          lignes: recLignes.filter(function (l) { return l.reception_id === r.reception_id; }).map(function (l) { return Object.assign({}, l, { designation: (prods[l.produit_id] || {}).designation, unite: (prods[l.produit_id] || {}).unite }); }),
          bon_anomalie: ano ? Object.assign({}, ano, { lignes: anoLignes.filter(function (l) { return l.bon_id === ano.bon_id; }).map(function (l) { return Object.assign({}, l, { designation: (prods[l.produit_id] || {}).designation, unite: (prods[l.produit_id] || {}).unite }); }) }) : null });
      });
    return { opsView: opsView, pending: pending, receptions: receptions, attendus: attendus_(siteIds, siteName, prods) };
  },

  save(s, p) {
    const bl = Db_.find('Livraisons', function (x) { return x.bl_id === p.bl_id; });
    if (!bl) fail_('Bon de livraison introuvable.');
    if (bl.statut !== 'EN_TRANSIT') fail_('Cette livraison a déjà été réceptionnée.');
    Auth_.assertSite_(s, bl.site_id);
    const blLignes = Db_.all('Livraisons_Lignes').filter(function (l) { return l.bl_id === bl.bl_id; });
    if (!Array.isArray(p.lignes) || p.lignes.length !== blLignes.length) fail_('Renseignez la réception pour chaque produit du bon.');
    const byProduit = {}; blLignes.forEach(function (l) { byProduit[l.produit_id] = l; });
    const lignes = [], ecarts = [];
    p.lignes.forEach(function (l, i) {
      const bll = byProduit[l.produit_id];
      if (!bll) fail_('Ligne ' + (i + 1) + ' : produit hors de ce bon de livraison.');
      const recu = num_(l.qte_recue, 'Ligne ' + (i + 1) + ' : la quantité reçue');
      const conforme = num_(l.qte_conforme, 'Ligne ' + (i + 1) + ' : la quantité conforme');
      if (recu === '' || conforme === '') fail_('Ligne ' + (i + 1) + ' : quantités obligatoires.');
      if (conforme > recu) fail_('Ligne ' + (i + 1) + ' : la quantité conforme ne peut pas dépasser la quantité reçue.');
      const ecart = round2_(Number(bll.quantite) - conforme);
      if (ecart > 0 && !str_(l.anomalie)) fail_('Ligne ' + (i + 1) + ' : précisez le motif de l\'écart (retour, avarie, manquant…).');
      lignes.push({ produit_id: bll.produit_id, qte_livree: bll.quantite, qte_recue: recu, qte_conforme: conforme, anomalie: str_(l.anomalie) });
      if (ecart > 0) ecarts.push({ produit_id: bll.produit_id, quantite: ecart, pu: bll.pu_majore, montant: round2_(ecart * bll.pu_majore), anomalie: str_(l.anomalie) });
    });
    const id = newId_('REC'), d = today_();
    Db_.insert('Receptions', { reception_id: id, bl_id: bl.bl_id, site_id: bl.site_id, date: d, receptionnaire_id: s.user_id, statut: ecarts.length ? 'AVEC_ECART' : 'CONFORME', commentaire: str_(p.commentaire) });
    Db_.insertMany('Receptions_Lignes', lignes.map(function (l) { return Object.assign({ ligne_id: newId_('RL'), reception_id: id }, l); }));
    Db_.insertMany('Mouvements_Stock', lignes.filter(function (l) { return l.qte_conforme > 0; }).map(function (l) {
      const bll = byProduit[l.produit_id];
      return { mvt_id: newId_('MVT'), date: d, lieu_type: 'SITE', site_id: bl.site_id, produit_id: l.produit_id, type_mvt: 'RECEPTION',
        quantite: l.qte_conforme, prix_unitaire: bll.pu_majore, montant: round2_(l.qte_conforme * bll.pu_majore), doc_type: 'RECEPTION', doc_id: id };
    }));
    if (ecarts.length) {
      const bonId = newId_('ANO'), numero = 'ANO-' + pad_(nextSeq_(Db_.all('Bons_Anomalies'), 'numero', 'ANO-'), 6);
      Db_.insert('Bons_Anomalies', { bon_id: bonId, type: 'RECEPTION', numero: numero, date: d, site_id: bl.site_id, reception_id: id,
        motif: ecarts.map(function (e) { return e.anomalie; }).join(' ; '), statut: 'OUVERT', total: round2_(ecarts.reduce(function (t, e) { return t + e.montant; }, 0)) });
      Db_.insertMany('Bons_Anomalies_Lignes', ecarts.map(function (e) { return { ligne_id: newId_('ANL'), bon_id: bonId, produit_id: e.produit_id, quantite: e.quantite, pu: e.pu, montant: e.montant }; }));
    }
    Db_.update('Livraisons', 'bl_id', bl.bl_id, { statut: 'RECEPTIONNEE' });
    // Une commande « En cours » attend encore une suite (achat puis 2e expédition), et une autre livraison peut être en route :
    // elle ne se clôture que lorsque plus rien n'est attendu.
    const cmd = Db_.find('Commandes', function (x) { return x.commande_id === bl.commande_id; });
    const autreEnRoute = Db_.all('Livraisons').some(function (x) { return x.commande_id === bl.commande_id && x.bl_id !== bl.bl_id && x.statut === 'EN_TRANSIT'; });
    if (cmd && cmd.statut !== 'EN_COURS' && !autreEnRoute) Db_.update('Commandes', 'commande_id', bl.commande_id, { statut: 'CLOTUREE' });
    audit_(s, 'CREATE', 'Receptions', id, { bl: bl.bl_id, ecarts: ecarts.length });
    return { reception_id: id, ecarts: ecarts.length };
  }
};
