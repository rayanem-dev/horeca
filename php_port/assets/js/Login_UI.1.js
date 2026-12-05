(function () {
  let tmpPw = '';
  const $l = function (id) { return document.getElementById(id); };
  // Nom de l'entreprise et logo (le logo neutre par défaut tant qu'aucun autre n'est téléversé)
  (function () {
    const B = window.BRAND || {}, nom = B.nom || B.produit || '';
    ['lg-logo', 'lg-logo-m'].forEach(function (id) { const im = $l(id); if (B.logo) { im.src = B.logo; im.alt = 'Logo ' + nom; } else im.parentNode.classList.add('hidden'); });
    $l('lg-product').textContent = B.produit || ''; $l('lg-company').textContent = nom; $l('lg-company-m').textContent = nom;
  })();

  // Multisite (version hébergée) : le code de l'entreprise vient de l'adresse (?c=code), du dernier accès ou de la saisie
  if ((window.BRAND || {}).ms) { $l('lg-ent-box').classList.remove('hidden'); var ce = (window.BRAND || {}).c || ''; try { ce = ce || localStorage.getItem('horeca_ent') || ''; } catch (e) {} $l('lg-ent').value = ce; }
  if ((window.BRAND || {}).demo) { $l('lg-demo').classList.remove('hidden'); $l('lg-demo-note').classList.remove('hidden'); }
  $l('lg-demo').addEventListener('click', function () { $l('lg-login').value = 'demo'; $l('lg-pw').value = 'demo'; if ((window.BRAND || {}).ms) $l('lg-ent').value = 'demo'; $l('login-form').requestSubmit ? $l('login-form').requestSubmit() : $l('lg-submit').click(); });

  $l('login-form').addEventListener('submit', async function (ev) {
    ev.preventDefault();
    const err = $l('lg-error'), btn = $l('lg-submit');
    err.textContent = '';
    const login = $l('lg-login').value.trim(), pw = $l('lg-pw').value;
    if (!login || !pw) { err.textContent = 'Saisissez votre identifiant et votre mot de passe.'; return; }
    btn.disabled = true; btn.textContent = 'Connexion…';
    try {
      const r = await run_('apiLogin', login, pw);
      if (!r.ok) { err.textContent = r.error; return; }
      APP.token = r.data.token; saveToken_();
      if (r.data.mustChange) {
        tmpPw = pw;
        $l('login-form').classList.add('hidden'); $l('pw-form').classList.remove('hidden'); $l('pw-new').focus();
      } else { $l('lg-pw').value = ''; enterApp(r.data); }
    } catch (e) { err.textContent = 'Connexion impossible : ' + e.message; }
    finally { btn.disabled = false; btn.textContent = 'Se connecter'; }
  });

  $l('pw-form').addEventListener('submit', async function (ev) {
    ev.preventDefault();
    const err = $l('pw-error'), btn = $l('pw-submit');
    err.textContent = '';
    const a = $l('pw-new').value, b = $l('pw-new2').value;
    if (a !== b) { err.textContent = 'Les deux mots de passe ne sont pas identiques.'; return; }
    btn.disabled = true;
    try {
      const data = await api('auth.changePassword', { old: tmpPw, new: a });
      APP.token = data.token; saveToken_(); tmpPw = '';
      $l('pw-new').value = ''; $l('pw-new2').value = '';
      $l('pw-form').classList.add('hidden'); $l('login-form').classList.remove('hidden'); $l('lg-pw').value = '';
      enterApp(data);
    } catch (e) { err.textContent = e.message; }
    finally { btn.disabled = false; }
  });

  // Rétablit l'écran de connexion (appelé par le noyau)
  window.resetLoginView = function (msg) {
    tmpPw = '';
    $l('pw-form').classList.add('hidden'); $l('login-form').classList.remove('hidden');
    $l('lg-error').textContent = msg || '';
  };
})();
