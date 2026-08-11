#!/usr/bin/env bash
# Tarball private evidence storage + legacy uploads tree for off-site backup.
set -euo pipefail
cd "$(dirname "$0")/.."
OUT_DIR="${OUT_DIR:-./backups}"
STAMP="$(date +%Y%m%d_%H%M%S)"
mkdir -p "$OUT_DIR"
OUT="${OUT_DIR}/evidence_${STAMP}.tar.gz"

paths=()
[[ -d storage/private ]] && paths+=("storage/private")
[[ -d uploads ]] && paths+=("uploads")

if [[ ${#paths[@]} -eq 0 ]]; then
  echo "No evidence directories found (storage/private or uploads)."
  exit 1
fi

tar -czf "$OUT" "${paths[@]}"
echo "Evidence backup written: ${OUT}"
