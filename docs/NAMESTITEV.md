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

## 2. Prva namestitev

1. Paket prenesi z GitHuba: **github.com/lukot007-bot/pisarna → Releases** → `pisarna-X.Y.Z.zip`.
   Nov paket narediš z **Actions → Release → Run workflow** (veja `main`); po ~5 minutah je v Releases.
   (Lokalno ga lahko zgradiš tudi z `./deploy/build-release.sh`.)
2. **File Manager**: odpri `/home/lukako13/pisarna.lukakotnik.com/`, naloži zip in ga razpakiraj (*Extract*) v to mapo.
   Nato zip izbriši.
3. Zaženi namestitev – ena od možnosti:
   - **SSH**: `cd ~/pisarna.lukakotnik.com && php deploy/install.php luka@lukakotnik.com`
   - **Brez SSH** (Cron Jobs): dodaj začasen cron *Once Per Minute*:
     ```
     /usr/local/bin/php /home/lukako13/pisarna.lukakotnik.com/deploy/install.php luka@lukakotnik.com
     ```
     Počakaj 1–2 minuti, nato cron **izbriši**. Potek je v `storage/logs/install.log`.
     (Če se zažene večkrat, ni škode: obstoječega `.env` in baze ne prepiše; uporabniku pa vsakič nastavi novo začetno geslo.)
4. V File Managerju odpri `storage/app/ZACETNO-GESLO.txt`, prepiši geslo in datoteko **izbriši**.
5. Uredi `.env` (File Manager → Edit):
   - `MAIL_PASSWORD=` geslo za `info@lukakotnik.com` (samo za opozorila o kopijah) (`MAIL_HOST` preveri v cPanel → Email Accounts → Connect Devices)
   - `BACKUP_PASSWORD=` dolgo naključno geslo za šifriranje kopij – **shrani ga v upravitelj gesel**, brez njega kopije ni mogoče odpreti
   - `BACKUP_ALERT_EMAIL=` kam pošljem opozorilo, če kopija ne uspe
   - po spremembi `.env` je treba osvežiti predpomnilnik: SSH `php artisan config:cache` ali v cron enkrat `/usr/local/bin/php /home/lukako13/pisarna.lukakotnik.com/artisan config:cache`
6. **Stalni cron** (*Once Per Minute*) za nočne kopije in druga opravila:
   ```
   /usr/local/bin/php /home/lukako13/pisarna.lukakotnik.com/artisan schedule:run >> /dev/null 2>&1
   ```
7. Odpri `https://pisarna.lukakotnik.com`, prijavi se, nastavi 2FA, shrani obnovitvene kode, v **Moj profil** zamenjaj geslo.
8. **Nastavitve**: preveri podatke podjetja, naloži podpis (PNG), preveri **začetno številko računa** (34 za leto 2026).
9. **Uvoz iz Excela**: naloži `LK_Sp_Ra_uni_2020_…xlsx`, preglej predloge in potrdi.
10. **Test UPN QR**: preizkusi z vsaj tremi bančnimi aplikacijami, rezultate zapiši.
11. **Varnostne kopije → Ustvari kopijo zdaj** in preveri, da uspe.

## 3. Posodobitev

1. Ko je sprememba združena v `main`: **Actions → Release → Run workflow**, nato prenesi `pisarna-X.Y.Z.zip` iz **Releases**.
2. **SSH**: naloži zip kamorkoli in zaženi
   `php ~/pisarna.lukakotnik.com/deploy/update.php ~/pisarna-X.Y.Z.zip`
3. **Brez SSH**: v File Managerju ustvari mapo `/home/lukako13/pisarna-posodobitve/` (izven poddomene), vanjo naloži zip
   in dodaj začasen cron (*Once Per Five Minutes*):
   ```
   /usr/local/bin/php /home/lukako13/pisarna.lukakotnik.com/deploy/update.php
   ```
   Ko se zip premakne v `pisarna-posodobitve/opravljeno/` in je v `storage/logs/update.log` vrstica »OK«, cron izbriši.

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

Uporabi obnovitveno kodo. Če je nimaš: SSH `php artisan pisarna:reset-2fa luka@lukakotnik.com`
(ali isti ukaz enkrat prek crona), nato se prijavi in 2FA nastavi znova.

## 6. Varnost – povzetek

- Baza, PDF-ji, kopije in `.env` so izven `public/` in niso dostopni prek spleta.
- PDF-ji se prenašajo samo prijavljenemu uporabniku (preverjeno z geslom + 2FA).
- Piškotek seje `pisarna_session` velja samo za poddomeno (`secure`, `httponly`) in se ne deli z WordPressom ali OMARO.
- Izdanih računov ni mogoče spreminjati ali brisati – tudi neposredno v bazi ne (SQLite sprožilci).
