# Tehnička dokumentacija: Registar udruga za mlade

**Dodatak (WordPress plugin):** `registar-udruga`, verzija 0.1.11 (15. prosinca 2026.)
**Namjena dokumenta:** predaja Gradu Rijeci prema Zahtjevu v2, točka 10.3 (izvorni kod, baza i njezina struktura, konfiguracija, migracijske i deployment skripte, dokumentacija, neovisnost o jednom dobavljaču) i točka 9.3 (sigurnosne kopije i oporavak).
**Čitatelji:** informatička služba Grada i svaka buduća stručna osoba ili tvrtka koja preuzima održavanje.

**Ukratko.** Registar je jedan WordPress dodatak i jedna baza. Dodatak sam poslužuje javnu stranicu (karta, popis, filteri, profili), nudi REST sučelje i stalne adrese otvorenih podataka, a uređivanje se obavlja u WordPressovoj administraciji. Karta se crta iz datoteka na istom poslužitelju, bez ijednog zahtjeva prema trećoj strani; posjetitelji ne pokreću nikakve vanjske zahtjeve (jedini izlazni poziv je pretraživanje adrese u administraciji, poglavlje 1.4). Cijelo rješenje je mapa `registar-udruga/` (oko 116 MB, većinom podloga karte) plus baza; može se preseliti na bilo koji poslužitelj s PHP 8.1+ i Apacheom.

Sadržaj:
1. Pregled rješenja i arhitektura
2. Zahtjevi poslužitelja
3. Instalacija
4. Konfiguracija
5. Model podataka
6. Sučelja
7. Sigurnost
8. Sigurnosne kopije i povrat
9. Ažuriranje i deinstalacija
10. Izgradnja iz izvornog koda
11. Licence trećih strana
12. Rješavanje problema

Oznake u uglatim zagradama, npr. `[putanja na poslužitelju Grada]`, mjesta su koja ovise o poslužitelju Grada. Administrator Grada upisuje stvarnu vrijednost. Ništa u ovom dokumentu ne pretpostavlja postavke poslužitelja Grada koje nisu navedene.

---

## 1. Pregled rješenja i arhitektura

### 1.1 Komponente

| Komponenta | Što je | Gdje |
|---|---|---|
| WordPress dodatak | PHP kod: model podataka, REST, izvoz, uvoz, sigurnosne mjere, administracija | `wp-content/plugins/registar-udruga/` |
| Javna stranica | Jedna HTML datoteka (`public/app.html`) s ugrađenim stilovima i skriptom; dodatak je ispisuje sam, neovisno o aktivnoj WordPress temi | `public/app.html`, `public/store-wp.js` |
| Karta | MapLibre GL JS 5.24.0 s PMTiles datotekama, čitanim HTTP Range zahtjevima | `vendor/`, `basemap/` |
| Baza | Standardne WordPressove tablice plus jedna vlastita tablica `wp_rud_log` | MySQL ili MariaDB |
| Administracija | Izbornik "Registar udruga" u WordPressu (udruge, šifrarnici, uvoz, izvoz, statistika, zapis aktivnosti, postavke) | `includes/admin-*.php` |

Dodatak ne ovisi o drugim dodacima (ni Elementor, ni ACF, ni plaćeni dodaci) ni o određenoj temi.

### 1.2 Dijagram

```
 Posjetitelj (preglednik)
   |
   |  GET /                     (ili stranica s [registar_udruga])  -> HTML iz dodatka (public/app.html)
   |  GET /udruga/<slug>/       profil udruge (trajna poveznica)
   |  GET /wp-json/registar/v1/podaci   JSON, samo objavljene udruge i javna polja, ETag
   |  POST /wp-json/registar/v1/brojac  anonimni brojač (204, bez kolačića)
   |  GET /otvoreni-podaci/registar-udruga.csv|json|xlsx
   |  GET wp-content/plugins/registar-udruga/basemap/*.pmtiles   (HTTP Range, 206)
   v
 +----------------------- poslužitelj Grada (Apache + PHP) ----------------------+
 |  WordPress                                                                     |
 |   +-- dodatak registar-udruga ---- model.php  rest.php  export.php  frontend.php|
 |   |                                import.php security.php log.php cli.php     |
 |   +-- statičke datoteke: vendor/ (MapLibre, PMTiles), basemap/ (karta), fontovi |
 |  Baza: wp_posts (post_type 'udruga'), wp_postmeta, wp_terms*, wp_options,      |
 |        wp_usermeta, wp_rud_log                                                 |
 +--------------------------------------------------------------------------------+
   ^
   |  Urednik / administrator: /wp-admin/ (prijava, uređivanje, uvoz, izvoz)
```

### 1.3 Tijek javnog zahtjeva

1. Posjetitelj otvara naslovnicu (zadano) ili stranicu s kratkim kodom `[registar_udruga]`. Dodatak na `template_redirect` preuzima zahtjev, učitava `public/app.html`, zamjenjuje oznake `{{BASE}}`, `{{CFG}}`, `{{ADMIN}}`, `{{ROBOTS}}` i ispisuje stranicu. Tema se ne koristi.
2. Skripta u pregledniku dohvaća `GET /wp-json/registar/v1/podaci` i iscrtava popis i filtere. Odgovor je u predmemoriji (WordPress transient `rud_podaci_v1`, 1 dan, briše se pri svakoj promjeni) i nosi `ETag`.
3. Karta se učitava iz `basemap/pgz.pmtiles` i `basemap/okolica.pmtiles`; preglednik traži samo potrebne dijelove datoteke (HTTP Range). Fontovi oznaka (`basemap/fonts/`), sprite (`basemap/sprites/`) i fontovi sučelja (`vendor/fonts/`) također su lokalni.
4. Otvaranje profila i prikaz na karti javljaju se brojaču (`/brojac`), bez kolačića i bez spremanja IP adrese.
5. Bez JavaScripta stranica sadrži `<noscript>` popis udruga (ili profil), pa je sadržaj dostupan i tražilicama.

**Brzina na sporim vezama (od verzije 0.1.10).** Skripte karte učitavaju se asinkrono, pa se popis udruga prikazuje bez čekanja na kartu. Stranicu registra i odgovor `/podaci` dodatak sam sažima (gzip u PHP-u) kad preglednik to prihvaća, a preskače to ako sažimanje već radi poslužitelj. Za skripte i stilove u `vendor/` paket sadrži unaprijed sažete kopije (`.gz`), koje šalje `vendor/.htaccess` (Apache, `mod_rewrite` i `mod_mime`; `mod_headers` dodaje `Cache-Control`); bez tih modula poslužuju se obične datoteke. Na 3G vezi (1,6 Mbit/s) tekst je vidljiv za oko 2 s, a jedno otvaranje prenosi oko 1,2 MB. Ako se poslužitelj promijeni na nginx, `.htaccess` se ne čita: tada uključiti `gzip_static on;` za tu mapu.

### 1.4 Zahtjevi prema trećim stranama

Statičkom provjerom `public/app.html`, `public/store-wp.js` i administracijske skripte nema automatskih zahtjeva prema vanjskim domenama (nema CDN-a, vanjskih fontova, analitike ni vanjskog poslužitelja karata). Postoje samo poveznice koje korisnik sam otvara (mojarijeka.hr, upute do lokacije u Google kartama, poveznice na web stranice udruga iz podataka). Dodatak ne šalje e-poštu. Jedini odlazni HTTP zahtjev (od verzije 0.1.6) je pretraživanje adrese u administraciji: kad urednik upiše adresu sjedišta ili klikne "Pronađi adresu na karti", poslužitelj (ne preglednik urednika) šalje samo upisanu adresu na `https://nominatim.openstreetmap.org/search` (OpenStreetMap Foundation), ograničeno na Primorsko-goransku županiju, najviše jedan upit u sekundi, a rezultat se pamti 30 dana (`includes/admin-edit.php`, `ajax_geocode`). Posjetitelji javne stranice ne pokreću nikakve odlazne zahtjeve. Poveznica "Upute do lokacije u Google kartama" na profilu otvara Google karte tek kad je korisnik klikne. Odlazni zahtjevi koje radi sam WordPress (npr. provjera nadogradnji) nisu dio dodatka.

---

## 2. Zahtjevi poslužitelja

| Stavka | Zahtjev | Izvor / provjera |
|---|---|---|
| WordPress | najmanje 6.5 | zaglavlje dodatka (`Requires at least: 6.5`); razvojno okruženje radi na 7.1.5 |
| PHP | najmanje 8.1; testirano na 8.3.36 | zaglavlje (`Requires PHP: 8.1`); Grad je potvrdio PHP 8.3 ili noviji |
| PHP proširenje `zip` (ZipArchive) | potrebno za uvoz i izvoz u `.xlsx` (bez njega rade CSV i JSON, a dodatak ispisuje poruku) | `export.php`, `import.php` |
| PHP proširenje `SimpleXML` (uz `libxml`) | potrebno za čitanje `.xlsx` pri uvozu | `import.php` (`simplexml_load_string`) |
| PHP proširenje `mbstring` | potrebno (`mb_substr`, `mb_strlen`, `mb_strtolower`, `mb_check_encoding`, `mb_convert_encoding`) | `model.php`, `import.php` |
| PHP proširenje `json` | potrebno (standardno uključeno) | `rest.php`, `export.php` |
| PHP proširenje `gd` ili `imagick` | preporučeno: WordPress njima izrađuje manje veličine slika loga i naslovne fotografije (veličine `medium` i `large`) | WordPress, ne dodatak |
| Baza | MySQL ili MariaDB koju WordPress podržava, znakovni skup `utf8mb4`; razvojno MariaDB 11 | `log.php` (`dbDelta`) |
| Web poslužitelj | Apache 2.4 s uključenim `mod_rewrite` (ljepše poveznice), uz PHP; datoteke `.pmtiles` moraju se poslužiti uz podršku HTTP Range (`Accept-Ranges: bytes`, odgovor `206`) | provjereno na razvojnom Apacheu 2.4.69 (206, `Content-Range: bytes 0-1023/45402777`); javno dostupna provjera na poslužitelju Grada u ranijoj fazi također je pokazala 206 |
| Trajne poveznice | bilo koja struktura osim "Plain" (preporuka: "Naziv objave") jer `/udruga/<slug>/` i `/otvoreni-podaci/...` rade preko pravila prepisivanja | `frontend.php` |
| Disk | dodatak zauzima 116 401 591 bajt (oko 111 MiB): `basemap/pgz.pmtiles` 57 955 056 B, `basemap/okolica.pmtiles` 45 402 777 B, ostatak podloge (fontovi oznaka 773 datoteke, sprite) oko 12 MB, `vendor/` 1,5 MB, kod oko 300 KB. Uz to prostor za medijsku knjižnicu (logotipi i fotografije) i za sigurnosne kopije | `du -sb` |
| Memorija | `memory_limit` 128 MB ili više. Izmjereno: izvoz XLSX svih 216 objavljenih udruga na razvojnom okruženju uz WP-CLI dosegnuo je najviše oko 63 MB (alocirano). Uvoz `.xlsx` ograničen je na 10 MB datoteke, 5000 redaka i 30 MB raspakiranog sadržaja | mjerenje; `import.php` |
| Pisanje na disk | web korisnik mora pisati u `wp-content/uploads/` (slike) i u privremeni direktorij sustava (XLSX izvoz koristi `wp_tempnam`) | WordPress |
| Odlazni HTTPS | samo za pretraživanje adrese u administraciji: `nominatim.openstreetmap.org:443`. Ako ga vatrozid blokira, sve ostalo radi, a urednik oznaku postavlja klikom na kartu | vidi 1.4 |
| E-pošta (SMTP) | dodatku nije potrebna; potrebna je samo za WordPressove poruke (obnova lozinke, obavijesti novim korisnicima). Postavke SMTP-a Grada nisu poznate: `[SMTP poslužitelj, vrata i način prijave Grada]` | vidi 12.4 |
| HTTPS | obavezan u produkciji (točka 9.1 zahtjeva); izdaje ga i obnavlja Grad | |
| Kompresija | nije potrebna na poslužitelju: od verzije 0.1.10 dodatak sam sažima stranicu i `/podaci` (gzip u PHP-u) i šalje unaprijed sažete skripte (`vendor/.htaccess`). `mod_deflate` ne smeta. Datoteke `.pmtiles` ne smiju se kompresirati ni prenositi preko posrednika koji uklanja Range | izmjereno 15. 12. 2026. |

Ograničenje `upload_max_filesize` i `post_max_size` za dodatak nije bitno (instalacija ide preko SFTP-a), ali ograničava učitavanje fotografija i uvoz tablica (uvoz sam odbija datoteke veće od 10 MB).

---

## 3. Instalacija

### 3.1 Dva paketa: dodatak i karta

Isporuka ima dvije datoteke:

- `registar-udruga-<verzija>.zip` (oko 760 KB): sam dodatak, bez podloge karte. Prolazi kroz "Dodaci > Dodaj novi > Učitaj dodatak" i na poslužitelju s ograničenjem prijenosa od 2 MB (kakav je poslužitelj Grada: `upload_max_filesize` 2M, `post_max_size` 8M, `max_execution_time` 30).
- `registar-karta-<sha8>.rudk` (oko 110 MB): podloga karte (pmtiles, fontovi, ikone) u jednoj datoteci. Prenosi se u **Registar udruga > Postavke > Karta**, u dijelovima od 3 MB, pa ograničenja prijenosa ne smetaju. Prekinuti prijenos nastavlja se od mjesta gdje je stao. Dodatak provjerava SHA-256 iz `karta.json` i raspakira kartu u `wp-content/uploads/registar-udruga/karta/`.

Karta je u `uploads`, a ne u mapi dodatka, jer WordPress pri svakom ažuriranju dodatka briše i ponovno stvara njegovu mapu. Tako ažuriranje dodatka (novi mali zip) ne dira kartu. Nova datoteka karte potrebna je samo kad se promijeni podloga (tada Postavke javljaju "Dostupna je nova verzija karte"). Ako u `uploads` nema karte, dodatak koristi mapu `basemap/` unutar dodatka, ako postoji (razvoj ili ručno kopiranje).

Ako je u `wp-config.php` postavljeno `DISALLOW_FILE_MODS`, učitavač dodataka nije dostupan; tada se mapa `registar-udruga/` kopira na poslužitelj (SFTP ili cPanel upravitelj datoteka) u `wp-content/plugins/`, a karta se svejedno prenosi kroz Postavke.

### 3.2 Koraci

1. Čista WordPress instalacija (6.5 ili novija, PHP 8.1 ili noviji) s HTTPS-om.
2. Dodaci > Dodaj novi > Učitaj dodatak > `registar-udruga-<verzija>.zip` > Instaliraj > Aktiviraj. Registar se nakon prve aktivacije prikazuje **zatvoreno** (vidi 4.1, Javna objava).
3. Registar udruga > Postavke > Karta: odabrati `registar-karta-<sha8>.rudk` > Prenesi kartu. Na brzoj vezi traje nekoliko minuta. Poruka "Karta je postavljena." znači da je provjera SHA-256 prošla.
4. Provjeriti da poslužitelj poslužuje kartu s Range zahtjevima (vidi 12.1):
   `curl -sI -H 'Range: bytes=0-1023' https://[adresa registra]/wp-content/uploads/registar-udruga/karta/okolica.pmtiles` mora vratiti `206 Partial Content`.
5. Registar udruga > Uvoz: JSON izvoz registra ili tablica Grada > Prikaži pregled > Primijeni.
6. Postavke > Trajne poveznice: "Naziv objave" i spremiti.
7. Provjeriti javnu stranicu kroz poveznicu za pregled, pa na dan objave uključiti "Registar je javno dostupan" i u Postavke > Čitanje isključiti "Onemogući pretraživačima indeksiranje".

Instalacija na poslužitelj Grada izvedena je upravo ovako (proba na čistoj instalaciji s istim ograničenjima: svih 227 zapisa preneseno, šifrarnici jednaki).

### 3.3 Što radi aktivacija

- Registrira vrstu zapisa `udruga`, šest šifrarnika i status `arhivirano`.
- Dodaje ulogu `rud_urednik` ("Urednik registra") i ovlasti administratoru.
- Stvara tablicu `[prefiks tablica]rud_log`.
- Puni početne šifrarnike iz `data-sifrarnik.json`: 14 područja, 9 vrsta aktivnosti, 12 interesa, 5 ciljanih skupina, 4 dobne skupine.
- Registrira pravila prepisivanja `/udruga/<slug>/` i `/otvoreni-podaci/registar-udruga.<csv|json|xlsx>` i osvježava ih.
- Zapisuje `rud_db_version`.

**Gradovi i općine (`rud_opcina`)**: svih 36 gradova i općina Primorsko-goranske županije upisuje se automatski pri prvom učitavanju administracije nakon aktivacije. Uvoz namjerno ne stvara nove pojmove (da tipfeler ne zagadi filtere), pa naziv koji nije na popisu odbacuje uz upozorenje "nema u šifrarniku". Primjer dijela popisa:

```
Grad Čabar, Grad Cres, Grad Crikvenica, Grad Delnice, Grad Kastav, Grad Krk, Grad Mali Lošinj,
Grad Novi Vinodolski, Grad Opatija, Grad Rab, Grad Rijeka, Općina Čavle, Općina Fužine, Općina Jelenje,
Općina Kostrena, Općina Lokve, Općina Lovran, Općina Matulji, Općina Mrkopalj, Općina Omišalj,
Općina Punat, Općina Ravna Gora, Općina Skrad, Općina Vinodolska, Općina Viškovo, Općina Vrbnik
```

Primjer za jedan pojam (slug se izvodi iz naziva, npr. `grad-rijeka`):
`wp term create rud_opcina "Grad Rijeka" --slug=grad-rijeka`

### 3.4 Prvi koraci u administraciji

1. Prijaviti se kao administrator. U izborniku je "Registar udruga" (Udruge, Dodaj udrugu, Interesi, Područja djelovanja, Vrste aktivnosti, Ciljane skupine, Dobne skupine, Gradovi i općine, Uvoz, Izvoz, Statistika, Zapis aktivnosti, Postavke). Izbornici "Objave" i "Komentari" skriveni su (filter `rud_hide_blog_menus`).
2. Registar udruga > Postavke: odabrati koja se polja javno prikazuju (zadano su javni adresa, telefon, e-pošta, web, društvene mreže i lokacija na karti, a OIB nije) i hoće li se registar prikazivati na naslovnici.
3. Provjeriti šifrarnike (nazivi, redoslijed, boje i kratki nazivi interesa).
4. Uvesti podatke (Uvoz, ili `wp registar uvoz`, vidi 6.4).
5. Stvoriti korisnike (3.5).

### 3.5 Korisnici i uloge

Korisnike dodaje administrator: Korisnici > Dodaj novog. Na popisu uloga nude se samo dvije (filter `editable_roles`): **Administrator** i **Urednik registra**. Preporuke: jedan osobni račun po osobi, jake jedinstvene lozinke, bez dijeljenih računa (zapis aktivnosti bilježi korisnika). Matrica ovlasti je u 7.1.

Prvom administratoru WordPress dodjeljuje ID 1. Naredba `wp registar uvoz --primijeni` upisuje promjene u ime korisnika s ID-jem 1, pa taj račun mora postojati (ako ne postoji, zapis aktivnosti bilježit će radnju kao korisnika 0).

---

## 4. Konfiguracija

### 4.1 Postavke u administraciji (Registar udruga > Postavke, ovlast `rud_manage`)

| Postavka | Opcija | Zadano | Značenje |
|---|---|---|---|
| Karta | `rud_karta` | nije postavljena | SHA-256, vrijeme i broj datoteka zadnje prenesene karte (Postavke > Karta). Datoteke su u `wp-content/uploads/registar-udruga/karta/`; brišu se pri deinstalaciji samo ako je uključeno brisanje podataka |
| Javna objava | `rud_zatvoreno`, `rud_pregled_kljuc` | zatvoreno (`1`) pri prvoj aktivaciji | Dok je `1`, naslovnica registra, `/udruga/…`, `/otvoreni-podaci/…` i REST `registar/v1` vide samo korisnici s ovlašću `edit_udruge` i preglednici s kolačićem `rud_pregled` (postavlja ga poveznica `?pregled=<ključ>`, HMAC ključa, 30 dana, HttpOnly). Ostali dobivaju 503 stranicu "u pripremi" (REST 403), sve uz `Cache-Control: no-store`. Nova poveznica mijenja ključ i poništava stare kolačiće. Javna objava: kvačica u Postavkama ili `wp option update rud_zatvoreno 0` |
| Javna polja | `rud_javno` | adresa, telefon, e-pošta, web, društvene mreže, karta uključeni; OIB isključen | Što se prikazuje na javnoj stranici, u REST-u i u otvorenim podacima. Isključeno polje ostaje u bazi i vidi se samo u administraciji |
| Na naslovnici | `rud_naslovnica` | uključeno (`1`) | Registar se prikazuje na naslovnici. Ako je isključeno, prikazuje se na stranici koja sadrži kratki kod `[registar_udruga]`. Adresa profila `/udruga/<slug>/` radi uvijek |
| Brisanje dodatka | `rud_obrisi_pri_deinstalaciji` | isključeno | Vidi 9.3 |

Svaka promjena postavki bilježi se u zapis aktivnosti i briše predmemoriju javnih podataka.

### 4.2 Opcije u bazi (`wp_options`)

`rud_db_version`, `rud_javno`, `rud_naslovnica`, `rud_zatvoreno`, `rud_pregled_kljuc`, `rud_karta`, `rud_obrisi_pri_deinstalaciji`, `rud_podaci_izmijenjeno`, `rud_upgrade_lock` (privremeno). Točan opis je u `struktura-baze.sql`. Opcije se mogu čitati i mijenjati WP-CLI-jem: `wp option get rud_javno`.

### 4.3 Filteri (kuke) za programere

| Filter | Zadano | Gdje | Što radi |
|---|---|---|---|
| `rud_idle_minutes` | `30` | `security.php` | Broj minuta neaktivnosti nakon kojeg se korisnik odjavljuje. Donja granica je 5 (manje vrijednosti se podižu na 5) |
| `rud_hide_blog_menus` | `true` | `admin-edit.php` | Ako vrati `false`, izbornici "Objave" i "Komentari" ostaju vidljivi |
| `rud_client_ip` | `$_SERVER['REMOTE_ADDR']` | `rest.php` | IP adresa posjetitelja za zaštitu brojača od ponavljanja (koristi se samo za izračun soljenog otiska, ne sprema se). Iza obrnutog posrednika (reverse proxy, load balancer) treba vratiti stvarnu adresu klijenta, inače svi posjetitelji dijele isti otisak i broje se rijetko |

Primjer (u `wp-content/mu-plugins/` ili u temi):

```php
add_filter( 'rud_idle_minutes', fn() => 20 );
add_filter( 'rud_client_ip', fn( $ip ) => $_SERVER['HTTP_X_FORWARDED_FOR'] ?? $ip ); // samo ako je posrednik pouzdan
```

Dodatak ne definira vlastite `do_action` kuke. Redovite WordPressove kuke koje dodatak koristi (npr. `transition_post_status`, `save_post_udruga`) mogu se koristiti i izvana.

### 4.4 Konstante

Dodatak definira: `RUD_VERSION` (verzija), `RUD_FILE`, `RUD_DIR` (putanja mape), `RUD_URL` (URL mape). Ne čita vlastite konstante iz `wp-config.php`. Relevantne WordPressove konstante: `DISALLOW_FILE_MODS` (ako je `true`, nadogradnje dodatka idu samo preko SFTP-a, što je ionako preporučeni put), `WP_ENVIRONMENT_TYPE`, `WP_MEMORY_LIMIT`. Interne konstante klasa (npr. `RUD_Import::MAX_ROWS` 5000, `RUD_Import::MAX_UNZIPPED` 30 MB, `RUD_Model::OPIS_MAX` 600, `RUD_Model::INTERESA_MAX` 3, `RUD_Model::LAT_RANGE` i `LNG_RANGE`, `RUD_REST::THROTTLE` 30 minuta) mijenjaju se u izvornom kodu.

### 4.5 Gdje su podaci o izgledu

Boje, kratki nazivi i redoslijed interesa i ostalih šifrarnika uređuju se na stranici pojedinog pojma (ne u kodu). Izgled javne stranice dolazi iz `public/app.html` (generirano, vidi 10).

---

## 5. Model podataka

Potpun opis, uz stvarni `CREATE TABLE`, nalazi se u `docs/predaja/struktura-baze.sql`. Ovdje je sažetak. Provjereno na razvojnoj bazi (232 zapisa vrste `udruga`: 216 objavljenih, 11 arhiviranih, 3 automatska nacrta WordPressa).

### 5.1 Vrsta zapisa `udruga`

Nejavna (`public: false`), s korisničkim sučeljem u administraciji, bez REST-a vrste zapisa (`show_in_rest: false`) i bez vlastitih pravila prepisivanja (poveznicu `/udruga/<slug>/` obrađuje dodatak). Podržava naslov, naslovnu fotografiju (`thumbnail`) i revizije. Ovlasti su zasebne (`capability_type` `udruga`/`udruge`), pa običan WordPress "Urednik" ili "Autor" nema pristup registru.

`post_title` je naziv, `post_name` je slug.

### 5.2 Statusi

| Status | U JSON-u (`objava`) | Značenje |
|---|---|---|
| `publish` | `objavljeno` | Javno vidljivo |
| `draft`, `pending` | `nacrt` | Interno |
| `arhivirano` | `arhivirano` | Vlastiti status: povučeno s javne stranice, zapis ostaje (točka 4 zahtjeva). Vraća se gumbom Objavi ili "Vrati iz arhive kao nacrt" |
| `trash` | | U smeću; brisanje je samo za administratora |
| `auto-draft` | | Privremeni zapis WordPressa pri otvaranju obrasca; nema značenja za registar |

Samo `publish` ulazi u javni REST i u otvorene podatke. Pokušaj objave udruge s loga ili fotografijom bez alternativnog teksta vraća zapis u nacrt uz poruku.

### 5.3 Polja udruge (`wp_postmeta`)

Svi ključevi počinju s `rud_`.

| Ključ | Format | Značenje |
|---|---|---|
| `rud_oib` | 11 znamenki, kontrolna znamenka ISO 7064 (MOD 11,10) | OIB; zadano nije javan |
| `rud_address` | tekst | Adresa sjedišta |
| `rud_email` | ispravna adresa, do 254 znaka | E-pošta |
| `rud_phone` | tekst | Telefon (može sadržavati više brojeva) |
| `rud_website` | `http(s)://...` ili bez sheme; do 300 znakova | Web stranica; sheme poput `javascript:` odbijaju se |
| `rud_social` | tekst, jedna web adresa po retku | Društvene mreže |
| `rud_opis` | tekst, najviše 600 znakova | Kratki opis |
| `rud_status` | `AKTIVAN`, `MIROVANJE`, `LIKVIDACIJA`, `BRISAN` | Status u Registru udruga RH; nikad javno |
| `rud_lat`, `rud_lng` | decimalni stupnjevi WGS84, do 7 decimala; širina 44,0 do 46,1, dužina 13,0 do 16,6 | Lokacija oznake na karti (područje podloge karte) |
| `rud_precision` | tekst | Preciznost lokacije: oznake geokodiranja iz migracije (`house`, `road`, `square`...) ili `rucno`. Preširoke vrijednosti (`locality`, `neighbourhood`, `suburb`, `hamlet`, `city_district`, `city`, `town`, `village`, `county`, `state`, `postcode`, `no-result`) znače da se oznaka ne prikazuje na javnoj karti, a udruga ostaje u popisu |
| `rud_pin_rucno` | `1` | Oznaku je ručno postavio urednik; uvoz ne prepisuje koordinate |
| `rud_dob_min`, `rud_dob_max` | cijeli broj 0 do 99 | Dobni raspon |
| `rud_logo` | ID privitka | Logo (slika iz medijske knjižnice) |
| `rud_logo_alt`, `rud_naslovna_alt` | tekst, do 200 znakova | Alternativni tekst; obavezan ako slika postoji |
| `rud_izvorno` | JSON tekst `{"podrucje":[],"aktivnost":[],"skupina":[]}` | Izvorni slobodni tekst iz tablice Grada, sačuvan uz zapis (informativno) |
| `rud_red_<taksonomija>` | serijalizirano polje slugova | Redoslijed pojmova koji je složio urednik; prvo područje je glavno. Ključevi: `rud_red_rud_podrucje`, `rud_red_rud_aktivnost`, `rud_red_rud_skupina`, `rud_red_rud_interes`, `rud_red_rud_dobna` |
| `rud_n_profil`, `rud_n_karta` | cijeli broj | Anonimni zbrojni brojači otvaranja profila i prikaza na karti |
| `_thumbnail_id` | ID privitka | Naslovna fotografija (WordPressov standardni ključ) |

Primjer stvarnog zapisa na razvojnoj bazi (`wp post meta list <ID>`): `rud_email`, `rud_phone`, `rud_website`, `rud_social`, `rud_address`, `rud_oib`, `rud_status = AKTIVAN`, `rud_lat = 45.328217`, `rud_lng = 14.4470695`, `rud_precision = house`, `rud_dob_min = 13`, `rud_dob_max = 30`, `rud_izvorno`, te `rud_red_*`.

### 5.4 Šifrarnici (taksonomije)

Nejavne, nehijerarhijske, bez pravila prepisivanja. Stvaranje, uređivanje i brisanje pojmova ima ovlast `manage_sifrarnik` (administrator); dodjeljivanje pojmova udruzi ima ovlast `edit_udruge` (i urednik).

| Taksonomija | Naziv u administraciji | Ključ u JSON-u | Napomena | Pojmova (razvoj) |
|---|---|---|---|---|
| `rud_interes` | Interesi | `interesi` | najviše 3 po udruzi; pojam ima boju i kratki naziv | 12 |
| `rud_podrucje` | Područja djelovanja | `podrucja` | | 14 |
| `rud_aktivnost` | Vrste aktivnosti | `aktivnosti` | | 9 |
| `rud_skupina` | Ciljane skupine | `skupine` | | 5 |
| `rud_dobna` | Dobne skupine | `dobne` | izvodi se sam pri spremanju iz `rud_dob_min` i `rud_dob_max`: `do14` (0 do 14), `15-18`, `19-24`, `25-30` | 4 |
| `rud_opcina` | Gradovi i općine | `opcina` | točno jedan pojam po udruzi; ne ulazi u šifrarnik javnog JSON-a (vraća se kao naziv) | 26 |

`slug` pojma je stabilni ključ u JSON-u i izvozu, a `name` je prikazani naziv. Promjena sluga pojma mijenja ključ koji vide vanjski korisnici otvorenih podataka, pa je treba izbjegavati.

Meta pojmova (`wp_termmeta`): `rud_red` (redoslijed, cijeli broj), `rud_boja` (samo interesi, `#rrggbb`, kontrast s bijelim tekstom najmanje 4,5 : 1, inače se ne sprema), `rud_kratko` (samo interesi, do 20 znakova).

### 5.5 Tablica `wp_rud_log`

Stvarna shema (izvezeno `SHOW CREATE TABLE` na razvojnoj bazi):

| Stupac | Tip | Napomena |
|---|---|---|
| `id` | bigint(20) unsigned, AUTO_INCREMENT, PRIMARY KEY | |
| `t` | datetime, NOT NULL, KEY | vrijeme prema vremenskoj zoni WordPressa |
| `user_id` | bigint(20) unsigned, NOT NULL, default 0 | 0 = sustav ili nepoznat korisnik |
| `action` | varchar(64), NOT NULL | vrsta radnje |
| `post_id` | bigint(20) unsigned, NOT NULL, default 0, KEY | udruga na koju se radnja odnosi |
| `detail` | text, NULL | kratki opis |

Zapisuju se: dodavanje, uređivanje, promjena statusa (objava, povlačenje, arhiviranje, vraćanje, uključujući "staro → novo"), brisanje, uvoz, izvoz, čišćenje, promjena postavki, promjene šifrarnika, te korisnički računi (prijava, neuspjela prijava, odjava zbog neaktivnosti, novi korisnik, promjena e-pošte, lozinke ili imena, promjena uloge, brisanje). Ne zapisuju se IP adrese ni podaci posjetitelja javnog dijela. Kod neuspjele prijave sprema se upisano korisničko ime, pa zapis smiju vidjeti samo administratori (tako je i podešeno). Dodatak ne briše stare retke; zapis raste (na razvojnoj bazi oko 900 redaka zauzima oko 200 KB). Politika čuvanja (npr. godišnje arhiviranje) odluka je Grada.

### 5.6 Ostalo u bazi

Uloga `rud_urednik` i ovlasti (zapisane u opciji `[prefiks tablica]user_roles`), korisnička meta `rud_last_seen`, privremeni podaci (transienti `rud_podaci_v1`, `rud_b_*`, `rud_notice_*`, `rud_uvoz_plan_*`). Popis je u `struktura-baze.sql`.

---

## 6. Sučelja

### 6.1 REST

**`GET /wp-json/registar/v1/podaci`** (javno, bez prijave)
- Vraća samo objavljene udruge i samo javna polja; filtriranje je na poslužitelju.
- Zaglavlja: `ETag: "<md5>"`, `Cache-Control: public, max-age=60`. Zahtjev s `If-None-Match` koji odgovara vraća `304`.
- Predmemorija: transient `rud_podaci_v1` (1 dan), briše se pri svakoj promjeni udruge, pojma, postavki i brisanja.
- Oblik odgovora:
  - `generated` (datum `Y-m-d`), `count` (broj udruga)
  - `sifrarnik`: `interesi` (svaki element: `key`, `label`, `boja`, `kratko`), `podrucja`, `aktivnosti`, `skupine`, `dobne` (svaki: `key`, `label`)
  - `settings.javno`: logičke vrijednosti `adresa`, `oib`, `telefon`, `email`, `web`, `mreze`, `karta`
  - `items`: niz udruga s poljima `id`, `slug`, `name`, `opcina`, `email`, `phone`, `website`, `social`, `address`, `oib`, `lat`, `lng`, `precision`, `dobMin`, `dobMax`, `opis`, `logo`, `naslovna`, `logoAlt`, `naslovnaAlt`, `objava`, `azurirano`, `podrucja`, `aktivnosti`, `skupine`, `dobne`, `interesi`
  - Polje koje je isključeno u Postavkama vraća se kao `null`. Polje `status` (Registar RH) nikad se ne vraća javno. Koordinate se vraćaju kao `null` ako je preciznost lokacije preširoka.
  - `logo` i `naslovna` su URL-ovi slika iz medijske knjižnice (veličine `medium` i `large`).

**`POST /wp-json/registar/v1/brojac`** (javno)
- Tijelo JSON: `{"id": <ID udruge>, "kind": "profil" | "karta"}`. Uvijek odgovara `204`, bez sadržaja.
- Broji samo objavljene udruge. Zaštita od napuhavanja: isti posjetitelj za istu udrugu i vrstu broji se najviše jednom u 30 minuta; zaštita koristi istjecajući soljeni otisak (`wp_hash` od IP adrese, ID-a i vrste), ne sprema IP adresu i ne postavlja kolačić. Zahtjevi bez User-Agenta i poznati botovi (npr. `bot`, `crawl`, `curl`, `wget`, `python`, `headless`, `lighthouse`) ne broje se. Povećanje je atomarno (`UPDATE ... meta_value + 1`).

### 6.2 Otvoreni podaci (stalne adrese)

- `/otvoreni-podaci/registar-udruga.csv`
- `/otvoreni-podaci/registar-udruga.json`
- `/otvoreni-podaci/registar-udruga.xlsx`

Uvijek trenutno objavljeni javni podaci (ista polja kao javni izvoz u administraciji). Zaglavlja: `Cache-Control: public, max-age=3600`, `Last-Modified`, `ETag`, `Access-Control-Allow-Origin: *`; podržani su uvjetni zahtjevi (`304`). CSV: UTF-8 s BOM-om, razdjelnik točka-zarez. XLSX: jedan list, zaglavlje podebljano i zamrznuto, brojevi kao brojevi, tekst nikad kao formula. JSON: `generated`, `count`, `sifrarnik`, `items` (bez `settings`).

CSV/XLSX stupci (javni): Naziv, Grad/općina, Adresa, E-pošta, Telefon, Web, Društvene mreže, Dob od, Dob do, Interesi, Područja djelovanja, Aktivnosti, Ciljane skupine, Opis, Širina, Dužina, Ažurirano, Poveznica. Potpuni izvoz u administraciji dodaje iza Naziva: OIB, Status u Registru RH, Objava.

Pravilo prepisivanja registrira se pri aktivaciji i pri nadogradnji. Ako adresa daje 404: vidi 12.2.

### 6.3 Javne adrese stranice

| Adresa | Sadržaj |
|---|---|
| `/` (ili stranica s `[registar_udruga]`) | popis, filteri, karta |
| `/udruga/<slug>/` | profil; za nepostojeći ili neobjavljen slug vraća HTTP 404 s porukom "udruga nije u registru"; ima `canonical` i opis za tražilice |
| `#/otvoreni-podaci` | opis otvorenih podataka u aplikaciji |

Stranica šalje zaglavlja `X-Content-Type-Options: nosniff` i `Referrer-Policy: strict-origin-when-cross-origin`, a `robots` meta oznaka slijedi WordPressovu postavku "Vidljivost za tražilice".

### 6.4 WP-CLI

Naredbe (provjereno s `wp help registar`):

```
wp registar uvoz <datoteka> [--primijeni] [--objavi] [--brisi-prazno]
wp registar ocisti [--primijeni]
wp registar izvoz [--sve]
```

| Naredba | Opis |
|---|---|
| `uvoz` | Čita `.xlsx`, `.csv` ili `.json`. Bez `--primijeni` samo ispisuje pregled (novih, izmjena, bez promjene, preskočenih, upozorenja). `--primijeni` upisuje. `--objavi` nove zapise objavljuje (inače postaju nacrti; JSON s poljem `objava` slijedi to polje). `--brisi-prazno` dopušta da prazna ćelija obriše postojeći podatak (zadano ne briše). Uparivanje: najprije OIB, zatim naziv (bez velikih slova, dijakritika i interpunkcije); ponovljeni uvoz iste datoteke ne mijenja ništa. Upisuje u ime korisnika s ID-jem 1 |
| `ocisti` | Jednokratno čišćenje postojećih zapisa: placeholderi ("NEMA OSTAVITI PRAZNO", "-") i neispravne vrijednosti (e-pošta, web, OIB, koordinate izvan karte, opis dulji od 600 znakova, dob), istom provjerom kao uvoz. Bez `--primijeni` samo ispisuje. Vrijednosti koje nisu placeholderi, a neispravne su, ostavljaju se uz upozorenje "RUČNO" |
| `izvoz` | JSON na standardni izlaz. Bez `--sve` samo objavljene udruge i javna polja; `--sve` svi statusi i interna polja |

Primjeri: `wp registar uvoz /putanja/udruge.xlsx` (pregled), `wp registar uvoz /putanja/udruge.xlsx --primijeni --objavi`, `wp registar izvoz --sve > potpuni-izvoz.json`. Ostale korisne naredbe: `wp rewrite flush`, `wp plugin list`, `wp option list --search='rud_*'`, `wp db export`.

Uvoz je moguć i u administraciji (Registar udruga > Uvoz, ovlast `rud_import`): učitavanje datoteke (do 10 MB, `.xlsx`, `.csv`, `.json`), pregled promjena s upozorenjima, pa potvrda. Pregled vrijedi 1 sat. Stari `.xls` nije podržan. Stupci tablice Grada prepoznaju se po nazivu, ne po redoslijedu (naziv, sjedište, e-pošta, telefon, web, društvene mreže, područje, dob, ciljana skupina, vrsta aktivnosti, OIB, adresa).

---

## 7. Sigurnost

### 7.1 Ovlasti i uloge

Dvije uloge u izborniku korisnika: Administrator i Urednik registra. Ovlasti dodaje aktivacija; postojeće ovlasti pri nadogradnji se ne prepisuju, pa promjene koje Grad napravi ostaju.

| Radnja | Ovlast | Administrator | Urednik registra |
|---|---|---|---|
| Pregled, dodavanje, uređivanje udruga | `edit_udruge`, `edit_others_udruge`, `edit_published_udruge`, `read_private_udruge`, `edit_private_udruge` | da | da |
| Objava, povlačenje, arhiviranje, vraćanje | `publish_udruge` | da | da |
| Brisanje udruge (smeće, trajno) | `delete_udruge`, `delete_others_udruge`, `delete_published_udruge`, `delete_private_udruge` | da | ne (urednik arhivira) |
| Učitavanje slika (logo, fotografija) | `upload_files` | da | da |
| Dodjela kategorija udruzi | `edit_udruge` | da | da |
| Uređivanje šifrarnika (pojmovi, boje, redoslijed) | `manage_sifrarnik` | da | ne |
| Uvoz iz tablice | `rud_import` | da | ne |
| Izvoz (javni i potpuni, uključujući OIB i interna polja) | `edit_udruge` | da | da |
| Statistika i izvještaj | `rud_view_stats` | da | da |
| Zapis aktivnosti | `rud_manage` | da | ne |
| Postavke registra | `rud_manage` | da | ne |
| Korisnici (dodavanje, uloge) | WordPressove ovlasti | da | ne |

Napomena za Grad: urednik može preuzeti potpuni izvoz, koji sadrži OIB i interna polja. Ako to nije željeno, ovlast `edit_udruge` za izvoz treba zamijeniti strožom u kodu (`admin-pages.php`, `handle_export`).

### 7.2 Zaštita od napada na aplikaciju

- **CSRF:** svi obrasci i radnje u administraciji koriste WordPressove nonce-ove (`check_admin_referer`, `wp_verify_nonce`): uvoz i potvrda uvoza, izvoz, statistika, zapis aktivnosti, postavke, polja šifrarnika, spremanje udruge, arhiviranje.
- **Ovlasti:** svaki obradnik provjerava `current_user_can` prije izvršenja.
- **SQL injection:** upiti koriste `$wpdb->prepare` i WordPressov API (`get_posts`, `wp_set_object_terms`).
- **XSS:** izlaz u administraciji i na javnoj stranici je escapan (`esc_html`, `esc_attr`, `esc_url`); javna skripta escapa vrijednosti i dopušta samo `http(s)` poveznice. Polja se čiste pri spremanju (uklanjanje HTML oznaka i upravljačkih znakova).
- **Provjera unosa:** jedna provjera za obrazac, uvoz, WP-CLI i čišćenje: OIB (kontrolna znamenka), e-pošta, web adresa (`javascript:`, `data:` i slične sheme odbijaju se), koordinate unutar područja karte, dob 0 do 99, opis do 600 znakova, najviše 3 interesa, nepoznata općina se odbacuje (ne stvara se). Placeholderi ("NEMA", "-", "n/a") tretiraju se kao prazno.
- **Datoteke:** uvoz prihvaća samo `.xlsx`, `.csv`, `.json`, do 10 MB, do 5000 redaka; `.xlsx` ima ograničenje raspakirane veličine od 30 MB (zaštita od zip bombe) i čita se bez mrežnih učitavanja vanjskih entiteta (`LIBXML_NONET`). Slike (logo) moraju biti slike iz medijske knjižnice (`wp_attachment_is_image`), a WordPress provjerava vrste učitanih datoteka.
- **CSV injekcija:** izvoz u CSV dodaje apostrof ćelijama koje počinju s `=`, `+`, `-`, `@` (osim telefonskih brojeva); XLSX tekst je uvijek tekst.
- **Zaštita nejavnih podataka:** javni REST, otvoreni podaci i `<noscript>` popis rade iz iste funkcije koja uklanja interna polja (OIB prema postavci, status u Registru RH uvijek). Neobjavljene i arhivirane udruge nisu u javnim odgovorima.

### 7.3 Prijava, sesija, neaktivnost

- **Odjava nakon neaktivnosti:** zadano 30 minuta (filter `rud_idle_minutes`, najmanje 5). Aktivnost se prati prijavljenom skriptom (pokret miša, tipke, klik, pomicanje); samo srce (heartbeat) ne produljuje sesiju. Otvoreni obrazac ne gubi tekst: WordPress traži ponovnu prijavu u prozoru.
- **Kolačić prijave:** najviše 12 sati (filter `auth_cookie_expiration`, prioritet 99), čak i uz "Zapamti me".
- **Lozinke:** pohranjuje WordPress (hash). Obnova lozinke je WordPressova i zahtijeva ispravnu e-poštu poslužitelja.
- **Ograničavanje neuspjelih prijava (rate limiting), točka 9.1 zahtjeva:** dodatak ga **ne implementira**. Neuspjele prijave samo se bilježe u zapis aktivnosti. Ograničavanje prijava osigurava Wordfence (Grad ga dopušta i preferira), vidi 7.7. Prije puštanja u rad treba uključiti i provjeriti.

### 7.4 Sprječavanje otkrivanja korisničkih imena

- `/wp-json/wp/v2/users` (i `/users/<id>`) za neprijavljene vraća 404 (provjereno).
- `?author=N` i `/author/<ime>/` preusmjeravaju na naslovnicu (HTTP 301, provjereno).
- Korisnici su izbačeni iz `wp-sitemap.xml`.
- Nije pokriveno: poruke pri prijavi (WordPress razlikuje "nepoznato korisničko ime" i "pogrešna lozinka") i `xmlrpc.php`, koji dodatak ne isključuje (na razvojnom okruženju odgovara na GET s 405). Preporuka: isključiti XML-RPC pravilom poslužitelja ili Wordfenceom ako se ne koristi.

### 7.5 Zapis aktivnosti i privatnost

Zapis (`wp_rud_log`) sadrži korisnika, vrijeme, radnju i udrugu, bez IP adresa. Pristup imaju samo administratori. Javni brojač ne koristi kolačiće, ne sprema IP adresu ni pojmove pretrage; kratkotrajni otisak od 30 minuta je jednosmjerni soljeni hash i nestaje sam (WordPress ga briše dnevnim zadatkom `delete_expired_transients`, osim ako je u upotrebi vanjska objektna predmemorija, kad istječe prema njezinim pravilima). U zapisu aktivnosti se kod neuspjele prijave čuva upisano korisničko ime.

### 7.6 Zaglavlja i sadržajna politika

Dodatak postavlja `X-Content-Type-Options` i `Referrer-Policy` na javnoj stranici. Content-Security-Policy nije postavljen; javna stranica sadrži ugrađene (inline) skripte i stilove, pa bi stroga politika zahtijevala `'unsafe-inline'` ili kasniju prilagodbu. Zaglavlja HSTS i ostala postavlja poslužitelj Grada.

### 7.7 Preporuke za Grad

1. Isključivo HTTPS, uz HSTS; ispravno preusmjeravanje s HTTP-a.
1. Isključiti popis sadržaja mapa (`Options -Indexes` u `.htaccess` ili konfiguraciji Apachea), da se mape poput `/wp-content/uploads/` ne mogu pregledavati u pregledniku.
2. Wordfence (ili ekvivalent): uključiti ograničavanje prijava i blokiranje napadača. Pravila ograničenja brzine ne smiju blokirati `GET /wp-json/registar/v1/podaci` i `POST /wp-json/registar/v1/brojac`, a odgovori na Range zahtjeve za `.pmtiles` ne smiju se prekidati. Jedini izlazni promet dodatka je pretraživanje adrese u administraciji prema `nominatim.openstreetmap.org:443` (poglavlje 1.4); ako ga vatrozid blokira, urednici oznaku postavljaju klikom na kartu. Ovo nije testirano na poslužitelju Grada: nakon instalacije jedan puni sken Wordfencea i provjera karte.
3. Redovito ažurirati WordPress jezgru, PHP i druge dodatke; tijekom jamstvenog razdoblja kritične zakrpe dodatka isporučuje izrađivač.
4. Jake, jedinstvene lozinke; jedan račun po osobi; ukloniti račune osoba koje više ne rade s registrom.
5. Po želji dodatak za dvofaktorsku prijavu (2FA); registar ga ne zahtijeva ni ne sprječava.
6. Ne postavljati `WP_DEBUG_DISPLAY` na produkciji.
7. Sigurnosne kopije i test povrata (8).

---

## 8. Sigurnosne kopije i povrat (točka 9.3 zahtjeva)

Zahtjev: automatizirane dnevne kopije baze, fotografija i dokumenata; čuvanje najmanje 30 dana na odvojenoj lokaciji unutar EU/EGP-a; jedan dokumentirani test povrata prije puštanja u rad. Alat za kopiranje bira i pokreće Grad na svojem poslužitelju: `[alat i raspored sigurnosnih kopija Grada]`. Administrator Grada mora prije puštanja u rad pisano potvrditi da kopije obuhvaćaju sve stavke iz 8.1.

### 8.1 Što se mora kopirati

| Stavka | Što | Zašto |
|---|---|---|
| Baza (cijela) | sve tablice WordPressa s prefiksom `[prefiks tablica]`, uključujući **`[prefiks tablica]rud_log`** (zapis aktivnosti), korisnike, uloge, opcije | udruge, šifrarnici, postavke, korisnici i zapis aktivnosti su u bazi |
| Medijska knjižnica | `[putanja na poslužitelju Grada]/wp-content/uploads/` | logotipi i naslovne fotografije (u bazi je samo veza) |
| Dodatak | `[putanja na poslužitelju Grada]/wp-content/plugins/registar-udruga/` | kod i podloga karte; može se i ponovno postaviti iz isporučenog izvora, ali kopija ubrzava povrat |
| Konfiguracija | `wp-config.php` (bez javnog izlaganja), `.htaccess` | pristupni podaci baze, ključevi, pravila prepisivanja. Čuvati odvojeno i zaštićeno: sadrži tajne |
| Ostalo | popis drugih dodataka i tema s verzijama (`wp plugin list`, `wp theme list`) | za vjerni povrat |

Podloga karte (`basemap/`) iznosi oko 113 MB i ne mijenja se; dovoljno ju je kopirati nakon svake nove verzije dodatka, a ne svaki dan (ako alat to omogućuje, uz inkrementalne kopije).

### 8.2 Predloženi raspored

| Što | Učestalost | Čuvanje |
|---|---|---|
| Baza (izvoz SQL) | svaki dan, izvan radnog vremena | najmanje 30 dana (zahtjev), preporuka 30 dnevnih plus 12 mjesečnih |
| `wp-content/uploads/` | svaki dan (inkrementalno) | najmanje 30 dana |
| Mapa dodatka i `wp-config.php` | nakon svake promjene verzije i jednom tjedno | zadnjih nekoliko verzija |
| Odvojena lokacija | kopije na drugom poslužitelju ili pohrani unutar EU/EGP-a, ne samo na istom disku | |

Primjer ručnog izvoza (zamijeniti oznake; lozinku ne upisivati u naredbu, nego u zaštićenu datoteku `~/.my.cnf`):

```
# baza
wp db export /putanja/kopija/registar-$(date +%F).sql --path=[putanja na poslužitelju Grada]
# ili:
mysqldump --single-transaction --default-character-set=utf8mb4 -u [korisnik baze] -h [poslužitelj baze] [naziv baze] > registar-$(date +%F).sql

# slike
tar -czf uploads-$(date +%F).tar.gz -C [putanja na poslužitelju Grada]/wp-content uploads

# dodatak i konfiguracija
tar -czf plugin-$(date +%F).tar.gz -C [putanja na poslužitelju Grada]/wp-content/plugins registar-udruga
```

Provjera nakon izrade: datoteka nije prazna, SQL završava s `-- Dump completed` (mysqldump), a `grep -c "rud_log" registar-*.sql` daje rezultat veći od 0.

### 8.3 Postupak povrata (korak po korak)

Pretpostavke: isti ili noviji WordPress i PHP prema 2, prazna baza i prazna mapa na ciljnom poslužitelju.

1. Pripremiti ciljni poslužitelj: PHP 8.1+ s proširenjima iz 2, Apache s `mod_rewrite`, prazna baza (`utf8mb4`) i korisnik baze.
2. Postaviti WordPress istu ili noviju verziju od one iz kopije (jezgra); u `wp-config.php` upisati pristupne podatke nove baze i `$table_prefix` jednak onome iz kopije.
3. Vratiti mapu dodatka: raspakirati `plugin-<datum>.tar.gz` u `wp-content/plugins/` (ili ponovno postaviti isporučenu mapu `registar-udruga/`, 3.2).
4. Vratiti medijsku knjižnicu: raspakirati `uploads-<datum>.tar.gz` u `wp-content/`.
5. Uvesti bazu: `wp db import registar-<datum>.sql` (ili `mysql -u [korisnik baze] -p [naziv baze] < registar-<datum>.sql`). Time se vraća i `[prefiks tablica]rud_log`.
6. Ako se adresa stranice razlikuje od kopije: `wp search-replace 'https://stara-adresa' 'https://nova-adresa' --all-tables --skip-columns=guid` (obavezno prvo probni rad s `--dry-run`).
7. Aktivirati dodatak ako nije aktivan: `wp plugin activate registar-udruga`. Ako je baza vraćena iz kopije, uloge i tablica već postoje; nadogradnja se pokreće sama pri prvom otvaranju administracije ako verzija u `rud_db_version` nije jednaka verziji dodatka.
8. Osvježiti pravila prepisivanja: `wp rewrite flush` (ili Postavke > Trajne poveznice > Spremi).
9. Očistiti predmemoriju javnih podataka: `wp transient delete rud_podaci_v1` (ili spremiti bilo koju udrugu).
10. Provjeriti rezultat prema popisu u 8.4.

### 8.4 Test povrata (postupak prije puštanja u rad)

Cilj: dokazati da se iz kopija može dobiti radni sustav s istim podacima. Izvodi se na odvojenom (testnom) poslužitelju ili u odvojenoj bazi i mapi, nikad povrh produkcije.

1. Na produkciji zabilježiti kontrolne brojke: `wp post list --post_type=udruga --post_status=publish --format=count`, isto za `arhivirano` i `draft`, `wp db query "SELECT COUNT(*) FROM [prefiks tablica]rud_log"`, `wp user list --format=count`, broj datoteka u `uploads/` (`find ... -type f | wc -l`).
2. Uzeti zadnju stvarnu kopiju iz pohrane Grada (ne novu ručnu), tako da se testira i sam raspored.
3. Provesti postupak 8.3 na testnom poslužitelju.
4. Usporediti: iste brojke kao u koraku 1 (uz moguće razlike zbog vremena kopije), javna stranica se učitava, karta se iscrtava, profil `/udruga/<slug>/` radi, `/otvoreni-podaci/registar-udruga.csv` vraća podatke, prijava administratora radi, u Zapisu aktivnosti su stari zapisi, jedna slika loga se prikazuje.
5. Zabilježiti trajanje povrata i sve poteškoće u tablicu ispod, pa je potpisati.
6. Ukloniti testno okruženje i obrisati podatke s njega (sadrži osobne podatke).

### 8.5 Zapisnik testa povrata

Ovaj zapisnik popunjava se nakon što se test povrata stvarno provede na poslužitelju Grada. U trenutku izrade ovog dokumenta test **nije proveden** na poslužitelju Grada.

| Stavka | Vrijednost |
|---|---|
| Datum i vrijeme testa | |
| Izvršio (ime, uloga) | |
| Kopija korištena za povrat (naziv, datum izrade) | |
| Lokacija kopije (odvojena lokacija, EU/EGP) | |
| Ciljni poslužitelj / okruženje | |
| Verzija WordPressa / PHP / dodatka | |
| Trajanje povrata | |

| Provjera | Očekivano | Dobiveno | Prošlo (da/ne) |
|---|---|---|---|
| Broj objavljenih udruga | jednak izvoru | | |
| Broj arhiviranih udruga | jednak izvoru | | |
| Broj nacrta | jednak izvoru | | |
| Broj redaka u `[prefiks tablica]rud_log` | jednak izvoru | | |
| Broj korisnika | jednak izvoru | | |
| Broj datoteka u `uploads/` | jednak izvoru | | |
| Javna stranica se učitava | da | | |
| Karta se iscrtava (Range, 206) | da | | |
| Profil `/udruga/<slug>/` radi | da | | |
| `/otvoreni-podaci/registar-udruga.csv` radi | da | | |
| Prijava administratora radi | da | | |
| Slika loga se prikazuje | da | | |
| Zapis aktivnosti sadrži stare zapise | da | | |

| Napomene i poteškoće | |
|---|---|
| | |

Potpis (izvršio): ____________________  Potpis (odgovorna osoba Grada): ____________________

---

## 9. Ažuriranje i deinstalacija

### 9.1 WordPress jezgra i drugi dodaci

Jezgru i ostale dodatke ažurira Grad (ili osoba koju odredi) prema vlastitim pravilima. Prije svake nadogradnje jezgre napraviti kopiju (8). Podržane verzije: WordPress 6.5 i novije, PHP 8.1 i novije. Nakon većih nadogradnji provjeriti javnu stranicu i karticu Dodaci.

### 9.2 Nova verzija dodatka (SFTP)

1. Napraviti kopiju baze i mape dodatka (8.2).
2. Preko SFTP-a zamijeniti sadržaj mape `wp-content/plugins/registar-udruga/` novom mapom iste strukture (preporuka: preimenovati staru u `registar-udruga.stara`, kopirati novu, a staru izbrisati nakon provjere; nikad ne ostavljati dvije mape koje sadrže `registar-udruga.php` u `plugins/`, jer bi se prikazale kao dva dodatka).
3. Ako se mijenjao samo kod (PHP, JS), podloga karte ne treba se ponovno prenositi: `basemap/` je ista datoteka.
4. Otvoriti administraciju kao prijavljeni korisnik (ili pokrenuti bilo koju WP-CLI naredbu). Ako se spremljena verzija (`rud_db_version`) razlikuje od verzije dodatka, **jednom** se izvršava nadogradnja: dodaju se ovlasti koje nedostaju, `dbDelta` uskladi tablicu `rud_log`, osvježe se pravila prepisivanja (`flush_rewrite_rules`), briše se predmemorija i upisuje nova verzija. Nadogradnja se izvršava samo u administraciji (prijavljen korisnik, bez AJAX-a), u WP-cronu ili iz WP-CLI-ja, nikad na zahtjevu posjetitelja, i štiti se zaključkom (`rud_upgrade_lock`, zastarjeli zaključak starije od 5 minuta se preuzima).
5. Uloge se ne stvaraju ponovno, pa promjene ovlasti koje je Grad napravio ostaju.
6. Provjeriti: Dodaci pokazuje novu verziju, javna stranica radi, `wp option get rud_db_version` jednako novoj verziji.

Povrat na staru verziju: vratiti staru mapu. Baza je kompatibilna unatrag (nadogradnja samo dodaje).

Samostalno automatsko ažuriranje dodatka iz repozitorija ili s vanjskog poslužitelja nije ugrađeno; način ažuriranja (ručno SFTP ili skripta Grada) dogovara se s osobom koja održava WordPress `[odgovorna osoba Grada za ažuriranja]`.

### 9.3 Deinstalacija

- **Deaktivacija** ne briše ništa (osvježava samo pravila prepisivanja).
- **Brisanje dodatka** u WordPressu zadano **zadržava sve podatke** (udruge, šifrarnike, opcije, tablicu `rud_log`, ulogu i ovlasti), da registar Grada ne nestane slučajno.
- Samo ako je administrator uključio **Postavke > Brisanje dodatka > "Pri brisanju dodatka obrišu se i svi podaci registra"** (opcija `rud_obrisi_pri_deinstalaciji`, zadano isključeno), brisanje dodatka briše: udruge i njihova polja, pojmove `rud_*` i njihovu metu, opcije i privremene podatke `rud_*`, korisničku metu `rud_*`, tablicu `rud_log`, ulogu `rud_urednik` i ovlasti. Slike u medijskoj knjižnici ostaju. Povratka nema; prije toga napraviti potpuni izvoz (Izvoz) i kopiju baze.
- Probni rad (ništa ne mijenja, ispisuje što bi bilo obrisano): `wp eval 'print_r(RUD_Uninstall::run(true));'`

---

## 10. Izgradnja iz izvornog koda

### 10.1 Raspored repozitorija

```
registar-udruga/
  plugin/
    registar-udruga/        dodatak (ono što se postavlja na poslužitelj)
      registar-udruga.php   zaglavlje, učitavanje, kuke aktivacije
      uninstall.php
      includes/             model, rest, export, import, security, log, frontend, cli, admin-*, uninstall-helper
      assets/               admin.js, admin.css
      data-sifrarnik.json   početni šifrarnici
      public/               app.html (GENERIRANO), store-wp.js
      vendor/               MapLibre, PMTiles, basemaps, fontovi (GENERIRANO, kopija iz prototype/vendor)
      shared/               tokens.css (GENERIRANO)
      basemap/              pmtiles, fontovi oznaka, sprite (GENERIRANO, kopija iz prototype/basemap)
    package.sh              gradi zip
    tools/karta_bundle.py   pakira podlogu karte u datoteku .rudk
    dev/compose.yml         lokalno razvojno okruženje (Docker)
  prototype/                izvor javnog sučelja
    index.html              JEDINI izvor dizajna javne stranice
    vendor/, shared/, basemap/   ulazi koje build kopira u dodatak
    tools/build_plugin.py   prijenos u dodatak
```

Važno: `public/app.html`, `vendor/`, `shared/` i `basemap/` u dodatku su **generirani i izuzeti iz verzioniranja** (`plugin/registar-udruga/.gitignore`); ne uređuju se ručno. Izvor javnog sučelja je `prototype/` (u razvojnom okruženju zasebni repozitorij). Za predaju mora uz repozitorij dodatka biti predan i `prototype/` (ili gotovi, izgrađeni paket dodatka), inače se javno sučelje ne može ponovno izgraditi.

### 10.2 `prototype/tools/build_plugin.py`

Pokretanje: `python3 prototype/tools/build_plugin.py` (Python 3, bez dodatnih paketa). Radi sljedeće:

1. Čita `prototype/index.html` i zamjenjuje: `<meta name="robots" ...>` s `{{ROBOTS}}`; putanje `/vendor/...` i `/shared/tokens.css` s `{{BASE}}vendor/...`; skriptu `store.js` s `{{CFG}}` i `store-wp.js`; putanje glifova i sprite s `RUD_CFG.base + 'basemap/...'`; poveznicu `/admin/` s `{{ADMIN}}`; dodaje učitavanje boja i kratkih naziva interesa iz šifrarnika. Svaka zamjena ima očekivani broj pojavljivanja; ako se ne podudara, skripta staje s porukom (zaštita od tihe pogreške). Zatim provjerava da nisu ostale apsolutne putanje.
2. Zapisuje `plugin/registar-udruga/public/app.html`.
3. Kopira `prototype/vendor` u `plugin/registar-udruga/vendor`, `shared/tokens.css`, te `basemap/fonts` i `basemap/sprites`; datoteke `pgz.pmtiles` i `okolica.pmtiles` kopira samo ako su nove ili promijenjene (velike su).
4. Za svaku `.js` i `.css` datoteku u `vendor/` zapisuje sažetu kopiju `.gz`, zapisuje `vendor/.htaccess` i prazne `index.php` u mape dodatka (da poslužitelj ne prikazuje popis datoteka).

Napomena: skripta zamjenjuje `store.js` datotekom `public/store-wp.js` (koja je u repozitoriju dodatka i čita podatke s REST-a).

### 10.3 `plugin/package.sh`

Pokreće `build_plugin.py`, čita verziju iz zaglavlja `registar-udruga.php` i izrađuje `registar-udruga-<verzija>.zip` (bez `.gitignore`). Zip služi za pohranu i prijenos (npr. kao privitak izdanja, ne za učitavač u WordPressu, vidi 3.1). Za SFTP se može koristiti sama mapa.

### 10.4 Lokalno razvojno okruženje

Docker Compose (`plugin/dev/compose.yml`): `mariadb:11`, `wordpress:php8.3-apache`, `wordpress:cli-php8.3` (WP-CLI, profil `cli`). Dodatak se montira kao mapa. Samo za lokalni razvoj: lozinka baze i WP-a u datoteci nisu za produkciju. U `ports` je druga adresa (privatna adresa razvojnog računala); obrisati je ili zamijeniti vlastitom.

```
cd plugin/dev
docker compose up -d                                  # http://localhost:8790
docker compose run --rm cli <naredba wp-cli>          # npr. plugin list
docker compose run --rm cli db query "DESCRIBE wp_rud_log"
# probni podaci iz izvora:
docker compose run --rm -v $PWD/../../prototype/data/registar.json:/tmp/r.json:ro cli registar uvoz /tmp/r.json --primijeni
```

Prvo pokretanje zahtijeva dovršetak WordPressove instalacije (korisnici, aktivacija dodatka) naredbama `wp core install` i `wp plugin activate registar-udruga`; podaci razvojnog okruženja nisu isporučeni kao zaseban dump.

### 10.5 Podloga karte (kako je izrađena i kako se ponovno izrađuje)

Podloga se sastoji od dvije PMTiles datoteke Protomaps podloge (Protomaps Basemap 4.15.2, izrađena alatom Planetiler 0.10.2 iz podataka OpenStreetMapa i Natural Eartha), čitanih izravno u pregledniku. Parametri su očitani iz zaglavlja i metapodataka datoteka:

| Datoteka | Područje (zapad, jug, istok, sjever) | Zumiranje | Izvor podataka | Veličina |
|---|---|---|---|---|
| `pgz.pmtiles` | 14,20; 44,45; 15,30; 45,60 (Primorsko-goranska županija s rubom) | 0 do 15 | OSM podaci iz kolovoza 2026 (replikacija 2026-08-14) | 57 955 056 B |
| `okolica.pmtiles` | 11,90; 44,00; 16,60; 46,10 | 0 do 11 | Protomaps build 20261105 (OSM replikacija 2026-11-05) | 45 402 777 B |

`okolica.pmtiles` je grublji sloj ispod `pgz.pmtiles`, pa karta izvan županije ne ostaje prazna (granice karte u kodu: širina 44,0 do 46,1, dužina 13,0 do 16,6). Pun detalj za to šire područje bio bi oko 472 MB.

Postupak ponovne izrade (alati: `pmtiles` CLI iz projekta go-pmtiles). Skripta `tools/basemap/build.sh` u korijenu repozitorija ispisuje zaglavlja datoteka (`info`) i izvodi iste naredbe (`extract`); naredbe su:

```
# dnevni build planeta: https://build.protomaps.com/YYYYMMDD.pmtiles
pmtiles extract https://build.protomaps.com/20261105.pmtiles okolica.pmtiles \
  --bbox=11.9,44.0,16.6,46.1 --maxzoom=11
pmtiles extract https://build.protomaps.com/<YYYYMMDD>.pmtiles pgz.pmtiles \
  --bbox=14.20,44.45,15.30,45.60 --maxzoom=15
```

Zatim kopirati datoteke u `prototype/basemap/` i pokrenuti `build_plugin.py` (ili `package.sh`). Provjeriti: `pmtiles show pgz.pmtiles`, karta se iscrtava, atribucija "© OpenStreetMap" vidljiva. Fontovi oznaka i sprite dolaze iz repozitorija `protomaps/basemaps-assets` (fontovi `Noto Sans Regular`, `Noto Sans Medium`, `Noto Sans Italic`; sprite `v4`); kopiraju se u `basemap/fonts/` i `basemap/sprites/`. Stil karte gradi biblioteka `basemaps.js` (`basemaps.layers(...)` s jezikom `hr`), vidi `public/app.html` i `assets/admin.js`.

Karta je ograničena na područje podloge (`maxBounds`); ako se područje mijenja, uskladiti `RUD_Model::LAT_RANGE`, `RUD_Model::LNG_RANGE` i granice u `public/app.html` i `assets/admin.js`.

---

## 11. Licence trećih strana

Isti popis je u datoteci `plugin/registar-udruga/LICENCE-TRECIH-STRANA.txt` u mapi dodatka. Verzije su utvrđene pregledom datoteka (zaglavlje biblioteke ili usporedba kontrolnog zbroja s objavljenim izdanjem).

| Komponenta | Verzija | Licenca | Gdje |
|---|---|---|---|
| MapLibre GL JS | 5.24.0 | BSD-3-Clause | `vendor/maplibre-gl.js`, `vendor/maplibre-gl.css` |
| PMTiles (JavaScript, paket `pmtiles`) | 4.5.0 | BSD-3-Clause | `vendor/pmtiles.js` |
| @protomaps/basemaps (stilovi karte) | 5.7.2 | BSD-3-Clause (vizualni dizajn karte CC0) | `vendor/basemaps.js` |
| Inter (variabilni font, latin i latin-ext) | 4.001 | SIL Open Font License 1.1 | `vendor/fonts/inter-*.woff2` |
| Cormorant Garamond (300, 700; latin) | 4.001 | SIL Open Font License 1.1 | `vendor/fonts/cormorant-garamond-*.woff2` |
| Archivo (variabilni, latin i latin-ext) | 2.001 | SIL Open Font License 1.1 | `vendor/fonts/archivo-*.woff2` (isporučen, ali ga javna stranica ne koristi; može se ukloniti) |
| Noto Sans (Regular, Medium, Italic), glifovi u PBF | iz `protomaps/basemaps-assets` | SIL Open Font License 1.1 | `basemap/fonts/` |
| Sprite karte (`v4`) | iz `protomaps/basemaps-assets` | MIT (izvedeno iz tangrams/icons) | `basemap/sprites/` |
| Podaci karte (OpenStreetMap) | izvadci iz kolovoza i studenoga 2026 | Open Database License (ODbL) 1.0, © OpenStreetMap contributors | `basemap/pgz.pmtiles`, `basemap/okolica.pmtiles` |
| Natural Earth | u sastavu podloge Protomaps | javno vlasništvo | `basemap/*.pmtiles` |
| Dodatak `registar-udruga` | 0.1.11 | GPL-2.0-or-later (zaglavlje dodatka) | cijeli dodatak (osim gore navedenih komponenti) |

Obveze:
- **OpenStreetMap (ODbL):** na karti mora biti vidljiva atribucija "© OpenStreetMap" (s poveznicom na https://www.openstreetmap.org/copyright). Javna stranica i administracijska karta je prikazuju. Ne uklanjati. Koordinate udruga dobivene geokodiranjem pri migraciji potječu iz OpenStreetMap podataka (Nominatim) i podliježu istim uvjetima atribucije.
- **BSD-3-Clause komponente:** zadržati napomenu o autorskim pravima i tekst licence u izvornom kodu i distribuciji (MapLibre ih sadrži u zaglavlju datoteke; cjeloviti tekstovi su u `LICENCE-TRECIH-STRANA.txt` i na navedenim adresama).
- **OFL fontovi:** smiju se ugrađivati i distribuirati uz dodatak; ne prodaju se zasebno; imena rezerviranih fontova ne smiju se koristiti za izmijenjene verzije.
- **Protomaps:** atribucija Protomapsu je neobavezna i ne prikazuje se; atribucija OpenStreetMapu je obvezna.
- Tablica ne obuhvaća WordPress (GPL-2.0-or-later), ni PHP biblioteke: dodatak ne uključuje PHP biblioteke trećih strana (XLSX se čita i piše vlastitim kodom preko `ZipArchive` i `SimpleXML`).

---

## 12. Rješavanje problema

### 12.1 Karta je prazna (siva) ili piše "Karta nije dostupna"

Popis i filteri rade i bez karte. Provjeriti redom:

1. **Range zahtjevi.** `curl -sI -H 'Range: bytes=0-1023' https://[adresa registra]/wp-content/plugins/registar-udruga/basemap/okolica.pmtiles`. Očekivano: `206 Partial Content`, `Accept-Ranges: bytes`, `Content-Range: bytes 0-1023/45402777`. Ako je odgovor `200` bez `Content-Range`, poslužitelj, posrednik, CDN ili sigurnosni sloj uklanja Range; karta se ne iscrtava (ili preuzima 45 do 58 MB). Ispraviti na poslužitelju. (Ugrađeni PHP i Python razvojni poslužitelji ne podržavaju Range.)
2. **Datoteke postoje i čitljive.** Provjeriti da `basemap/pgz.pmtiles` i `basemap/okolica.pmtiles` imaju ispravnu veličinu (57 955 056 i 45 402 777 B) nakon SFTP prijenosa (prekinuti prijenos daje kraću datoteku); da je vlasništvo i ovlast čitanja ispravna.
3. **MIME.** Za `.pmtiles` točan MIME nije nužan (može biti `application/octet-stream`); bitni su Range i dostupnost. Ne kompresirati (`mod_deflate`) i ne ograničavati veličinu odgovora.
4. **Sigurnosni sloj.** Wordfence ili WAF mora propuštati `/wp-content/plugins/registar-udruga/basemap/*` i fontove `basemap/fonts/*.pbf`; u konzoli preglednika (kartica Network) tražiti 403 ili 416.
5. **WebGL.** Karta treba WebGL u pregledniku (stariji ili virtualni preglednici bez grafike prikazuju poruku o nedostupnosti).
6. **Mješoviti sadržaj.** Ako je stranica na HTTPS-u, a URL dodatka (`RUD_URL`) na HTTP-u, preglednik blokira zahtjeve: provjeriti da su "Adresa WordPressa" i "Adresa stranice" u Postavke > Opće na `https://`.

### 12.2 `/udruga/<slug>/` ili `/otvoreni-podaci/...` daje 404

Pravila prepisivanja nisu osvježena ili su trajne poveznice "Plain". Postavke > Trajne poveznice > odabrati "Naziv objave" > Spremi, ili `wp rewrite flush`. Provjeriti da Apache ima `mod_rewrite` i da `.htaccess` dopušta WordPressova pravila (`AllowOverride`). Provjeriti da `wp rewrite list` sadrži pravila `^udruga/([^/]+)/?$` i `^otvoreni-podaci/registar-udruga\.(csv|json|xlsx)$`. Nepostojeći ili neobjavljeni slug ispravno vraća 404.

### 12.3 Greške pri uvozu

| Poruka | Uzrok i rješenje |
|---|---|
| "Poslužitelju nedostaje PHP proširenje zip" | Instalirati/uključiti `zip` (admin poslužitelja) ili spremiti tablicu kao CSV |
| "Stari .xls format nije podržan" | U Excelu: Spremi kao > Excel radna knjiga (.xlsx) ili CSV |
| "U tablici nije pronađen stupac s nazivom udruge" | Zaglavlje (u prvih 10 redaka) mora imati stupac čiji naziv sadrži "naziv" |
| "Datoteka je veća od 10 MB" / "više od 5000 redaka" / "nakon raspakiranja prevelika" | Podijeliti tablicu ili spremiti kao CSV |
| "Datoteka nije učitana" | Provjeriti `upload_max_filesize` i `post_max_size` u PHP-u (učitavanje u administraciji) |
| Upozorenje "nema u šifrarniku" za grad ili općinu | Pojam nije unesen u Gradovi i općine; unijeti ga (3.3) i ponoviti uvoz. Uvoz ne stvara nove pojmove |
| OIB "kontrolna znamenka ne odgovara" | Tipfeler u OIB-u; polje se ne sprema, ostali podaci se spremaju |
| Ništa se ne mijenja pri ponovnom uvozu | Očekivano: uparivanje po OIB-u pa nazivu; istovjetni podaci daju "bez promjene". Prazne ćelije ne brišu postojeće podatke bez `--brisi-prazno` |
| WP-CLI: "Nema datoteke" | Putanja mora biti čitljiva korisniku koji pokreće WP-CLI |
| Pregled uvoza nestao | Vrijedi 1 sat; ponovno učitati datoteku |

Svaki uvoz zapisan je u Zapisu aktivnosti s nazivom datoteke i brojem novih i izmijenjenih zapisa.

### 12.4 E-pošta se ne šalje (obnova lozinke, obavijesti novim korisnicima)

Dodatak sam ne šalje e-poštu; govori se o WordPressovim porukama. Uzrok je obično nepostojeća ili neispravna konfiguracija odlaska pošte na poslužitelju. Rješenje: postaviti SMTP Grada (`[SMTP poslužitelj, vrata, način prijave, adresa pošiljatelja]`) putem dodatka za SMTP ili konfiguracije poslužitelja, pa ispitati: `wp eval 'var_dump(wp_mail("[adresa za ispit]","Ispit","Tijelo poruke"));'`. Ako SMTP nije dostupan, administrator može lozinku postaviti ručno (Korisnici > Uredi) ili `wp user update <ID> --user_pass=...`.

### 12.5 Ostalo

| Simptom | Provjera |
|---|---|
| Javna stranica pokazuje "Podaci se nisu učitali" | `GET /wp-json/registar/v1/podaci` mora vratiti 200 i JSON. Sigurnosni dodatak ili pravilo poslužitelja možda blokira `/wp-json/`; ta ruta mora ostati otvorena. Ukloniti ometajuće predmemoriranje stranice (stranica je dinamička) |
| Prazna stranica ili izvorna tema na naslovnici | Provjeriti Postavke registra > "Na naslovnici ove stranice"; ako je isključeno, registar je na stranici s `[registar_udruga]` |
| Promjena podataka nije vidljiva javno | Spremanje briše predmemoriju; nakon uvoza ili ručnih SQL promjena: `wp transient delete rud_podaci_v1`. Preglednici čuvaju `/podaci` 60 s, otvoreni podaci do 1 sat |
| Odjava nakon neaktivnosti prerano | Filter `rud_idle_minutes` (4.3); zadano 30 minuta |
| Brojači rastu presporo ili ne rastu | Iza posrednika postaviti filter `rud_client_ip` (4.3); botovi i zahtjevi bez User-Agenta se ne broje |
| XLSX izvoz ne radi | Nedostaje `zip`; koristiti CSV ili JSON |
| Nakon nadogradnje ne vide se nove funkcije | Otvoriti administraciju (pokreće jednokratnu nadogradnju) i `wp rewrite flush` |
| Prijava ne radi nakon vraćanja kopije | Provjeriti `$table_prefix` u `wp-config.php` (mora odgovarati kopiji), jer su uloge u opciji `[prefiks tablica]user_roles` |
| Sporo učitavanje | Uključiti kompresiju JSON-a (2), predmemoriju preglednika za statičke datoteke `vendor/` i `basemap/` (poslužitelj ih šalje samo s `ETag`/`Last-Modified`, bez `Cache-Control`) |

---

## Dodatak A: otvorene točke koje ovise o Gradu

Te stavke nisu mogle biti provjerene bez poslužitelja Grada i moraju se zatvoriti pri puštanju u rad:

1. Alat i raspored sigurnosnih kopija Grada, odvojena lokacija unutar EU/EGP-a, pisana potvrda da kopije obuhvaćaju bazu (uključujući `rud_log`), `uploads/` i mapu dodatka (8).
2. Izvođenje i upis testa povrata u Zapisnik (8.5).
3. SMTP postavke za WordPressove poruke (12.4).
4. Provjera Range zahtjeva i prolaza kroz Wordfence/WAF na stvarnom poslužitelju (12.1, 7.7).
5. Uključivanje ograničenja neuspjelih prijava (Wordfence) i, po želji, 2FA (7.3, 7.7).
6. Odgovorna osoba i način ažuriranja WordPressa i dodatka (9.2).
7. Unos popisa gradova i općina prije uvoza podataka (3.3).
