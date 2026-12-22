<?php http_response_code(404); exit; ?>
<div id="mn-root">
  <div class="mb-5"><h1 class="display text-2xl">Menus et bons de sortie</h1>
    <p class="hint">Choisissez les plats de chaque repas : les quantités à sortir du stock se calculent depuis les recettes et le nombre de personnes. Le chef signe le bon, puis l'intendant valide la sortie.</p></div>
  <div id="mn-tabs" role="tablist" class="flex flex-wrap border-b mb-4" style="border-color:var(--line)"></div>
  <div class="panel p-4 mb-4 flex flex-wrap items-end gap-3" id="mn-filters">
    <div id="mn-site-box" class="hidden"><label class="label" for="mn-site">Site</label><select class="input" id="mn-site"></select></div>
    <div><label class="label" for="mn-date">Date</label><input class="input" id="mn-date" type="date"></div>
    <div class="ml-auto text-sm" id="mn-info"></div>
  </div>
  <div id="mn-body"></div>
  <datalist id="dl-mnprod"></datalist>
</div>

<script src="assets/js/Menus_UI.1.js?v=2026.12.22.3"></script>
