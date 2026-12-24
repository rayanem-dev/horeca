<?php http_response_code(404); exit; ?>
<div id="iv-root">
  <div class="flex flex-wrap items-center justify-between gap-3 mb-5">
    <div><h1 class="display text-2xl" id="iv-title"></h1><p class="hint" id="iv-sub"></p></div>
    <button class="btn btn-primary hidden" id="iv-new">Nouvel inventaire</button>
  </div>
  <div id="iv-tabs" role="tablist" class="hidden flex flex-wrap border-b mb-5" style="border-color:var(--line)"></div>
  <div id="iv-panel"></div>
</div>

<script src="assets/js/Inventaires_UI.1.js?v=2026.12.24.1"></script>
