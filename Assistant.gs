/**
 * Assistant.gs — assistant d'installation : à la première connexion du Gérant sur une base vierge (aucun site), il propose, étape par étape et
 * toujours facultativement, les informations de base (entreprise et logo, couleurs, premier site et client, produits, utilisateurs).
 * Terminé ou passé, il ne revient plus tout seul ; il reste disponible dans Administration → Assistant d'installation.
 */
const Assistant_ = {
  termine_() { return str_(param_('assistant_termine', '')) === '1'; },
  // Affichage automatique : Gérant, assistant non terminé et base encore sans aucun site (une installation en service n'est jamais dérangée)
  afficher_(s) { return s.role === 'ADMIN' && !this.termine_() && !Db_.all('Sites').length; },

  etat(s) {
    assertAdmin_(s);
    const ent = Db_.all('Entreprise')[0] || {};
    return { termine: this.termine_(), entreprise: { raison_sociale: ent.raison_sociale === 'Ma société' ? '' : (ent.raison_sociale || ''), raison_sociale_ar: ent.raison_sociale_ar || '', adresse: ent.adresse || '', telephone: ent.telephone || '', email: ent.email || '',
        identifiant_fiscal: ent.identifiant_fiscal || '', rc: ent.rc || '', article_imposition: ent.article_imposition || '', devise: ent.devise || 'DZD', fax: ent.fax || '', mobile: ent.mobile || '', entete_document: ent.entete_document || '' },
      theme: theme_(), repas: Db_.all('Types_Repas').filter(function (r) { return toBool_(r.actif) && ['PDJ', 'DEJ', 'DIN'].indexOf(r.code) >= 0; }).map(function (r) { return { code: r.code, libelle: r.libelle }; }),
      nb: { sites: Db_.all('Sites').length, clients: Db_.all('Clients').length, produits: Db_.all('Catalogue_Produits').length, utilisateurs: Db_.all('Users').length } };
  },

  terminer(s) {
    assertAdmin_(s);
    if (!Db_.update('Parametres', 'cle', 'assistant_termine', { valeur: '1' })) Db_.insert('Parametres', { cle: 'assistant_termine', valeur: '1', type: 'text', groupe: 'Système', libelle: 'Assistant d\'installation terminé' });
    audit_(s, 'UPDATE', 'Parametres', 'assistant_termine', {});
    return true;
  }
};
