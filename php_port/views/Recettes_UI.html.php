<?php http_response_code(404); exit; ?>
<div id="rc-root">
  <div class="mb-5 flex flex-wrap items-end justify-between gap-3">
    <div><h1 class="display text-2xl">Recettes</h1><p class="hint">Fiches techniques des plats : ingrédients et quantités pour une base de personnes (100 par défaut, modifiable). Elles servent à calculer les sorties de stock des menus et le coût par personne.</p></div>
    <button class="btn btn-primary hidden" id="rc-new">Nouveau plat</button>
  </div>
  <div class="panel p-3 mb-4 flex flex-wrap gap-3 items-end">
    <div><label class="label" for="rc-q">Rechercher</label><input class="input" id="rc-q" placeholder="Nom du plat"></div>
    <div><label class="label" for="rc-cat">Catégorie</label><select class="input" id="rc-cat"></select></div>
    <label class="flex items-center gap-2 mb-2"><input type="checkbox" id="rc-inactifs"> <span class="text-sm">Afficher les plats désactivés</span></label>
  </div>
  <div id="rc-list"></div>
</div>

<script src="assets/js/Recettes_UI.1.js?v=2026.12.19.2"></script>
