#!/usr/bin/env bash
# Prva namestitev Pisarne (enkrat). Paket mora biti že razpakiran v ~/pisarna.lukakotnik.com.
#
#   bash ~/pisarna.lukakotnik.com/deploy/install.sh luka@lukakotnik.com
#
# Naredi .env (iz .env.example) z novim APP_KEY, bazo SQLite, migracije, predpomnilnike in uporabnika.
# V Terminalu te vpraša za geslo; brez terminala (cron) ustvari naključno geslo in ga izpiše.
# Ponovni zagon ne prepiše obstoječega .env ali baze.
set -Eeuo pipefail

APP="${PISARNA_DIR:-$HOME/pisarna.lukakotnik.com}"; APP="${APP%/}"
PHP="${PISARNA_PHP:-/opt/alt/php84/usr/bin/php}"
EMAIL="${1:-}"

say()  { printf '[%s] %s\n' "$(date '+%Y-%m-%d %H:%M:%S')" "$*"; }
fail() { say "NAPAKA: $*"; exit 1; }
artisan() { "$PHP" "$APP/artisan" "$@"; }
trap 'say "NAPAKA v vrstici $LINENO – namestitev ni končana. Popravi vzrok in zaženi znova."' ERR

[[ "$EMAIL" == *@* ]] || fail "Uporaba: bash deploy/install.sh tvoj@email.si"
[[ -x "$PHP" ]] || fail "PHP $PHP ne obstaja (nastavi PISARNA_PHP)."
"$PHP" -r 'exit(PHP_VERSION_ID >= 80300 ? 0 : 1);' || fail "Potreben je PHP 8.3+."
for ext in pdo_sqlite gd zip mbstring openssl intl fileinfo; do
  "$PHP" -r "exit(extension_loaded('$ext') ? 0 : 1);" || fail "Manjka PHP razširitev $ext."
done

cd "$APP"
mkdir -p storage/app/{private,backups} storage/framework/{cache/data,sessions,views} storage/logs storage/fonts bootstrap/cache

if [[ ! -f .env ]]; then
  cp .env.example .env
  chmod 600 .env
  KEY="base64:$("$PHP" -r 'echo base64_encode(random_bytes(32));')"
  sed -i "s|^APP_KEY=.*|APP_KEY=$KEY|" .env
  say ".env je ustvarjen (nastavi še BACKUP_PASSWORD, BACKUP_ALERT_EMAIL, MAIL_PASSWORD)."
else
  say ".env že obstaja – ga ne spreminjam."
fi

if [[ ! -f database/database.sqlite ]]; then
  touch database/database.sqlite && chmod 600 database/database.sqlite
  say "Baza je ustvarjena."
fi

artisan migrate --force --no-interaction
artisan optimize:clear --no-interaction >/dev/null

if [[ -t 0 ]]; then
  artisan pisarna:user "$EMAIL" --name="Luka Kotnik"
else
  artisan pisarna:user "$EMAIL" --name="Luka Kotnik" --generate --no-interaction
fi

artisan config:cache --no-interaction
artisan route:cache --no-interaction
artisan view:cache --no-interaction
say "OK: namestitev končana. Dodaj cron za schedule:run (docs/NAMESTITEV.md)."
