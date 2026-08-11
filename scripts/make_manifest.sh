#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$0")/.."
OUT="MANIFEST.sha256"
if command -v sha256sum >/dev/null 2>&1; then
  find . -type f \
    ! -path './.git/*' \
    ! -path './uploads/*' \
    ! -path './logs/*' \
    ! -path './storage/private/*/*' \
    ! -name 'MANIFEST.sha256' \
    ! -name 'MANIFEST.sha256.sig' \
    -print0 | sort -z | xargs -0 sha256sum > "$OUT"
elif command -v shasum >/dev/null 2>&1; then
  find . -type f \
    ! -path './.git/*' \
    ! -path './uploads/*' \
    ! -path './logs/*' \
    ! -path './storage/private/*/*' \
    ! -name 'MANIFEST.sha256' \
    ! -name 'MANIFEST.sha256.sig' \
    -print0 | sort -z | xargs -0 shasum -a 256 > "$OUT"
else
  echo "Neither sha256sum nor shasum found"
  exit 1
fi
echo "Wrote $OUT ($(wc -l < "$OUT" | tr -d ' ') files)"
