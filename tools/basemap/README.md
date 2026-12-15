# Basemap files (pgz.pmtiles, okolica.pmtiles)

**TL;DR.** The map is served from two PMTiles files that ship inside the plugin (`basemap/`), so visitors never contact a map provider. Both are cut from a Protomaps daily build with `pmtiles extract`. `build.sh` documents the exact parameters and prints what a file contains.

| File | bbox (minlon,minlat,maxlon,maxlat) | Zoom | Source build |
|---|---|---|---|
| `pgz.pmtiles` | 14.20,44.45,15.30,45.60 | 0 to 15 | OSM 2026-08-14 |
| `okolica.pmtiles` | 11.9,44.0,16.6,46.1 | 0 to 11 | Protomaps build 20261105 |

`okolica` is a coarse ring under the county so the map is not blank outside it (full detail there would be about 472 MB). Map limits in code: lat 44.0 to 46.1, lng 13.0 to 16.6 (`RUD_Model::LAT_RANGE` / `LNG_RANGE`, `public/app.html`, `assets/admin.js`). Change the bbox, change those too.

## Check what a file contains

```
./build.sh info                      # both shipped files
./build.sh info some.pmtiles
```

Uses `pmtiles show` when the CLI is installed, otherwise reads the 127-byte PMTiles v3 header and the gzip metadata with Python (bbox, zoom, tile count, OSM replication date). Nothing is downloaded.

## Rebuild

1. Install the `pmtiles` CLI (go-pmtiles releases on GitHub).
2. Pick a daily build date (https://maps.protomaps.com/builds/ lists them), then:

```
DRY_RUN=1 ./build.sh extract all 20261105   # print the commands
./build.sh extract all 20261105             # writes tools/basemap/out/*.pmtiles, then prints the headers
```

The extract uses HTTP range requests against `https://build.protomaps.com/YYYYMMDD.pmtiles`, so only the region is fetched, never the 120 GB planet.

3. Copy the files to `prototype/basemap/`, run `plugin/package.sh` (or `prototype/tools/build_plugin.py`), open the admin map and the public map, and confirm the "© OpenStreetMap" attribution.

Fonts (`Noto Sans Regular/Medium/Italic`) and sprites (`v4`) come from `protomaps/basemaps-assets` and are already in `basemap/fonts` and `basemap/sprites`; they do not change with a rebuild.
