#!/usr/bin/env bash
# Full backup: database dump + evidence tarball (Commercial Pilot P1.6).
set -euo pipefail
DIR="$(dirname "$0")"
echo "=== Database backup ==="
"$DIR/backup_database.sh"
echo "=== Evidence backup ==="
"$DIR/backup_evidence.sh"
echo "Full backup complete."
