<?php http_response_code(404); exit; ?>
<div id="ai-root" data-notranslate>
  <div class="mb-5"><h1 class="display text-2xl">Aide et manuel</h1>
    <p class="hint">Mode d'emploi de l'application, chapitre par chapitre. Le manuel illustré (avec captures d'écran, PDF) est fourni par le Gérant.</p></div>
  <div class="panel p-4 mb-4 flex flex-wrap items-end gap-3">
    <div class="flex-1" style="min-width:14rem"><label class="label" for="ai-q">Rechercher</label><input class="input" id="ai-q" placeholder="Ex. caisse, signature, inventaire, incident…"></div>
    <label class="flex items-center gap-2 text-sm"><input type="checkbox" id="ai-role" checked> Seulement ce qui concerne mon rôle</label>
  </div>
  <div id="ai-list"></div>
  <div class="panel p-4 mt-4"><h2 class="display text-lg mb-2">Les rôles</h2><table class="tbl"><tbody id="ai-roles"></tbody></table></div>
  <div class="panel p-4 mt-4" id="aide-faq"><h2 class="display text-lg mb-2">Questions fréquentes</h2><div id="ai-faq"></div></div>
  <div class="panel p-4 mt-4" id="aide-glossaire"><h2 class="display text-lg mb-2">Glossaire</h2><table class="tbl"><tbody id="ai-glo"></tbody></table></div>
</div>
<script src="assets/js/Aide_UI.1.js?v=2026.12.23.1"></script>
