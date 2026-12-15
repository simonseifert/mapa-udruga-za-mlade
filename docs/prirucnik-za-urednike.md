# Registar udruga za mlade: priručnik za urednike i administratore

Za osoblje Grada Rijeke koje vodi registar. Priručnik vrijedi za inačicu dodatka 0.1.11 (15. prosinca 2026.).

Sve slike u ovom priručniku nalaze se u mapi `slike/`. Na slikama nema lozinki.

---

## Ukratko: pet najčešćih poslova

**1. Prijaviti se**
1. Otvorite adresu stranice registra i na dnu kliknite **Prijava za urednike** (ili upišite `/wp-login.php` iza adrese stranice).
2. Upišite korisničko ime (ili e-poštu) i lozinku, pa kliknite **Prijava**.
3. U lijevom izborniku kliknite **Registar udruga**.

**2. Dodati novu udrugu**
1. Registar udruga, **Dodaj udrugu**.
2. Upišite naziv na vrhu, pa popunite kutije **Podaci o udruzi**, **Lokacija na karti** i **Kategorije**.
3. Ako dodajete logo ili naslovnu fotografiju, obavezno upišite njihov opis (kutija **Logo**).
4. Kliknite **Objavi** (ili **Spremi nacrt** ako još niste gotovi).

**3. Urediti postojeću udrugu**
1. Registar udruga, **Sve udruge**. U polje za pretragu upišite dio naziva i kliknite **Traži udruge**.
2. Kliknite naziv udruge, promijenite podatke.
3. Kliknite **Ažuriraj**. Promjena je na javnoj stranici u roku od otprilike minute.

**4. Arhivirati udrugu (ili je vratiti)**
1. U popisu zadržite miša na retku udruge i kliknite **Arhiviraj**. Udruga nestaje s javne stranice, ali ostaje u registru.
2. Za povratak: iznad popisa kliknite **Arhivirano**, na retku kliknite **Vrati iz arhive (kao nacrt)**, otvorite udrugu i kliknite **Objavi**.

**5. Preuzeti podatke ili pogledati statistiku**
1. Registar udruga, **Izvoz**: odaberite XLSX, CSV ili JSON.
2. Registar udruga, **Statistika**: brojke na vrhu i gumb **Preuzmi izvještaj**.

> Ne možete nešto pronaći ili nešto ne radi? Pogledajte poglavlje 18, "Česta pitanja i rješavanje problema".

---

## Sadržaj

1. [Što je Registar i tko što radi](#1-što-je-registar-i-tko-što-radi)
2. [Prijava, odjava i lozinka](#2-prijava-odjava-i-lozinka)
3. [Uloge: Administrator i Urednik registra](#3-uloge-administrator-i-urednik-registra)
4. [Popis udruga: pretraga, filteri, stupci](#4-popis-udruga-pretraga-filteri-stupci)
5. [Dodavanje nove udruge](#5-dodavanje-nove-udruge)
6. [Uređivanje udruge: sva polja](#6-uređivanje-udruge-sva-polja)
7. [Što znače poruke o provjeri unosa](#7-što-znače-poruke-o-provjeri-unosa)
8. [Objava, nacrt, arhiva i vraćanje iz arhive](#8-objava-nacrt-arhiva-i-vraćanje-iz-arhive)
9. [Udruga bez precizne lokacije](#9-udruga-bez-precizne-lokacije)
10. [Šifrarnik (administrator)](#10-šifrarnik-administrator)
11. [Uvoz iz tablice (administrator)](#11-uvoz-iz-tablice-administrator)
12. [Izvoz i otvoreni podaci](#12-izvoz-i-otvoreni-podaci)
13. [Statistika](#13-statistika)
14. [Zapis aktivnosti (administrator)](#14-zapis-aktivnosti-administrator)
15. [Postavke (administrator)](#15-postavke-administrator)
16. [Korisnici (administrator)](#16-korisnici-administrator)
17. [Javna stranica u kratko](#17-javna-stranica-u-kratko)
18. [Česta pitanja i rješavanje problema](#18-česta-pitanja-i-rješavanje-problema)

---

## 1. Što je Registar i tko što radi

Registar udruga za mlade je javna stranica na kojoj mladi traže udruge u Rijeci i Primorsko-goranskoj županiji: pretražuju ih, filtriraju i gledaju na karti. Podatke o udrugama održavate vi, u administraciji WordPressa, u izborniku **Registar udruga**.

- **Urednik registra** svakodnevno dodaje, uređuje, objavljuje i arhivira udruge te preuzima izvoze i statistiku.
- **Administrator** radi sve što i urednik, a uz to uređuje popise kategorija (šifrarnik), uvozi tablice, mijenja postavke, gleda zapis aktivnosti i vodi korisnike.

Svaka udruga ima jedno od tri stanja: **nacrt** (nije javno), **objavljeno** (vidi se na stranici) i **arhivirano** (povučeno sa stranice, ali zapis ostaje). Objašnjeno je u poglavlju 8.

---

## 2. Prijava, odjava i lozinka

### Prijava

1. Otvorite stranicu za prijavu (na dnu javne stranice je poveznica **Prijava za urednike**).
2. Upišite korisničko ime ili adresu e-pošte i lozinku.
3. Kliknite **Prijava**.

![Stranica za prijavu](slike/01-prijava.png)

Kvačica **Zapamti me** ne produljuje prijavu preko 12 sati: nakon najviše 12 sati od prijave morate se prijaviti ponovno.

### Odjava

Zadržite miša na svom imenu u gornjem desnom kutu (**Pozdrav, ...**) i kliknite **Odjava**.

![Izbornik s odjavom](slike/21-odjava-izbornik.png)

### Automatska odjava nakon 30 minuta neaktivnosti

Ako 30 minuta ništa ne radite (ne pomičete miš, ne tipkate, ne klikate), sustav vas odjavljuje radi sigurnosti.

- Ako je u tom trenutku otvorena udruga koju uređujete, pojavit će se **prozor za ponovnu prijavu** s porukom "Vaša sesija je istekla. Ponovno se prijavite da biste nastavili gdje ste stali." **Tekst koji ste upisali ne nestaje.** Upišite korisničko ime i lozinku u prozoru, pa nastavite i kliknite **Spremi nacrt** ili **Ažuriraj**.
- Ako u međuvremenu osvježite stranicu ili otvorite drugu, prikazat će se obična stranica za prijavu, a nespremljeni unos je izgubljen.

![Prozor za ponovnu prijavu](slike/20-prijava-istek-sesije.png)

> Savjet: dugo uređivanje spremajte povremeno (**Spremi nacrt** ili **Ažuriraj**).

### Promjena lozinke

1. Zadržite miša na svom imenu gore desno i kliknite **Uredi profil** (ili u izborniku **Profil**).
2. Pri dnu, u dijelu **Upravljanje računom**, kliknite **Postavi novu lozinku**.
3. Upišite novu lozinku (polje pokazuje je li jaka) i kliknite **Ažuriraj profil** pri dnu stranice.

### Zaboravljena lozinka

1. Na stranici za prijavu kliknite **Izgubili ste lozinku?**
2. Upišite korisničko ime ili adresu e-pošte i kliknite **Zatraži novu lozinku**. Stići će e-pošta s uputama za novu lozinku.
3. Ako e-pošta ne stigne (provjerite i neželjenu poštu), obratite se administratoru: on vam može poslati poruku za vraćanje lozinke ili postaviti novu (poglavlje 16). Slanje e-pošte ovisi o postavkama poslužitelja.

![Zaboravljena lozinka](slike/02-zaboravljena-lozinka.png)

---

## 3. Uloge: Administrator i Urednik registra

| Što | Urednik registra | Administrator |
|---|---|---|
| Pregledati popis udruga, pretraga i filteri | da | da |
| Dodati i urediti udrugu | da | da |
| Objaviti udrugu, spremiti nacrt | da | da |
| Arhivirati i vratiti iz arhive | da | da |
| Učitati logo i fotografije u medijsku knjižnicu | da | da |
| Izvoz (potpuni i javni) | da | da |
| Statistika i preuzimanje izvještaja | da | da |
| Trajno obrisati udrugu (Smeće) | **ne** | da |
| Uvoz iz tablice | **ne** | da |
| Postavke registra | **ne** | da |
| Šifrarnik (interesi, područja i ostali popisi) | **ne** | da |
| Zapis aktivnosti | **ne** | da |
| Korisnici (dodavanje, uloge, lozinke) | **ne** | da |

Što vidi urednik u izborniku: **Nadzorna ploča** (početna stranica), **Registar udruga** (Sve udruge, Dodaj udrugu, Izvoz, Statistika), **Mediji** i **Profil**.

Što vidi administrator uz to: u izborniku Registar udruga još šest popisa kategorija, **Uvoz**, **Zapis aktivnosti** i **Postavke**, te cijeli WordPress (Korisnici, Dodaci, Postavke i ostalo).

Ako urednik pokuša otvoriti stranicu koja nije njegova (npr. izravnom poveznicom), vidi poruku "Nažalost, nemate dopuštenje za pristup ovoj stranici."

> Urednik ne može obrisati udrugu, nego je samo arhivira. To je namjerno: arhivirana udruga se uvijek može vratiti, a obrisana ne.

### Nadzorna ploča

Nakon prijave otvara se **Nadzorna ploča** s jednim okvirom, **Registar udruga**: brojevi objavljenih udruga, nacrta i arhiviranih te prečaci **Dodaj udrugu**, **Sve udruge** i **Statistika**. Isto vide i urednici i administratori.

![Nadzorna ploča](slike/22-nadzorna-ploca.png)

---

## 4. Popis udruga: pretraga, filteri, stupci

Otvorite **Registar udruga, Sve udruge**.

![Popis udruga](slike/04-popis-udruga.png)

### Stupci

| Stupac | Što pokazuje |
|---|---|
| Naslov | Naziv udruge (klik otvara uređivanje). Uz naziv stoji oznaka **Arhivirano** ili **Nacrt** ako udruga nije objavljena. |
| Kontakt | E-pošta i telefon. Crvena oznaka "Nema kontakta" znači da nema ni jednog ni drugog. |
| Na karti | **Da** (točna oznaka), **Da, ulica** (oznaka na ulici, bez kućnog broja), **Da, ručno** (oznaku je postavio urednik), **Ne** (nema oznake), **Ne, lokacija nije precizna** (nađeno samo mjesto ili kvart, vidi poglavlje 9). |
| Interesi | Interesi udruge. |
| Gradovi i općine | Sjedište udruge. |
| Ažurirano | Datum zadnje promjene. |

Stupce možete uključiti ili isključiti u **Opcije zaslona** (gore desno), gdje se mijenja i broj udruga po stranici (zadano 20).

### Pregled po stanju

Iznad popisa su poveznice **Svih**, **Objavljenih**, **Arhivirano** (i **Nacrt** kad nacrt postoji; administratoru i **Smeće**) s brojem udruga. Klik na njih prikazuje samo to stanje.

### Pretraga

Upišite dio naziva, OIB ili e-poštu u polje gore desno i kliknite **Traži udruge**. Pretraga gleda **naziv, OIB i e-poštu**. Telefon se ne pretražuje.

### Filteri

Iznad popisa su padajući izbornici. Odaberite vrijednosti pa kliknite **Filtriraj**.

![Filteri popisa](slike/05-popis-filteri.png)

- **Svi gradovi i općine**: samo udruge iz odabranog grada ili općine.
- **Svi interesi**: samo udruge s odabranim interesom.
- **Sve lokacije**: korisno za dopunjavanje karte:
  - **Bez oznake na karti**: udruge koje nemaju oznaku ili im je lokacija neprecizna.
  - **Oznaka na ulici, bez kućnog broja**: oznaka je na ulici, ali ne na točnoj kućnoj adresi.
  - **Ručno postavljena oznaka**: oznaku je ručno postavio urednik.
- **Svi podaci**: udruge kojima nedostaje podatak: **Bez telefona**, **Bez e-pošte**, **Bez telefona i e-pošte**, **Bez adrese** ili **Bez weba i društvenih mreža**.

Filteri se mogu kombinirati.

Popis prikazuje do 250 udruga po stranici, pa kvačica u zaglavlju tablice označi sve udruge koje odgovaraju filteru. Broj možete promijeniti u **Opcije zaslona** (gore desno). Ispod njih popis se sortira po nazivu (A do Ž); klik na zaglavlje **Naslov** mijenja smjer.

![Udruge bez oznake na karti](slike/06-popis-bez-oznake.png)

### Retci i radnje

Kad zadržite miša na retku, ispod naziva se pojave radnje: **Uredi**, **Arhiviraj** (ili **Vrati iz arhive (kao nacrt)**), a za objavljene i **Pogledaj na stranici**. 

![Radnje na retku](slike/15-popis-redak-akcije.png)

> Iznad popisa postoji i WordPressova "Skupno uređivanje" (kvačice uz retke, pa Grupne radnje). Preporuka je da je ne koristite: kategorije se u njoj upisuju kao slobodan tekst, pa se lako pogriješi. Udruge uređujte pojedinačno.

---

## 5. Dodavanje nove udruge

1. **Registar udruga, Dodaj udrugu**.
2. Upišite **Naziv udruge** u veliko polje na vrhu.
3. U kutiji **Podaci o udruzi** odaberite grad ili općinu i upišite poznate podatke (poglavlje 6.1).
4. U kutiji **Lokacija na karti** označite mjesto udruge (poglavlje 6.2). Ako lokacija nije sigurna, ostavite je praznom.
5. U kutiji **Kategorije** označite interese (najviše 3), područje djelovanja, vrste aktivnosti i ciljane skupine (poglavlje 6.3).
6. Po želji dodajte **Logo** i **Naslovnu fotografiju** (poglavlja 6.4 i 6.5). Uz svaku sliku upišite opis.
7. U kutiji **Objavi** (desno) kliknite **Spremi nacrt** da je zasad sačuvate, ili **Objavi** da odmah bude na javnoj stranici.

![Obrazac nove udruge: podaci](slike/07-obrazac-podaci.png)

Nakon spremanja pri vrhu se pojavljuju poruke. Ako su neke vrijednosti odbijene, one su ondje nabrojene (poglavlje 7).

Prije objave provjerite udrugu: **Pogledaj na stranici** u popisu otvara njen javni profil.

> Ne duplirajte: prije dodavanja pretražite popis po nazivu, jer udruga možda već postoji (i to možda kao arhivirana).

---

## 6. Uređivanje udruge: sva polja

Obrazac ima tri velike kutije u sredini i nekoliko manjih sa strane.

### 6.1 Podaci o udruzi

| Polje | Što upisati i što se događa |
|---|---|
| **Naziv udruge** (na vrhu) | Puni naziv udruge. Po njemu se udruga traži na stranici i prepoznaje pri uvozu. |
| **Grad ili općina sjedišta** | Odaberite s popisa. Po tome rade filter "Gdje" na javnoj stranici i prikaz mjesta uz udrugu. |
| **OIB** | 11 znamenki. Provjerava se kontrolna znamenka. Po OIB-u se udruga prepoznaje pri uvozu tablice. Zadano se **ne prikazuje javno** (poglavlje 15). |
| **Status u Registru udruga RH** | Nije provjereno, Aktivna, U mirovanju, U likvidaciji, Brisana iz Registra. Interna informacija za vas, vidi se u potpunom izvozu, a ne na javnoj stranici. |
| **Adresa sjedišta** | Ulica i broj, mjesto. Prikazuje se na profilu uz kartu. |
| **E-pošta** | Jedna ispravna adresa. |
| **Telefon** | Slobodan upis. Više brojeva možete odvojiti razmakom ili zarezom. |
| **Web stranica** | Npr. `www.primjer.hr`. Smije biti i s `https://`. |
| **Društvene mreže** | Jedna poveznica po retku (Facebook, Instagram i slično). Poveznice moraju počinjati s `http` ili `https`. |
| **Kratki opis za mlade** | Dvije do tri rečenice: čime se bave i kako se uključiti. Najviše 600 znakova (brojač je ispod polja). Prikazuje se na profilu u dijelu "O udruzi". |
| **Dob od / do** | Cijeli brojevi od 0 do 99. Iz raspona se računaju dobne skupine za filter na javnoj stranici (do 14, 15 do 18, 19 do 24, 25 do 30), a profil pokazuje npr. "15-25 god." |

### 6.2 Lokacija na karti

![Kutija Lokacija na karti](slike/08-lokacija.png)

Oznaku možete postaviti na četiri načina:

1. **Iz adrese**: kad u kutiji Podaci o udruzi upišete ili promijenite **Adresu sjedišta** i izađete iz polja, oznaka se sama postavi na tu adresu. Isto radi gumb **Pronađi adresu na karti** iznad karte. Ispod gumba piše koja je adresa pronađena: provjerite je na karti i po potrebi pomaknite oznaku. Ako je pronađeno samo mjesto ili kvart, poruka to kaže, a takva se oznaka ne prikazuje na javnoj karti dok je ne povučete na točno mjesto. Ako ste oznaku prije postavili ručno, promjena adrese je ne pomiče sama: kliknite gumb ako je želite premjestiti. Adresu se traži u OpenStreetMap podacima, pa nova ili neuobičajeno upisana adresa ponekad neće biti pronađena: tada oznaku postavite klikom.
2. **Klik na kartu**: oznaka se pojavi na mjestu klika.
3. **Povlačenje**: uhvatite plavu oznaku mišem i povucite je na točnu zgradu.
4. **Upis koordinata**: upišite broj u polja **Geografska širina** i **Geografska dužina** (npr. 45.3271 i 14.4422; zarez ili točka su svejedno), pa pritisnite Tab. Oznaka skoči na to mjesto.

Karta zumira tipkama **+** i **-** u kutu ili držanjem **Ctrl** (na Macu **Command**) uz kotačić miša. Kotačić bez tipke pomiče stranicu, a ne kartu.

Gumb **Ukloni s karte** briše oznaku i koordinate. Udruga se tada vidi u popisu na javnoj stranici, ali bez oznake na karti.

Koordinate moraju biti na području karte: širina od 44 do 46,1 i dužina od 13 do 16,6. Izvan toga se ne spremaju (poglavlje 7).

Kad oznaku postavite sami (klikom, povlačenjem ili upisom), ispod karte piše **"Oznaku je ručno postavio urednik. Uvoz tablice je neće pomaknuti."** Takva oznaka ostaje kakva jest i kod kasnijih uvoza. U popisu piše **Da, ručno**.

Ako lokacija nije sigurna, **ostavite je praznom**. Bolje je da udruga nema oznaku nego da ima pogrešnu.

### 6.3 Kategorije (filteri na javnoj stranici)

![Kutija Kategorije](slike/09-kategorije.png)

- **Interesi**: **najviše 3**. Kad označite treći, ostali se onemoguće i pojavi se poruka "Najviše 3 interesa. Odznačite jedan da biste odabrali drugi." **Boju oznake na karti** i točke u popisu daje prvi označeni interes u popisu (redoslijed popisa određuje administrator, poglavlje 10). Interesi su prvi i najvažniji filter na javnoj stranici.
- **Područja djelovanja**: prvo odabrano je glavno područje.
- **Vrste aktivnosti** i **Ciljane skupine**: označite sve što vrijedi.

Dobne skupine i grad ne biraju se ovdje: dob se računa iz raspona godina, a grad se bira u kutiji Podaci o udruzi.

### 6.4 Logo

![Bočna traka: Objavi, Logo, Naslovna fotografija](slike/10-bocna-traka.png)

1. Kliknite **Odaberi logo** (ili **Zamijeni logo**). Otvara se medijska knjižnica: odaberite postojeću sliku ili učitajte novu (PNG, JPG ili WebP, po mogućnosti kvadratnu), pa kliknite **Postavi logo**.
2. U polje **Opis logotipa za čitače zaslona** upišite kratak opis, npr. "Logotip udruge Naziv".
3. **Ukloni** briše logo.

**Opis je obavezan** čim je slika dodana (to je pristupačnost za slijepe i slabovidne posjetitelje). Logo se na javnoj stranici prikazuje u zaglavlju profila.

### 6.5 Naslovna fotografija

Kutija **Naslovna fotografija** (desno, ispod loga) nije obavezna. Kliknite **Postavi naslovnu fotografiju**, odaberite sliku i u medijskoj knjižnici kliknite gumb **Postavi naslovnu fotografiju**. Fotografija se prikazuje velika na vrhu profila.

Opis fotografije upisujete u polje **Opis naslovne fotografije** u kutiji Logo (npr. "Članovi kluba na treningu"). Također je **obavezan** kad je fotografija dodana. Za uklanjanje kliknite **Ukloni naslovnu fotografiju**.

### 6.6 Kutija "Iz tablice Grada"

Samo za čitanje. Pokazuje koliko je puta udruga otvorena na javnoj stranici ("Otvaranja: profil..., na karti...") i, za udruge preuzete iz stare tablice, izvorne upise (područje, aktivnost, skupina). Kategorije u obrascu su prijedlog izveden iz njih. Za nove udruge piše da nisu uvezene iz tablice.

### Što se prikazuje javno

Javno se prikazuje: naziv, grad ili općina, raspon godina, opis, kategorije (interesi, područja rada, ciljane skupine, dobne skupine), kontakti (telefon, e-pošta, društvene mreže, web), adresa s kartom, logo, naslovna fotografija i datum zadnjeg ažuriranja. Što se od kontakata i adrese prikazuje, određuje administrator u Postavkama (poglavlje 15). OIB i status u Registru udruga RH se ne prikazuju.

![Profil udruge na javnoj stranici](slike/34-javna-profil.png)

---

## 7. Što znače poruke o provjeri unosa

Kad spremite udrugu, sustav provjerava unos. Vrijednost koja ne zadovoljava pravila **se ne sprema**, a pri vrhu stranice piše koja je to i zašto. Ostali podaci se spremaju normalno. Ispravite polje i spremite ponovno.

![Poruka o odbijenim vrijednostima](slike/12-validacija.png)

| Poruka | Što znači i što učiniti |
|---|---|
| **OIB: mora imati 11 znamenki** | OIB ima manje ili više od 11 znamenki. Provjerite i upišite ponovno. |
| **OIB: kontrolna znamenka ne odgovara (provjerite tipfeler)** | 11 znamenki je, ali ne tvore ispravan OIB: vjerojatno je pogreška u tipkanju. |
| **E-pošta: "..." nije ispravna adresa** | Nedostaje @ ili dio iza nje (npr. `ana@primjer`). Ispravite adresu. Zalutala točka ili zarez na kraju adrese se sami uklanjaju. |
| **Web stranica: "..." nije web adresa (http ili https)** | Upišite adresu poput `www.primjer.hr` ili `https://primjer.hr`. Adrese drugih vrsta se ne prihvaćaju. |
| **Društvene mreže: redak "..." nije web adresa** | Taj redak nije spremljen. Jedna poveznica po retku, počinje s `http` ili `https`. |
| **Koordinate: moraju biti brojevi na području karte (širina 44 do 46,1, dužina 13 do 16,6)** | Upisane koordinate nisu brojevi ili su izvan područja karte. Oznaka nije spremljena. Postavite je klikom na kartu. |
| **Dob: "od" je bio veći od "do", zamijenjeno je** | Upisali ste raspon obrnuto (npr. 30 do 15). Sustav ga je sam okrenuo (15 do 30). Provjerite je li to ono što ste htjeli. |
| **Dob od / Dob do: mora biti cijeli broj od 0 do 99** | Upišite cijeli broj bez teksta. |
| **Opis: ima ... znakova, skraćen je na 600** | Opis je predug i skraćen je. Skratite ga sami da završi onako kako želite. |
| **Interesi: najviše 3** | Spremljena su prva tri. Odaberite ona koja najbolje opisuju udrugu. |
| **"..." nije podatak, pa je ostavljeno prazno** | Upisali ste nešto poput "nema" ili "-" umjesto podatka. Polje ostaje prazno. |
| **Udruga nije objavljena: upišite opis logotipa i naslovne fotografije (polje u kutiji Logo), pa kliknite Objavi.** | Dodali ste sliku bez opisa. Udruga je spremljena kao nacrt ("Nacrt je spremljen."). Upišite opis (poglavlje 6.4) i kliknite **Objavi**. |

![Poruka o nedostajućem opisu slike](slike/13-bez-opisa.png)

Ista se pravila primjenjuju i pri uvozu tablice (poglavlje 11).

---

## 8. Objava, nacrt, arhiva i vraćanje iz arhive

### Tri stanja i što vide posjetitelji

| Stanje | Gdje piše | Na javnoj stranici |
|---|---|---|
| **Nacrt** | Status: Nacrt | Nije vidljiva. Ni u popisu, ni na karti, ni u otvorenim podacima. |
| **Objavljeno** | Status: Objavljeno | Vidljiva u popisu, na karti (ako ima oznaku), kao profil i u otvorenim podacima. |
| **Arhivirano** | Status: Arhivirano | Nije vidljiva. Poveznica na njen profil pokazuje poruku "Ova udruga nije u registru. Možda je profil povučen ili je poveznica pogrešna." Zapis ostaje u administraciji i izvozima. |

![Što posjetitelj vidi za arhiviranu udrugu](slike/37-javna-arhivirano.png)

Promjene stanja vidljive su javno najkasnije u roku od otprilike minute. Svaka promjena stanja upisuje se u Zapis aktivnosti.

### Kutija "Objavi"

- **Spremi nacrt**: sprema udrugu bez objave. Poruka: "Nacrt je spremljen."
- **Objavi** (za već objavljenu **Ažuriraj**): sprema i objavljuje. Poruke: "Udruga je objavljena." (prvi put) i "Promjene su spremljene." (kasnije).
- **Status**: ne mijenjajte ga ručno (poveznica **Uredi**), koristite gumbe i kvačicu Arhiviraj.
- Administrator ispod toga ima poveznicu **Premjesti u smeće** (vidi niže).
- **Arhiviraj**: kvačica za povlačenje sa stranice (vidi niže).

Nakon objave pri vrhu stranice piše "Udruga je objavljena."

![Poruka nakon objave](slike/14-objavljeno.png)

### Arhiviranje

Dva načina:
1. **U popisu**: zadržite miša na retku i kliknite **Arhiviraj**. Pojavit će se poruka "Udruga je arhivirana i više se ne vidi na javnoj stranici."
2. **U uređivanju**: označite kvačicu **Arhiviraj (povuci s javne stranice, zapis ostaje)** u kutiji Objavi i kliknite **Ažuriraj**.

Arhivirajte udrugu koja više ne djeluje, ili koja ne želi biti u registru. Ne brišite je.

### Skupno skrivanje (više udruga odjednom)

Primjer: sakriti sve udruge koje nemaju telefon.

1. Kliknite **Objavljenih** iznad popisa, odaberite filter (npr. **Bez telefona** ili **Bez oznake na karti**) i kliknite **Filtriraj**.
2. Provjerite popis, pa označite kvačicu u zaglavlju tablice (označi sve) ili samo pojedine udruge.
3. U izborniku **Grupne radnje** odaberite **Sakrij s javne stranice (arhiviraj)** i kliknite **Primijeni**.

Poruka pokazuje koliko je udruga skriveno. Skrivaju se samo objavljene udruge; one ostaju u registru, u popisu **Arhivirano**, s oznakom **Skriveno skupno** i datumom.

Vraćanje: u popisu **Arhivirano** označite udruge s oznakom **Skriveno skupno** i odaberite grupnu radnju **Vrati iz arhive na javnu stranicu**. Pazite da ne označite i udruge koje su arhivirane iz drugog razloga (bez te oznake). Udruga čija slika nema opis ne vraća se; poruka je imenuje, pa opis upišite u kutiji Logo i kliknite **Objavi**.

### Vraćanje iz arhive

Arhivirane udruge vidite klikom na **Arhivirano** iznad popisa.

![Popis arhiviranih udruga](slike/16-popis-arhivirano.png)

1. **U popisu**: na retku kliknite **Vrati iz arhive (kao nacrt)**. Poruka: "Udruga je vraćena iz arhive kao nacrt." Udruga postaje nacrt i nije javna dok je ne objavite.
2. **U uređivanju**: kutija Objavi pokazuje "Arhivirano. Ne vidi se na javnoj stranici. Gumb Objavi je vraća na stranicu." Označite kvačicu **Vrati iz arhive kao nacrt** i kliknite **Spremi nacrt**, ili izravno kliknite **Objavi** da udruga odmah bude opet javna.

![Kutija Objavi za arhiviranu udrugu](slike/19-arhivirano-uredi.png)

Pažnja: klik na **Spremi nacrt** **bez** kvačice ostavlja udrugu arhiviranom.

### Trajno brisanje (samo administrator)

Administrator u uređivanju udruge, ispod gumba **Ažuriraj**, ima poveznicu **Premjesti u smeće** (poruka: "Udruga je premještena u smeće." s poveznicom **Poništi**). Zapis tada ide u pregled **Smeće** (poveznica iznad popisa), gdje su **Vrati** (poruka "Udruga je vraćena iz smeća.", udruga postaje nacrt) i **Trajno obrisati** (poruka "Udruga je trajno obrisana."). Trajno obrisana udruga ne može se vratiti (u Zapisu aktivnosti ostaje samo bilješka "obrisano" s nazivom). Gotovo uvijek je bolje arhivirati.

![Poruka nakon premještanja u smeće](slike/17-smece-poruka.png)

![Pregled Smeće](slike/18-admin-smece.png)

### Kad dvije osobe uređuju istu udrugu

Ako udrugu koju otvorite već uređuje netko drugi, pojavi se prozor "[korisnik] već uređuje ovu objavu. Želite li preuzeti uređivanje?" s gumbima **Sve udruge** (odustajanje) i **Preuzmi**. Preuzimanjem druga osoba gubi mogućnost spremanja te udruge, pa preuzimajte samo kad je dogovoreno.

![Zaključan zapis](slike/23-zakljucan-zapis.png)

---

## 9. Udruga bez precizne lokacije

Registar je namjerno strog: oznaka se na javnoj karti prikazuje samo ako je lokacija **precizna**, na razini ulice ili točnije.

Udruga ostaje u popisu i ima profil, ali **nema oznaku na karti** u ovim slučajevima:
- nije upisana lokacija (stupac "Na karti" kaže **Ne**), ili
- lokacija je pronađena samo približno, po mjestu ili kvartu (stupac kaže **Ne, lokacija nije precizna**).

Na javnoj stranici uz takvu udrugu umjesto gumba "Na karti" piše **bez potvrđene lokacije**.

![Javno: udruga bez potvrđene lokacije](slike/38-javna-bez-lokacije.png)

U uređivanju se tada ispod karte vidi crvena napomena: "Lokacija je pronađena samo približno (mjesto ili kvart), pa se oznaka ne prikazuje na javnoj karti. Povuci oznaku na točnu adresu i spremi."

![Napomena o približnoj lokaciji](slike/11-lokacija-priblizna.png)

**Kako popraviti:**
1. U popisu odaberite filter **Bez oznake na karti** i kliknite **Filtriraj**.
2. Otvorite udrugu, u kutiji **Lokacija na karti** povucite oznaku na točnu adresu (ili upišite koordinate).
3. Kliknite **Ažuriraj**. U popisu piše **Da, ručno**, a udruga dobiva oznaku na javnoj karti.

Oznaka **Da, ulica** znači da je oznaka na ulici, ali bez kućnog broja. Takva se oznaka prikazuje na javnoj karti. Filter **Oznaka na ulici, bez kućnog broja** pomaže pronaći ih i, po želji, pomaknuti na točnu zgradu.

![Popis: stupac Na karti](slike/06-popis-nije-precizna.png)

---

## 10. Šifrarnik (administrator)

Šifrarnik su popisi kategorija koje urednici označavaju na udrugama. Nalaze se u izborniku **Registar udruga**: **Interesi**, **Područja djelovanja**, **Vrste aktivnosti**, **Ciljane skupine**, **Dobne skupine**, **Gradovi i općine**.

Svaka stranica ima lijevo obrazac za dodavanje, a desno popis (ime, opis, slug, broj udruga). Za uređivanje zadržite miša na retku i kliknite **Uredi**; za brisanje kliknite **Obriši** na dnu stranice uređivanja.

![Uređivanje interesa](slike/40-interes-uredi.png)

Nakon spremanja ("Stavka ažurirana.") ispod poruke je poveznica **← Natrag na popis**.

![Interes spremljen](slike/42-interes-spremljen.png)

### Interesi: posebna polja

| Polje | Značenje |
|---|---|
| **Ime** | Puni naziv interesa (npr. "Gluma, film i scena"). |
| **Slug** | Dio adrese. Ostavite prazno da se stvori sam. |
| **Opis** | Neobavezno. Ne prikazuje se javno. |
| **Redoslijed** | Manji broj je prije u popisu filtera i u obrascu udruge. Ujedno određuje prvenstvo za **boju oznake**: boju daje prvi označeni interes u tom popisu. |
| **Boja** | Boja gumba, točke u popisu i oznake na karti. |
| **Kratki naziv** | Najviše 20 znakova, prikazuje se na gumbu na vrhu javne stranice (npr. "Gluma i film"). Prazno znači puni naziv. |

### Pravilo za boju

Boja mora biti **dovoljno tamna da na njoj bijeli tekst bude čitljiv** (kontrast najmanje 4,5 : 1). Ako odaberete presvijetlu boju, obrazac to odmah odbije i pokaže poruku (interes se ne sprema dok ne odaberete tamniju boju), npr.:

> Boja #ffee00 je presvijetla za bijeli tekst (kontrast 1,2 : 1, treba najmanje 4,5 : 1). Odaberite tamniju boju.

![Poruka o presvijetloj boji](slike/41-boja-presvijetla.png)

### Ostali popisi

**Područja djelovanja**, **Vrste aktivnosti**, **Ciljane skupine**, **Dobne skupine** i **Gradovi i općine** imaju Ime, Slug, Opis i **Redoslijed**. Redoslijed određuje poredak u filterima.

### Na što paziti

- **Preimenovanje** kategorije mijenja naziv na svim udrugama i na javnoj stranici.
- **Brisanje** kategorije uklanja je sa svih udruga koje je imaju.
- Popis **Gradovi i općine** sadrži svih 36 gradova i općina Primorsko-goranske županije. Pri uvozu se naziv prepoznaje i bez riječi "Grad" ili "Općina" ("Rijeka" je isto što i "Grad Rijeka"), bez obzira na velika i mala slova i dijakritike.
- **Dobne skupine** se dodjeljuju automatski iz raspona godina i ne označavaju se ručno. Ne mijenjajte ih bez dogovora s izvođačem.
- Svaka promjena popisa vidljiva je na javnoj stranici u roku od otprilike minute i upisuje se u Zapis aktivnosti.

---

## 11. Uvoz iz tablice (administrator)

**Registar udruga, Uvoz.** Služi za masovno dodavanje ili ažuriranje udruga iz tablice (npr. Excel tablice Grada). Uvoz uvijek ima dva koraka: **pregled** i tek onda **primjena**. Dok ne potvrdite, ništa se ne mijenja u registru.

![Obrazac za uvoz](slike/50-uvoz-obrazac.png)

### Datoteke

- **.xlsx** (Excel radna knjiga; čita se prvi list),
- **.csv** (odvojen točkom sa zarezom ili zarezom, UTF-8 ili Windows-1250),
- **.json** (izvoz iz ovog registra).

Najviše 10 MB i 5000 redaka.

**Stari format .xls nije podržan.** Ako ga pokušate učitati, vidjet ćete poruku:

> Stari .xls format nije podržan. U Excelu odaberite Spremi kao > Excel radna knjiga (.xlsx) ili CSV.

U Excelu otvorite datoteku, odaberite **Datoteka, Spremi kao** i vrstu **Excel radna knjiga (.xlsx)**, pa učitajte novu datoteku.

![Poruka za stari .xls](slike/51-uvoz-xls-greska.png)

### Zaglavlje tablice

Prvi redak (jedan od prvih deset redaka) mora imati stupac čije ime sadrži **Naziv**. Ostali stupci prepoznaju se po riječima u zaglavlju: Sjedište ili Grad ili Općina, E-mail, Telefon ili Mobitel, Web, Društvene mreže, Područje, Dob (ili "po godina"), Ciljana skupina, Vrsta aktivnosti, OIB, Adresa. Stupci koje ne prepozna se preskaču.

### Korak 1: pregled

1. Kliknite **Odaberi datoteku** i odaberite je.
2. Po želji označite dvije opcije:
   - **Nove udruge objavljuju se odmah**: bez ove kvačice nove udruge se spremaju kao nacrti za provjeru.
   - **Prazna ćelija u tablici briše postojeći podatak**: bez ove kvačice prazna ćelija ostavlja postojeći podatak.
3. Kliknite **Prikaži pregled**.

Pregled pokazuje brojke:

| Brojka | Značenje |
|---|---|
| **Nova** | Udruge kojih još nema u registru. |
| **Izmjena** | Postojeće udruge kojima se mijenja barem jedno polje. |
| **Bez promjene** | Udruge koje su već jednake tablici. |
| **Preskočeno** | Redak koji se u datoteci pojavljuje dvaput (piše "dvaput u datoteci"). |
| **Redaka s upozorenjem** | Redci u kojima je neka vrijednost odbijena. |

U tablici ispod, za svaku udrugu piše što će se dogoditi: kod izmjene je za svako polje prikazana stara vrijednost (prekrižena) i nova. **Stupac Upozorenja** navodi vrijednosti koje ne zadovoljavaju pravila (OIB, e-pošta, web, koordinate, opis, dob, interesi, grad). Takva se vrijednost **ne upisuje**, a postojeći podatak ostaje.

![Pregled uvoza](slike/52-uvoz-pregled.png)

### Korak 2: primjena ili odustajanje

- **Primijeni N promjena** upisuje promjene. Nakon toga piše npr. "Uvoz je gotov: 3 novih udruga, 5 izmijenjenih."
- **Odustani** ne mijenja ništa ("Uvoz je otkazan, ništa nije promijenjeno.").

Pregled vrijedi sat vremena i vezan je uz vašu prijavu. Ako je datoteka u međuvremenu promijenjena, odustanite i učitajte je ponovno. Nema opcije "poništi uvoz", pa prije većeg uvoza preuzmite potpuni izvoz (poglavlje 12).

### Kako se udruge prepoznaju

1. Prvo po **OIB-u**: ako u registru postoji udruga s istim OIB-om, to je ona (bez obzira na naziv).
2. Ako OIB-a nema ili ga nema u registru, po **nazivu** (ne razlikuju se velika i mala slova, dijakritici ni interpunkcija).
3. Ako nema podudaranja, udruga je **nova**.

Prepoznavanje obuhvaća i nacrte i arhivirane udruge, pa uvoz ne stvara duplikate onih koje ste arhivirali.

### Što uvoz ne dira

- **Ručno postavljene oznake na karti** se ne pomiču: koordinate iz tablice se za takve udruge ignoriraju.
- Prazne ćelije ne brišu podatke (osim ako ste to uključili).
- Odbijene vrijednosti ne brišu postojeće.

Nakon uvoza provjerite nekoliko udruga (kategorije i lokaciju), a nove nacrte pregledajte prije objave. Uvoz se upisuje u Zapis aktivnosti.

---

## 12. Izvoz i otvoreni podaci

**Registar udruga, Izvoz** (dostupno uredniku i administratoru).

![Stranica Izvoz](slike/53-izvoz.png)

### Potpuni izvoz ("Sve udruge, sva polja")

Sadrži **sve udruge**, uključujući nacrte i arhivirane, te interna polja (OIB, status u Registru udruga RH, stanje objave). Služi za arhivu, kontrolu i obradu u Excelu.

1. Po želji odaberite filtere: **Objava** (sve, objavljene, nacrti, arhivirane), **Grad/općina**, **Interes**, **Područje**, **Ciljana skupina**, **Dobna skupina**. Bez filtera izvoze se sve udruge.
2. Kliknite **Preuzmi XLSX (Excel)**, **Preuzmi CSV** ili **Preuzmi JSON**.

Datoteka se zove npr. `registar-udruga-potpuni-2026-11-19.xlsx`; s filterima ima u nazivu i riječ "filtrirano".

### Javni izvoz ("Javni podaci")

Samo objavljene udruge i samo polja koja je Grad odobrio za javnost (Postavke, poglavlje 15). To je isto što posjetitelji dobivaju na stranici Otvoreni podaci. Gumbi: XLSX, CSV, JSON.

### Formati

- **XLSX**: jedan list, podebljano zaglavlje, brojevi su brojevi, a tekst se nikad ne tumači kao formula.
- **CSV**: stupci su odvojeni **točkom sa zarezom** i kodirani u UTF-8, pa se u Excelu otvara ispravno (hrvatski znakovi). Ako se u Excelu sve slije u jedan stupac, otvorite ga preko **Podaci, Iz teksta/CSV** i odaberite razdjelnik "točka sa zarezom", ili koristite XLSX.
- **JSON**: za programere i druge sustave.

### Stalne adrese otvorenih podataka

Na dnu stranice Izvoz navedene su tri adrese koje uvijek daju **trenutne objavljene javne podatke**, bez ručnog preuzimanja. Mogu se predati portalu otvorenih podataka:

- `/otvoreni-podaci/registar-udruga.csv`
- `/otvoreni-podaci/registar-udruga.json`
- `/otvoreni-podaci/registar-udruga.xlsx`

(ispred njih ide adresa stranice registra). Ove adrese se osvježavaju u roku od 5 minuta (preglednici i posrednici ih smiju kratko pamtiti), pa promjena može malo kasniti. Na javnoj stranici **Otvoreni podaci** posjetitelji vide popis polja i gumbe za CSV i JSON.

![Javna stranica Otvoreni podaci](slike/36-javna-otvoreni-podaci.png)

Svaki izvoz upisuje se u Zapis aktivnosti (tko, kada, koliko udruga). Potpuni izvoz sadrži OIB i kontakte, pa ga čuvajte i dijelite oprezno.

---

## 13. Statistika

**Registar udruga, Statistika** (urednik i administrator).

![Statistika](slike/54-statistika.png)

Pri vrhu su pločice: **udruga ukupno**, **aktivnih (objavljenih)**, **nacrta**, **neaktivnih (arhiviranih)**, **otvaranja profila** i **prikaza na karti**.

Ispod je **Raspodjela aktivnih udruga**: broj objavljenih udruga po gradu ili općini, području djelovanja, interesu, ciljanoj skupini i dobnoj skupini. Udruga s više kategorija broji se u svakoj od njih. Redak **(nije upisano)** pokazuje udruge bez te kategorije.

Gumbi **Preuzmi izvještaj (XLSX)** i **Preuzmi izvještaj (CSV)** daju izvještaj s istim brojkama i popisom pregleda po udruzi (datoteka `registar-udruga-statistika-datum`). Na dnu je tablica **Pregledi po udruzi** poredana od najotvaranijih, a klik na naziv otvara udrugu.

### Kako se brojanje radi bez kolačića

- Broji se **otvaranje profila** udruge i **klik na "Na karti"** uz udrugu u popisu.
- Brojač **ne koristi kolačiće** i ne sprema IP adrese ni pojmove pretrage. Spremaju se samo zbirni brojevi po udruzi.
- Isti posjetitelj se za istu udrugu i istu vrstu broji **najviše jednom u 30 minuta**. To se radi kratkotrajnim anonimnim otiskom koji sam nestaje nakon 30 minuta. Zato posjetitelj ne mora davati privolu.
- Poznati botovi i zahtjevi bez oznake preglednika se ne broje.

Zato brojke pokazuju otprilike stvarnu posjećenost, a ne svaki klik. Vaši vlastiti probni posjeti isto se broje (jednom u 30 minuta po udruzi).

---

## 14. Zapis aktivnosti (administrator)

**Registar udruga, Zapis aktivnosti.** Pokazuje tko je što promijenio u registru i kada.

![Zapis aktivnosti](slike/55-zapis.png)

Stupci: **Vrijeme**, **Korisnik**, **Radnja**, **Udruga** (klik vodi na uređivanje), **Detalji**.

Zapis se zadano čuva zauvijek. Koliko se dugo čuva, administrator određuje u Postavkama (poglavlje 15).

Bilježe se, među ostalim: prijave, neuspjele prijave i odjave zbog neaktivnosti; dodavanje, promjena uloge i brisanje korisnika; dodavanje, uređivanje, promjena stanja i brisanje udruga (npr. "arhivirano → objavljeno"); uvoz i izvoz; promjene postavki i šifrarnika.

- **Filteri**: Korisnik, Radnja, Od, Do, pa kliknite **Filtriraj**. **Poništi filtre** ih uklanja.
- **Straničenje**: 50 zapisa po stranici; poveznice **Prethodna** i **Sljedeća** su ispod tablice.
- **CSV**: gumb **Preuzmi cijeli zapis (CSV)** (s filterima: **Preuzmi filtrirani zapis (CSV)**).

---

## 15. Postavke (administrator)

**Registar udruga, Postavke.**

![Postavke](slike/56-postavke.png)

### Javna objava

Odmah nakon instalacije registar je **zatvoren za javnost**. Javnu stranicu, profile udruga i otvorene podatke tada vide samo prijavljeni urednici i administratori, s malom oznakom "Pregled: registar još nije javan" na dnu stranice. Svi ostali vide poruku da je stranica u pripremi.

- **Poveznica za pregled**: pošaljite je onima koji trebaju vidjeti registar prije objave, a nemaju korisnički račun (npr. testni korisnici). Na pregledniku na kojem je otvore vrijedi 30 dana.
- **Nova poveznica**: poništava sve dosad poslane poveznice. Koristite je ako je poveznica otišla krivoj osobi.
- **Registar je javno dostupan**: uključite kvačicu i kliknite **Spremi postavke** na dan objave. Od tog trenutka registar vide svi. Objava se upisuje u Zapis aktivnosti.

### Karta

Podloga karte (ulice, nazivi mjesta) prenosi se jednom, nakon instalacije: odaberite datoteku `registar-karta-….rudk` koja je došla s dodatkom i kliknite **Prenesi kartu**. Prijenos ide u dijelovima i traje nekoliko minuta; ako se prekine, kliknite ponovno i nastavit će gdje je stao. Kad piše "Karta je postavljena.", gotovo je. Ažuriranje dodatka ne briše kartu.

### Javna polja

Označite koja se polja prikazuju na javnoj stranici i u otvorenim podacima: **Adresa sjedišta**, **Telefon**, **E-pošta**, **Web stranica**, **Društvene mreže**, **Lokacija na karti**, **OIB**.

Zadano je sve uključeno osim **OIB-a**. Isključeno polje ostaje u bazi i vidi se samo u administraciji. Promjene vrijede za javnu stranicu i za javni izvoz. Nakon odabira kliknite **Spremi postavke** ("Postavke su spremljene.").

### Gdje se prikazuje registar

Kvačica **Na naslovnici ove stranice**: registar je početna stranica. Ako je isključite, registar se prikazuje na stranici na koju stavite kratki kod `[registar_udruga]`. Profil udruge uvijek ima adresu oblika `.../udruga/naziv-udruge/`.

### Zapis aktivnosti: koliko dugo se čuva

Polje **Zapis aktivnosti čuva se ... mjeseci**: **0** znači zauvijek (zadano). Ako upišete broj veći od 0, zapisi stariji od toga brišu se svaki dan, a brisanje se upiše u zapis. Preporuka je ostaviti 0 dok Grad ne odredi rok čuvanja.

### Brisanje dodatka: ostavite isključeno

Kvačica **Pri brisanju dodatka obrišu se i svi podaci registra** je **zadano isključena i treba ostati isključena**.

- Isključeno: ako se dodatak u WordPressu ikad obriše (npr. nenamjerno), svi podaci ostaju u bazi i registar se može vratiti.
- Uključeno: brisanje dodatka **trajno briše** sve udruge, šifrarnike, postavke, zapis aktivnosti i ulogu Urednik registra, **bez povratka**. Slike u medijskoj knjižnici ostaju.

Uključite je samo ako Grad svjesno želi potpuno ukloniti registar, a prije toga preuzmite potpuni izvoz (poglavlje 12). Promjena ove kvačice upisuje se u Zapis aktivnosti.

---

## 16. Korisnici (administrator)

U izborniku **Korisnici** (WordPressov dio, ne unutar Registar udruga).

![Popis korisnika](slike/57-korisnici.png)

### Dodavanje novog urednika

1. **Korisnici, Dodaj korisnika**.
2. Upišite **Korisničko ime** i **E-poštu** (obavezno), po želji ime i prezime.
3. **Lozinka**: sustav predlaže jaku lozinku. Možete kliknuti **Generiraj lozinku** za drugu.
4. **Pošalji obavijest korisniku**: ako označite, korisnik dobiva e-poštu o novom računu (ovisi o tome šalje li poslužitelj e-poštu). Inače lozinku predajte osobno ili sigurnim kanalom.
5. **Uloga**: odaberite **Urednik registra** (ili Administrator). Nudi se samo ta dva izbora.
6. Kliknite **Dodaj korisnika**. Poruka: "Stvoren novi korisnik."

![Dodavanje korisnika](slike/58-korisnik-novi.png)

Novi urednik se prijavljuje kao u poglavlju 2. Preporučite mu da odmah promijeni lozinku.

### Promjena uloge

1. **Korisnici**, zadržite miša na korisniku i kliknite **Uredi**.
2. U polju **Uloga** odaberite novu ulogu.
3. Kliknite **Ažuriraj korisnika**.

Isto se može iz popisa: označite korisnika, u izborniku **Promijeni ulogu na...** odaberite ulogu i kliknite **Promijeni**.

![Polje Uloga](slike/59-korisnik-uloga.png)

### Deaktiviranje osobe koja više ne radi na registru

Preporučeno: u polju **Uloga** odaberite **Nema dodijeljene uloge za ovu web-stranicu** i kliknite **Ažuriraj korisnika**. Osoba se i dalje može prijaviti, ali nema pristup administraciji registra (vidi "Nažalost, nemate dopuštenje za pristup ovoj stranici."). Zapisi koje je ona unijela ostaju.

Alternativa je brisanje: **Korisnici**, na retku **Obriši**, pa **Potvrdi brisanje**. **Pažnja:** ako je osoba autor zapisa, WordPress na tom koraku nudi izbor između brisanja njenog sadržaja i pripajanja sadržaja drugom korisniku. **Nemojte birati brisanje sadržaja**, jer bi se obrisale udruge koje je ona unijela. Zato je skidanje uloge sigurnije.

![Brisanje korisnika](slike/60-korisnik-brisanje.png)

Nemojte brisati ni mijenjati jedinog administratora.

### Lozinka drugog korisnika

Na retku korisnika kliknite **Pošalji vraćanje izvorne lozinke** (korisnik dobiva e-poštu), ili otvorite **Uredi** i u dijelu **Upravljanje računom** kliknite **Postavi novu lozinku**.

Promjene korisnika (dodavanje, uloga, e-pošta, lozinka, brisanje) upisuju se u Zapis aktivnosti.

---

## 17. Javna stranica u kratko

Ovo je pregled da biste mogli odgovoriti na pitanja posjetitelja i udruga.

![Javna naslovnica](slike/30-javna-naslovnica.png)

**Naslovnica**: velika karta s popisom udruga u lijevom otoku. Gore je gumb "Pristupačnost" i izbornik: **Udruge**, **Otvoreni podaci**, **mojarijeka.hr**.

**Pretraga**: polje "Naziv, aktivnost ili ključna riječ" na karti. Popis se sužava dok upisujete. Ispod polja se vidi što je upisano i gumb **Očisti sve**.

![Pretraga i kontakt](slike/31-javna-pretraga.png)

**Interesi** su red gumba iznad karte (Sport, Pomaganje, Glazba...). Klik na interes prikazuje samo te udruge. Pored naziva je broj udruga.

**Filteri** (gumb na karti): otvara se bočna ploča sa skupinama **Što te zanima**, **Koliko imaš godina**, **Gdje (grad ili općina)**, **Za koga**, **Što rade** i **Područje rada**. Uz svaki izbor je broj udruga. Pri dnu su **Očisti sve** i **Pokaži N udruga**. Odabrani filteri vide se kao kvačice u popisu.

![Ploča s filterima](slike/32-javna-filteri.png)

![Filtrirani rezultati](slike/33-javna-filtrirano.png)

**Zone**: gumbi **Rijeka** i **Cijela županija** pomiču kartu.

**Karta**: oznake su u boji prvog interesa udruge. Ako je više udruga blizu, prikazuje se krug s brojem; klik ga rasprši. Karta se zumira kotačićem miša, dvoklikom, prstima na mobitelu ili tipkama + i - na tipkovnici kad je karta odabrana (gumbi + i - na karti uklonjeni su na zahtjev Grada); gumbi **Rijeka** i **Cijela županija** vraćaju pregled. Gumb u kutu karte otvara kartu preko cijelog prozora (Esc je zatvara).

**Popis**: svaka udruga ima naziv, mjesto, raspon godina te gumbe **Kontakt** (otvara telefon, e-poštu, društvene mreže i web) i **Na karti** (karta skače na oznaku). Udruge bez precizne lokacije umjesto toga imaju napomenu "bez potvrđene lokacije".

**Profil**: klik na naziv otvara stranicu udruge: logo, naslovna fotografija, "O udruzi", "Čime se bave" (klik na oznaku, npr. Sport, vraća na kartu sa svim udrugama te oznake), "Pitaj, istraži, poveži se:" (telefon, e-pošta, društvene mreže i web su ispunjeni gumbi koje se klikom otvara), "Gdje su" (adresa, karta i poveznica **Upute do lokacije u Google kartama**) i "Slično ovome". Gumb **Kopiraj poveznicu** kopira adresu profila, a **Natrag na rezultate** vraća na popis.

**Otvoreni podaci**: stranica s gumbima za CSV i JSON i popisom polja u izvozu (poglavlje 12).

**Pristupačnost**: gumb gore desno otvara ploču s postavkama koje se pamte u tom pregledniku:
- veličina teksta (A, A+, A++),
- visoki kontrast,
- lakše čitanje (šira slova, veći razmaci, pomaže kod disleksije),
- podcrtane poveznice,
- bez animacija,
- veliki pokazivač miša,
- pregled tipkovničkih prečaca; gumb **Vrati zadano** ih poništava.

![Ploča Pristupačnost](slike/35-javna-pristupacnost.png)

Stranica se može koristiti i tipkovnicom (Tab, Enter, Esc, strelice za pomicanje karte), a na početku stranice su poveznice **Preskoči na sadržaj** i **Preskoči na kartu**.

**Ako se podaci ne mogu učitati** (npr. privremeni prekid veze), umjesto popisa piše "Podaci se ne mogu učitati" i nudi se gumb **Pokušaj ponovno**.

![Poruka kad se podaci ne mogu učitati](slike/39-javna-greska-ucitavanja.png)

Gumbi, interesi i filteri imaju izgovorive nazive za čitače zaslona.

**Podnožje** pokazuje broj udruga u registru i datum zadnjeg ažuriranja, te poveznicu **Prijava za urednike**.

---

## 18. Česta pitanja i rješavanje problema

### "Udruga se ne vidi na karti"

Provjerite redom:
1. Je li udruga **objavljena**? Nacrt i arhivirana udruga nisu javni (poglavlje 8).
2. Ima li **oznaku**? U popisu stupac **Na karti** mora reći Da. Ako kaže **Ne** ili **Ne, lokacija nije precizna**, oznaku postavite kako piše u poglavlju 9.
3. Jesu li **koordinate** unutar područja karte (širina 44 do 46,1, dužina 13 do 16,6)? Izvan toga se ne spremaju.
4. Je li administrator u Postavkama isključio **Lokaciju na karti** (poglavlje 15)?
5. Pričekajte do minute i osvježite javnu stranicu (Ctrl+F5).

Udruga bez oznake ostaje u popisu i ima profil. To je namjerno.

### "Ne mogu objaviti udrugu"

- Dodali ste logo ili naslovnu fotografiju bez opisa: udruga se sprema kao nacrt uz poruku "Udruga nije objavljena: upišite opis ...". Upišite opis u kutiji **Logo** i kliknite **Objavi** (poglavlje 6.4).
- Sjedite predugo bez aktivnosti i sesija je istekla: pojavit će se prozor za ponovnu prijavu (poglavlje 2). Prijavite se u njemu i ponovno kliknite **Objavi**.
- Udruga je **arhivirana**: kliknite **Objavi** (vraća je odmah na stranicu) ili je prvo vratite iz arhive (poglavlje 8).
- Nemate ulogu za to (npr. ste bez uloge): obratite se administratoru.

### "Piše: Neke vrijednosti nisu spremljene ili su promijenjene"

Neka je vrijednost odbijena (OIB, e-pošta, web, koordinate, dob...). Poruka navodi koja i zašto. Ostalo je spremljeno. Ispravite polje i spremite ponovno. Popis poruka: poglavlje 7.

### "Promjena se ne vidi na javnoj stranici"

Podaci se na javnoj stranici osvježavaju u roku od otprilike minute. Pričekajte i osvježite stranicu s Ctrl+F5. Datoteke na stalnim adresama otvorenih podataka mogu kasniti do 5 minuta.

### "Uvoz kaže..."

| Poruka | Rješenje |
|---|---|
| **Stari .xls format nije podržan** | Spremite datoteku kao .xlsx ili CSV (poglavlje 11). |
| **U tablici nije pronađen stupac s nazivom udruge.** | Zaglavlje mora imati stupac čije ime sadrži "Naziv", unutar prvih deset redaka. |
| **Podržane su datoteke .xlsx, .csv i .json.** | Datoteka je druge vrste. |
| **Datoteka je veća od 10 MB.** / **Tablica ima više od 5000 redaka. Podijeli je na manje dijelove.** | Podijelite tablicu na dijelove. |
| **U datoteci nema nijedne udruge.** | Tablica je prazna ili zaglavlje nije prepoznato. |
| **Datoteka nije učitana.** | Pokušajte ponovno odabrati datoteku. |
| **Nema promjena. Registar je već usklađen s ovom tablicom.** | Nije greška: sve je već upisano. |
| **Upozorenje: Grad/općina: "..." nema u šifrarniku, pa je ostavljeno prazno.** | Naziv nije u popisu **Gradovi i općine** (razlika u velikim slovima, dijakriticima i riječi "Grad" ili "Općina" ne smeta, ali pravopisna pogreška smeta). Ispravite u tablici ili dodajte stavku u šifrarnik. |
| **Upozorenje: OIB / E-pošta / Web / Koordinate...** | Vrijednost je odbijena, a postojeći podatak ostaje. Ispravite u tablici i uvezite ponovno. |
| **Uvoz je otkazan, ništa nije promijenjeno.** | Odustali ste, ili je pregled istekao (vrijedi sat vremena). Učitajte datoteku ponovno. |

### "Na javnoj stranici piše: Podaci se ne mogu učitati"

Privremeni problem s vezom ili poslužiteljem. Kliknite **Pokušaj ponovno** ili pričekajte nekoliko minuta. Ako se ponavlja, javite administratoru poslužitelja.

### "Stranica kaže da nemam dopuštenje"

Vaša uloga (urednik) nema pristup toj stranici (uvoz, postavke, šifrarnik, zapis aktivnosti, korisnici). Obratite se administratoru.

### "Boja interesa se ne sprema"

Boja je presvijetla za bijeli tekst (poglavlje 10). Odaberite tamniju.

### "Odjavilo me je usred posla"

Nakon 30 minuta bez aktivnosti sustav odjavljuje. Prijavite se u prozoru koji se pojavi: tekst koji ste upisali ostaje (poglavlje 2). Prijava vrijedi najviše 12 sati.

### "Nisam dobio e-poštu za lozinku"

Provjerite neželjenu poštu. Ako ne stigne, administrator može postaviti novu lozinku (poglavlje 16).

### "Moja ručno postavljena oznaka se pomaknula nakon uvoza"

Ne bi smjela: ručne oznake se pri uvozu ne pomiču. Provjerite u popisu piše li uz udrugu **Da, ručno**. Ako piše samo **Da**, oznaka nije bila ručno postavljena. Povucite je opet na mjesto i spremite.

### "Stalna adresa otvorenih podataka daje grešku 404"

Administrator: u WordPressu otvorite **Postavke, Stalne veze** i kliknite **Spremi promjene** (bez izmjena). Adresa tada ponovno radi.

### "U Excelu se CSV čudno otvara"

CSV ima stupce odvojene točkom sa zarezom. Preuzmite **XLSX** ili CSV otvorite preko **Podaci, Iz teksta/CSV** (poglavlje 12).

### "Statistika pokazuje malo otvaranja"

Brojač ne broji botove, a istog posjetitelja broji najviše jednom u 30 minuta po udruzi (poglavlje 13).

### Što ne mijenjati

- **Status** (poveznica Uredi) u kutiji Objavi.
- **Skupno uređivanje** u popisu.
- **Brisanje dodatka** kvačicu u Postavkama.
- Ne brišite udrugu (arhivirajte je) i ne brišite korisnike koji su unosili udruge (skinite im ulogu).
