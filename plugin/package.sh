#!/usr/bin/env bash
# Složi paket za postavljanje:
#   registar-udruga-<verzija>.zip   dodatak BEZ podloge karte (mali, prolazi i kroz ograničenje prijenosa od 2 MB)
#   registar-karta-<sha8>.rudk      podloga karte, prenosi se u Postavke > Karta (dodatak provjerava SHA-256 iz karta.json)
set -euo pipefail
cd "$(dirname "$0")"
python3 ../prototype/tools/build_plugin.py
python3 tools/karta_bundle.py
php_ver=$(grep -m1 "Version:" registar-udruga/registar-udruga.php | awk '{print $NF}')
rm -f "registar-udruga-$php_ver.zip"
zip -qr "registar-udruga-$php_ver.zip" registar-udruga -x 'registar-udruga/.gitignore' 'registar-udruga/basemap/*'
ls -lh "registar-udruga-$php_ver.zip" registar-karta-*.rudk
