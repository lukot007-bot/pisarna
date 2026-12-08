# Pisarna – navodila za delo

Spletna aplikacija za Foto in video storitve, Luka Kotnik s.p.: računi z UPN QR, naročniki, cenik;
kasneje evidenca dela in obračun PRO PLUS, ponudbe, Google koledar, e-računi.
Uporabnik je samo lastnik. Sestrska aplikacija OMARE, a popolnoma ločena (koda, baza, prijava, namestitev).

## Jezik
- Vmesnik, dokumenti, sporočila napak, commiti in komentarji: **slovenščina**.
- Imena razredov, metod, spremenljivk in stolpcev: angleščina.

## Tehnične omejitve (produkcija)
- Laravel 13, PHP 8.3+ (strežnik 8.4), SQLite, Blade + Alpine, Tailwind 4 (Vite).
- Deljeni cPanel (LiteSpeed): brez Node.js, Dockerja, stalnih procesov, Imagick. `max_execution_time` 30 s, upload 20 MB.
  Sredstva se zgradijo vnaprej in so v zip paketu. Paket naj ostane **pod 20 MB** (ne dodajaj težkih paketov, npr. AWS SDK).
- Čakalne vrste so `sync`; periodična opravila prek `schedule:run` (cron vsako minuto).
- Denar vedno v **centih** (int), količina v **tisočinkah** (int), popusti v **bazisnih točkah**. Pomočniki: `App\Support\Money`, `Quantity`, `TotalsCalculator`; v Bladu `money()`, `qty()`, `d()`, `pct()`.
- Časovni pas Europe/Ljubljana, datumi na dokumentih `j.n.Y`.

## Pravila, ki se jih ne sme kršiti
- Izdanega računa ni mogoče urejati ali izbrisati. Varovalo je v modelu (`Invoice::MUTABLE_AFTER_ISSUE`) **in** v SQLite sprožilcih
  (migracija `create_invoices_table`). Če dodaš stolpec, ki se po izdaji ne sme spreminjati, ga dodaj tudi v sprožilec (nova migracija).
- Številka računa (`N/LLLL`) se dodeli samo v `InvoiceIssuer` v transakciji; brez lukenj, datumi naraščajo s številkami.
- PDF izdanega računa se ustvari enkrat in se ne generira znova (`pdf_path`, `pdf_sha256`).
- Revizijski dnevnik (`AuditLog::record`) je samo za dodajanje. Beleži izdajo/storno, nastavitve, prijave, uvoz, kopije. Nikoli ne beleži gesel ali kod.
- Zasebne datoteke samo na disku `local` (`storage/app/private`), prenos samo prek kontrolerja za prijavljene.
- Skrivnosti samo v `.env`, nikoli v kodi ali repozitoriju.
- Zaklenjen obračun (`statements.status = locked`) in dnevi v njegovem obdobju so nespremenljivi (model + sprožilci). Odprtje samo z razlogom, dokler račun ni izdan.
- Datumi so v SQLite shranjeni kot `Y-m-d 00:00:00` – za primerjave uporabljaj `whereDate`, ne `where`/`whereBetween` z golim datumom.
- Prijava z e-naslovom in geslom; **2FA je odstranjena** (lastnik, 8. 12. 2026) – ne uvajaj je znova brez dogovora.
- Brez gotovine/kartic → brez davčnega potrjevanja. Izdajatelj ni zavezanec za DDV.
- Pisarna računov **ne pošilja** po e-pošti – samo izvoz PDF (lastnik pošilja sam). E-pošta služi le za opozorila (npr. neuspela kopija).

## Potek dela
1. Delo na veji (`feature/...`, `fix/...`), na koncu **pull request** v `main` prek REST API
   (`gh api repos/lukot007-bot/pisarna/pulls -f title=… -f head=… -f base=main -f body=…`; GraphQL ni na voljo).
   **Lastnik je dovolil (1. 12. 2026): Claude PR-je združuje sam, ko so testi na GitHubu uspešni, in sam sproži izdajo.**
   Stanje CI: `gh api repos/lukot007-bot/pisarna/actions/runs`. Združitev: `gh api -X PUT repos/lukot007-bot/pisarna/pulls/N/merge -f merge_method=merge`. Izdajo sproži `gh api -X POST repos/lukot007-bot/pisarna/actions/workflows/release.yml/dispatches -f ref=main`.
2. Pred commitom: `vendor/bin/pint` in `vendor/bin/pest` (vsi testi morajo uspeti). Za novo funkcionalnost napiši teste (Pest).
3. Testi: `tests/Unit`, `tests/Feature` (RefreshDatabase), `tests/Backup` (DatabaseMigrations – `VACUUM INTO` ne dela v transakciji).
4. Ob vsaki izdaji: povečaj `VERSION`, posodobi »Kaj je novega« v `resources/views/help.blade.php`.
5. Izdaja paketa: po združitvi v `main` se zažene Actions → Release (ročno ali prek API) → `release.yml` zažene teste,
   zgradi `pisarna-X.Y.Z.zip` in ga objavi v GitHub Releases kot `vX.Y.Z` (verzija iz `VERSION`). Oznak iz oblaka ni mogoče potisniti. Lastnik ga namesti po `docs/NAMESTITEV.md` (razdelek Posodobitev).
6. Migracije morajo biti varne za obstoječe podatke (nikoli ne briši stolpcev z računi).

## Oblikovanje
- Slog po vzoru OMARE (Exo 2 v `public/fonts/exo2`, bele plošče, velike krepke oznake), barve v `resources/css/app.css` (`@theme`):
  `accent` (gozdno zelena), `ok` (olivna), `warn` (oker), tople sive (`paper`, `line`, `muted`, `ink`).
- **Brez modrih in rdečih odtenkov** (tudi `slate`, `sky`, `blue`, `red`); napake in opozorila so v okru (`warn`).
- Gradniki: `card`, `btn-primary|secondary|quiet|danger`, `input`, `label`, `badge t-grey|t-ink|t-ok|t-warn|t-accent`, `notice ok|warn`, `kpi`, `list`, `h1.page`, `h2.sec`, `<x-icon name="…">`.
- Telefon (< 768 px): spodnja vrstica z zavihki; tabele dopolni s karticami (`md:hidden` / `hidden md:block`).

## Dokumenti (PDF)
- Vsi dokumenti v slogu »Klasika« (0.6.0): skupni deli `resources/views/pdf/_styles|_header|_recipient|_signature|_footer`.
  Pisava Exo 2 (TTF) v `resources/fonts/exo2`, predpomnilnik dompdf v `storage/fonts` (mora obstajati).
- Nov dokument: vključi `_styles`, `_header` (`docTitle`, `docNumber`), `_recipient` (`meta`), `_signature`, `_footer`.
- Obračun PRO PLUS mora biti na eni strani (31 dni) – test v `WorkTest`.

## Strežnik
- cPanel (lukako13), aplikacija v `~/pisarna.lukakotnik.com`, document root `public/`. PHP CLI: `/opt/alt/php84/usr/bin/php`.
- Lastnik ukaze izvaja v cPanel → Terminal; Claude do strežnika nima neposrednega dostopa – pripravi točne ukaze.
- **`exec`, `proc_open`, `shell_exec`, `mail` … so onemogočeni.** Ne uporabljaj `Schedule::command`, `Process`, `exec` ipd.;
  periodična opravila s `Schedule::call(fn () => Artisan::call(...))`. Namestitev/posodobitev: `deploy/install.sh`, `deploy/update.sh`.

## Okolje v oblaku (Claude Code)
- Prenos zip paketov z GitHuba (`codeload.github.com`) je lahko blokiran; composer takrat namešča iz gita (počasneje, deluje).
- Hitri začetek: `composer install && npm ci && npm run build && cp .env.example .env && php artisan key:generate`,
  v `.env` nastavi `APP_ENV=local`, `APP_DEBUG=true`, `SESSION_SECURE_COOKIE=false`, `MAIL_MAILER=log`; `touch database/database.sqlite && php artisan migrate`.
- Brskalnik za preizkus: Playwright je nameščen (`require('playwright')`).

## Faze (glej izvirna navodila v `docs/NAVODILA.md`)
1. ✅ Temelji in računi (0.1.0)
2. ✅ Evidenca dela in obračun PRO PLUS (0.2.0) – prvič vzporedno z Excelom za 16. 12. 2026–15. 1. 2027
3. ✅ Ponudbe (0.3.0)
4. ⏸ Google koledar (servisni račun, samo branje, samo dogodki »24ur - «) – **odloženo** (lastnik, 1. 12. 2026); evidenca se vnaša ročno
5. E-računi (e-SLOG 2.0) – obvezno za podjetja od 1. 1. 2028

## Astera (0.5.0)
- Evidenca dogodkov `work_events` (ID `{yy}_LK_FE{nnn}`, prefiks v nastavitvi `event_code_prefix`), obračuni `event_settlements`.
- Astera sama izračuna znesek: Pisarna vodi evidenco, izvozi PDF za obdobje, lastnik vpiše znesek in po želji pripravi osnutek računa (ena vrstica).
- Obračunani dogodki so zaklenjeni (model + sprožilci); razveljavitev obračuna samo dokler ni povezan z računom.
- Preizkusna datoteka `tests/fixtures/astera-evidenca.xlsx` (prava evidenca lastnika – repozitorij je zaseben).

## Možna naslednja dela (iz »Kasneje« v navodilih)
- Letni izvoz: knjiga izdanih računov (XLSX) + ZIP vseh PDF-jev.
- Uvoz izpiska N26 (CSV) za označevanje plačanih računov (ujemanje po znesku in RF referenci) – potreben vzorec CSV.
- Jutranji povzetek po e-pošti (zapadli računi, potekle ponudbe, neuspela kopija).
