/**
 * Sauvegardes.gs — écran « Sauvegardes » du Gérant (Configuration → Base de données). Le travail est fait par la brique serveur (php_port/runtime/Sauvegardes.php) :
 * chaque entreprise ne voit et ne restaure que SON espace ; le fichier est chiffré ; une sauvegarde « avant restauration » est créée automatiquement.
 */
const SauvegardesApp_ = {
  run(action, s, p) {
    const r = Sauvegardes_.run(action, s.login, p || {});
    if (r.erreur) fail_(r.erreur);
    return r;
  }
};
