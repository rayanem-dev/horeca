// Produit la réponse de la version Apps Script (harnais local) pour une liste d'actions, afin de la comparer à la version PHP.
const { boot } = require('../../outils/gas_local.cjs'), fs = require('fs');
(async () => {
  const app = await boot({ demo: true, catalogue: false });
  const users = [['admin', 'Admin@2026'], ['demo.dop', 'Demo@2026'], ['demo.rb1', 'Demo@2026'], ['demo.daf', 'Demo@2026'], ['demo.chef1', 'Demo@2026']];
  const names = app.run('Object.keys(ACTIONS_)');
  const re = /(list|liste|summary|bootstrap|get|stock|pilotage|besoins|ecarts|etat|stats|signataires|refs|global|catalogue|jour|semaine|vue|fiche|detail|proposition|aAcheter|suivi|rapport|document|verifier|sante)/i;
  const out = {};
  for (const [u, pw] of users) {
    const r = app.call('apiLogin', u, pw); if (!r.ok) { out[u + '|login'] = r; continue; }
    out[u + '|login'] = { ok: r.ok, menu: r.data.modules.map(m => m.code), user: r.data.user && r.data.user.role };
    const tk = r.data.token;
    for (const n of names) { if (!re.test(n)) continue; out[u + '|' + n] = JSON.parse(JSON.stringify(app.call('apiCall', tk, n, {}))); }
    out[u + '|views'] = {}; for (const m of r.data.modules) out[u + '|view|' + m.code] = (() => { const v = app.call('apiView', tk, m.code); return v.ok ? { ok: true, len: v.data.html.length, can_edit: v.data.can_edit } : v; })();
  }
  const counts = {}; for (const k of Object.keys(app.T)) counts[k] = app.T[k].length;
  fs.writeFileSync('/tmp/parity_node.json', JSON.stringify({ out, counts }));
  console.log('node ok', Object.keys(out).length);
})().catch(e => { console.error(e); process.exit(1); });
