/* Pont google.script.run → api.php (la version Google appelait le serveur Apps Script) */
/* Multisite : code de l'entreprise saisi à la connexion (champ #lg-ent) ou fourni par l'adresse (?c=code) */
function entreprise() { var e = document.getElementById('lg-ent'), v = e ? e.value.trim().toLowerCase() : ''; try { if (v) localStorage.setItem('horeca_ent', v); else v = localStorage.getItem('horeca_ent') || ''; } catch (x) {} return v; }
window.google = { script: { run: (function mk(ok, ko) { return new Proxy({}, { get: function (t, k) {
  if (k === 'withSuccessHandler') return function (f) { return mk(f, ko); };
  if (k === 'withFailureHandler') return function (f) { return mk(ok, f); };
  return function () {
    var a = [].slice.call(arguments);
    fetch('api.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ fn: k, args: a, t: k === 'apiLogin' ? entreprise() : undefined }) })
      .then(function (r) { return r.json().then(function (j) { return { s: r.status, j: j }; }); })
      .then(function (x) { if (x.j && x.j.__error) { ko && ko({ message: x.j.__error }); } else { ok && ok(x.j); } })
      .catch(function (e) { ko && ko({ message: 'Erreur réseau' }); });
  };
} }); })() } };
