<?php http_response_code(404); exit; ?>
<div id="cmd-root">
  <div class="flex flex-wrap items-center justify-between gap-3 mb-5">
    <div><h1 class="display text-2xl" id="cmd-title"></h1><p class="hint" id="cmd-sub"></p></div>
    <div class="flex flex-wrap gap-2"><button class="btn hidden" id="cmd-fiche" title="Formulaire papier Inventaire / Commande, prérempli avec le stock du site">Fiche inventaire / commande (PDF)</button>
      <button class="btn hidden" id="cmd-auto" title="Calcule ce qu'il faut commander (stock épuisé, menus à venir, consommation) et envoie la commande">Générer la commande depuis le stock</button>
      <button class="btn btn-primary hidden" id="cmd-new">Nouvelle commande</button></div>
  </div>
  <div id="cmd-tabs" role="tablist" class="hidden flex flex-wrap border-b mb-5" style="border-color:var(--line)"></div>
  <div id="cmd-panel"></div>
</div>

<script src="assets/js/Commandes_UI.1.js?v=2026.12.22.7"></script>
