/** Éléments communs du kit commercial : adresse définitive, démonstration, contact, QR code (manuel/kit_commercial/qr_tamwin.png). */
const path = require('path'), fs = require('fs');
const ROOT = path.resolve(__dirname, '..');
module.exports = {
  URL: 'https://horeca.jawladev.com/', HOTE: 'horeca.jawladev.com', DEMO: { id: 'demo', pw: 'demo' },
  // Parcours de vente unique (décision du propriétaire, 22/12) : tous les supports mènent à l'inscription à l'essai gratuit ; la démo (demo / demo) se donne sur demande, jamais dans les supports.
  SLOGAN: 'Catering & restauration : zéro gaspillage, 100 % visibilité.', NOM: 'Tamwin', ESSAI: 'https://jawladev.com/#horeca/essai', ESSAI_AFF: 'jawladev.com/#horeca/essai',
  CONTACT: { nom: 'Rayane Redha Madani', court: 'Rayane M.', tel: '0670779792', email: 'rayanem@gmail.com' },
  QR: path.join(ROOT, 'manuel', 'kit_commercial', 'qr_tamwin.png'),
  qrData: () => 'data:image/png;base64,' + fs.readFileSync(path.join(ROOT, 'manuel', 'kit_commercial', 'qr_tamwin.png')).toString('base64'),
  COPYRIGHT: '© 2026 JawlaDev — Tous droits réservés'
};
