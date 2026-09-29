/**
 * Finance.gs — Module « Finances & paiements » (Service Financier, DAF).
 *
 * Le DAF a une visibilité globale sur les flux financiers : valeur des achats, valorisation du stock, engagements de dépenses
 * (bons de commande pas encore livrés), factures fournisseurs et dettes. Il est le SEUL à enregistrer un paiement
 * (Achats_.addReglement contrôle le rôle) : l'Achat et la Cellule Opération ne gèrent aucun règlement.
 * Ce service ne fait que lire ; l'enregistrement d'un paiement passe par l'action achats.addReglement.
 */
const BC_ENGAGES_ = ['A_VALIDER', 'ATTENTE_GERANT', 'VALIDE', 'COMMANDE', 'PARTIEL'];
const BC_STATUTS_LIBELLES_ = { BROUILLON: 'Brouillon', A_VALIDER: 'À valider (cellule opération)', ATTENTE_GERANT: 'En attente d\'approbation du Gérant', VALIDE: 'Validé, à envoyer',
  COMMANDE: 'Commandé', PARTIEL: 'Partiellement reçu', RECU: 'Reçu', CLOS: 'Clos (reliquat abandonné)', ANNULE: 'Annulé' };

const Paiements_ = {
  // Factures (achats non annulés) avec ce qui a été payé, le reste et l'échéance
  factures_() {
    const fournisseurs = {}; Db_.all('Fournisseurs').forEach(function (f) { fournisseurs[f.fournisseur_id] = f; });
    const sites = {}; Db_.all('Sites').forEach(function (x) { sites[x.site_id] = x.nom; });
    const regs = Db_.all('Reglements'), payes = {}, echeances = {};
    regs.forEach(function (r) {
      if (r.statut === 'PAYE') payes[r.achat_id] = round2_((payes[r.achat_id] || 0) + Number(r.montant));
      else if (r.statut === 'PREVU') { const e = String(r.echeance).slice(0, 10); if (e && (!echeances[r.achat_id] || e < echeances[r.achat_id])) echeances[r.achat_id] = e; }
    });
    const auj = today_();
    return Db_.all('Achats').filter(function (a) { return a.statut_reglement !== 'ANNULE'; }).map(function (a) {
      const paye = payes[a.achat_id] || 0, reste = Math.max(0, round2_(Number(a.total) - paye)), ech = reste > 0 ? (echeances[a.achat_id] || '') : '';
      return { achat_id: a.achat_id, date: String(a.date).slice(0, 10), fournisseur_id: a.fournisseur_id, fournisseur_nom: (fournisseurs[a.fournisseur_id] || {}).nom || '',
        num_document: a.num_document, destination: a.type_achat === 'CENTRAL' ? 'Magasin Central' : 'Achat local — ' + (sites[a.site_id] || a.site_id),
        total: round2_(Number(a.total)), paye: paye, reste: reste, echeance: ech, en_retard: reste > 0 && !!ech && ech < auj,
        statut: reste <= 0.005 ? 'PAYE' : paye > 0 ? 'PARTIEL' : 'A_PAYER' };
    }).sort(function (a, b) { return String(b.date) < String(a.date) ? -1 : 1; });
  },

  echeancesDepassees_() { return this.factures_().filter(function (f) { return f.en_retard; }).length; },

  bootstrap(s) {
    const factures = this.factures_(), users = Db_.all('Users'), achats = {};
    factures.forEach(function (f) { achats[f.achat_id] = f; });
    const reglements = Db_.all('Reglements').filter(function (r) { return r.statut === 'PAYE' && achats[r.achat_id]; }).map(function (r) {
      const f = achats[r.achat_id];
      return { reglement_id: r.reglement_id, achat_id: r.achat_id, date: String(r.date).slice(0, 10), montant: round2_(Number(r.montant)), mode_paiement: r.mode_paiement, num_piece: r.num_piece,
        fournisseur_nom: f.fournisseur_nom, num_document: f.num_document, total_facture: f.total, saisi_par_nom: userName_(users, r.saisi_par) };
    }).sort(function (a, b) { return String(b.date) < String(a.date) ? -1 : 1; });

    // Engagements de dépenses : bons de commande en circuit ou livrés en partie seulement ; on engage ce qui reste à recevoir
    const fNom = {}; Db_.all('Fournisseurs').forEach(function (f) { fNom[f.fournisseur_id] = f.nom; });
    let engagements = [];
    try {
      const lignes = Db_.all('Bons_Commande_Lignes');
      engagements = Db_.all('Bons_Commande').filter(function (b) { return BC_ENGAGES_.indexOf(b.statut) >= 0; }).map(function (b) {
        const ls = lignes.filter(function (l) { return l.bc_id === b.bc_id; });
        const total = round2_(ls.reduce(function (t, l) { return t + Number(l.quantite) * Number(l.prix_unitaire || 0); }, 0));
        const reste = round2_(ls.reduce(function (t, l) { return t + Math.max(0, Number(l.quantite) - Number(l.qte_recue || 0)) * Number(l.prix_unitaire || 0); }, 0));
        return { bc_id: b.bc_id, numero: b.numero, date: String(b.date).slice(0, 10), fournisseur_nom: fNom[b.fournisseur_id] || '', statut: b.statut, statut_libelle: BC_STATUTS_LIBELLES_[b.statut],
          montant: total, engage: b.statut === 'PARTIEL' ? reste : total, gerant_requis: toBool_(b.gerant_requis) };
      }).sort(function (a, b) { return String(b.numero) < String(a.numero) ? -1 : 1; });
    } catch (e) { engagements = []; }

    // Valorisation du stock (Magasin Central + sites), au coût moyen d'entrée
    const pos = Stock_.positions(), prods = {}; Db_.all('Catalogue_Produits').forEach(function (p) { prods[p.produit_id] = p; });
    const valeur = function (b) { return round2_(Object.keys(b || {}).reduce(function (t, pid) { const x = b[pid], pr = prods[pid] || {}; return t + x.q * (x.pu != null ? x.pu : Number(pr.prix_reference || 0)); }, 0)); };
    const sitesNom = {}; Db_.all('Sites').forEach(function (x) { sitesNom[x.site_id] = x.nom; });
    const valorisation = [{ lieu: 'Magasin Central', valeur: valeur(pos['CENTRAL|']) }];
    Object.keys(pos).filter(function (k) { return k.indexOf('SITE|') === 0; }).forEach(function (k) { valorisation.push({ lieu: sitesNom[k.slice(5)] || k.slice(5), valeur: valeur(pos[k]) }); });

    const mois = today_().slice(0, 7), somme = function (arr, f) { return round2_(arr.reduce(function (t, x) { return t + f(x); }, 0)); };
    const parFour = {};
    factures.forEach(function (f) { const o = parFour[f.fournisseur_nom] || (parFour[f.fournisseur_nom] = { fournisseur: f.fournisseur_nom, achats: 0, paye: 0, reste: 0, engage: 0 }); o.achats = round2_(o.achats + f.total); o.paye = round2_(o.paye + f.paye); o.reste = round2_(o.reste + f.reste); });
    engagements.forEach(function (e) { const o = parFour[e.fournisseur_nom] || (parFour[e.fournisseur_nom] = { fournisseur: e.fournisseur_nom || '—', achats: 0, paye: 0, reste: 0, engage: 0 }); o.engage = round2_(o.engage + e.engage); });
    return {
      canPay: s.role === 'DAF', seuil: BonsCommande_.seuil_(),
      synthese: { achats_mois: somme(factures.filter(function (f) { return f.date.slice(0, 7) === mois; }), function (f) { return f.total; }), achats_total: somme(factures, function (f) { return f.total; }),
        dettes: somme(factures, function (f) { return f.reste; }), echeances_depassees: factures.filter(function (f) { return f.en_retard; }).length,
        montant_en_retard: somme(factures.filter(function (f) { return f.en_retard; }), function (f) { return f.reste; }),
        engagements: somme(engagements, function (e) { return e.engage; }), stock: somme(valorisation, function (v) { return v.valeur; }), paye_mois: somme(reglements.filter(function (r) { return r.date.slice(0, 7) === mois; }), function (r) { return r.montant; }) },
      factures: factures, reglements: reglements, engagements: engagements, valorisation: valorisation,
      par_fournisseur: Object.keys(parFour).map(function (k) { return parFour[k]; }).sort(function (a, b) { return b.reste + b.engage - a.reste - a.engage; })
    };
  }
};
