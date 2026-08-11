#!/usr/bin/env bash
set -euo pipefail
if [[ $# -lt 2 ]]; then
  echo "Usage: $0 DATABASE_NAME backup.sql[.gz]"
  exit 1
fi
DB_NAME="$1"
BACKUP="$2"
MYSQL_USER="${MYSQL_USER:-root}"
MYSQL_HOST="${MYSQL_HOST:-localhost}"
if ! command -v mysql >/dev/null 2>&1; then
  echo "mysql not found. Install MySQL/MariaDB client tools."
  exit 1
fi
mysql -h "$MYSQL_HOST" -u "$MYSQL_USER" -e "CREATE DATABASE IF NOT EXISTS \`$DB_NAME\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
if [[ "$BACKUP" == *.gz ]]; then
  gunzip -c "$BACKUP" | mysql -h "$MYSQL_HOST" -u "$MYSQL_USER" "$DB_NAME"
else
  mysql -h "$MYSQL_HOST" -u "$MYSQL_USER" "$DB_NAME" < "$BACKUP"
fi
echo "Restore completed into $DB_NAME"
