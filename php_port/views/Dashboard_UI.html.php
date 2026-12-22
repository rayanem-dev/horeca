<?php http_response_code(404); exit; ?>
<style>
  .db-kpi { display:flex; flex-direction:column; gap:.15rem; padding:1rem; min-width:0; }
  .db-kpi .lbl { font-size:.8rem; color:var(--muted); font-weight:600; }
  .db-kpi .val { font-size:1.45rem; line-height:1.15; overflow-wrap:anywhere; }
  .db-kpi .sub { font-size:.78rem; color:var(--muted); }
  .db-kpi.ok { border-top:3px solid var(--ok); } .db-kpi.warn { border-top:3px solid var(--saffron); } .db-kpi.bad { border-top:3px solid var(--danger); } .db-kpi.neutral { border-top:3px solid var(--line); }
  .db-h { display:flex; align-items:baseline; justify-content:space-between; gap:.75rem; margin:1.6rem 0 .7rem; }
  .db-h h2 { font-size:1.05rem; }
  .db-h span { font-size:.8rem; color:var(--muted); }
  .db-act { display:flex; align-items:center; gap:.75rem; padding:.8rem 1rem; text-align:left; width:100%; min-width:0; }
  button.db-act { cursor:pointer; } button.db-act:hover { background:#f7f8f5; }
  .db-act .n { font-family:'Bricolage Grotesque','Figtree',sans-serif; font-size:1.5rem; min-width:2.2rem; text-align:center; }
  .db-act .t { font-size:.85rem; line-height:1.25; color:var(--ink); } .db-act .t small { display:block; color:var(--muted); font-size:.75rem; }
  .db-act.on .n { color:var(--saffron); } .db-act.crit .n { color:var(--danger); }
  .db-bar { height:.6rem; border-radius:999px; background:#e9ece5; overflow:hidden; }
  .db-bar > i { display:block; height:100%; border-radius:999px; }
  .db-row { display:grid; grid-template-columns:minmax(0,9rem) 1fr auto; align-items:center; gap:.6rem; padding:.3rem 0; font-size:.85rem; }
  .db-row .nm { overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
  .db-legend { display:flex; flex-wrap:wrap; gap:.4rem 1rem; font-size:.78rem; color:var(--muted); margin-top:.6rem; }
  .db-legend b { display:inline-block; width:.7rem; height:.7rem; border-radius:2px; margin-right:.35rem; vertical-align:-1px; }
  .db-gauges { display:grid; grid-template-columns:repeat(auto-fit,minmax(10.5rem,1fr)); gap:1rem; }
  .db-gauge { padding:.9rem .6rem .8rem; text-align:center; min-width:0; }
  .db-gauge svg { width:100%; max-width:9rem; height:auto; }
  .db-gauge .t { font-weight:600; font-size:.85rem; } .db-gauge .s { font-size:.75rem; color:var(--muted); margin-top:.1rem; }
  .db-pill { display:inline-block; font-size:.72rem; font-weight:700; padding:1px 8px; border-radius:999px; }
  .db-pill.ok { background:#e2ecdf; color:#2f4d32; } .db-pill.warn { background:#f7e7c6; color:#7a5410; } .db-pill.bad { background:#f3d9d2; color:#8a2e1c; }
  .db-chart { width:100%; height:auto; display:block; }
  .db-chart text { font-family:'Figtree',system-ui,sans-serif; fill:var(--muted); font-size:9px; }
</style>

<div id="db-root">
  <div class="mb-4 flex flex-wrap items-end justify-between gap-3">
    <div><h1 class="display text-2xl" id="db-hello">Tableau de bord</h1><p class="hint" id="db-date"></p></div>
    <button class="btn btn-sm" id="db-refresh">Actualiser</button>
  </div>
  <div id="db-pilot"><p class="hint py-10 text-center">Chargement de la vue d'ensemble…</p></div>

  <div class="db-h"><h2 class="display">Consommation et PRJ par site</h2><span>Période au choix</span></div>
  <div class="panel p-4 mb-4 flex flex-wrap items-end gap-3">
    <div><label class="label" for="db-start">Du</label><input class="input" id="db-start" type="date"></div>
    <div><label class="label" for="db-end">Au</label><input class="input" id="db-end" type="date"></div>
    <button class="btn btn-sm" id="db-go">Appliquer</button>
  </div>
  <div id="db-body"></div>
</div>

<script src="assets/js/Dashboard_UI.1.js?v=2026.12.22.3"></script>
