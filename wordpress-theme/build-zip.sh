#!/usr/bin/env bash
# Build the theme ZIP: wordpress-theme/wcool-aircon-<version>.zip
set -euo pipefail

cd "$(dirname "$0")"
VERSION="$(grep -m1 'Version:' wcool-aircon/style.css | sed 's/Version:[[:space:]]*//')"
OUT="wcool-aircon-${VERSION}.zip"

rm -f "$OUT"
# Zip the theme folder as <slug>/… (required by WP upload).
(cd wcool-aircon && zip -qr "../${OUT}" . -x '*.DS_Store' -x '*/.git/*')

echo "Built: $(pwd)/${OUT}"
unzip -l "$OUT" | tail -1
