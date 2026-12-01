#!/usr/bin/env bash
# Izdela namestitveni paket dist/pisarna-<verzija>.zip (vendor brez dev paketov + zgrajena sredstva).
# Zaženi na razvojnem računalniku (potrebna sta composer in npm). V produkciji Node.js ni potreben.
set -euo pipefail

ROOT="$(cd "$(dirname "$0")/.." && pwd)"
VERSION="$(tr -d '[:space:]' < "$ROOT/VERSION")"
BUILD="$(mktemp -d)"
OUT="$ROOT/dist/pisarna-$VERSION.zip"

echo "Pisarna $VERSION → $OUT"

cd "$ROOT"
npm ci --no-audit --no-fund
npm run build

# Čista kopija sledenih datotek + zgrajena sredstva
git archive --format=tar HEAD | tar -x -C "$BUILD"
cp -R public/build "$BUILD/public/build"

cd "$BUILD"
COMPOSER_ALLOW_SUPERUSER=1 composer install --no-dev --optimize-autoloader --no-interaction --no-progress --quiet
# Vendor brez git zgodovine, testov in dokumentacije paketov (samo vrhnja raven paketa)
find vendor -mindepth 1 -maxdepth 3 -type d \( -name .git -o -name .github \) -prune -exec rm -rf {} +
find vendor -mindepth 3 -maxdepth 3 -type d \( -name tests -o -name Tests -o -name test -o -name docs -o -name doc \) -prune -exec rm -rf {} +
# Uporabljamo samo DejaVu Sans
rm -f vendor/dompdf/dompdf/lib/fonts/DejaVuSansMono* vendor/dompdf/dompdf/lib/fonts/DejaVuSerif*
rm -rf tests node_modules .github package.json package-lock.json vite.config.js phpunit.xml .editorconfig .styleci.yml .npmrc resources/js resources/css
# Prazne mape, ki jih aplikacija potrebuje
mkdir -p storage/app/private storage/app/backups storage/framework/{cache/data,sessions,views} storage/logs bootstrap/cache

mkdir -p "$ROOT/dist"
rm -f "$OUT"
zip -qr "$OUT" . -x '.env' 'database/*.sqlite*'
rm -rf "$BUILD"

echo "OK: $(du -h "$OUT" | cut -f1)"
