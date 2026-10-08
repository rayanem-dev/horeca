<?php http_response_code(404); exit; ?>
<div id="ac-root">
  <div class="flex flex-wrap items-end justify-between gap-3 mb-5">
    <div><h1 class="display text-2xl" id="ac-titre">Tableau de bord</h1><p class="hint" id="ac-sous"></p></div>
    <button class="btn" id="ac-refresh">Actualiser</button>
  </div>
  <div id="ac-body"><div class="panel p-8 text-center hint">Chargement…</div></div>
</div>

<script>
(function () {
  const $z = function (id) { return document.getElementById(id); };
  const TON = { ok: '#2a8f6f', attention: '#b7791f', alerte: '#b4432f', info: '#5b6b78', '': 'var(--ink)' };
  const libelle = function (code) { const m = (APP.ctx.modules || []).find(function (x) { return x.code === code; }); return m ? m.libelle : code; };
  const ouvrable = function (code) { return !!code && (APP.ctx.modules || []).some(function (x) { return x.code === code; }); };
  const nb = function (v) { return typeof v === 'number' ? v.toLocaleString('fr-FR', { maximumFractionDigits: 2 }) : v; };

  window.moduleInit = async function () { $z('ac-refresh').onclick = function (ev) { uiGuard(ev.target, load); }; await load(); };

  async function load() { draw(await api('accueil.summary')); if (window.refreshBadges) refreshBadges(); }

  function draw(D) {
    $z('ac-titre').textContent = 'Bonjour' + (D.prenom ? ' ' + D.prenom : '');
    $z('ac-sous').textContent = D.role_label + (D.sites.length ? ' · ' + (D.sites.length > 3 ? D.sites.length + ' sites' : D.sites.join(', ')) : '') + ' · ' + dateFr(D.date);
    const attente = D.attente.length ? '<div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-3">' + D.attente.map(function (a) {
      return '<button class="panel p-4 text-left flex items-center gap-4" data-go="' + esc(a.module) + '" style="cursor:pointer"><span class="display" style="font-size:2rem;min-width:2.6rem;color:#b7791f">' + esc(a.n) + '</span><span><b>' + esc(libelle(a.module)) + '</b><br><span class="hint">' + esc(a.texte) + '</span></span></button>';
    }).join('') + '</div>' : '<div class="panel p-4 hint">Rien n\'attend votre action pour le moment.</div>';
    const kpis = D.kpis.length ? '<div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-3">' + D.kpis.map(function (k) {
      return '<button class="panel p-4 text-left" ' + (ouvrable(k.module) ? 'data-go="' + esc(k.module) + '" style="cursor:pointer"' : '') + '><div class="hint" style="font-size:.78rem">' + esc(k.label) + '</div><div class="display" style="font-size:1.6rem;color:' + (TON[k.ton] || TON['']) + '">' + esc(nb(k.valeur)) + '</div><div class="hint" style="font-size:.78rem">' + esc(k.detail) + '</div></button>';
    }).join('') + '</div>' : '';
    const alertes = D.alertes.length ? '<ul class="grid gap-2">' + D.alertes.map(function (a) {
      return '<li><button class="text-left w-full" ' + (ouvrable(a.module) ? 'data-go="' + esc(a.module) + '"' : '') + ' style="display:flex;gap:.6rem;align-items:flex-start"><span aria-hidden="true" style="margin-top:.35rem;width:.6rem;height:.6rem;border-radius:50%;flex:0 0 auto;background:' + (TON[a.ton] || TON.info) + '"></span><span>' + esc(a.texte) + '</span></button></li>';
    }).join('') + '</ul>' : '<p class="hint">Aucune alerte.</p>';
    const recents = D.recents.length ? '<ul class="grid gap-2">' + D.recents.map(function (r) {
      return '<li><button class="text-left w-full" ' + (ouvrable(r.module) ? 'data-go="' + esc(r.module) + '"' : '') + ' style="display:flex;gap:.75rem"><span class="hint" style="min-width:5.2rem">' + esc(dateFr(r.date)) + '</span><span>' + esc(r.texte) + '</span></button></li>';
    }).join('') + '</ul>' : '<p class="hint">Aucun mouvement récent.</p>';
    const bases = D.bases.length > 1 || D.central ? '<div class="panel overflow-x-auto"><table class="tbl"><thead><tr><th>Base</th><th class="text-right">Repas servis hier</th>' + (D.showPrj ? '<th class="text-right">PRJ d\'hier</th><th class="text-right">Objectif</th>' : '') + '<th>Rapport d\'hier</th><th class="text-right">Incidents ouverts</th></tr></thead><tbody>' + D.bases.map(function (b) {
      const dep = b.prj != null && b.objectif && b.prj > b.objectif;
      return '<tr><td class="font-semibold">' + esc(b.nom) + '</td><td class="text-right">' + esc(nb(b.repas)) + '</td>' + (D.showPrj ? '<td class="text-right" style="' + (dep ? 'color:#b4432f;font-weight:700' : '') + '">' + (b.prj == null ? '—' : esc(money(b.prj))) + '</td><td class="text-right">' + (b.objectif ? esc(money(b.objectif)) : '—') + '</td>' : '') +
        '<td><span class="badge" style="' + (b.rapport === 'Transmis' ? '' : 'background:#f6e7c8;color:#7a5410') + '">' + esc(b.rapport) + '</span></td><td class="text-right">' + esc(b.incidents) + '</td></tr>';
    }).join('') + '</tbody></table></div>' : '';
    $z('ac-body').innerHTML = '<h2 class="display text-lg mb-2">À traiter</h2>' + attente +
      (kpis ? '<h2 class="display text-lg mt-6 mb-2">Vos chiffres</h2>' + kpis : '') +
      '<div class="grid md:grid-cols-2 gap-4 mt-6"><div class="panel p-4"><h2 class="display text-lg mb-2">Alertes</h2>' + alertes + '</div><div class="panel p-4"><h2 class="display text-lg mb-2">Derniers mouvements</h2>' + recents + '</div></div>' +
      (bases ? '<h2 class="display text-lg mt-6 mb-2">Situation des bases</h2>' + bases : '');
    $z('ac-body').querySelectorAll('[data-go]').forEach(function (b) { b.onclick = function () { openModule(b.dataset.go); }; });
  }
})();
</script>
