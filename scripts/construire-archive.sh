#!/usr/bin/env bash
# Fabrique l'archive à déposer sur cPanel : code + dépendances de production + interface compilée.
# Usage : scripts/construire-archive.sh [fichier.zip]
set -euo pipefail
cd "$(dirname "$0")/.."
SORTIE="$(realpath -m "${1:-plan-marketing-cpanel.zip}")"
RACINE="$(pwd)"
TMP="$(mktemp -d)"
trap 'rm -rf "$TMP"' EXIT

npm run build >/dev/null 2>&1
git ls-files -z --cached --others --exclude-standard \
  | while IFS= read -r -d '' f; do [ -e "$f" ] && printf '%s\0' "$f"; done \
  | tar --null -T - -cf - | tar -xf - -C "$TMP"
cp -r public/build "$TMP/public/"
cd "$TMP"
rm -rf tests node_modules .github phpunit.xml vite.config.js vitest.config.js tailwind.config.js postcss.config.js package*.json resources/js resources/css scripts .env .env.backup database/database.sqlite
composer install --prefer-dist --no-dev --optimize-autoloader --no-interaction --no-progress --quiet
mkdir -p storage/app/private storage/framework/{cache/data,sessions,views} storage/logs bootstrap/cache
find storage bootstrap/cache -type d -exec chmod 775 {} +
rm -f "$SORTIE"
zip -qr "$SORTIE" . -x 'storage/logs/*.log' '*/.git/*'
cd "$RACINE"
echo "Archive prête : $SORTIE ($(du -h "$SORTIE" | cut -f1))"
