/**
 * php_transpile.cjs — produit la version PHP/MySQL de l'application à partir des fichiers .gs (Apps Script).
 *   node outils/php_transpile.cjs            → php_port/generated/*.php  (+ vues HTML copiées dans php_port/views)
 * Le code métier n'est écrit qu'une fois (les .gs) : les deux versions restent identiques à chaque mise à jour.
 * Prérequis : le paquet « acorn » (npm i acorn dans un dossier temporaire ; NODE_PATH peut le désigner).
 */
const fs = require('fs'), path = require('path');
const ROOT = path.resolve(__dirname, '..');
let acorn; try { acorn = require('acorn'); } catch (e) { acorn = require('/tmp/tp/node_modules/acorn'); }
const OUT = path.join(ROOT, 'php_port', 'generated');

// ───────── Remplacements appliqués au texte des .gs avant la conversion (couche Google Sheets / services Google) ─────────
function cut(src, startRe, endRe, repl, label) {
  const a = src.search(startRe); if (a < 0) throw new Error('patch introuvable (début) : ' + label);
  const rest = src.slice(a), m = rest.slice(1).search(endRe); if (m < 0) throw new Error('patch introuvable (fin) : ' + label);
  return src.slice(0, a) + repl + rest.slice(1 + m);
}
const BDD_JS = fs.readFileSync(path.join(ROOT, 'php_port', 'patches', 'Bdd.js'), 'utf8');
const PATCHES = {
  'Service.gs': s => { const a = s.indexOf('const Db_ = {'), b = s.indexOf('\n};', a) + 3; if (a < 0) throw new Error('Db_'); return s.slice(0, a) + '// Db_ : version MySQL native (php_port/runtime/store.php)' + s.slice(b); },
  'Setup.gs': s => {
    s = cut(s, /function setup\(\) \{/, /  seedReference_\(\);/, `function setup() {
  const props = PropertiesService.getScriptProperties();
  if (!props.getProperty('PEPPER')) props.setProperty('PEPPER', Utilities.getUuid() + Utilities.getUuid());
  Object.keys(SCHEMA_).forEach(function (name) { createSheetIfMissing_(name, SCHEMA_[name]); });
`, 'setup');
    s = s.replace(/function createSheetIfMissing_\(name, colsStr\) \{[\s\S]*?\n\}\n/, '');
    s = s.replace(/function addColumnsIfMissing_\(sheetName, cols\) \{[\s\S]*?\n\}\n/, '');
    if (/function createSheetIfMissing_|function addColumnsIfMissing_/.test(s)) throw new Error('patch Setup');
    return s;
  },
  'Code.gs': s => s.replace(/function doGet\(e\) \{[\s\S]*?\n\}\n/, ''),
  'Bdd.gs': s => { const a = s.indexOf('const Bdd_ = {'); if (a < 0) throw new Error('Bdd_'); return s.slice(0, a) + BDD_JS; }
};

// ───────── Analyse des portées ─────────
class Scope {
  constructor(parent, node, isProgram) { this.parent = parent; this.node = node; this.isProgram = !!isProgram; this.vars = new Map(); this.free = new Map(); this.temps = 0; }
}
function children(n, fn) {
  for (const k in n) {
    if (k === 'loc' || k === 'start' || k === 'end' || k === 'type' || k === '__res' || k === '__scope') continue;
    const v = n[k];
    if (Array.isArray(v)) v.forEach(x => { if (x && typeof x.type === 'string') fn(x, k, n); });
    else if (v && typeof v.type === 'string') fn(v, k, n);
  }
}
const isFn = n => n.type === 'FunctionExpression' || n.type === 'FunctionDeclaration';

function declare(scope, name, info) { if (!scope.vars.has(name)) scope.vars.set(name, Object.assign({ name, assigned: 0, decls: 0, kind: 'var', declStart: 0, initRange: null, scope }, info)); const v = scope.vars.get(name); v.decls++; return v; }
function collectDecls(node, scope) { // déclarations de la fonction courante (sans entrer dans les fonctions imbriquées)
  const visit = (n) => {
    switch (n.type) {
      case 'VariableDeclaration':
        n.declarations.forEach(d => { const v = declare(scope, d.id.name, { kind: n.kind === 'const' ? 'const' : 'var', declStart: d.start, initRange: d.init ? [d.init.start, d.init.end] : null, hasInit: !!d.init }); });
        break;
      case 'FunctionDeclaration': declare(scope, n.id.name, { kind: 'func', declStart: n.start }); return; // ne pas descendre
      case 'FunctionExpression': return;
      case 'ClassDeclaration': declare(scope, n.id.name, { kind: 'class', declStart: n.start }); return;
      case 'CatchClause': declare(scope, n.param.name, { kind: 'var', declStart: n.start, hasInit: true }); break;
    }
    children(n, visit);
  };
  children(node.body && node.body.type ? node.body : node, visit);
  if (node.body && node.body.type) { /* corps de fonction */ } else if (node.type === 'Program') { /* rien de plus */ }
}
function resolve(scope, name) { for (let s = scope; s; s = s.parent) if (s.vars.has(name)) return s; return null; }

// ───────── Génération ─────────
const phpStr = s => "'" + String(s).replace(/\\/g, '\\\\').replace(/'/g, "\\'") + "'";
const mangle = n => '$' + n.replace(/\$/g, '__D__');
const NUMLIT = v => (Number.isInteger(v) && Math.abs(v) < 2 ** 53) ? String(v) : (/[.eE]/.test(String(v)) ? String(v) : String(v) + '.0');

function makeGen(allFnNames) {
  let fnStack = [];
  const cur = () => fnStack[fnStack.length - 1];
  const tmp = () => '$__t' + (cur().temps++);
  const ref = id => { // lecture/écriture d'un identifiant
    const r = id.__res;
    if (!r) throw new Error('identifiant non résolu ' + id.name);
    if (!r.global) return mangle(id.name);
    if (id.name === 'undefined') return 'null';
    if (id.name === 'NaN') return 'NAN';
    if (id.name === 'Infinity') return 'INF';
    return '$GLOBALS[' + phpStr(id.name) + ']';
  };
  const isRefable = n => n.type === 'Identifier' && !(n.__res.global && ['undefined', 'NaN', 'Infinity'].indexOf(n.name) >= 0);
  const simple = n => n.type === 'Identifier' || n.type === 'ThisExpression' || (n.type === 'MemberExpression' && simple(n.object) && (!n.computed || n.property.type === 'Literal' || n.property.type === 'Identifier'));

  function key(n) { return n.computed ? E(n.property) : phpStr(n.property.name); }
  function args(a) { return a.map(E).join(', '); }
  function C(n) { // contexte booléen → expression PHP booléenne
    switch (n.type) {
      case 'LogicalExpression': return '(' + C(n.left) + (n.operator === '&&' ? ' && ' : ' || ') + C(n.right) + ')';
      case 'UnaryExpression': if (n.operator === '!') return '!' + C(n.argument); break;
      case 'BinaryExpression': if (['===', '!==', '==', '!=', '<', '>', '<=', '>=', 'instanceof', 'in'].indexOf(n.operator) >= 0) return E(n); break;
      case 'Literal': if (typeof n.value === 'boolean') return n.value ? 'true' : 'false'; break;
    }
    return 'js_truthy(' + E(n) + ')';
  }
  function fnCode(n) {
    const sc = n.__scopeFn; fnStack.push(sc);
    const params = n.params.map(p => mangle(p.name) + ' = null');
    const uses = [];
    sc.free.forEach((v, name) => {
      const byVal = v.kind !== 'func' && v.kind !== 'class' && v.assigned === 0 && v.decls === 1 && v.hasInit && v.declStart < n.start && !(v.initRange && n.start >= v.initRange[0] && n.end <= v.initRange[1]);
      uses.push((byVal ? '' : '&') + mangle(name));
    });
    const hoisted = [];
    const body = [];
    n.body.body.forEach(st => { if (st.type === 'FunctionDeclaration') { st.__hoisted = true; hoisted.push(declFn(st)); } });
    n.body.body.forEach(st => { const c = S(st); if (c) body.push(c); });
    fnStack.pop();
    return `new JsFn(function($__this${params.length ? ', ' + params.join(', ') : ''}) ${uses.length ? 'use (' + uses.join(', ') + ') ' : ''}{\n${hoisted.concat(body).join('\n')}\n})`;
  }
  function declFn(st) { const r = st.__declRef || null; return (isProgramLevel(st) ? '$GLOBALS[' + phpStr(st.id.name) + ']' : mangle(st.id.name)) + ' = ' + fnCode(st) + ';'; }
  let programFns = new Set();
  const isProgramLevel = st => programFns.has(st);

  function E(n) {
    switch (n.type) {
      case 'Literal':
        if (n.regex) return 'js_regex(' + phpStr(n.regex.pattern) + ', ' + phpStr(n.regex.flags) + ')';
        if (n.value === null) return 'null';
        if (typeof n.value === 'string') return phpStr(n.value);
        if (typeof n.value === 'number') return NUMLIT(n.value);
        if (typeof n.value === 'boolean') return n.value ? 'true' : 'false';
        throw new Error('littéral non géré ' + n.raw);
      case 'Identifier': return ref(n);
      case 'ThisExpression': return '$__this';
      case 'FunctionExpression': return fnCode(n);
      case 'ArrayExpression': return 'js_arr([' + n.elements.map(e => e ? E(e) : 'null').join(', ') + '])';
      case 'ObjectExpression': {
        if (n.properties.some(p => p.computed || p.type !== 'Property' || p.kind !== 'init')) throw new Error('objet non géré à ' + n.start);
        return 'js_obj([' + n.properties.map(p => (p.key.type === 'Identifier' ? phpStr(p.key.name) : phpStr(p.key.value)) + ' => ' + E(p.value)).join(', ') + '])';
      }
      case 'MemberExpression':
        if (!n.computed && n.property.name === 'length') return 'js_len(' + E(n.object) + ')';
        return 'js_get(' + E(n.object) + ', ' + key(n) + ')';
      case 'CallExpression': {
        const c = n.callee;
        if (c.type === 'MemberExpression') return 'js_call(' + E(c.object) + ', ' + (c.computed ? 'js_key(' + E(c.property) + ')' : phpStr(c.property.name)) + (n.arguments.length ? ', ' + args(n.arguments) : '') + ')';
        if (c.type === 'Identifier' && c.__res.global) return 'js_cf(' + phpStr(c.name) + (n.arguments.length ? ', ' + args(n.arguments) : '') + ')';
        return 'js_callf(' + E(c) + (n.arguments.length ? ', ' + args(n.arguments) : '') + ')';
      }
      case 'NewExpression': return 'js_new(' + phpStr(n.callee.name) + ', [' + args(n.arguments) + '])';
      case 'UnaryExpression': {
        switch (n.operator) {
          case '!': return '!' + C(n.argument);
          case '-': if (n.argument.type === 'Literal' && typeof n.argument.value === 'number') return '(' + NUMLIT(-n.argument.value) + ')'; return 'js_neg(' + E(n.argument) + ')';
          case '+': return 'js_num(' + E(n.argument) + ')';
          case 'typeof': if (n.argument.type === 'Identifier' && n.argument.__res.global) return 'js_typeof_g(' + phpStr(n.argument.name) + ')'; return 'js_typeof(' + E(n.argument) + ')';
          case 'delete': if (n.argument.type === 'MemberExpression') return 'js_delete(' + E(n.argument.object) + ', ' + key(n.argument) + ')'; return 'true';
          case 'void': return '(' + E(n.argument) + ', null)';
        }
        throw new Error('unaire ' + n.operator);
      }
      case 'UpdateExpression': {
        const d = n.operator === '++' ? 1 : -1;
        if (n.argument.type === 'Identifier') { const r = ref(n.argument); return n.prefix ? '(' + (d > 0 ? '++' : '--') + r + ')' : '(' + r + (d > 0 ? '++' : '--') + ')'; }
        return 'js_upd(' + E(n.argument.object) + ', ' + key(n.argument) + ', ' + d + ', ' + (n.prefix ? 'true' : 'false') + ')';
      }
      case 'BinaryExpression': {
        const a = E(n.left), b = n.operator === 'instanceof' ? null : E(n.right);
        switch (n.operator) {
          case '+': return 'js_add(' + a + ', ' + b + ')';
          case '-': return 'js_sub(' + a + ', ' + b + ')';
          case '*': return 'js_mul(' + a + ', ' + b + ')';
          case '/': return 'js_div(' + a + ', ' + b + ')';
          case '%': return 'js_mod(' + a + ', ' + b + ')';
          case '^': return 'js_xor(' + a + ', ' + b + ')';
          case '|': return 'js_bor(' + a + ', ' + b + ')';
          case '&': return 'js_band(' + a + ', ' + b + ')';
          case '<<': return 'js_shl(' + a + ', ' + b + ')';
          case '>>': return 'js_shr(' + a + ', ' + b + ')';
          case '===': return 'js_seq(' + a + ', ' + b + ')';
          case '!==': return '!js_seq(' + a + ', ' + b + ')';
          case '==': return 'js_eq(' + a + ', ' + b + ')';
          case '!=': return '!js_eq(' + a + ', ' + b + ')';
          case '<': return 'js_lt(' + a + ', ' + b + ')';
          case '>': return 'js_gt(' + a + ', ' + b + ')';
          case '<=': return 'js_le(' + a + ', ' + b + ')';
          case '>=': return 'js_ge(' + a + ', ' + b + ')';
          case 'instanceof': return 'js_instanceof(' + a + ', ' + phpStr(n.right.name) + ')';
          case 'in': return 'js_in(' + a + ', ' + b + ')';
        }
        throw new Error('binaire ' + n.operator);
      }
      case 'LogicalExpression': {
        if (n.operator === '??') { const t = tmp(); return '((' + t + ' = ' + E(n.left) + ') !== null ? ' + t + ' : ' + E(n.right) + ')'; }
        const t = tmp();
        return n.operator === '||' ? '(js_truthy(' + t + ' = ' + E(n.left) + ') ? ' + t + ' : ' + E(n.right) + ')' : '(js_truthy(' + t + ' = ' + E(n.left) + ') ? ' + E(n.right) + ' : ' + t + ')';
      }
      case 'ConditionalExpression': return '(' + C(n.test) + ' ? ' + E(n.consequent) + ' : ' + E(n.alternate) + ')';
      case 'SequenceExpression': return 'js_sequence(' + n.expressions.map(E).join(', ') + ')';
      case 'AssignmentExpression': {
        const op = n.operator === '=' ? null : n.operator.slice(0, -1);
        const comb = (l, r) => ({ '+': 'js_add', '-': 'js_sub', '*': 'js_mul', '/': 'js_div', '%': 'js_mod', '|': 'js_bor', '&': 'js_band', '^': 'js_xor', '<<': 'js_shl', '>>': 'js_shr' }[op] || (() => { throw new Error('opérateur ' + op); })()) + '(' + l + ', ' + r + ')';
        if (n.left.type === 'Identifier') { const r = ref(n.left); return '(' + r + ' = ' + (op ? comb(r, E(n.right)) : E(n.right)) + ')'; }
        if (n.left.type === 'MemberExpression') {
          if (!op) return 'js_set(' + E(n.left.object) + ', ' + key(n.left) + ', ' + E(n.right) + ')';
          if (simple(n.left.object)) return 'js_set(' + E(n.left.object) + ', ' + key(n.left) + ', ' + comb('js_get(' + E(n.left.object) + ', ' + key(n.left) + ')', E(n.right)) + ')';
          const t = tmp(), t2 = tmp(); return 'js_set(' + t + ' = ' + E(n.left.object) + ', ' + t2 + ' = ' + key(n.left) + ', ' + comb('js_get(' + t + ', ' + t2 + ')', E(n.right)) + ')';
        }
        throw new Error('affectation non gérée');
      }
    }
    throw new Error('expression non gérée : ' + n.type + ' à ' + n.start);
  }

  function block(n) { return n.type === 'BlockStatement' ? n.body.map(S).filter(Boolean).join('\n') : S(n) || ''; }
  function target(t) { return t.type === 'VariableDeclaration' ? ref(t.declarations[0].id) : E(t); }
  function declStmt(n, global) {
    return n.declarations.map(d => {
      const r = global ? '$GLOBALS[' + phpStr(d.id.name) + ']' : mangle(d.id.name);
      if (!d.init) return (n.kind === 'var' && !global) ? '' : r + ' = null;';
      return r + ' = ' + E(d.init) + ';';
    }).filter(Boolean).join('\n');
  }
  function S(n) {
    switch (n.type) {
      case 'ExpressionStatement': if (n.directive) return ''; return E(n.expression) + ';';
      case 'VariableDeclaration': return declStmt(n, n.declarations[0].id.__res.global);
      case 'FunctionDeclaration': if (!n.__hoisted) throw new Error('fonction déclarée dans un bloc : ' + n.id.name); return ''; // hissée
      case 'ClassDeclaration':
        if (n.body.body.length || !n.superClass) throw new Error('classe non gérée : ' + n.id.name);
        return 'js_defclass(' + phpStr(n.id.name) + ', ' + phpStr(n.superClass.name) + ');';
      case 'ReturnStatement': return 'return ' + (n.argument ? E(n.argument) : 'null') + ';';
      case 'IfStatement': return 'if (' + C(n.test) + ') {\n' + block(n.consequent) + '\n}' + (n.alternate ? ' else {\n' + block(n.alternate) + '\n}' : '');
      case 'BlockStatement': return block(n);
      case 'ForStatement': {
        const init = n.init ? (n.init.type === 'VariableDeclaration' ? n.init.declarations.map(d => ref(d.id) + ' = ' + (d.init ? E(d.init) : 'null')).join(', ') : E(n.init)) : '';
        return 'for (' + init + '; ' + (n.test ? C(n.test) : '') + '; ' + (n.update ? (n.update.type === 'SequenceExpression' ? n.update.expressions.map(E).join(', ') : E(n.update)) : '') + ') {\n' + block(n.body) + '\n}';
      }
      case 'ForInStatement': { const k = tmp(); return 'foreach (js_keys(' + E(n.right) + ') as ' + k + ') {\n' + target(n.left) + ' = ' + k + ';\n' + block(n.body) + '\n}'; }
      case 'WhileStatement': return 'while (' + C(n.test) + ') {\n' + block(n.body) + '\n}';
      case 'BreakStatement': return 'break;';
      case 'ContinueStatement': return 'continue;';
      case 'ThrowStatement': return 'throw new JsThrow(' + E(n.argument) + ');';
      case 'EmptyStatement': return '';
      case 'TryStatement': {
        let s = 'try {\n' + block(n.block) + '\n}';
        if (n.handler) s += ' catch (\\Throwable $__ex) {\n' + (n.handler.param ? mangle(n.handler.param.name) + ' = js_err($__ex);\n' : '') + block(n.handler.body) + '\n}';
        if (n.finalizer) s += ' finally {\n' + block(n.finalizer) + '\n}';
        return s;
      }
    }
    throw new Error('instruction non gérée : ' + n.type + ' à ' + n.start);
  }

  return {
    program(ast, name) {
      const sc = ast.__scope; sc.node = ast; fnStack = [sc]; programFns = new Set();
      const decls = [], run = [];
      ast.body.forEach(st => { if (st.type === 'FunctionDeclaration') { st.__hoisted = true; programFns.add(st); decls.push(declFn(st)); } });
      ast.body.forEach(st => { const c = S(st); if (c) run.push(c); });
      return `<?php\n// Fichier généré à partir de ${name} par outils/php_transpile.cjs — ne pas modifier à la main.\nreturn ['decl' => function () {\n${decls.join('\n')}\n}, 'run' => function () {\n${run.join('\n')}\n}];\n`;
    }
  };
}

// Textes propres à l'hébergement : la version PHP parle de MySQL et du dossier de sauvegardes, pas de Google Sheets / Drive.
const VIEW_TEXT = {
  'Config_UI.html': [
    ["Google Sheets accepte 10 millions de cellules par classeur et ralentit quand les onglets grossissent. L\\'application ne lit chaque onglet qu\\'une seule fois par requête ; l\\'optimisation retire ce qui alourdit inutilement le classeur, sans toucher à vos données métier.", "Cette base MySQL supporte de très gros volumes. L\\'application ne lit chaque table qu\\'une seule fois par requête ; l\\'optimisation purge le journal d\\'audit ancien et défragmente les tables, sans toucher à vos données métier."],
    ["Une sauvegarde duplique l\\'intégralité du classeur dans le Drive du compte qui a déployé l\\'application — la façon la plus fiable de tout récupérer en cas de problème.", "Une sauvegarde enregistre l\\'intégralité de la base dans un fichier compressé du dossier storage/backups du serveur — la façon la plus fiable de tout récupérer en cas de problème."],
    ["(dans le Drive du compte qui a déployé l\\'application)", "(dans le dossier storage/backups du serveur)"],
    ["' cellules utilisées sur ' + nbf(x.limite) + ' (<b>' + x.pourcent.toLocaleString('fr-FR') + ' %</b>)</span>", "' valeurs enregistrées</span>"],
    ["<th>Onglet le plus volumineux</th>", "<th>Table la plus volumineuse</th>"], ["<th class=\"text-right\">Cellules</th>", "<th class=\"text-right\">Valeurs</th>"], ["Onglet(s) de plus de 20 000 lignes", "Table(s) de plus de 20 000 lignes"]
  ],
  'Assistant_UI.html': [
    ["Pour tester avec des données d\\'exemple : exécutez <code>demoData</code> dans Apps Script (effaçable avec <code>demoClear</code>).", "Pour tester avec des données d\\'exemple : ouvrez la page install.php de votre serveur (la démonstration se charge et s\\'efface depuis cette page)."]
  ]
};
function viewText(f, src) { (VIEW_TEXT[f] || []).forEach(([a, b]) => { if (src.indexOf(a) < 0) throw new Error('texte de vue introuvable : ' + f + ' : ' + a.slice(0, 40)); src = src.split(a).join(b); }); return src; }
// ───────── Programme principal ─────────
const cmpV = (a, b) => { const x = a.split('.').map(Number), y = b.split('.').map(Number); for (let i = 0; i < Math.max(x.length, y.length); i++) { const d = (x[i] || 0) - (y[i] || 0); if (d) return d; } return 0; };
function main() {
  fs.rmSync(OUT, { recursive: true, force: true }); fs.mkdirSync(OUT, { recursive: true });
  const names = fs.readdirSync(ROOT).filter(f => f.endsWith('.gs')).sort((a, b) => (a === 'Service.gs' ? -1 : b === 'Service.gs' ? 1 : a.localeCompare(b)));
  const order = [];
  for (const f of names) {
    let src = fs.readFileSync(path.join(ROOT, f), 'utf8');
    if (PATCHES[f]) src = PATCHES[f](src);
    const ast = acorn.parse(src, { ecmaVersion: 2022, sourceType: 'script' });
    const progScope = new Scope(null, ast, true);
    analyzeProgram(ast, progScope);
    const gen = makeGen();
    const code = gen.program(ast, f);
    const out = f.replace(/\.gs$/, '.php'); fs.writeFileSync(path.join(OUT, out), code); order.push(out);
  }
  fs.writeFileSync(path.join(OUT, '_order.php'), '<?php\nreturn ' + JSON.stringify(order) + ';\n');
  // vues HTML (identiques à celles de la version Google)
  const VIEWS = path.join(ROOT, 'php_port', 'views'); fs.mkdirSync(VIEWS, { recursive: true });
  fs.readdirSync(VIEWS).forEach(f => fs.rmSync(path.join(VIEWS, f), { recursive: true, force: true }));
  fs.mkdirSync(VIEWS, { recursive: true });
  // CSP de jawladev.com (script-src 'self') : aucun script écrit dans la page. Chaque <script> sans src est extrait dans assets/js/<vue>.<n>.js et référencé par <script src>, au même endroit (même ordre d'exécution).
  // L'identité (window.BRAND) est dynamique : elle vient de brand.php. Tailwind (CDN) et Google Fonts sont remplacés par assets/tailwind.css et assets/fonts.css (outils/php_assets.sh).
  const JS = path.join(ROOT, 'php_port', 'assets', 'js'); fs.mkdirSync(JS, { recursive: true }); fs.readdirSync(JS).forEach(f => fs.rmSync(path.join(JS, f), { force: true }));
  // version unique : APP_VERSION_ de Service.gs → php_port/version.json (lu par la vitrine et par le pied de page)
  const mv = /const APP_VERSION_ = '([^']+)'/.exec(fs.readFileSync(path.join(ROOT, 'Service.gs'), 'utf8')); if (!mv) throw new Error('APP_VERSION_ introuvable dans Service.gs');
  const ver = mv[1]; fs.writeFileSync(path.join(ROOT, 'php_port', 'version.json'), JSON.stringify({ version: ver }) + '\n');
  // notes de version publiques (https://<app>.jawladev.com/nouveautes.json, lues par la vitrine) : générées depuis outils/nouveautes.json, même numéro que version.json
  (function () {
    const src = JSON.parse(fs.readFileSync(path.join(ROOT, 'outils', 'nouveautes.json'), 'utf8')), L = src.versions;
    if (!Array.isArray(L) || !L.length) throw new Error('outils/nouveautes.json : aucune version');
    if (L[0].version !== ver) throw new Error('outils/nouveautes.json : la version la plus récente (' + L[0].version + ') doit être celle de APP_VERSION_ (' + ver + ') : ajoutez l\'entrée de cette livraison');
    const interdit = /\b(sql|mysql|csp|https?|hsts|htaccess|hmac|api|token|jeton|hash|database|server|serveur)\b|base de donn[ée]es|قاعدة البيانات|الخادم/i; let prev = '';
    L.forEach(e => {
      if (!/^\d{4}\.\d{2}\.\d{2}\.\d+$/.test(e.version)) throw new Error('version invalide : ' + e.version);
      if (e.date !== e.version.split('.').slice(0, 3).join('-')) throw new Error('date incohérente avec la version : ' + e.version);
      if (prev && cmpV(e.version, prev) >= 0) throw new Error('les versions doivent être classées de la plus récente à la plus ancienne : ' + e.version);
      prev = e.version;
      ['fr', 'en', 'ar'].forEach(l => { const a = e[l]; if (!Array.isArray(a) || a.length < 1 || a.length > 2 || a.some(x => typeof x !== 'string' || !x.trim() || x.length > 220)) throw new Error(e.version + ' : « ' + l + ' » doit contenir 1 ou 2 phrases courtes'); if (a.some(x => interdit.test(x))) throw new Error(e.version + ' : « ' + l + ' » contient un terme technique'); });
    });
    fs.writeFileSync(path.join(ROOT, 'php_port', 'nouveautes.json'), JSON.stringify({ versions: L.slice(0, 20).map(e => ({ version: e.version, date: e.date, fr: e.fr, en: e.en, ar: e.ar })) }) + '\n');
  })();
  const extract = (f, html) => {
    let n = 0;
    return html.replace(/<script>([\s\S]*?)<\/script>/g, (m, body) => {
      body = body.replace('window.BRAND = <?!= brand ?>;', '').trim(); if (!body) return '';
      if (/<\?!=|<\?=/.test(body)) throw new Error('script inline avec balise serveur : ' + f);
      const name = f.replace(/\.html$/, '') + '.' + (++n) + '.js'; fs.writeFileSync(path.join(JS, name), body + '\n');
      return '<script src="assets/js/' + name + '?v=' + ver + '"></script>';
    });
  };
  const csp = (f, html) => {
    html = extract(f, html);
    if (f === 'Index_UI.html') {
      html = html.replace(/\s*<link rel="preconnect"[^>]*>/g, '').replace(/\s*<link href="https:\/\/fonts\.googleapis\.com[^>]*>/, '').replace(/\s*<script src="https:\/\/cdn\.tailwindcss\.com"><\/script>/, '\n  <link rel="stylesheet" href="assets/fonts.css?v=' + ver + '">');
      html = html.replace('<script src="assets/js/Index_UI.1.js', '<script src="brand.php' + '"></script>\n  <script src="assets/js/Index_UI.1.js');
      html = html.replace('</head>', '  <link rel="stylesheet" href="assets/tailwind.css?v=' + ver + '">\n</head>');
    }
    return html;
  };
  fs.readdirSync(ROOT).filter(f => /_UI\.html$/.test(f)).forEach(f => fs.writeFileSync(path.join(VIEWS, f + '.php'), '<?php http_response_code(404); exit; ?>\n' + csp(f, viewText(f, fs.readFileSync(path.join(ROOT, f), 'utf8')))));
  console.log('PHP généré : ' + order.length + ' fichiers dans php_port/generated');
}
function analyzeProgram(ast, progScope) {
  // Les instructions de premier niveau n'ont pas de portée de fonction : on analyse chaque instruction avec progScope
  const sc = progScope; sc.isProgram = true;
  const walk = (n, scope, parent, key) => {
    if (isFn(n)) {
      const fs_ = new Scope(scope, n, false); n.__scopeFn = fs_;
      n.params.forEach(p => declare(fs_, p.name, { kind: 'param', declStart: p.start, hasInit: true }));
      collectDecls({ body: n.body }, fs_);
      walk(n.body, fs_, n, 'body'); return;
    }
    if (n.type === 'Identifier') {
      const isPropName = parent && ((parent.type === 'MemberExpression' && key === 'property' && !parent.computed) || (parent.type === 'Property' && key === 'key' && !parent.computed && !parent.shorthand));
      if (!isPropName) {
        let decl = null; for (let s = scope; s && !s.isProgram; s = s.parent) if (s.vars.has(n.name)) { decl = s; break; }
        if (decl) { n.__res = { decl: decl.vars.get(n.name), global: false }; for (let s = scope; s !== decl; s = s.parent) if (!s.free.has(n.name)) s.free.set(n.name, decl.vars.get(n.name)); }
        else n.__res = { decl: null, global: true };
      }
      return;
    }
    const bump = (name) => { for (let s = scope; s && !s.isProgram; s = s.parent) if (s.vars.has(name)) { s.vars.get(name).assigned++; return; } };
    if (n.type === 'AssignmentExpression' && n.left.type === 'Identifier') bump(n.left.name);
    if (n.type === 'UpdateExpression' && n.argument.type === 'Identifier') bump(n.argument.name);
    if (n.type === 'ForInStatement') { const t = n.left.type === 'VariableDeclaration' ? n.left.declarations[0].id : n.left; if (t.type === 'Identifier') bump(t.name); }
    children(n, (c, k) => walk(c, scope, n, k));
  };
  ast.__scope = sc; sc.node = ast;
  walk(ast, sc, null, null);
}
main();
