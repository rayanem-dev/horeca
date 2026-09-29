/**
 * BonsCommande.gs — Module 2 : bons de commande fournisseurs, générés depuis les demandes d'achat approuvées.
 *
 * Flux : Demandes d'achat approuvées (tous sites) → « À commander » → génération de bons en BROUILLON,
 *        groupés par fournisseur (règles produit/famille) ou, à défaut, par famille de produits →
 *        le Service Achat corrige (ajoute, modifie, supprime des lignes, choisit le fournisseur) →
 *        COMMANDE (envoyé au fournisseur) → RECU (crée l'achat du Magasin Central : le stock arrive).
 *
 * Livraison partielle : « Réceptionner » peut être répété. Le bon reste PARTIEL (avec le reste à recevoir par ligne) tant
 * que tout n'est pas arrivé, et devient RECU une fois complet. Si le fournisseur ne livrera jamais le reste,
 * « Clôturer le reliquat » ferme le bon (CLOS). Chaque livraison crée son propre achat du Magasin Central.
 *
 * Chaque ligne de demande d'achat n'est reprise que dans UN bon (table Bons_Commande_Sources) : c'est ce qui
 * empêche de commander deux fois la même pénurie, et qui permet de retrouver quels sites sont derrière une ligne.
 * Supprimer une ligne d'un brouillon (ou le brouillon entier, ou annuler le bon) libère les demandes concernées.
 */
const BonsCommande_ = {
  // ─────────── Aides ───────────
  get_(id) {
    const b = Db_.find('Bons_Commande', function (x) { return x.bc_id === id; });
    if (!b) fail_('Bon de commande introuvable.');
    return b;
  },

  // Lecture tolérante : renvoie [] si l'onglet n'existe pas encore (migration pas rejouée)
  safeAll_(name) { try { return Db_.all(name); } catch (e) { return []; } },

  // Lignes de demandes approuvées qui ne sont encore reprises dans aucun bon
  pending_() {
    const covered = {};
    Db_.all('Bons_Commande_Sources').forEach(function (x) { covered[x.ligne_demande_id] = true; });
    const approuvees = {};
    Db_.all('Demandes_Achat').forEach(function (d) { if (d.statut === 'APPROUVEE') approuvees[d.demande_id] = d; });
    return Db_.all('Demandes_Achat_Lignes').filter(function (l) { return approuvees[l.demande_id] && !covered[l.ligne_id]; })
      .map(function (l) {
        const d = approuvees[l.demande_id];
        return { ligne_id: l.ligne_id, demande_id: d.demande_id, demande_numero: d.numero, site_id: d.site_id, produit_id: l.produit_id, quantite: Number(l.quantite) };
      });
  },

  // Fournisseur habituel d'un produit : règle « produit » d'abord, puis règle « famille », sinon aucun
  fournisseurPour_(regles, actifs, pr) {
    const ok = function (r) { return toBool_(r.actif) && actifs[r.fournisseur_id]; };
    const rp = regles.find(function (r) { return r.portee === 'PRODUIT' && r.cible_id === pr.produit_id && ok(r); });
    if (rp) return rp.fournisseur_id;
    const rf = regles.find(function (r) { return r.portee === 'FAMILLE' && r.cible_id === pr.categorie_id && ok(r); });
    return rf ? rf.fournisseur_id : '';
  },

  // Dernier prix payé à chaque fournisseur pour chaque produit : { 'fournisseur|produit': prix }
  lastPrices_() {
    const achats = {};
    Db_.all('Achats').forEach(function (a) { if (a.statut_reglement !== 'ANNULE') achats[a.achat_id] = a; });
    const idx = {};
    Db_.all('Achats_Lignes').filter(function (l) { return achats[l.achat_id]; })
      .sort(function (a, b) { return String(achats[a.achat_id].date) < String(achats[b.achat_id].date) ? -1 : 1; })
      .forEach(function (l) { idx[achats[l.achat_id].fournisseur_id + '|' + l.produit_id] = Number(l.prix_achat_reel); });
    return idx;
  },

  // Regroupe les lignes en attente en « futurs bons » : un par fournisseur, ou par famille quand aucune règle ne s'applique
  plan_(pending) {
    const prods = {}; Db_.all('Catalogue_Produits').forEach(function (x) { prods[x.produit_id] = x; });
    const actifs = {}; Db_.all('Fournisseurs').forEach(function (f) { if (toBool_(f.actif)) actifs[f.fournisseur_id] = f; });
    const regles = Db_.all('Regles_Fournisseur'), self = this, groups = {}, order = [];
    pending.forEach(function (l) {
      const pr = prods[l.produit_id]; if (!pr) return;
      const f = self.fournisseurPour_(regles, actifs, pr), key = f ? 'F:' + f : 'C:' + pr.categorie_id;
      if (!groups[key]) { groups[key] = { fournisseur_id: f, famille_id: f ? '' : pr.categorie_id, items: [] }; order.push(key); }
      groups[key].items.push(l);
    });
    return order.map(function (k) { return groups[k]; });
  },

  // Brouillon existant dans lequel un groupe doit être fusionné (même fournisseur, ou même famille sans fournisseur)
  draftFor_(g) {
    return Db_.all('Bons_Commande').find(function (b) {
      return b.statut === 'BROUILLON' && (g.fournisseur_id ? b.fournisseur_id === g.fournisseur_id : (!b.fournisseur_id && b.famille_id === g.famille_id));
    }) || null;
  },

  // Agrège par produit : [{ produit_id, quantite, detail:[{site_id, demande_numero, quantite}] }]
  byProduit_(items) {
    const m = {}, out = [];
    items.forEach(function (l) {
      if (!m[l.produit_id]) { m[l.produit_id] = { produit_id: l.produit_id, quantite: 0, detail: [] }; out.push(m[l.produit_id]); }
      m[l.produit_id].quantite = round2_(m[l.produit_id].quantite + l.quantite);
      m[l.produit_id].detail.push({ site_id: l.site_id, demande_numero: l.demande_numero, quantite: l.quantite });
    });
    return out;
  },

  // Demande d'achat → numéros des bons qui la couvrent (affichage dans « Demandes d'achat »). Silencieux si le module n'est pas migré.
  couverture_() {
    try {
      const bcs = {}; Db_.all('Bons_Commande').forEach(function (b) { bcs[b.bc_id] = b; });
      const out = {};
      Db_.all('Bons_Commande_Sources').forEach(function (x) {
        const b = bcs[x.bc_id]; if (!b) return;
        const o = out[x.demande_id] || (out[x.demande_id] = { numeros: [] });
        if (o.numeros.indexOf(b.numero) < 0) o.numeros.push(b.numero);
      });
      return out;
    } catch (e) { return {}; }
  },

  // ─────────── Lecture ───────────
  bootstrap(s) {
    const prods = {}; Db_.all('Catalogue_Produits').forEach(function (x) { prods[x.produit_id] = x; });
    const cats = {}; Db_.all('Categories').forEach(function (c) { cats[c.categorie_id] = c; });
    const sites = {}; Db_.all('Sites').forEach(function (x) { sites[x.site_id] = x.nom; });
    const fournisseurs = Db_.all('Fournisseurs'), fNom = {}; fournisseurs.forEach(function (f) { fNom[f.fournisseur_id] = f.nom; });
    const self = this;

    const prodInfo = function (id) { const p = prods[id] || {}; return { designation: p.designation || id, unite: p.unite || '', categorie: (cats[p.categorie_id] || {}).libelle || '' }; };

    const aCommander = this.plan_(this.pending_()).map(function (g) {
      const d = self.draftFor_(g);
      return { fournisseur_id: g.fournisseur_id, fournisseur_nom: fNom[g.fournisseur_id] || '', famille_id: g.famille_id, famille_libelle: (cats[g.famille_id] || {}).libelle || '',
        fusion_avec: d ? d.numero : '',
        lignes: self.byProduit_(g.items).map(function (l) {
          return Object.assign({ produit_id: l.produit_id, quantite: l.quantite }, prodInfo(l.produit_id),
            { detail: l.detail.map(function (x) { return { site_nom: sites[x.site_id] || x.site_id, demande_numero: x.demande_numero, quantite: x.quantite }; }) });
        }) };
    });

    const lignes = Db_.all('Bons_Commande_Lignes'), sources = Db_.all('Bons_Commande_Sources'), livraisons = this.safeAll_('Bons_Commande_Receptions');
    const bons = Db_.all('Bons_Commande').sort(function (a, b) { return String(b.numero) < String(a.numero) ? -1 : 1; }).slice(0, 200).map(function (b) {
      const ls = lignes.filter(function (l) { return l.bc_id === b.bc_id; }).map(function (l) {
        const rep = {};
        sources.filter(function (x) { return x.bc_id === b.bc_id && x.produit_id === l.produit_id; })
          .forEach(function (x) { const n = sites[x.site_id] || x.site_id; rep[n] = round2_((rep[n] || 0) + Number(x.quantite)); });
        const recu = Number(l.qte_recue || 0);
        return Object.assign({}, l, prodInfo(l.produit_id), { montant: round2_(Number(l.quantite) * Number(l.prix_unitaire || 0)), recu: recu, reste: Math.max(0, round2_(Number(l.quantite) - recu)),
          repartition: Object.keys(rep).map(function (n) { return { site_nom: n, quantite: rep[n] }; }) });
      });
      const familles = []; ls.forEach(function (l) { if (l.categorie && familles.indexOf(l.categorie) < 0) familles.push(l.categorie); });
      return Object.assign({}, b, { fournisseur_nom: fNom[b.fournisseur_id] || '', famille_libelle: (cats[b.famille_id] || {}).libelle || '',
        familles: familles, lignes: ls, receptions: livraisons.filter(function (x) { return x.bc_id === b.bc_id; }).sort(function (x, y) { return String(x.date) < String(y.date) ? -1 : 1; }),
        total: round2_(ls.reduce(function (t, l) { return t + l.montant; }, 0)) });
    });

    return {
      showFinance: Auth_.can_(s, 'VOIR_FINANCES', 'view'),
      aCommander: aCommander, bons: bons,
      regles: Db_.all('Regles_Fournisseur').filter(function (r) { return toBool_(r.actif); }),
      fournisseurs: fournisseurs,
      categories: Object.keys(cats).map(function (k) { return cats[k]; }).filter(function (c) { return toBool_(c.actif); }).sort(function (a, b) { return a.ordre - b.ordre; }),
      produits: Object.keys(prods).map(function (k) { return prods[k]; }).filter(function (p) { return toBool_(p.actif); })
        .map(function (p) { return { produit_id: p.produit_id, code: p.code, designation: p.designation, unite: p.unite, categorie_id: p.categorie_id, prix_reference: p.prix_reference }; })
    };
  },

  // ─────────── Génération ───────────
  generate(s) {
    const pending = this.pending_();
    if (!pending.length) fail_('Aucune demande d\'achat approuvée en attente de commande.');
    const groups = this.plan_(pending), prix = this.lastPrices_(), prods = {};
    Db_.all('Catalogue_Produits').forEach(function (x) { prods[x.produit_id] = x; });
    const all = Db_.all('Bons_Commande');
    let seq = nextSeq_(all, 'numero', 'BC-'), created = 0, completed = 0, lignesN = 0, sansFournisseur = 0;
    const self = this, d = today_();

    groups.forEach(function (g) {
      const agg = self.byProduit_(g.items);
      let bc = self.draftFor_(g), lignes = [];
      const merged = !!bc;
      if (bc) {
        lignes = Db_.all('Bons_Commande_Lignes').filter(function (l) { return l.bc_id === bc.bc_id; });
        completed++;
      } else {
        bc = { bc_id: newId_('BC'), numero: 'BC-' + pad_(seq++, 6), date: d, fournisseur_id: g.fournisseur_id, famille_id: g.famille_id, statut: 'BROUILLON',
          commentaire: '', created_by: s.user_id, updated_at: now_() };
        Db_.insert('Bons_Commande', bc);
        created++;
        if (!g.fournisseur_id) sansFournisseur++;
      }
      const byProd = {}; lignes.forEach(function (l) { byProd[l.produit_id] = l; });
      agg.forEach(function (a) {
        if (byProd[a.produit_id]) byProd[a.produit_id] = Object.assign({}, byProd[a.produit_id], { quantite: round2_(Number(byProd[a.produit_id].quantite) + a.quantite) });
        else {
          const pu = prix[g.fournisseur_id + '|' + a.produit_id];
          byProd[a.produit_id] = { ligne_id: newId_('BCL'), bc_id: bc.bc_id, produit_id: a.produit_id, quantite: a.quantite,
            prix_unitaire: pu != null ? pu : Number((prods[a.produit_id] || {}).prix_reference || 0), qte_recue: '' };
        }
      });
      const newLines = Object.keys(byProd).map(function (k) { return byProd[k]; });
      Db_.replace('Bons_Commande_Lignes', function (o) { return o.bc_id === bc.bc_id; }, newLines);
      Db_.insertMany('Bons_Commande_Sources', g.items.map(function (l) {
        return { source_id: newId_('BCS'), bc_id: bc.bc_id, demande_id: l.demande_id, ligne_demande_id: l.ligne_id, produit_id: l.produit_id, site_id: l.site_id, quantite: l.quantite };
      }));
      if (merged) Db_.update('Bons_Commande', 'bc_id', bc.bc_id, { updated_at: now_() });
      lignesN += agg.length;
      audit_(s, 'GENERATE', 'Bons_Commande', bc.bc_id, { produits: agg.length, demandes: g.items.length });
    });
    return { crees: created, completes: completed, lignes: lignesN, sans_fournisseur: sansFournisseur };
  },

  // ─────────── Édition d'un brouillon (création manuelle si pas de bc_id) ───────────
  cleanLignes_(arr) {
    if (!Array.isArray(arr) || !arr.length) fail_('Ajoutez au moins une ligne.');
    const prods = {}; Db_.all('Catalogue_Produits').forEach(function (x) { prods[x.produit_id] = x; });
    const seen = {};
    return arr.map(function (l, i) {
      const pr = prods[l.produit_id];
      if (!pr || !toBool_(pr.actif)) fail_('Ligne ' + (i + 1) + ' : produit inconnu ou inactif.');
      if (seen[pr.produit_id]) fail_('Ligne ' + (i + 1) + ' : « ' + pr.designation + ' » figure déjà sur ce bon. Regroupez les quantités sur une seule ligne.');
      seen[pr.produit_id] = true;
      const q = pos_(l.quantite, 'Ligne ' + (i + 1) + ' : la quantité');
      const raw = l.prix_unitaire === '' || l.prix_unitaire == null ? 0 : Number(String(l.prix_unitaire).replace(',', '.'));
      if (isNaN(raw) || raw < 0) fail_('Ligne ' + (i + 1) + ' : prix unitaire invalide.');
      return { produit_id: pr.produit_id, quantite: q, prix_unitaire: raw };
    });
  },

  save(s, p) {
    const lignes = this.cleanLignes_(p.lignes);
    let fournisseurId = str_(p.fournisseur_id);
    if (fournisseurId) {
      const f = Db_.find('Fournisseurs', function (x) { return x.fournisseur_id === fournisseurId; });
      if (!f || !toBool_(f.actif)) fail_('Choisissez un fournisseur actif.');
    }
    const date = p.date && isDate_(p.date) ? p.date : today_(), commentaire = str_(p.commentaire).slice(0, 300);
    let bc;
    if (p.bc_id) {
      bc = this.get_(p.bc_id);
      if (bc.statut !== 'BROUILLON') fail_('Seul un bon en brouillon peut être modifié. Rouvrez-le d\'abord.');
      const keep = {}; lignes.forEach(function (l) { keep[l.produit_id] = true; });
      // Une ligne retirée libère les demandes qu'elle couvrait : elles redeviennent « à commander »
      Db_.replace('Bons_Commande_Sources', function (o) { return o.bc_id === bc.bc_id && !keep[o.produit_id]; }, []);
      Db_.update('Bons_Commande', 'bc_id', bc.bc_id, { fournisseur_id: fournisseurId, date: date, commentaire: commentaire, updated_at: now_() });
    } else {
      bc = { bc_id: newId_('BC'), numero: 'BC-' + pad_(nextSeq_(Db_.all('Bons_Commande'), 'numero', 'BC-'), 6), date: date, fournisseur_id: fournisseurId, famille_id: '',
        statut: 'BROUILLON', commentaire: commentaire, created_by: s.user_id, updated_at: now_() };
      Db_.insert('Bons_Commande', bc);
    }
    const old = {}; Db_.all('Bons_Commande_Lignes').filter(function (l) { return l.bc_id === bc.bc_id; }).forEach(function (l) { old[l.produit_id] = l; });
    Db_.replace('Bons_Commande_Lignes', function (o) { return o.bc_id === bc.bc_id; }, lignes.map(function (l) {
      return { ligne_id: old[l.produit_id] ? old[l.produit_id].ligne_id : newId_('BCL'), bc_id: bc.bc_id, produit_id: l.produit_id, quantite: l.quantite, prix_unitaire: l.prix_unitaire, qte_recue: '' };
    }));
    audit_(s, p.bc_id ? 'UPDATE' : 'CREATE', 'Bons_Commande', bc.bc_id, { lignes: lignes.length });
    return { bc_id: bc.bc_id, numero: bc.numero };
  },

  // Supprime définitivement un brouillon ; ses demandes d'achat redeviennent « à commander »
  remove(s, p) {
    const bc = this.get_(p.bc_id);
    if (bc.statut !== 'BROUILLON') fail_('Seul un brouillon peut être supprimé. Un bon déjà envoyé s\'annule.');
    Db_.replace('Bons_Commande_Lignes', function (o) { return o.bc_id === bc.bc_id; }, []);
    Db_.replace('Bons_Commande_Sources', function (o) { return o.bc_id === bc.bc_id; }, []);
    Db_.replace('Bons_Commande', function (o) { return o.bc_id === bc.bc_id; }, []);
    audit_(s, 'DELETE', 'Bons_Commande', bc.bc_id, { numero: bc.numero });
    return true;
  },

  // ─────────── Cycle de vie ───────────
  send(s, p) {
    const bc = this.get_(p.bc_id);
    if (bc.statut !== 'BROUILLON') fail_('Ce bon n\'est plus en brouillon.');
    if (!bc.fournisseur_id) fail_('Choisissez le fournisseur (et enregistrez) avant de marquer le bon comme commandé.');
    if (!Db_.all('Bons_Commande_Lignes').some(function (l) { return l.bc_id === bc.bc_id; })) fail_('Ce bon ne contient aucune ligne.');
    Db_.update('Bons_Commande', 'bc_id', bc.bc_id, { statut: 'COMMANDE', date_envoi: today_(), updated_at: now_() });
    audit_(s, 'SEND', 'Bons_Commande', bc.bc_id);
    return true;
  },

  reopen(s, p) {
    const bc = this.get_(p.bc_id);
    if (bc.statut !== 'COMMANDE') fail_('Seul un bon envoyé peut être rouvert.');
    Db_.update('Bons_Commande', 'bc_id', bc.bc_id, { statut: 'BROUILLON', date_envoi: '', updated_at: now_() });
    audit_(s, 'REOPEN', 'Bons_Commande', bc.bc_id);
    return true;
  },

  cancel(s, p) {
    const bc = this.get_(p.bc_id);
    if (bc.statut === 'PARTIEL') fail_('Une livraison a déjà eu lieu : clôturez le reliquat au lieu d\'annuler le bon.');
    if (bc.statut !== 'COMMANDE' && bc.statut !== 'BROUILLON') fail_('Ce bon ne peut plus être annulé.');
    Db_.replace('Bons_Commande_Sources', function (o) { return o.bc_id === bc.bc_id; }, []); // libère les demandes d'achat
    Db_.update('Bons_Commande', 'bc_id', bc.bc_id, { statut: 'ANNULE', updated_at: now_() });
    audit_(s, 'CANCEL', 'Bons_Commande', bc.bc_id, { motif: str_(p.motif) });
    return true;
  },

  // Livraison reçue (totale ou partielle) : crée l'achat du Magasin Central (donc l'entrée en stock).
  // Le bon devient RECU quand chaque ligne est complète, sinon PARTIEL avec le reste à recevoir.
  receive(s, p) {
    const bc = this.get_(p.bc_id);
    if (bc.statut !== 'COMMANDE' && bc.statut !== 'PARTIEL') fail_('Seul un bon commandé (ou partiellement reçu) peut être réceptionné.');
    const lignes = Db_.all('Bons_Commande_Lignes').filter(function (l) { return l.bc_id === bc.bc_id; }), inp = {};
    (p.lignes || []).forEach(function (l) { inp[l.ligne_id] = l; });
    const val = function (v, def, label) {
      if (v === '' || v == null) return def;
      const n = Number(String(v).replace(',', '.'));
      if (isNaN(n) || n < 0) fail_(label + ' invalide.');
      return n;
    };
    const achatLignes = [], maj = lignes.map(function (l, i) {
      const deja = Number(l.qte_recue || 0), reste = Math.max(0, round2_(Number(l.quantite) - deja)), x = inp[l.ligne_id] || {};
      const q = val(x.quantite, reste, 'Ligne ' + (i + 1) + ' : la quantité reçue'), pu = val(x.prix_achat_reel, Number(l.prix_unitaire), 'Ligne ' + (i + 1) + ' : le prix');
      if (q > 0) achatLignes.push({ produit_id: l.produit_id, quantite: q, prix_achat_reel: pu });
      return Object.assign({}, l, { qte_recue: round2_(deja + q) });
    });
    if (!achatLignes.length) fail_('Aucune quantité reçue : saisissez au moins une quantité, ou annulez le bon si rien n\'a été livré.');
    createSheetIfMissing_('Bons_Commande_Receptions', SCHEMA_['Bons_Commande_Receptions']);
    const r = Achats_.save(s, { date: p.date, type_achat: 'CENTRAL', fournisseur_id: bc.fournisseur_id, num_document: p.num_document, lignes: achatLignes, paiement: p.paiement });
    const complet = maj.every(function (l) { return Number(l.qte_recue) >= Number(l.quantite) - 0.001; });
    Db_.replace('Bons_Commande_Lignes', function (o) { return o.bc_id === bc.bc_id; }, maj);
    Db_.insert('Bons_Commande_Receptions', { rec_id: newId_('BCR'), bc_id: bc.bc_id, date: p.date, achat_id: r.achat_id, num_document: str_(p.num_document), total: r.total });
    Db_.update('Bons_Commande', 'bc_id', bc.bc_id, { statut: complet ? 'RECU' : 'PARTIEL', achat_id: r.achat_id, updated_at: now_() });
    audit_(s, 'RECEIVE', 'Bons_Commande', bc.bc_id, { achat: r.achat_id, total: r.total, complet: complet });
    return { achat_id: r.achat_id, total: r.total, complet: complet };
  },

  // Le fournisseur ne livrera pas le reste : on ferme le bon tel qu'il est
  close(s, p) {
    const bc = this.get_(p.bc_id);
    if (bc.statut !== 'PARTIEL') fail_('Seul un bon partiellement reçu peut être clôturé.');
    Db_.update('Bons_Commande', 'bc_id', bc.bc_id, { statut: 'CLOS', updated_at: now_() });
    audit_(s, 'CLOSE', 'Bons_Commande', bc.bc_id, { motif: str_(p.motif) });
    return true;
  },

  // ─────────── Règles fournisseur ───────────
  // Une règle « famille » ou « produit » désigne le fournisseur habituel. fournisseur_id vide = retirer la règle.
  saveRegle(s, p) {
    const portee = p.portee, cible = str_(p.cible_id), fid = str_(p.fournisseur_id);
    if (portee !== 'FAMILLE' && portee !== 'PRODUIT') fail_('Type de règle invalide.');
    const existe = portee === 'FAMILLE' ? Db_.find('Categories', function (c) { return c.categorie_id === cible; }) : Db_.find('Catalogue_Produits', function (x) { return x.produit_id === cible; });
    if (!existe) fail_(portee === 'FAMILLE' ? 'Famille introuvable.' : 'Produit introuvable.');
    const cur = Db_.find('Regles_Fournisseur', function (r) { return r.portee === portee && r.cible_id === cible; });
    if (!fid) {
      if (cur) Db_.replace('Regles_Fournisseur', function (o) { return o.regle_id === cur.regle_id; }, []);
      audit_(s, 'DELETE', 'Regles_Fournisseur', cur ? cur.regle_id : '', { portee: portee, cible: cible });
      return true;
    }
    const f = Db_.find('Fournisseurs', function (x) { return x.fournisseur_id === fid; });
    if (!f || !toBool_(f.actif)) fail_('Choisissez un fournisseur actif.');
    if (cur) Db_.update('Regles_Fournisseur', 'regle_id', cur.regle_id, { fournisseur_id: fid, actif: true });
    else Db_.insert('Regles_Fournisseur', { regle_id: newId_('RGL'), portee: portee, cible_id: cible, fournisseur_id: fid, actif: true });
    audit_(s, 'SAVE', 'Regles_Fournisseur', cur ? cur.regle_id : '', { portee: portee, cible: cible, fournisseur: fid });
    return true;
  }
};
