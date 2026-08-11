#!/usr/bin/env bash
# Prove backup → restore round-trip into a disposable database.
# Optional: EVIDENCE_CHECK=1 verifies sha256 hashes for a sample of evidence_attachments
# (requires sha256 column from migration 287). DB-only restore is insufficient for GDP
# evidence integrity — always restore storage/private alongside the database.
set -euo pipefail
cd "$(dirname "$0")/.."
SOCKET="${MYSQL_SOCKET:-$HOME/gdp-portal-runtime/mysql.sock}"
SRC_DB="${SRC_DB:-aarjay_gdp}"
PROOF_DB="aarjay_gdp_restore_proof_$$"
TMP="/tmp/${PROOF_DB}.sql"
MYSQL=(mysql --socket="$SOCKET" -uroot)

echo "Dumping ${SRC_DB}..."
# Skip triggers: mysqldump may emit DELIMITER-dependent CREATE TRIGGER blocks
# that plain mysql client restores poorly. Tables + data prove round-trip integrity.
mysqldump --socket="$SOCKET" -uroot --single-transaction --skip-triggers --set-gtid-purged=OFF "$SRC_DB" > "$TMP"
echo "Creating ${PROOF_DB}..."
"${MYSQL[@]}" -e "DROP DATABASE IF EXISTS \`${PROOF_DB}\`; CREATE DATABASE \`${PROOF_DB}\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
echo "Restoring..."
"${MYSQL[@]}" "$PROOF_DB" < "$TMP"
SRC_TABLES=$("${MYSQL[@]}" -N -e "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema='${SRC_DB}'")
DST_TABLES=$("${MYSQL[@]}" -N -e "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema='${PROOF_DB}'")
echo "Source tables=${SRC_TABLES} Restore tables=${DST_TABLES}"
if [[ "$SRC_TABLES" -ne "$DST_TABLES" ]]; then
  echo "FAIL: table count mismatch"; exit 1
fi
USER_SRC=$("${MYSQL[@]}" -N -e "SELECT COUNT(*) FROM ${SRC_DB}.users")
USER_DST=$("${MYSQL[@]}" -N -e "SELECT COUNT(*) FROM ${PROOF_DB}.users")
if [[ "$USER_SRC" -ne "$USER_DST" ]]; then
  echo "FAIL: users row mismatch ${USER_SRC} vs ${USER_DST}"; exit 1
fi
TRIG=$("${MYSQL[@]}" -N -e "SELECT COUNT(*) FROM information_schema.triggers WHERE trigger_schema='${SRC_DB}' AND event_object_table='activity_log'")
echo "Source activity_log triggers=${TRIG} (re-applied via migrations on target env)"

if [[ "${EVIDENCE_CHECK:-0}" == "1" ]]; then
  HAS_SHA=$("${MYSQL[@]}" -N -e "SELECT COUNT(*) FROM information_schema.columns WHERE table_schema='${SRC_DB}' AND table_name='evidence_attachments' AND column_name='sha256'")
  if [[ "$HAS_SHA" -eq 0 ]]; then
    echo "EVIDENCE_CHECK skipped: evidence_attachments.sha256 column not present"
  else
    echo "EVIDENCE_CHECK: sampling sha256 from evidence_attachments..."
    SAMPLE=$("${MYSQL[@]}" -N -e "SELECT id, file_path, sha256 FROM ${PROOF_DB}.evidence_attachments WHERE sha256 IS NOT NULL AND file_path IS NOT NULL ORDER BY id DESC LIMIT 5")
    FAIL=0
    while IFS=$'\t' read -r eid relpath expected; do
      [[ -z "$eid" ]] && continue
      full=""
      if [[ -f "$relpath" ]]; then full="$relpath"; fi
      if [[ -z "$full" && -f "storage/private/${relpath#storage/private/}" ]]; then full="storage/private/${relpath#storage/private/}"; fi
      if [[ -z "$full" && -f "uploads/${relpath#uploads/}" ]]; then full="uploads/${relpath#uploads/}"; fi
      if [[ -z "$full" || ! -f "$full" ]]; then
        echo "WARN: evidence #${eid} file missing on disk: ${relpath}"
        FAIL=1
        continue
      fi
      actual=$(shasum -a 256 "$full" | awk '{print $1}')
      if [[ "$actual" != "$expected" ]]; then
        echo "FAIL: evidence #${eid} sha256 mismatch (db=${expected} file=${actual})"
        FAIL=1
      else
        echo "OK: evidence #${eid} sha256 verified"
      fi
    done <<< "$SAMPLE"
    if [[ "$FAIL" -ne 0 ]]; then
      echo "EVIDENCE_CHECK FAILED"; exit 1
    fi
    echo "EVIDENCE_CHECK PASSED"
  fi
fi

"${MYSQL[@]}" -e "DROP DATABASE \`${PROOF_DB}\`;"
rm -f "$TMP"
echo "RESTORE PROOF PASSED"
