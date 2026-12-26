#!/bin/bash
# Bascule du code vers https://tamwin.jawladev.com/ (voir docs/BASCULE-TAMWIN.md). À lancer UNIQUEMENT quand le sous-domaine existe.
#   bash outils/bascule_tamwin.sh            → applique
#   bash outils/bascule_tamwin.sh --essai    → montre ce qui changerait, sans rien modifier
set -e
cd "$(dirname "$0")/.."
ANCIEN='horeca.jawladev.com'; NOUVEAU='tamwin.jawladev.com'
FICHIERS="outils/kit_commun.cjs outils/naim_kb.cjs outils/video_en_ligne.cjs outils/php_transpile.cjs android/twa-manifest.json android/README.md android/play/fiche-play.md php_port/tests/csp_check.cjs"
if [ "$1" = "--essai" ]; then
  grep -n "$ANCIEN" $FICHIERS || true
  echo "→ puis activation du bloc de redirection dans php_port/.htaccess"; exit 0
fi
for f in $FICHIERS; do [ -f "$f" ] && sed -i "s#$ANCIEN#$NOUVEAU#g" "$f"; done
# redirection 301 de l'ancienne adresse : décommente le bloc « Bascule vers tamwin »
sed -i '/^#RewriteCond %{HTTP_HOST} \^horeca/s/^#//; /^#RewriteCond %{REQUEST_URI} !\^\/(jawla-admin/s/^#//; /^#RewriteRule \^(\.\*)\$ https:\/\/tamwin/s/^#//' php_port/.htaccess
echo "Adresse remplacée : $ANCIEN → $NOUVEAU ; redirection 301 activée."
echo "À FAIRE ENSUITE : variable GitHub APP_HOST=$NOUVEAU ; régénérer le kit (captures, supports, vidéos) ; pousser ; vérifier ; basculer la clé app avec JawlaDev le même jour."
