#!/usr/bin/env bash
set -euo pipefail
DB_NAME="${DB_NAME:-aarjay_gdp_regression}"
MYSQL_USER="${MYSQL_USER:-root}"
MYSQL_HOST="${MYSQL_HOST:-localhost}"
cd "$(dirname "$0")/.."
if ! command -v mysql >/dev/null 2>&1; then
  echo "mysql client not found. Install MySQL/MariaDB client in staging before running."
  exit 1
fi
mysql -h "$MYSQL_HOST" -u "$MYSQL_USER" -e "DROP DATABASE IF EXISTS \`$DB_NAME\`; CREATE DATABASE \`$DB_NAME\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
mysql -h "$MYSQL_HOST" -u "$MYSQL_USER" "$DB_NAME" < install.sql
echo "install.sql imported successfully into $DB_NAME."
