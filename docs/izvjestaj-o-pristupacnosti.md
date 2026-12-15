# Izvještaj o pristupačnosti

**Digitalni registar udruga za mlade, Grad Rijeka / Savjet mladih Grada Rijeke**

Datum procjene: 20. studenoga 2026. Podloga: Zahtjev v2, točka 8. (Dizajn i digitalna pristupačnost). Predmet procjene: dodatak Registar udruga, verzija 0.1.3, testna instalacija, stanje podataka od 20. studenoga 2026. (216 javno objavljenih udruga). Izmjene sučelja u verzijama 0.1.6 (28. 11.) , 0.1.7, 0.1.8 i 0.1.9 (13. 12.) te 0.1.10 i 0.1.11 (15. 12.), napravljene na zahtjev naručitelja, ponovno su provjerene automatiziranom provjerom (axe) i tipkovnicom; promjene su upisane uz kriterij 2.5.7 i u popis testiranja čitačem zaslona.

## 1. Sažetak

**Opseg.** Javno sučelje Registra (naslovnica s popisom, filterima i kartom, profil udruge, stranica Otvoreni podaci, postavke pristupačnosti) te administrativni zasloni koje je izradio izvođač (uređivanje udruge, popis udruga, uvoz, izvoz, statistika, zapis aktivnosti, postavke). Osnovni zasloni sustava WordPress nisu predmet ovog izvještaja.

**Metoda.** Automatizirane provjere (axe-core 4.10.2 u 46 stanja javnog sučelja, Lighthouse 13.6.0 u 6 mjerenja), skriptirano ručno testiranje (rad samo tipkovnicom, vidljivost i zaklonjenost fokusa, Esc, poveznice za preskakanje, naslovi i orijentiri, naziv elemenata, veličina ciljeva, reflow pri 320 px, razmak teksta, smanjeno gibanje) i mjerenje kontrasta na stvarnim slikama zaslona. Provjera je rađena prema WCAG 2.2 razine AA, a zakonska osnova (EN 301 549) poziva se na WCAG 2.1 AA.

**Ukupni rezultat.** Automatizirani alati ne pronalaze nijedan propust u osnovnim stanjima (axe: 0 povreda u 45 od 46 stanja javnog sučelja i 0 povreda na svih 18 zaslona administracije, Lighthouse: 100/100 na svim mjerenjima). Ručno testiranje ne pronalazi nijedan kriterij koji nije ili je samo djelomično zadovoljen u ispitanom opsegu. Od 55 kriterija razine A i AA, 41 je zadovoljeno, 0 djelomično, 0 nije zadovoljeno, a 14 nije primjenjivo (tablica u poglavlju 4.2). Ocjena: **usklađeno** s WCAG 2.2 AA u ispitanom opsegu, uz ograničenja iz poglavlja 3.3 i 6, u prvom redu: **testiranje čitačem zaslona još nije provedeno** i bez njega se ne može tvrditi potpuna pristupačnost.

Prva verzija procjene (dodatak 0.1.2, 20. studenoga 2026.) imala je 6 djelomično zadovoljenih kriterija (1.3.1, 3.3.2, 4.1.2, 1.4.3, 1.4.10, 2.5.8). Svi su otklonjeni u dodatku 0.1.3 i ponovno provjereni istim alatima, stanjima i širinama (poglavlje 5). Jedna napomena ostaje: axe u stanju potpuno otvorenog popisa na mobitelu (ladica preko cijele karte) prijavlja djelomično zaklonjene gumbe karte; ladica ih tada namjerno prekriva, a fokus tipkovnicom ih odmah otkriva (poglavlje 4.2, kriterij 2.5.8).

**Što ovaj izvještaj nije.** Ovo je vlastita procjena izvođača na temelju automatiziranih i ručnih provjera. Nije neovisna revizija akreditirane treće strane niti certifikacija pristupačnosti, što je u skladu s ponudom (točka 4.) i zahtjevom (točka 8.). **Testiranje čitačem zaslona nije provedeno**: u poglavlju 8. nalazi se protokol koji treba ispuniti prije primopredaje. Do tada se tvrdnje o kompatibilnosti s čitačima zaslona temelje samo na pregledu stabla pristupačnosti u pregledniku, što je približna provjera, a ne zamjena za test čitačem.

## 2. Opseg

### 2.1. Adrese i zasloni

Testna instalacija: lokalno razvojno okruženje (`plugin/dev`, http://localhost:8790/), isti dodatak i isti podaci.

| Zaslon | Adresa | Stanja |
|---|---|---|
| Naslovnica (popis, filteri, karta) | `/` | početno, filteri otvoreni (dijalog), odabran interes (Sport), izbornik Kontakt otvoren, skočni prozor karte, popis kao ladica odozdo (mobitel), karta preko cijelog zaslona |
| Profil udruge | `/udruga/aiesec-rijeka-medunarodna-udruga-studenata/` (uzorak, ostali profili koriste isti predložak) | početno, upute i mini-karta |
| Otvoreni podaci | `/#/otvoreni-podaci` | početno, preuzimanje CSV i JSON tipkovnicom, izravne adrese CSV, JSON i XLSX |
| Postavke pristupačnosti | gumb "Pristupačnost" u zaglavlju | dijalog, veličina teksta A, A+, A++, visoki kontrast, lakše čitanje, podcrtane poveznice, bez animacija, veliki pokazivač |
| Administracija (dodatak) | `/wp-admin/` | uređivanje udruge (meta okviri: logo i fotografija, podaci, lokacija, kategorije), popis udruga, Uvoz, Izvoz, Statistika, Zapis aktivnosti, Postavke, popis taksonomija |

Širine zaslona: 375 px (mobitel), 768 px (tablet), 1440 px (računalo). Dodatno 320 px i 320 x 256 px (ekvivalent povećanja 400 %), te niz širina od 760 do 1100 px za provjeru zaglavlja uz veći tekst.

### 2.2. Verzije i okruženje

| Stavka | Vrijednost |
|---|---|
| Dodatak Registar udruga | 0.1.3 |
| Chromium (glavni preglednik testiranja) | 151.0.7922.34 (Playwright 1.62.0) |
| Firefox (kontrolni prolaz axe) | 153.0 (Playwright) |
| WebKit (kontrolni prolaz axe) | 26.5 (Playwright; to nije Safari, ali koristi isti pogon) |
| Podaci | 216 javno objavljenih udruga, 154 s oznakom na karti, 0 logotipa i 0 naslovnih fotografija u podacima |

Isključeno iz opsega: osnovni zasloni sustava WordPress (prijava `/wp-login.php`, nadzorna ploča, osnovni popisi i uređivač izvan naših meta okvira), poveznice na vanjske stranice (mojarijeka.hr, OpenStreetMap), podloga karte kao slika (OpenStreetMap pločice), preuzete datoteke (CSV, JSON, XLSX nisu HTML dokumenti), PDF dokumenata nema.

## 3. Metodologija

### 3.1. Automatizirani alati

| Oznaka | Alat | Verzija | Primjena |
|---|---|---|---|
| A | axe-core | 4.10.2 | oznake wcag2a, wcag2aa, wcag21a, wcag21aa, wcag22aa; 46 pokretanja javnog sučelja (3 širine x 15 stanja + ladica na mobitelu), 18 pokretanja na administraciji (9 zaslona x 2 širine), kontrolno u Firefoxu i WebKitu na naslovnici i profilu |
| L | Lighthouse (kategorija Pristupačnost) | 13.6.0 | naslovnica, profil, Otvoreni podaci, mobilni i računalni profil (6 mjerenja) |

Automatizirani alati pokrivaju samo dio kriterija. Njihovi rezultati "potrebna ručna provjera" (npr. kontrast teksta na prijelazu boja i na karti) provjereni su zasebnim mjerenjem (oznaka P).

### 3.2. Ručno (skriptirano) testiranje

| Oznaka | Provjera |
|---|---|
| T | Rad samo tipkovnicom: prolaz kroz sve tab-stope (627 na naslovnici, 27 na profilu, 14 na Otvorenim podacima), poveznice za preskakanje, glavni zadaci (pretraga, filteri, otvaranje profila, upravljanje kartom, preuzimanje podataka), Esc u dijalozima, skočnom prozoru i izborniku, hvatanje fokusa u dijalozima, povratak fokusa |
| F | Vidljivost fokusa (usporedba slike s fokusom i bez njega) i zaklonjenost fokusa (je li element pod drugim elementom) |
| N | Pregled stabla pristupačnosti (uloge, nazivi, stanja, naslovi, orijentiri) iz preglednika; približna zamjena za čitač zaslona |
| V | Veličina ciljeva (24 x 24 px ili razmak) i mjerenje razmaka |
| R | Reflow pri 320 px i 320 x 256 px, povećanje teksta na 200 %, nadjačavanje razmaka teksta (visina retka 1,5, razmak slova 0,12 em, razmak riječi 0,16 em, odlomci 2 em), vlastito povećanje teksta A+ i A++ |
| M | Smanjeno gibanje (preferencija sustava i vlastita sklopka "Bez animacija") |
| P | Kontrast mjeren na slici zaslona ispod stvarnog teksta (prijelazi boja, tekst na karti) |
| K | Funkcionalna provjera upravljanja kartom gumbima (promjena prikaza karte nakon pritiska svakog gumba na 375 i 1440 px) |
| D | Administracija: prijava administratorom testne instalacije, axe na svim našim zaslonima, pregled oznaka polja i tipkovnički prolaz kroz meta okvire |

### 3.3. Što nije uključeno

* **Neovisna revizija ili certifikacija** akreditirane treće strane nije dio ponude niti ugovora i nije provedena.
* **Testiranje čitačima zaslona** (NVDA, JAWS, VoiceOver, TalkBack) nije provedeno; vidi poglavlje 8.
* Testiranje na stvarnim mobilnim uređajima (dodir, pokreti, dvoprstno zumiranje, TalkBack), upravljanje glasom, povećala zaslona i Windows visoki kontrast (forced-colors) nisu provedeni. Mobilni prikaz simuliran je veličinom prozora u Chromiumu.
* Testiranje s korisnicima s invaliditetom.
* Procjena razumljivosti i jednostavnosti hrvatskih tekstova (jezična prosudba urednika i Grada).
* Sadržaj koji će unositi urednici (alternativni tekstovi slika, opisi udruga).

## 4. Rezultati po načelima

### 4.1. Pregled po načelima

| Načelo | Ocjena | Ukratko |
|---|---|---|
| 1. Uočljivo | Zadovoljeno | Alternative, struktura, boje i kontrast zadovoljavaju; nema vodoravnog pomaka od 320 do 1280 px na naslovnici, profilu i Otvorenim podacima, ni uz A+ i A++ (1.4.10). Kontrast uvodnih redaka izmjeren na slici zaslona (1.4.3). |
| 2. Operabilno | Zadovoljeno | Sve se može upravljati tipkovnicom, kartom se može upravljati bez povlačenja i na mobitelu (gumbi za područje, dvoklik, klik na skup, popis; 2.5.7), fokus je vidljiv i nije zaklonjen (2.4.11), skočni prozor karte ima zatvaranje 32 x 32 px i potpuno je vidljiv (2.5.8). |
| 3. Razumljivo | Zadovoljeno | `lang="hr"`, jedinstveni naslovi stranica, dosljedna navigacija, jedno označeno polje za pretragu, poruka kad nema rezultata. Ograničenje: jezik pojedinih naziva udruga (poglavlje 6). |
| 4. Robusno | Zadovoljeno | Uloge, stanja i nazivi ispravni na javnom sučelju i u administraciji (filtri u popisu označeni, karta u meta okviru ima ulogu i naziv). Preostaje sitna napomena: unutarnje platno karte u administraciji ima englesku oznaku "Map". |

### 4.2. Tablica svih kriterija WCAG 2.2 razine A i AA

Ocjene: **Zadovoljeno** (Z), **Djelomično** (D), **Nije zadovoljeno** (N), **Nije primjenjivo** (NP). Oznake dokaza odgovaraju poglavlju 3 (A axe, L Lighthouse, T tipkovnica, F fokus, N stablo pristupačnosti, V veličina ciljeva, R reflow i razmak, M gibanje, P kontrast, K karta, D administracija). Slike su u mapi `slike-pristupacnost/`. U WCAG 2.2 kriterij 4.1.1 (Parsiranje) je uklonjen i nije naveden.

#### Razina A

| Kriterij | Ocjena | Napomena | Dokaz |
|---|---|---|---|
| 1.1.1 Netekstualni sadržaj | Z | Ikone su skrivene od čitača, karta ima naziv i tekstualnu alternativu (popis), logotip bez teksta u polju dobiva rezervni opis "Logotip udruge X". U podacima trenutno nema slika pa prikaz stvarnih slika nije testiran; polja za alternativni tekst postoje u administraciji i označena su (vidi poglavlje 6). | A, N, D |
| 1.2.1 Samo zvuk i samo video (snimljeno) | NP | Nema zvuka ni videa. | N (0 elemenata video, audio, iframe) |
| 1.2.2 Titlovi (snimljeno) | NP | Nema multimedije. | N |
| 1.2.3 Zvučni opis ili medijska alternativa | NP | Nema multimedije. | N |
| 1.3.1 Informacije i odnosi | Z | Jedan h1 po prikazu, hijerarhija h2 i h3, orijentiri (zaglavlje, navigacija, glavni sadržaj, podnožje), fieldset i legend u filterima, tablica sa zaglavljima na Otvorenim podacima. Administracija: filtri u popisu udruga sada imaju oznake ("Filtriraj po gradu ili općini", "Filtriraj po interesu", "Filtriraj po lokaciji na karti"). | A, L, N, D |
| 1.3.2 Smislen slijed | Z | Redoslijed u kodu prati vizualni; popis dolazi prije karte, a za preskakanje popisa postoji poveznica "Preskoči na kartu". | T, N |
| 1.3.3 Osjetilne karakteristike | Z | Upute ne ovise samo o boji, obliku ili položaju. Pinovi su obojeni, ali svaka udruga u popisu ima tekstualne interese. | N |
| 1.4.1 Upotreba boje | Z | Odabrane kartice imaju stanje `aria-pressed` i vizualnu promjenu više od boje; veza karte i popisa ne ovisi samo o boji. | A, N |
| 1.4.2 Upravljanje zvukom | NP | Nema zvuka. | N |
| 2.1.1 Tipkovnica | Z | Sve radnje dostupne tipkovnicom, uključujući otvaranje profila, filtre, izbornik Kontakt, upravljanje kartom (gumbi i strelice kad je karta u fokusu) i preuzimanje podataka. Pinovi i skupine na karti nisu fokusirani pojedinačno; alternativa je popis, gdje svaka udruga s lokacijom ima gumb "Na karti". | T, K |
| 2.1.2 Bez zamke tipkovnice | Z | Dijalozi hvataju fokus i puštaju ga na Esc ili zatvaranje; 40 uzastopnih Tab pritisaka ostaje unutar dijaloga. | T |
| 2.1.4 Tipkovne prečice znakova | Z | Jedine prečice su tipke karte (strelice, plus i minus), aktivne samo dok je karta u fokusu. | T |
| 2.2.1 Podesivo vrijeme | NP | Nema vremenskih ograničenja na javnom sučelju. | T |
| 2.2.2 Pauziranje, zaustavljanje, skrivanje | Z | Nema automatskog gibanja, vrtuljaka ni treptanja; gibanje karte pokreće korisnik. | M |
| 2.3.1 Tri bljeska | Z | Nema bljeskova. | N |
| 2.4.1 Zaobilaženje blokova | Z | Dvije poveznice za preskakanje ("Preskoči na sadržaj", "Preskoči na kartu") su prvi tab-stopovi i vidljive na fokus; aktivacija premješta fokus i čuva postavljene filtre (provjereno s odabranim interesom: broj rezultata ostaje isti). | T |
| 2.4.2 Naslov stranice | Z | Jedinstveni naslovi po prikazu (naslov udruge, Otvoreni podaci). | N |
| 2.4.3 Redoslijed fokusa | Z | Logičan; vidi 1.3.2. Napomena: popis ima oko 600 tab-stopova, ublaženo poveznicom za preskakanje na kartu. | T |
| 2.4.4 Svrha poveznice (u kontekstu) | Z | Poveznice su opisne; gumbi u retcima imaju naziv udruge ("Kontakt: Naziv", "Na karti: Naziv"). Vanjske poveznice najavljuju otvaranje u novoj kartici (0 od 352 bez najave). | N |
| 2.5.1 Pokreti pokazivača | Z | Pomicanje i zumiranje karte imaju gumbe; ladica popisa na mobitelu ima gumb uz povlačenje. | K, T |
| 2.5.2 Poništavanje pokazivača | Z | Radnje se pokreću događajem click, ne pritiskom prema dolje (pregled ponašanja; nije testirano dodirom na uređaju). | N |
| 2.5.3 Oznaka u nazivu | Z | Pristupačni naziv logotipa "mojarijeka, početna stranica registra" počinje vidljivim tekstom (ispravljeno u razvoju, vidi poglavlje 5). | N, L |
| 2.5.4 Aktiviranje pokretom | NP | Ne koristi se pokret uređaja. | N |
| 3.1.1 Jezik stranice | Z | `lang="hr"`. | A |
| 3.2.1 Pri fokusu | Z | Fokus ne pokreće promjenu konteksta. | T |
| 3.2.2 Pri unosu | Z | Pretraga i filteri mijenjaju rezultate na istoj stranici, uz obavijest o broju rezultata, bez promjene konteksta. | T |
| 3.2.6 Dosljedna pomoć | Z | Obavijest o greškama i povratni kontakt ("Vidiš grešku? Javi se na mojarijeka.hr") nalaze se na istom mjestu u podnožju svih prikaza. | N |
| 3.3.1 Prepoznavanje pogreške | NP | Javni obrasci ne postoje (jedno polje za pretragu bez validacije); poruka "Nema udruga za ovaj odabir" prikazuje se kad nema rezultata. Administracija ima poruke provjere pri spremanju. | T, D |
| 3.3.2 Oznake ili upute | Z | Javno polje za pretragu i sva polja u meta okvirima imaju oznake i upute; filtri u administracijskom popisu sada imaju oznake. | A, D |
| 3.3.7 Suvišan unos | NP | Nema višekoračnih postupaka ni ponovljenog unosa. | N |
| 4.1.2 Naziv, uloga, vrijednost | Z | Gumbi imaju `aria-pressed`, `aria-expanded`, prekidači `aria-checked`, dijalozi imaju naziv. Administracija: karta u meta okviru lokacije ima ulogu region i naziv "Karta za postavljanje lokacije", gumbi zumiranja "Približi" i "Udalji". Napomena: unutarnje platno karte (biblioteka MapLibre) zadržava englesku oznaku "Map". | A, N, D |

#### Razina AA

| Kriterij | Ocjena | Napomena | Dokaz |
|---|---|---|---|
| 1.2.4 Titlovi uživo | NP | Nema multimedije. | N |
| 1.2.5 Zvučni opis (snimljeno) | NP | Nema multimedije. | N |
| 1.3.4 Orijentacija | Z | Nema zaključavanja orijentacije. | N |
| 1.3.5 Svrha unosa | NP | Nema polja koja prikupljaju osobne podatke (samo pretraga). | N |
| 1.4.3 Kontrast (minimum) | Z | Uvodni retci su bijeli, a prijelaz je tamniji ispod 1280 px. Mjereno na slici zaslona ispod stvarnog teksta na 320, 375, 768, 1024 i 1440 px: profil najmanje 5,4:1 (prije 2,5:1), naslovnica bez nalaza ispod 4,5:1 osim u dijelu kartica na rubu trake koji prekriva blijedi rub trake za pomicanje (prolazno, nije stalni tekst). Odabrane kartice najmanje 4,99:1. Uz A++ na 768 px zaglavlje više ne izlazi iz tamne površine (axe čist). Logotip je izuzet. | A, P |
| 1.4.4 Promjena veličine teksta | Z | Povećanje na 200 % (CSS) bez gubitka sadržaja ili funkcija; vlastiti A+ i A++ rade uz napomenu pod 1.4.10. | R |
| 1.4.5 Slike teksta | Z | Tekst je stvarni tekst; logotip je izuzet. | N |
| 1.4.10 Reflow | Z | Bez vodoravnog pomaka na naslovnici, profilu i Otvorenim podacima na 320 do 1280 px (koraci od 40 px plus 375, 768, 1280), uz A, A+ i A++, i na 320 x 256 px. Zaglavlje se prelama uz veći tekst; tablica "Polja u izvozu" više ne prelazi širinu. | R, A |
| 1.4.11 Kontrast neteksta | Z | Rubovi polja i gumba, pinovi s bijelim rubom i prstenovi fokusa dovoljno kontrastni (dvobojni prsten fokusa). | A, F, P |
| 1.4.12 Razmak teksta | Z | Uz nadjačani razmak teksta nema odrezanog ni preklopljenog sadržaja (jedini nalazi su vizualno skriveni tekstovi za čitače). | R |
| 1.4.13 Sadržaj na prijelazu mišem ili fokusu | Z | Nema sadržaja samo na prijelaz; izbornik Kontakt otvara se klikom, skočni prozor karte zatvara se Esc ili gumbom i ostaje dok ga korisnik ne zatvori. | T |
| 2.4.5 Više načina | Z | Pretraga, filteri, popis, karta, navigacija i podnožje. Na mobitelu je navigacija u zaglavlju skrivena, a "Otvoreni podaci" dostupni su poveznicom u podnožju. | N |
| 2.4.6 Naslovi i oznake | Z | Opisni naslovi i oznake. Kartice interesa sada se čitaju kao "Sport, 92 udruge". | N |
| 2.4.7 Vidljiv fokus | Z | Svi elementi imaju vidljiv prsten fokusa; retci popisa dobivaju okvir cijelog retka, kartica ima dvobojni prsten. | F |
| 2.4.11 Fokus nije zaklonjen | Z | Na 1440, 768 i 375 px nijedan element u fokusu nije potpuno zaklonjen (ni tipkovnički prolaz, ni fokus gumba karte kad je popis proširen). Zadnje kartice trake interesa više nisu pod strelicom trake. | T, F |
| 2.5.7 Pokreti povlačenja | Z | Pomak karte povlačenjem ima alternative jednim pokazivačem bez povlačenja: gumbi "Rijeka" i "Cijela županija" na računalu i na mobitelu, dvoklik ili dvodir na mjesto približava kartu oko tog mjesta, klik na skup oznaka približava kartu na taj skup, a sve udruge su dostupne i u popisu pokraj karte. Tipkovnicom se karta pomiče strelicama. Tipkovnicom se karta zumira tipkama + i - kad je odabrana. Gumbi za pomicanje u četiri smjera uklonjeni su u verziji 0.1.6 (27.11.), a gumbi za zumiranje (+ i -) u verziji 0.1.7 (13.12.), oba puta na zahtjev naručitelja; kriterij ostaje zadovoljen jer se svako područje karte može prikazati bez povlačenja. Ladica popisa ima gumb uz povlačenje. | K, T |
| 2.5.8 Veličina cilja (minimum) | Z | Gumbi, kartice i poveznice najmanje 32 px, retci s poveznicom preko cijelog retka, poveznica OpenStreetMap 26 px. Na mobitelu se skočni prozor karte pomiče ispod alatne trake: u 7 od 7 ispitanih udruga naslov, "Otvori profil" i gumb za zatvaranje potpuno su vidljivi (zatvaranje 32 x 32 px). Napola otvorena ladica više ne prekriva gumbe zone (3/3 točke vidljive). Napomena: u stanju potpuno otvorenog popisa (ladica preko cijele karte) axe i dalje prijavljuje djelomično zaklonjene gumbe karte i atribuciju; ladica ih tada namjerno prekriva, a fokus na bilo koji od njih odmah ih otkriva (provjereno: samostalno vidljivi). Procjena izvođača: nije nedostatak, ali se navodi radi potpunosti. | A, V, T |
| 3.1.2 Jezik dijelova | Z | Sučelje je cijelo na hrvatskom. Nazivi udruga na drugim jezicima ne označavaju se posebno (poglavlje 6). | N |
| 3.2.3 Dosljedna navigacija | Z | Isto zaglavlje i podnožje na svim prikazima. | N |
| 3.2.4 Dosljedno označavanje | Z | Isti elementi imaju iste nazive. | N |
| 3.3.3 Prijedlog ispravka | NP | Nema unosa koji se provjerava na javnom sučelju. | N |
| 3.3.4 Sprječavanje pogrešaka (pravne, financijske) | NP | Nema pravnih ni financijskih transakcija. | N |
| 3.3.8 Pristupačna autentikacija (minimum) | NP | Javno sučelje nema prijave. Prijava urednika je osnovni zaslon WordPressa i izvan je opsega. | N |
| 4.1.3 Statusne poruke | Z | Broj rezultata je živa regija; u dijalogu filtera zasebna regija `role="status"` objavljuje broj rezultata; zasebna živa regija za karte. | N, A |

**Ukupno (A i AA, 55 kriterija):** Zadovoljeno 41 (razina A 23, razina AA 18), Djelomično 0, Nije zadovoljeno 0, Nije primjenjivo 14 (razina A 8, razina AA 6).

## 5. Otklonjeni nedostaci tijekom razvoja

Interni pregled 19. studenoga 2026. pronašao je 5 blokirajućih, 5 većih i 6 manjih nalaza. Popravci su napravljeni 20. studenoga 2026. i ponovno provjereni; zatim je prva verzija ove procjene (dodatak 0.1.2) pronašla još četiri otvorena nedostatka (D-1 do D-4), koji su otklonjeni u dodatku 0.1.3. Sve je ponovno provjereno na trenutnom stanju (ne samo prema zapisu o popravku).

| Nalaz (19. 11.) | Kriterij | Popravak | Ponovna provjera 20. 11. |
|---|---|---|---|
| B1 Broj na odabranoj kartici interesa nedovoljnog kontrasta (4,06 do 4,34:1) | 1.4.3 | Pune bijele brojke na odabranim karticama | Zadovoljeno: svih 12 kartica najmanje 4,99:1; axe čist u stanju "odabran interes" na 3 širine |
| B2 Na mobitelu nema gumba za zumiranje i pomicanje karte | 2.5.7, 2.5.1 | Kompaktni gumbi (32 px) vraćeni na mobitel | Zadovoljeno: 8 gumba radi na 375 px (mijenjaju prikaz karte) |
| B3 Ladica popisa zaklanja fokusirane gumbe karte | 2.4.11 | Fokus nikad ne ostaje sakriven ladicom | Zadovoljeno: fokus na "Rijeka", "Cijela županija", plus, minus i atribuciju vidljiv i na vrhu. Ladica napola otvorena više ne prekriva gumbe zone (provjera D-3) |
| B4 Poveznica OpenStreetMap premala (89 x 13 px) | 2.5.8 | Meta 24 px | Zadovoljeno u uobičajenom stanju (89 x 26 px) |
| B5 Naziv poveznice logotipa ne počinje vidljivim tekstom | 2.5.3 | Naziv "mojarijeka, početna stranica registra" | Zadovoljeno: Lighthouse 100, axe čist |
| M1 Do gumba karte treba oko 600 tabulatora | 2.4.1, 2.4.3 | Poveznica "Preskoči na kartu" | Zadovoljeno: druga je poveznica, fokus prelazi na kartu |
| M2 Poveznica za preskakanje briše filtre | 3.2.2, 2.4.1 | Čuva se stanje filtra | Zadovoljeno: nakon preskakanja ostaje isti filtar i isti broj rezultata |
| M3 Prsten fokusa na redu kartica rezan i slab | 2.4.7, 1.4.11 | Dvobojni prsten, više razmaka | Zadovoljeno: prsten vidljiv sa svih strana (slike u mapi) |
| M4 Vlastiti A+ i A++ razbijaju alatnu traku karte | 2.4.11 | Nova raspodjela alatne trake | Zadovoljeno za traku karte: 0 preklapanja na 375, 768 i 1440 px. Problem zaglavlja (D-2) otklonjen u 0.1.3 |
| M5 Mini-karta na profilu: ugniježđeni interaktivni elementi | 4.1.2 | Preoblikovano | Zadovoljeno: axe čist na profilu |
| m1 215 gumba "Kontakt" bez imena udruge | 2.4.6, 4.1.2 | Naziv "Kontakt: Naziv" | Zadovoljeno |
| m2 Nazivi kartica "Sport 91" | 1.3.1 (poboljšanje) | Naziv "Sport, 92 udruge" | Zadovoljeno |
| m3 Broj rezultata u dijalogu filtera nije objavljen | 4.1.3 | Živa regija u dijalogu | Zadovoljeno |
| m4 Esc ne zatvara skočni prozor karte | 2.1.1 (praktičnost) | Esc zatvara i vraća fokus na "Na karti" | Zadovoljeno |
| m5 Navigacija skrivena na mobitelu | 2.4.5 | nije mijenjano | Ostaje prihvatljivo: poveznica u podnožju (drugi način) |
| m6 Poveznice se otvaraju u novoj kartici bez najave | 3.2.5 (AAA), dobra praksa | Dodana najava "(otvara se u novoj kartici)" | Zadovoljeno (0 od 352 bez najave); u administraciji hint za polja koordinata dodan |
| D-1 Uvodni redak profila svijetli tekst na plavom prijelazu (2,5:1 na 320 do 768 px); uvodni tekst naslovnice na 768 px na granici | 1.4.3 | Bijeli uvodni redci, tamniji prijelaz ispod 1280 px | Zadovoljeno: profil najmanje 5,4:1 na 320 do 1440 px; naslovnica bez nalaza |
| D-2 Zaglavlje preširoko uz A+ i A++ (oko 770 do 1060 px), Otvoreni podaci 327 px na 320 px, profil uz A++ na 320 px 370 px | 1.4.10, 1.4.3 | Zaglavlje se prelama, tablica prilagođena | Zadovoljeno: nema pomaka na 320 do 1280 px, uz A, A+ i A++, na sve tri stranice; axe čist uz A++ na 768 px |
| D-3 Skočni prozor karte na mobitelu djelomično pod alatnom trakom (zatvaranje 17 x 17 px); napola otvorena ladica prekriva gumbe zone | 2.5.8 | Karta pomiče skočni prozor ispod alatne trake, zatvaranje 32 x 32 px, ladica ne prekriva zonu | Zadovoljeno: 7 od 7 ispitanih skočnih prozora potpuno vidljivo; axe čist u stanju "skočni prozor karte" i u početnom stanju na 375 px. Vidi napomenu za potpuno otvoren popis |
| D-4 Filtri u administracijskom popisu bez naziva; oznaka karte bez uloge; engleski gumbi karte | 1.3.1, 3.3.2, 4.1.2 | Oznake filtrima, uloga region i naziv, "Približi" i "Udalji" | Zadovoljeno: axe čist na svih 9 zaslona i na 2 širine. Preostaje englesko ime unutarnjeg platna "Map" (preporuka) |
| Nova mogućnost: stanje pogreške podataka | 4.1.3 | Poruka s ulogom alert i gumb "Pokušaj ponovno" | Zadovoljeno: poruka se objavljuje, axe čist; nakon ponovnog pokušaja učitava se 216 udruga (fokus ostaje na početku dokumenta, vidi preporuku) |

Potvrđeno i na novom stanju (dodatak 0.1.3): kontrolni prolaz axe u Firefoxu 153 i WebKitu 26.5 (naslovnica i profil, 375 i 1440 px) bez povreda; bez grešaka u konzoli. Pomak izgleda stranice pri učitavanju (CLS) izmjeren na 375 px: 0,018 (dobro, ispod 0,1).

## 6. Poznata ograničenja i preporuke

### 6.1. Nedostaci koji ostaju

U ispitanom opsegu nema kriterija koji nije zadovoljen ili je zadovoljen samo djelomično. Preostaju sitne napomene i preporuke:

| Oznaka | Opis | Preporuka |
|---|---|---|
| P-1 | Unutarnje platno karte u administraciji (MapLibre) ima englesku oznaku "Map" uz ulogu region. | Prevesti ili ukloniti oznaku platna jer okolni spremnik već ima naziv. |
| P-2 | Nakon "Pokušaj ponovno" u stanju pogreške fokus ostaje na početku dokumenta (gumb nestaje). | Nakon uspješnog učitavanja premjestiti fokus na glavni sadržaj. |
| P-3 | Izbornik "Kontakt" ne zatvara se tipkom Esc (nije zahtjev; otvara se klikom, fokus ostaje na gumbu). | Dodati zatvaranje na Esc radi ujednačenosti. |
| P-4 | U stanju potpuno otvorenog popisa na mobitelu axe prijavlja djelomično zaklonjene gumbe karte (2.5.8). | Prema procjeni nije nedostatak (namjerno prekrivanje, fokus otkriva gumbe). Može se ukloniti tako da se gumbi karte označe kao nedostupni dok je ladica potpuno otvorena. |

### 6.2. Ograničenja koja nisu nedostaci sustava

* **Podloga karte (OpenStreetMap)**: natpisi ulica i mjesta dolaze iz pločica trećih strana i izvan su naše kontrole (kontrast i veličina teksta na podlozi). Pinovi i skupine na platnu nisu pojedinačno dostupni tipkovnici; alternativa je popis s gumbom "Na karti" i oznakom "bez potvrđene lokacije" za udruge bez lokacije (62 od 216). To je namjerno rješenje i treba ga navesti u Izjavi.
* **Sadržaj koji upisuju urednici**: alternativni tekstovi logotipa i naslovne fotografije (polja postoje, nisu obvezna; ako se ostave prazna, logotip dobiva rezervni opis "Logotip udruge X", a naslovna fotografija se tretira kao ukrasna), opisi udruga i nazivi. Urednike treba uputiti da alternativni tekst opisuje sadržaj slike, a ne ponavlja naziv udruge. U trenutnim podacima nema slika pa prikaz stvarnih slika nije testiran.
* **Jezik sadržaja**: sučelje je na hrvatskom (`lang="hr"`). Nazivi udruga na drugim jezicima (npr. AIESEC) ne označavaju se posebnom oznakom jezika; za 3.1.2 to je prihvatljivo za vlastita imena.
* **PDF dokumenata**: sustav ne objavljuje PDF datoteke. Preuzimanja su CSV, JSON i XLSX (strojno čitljivi podaci, ne dokumenti za čitanje); nisu provjeravana kao HTML.
* **Poboljšanja izvan razine AA**: izbornik Kontakt ne zatvara se tipkom Esc (nije zahtjev, fokus ostaje na gumbu).
* **Ponovna provjera**: sve provjere vrijedi ponoviti nakon svake veće promjene sučelja i nakon unosa stvarnih fotografija i logotipa.

## 7. Podaci za Izjavu o pristupačnosti

Izjavu o pristupačnosti sukladno Zakonu o pristupačnosti mrežnih stranica i programskih rješenja za pokretne uređaje tijela javnog sektora (NN 17/2019) objavljuje Grad Rijeka kao tijelo javnog sektora. Ispod su tehnički nalazi koje izvođač dostavlja za njezinu izradu. Pravni tekst i podaci o Gradu popunjavaju se na strani Grada.

| Stavka Izjave | Prijedlog sadržaja |
|---|---|
| Predmet | Registar udruga za mlade, [adresa produkcijske stranice] |
| Norma | EN 301 549 (poziva se na WCAG 2.1 razina AA). Izvođač je testirao prema strožem WCAG 2.2 razina AA. |
| Status usklađenosti (prijedlog) | **Usklađeno** s EN 301 549 u ispitanom opsegu (javno sučelje i administracijski zasloni dodatka, verzija 0.1.3): nijedan kriterij WCAG 2.2 razine A i AA nije nezadovoljen niti djelomično zadovoljen. **Uvjet:** testiranje čitačem zaslona (poglavlje 8) još nije provedeno. Grad treba status potvrditi tek nakon ispunjenog protokola; ako protokol otkrije nedostatke, status postaje "djelomično usklađeno" uz popis nedostataka. |
| Neusklađeni dijelovi sadržaja | Nema u ispitanom opsegu. Napomene (nisu nesukladnosti): u stanju potpuno otvorenog popisa na mobitelu gumbi karte su namjerno prekriveni ladicom, a fokus ih otkriva; unutarnje platno karte u administraciji ima englesku oznaku. |
| Dijelovi iznad zahtjeva norme (WCAG 2.2, nije zakonska nesukladnost) | Kriteriji 2.4.11, 2.5.7, 2.5.8, 3.2.6, 3.3.7 i 3.3.8 dodani su u WCAG 2.2; zadovoljeni su ili nisu primjenjivi. |
| Dijelovi koji nisu dostupni ili imaju ograničenu dostupnost zbog prirode sadržaja | Podloga karte (OpenStreetMap, treća strana). Pinovi na karti nisu pojedinačno dostupni tipkovnici; dostupna alternativa je popis udruga s gumbom "Na karti". Alternativni tekstovi slika ovise o unosu urednika. |
| Izuzeća | [popunjava Grad, ako se poziva na izuzeće, npr. nesrazmjeran teret ili sadržaj izvan opsega] |
| Administrativno sučelje | Nije dio javne Izjave za posjetitelje; zasloni dodatka u administraciji ispitani su i bez nedostataka. Prijava i osnovni zasloni WordPressa izvan su opsega. |
| Datum procjene | 20. studenoga 2026. (ponovna provjera dodatka 0.1.3 istog dana nakon otklanjanja nalaza prve procjene) |
| Datum izrade ili zadnjeg pregleda Izjave | [popunjava Grad] |
| Način procjene | Samoprocjena (izvođač, automatizirane i ručne provjere). Nije provedena neovisna revizija. |
| Mehanizam povratnih informacija | [kontakt za pristupačnost Grada: e-adresa i telefon]. Na stranici postoji napomena "Vidiš grešku? Javi se na mojarijeka.hr" u podnožju; Grad treba odrediti i navesti odgovarajući kontakt za pristupačnost. |
| Postupak provedbe (žalba) | [tijelo i postupak prema Zakonu, popunjava Grad] |
| Poveznica na Izjavu na stranici | [popunjava Grad, mjesto poveznice u podnožju stranice još ne postoji] |
| Pripremljene značajke pristupačnosti | Poveznice za preskakanje, vlastite postavke (veličina teksta A, A+, A++, visoki kontrast, lakše čitanje, podcrtane poveznice, bez animacija, veliki pokazivač), upravljanje kartom gumbima i tipkovnicom, noscript popis i profili bez JavaScripta. |

Napomena: ova stranica trenutno nema stranicu Izjave o pristupačnosti. Odlukom naručitelja izvođač ne izrađuje pravne stranice (privatnost, izjava o pristupačnosti, impresum). Izjavu treba objaviti Grad prije puštanja u rad.

## 8. Testiranje čitačem zaslona

**Status: NIJE PROVEDENO. Ovaj odjeljak je protokol koji treba ispuniti prije primopredaje.** Do ispunjenja ne smije se tvrditi da je sustav testiran čitačima zaslona. Dosadašnja provjera ograničena je na stablo pristupačnosti u pregledniku (uloge, nazivi, stanja, naslovi, orijentiri), koje ne zamjenjuje stvarno slušanje izlaza čitača.

**Automatizirani prolaz stablom pristupačnosti u WebKitu (pogon Safarija, isti izvor podataka koji koristi VoiceOver), 15. prosinca 2026., verzija 0.1.11:** naslovnica, filtrirani prikaz, dijalog Filteri, profil, nepostojeći profil, Otvoreni podaci i dijalog Pristupačnost, na 390 i 1440 px. Nijedan gumb, poveznica, slika ni polje bez naziva; jedan h1 po stranici i logičan redoslijed naslova; dijalozi imaju nazive; stanja "pritisnuto" i "proširen/skupljen" su postavljena; redoslijed tipke Tab prati vizualni redoslijed. Ispravljeno u 0.1.11: broj rezultata oglašava se jednom (bilješka ispod karte više nije živa regija), a brojevi u Filterima čitaju se s jedinicom ("15 do 18, 198 udruga" umjesto "15 do 18 198"); oznake na profilu više ne ponavljaju skriveni tekst. Ovo nije zamjena za slušanje stvarnog čitača.

**Što treba potvrditi u čitaču:**
* Izgovor hrvatskog teksta u retku popisa ("Dob: 15–30 god., Putovanja i razmjene") i naziva kartica ("Sport, 92 udruge").
* Skok fokusa u skočni prozor nakon "Na karti" i povratak fokusa na gumb nakon Esc.
* Ponašanje karte (platno s ulogom "region") u načinu pregledavanja.

**Okruženja za testiranje:** NVDA (zadnja stabilna verzija) s Firefoxom i Chromeom na Windowsu; VoiceOver sa Safarijem na macOS-u; VoiceOver sa Safarijem na iOS-u (preporučeno i TalkBack s Chromeom na Androidu).

Popunjavaju se: čitač i preglednik (u zaglavlju svake kopije tablice), datum, verzije, tko je testirao. Rezultat: Prolazi / Djelomično / Ne prolazi.

| Br. | Zadatak | Očekivani rezultat | Rezultat | Napomene |
|---|---|---|---|---|
| 1 | Otvoriti naslovnicu | Čita se naslov stranice, jedan h1 "Pronađi udrugu"; orijentiri (zaglavlje, navigacija, glavni sadržaj, podnožje) dostupni popisom orijentira | | |
| 2 | Poveznica "Preskoči na sadržaj" i "Preskoči na kartu" | Obje dostupne na početku; fokus prelazi na glavni sadržaj odnosno kartu | | |
| 3 | Pretraga: upisati pojam | Polje se najavljuje kao "Traži udrugu, polje za pretragu"; nakon upisa čita se promjena broja rezultata jednom (bez udvostručenja) | | |
| 4 | Pretraga bez rezultata | Čita se "0 udruga"; ispod popisa "Nema rezultata za „pojam”" | | |
| 5 | Kartice interesa: odabrati "Sport" | Najavljuju se kao gumb, "pritisnuto"; razumljiv naziv i broj; broj rezultata se objavljuje | | |
| 6 | Otvoriti Filtere | Dijalog se najavljuje s nazivom "Filteri"; fokus unutar dijaloga; skupine označene (fieldset, legend); potvrdni okviri imaju nazive | | |
| 7 | Odabrati filter u dijalogu | Objavljuje se novi broj rezultata (regija statusa) | | |
| 8 | Zatvoriti dijalog Esc | Dijalog se zatvara, fokus se vraća na gumb "Filteri" | | |
| 9 | Prolazak kroz popis udruga | Svaka stavka: naziv (naslov razine 3 s poveznicom), mjesto, dob, interesi; razumljiv hrvatski izgovor | | |
| 10 | Gumb "Kontakt" u retku | Najavljuje se s nazivom udruge, stanje proširen/sažet; sadržaj izbornika dostupan | | |
| 11 | Gumb "Na karti" | Otvara se skočni prozor; fokus u skočnom prozoru; čita se naziv udruge i "Otvori profil" | | |
| 12 | Zatvoriti skočni prozor Esc | Prozor se zatvara, fokus se vraća na "Na karti" | | |
| 13 | Upravljanje kartom gumbima (Rijeka, Cijela županija) | Svaki gumb ima razumljiv naziv; objavljuje li se promjena karte (napomena kartu) | | |
| 14 | Karta: ulazak u platno | Naziv "Karta"; način pregledavanja ne zarobljava; jasno je da je alternativa popis | | |
| 15 | Otvoriti profil udruge | Naslov stranice i h1 s nazivom udruge; naslovi razine 2 i 3 navigirabilni; kontakt poveznice čitaju se s vrstom (telefon, e-pošta, web), vanjske najavljuju novu karticu | | |
| 16 | Profil: mini-karta i "Upute do lokacije" | Mini-karta ne ometa; poveznica najavljuje otvaranje u novoj kartici | | |
| 17 | Povratak na rezultate | Povratak uz zadržane filtre i položaj | | |
| 18 | Otvoreni podaci: tablica polja | Tablica sa zaglavljima stupaca; gumbi "Preuzmi CSV" i "Preuzmi JSON" dostupni i pokreću preuzimanje | | |
| 19 | Postavke pristupačnosti: otvoriti dijalog, uključiti prekidač | Dijalog s nazivom; prekidači se najavljuju kao "prekidač, uključeno/isključeno"; zatvaranje Esc | | |
| 20 | Mobitel (iOS VoiceOver, TalkBack): ladica popisa | Gumb "Povećaj ili smanji popis udruga" dostupan; popis se čita nakon otvaranja | | |
| 21 | Mobitel: gumbi karte | Dostupni dodirom i gestama čitača | | |
| 22 | Administracija: uređivanje udruge (meta okviri) | Sva polja imaju oznake; polje koordinata kao alternativa povlačenju oznake; poruke provjere se čitaju | | |
| 23 | Administracija: popis udruga, filteri | Filteri imaju naziv ("Filtriraj po gradu ili općini" i ostali) | | |

Evidencija testiranja (popuniti): čitač i verzija ____________; preglednik i verzija ____________; operacijski sustav ____________; datum ____________; ispitanik ____________; zaključak ____________.

## Prilozi

Slike zaslona (mapa `slike-pristupacnost/`, 1440, 768 i 375 px): `home-*`, `filteri-*`, `interes-sport-*`, `kontakt-*`, `karta-skocni-*`, `profil-*`, `otvoreni-podaci-*`, `pristupacnost-panel-*`, `opt-fs2-*`, `opt-hc-*`, `mobitel-popis-375`, `mobitel-fokus-na-karti-375`, `skip-link-1440`, `fokus-red-popisa-1440`, `fokus-zadnja-kartica-*`, `reflow-320-*`, `razmak-teksta-*`, `kontrast-profil-zaglavlje-*`, `kontrast-lede-768`, `a11y-A++-768-zaglavlje`, `karta-skocni-375-nova`, `mobitel-popis-puni-375`, `stanje-pogreske-1440`, `admin-*`. Slike označene kao "kontrast-*" i "a11y-A++-768-zaglavlje" snimljene su ponovno na dodatku 0.1.3 i prikazuju otklonjeno stanje.
