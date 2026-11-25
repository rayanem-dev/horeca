/* Noyau client : session, appels serveur, menu dynamique, chargement des modules. */
const APP = { token: null, ctx: null, current: null };
try { APP.token = sessionStorage.getItem('hm_tk'); } catch (e) {}
function saveToken_() { try { if (APP.token) sessionStorage.setItem('hm_tk', APP.token); else sessionStorage.removeItem('hm_tk'); } catch (e) {} }

const $ = function (s, r) { return (r || document).querySelector(s); };
const esc = function (s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); };

function run_(fn) {
  const args = Array.prototype.slice.call(arguments, 1);
  return new Promise(function (resolve, reject) {
    const r = google.script.run.withSuccessHandler(resolve).withFailureHandler(function (e) { reject(new Error((e && e.message) || 'Erreur réseau')); });
    r[fn].apply(r, args);
  });
}

// Appel d'une action serveur ; renvoie les données ou lève une erreur lisible
async function api(action, payload) {
  const r = await run_('apiCall', APP.token, action, payload || {});
  return unwrap_(r);
}
function unwrap_(r) {
  if (r.ok) return r.data;
  if (r.code === 'SESSION' || r.code === 'MUST_CHANGE') { showLogin(r.error); }
  throw new Error(r.error || 'Erreur');
}

function toast(msg, kind) {
  const t = document.createElement('div');
  t.className = 'panel px-4 py-3 text-sm shadow-lg';
  t.style.borderLeft = '4px solid ' + (kind === 'error' ? 'var(--danger)' : 'var(--sage)');
  t.setAttribute('role', kind === 'error' ? 'alert' : 'status');
  t.textContent = msg;
  $('#toasts').appendChild(t);
  setTimeout(function () { t.remove(); }, kind === 'error' ? 7000 : 3500);
}

// ── Fenêtre modale ──
function openModal(o) {
  const p = $('#modal-panel');
  p.style.maxWidth = o.wide ? '56rem' : '32rem';
  p.innerHTML = '<div class="px-6 pt-5 pb-3 flex items-start justify-between gap-4"><h2 id="modal-title" class="display text-xl">' + esc(o.title) + '</h2>' +
    '<button type="button" data-close class="btn btn-sm" aria-label="Fermer">Fermer</button></div>' +
    '<div class="px-6 pb-2" data-body>' + o.body + '</div>' +
    '<div class="px-6 py-4 flex flex-wrap gap-2 justify-end border-t" style="border-color:var(--line)" data-foot>' + (o.footer || '') + '</div>';
  p.querySelector('[data-close]').onclick = closeModal;
  $('#modal').classList.remove('hidden');
  const f = p.querySelector('input,select,textarea'); if (f) f.focus();
  return p;
}
function closeModal() { $('#modal').classList.add('hidden'); $('#modal-panel').innerHTML = ''; }
document.addEventListener('keydown', function (e) { if (e.key === 'Escape') closeModal(); });

function ask(message, okLabel) {
  return new Promise(function (resolve) {
    const p = openModal({ title: 'Confirmation', body: '<p class="py-2">' + esc(message) + '</p>',
      footer: '<button type="button" class="btn" data-no>Annuler</button><button type="button" class="btn btn-primary" data-yes>' + esc(okLabel || 'Confirmer') + '</button>' });
    p.querySelector('[data-no]').onclick = function () { closeModal(); resolve(false); };
    p.querySelector('[data-close]').onclick = function () { closeModal(); resolve(false); };
    p.querySelector('[data-yes]').onclick = function () { closeModal(); resolve(true); };
  });
}

// ── Affichage login / application ──
function showLogin(msg) {
  APP.token = null; APP.ctx = null; saveToken_();
  $('#view-app').classList.add('hidden'); $('#view-login').classList.remove('hidden'); closeModal(); if (window.piedDePage_) window.piedDePage_(false);
  window.resetLoginView && window.resetLoginView(msg);
}
async function doLogout() {
  const t = APP.token; showLogin('');
  try { await run_('apiLogout', t); } catch (e) {}
}
$('#btn-logout').onclick = doLogout;
$('#btn-burger').onclick = function () { $('#sidebar').classList.toggle('hidden'); $('#sidebar').classList.toggle('fixed'); $('#sidebar').classList.toggle('inset-y-0'); $('#sidebar').classList.toggle('z-30'); };

// Droit affiché côté navigateur : simple confort d'affichage, le serveur revérifie toujours
function can(code) { return !!APP.ctx && APP.ctx.modules.some(function (m) { return m.code === code; }); }

// ── Invitation « Installer l'application » (écran d'accueil) ──
// Une application Apps Script ne peut pas servir son propre manifest : Chrome ne propose donc pas l'installation native. Le bouton guide selon l'appareil
// (iPhone : Partager → Sur l'écran d'accueil ; Android / ordinateur : menu du navigateur) et copie l'adresse. Si le navigateur déclenche tout de même
// l'événement officiel (application ouverte depuis le dossier docs/), le bouton lance l'installation native.
let installEvt_ = null;
window.addEventListener('beforeinstallprompt', function (e) { e.preventDefault(); installEvt_ = e; });
window.addEventListener('appinstalled', function () { const b = document.getElementById('install-bar'); if (b) b.hidden = true; });
function installEnv_() {
  const ua = navigator.userAgent, ios = /iphone|ipad|ipod/i.test(ua) || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1), android = /android/i.test(ua);
  const safari = /safari/i.test(ua) && !/crios|fxios|edgios|chrome|android/i.test(ua), edge = /edg\//i.test(ua);
  return { ios: ios, android: android, safari: safari, edge: edge };
}
function showInstallBar_() {
  const bar = document.getElementById('install-bar'); if (!bar || (window.BRAND && window.BRAND.pwa)) return;
  let standalone = false; try { standalone = window.matchMedia('(display-mode: standalone)').matches || window.navigator.standalone === true; } catch (e) {}
  let t = 0; try { t = Number(localStorage.getItem('pwa_invite_ferme') || 0); } catch (e) {}
  if (standalone || (t && Date.now() - t < 7 * 24 * 3600 * 1000)) return;
  const ico = document.getElementById('install-ico'), src = APP.ctx.logo || (window.BRAND && window.BRAND.logo) || '';
  if (src && typeof pwaIcone_ === 'function') pwaIcone_(src, 80).then(function (b) { var fr = new FileReader(); fr.onload = function () { ico.src = fr.result; }; fr.readAsDataURL(b); }).catch(function () { ico.hidden = true; }); else ico.hidden = true;
  bar.hidden = false;
  document.getElementById('install-x').onclick = function () { try { localStorage.setItem('pwa_invite_ferme', String(Date.now())); } catch (e) {} bar.hidden = true; };
  document.getElementById('install-btn').onclick = function () {
    if (installEvt_) { installEvt_.prompt(); installEvt_.userChoice.then(function () { installEvt_ = null; bar.hidden = true; }, function () {}); return; }
    const env = installEnv_(), url = (window.BRAND && window.BRAND.url) || '';
    let how;
    if (env.ios && !env.safari) how = '<p>Sur iPhone et iPad, seul <b>Safari</b> permet l\'ajout. Ouvrez cette application dans Safari, puis suivez ces étapes.</p>';
    else if (env.ios) how = '<ol class="list-decimal pl-5"><li>Touchez le bouton <b>Partager</b> (carré avec une flèche vers le haut).</li><li>Faites défiler et touchez <b>« Sur l\'écran d\'accueil »</b>.</li><li>Touchez <b>Ajouter</b>.</li></ol>';
    else if (env.android) how = '<ol class="list-decimal pl-5"><li>Ouvrez le <b>menu ⋮</b> du navigateur.</li><li>Touchez <b>« Ajouter à l\'écran d\'accueil »</b> (ou « Installer l\'application »).</li><li>Confirmez avec <b>Ajouter</b>.</li></ol>';
    else if (env.edge) how = '<ol class="list-decimal pl-5"><li>Ouvrez le menu <b>… → Applications</b>.</li><li>Choisissez <b>« Installer ce site en tant qu\'application »</b>.</li></ol>';
    else how = '<ol class="list-decimal pl-5"><li>Ouvrez le menu <b>⋮</b> de Chrome.</li><li>Choisissez <b>« Diffuser, enregistrer et partager » → « Créer un raccourci… »</b>.</li><li>Cochez <b>« Ouvrir dans une fenêtre »</b>, puis Créer.</li></ol>';
    const m = openModal({ title: 'Installer l\'application', body: '<div class="py-2">' + how + '<p class="hint mt-3">Le raccourci ouvre directement l\'application, avec le logo de votre entreprise comme icône quand le navigateur le permet.</p></div>',
      footer: (url ? '<button class="btn" id="inst-copy">Copier l\'adresse de l\'application</button>' : '') + '<button class="btn btn-primary" id="inst-ok">Compris</button>' });
    m.querySelector('#inst-ok').onclick = closeModal;
    const cp = m.querySelector('#inst-copy'); if (cp) cp.onclick = function () { try { navigator.clipboard.writeText(url).then(function () { toast('Adresse copiée.'); }, function () { toast(url); }); } catch (e) { toast(url); } };
  };
}

function enterApp(ctx) {
  APP.ctx = ctx;
  $('#view-login').classList.add('hidden'); $('#view-app').classList.remove('hidden'); if (window.piedDePage_) window.piedDePage_(true);
  $('#brand-name').textContent = ctx.entreprise.raison_sociale || 'Mon entreprise';
  const lg = $('#brand-logo');
  const logoSrc = ctx.logo || (window.BRAND && window.BRAND.logo) || '';
  if (logoSrc) { lg.src = logoSrc; lg.classList.remove('hidden'); } else { lg.classList.add('hidden'); }
  $('#user-name').textContent = ((ctx.user.prenom || '') + ' ' + ctx.user.nom).trim();
  $('#user-role').textContent = ctx.user.role_label;
  renderMenu();
  showInstallBar_();
  const mods = ctx.modules.filter(function (m) { return m.type === 'module'; });
  // Chaque profil arrive sur son tableau de bord (accueil)
  const first = (ctx.assistant && mods.find(function (m) { return m.code === 'ASSISTANT'; })) || mods.find(function (m) { return m.code === 'ACCUEIL'; }) || mods.find(function (m) { return m.code === 'CONFIG'; }) || mods[0];
  if (first) openModule(first.code);
  else $('#content').innerHTML = '<p class="py-20 text-center text-stone-500">Aucun module ne vous est ouvert pour le moment. Contactez le Gérant.</p>';
}

// Menu latéral : « Tableau de bord » en tête, puis les thèmes repliés. Un thème se déplie d'un clic ; ses écrans qui ont une pastille
// (nouveau, à traiter) restent toujours visibles, et le thème de l'écran affiché reste ouvert. L'état ouvert / fermé est mémorisé.
function menuOpen_() { try { return JSON.parse(localStorage.getItem('menu_open') || '{}'); } catch (e) { return {}; } }
function menuOpenSave_(o) { try { localStorage.setItem('menu_open', JSON.stringify(o)); } catch (e) {} }
function navItem_(m) { return '<button class="nav-item" data-mod="' + esc(m.code) + '">' + esc(m.libelle) + '</button>'; }
function renderMenu() {
  const groups = [], byGroup = {}, open = menuOpen_();
  const mods = APP.ctx.modules.filter(function (m) { return m.type === 'module' && !m.hidden; });
  const home = mods.find(function (m) { return m.code === 'ACCUEIL'; });
  mods.forEach(function (m) {
    if (m === home) return;
    if (!byGroup[m.groupe]) { byGroup[m.groupe] = []; groups.push(m.groupe); }
    byGroup[m.groupe].push(m);
  });
  $('#menu').innerHTML = (home ? '<div>' + navItem_(home) + '</div>' : '') + groups.map(function (g, i) {
    if (byGroup[g].length === 1) return '<div>' + navItem_(byGroup[g][0]) + '</div>'; // un seul écran : pas d'en-tête à déplier
    return '<div class="nav-group' + (open[g] ? '' : ' closed') + '" data-g="' + esc(g) + '"><button type="button" class="nav-ghead" aria-expanded="' + (open[g] ? 'true' : 'false') + '"><span>' + esc(g) + '</span><span class="nav-gbadge" hidden></span><span class="nav-chev" aria-hidden="true">▸</span></button>' +
      '<div class="nav-gitems">' + byGroup[g].map(navItem_).join('') + '</div></div>';
  }).join('');
  document.querySelectorAll('#menu [data-mod]').forEach(function (b) { b.onclick = function () { openModule(b.dataset.mod); }; });
  document.querySelectorAll('#menu .nav-ghead').forEach(function (h) {
    h.onclick = function () {
      const g = h.parentNode, o = menuOpen_(), closed = g.classList.toggle('closed');
      o[g.dataset.g] = !closed; menuOpenSave_(o); h.setAttribute('aria-expanded', String(!closed));
    };
  });
  refreshBadges();
}
// Garde ouvert le thème de l'écran affiché
function menuReveal_(code) {
  const b = document.querySelector('#menu [data-mod="' + code + '"]'), g = b && b.closest('.nav-group');
  if (g && g.classList.contains('closed')) { g.classList.remove('closed'); g.querySelector('.nav-ghead').setAttribute('aria-expanded', 'true'); const o = menuOpen_(); o[g.dataset.g] = true; menuOpenSave_(o); }
}

// Petits compteurs « à traiter » à côté du menu — jamais bloquant : une erreur ici reste silencieuse.
async function refreshBadges() {
  let counts;
  try { counts = await api('notifications.counts'); } catch (e) { return; }
  APP.counts = counts;
  document.querySelectorAll('#menu [data-mod]').forEach(function (b) {
    const existing = b.querySelector('.nav-badge'); if (existing) existing.remove();
    const n = counts[b.dataset.mod];
    b.classList.toggle('has-badge', !!n);
    if (n) { const sp = document.createElement('span'); sp.className = 'nav-badge'; sp.textContent = n; sp.setAttribute('aria-label', n + ' en attente'); b.appendChild(sp); }
  });
  document.querySelectorAll('#menu .nav-group').forEach(function (g) { // total des pastilles sur l'en-tête du thème
    const t = Array.prototype.reduce.call(g.querySelectorAll('[data-mod]'), function (s, b) { return s + (Number(counts[b.dataset.mod]) || 0); }, 0), bd = g.querySelector('.nav-gbadge');
    bd.textContent = t || ''; bd.hidden = !t;
  });
}

// Chaque ouverture reçoit un numéro : si l'utilisateur clique sur un autre écran pendant qu'un premier charge encore,
// la réponse tardive du premier est ignorée. Sans cela elle écrivait dans une page déjà remplacée
// (« Cannot set properties of null ») et affichait cette erreur à la place du bon écran.
async function openModule(code) {
  const seq = APP.nav = (APP.nav || 0) + 1, host = $('#content');
  host.innerHTML = '<p class="py-20 text-center text-stone-500">Chargement…</p>';
  document.querySelectorAll('#menu [data-mod]').forEach(function (b) { if (b.dataset.mod === code) b.setAttribute('aria-current', 'page'); else b.removeAttribute('aria-current'); });
  menuReveal_(code);
  const m = APP.ctx.modules.find(function (x) { return x.code === code; });
  $('#mobile-title').textContent = m ? m.libelle : '';
  if (window.innerWidth < 1024) { $('#sidebar').classList.add('hidden'); $('#sidebar').classList.remove('fixed', 'inset-y-0', 'z-30'); }
  try {
    const r = unwrap_(await run_('apiView', APP.token, code));
    if (seq !== APP.nav) return; // un autre écran a été demandé entre-temps
    APP.current = code;
    window.moduleInit = null;
    host.innerHTML = r.html;
    const attente = []; // scripts externes (version PHP : la CSP du serveur interdit les scripts écrits dans la page) : attendre leur chargement avant moduleInit
    host.querySelectorAll('script').forEach(function (old) { // les scripts injectés doivent être recréés pour s'exécuter
      const n = document.createElement('script');
      if (old.getAttribute('src')) {
        n.async = false; attente.push(new Promise(function (ok, ko) { n.onload = ok; n.onerror = function () { ko(new Error('Chargement de l\'écran impossible. Réessayez.')); }; })); n.src = old.getAttribute('src');
      } else n.textContent = old.textContent;
      old.replaceWith(n);
    });
    if (attente.length) { await Promise.all(attente); if (seq !== APP.nav) return; }
    if (window.moduleInit) await window.moduleInit({ canEdit: r.can_edit });
    if (seq === APP.nav) refreshBadges();
  } catch (e) {
    if (seq !== APP.nav) return; // erreur d'un écran déjà remplacé : sans intérêt pour l'utilisateur
    host.innerHTML = '<p class="py-20 text-center" style="color:var(--danger)">' + esc(e.message) + '</p>';
  }
}

// ── Helpers de formulaire partagés par les modules ──
function uiFld(label, id, val, o) {
  o = o || {};
  return '<div class="' + (o.cls || '') + '"><label class="label" for="' + id + '">' + esc(label) + '</label><input class="input" id="' + id + '" type="' + (o.type || 'text') + '" value="' + esc(val) + '"' +
    (o.type === 'number' ? ' min="0" step="any"' : '') + (o.list ? ' list="' + o.list + '"' : '') + (o.ph ? ' placeholder="' + esc(o.ph) + '"' : '') + '>' + (o.hint ? '<p class="hint">' + esc(o.hint) + '</p>' : '') + '</div>';
}
function uiSel(label, id, opts, val, o) { // opts : [[valeur, libellé], …]
  o = o || {};
  return '<div class="' + (o.cls || '') + '"><label class="label" for="' + id + '">' + esc(label) + '</label><select class="input" id="' + id + '">' +
    opts.map(function (x) { return '<option value="' + esc(x[0]) + '"' + (String(x[0]) === String(val) ? ' selected' : '') + '>' + esc(x[1]) + '</option>'; }).join('') + '</select></div>';
}
function uiChk(id, label, on) { return '<label class="flex items-center gap-2"><input type="checkbox" id="' + id + '"' + (on ? ' checked' : '') + '> <span>' + esc(label) + '</span></label>'; }
async function uiGuard(btn, fn) { if (btn) btn.disabled = true; try { await fn(); } catch (e) { toast(e.message, 'error'); } finally { if (btn) btn.disabled = false; } }
function money(n) { return Number(n || 0).toLocaleString('fr-FR', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + ' ' + ((APP.ctx && APP.ctx.entreprise && (APP.ctx.entreprise.devise === 'DZD' ? 'DA' : APP.ctx.entreprise.devise)) || ''); }
function dateFr(iso) { return iso ? String(iso).slice(0, 10).split('-').reverse().join('/') : ''; }
function todayIso() { const d = new Date(); return d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0'); }
function addDays(iso, n) { const d = new Date(iso + 'T12:00:00'); d.setDate(d.getDate() + n); return d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0'); }

// ── Documents PDF ──
// Les moteurs PDF et Excel sont dans Export_UI.html (printDoc(spec), xlsxDownload(…), docFileName(type, numero)).
// Chaque écran décrit son document (titre, informations, tableau, totaux, signatures) et son nom de fichier standardisé.

// Client(s) servi(s) par un site (identifiant ou nom du site) : chaque site a au moins un client, qui figure sur les documents du site.
function siteClient(ref) { const l = (APP.ctx && APP.ctx.sites) || [], s = l.find(function (x) { return x.site_id === ref || x.nom === ref; }); return s ? (s.client_nom || '') : ''; }
function clientMeta(ref, label) { const c = siteClient(ref); return c ? [[label || 'Client', c]] : []; }

// Bon de livraison (partagé par « Commandes » et « Réceptions »). Les prix n'apparaissent que si le bon les contient.
function docBL(bl, siteNom, cmdNumero) {
  const prix = bl.lignes.length > 0 && bl.lignes[0].pu_majore !== '' && bl.lignes[0].pu_majore != null;
  return { titre: 'Bon de livraison', numero: bl.numero, fichier: docFileName('BL', bl.numero), date: bl.date, statut: bl.statut === 'RECEPTIONNEE' ? 'Réceptionné' : 'En transit',
    meta: [['Expéditeur', 'Magasin Central'], ['Site destinataire', siteNom]].concat(clientMeta(siteNom), [['Commande', cmdNumero]]),
    cols: [{ h: 'Code' }, { h: 'Désignation' }, { h: 'Quantité', r: true }].concat(prix ? [{ h: 'Prix unitaire', r: true }, { h: 'Montant', r: true }] : []),
    rows: bl.lignes.map(function (l) { return [l.code || '', l.designation || l.produit_id, l.quantite + ' ' + (l.unite || '')].concat(prix ? [money(l.pu_majore), money(l.montant)] : []); }),
    totaux: prix ? [['Total', money(bl.total_majore)]] : [],
    signatures: ['Livré par (Magasin Central) — nom et signature', 'Reçu par (intendant du site) — nom, date, signature'] };
}


// Bloc « qui signe » (nom + poste) : liste de choix (personnel signataire du site + utilisateur) qui pré-remplit les deux champs, modifiables.
// sigBlock(id, titre, liste, valeur, esign) → html ; sigWire(racine, id, liste) ; sigRead(racine, id) → { nom, poste, pw }
// esign = true : SIGNATURE ÉLECTRONIQUE. On ne choisit que dans la liste des signataires ; seule la personne dont c'est le compte peut signer
// (les autres lignes sont grisées) et elle confirme son mot de passe. Sans esign : nom et poste libres (signataire extérieur, ex. le client).
function sigBlock(id, titre, liste, val, esign) {
  val = val || {}; liste = liste || [];
  const me = (APP.ctx && APP.ctx.user && APP.ctx.user.user_id) || '';
  if (esign) {
    const opts = liste.map(function (x, i) { const ok = !!x.user_id && x.user_id === me; return '<option value="' + i + '"' + (ok ? '' : ' disabled') + '>' + esc(x.nom) + (x.poste ? ' — ' + esc(x.poste) : '') + (ok ? '' : x.user_id ? ' (signe avec son propre compte)' : ' (sans compte)') + '</option>'; }).join('');
    return '<fieldset class="mb-3" data-esign style="border:1px solid var(--line);border-radius:.5rem;padding:.6rem .8rem"><legend class="label" style="padding:0 .3rem;margin:0">' + esc(titre) + ' — signature électronique</legend>' +
      '<div class="mb-2"><label class="label" for="' + id + '-c">Signataire</label><select class="input" id="' + id + '-c">' + opts + '</select></div>' +
      '<input type="hidden" id="' + id + '-n" value=""><input type="hidden" id="' + id + '-p" value="">' +
      '<div><label class="label" for="' + id + '-pw">Mot de passe de votre compte</label><input class="input" type="password" autocomplete="current-password" id="' + id + '-pw"></div>' +
      '<p class="hint mt-1">Vous signez avec votre compte : le nom, le poste, la date et un code de sceau seront enregistrés et imprimés sur le document.</p></fieldset>';
  }
  const opts = liste.map(function (x, i) { return '<option value="' + i + '">' + esc(x.nom) + (x.poste ? ' — ' + esc(x.poste) : '') + '</option>'; }).join('');
  return '<fieldset class="mb-3" style="border:1px solid var(--line);border-radius:.5rem;padding:.6rem .8rem"><legend class="label" style="padding:0 .3rem;margin:0">' + esc(titre) + '</legend>' +
    (liste.length ? '<div class="mb-2"><label class="label" for="' + id + '-c">Choisir dans la liste</label><select class="input" id="' + id + '-c"><option value="">—</option>' + opts + '</select></div>' : '') +
    '<div class="grid grid-cols-2 gap-3"><div><label class="label" for="' + id + '-n">Nom et prénom</label><input class="input" id="' + id + '-n" value="' + esc(val.nom || '') + '"></div>' +
    '<div><label class="label" for="' + id + '-p">Poste / fonction</label><input class="input" id="' + id + '-p" value="' + esc(val.poste || '') + '"></div></div></fieldset>';
}
function sigWire(root, id, liste) {
  const c = root.querySelector('#' + id + '-c'); if (!c) return;
  const fill = function (x) { if (x) { root.querySelector('#' + id + '-n').value = x.nom; root.querySelector('#' + id + '-p').value = x.poste; } };
  if (root.querySelector('#' + id + '-pw')) { // signature électronique : le compte connecté est présélectionné
    const me = (APP.ctx && APP.ctx.user && APP.ctx.user.user_id) || '', i = (liste || []).findIndex(function (x) { return x.user_id === me; });
    if (i >= 0) { c.value = String(i); fill(liste[i]); } else { c.value = ''; }
    c.onchange = function () { fill((liste || [])[c.value]); };
    return;
  }
  c.onchange = function () { fill((liste || [])[c.value]); };
  if (!root.querySelector('#' + id + '-n').value && liste && liste.length) fill(liste[liste.length - 1]);
}
function sigRead(root, id) { const pw = root.querySelector('#' + id + '-pw'); return { nom: root.querySelector('#' + id + '-n').value, poste: root.querySelector('#' + id + '-p').value, pw: pw ? pw.value : '' }; }
// Sceau d'une signature électronique sur un document : sceauTxt(D.sceaux, 'menu', id, 'demandeur') → « Signé électroniquement le … · code … » ou ''
function sceauTxt(map, type, id, role) { const x = map && map[type + ':' + id + ':' + role]; return x ? 'Signé électroniquement le ' + dateFr(x.date) + ' · code ' + x.code : ''; }

// Bouton « Imprimer / PDF » à placer dans le pied d'une fenêtre : printBtn('id') puis onPrint(panel, 'id', function () { return spec; })
function printBtn(id, label) { return '<button type="button" class="btn" id="' + id + '" title="Télécharge le document au format PDF (A4)">' + (label || 'Télécharger PDF') + '</button>'; }
function onPrint(panel, id, specFn) {
  const b = panel.querySelector('#' + id); if (!b) return;
  b.onclick = async function () { b.disabled = true; try { await printDoc(specFn()); } catch (e) { toast(e.message, 'error'); } finally { b.disabled = false; } };
}

// Reprise de session au rechargement de la page
(async function boot() {
  if (!APP.token) return;
  try { enterApp(await api('auth.context')); } catch (e) { showLogin(''); }
})();
