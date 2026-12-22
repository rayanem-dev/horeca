<?php http_response_code(404); exit; ?>
<div id="cat-root">
  <div class="flex flex-wrap items-end justify-between gap-3 mb-5">
    <div>
      <h1 class="display text-2xl">Catalogue produits</h1>
      <p class="hint">Référentiel commun à tous les sites : familles, unités, conditionnements, grammages et noms en arabe.</p>
    </div>
    <div class="flex flex-wrap gap-2">
      <button class="btn" id="cat-pdf">Exporter PDF</button>
      <button class="btn hidden" id="cat-xl">Exporter Excel</button>
      <button class="btn hidden" id="cat-imp">Importer Excel</button>
      <button class="btn btn-primary hidden" id="cat-new">Nouveau produit</button>
    </div>
  </div>
  <div class="panel p-4 mb-4 grid md:grid-cols-4 gap-3 items-end">
    <div class="md:col-span-2"><label class="label" for="cat-q">Rechercher</label><input class="input" id="cat-q" placeholder="Code ou désignation"></div>
    <div><label class="label" for="cat-f">Famille</label><select class="input" id="cat-f"></select></div>
    <div class="pb-2"><label class="flex items-center gap-2"><input type="checkbox" id="cat-off"> <span>Afficher les inactifs</span></label></div>
  </div>
  <div class="panel overflow-x-auto"><table class="tbl"><thead id="cat-head"></thead><tbody id="cat-body"></tbody></table></div>
  <p class="hint mt-2" id="cat-count"></p>
</div>

<script src="assets/js/Catalogue_UI.1.js?v=2026.12.22.7"></script>
