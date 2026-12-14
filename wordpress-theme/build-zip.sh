#!/usr/bin/env bash
# Build the theme ZIP: wordpress-theme/wcool-aircon-<version>.zip
set -euo pipefail

cd "$(dirname "$0")"
VERSION="$(grep -m1 'Version:' wcool-aircon/style.css | sed 's/Version:[[:space:]]*//')"
OUT="wcool-aircon-${VERSION}.zip"

rm -f "$OUT"
# Zip WITH the slug folder (WP requires <slug>/style.css inside the archive).
zip -qr "$OUT" wcool-aircon -x '*.DS_Store' -x 'wcool-aircon/.git/*'

echo "Built: $(pwd)/${OUT}"
unzip -l "$OUT" | tail -1
