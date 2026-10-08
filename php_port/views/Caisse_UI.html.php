<?php http_response_code(404); exit; ?>
<div id="cs-root">
  <div class="mb-5"><h1 class="display text-2xl">Caisse du site</h1>
    <p class="hint">Chaque site a sa caisse, indépendante des autres. Le responsable de base demande une alimentation, la Cellule Opération la valide, le DAF la verse ; les achats locaux payés par la caisse entrent en stock au prix payé (leur coût est repris dans le PRJ à la consommation) ; le site justifie et clôture.</p></div>
  <div id="cs-tabs" role="tablist" class="flex flex-wrap border-b mb-4" style="border-color:var(--line)"></div>
  <div id="cs-body"></div>
  <datalist id="dl-cs-prod"></datalist><datalist id="dl-cs-four"></datalist>
</div>

<script>
(function () {
  let D = null, vue = 'demandes', fSite = '', fStat = '';
  const $c = function (id) { return document.getElementById(id); };
  const STAT_CLS = { DEMANDEE: '', VALIDEE: '', ALIMENTEE: '', A_CLOTURER: '', CLOTUREE: '', REJETEE: 'badge-off' };

  window.moduleInit = async function () { await load(); };
  async function load() { D = await api('caisse.bootstrap'); render(); }

  function render() {
    const T = [['demandes', 'Demandes d\'alimentation'], ['depenses', 'Dépenses (achats locaux)'], ['suivi', 'Suivi par site']];
    $c('cs-tabs').innerHTML = T.map(function (t) { return '<button class="tab" role="tab" data-v="' + t[0] + '" aria-selected="' + (vue === t[0]) + '">' + t[1] + '</button>'; }).join('');
    document.querySelectorAll('#cs-tabs [data-v]').forEach(function (b) { b.onclick = function () { vue = b.dataset.v; render(); }; });
    $c('dl-cs-prod').innerHTML = D.produits.map(function (x) { return '<option value="' + esc(x.code + ' - ' + x.designation) + '">'; }).join('');
    $c('dl-cs-four').innerHTML = D.fournisseurs.map(function (x) { return '<option value="' + esc(x.nom) + '">'; }).join('');
    (vue === 'demandes' ? vDemandes : vue === 'depenses' ? vDepenses : vSuivi)();
  }

  const siteSel = function () {
    return D.sites.length > 1 ? '<div><label class="label" for="cs-fs">Site</label><select class="input" id="cs-fs"><option value="">Tous les sites</option>' + D.sites.map(function (x) { return '<option value="' + esc(x.site_id) + '"' + (x.site_id === fSite ? ' selected' : '') + '>' + esc(x.nom) + '</option>'; }).join('') + '</select></div>' : '';
  };
  const wireSite = function () { const e = $c('cs-fs'); if (e) e.onchange = function () { fSite = e.value; render(); }; };
  const nom = function (id) { const s = D.sites.find(function (x) { return x.site_id === id; }); return s ? s.nom : id; };

  // ───────────── Demandes ─────────────
  function vDemandes() {
    const L = D.demandes.filter(function (d) { return (!fSite || d.site_id === fSite) && (!fStat || d.statut === fStat); });
    const pend = D.demandes.filter(function (d) { return (D.canValidate && d.statut === 'DEMANDEE') || (D.canPay && d.statut === 'VALIDEE') || (D.canValidate && d.statut === 'A_CLOTURER'); }).length;
    $c('cs-body').innerHTML = '<div class="panel p-4 mb-4 flex flex-wrap items-end gap-3">' + siteSel() +
      '<div><label class="label" for="cs-st">Statut</label><select class="input" id="cs-st"><option value="">Tous</option>' + Object.keys(D.statuts).map(function (k) { return '<option value="' + k + '"' + (k === fStat ? ' selected' : '') + '>' + esc(D.statuts[k]) + '</option>'; }).join('') + '</select></div>' +
      '<div class="ml-auto flex items-center gap-2">' + (pend ? '<span class="badge">' + pend + ' à traiter par moi</span>' : '') + (D.canEdit ? '<button class="btn btn-primary" id="cs-new">Nouvelle demande d\'alimentation</button>' : '') + '</div></div>' +
      (L.length ? '<div class="panel overflow-x-auto"><table class="tbl"><thead><tr><th>N°</th><th>Date</th><th>Site</th><th>Statut</th><th class="text-right">Demandé</th><th class="text-right">Versé</th><th class="text-right">Dépensé</th><th class="text-right">Reste</th><th></th></tr></thead><tbody>' +
        L.map(function (d) {
          return '<tr><td class="whitespace-nowrap font-semibold">' + esc(d.numero) + '</td><td>' + esc(dateFr(d.date)) + '</td><td>' + esc(d.site_nom) + '</td><td><span class="badge ' + STAT_CLS[d.statut] + '">' + esc(d.statut_lib) + '</span></td>' +
            '<td class="text-right">' + money(d.montant_demande) + '</td><td class="text-right">' + (d.montant_verse ? money(d.montant_verse) : '—') + '</td><td class="text-right">' + (d.depense ? money(d.depense) : '—') + '</td><td class="text-right">' + (d.statut === 'ALIMENTEE' || d.statut === 'A_CLOTURER' ? money(d.reste) : '—') + '</td>' +
            '<td class="text-right whitespace-nowrap"><button class="btn btn-sm" data-open="' + esc(d.caisse_id) + '">Ouvrir</button></td></tr>';
        }).join('') + '</tbody></table></div>' : '<div class="panel p-8 text-center hint">Aucune demande d\'alimentation de caisse.</div>');
    wireSite(); $c('cs-st').onchange = function (e) { fStat = e.target.value; render(); };
    if ($c('cs-new')) $c('cs-new').onclick = nouvelle;
    document.querySelectorAll('[data-open]').forEach(function (b) { b.onclick = function () { detail(b.dataset.open); }; });
  }

  async function signataires(siteId) { try { return await api('signataires.liste', { site_id: siteId }); } catch (e) { return D.signataires; } }

  async function nouvelle() {
    const sid = fSite || D.sites[0].site_id, sg = await signataires(sid);
    const m = openModal({ title: 'Demande d\'alimentation de caisse',
      body: '<div class="grid gap-3 py-2">' + (D.sites.length > 1 ? uiSel('Site', 'cn-site', D.sites.map(function (x) { return [x.site_id, x.nom]; }), sid) : '') +
        uiFld('Montant demandé', 'cn-mt', '', { type: 'number', hint: 'Somme nécessaire pour les achats locaux à venir (marché, dépannage…).' }) + uiFld('Motif / achats prévus', 'cn-motif', '', { ph: 'Ex. légumes frais et pain pour la semaine' }) +
        '<div id="cn-sig">' + sigBlock('cn-dem', 'Demandeur (responsable de base, intendant…)', sg, null, true) + '</div></div>',
      footer: '<button class="btn" data-no>Annuler</button><button class="btn btn-primary" id="cn-ok">Envoyer la demande</button>' });
    sigWire(m, 'cn-dem', sg);
    if ($c('cn-site')) $c('cn-site').onchange = async function (e) { const l = await signataires(e.target.value); m.querySelector('#cn-sig').innerHTML = sigBlock('cn-dem', 'Demandeur (responsable de base, intendant…)', l, null, true); sigWire(m, 'cn-dem', l); };
    m.querySelector('[data-no]').onclick = closeModal;
    m.querySelector('#cn-ok').onclick = function (ev) {
      uiGuard(ev.target, async function () {
        const g = sigRead(m, 'cn-dem');
        await api('caisse.demander', { site_id: $c('cn-site') ? $c('cn-site').value : sid, montant: $c('cn-mt').value, motif: $c('cn-motif').value, demandeur_nom: g.nom, demandeur_poste: g.poste, esign_pw: g.pw });
        closeModal(); toast('Demande envoyée à la Cellule Opération.'); await load();
      });
    };
  }

  // Fiche d'une demande : chronologie, dépenses liées, actions selon le rôle, PDF
  function detail(id) {
    const d = D.demandes.find(function (x) { return x.caisse_id === id; }), deps = D.depenses.filter(function (x) { return x.caisse_id === id; });
    const line = function (ok, txt) { return '<li style="color:' + (ok ? 'var(--ink)' : 'var(--muted)') + '">' + (ok ? '✔ ' : '○ ') + txt + '</li>'; };
    const steps = '<ul class="text-sm mb-3" style="list-style:none;padding:0">' +
      line(true, 'Demandée le ' + esc(dateFr(d.date)) + ' par <b>' + esc(d.demandeur_nom) + '</b> (' + esc(d.demandeur_poste) + ') : ' + money(d.montant_demande)) +
      (d.statut === 'REJETEE' ? line(true, 'Rejetée par ' + esc(d.valide_par_nom) + ' : ' + esc(d.motif_rejet)) :
        line(!!d.date_validation, d.date_validation ? 'Validée le ' + esc(dateFr(d.date_validation)) + ' par <b>' + esc(d.valide_par_nom) + '</b> : ' + money(d.montant_valide) : 'Validation de la Cellule Opération') +
        line(!!d.date_versement, d.date_versement ? 'Versée le ' + esc(dateFr(d.date_versement)) + ' par <b>' + esc(d.verse_par_nom) + '</b> (' + esc(d.mode_versement) + (d.num_piece ? ', pièce ' + esc(d.num_piece) : '') + ') : ' + money(d.montant_verse) + ' — reçue par <b>' + esc(d.recu_nom) + '</b> (' + esc(d.recu_poste) + ')' : 'Versement du DAF') +
        line(d.depense > 0, 'Dépensé : ' + money(d.depense) + (d.statut === 'ALIMENTEE' ? ' — reste en caisse ' + money(d.reste) : '')) +
        line(['A_CLOTURER', 'CLOTUREE'].indexOf(d.statut) >= 0, d.statut === 'CLOTUREE' ? 'Clôturée le ' + esc(dateFr(d.date_cloture)) + ' par <b>' + esc(d.cloture_par_nom) + '</b>, reliquat rendu : ' + money(d.reliquat_restitue) : d.statut === 'A_CLOTURER' ? 'Clôture demandée le ' + esc(dateFr(d.date_demande_cloture)) + (d.justification ? ' : « ' + esc(d.justification) + ' »' : '') : 'Clôture')) + '</ul>';
    const dt = deps.length ? '<div class="panel overflow-x-auto mb-3"><table class="tbl"><thead><tr><th>Date</th><th>Fournisseur</th><th>Pièce</th><th>Achats</th><th class="text-right">Montant</th></tr></thead><tbody>' +
      deps.map(function (x) { return '<tr' + (x.statut === 'ANNULE' ? ' style="color:var(--muted);text-decoration:line-through"' : '') + '><td>' + esc(dateFr(x.date)) + '</td><td>' + esc(x.fournisseur_nom) + '</td><td>' + esc(x.num_piece) + '</td><td>' + esc(x.lignes) + '</td><td class="text-right">' + money(x.total) + '</td></tr>'; }).join('') + '</tbody></table></div>' : '<p class="hint mb-3">Aucune dépense.</p>';
    const btn = [];
    if (D.canValidate && d.statut === 'DEMANDEE') btn.push('<button class="btn btn-primary" data-a="valider">Valider</button><button class="btn btn-danger" data-a="rejeter">Rejeter</button>');
    if (D.canPay && d.statut === 'VALIDEE') btn.push('<button class="btn btn-primary" data-a="verser">Verser la caisse</button><button class="btn btn-danger" data-a="rejeter">Rejeter</button>');
    if (D.canEdit && d.statut === 'ALIMENTEE') btn.push('<button class="btn" data-a="depense">Saisir une dépense</button><button class="btn" data-a="cloture">Demander la clôture</button>');
    if (D.canValidate && d.statut === 'A_CLOTURER') btn.push('<button class="btn btn-primary" data-a="valcloture">Valider la clôture</button><button class="btn" data-a="rouvrir">Renvoyer au site</button>');
    if (d.peut_confirmer) btn.push('<button class="btn btn-primary" data-a="confirmer">Confirmer la réception des fonds</button>');
    const m = openModal({ title: 'Demande ' + d.numero + ' — ' + d.site_nom, wide: true, body: '<p class="mb-2"><span class="badge ' + STAT_CLS[d.statut] + '">' + esc(d.statut_lib) + '</span> &nbsp; <span class="hint">Motif : ' + esc(d.motif) + '</span></p>' + steps + '<h3 class="display text-base mb-2">Dépenses liées</h3>' + dt,
      footer: btn.join('') + printBtn('cs-pdf') + '<button class="btn" data-no>Fermer</button>' });
    m.querySelector('[data-no]').onclick = closeModal;
    onPrint(m, 'cs-pdf', function () { return pdfDemande(d, deps); });
    const A = function (a, fn) { const b = m.querySelector('[data-a="' + a + '"]'); if (b) b.onclick = function (ev) { uiGuard(ev.target, fn); }; };
    A('valider', async function () {
      const mt = await saisie('Valider la demande', 'Montant validé (peut être inférieur au montant demandé)', d.montant_demande, 'number');
      if (mt === null) return; await api('caisse.valider', { caisse_id: id, montant: mt }); closeModal(); toast('Demande validée : le DAF peut verser.'); await load();
    });
    A('rejeter', async function () { const t = await saisie('Rejeter la demande', 'Motif du rejet', '', 'text'); if (t === null) return; await api('caisse.rejeter', { caisse_id: id, motif: t }); closeModal(); toast('Demande rejetée.'); await load(); });
    A('verser', function () { closeModal(); verser(d); });
    A('confirmer', async function () { const pw = await saisie('Confirmer la réception des fonds', 'Mot de passe de votre compte (signature électronique)', '', 'password'); if (pw === null) return; await api('caisse.confirmerReception', { caisse_id: id, esign_pw: pw }); closeModal(); toast('Réception confirmée et signée.'); await load(); });
    A('depense', function () { closeModal(); depense(d.caisse_id); });
    A('cloture', async function () {
      const t = await saisie('Demander la clôture', 'Justification (reliquat rendu à la Cellule Opération : ' + money(d.reste) + ')', '', 'text', true);
      if (t === null) return; await api('caisse.demanderCloture', { caisse_id: id, justification: t }); closeModal(); toast('Clôture demandée.'); await load();
    });
    A('valcloture', async function () { if (!(await ask('Valider la clôture ? Le reliquat de ' + money(d.reste) + ' est constaté rendu.', 'Valider'))) return; await api('caisse.validerCloture', { caisse_id: id }); closeModal(); toast('Caisse clôturée.'); await load(); });
    A('rouvrir', async function () { await api('caisse.rouvrirCloture', { caisse_id: id }); closeModal(); toast('Clôture renvoyée au site.'); await load(); });
  }

  // Petite saisie modale : renvoie la valeur, ou null si annulé
  function saisie(titre, label, val, type, facultatif) {
    return new Promise(function (resolve) {
      const m = openModal({ title: titre, body: '<div class="py-2">' + uiFld(label, 'sx-v', val, { type: type }) + '</div>', footer: '<button class="btn" data-no>Annuler</button><button class="btn btn-primary" id="sx-ok">Confirmer</button>' });
      m.querySelector('[data-no]').onclick = function () { closeModal(); resolve(null); }; m.querySelector('[data-close]').onclick = function () { closeModal(); resolve(null); };
      m.querySelector('#sx-ok').onclick = function () { const v = m.querySelector('#sx-v').value; if (!v && !facultatif) return toast('Renseignez cette information.', 'error'); closeModal(); resolve(v); };
    });
  }

  async function verser(d) {
    const sg = await signataires(d.site_id);
    const m = openModal({ title: 'Verser la caisse ' + d.numero,
      body: '<div class="grid gap-3 py-2"><p class="hint">Site : <b>' + esc(d.site_nom) + '</b> · validé : ' + money(d.montant_valide) + '</p>' + uiFld('Montant versé', 'vs-mt', d.montant_valide, { type: 'number' }) +
        '<div class="grid grid-cols-2 gap-3">' + uiFld('Date du versement', 'vs-date', todayIso(), { type: 'date' }) + uiSel('Mode', 'vs-mode', D.modes.map(function (x) { return [x, x]; }), 'Espèces') + '</div>' + uiFld('N° de pièce / reçu', 'vs-piece', '') +
        sigBlock('vs-rec', 'Fonds reçus par (site)', sg) + '</div>',
      footer: '<button class="btn" data-no>Annuler</button><button class="btn btn-primary" id="vs-ok">Enregistrer le versement</button>' });
    sigWire(m, 'vs-rec', sg); m.querySelector('[data-no]').onclick = closeModal;
    m.querySelector('#vs-ok').onclick = function (ev) { uiGuard(ev.target, async function () {
      const g = sigRead(m, 'vs-rec');
      await api('caisse.verser', { caisse_id: d.caisse_id, montant: $c('vs-mt').value, date: $c('vs-date').value, mode: $c('vs-mode').value, num_piece: $c('vs-piece').value, recu_nom: g.nom, recu_poste: g.poste });
      closeModal(); toast('Versement enregistré : la caisse du site est alimentée.'); await load();
    }); };
  }

  function pdfDemande(d, deps) {
    return { titre: 'Demande d\'alimentation de caisse', numero: d.numero, fichier: 'CAISSE-' + d.numero, date: d.date, statut: d.statut_lib,
      meta: [['Site', d.site_nom]].concat(clientMeta(d.site_id), [['Montant demandé', money(d.montant_demande)], ['Motif', d.motif]], d.montant_valide !== '' ? [['Montant validé', money(d.montant_valide)]] : [],
        d.montant_verse ? [['Versé', money(d.montant_verse) + ' le ' + dateFr(d.date_versement) + ' (' + d.mode_versement + ')']] : []),
      cols: [{ h: 'Date' }, { h: 'Fournisseur' }, { h: 'Pièce' }, { h: 'Achats' }, { h: 'Montant', r: true }],
      rows: deps.filter(function (x) { return x.statut !== 'ANNULE'; }).map(function (x) { return [dateFr(x.date), x.fournisseur_nom, x.num_piece || '', x.lignes, money(x.total)]; }),
      totaux: d.montant_verse ? [['Total dépensé', money(d.depense)], ['Reste en caisse', money(d.reste)]] : [],
      signatures: [{ label: 'Demandeur — nom, poste et signature', nom: d.demandeur_nom, poste: d.demandeur_poste, sceau: sceauTxt(D.sceaux, 'caisse', d.caisse_id, 'demandeur') }, { label: 'Cellule Opération — validation', nom: d.valide_par_nom, poste: d.valide_par_nom ? 'Cellule Opération' : '', sceau: sceauTxt(D.sceaux, 'caisse', d.caisse_id, 'validation') },
        { label: 'DAF — versement', nom: d.verse_par_nom, poste: d.verse_par_nom ? 'Service financier' : '', sceau: sceauTxt(D.sceaux, 'caisse', d.caisse_id, 'versement') }, { label: 'Fonds reçus par — nom, poste et signature', nom: d.recu_nom, poste: d.recu_poste, sceau: sceauTxt(D.sceaux, 'caisse', d.caisse_id, 'recu') }] };
  }

  // ───────────── Dépenses ─────────────
  function vDepenses() {
    const L = D.depenses.filter(function (x) { return !fSite || x.site_id === fSite; }), ouvertes = D.demandes.filter(function (d) { return d.statut === 'ALIMENTEE'; });
    $c('cs-body').innerHTML = '<div class="panel p-4 mb-4 flex flex-wrap items-end gap-3">' + siteSel() + '<div class="ml-auto">' + (D.canEdit ? '<button class="btn btn-primary" id="cs-dep"' + (ouvertes.length ? '' : ' disabled title="Aucune caisse alimentée"') + '>Nouvelle dépense (achat local)</button>' : '') + '</div></div>' +
      (L.length ? '<div class="panel overflow-x-auto"><table class="tbl"><thead><tr><th>Date</th><th>Site</th><th>Demande</th><th>Fournisseur</th><th>Pièce</th><th>Achats</th><th class="text-right">Montant</th><th></th></tr></thead><tbody>' +
        L.map(function (x) {
          return '<tr' + (x.statut === 'ANNULE' ? ' style="color:var(--muted);text-decoration:line-through"' : '') + '><td>' + esc(dateFr(x.date)) + '</td><td>' + esc(x.site_nom) + '</td><td>' + esc(x.numero_demande) + '</td><td>' + esc(x.fournisseur_nom) + '</td><td>' + esc(x.num_piece) + '</td><td>' + esc(x.lignes) + '</td><td class="text-right">' + money(x.total) + '</td>' +
            '<td class="text-right">' + (D.canCancel && x.statut !== 'ANNULE' ? '<button class="btn btn-sm btn-danger" data-can="' + esc(x.dep_id) + '">Annuler</button>' : x.statut === 'ANNULE' ? '<span class="badge badge-off">Annulée</span>' : '') + '</td></tr>';
        }).join('') + '</tbody></table></div>' : '<div class="panel p-8 text-center hint">Aucune dépense de caisse.</div>');
    wireSite(); if ($c('cs-dep')) $c('cs-dep').onclick = function () { depense(''); };
    document.querySelectorAll('[data-can]').forEach(function (b) { b.onclick = async function () { const t = await saisie('Annuler la dépense', 'Motif de l\'annulation', '', 'text'); if (t === null) return; uiGuard(b, async function () { await api('caisse.annulerDepense', { dep_id: b.dataset.can, motif: t }); toast('Dépense annulée : le stock du site est repris.'); await load(); }); }; });
  }

  function depense(caisseId) {
    const ouvertes = D.demandes.filter(function (d) { return d.statut === 'ALIMENTEE' && (!fSite || d.site_id === fSite || caisseId === d.caisse_id); });
    if (!ouvertes.length) return toast('Aucune caisse alimentée pour ce site.', 'error');
    const cur = caisseId || ouvertes[0].caisse_id;
    const m = openModal({ title: 'Dépense de caisse (achat local)', wide: true,
      body: '<div class="grid gap-3 py-2"><div class="grid sm:grid-cols-2 gap-3">' + uiSel('Caisse alimentée', 'dp-c', ouvertes.map(function (d) { return [d.caisse_id, d.numero + ' — ' + d.site_nom + ' (reste ' + money(d.reste) + ')']; }), cur) + uiFld('Date', 'dp-date', todayIso(), { type: 'date' }) + '</div>' +
        '<div class="grid sm:grid-cols-2 gap-3">' + uiFld('Fournisseur / lieu d\'achat', 'dp-four', '', { list: 'dl-cs-four', ph: 'Ex. Marché de gros, épicerie du village' }) + uiFld('N° de pièce (ticket, facture)', 'dp-piece', '') + '</div>' +
        '<div id="dp-lines"></div><button class="btn btn-sm" id="dp-add" type="button">Ajouter une ligne</button>' +
        '<p class="hint">Chaque produit acheté entre en stock du site au prix payé. Le total ne peut pas dépasser le reste de la caisse : <b id="dp-reste"></b> · Total : <b id="dp-total">0,00</b></p></div>',
      footer: '<button class="btn" data-no>Annuler</button><button class="btn btn-primary" id="dp-ok">Enregistrer la dépense</button>' });
    const addLine = function () {
      const div = document.createElement('div'); div.className = 'grid grid-cols-12 gap-2 mb-2 dp-l';
      div.innerHTML = '<div class="col-span-6"><input class="input" list="dl-cs-prod" placeholder="Produit" data-p></div><div class="col-span-2"><input class="input text-right" type="number" min="0" step="any" placeholder="Qté" data-q></div><div class="col-span-3"><input class="input text-right" type="number" min="0" step="any" placeholder="Prix unitaire" data-u></div><div class="col-span-1"><button class="btn btn-sm" type="button" data-x aria-label="Retirer la ligne">×</button></div>';
      div.querySelector('[data-x]').onclick = function () { div.remove(); tot(); }; div.querySelectorAll('input').forEach(function (i) { i.oninput = tot; });
      $c('dp-lines').appendChild(div);
    };
    const tot = function () {
      let t = 0; m.querySelectorAll('.dp-l').forEach(function (l) { t += (Number(l.querySelector('[data-q]').value) || 0) * (Number(l.querySelector('[data-u]').value) || 0); });
      $c('dp-total').textContent = money(t); const d = D.demandes.find(function (x) { return x.caisse_id === $c('dp-c').value; }); $c('dp-reste').textContent = money(d ? d.reste : 0); $c('dp-total').style.color = d && t > d.reste + 0.005 ? 'var(--danger)' : '';
    };
    addLine(); tot(); $c('dp-add').onclick = addLine; $c('dp-c').onchange = tot; m.querySelector('[data-no]').onclick = closeModal;
    $c('dp-ok').onclick = function (ev) { uiGuard(ev.target, async function () {
      const lignes = Array.prototype.map.call(m.querySelectorAll('.dp-l'), function (l) {
        const v = l.querySelector('[data-p]').value.trim(), pr = D.produits.find(function (x) { return x.code + ' - ' + x.designation === v; });
        if (!v && !l.querySelector('[data-q]').value) return null; if (!pr) throw new Error('Choisissez chaque produit dans la liste proposée.');
        return { produit_id: pr.produit_id, quantite: l.querySelector('[data-q]').value, prix: l.querySelector('[data-u]').value };
      }).filter(Boolean);
      const r = await api('caisse.depenser', { caisse_id: $c('dp-c').value, date: $c('dp-date').value, fournisseur: $c('dp-four').value, num_piece: $c('dp-piece').value, lignes: lignes });
      closeModal(); toast('Dépense enregistrée. Reste en caisse : ' + money(r.reste)); await load();
    }); };
  }

  // ───────────── Suivi par site ─────────────
  function vSuivi() {
    $c('cs-body').innerHTML = '<p class="hint mb-3">Chaque site a sa propre caisse. « Coût caisse dans le PRJ » = achats locaux du mois (denrées et boissons) ÷ homme/jour du mois.</p><div class="grid md:grid-cols-2 gap-4">' + D.soldes.map(function (x) {
      return '<div class="panel p-5"><h3 class="display text-lg mb-3">' + esc(x.nom) + '</h3><table class="tbl"><tbody>' +
        '<tr><td>Versé (demandes alimentées)</td><td class="text-right">' + money(x.verse) + '</td></tr><tr><td>Dépensé</td><td class="text-right">' + money(x.depense) + '</td></tr>' +
        '<tr><td class="font-semibold">Solde en caisse</td><td class="text-right font-semibold" style="color:' + (x.solde < 0 ? 'var(--danger)' : 'var(--ok)') + '">' + money(x.solde) + '</td></tr>' +
        '<tr><td>Demandes en attente</td><td class="text-right">' + x.en_attente + '</td></tr>' +
        '<tr><td>Achats locaux du mois (' + esc(D.mois) + ')</td><td class="text-right">' + money(x.mois_depense) + '</td></tr>' +
        '<tr><td>Coût caisse dans le PRJ du mois</td><td class="text-right">' + (x.prj_caisse == null ? '—' : money(x.prj_caisse) + ' / homme-jour') + '</td></tr></tbody></table></div>';
    }).join('') + '</div>';
  }
})();
</script>
