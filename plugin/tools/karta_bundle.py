#!/usr/bin/env python3
"""Složi podlogu karte (pmtiles, fontovi, ikone) u jednu datoteku za prijenos kroz administraciju.

Format .rudk: b'RUDKARTA' + duljina zaglavlja (4 B, big-endian) + JSON [{"p": putanja, "s": bajtovi}, ...]
+ sadržaji datoteka redom. Dodatak ga provjerava (SHA-256 iz karta.json) i raspakira u uploads.
Izlaz: plugin/registar-karta-<sha8>.rudk i plugin/registar-udruga/karta.json
"""
import hashlib, json, pathlib, struct, sys

PLUGIN = pathlib.Path(__file__).resolve().parent.parent
SRC = PLUGIN / 'registar-udruga' / 'basemap'
files = [SRC / 'pgz.pmtiles', SRC / 'okolica.pmtiles']
for d in ('fonts', 'sprites'):
    files += sorted(p for p in (SRC / d).rglob('*') if p.is_file())
missing = [str(p) for p in files[:2] if not p.exists()]
if missing:
    sys.exit('karta_bundle: nema ' + ', '.join(missing) + ' (pokreni prototype/tools/build_plugin.py)')
head = json.dumps([{'p': p.relative_to(SRC).as_posix(), 's': p.stat().st_size} for p in files], ensure_ascii=False, separators=(',', ':')).encode()
tmp = PLUGIN / 'registar-karta.rudk.tmp'
h = hashlib.sha256()
with open(tmp, 'wb') as out:
    for chunk in (b'RUDKARTA', struct.pack('>I', len(head)), head):
        out.write(chunk); h.update(chunk)
    for p in files:
        with open(p, 'rb') as f:
            while b := f.read(1 << 20):
                out.write(b); h.update(b)
sha = h.hexdigest()
for old in PLUGIN.glob('registar-karta-*.rudk'):
    old.unlink()
final = PLUGIN / f'registar-karta-{sha[:8]}.rudk'
tmp.rename(final)
(PLUGIN / 'registar-udruga' / 'karta.json').write_text(json.dumps({'sha256': sha, 'size': final.stat().st_size, 'files': len(files)}, indent=1) + '\n')
print('ok', final, final.stat().st_size, 'B,', len(files), 'datoteka, sha256', sha[:12])
