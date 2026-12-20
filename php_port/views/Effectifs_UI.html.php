<?php http_response_code(404); exit; ?>
<div id="ef-root">
  <div class="mb-5"><h1 class="display text-2xl">Effectifs</h1>
    <p class="hint">Prévus : effectif par défaut du site, modifiable chaque jour. Préparés : pré-remplis avec les prévus, ils servent de base aux sorties de stock et à l'attachement du client. Servis et facturés : repris automatiquement de l'attachement signé.</p></div>
  <div class="panel p-4 mb-5 flex flex-wrap items-end gap-3">
    <div id="ef-site-box" class="hidden"><label class="label" for="ef-site">Site</label><select class="input" id="ef-site"></select></div>
    <div><label class="label" for="ef-date">Date</label><input class="input" id="ef-date" type="date"></div>
    <label class="flex items-center gap-2 mb-2"><input type="checkbox" id="ef-all"> <span class="text-sm">Afficher tous les repas</span></label>
  </div>
  <div id="ef-form"></div>
</div>

<script src="assets/js/Effectifs_UI.1.js?v=2026.12.20.2"></script>
