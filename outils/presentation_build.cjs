const pptxgen = require('pptxgenjs'), fs = require('fs'), path = require('path');
const React = require('react'), RDS = require('react-dom/server'), sharp = require('sharp');
const fa = require('react-icons/fa');
const VAR = process.argv[2] === 'horeca' ? 'horeca' : 'universel', HOR = VAR === 'horeca';
const LANG = ['fr', 'en', 'ar'].includes(process.argv[3]) ? process.argv[3] : 'fr', AR = LANG === 'ar';   // node outils/presentation_build.cjs horeca [fr|en|ar]
const IMGBASE = '/home/user/horeca/manuel/' + (HOR ? 'img_horeca' : 'img'), IMG = IMGBASE + (LANG === 'fr' ? '' : '_' + LANG) + '/';
const OUT = '/home/user/horeca/manuel/Presentation_' + (HOR ? 'Horeca' : 'Universelle') + (LANG === 'fr' ? '' : '_' + LANG.toUpperCase()) + '.pptx';
const TR = LANG === 'fr' ? null : require('./presentation_textes.cjs')[LANG], MANQUE = new Set(), VUS = new Set();
const tr = x => { if (typeof x !== 'string') return x; VUS.add(x); if (!TR) return x; if (x.startsWith('Gestion de restauration multi-sites  ·')) return x.replace('Gestion de restauration multi-sites', TR['Gestion de restauration multi-sites']); if (!/[A-Za-zÀ-ÿ\u0600-\u06FF]/.test(x)) return x; if (TR[x] !== undefined) return TR[x]; MANQUE.add(x); return x; };
const CONTACT = { nom: 'Rayane Redha Madani', tel: '0670779792', email: 'rayanem@gmail.com' }, K = require('./kit_commun.cjs');
const C = { dark: '1D4E5F', dark2: '163B48', green: '2A8F6F', amber: 'F0B429', ink: '16202B', mute: '5B6B78', light: 'F3F6F8', white: 'FFFFFF', line: 'D9E0E7' };
const H = 'Cambria', B = 'Calibri';
async function icon(name, color, size = 256) { const svg = RDS.renderToStaticMarkup(React.createElement(fa[name], { color: '#' + color, size })); const buf = await sharp(Buffer.from(svg)).png().toBuffer(); return 'image/png;base64,' + buf.toString('base64'); }

(async () => {
  const pres = new pptxgen(); pres.layout = 'LAYOUT_WIDE'; // 13.33 x 7.5
  const REC = []; const _add = pres.addSlide.bind(pres);
  pres.addSlide = function () { const s = _add(); const ops = []; REC.push({ ops, bg: null }); const cur = REC[REC.length - 1];
    return new Proxy(s, { get(t, k) { if (k === 'background') return t.background; if (['addText', 'addShape', 'addImage'].includes(k)) return function () { const a = [...arguments]; if (k === 'addText') { if (typeof a[0] === 'string') a[0] = tr(a[0]); else if (Array.isArray(a[0])) a[0] = a[0].map(r => r && typeof r.text === 'string' ? { ...r, text: tr(r.text) } : r); if (a[1] && LANG !== 'fr' && a[1].fontSize >= 40) a[1] = { ...a[1], fontSize: Math.round(a[1].fontSize * (AR ? 0.72 : 0.88)) }; if (AR && a[1]) a[1] = { ...a[1], rtlMode: true, align: a[1].align || 'right' }; } ops.push([k, JSON.parse(JSON.stringify(a.map(x => (x && x.data ? Object.assign({}, x, { data: 'x' }) : x))))]); return t[k].apply(t, a); }; const v = t[k]; return typeof v === 'function' ? v.bind(t) : v; },
      set(t, k, v) { if (k === 'background') cur.bg = v; t[k] = v; return true; } }); };
  pres.title = 'Gestion de restauration multi-sites'; pres.author = 'Rayane M.';
  const W = 13.33, Hh = 7.5, M = 0.6;
  const shadow = () => ({ type: 'outer', color: '000000', blur: 8, offset: 2, angle: 90, opacity: 0.14 });
  const title = (s, t, o = {}) => s.addText(t, { x: M, y: 0.45, w: W - 2 * M, h: 0.9, fontFace: H, fontSize: 34, bold: true, color: o.color || C.dark, margin: 0, isTextBox: true });
  const CROP = { 'caisse-detail': [232, 48, 896, 438], 'commande-depuis-stock': [232, 48, 896, 587], 'incident-fiche': [232, 48, 896, 340] };
  fs.mkdirSync('/tmp/deck/img_' + VAR + LANG, { recursive: true });
  const shot = async (s, f, x, y, w, h, o = {}) => {
    let src = sharp(fs.existsSync(IMG + f + '.png') ? IMG + f + '.png' : IMGBASE + '/' + f + '.png'), out = '/tmp/deck/img_' + VAR + LANG + '/' + f + '_' + w + 'x' + h + '.png', mode = 'cover';
    if (CROP[f]) { const [l, t, cw, ch] = CROP[f]; src = src.extract({ left: l, top: t, width: cw, height: ch }); const r = cw / ch; if (w / h > r) { const nw = h * r; x += (w - nw) / 2; w = nw; } else { const nh = w / r; y += (h - nh) / 2; h = nh; } mode = 'fit'; }
    if (mode === 'fit') await src.resize(Math.round(w * 200), Math.round(h * 200)).png().toFile(out);
    else await src.resize(Math.round(w * 200), Math.round(h * 200), { fit: 'cover', position: 'top' }).png().toFile(out);
    s.addImage({ path: out, x, y, w, h, shadow: shadow(), ...o }); };
  const foot = (s, n, dark) => s.addText('Gestion de restauration multi-sites  ·  © ' + new Date().getFullYear() + ' Rayane M.  ·  ' + n, { x: M, y: Hh - 0.45, w: W - 2 * M, h: 0.3, fontFace: B, fontSize: 10, color: dark ? 'A9C3CC' : C.mute, margin: 0, isTextBox: true });
  const iconRow = async (s, items, x, y, w, rowH, ic = C.green, dark = false) => {
    for (let i = 0; i < items.length; i++) {
      const [name, head, txt] = items[i], yy = y + i * rowH;
      s.addShape(pres.shapes.OVAL, { x, y: yy, w: 0.62, h: 0.62, fill: { color: ic } });
      s.addImage({ data: await icon(name, 'FFFFFF'), x: x + 0.15, y: yy + 0.15, w: 0.32, h: 0.32 });
      s.addText([{ text: head, options: { bold: true, fontSize: 17, color: dark ? C.white : C.ink, breakLine: true } }, { text: txt, options: { fontSize: 13.5, color: dark ? 'CFE3E9' : C.mute } }], { x: x + 0.85, y: yy - 0.06, w: w - 0.85, h: rowH - 0.05, fontFace: B, margin: 0, valign: 'top', isTextBox: true });
    }
  };
  let n = 0;

  // 1 — Titre
  { const s = pres.addSlide(); s.background = { color: C.dark };
    s.addText(HOR ? 'HORECA · HÔTELLERIE · RESTAURATION · TRAITEUR' : 'GESTION DE RESTAURATION', { x: M, y: 1.5, w: 6.4, h: 0.4, fontFace: B, fontSize: 14, bold: true, color: C.amber, charSpacing: 3, margin: 0, isTextBox: true });
    s.addText((HOR ? 'Votre Horeca, tous sites, un seul outil' : 'Tous vos sites, un seul outil'), { x: M, y: 2.0, w: 6.4, h: 1.9, fontFace: H, fontSize: 44, bold: true, color: C.white, margin: 0, valign: 'top', isTextBox: true });
    s.addText('Du besoin au repas facturé : approvisionnement, stocks, menus, coûts, caisse, qualité et rapports, pour chaque site et pour la direction.', { x: M, y: 4.1, w: 6.2, h: 1.3, fontFace: B, fontSize: 18, color: 'CFE3E9', margin: 0, valign: 'top', isTextBox: true });
    await shot(s, 'dashboard', 7.4, 0.9, 5.3, 5.7, { rounding: false }); }

  // 2 — Le problème
  { const s = pres.addSlide(); s.background = { color: C.white }; title(s, 'Le quotidien d\'une restauration multi-sites');
    await iconRow(s, [['FaFileAlt', 'Des papiers partout', 'Bons, attachements, inventaires : ressaisis, perdus, illisibles.'], ['FaTable', 'Des fichiers Excel isolés', 'Chaque site a sa version ; personne n\'a le total.'], ['FaBoxes', 'Un stock qu\'on découvre trop tard', 'Ruptures, périmés, achats en urgence.'], ['FaCoins', 'Un coût qu\'on calcule après coup', 'Le prix de revient journalier arrive quand il n\'est plus modifiable.']], M, 1.7, 6.6, 1.2, C.dark);
    s.addShape(pres.shapes.ROUNDED_RECTANGLE, { x: 8.0, y: 1.7, w: 4.7, h: 4.6, fill: { color: C.light }, rectRadius: 0.15, shadow: shadow() });
    s.addText('1 saisie', { x: 8.3, y: 2.1, w: 4.1, h: 1.2, fontFace: H, fontSize: 54, bold: true, color: C.green, margin: 0, isTextBox: true });
    s.addText('Une seule fois, à la source. Le stock, le coût, la facturation et les rapports s\'en déduisent : plus de ressaisie, plus d\'écart entre les sites.', { x: 8.3, y: 3.4, w: 4.1, h: 2.4, fontFace: B, fontSize: 17, color: C.mute, margin: 0, valign: 'top', isTextBox: true });
    foot(s, ++n + 1); }

  // 3 — La chaîne complète
  { const s = pres.addSlide(); s.background = { color: C.light }; title(s, 'Une chaîne complète, sans rupture');
    const steps = [['FaCalendarAlt', 'Prévoir', 'Effectifs du contrat, menus, besoins'], ['FaShoppingCart', 'Commander', 'Depuis le stock, en 1 clic'], ['FaTruck', 'Réceptionner', 'Contrôle et anomalies'], ['FaUtensils', 'Produire', 'Recettes, bons de sortie signés'], ['FaFileSignature', 'Facturer', 'Attachements signés des deux parties'], ['FaChartLine', 'Piloter', 'PRJ, écarts, rapports']];
    const bw = 1.8, gap = 0.28, x0 = (W - (6 * bw + 5 * gap)) / 2;
    for (let i = 0; i < 6; i++) { const x = x0 + i * (bw + gap);
      s.addShape(pres.shapes.ROUNDED_RECTANGLE, { x, y: 2.2, w: bw, h: 3.0, fill: { color: C.white }, rectRadius: 0.12, shadow: shadow() });
      s.addShape(pres.shapes.OVAL, { x: x + bw / 2 - 0.4, y: 2.45, w: 0.8, h: 0.8, fill: { color: i % 2 ? C.green : C.dark } });
      s.addImage({ data: await icon(steps[i][0], 'FFFFFF'), x: x + bw / 2 - 0.2, y: 2.65, w: 0.4, h: 0.4 });
      s.addText(steps[i][1], { x: x + 0.1, y: 3.4, w: bw - 0.2, h: 0.45, fontFace: H, fontSize: 19, bold: true, color: C.ink, align: 'center', margin: 0, isTextBox: true });
      s.addText(steps[i][2], { x: x + 0.12, y: 3.9, w: bw - 0.24, h: 1.1, fontFace: B, fontSize: 13, color: C.mute, align: 'center', margin: 0, valign: 'top', isTextBox: true }); }
    s.addText('Chaque étape alimente la suivante : une seule saisie, des chiffres identiques pour tous.', { x: M, y: 5.8, w: W - 2 * M, h: 0.5, fontFace: B, fontSize: 17, italic: true, color: C.dark, align: 'center', margin: 0, isTextBox: true });
    foot(s, ++n + 1); }

  // 4 — Pilotage
  { const s = pres.addSlide(); s.background = { color: C.white }; title(s, 'Pilotage : la situation en un coup d\'œil');
    await shot(s, 'dashboard', M, 1.55, 7.4, 4.9);
    await iconRow(s, [['FaTachometerAlt', 'Jauges vert / orange / rouge', 'Dette échue, stock, réceptions, PRJ.'], ['FaBell', 'Points à traiter', 'Un clic ouvre l\'écran concerné.'], ['FaChartBar', 'Flux et tendances', 'Achats, paiements, dettes, PRJ sur 14 jours.']], 8.5, 1.75, 4.3, 1.5);
    foot(s, ++n + 1); }

  // 5 — Approvisionnement
  { const s = pres.addSlide(); s.background = { color: C.light }; title(s, 'Commander depuis le stock, en un clic');
    await shot(s, 'commande-depuis-stock', 6.2, 1.5, 6.5, 4.9);
    await iconRow(s, [['FaMagic', 'Proposition automatique', 'Besoin des menus ou consommation moyenne, moins stock et livraisons en route.'], ['FaExclamationTriangle', 'Les produits épuisés d\'abord', 'Rien n\'est oublié.'], ['FaFilePdf', 'Fiche inventaire / commande', 'Le formulaire papier, prérempli, en PDF.']], M, 1.7, 5.3, 1.55);
    foot(s, ++n + 1); }

  // 6 — Cuisine et menus
  { const s = pres.addSlide(); s.background = { color: C.white }; title(s, 'Recettes, menus et bons de sortie signés');
    await shot(s, 'menus', M, 1.55, 6.2, 4.9, { });
    await iconRow(s, [['FaBook', 'Recettes et coût par personne', 'Quantités pour une base de personnes, chiffrées.'], ['FaClipboardList', 'Bon de sortie calculé', 'Écart toléré réglable ; motif obligatoire au-delà.'], ['FaSignature', 'Signature nominative', 'Demandeur au choix, magasinier : nom et poste sur le bon.'], ['FaCalendarWeek', 'Planning de la semaine', 'Copie de la semaine précédente en un clic.']], 7.2, 1.6, 5.5, 1.2);
    foot(s, ++n + 1); }

  // 7 — Attachements
  { const s = pres.addSlide(); s.background = { color: C.light }; title(s, 'Attachements : la base de la facturation');
    await shot(s, 'attachement-jour', 7.1, 1.4, 5.6, 5.0);
    await iconRow(s, [['FaUserCheck', 'Deux signataires, nominatifs', 'Client et prestataire : nom et poste, sur le jour comme sur le mois.'], ['FaLock', 'Prix figés à la signature', 'Un tarif modifié ne change pas les jours déjà signés.'], ['FaLanguage', 'Formulaire bilingue en PDF', 'Prêt à imprimer, à signer et à archiver.']], M, 1.7, 6.2, 1.55);
    foot(s, ++n + 1); }

  // 8 — Caisse
  { const s = pres.addSlide(); s.background = { color: C.white }; title(s, 'Caisse de site : chaque euro est tracé');
    const st = [['Demande', 'Responsable du site'], ['Validation', 'Direction des opérations'], ['Versement', 'Service financier'], ['Achats locaux', 'Entrée en stock au prix payé'], ['Clôture', 'Justification et reliquat']];
    const bw = 2.2, g = 0.25, x0 = M;
    st.forEach((a, i) => { const x = x0 + i * (bw + g);
      s.addShape(pres.shapes.ROUNDED_RECTANGLE, { x, y: 1.6, w: bw, h: 1.15, fill: { color: i % 2 ? C.green : C.dark }, rectRadius: 0.1 });
      s.addText([{ text: a[0], options: { bold: true, fontSize: 16, breakLine: true } }, { text: a[1], options: { fontSize: 11.5 } }], { x: x + 0.1, y: 1.6, w: bw - 0.2, h: 1.15, fontFace: B, color: C.white, align: 'center', valign: 'middle', margin: 0, isTextBox: true }); });
    await shot(s, 'caisse-detail', M, 3.1, 6.6, 3.5);
    s.addText([{ text: 'Une caisse par site', options: { bold: true, fontSize: 18, color: C.ink, breakLine: true } }, { text: 'Indépendante des autres sites.', options: { fontSize: 14, color: C.mute, breakLine: true } }, { text: ' ', options: { fontSize: 6, breakLine: true } },
      { text: 'Le coût entre dans le PRJ', options: { bold: true, fontSize: 18, color: C.ink, breakLine: true } }, { text: 'Chaque dépense est un achat local : stock, prix, pièce, fournisseur.', options: { fontSize: 14, color: C.mute, breakLine: true } }, { text: ' ', options: { fontSize: 6, breakLine: true } },
      { text: 'Quatre signatures nominatives', options: { bold: true, fontSize: 18, color: C.ink, breakLine: true } }, { text: 'Demandeur, validation, versement, fonds reçus.', options: { fontSize: 14, color: C.mute } }], { x: 7.6, y: 3.2, w: 5.1, h: 3.3, fontFace: B, margin: 0, valign: 'top', isTextBox: true });
    foot(s, ++n + 1); }

  // 9 — Qualité
  { const s = pres.addSlide(); s.background = { color: C.light }; title(s, 'Qualité : incidents, pertes, rapport quotidien');
    const cards = [['incidents', 'Incidents et réclamations', 'Problème → cause → action → responsable → échéance → contrôle.'], ['pertes', 'Pertes et gaspillage', 'Motif obligatoire ; le coût entre dans le PRJ.'], ['rapport-quotidien-direction', 'Rapport quotidien', 'Chiffres calculés, transmis et signés chaque jour.']];
    const cw = 3.85, g = 0.3;
    for (const [i, c] of cards.entries()) { const x = M + i * (cw + g);
      s.addShape(pres.shapes.ROUNDED_RECTANGLE, { x, y: 1.6, w: cw, h: 4.9, fill: { color: C.white }, rectRadius: 0.12, shadow: shadow() });
      await shot(s, c[0], x + 0.2, 1.8, cw - 0.4, 2.4, { shadow: undefined });
      s.addText(c[1], { x: x + 0.25, y: 4.4, w: cw - 0.5, h: 0.5, fontFace: H, fontSize: 19, bold: true, color: C.dark, margin: 0, isTextBox: true });
      s.addText(c[2], { x: x + 0.25, y: 4.95, w: cw - 0.5, h: 1.4, fontFace: B, fontSize: 14, color: C.mute, margin: 0, valign: 'top', isTextBox: true }); }
    foot(s, ++n + 1); }

  // 10 — Rapports
  { const s = pres.addSlide(); s.background = { color: C.white }; title(s, '20 rapports, PDF et Excel');
    await shot(s, 'rapports-resultat', 6.3, 1.5, 6.4, 4.9);
    await iconRow(s, [['FaFilter', 'Filtrer comme vous voulez', 'Période, site, client : seuls les filtres utiles apparaissent.'], ['FaFileExcel', 'Consulter, PDF, Excel', 'À l\'écran, en mise en page ou en listing complet.'], ['FaUserShield', 'Chacun voit son périmètre', 'Droits par rapport, montants protégés, un site ne voit que lui-même.']], M, 1.7, 5.5, 1.55, C.dark);
    foot(s, ++n + 1); }

  // 11 — Rôles
  { const s = pres.addSlide(); s.background = { color: C.dark }; title(s, 'Un rôle, des droits adaptés', { color: C.white });
    const roles = [['Direction', 'Voit et décide : configuration, finances, sauvegardes'], ['Opérations', 'Valide commandes, inventaires, caisse, incidents'], ['Superviseur', 'Contrôle les sites, audite, clôt les incidents'], ['Achats', 'Catalogue, bons de commande, expéditions'], ['Finance', 'Paiements, versements de caisse, dettes'], ['Responsable de site', 'Effectifs, commandes, menus, caisse, rapport du jour'], ['Chef de cuisine', 'Menus, bons de sortie, incidents, pertes'], ['Magasinier', 'Réceptions, sorties, inventaires, pertes']];
    const cw = 2.85, ch = 1.85, g = 0.25;
    roles.forEach((r, i) => { const x = M + (i % 4) * (cw + g), y = 1.7 + Math.floor(i / 4) * (ch + g);
      s.addShape(pres.shapes.ROUNDED_RECTANGLE, { x, y, w: cw, h: ch, fill: { color: C.dark2 }, rectRadius: 0.1, line: { color: '2F6172', width: 1 } });
      s.addText([{ text: r[0], options: { bold: true, fontSize: 18, color: C.amber, breakLine: true } }, { text: r[1], options: { fontSize: 13.5, color: 'DCEAEE' } }], { x: x + 0.2, y: y + 0.15, w: cw - 0.4, h: ch - 0.3, fontFace: B, margin: 0, valign: 'top', isTextBox: true }); });
    s.addText('Droits réglables compte par compte : voir, modifier, montants d\'achat, finances, exports. Les comptes de site ne voient que leurs sites.', { x: M, y: 5.95, w: W - 2 * M, h: 0.7, fontFace: B, fontSize: 15, color: 'CFE3E9', margin: 0, isTextBox: true });
    foot(s, ++n + 1, true); }

  // 12 — Multilingue
  { const s = pres.addSlide(); s.background = { color: C.white }; title(s, 'Multilingue, à votre image');
    await shot(s, 'langue-arabe', M, 1.55, 7.0, 4.6);
    await shot(s, 'mobile', 7.9, 1.55, 2.2, 4.6);
    s.addText([{ text: 'Français · English · العربية', options: { bold: true, fontSize: 15, color: C.ink, breakLine: true } }, { text: 'Bascule en un clic, écriture de droite à gauche en arabe.', options: { fontSize: 13.5, color: C.mute, breakLine: true } }, { text: ' ', options: { fontSize: 6, breakLine: true } },
      { text: 'Votre marque', options: { bold: true, fontSize: 18, color: C.ink, breakLine: true } }, { text: 'Logo, nom, couleurs, devise, mentions légales.', options: { fontSize: 13.5, color: C.mute, breakLine: true } }, { text: ' ', options: { fontSize: 6, breakLine: true } },
      { text: 'Sur téléphone', options: { bold: true, fontSize: 18, color: C.ink, breakLine: true } }, { text: 'Interface adaptée aux petits écrans.', options: { fontSize: 13.5, color: C.mute } }], { x: 10.35, y: 1.6, w: 2.4, h: 4.6, fontFace: B, margin: 0, valign: 'top', isTextBox: true });
    foot(s, ++n + 1); }

  // 12b — Signature électronique
  { const s = pres.addSlide(); s.background = { color: C.white }; title(s, 'Signature électronique nominative');
    await shot(s, 'pdf-bon-sortie', 7.0, 1.4, 5.7, 5.1);
    await iconRow(s, [['FaSignature', 'Chacun signe avec son compte', 'Seule la personne choisie peut signer en son nom : mot de passe personnel.'], ['FaCertificate', 'Sceau infalsifiable', 'Nom, poste, date et code de sceau imprimés sur chaque PDF.'], ['FaSearch', 'Vérifiable à tout moment', 'Un code saisi dans « Vérifier une signature » confirme le document.']], M, 1.7, 6.1, 1.5);
    foot(s, ++n + 1); }

  // 12c — Démarrage guidé et tableau de bord par profil
  { const s = pres.addSlide(); s.background = { color: C.light }; title(s, 'Mise en service guidée, accueil par profil');
    await shot(s, 'assistant-entreprise', M, 1.55, 5.9, 4.6);
    await shot(s, 'accueil-direction', 6.8, 1.55, 5.9, 4.6);
    s.addText('Assistant d\'installation : entreprise, logo, couleurs, premier site', { x: M, y: 6.25, w: 5.9, h: 0.4, fontFace: B, fontSize: 13, color: C.mute, margin: 0, isTextBox: true });
    s.addText('Chaque profil arrive sur ses propres chiffres et ses points à traiter', { x: 6.8, y: 6.25, w: 5.9, h: 0.4, fontFace: B, fontSize: 13, color: C.mute, margin: 0, isTextBox: true });
    foot(s, ++n + 1); }

  // 12d — Application sur l'écran d'accueil
  { const s = pres.addSlide(); s.background = { color: C.dark }; title(s, 'Installable sur téléphone et ordinateur', { color: C.white });
    await shot(s, 'installer', M, 1.55, 7.2, 4.6);
    await iconRow(s, [['FaMobileAlt', 'Comme une application', 'Une icône sur l\'écran d\'accueil, plein écran, sans magasin d\'applications.'], ['FaSync', 'Toujours à jour', 'Une mise à jour pour tous les sites en même temps.'], ['FaGlobe', 'Partout', 'iPhone, Android, Windows, Mac : le même outil.']], 8.1, 1.7, 4.7, 1.5, C.green, true);
    foot(s, ++n + 1, true); }

  // 13 — Technologie
  { const s = pres.addSlide(); s.background = { color: C.light }; title(s, 'Simple à déployer, sûre par conception');
    await iconRow(s, [['FaCloud', 'Sans serveur à gérer', 'Fonctionne dans le navigateur : aucun matériel à acheter, aucune installation.'], ['FaDatabase', 'Vos données restent chez vous', 'Une base de données qui vous appartient, sauvegardée et restaurable.']], M, 1.8, 5.9, 1.55, C.green);
    await iconRow(s, [['FaLock', 'Droits appliqués côté serveur', 'Mots de passe protégés, sessions limitées, un site ne voit jamais les autres.'], ['FaHistory', 'Traçabilité', 'Chaque action importante est enregistrée : qui, quand, quoi.']], 6.9, 1.8, 5.9, 1.55, C.dark);
    s.addShape(pres.shapes.ROUNDED_RECTANGLE, { x: M, y: 5.1, w: W - 2 * M, h: 1.35, fill: { color: C.white }, rectRadius: 0.12, shadow: shadow() });
    s.addText('Aide intégrée et manuel illustré : chaque écran est expliqué pas à pas, par rôle, avec recherche.', { x: M + 0.35, y: 5.25, w: W - 2 * M - 0.7, h: 1.05, fontFace: B, fontSize: 18, color: C.dark, bold: true, valign: 'middle', margin: 0, isTextBox: true });
    foot(s, ++n + 1); }

  // 14 — Démarrage
  { const s = pres.addSlide(); s.background = { color: C.white }; title(s, 'Démarrer en quatre étapes');
    const st = [['1', 'Importer vos produits', 'Un fichier Excel : familles, unités, prix, seuils.'], ['2', 'Tester avec la démonstration', 'Données prêtes et un compte par rôle, effaçables en un clic.'], ['3', 'Créer sites et utilisateurs', 'Clients, effectifs du contrat, signataires, droits.'], ['4', 'Lancer', 'Formation avec le manuel ; sauvegarde avant le premier jour.']];
    const cw = 2.85, g = 0.25;
    st.forEach((a, i) => { const x = M + i * (cw + g);
      s.addShape(pres.shapes.ROUNDED_RECTANGLE, { x, y: 1.7, w: cw, h: 3.9, fill: { color: C.light }, rectRadius: 0.12 });
      s.addShape(pres.shapes.OVAL, { x: x + 0.3, y: 1.95, w: 0.9, h: 0.9, fill: { color: i % 2 ? C.green : C.dark } });
      s.addText(a[0], { x: x + 0.3, y: 1.95, w: 0.9, h: 0.9, fontFace: H, fontSize: 30, bold: true, color: C.white, align: 'center', valign: 'middle', margin: 0, isTextBox: true });
      s.addText(a[1], { x: x + 0.3, y: 3.1, w: cw - 0.6, h: 0.9, fontFace: H, fontSize: 19, bold: true, color: C.ink, margin: 0, valign: 'top', isTextBox: true });
      s.addText(a[2], { x: x + 0.3, y: 4.05, w: cw - 0.6, h: 1.4, fontFace: B, fontSize: 14, color: C.mute, margin: 0, valign: 'top', isTextBox: true }); });
    s.addText('Le fichier Excel des produits se met à jour aussi vite : exportez, corrigez les prix, réimportez.', { x: M, y: 5.95, w: W - 2 * M, h: 0.5, fontFace: B, fontSize: 15, italic: true, color: C.mute, margin: 0, isTextBox: true });
    foot(s, ++n + 1); }

  // 15 — Conclusion
  { const s = pres.addSlide(); s.background = { color: C.dark };
    s.addText(HOR ? 'Prêt à voir vos cuisines,\nrestaurants et hôtels\nau même endroit ?' : 'Prêt à voir vos sites\nau même endroit ?', { x: M, y: 2.0, w: 8, h: 2.2, fontFace: H, fontSize: 46, bold: true, color: C.white, margin: 0, valign: 'top', isTextBox: true });
    s.addText('Démonstration en ligne, avec vos produits, vos sites et vos rôles.', { x: M, y: 4.4, w: 7.4, h: 0.9, fontFace: B, fontSize: 20, color: 'CFE3E9', margin: 0, valign: 'top', isTextBox: true });
    s.addShape(pres.shapes.ROUNDED_RECTANGLE, { x: M, y: 5.5, w: 6.4, h: 0.75, fill: { color: C.amber }, rectRadius: 0.12 });
    s.addText(CONTACT.tel + '  ·  ' + CONTACT.email, { x: M, y: 5.5, w: 6.4, h: 0.75, fontFace: B, fontSize: 20, bold: true, color: C.ink, align: 'center', valign: 'middle', margin: 0, isTextBox: true });
    s.addText(CONTACT.nom + ' — Rayane M.', { x: M, y: 6.4, w: 6.4, h: 0.4, fontFace: B, fontSize: 15, color: 'CFE3E9', margin: 0, isTextBox: true });
    await shot(s, 'connexion', 8.5, 1.2, 4.2, 3.7);
    s.addShape(pres.shapes.ROUNDED_RECTANGLE, { x: 8.5, y: 5.05, w: 1.7, h: 1.7, fill: { color: 'FFFFFF' }, rectRadius: 0.08 });
    s.addImage({ path: K.QR, x: 8.58, y: 5.13, w: 1.54, h: 1.54 });
    s.addText([{ text: 'Essayez en ligne', options: { bold: true, fontSize: 16, color: C.white, breakLine: true } }, { text: K.ESSAI_AFF, options: { fontSize: 15, color: C.amber, bold: true, breakLine: true } }, { text: 'inscription en une minute', options: { fontSize: 12, color: 'CFE3E9' } }], { x: 10.35, y: 5.15, w: 2.6, h: 1.5, fontFace: B, margin: 0, valign: 'middle', isTextBox: true }); }

  if (MANQUE.size) console.log('TEXTES SANS TRADUCTION (' + MANQUE.size + ') :\n' + [...MANQUE].map(x => JSON.stringify(x)).join('\n'));
  if (process.env.DUMP) fs.writeFileSync(process.env.DUMP, JSON.stringify([...VUS], null, 1));
  await pres.writeFile({ fileName: OUT });
  fs.writeFileSync('/tmp/deck/rec_' + VAR + '.json', JSON.stringify(REC));
  console.log('ok');
})().catch(e => { console.error(e); process.exit(1); });
