<?php http_response_code(404); exit; ?>
<div id="fin-root">
  <div class="flex flex-wrap items-end justify-between gap-3 mb-5">
    <div>
      <h1 class="display text-2xl">Finances et paiements</h1>
      <p class="hint" id="fin-sub"></p>
    </div>
    <button class="btn" id="fin-xl">Exporter Excel</button>
  </div>
  <div id="fin-tabs" role="tablist" class="flex flex-wrap border-b mb-5" style="border-color:var(--line)"></div>
  <div id="fin-panel"></div>
</div>

<script src="assets/js/Paiements_UI.1.js?v=2026.12.12.2"></script>
