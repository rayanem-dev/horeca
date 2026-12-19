<?php http_response_code(404); exit; ?>
<div id="pt-root">
  <div class="flex flex-wrap items-end justify-between gap-3 mb-5">
    <div><h1 class="display text-2xl">Pertes et gaspillage</h1>
      <p class="hint">Déclarez ce qui est jeté ou perdu (périmé, retours assiettes, erreur de préparation…) ou un plat préparé non servi, avec son motif. Un produit perdu fait baisser le stock du site et son coût entre dans le PRJ ; un plat non servi est chiffré à la portion selon sa recette (ses denrées sont déjà comptées dans le PRJ).</p></div>
    <div class="flex gap-2"><span id="pt-pdf-box"></span><button class="btn btn-primary hidden" id="pt-new">Déclarer une perte</button></div>
  </div>
  <div class="panel p-4 mb-4 flex flex-wrap items-end gap-3" id="pt-filtres"></div>
  <div id="pt-kpi" class="grid sm:grid-cols-3 gap-4 mb-4"></div>
  <div id="pt-body"></div>
</div>

<script src="assets/js/Pertes_UI.1.js?v=2026.12.19.3"></script>
