#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$0")/.."
if [[ ! -f MANIFEST.sha256 ]]; then
  echo "MANIFEST.sha256 not found. Run scripts/make_manifest.sh first."
  exit 1
fi
if ! command -v sha256sum >/dev/null 2>&1; then
  echo "sha256sum not found."
  exit 1
fi
sha256sum -c MANIFEST.sha256 --quiet || {
  echo "Manifest verification failed. Files differ from recorded checksums."
  exit 1
}
echo "Manifest verification passed."
