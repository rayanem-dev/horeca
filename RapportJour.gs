/**
 * RapportJour.gs — Rapport quotidien de la base (manuel SOP-REST-001, article 23 : « chaque base transmet un rapport quotidien »).
 *
 * Indicateurs calculés par l'application : effectif prévu et réel, petit-déjeuner / déjeuner / dîner, repas total, incidents, réclamations,
 * ruptures, état des stocks, pertes, PRJ. Le responsable de base ajoute ce que l'application ne sait pas (personnel absent, commentaire,
 * actions correctives) puis TRANSMET le rapport à la Direction : les chiffres sont alors figés (photo du jour), signés nom + poste.
 * Températures : pas encore suivies dans l'application (indiqué comme tel).
 */
const RapportJour_ = {
  ensure_() { ensureAttSheets_(); },

  find_(siteId, date) { return Db_.find('Rapports_Jour', function (x) { return x.site_id === siteId && String(x.date).slice(0, 10) === date; }); },

  // Chiffres du jour pour un site (sans contrôle de droits : l'appelant a vérifié le site)
  auto_(siteId, date) {
    const repas = {}; Db_.all('Types_Repas').forEach(function (r) { repas[r.code] = r.libelle; });
    const eff = {}, det = [];
    Db_.all('Effectifs_Journaliers').forEach(function (e) {
      if (e.site_id !== siteId || String(e.date).slice(0, 10) !== date) return;
      const o = eff[e.repas_type] || (eff[e.repas_type] = { prevus: 0, reels: 0 });
      o.prevus += Number(e.prevus) || 0; o.reels += Number(e.servis) || Number(e.prepares) || 0;
    });
    Object.keys(eff).forEach(function (k) { det.push({ code: k, libelle: repas[k] || k, prevus: eff[k].prevus, reels: eff[k].reels }); });
    const somme = function (codes) { return det.filter(function (d) { return codes.indexOf(d.code) >= 0; }).reduce(function (t, d) { return t + d.reels; }, 0); };
    const incidents = Db_.all('Incidents').filter(function (i) { return i.site_id === siteId && String(i.date).slice(0, 10) === date; });
    const ouverts = Db_.all('Incidents').filter(function (i) { return i.site_id === siteId && i.statut !== 'CLOS'; });
    const ids = {}; ouverts.forEach(function (i) { ids[i.inc_id] = true; });
    const retard = Db_.all('Incidents_Actions').filter(function (a) { return ids[a.inc_id] && a.statut !== 'FAITE' && a.echeance && String(a.echeance).slice(0, 10) < date; }).length;
    const bal = Stock_.balance('SITE', siteId), stockVal = valorize_(bal, 'SITE', siteId);
    const ruptures = [];
    try { Commandes_.proposition({ sites: [siteId], role: 'ADMIN' }, { site_id: siteId }).lignes.forEach(function (l) { if (l.motif === 'Stock épuisé') ruptures.push(l.designation); }); } catch (e) { /* aucune donnée : pas de rupture calculée */ }
    const perdu = Db_.all('Pertes').filter(function (x) { return x.site_id === siteId && String(x.date).slice(0, 10) === date; }).reduce(function (t, x) { return t + Number(x.montant || 0); }, 0);
    const site = Db_.find('Sites', function (x) { return x.site_id === siteId; }) || {}, h = hommeJour_(siteId, date, date), c = movementsValByType_(siteId, date, date, ['SORTIE_CONSO']), conso = round2_(c.denrees + c.boissons);
    return { effectif_prevu: det.reduce(function (t, d) { return t + d.prevus; }, 0), effectif_reel: det.reduce(function (t, d) { return t + d.reels; }, 0), detail: det,
      petit_dejeuner: somme(['PDJ']), dejeuner: somme(['DEJ']), diner: somme(['DIN']), repas_total: det.reduce(function (t, d) { return t + d.reels; }, 0),
      incidents: incidents.filter(function (i) { return i.type === 'INCIDENT'; }).length, reclamations: incidents.filter(function (i) { return i.type === 'RECLAMATION'; }).length,
      incidents_ouverts: ouverts.length, actions_en_retard: retard, ruptures: ruptures.slice(0, 15), nb_ruptures: ruptures.length,
      stock_valeur: stockVal.total, stock_references: Object.keys(bal).filter(function (k) { return bal[k] > 0; }).length, pertes_valeur: round2_(perdu),
      prj: h.hj > 0 ? round2_(conso / h.hj) : null, objectif_prj: objectifSite_(site) || null, homme_jour: h.hj, temperatures: 'Non suivies dans l\'application' };
  },

  view_(r, users) {
    return r ? { rj_id: r.rj_id, statut: r.statut, personnel_absent: r.personnel_absent === '' ? '' : Number(r.personnel_absent), absents_detail: r.absents_detail, commentaire: r.commentaire, actions: r.actions,
      redige_nom: r.redige_nom, redige_poste: r.redige_poste, date_transmission: r.date_transmission, transmis_par_nom: userName_(users, r.transmis_par), snapshot: r.snapshot_json ? JSON.parse(r.snapshot_json) : null } : null;
  },

  jour(s, p) {
    this.ensure_();
    const siteId = pickSite_(s, p), date = pickDate_(p), sites = siteList_(s), site = Db_.find('Sites', function (x) { return x.site_id === siteId; }), users = Db_.all('Users');
    const r = this.find_(siteId, date), saisie = this.view_(r, users), fige = !!(saisie && saisie.statut === 'TRANSMIS' && saisie.snapshot);
    const out = { sceaux: ESign_.tous('rapport_jour'), site_id: siteId, site_nom: site.nom, date: date, sites: sites, auto: fige ? saisie.snapshot : this.auto_(siteId, date), fige: fige, saisie: saisie,
      canEdit: Auth_.can_(s, 'RAPPORT_JOUR', 'edit'), canReopen: hasRole_(s, ['OPERATIONS', 'SUPERVISEUR', 'ADMIN']), signataires: Signataires_.liste(s, siteId) };
    if (!s.sites) { // Vue hiérarchie : quels sites ont transmis leur rapport ce jour-là
      const rj = Db_.all('Rapports_Jour').filter(function (x) { return String(x.date).slice(0, 10) === date; }), st = {}; rj.forEach(function (x) { st[x.site_id] = x.statut; });
      out.suivi = sites.map(function (x) { return { site_id: x.site_id, nom: x.nom, statut: st[x.site_id] || 'ABSENT' }; });
    }
    return out;
  },

  save_(s, p, transmettre) {
    this.ensure_();
    if (!Auth_.can_(s, 'RAPPORT_JOUR', 'edit')) fail_('Vous n\'avez pas le droit de rédiger le rapport quotidien.');
    const siteId = str_(p.site_id); if (!Db_.find('Sites', function (x) { return x.site_id === siteId && toBool_(x.actif); })) fail_('Site invalide.');
    Auth_.assertSite_(s, siteId);
    const date = str_(p.date); if (!isDate_(date)) fail_('Date invalide.'); if (date > today_()) fail_('Le rapport ne peut pas être fait pour une date future.');
    const abs = p.personnel_absent === '' || p.personnel_absent == null ? '' : Math.round(Number(p.personnel_absent)); if (abs !== '' && (isNaN(abs) || abs < 0)) fail_('Personnel absent : nombre invalide.');
    let r = this.find_(siteId, date);
    if (r && r.statut === 'TRANSMIS') fail_('Ce rapport est déjà transmis : demandez sa réouverture à la Direction des opérations.');
    const rec = { personnel_absent: abs, absents_detail: str_(p.absents_detail), commentaire: str_(p.commentaire), actions: str_(p.actions), updated_at: now_() };
    let sg = null;
    if (transmettre) {
      sg = ESign_.exiger(s, p, siteId, 'redige_nom', 'redige_poste', 'le responsable qui transmet le rapport');
      Object.assign(rec, { statut: 'TRANSMIS', redige_nom: sg.nom, redige_poste: sg.poste, transmis_par: s.user_id, date_transmission: now_(), snapshot_json: JSON.stringify(this.auto_(siteId, date)) });
    } else Object.assign(rec, { statut: 'BROUILLON' });
    if (r) Db_.update('Rapports_Jour', 'rj_id', r.rj_id, rec);
    else { r = Object.assign({ rj_id: newId_('RJ'), site_id: siteId, date: date, redige_nom: '', redige_poste: '', transmis_par: '', date_transmission: '', snapshot_json: '', created_at: now_() }, rec); Db_.insert('Rapports_Jour', r); }
    if (transmettre) ESign_.sceller(s, sg, 'rapport_jour', r.rj_id, 'redacteur');
    audit_(s, transmettre ? 'SUBMIT' : 'SAVE', 'Rapports_Jour', r.rj_id, { site: siteId, date: date });
    return this.jour(s, { site_id: siteId, date: date });
  },
  save(s, p) { return this.save_(s, p, false); },
  transmettre(s, p) { return this.save_(s, p, true); },

  rouvrir(s, p) {
    this.ensure_();
    assertRole_(s, ['OPERATIONS', 'SUPERVISEUR', 'ADMIN'], 'Seule la Direction des opérations (ou le Superviseur, le Gérant) rouvre un rapport transmis.');
    const siteId = str_(p.site_id); Auth_.assertSite_(s, siteId);
    const r = this.find_(siteId, str_(p.date)); if (!r || r.statut !== 'TRANSMIS') fail_('Ce rapport n\'est pas transmis.');
    Db_.update('Rapports_Jour', 'rj_id', r.rj_id, { statut: 'BROUILLON', snapshot_json: '', date_transmission: '', transmis_par: '' });
    audit_(s, 'REOPEN', 'Rapports_Jour', r.rj_id);
    return this.jour(s, { site_id: siteId, date: str_(p.date) });
  }
};
