#!/usr/bin/env bash
# Build a cPanel-ready FULL project ZIP for fresh installs (e.g. Project 12).
# Zip contents are FLAT (no nested wrapper folder) so extract into project12/ lands correctly.
set -euo pipefail
ROOT="$(cd "$(dirname "$0")/.." && pwd)"
STAMP="$(date +%Y%m%d_%H%M)"
OUT_NAME="PROJECT12_GDP_Portal_INSTALLER_${STAMP}.zip"
DESKTOP="${HOME}/Desktop"
STAGE="$(mktemp -d)/stage_portal"
PHP_BIN="${PHP_BIN:-}"
if [[ -z "$PHP_BIN" && -x "${HOME}/gdp-portal-runtime/php/php" ]]; then
  PHP_BIN="${HOME}/gdp-portal-runtime/php/php"
elif command -v php >/dev/null 2>&1; then
  PHP_BIN="$(command -v php)"
fi

echo "Staging from: $ROOT"
mkdir -p "$STAGE"

rsync -a \
  --exclude '.git/' \
  --exclude '.DS_Store' \
  --exclude 'app/config.php' \
  --exclude 'app/config.php.bak' \
  --exclude 'install.lock' \
  --exclude 'logs/*' \
  --exclude 'uploads/**' \
  --exclude 'storage/private/**' \
  --exclude 'node_modules/' \
  --exclude 'vendor/' \
  --exclude '*.zip' \
  --exclude '.cursor/' \
  --exclude 'agent-transcripts/' \
  --exclude 'terminals/' \
  "$ROOT/" "$STAGE/"

mkdir -p "$STAGE/storage/private" "$STAGE/logs" "$STAGE/uploads"
if [[ -f "$ROOT/storage/private/.htaccess" ]]; then
  cp "$ROOT/storage/private/.htaccess" "$STAGE/storage/private/.htaccess"
fi
printf '%s\n' 'Deny from all' > "$STAGE/logs/.htaccess"
touch "$STAGE/logs/.gitkeep" "$STAGE/uploads/.gitkeep" "$STAGE/storage/private/.gitkeep"

if [[ -f "$STAGE/app/config.example.php" ]]; then
  cp "$STAGE/app/config.example.php" "$STAGE/app/config.php"
  chmod 664 "$STAGE/app/config.php" || true
fi

# Safety: migration 286 must not CREATE TRIGGER (cPanel 1419)
if grep -q 'CREATE TRIGGER' "$STAGE/migrations/286_phase5e_mfa_delegation_audit_grants.sql"; then
  echo "ERROR: migration 286 still contains CREATE TRIGGER" >&2
  exit 1
fi

cat > "$STAGE/READ_ME_INSTALL_PROJECT12.txt" <<'EOF'
AARJAY GDP Portal — Project 12 / cPanel fresh install

EXTRACT
=======
1. Create empty folder in cPanel, e.g. public_html/project12
   (or point subdomain docroot to that folder)
2. Upload this ZIP into that folder
3. Extract HERE (Overwrite Yes)
4. You must see install.php and index.php DIRECTLY in project12/
   (not inside another nested folder)

DATABASE
========
1. cPanel → MySQL Databases
2. Create database + user, grant ALL privileges
3. Note exact names (often prefixed), host usually localhost

INSTALL
=======
1. PHP version 8.1+ with pdo_mysql, mbstring, json, openssl, fileinfo
2. Open https://YOUR-DOMAIN/project12/install.php  (adjust path)
3. Step 1 must pass → Continue
4. Step 2: enter DB details; keep Application URL as detected
5. Step 3: Run Installation — LEAVE TAB OPEN (migrations auto-continue)
6. Login: admin@pharma.com / Admin@1234  (change immediately)

If install fails mid-migrations, open install.php again and Run Installation —
it will skip install.sql when tables already exist and continue pending migrations.

Not MHRA-approved. Does not certify GDP compliance.
EOF

if [[ -n "$PHP_BIN" ]]; then
  echo "PHP lint…"
  "$PHP_BIN" -l "$STAGE/install.php" >/dev/null
  "$PHP_BIN" -l "$STAGE/app/bootstrap.php" >/dev/null
  "$PHP_BIN" -l "$STAGE/app/Core/Config.php" >/dev/null
  "$PHP_BIN" -l "$STAGE/app/Controllers/InstallController.php" >/dev/null
  echo "Lint OK"
fi

for f in install.php install.sql index.php .htaccess app/config.example.php \
         app/Controllers/InstallController.php \
         migrations/286_phase5e_mfa_delegation_audit_grants.sql; do
  if [[ ! -e "$STAGE/$f" ]]; then
    echo "ERROR: missing $f" >&2
    exit 1
  fi
done

mkdir -p "$DESKTOP"
OUT="$DESKTOP/$OUT_NAME"
rm -f "$OUT"
# FLAT zip: files at archive root (extract into project12/)
(
  cd "$STAGE"
  zip -r -q "$OUT" .
)

cat > "$DESKTOP/PROJECT12_ZIP_HERE.txt" <<EOF
FULL INSTALLER ZIP (flat extract):
$OUT

Extract into your empty project12 web folder, then open /install.php
See READ_ME_INSTALL_PROJECT12.txt inside the ZIP.
EOF

ls -lh "$OUT"
echo "DONE: $OUT"
rm -rf "$(dirname "$STAGE")"
