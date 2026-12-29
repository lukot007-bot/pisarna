<x-app-layout title="Pomoč">
    <h1 class="page mb-4">Pomoč in novosti</h1>
    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        <div class="card space-y-4 text-sm lg:col-span-2">
            <h2 class="sec text-lg">Kako deluje</h2>
            <div>
                <h3 class="font-semibold">Računi</h3>
                <ol class="ml-5 list-decimal space-y-1 text-ink">
                    <li><strong>Osnutek</strong>: izberi naročnika, dodaj vrstice iz cenika (začni tipkati) ali proste vrstice. Osnutek lahko poljubno urejaš, nima še številke.</li>
                    <li><strong>Izdaja</strong>: dodeli se naslednja zaporedna številka (npr. 34/2026), podatki naročnika in podjetja se zamrznejo, PDF z UPN QR se shrani. Izdanega računa ni mogoče več urejati ali izbrisati.</li>
                    <li><strong>Izvoz</strong>: »Prenesi PDF« prenese shranjeni PDF (ime npr. <code>LKPhoto_2026_Račun_034-December_2026.pdf</code>, vzorec v Nastavitvah). Pošlješ ga sam, kakor želiš.</li>
                    <li><strong>Plačilo</strong>: ko denar prispe, označi račun kot plačan z datumom plačila. Račun po roku plačila brez oznake je <em>zapadel</em>.</li>
                    <li><strong>Napaka na računu</strong>: storniraj ga z razlogom (obdrži številko, ostane v evidenci) in izdaj nov račun. Ob stornu lahko pripraviš obvestilo o stornu za kupca.</li>
                </ol>
            </div>
            <div>
                <h3 class="font-semibold">Evidenca dela in obračun PRO PLUS</h3>
                <ol class="ml-5 list-decimal space-y-1 text-ink">
                    <li><strong>Evidenca</strong> prikaže trenutno obdobje (16. – 15.). Za vsak dan, ko si delal, obkljukaj »Delal« in vpiši opis (npr. »popkast, svet«). Mesto v vrsti je predizpolnjeno; po potrebi ga spremeni.</li>
                    <li>Ob koncu obdobja <strong>Zakleni obračun</strong> – dnevi in cena 130 € se zamrznejo, shrani se PDF obračuna.</li>
                    <li><strong>Ustvari račun</strong> pripravi osnutek (»Fotografiranje - Pro Plus«, termin, št. dni). Preveri ga in izdaj.</li>
                    <li>Če je treba kaj popraviti: <strong>Odpri obračun</strong> z razlogom (dokler račun ni izdan; osnutek računa se izbriše).</li>
                </ol>
            </div>
            <div>
                <h3 class="font-semibold">Astera</h3>
                <ol class="ml-5 list-decimal space-y-1 text-ink">
                    <li>Vsak dogodek vpiši v <strong>Astera → Nov dogodek</strong> (»Shrani in dodaj naslednjega« za več zapored).</li>
                    <li>Ko pošiljaš evidenco: izberi obdobje (privzeto vsi neobračunani), preveri seznam in klikni <strong>Zabeleži obračun</strong>. Prenesi PDF in ga pošlji.</li>
                    <li>Ko Astera sporoči znesek, ga vpiši v obračun. »Pripravi osnutek računa« naredi račun z eno vrstico za to obdobje.</li>
                    <li>Obračunanih dogodkov ni mogoče spreminjati. Če je bil obračun napačen, ga razveljavi (dokler ni povezan z računom).</li>
                </ol>
            </div>
            <div>
                <h3 class="font-semibold">Ponudbe</h3>
                <p class="text-ink">Ponudbe → Nova ponudba. Najem opreme dodaš kot postavko »Najem opreme« s prosto ceno. PDF preneseš in pošlješ sam, nato ponudbo označiš kot poslano.
                    Ko jo naročnik sprejme, »Pretvori v račun« pripravi osnutek računa z istimi vrsticami. Privzete pogoje urediš v Nastavitvah (razdelek Ponudbe).</p>
            </div>
            <div>
                <h3 class="font-semibold">Pravila</h3>
                <ul class="ml-5 list-disc space-y-1 text-ink">
                    <li>Številke so zaporedne po letu, brez lukenj. Datum izdaje ne sme biti pred datumom zadnjega izdanega računa.</li>
                    <li>Na računu je »ID za DDV: SI…« samo pri zavezancih za DDV, sicer »Davčna št.: …«.</li>
                    <li>Računi se hranijo 10 let od konca leta izdaje – Pisarna jih ne briše.</li>
                    <li>Od 1. 1. 2028 bodo računi podjetjem obvezno e-računi (to pride v Fazi 5).</li>
                </ul>
            </div>
            <div>
                <h3 class="font-semibold">Varnost</h3>
                <ul class="ml-5 list-disc space-y-1 text-ink">
                    <li>Prijava z e-naslovom in geslom (po 5 napačnih poskusih se prijava za minuto zaklene). Pozabljeno geslo: na strežniku <code>php artisan pisarna:user</code>.</li>
                    <li>Varnostna kopija se naredi vsako noč (baza + PDF-ji) in se preveri. Stanje vidiš na Pregledu.</li>
                    <li>Vse pomembne spremembe so v <a class="link" href="{{ route('audit.index') }}">dnevniku</a>.</li>
                </ul>
            </div>
        </div>
        <div class="card text-sm">
            <h2 class="sec mb-3 text-lg">Kaj je novega</h2>
            <h3 class="font-semibold">0.9.1</h3>
            <ul class="mb-3 ml-5 list-disc space-y-1 text-ink">
                <li>Dokumenti (PDF): ime podjetja v podpisu je v eni vrstici, opomba o DDV na ponudbi je nad podpisom, noga ima tanko črto in IBAN v skupinah po štiri (že izdani računi ohranijo shranjen PDF)</li>
            </ul>
            <h3 class="font-semibold">0.9.0</h3>
            <ul class="mb-3 ml-5 list-disc space-y-1 text-ink">
                <li>Pregled: kartica »Pragovi« – prihodki za DDV (zadnjih 12 mesecev in tekoče leto) in za normirance (lani, povprečje dveh let); opozorilo pri 80 %. Meje so v nastavitvah.</li>
                <li>Nova stran Arhiv (Več → Arhiv): knjiga izdanih računov za leto (Excel, s storniranimi in seštevkom) in ZIP z vsemi PDF-ji za 10-letno hrambo; januarja opomnik na pregledu</li>
                <li>Uvoz preteklih računov iz Excelove evidence prihodkov (Arhiv → Uvoz) – štejejo v prihodke, pragove in knjigo, ne vplivajo na številčenje</li>
            </ul>
            <h3 class="font-semibold">0.8.0</h3>
            <ul class="mb-3 ml-5 list-disc space-y-1 text-ink">
                <li>Cenik: urejanje kar v seznamu (klik na ime), aktiviraj/deaktiviraj z enim klikom, izbris, hitro dodajanje na vrhu in skupna dejanja za izbrane postavke</li>
                <li>Račun in ponudba: pri vrstici, ki je ni v ceniku, označi »Dodaj v cenik« – postavka se doda ob shranjevanju</li>
                <li>Popravek: postavke z izdanih računov ni bilo mogoče izbrisati (napaka 500) – zdaj jo lahko deaktiviraš</li>
            </ul>
            <h3 class="font-semibold">0.7.3</h3>
            <ul class="mb-3 ml-5 list-disc space-y-1 text-ink">
                <li>Obračun PRO PLUS (PDF): tudi število dni dela je manjše – povzetek je zdaj v celoti umirjen</li>
            </ul>
            <h3 class="font-semibold">0.7.2</h3>
            <ul class="mb-3 ml-5 list-disc space-y-1 text-ink">
                <li>Obračun PRO PLUS (PDF): cena na termin in znesek sta manjša in umirjena, v ospredju je število dni dela (že zaklenjeni obračuni ohranijo shranjen PDF)</li>
            </ul>
            <h3 class="font-semibold">0.7.1</h3>
            <ul class="mb-3 ml-5 list-disc space-y-1 text-ink">
                <li>Telefon: strani računa, ponudbe, evidence in pregleda niso več preširoke (prej se je pogled oddaljil in gumbi so bili težko dosegljivi)</li>
                <li>Pregled ne opominja več na zaklep prejšnjega obdobja PRO PLUS, če v njem ni vpisanega dela</li>
                <li>Pravilne slovenske oblike (1 dogodek, 2 dogodka, 3 dnevi …) in slovensko oštevilčenje strani v seznamih</li>
                <li>Slovenski naslovi strani za naročnike in cenik (/narocniki/nov, …/uredi)</li>
            </ul>
            <h3 class="font-semibold">0.7.0</h3>
            <ul class="mb-3 ml-5 list-disc space-y-1 text-ink">
                <li>Dvostopenjska prijava (2FA) je odstranjena – prijava samo z e-naslovom in geslom</li>
            </ul>
            <h3 class="font-semibold">0.6.2</h3>
            <ul class="mb-3 ml-5 list-disc space-y-1 text-ink">
                <li>Popravek: predogledi PDF so po posodobitvi vračali napako 500 (manjkala je mapa za pisave) – Pisarna jo zdaj ustvari sama</li>
            </ul>
            <h3 class="font-semibold">0.6.1</h3>
            <ul class="mb-3 ml-5 list-disc space-y-1 text-ink">
                <li>Nova oblika obračuna PRO PLUS: povzetek (dni dela, cena, skupaj) na vrhu, nato vsi dnevi z dnevom v tednu in mestom v vrsti</li>
            </ul>
            <h3 class="font-semibold">0.6.0 – nova oblika dokumentov</h3>
            <ul class="mb-3 ml-5 list-disc space-y-1 text-ink">
                <li>Vsi izvoženi dokumenti v slogu »Klasika« (pisava Exo 2, zelena črta): račun, obvestilo o stornu, ponudba, obračun PRO PLUS, evidenca Astera</li>
                <li>Že izdani računi ostanejo v prvotni obliki (njihov PDF se ne ustvari znova)</li>
            </ul>
            <h3 class="font-semibold">0.5.1</h3>
            <ul class="mb-3 ml-5 list-disc space-y-1 text-ink">
                <li>Astera: razvrščanje seznama od najstarejšega ali najnovejšega dogodka (izbira se zapomni)</li>
            </ul>
            <h3 class="font-semibold">0.5.0 – Astera</h3>
            <ul class="mb-3 ml-5 list-disc space-y-1 text-ink">
                <li>Nov zavihek ASTERA: evidenca dogodkov (ID 26_LK_FE…, ure in km se izračunajo sami)</li>
                <li>Izbira poljubnega obdobja, izvoz evidence v PDF</li>
                <li>»Zabeleži obračun«: shrani poslani PDF, zaklene dogodke; nato vpišeš znesek in po želji pripraviš osnutek računa</li>
                <li>Uvoz dosedanje Excel evidence s preteklimi obračuni</li>
                <li>Zavihek Evidenca se zdaj imenuje PRO PLUS</li>
            </ul>
            <h3 class="font-semibold">0.4.2</h3>
            <ul class="mb-3 ml-5 list-disc space-y-1 text-ink">
                <li>Popravek: ponovno shranjevanje evidence je javilo napako 500</li>
            </ul>
            <h3 class="font-semibold">0.4.1</h3>
            <ul class="mb-3 ml-5 list-disc space-y-1 text-ink">
                <li>Obrazec računa in ponudbe na telefonu: vrstice kot kartice, izbira iz cenika, stalno viden končni znesek in gumb Shrani</li>
            </ul>
            <h3 class="font-semibold">0.4.0 – nov izgled</h3>
            <ul class="mb-3 ml-5 list-disc space-y-1 text-ink">
                <li>Oblika po vzoru OMARE (pisava Exo 2), lastna barvna shema: gozdno zelena, oker za opozorila</li>
                <li>Nova začetna stran: »Za urediti«, odprti računi, tekoče obdobje PRO PLUS, stanje kopij</li>
                <li>Na telefonu spodnja vrstica z zavihki in gumbom za nov račun; seznami kot kartice</li>
                <li>Stran »Več« z vsemi orodji in nastavitvami na enem mestu</li>
            </ul>
            <h3 class="font-semibold">0.3.0 – Faza 3</h3>
            <ul class="mb-3 ml-5 list-disc space-y-1 text-ink">
                <li>Ponudbe (P-LLLL-NNN): vrstice iz cenika ali proste, popust na vrstico ali skupaj, veljavnost, opomba in pogoji</li>
                <li>PDF ponudbe v obliki računa, ime npr. LKPhoto_2027_Ponudba_001-….pdf</li>
                <li>Stanja: osnutek, poslana, sprejeta, zavrnjena; poslana po roku = potekla</li>
                <li>»Pretvori v račun« in »Kopiraj«</li>
                <li>Privzeti pogoji na ponudbi v Nastavitvah</li>
            </ul>
            <h3 class="font-semibold">0.2.0 – Faza 2</h3>
            <ul class="mb-3 ml-5 list-disc space-y-1 text-ink">
                <li>Evidenca dela PRO PLUS: vsak dan obdobja 16.–15., mesto v dežurstvu se predizpolni (3 → 2 → 1, menjava ob ponedeljkih)</li>
                <li>Zaklep obračuna zamrzne dneve in ceno ter shrani PDF (T{MM}{LLLL}-PROPLUS)</li>
                <li>»Ustvari račun« iz zaklenjenega obračuna</li>
                <li>Ponovno odprtje obračuna samo z razlogom, dokler račun ni izdan</li>
                <li>Pregled prihodkov po naročnikih in mesecih (za napoved dohodnine)</li>
            </ul>
            <h3 class="font-semibold">0.1.3</h3>
            <ul class="mb-3 ml-5 list-disc space-y-1 text-ink">
                <li>Posodobitev deluje tudi na strežniku brez /dev/fd</li>
                <li>Brez proc_open ukaz pisarna:user ustvari naključno geslo (vnos ne bi bil skrit)</li>
            </ul>
            <h3 class="font-semibold">0.1.2</h3>
            <ul class="mb-3 ml-5 list-disc space-y-1 text-ink">
                <li>Namestitev in posodobitev prek cPanel Terminala (bash), s samodejno vrnitvijo ob napaki</li>
                <li>Nočna varnostna kopija deluje tudi brez exec/proc_open</li>
            </ul>
            <h3 class="font-semibold">0.1.1</h3>
            <ul class="mb-3 ml-5 list-disc space-y-1 text-ink">
                <li>Računi se ne pošiljajo iz Pisarne – »Prenesi PDF« z imenom po dosedanjem vzorcu</li>
                <li>Povezava za prenos PDF v seznamu računov</li>
            </ul>
            <h3 class="font-semibold">0.1.0 – Faza 1</h3>
            <ul class="ml-5 list-disc space-y-1 text-ink">
                <li>Prijava z obvezno 2FA in obnovitvenimi kodami</li>
                <li>Naročniki in cenik, uvoz iz Excela s predogledom</li>
                <li>Računi: osnutek → izdaja → plačan / storniran</li>
                <li>PDF v obliki dosedanjega računa + UPN QR koda</li>
                <li>Revizijski dnevnik, nočne preverjene varnostne kopije</li>
                <li>Testna stran za UPN QR</li>
            </ul>
        </div>
    </div>
</x-app-layout>
