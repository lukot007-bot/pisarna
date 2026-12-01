#!/usr/bin/env bash
# Posodobitev Pisarne iz zip paketa (cPanel → Terminal ali cron), s samodejno vrnitvijo ob napaki.
#
#   bash ~/pisarna.lukakotnik.com/deploy/update.sh ~/pisarna-0.2.0.zip
#   bash ~/pisarna.lukakotnik.com/deploy/update.sh            # brez argumenta: najnovejši zip v ~/pisarna-posodobitve/
#
# Koraki: preverjanje → vzdrževalni način → varnostna kopija + kopija baze → zamenjava kode (.env, baza, storage/ ostanejo)
# → migracije → predpomnilniki → konec vzdrževanja. Če po začetku vzdrževanja kaj spodleti, se povrne stara koda in baza.
# Ne potrebuje exec()/proc_open (na hostingu sta onemogočena) – vse ukaze zažene bash.
#
# Nastavitve: PISARNA_DIR (privzeto ~/pisarna.lukakotnik.com), PISARNA_PHP (privzeto /opt/alt/php84/usr/bin/php).
set -Eeuo pipefail

APP="${PISARNA_DIR:-$HOME/pisarna.lukakotnik.com}"; APP="${APP%/}"
PHP="${PISARNA_PHP:-/opt/alt/php84/usr/bin/php}"
INBOX="$HOME/pisarna-posodobitve"
LOG="$APP/storage/logs/update.log"
STAMP="$(date +%Y%m%d-%H%M%S)"
STAGE="$APP/.release-$STAMP"
OLD="$APP/.old-$STAMP"
PHASE="preverjanje"
FROM_INBOX=0
SWAPPED=()

mkdir -p "$APP/storage/logs"
# Brez exec > >(tee …): na hostingu (CageFS) ni /dev/fd. Ves izpis gre skozi cevovod na koncu skripte.
if [[ -z "${PISARNA_LOGGING:-}" ]]; then
  export PISARNA_LOGGING=1
  set +e
  bash "$0" "$@" 2>&1 | tee -a "$LOG"
  exit "${PIPESTATUS[0]}"
fi

say()  { printf '[%s] %s\n' "$(date '+%Y-%m-%d %H:%M:%S')" "$*"; }
fail() { say "NAPAKA: $*"; exit 1; }
artisan() { "$PHP" "$APP/artisan" "$@" --no-interaction; }

rollback() {
  local code=$?
  trap - ERR
  if [[ "$PHASE" == "preverjanje" ]]; then
    rm -rf "$STAGE"; say "Prekinjeno pred spremembami (koda $code)."; exit "$code"
  fi
  say "NAPAKA v fazi »$PHASE« – vračam prejšnjo verzijo …"
  for entry in "${SWAPPED[@]}"; do
    rm -rf "${APP:?}/$entry"
    [[ -e "$OLD/$entry" ]] && mv "$OLD/$entry" "$APP/$entry"
  done
  if [[ -f "$OLD/database.sqlite" ]]; then
    cp -p "$OLD/database.sqlite" "$APP/database/database.sqlite"
    rm -f "$APP/database/database.sqlite-wal" "$APP/database/database.sqlite-shm"
  fi
  artisan optimize:clear >/dev/null 2>&1 || true
  artisan config:cache >/dev/null 2>&1 || true
  artisan route:cache >/dev/null 2>&1 || true
  artisan view:cache >/dev/null 2>&1 || true
  artisan up || true
  rm -rf "$STAGE"
  say "Stara verzija ($(cat "$APP/VERSION" 2>/dev/null)) teče naprej. Kopija pred posodobitvijo: $OLD"
  exit "$code"
}
trap rollback ERR

ZIP="${1:-}"
if [[ -z "$ZIP" ]]; then
  ZIP="$(ls -t "$INBOX"/pisarna-*.zip 2>/dev/null | head -1 || true)"
  [[ -z "$ZIP" ]] && exit 0   # nič za namestiti (cron)
  FROM_INBOX=1
fi
[[ -f "$ZIP" ]] || fail "Paket $ZIP ne obstaja."
[[ -x "$PHP" ]] || fail "PHP $PHP ne obstaja (nastavi PISARNA_PHP)."
[[ -f "$APP/.env" ]] || fail "$APP/.env manjka – najprej prva namestitev (deploy/install.sh)."

exec 9>"$APP/storage/framework/pisarna-deploy.lock" 2>/dev/null || exec 9>"$APP/storage/pisarna-deploy.lock"
flock -n 9 || fail "Druga namestitev že teče."

say "Posodobitev iz $ZIP (trenutna verzija $(cat "$APP/VERSION" 2>/dev/null))"
mkdir -p "$STAGE"
unzip -q "$ZIP" -d "$STAGE"
for f in artisan VERSION vendor/autoload.php; do [[ -e "$STAGE/$f" ]] || fail "To ni paket Pisarne (manjka $f)."; done
say "Nova verzija: $(cat "$STAGE/VERSION")"

PHASE="vzdrževanje"
artisan down --retry=60
say "Varnostna kopija …"
artisan pisarna:backup --no-s3
mkdir -p "$OLD"
cp -p "$APP/database/database.sqlite" "$OLD/database.sqlite"

PHASE="zamenjava kode"
for entry in "$STAGE"/* "$STAGE"/.[!.]*; do
  [[ -e "$entry" ]] || continue
  name="$(basename "$entry")"
  case "$name" in storage|.env|database) continue ;; esac
  [[ -e "$APP/$name" ]] && mv "$APP/$name" "$OLD/$name"
  SWAPPED+=("$name")
  mv "$entry" "$APP/$name"
done
for sub in migrations factories seeders; do
  if [[ -d "$STAGE/database/$sub" ]]; then
    mkdir -p "$OLD/database"
    [[ -e "$APP/database/$sub" ]] && mv "$APP/database/$sub" "$OLD/database/$sub"
    SWAPPED+=("database/$sub")
    mv "$STAGE/database/$sub" "$APP/database/$sub"
  fi
done
mkdir -p "$APP"/storage/app/{private,backups} "$APP"/storage/framework/{cache/data,sessions,views} "$APP/storage/logs" "$APP/storage/fonts"

PHASE="migracije"
artisan migrate --force
PHASE="predpomnilniki"
artisan optimize:clear
artisan config:cache
artisan route:cache
artisan view:cache
artisan up
trap - ERR

rm -rf "$STAGE" "$OLD"
if [[ "$FROM_INBOX" == 1 ]]; then
  mkdir -p "$INBOX/opravljeno" && mv "$ZIP" "$INBOX/opravljeno/"
fi
say "OK: Pisarna $(cat "$APP/VERSION") je nameščena."
