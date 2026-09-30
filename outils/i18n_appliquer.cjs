/**
 * i18n_appliquer.cjs — fusionne outils/i18n_ajouts.json dans le dictionnaire de I18n_UI.html (anglais + arabe).
 *   node outils/i18n_appliquer.cjs
 * Chaque entrée : "texte français exact": ["English", "العربية"]. Une entrée déjà présente est mise à jour.
 */
const fs = require('fs'), path = require('path');
const f = path.join(__dirname, '..', 'I18n_UI.html'), src = fs.readFileSync(f, 'utf8');
const m = /(var DICT = )(\{[\s\S]*?\})(;\n  var LANGS)/.exec(src);
const dict = JSON.parse(m[2]), add = JSON.parse(fs.readFileSync(path.join(__dirname, 'i18n_ajouts.json'), 'utf8'));
let n = 0;
for (const k of Object.keys(add)) {
  const v = add[k]; if (!Array.isArray(v) || v.length !== 2 || !v[0] || !v[1]) { console.log('Ignoré (deux traductions non vides requises) : ' + k); continue; }
  if (!dict[k]) n++; dict[k] = v;
}
fs.writeFileSync(f, src.slice(0, m.index) + m[1] + JSON.stringify(dict) + m[3] + src.slice(m.index + m[0].length));
console.log(n + ' nouvelle(s) traduction(s) ; ' + Object.keys(dict).length + ' au total.');
