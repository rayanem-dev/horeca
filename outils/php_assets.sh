#!/bin/bash
# Génère php_port/assets/tailwind.css (Tailwind compilé, remplace le CDN) et php_port/assets/fonts.css + polices (auto-hébergées) : la CSP de jawladev.com n'autorise que l'origine du site.
# Usage : bash outils/php_assets.sh   (nécessite npm ; installe tailwindcss 3.4.17 et @fontsource dans /tmp/tw)
set -e
ROOT="$(cd "$(dirname "$0")/.." && pwd)"; A="$ROOT/php_port/assets"; mkdir -p "$A/fonts" /tmp/tw
cd /tmp/tw && [ -d node_modules/tailwindcss ] || npm i tailwindcss@3.4.17 @fontsource/figtree @fontsource/bricolage-grotesque @fontsource/noto-sans-arabic >/dev/null 2>&1
cat > /tmp/tw/tailwind.config.js <<C
module.exports = { content: ['$ROOT/*_UI.html', '$ROOT/*.gs'], corePlugins: {}, theme: { extend: {} } };
C
printf '@tailwind base;\n@tailwind components;\n@tailwind utilities;\n' > /tmp/tw/in.css
node_modules/.bin/tailwindcss -c /tmp/tw/tailwind.config.js -i /tmp/tw/in.css -o "$A/tailwind.css" --minify 2>&1 | tail -1
F=node_modules/@fontsource; : > "$A/fonts.css"
ff() { # famille fichier-source poids sous-ensemble
  cp "$F/$2/files/$2-$4-$3-normal.woff2" "$A/fonts/"
  echo "@font-face{font-family:'$1';font-style:normal;font-weight:$3;font-display:swap;src:url(fonts/$2-$4-$3-normal.woff2) format('woff2')}" >> "$A/fonts.css"; }
for w in 400 500 600; do ff Figtree figtree $w latin; done
for w in 500 700; do ff 'Bricolage Grotesque' bricolage-grotesque $w latin; done
for w in 400 500 700; do ff 'Noto Sans Arabic' noto-sans-arabic $w arabic; done
ls -la "$A/tailwind.css" "$A/fonts.css"
