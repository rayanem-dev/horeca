<?php http_response_code(404); exit; ?>
<script>
/* ═══════════════════════════════════════════════════════════════════════════════════════════
   Export_UI.html — génération de vrais fichiers PDF (A4) et Excel (.xlsx), sans aucune librairie externe.
   printDoc(spec)  → télécharge le PDF nommé spec.fichier + « .pdf »  (BC-…, BL-…, BD-…, BR-…, FACT-…)
   xlsxDownload({ fichier, feuilles:[…] }) → télécharge un classeur Excel mis en forme.
   Les moteurs (pdfDocument_, xlsxWorkbook_) sont des fonctions pures : ils tournent aussi hors navigateur pour les tests.
   ═══════════════════════════════════════════════════════════════════════════════════════════ */

// ───────────── Noms de fichiers standardisés ─────────────
// Un numéro « BC-2026-001 » ou « BC-000001 » devient « 2026-001 » / « 000001 » : le préfixe du fichier dépend du TYPE de document.
//   BC bon de commande · BL bon de livraison / réception · BD bon de demande (demande d'achat) · BR bon de reconstitution · FACT facture / reçu
// Texte libre → morceau de nom de fichier (sans accents ni espaces) : « Alger » + « Viandes & Poissons » → « Alger-Viandes-Poissons »
function docSlug(s) { return String(s == null ? '' : s).normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/[^A-Za-z0-9]+/g, '-').replace(/^-+|-+$/g, ''); }
function docFileName(type, numero) {
  const n = String(numero == null ? '' : numero).replace(/^[A-Za-z]+-/, '').trim() || todayIso();
  return (type + '-' + n).replace(/[^A-Za-z0-9._-]+/g, '-');
}

// ───────────── Moteur PDF ─────────────
// Largeurs des caractères Helvetica / Helvetica-Bold (codes 32 à 255, encodage WinAnsi), en 1/1000 d'em
const PDF_W_ = { n: [278, 278, 355, 556, 556, 889, 667, 191, 333, 333, 389, 584, 278, 333, 278, 278, 556, 556, 556, 556, 556, 556, 556, 556, 556, 556, 278, 278, 584, 584, 584, 556, 1015, 667, 667, 722, 722, 667, 611, 778, 722, 278, 500, 667, 556, 833, 722, 778, 667, 778, 722, 667, 611, 722, 667, 944, 667, 667, 611, 278, 278, 278, 469, 556, 333, 556, 556, 500, 556, 556, 278, 556, 556, 222, 222, 500, 222, 833, 556, 556, 556, 556, 333, 500, 278, 556, 500, 722, 500, 500, 500, 334, 260, 334, 584, 278, 278, 556, 278, 278, 278, 278, 278, 278, 278, 278, 278, 278, 278, 556, 278, 556, 556, 278, 278, 278, 278, 278, 278, 278, 278, 278, 278, 278, 278, 556, 278, 278, 278, 333, 556, 556, 556, 556, 260, 556, 333, 737, 370, 556, 584, 333, 737, 333, 400, 584, 333, 333, 333, 556, 537, 278, 333, 333, 365, 556, 834, 834, 834, 611, 667, 667, 667, 667, 667, 667, 1000, 722, 667, 667, 667, 667, 278, 278, 278, 278, 722, 722, 778, 778, 778, 778, 778, 584, 778, 722, 722, 722, 722, 667, 667, 611, 556, 556, 556, 556, 556, 556, 889, 500, 556, 556, 556, 556, 278, 278, 278, 278, 556, 556, 556, 556, 556, 556, 556, 584, 611, 556, 556, 556, 556, 500, 556, 500], b: [278, 333, 474, 556, 556, 889, 722, 238, 333, 333, 389, 584, 278, 333, 278, 278, 556, 556, 556, 556, 556, 556, 556, 556, 556, 556, 333, 333, 584, 584, 584, 611, 975, 722, 722, 722, 722, 667, 611, 778, 722, 278, 556, 722, 611, 833, 722, 778, 667, 778, 722, 667, 611, 722, 667, 944, 667, 667, 611, 333, 278, 333, 584, 556, 333, 556, 611, 556, 611, 556, 333, 611, 611, 278, 278, 556, 278, 889, 611, 611, 611, 611, 389, 556, 333, 611, 556, 778, 556, 556, 500, 389, 280, 389, 584, 278, 278, 611, 278, 278, 278, 278, 278, 278, 278, 278, 278, 278, 278, 611, 278, 611, 611, 278, 278, 278, 278, 278, 278, 278, 278, 278, 278, 278, 278, 611, 278, 278, 278, 333, 556, 556, 556, 556, 280, 556, 333, 737, 370, 556, 584, 333, 737, 333, 400, 584, 333, 333, 333, 611, 556, 278, 333, 333, 365, 556, 834, 834, 834, 611, 722, 722, 722, 722, 722, 722, 1000, 722, 667, 667, 667, 667, 278, 278, 278, 278, 722, 722, 778, 778, 778, 778, 778, 584, 778, 722, 722, 722, 722, 667, 667, 611, 556, 556, 556, 556, 556, 556, 889, 556, 556, 556, 556, 556, 278, 278, 278, 278, 611, 611, 611, 611, 611, 611, 611, 584, 611, 611, 611, 611, 611, 556, 611, 556] };
const PDF_CP1252_ = { 8364: 128, 8218: 130, 402: 131, 8222: 132, 8230: 133, 8224: 134, 8225: 135, 710: 136, 8240: 137, 352: 138, 8249: 139, 338: 140, 381: 142, 8216: 145, 8217: 146,
  8220: 147, 8221: 148, 8226: 149, 8211: 150, 8212: 151, 732: 152, 8482: 153, 353: 154, 8250: 155, 339: 156, 382: 158, 376: 159 };

function pdfCodes_(str) {
  const out = [];
  String(str == null ? '' : str).replace(/[   ]/g, ' ').replace(/[\r\n\t]+/g, ' ').split('').forEach(function (ch) {
    const c = ch.charCodeAt(0);
    if (c >= 32 && c < 127) out.push(c);
    else if (c >= 160 && c < 256) out.push(c);
    else if (PDF_CP1252_[c]) out.push(PDF_CP1252_[c]);
    else if (c === 8594 || c === 8592) out.push(45);
    else out.push(63);
  });
  return out;
}
function pdfWidth_(str, bold, size) {
  const w = bold ? PDF_W_.b : PDF_W_.n; let t = 0;
  pdfCodes_(str).forEach(function (c) { t += (w[c - 32] || 0); });
  return t * size / 1000;
}
// Coupe un texte en lignes de largeur maximale `width` (espaces normaux = points de coupure, espaces insécables jamais coupés)
function pdfWrap_(str, width, bold, size) {
  const lines = []; let cur = '';
  String(str == null ? '' : str).split('\n').forEach(function (para) {
    cur = '';
    para.split(' ').forEach(function (word) {
      let w = word;
      while (pdfWidth_(w, bold, size) > width && w.length > 1) { // mot plus large que la colonne : on le coupe
        let k = w.length - 1; while (k > 1 && pdfWidth_(w.slice(0, k), bold, size) > width) k--;
        if (cur) { lines.push(cur); cur = ''; }
        lines.push(w.slice(0, k)); w = w.slice(k);
      }
      const test = cur ? cur + ' ' + w : w;
      if (cur && pdfWidth_(test, bold, size) > width) { lines.push(cur); cur = w; } else cur = test;
    });
    lines.push(cur);
  });
  return lines.length ? lines : [''];
}
const pdfHex_ = function (codes) { return codes.map(function (c) { return (c < 16 ? '0' : '') + c.toString(16); }).join(''); };
const pdfNum_ = function (n) { return (Math.round(n * 100) / 100).toString(); };
const pdfRgb_ = function (hex) { const n = parseInt(hex.slice(1), 16); return [(n >> 16) / 255, ((n >> 8) & 255) / 255, (n & 255) / 255].map(function (v) { return v.toFixed(3); }).join(' '); };

// Assemble les objets PDF (catalogue, polices, image, pages) et la table des références en un Uint8Array
function pdfAssemble_(pages, image, title) {
  const bin = function (s) { const a = new Uint8Array(s.length); for (let i = 0; i < s.length; i++) a[i] = s.charCodeAt(i) & 255; return a; };
  const objs = []; // objs[i] = liste de morceaux (chaînes ou Uint8Array) de l'objet numéro i + 1
  const add = function (parts) { objs.push(parts); return objs.length; };
  const catalog = add(null), pagesObj = add(null), f1 = add(['<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>']),
    f2 = add(['<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>']);
  let img = 0;
  if (image) img = add(['<< /Type /XObject /Subtype /Image /Width ' + image.w + ' /Height ' + image.h + ' /ColorSpace /DeviceRGB /BitsPerComponent 8 /Filter /DCTDecode /Length ' + image.bytes.length + ' >>\nstream\n', image.bytes, '\nendstream']);
  const kids = [];
  pages.forEach(function (content) {
    const c = add(['<< /Length ' + content.length + ' >>\nstream\n', bin(content), '\nendstream']);
    kids.push(add(['<< /Type /Page /Parent ' + pagesObj + ' 0 R /MediaBox [0 0 595.28 841.89] /Contents ' + c + ' 0 R /Resources << /Font << /F1 ' + f1 + ' 0 R /F2 ' + f2 + ' 0 R >>' +
      (img ? ' /XObject << /Im1 ' + img + ' 0 R >>' : '') + ' >> >>']));
  });
  objs[catalog - 1] = ['<< /Type /Catalog /Pages ' + pagesObj + ' 0 R >>'];
  objs[pagesObj - 1] = ['<< /Type /Pages /Count ' + kids.length + ' /Kids [' + kids.map(function (k) { return k + ' 0 R'; }).join(' ') + '] >>'];
  const t16 = 'FEFF' + String(title || '').split('').map(function (ch) { const c = ch.charCodeAt(0); return ('0000' + c.toString(16)).slice(-4); }).join('');
  const info = add(['<< /Title <' + t16 + '> /Producer (Gestion de restauration multi-sites) >>']);
  const chunks = [bin('%PDF-1.4\n%\xe2\xe3\xcf\xd3\n')], offsets = []; let pos = chunks[0].length;
  objs.forEach(function (parts, i) {
    offsets.push(pos);
    const seq = [bin((i + 1) + ' 0 obj\n')].concat(parts.map(function (p) { return typeof p === 'string' ? bin(p) : p; }), [bin('\nendobj\n')]);
    seq.forEach(function (c) { chunks.push(c); pos += c.length; });
  });
  let xref = 'xref\n0 ' + (objs.length + 1) + '\n0000000000 65535 f \n';
  offsets.forEach(function (o) { xref += ('0000000000' + o).slice(-10) + ' 00000 n \n'; });
  xref += 'trailer\n<< /Size ' + (objs.length + 1) + ' /Root ' + catalog + ' 0 R /Info ' + info + ' 0 R >>\nstartxref\n' + pos + '\n%%EOF\n';
  chunks.push(bin(xref));
  const total = chunks.reduce(function (t, c) { return t + c.length; }, 0), out = new Uint8Array(total); let p = 0;
  chunks.forEach(function (c) { out.set(c, p); p += c.length; });
  return out;
}

// Met en page un document : spec = { titre, numero, date, statut, meta:[[libellé, valeur]], cols:[{h, r}], rows:[[…]] | tables:[{titre, cols, rows}],
//   totaux:[[libellé, valeur]], notes, signatures:[libellés] } ; ctx = { entreprise, user, logo:{bytes,w,h}|null, aujourdhui }
function pdfDocument_(spec, ctx) {
  const PW = 595.28, PH = 841.89, ML = 40, MR = 40, MT = 40, MB = 52, CW = PW - ML - MR;
  const ent = ctx.entreprise || {}, GRIS = '#555555', TRAIT = '#8a8f8a';
  const pages = []; let ops = null, y = 0;
  const newPage = function () { ops = []; pages.push(ops); y = MT; };
  const text = function (x, base, str, o) {
    o = o || {}; const size = o.size || 9, bold = !!o.bold, w = pdfWidth_(str, bold, size);
    const px = o.align === 'right' ? x - w : o.align === 'center' ? x - w / 2 : x;
    ops.push('BT ' + pdfRgb_(o.color || '#111111') + ' rg /' + (bold ? 'F2' : 'F1') + ' ' + size + ' Tf 1 0 0 1 ' + pdfNum_(px) + ' ' + pdfNum_(PH - base) + ' Tm <' + pdfHex_(pdfCodes_(str)) + '> Tj ET');
  };
  const rect = function (x, top, w, h, o) {
    o = o || {};
    if (o.fill) ops.push(pdfRgb_(o.fill) + ' rg ' + pdfNum_(x) + ' ' + pdfNum_(PH - top - h) + ' ' + pdfNum_(w) + ' ' + pdfNum_(h) + ' re f');
    if (o.stroke !== false) ops.push((o.lw || 0.5) + ' w ' + pdfRgb_(o.stroke || TRAIT) + ' RG ' + pdfNum_(x) + ' ' + pdfNum_(PH - top - h) + ' ' + pdfNum_(w) + ' ' + pdfNum_(h) + ' re S');
  };
  const hline = function (x1, x2, top, lw, color) { ops.push(lw + ' w ' + pdfRgb_(color || '#111111') + ' RG ' + pdfNum_(x1) + ' ' + pdfNum_(PH - top) + ' m ' + pdfNum_(x2) + ' ' + pdfNum_(PH - top) + ' l S'); };
  const ensure = function (h, repeat) { if (y + h > PH - MB) { newPage(); runningHeader(); if (repeat) repeat(); } };
  const title = (spec.titre || '') + (spec.numero ? ' N° ' + spec.numero : '');
  const runningHeader = function () {
    if (pages.length < 2) return;
    text(ML, y + 8, ent.raison_sociale || '', { size: 8, color: GRIS, bold: true }); text(PW - MR, y + 8, title, { size: 8, color: GRIS, align: 'right' });
    hline(ML, PW - MR, y + 13, 0.6, TRAIT); y += 24;
  };

  newPage();
  // ── En-tête : logo + entreprise à gauche, titre du document à droite
  let lx = ML, hLeft = 0;
  if (ctx.logo) {
    const k = Math.min(110 / ctx.logo.w, 52 / ctx.logo.h), w = ctx.logo.w * k, h = ctx.logo.h * k;
    ops.push('q ' + pdfNum_(w) + ' 0 0 ' + pdfNum_(h) + ' ' + pdfNum_(ML) + ' ' + pdfNum_(PH - y - h) + ' cm /Im1 Do Q');
    lx = ML + w + 10; hLeft = h;
  }
  const leftW = CW * 0.56 - (lx - ML);
  let ly = y + 11; text(lx, ly, ent.raison_sociale || '', { size: 13, bold: true }); ly += 3;
  const contact = [ent.telephone && 'Tél ' + ent.telephone, ent.fax && 'Fax ' + ent.fax, ent.mobile && 'Mobile ' + ent.mobile, ent.email].filter(Boolean).join('  ·  ');
  [ent.adresse, contact].filter(Boolean).forEach(function (t) { pdfWrap_(t, leftW, false, 8.5).forEach(function (ln) { ly += 11; text(lx, ly, ln, { size: 8.5, color: GRIS }); }); });
  let ry = y + 14; text(PW - MR, ry, (spec.titre || '').toUpperCase(), { size: 16, bold: true, align: 'right' });
  if (spec.numero) { ry += 17; text(PW - MR, ry, 'N° ' + spec.numero, { size: 11.5, bold: true, align: 'right' }); }
  if (spec.date) { ry += 14; text(PW - MR, ry, 'Date : ' + dateFr(spec.date), { size: 10, align: 'right' }); }
  if (spec.statut) {
    const sw = pdfWidth_(String(spec.statut).toUpperCase(), false, 8) + 12; ry += 8;
    rect(PW - MR - sw, ry, sw, 15, { stroke: '#111111', lw: 0.8 }); text(PW - MR - sw / 2, ry + 10.5, String(spec.statut).toUpperCase(), { size: 8, align: 'center' }); ry += 15;
  }
  y = Math.max(ly, ry, y + hLeft) + 8; hline(ML, PW - MR, y, 1.2); y += 12;
  if (ent.entete_document) { pdfWrap_(ent.entete_document, CW, false, 8.5).forEach(function (ln) { text(ML, y + 8, ln, { size: 8.5, color: GRIS }); y += 11; }); y += 4; }

  // ── Informations (3 colonnes)
  const meta = (spec.meta || []).filter(function (m) { return m[1] !== '' && m[1] != null; });
  if (meta.length) {
    const cw = CW / 3;
    for (let i = 0; i < meta.length; i += 3) {
      const row = meta.slice(i, i + 3).map(function (m) { return { l: String(m[0]).toUpperCase(), v: pdfWrap_(m[1], cw - 12, true, 9.5) }; });
      const h = 11 + Math.max.apply(null, row.map(function (c) { return c.v.length; })) * 12; ensure(h + 4);
      row.forEach(function (c, k) { text(ML + k * cw, y + 8, c.l, { size: 7, color: GRIS }); c.v.forEach(function (ln, j) { text(ML + k * cw, y + 20 + j * 12, ln, { size: 9.5, bold: true }); }); });
      y += h + 4;
    }
    y += 4;
  }

  // ── Tableaux
  const tables = spec.tables || [{ cols: spec.cols, rows: spec.rows }];
  tables.forEach(function (t) {
    const cols = t.cols || [], rows = (t.rows || []).length ? t.rows : [['Aucune ligne.'].concat(new Array(Math.max(0, cols.length - 1)).fill(''))];
    const FS = 9, HS = 8.5, PAD = 4, LH = 11.5;
    if (t.titre) { ensure(30); text(ML, y + 10, t.titre, { size: 10.5, bold: true }); y += 16; }
    // largeurs : les colonnes de nombres gardent la place de leur contenu, le texte se partage le reste et passe à la ligne
    const nat = cols.map(function (c, i) {
      let w = pdfWidth_(c.h, true, HS) + 2 * PAD;
      rows.forEach(function (r) { w = Math.max(w, pdfWidth_(r[i], false, FS) + 2 * PAD); });
      return Math.ceil(w) + 1;
    });
    const flex = cols.map(function (c, i) { return !c.r && nat[i] > 70; });
    let widths = nat.slice(), sum = nat.reduce(function (a, b) { return a + b; }, 0);
    if (sum < CW) {
      const grow = flex.some(Boolean) ? flex : cols.map(function () { return true; }), gs = nat.reduce(function (a, w, i) { return a + (grow[i] ? w : 0); }, 0);
      widths = nat.map(function (w, i) { return grow[i] ? w + (CW - sum) * w / gs : w; });
    } else if (sum > CW) {
      const fixed = nat.reduce(function (a, w, i) { return a + (flex[i] ? 0 : w); }, 0), fs = nat.reduce(function (a, w, i) { return a + (flex[i] ? w : 0); }, 0);
      const room = CW - fixed;
      if (fs > 0 && room > 60 * flex.filter(Boolean).length) widths = nat.map(function (w, i) { return flex[i] ? Math.max(60, w * room / fs) : w; });
      else widths = nat.map(function (w) { return w * CW / sum; });
      const s2 = widths.reduce(function (a, b) { return a + b; }, 0); if (s2 !== CW) widths = widths.map(function (w) { return w * CW / s2; });
    }
    const drawHead = function () {
      const cells = cols.map(function (c, i) { return pdfWrap_(c.h, widths[i] - 2 * PAD, true, HS); }), h = Math.max.apply(null, cells.map(function (l) { return l.length; })) * 10.5 + 2 * PAD - 1;
      let x = ML;
      cells.forEach(function (lines, i) {
        rect(x, y, widths[i], h, { fill: '#e9ebe8' });
        lines.forEach(function (ln, j) { text(cols[i].r ? x + widths[i] - PAD : x + PAD, y + PAD + 8 + j * 10.5, ln, { size: HS, bold: true, align: cols[i].r ? 'right' : 'left' }); });
        x += widths[i];
      });
      y += h;
    };
    ensure(50, null); drawHead();
    rows.forEach(function (r) {
      const cells = cols.map(function (c, i) { return pdfWrap_(r[i], widths[i] - 2 * PAD, false, FS); }), h = Math.max.apply(null, cells.map(function (l) { return l.length; })) * LH + 2 * PAD - 2;
      ensure(h, drawHead);
      let x = ML;
      cells.forEach(function (lines, i) {
        rect(x, y, widths[i], h);
        lines.forEach(function (ln, j) { text(cols[i].r ? x + widths[i] - PAD : x + PAD, y + PAD + 8.5 + j * LH, ln, { size: FS, align: cols[i].r ? 'right' : 'left' }); });
        x += widths[i];
      });
      y += h;
    });
    y += 8;
  });

  // ── Totaux
  if ((spec.totaux || []).length) {
    const tw = Math.max(210, CW * 0.5); ensure(spec.totaux.length * 18 + 8);
    spec.totaux.forEach(function (t) {
      rect(PW - MR - tw, y, tw, 18, { fill: '#f4f5f3' });
      text(PW - MR - tw + 8, y + 12.5, t[0], { size: 9.5, bold: true }); text(PW - MR - 8, y + 12.5, t[1], { size: 10, bold: true, align: 'right' }); y += 18;
    });
    y += 8;
  }
  // ── Observations
  if (spec.notes) {
    const lines = pdfWrap_(spec.notes, CW, false, 9.5); ensure(16 + lines.length * 12);
    text(ML, y + 8, 'OBSERVATIONS', { size: 7, color: GRIS }); y += 14;
    lines.forEach(function (ln) { text(ML, y + 8, ln, { size: 9.5 }); y += 12; }); y += 6;
  }
  // ── Signatures (jamais coupées entre deux pages)
  if ((spec.signatures || []).length) {
    const n = spec.signatures.length, gap = 14, bw = (CW - gap * (n - 1)) / n; ensure(92); y += 10;
    spec.signatures.forEach(function (sg, i) {
      const label = typeof sg === 'string' ? sg : sg.label, x0 = ML + i * (bw + gap);
      rect(x0, y, bw, 74); pdfWrap_(label, bw - 12, false, 8.5).forEach(function (ln, j) { text(x0 + 6, y + 13 + j * 10.5, ln, { size: 8.5, color: GRIS }); });
      // Signataire nominatif : nom (gras) et poste, en bas de la case
      if (typeof sg !== 'string' && sg.sceau) text(x0 + 6, y + 40, pdfWrap_(sg.sceau, bw - 12, false, 6.5)[0] || '', { size: 6.5, color: GRIS });
      if (typeof sg !== 'string' && sg.nom) { text(x0 + 6, y + 58, pdfWrap_(sg.nom, bw - 12, true, 9)[0] || '', { size: 9, bold: true }); if (sg.poste) text(x0 + 6, y + 69, pdfWrap_(sg.poste, bw - 12, false, 8)[0] || '', { size: 8, color: GRIS }); }
    });
    y += 78;
  }
  // ── Pied de page de chaque page : mentions légales et pagination
  const legal = [ent.rc && 'RC ' + ent.rc, ent.identifiant_fiscal && 'NIF ' + ent.identifiant_fiscal, ent.article_imposition && 'AI ' + ent.article_imposition].filter(Boolean).join('  ·  ');
  const who = ((ctx.user || {}).prenom || '') + ' ' + ((ctx.user || {}).nom || '');
  pages.forEach(function (pg, i) {
    ops = pg; hline(ML, PW - MR, PH - 34, 0.5, TRAIT);
    text(ML, PH - 22, legal, { size: 7.5, color: GRIS });
    if (ctx.copyright) text(ML, PH - 12, ctx.copyright, { size: 6.5, color: GRIS });
    text(PW - MR, PH - 22, 'Édité le ' + dateFr(ctx.aujourdhui) + ' par ' + who.trim() + '  ·  Page ' + (i + 1) + '/' + pages.length, { size: 7.5, color: GRIS, align: 'right' });
  });
  return pdfAssemble_(pages.map(function (p) { return p.join('\n'); }), ctx.logo, title);
}

// ───────────── Moteur Excel (.xlsx) ─────────────
const XL_CRC_ = (function () { const t = []; for (let n = 0; n < 256; n++) { let c = n; for (let k = 0; k < 8; k++) c = c & 1 ? 0xedb88320 ^ (c >>> 1) : c >>> 1; t[n] = c >>> 0; } return t; })();
function xlCrc_(b) { let c = 0xffffffff; for (let i = 0; i < b.length; i++) c = XL_CRC_[(c ^ b[i]) & 255] ^ (c >>> 8); return (c ^ 0xffffffff) >>> 0; }
// Archive zip « stockée » (sans compression) : suffisant pour un .xlsx et sans dépendance
function xlZip_(files) {
  const enc = function (s) { const u = []; for (let i = 0; i < s.length; i++) { let c = s.charCodeAt(i); if (c >= 0xd800 && c < 0xdc00) c = 0x10000 + ((c - 0xd800) << 10) + (s.charCodeAt(++i) - 0xdc00);
    if (c < 128) u.push(c); else if (c < 2048) u.push(192 | c >> 6, 128 | c & 63); else if (c < 65536) u.push(224 | c >> 12, 128 | c >> 6 & 63, 128 | c & 63); else u.push(240 | c >> 18, 128 | c >> 12 & 63, 128 | c >> 6 & 63, 128 | c & 63); } return new Uint8Array(u); };
  const le = function (v, n) { const a = []; for (let i = 0; i < n; i++) a.push((v >>> (8 * i)) & 255); return a; };
  const locals = [], central = []; let off = 0;
  files.forEach(function (f) {
    const name = enc(f.name), data = enc(f.data), crc = xlCrc_(data);
    const head = new Uint8Array([0x50, 0x4b, 3, 4].concat(le(20, 2), le(0x0800, 2), le(0, 2), le(0, 2), le(0x21, 2), le(crc, 4), le(data.length, 4), le(data.length, 4), le(name.length, 2), le(0, 2)));
    locals.push(head, name, data);
    central.push(new Uint8Array([0x50, 0x4b, 1, 2].concat(le(20, 2), le(20, 2), le(0x0800, 2), le(0, 2), le(0, 2), le(0x21, 2), le(crc, 4), le(data.length, 4), le(data.length, 4), le(name.length, 2), le(0, 2), le(0, 2), le(0, 2), le(0, 2), le(0, 4), le(off, 4))), name);
    off += head.length + name.length + data.length;
  });
  const cdSize = central.reduce(function (t, c) { return t + c.length; }, 0);
  const end = new Uint8Array([0x50, 0x4b, 5, 6].concat(le(0, 2), le(0, 2), le(files.length, 2), le(files.length, 2), le(cdSize, 4), le(off, 4), le(0, 2)));
  const all = locals.concat(central, [end]), out = new Uint8Array(all.reduce(function (t, c) { return t + c.length; }, 0)); let p = 0;
  all.forEach(function (c) { out.set(c, p); p += c.length; });
  return out;
}
const xlEsc_ = function (s) { return String(s).replace(/[&<>"]/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]; }).replace(/[\u0000-\u0008\u000b\u000c\u000e-\u001f]/g, ''); };
const xlCol_ = function (i) { let s = ''; for (i++; i > 0; i = Math.floor((i - 1) / 26)) s = String.fromCharCode(65 + (i - 1) % 26) + s; return s; };
const xlSerial_ = function (iso) { const m = /^(\d{4})-(\d{2})-(\d{2})/.exec(String(iso)); return m ? (Date.UTC(+m[1], +m[2] - 1, +m[3]) - Date.UTC(1899, 11, 30)) / 86400000 : null; };

// Styles (index = position dans cellXfs) : 0 défaut · 1 en-tête · 2 titre · 3 sous-titre · 4 texte · 5 montant · 6 quantité · 7 entier · 8 date · 9 total libellé · 10 total montant · 11 total quantité · 12 texte gras
function xlStyles_(devise) {
  const money = '#,##0.00" ' + devise + '"';
  return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">' +
    '<numFmts count="3"><numFmt numFmtId="164" formatCode="' + xlEsc_(money) + '"/><numFmt numFmtId="165" formatCode="#,##0.00"/><numFmt numFmtId="166" formatCode="dd/mm/yyyy"/></numFmts>' +
    '<fonts count="5"><font><sz val="11"/><name val="Calibri"/></font><font><b/><sz val="11"/><name val="Calibri"/></font><font><b/><sz val="14"/><name val="Calibri"/></font>' +
    '<font><i/><sz val="10"/><color rgb="FF666666"/><name val="Calibri"/></font><font><b/><sz val="11"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font></fonts>' +
    '<fills count="4"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill><fill><patternFill patternType="solid"><fgColor rgb="FF2B3830"/></patternFill></fill>' +
    '<fill><patternFill patternType="solid"><fgColor rgb="FFE9EBE8"/></patternFill></fill></fills>' +
    '<borders count="3"><border><left/><right/><top/><bottom/><diagonal/></border><border><left/><right/><top/><bottom style="thin"><color rgb="FF999999"/></bottom><diagonal/></border>' +
    '<border><left/><right/><top style="thin"><color rgb="FF333333"/></top><bottom/><diagonal/></border></borders>' +
    '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs><cellXfs count="13">' +
    '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>' +
    '<xf numFmtId="0" fontId="4" fillId="2" borderId="0" xfId="0" applyFont="1" applyFill="1" applyAlignment="1"><alignment vertical="center" wrapText="1"/></xf>' +
    '<xf numFmtId="0" fontId="2" fillId="0" borderId="0" xfId="0" applyFont="1"/>' +
    '<xf numFmtId="0" fontId="3" fillId="0" borderId="0" xfId="0" applyFont="1"/>' +
    '<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1" applyAlignment="1"><alignment vertical="top" wrapText="1"/></xf>' +
    '<xf numFmtId="164" fontId="0" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="top"/></xf>' +
    '<xf numFmtId="165" fontId="0" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="top"/></xf>' +
    '<xf numFmtId="1" fontId="0" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="top"/></xf>' +
    '<xf numFmtId="166" fontId="0" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="top"/></xf>' +
    '<xf numFmtId="0" fontId="1" fillId="3" borderId="2" xfId="0" applyFont="1" applyFill="1" applyBorder="1"/>' +
    '<xf numFmtId="164" fontId="1" fillId="3" borderId="2" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right"/></xf>' +
    '<xf numFmtId="165" fontId="1" fillId="3" borderId="2" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right"/></xf>' +
    '<xf numFmtId="0" fontId="1" fillId="0" borderId="1" xfId="0" applyFont="1" applyBorder="1" applyAlignment="1"><alignment vertical="top" wrapText="1"/></xf>' +
    '</cellXfs><cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles></styleSheet>';
}
const XL_STYLE_ = { text: 4, money: 5, qty: 6, int: 7, date: 8 }, XL_TOTAL_ = { text: 9, money: 10, qty: 11, int: 11, date: 9 };

// wb = { devise, feuilles:[{ nom, titre, sousTitre, cols:[{h, t:'text'|'money'|'qty'|'int'|'date'|'gras'}], rows:[[…]], totaux:[[…]] (mêmes colonnes) }] }
function xlsxWorkbook_(wb) {
  const files = [], noms = [];
  const fmtLen = function (v, t) { if (v == null || v === '') return 0; if (t === 'money') return (Number(v).toLocaleString('fr-FR', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + ' ' + wb.devise).length; if (t === 'qty') return Number(v).toFixed(2).length + 1; if (t === 'date') return 10; return String(v).length; };
  wb.feuilles.forEach(function (f, si) {
    let nom = String(f.nom || 'Feuille ' + (si + 1)).replace(/[\[\]:*?\/\\]/g, ' ').slice(0, 31), k = 2; while (noms.indexOf(nom.toLowerCase()) >= 0) nom = nom.slice(0, 28) + ' ' + k++;
    noms.push(nom.toLowerCase()); f._nom = nom;
    const cols = f.cols, rows = [], put = function (r, c, v, style, type) {
      const ref = xlCol_(c) + r;
      if (v === '' || v == null) return '<c r="' + ref + '" s="' + style + '"/>';
      if (type === 'date') { const n = xlSerial_(v); return n == null ? '<c r="' + ref + '" s="' + style + '" t="inlineStr"><is><t>' + xlEsc_(v) + '</t></is></c>' : '<c r="' + ref + '" s="' + style + '"><v>' + n + '</v></c>'; }
      if (typeof v === 'number' || (type !== 'text' && type !== 'gras' && !isNaN(Number(v)))) return '<c r="' + ref + '" s="' + style + '"><v>' + Number(v) + '</v></c>';
      return '<c r="' + ref + '" s="' + style + '" t="inlineStr"><is><t xml:space="preserve">' + xlEsc_(v) + '</t></is></c>';
    };
    let r = 1;
    if (f.titre) { rows.push('<row r="' + r + '" ht="21" customHeight="1">' + put(r, 0, f.titre, 2, 'text') + '</row>'); r++; }
    if (f.sousTitre) { rows.push('<row r="' + r + '">' + put(r, 0, f.sousTitre, 3, 'text') + '</row>'); r++; }
    if (f.titre || f.sousTitre) r++;
    const head = r; rows.push('<row r="' + r + '" ht="22" customHeight="1">' + cols.map(function (c, i) { return put(r, i, c.h, 1, 'text'); }).join('') + '</row>'); r++;
    const first = r;
    f.rows.forEach(function (row) { rows.push('<row r="' + r + '">' + cols.map(function (c, i) { return put(r, i, row[i], c.t === 'gras' ? 12 : XL_STYLE_[c.t || 'text'], c.t || 'text'); }).join('') + '</row>'); r++; });
    const last = Math.max(first, r - 1);
    (f.totaux || []).forEach(function (row) { rows.push('<row r="' + r + '">' + cols.map(function (c, i) { return put(r, i, row[i], XL_TOTAL_[c.t === 'gras' ? 'text' : (c.t || 'text')], c.t || 'text'); }).join('') + '</row>'); r++; });
    const widths = cols.map(function (c, i) {
      let w = String(c.h).length + 2; f.rows.concat(f.totaux || []).forEach(function (row) { w = Math.max(w, fmtLen(row[i], c.t) + 2); });
      return Math.min(Math.max(w, 9), 60);
    });
    files.push({ name: 'xl/worksheets/sheet' + (si + 1) + '.xml', data: '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">' +
      '<sheetPr><pageSetUpPr fitToPage="1"/></sheetPr><sheetViews><sheetView workbookViewId="0"' + (si === 0 ? ' tabSelected="1"' : '') + '><pane ySplit="' + head + '" topLeftCell="A' + (head + 1) + '" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews>' +
      '<sheetFormatPr defaultRowHeight="15"/><cols>' + widths.map(function (w, i) { return '<col min="' + (i + 1) + '" max="' + (i + 1) + '" width="' + w + '" customWidth="1"/>'; }).join('') + '</cols>' +
      '<sheetData>' + rows.join('') + '</sheetData><autoFilter ref="A' + head + ':' + xlCol_(cols.length - 1) + last + '"/><pageMargins left="0.5" right="0.5" top="0.6" bottom="0.6" header="0.3" footer="0.3"/>' +
      '<pageSetup paperSize="9" orientation="landscape" fitToWidth="1" fitToHeight="0"/></worksheet>' });
  });
  const n = wb.feuilles.length, idx = function (fn) { const a = []; for (let i = 1; i <= n; i++) a.push(fn(i)); return a.join(''); };
  files.unshift(
    { name: '[Content_Types].xml', data: '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/><Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>' + idx(function (i) { return '<Override PartName="/xl/worksheets/sheet' + i + '.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'; }) + '</Types>' },
    { name: '_rels/.rels', data: '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>' },
    { name: 'xl/workbook.xml', data: '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets>' + wb.feuilles.map(function (f, i) { return '<sheet name="' + xlEsc_(f._nom) + '" sheetId="' + (i + 1) + '" r:id="rId' + (i + 1) + '"/>'; }).join('') + '</sheets></workbook>' },
    { name: 'xl/_rels/workbook.xml.rels', data: '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">' + idx(function (i) { return '<Relationship Id="rId' + i + '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet' + i + '.xml"/>'; }) + '<Relationship Id="rId' + (n + 1) + '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/></Relationships>' },
    { name: 'xl/styles.xml', data: xlStyles_(wb.devise) });
  return xlZip_(files);
}

// ───────────── Navigateur : logo, téléchargement, points d'entrée ─────────────
function deviseAff_() { const d = (APP.ctx && APP.ctx.entreprise && APP.ctx.entreprise.devise) || 'DZD'; return d === 'DZD' ? 'DA' : d; }

// Logo de l'entreprise converti en JPEG (le seul format que le PDF accepte tel quel), mis en cache
async function logoJpeg_() {
  if (APP.logoPdf !== undefined) return APP.logoPdf;
  APP.logoPdf = null;
  try {
    if (!APP.ctx || !APP.ctx.logo) return null;
    const img = new Image(); img.src = APP.ctx.logo; await new Promise(function (ok, ko) { img.onload = ok; img.onerror = ko; });
    const k = Math.min(1, 480 / Math.max(img.naturalWidth, img.naturalHeight)), w = Math.max(1, Math.round(img.naturalWidth * k)), h = Math.max(1, Math.round(img.naturalHeight * k));
    const cv = document.createElement('canvas'); cv.width = w; cv.height = h; const cx = cv.getContext('2d'); cx.fillStyle = '#fff'; cx.fillRect(0, 0, w, h); cx.drawImage(img, 0, 0, w, h);
    const b64 = cv.toDataURL('image/jpeg', 0.92).split(',')[1], raw = atob(b64), bytes = new Uint8Array(raw.length);
    for (let i = 0; i < raw.length; i++) bytes[i] = raw.charCodeAt(i);
    APP.logoPdf = { bytes: bytes, w: w, h: h };
  } catch (e) { APP.logoPdf = null; } // logo illisible : le document s'imprime sans
  return APP.logoPdf;
}
function saveBlob_(blob, name) {
  const url = URL.createObjectURL(blob), a = document.createElement('a');
  a.href = url; a.download = name; document.body.appendChild(a); a.click(); a.remove(); setTimeout(function () { URL.revokeObjectURL(url); }, 5000);
}
// Icône carrée de l'application installable (PWA) à partir du logo : logo entier centré sur fond blanc, marge de sécurité de 14 % de chaque côté
// (Android peut arrondir ou découper les bords de l'icône)
function pwaIcone_(src, taille) {
  return new Promise(function (resolve, reject) {
    const im = new Image();
    im.onload = function () {
      const c = document.createElement('canvas'); c.width = c.height = taille; const x = c.getContext('2d');
      x.fillStyle = '#ffffff'; x.fillRect(0, 0, taille, taille);
      const zone = taille * 0.72, k = Math.min(zone / im.width, zone / im.height), w = im.width * k, h = im.height * k;
      x.imageSmoothingQuality = 'high'; x.drawImage(im, (taille - w) / 2, (taille - h) / 2, w, h);
      c.toBlob(function (b) { b ? resolve(b) : reject(new Error('Icône impossible à créer.')); }, 'image/png');
    };
    im.onerror = function () { reject(new Error('Logo illisible : ajoutez un logo PNG, JPEG ou WEBP.')); };
    im.src = src;
  });
}
function pwaManifest_() {
  const nom = (APP.ctx.entreprise.raison_sociale || 'Application').trim(), th = (window.BRAND && window.BRAND.theme) || {}, nomCourt = nom.length > 12 ? nom.split(/\s+/)[0].slice(0, 12) : nom;
  return JSON.stringify({ name: nom, short_name: nomCourt, description: 'Gestion de restauration multi-sites', id: './', start_url: './', scope: './', display: 'standalone', orientation: 'any', background_color: '#ffffff', theme_color: th.couleur_menu || '#1d4e5f', lang: 'fr',
    icons: [{ src: 'icon-192.png', sizes: '192x192', type: 'image/png', purpose: 'any' }, { src: 'icon-512.png', sizes: '512x512', type: 'image/png', purpose: 'any' }, { src: 'icon-512.png', sizes: '512x512', type: 'image/png', purpose: 'maskable' }] }, null, 2);
}
const pdfName_ = function (spec) { return String(spec.fichier || docFileName('DOC', spec.numero)).replace(/[^A-Za-z0-9._-]+/g, '-') + '.pdf'; };

// Génère le PDF du document et le télécharge sous son nom standardisé
async function printDoc(spec) {
  try {
    const bytes = pdfDocument_(spec, { entreprise: (APP.ctx && APP.ctx.entreprise) || {}, user: (APP.ctx && APP.ctx.user) || {}, logo: await logoJpeg_(), aujourdhui: todayIso(), copyright: (window.BRAND || {}).copyright || '' });
    const name = pdfName_(spec);
    saveBlob_(new Blob([bytes], { type: 'application/pdf' }), name);
    toast('PDF téléchargé : ' + name);
  } catch (err) { toast('Création du PDF impossible : ' + err.message, 'error'); }
}
// Génère le classeur Excel et le télécharge : xlsxDownload({ fichier:'STOCK-2026-09-29', feuilles:[…] })
function xlsxDownload(o) {
  try {
    const name = String(o.fichier).replace(/[^A-Za-z0-9._-]+/g, '-') + '.xlsx';
    saveBlob_(new Blob([xlsxWorkbook_({ devise: deviseAff_(), feuilles: o.feuilles })], { type: 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' }), name);
    toast('Excel téléchargé : ' + name);
  } catch (err) { toast('Création du fichier Excel impossible : ' + err.message, 'error'); }
}

// ───────────── Formulaires client bilingues (attachements journalier et mensuel) ─────────────
// Le PDF maison n'embarque pas de police arabe : ces formulaires sont dessinés sur un canvas (le navigateur met l'arabe en forme),
// puis insérés en image JPEG pleine page dans un PDF A4. Le texte n'est pas sélectionnable : c'est un formulaire à imprimer et faire signer.
const FORM_W_ = 1240, FORM_H_ = 1754, FORM_FONT_ = '"Segoe UI", Tahoma, Arial, "Noto Sans Arabic", sans-serif';

function pdfFromJpegPages_(pages, title) {
  const bin = function (str) { const a = new Uint8Array(str.length); for (let i = 0; i < str.length; i++) a[i] = str.charCodeAt(i) & 255; return a; };
  const objs = [], add = function (parts) { objs.push(parts); return objs.length; };
  const catalog = add(null), pagesObj = add(null), kids = [];
  pages.forEach(function (im) {
    const img = add(['<< /Type /XObject /Subtype /Image /Width ' + im.w + ' /Height ' + im.h + ' /ColorSpace /DeviceRGB /BitsPerComponent 8 /Filter /DCTDecode /Length ' + im.bytes.length + ' >>\nstream\n', im.bytes, '\nendstream']);
    const content = 'q 595.28 0 0 841.89 0 0 cm /Im1 Do Q', c = add(['<< /Length ' + content.length + ' >>\nstream\n', bin(content), '\nendstream']);
    kids.push(add(['<< /Type /Page /Parent ' + pagesObj + ' 0 R /MediaBox [0 0 595.28 841.89] /Contents ' + c + ' 0 R /Resources << /XObject << /Im1 ' + img + ' 0 R >> >> >>']));
  });
  objs[catalog - 1] = ['<< /Type /Catalog /Pages ' + pagesObj + ' 0 R >>'];
  objs[pagesObj - 1] = ['<< /Type /Pages /Count ' + kids.length + ' /Kids [' + kids.map(function (k) { return k + ' 0 R'; }).join(' ') + '] >>'];
  const t16 = 'FEFF' + String(title || '').split('').map(function (ch) { return ('0000' + ch.charCodeAt(0).toString(16)).slice(-4); }).join('');
  const info = add(['<< /Title <' + t16 + '> /Producer (Gestion de restauration multi-sites) >>']);
  const chunks = [bin('%PDF-1.4\n%\xe2\xe3\xcf\xd3\n')], offsets = []; let pos = chunks[0].length;
  objs.forEach(function (parts, i) {
    offsets.push(pos);
    [bin((i + 1) + ' 0 obj\n')].concat(parts.map(function (q) { return typeof q === 'string' ? bin(q) : q; }), [bin('\nendobj\n')]).forEach(function (ch) { chunks.push(ch); pos += ch.length; });
  });
  let xref = 'xref\n0 ' + (objs.length + 1) + '\n0000000000 65535 f \n';
  offsets.forEach(function (o) { xref += ('0000000000' + o).slice(-10) + ' 00000 n \n'; });
  xref += 'trailer\n<< /Size ' + (objs.length + 1) + ' /Root ' + catalog + ' 0 R /Info ' + info + ' 0 R >>\nstartxref\n' + pos + '\n%%EOF\n';
  chunks.push(bin(xref));
  const out = new Uint8Array(chunks.reduce(function (t, ch) { return t + ch.length; }, 0)); let q = 0;
  chunks.forEach(function (ch) { out.set(ch, q); q += ch.length; });
  return out;
}

function formNew_() { const cv = document.createElement('canvas'); cv.width = FORM_W_; cv.height = FORM_H_; const c = cv.getContext('2d'); c.fillStyle = '#fff'; c.fillRect(0, 0, FORM_W_, FORM_H_); c.strokeStyle = '#111'; c.lineWidth = 2; return { cv: cv, c: c }; }
function formText_(c, t, x, y, o) {
  o = o || {}; c.font = (o.b ? 'bold ' : '') + (o.i ? 'italic ' : '') + (o.s || 24) + 'px ' + FORM_FONT_;
  c.textAlign = o.a || 'left'; c.textBaseline = 'middle'; c.fillStyle = o.col || '#111'; c.fillText(String(t == null ? '' : t), x, y, o.max);
}
// Texte à la ligne dans une boîte ; renvoie le nombre de lignes dessinées
function formWrap_(c, text, x, y, w, lh, o) {
  o = o || {}; c.font = (o.s || 22) + 'px ' + FORM_FONT_; let n = 0;
  String(text || '').split('\n').forEach(function (para) {
    let line = '';
    para.split(' ').forEach(function (word) {
      const test = line ? line + ' ' + word : word;
      if (c.measureText(test).width > w && line) { formText_(c, line, x, y + n * lh, o); n++; line = word; } else line = test;
    });
    formText_(c, line, x, y + n * lh, o); n++;
  });
  return n;
}
function formJpeg_(cv) {
  const raw = atob(cv.toDataURL('image/jpeg', 0.92).split(',')[1]), bytes = new Uint8Array(raw.length);
  for (let i = 0; i < raw.length; i++) bytes[i] = raw.charCodeAt(i);
  return { bytes: bytes, w: cv.width, h: cv.height };
}
async function formLogo_() {
  const src = (APP.ctx && APP.ctx.logo) || (window.BRAND && window.BRAND.logo) || '';
  if (!src) return null;
  try { const img = new Image(); img.src = src; await new Promise(function (ok, ko) { img.onload = ok; img.onerror = ko; }); return img; } catch (e) { return null; }
}
// En-tête commun : logo, raison sociale en français et en arabe, coordonnées, titre encadré. Renvoie l'ordonnée où poursuivre.
async function formHeader_(c, ent, titre, ref) {
  const logo = await formLogo_();
  if (logo) { const k = Math.min(240 / logo.naturalWidth, 130 / logo.naturalHeight), w = logo.naturalWidth * k, h = logo.naturalHeight * k; c.drawImage(logo, 60, 45 + (130 - h) / 2, w, h); }
  formText_(c, ent.raison_sociale || '', 660, 85, { s: 44, b: true, a: 'center', max: 660 });
  formText_(c, ent.raison_sociale_ar || '', 660, 142, { s: 40, a: 'center', max: 660 });
  formText_(c, ref, 1180, 40, { s: 18, a: 'right', col: '#555' });
  c.strokeRect(60, 205, 1120, 70);
  const tel = [ent.telephone, ent.fax, ent.mobile].filter(Boolean).join(' – ');
  formWrap_(c, 'Adresse du siège social : ' + (ent.adresse || '') + (tel ? '\nTél/Fax : ' + tel : ''), 620, 228, 1080, 26, { s: 20, i: true, a: 'center' });
  c.lineWidth = 3; c.strokeRect(60, 300, 1120, 56); c.lineWidth = 2;
  formText_(c, titre, 620, 329, { s: 32, b: true, a: 'center', max: 1080 });
  return 375;
}
function formInfo_(c, y, rows) {
  rows.forEach(function (r, i) {
    const yy = y + i * 46; c.strokeRect(60, yy, 300, 46); c.strokeRect(360, yy, 820, 46);
    formText_(c, r[0], 72, yy + 24, { s: 22, i: true, max: 280 }); formText_(c, r[1], 376, yy + 24, { s: 24, b: true, max: 790 });
  });
  return y + rows.length * 46;
}
function formFooter_(c, ent) {
  c.beginPath(); c.moveTo(60, 1668); c.lineTo(1180, 1668); c.stroke();
  const mentions = ['R.C. : ' + (ent.rc || ''), 'M.F. : ' + (ent.identifiant_fiscal || ''), 'Article d\'Imposition : ' + (ent.article_imposition || ''), ent.email || ''].filter(function (x) { return !/: $/.test(x) && x; }).join('   ');
  formWrap_(c, mentions, 620, 1692, 1100, 24, { s: 18, a: 'center', col: '#444' });
}
function formSignatures_(c, y, gauche, droite, note, g, dr) {
  formText_(c, gauche, 60, y, { s: 24, b: true }); formText_(c, droite, 1180, y, { s: 24, b: true, a: 'right' });
  c.beginPath(); c.moveTo(60, y + 14); c.lineTo(60 + c.measureText(gauche).width, y + 14); c.stroke();
  // Signataires nominatifs (nom + poste) sous chaque libellé : { nom, poste }
  [[g, 60, 'left'], [dr, 1180, 'right']].forEach(function (x) {
    if (!x[0] || !x[0].nom) return;
    formText_(c, x[0].nom, x[1], y + 44, { s: 21, b: true, a: x[2], max: 520 });
    if (x[0].poste) formText_(c, x[0].poste, x[1], y + 72, { s: 19, i: true, col: '#333', a: x[2], max: 520 });
    if (x[0].sceau) formText_(c, x[0].sceau, x[1], y + 96, { s: 16, col: '#1a6b4a', a: x[2], max: 560 });
  });
  if (note) formText_(c, note, 60, y + 110, { s: 18, i: true, col: '#444', max: 700 });
}

// Attachement journalier : d = réponse de attclient.day, ent = entreprise
async function formJour_(d, ent) {
  const f = formNew_(), c = f.c;
  let y = await formHeader_(c, ent, 'ATTACHEMENT JOURNALIER  (كشف / تقرير يومي)', 'Réf. ATT-' + docSlug(d.site_nom) + '-' + d.date);
  y = formInfo_(c, y, [['Client  (الزبون)', d.client_nom || ''], ['Site  (الموقع)', d.site_nom], ['Journée du  (يوم)', dateFr(d.date)]]) + 24;
  const cx = [60, 620, 780, 1180];
  c.fillStyle = '#e8edf2'; c.fillRect(60, y, 1120, 58); c.strokeRect(60, y, 1120, 58); [620, 780].forEach(function (x) { c.beginPath(); c.moveTo(x, y); c.lineTo(x, y + 58); c.stroke(); });
  formText_(c, 'Désignation  (التسمية)', 340, y + 30, { s: 24, b: true, a: 'center' }); formText_(c, 'Nombre  (العدد)', 700, y + 30, { s: 22, b: true, a: 'center' }); formText_(c, 'Observation  (ملاحظات)', 980, y + 30, { s: 24, b: true, a: 'center' });
  y += 58;
  d.lignes.forEach(function (l) {
    c.strokeRect(60, y, 1120, 56); [620, 780].forEach(function (x) { c.beginPath(); c.moveTo(x, y); c.lineTo(x, y + 56); c.stroke(); });
    formText_(c, l.fr, 72, y + 19, { s: 22, max: 540 }); formText_(c, l.ar, 72, y + 41, { s: 19, col: '#333', max: 540 });
    if (l.nombre > 0) formText_(c, l.nombre, 700, y + 29, { s: 28, b: true, a: 'center' });
    if (l.observation) formText_(c, l.observation, 792, y + 29, { s: 19, max: 380 });
    y += 56;
  });
  y += 24;
  c.fillStyle = '#e8edf2'; c.fillRect(60, y, 550, 46); c.fillRect(630, y, 550, 46); c.strokeRect(60, y, 550, 46); c.strokeRect(630, y, 550, 46);
  formText_(c, 'Sortie en Extra  (خروج إضافي)', 335, y + 24, { s: 22, b: true, a: 'center' }); formText_(c, 'Observations  (ملاحظات)', 905, y + 24, { s: 22, b: true, a: 'center' });
  c.strokeRect(60, y + 46, 550, 240); c.strokeRect(630, y + 46, 550, 240);
  const a = d.att || {};
  formWrap_(c, a.sortie_extra || '', 74, y + 74, 520, 28, { s: 21 });
  formWrap_(c, (a.obs_client ? 'Client : ' + a.obs_client + '\n' : '') + (a.obs_prestataire ? 'Prestataire : ' + a.obs_prestataire : ''), 644, y + 74, 520, 28, { s: 21 });
  y += 286 + 64;
  formSignatures_(c, y, 'Signature Client  (توقيع الزبون)', 'Signature Prestataire  (توقيع مقدم الخدمة)',
    a.statut === 'SIGNE' ? 'Signé le ' + dateFr(a.date_signature) : '',
    a.statut === 'SIGNE' ? { nom: a.signe_client_nom, poste: a.signe_client_qualite } : null, a.statut === 'SIGNE' ? { nom: a.presta_nom, poste: a.presta_poste, sceau: sceauTxt(d.sceaux, 'att_jour', a.attc_id, 'prestataire') } : null);
  formFooter_(c, ent);
  return formJpeg_(f.cv);
}

// Attachement mensuel : d = réponse de attclient.month
async function formMois_(d, ent) {
  const f = formNew_(), c = f.c, MOIS = ['janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre'];
  let y = await formHeader_(c, ent, 'ATTACHEMENT MENSUEL  (كشف شهري)', 'Réf. ATT-' + docSlug(d.site_nom) + '-' + d.mois);
  y = formInfo_(c, y, [['Client  (الزبون)', d.client_nom || ''], ['Site  (الموقع)', d.site_nom], ['MOIS DE  (شهر)', MOIS[Number(d.mois.slice(5, 7)) - 1] + ' ' + d.mois.slice(0, 4) + (d.statut === 'VALIDE' ? '  — validé' : '  — brouillon')]]) + 16;
  const cols = d.colonnes, wDate = 120, wObs = 250, wc = (1120 - wDate - wObs) / cols.length, xs = [60, 60 + wDate];
  cols.forEach(function (_, i) { xs.push(60 + wDate + wc * (i + 1)); }); xs.push(1180);
  c.fillStyle = '#e8edf2'; c.fillRect(60, y, 1120, 68); c.strokeRect(60, y, 1120, 68);
  xs.forEach(function (x) { c.beginPath(); c.moveTo(x, y); c.lineTo(x, y + 68); c.stroke(); });
  formText_(c, 'DATE', 60 + wDate / 2, y + 34, { s: 22, b: true, a: 'center' });
  cols.forEach(function (col, i) { const cxm = 60 + wDate + wc * i + wc / 2; formText_(c, col.fr, cxm, y + 24, { s: 18, b: true, a: 'center', max: wc - 8 }); formText_(c, col.ar, cxm, y + 48, { s: 16, a: 'center', max: wc - 8 }); });
  formText_(c, 'Observation', 1180 - wObs / 2, y + 34, { s: 22, b: true, a: 'center' });
  y += 68;
  d.grille.forEach(function (g) {
    c.strokeRect(60, y, 1120, 32); xs.forEach(function (x) { c.beginPath(); c.moveTo(x, y); c.lineTo(x, y + 32); c.stroke(); });
    formText_(c, g.date.slice(8) + '/' + g.date.slice(5, 7), 60 + wDate / 2, y + 17, { s: 19, a: 'center' });
    cols.forEach(function (col, i) { const n = g.compte[col.code]; if (n) formText_(c, n, 60 + wDate + wc * i + wc / 2, y + 17, { s: 21, b: true, a: 'center' }); });
    const obs = (g.statut === 'BROUILLON' ? '(non signé) ' : '') + (g.observation || '');
    if (obs) formText_(c, obs, 1180 - wObs + 8, y + 17, { s: 15, max: wObs - 14 });
    y += 32;
  });
  c.fillStyle = '#e8edf2'; c.fillRect(60, y, 1120, 40); c.strokeRect(60, y, 1120, 40); xs.forEach(function (x) { c.beginPath(); c.moveTo(x, y); c.lineTo(x, y + 40); c.stroke(); });
  formText_(c, 'TOTAL', 60 + wDate / 2, y + 21, { s: 20, b: true, a: 'center' });
  cols.forEach(function (col, i) { formText_(c, d.totaux[col.code] || 0, 60 + wDate + wc * i + wc / 2, y + 21, { s: 22, b: true, a: 'center' }); });
  formText_(c, 'Total repas : ' + d.total_repas, 1180 - wObs + 8, y + 21, { s: 18, b: true, max: wObs - 14 });
  y += 40 + 52;
  formSignatures_(c, y, 'Signature Client  (توقيع الزبون)', 'Signature Prestataire  (توقيع مقدم الخدمة)', '',
    d.client_signataire ? { nom: d.client_signataire, poste: d.client_qualite } : null, d.presta_nom ? { nom: d.presta_nom, poste: d.presta_poste, sceau: sceauTxt(d.sceaux, 'att_mois', d.attm_id, 'prestataire') } : null);
  formFooter_(c, ent);
  return formJpeg_(f.cv);
}


// Fiche « Inventaire / Commande » (formulaire papier du site) : produits par famille avec nom arabe, unité, stock (gris) et quantité à commander.
// F = réponse de commandes.fiche ; renvoie la liste des pages JPEG (le nombre de pages dépend du catalogue).
async function formInventaire_(F, ent) {
  const pages = [], ROW = 40, FAM = 48, LIM = 1630;
  const xs = [60, 640, 800, 990, 1180];
  const head = function (c, y) {
    c.fillStyle = '#e8edf2'; c.fillRect(60, y, 1120, 54); c.strokeRect(60, y, 1120, 54); xs.slice(1, 4).forEach(function (x) { c.beginPath(); c.moveTo(x, y); c.lineTo(x, y + 54); c.stroke(); });
    formText_(c, 'Désignation', 350, y + 28, { s: 24, b: true, a: 'center' }); formText_(c, 'Unité', 720, y + 28, { s: 24, b: true, a: 'center' });
    formText_(c, 'Inventaire', 895, y + 28, { s: 24, b: true, a: 'center' }); formText_(c, 'Commande', 1085, y + 28, { s: 24, b: true, a: 'center' });
    return y + 54;
  };
  const first = formNew_(); pages.push(first);
  let c = first.c, y = await formHeader_(c, ent, 'INVENTAIRE / COMMANDE', 'Réf. INV-' + docSlug(F.site_nom) + '-' + F.date);
  y = formInfo_(c, y, [['Site  (الموقع)', F.site_nom], ['Date prévue de livraison :', ''], ['Date de l\'inventaire :', dateFr(F.date)]]) + 20;
  y = head(c, y);
  const newPage = async function () {
    const f = formNew_(); pages.push(f); c = f.c; const logo = await formLogo_();
    if (logo) { const k = Math.min(160 / logo.naturalWidth, 80 / logo.naturalHeight); c.drawImage(logo, 60, 40, logo.naturalWidth * k, logo.naturalHeight * k); }
    formText_(c, 'INVENTAIRE / COMMANDE — ' + F.site_nom, 1180, 70, { s: 26, b: true, a: 'right', max: 900 }); y = head(c, 130);
  };
  for (const fam of F.familles) {
    if (y + FAM + ROW > LIM) await newPage();
    c.fillStyle = '#f4f6f8'; c.fillRect(60, y, 1120, FAM); c.lineWidth = 3; c.strokeRect(60, y, 1120, FAM); c.lineWidth = 2; formText_(c, fam.libelle, 620, y + 25, { s: 28, b: true, a: 'center', max: 1000 }); y += FAM;
    for (const p of fam.produits) {
      if (y + ROW > LIM) { await newPage(); }
      c.strokeRect(60, y, 1120, ROW); xs.slice(1, 4).forEach(function (x) { c.beginPath(); c.moveTo(x, y); c.lineTo(x, y + ROW); c.stroke(); });
      formText_(c, p.designation + (p.designation_ar ? '  (' + p.designation_ar + ')' : ''), 70, y + 21, { s: 21, max: 560 });
      formText_(c, p.unite, 720, y + 21, { s: 21, a: 'center', max: 150 });
      if (p.stock > 0) formText_(c, p.stock, 895, y + 21, { s: 20, i: true, col: '#777', a: 'center', max: 170 });
      if (p.commande) formText_(c, p.commande, 1085, y + 21, { s: 24, b: true, a: 'center', max: 170 });
      y += ROW;
    }
  }
  pages.forEach(function (f, i) {
    f.c.textBaseline = 'middle'; formText_(f.c, 'Bon de Commande', 620, 1706, { s: 20, a: 'center', col: '#444' }); formText_(f.c, 'Page ' + (i + 1) + ' de ' + pages.length, 1180, 1706, { s: 20, a: 'right', col: '#444' });
    formText_(f.c, [ent.raison_sociale, ent.adresse].filter(Boolean).join(' — '), 60, 1706, { s: 16, col: '#777', max: 460 });
  });
  return pages.map(function (f) { return formJpeg_(f.cv); });
}
async function ficheInventaireDownload(F) {
  try {
    const ent = (APP.ctx && APP.ctx.entreprise) || {}, pages = await formInventaire_(F, ent), name = 'INVENTAIRE-COMMANDE-' + docSlug(F.site_nom) + '-' + F.date + '.pdf';
    saveBlob_(new Blob([pdfFromJpegPages_(pages, 'Inventaire / Commande ' + F.site_nom)], { type: 'application/pdf' }), name);
    toast('PDF téléchargé : ' + name);
  } catch (err) { toast('Création du PDF impossible : ' + err.message, 'error'); }
}

// Télécharge le formulaire : kind = 'jour' | 'mois'
async function attFormDownload(kind, d) {
  try {
    const ent = (APP.ctx && APP.ctx.entreprise) || {}, page = await (kind === 'jour' ? formJour_(d, ent) : formMois_(d, ent));
    const name = 'ATT-' + docSlug(d.site_nom) + '-' + (kind === 'jour' ? d.date : d.mois) + '.pdf';
    saveBlob_(new Blob([pdfFromJpegPages_([page], 'Attachement ' + d.site_nom)], { type: 'application/pdf' }), name);
    toast('PDF téléchargé : ' + name);
  } catch (err) { toast('Création du PDF impossible : ' + err.message, 'error'); }
}

// ───────────── Lecture de fichiers Excel (.xlsx) et CSV : import du catalogue ─────────────
// Un .xlsx est une archive ZIP de fichiers XML : lecture sans librairie (décompression par le navigateur).
async function zipInflate_(bytes, methode) {
  if (methode === 0) return bytes;
  if (typeof DecompressionStream === 'undefined') throw new Error('Ce navigateur ne sait pas lire les fichiers Excel : utilisez un navigateur récent (Chrome, Edge, Firefox, Safari) ou enregistrez le fichier en CSV.');
  const flux = new Blob([bytes]).stream().pipeThrough(new DecompressionStream('deflate-raw'));
  return new Uint8Array(await new Response(flux).arrayBuffer());
}
async function zipLire_(buf) {
  const b = new Uint8Array(buf), dv = new DataView(buf); let e = -1;
  for (let i = b.length - 22; i >= Math.max(0, b.length - 66000); i--) if (dv.getUint32(i, true) === 0x06054b50) { e = i; break; }
  if (e < 0) throw new Error('Fichier illisible : ce n\'est pas un classeur Excel (.xlsx).');
  const n = dv.getUint16(e + 10, true); let p = dv.getUint32(e + 16, true); const out = {}, dec = new TextDecoder();
  for (let k = 0; k < n; k++) {
    if (dv.getUint32(p, true) !== 0x02014b50) break;
    const meth = dv.getUint16(p + 10, true), csz = dv.getUint32(p + 20, true), nl = dv.getUint16(p + 28, true), xl = dv.getUint16(p + 30, true), cl = dv.getUint16(p + 32, true), lo = dv.getUint32(p + 42, true);
    const nom = dec.decode(b.subarray(p + 46, p + 46 + nl)), ln = dv.getUint16(lo + 26, true), lx = dv.getUint16(lo + 28, true), debut = lo + 30 + ln + lx;
    out[nom] = { meth: meth, data: b.subarray(debut, debut + csz) };
    p += 46 + nl + xl + cl;
  }
  return out;
}
// Renvoie les lignes de la première feuille : tableau de tableaux de textes
async function xlsxRead_(buf) {
  const z = await zipLire_(buf), dec = new TextDecoder(), xml = async function (nom) { const f = z[nom]; return f ? new DOMParser().parseFromString(dec.decode(await zipInflate_(f.data, f.meth)), 'application/xml') : null; };
  const partages = [], ss = await xml('xl/sharedStrings.xml');
  if (ss) Array.prototype.forEach.call(ss.getElementsByTagName('si'), function (si) { partages.push(Array.prototype.map.call(si.getElementsByTagName('t'), function (t) { return t.textContent; }).join('')); });
  let chemin = 'xl/worksheets/sheet1.xml';
  const wb = await xml('xl/workbook.xml'), rels = await xml('xl/_rels/workbook.xml.rels');
  if (wb && rels) {
    const sh = wb.getElementsByTagName('sheet')[0], rid = sh && (sh.getAttribute('r:id') || sh.getAttributeNS('http://schemas.openxmlformats.org/officeDocument/2006/relationships', 'id'));
    Array.prototype.forEach.call(rels.getElementsByTagName('Relationship'), function (r) { if (r.getAttribute('Id') === rid) { const t = r.getAttribute('Target'); chemin = t.charAt(0) === '/' ? t.slice(1) : 'xl/' + t; } });
  }
  const sheet = await xml(chemin); if (!sheet) throw new Error('La première feuille du classeur est introuvable.');
  const lignes = [];
  Array.prototype.forEach.call(sheet.getElementsByTagName('row'), function (row) {
    const r = Number(row.getAttribute('r')) - 1, cells = [];
    Array.prototype.forEach.call(row.getElementsByTagName('c'), function (c) {
      const ref = c.getAttribute('r') || '', m = /^([A-Z]+)/.exec(ref); if (!m) return;
      let col = 0; for (let i = 0; i < m[1].length; i++) col = col * 26 + (m[1].charCodeAt(i) - 64); col--;
      const t = c.getAttribute('t'), v = c.getElementsByTagName('v')[0]; let val = '';
      if (t === 's') val = v ? partages[Number(v.textContent)] || '' : '';
      else if (t === 'inlineStr') val = Array.prototype.map.call(c.getElementsByTagName('t'), function (x) { return x.textContent; }).join('');
      else if (v) val = v.textContent;
      cells[col] = val;
    });
    lignes[r] = cells;
  });
  return Array.from(lignes, function (l) { return l ? Array.from(l, function (x) { return x == null ? '' : String(x); }) : []; });
}
// CSV : séparateur point-virgule ou virgule (détecté), guillemets, BOM
function csvParse_(texte) {
  texte = String(texte).replace(/^﻿/, '');
  const premiere = texte.split(/\r?\n/)[0] || '', sep = (premiere.match(/;/g) || []).length >= (premiere.match(/,/g) || []).length ? ';' : ',';
  const lignes = []; let cur = [], val = '', q = false;
  for (let i = 0; i < texte.length; i++) {
    const ch = texte[i];
    if (q) { if (ch === '"') { if (texte[i + 1] === '"') { val += '"'; i++; } else q = false; } else val += ch; }
    else if (ch === '"') q = true;
    else if (ch === sep) { cur.push(val); val = ''; }
    else if (ch === '\n' || ch === '\r') { if (ch === '\r' && texte[i + 1] === '\n') i++; cur.push(val); val = ''; lignes.push(cur); cur = []; }
    else val += ch;
  }
  if (val !== '' || cur.length) { cur.push(val); lignes.push(cur); }
  return lignes;
}
async function tableFromFile(file) {
  if (!file) throw new Error('Choisissez un fichier.');
  if (file.size > 8 * 1024 * 1024) throw new Error('Fichier trop volumineux (8 Mo maximum).');
  const nom = String(file.name).toLowerCase();
  if (/\.xlsx$/.test(nom)) return xlsxRead_(await file.arrayBuffer());
  if (/\.(csv|txt)$/.test(nom)) return csvParse_(await file.text());
  throw new Error('Format non pris en charge : utilisez un fichier Excel (.xlsx) ou CSV.');
}
</script>
