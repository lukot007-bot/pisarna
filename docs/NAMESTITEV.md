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

Na hostingu sta `exec()` in `proc_open()` onemogočena, zato sta namestitev in posodobitev bash skripti,
nočna kopija pa teče znotraj procesa `schedule:run`. PHP: `/opt/alt/php84/usr/bin/php`.

1. Paket: **github.com/lukot007-bot/pisarna → Releases** → `pisarna-X.Y.Z.zip`; v File Managerju ga naloži v `/home/lukako13/`.
2. **Terminal** (zamenjaj verzijo in e-naslov):
   ```bash
   cd ~ && unzip -oq pisarna-X.Y.Z.zip -d pisarna.lukakotnik.com && rm pisarna-X.Y.Z.zip
   bash ~/pisarna.lukakotnik.com/deploy/install.sh luka@lukakotnik.com
   ```
   Skripta te vpraša za geslo (najmanj 12 znakov). Ponovni zagon ne prepiše `.env` ali baze.
3. Uredi `.env` (File Manager → Edit): `BACKUP_PASSWORD` (shrani v upravitelj gesel!), `BACKUP_ALERT_EMAIL`, `MAIL_PASSWORD`
   (samo za opozorila). Nato: `/opt/alt/php84/usr/bin/php ~/pisarna.lukakotnik.com/artisan config:cache`
4. **Cron Jobs** – stalni cron (*Once Per Minute*):
   ```
   /opt/alt/php84/usr/bin/php /home/lukako13/pisarna.lukakotnik.com/artisan schedule:run >> /dev/null 2>&1
   ```
5. `https://pisarna.lukakotnik.com`: prijava → 2FA → obnovitvene kode. **Nastavitve** (podjetje, podpis, začetna številka 34),
   **Uvoz iz Excela**, **Test UPN QR**, **Varnostne kopije → Ustvari kopijo zdaj**.

## 3. Posodobitev

1. Ko je sprememba združena v `main`, se paket zgradi v **Releases**.
2. Zip naloži v `/home/lukako13/` in v **Terminalu**:
   ```bash
   bash ~/pisarna.lukakotnik.com/deploy/update.sh ~/pisarna-X.Y.Z.zip && rm ~/pisarna-X.Y.Z.zip
   ```

Posodobitev: vzdrževalni način → varnostna kopija in kopija baze → zamenjava kode (`.env`, baza in `storage/` ostanejo)
→ migracije → predpomnilniki → konec vzdrževanja. **Če kaj spodleti, se samodejno vrneta stara koda in baza** in stran
deluje naprej; stara verzija ostane v `~/pisarna.lukakotnik.com/.old-…` za pregled. Potek: `storage/logs/update.log`.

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
