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

<script src="assets/js/Incidents_UI.1.js?v=2026.12.22.6"></script>
