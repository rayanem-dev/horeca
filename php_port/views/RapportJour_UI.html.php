<?php http_response_code(404); exit; ?>
<div id="rj-root">
  <div class="flex flex-wrap items-end justify-between gap-3 mb-5">
    <div><h1 class="display text-2xl">Rapport quotidien</h1>
      <p class="hint">Chaque base transmet chaque jour son rapport à la Direction. Les chiffres viennent de l'application ; ajoutez le personnel absent, un commentaire et les actions correctives, puis transmettez.</p></div>
    <span id="rj-pdf-box"></span>
  </div>
  <div class="panel p-4 mb-4 flex flex-wrap items-end gap-3" id="rj-filtres"></div>
  <div id="rj-suivi"></div>
  <div id="rj-body"></div>
</div>

<script src="assets/js/RapportJour_UI.1.js?v=2026.12.19.2"></script>
