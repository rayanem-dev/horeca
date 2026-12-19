<?php http_response_code(404); exit; ?>
<div id="rp-root">
  <div class="mb-5"><h1 class="display text-2xl">Rapports</h1>
    <p class="hint">Choisissez un rapport, réglez la période, le site et le client, puis consultez-le à l'écran ou téléchargez-le en PDF (mise en page) ou en Excel (listing). Vous ne voyez que les rapports et les sites auxquels vous avez droit.</p></div>
  <div class="panel p-4 mb-4">
    <div class="grid md:grid-cols-5 gap-3 items-end">
      <div class="md:col-span-2"><label class="label" for="rp-rap">Rapport</label><select class="input" id="rp-rap"></select></div>
      <div><label class="label" for="rp-du">Du</label><input class="input" id="rp-du" type="date"></div>
      <div><label class="label" for="rp-au">Au</label><input class="input" id="rp-au" type="date"></div>
      <div id="rp-box-site"><label class="label" for="rp-site">Site</label><select class="input" id="rp-site"></select></div>
      <div id="rp-box-cli"><label class="label" for="rp-cli">Client</label><select class="input" id="rp-cli"></select></div>
      <div class="md:col-span-5 flex flex-wrap items-center gap-2"><button class="btn btn-primary" id="rp-go">Afficher</button><span class="hint" id="rp-aide"></span>
        <span class="ml-auto flex gap-2"><button class="btn" id="rp-pdf" disabled>Télécharger PDF</button><button class="btn" id="rp-xl" disabled>Télécharger Excel</button></span></div>
    </div>
  </div>
  <div id="rp-out"></div>
  <div class="panel p-4 mt-6"><h3 class="display text-base mb-1">Vérifier une signature électronique</h3><p class="hint mb-2">Saisissez le code imprimé sur un document (ex. 3FA9-01BC-77D2) : l'application confirme qui a signé, en quelle qualité et quand.</p>
    <div class="flex flex-wrap gap-2 items-end"><div><label class="label" for="rp-code">Code de la signature</label><input class="input" id="rp-code" placeholder="XXXX-XXXX-XXXX"></div><button class="btn" id="rp-verif">Vérifier</button></div><p class="mt-2 text-sm" id="rp-verif-res"></p></div>
</div>

<script src="assets/js/Reporting_UI.1.js?v=2026.12.19.2"></script>
