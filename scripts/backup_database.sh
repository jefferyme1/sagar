#!/usr/bin/env bash
set -euo pipefail
DB_NAME="${DB_NAME:-pharma_test}"
MYSQL_USER="${MYSQL_USER:-root}"
MYSQL_HOST="${MYSQL_HOST:-localhost}"
OUT_DIR="${OUT_DIR:-./backups}"
STAMP="$(date +%Y%m%d_%H%M%S)"
mkdir -p "$OUT_DIR"
OUT="$OUT_DIR/${DB_NAME}_${STAMP}.sql"
if ! command -v mysqldump >/dev/null 2>&1; then
  echo "mysqldump not found. Install MySQL/MariaDB client tools."
  exit 1
fi
mysqldump -h "$MYSQL_HOST" -u "$MYSQL_USER" "$DB_NAME" > "$OUT"
gzip "$OUT"
echo "Backup written: ${OUT}.gz"
