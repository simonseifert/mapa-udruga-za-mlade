# Mapa udruga za mlade (Registar udruga za mlade)

Dodatak za WordPress: javni registar udruga za mlade Grada Rijeke s kartom, filtrima, profilima udruga i otvorenim podacima, te administracija za urednike. Verzija 0.1.9.

## Sadržaj

| Mapa | Što je |
|---|---|
| `plugin/registar-udruga/` | izvorni kod dodatka (PHP, JavaScript) |
| `plugin/package.sh` | izrada instalacijskog paketa (zip) i datoteke karte (.rudk) |
| `plugin/tools/karta_bundle.py` | pakiranje podloge karte u datoteku .rudk |
| `plugin/dev/compose.yml` | lokalno razvojno okruženje (Docker: WordPress, MariaDB, WP-CLI) |
| `prototype/index.html` | jedini izvor javnog sučelja |
| `prototype/tools/build_plugin.py` | prenosi javno sučelje u dodatak (`public/app.html`) |
| `prototype/vendor/`, `prototype/shared/`, `prototype/basemap/` | MapLibre, PMTiles, fontovi i oznake karte |
| `tools/basemap/` | izrada podloge karte (PMTiles) iz OpenStreetMap podataka |

`plugin/registar-udruga/public/app.html`, `vendor/`, `shared/` i `basemap/` u dodatku se generiraju i ne uređuju se ručno.

## Izrada paketa

```
python3 prototype/tools/build_plugin.py   # javno sučelje u dodatak
bash plugin/package.sh                    # plugin/registar-udruga-<verzija>.zip i registar-karta-*.rudk
```

Podloga karte (`prototype/basemap/*.pmtiles`, oko 110 MB) nije u repozitoriju. Izrađuje se alatom `tools/basemap` (upute u `tools/basemap/README.md`) ili se koristi predana datoteka `registar-karta-*.rudk`, koja se učitava u administraciji (Registar udruga > Postavke).

## Lokalni razvoj

```
cd plugin/dev && docker compose up -d          # http://localhost:8790
docker compose run --rm cli <wp-cli naredba>
```

## Zahtjevi

WordPress 6.5 ili noviji, PHP 8.1 ili noviji s proširenjima zip i SimpleXML.

## Dokumentacija

- [Tehnička dokumentacija](docs/tehnicka-dokumentacija.md): arhitektura, instalacija, baza, sigurnost, sigurnosne kopije, izgradnja
- [Priručnik za urednike i administratore](docs/prirucnik-za-urednike.md)
- [Izvještaj o pristupačnosti](docs/izvjestaj-o-pristupacnosti.md) (WCAG 2.2 AA)

## Licenca

Dodatak: GPL-2.0-or-later. Licence komponenti trećih strana: `plugin/registar-udruga/LICENCE-TRECIH-STRANA.txt`.
