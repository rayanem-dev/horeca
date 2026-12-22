/**
 * naim_kb.cjs — base de connaissances publique de l'assistant Naïm (https://naim.jawladev.com/), générée depuis les sources du manuel et de l'aide intégrée
 * (outils/manuel_contenu.cjs FR, manuel_contenu_en.cjs EN, manuel_contenu_ar.cjs AR) : JAMAIS écrite à la main. Contrat : docs/CONTRAT-NAIM-KB.md du dépôt rayanem-dev/naim.
 * Écrit par outils/php_transpile.cjs → php_port/naim-kb.json, avec le même `version` que version.json.
 * Exclus : tout ce qui ressemble à un contact, une adresse externe, un identifiant, un nom propre de prestataire (contrôle bloquant ci-dessous).
 */
const FR = require('./manuel_contenu.cjs'), EN = require('./manuel_contenu_en.cjs'), AR = require('./manuel_contenu_ar.cjs');
const URL = 'https://horeca.jawladev.com/';
const RESP = /^(G[ée]rant|DOP|DAF|Acheteur|Superviseur|Manager|Buyer|Supervisor|المسيّر|مدير|المشتري|المنسّق|المشرف)/;   // chapitres réservés aux responsables
const LANGS = { fr: { C: FR, chap: c => c, faq: FR.faq, glo: FR.glossaire, la: 'À savoir', me: 'Où', qui: 'Qui', ph: 'Pas à pas' },
  en: { C: EN, chap: (c) => EN.chapitres[c.id], faq: EN.faq, glo: EN.glossaire, la: 'Good to know', me: 'Where', qui: 'Who', ph: 'Step by step' },
  ar: { C: AR, chap: (c) => AR.chapitres[c.id], faq: AR.faq, glo: AR.glossaire, la: 'للعلم', me: 'أين', qui: 'من', ph: 'خطوة بخطوة' } };
const propre = s => String(s).replace(/\s*\((?:[^()]*Rayane[^()]*)\)/g, '').replace(/\s+/g, ' ').trim();   // pas de nom de prestataire
const INTERDIT = /@|https?:\/\/(?!horeca\.jawladev\.com)|github|raw\.githubusercontent|\b0[5-7]\d{8}\b|\+\d{8,}|rayane|madani|api[_-]?key|token|secret|mot de passe demo|password demo/i;

function build(version) {
  const passages = [], ids = new Set();
  const add = (id, langue, titre, texte, anchor, audience) => {
    texte = propre(texte); titre = propre(titre).slice(0, 120);
    if (titre.length < 3) throw new Error('naim-kb : titre trop court (' + id + ')');
    if (texte.length < 40 || texte.length > 1200) throw new Error('naim-kb : texte hors limites (' + texte.length + ') ' + id + ' ' + langue);
    if (INTERDIT.test(titre + ' ' + texte)) throw new Error('naim-kb : contenu interdit dans ' + id + ' (' + langue + ') : ' + (titre + ' ' + texte).match(INTERDIT)[0]);
    passages.push({ id, langue, titre, texte, url: URL + '#' + anchor, audience });
    ids.add(id + '|' + langue);
  };
  // découpe des listes : mêmes bornes pour les 3 langues (calculées sur la plus longue), pour que les id soient identiques partout
  const groupes = (listes, budget) => {
    const n = listes[0].length, len = i => Math.max(...listes.map(l => propre(l[i]).length)) + 6; const g = []; let cur = [], tot = 0;
    for (let i = 0; i < n; i++) { if (cur.length && tot + len(i) > budget) { g.push(cur); cur = []; tot = 0; } cur.push(i); tot += len(i); }
    if (cur.length) g.push(cur); return g;
  };
  FR.chapitres.forEach(c0 => {
    const audience = c0.qui.every(q => RESP.test(q)) ? 'responsable' : 'utilisateur', anchor = 'aide-' + c0.id;
    const per = Object.fromEntries(Object.keys(LANGS).map(l => [l, LANGS[l].chap(c0)]));
    Object.keys(per).forEach(l => { if (!per[l]) throw new Error('naim-kb : chapitre ' + c0.id + ' absent en ' + l); });
    const ge = groupes(Object.keys(per).map(l => per[l].etapes), 900), ga = (c0.astuces || []).length ? groupes(Object.keys(per).map(l => per[l].astuces), 900) : [];
    Object.keys(per).forEach(l => {
      const c = per[l], T = LANGS[l];
      add(c0.id + '-but', l, c.titre, c.but + ' (' + T.me + ' : ' + c.menu + ' — ' + T.qui + ' : ' + c.qui.join(', ') + ')', anchor, audience);
      ge.forEach((idx, k) => add(c0.id + '-etapes-' + (k + 1), l, c.titre + ' — ' + T.ph + (ge.length > 1 ? ' (' + (k + 1) + '/' + ge.length + ')' : ''), idx.map(i => c.etapes[i]).join(' '), anchor, audience));
      ga.forEach((idx, k) => add(c0.id + '-astuces-' + (k + 1), l, c.titre + ' — ' + T.la, idx.map(i => c.astuces[i]).join(' '), anchor, audience));
    });
  });
  Object.keys(LANGS).forEach(l => {
    LANGS[l].faq.forEach((f, i) => add('faq-' + (i + 1), l, f[0], f[0] + ' ' + f[1], 'aide-faq', 'utilisateur'));
    LANGS[l].glo.forEach((g, i) => add('glossaire-' + (i + 1), l, g[0], { fr: 'Glossaire', en: 'Glossary', ar: 'مسرد المصطلحات' }[l] + ' — ' + g[0] + ' : ' + g[1], 'aide-glossaire', 'utilisateur'));
  });
  if (passages.length > 600) throw new Error('naim-kb : trop de passages (' + passages.length + ')');
  const out = { schema: 1, appli: 'horeca', version, passages };
  const size = Buffer.byteLength(JSON.stringify(out));
  if (size > 400 * 1024) throw new Error('naim-kb : fichier trop gros (' + size + ' octets)');
  // cohérence : chaque id présent dans les 3 langues
  const base = new Set(passages.map(p => p.id)); base.forEach(id => ['fr', 'en', 'ar'].forEach(l => { if (!ids.has(id + '|' + l)) throw new Error('naim-kb : ' + id + ' manque en ' + l); }));
  return out;
}
module.exports = { build };
