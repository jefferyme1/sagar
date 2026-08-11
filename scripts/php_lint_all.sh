#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$0")/.."
if ! command -v php >/dev/null 2>&1; then
  echo "php CLI not found. Install PHP CLI in staging before running lint."
  exit 1
fi
find app -name '*.php' -print0 | sort -z | xargs -0 -n1 php -l
php -l index.php
php -l install.php
echo "PHP lint completed successfully."
