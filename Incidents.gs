/**
 * Incidents.gs — Incidents, réclamations et actions correctives (manuel SOP-REST-001, articles 18 et 28).
 *
 * Chaîne du manuel : Problème → Cause → Action → Responsable → Échéance → Contrôle.
 *   OUVERT (déclaré par le site) → EN_COURS (dès qu'une action est ouverte) → A_CONTROLER (toutes les actions sont faites)
 *   → CLOS (contrôle validé). Un contrôle refusé renvoie l'incident EN_COURS avec le motif.
 * Contrôle : Cellule Opération, Superviseur ou Gérant ; le responsable de base ne clôt lui-même que les incidents mineurs.
 * Un compte de site ne voit que les incidents de ses sites.
 */
const INC_STATUTS_ = { OUVERT: 'Ouvert', EN_COURS: 'Action en cours', A_CONTROLER: 'À contrôler', CLOS: 'Clos' };
const INC_TYPES_ = { INCIDENT: 'Incident', RECLAMATION: 'Réclamation' };
const INC_GRAVITES_ = { MINEURE: 'Mineure', MAJEURE: 'Majeure', CRITIQUE: 'Critique' };
const INC_CATEGORIES_ = {
  INCIDENT: ['Rupture de produit', 'Hygiène / sécurité alimentaire', 'Malaise / intoxication', 'Panne de matériel', 'Retard de livraison', 'Non-conformité à la réception', 'Personnel (absence, accident)', 'Autre'],
  RECLAMATION: ['Qualité gustative / présentation', 'Quantité insuffisante', 'Retard de service', 'Propreté / hygiène', 'Menu non conforme au contrat', 'Autre']
};

const Incidents_ = {
  ensure_() { ensureAttSheets_(); },

  ctrlRoles_: ['OPERATIONS', 'SUPERVISEUR', 'ADMIN'],
  peutClore_(s, inc) { return hasRole_(s, this.ctrlRoles_) || (s.role === 'INTENDANT' && inc.gravite === 'MINEURE'); },

  get_(s, id) {
    const i = Db_.find('Incidents', function (x) { return x.inc_id === id; });
    if (!i) fail_('Incident introuvable.');
    Auth_.assertSite_(s, i.site_id);
    return i;
  },

  vue_(s, i, actions, sites, users) {
    const acts = actions.filter(function (a) { return a.inc_id === i.inc_id; }).map(function (a) {
      const retard = a.statut !== 'FAITE' && a.echeance && String(a.echeance).slice(0, 10) < today_();
      return { action_id: a.action_id, action: a.action, responsable: a.responsable, echeance: a.echeance ? String(a.echeance).slice(0, 10) : '', statut: a.statut, date_faite: a.date_faite ? String(a.date_faite).slice(0, 10) : '', resultat: a.resultat, retard: !!retard };
    });
    return { inc_id: i.inc_id, numero: i.numero, type: i.type, type_lib: INC_TYPES_[i.type] || i.type, site_id: i.site_id, site_nom: (sites[i.site_id] || {}).nom || i.site_id, date: String(i.date).slice(0, 10), categorie: i.categorie,
      gravite: i.gravite, gravite_lib: INC_GRAVITES_[i.gravite] || i.gravite, description: i.description, client_nom: i.client_nom || '', declare_nom: i.declare_nom, declare_poste: i.declare_poste, statut: i.statut, statut_lib: INC_STATUTS_[i.statut] || i.statut,
      cause: i.cause, actions: acts, nb_retard: acts.filter(function (a) { return a.retard; }).length, controle_note: i.controle_note, clos_par_nom: userName_(users, i.clos_par), date_cloture: i.date_cloture ? String(i.date_cloture).slice(0, 10) : '',
      motif_renvoi: i.motif_renvoi || '', peutClore: this.peutClore_(s, i) };
  },

  bootstrap(s) {
    this.ensure_();
    const sites = Auth_.visibleSites_(s).filter(function (x) { return toBool_(x.actif); }), ids = sites.map(function (x) { return x.site_id; }), byId = {};
    Db_.all('Sites').forEach(function (x) { byId[x.site_id] = x; });
    const actions = Db_.all('Incidents_Actions'), users = Db_.all('Users'), self = this;
    const liste = Db_.all('Incidents').filter(function (i) { return ids.indexOf(i.site_id) >= 0; }).sort(function (a, b) { return String(b.numero) < String(a.numero) ? -1 : 1; }).slice(0, 400)
      .map(function (i) { return self.vue_(s, i, actions, byId, users); });
    return { sceaux: ESign_.tous('incident'), statuts: INC_STATUTS_, types: INC_TYPES_, gravites: INC_GRAVITES_, categories: INC_CATEGORIES_, incidents: liste, canEdit: Auth_.can_(s, 'INCIDENTS', 'edit'),
      sites: sites.map(function (x) { return { site_id: x.site_id, nom: x.nom }; }), clients: Db_.all('Clients').filter(function (c) { return toBool_(c.actif); }).map(function (c) { return { client_id: c.client_id, nom: c.nom }; }),
      signataires: sites[0] ? Signataires_.liste(s, sites[0].site_id) : [], resume: { ouverts: liste.filter(function (i) { return i.statut !== 'CLOS'; }).length, en_retard: liste.filter(function (i) { return i.nb_retard > 0; }).length,
        a_controler: liste.filter(function (i) { return i.statut === 'A_CONTROLER'; }).length } };
  },

  // Déclaration d'un incident ou d'une réclamation (site) ; modifiable tant qu'il n'est pas clos
  save(s, p) {
    this.ensure_();
    if (!Auth_.can_(s, 'INCIDENTS', 'edit')) fail_('Vous n\'avez pas le droit de déclarer un incident.');
    const type = str_(p.type); if (!INC_TYPES_[type]) fail_('Choisissez : incident ou réclamation.');
    const grav = str_(p.gravite); if (!INC_GRAVITES_[grav]) fail_('Choisissez la gravité.');
    const siteId = str_(p.site_id); if (!Db_.find('Sites', function (x) { return x.site_id === siteId; })) fail_('Site invalide.');
    Auth_.assertSite_(s, siteId);
    const date = str_(p.date) || today_(); if (!isDate_(date)) fail_('Date invalide.'); if (date > today_()) fail_('La date ne peut pas être dans le futur.');
    const cat = str_(p.categorie); if (INC_CATEGORIES_[type].indexOf(cat) < 0) fail_('Choisissez la catégorie.');
    const desc = str_(p.description); if (!desc) fail_('Décrivez le problème.');
    const dec = ESign_.exiger(s, p, siteId, 'declare_nom', 'declare_poste', 'le déclarant');
    const cli = str_(p.client_id) ? Db_.find('Clients', function (c) { return c.client_id === p.client_id; }) : null;
    const rec = { type: type, site_id: siteId, date: date, categorie: cat, gravite: grav, description: desc, client_id: cli ? cli.client_id : '', client_nom: cli ? cli.nom : '', declare_nom: dec.nom, declare_poste: dec.poste, cause: str_(p.cause) };
    if (p.inc_id) {
      const i = this.get_(s, p.inc_id); if (i.statut === 'CLOS') fail_('Cet incident est clos : il ne peut plus être modifié.');
      Db_.update('Incidents', 'inc_id', i.inc_id, rec); ESign_.sceller(s, dec, 'incident', i.inc_id, 'declarant'); audit_(s, 'UPDATE', 'Incidents', i.inc_id); return i.inc_id;
    }
    const numero = numeroAnnuel_(type === 'INCIDENT' ? 'INC' : 'REC', Db_.all('Incidents'));
    const n = Object.assign({ inc_id: newId_('INC'), numero: numero, statut: 'OUVERT', declare_par: s.user_id, controle_note: '', clos_par: '', date_cloture: '', motif_renvoi: '', created_at: now_() }, rec);
    Db_.insert('Incidents', n); ESign_.sceller(s, dec, 'incident', n.inc_id, 'declarant'); audit_(s, 'CREATE', 'Incidents', n.inc_id, { numero: numero, gravite: grav });
    return n.inc_id;
  },

  // Cause et action corrective : Problème → Cause → Action → Responsable → Échéance
  addAction(s, p) {
    this.ensure_();
    if (!Auth_.can_(s, 'INCIDENTS', 'edit')) fail_('Vous n\'avez pas le droit de saisir une action corrective.');
    const i = this.get_(s, p.inc_id); if (i.statut === 'CLOS') fail_('Cet incident est clos.');
    const action = str_(p.action); if (!action) fail_('Décrivez l\'action corrective.');
    const resp = str_(p.responsable); if (!resp) fail_('Indiquez le responsable de l\'action.');
    const ech = str_(p.echeance); if (!isDate_(ech)) fail_('Indiquez l\'échéance.');
    if (str_(p.cause)) Db_.update('Incidents', 'inc_id', i.inc_id, { cause: str_(p.cause) });
    Db_.insert('Incidents_Actions', { action_id: newId_('ACT'), inc_id: i.inc_id, action: action, responsable: resp, echeance: ech, statut: 'A_FAIRE', date_faite: '', resultat: '', created_at: now_() });
    Db_.update('Incidents', 'inc_id', i.inc_id, { statut: 'EN_COURS', motif_renvoi: '' });
    audit_(s, 'CREATE', 'Incidents_Actions', i.inc_id, { action: action });
    return true;
  },

  actionFaite(s, p) {
    this.ensure_();
    if (!Auth_.can_(s, 'INCIDENTS', 'edit')) fail_('Vous n\'avez pas le droit de mettre à jour une action.');
    const a = Db_.find('Incidents_Actions', function (x) { return x.action_id === p.action_id; }); if (!a) fail_('Action introuvable.');
    const i = this.get_(s, a.inc_id); if (i.statut === 'CLOS') fail_('Cet incident est clos.');
    if (a.statut === 'FAITE') fail_('Cette action est déjà faite.');
    Db_.update('Incidents_Actions', 'action_id', a.action_id, { statut: 'FAITE', date_faite: today_(), resultat: str_(p.resultat) });
    const restantes = Db_.all('Incidents_Actions').filter(function (x) { return x.inc_id === i.inc_id && x.statut !== 'FAITE'; }).length;
    if (!restantes) Db_.update('Incidents', 'inc_id', i.inc_id, { statut: 'A_CONTROLER' });
    audit_(s, 'UPDATE', 'Incidents_Actions', a.action_id, { faite: true });
    return { a_controler: !restantes };
  },

  // Contrôle final : l'efficacité des actions est vérifiée avant la clôture
  controler(s, p) {
    this.ensure_();
    const i = this.get_(s, p.inc_id);
    if (!this.peutClore_(s, i)) fail_('Seule la Cellule Opération, le Superviseur ou le Gérant contrôle et clôt cet incident.');
    if (i.statut !== 'A_CONTROLER') fail_(i.statut === 'CLOS' ? 'Cet incident est déjà clos.' : 'Toutes les actions correctives doivent être faites avant le contrôle.');
    const note = str_(p.note); if (!note) fail_('Indiquez le résultat du contrôle.');
    if (p.accepte === false) {
      Db_.update('Incidents', 'inc_id', i.inc_id, { statut: 'EN_COURS', motif_renvoi: note });
      audit_(s, 'REJECT', 'Incidents', i.inc_id, { motif: note }); return true;
    }
    Db_.update('Incidents', 'inc_id', i.inc_id, { statut: 'CLOS', controle_note: note, clos_par: s.user_id, date_cloture: now_(), motif_renvoi: '' });
    audit_(s, 'CLOSE', 'Incidents', i.inc_id, { note: note });
    return true;
  }
};
