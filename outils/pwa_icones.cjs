/**
 * pwa_icones.cjs — fabrique les icônes de l'application installable (PWA) à partir du logo de l'entreprise.
 *   node outils/pwa_icones.cjs <logo.png|jpg|svg|webp> [dossier=docs] [fond=#ffffff]
 * Produit icon-192.png et icon-512.png : carrées, logo centré sans être rogné, avec une marge de sécurité (zone « maskable » : Android peut
 * arrondir ou découper les bords). Sans argument : utilise le logo neutre par défaut (LogoDefaut.gs).
 */
const fs = require('fs'), path = require('path'), sharp = require('sharp');
(async () => {
  const ROOT = path.resolve(__dirname, '..');
  let src = process.argv[2], out = path.resolve(process.argv[3] || path.join(ROOT, 'docs')), fond = process.argv[4] || '#ffffff';
  let buf;
  if (src) buf = fs.readFileSync(src);
  else { const m = /'data:image\/[a-z+]+;base64,([^']+)'/.exec(fs.readFileSync(path.join(ROOT, 'LogoDefaut.gs'), 'utf8')); buf = Buffer.from(m[1], 'base64'); }
  fs.mkdirSync(out, { recursive: true });
  for (const t of [192, 512]) {
    const zone = Math.round(t * 0.72); // le logo occupe 72 % : reste lisible une fois découpé en rond par Android
    const logo = await sharp(buf, { density: 300 }).resize(zone, zone, { fit: 'inside', background: { r: 0, g: 0, b: 0, alpha: 0 } }).png().toBuffer();
    await sharp({ create: { width: t, height: t, channels: 4, background: fond } }).composite([{ input: logo, gravity: 'center' }]).png().toFile(path.join(out, 'icon-' + t + '.png'));
    console.log('icon-' + t + '.png');
  }
})().catch(e => { console.error(e.message); process.exit(1); });
