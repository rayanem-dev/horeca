/**
 * BonsCommande.gs — Module 2 : bons de commande fournisseurs.
 *
 * Périmètre : les produits qui NE SONT PAS disponibles au Magasin Central. Ils viennent de deux sources, regroupées en un clic :
 *   1. les demandes d'achat des sites (produit manquant au moment d'expédier une commande) ;
 *   2. les produits dont le stock central est sous le seuil d'alerte du catalogue (quantité par défaut : le manque, ou le lot de réappro).
 *
 * Circuit de validation (les rôles sont contrôlés côté serveur, pas seulement masqués à l'écran) :
 *
 *   ACHETEUR      génère les bons, les corrige, les SOUMET à la cellule opération
 *   BROUILLON ──► A_VALIDER ──► CELLULE OPÉRATION valide ──┬─ montant ≤ seuil ─────────────► VALIDE
 *       ▲             │                                     └─ montant > seuil ─► ATTENTE_GERANT ──► GÉRANT approuve ──► VALIDE
 *       └── renvoyé (motif) par la cellule opération ou par le Gérant
 *   ACHETEUR      envoie le bon VALIDE au fournisseur ──► COMMANDE ──► réceptionne (PARTIEL ──► RECU, ou CLOS)
 *
 * Le seuil est le paramètre « seuil_approbation_gerant » (Configuration → Finance, 1 000 000 DA par défaut) : un montant
 * égal au seuil n'a PAS besoin du Gérant, seul un montant strictement supérieur l'exige.
 * Modifier un bon en cours de circuit n'est possible qu'après l'avoir rappelé en brouillon, ce qui annule les validations.
 *
 * Livraison partielle : « Réceptionner » peut être répété. Le bon reste PARTIEL (avec le reste à recevoir par ligne) tant
 * que tout n'est pas arrivé, et devient RECU une fois complet. Si le fournisseur ne livrera jamais le reste,
 * « Clôturer le reliquat » ferme le bon (CLOS). Chaque livraison crée son propre achat du Magasin Central (aucun paiement :
 * seul le DAF enregistre les règlements).
 *
 * Chaque ligne de demande d'achat n'est reprise que dans UN bon (table Bons_Commande_Sources) : c'est ce qui
 * empêche de commander deux fois la même pénurie, et qui permet de retrouver quels sites sont derrière une ligne.
 * Supprimer une ligne d'un brouillon (ou le brouillon entier, ou annuler le bon) libère les demandes concernées.
 */
const BC_ACHETEUR_ = ['ACHAT', 'ADMIN'];
const BC_OPERATION_ = ['OPERATIONS', 'ADMIN'];
// Bons dont la marchandise n'est pas (entièrement) arrivée : ils comptent comme « déjà en commande » pour le seuil d'alerte
const BC_EN_COURS_ = ['BROUILLON', 'A_VALIDER', 'ATTENTE_GERANT', 'VALIDE', 'COMMANDE', 'PARTIEL'];
const BC_COLONNES_V5_ = ['soumis_par', 'date_soumission', 'valide_ops_par', 'date_valide_ops', 'montant_valide', 'gerant_requis', 'approuve_gerant_par', 'date_approbation_gerant', 'motif_rejet', 'rejete_par'];
const BC_RAZ_VALIDATION_ = { valide_ops_par: '', date_valide_ops: '', montant_valide: '', gerant_requis: '', approuve_gerant_par: '', date_approbation_gerant: '' };

const BonsCommande_ = {
  // ─────────── Aides ───────────
  get_(id) {
    ensureColumns_('Bons_Commande', BC_COLONNES_V5_);
    const b = Db_.find('Bons_Commande', function (x) { return x.bc_id === id; });
    if (!b) fail_('Bon de commande introuvable.');
    return b;
  },

  // Lecture tolérante : renvoie [] si l'onglet n'existe pas encore (migration pas rejouée)
  safeAll_(name) { try { return Db_.all(name); } catch (e) { return []; } },

  // Seuil au-delà duquel le Gérant doit approuver (paramétrable dans Configuration → Finance)
  seuil_() { const v = Number(param_('seuil_approbation_gerant', 1000000)); return isNaN(v) || v < 0 ? 1000000 : v; },

  total_(bcId) {
    return round2_(Db_.all('Bons_Commande_Lignes').filter(function (l) { return l.bc_id === bcId; })
      .reduce(function (t, l) { return t + Number(l.quantite) * Number(l.prix_unitaire || 0); }, 0));
  },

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

  // Produits sous leur seuil d'alerte au Magasin Central, compte tenu de ce qui est déjà en commande (bons non clos).
  // Quantité par défaut : ce qui manque pour retrouver le seuil, ou le lot de réapprovisionnement du catalogue s'il est plus grand.
  reappro_() {
    const prods = Db_.all('Catalogue_Produits').filter(function (p) { return toBool_(p.actif) && Number(p.seuil_alerte) > 0; });
    const central = Stock_.positions()['CENTRAL|'] || {}, ouverts = {}, enCours = {};
    this.safeAll_('Bons_Commande').forEach(function (b) { if (BC_EN_COURS_.indexOf(b.statut) >= 0) ouverts[b.bc_id] = true; });
    this.safeAll_('Bons_Commande_Lignes').forEach(function (l) {
      if (ouverts[l.bc_id]) enCours[l.produit_id] = (enCours[l.produit_id] || 0) + Math.max(0, Number(l.quantite) - Number(l.qte_recue || 0));
    });
    const parSeuil = prods.map(function (p) {
      const stock = (central[p.produit_id] || { q: 0 }).q, seuil = Number(p.seuil_alerte), deja = enCours[p.produit_id] || 0;
      if (stock + deja >= seuil) return null;
      return { ligne_id: '', demande_id: '', demande_numero: 'Seuil d\'alerte', site_id: '', produit_id: p.produit_id,
        quantite: round2_(Math.max(seuil - stock - deja, Number(p.qte_reappro) || 0)) };
    }).filter(Boolean);
    // Besoins des menus à venir (option « previsionnel_a_commander ») : un produit déjà proposé par le seuil garde la plus grande des deux quantités
    let prevus = []; try { prevus = Previsions_.aAcheter_(); } catch (e) { prevus = []; } // ne jamais bloquer les achats à cause des prévisions
    prevus.forEach(function (x) {
      const ex = parSeuil.find(function (l) { return l.produit_id === x.produit_id; });
      if (ex) { if (x.quantite > ex.quantite) { ex.quantite = round2_(x.quantite); ex.demande_numero = 'Seuil d\'alerte et menus'; } }
      else parSeuil.push({ ligne_id: '', demande_id: '', demande_numero: 'Menus à venir', site_id: '', produit_id: x.produit_id, quantite: round2_(x.quantite) });
    });
    return parSeuil;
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
    const users = Db_.all('Users'), self = this, seuil = this.seuil_();

    const prodInfo = function (id) { const p = prods[id] || {}; return { code: p.code || '', designation: p.designation || id, unite: p.unite || '', categorie: (cats[p.categorie_id] || {}).libelle || '' }; };

    const aCommander = this.plan_(this.pending_().concat(this.reappro_())).map(function (g) {
      const d = self.draftFor_(g);
      return { fournisseur_id: g.fournisseur_id, fournisseur_nom: fNom[g.fournisseur_id] || '', famille_id: g.famille_id, famille_libelle: (cats[g.famille_id] || {}).libelle || '',
        fusion_avec: d ? d.numero : '',
        lignes: self.byProduit_(g.items).map(function (l) {
          return Object.assign({ produit_id: l.produit_id, quantite: l.quantite }, prodInfo(l.produit_id),
            { detail: l.detail.map(function (x) { return { site_nom: x.site_id ? (sites[x.site_id] || x.site_id) : 'Seuil d\'alerte du stock', demande_numero: x.demande_numero, quantite: x.quantite }; }) });
        }) };
    });

    const lignes = Db_.all('Bons_Commande_Lignes'), sources = Db_.all('Bons_Commande_Sources'), livraisons = this.safeAll_('Bons_Commande_Receptions');
    const bons = Db_.all('Bons_Commande').sort(function (a, b) { return String(b.numero) < String(a.numero) ? -1 : 1; }).slice(0, 300).map(function (b) {
      const ls = lignes.filter(function (l) { return l.bc_id === b.bc_id; }).map(function (l) {
        const rep = {};
        sources.filter(function (x) { return x.bc_id === b.bc_id && x.produit_id === l.produit_id; })
          .forEach(function (x) { const n = sites[x.site_id] || x.site_id; rep[n] = round2_((rep[n] || 0) + Number(x.quantite)); });
        const recu = Number(l.qte_recue || 0);
        return Object.assign({}, l, prodInfo(l.produit_id), { montant: round2_(Number(l.quantite) * Number(l.prix_unitaire || 0)), recu: recu, reste: Math.max(0, round2_(Number(l.quantite) - recu)),
          repartition: Object.keys(rep).map(function (n) { return { site_nom: n, quantite: rep[n] }; }) });
      });
      const familles = []; ls.forEach(function (l) { if (l.categorie && familles.indexOf(l.categorie) < 0) familles.push(l.categorie); });
      const total = round2_(ls.reduce(function (t, l) { return t + l.montant; }, 0));
      return Object.assign({}, b, { fournisseur_nom: fNom[b.fournisseur_id] || '', famille_libelle: (cats[b.famille_id] || {}).libelle || '',
        familles: familles, lignes: ls, receptions: livraisons.filter(function (x) { return x.bc_id === b.bc_id; }).sort(function (x, y) { return String(x.date) < String(y.date) ? -1 : 1; }),
        total: total, depasse_seuil: total > seuil,
        soumis_par_nom: userName_(users, b.soumis_par), valide_ops_par_nom: userName_(users, b.valide_ops_par),
        approuve_gerant_par_nom: userName_(users, b.approuve_gerant_par), rejete_par_nom: userName_(users, b.rejete_par) });
    });

    return {
      role: s.role, seuil: seuil,
      aCommander: aCommander, bons: bons,
      regles: Db_.all('Regles_Fournisseur').filter(function (r) { return toBool_(r.actif); }),
      fournisseurs: fournisseurs,
      categories: Object.keys(cats).map(function (k) { return cats[k]; }).filter(function (c) { return toBool_(c.actif); }).sort(function (a, b) { return a.ordre - b.ordre; }),
      produits: Object.keys(prods).map(function (k) { return prods[k]; }).filter(function (p) { return toBool_(p.actif); })
        .map(function (p) { return { produit_id: p.produit_id, code: p.code, designation: p.designation, unite: p.unite, categorie_id: p.categorie_id, prix_reference: p.prix_reference }; })
    };
  },

  // ─────────── Génération rapide (Acheteur) ───────────
  // Un clic : regroupe les demandes d'achat des sites et les produits sous seuil, avec les quantités par défaut, en brouillons.
  // Avec p.soumettre, les brouillons complets (fournisseur et prix connus) partent aussitôt à la cellule opération.
  generate(s, p) {
    assertRole_(s, BC_ACHETEUR_, 'Seul l\'acheteur génère les bons de commande.');
    ensureColumns_('Bons_Commande', BC_COLONNES_V5_);
    const pending = this.pending_().concat(this.reappro_());
    if (!pending.length) fail_('Rien à commander : aucune demande de site en attente et aucun produit sous son seuil d\'alerte.');
    const groups = this.plan_(pending), prix = this.lastPrices_(), prods = {};
    Db_.all('Catalogue_Produits').forEach(function (x) { prods[x.produit_id] = x; });
    const all = Db_.all('Bons_Commande'), made = [];
    let created = 0, completed = 0, lignesN = 0, sansFournisseur = 0;
    const self = this, d = today_();

    groups.forEach(function (g) {
      const agg = self.byProduit_(g.items);
      let bc = self.draftFor_(g), lignes = [];
      const merged = !!bc;
      if (bc) {
        lignes = Db_.all('Bons_Commande_Lignes').filter(function (l) { return l.bc_id === bc.bc_id; });
        completed++;
      } else {
        bc = { bc_id: newId_('BC'), numero: numeroAnnuel_('BC', all.concat(made)), date: d, fournisseur_id: g.fournisseur_id, famille_id: g.famille_id, statut: 'BROUILLON',
          commentaire: '', created_by: s.user_id, updated_at: now_() };
        made.push({ numero: bc.numero });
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
      // Seules les lignes issues d'une demande de site sont tracées : les lignes de réapprovisionnement n'ont pas de site d'origine
      Db_.insertMany('Bons_Commande_Sources', g.items.filter(function (l) { return l.ligne_id; }).map(function (l) {
        return { source_id: newId_('BCS'), bc_id: bc.bc_id, demande_id: l.demande_id, ligne_demande_id: l.ligne_id, produit_id: l.produit_id, site_id: l.site_id, quantite: l.quantite };
      }));
      if (merged) Db_.update('Bons_Commande', 'bc_id', bc.bc_id, { updated_at: now_() });
      lignesN += agg.length;
      audit_(s, 'GENERATE', 'Bons_Commande', bc.bc_id, { produits: agg.length, lignes_demande: g.items.filter(function (l) { return l.ligne_id; }).length });
    });
    const out = { crees: created, completes: completed, lignes: lignesN, sans_fournisseur: sansFournisseur };
    if (p && p.soumettre) { const r = this.submitAll(s); out.soumis = r.soumis; out.refuses = r.refuses; }
    return out;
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
    assertRole_(s, BC_ACHETEUR_, 'Seul l\'acheteur crée ou modifie un bon de commande.');
    ensureColumns_('Bons_Commande', BC_COLONNES_V5_);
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
      if (bc.statut !== 'BROUILLON') fail_('Seul un bon en brouillon peut être modifié. Rappelez-le d\'abord en brouillon (les validations sont alors annulées).');
      const keep = {}; lignes.forEach(function (l) { keep[l.produit_id] = true; });
      // Une ligne retirée libère les demandes qu'elle couvrait : elles redeviennent « à commander »
      Db_.replace('Bons_Commande_Sources', function (o) { return o.bc_id === bc.bc_id && !keep[o.produit_id]; }, []);
      Db_.update('Bons_Commande', 'bc_id', bc.bc_id, { fournisseur_id: fournisseurId, date: date, commentaire: commentaire, updated_at: now_() });
    } else {
      bc = { bc_id: newId_('BC'), numero: numeroAnnuel_('BC', Db_.all('Bons_Commande')), date: date, fournisseur_id: fournisseurId, famille_id: '',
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
    assertRole_(s, BC_ACHETEUR_, 'Seul l\'acheteur supprime un brouillon.');
    const bc = this.get_(p.bc_id);
    if (bc.statut !== 'BROUILLON') fail_('Seul un brouillon peut être supprimé. Un bon déjà soumis ou envoyé s\'annule.');
    Db_.replace('Bons_Commande_Lignes', function (o) { return o.bc_id === bc.bc_id; }, []);
    Db_.replace('Bons_Commande_Sources', function (o) { return o.bc_id === bc.bc_id; }, []);
    Db_.replace('Bons_Commande', function (o) { return o.bc_id === bc.bc_id; }, []);
    audit_(s, 'DELETE', 'Bons_Commande', bc.bc_id, { numero: bc.numero });
    return true;
  },

  // ─────────── Circuit de validation ───────────
  // 1. L'acheteur soumet le brouillon à la cellule opération
  submit(s, p) {
    assertRole_(s, BC_ACHETEUR_, 'Seul l\'acheteur soumet un bon à la cellule opération.');
    const bc = this.get_(p.bc_id);
    if (bc.statut !== 'BROUILLON') fail_('Ce bon n\'est plus en brouillon.');
    if (!bc.fournisseur_id) fail_((bc.numero || 'Ce bon') + ' : choisissez le fournisseur avant de soumettre.');
    const total = this.total_(bc.bc_id);
    if (!(total > 0)) fail_((bc.numero || 'Ce bon') + ' : renseignez les prix, le montant doit être supérieur à 0 pour être validé.');
    Db_.update('Bons_Commande', 'bc_id', bc.bc_id, Object.assign({ statut: 'A_VALIDER', soumis_par: s.user_id, date_soumission: now_(), motif_rejet: '', rejete_par: '', updated_at: now_() }, BC_RAZ_VALIDATION_));
    audit_(s, 'SUBMIT', 'Bons_Commande', bc.bc_id, { total: total });
    return { total: total };
  },

  // Soumet d'un coup tous les brouillons prêts ; les autres sont listés avec la raison
  submitAll(s) {
    assertRole_(s, BC_ACHETEUR_, 'Seul l\'acheteur soumet des bons à la cellule opération.');
    const self = this, refuses = []; let ok = 0;
    Db_.all('Bons_Commande').filter(function (b) { return b.statut === 'BROUILLON'; }).forEach(function (b) {
      try { self.submit(s, { bc_id: b.bc_id }); ok++; } catch (e) { if (e instanceof UserError_) refuses.push({ numero: b.numero, raison: e.message }); else throw e; }
    });
    return { soumis: ok, refuses: refuses };
  },

  // 2. La cellule opération valide. Au-delà du seuil, le bon passe en attente d'approbation du Gérant.
  validateOps(s, p) {
    assertRole_(s, BC_OPERATION_, 'Seule la cellule opération valide un bon soumis par l\'acheteur.');
    const bc = this.get_(p.bc_id);
    if (bc.statut !== 'A_VALIDER') fail_('Ce bon n\'est pas en attente de validation par la cellule opération.');
    const total = this.total_(bc.bc_id), seuil = this.seuil_(), gerant = total > seuil;
    Db_.update('Bons_Commande', 'bc_id', bc.bc_id, { statut: gerant ? 'ATTENTE_GERANT' : 'VALIDE', valide_ops_par: s.user_id, date_valide_ops: now_(),
      montant_valide: total, gerant_requis: gerant, updated_at: now_() });
    audit_(s, 'VALIDATE_OPS', 'Bons_Commande', bc.bc_id, { total: total, seuil: seuil, gerant_requis: gerant });
    return { statut: gerant ? 'ATTENTE_GERANT' : 'VALIDE', gerant_requis: gerant, total: total, seuil: seuil };
  },

  // 3. Le Gérant approuve un bon dont le montant dépasse le seuil
  approveGerant(s, p) {
    assertRole_(s, ['ADMIN'], 'Seul le Gérant approuve un bon dont le montant dépasse le seuil.');
    const bc = this.get_(p.bc_id);
    if (bc.statut !== 'ATTENTE_GERANT') fail_('Ce bon n\'est pas en attente d\'approbation du Gérant.');
    Db_.update('Bons_Commande', 'bc_id', bc.bc_id, { statut: 'VALIDE', approuve_gerant_par: s.user_id, date_approbation_gerant: now_(), updated_at: now_() });
    audit_(s, 'APPROVE_GERANT', 'Bons_Commande', bc.bc_id, { total: this.total_(bc.bc_id) });
    return true;
  },

  // Renvoi à l'acheteur, avec motif : par la cellule opération (bon à valider) ou par le Gérant (bon en attente de son approbation)
  returnBc(s, p) {
    const bc = this.get_(p.bc_id), motif = str_(p.motif);
    if (bc.statut === 'A_VALIDER') assertRole_(s, BC_OPERATION_, 'Seule la cellule opération renvoie un bon en validation.');
    else if (bc.statut === 'ATTENTE_GERANT') assertRole_(s, ['ADMIN'], 'Seul le Gérant renvoie un bon en attente de son approbation.');
    else fail_('Ce bon n\'est pas en cours de validation.');
    if (!motif) fail_('Indiquez le motif du renvoi : l\'acheteur doit savoir quoi corriger.');
    Db_.update('Bons_Commande', 'bc_id', bc.bc_id, Object.assign({ statut: 'BROUILLON', motif_rejet: motif, rejete_par: s.user_id, updated_at: now_() }, BC_RAZ_VALIDATION_));
    audit_(s, 'RETURN', 'Bons_Commande', bc.bc_id, { motif: motif });
    return true;
  },

  // Rappel en brouillon par l'acheteur (pour corriger) : toutes les validations obtenues sont annulées
  reopen(s, p) {
    assertRole_(s, BC_ACHETEUR_, 'Seul l\'acheteur rappelle un bon en brouillon.');
    const bc = this.get_(p.bc_id);
    if (['A_VALIDER', 'ATTENTE_GERANT', 'VALIDE'].indexOf(bc.statut) < 0) fail_('Ce bon ne peut pas être rappelé : il est en brouillon, ou déjà envoyé au fournisseur.');
    Db_.update('Bons_Commande', 'bc_id', bc.bc_id, Object.assign({ statut: 'BROUILLON', updated_at: now_() }, BC_RAZ_VALIDATION_));
    audit_(s, 'REOPEN', 'Bons_Commande', bc.bc_id);
    return true;
  },

  // 4. L'acheteur transmet au fournisseur un bon entièrement validé (jamais avant)
  send(s, p) {
    assertRole_(s, BC_ACHETEUR_, 'Seul l\'acheteur transmet un bon au fournisseur.');
    const bc = this.get_(p.bc_id);
    if (bc.statut !== 'VALIDE') fail_('Ce bon ne peut être envoyé au fournisseur qu\'après validation de la cellule opération' + (this.total_(bc.bc_id) > this.seuil_() ? ' et approbation du Gérant (montant supérieur au seuil).' : '.'));
    if (toBool_(bc.gerant_requis) && !bc.approuve_gerant_par) fail_('L\'approbation du Gérant est requise pour ce montant.');
    if (!bc.fournisseur_id) fail_('Ce bon n\'a pas de fournisseur.');
    Db_.update('Bons_Commande', 'bc_id', bc.bc_id, { statut: 'COMMANDE', date_envoi: today_(), updated_at: now_() });
    audit_(s, 'SEND', 'Bons_Commande', bc.bc_id);
    return true;
  },

  cancel(s, p) {
    assertRole_(s, BC_ACHETEUR_, 'Seul l\'acheteur annule un bon.');
    const bc = this.get_(p.bc_id);
    if (bc.statut === 'PARTIEL') fail_('Une livraison a déjà eu lieu : clôturez le reliquat au lieu d\'annuler le bon.');
    if (['BROUILLON', 'A_VALIDER', 'ATTENTE_GERANT', 'VALIDE', 'COMMANDE'].indexOf(bc.statut) < 0) fail_('Ce bon ne peut plus être annulé.');
    Db_.replace('Bons_Commande_Sources', function (o) { return o.bc_id === bc.bc_id; }, []); // libère les demandes d'achat
    Db_.update('Bons_Commande', 'bc_id', bc.bc_id, { statut: 'ANNULE', updated_at: now_() });
    audit_(s, 'CANCEL', 'Bons_Commande', bc.bc_id, { motif: str_(p.motif) });
    return true;
  },

  // ─────────── Réception (Acheteur) ───────────
  // Livraison reçue (totale ou partielle) : crée l'achat du Magasin Central (donc l'entrée en stock), sans aucun paiement.
  // Le bon devient RECU quand chaque ligne est complète, sinon PARTIEL avec le reste à recevoir.
  receive(s, p) {
    assertRole_(s, BC_ACHETEUR_, 'Seul l\'acheteur réceptionne la marchandise des bons de commande.');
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
    const r = Achats_.save(s, { date: p.date, type_achat: 'CENTRAL', fournisseur_id: bc.fournisseur_id, num_document: p.num_document, lignes: achatLignes });
    const complet = maj.every(function (l) { return Number(l.qte_recue) >= Number(l.quantite) - 0.001; });
    Db_.replace('Bons_Commande_Lignes', function (o) { return o.bc_id === bc.bc_id; }, maj);
    Db_.insert('Bons_Commande_Receptions', { rec_id: newId_('BCR'), bc_id: bc.bc_id, date: p.date, achat_id: r.achat_id, num_document: str_(p.num_document), total: r.total });
    Db_.update('Bons_Commande', 'bc_id', bc.bc_id, { statut: complet ? 'RECU' : 'PARTIEL', achat_id: r.achat_id, updated_at: now_() });
    audit_(s, 'RECEIVE', 'Bons_Commande', bc.bc_id, { achat: r.achat_id, total: r.total, complet: complet });
    return { achat_id: r.achat_id, total: r.total, complet: complet };
  },

  // Le fournisseur ne livrera pas le reste : on ferme le bon tel qu'il est
  close(s, p) {
    assertRole_(s, BC_ACHETEUR_, 'Seul l\'acheteur clôture le reliquat d\'un bon.');
    const bc = this.get_(p.bc_id);
    if (bc.statut !== 'PARTIEL') fail_('Seul un bon partiellement reçu peut être clôturé.');
    Db_.update('Bons_Commande', 'bc_id', bc.bc_id, { statut: 'CLOS', updated_at: now_() });
    audit_(s, 'CLOSE', 'Bons_Commande', bc.bc_id, { motif: str_(p.motif) });
    return true;
  },

  // ─────────── Règles fournisseur ───────────
  // Une règle « famille » ou « produit » désigne le fournisseur habituel. fournisseur_id vide = retirer la règle.
  saveRegle(s, p) {
    assertRole_(s, BC_ACHETEUR_, 'Seul l\'acheteur définit les fournisseurs habituels.');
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
