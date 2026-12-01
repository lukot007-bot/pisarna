# Namestitev Pisarne na cPanel

Pisarna teče na poddomeni `pisarna.lukakotnik.com`, v mapi `/home/lukako13/pisarna.lukakotnik.com/`
(document root je podmapa `public/`). WordPressa na glavni domeni ne spreminjamo.

## 1. Priprava v cPanelu (enkrat)

1. **Domains → Create a new domain**: `pisarna.lukakotnik.com`, izklopi možnost »Share document root«,
   Document Root: `pisarna.lukakotnik.com/public`.
2. **SSL/TLS Status**: zaženi AutoSSL za `pisarna.lukakotnik.com`.
3. **MultiPHP Manager**: za poddomeno izberi PHP 8.4.
   **Select PHP Version → Extensions**: vklopljeni morajo biti `pdo_sqlite`, `sqlite3`, `gd`, `zip`, `intl`,
   `mbstring`, `fileinfo`, `openssl`.
4. **Email Accounts**: preveri, da obstaja `info@lukakotnik.com` (prek njega Pisarna pošlje le opozorilo, če varnostna kopija ne uspe).

## 2. Prva namestitev (cPanel → Advanced → **Terminal**)

PHP v terminalu: `/opt/alt/php84/usr/bin/php` (PHP 8.4, enako kot pri OMARI).

1. Paket prenesi z GitHuba: **github.com/lukot007-bot/pisarna → Releases** → `pisarna-X.Y.Z.zip`
   (nov paket: **Actions → Release → Run workflow**; to lahko sprožim tudi jaz).
2. **File Manager**: zip naloži v domačo mapo `/home/lukako13/`.
3. **Terminal** (zamenjaj verzijo in e-naslov):
   ```bash
   cd ~ && unzip -oq pisarna-0.1.1.zip -d pisarna.lukakotnik.com && rm pisarna-0.1.1.zip
   /opt/alt/php84/usr/bin/php ~/pisarna.lukakotnik.com/deploy/install.php luka@lukakotnik.com
   cat ~/pisarna.lukakotnik.com/storage/app/ZACETNO-GESLO.txt && rm ~/pisarna.lukakotnik.com/storage/app/ZACETNO-GESLO.txt
   ```
   Prepiši izpisano začetno geslo. (Brez Terminala: isti ukaz `install.php` enkrat prek začasnega crona; potek v `storage/logs/install.log`.)
4. Uredi `.env` (File Manager → Edit ali `nano ~/pisarna.lukakotnik.com/.env`):
   - `BACKUP_PASSWORD=` dolgo naključno geslo za šifriranje kopij – **shrani ga v upravitelj gesel**
   - `BACKUP_ALERT_EMAIL=` kam pošljem opozorilo, če kopija ne uspe
   - `MAIL_PASSWORD=` geslo za `info@lukakotnik.com` (samo za opozorila; `MAIL_HOST` preveri v Email Accounts → Connect Devices)

   Nato v Terminalu: `/opt/alt/php84/usr/bin/php ~/pisarna.lukakotnik.com/artisan config:cache`
5. **Cron Jobs** – stalni cron (*Once Per Minute*):
   ```
   /opt/alt/php84/usr/bin/php /home/lukako13/pisarna.lukakotnik.com/artisan schedule:run >> /dev/null 2>&1
   ```
6. Odpri `https://pisarna.lukakotnik.com`, prijavi se, nastavi 2FA, shrani obnovitvene kode, v **Moj profil** zamenjaj geslo.
7. **Nastavitve**: preveri podatke podjetja, naloži podpis (PNG), preveri **začetno številko računa** (34 za leto 2026).
8. **Uvoz iz Excela**, **Test UPN QR** (vsaj tri banke), **Varnostne kopije → Ustvari kopijo zdaj**.

## 3. Posodobitev

1. Ko je sprememba združena v `main`, se zgradi paket v **Releases** (Run workflow).
2. Zip naloži v `/home/lukako13/` in v **Terminalu**:
   ```bash
   /opt/alt/php84/usr/bin/php ~/pisarna.lukakotnik.com/deploy/update.php ~/pisarna-X.Y.Z.zip && rm ~/pisarna-X.Y.Z.zip
   ```
3. Brez Terminala: zip naloži v `/home/lukako13/pisarna-posodobitve/` in dodaj začasen cron (*Once Per Five Minutes*)
   `/opt/alt/php84/usr/bin/php /home/lukako13/pisarna.lukakotnik.com/deploy/update.php`; ko je v `storage/logs/update.log` »OK«, ga izbriši.

Posodobitev naredi: vzdrževalni način → varnostna kopija (če ne uspe, se posodobitev prekine) → zamenjava kode
(`.env`, baza in `storage/` ostanejo) → migracije → predpomnilniki → konec vzdrževanja.

Če se kaj zalomi sredi posodobitve, ostane stran v vzdrževalnem načinu. Log je v `storage/logs/update.log`;
zadnja kopija pred posodobitvijo je v `storage/app/backups/`.

## 4. Obnova iz varnostne kopije

Kopija `pisarna-LLLL-MM-DD_HHMMSS.zip` (šifrirana z `BACKUP_PASSWORD`, AES-256 – odpre jo 7-Zip) vsebuje:
- `database.sqlite` – baza
- `files/…` – PDF-ji računov in podpis (vsebina `storage/app/private/`)
- `manifest.json` – kontrolne vsote

Obnova: vzdrževalni način (`php artisan down`), `database.sqlite` kopiraj v `database/`, mapo `files/` v `storage/app/private/`,
nato `php artisan up`.

## 5. Ob izgubi telefona (2FA)

Uporabi obnovitveno kodo. Če je nimaš, v Terminalu: `/opt/alt/php84/usr/bin/php ~/pisarna.lukakotnik.com/artisan pisarna:reset-2fa luka@lukakotnik.com`
(ali isti ukaz enkrat prek crona), nato se prijavi in 2FA nastavi znova.

## 6. Varnost – povzetek

- Baza, PDF-ji, kopije in `.env` so izven `public/` in niso dostopni prek spleta.
- PDF-ji se prenašajo samo prijavljenemu uporabniku (preverjeno z geslom + 2FA).
- Piškotek seje `pisarna_session` velja samo za poddomeno (`secure`, `httponly`) in se ne deli z WordPressom ali OMARO.
- Izdanih računov ni mogoče spreminjati ali brisati – tudi neposredno v bazi ne (SQLite sprožilci).
