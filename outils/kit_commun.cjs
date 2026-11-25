/** Éléments communs du kit commercial : adresse définitive, démonstration, contact, QR code (manuel/kit_commercial/qr_horeca.png). */
const path = require('path'), fs = require('fs');
const ROOT = path.resolve(__dirname, '..');
module.exports = {
  URL: 'https://horeca.jawladev.com/', HOTE: 'horeca.jawladev.com', DEMO: { id: 'demo', pw: 'demo' },
  CONTACT: { nom: 'Rayane Redha Madani', court: 'Rayane M.', tel: '0670779792', email: 'rayanem@gmail.com' },
  QR: path.join(ROOT, 'manuel', 'kit_commercial', 'qr_horeca.png'),
  qrData: () => 'data:image/png;base64,' + fs.readFileSync(path.join(ROOT, 'manuel', 'kit_commercial', 'qr_horeca.png')).toString('base64'),
  COPYRIGHT: '© 2026 JawlaDev — Tous droits réservés'
};
