/**
 * i18n_manquants.cjs — liste les textes français de l'interface qui n'ont pas encore de traduction (anglais / arabe).
 *   node outils/i18n_manquants.cjs            → affiche le nombre et écrit outils/i18n_manquants.json  { "texte français": ["", ""] }
 * Complétez les deux traductions, enregistrez le fichier sous outils/i18n_ajouts.json (ou ajoutez-y vos lignes),
 * puis lancez `node outils/i18n_appliquer.cjs` : le dictionnaire de I18n_UI.html est mis à jour.
 * Analyse statique : texte des pages HTML, chaînes des scripts (.html) et messages du serveur (.gs).
 */
const fs = require('fs'), path = require('path');
const ROOT = path.resolve(__dirname, '..');
const i18n = fs.readFileSync(path.join(ROOT, 'I18n_UI.html'), 'utf8');
const m = /var DICT = (\{[\s\S]*?\});\n  var LANGS/.exec(i18n);
const DICT = JSON.parse(m[1]);
const ajouts = fs.existsSync(path.join(__dirname, 'i18n_ajouts.json')) ? JSON.parse(fs.readFileSync(path.join(__dirname, 'i18n_ajouts.json'), 'utf8')) : {};
Object.assign(DICT, ajouts);
const norm = s => String(s).replace(/[’]/g, "'").replace(/\s+/g, ' ').trim();
const esc = s => s.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
const keys = Object.keys(DICT).filter(k => k.length >= 6 && /[a-zà-ÿ]{3,}/i.test(k) && !/^[A-Z0-9 _-]+$/.test(k)).sort((a, b) => b.length - a.length);
const RX = new RegExp(keys.map(k => (/^[A-Za-zÀ-ÿ0-9]/.test(k) ? '(?<![A-Za-zÀ-ÿ0-9])' : '') + esc(k) + (/[A-Za-zÀ-ÿ0-9]$/.test(k) ? '(?![A-Za-zÀ-ÿ0-9])' : '')).join('|'), 'g');
function traduit(core) { if (DICT[core]) return true; const rest = core.replace(RX, ' '); return !/[A-Za-zÀ-ÿ]{3,}/.test(rest.replace(/[A-Za-zÀ-ÿ]{1,2}\b/g, '')); }

// Texte candidat = au moins deux lettres, ressemble à du français lisible (mot de 3 lettres ou plus, pas du code)
const MOTS_FR = /\b(le|la|les|des|du|de|un|une|et|ou|pour|par|sur|dans|avec|sans|est|sont|aucun|aucune|votre|vous|nom|date|total|choisissez|saisissez|enregistr|impossible|obligatoire|invalide|introuvable|créer|ajouter|supprimer|modifier|valider|annuler|fermer|télécharger|site|stock|produit|commande|caisse|perte|rapport)\b|[àâçéèêëîïôûùüÿœ]/i;
function candidat(s) {
  s = norm(s); if (s.length < 3 || s.length > 400) return null;
  if (!/[A-Za-zÀ-ÿ]{3,}/.test(s) || /[{}<>=\\]|^https?:|^#|^\.|\.(js|css|png|html)\b|=>|function|\$\{/.test(s)) return null;
  if (/^[a-z0-9_.\-:\/ ,'()|]+$/.test(s) && !/\s.*\s/.test(s)) return null;   // identifiants, classes, clés
  if (/^\S+$/.test(s) && (/[a-z][A-Z]/.test(s) || /\./.test(s.replace(/\.$/, '')))) return null;       // noms de fonctions / d'API
  if (/^[A-Z][A-Z0-9_ -]+$/.test(s)) return null;                                // constantes
  if (!MOTS_FR.test(s)) return null;
  return s;
}
const trouves = {};
const add = (s, f) => { const c = candidat(s); if (c && !IGNORER.test(c) && !traduit(c) && !trouves[c]) trouves[c] = f; };
// Exclus : aide (française par nature), données de démo, messages de l'éditeur Apps Script (migrations), logo
const EXCL = new Set(['Aide_UI.html', 'I18n_UI.html', 'Demo.gs', 'DemoParcours.gs', 'LogoDefaut.gs', 'Setup.gs']);
const IGNORER = /^(Horeca Catering Multi-site|INVENTAIRE \/ COMMANDE.*|unite de gestion|grammage de reference.*|prix de reference|qte de reappro|quantite de reapprovisionnement)$|^'? ?\+ |\+ esc\(|\[data-|Segoe UI/;
for (const f of fs.readdirSync(ROOT).filter(x => /\.(html|gs)$/.test(x) && !EXCL.has(x))) {
  const src = fs.readFileSync(path.join(ROOT, f), 'utf8');
  if (f.endsWith('.html')) {
    // texte entre balises (dans les pages) et attributs affichés
    src.replace(/<script[\s\S]*?<\/script>|<style[\s\S]*?<\/style>/g, ' ').replace(/>([^<>]+)</g, (_, t) => { add(t, f); return ''; });
    src.replace(/\b(?:placeholder|title|aria-label|alt)="([^"]+)"/g, (_, t) => { add(t, f); return ''; });
  }
  // chaînes JavaScript (dans les <script> des pages, ou tout le .gs) ; les balises HTML qu'elles contiennent sont découpées
  let code = f.endsWith('.gs') ? src : (src.match(/<script[\s\S]*?<\/script>/g) || []).join('\n');
  code = code.replace(/\/\*[\s\S]*?\*\//g, ' ').split('\n').map(l => l.replace(/(^|[\s;,{}()])\/\/(?![^'"]*['"][^'"]*$).*$/, '$1')).join('\n');
  code.replace(/'((?:[^'\\\n]|\\.)*)'|"((?:[^"\\\n]|\\.)*)"/g, (_, a, b) => {
    const t = (a !== undefined ? a : b).replace(/\\'/g, "'").replace(/\\"/g, '"');
    if (/[<>]/.test(t)) { t.replace(/>([^<>]+)</g, (__, x) => { add(x, f); return ''; }); t.replace(/^([^<>]+)</, (__, x) => { add(x, f); return ''; }); t.replace(/>([^<>]+)$/, (__, x) => { add(x, f); return ''; }); t.replace(/\b(?:placeholder|title|aria-label)="([^"]+)"/g, (__, x) => { add(x, f); return ''; }); }
    else add(t, f);
    return '';
  });
}
const out = {}; Object.keys(trouves).sort().forEach(k => { out[k] = ['', '']; });
fs.writeFileSync(path.join(__dirname, 'i18n_manquants.json'), JSON.stringify(out, null, 1));
console.log(Object.keys(out).length + ' texte(s) sans traduction → outils/i18n_manquants.json');
if (process.argv.includes('--liste')) Object.keys(trouves).forEach(k => console.log(trouves[k].padEnd(22) + k));
