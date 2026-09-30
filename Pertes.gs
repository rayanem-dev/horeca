/**
 * Pertes.gs — Pertes et gaspillage (manuel SOP-REST-001, article 18 : surproduction, retours assiettes, produits périmés ou détériorés,
 * erreurs de préparation, pertes lors du stockage).
 *
 * Une perte est une sortie de stock avec un MOTIF obligatoire. Elle est enregistrée comme une sortie de consommation (SORTIE_CONSO, document PERTE) :
 * le stock du site baisse et son coût entre dans la consommation, donc dans le PRJ du site, aux attachements et au tableau de bord.
 * Plat préparé non servi : la ligne porte sur une recette (portions × coût par portion de la fiche technique). Ses denrées ont déjà quitté le stock par le bon de sortie du menu et sont déjà dans le PRJ :
 * aucun mouvement de stock n'est créé (pas de double comptage) ; la valeur alimente seulement les états de gaspillage.
 * Les états (par motif, par site, taux de perte) isolent ensuite ce qui est perdu de ce qui a été servi. Une erreur de saisie se corrige par un inventaire.
 */
const PERTE_MOTIFS_ = { PERIME: 'Produit périmé', DETERIORE: 'Produit détérioré / avarié', SURPRODUCTION: 'Surproduction', RETOUR_ASSIETTES: 'Retours assiettes', NON_SERVI: 'Plat préparé non servi', ERREUR_PREPARATION: 'Erreur de préparation', PERTE_STOCKAGE: 'Casse / perte au stockage', AUTRE: 'Autre (préciser)' };

const Pertes_ = {
  // Coût d'une portion = somme des quantités de la fiche / base de personnes, valorisées au prix moyen (comme l'écran Recettes)
  coutPortion_(rid, pos, prods) {
    const r = Db_.find('Recettes', function (x) { return x.recette_id === rid; }); if (!r) return null;
    const base = Number(r.base_personnes) || 100;
    return r3_(Recettes_.lignes_(rid).reduce(function (t, l) { return t + Number(l.quantite) / base * puProduit_(pos, '', prods[l.produit_id] || {}); }, 0));
  },
  ensure_() { ensureAttSheets_(); },
  showPrix_(s) { return Auth_.can_(s, 'VOIR_PRIX_ACHAT', 'view') || Auth_.can_(s, 'VOIR_FINANCES', 'view') || Auth_.can_(s, 'PERTES', 'edit'); },

  bootstrap(s, p) {
    this.ensure_();
    const sites = Auth_.visibleSites_(s).filter(function (x) { return toBool_(x.actif); }), ids = sites.map(function (x) { return x.site_id; }), noms = {};
    Db_.all('Sites').forEach(function (x) { noms[x.site_id] = x.nom; });
    const du = isDate_(p && p.du) ? p.du : today_().slice(0, 8) + '01', au = isDate_(p && p.au) ? p.au : today_();
    if (au < du) fail_('La date de fin doit être postérieure à la date de début.');
    const siteId = str_(p && p.site_id); if (siteId) Auth_.assertSite_(s, siteId);
    const cibles = siteId ? [siteId] : ids, prix = this.showPrix_(s), prods = {}; Db_.all('Catalogue_Produits').forEach(function (x) { prods[x.produit_id] = x; });
    const users = Db_.all('Users');
    const recs = {}; Db_.all('Recettes').forEach(function (x) { recs[x.recette_id] = x; });
    const lignes = Db_.all('Pertes').filter(function (x) { const d = String(x.date).slice(0, 10); return d >= du && d <= au && cibles.indexOf(x.site_id) >= 0; })
      .sort(function (a, b) { return String(b.date) < String(a.date) ? -1 : 1; }).map(function (x) {
        const pr = prods[x.produit_id] || {};
        return { perte_id: x.perte_id, date: String(x.date).slice(0, 10), site_id: x.site_id, site_nom: noms[x.site_id] || x.site_id, produit: x.recette_id ? 'Plat : ' + ((recs[x.recette_id] || {}).nom || x.recette_id) : (pr.designation || x.produit_id), unite: x.recette_id ? 'portion(s)' : (pr.unite || ''), quantite: Number(x.quantite),
          motif: x.motif, motif_lib: PERTE_MOTIFS_[x.motif] || x.motif, commentaire: x.commentaire, montant: prix ? Number(x.montant || 0) : '', saisi_par_nom: userName_(users, x.saisi_par) };
      });
    const parMotif = {}, parSite = {};
    lignes.forEach(function (l) {
      const m = parMotif[l.motif] || (parMotif[l.motif] = { motif: l.motif, libelle: l.motif_lib, valeur: 0, lignes: 0 }); m.valeur = round2_(m.valeur + (Number(l.montant) || 0)); m.lignes++;
      const t = parSite[l.site_id] || (parSite[l.site_id] = { site_id: l.site_id, nom: l.site_nom, valeur: 0, lignes: 0 }); t.valeur = round2_(t.valeur + (Number(l.montant) || 0)); t.lignes++;
    });
    let conso = 0; cibles.forEach(function (sid) { const c = movementsValByType_(sid, du, au, ['SORTIE_CONSO']); conso += c.denrees + c.boissons + c.pde; });
    const total = round2_(lignes.reduce(function (t, l) { return t + (Number(l.montant) || 0); }, 0));
    return { motifs: PERTE_MOTIFS_, sites: sites.map(function (x) { return { site_id: x.site_id, nom: x.nom }; }), du: du, au: au, lignes: lignes, showPrix: prix, canEdit: Auth_.can_(s, 'PERTES', 'edit'),
      resume: { total: prix ? total : '', conso: prix ? round2_(conso) : '', taux: prix && conso > 0 ? round2_(total / conso * 100) : null, nb: lignes.length,
        par_motif: Object.keys(parMotif).map(function (k) { return parMotif[k]; }).sort(function (a, b) { return b.valeur - a.valeur; }), par_site: Object.keys(parSite).map(function (k) { return parSite[k]; }).sort(function (a, b) { return b.valeur - a.valeur; }) },
      plats: Db_.all('Recettes').filter(function (x) { return toBool_(x.actif); }).map(function (x) { return { recette_id: x.recette_id, nom: x.nom }; }),
      produits: Db_.all('Catalogue_Produits').filter(function (x) { return toBool_(x.actif); }).map(function (x) { return { produit_id: x.produit_id, code: x.code, designation: x.designation, unite: x.unite }; }) };
  },

  // Stock du site (pour aider la saisie : on ne peut pas perdre plus que ce qu'il y a en stock)
  stock(s, p) {
    const siteId = str_(p.site_id); Auth_.assertSite_(s, siteId);
    return Stock_.balance('SITE', siteId);
  },

  saisir(s, p) {
    this.ensure_();
    if (!Auth_.can_(s, 'PERTES', 'edit')) fail_('Vous n\'avez pas le droit de déclarer une perte.');
    const siteId = str_(p.site_id); if (!Db_.find('Sites', function (x) { return x.site_id === siteId && toBool_(x.actif); })) fail_('Site invalide.');
    Auth_.assertSite_(s, siteId);
    const date = str_(p.date) || today_(); if (!isDate_(date)) fail_('Date invalide.'); if (date > today_()) fail_('La date ne peut pas être dans le futur.');
    if (!Array.isArray(p.lignes) || !p.lignes.length) fail_('Ajoutez au moins un produit perdu.');
    const prods = {}; Db_.all('Catalogue_Produits').forEach(function (x) { prods[x.produit_id] = x; });
    const bal = Stock_.balance('SITE', siteId), pos = Stock_.positions(), dejaSorti = {};
    const lignes = p.lignes.map(function (l, i) {
      const q = pos_(l.quantite, 'Ligne ' + (i + 1) + ' : la quantité'), motif = str_(l.motif), com = str_(l.commentaire);
      if (!PERTE_MOTIFS_[motif]) fail_('Ligne ' + (i + 1) + ' : choisissez le motif de la perte.');
      if (motif === 'AUTRE' && !com) fail_('Ligne ' + (i + 1) + ' : précisez le motif « Autre » dans le commentaire.');
      if (str_(l.recette_id)) { // plat préparé non servi : pas de mouvement de stock (déjà sorti avec le menu)
        const pu = Pertes_.coutPortion_(str_(l.recette_id), pos, prods); if (pu == null) fail_('Ligne ' + (i + 1) + ' : plat inconnu.');
        return { produit_id: '', recette_id: str_(l.recette_id), quantite: q, motif: motif, commentaire: com, pu: pu, montant: round2_(q * pu), plat: true };
      }
      const pr = prods[l.produit_id]; if (!pr || !toBool_(pr.actif)) fail_('Ligne ' + (i + 1) + ' : produit inconnu ou inactif.');
      dejaSorti[pr.produit_id] = (dejaSorti[pr.produit_id] || 0) + q;
      if (dejaSorti[pr.produit_id] > (bal[pr.produit_id] || 0) + 0.0005) fail_('Stock insuffisant pour « ' + pr.designation + ' » (' + (bal[pr.produit_id] || 0) + ' ' + pr.unite + ' en stock).');
      const pu = puProduit_(pos, siteId, pr);
      return { produit_id: pr.produit_id, recette_id: '', quantite: q, motif: motif, commentaire: com, pu: pu, montant: round2_(q * pu) };
    });
    const rows = lignes.map(function (l) { const o = Object.assign({ perte_id: newId_('PTE'), date: date, site_id: siteId, saisi_par: s.user_id, created_at: now_() }, l); delete o.plat; return o; });
    Db_.insertMany('Pertes', rows);
    Db_.insertMany('Mouvements_Stock', rows.filter(function (r) { return r.produit_id; }).map(function (r) {
      return { mvt_id: newId_('MVT'), date: date, lieu_type: 'SITE', site_id: siteId, produit_id: r.produit_id, type_mvt: 'SORTIE_CONSO', quantite: -r.quantite, prix_unitaire: r.pu, montant: round2_(-r.montant), repas_type: '', doc_type: 'PERTE', doc_id: r.perte_id };
    }));
    audit_(s, 'CREATE', 'Pertes', siteId, { lignes: rows.length, valeur: round2_(rows.reduce(function (t, r) { return t + r.montant; }, 0)) });
    return { lignes: rows.length, valeur: this.showPrix_(s) ? round2_(rows.reduce(function (t, r) { return t + r.montant; }, 0)) : '' };
  }
};
