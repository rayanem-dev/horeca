<?php http_response_code(404); exit; ?>
<div id="mg-root">
  <div class="flex flex-wrap items-end justify-between gap-3 mb-5">
    <div>
      <h1 class="display text-2xl" id="mg-title">Stock du Magasin Central</h1>
      <p class="hint" id="mg-hint">Quantités disponibles au Magasin Central, avec leur seuil d'alerte. Pour expédier vers un site, utilisez <b>Traitement des commandes</b> une fois la commande validée.</p>
    </div>
    <div class="flex flex-wrap gap-2" id="mg-actions"></div>
  </div>
  <div class="flex gap-2 mb-4" id="mg-tabs" style="display:none"></div>
  <div id="mg-panel"></div>
</div>

<script src="assets/js/Magasin_UI.1.js?v=2026.12.24.1"></script>
