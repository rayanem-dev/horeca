<?php http_response_code(404); exit; ?>
<div id="ic-root">
  <div class="flex flex-wrap items-end justify-between gap-3 mb-5">
    <div><h1 class="display text-2xl">Incidents et réclamations</h1>
      <p class="hint">Problème → cause → action corrective → responsable → échéance → contrôle. Déclarez tout incident ou toute réclamation client ; chaque action a un responsable et une échéance, et l'incident n'est clos qu'après contrôle.</p></div>
    <button class="btn btn-primary hidden" id="ic-new">Déclarer un incident ou une réclamation</button>
  </div>
  <div id="ic-kpi" class="grid sm:grid-cols-3 gap-4 mb-4"></div>
  <div class="panel p-4 mb-4 flex flex-wrap items-end gap-3" id="ic-filtres"></div>
  <div id="ic-list"></div>
</div>

<script>
(function () {
  let D = null, fSite = '', fStat = 'OUVERTS', fType = '';
  const $i = function (id) { return document.getElementById(id); };
  const GCOL = { MINEURE: '', MAJEURE: 'background:#f6e7c8;color:#7a5410', CRITIQUE: 'background:#f3d5cd;color:#8a2a17' };

  window.moduleInit = async function () { await load(); };
  async function load() { D = await api('incidents.bootstrap'); render(); }

  function render() {
    const r = D.resume;
    $i('ic-kpi').innerHTML = [['Ouverts', r.ouverts, ''], ['Actions en retard', r.en_retard, r.en_retard ? 'color:var(--danger)' : ''], ['À contrôler', r.a_controler, '']]
      .map(function (k) { return '<div class="panel p-4 flex items-center justify-between"><span class="hint">' + k[0] + '</span><span class="display text-xl" style="' + k[2] + '">' + k[1] + '</span></div>'; }).join('');
    if (D.canEdit) { $i('ic-new').classList.remove('hidden'); $i('ic-new').onclick = function () { form(null); }; }
    $i('ic-filtres').innerHTML = (D.sites.length > 1 ? '<div><label class="label" for="ic-fs">Site</label><select class="input" id="ic-fs"><option value="">Tous les sites</option>' + D.sites.map(function (x) { return '<option value="' + esc(x.site_id) + '"' + (x.site_id === fSite ? ' selected' : '') + '>' + esc(x.nom) + '</option>'; }).join('') + '</select></div>' : '') +
      '<div><label class="label" for="ic-ft">Type</label><select class="input" id="ic-ft"><option value="">Tous</option>' + Object.keys(D.types).map(function (k) { return '<option value="' + k + '"' + (k === fType ? ' selected' : '') + '>' + esc(D.types[k]) + '</option>'; }).join('') + '</select></div>' +
      '<div><label class="label" for="ic-st">Statut</label><select class="input" id="ic-st"><option value="OUVERTS"' + (fStat === 'OUVERTS' ? ' selected' : '') + '>Non clos</option><option value=""' + (fStat === '' ? ' selected' : '') + '>Tous</option>' + Object.keys(D.statuts).map(function (k) { return '<option value="' + k + '"' + (k === fStat ? ' selected' : '') + '>' + esc(D.statuts[k]) + '</option>'; }).join('') + '</select></div>';
    if ($i('ic-fs')) $i('ic-fs').onchange = function (e) { fSite = e.target.value; render(); };
    $i('ic-ft').onchange = function (e) { fType = e.target.value; render(); }; $i('ic-st').onchange = function (e) { fStat = e.target.value; render(); };
    const L = D.incidents.filter(function (i) { return (!fSite || i.site_id === fSite) && (!fType || i.type === fType) && (fStat === '' || (fStat === 'OUVERTS' ? i.statut !== 'CLOS' : i.statut === fStat)); });
    $i('ic-list').innerHTML = L.length ? '<div class="panel overflow-x-auto"><table class="tbl"><thead><tr><th>N°</th><th>Date</th><th>Site</th><th>Type</th><th>Catégorie</th><th>Gravité</th><th>Statut</th><th>Actions</th><th></th></tr></thead><tbody>' +
      L.map(function (i) {
        const f = i.actions.filter(function (a) { return a.statut === 'FAITE'; }).length;
        return '<tr><td class="whitespace-nowrap font-semibold">' + esc(i.numero) + '</td><td>' + esc(dateFr(i.date)) + '</td><td>' + esc(i.site_nom) + '</td><td>' + esc(i.type_lib) + '</td><td>' + esc(i.categorie) + '</td>' +
          '<td><span class="badge" style="' + GCOL[i.gravite] + '">' + esc(i.gravite_lib) + '</span></td><td><span class="badge">' + esc(i.statut_lib) + '</span></td>' +
          '<td>' + f + '/' + i.actions.length + (i.nb_retard ? ' <span class="badge" style="background:#f3d5cd;color:#8a2a17">' + i.nb_retard + ' en retard</span>' : '') + '</td>' +
          '<td class="text-right"><button class="btn btn-sm" data-o="' + esc(i.inc_id) + '">Ouvrir</button></td></tr>';
      }).join('') + '</tbody></table></div>' : '<div class="panel p-8 text-center hint">Aucun incident ni réclamation pour ces filtres.</div>';
    document.querySelectorAll('[data-o]').forEach(function (b) { b.onclick = function () { fiche(b.dataset.o); }; });
  }

  async function signataires(siteId) { try { return await api('signataires.liste', { site_id: siteId }); } catch (e) { return D.signataires; } }

  async function form(inc) {
    const sid = inc ? inc.site_id : (fSite || D.sites[0].site_id), sg = await signataires(sid), type = inc ? inc.type : 'INCIDENT';
    const catOpts = function (t, cur) { return D.categories[t].map(function (c) { return '<option' + (c === cur ? ' selected' : '') + '>' + esc(c) + '</option>'; }).join(''); };
    const m = openModal({ title: inc ? 'Modifier ' + inc.numero : 'Déclarer un incident ou une réclamation',
      body: '<div class="grid gap-3 py-2"><div class="grid grid-cols-2 gap-3">' + uiSel('Type', 'in-type', Object.keys(D.types).map(function (k) { return [k, D.types[k]]; }), type) + uiSel('Gravité', 'in-grav', Object.keys(D.gravites).map(function (k) { return [k, D.gravites[k]]; }), inc ? inc.gravite : 'MINEURE') + '</div>' +
        '<div class="grid grid-cols-2 gap-3">' + (D.sites.length > 1 ? uiSel('Site', 'in-site', D.sites.map(function (x) { return [x.site_id, x.nom]; }), sid) : '<input type="hidden" id="in-site" value="' + esc(sid) + '">') + uiFld('Date', 'in-date', inc ? inc.date : todayIso(), { type: 'date' }) + '</div>' +
        '<div><label class="label" for="in-cat">Catégorie</label><select class="input" id="in-cat">' + catOpts(type, inc ? inc.categorie : '') + '</select></div>' +
        '<div id="in-cli-box" style="' + (type === 'RECLAMATION' ? '' : 'display:none') + '"><label class="label" for="in-cli">Client concerné</label><select class="input" id="in-cli"><option value="">—</option>' + D.clients.map(function (c) { return '<option value="' + esc(c.client_id) + '">' + esc(c.nom) + '</option>'; }).join('') + '</select></div>' +
        '<div><label class="label" for="in-desc">Description du problème</label><textarea class="input" id="in-desc" rows="4">' + esc(inc ? inc.description : '') + '</textarea></div>' +
        '<div id="in-sig">' + sigBlock('in-dec', 'Déclarant', sg, null, true) + '</div></div>',
      footer: '<button class="btn" data-no>Annuler</button><button class="btn btn-primary" id="in-ok">Enregistrer</button>' });
    sigWire(m, 'in-dec', sg);
    m.querySelector('[data-no]').onclick = closeModal;
    $i('in-type').onchange = function (e) { $i('in-cat').innerHTML = catOpts(e.target.value, ''); $i('in-cli-box').style.display = e.target.value === 'RECLAMATION' ? '' : 'none'; };
    if ($i('in-site') && $i('in-site').tagName === 'SELECT') $i('in-site').onchange = async function (e) { const l = await signataires(e.target.value); $i('in-sig').innerHTML = sigBlock('in-dec', 'Déclarant', l, null, true); sigWire(m, 'in-dec', l); };
    $i('in-ok').onclick = function (ev) { uiGuard(ev.target, async function () {
      const g = sigRead(m, 'in-dec');
      await api('incidents.save', { inc_id: inc ? inc.inc_id : '', type: $i('in-type').value, gravite: $i('in-grav').value, site_id: $i('in-site').value, date: $i('in-date').value, categorie: $i('in-cat').value, client_id: $i('in-cli').value, description: $i('in-desc').value, declare_nom: g.nom, declare_poste: g.poste, esign_pw: g.pw, cause: inc ? inc.cause : '' });
      closeModal(); toast('Déclaration enregistrée.'); await load();
    }); };
  }

  function fiche(id) {
    const i = D.incidents.find(function (x) { return x.inc_id === id; }), clos = i.statut === 'CLOS';
    const acts = i.actions.length ? '<div class="panel overflow-x-auto mb-3"><table class="tbl"><thead><tr><th>Action corrective</th><th>Responsable</th><th>Échéance</th><th>État</th><th></th></tr></thead><tbody>' + i.actions.map(function (a) {
      return '<tr><td>' + esc(a.action) + (a.resultat ? '<br><span class="hint">Résultat : ' + esc(a.resultat) + '</span>' : '') + '</td><td>' + esc(a.responsable) + '</td><td>' + esc(dateFr(a.echeance)) + '</td>' +
        '<td>' + (a.statut === 'FAITE' ? '<span class="badge">Faite le ' + esc(dateFr(a.date_faite)) + '</span>' : a.retard ? '<span class="badge" style="background:#f3d5cd;color:#8a2a17">En retard</span>' : '<span class="badge">À faire</span>') + '</td>' +
        '<td class="text-right">' + (D.canEdit && !clos && a.statut !== 'FAITE' ? '<button class="btn btn-sm" data-f="' + esc(a.action_id) + '">Marquer faite</button>' : '') + '</td></tr>';
    }).join('') + '</tbody></table></div>' : '<p class="hint mb-3">Aucune action corrective pour l\'instant.</p>';
    const btn = [];
    if (D.canEdit && !clos) btn.push('<button class="btn" data-a="action">Ajouter une action corrective</button><button class="btn" data-a="edit">Modifier</button>');
    if (D.canEdit && i.statut === 'A_CONTROLER' && i.peutClore) btn.push('<button class="btn btn-primary" data-a="clore">Contrôler et clore</button><button class="btn" data-a="renvoyer">Renvoyer (contrôle non conforme)</button>');
    const m = openModal({ title: i.numero + ' — ' + i.type_lib, wide: true,
      body: '<p class="mb-2"><span class="badge">' + esc(i.statut_lib) + '</span> <span class="badge" style="' + GCOL[i.gravite] + '">' + esc(i.gravite_lib) + '</span> <span class="hint">' + esc(i.site_nom) + ' · ' + esc(dateFr(i.date)) + ' · ' + esc(i.categorie) + (i.client_nom ? ' · client : ' + esc(i.client_nom) : '') + '</span></p>' +
        '<p class="mb-1 text-sm"><b>Problème :</b> ' + esc(i.description) + '</p><p class="mb-3 text-sm"><b>Cause :</b> ' + (i.cause ? esc(i.cause) : '<span class="hint">à identifier</span>') + ' <span class="hint"> · déclaré par ' + esc(i.declare_nom) + ' (' + esc(i.declare_poste) + ')</span></p>' +
        (i.motif_renvoi ? '<p class="mb-3 text-sm" style="color:var(--danger)"><b>Contrôle non conforme :</b> ' + esc(i.motif_renvoi) + '</p>' : '') + acts +
        (clos ? '<p class="text-sm"><b>Contrôle :</b> ' + esc(i.controle_note) + ' <span class="hint">— clos le ' + esc(dateFr(i.date_cloture)) + ' par ' + esc(i.clos_par_nom) + '</span></p>' : ''),
      footer: btn.join('') + printBtn('ic-pdf') + '<button class="btn" data-no>Fermer</button>' });
    m.querySelector('[data-no]').onclick = closeModal;
    onPrint(m, 'ic-pdf', function () {
      return { titre: i.type_lib + ' — fiche de suivi', numero: i.numero, fichier: i.numero, date: i.date, statut: i.statut_lib, meta: [['Site', i.site_nom], ['Catégorie', i.categorie], ['Gravité', i.gravite_lib]].concat(i.client_nom ? [['Client', i.client_nom]] : [], [['Problème', i.description], ['Cause', i.cause || 'À identifier']]),
        cols: [{ h: 'Action corrective' }, { h: 'Responsable' }, { h: 'Échéance' }, { h: 'État' }, { h: 'Résultat' }], rows: i.actions.map(function (a) { return [a.action, a.responsable, dateFr(a.echeance), a.statut === 'FAITE' ? 'Faite le ' + dateFr(a.date_faite) : (a.retard ? 'En retard' : 'À faire'), a.resultat || '']; }),
        notes: i.controle_note ? 'Contrôle : ' + i.controle_note : '', signatures: [{ label: 'Déclarant — nom, poste et signature', nom: i.declare_nom, poste: i.declare_poste, sceau: sceauTxt(D.sceaux, 'incident', i.inc_id, 'declarant') }, { label: 'Contrôle — nom, poste et signature', nom: i.clos_par_nom, poste: '' }] };
    });
    m.querySelectorAll('[data-f]').forEach(function (b) { b.onclick = async function () { const t = await saisie('Action faite', 'Résultat obtenu (facultatif)', '', true); if (t === null) return; uiGuard(b, async function () { const r = await api('incidents.actionFaite', { action_id: b.dataset.f, resultat: t }); closeModal(); toast(r.a_controler ? 'Toutes les actions sont faites : l\'incident est à contrôler.' : 'Action mise à jour.'); await load(); }); }; });
    const A = function (a, fn) { const b = m.querySelector('[data-a="' + a + '"]'); if (b) b.onclick = function (ev) { uiGuard(ev.target, fn); }; };
    A('edit', async function () { closeModal(); await form(i); });
    A('action', async function () { closeModal(); actionForm(i); });
    A('clore', async function () { const t = await saisie('Contrôle et clôture', 'Résultat du contrôle (actions efficaces ?)', '', false); if (t === null) return; await api('incidents.controler', { inc_id: id, accepte: true, note: t }); closeModal(); toast('Incident clos.'); await load(); });
    A('renvoyer', async function () { const t = await saisie('Contrôle non conforme', 'Motif : que faut-il refaire ?', '', false); if (t === null) return; await api('incidents.controler', { inc_id: id, accepte: false, note: t }); closeModal(); toast('Incident renvoyé : nouvelle action à prévoir.'); await load(); });
  }

  function actionForm(i) {
    const m = openModal({ title: 'Action corrective — ' + i.numero, body: '<div class="grid gap-3 py-2"><div><label class="label" for="ac-cause">Cause identifiée</label><input class="input" id="ac-cause" value="' + esc(i.cause) + '" placeholder="Ex. stock minimum mal défini"></div>' +
        uiFld('Action corrective', 'ac-act', '', { ph: 'Ex. réviser le seuil de stock minimum' }) + '<div class="grid grid-cols-2 gap-3">' + uiFld('Responsable', 'ac-resp', '', { ph: 'Ex. Magasinier' }) + uiFld('Échéance', 'ac-ech', '', { type: 'date' }) + '</div></div>',
      footer: '<button class="btn" data-no>Annuler</button><button class="btn btn-primary" id="ac-ok">Enregistrer l\'action</button>' });
    m.querySelector('[data-no]').onclick = closeModal;
    $i('ac-ok').onclick = function (ev) { uiGuard(ev.target, async function () { await api('incidents.addAction', { inc_id: i.inc_id, cause: $i('ac-cause').value, action: $i('ac-act').value, responsable: $i('ac-resp').value, echeance: $i('ac-ech').value }); closeModal(); toast('Action enregistrée.'); await load(); }); };
  }

  function saisie(titre, label, val, facultatif) {
    return new Promise(function (resolve) {
      const m = openModal({ title: titre, body: '<div class="py-2"><label class="label" for="sx-v">' + esc(label) + '</label><textarea class="input" id="sx-v" rows="3">' + esc(val) + '</textarea></div>', footer: '<button class="btn" data-no>Annuler</button><button class="btn btn-primary" id="sx-ok">Confirmer</button>' });
      m.querySelector('[data-no]').onclick = function () { closeModal(); resolve(null); }; m.querySelector('[data-close]').onclick = function () { closeModal(); resolve(null); };
      m.querySelector('#sx-ok').onclick = function () { const v = m.querySelector('#sx-v').value; if (!v.trim() && !facultatif) return toast('Renseignez cette information.', 'error'); closeModal(); resolve(v); };
    });
  }
})();
</script>
