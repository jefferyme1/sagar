#!/usr/bin/env bash
set -euo pipefail
VERSION="${1:-v-release}"
ROOT="$(cd "$(dirname "$0")/.." && pwd)"
PARENT="$(dirname "$ROOT")"
OUT="$PARENT/${VERSION}.zip"
cd "$ROOT"
bash scripts/make_manifest.sh
bash scripts/sign_manifest.sh
cd "$PARENT"
rm -f "$OUT"
zip -r "$OUT" "$(basename "$ROOT")" \
  -x '*/.DS_Store' '*/node_modules/*' '*/vendor/*' '*/storage/private/release_keys/*' \
  >/tmp/aarjay_package.log
ls -lh "$OUT"
echo "Package includes MANIFEST.sha256 + MANIFEST.sha256.sig + RELEASE_PUBLIC_KEY.pem"
