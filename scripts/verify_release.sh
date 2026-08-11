#!/usr/bin/env bash
# Verify manifest checksums + detached OpenSSL signature.
set -euo pipefail
cd "$(dirname "$0")/.."
if [[ ! -f MANIFEST.sha256 ]]; then
  echo "MANIFEST.sha256 missing"; exit 1
fi
if [[ ! -f MANIFEST.sha256.sig ]]; then
  echo "MANIFEST.sha256.sig missing — run scripts/sign_manifest.sh"; exit 1
fi
if [[ ! -f RELEASE_PUBLIC_KEY.pem ]]; then
  echo "RELEASE_PUBLIC_KEY.pem missing"; exit 1
fi

if command -v sha256sum >/dev/null 2>&1; then
  sha256sum -c MANIFEST.sha256 --quiet
elif command -v shasum >/dev/null 2>&1; then
  # macOS: shasum -c expects "SUM  file" lines (same as sha256sum)
  shasum -a 256 -c MANIFEST.sha256 --quiet
else
  echo "No sha256 tool"; exit 1
fi
echo "Manifest checksums OK"
openssl dgst -sha256 -verify RELEASE_PUBLIC_KEY.pem -signature MANIFEST.sha256.sig MANIFEST.sha256
echo "Release signature OK"
