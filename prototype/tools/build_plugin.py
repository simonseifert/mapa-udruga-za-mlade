#!/usr/bin/env python3
"""Prenosi javno sučelje iz prototipa u WordPress plugin.

prototype/index.html ostaje jedini izvor dizajna. Ova skripta ga kopira u
plugin/registar-udruga/public/app.html s rezerviranim mjestima koja popunjava PHP:
  {{BASE}}   URL mape plugina (završava s /)
  {{CFG}}    <script> s window.RUD_CFG (REST adrese, verzija)
  {{ADMIN}}  poveznica za prijavu urednika
  {{ROBOTS}} meta robots prema postavci WordPressa
i kopira vendor/, shared/tokens.css i basemap/ u plugin.

Pokretanje:  python3 prototype/tools/build_plugin.py
"""
import pathlib, shutil, sys

HERE = pathlib.Path(__file__).resolve().parent.parent          # prototype/
PLUGIN = HERE.parent / 'plugin' / 'registar-udruga'
src = (HERE / 'index.html').read_text(encoding='utf-8')

REPL = [  # (staro, novo, očekivani broj pojavljivanja ili None = barem 1)
    ('<meta name="robots" content="noindex,nofollow">', '{{ROBOTS}}', 1),
    ('href="/vendor/', 'href="{{BASE}}vendor/', None),
    ('src="/vendor/', 'src="{{BASE}}vendor/', None),
    ('url(/vendor/', 'url({{BASE}}vendor/', None),
    ('href="/shared/tokens.css"', 'href="{{BASE}}shared/tokens.css"', 1),
    ('<script src="/shared/store.js" data-base="/"></script>', '{{CFG}}<script src="{{BASE}}public/store-wp.js"></script>', 1),
    ("glyphs:'/basemap/", "glyphs:RUD_CFG.map + '", 1),
    ("location.origin + '/basemap/", "RUD_CFG.map + '", None),
    ('href="/admin/"', 'href="{{ADMIN}}"', 1),
    # boje i kratki nazivi interesa dolaze iz šifrarnika u WordPressu, zadane vrijednosti ostaju u kodu
    ("  DB = db;\n", "  DB = db;\n  for(const x of db.sifrarnik.interesi || []){ if(x.boja) INT_C[x.key] = x.boja; if(x.kratko) INT_SHORT[x.key] = x.kratko; }\n", 1),
]
out = src
for old, new, n in REPL:
    c = out.count(old)
    if (n is not None and c != n) or c == 0:
        sys.exit(f'build_plugin: očekivano {n or ">=1"} x {old!r}, nađeno {c}')
    out = out.replace(old, new)

left = [l for l in out.splitlines() if "'/basemap" in l or '"/vendor' in l or "'/vendor" in l or '"/shared' in l or '"/data/' in l]
if left:
    sys.exit('build_plugin: ostale apsolutne putanje:\n' + '\n'.join(left))

(PLUGIN / 'public').mkdir(parents=True, exist_ok=True)
(PLUGIN / 'public' / 'app.html').write_text(out, encoding='utf-8')

def sync(a, b):
    a, b = HERE / a, PLUGIN / b
    if b.exists():
        shutil.rmtree(b) if b.is_dir() else b.unlink()
    (shutil.copytree if a.is_dir() else shutil.copy2)(a, b)

(PLUGIN / 'shared').mkdir(exist_ok=True)
sync('vendor', 'vendor')
sync('shared/tokens.css', 'shared/tokens.css')
# Podloga karte je velika (oko 100 MB): kopira se samo ako se promijenila.
for f in ['fonts', 'sprites']:
    sync(f'basemap/{f}', f'basemap/{f}')
for f in ['pgz.pmtiles', 'okolica.pmtiles']:
    a, b = HERE / 'basemap' / f, PLUGIN / 'basemap' / f
    if not a.exists():  # od 0.1.5 karta se prenosi u Postavke > Karta (.rudk), pa pmtiles u dodatku nisu nužni
        print('preskačem', f, '(nema ga u prototype/basemap; karta se prenosi kao .rudk)'); continue
    if not b.exists() or b.stat().st_size != a.stat().st_size or b.stat().st_mtime < a.stat().st_mtime:
        shutil.copy2(a, b)
# Spore veze: unaprijed sažete kopije (.gz) skripti i stilova karte + .htaccess koji ih šalje kad preglednik prihvaća gzip.
# Za poslužitelje bez mod_deflate (maplibre 1 MB -> 270 KB). Samo FileInfo direktive, pa nema greške 500 ako mod nedostaje.
import gzip as _gz
for f in (PLUGIN / 'vendor').rglob('*'):
    if f.suffix in ('.js', '.css'):
        f.with_name(f.name + '.gz').write_bytes(_gz.compress(f.read_bytes(), 9, mtime=0))
(PLUGIN / 'vendor' / '.htaccess').write_text("""# Unaprijed sažete datoteke (.gz) i predmemorija za statične datoteke dodatka.
<IfModule mod_rewrite.c>
RewriteEngine On
RewriteCond %{HTTP:Accept-Encoding} gzip
RewriteCond %{REQUEST_FILENAME}.gz -s
RewriteRule ^(.+)\\.(js|css)$ $1.$2.gz [L,E=no-gzip:1]
</IfModule>
<IfModule mod_mime.c>
<FilesMatch "\\.js\\.gz$">
ForceType text/javascript
</FilesMatch>
<FilesMatch "\\.css\\.gz$">
ForceType text/css
</FilesMatch>
AddEncoding gzip .gz
</IfModule>
<IfModule mod_headers.c>
<FilesMatch "\\.(js|css)(\\.gz)?$">
Header append Vary Accept-Encoding
Header set Cache-Control "public, max-age=86400"
</FilesMatch>
<FilesMatch "\\.woff2$">
Header set Cache-Control "public, max-age=31536000"
</FilesMatch>
</IfModule>
""")
# bez popisa datoteka u mapama dodatka i kad poslužitelj ima uključen Indexes
for d in ['', 'includes', 'assets', 'public', 'vendor', 'vendor/fonts', 'shared', 'basemap']:
    q = PLUGIN / d
    if q.is_dir() and not (q / 'index.php').exists():
        (q / 'index.php').write_text('<?php\n// Silence is golden.\n')
print('ok', PLUGIN / 'public' / 'app.html', len(out), 'B')
