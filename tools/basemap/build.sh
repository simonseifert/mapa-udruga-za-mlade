#!/usr/bin/env bash
# Offline basemap for the registry map: cut pgz.pmtiles and okolica.pmtiles out of a Protomaps daily build.
#
#   ./build.sh info [file.pmtiles ...]     print bbox, zoom range, tile count and OSM build date from the file headers
#                                          (default: the two files in the plugin's basemap/ folder)
#   ./build.sh extract okolica|pgz|all YYYYMMDD [outdir]
#                                          cut the region from https://build.protomaps.com/YYYYMMDD.pmtiles
#                                          (a few hundred MB are fetched with HTTP range requests, never the 120 GB planet);
#                                          DRY_RUN=1 prints the commands only
#
# Parameters below are what the shipped files were built with (see info output).
set -euo pipefail

HERE="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
PLUGIN_BASEMAP="$HERE/../../plugin/registar-udruga/basemap"

# name | bbox (minlon,minlat,maxlon,maxlat) | maxzoom
OKOLICA_BBOX="11.9,44.0,16.6,46.1";    OKOLICA_MAXZOOM=11   # coarse ring under the county, map limits 13.0-16.6 / 44.0-46.1
PGZ_BBOX="14.20,44.45,15.30,45.60";    PGZ_MAXZOOM=15       # Primorsko-goranska zupanija with margin, full detail

# PMTiles v3 header (127 bytes) read with Python, so the pmtiles CLI is not needed for "info".
info_py() {
python3 -I - "$@" <<'PY'
import gzip, json, struct, sys, os
for path in sys.argv[1:]:
    with open(path, 'rb') as f:
        h = f.read(127)
        if h[:7] != b'PMTiles' or h[7] != 3:
            print(f'{path}: not a PMTiles v3 file'); continue
        meta_off, meta_len = struct.unpack_from('<QQ', h, 24)
        tiles, entries, contents = struct.unpack_from('<QQQ', h, 72)
        comp = h[97]                       # internal compression: 1 none, 2 gzip
        minz, maxz = h[100], h[101]
        minlon, minlat, maxlon, maxlat = (v / 1e7 for v in struct.unpack_from('<iiii', h, 102))
        f.seek(meta_off); raw = f.read(meta_len)
        meta = json.loads(gzip.decompress(raw) if comp == 2 else raw)
    print(os.path.basename(path))
    print(f'  size      {os.path.getsize(path):,} B')
    print(f'  bbox      {minlon:g},{minlat:g},{maxlon:g},{maxlat:g}  (minlon,minlat,maxlon,maxlat)')
    print(f'  zoom      {minz} to {maxz}')
    print(f'  tiles     {tiles:,} addressed, {contents:,} unique')
    print(f'  OSM data  {meta.get("planetiler:osm:osmosisreplicationtime", "?")}   Protomaps basemap {meta.get("version", "?")}, planetiler {meta.get("planetiler:version", "?")}')
PY
}

cmd="${1:-info}"; [ $# -gt 0 ] && shift || true
case "$cmd" in
  info)
    if [ $# -gt 0 ]; then files=("$@"); else files=("$PLUGIN_BASEMAP/pgz.pmtiles" "$PLUGIN_BASEMAP/okolica.pmtiles"); fi
    if command -v pmtiles >/dev/null 2>&1; then
      for f in "${files[@]}"; do echo "== pmtiles show $f"; pmtiles show "$f" | head -20; done
    else
      info_py "${files[@]}"
    fi
    ;;
  extract)
    what="${1:?usage: build.sh extract okolica|pgz|all YYYYMMDD [outdir]}"; day="${2:?build date YYYYMMDD required}"; out="${3:-$HERE/out}"
    [[ "$day" =~ ^[0-9]{8}$ ]] || { echo "build date must be YYYYMMDD"; exit 1; }
    command -v pmtiles >/dev/null 2>&1 || [ -n "${DRY_RUN:-}" ] || { echo "pmtiles CLI missing: https://github.com/protomaps/go-pmtiles/releases"; exit 1; }
    src="https://build.protomaps.com/$day.pmtiles"
    run() { if [ -n "${DRY_RUN:-}" ]; then echo "+ $*"; else "$@"; fi; }
    mkdir -p "$out"
    [ "$what" = okolica ] || [ "$what" = all ] && run pmtiles extract "$src" "$out/okolica.pmtiles" --bbox="$OKOLICA_BBOX" --maxzoom="$OKOLICA_MAXZOOM"
    [ "$what" = pgz ]     || [ "$what" = all ] && run pmtiles extract "$src" "$out/pgz.pmtiles"     --bbox="$PGZ_BBOX"     --maxzoom="$PGZ_MAXZOOM"
    [ -n "${DRY_RUN:-}" ] || "$0" info "$out"/*.pmtiles
    echo "Next: copy the files to prototype/basemap/ and run plugin/package.sh (or prototype/tools/build_plugin.py), then check the admin map and the public map."
    ;;
  *) echo "usage: build.sh info [files] | extract okolica|pgz|all YYYYMMDD [outdir]"; exit 1 ;;
esac
