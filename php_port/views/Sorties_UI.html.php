<?php http_response_code(404); exit; ?>
<div id="so-root">
  <div class="mb-5"><h1 class="display text-2xl">Sortie libre</h1><p class="hint">Sorties de stock hors menu (produits d'entretien, eau, dépannage). Pour les repas, utilisez « Menus et bons de sortie » : les quantités se calculent depuis les recettes.</p></div>
  <div class="panel p-4 mb-5 flex flex-wrap items-end gap-3">
    <div id="so-site-box" class="hidden"><label class="label" for="so-site">Site</label><select class="input" id="so-site"></select></div>
    <div><label class="label" for="so-date">Date</label><input class="input" id="so-date" type="date"></div>
  </div>
  <div id="so-form"></div>
  <h2 class="display text-lg mt-8 mb-3">Sorties du jour (menus et sorties libres)</h2>
  <div id="so-list"></div>
</div>

<script src="assets/js/Sorties_UI.1.js?v=2026.12.22.3"></script>
