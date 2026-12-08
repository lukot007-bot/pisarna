# Pisarna – navodila za Claude Code

Nova, **ločena** spletna aplikacija **Pisarna** na `https://pisarna.lukakotnik.com` za Luka Kotnik s.p. (Foto in video storitve).
Nadomesti Excel za: evidenco dela in mesečni obračun za PRO PLUS, izdajo računov z UPN QR kodo, ponudbe in cenik, kasneje uvoz iz Google koledarja.
Aplikacijo uporablja samo lastnik. Je sestrska aplikacija OMARE (omara.lukakotnik.com), a z lastno bazo, prijavo in namestitvijo.

**Preden pišeš kodo:** preberi ta dokument in priložene datoteke, nato predlagaj strukturo projekta in podroben plan za Fazo 1. Počakaj na mojo potrditev. Vprašanja, ki so označena »ODPRTO«, mi postavi na začetku.

Priložene datoteke (dobiš jih od mene):
- `LK_Sp_Ra_uni_2020_Mu_tr002_AKTUALEN.xlsx` – sedanja predloga računa + list »Seznam naročnikov« (27) + list »Cenik storitev« (116 postavk)
- `LKPhoto_2026_Račun_032-November_2026_Proplus.pdf` – vzorec računa (oblika, ki jo PDF mora posnemati)
- `T112026-PROPLUS.pdf` – vzorec mesečnega obračuna PRO PLUS

---

## 1. Fiksne odločitve

- Ločena aplikacija, **ne** modul OMARE. Brez skupne baze, brez skupne prijave. Kodo za 2FA, revizijski dnevnik, varnostne kopije in namestitev lahko prevzameš iz OMARE (isti avtor), a jo prilagodi.
- En uporabnik (lastnik), obvezna 2FA, brez registracije.
- Plačila samo z nakazilom na TRR. **Ni gotovine in ni kartic → davčno potrjevanje (FURS) ni potrebno.** Polje »način plačila« ima eno možnost: nakazilo na TRR.
- Ni računovodje: Pisarna je uradna evidenca izdanih računov.
- Ni dobropisov, avansov, tujih strank. Napaka na izdanem računu = storno z razlogom + nov račun.
- Dokumenti (račun, obračun, ponudba) samo v **slovenščini**.
- Možnost B (račune izdaja Minimax/e-racuni.com prek API-ja) zaenkrat **ne**.
- Ponudbe in računi uporabljajo **isti cenik**.

**ODPRTO:** jezik vmesnika (OMARA je v angleščini; dokumenti so v slovenščini). Predlagam slovenski vmesnik, potrdi z mano.

## 2. Tehnične omejitve (enako kot OMARA)

- Laravel 13, PHP 8.3+ (na strežniku 8.4), SQLite, Blade + malo JS (Alpine), Tailwind. V produkciji ni Node.js → sredstva so vnaprej zgrajena in v zip paketu.
- Deljeni cPanel hosting (LiteSpeed): brez Dockerja, brez stalno tekočih procesov, `max_execution_time` 30 s, upload 20 MB, GD (brez Imagick), cron je na voljo, e-pošta prek hostinga.
- Poddomena `pisarna.lukakotnik.com`, predvidoma `/home/lukako13/pisarna.lukakotnik.com/`, document root `.../public/`. Na glavni domeni teče WordPress, ki ga ne smeš spreminjati.
- **Seja:** `SESSION_DOMAIN` prazen (piškotek samo za poddomeno), lastno ime piškotka (npr. `pisarna_session`), `SESSION_SECURE_COOKIE=true`. Piškotek se ne sme deliti z WordPressom ali OMARO.
- Posodobitve se nameščajo ročno: zip paket + skripta, po vzoru OMARE (varianta s SSH in varianta s File Managerjem + začasnim cronom).
- Denar v centih (integer). Časovni pas Europe/Ljubljana, valuta EUR.
- Nočne varnostne kopije s preverjanjem, možna šifrirana kopija na S3. Kopija mora vključevati bazo **in** shranjene PDF-je.

## 3. Varnost

- Revizijski dnevnik za: izdajo/storno računa, zaklep/odprtje obračuna, spremembe nastavitev, prijave.
- Izdanih računov in zaklenjenih obračunov ni mogoče urejati ali trajno izbrisati (tudi ne z »varnim brisanjem«).
- PDF-ji v zasebnem `storage`, prenos samo prijavljenemu uporabniku.
- Skrivnosti (Google ključ ipd.) izven `public/`.

## 4. Pravila za račune (zakon, Slovenija)

Izdajatelj ni zavezanec za DDV. Račun mora vsebovati najmanj: datum izdaje, zaporedno številko, firmo in sedež izdajatelja, količino in vrsto storitev, ceno in skupno vrednost (brez DDV), opombo »DDV ni obračunan na podlagi 1. odstavka 94. člena ZDDV-1.«. Hramba 10 let od konca leta.

- **Številčenje:** `N/LLLL` (npr. `34/2026`), zaporedno po letu. Številka se dodeli **šele ob izdaji**, v transakciji baze (brez lukenj, brez podvojitev). Začetna številka se nastavi enkrat ob prehodu. **ODPRTO:** zadnja izdana v Excelu je 33/2026 (17. 11. 2026); potrdi začetno številko tik pred zagonom.
- Stanja: osnutek → izdan → plačan; izdan → storniran (z razlogom). Zapadlost = izdan in rok plačila mimo.
- PDF se ob izdaji **shrani kot datoteka** in se ne generira znova.
- Polja za kasnejši e-račun (e-SLOG 2.0) naj obstajajo že zdaj: davčna št. in status DDV kupca, enota mere, datum zapadlosti, referenca plačila, obdobje opravljanja storitve.
- **Od 1. 1. 2028** (ZIERDED) računov podjetjem ni dovoljeno pošiljati kot PDF po e-pošti; obvezen bo e-račun (e-SLOG 2.0 ali EN 16931) prek ponudnika e-poti, Peppol ali FURS miniBLAGAJNE. To je Faza 5, ne zdaj. Računi fizičnim osebam ostanejo PDF.

### Oblika PDF računa (posnemaj `LKPhoto_..._Proplus.pdf`)

- Levo zgoraj: »Foto in video storitve, Luka Kotnik s.p.«, Kantetova ulica 50, 1000 Ljubljana, Dav. št. 37296906; Matična št. 8757763000, TRR DE13 1001 1001 2627 3932 81 (N26 Bank GmbH, BIC NTSBDEB1XXX), telefon, e-pošta. (Vse iz nastavitev, ne v kodi.)
- Desno zgoraj: Račun št., Kraj in datum, Rok plačila, Opr. storitve (datum ali obdobje).
- Prejemnik: naziv, naslov, pošta; **»ID za DDV: SI…« samo če je kupec zavezanec, sicer »Davčna št.: …«** (Excel to zdaj dela narobe).
- »Zadeva: …«
- Tabela: Storitev | Enota | Cena na enoto v EUR | Št. enot | Cena skupaj.
- Skupni znesek, Popust, Končni znesek.
- Besedilo o plačilu: »Prosim vas, da navedeni znesek poravnate na TRR … v roku, v nasprotnem primeru si **pridržujem** pravico zaračunati zamudne obresti« (v Excelu je napaka »pridružujem«).
- Opomba o DDV + »Izjavljam, da nisem zavezanec za DDV«.
- Podpis (slika iz nastavitev), »Poslujem brez žiga«, noga s podatki podjetja.
- **Novo:** UPN QR koda.

### UPN QR

- Knjižnica `datalinx/php-upn-qr-generator` (2.x, PHP ^8.1, Bacon QR).
- Ime prejemnika v QR: **»Luka Kotnik«** (imetnik računa pri N26; banke preverjajo ujemanje imena in IBAN – VoP).
- IBAN je nemški (DE…). UPN podpira prejemnike v SEPA, a pred prvim pravim računom preizkusi skeniranje z vsaj 3 slovenskimi bančnimi aplikacijami. Pripravi testno stran s QR za 1,00 €.
- Referenca: RF (ISO 11649), izračunana iz številke računa. Koda namena: npr. `OTHR` ali `GDSV` – predlagaj.
- Opcijsko EPC QR (GiroCode) kot druga koda – ne v Fazi 1.

## 5. Podatkovni model (predlog, prilagodi)

| Entiteta | Ključna polja |
| --- | --- |
| customers | naziv, naslov, pošta, država, davčna št., is_vat_payer, is_natural_person, email_for_invoices, opomba, archived |
| price_items | ime, enota, cena (cent), kategorija, active; **ime + enota enolična** |
| invoices | number (nullable do izdaje), year, seq, status, issue_date, due_date, service_from, service_to, subject, customer snapshot (JSON), discount_percent, total_cents, rf_reference, pdf_path, issued_at, cancelled_at, cancel_reason, source (manual/statement/quote) |
| invoice_lines | invoice_id, price_item_id (nullable), opis, enota, cena (zamrznjena), količina, popust, znesek |
| billing_rules | customer_id, period_start_day (16), unit (termin), price, line_description, statement_number_pattern (`T{MM}{YYYY}-PROPLUS`) |
| work_entries | date, customer_id, worked (bool), rota_position (1/2/3), description, hours (nullable), calendar_event_id (nullable), status (suggested/confirmed), calendar_changed (bool) |
| statements | customer_id, period_from, period_to, number, status (draft/locked), pdf_path, invoice_id |
| quotes, quote_lines | number `P-LLLL-NNN`, customer, valid_until, status (osnutek/poslana/sprejeta/zavrnjena/potekla), popust, opomba, vrstice z zamrznjeno ceno |
| settings | podatki podjetja, IBAN, BIC, ime imetnika za QR, privzeti rok plačila (30 dni), besedila noge/opomb, slika podpisa, začetna številka računa |

Naročnik se na računu shrani kot posnetek (snapshot), da kasnejša sprememba naslova ne spremeni starih računov.

## 6. Uvoz iz Excela (Faza 1)

- **Naročniki** (list »Seznam naročnikov«, B:E): odstrani nevidne presledke (`\xa0`), `ID za DDV` z »SI« → is_vat_payer = true; številka brez »SI« (5 primerov, npr. 91098769) → davčna št., is_vat_payer = false.
- **Cenik** (list »Cenik storitev«, B:D): 7 imen se ponovi z različnimi cenami/enotami (npr. »Fotografiranje - Poročno« 4×, »Fotografiranje - Dogodek« dogodek/dan, »Obdelava fotografij - …« projekt/fotografija/ura). VLOOKUP v Excelu zato vrača napačne cene. Pri uvozu pokaži seznam konfliktov in mi jih daj razrešiti (preimenuj ali združi). 9 postavk nima cene → uvozi kot neaktivne. Enkratne postavke (npr. »Obračun honorarjev Gasilec – feb26«) predlagaj za arhiv.
- Uvoz s predogledom in potrditvijo, po vzoru uvoza v OMARI.
- **ODPRTO:** ali uvoziti tudi stare izdane račune (od 2020) kot zgodovino.

## 7. Evidenca dela in obračun PRO PLUS (Faza 2)

- Obdobje: od 16. v mesecu do 15. naslednjega meseca. Obračun ima vrstico za **vsak** dan obdobja: Datum | Delal (0/1) | Naloga (`{mesto}., {opis}`, npr. »1., popkast, svet«).
- Mesto v vrsti dežurstva (1, 2, 3) se menja **vsak ponedeljek** po zaporedju 3 → 2 → 1 → 3. Sidro: teden od 19. 10. 2026 = 2, od 26. 10. 2026 = 1, od 2. 11. 2026 = 3. Predizpolni samodejno, ročno spremenljivo.
- Dnevi z 0 se izpišejo (moja izbira), nastavitev za izklop.
- Cena 130 € za termin (iz pravila, zamrzne se ob zaklepu obračuna).
- Številka obračuna: `T{MM}{YYYY}-PROPLUS` (npr. T112026-PROPLUS za obdobje 16. 10.–15. 11. 2026, datum 15. 11. 2026).
- PDF obračuna posnema `T112026-PROPLUS.pdf` (tabela dni, blok »Obračun: Št. dni dela, Skupaj eur«, podpis).
- Gumb »Ustvari račun«: osnutek računa z eno vrstico »Fotografiranje - Pro Plus«, enota termin, 130 €, količina = št. dni, zadeva = »{Mesec} {Leto}«, opr. storitve = obdobje, povezava na obračun.
- Zaklenjen obračun se lahko ponovno odpre samo z razlogom (dnevnik), dokler račun ni izdan.
- Kontrola: november 2026 = 18 dni × 130 € = 2.340,00 €.

## 8. Ponudbe (Faza 3)

Ponudba iz cenika ali prostih vrstic, popust na vrstico ali skupaj, rok veljavnosti, opomba, PDF v obliki računa (z opombo o DDV), pošiljanje po e-pošti, gumb »Pretvori v račun«. Najem opreme = postavka »Najem opreme« s prosto ceno (Pisarna ne vidi opreme v OMARI).
**ODPRTO:** pogoji na ponudbi (avans, odpoved, avtorske pravice).

## 9. Google koledar (Faza 4)

- Način: Google **servisni račun** (Calendar API, samo branje), koledar deljen s servisnim računom. Paket `spatie/laravel-google-calendar` ali neposredno `google/apiclient` – predlagaj (pazi na velikost zip paketa).
- Koledar je **glavni** koledar uporabnika → servisni račun vidi tudi zasebne dogodke. Shrani samo dogodke z naslovom, ki se začne s `24ur -`; ostalih ne shranjuj in ne logiraj. Shrani samo naslov, čas, kraj, ID dogodka.
- Besedilo za `24ur - ` → opis naloge. Več dogodkov na isti dan = en termin.
- Novi dogodki → predlogi (»Dodaj v evidenco« / »Prezri«), nič se ne vpiše samo. Sprememba v koledarju po potrditvi → oznaka »koledar se razlikuje«.
- Enkraten uvoz od 1. 1. 2020 (≈ 80 mesecev): artisan ukaz po mesecih prek crona, s prikazom napredka; stari dnevi = potrjena zgodovina, brez obračunov/računov.
- Sinhronizacija prek crona na 15–60 min (inkrementalno, sync token).
- **ODPRTO:** ali so v koledarju tudi dnevi dežurstva, ko nisem delal.

## 10. Kasneje

- Faza 5 (odločitev junij 2027, izvedba do 1. 12. 2027): izvoz e-SLOG 2.0 XML in pošiljanje e-računov podjetjem.
- Letni izvoz: XLSX knjiga izdanih računov + ZIP vseh PDF-jev.
- **ODPRTO:** letni pregled prihodkov po naročnikih (za napoved dohodnine).
- Uvoz bančnega izpiska N26 (CSV) za označevanje plačanih računov; opomini za zapadle račune v jutranjem e-poštnem povzetku.

## 11. Vrstni red

1. **Faza 1 – Temelji in računi:** projekt, namestitev, prijava + 2FA, dnevnik, varnostne kopije, nastavitve, naročniki + cenik (uvoz), računi (osnutek → izdaja → PDF + UPN QR → e-pošta), seznam računov s stanji, testna stran za QR.
2. **Faza 2 – Evidenca in obračun PRO PLUS** (prvič vzporedno z Excelom za obdobje 16. 12. 2026–15. 1. 2027).
3. **Faza 3 – Ponudbe.**
4. **Faza 4 – Google koledar.**
5. **Faza 5 – E-računi.**

Vsaka faza: testi (Pest), posodobljen »What's new« / Help, zip paket za namestitev.

---

## Odločitve po pogovoru (1. 12. 2026)

- Vmesnik v slovenščini. Koda OMARE se ne prevzema – Pisarna je napisana na novo.
- UPN QR koda namena: `SCVE` (v nastavitvah). Lastna implementacija UPN QR (knjižnica datalinx ne sprejme nemškega IBAN-a).
- Pisarna računov **ne pošilja**: lastnik izvozi PDF (ime po vzorcu `LKPhoto_{leto}_Račun_{st}-{zadeva}`) in ga pošlje sam, na različne načine.
- Ob stornu opcijsko obvestilo o stornu (PDF) za kupca – prav tako samo izvoz.
- Stari računi (od 2020) se v Fazi 1 ne uvažajo.
- Začetna številka 34/2026 (zadnja v Excelu 33/2026) – potrdi tik pred zagonom.
- Zneski na dokumentih v slovenski obliki: 2.340,00 €.
- Pogoji na ponudbi, dežurni dnevi brez dela v koledarju, letni pregled prihodkov: odločitev v ustrezni fazi (letni pregled: da).
- **8. 12. 2026:** 2FA odstranjena na željo lastnika – prijava z e-naslovom in geslom (omejitev poskusov ostane).
