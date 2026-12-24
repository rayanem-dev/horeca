<?php http_response_code(404); exit; ?>
<div id="pj-root">
  <div class="mb-5"><h1 class="display text-2xl">Jauge PRJ</h1><p class="hint">Prix de revient journalier du jour, comparé à l'objectif du site. Indicateur en direct — l'attachement mensuel fait foi.</p></div>
  <div class="panel p-4 mb-5 flex flex-wrap items-end gap-3">
    <div id="pj-site-box" class="hidden"><label class="label" for="pj-site">Site</label><select class="input" id="pj-site"></select></div>
    <div><label class="label" for="pj-date">Date</label><input class="input" id="pj-date" type="date"></div>
  </div>
  <div id="pj-body"></div>
</div>

<script src="assets/js/PRJ_UI.1.js?v=2026.12.24.1"></script>
