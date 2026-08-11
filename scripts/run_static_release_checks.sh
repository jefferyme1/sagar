#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$0")/.."

echo "== AARJAY GDP Portal static release checks =="
./scripts/static_preflight.sh

if [[ -f scripts/route_map_audit.py ]]; then
  python3 scripts/route_map_audit.py
fi

if [[ -f scripts/install_sql_audit.py ]]; then
  python3 scripts/install_sql_audit.py
fi

if [[ -f MANIFEST.sha256 ]] && command -v sha256sum >/dev/null 2>&1; then
  echo "Checking manifest..."
  # The manifest may not match if docs/scripts were intentionally edited after it was generated.
  # Treat mismatch as a warning in this aggregate script; use check_manifest.sh for strict mode.
  if sha256sum -c MANIFEST.sha256 --quiet; then
    echo "Manifest OK"
  else
    echo "WARN manifest mismatch. Regenerate with scripts/make_manifest.sh before final ZIP."
  fi
else
  echo "WARN manifest check skipped."
fi

echo "Static release checks completed."
