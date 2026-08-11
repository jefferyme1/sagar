#!/usr/bin/env bash
# Start AARJAY GDP Portal (local MySQL + PHP) without system admin rights.
set -euo pipefail

ROOT="$(cd "$(dirname "$0")" && pwd)"
RUNTIME="${GDP_RUNTIME:-$HOME/gdp-portal-runtime}"
PHP_BIN="${PHP_BIN:-$RUNTIME/php/php}"
ENV_BIN="$HOME/micromamba/envs/gdp/bin"
SOCKET="$RUNTIME/mysql.sock"
PIDFILE="$RUNTIME/mysql.pid"
PHPPID="$RUNTIME/php.pid"
WEBPORT="${PORT:-8080}"
DBPORT="${DBPORT:-3307}"
MSGDIR="$HOME/micromamba/envs/gdp/share/mysql"

export PATH="$ENV_BIN:$PATH"

if [[ ! -x "$PHP_BIN" ]]; then
  echo "PHP runtime missing at $PHP_BIN"
  echo "Re-run setup or ask the assistant to restore ~/gdp-portal-runtime"
  exit 1
fi
if [[ ! -x "$ENV_BIN/mysqld" ]]; then
  echo "MySQL missing. Expected micromamba env 'gdp'."
  exit 1
fi

mkdir -p "$RUNTIME/logs" "$RUNTIME/mysql-tmp"
SECRET_KEY_FILE="${GDP_SECRET_KEY_FILE:-$RUNTIME/secret.key}"
if [[ ! -s "$SECRET_KEY_FILE" ]]; then
  umask 077
  "$PHP_BIN" -r 'echo base64_encode(random_bytes(32));' > "$SECRET_KEY_FILE"
  chmod 600 "$SECRET_KEY_FILE"
fi
export GDP_SECRET_KEY_FILE="$SECRET_KEY_FILE"

# Clean stale MySQL socket/pid if server is dead
if [[ -S "$SOCKET" ]] || [[ -f "$PIDFILE" ]]; then
  if ! mysqladmin --socket="$SOCKET" ping --silent 2>/dev/null; then
    echo "Cleaning stale MySQL socket/pid..."
    if [[ -f "$PIDFILE" ]]; then
      kill "$(cat "$PIDFILE")" 2>/dev/null || true
      rm -f "$PIDFILE"
    fi
    rm -f "$SOCKET"
  fi
fi

# Clean stale PHP pid if server is dead
if [[ -f "$PHPPID" ]]; then
  if ! kill -0 "$(cat "$PHPPID")" 2>/dev/null; then
    rm -f "$PHPPID"
  elif ! lsof -ti:"$WEBPORT" >/dev/null 2>&1; then
    kill "$(cat "$PHPPID")" 2>/dev/null || true
    rm -f "$PHPPID"
  fi
fi

if ! mysqladmin --socket="$SOCKET" ping --silent 2>/dev/null; then
  echo "Starting MySQL on port $DBPORT..."
  # setsid detaches from the controlling terminal so the DB survives when the shell closes
  if command -v setsid >/dev/null 2>&1; then
    setsid mysqld \
      --datadir="$RUNTIME/mysql-data" \
      --basedir="$HOME/micromamba/envs/gdp" \
      --socket="$SOCKET" \
      --port="$DBPORT" \
      --pid-file="$PIDFILE" \
      --tmpdir="$RUNTIME/mysql-tmp" \
      --bind-address=127.0.0.1 \
      --lc-messages-dir="$MSGDIR" \
      > "$RUNTIME/logs/mysqld.log" 2>&1 < /dev/null &
  else
    nohup mysqld \
      --datadir="$RUNTIME/mysql-data" \
      --basedir="$HOME/micromamba/envs/gdp" \
      --socket="$SOCKET" \
      --port="$DBPORT" \
      --pid-file="$PIDFILE" \
      --tmpdir="$RUNTIME/mysql-tmp" \
      --bind-address=127.0.0.1 \
      --lc-messages-dir="$MSGDIR" \
      > "$RUNTIME/logs/mysqld.log" 2>&1 < /dev/null &
  fi
  disown 2>/dev/null || true
  for _ in $(seq 1 50); do
    mysqladmin --socket="$SOCKET" ping --silent 2>/dev/null && break
    sleep 0.4
  done
fi

if ! mysqladmin --socket="$SOCKET" ping --silent 2>/dev/null; then
  echo "ERROR: MySQL failed to start. See $RUNTIME/logs/mysqld.log"
  tail -20 "$RUNTIME/logs/mysqld.log" || true
  exit 1
fi
echo "MySQL is up."

mysql --socket="$SOCKET" -uroot -e "CREATE DATABASE IF NOT EXISTS aarjay_gdp CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
TABLES="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema='aarjay_gdp';")"
if [[ "$TABLES" -lt 10 ]]; then
  echo "Importing install.sql..."
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/install.sql"
fi

# Apply incremental migrations when not yet present
if [[ -f "$ROOT/migrations/003_temperature_excursions.sql" ]]; then
  HAS_TE="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema='aarjay_gdp' AND table_name='temperature_excursions';")"
  if [[ "$HAS_TE" -eq 0 ]]; then
    echo "Applying migration 003_temperature_excursions.sql..."
    mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/003_temperature_excursions.sql"
  fi
fi
if [[ -f "$ROOT/migrations/004_partner_qualification_dossier.sql" ]]; then
  HAS_QD="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema='aarjay_gdp' AND table_name='qualification_checklist_items';")"
  if [[ "$HAS_QD" -eq 0 ]]; then
    echo "Applying migration 004_partner_qualification_dossier.sql..."
    mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/004_partner_qualification_dossier.sql"
  else
    # Re-run idempotent parts (columns / seeds) safely
    mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/004_partner_qualification_dossier.sql" 2>/dev/null || true
  fi
fi
if [[ -f "$ROOT/migrations/005_customer_supplier_field_parity.sql" ]]; then
  HAS_PARITY="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM information_schema.columns WHERE table_schema='aarjay_gdp' AND table_name='customers' AND column_name='trading_name';")"
  if [[ "$HAS_PARITY" -eq 0 ]]; then
    echo "Applying migration 005_customer_supplier_field_parity.sql..."
    mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/005_customer_supplier_field_parity.sql"
  else
    mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/005_customer_supplier_field_parity.sql" 2>/dev/null || true
  fi
fi
if [[ -f "$ROOT/migrations/006_deal_journey_transport.sql" ]]; then
  HAS_DEAL="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM information_schema.columns WHERE table_schema='aarjay_gdp' AND table_name='sales_orders' AND column_name='deal_path';")"
  if [[ "$HAS_DEAL" -eq 0 ]]; then
    echo "Applying migration 006_deal_journey_transport.sql..."
    mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/006_deal_journey_transport.sql"
  else
    mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/006_deal_journey_transport.sql" 2>/dev/null || true
  fi
fi
if [[ -f "$ROOT/migrations/007_line_item_commercial_pricing.sql" ]]; then
  HAS_COMM="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM information_schema.columns WHERE table_schema='aarjay_gdp' AND table_name='purchase_request_items' AND column_name='list_price';")"
  if [[ "$HAS_COMM" -eq 0 ]]; then
    echo "Applying migration 007_line_item_commercial_pricing.sql..."
    mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/007_line_item_commercial_pricing.sql"
  else
    mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/007_line_item_commercial_pricing.sql" 2>/dev/null || true
  fi
fi
if [[ -f "$ROOT/migrations/008_active_invoice_line_items.sql" ]]; then
  HAS_INV_LINES="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema='aarjay_gdp' AND table_name='customer_invoice_items';")"
  if [[ "$HAS_INV_LINES" -eq 0 ]]; then
    echo "Applying migration 008_active_invoice_line_items.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/008_active_invoice_line_items.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/009_invoice_batch_and_matching.sql" ]]; then
  HAS_BATCH_MODE="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM information_schema.columns WHERE table_schema='aarjay_gdp' AND table_name='customer_invoice_items' AND column_name='batch_mode';")"
  if [[ "$HAS_BATCH_MODE" -eq 0 ]]; then
    echo "Applying migration 009_invoice_batch_and_matching.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/009_invoice_batch_and_matching.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/010_payment_terms_and_posting.sql" ]]; then
  HAS_PAYMENT_TERMS="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM information_schema.columns WHERE table_schema='aarjay_gdp' AND table_name='customer_invoices' AND column_name='payment_terms_code';")"
  if [[ "$HAS_PAYMENT_TERMS" -eq 0 ]]; then
    echo "Applying migration 010_payment_terms_and_posting.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/010_payment_terms_and_posting.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/011_consignment_portal_communications.sql" ]]; then
  HAS_CONSIGNMENT_DOCS="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema='aarjay_gdp' AND table_name='consignment_documents';")"
  if [[ "$HAS_CONSIGNMENT_DOCS" -eq 0 ]]; then
    echo "Applying migration 011_consignment_portal_communications.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/011_consignment_portal_communications.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/012_phase0_master_spec_foundation.sql" ]]; then
  HAS_012="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema='aarjay_gdp' AND table_name='schema_migrations_applied';" 2>/dev/null || echo 0)"
  HAS_012_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='012_phase0_master_spec_foundation';" 2>/dev/null || echo 0)"
  if [[ "$HAS_012" -eq 0 ]] || [[ "$HAS_012_MARK" -eq 0 ]]; then
    echo "Applying migration 012_phase0_master_spec_foundation.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/012_phase0_master_spec_foundation.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/013_phase1_core_masters.sql" ]]; then
  HAS_013_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='013_phase1_core_masters';" 2>/dev/null || echo 0)"
  if [[ "$HAS_013_MARK" -eq 0 ]]; then
    echo "Applying migration 013_phase1_core_masters.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/013_phase1_core_masters.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/014_phase2_quality_training.sql" ]]; then
  HAS_014_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='014_phase2_quality_training';" 2>/dev/null || echo 0)"
  if [[ "$HAS_014_MARK" -eq 0 ]]; then
    echo "Applying migration 014_phase2_quality_training.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/014_phase2_quality_training.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/015_phase2b_qms_linkage.sql" ]]; then
  HAS_015_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='015_phase2b_qms_linkage';" 2>/dev/null || echo 0)"
  if [[ "$HAS_015_MARK" -eq 0 ]]; then
    echo "Applying migration 015_phase2b_qms_linkage.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/015_phase2b_qms_linkage.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/016_phase3a_stock_transfers.sql" ]]; then
  HAS_016_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='016_phase3a_stock_transfers';" 2>/dev/null || echo 0)"
  if [[ "$HAS_016_MARK" -eq 0 ]]; then
    echo "Applying migration 016_phase3a_stock_transfers.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/016_phase3a_stock_transfers.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/017_phase3b_recall_finder_linkage.sql" ]]; then
  HAS_017_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='017_phase3b_recall_finder_linkage';" 2>/dev/null || echo 0)"
  if [[ "$HAS_017_MARK" -eq 0 ]]; then
    echo "Applying migration 017_phase3b_recall_finder_linkage.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/017_phase3b_recall_finder_linkage.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/018_phase3c_site_compliance_fks.sql" ]]; then
  HAS_018_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='018_phase3c_site_compliance_fks';" 2>/dev/null || echo 0)"
  if [[ "$HAS_018_MARK" -eq 0 ]]; then
    echo "Applying migration 018_phase3c_site_compliance_fks.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/018_phase3c_site_compliance_fks.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/019_phase3d_cold_chain_upload.sql" ]]; then
  HAS_019_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='019_phase3d_cold_chain_upload';" 2>/dev/null || echo 0)"
  if [[ "$HAS_019_MARK" -eq 0 ]]; then
    echo "Applying migration 019_phase3d_cold_chain_upload.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/019_phase3d_cold_chain_upload.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/020_phase1e_staff_sites_signature.sql" ]]; then
  HAS_020_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='020_phase1e_staff_sites_signature';" 2>/dev/null || echo 0)"
  if [[ "$HAS_020_MARK" -eq 0 ]]; then
    echo "Applying migration 020_phase1e_staff_sites_signature.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/020_phase1e_staff_sites_signature.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/021_phase1f_evidence_complaint_type.sql" ]]; then
  HAS_021_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='021_phase1f_evidence_complaint_type';" 2>/dev/null || echo 0)"
  if [[ "$HAS_021_MARK" -eq 0 ]]; then
    echo "Applying migration 021_phase1f_evidence_complaint_type.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/021_phase1f_evidence_complaint_type.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/022_phase1g_workflow_tasks.sql" ]]; then
  HAS_022_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='022_phase1g_workflow_tasks';" 2>/dev/null || echo 0)"
  if [[ "$HAS_022_MARK" -eq 0 ]]; then
    echo "Applying migration 022_phase1g_workflow_tasks.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/022_phase1g_workflow_tasks.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/023_phase4a_inspection_pack_mhra.sql" ]]; then
  HAS_023_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='023_phase4a_inspection_pack_mhra';" 2>/dev/null || echo 0)"
  if [[ "$HAS_023_MARK" -eq 0 ]]; then
    echo "Applying migration 023_phase4a_inspection_pack_mhra.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/023_phase4a_inspection_pack_mhra.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/024_phase4b_gdp_gap_hardening.sql" ]]; then
  HAS_024_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='024_phase4b_gdp_gap_hardening';" 2>/dev/null || echo 0)"
  if [[ "$HAS_024_MARK" -eq 0 ]]; then
    echo "Applying migration 024_phase4b_gdp_gap_hardening.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/024_phase4b_gdp_gap_hardening.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/025_phase4c_validation_packs.sql" ]]; then
  HAS_025_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='025_phase4c_validation_packs';" 2>/dev/null || echo 0)"
  if [[ "$HAS_025_MARK" -eq 0 ]]; then
    echo "Applying migration 025_phase4c_validation_packs.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/025_phase4c_validation_packs.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/026_phase4d_production_releases.sql" ]]; then
  HAS_026_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='026_phase4d_production_releases';" 2>/dev/null || echo 0)"
  if [[ "$HAS_026_MARK" -eq 0 ]]; then
    echo "Applying migration 026_phase4d_production_releases.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/026_phase4d_production_releases.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/027_phase1h_site_scoped_access.sql" ]]; then
  HAS_027_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='027_phase1h_site_scoped_access';" 2>/dev/null || echo 0)"
  if [[ "$HAS_027_MARK" -eq 0 ]]; then
    echo "Applying migration 027_phase1h_site_scoped_access.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/027_phase1h_site_scoped_access.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/028_phase1h_qms_site_ids.sql" ]]; then
  HAS_028_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='028_phase1h_qms_site_ids';" 2>/dev/null || echo 0)"
  if [[ "$HAS_028_MARK" -eq 0 ]]; then
    echo "Applying migration 028_phase1h_qms_site_ids.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/028_phase1h_qms_site_ids.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/029_phase1h_qms_site_ids_more.sql" ]]; then
  HAS_029_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='029_phase1h_qms_site_ids_more';" 2>/dev/null || echo 0)"
  if [[ "$HAS_029_MARK" -eq 0 ]]; then
    echo "Applying migration 029_phase1h_qms_site_ids_more.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/029_phase1h_qms_site_ids_more.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/030_phase1h_risk_mhra_site_ids.sql" ]]; then
  HAS_030_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='030_phase1h_risk_mhra_site_ids';" 2>/dev/null || echo 0)"
  if [[ "$HAS_030_MARK" -eq 0 ]]; then
    echo "Applying migration 030_phase1h_risk_mhra_site_ids.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/030_phase1h_risk_mhra_site_ids.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/031_phase1h_audits_site_ids.sql" ]]; then
  HAS_031_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='031_phase1h_audits_site_ids';" 2>/dev/null || echo 0)"
  if [[ "$HAS_031_MARK" -eq 0 ]]; then
    echo "Applying migration 031_phase1h_audits_site_ids.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/031_phase1h_audits_site_ids.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/032_phase1h_sop_training_equipment_site_ids.sql" ]]; then
  HAS_032_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='032_phase1h_sop_training_equipment_site_ids';" 2>/dev/null || echo 0)"
  if [[ "$HAS_032_MARK" -eq 0 ]]; then
    echo "Applying migration 032_phase1h_sop_training_equipment_site_ids.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/032_phase1h_sop_training_equipment_site_ids.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/033_phase1g_workflow_auto_emit.sql" ]]; then
  HAS_033_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='033_phase1g_workflow_auto_emit';" 2>/dev/null || echo 0)"
  if [[ "$HAS_033_MARK" -eq 0 ]]; then
    echo "Applying migration 033_phase1g_workflow_auto_emit.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/033_phase1g_workflow_auto_emit.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/034_phase0e_temp_log_batch_void.sql" ]]; then
  HAS_034_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='034_phase0e_temp_log_batch_void';" 2>/dev/null || echo 0)"
  if [[ "$HAS_034_MARK" -eq 0 ]]; then
    echo "Applying migration 034_phase0e_temp_log_batch_void.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/034_phase0e_temp_log_batch_void.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/035_phase0f_commercial_soft_void.sql" ]]; then
  HAS_035_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='035_phase0f_commercial_soft_void';" 2>/dev/null || echo 0)"
  if [[ "$HAS_035_MARK" -eq 0 ]]; then
    echo "Applying migration 035_phase0f_commercial_soft_void.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/035_phase0f_commercial_soft_void.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/036_phase0f_pr_contract_invoice_void.sql" ]]; then
  HAS_036_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='036_phase0f_pr_contract_invoice_void';" 2>/dev/null || echo 0)"
  if [[ "$HAS_036_MARK" -eq 0 ]]; then
    echo "Applying migration 036_phase0f_pr_contract_invoice_void.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/036_phase0f_pr_contract_invoice_void.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/037_phase2e_training_role_site_matrix.sql" ]]; then
  HAS_037_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='037_phase2e_training_role_site_matrix';" 2>/dev/null || echo 0)"
  if [[ "$HAS_037_MARK" -eq 0 ]]; then
    echo "Applying migration 037_phase2e_training_role_site_matrix.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/037_phase2e_training_role_site_matrix.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/038_phase1i_product_batch_stock_source.sql" ]]; then
  HAS_038_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='038_phase1i_product_batch_stock_source';" 2>/dev/null || echo 0)"
  if [[ "$HAS_038_MARK" -eq 0 ]]; then
    echo "Applying migration 038_phase1i_product_batch_stock_source.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/038_phase1i_product_batch_stock_source.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/039_phase1j_esign_hardening.sql" ]]; then
  HAS_039_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='039_phase1j_esign_hardening';" 2>/dev/null || echo 0)"
  if [[ "$HAS_039_MARK" -eq 0 ]]; then
    echo "Applying migration 039_phase1j_esign_hardening.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/039_phase1j_esign_hardening.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/040_phase2f_sop_historic_import.sql" ]]; then
  HAS_040_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='040_phase2f_sop_historic_import';" 2>/dev/null || echo 0)"
  if [[ "$HAS_040_MARK" -eq 0 ]]; then
    echo "Applying migration 040_phase2f_sop_historic_import.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/040_phase2f_sop_historic_import.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/041_phase1k_esign_qms_gates.sql" ]]; then
  HAS_041_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='041_phase1k_esign_qms_gates';" 2>/dev/null || echo 0)"
  if [[ "$HAS_041_MARK" -eq 0 ]]; then
    echo "Applying migration 041_phase1k_esign_qms_gates.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/041_phase1k_esign_qms_gates.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/042_phase1m_esign_close_gates.sql" ]]; then
  HAS_042_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='042_phase1m_esign_close_gates';" 2>/dev/null || echo 0)"
  if [[ "$HAS_042_MARK" -eq 0 ]]; then
    echo "Applying migration 042_phase1m_esign_close_gates.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/042_phase1m_esign_close_gates.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/043_phase1n_esign_audit_risk_close.sql" ]]; then
  HAS_043_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='043_phase1n_esign_audit_risk_close';" 2>/dev/null || echo 0)"
  if [[ "$HAS_043_MARK" -eq 0 ]]; then
    echo "Applying migration 043_phase1n_esign_audit_risk_close.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/043_phase1n_esign_audit_risk_close.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/044_phase1o_esign_returns_close.sql" ]]; then
  HAS_044_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='044_phase1o_esign_returns_close';" 2>/dev/null || echo 0)"
  if [[ "$HAS_044_MARK" -eq 0 ]]; then
    echo "Applying migration 044_phase1o_esign_returns_close.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/044_phase1o_esign_returns_close.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/045_phase0g_admin_soft_void.sql" ]]; then
  HAS_045_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='045_phase0g_admin_soft_void';" 2>/dev/null || echo 0)"
  if [[ "$HAS_045_MARK" -eq 0 ]]; then
    echo "Applying migration 045_phase0g_admin_soft_void.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/045_phase0g_admin_soft_void.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/046_phase1p_site_contractor_freetext_cutover.sql" ]]; then
  HAS_046_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='046_phase1p_site_contractor_freetext_cutover';" 2>/dev/null || echo 0)"
  if [[ "$HAS_046_MARK" -eq 0 ]]; then
    echo "Applying migration 046_phase1p_site_contractor_freetext_cutover.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/046_phase1p_site_contractor_freetext_cutover.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/047_phase1q_stock_cache_pest_fire_seed.sql" ]]; then
  HAS_047_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='047_phase1q_stock_cache_pest_fire_seed';" 2>/dev/null || echo 0)"
  if [[ "$HAS_047_MARK" -eq 0 ]]; then
    echo "Applying migration 047_phase1q_stock_cache_pest_fire_seed.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/047_phase1q_stock_cache_pest_fire_seed.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/048_phase1r_storage_profile_master.sql" ]]; then
  HAS_048_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='048_phase1r_storage_profile_master';" 2>/dev/null || echo 0)"
  if [[ "$HAS_048_MARK" -eq 0 ]]; then
    echo "Applying migration 048_phase1r_storage_profile_master.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/048_phase1r_storage_profile_master.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/049_phase1s_wda_licence_site_activities.sql" ]]; then
  HAS_049_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='049_phase1s_wda_licence_site_activities';" 2>/dev/null || echo 0)"
  if [[ "$HAS_049_MARK" -eq 0 ]]; then
    echo "Applying migration 049_phase1s_wda_licence_site_activities.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/049_phase1s_wda_licence_site_activities.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/050_phase1t_party_contacts.sql" ]]; then
  HAS_050_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='050_phase1t_party_contacts';" 2>/dev/null || echo 0)"
  if [[ "$HAS_050_MARK" -eq 0 ]]; then
    echo "Applying migration 050_phase1t_party_contacts.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/050_phase1t_party_contacts.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/051_phase2g_capa_status_workflow.sql" ]]; then
  HAS_051_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='051_phase2g_capa_status_workflow';" 2>/dev/null || echo 0)"
  if [[ "$HAS_051_MARK" -eq 0 ]]; then
    echo "Applying migration 051_phase2g_capa_status_workflow.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/051_phase2g_capa_status_workflow.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/052_phase2h_deviation_status_workflow.sql" ]]; then
  HAS_052_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='052_phase2h_deviation_status_workflow';" 2>/dev/null || echo 0)"
  if [[ "$HAS_052_MARK" -eq 0 ]]; then
    echo "Applying migration 052_phase2h_deviation_status_workflow.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/052_phase2h_deviation_status_workflow.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/053_phase2i_change_control_status_workflow.sql" ]]; then
  HAS_053_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='053_phase2i_change_control_status_workflow';" 2>/dev/null || echo 0)"
  if [[ "$HAS_053_MARK" -eq 0 ]]; then
    echo "Applying migration 053_phase2i_change_control_status_workflow.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/053_phase2i_change_control_status_workflow.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/054_phase2j_returns_quarantine_workflow.sql" ]]; then
  HAS_054_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='054_phase2j_returns_quarantine_workflow';" 2>/dev/null || echo 0)"
  if [[ "$HAS_054_MARK" -eq 0 ]]; then
    echo "Applying migration 054_phase2j_returns_quarantine_workflow.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/054_phase2j_returns_quarantine_workflow.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/055_phase2k_risk_status_workflow.sql" ]]; then
  HAS_055_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='055_phase2k_risk_status_workflow';" 2>/dev/null || echo 0)"
  if [[ "$HAS_055_MARK" -eq 0 ]]; then
    echo "Applying migration 055_phase2k_risk_status_workflow.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/055_phase2k_risk_status_workflow.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/056_phase3e_stock_batch_site_fk.sql" ]]; then
  HAS_056_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='056_phase3e_stock_batch_site_fk';" 2>/dev/null || echo 0)"
  if [[ "$HAS_056_MARK" -eq 0 ]]; then
    echo "Applying migration 056_phase3e_stock_batch_site_fk.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/056_phase3e_stock_batch_site_fk.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/057_phase2l_complaint_status_workflow.sql" ]]; then
  HAS_057_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='057_phase2l_complaint_status_workflow';" 2>/dev/null || echo 0)"
  if [[ "$HAS_057_MARK" -eq 0 ]]; then
    echo "Applying migration 057_phase2l_complaint_status_workflow.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/057_phase2l_complaint_status_workflow.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/058_phase2m_recall_status_workflow.sql" ]]; then
  HAS_058_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='058_phase2m_recall_status_workflow';" 2>/dev/null || echo 0)"
  if [[ "$HAS_058_MARK" -eq 0 ]]; then
    echo "Applying migration 058_phase2m_recall_status_workflow.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/058_phase2m_recall_status_workflow.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/059_phase2n_audit_status_workflow.sql" ]]; then
  HAS_059_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='059_phase2n_audit_status_workflow';" 2>/dev/null || echo 0)"
  if [[ "$HAS_059_MARK" -eq 0 ]]; then
    echo "Applying migration 059_phase2n_audit_status_workflow.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/059_phase2n_audit_status_workflow.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/060_phase2o_supplier_audit_status_workflow.sql" ]]; then
  HAS_060_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='060_phase2o_supplier_audit_status_workflow';" 2>/dev/null || echo 0)"
  if [[ "$HAS_060_MARK" -eq 0 ]]; then
    echo "Applying migration 060_phase2o_supplier_audit_status_workflow.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/060_phase2o_supplier_audit_status_workflow.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/061_phase2p_falsified_status_workflow.sql" ]]; then
  HAS_061_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='061_phase2p_falsified_status_workflow';" 2>/dev/null || echo 0)"
  if [[ "$HAS_061_MARK" -eq 0 ]]; then
    echo "Applying migration 061_phase2p_falsified_status_workflow.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/061_phase2p_falsified_status_workflow.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/062_phase2q_defective_stock_status_workflow.sql" ]]; then
  HAS_062_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='062_phase2q_defective_stock_status_workflow';" 2>/dev/null || echo 0)"
  if [[ "$HAS_062_MARK" -eq 0 ]]; then
    echo "Applying migration 062_phase2q_defective_stock_status_workflow.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/062_phase2q_defective_stock_status_workflow.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/063_phase2r_document_control_status_workflow.sql" ]]; then
  HAS_063_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='063_phase2r_document_control_status_workflow';" 2>/dev/null || echo 0)"
  if [[ "$HAS_063_MARK" -eq 0 ]]; then
    echo "Applying migration 063_phase2r_document_control_status_workflow.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/063_phase2r_document_control_status_workflow.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/064_phase2s_temperature_excursion_status_workflow.sql" ]]; then
  HAS_064_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='064_phase2s_temperature_excursion_status_workflow';" 2>/dev/null || echo 0)"
  if [[ "$HAS_064_MARK" -eq 0 ]]; then
    echo "Applying migration 064_phase2s_temperature_excursion_status_workflow.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/064_phase2s_temperature_excursion_status_workflow.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/065_phase2t_mhra_inspection_status_workflow.sql" ]]; then
  HAS_065_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='065_phase2t_mhra_inspection_status_workflow';" 2>/dev/null || echo 0)"
  if [[ "$HAS_065_MARK" -eq 0 ]]; then
    echo "Applying migration 065_phase2t_mhra_inspection_status_workflow.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/065_phase2t_mhra_inspection_status_workflow.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/066_phase2u_sop_status_workflow.sql" ]]; then
  HAS_066_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='066_phase2u_sop_status_workflow';" 2>/dev/null || echo 0)"
  if [[ "$HAS_066_MARK" -eq 0 ]]; then
    echo "Applying migration 066_phase2u_sop_status_workflow.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/066_phase2u_sop_status_workflow.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/067_phase2v_technical_agreement_status_workflow.sql" ]]; then
  HAS_067_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='067_phase2v_technical_agreement_status_workflow';" 2>/dev/null || echo 0)"
  if [[ "$HAS_067_MARK" -eq 0 ]]; then
    echo "Applying migration 067_phase2v_technical_agreement_status_workflow.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/067_phase2v_technical_agreement_status_workflow.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/068_phase2w_form_template_status_workflow.sql" ]]; then
  HAS_068_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='068_phase2w_form_template_status_workflow';" 2>/dev/null || echo 0)"
  if [[ "$HAS_068_MARK" -eq 0 ]]; then
    echo "Applying migration 068_phase2w_form_template_status_workflow.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/068_phase2w_form_template_status_workflow.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/069_phase2x_temperature_mapping_status_workflow.sql" ]]; then
  HAS_069_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='069_phase2x_temperature_mapping_status_workflow';" 2>/dev/null || echo 0)"
  if [[ "$HAS_069_MARK" -eq 0 ]]; then
    echo "Applying migration 069_phase2x_temperature_mapping_status_workflow.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/069_phase2x_temperature_mapping_status_workflow.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/070_phase2y_temperature_review_status_workflow.sql" ]]; then
  HAS_070_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='070_phase2y_temperature_review_status_workflow';" 2>/dev/null || echo 0)"
  if [[ "$HAS_070_MARK" -eq 0 ]]; then
    echo "Applying migration 070_phase2y_temperature_review_status_workflow.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/070_phase2y_temperature_review_status_workflow.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/071_phase2z_premises_cleaning_pest_fire_status_workflow.sql" ]]; then
  HAS_071_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='071_phase2z_premises_cleaning_pest_fire_status_workflow';" 2>/dev/null || echo 0)"
  if [[ "$HAS_071_MARK" -eq 0 ]]; then
    echo "Applying migration 071_phase2z_premises_cleaning_pest_fire_status_workflow.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/071_phase2z_premises_cleaning_pest_fire_status_workflow.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/072_phase3f_goods_receiving_status_workflow.sql" ]]; then
  HAS_072_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='072_phase3f_goods_receiving_status_workflow';" 2>/dev/null || echo 0)"
  if [[ "$HAS_072_MARK" -eq 0 ]]; then
    echo "Applying migration 072_phase3f_goods_receiving_status_workflow.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/072_phase3f_goods_receiving_status_workflow.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/073_phase3g_dispatch_status_workflow.sql" ]]; then
  HAS_073_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='073_phase3g_dispatch_status_workflow';" 2>/dev/null || echo 0)"
  if [[ "$HAS_073_MARK" -eq 0 ]]; then
    echo "Applying migration 073_phase3g_dispatch_status_workflow.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/073_phase3g_dispatch_status_workflow.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/074_phase3h_purchase_request_status_workflow.sql" ]]; then
  HAS_074_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='074_phase3h_purchase_request_status_workflow';" 2>/dev/null || echo 0)"
  if [[ "$HAS_074_MARK" -eq 0 ]]; then
    echo "Applying migration 074_phase3h_purchase_request_status_workflow.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/074_phase3h_purchase_request_status_workflow.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/075_phase3i_sales_order_status_workflow.sql" ]]; then
  HAS_075_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='075_phase3i_sales_order_status_workflow';" 2>/dev/null || echo 0)"
  if [[ "$HAS_075_MARK" -eq 0 ]]; then
    echo "Applying migration 075_phase3i_sales_order_status_workflow.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/075_phase3i_sales_order_status_workflow.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/076_phase1u_wda_licence_status_workflow.sql" ]]; then
  HAS_076_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='076_phase1u_wda_licence_status_workflow';" 2>/dev/null || echo 0)"
  if [[ "$HAS_076_MARK" -eq 0 ]]; then
    echo "Applying migration 076_phase1u_wda_licence_status_workflow.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/076_phase1u_wda_licence_status_workflow.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/077_phase3j_equipment_status_workflow.sql" ]]; then
  HAS_077_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='077_phase3j_equipment_status_workflow';" 2>/dev/null || echo 0)"
  if [[ "$HAS_077_MARK" -eq 0 ]]; then
    echo "Applying migration 077_phase3j_equipment_status_workflow.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/077_phase3j_equipment_status_workflow.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/078_phase1v_storage_profile_status_workflow.sql" ]]; then
  HAS_078_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='078_phase1v_storage_profile_status_workflow';" 2>/dev/null || echo 0)"
  if [[ "$HAS_078_MARK" -eq 0 ]]; then
    echo "Applying migration 078_phase1v_storage_profile_status_workflow.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/078_phase1v_storage_profile_status_workflow.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/079_phase2aa_training_status_workflow.sql" ]]; then
  HAS_079_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='079_phase2aa_training_status_workflow';" 2>/dev/null || echo 0)"
  if [[ "$HAS_079_MARK" -eq 0 ]]; then
    echo "Applying migration 079_phase2aa_training_status_workflow.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/079_phase2aa_training_status_workflow.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/080_phase3k_cold_chain_import_status_workflow.sql" ]]; then
  HAS_080_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='080_phase3k_cold_chain_import_status_workflow';" 2>/dev/null || echo 0)"
  if [[ "$HAS_080_MARK" -eq 0 ]]; then
    echo "Applying migration 080_phase3k_cold_chain_import_status_workflow.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/080_phase3k_cold_chain_import_status_workflow.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/081_phase4e_gdp_gap_analysis_status_workflow.sql" ]]; then
  HAS_081_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='081_phase4e_gdp_gap_analysis_status_workflow';" 2>/dev/null || echo 0)"
  if [[ "$HAS_081_MARK" -eq 0 ]]; then
    echo "Applying migration 081_phase4e_gdp_gap_analysis_status_workflow.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/081_phase4e_gdp_gap_analysis_status_workflow.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/082_phase3l_credit_note_status_workflow.sql" ]]; then
  HAS_082_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='082_phase3l_credit_note_status_workflow';" 2>/dev/null || echo 0)"
  if [[ "$HAS_082_MARK" -eq 0 ]]; then
    echo "Applying migration 082_phase3l_credit_note_status_workflow.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/082_phase3l_credit_note_status_workflow.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/083_phase3m_customer_invoice_status_workflow.sql" ]]; then
  HAS_083_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='083_phase3m_customer_invoice_status_workflow';" 2>/dev/null || echo 0)"
  if [[ "$HAS_083_MARK" -eq 0 ]]; then
    echo "Applying migration 083_phase3m_customer_invoice_status_workflow.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/083_phase3m_customer_invoice_status_workflow.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/084_phase3n_supplier_invoice_status_workflow.sql" ]]; then
  HAS_084_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='084_phase3n_supplier_invoice_status_workflow';" 2>/dev/null || echo 0)"
  if [[ "$HAS_084_MARK" -eq 0 ]]; then
    echo "Applying migration 084_phase3n_supplier_invoice_status_workflow.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/084_phase3n_supplier_invoice_status_workflow.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/085_phase1w_workflow_task_status_workflow.sql" ]]; then
  HAS_085_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='085_phase1w_workflow_task_status_workflow';" 2>/dev/null || echo 0)"
  if [[ "$HAS_085_MARK" -eq 0 ]]; then
    echo "Applying migration 085_phase1w_workflow_task_status_workflow.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/085_phase1w_workflow_task_status_workflow.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/086_phase3o_stock_batch_status_workflow.sql" ]]; then
  HAS_086_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='086_phase3o_stock_batch_status_workflow';" 2>/dev/null || echo 0)"
  if [[ "$HAS_086_MARK" -eq 0 ]]; then
    echo "Applying migration 086_phase3o_stock_batch_status_workflow.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/086_phase3o_stock_batch_status_workflow.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/087_phase4f_production_release_status_workflow.sql" ]]; then
  HAS_087_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='087_phase4f_production_release_status_workflow';" 2>/dev/null || echo 0)"
  if [[ "$HAS_087_MARK" -eq 0 ]]; then
    echo "Applying migration 087_phase4f_production_release_status_workflow.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/087_phase4f_production_release_status_workflow.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/088_phase3p_purchase_order_status_workflow.sql" ]]; then
  HAS_088_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='088_phase3p_purchase_order_status_workflow';" 2>/dev/null || echo 0)"
  if [[ "$HAS_088_MARK" -eq 0 ]]; then
    echo "Applying migration 088_phase3p_purchase_order_status_workflow.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/088_phase3p_purchase_order_status_workflow.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/089_phase3q_contract_status_workflow.sql" ]]; then
  HAS_089_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='089_phase3q_contract_status_workflow';" 2>/dev/null || echo 0)"
  if [[ "$HAS_089_MARK" -eq 0 ]]; then
    echo "Applying migration 089_phase3q_contract_status_workflow.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/089_phase3q_contract_status_workflow.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/090_phase3r_delivery_status_workflow.sql" ]]; then
  HAS_090_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='090_phase3r_delivery_status_workflow';" 2>/dev/null || echo 0)"
  if [[ "$HAS_090_MARK" -eq 0 ]]; then
    echo "Applying migration 090_phase3r_delivery_status_workflow.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/090_phase3r_delivery_status_workflow.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/091_phase3s_contractor_invoice_status_workflow.sql" ]]; then
  HAS_091_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='091_phase3s_contractor_invoice_status_workflow';" 2>/dev/null || echo 0)"
  if [[ "$HAS_091_MARK" -eq 0 ]]; then
    echo "Applying migration 091_phase3s_contractor_invoice_status_workflow.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/091_phase3s_contractor_invoice_status_workflow.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/092_phase1x_qualification_status_workflow.sql" ]]; then
  HAS_092_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='092_phase1x_qualification_status_workflow';" 2>/dev/null || echo 0)"
  if [[ "$HAS_092_MARK" -eq 0 ]]; then
    echo "Applying migration 092_phase1x_qualification_status_workflow.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/092_phase1x_qualification_status_workflow.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/093_phase1y_site_profile_status_workflow.sql" ]]; then
  HAS_093_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='093_phase1y_site_profile_status_workflow';" 2>/dev/null || echo 0)"
  if [[ "$HAS_093_MARK" -eq 0 ]]; then
    echo "Applying migration 093_phase1y_site_profile_status_workflow.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/093_phase1y_site_profile_status_workflow.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/094_phase3t_nonsaleable_stock_status_site.sql" ]]; then
  HAS_094_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='094_phase3t_nonsaleable_stock_status_site';" 2>/dev/null || echo 0)"
  if [[ "$HAS_094_MARK" -eq 0 ]]; then
    echo "Applying migration 094_phase3t_nonsaleable_stock_status_site.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/094_phase3t_nonsaleable_stock_status_site.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/095_phase3u_temperature_excursion_site_fk.sql" ]]; then
  HAS_095_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='095_phase3u_temperature_excursion_site_fk';" 2>/dev/null || echo 0)"
  if [[ "$HAS_095_MARK" -eq 0 ]]; then
    echo "Applying migration 095_phase3u_temperature_excursion_site_fk.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/095_phase3u_temperature_excursion_site_fk.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/096_phase3v_temperature_review_site_fk.sql" ]]; then
  HAS_096_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='096_phase3v_temperature_review_site_fk';" 2>/dev/null || echo 0)"
  if [[ "$HAS_096_MARK" -eq 0 ]]; then
    echo "Applying migration 096_phase3v_temperature_review_site_fk.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/096_phase3v_temperature_review_site_fk.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/097_phase1z_external_certificate_status_workflow.sql" ]]; then
  HAS_097_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='097_phase1z_external_certificate_status_workflow';" 2>/dev/null || echo 0)"
  if [[ "$HAS_097_MARK" -eq 0 ]]; then
    echo "Applying migration 097_phase1z_external_certificate_status_workflow.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/097_phase1z_external_certificate_status_workflow.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/098_phase1aa_evidence_status_workflow.sql" ]]; then
  HAS_098_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='098_phase1aa_evidence_status_workflow';" 2>/dev/null || echo 0)"
  if [[ "$HAS_098_MARK" -eq 0 ]]; then
    echo "Applying migration 098_phase1aa_evidence_status_workflow.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/098_phase1aa_evidence_status_workflow.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/099_phase1ab_product_status_workflow.sql" ]]; then
  HAS_099_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='099_phase1ab_product_status_workflow';" 2>/dev/null || echo 0)"
  if [[ "$HAS_099_MARK" -eq 0 ]]; then
    echo "Applying migration 099_phase1ab_product_status_workflow.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/099_phase1ab_product_status_workflow.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/100_phase3w_consignment_document_status_workflow.sql" ]]; then
  HAS_100_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='100_phase3w_consignment_document_status_workflow';" 2>/dev/null || echo 0)"
  if [[ "$HAS_100_MARK" -eq 0 ]]; then
    echo "Applying migration 100_phase3w_consignment_document_status_workflow.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/100_phase3w_consignment_document_status_workflow.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/101_phase1ac_company_profile_status_workflow.sql" ]]; then
  HAS_101_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='101_phase1ac_company_profile_status_workflow';" 2>/dev/null || echo 0)"
  if [[ "$HAS_101_MARK" -eq 0 ]]; then
    echo "Applying migration 101_phase1ac_company_profile_status_workflow.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/101_phase1ac_company_profile_status_workflow.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/102_phase3x_stock_transfer_status_changed_at.sql" ]]; then
  HAS_102_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='102_phase3x_stock_transfer_status_changed_at';" 2>/dev/null || echo 0)"
  if [[ "$HAS_102_MARK" -eq 0 ]]; then
    echo "Applying migration 102_phase3x_stock_transfer_status_changed_at.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/102_phase3x_stock_transfer_status_changed_at.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/103_phase3y_equipment_site_sync.sql" ]]; then
  HAS_103_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='103_phase3y_equipment_site_sync';" 2>/dev/null || echo 0)"
  if [[ "$HAS_103_MARK" -eq 0 ]]; then
    echo "Applying migration 103_phase3y_equipment_site_sync.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/103_phase3y_equipment_site_sync.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/104_phase3z_mhra_inspection_site_sync.sql" ]]; then
  HAS_104_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='104_phase3z_mhra_inspection_site_sync';" 2>/dev/null || echo 0)"
  if [[ "$HAS_104_MARK" -eq 0 ]]; then
    echo "Applying migration 104_phase3z_mhra_inspection_site_sync.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/104_phase3z_mhra_inspection_site_sync.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/105_phase0h_customer_soft_void.sql" ]]; then
  HAS_105_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='105_phase0h_customer_soft_void';" 2>/dev/null || echo 0)"
  if [[ "$HAS_105_MARK" -eq 0 ]]; then
    echo "Applying migration 105_phase0h_customer_soft_void.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/105_phase0h_customer_soft_void.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/106_phase0i_supplier_category_soft_void.sql" ]]; then
  HAS_106_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='106_phase0i_supplier_category_soft_void';" 2>/dev/null || echo 0)"
  if [[ "$HAS_106_MARK" -eq 0 ]]; then
    echo "Applying migration 106_phase0i_supplier_category_soft_void.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/106_phase0i_supplier_category_soft_void.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/107_phase3aa_temperature_log_soft_void.sql" ]]; then
  HAS_107_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='107_phase3aa_temperature_log_soft_void';" 2>/dev/null || echo 0)"
  if [[ "$HAS_107_MARK" -eq 0 ]]; then
    echo "Applying migration 107_phase3aa_temperature_log_soft_void.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/107_phase3aa_temperature_log_soft_void.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/108_phase3ab_accounting_integration_status_workflow.sql" ]]; then
  HAS_108_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='108_phase3ab_accounting_integration_status_workflow';" 2>/dev/null || echo 0)"
  if [[ "$HAS_108_MARK" -eq 0 ]]; then
    echo "Applying migration 108_phase3ab_accounting_integration_status_workflow.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/108_phase3ab_accounting_integration_status_workflow.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/109_phase3ac_asset_purchase_status_workflow.sql" ]]; then
  HAS_109_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='109_phase3ac_asset_purchase_status_workflow';" 2>/dev/null || echo 0)"
  if [[ "$HAS_109_MARK" -eq 0 ]]; then
    echo "Applying migration 109_phase3ac_asset_purchase_status_workflow.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/109_phase3ac_asset_purchase_status_workflow.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/110_phase1ad_site_contractor_assignment_status_workflow.sql" ]]; then
  HAS_110_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='110_phase1ad_site_contractor_assignment_status_workflow';" 2>/dev/null || echo 0)"
  if [[ "$HAS_110_MARK" -eq 0 ]]; then
    echo "Applying migration 110_phase1ad_site_contractor_assignment_status_workflow.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/110_phase1ad_site_contractor_assignment_status_workflow.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/111_phase0j_party_category_status_workflow.sql" ]]; then
  HAS_111_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='111_phase0j_party_category_status_workflow';" 2>/dev/null || echo 0)"
  if [[ "$HAS_111_MARK" -eq 0 ]]; then
    echo "Applying migration 111_phase0j_party_category_status_workflow.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/111_phase0j_party_category_status_workflow.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/112_phase2ab_training_requirement_status_workflow.sql" ]]; then
  HAS_112_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='112_phase2ab_training_requirement_status_workflow';" 2>/dev/null || echo 0)"
  if [[ "$HAS_112_MARK" -eq 0 ]]; then
    echo "Applying migration 112_phase2ab_training_requirement_status_workflow.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/112_phase2ab_training_requirement_status_workflow.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/113_phase1ae_party_contact_status_changed_at.sql" ]]; then
  HAS_113_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='113_phase1ae_party_contact_status_changed_at';" 2>/dev/null || echo 0)"
  if [[ "$HAS_113_MARK" -eq 0 ]]; then
    echo "Applying migration 113_phase1ae_party_contact_status_changed_at.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/113_phase1ae_party_contact_status_changed_at.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/114_phase1af_user_status_workflow.sql" ]]; then
  HAS_114_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='114_phase1af_user_status_workflow';" 2>/dev/null || echo 0)"
  if [[ "$HAS_114_MARK" -eq 0 ]]; then
    echo "Applying migration 114_phase1af_user_status_workflow.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/114_phase1af_user_status_workflow.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/115_phase1ag_user_site_assignment_status_workflow.sql" ]]; then
  HAS_115_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='115_phase1ag_user_site_assignment_status_workflow';" 2>/dev/null || echo 0)"
  if [[ "$HAS_115_MARK" -eq 0 ]]; then
    echo "Applying migration 115_phase1ag_user_site_assignment_status_workflow.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/115_phase1ag_user_site_assignment_status_workflow.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/116_phase1ah_supplier_status_workflow.sql" ]]; then
  HAS_116_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='116_phase1ah_supplier_status_workflow';" 2>/dev/null || echo 0)"
  if [[ "$HAS_116_MARK" -eq 0 ]]; then
    echo "Applying migration 116_phase1ah_supplier_status_workflow.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/116_phase1ah_supplier_status_workflow.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/117_phase3ad_account_reopening_status_workflow.sql" ]]; then
  HAS_117_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='117_phase3ad_account_reopening_status_workflow';" 2>/dev/null || echo 0)"
  if [[ "$HAS_117_MARK" -eq 0 ]]; then
    echo "Applying migration 117_phase3ad_account_reopening_status_workflow.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/117_phase3ad_account_reopening_status_workflow.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/118_phase3ae_account_statement_status_workflow.sql" ]]; then
  HAS_118_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='118_phase3ae_account_statement_status_workflow';" 2>/dev/null || echo 0)"
  if [[ "$HAS_118_MARK" -eq 0 ]]; then
    echo "Applying migration 118_phase3ae_account_statement_status_workflow.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/118_phase3ae_account_statement_status_workflow.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/119_phase3af_email_template_status_workflow.sql" ]]; then
  HAS_119_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='119_phase3af_email_template_status_workflow';" 2>/dev/null || echo 0)"
  if [[ "$HAS_119_MARK" -eq 0 ]]; then
    echo "Applying migration 119_phase3af_email_template_status_workflow.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/119_phase3af_email_template_status_workflow.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/120_phase3ag_data_import_status_workflow.sql" ]]; then
  HAS_120_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='120_phase3ag_data_import_status_workflow';" 2>/dev/null || echo 0)"
  if [[ "$HAS_120_MARK" -eq 0 ]]; then
    echo "Applying migration 120_phase3ag_data_import_status_workflow.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/120_phase3ag_data_import_status_workflow.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/121_phase3ah_secure_credential_status_workflow.sql" ]]; then
  HAS_121_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='121_phase3ah_secure_credential_status_workflow';" 2>/dev/null || echo 0)"
  if [[ "$HAS_121_MARK" -eq 0 ]]; then
    echo "Applying migration 121_phase3ah_secure_credential_status_workflow.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/121_phase3ah_secure_credential_status_workflow.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/122_phase1ai_supplier_licence_status_workflow.sql" ]]; then
  HAS_122_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='122_phase1ai_supplier_licence_status_workflow';" 2>/dev/null || echo 0)"
  if [[ "$HAS_122_MARK" -eq 0 ]]; then
    echo "Applying migration 122_phase1ai_supplier_licence_status_workflow.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/122_phase1ai_supplier_licence_status_workflow.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/123_phase3ai_outbound_communication_status_workflow.sql" ]]; then
  HAS_123_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='123_phase3ai_outbound_communication_status_workflow';" 2>/dev/null || echo 0)"
  if [[ "$HAS_123_MARK" -eq 0 ]]; then
    echo "Applying migration 123_phase3ai_outbound_communication_status_workflow.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/123_phase3ai_outbound_communication_status_workflow.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/124_phase1aj_customer_status_workflow.sql" ]]; then
  HAS_124_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='124_phase1aj_customer_status_workflow';" 2>/dev/null || echo 0)"
  if [[ "$HAS_124_MARK" -eq 0 ]]; then
    echo "Applying migration 124_phase1aj_customer_status_workflow.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/124_phase1aj_customer_status_workflow.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/125_phase1ak_electronic_signature_status_workflow.sql" ]]; then
  HAS_125_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='125_phase1ak_electronic_signature_status_workflow';" 2>/dev/null || echo 0)"
  if [[ "$HAS_125_MARK" -eq 0 ]]; then
    echo "Applying migration 125_phase1ak_electronic_signature_status_workflow.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/125_phase1ak_electronic_signature_status_workflow.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/126_phase0k_supplier_category_status_workflow.sql" ]]; then
  HAS_126_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='126_phase0k_supplier_category_status_workflow';" 2>/dev/null || echo 0)"
  if [[ "$HAS_126_MARK" -eq 0 ]]; then
    echo "Applying migration 126_phase0k_supplier_category_status_workflow.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/126_phase0k_supplier_category_status_workflow.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/127_phase3aj_email_reminder_status_workflow.sql" ]]; then
  HAS_127_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='127_phase3aj_email_reminder_status_workflow';" 2>/dev/null || echo 0)"
  if [[ "$HAS_127_MARK" -eq 0 ]]; then
    echo "Applying migration 127_phase3aj_email_reminder_status_workflow.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/127_phase3aj_email_reminder_status_workflow.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/128_phase3ak_export_history_status_workflow.sql" ]]; then
  HAS_128_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='128_phase3ak_export_history_status_workflow';" 2>/dev/null || echo 0)"
  if [[ "$HAS_128_MARK" -eq 0 ]]; then
    echo "Applying migration 128_phase3ak_export_history_status_workflow.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/128_phase3ak_export_history_status_workflow.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/129_phase3al_scheduled_job_status_workflow.sql" ]]; then
  HAS_129_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='129_phase3al_scheduled_job_status_workflow';" 2>/dev/null || echo 0)"
  if [[ "$HAS_129_MARK" -eq 0 ]]; then
    echo "Applying migration 129_phase3al_scheduled_job_status_workflow.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/129_phase3al_scheduled_job_status_workflow.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/130_phase1al_transport_provider_status_workflow.sql" ]]; then
  HAS_130_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='130_phase1al_transport_provider_status_workflow';" 2>/dev/null || echo 0)"
  if [[ "$HAS_130_MARK" -eq 0 ]]; then
    echo "Applying migration 130_phase1al_transport_provider_status_workflow.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/130_phase1al_transport_provider_status_workflow.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/131_phase2ac_sop_signoff_status_workflow.sql" ]]; then
  HAS_131_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='131_phase2ac_sop_signoff_status_workflow';" 2>/dev/null || echo 0)"
  if [[ "$HAS_131_MARK" -eq 0 ]]; then
    echo "Applying migration 131_phase2ac_sop_signoff_status_workflow.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/131_phase2ac_sop_signoff_status_workflow.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/132_phase4g_validation_pack_status_changed_at.sql" ]]; then
  HAS_132_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='132_phase4g_validation_pack_status_changed_at';" 2>/dev/null || echo 0)"
  if [[ "$HAS_132_MARK" -eq 0 ]]; then
    echo "Applying migration 132_phase4g_validation_pack_status_changed_at.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/132_phase4g_validation_pack_status_changed_at.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/133_phase2ad_training_role_site_rule_status_workflow.sql" ]]; then
  HAS_133_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='133_phase2ad_training_role_site_rule_status_workflow';" 2>/dev/null || echo 0)"
  if [[ "$HAS_133_MARK" -eq 0 ]]; then
    echo "Applying migration 133_phase2ad_training_role_site_rule_status_workflow.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/133_phase2ad_training_role_site_rule_status_workflow.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/134_phase4h_inspection_pack_status_changed_at.sql" ]]; then
  HAS_134_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='134_phase4h_inspection_pack_status_changed_at';" 2>/dev/null || echo 0)"
  if [[ "$HAS_134_MARK" -eq 0 ]]; then
    echo "Applying migration 134_phase4h_inspection_pack_status_changed_at.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/134_phase4h_inspection_pack_status_changed_at.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/135_phase1am_party_contact_status_workflow.sql" ]]; then
  HAS_135_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='135_phase1am_party_contact_status_workflow';" 2>/dev/null || echo 0)"
  if [[ "$HAS_135_MARK" -eq 0 ]]; then
    echo "Applying migration 135_phase1am_party_contact_status_workflow.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/135_phase1am_party_contact_status_workflow.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/136_phase1an_communication_log_status_workflow.sql" ]]; then
  HAS_136_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='136_phase1an_communication_log_status_workflow';" 2>/dev/null || echo 0)"
  if [[ "$HAS_136_MARK" -eq 0 ]]; then
    echo "Applying migration 136_phase1an_communication_log_status_workflow.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/136_phase1an_communication_log_status_workflow.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/137_phase3am_accounts_communication_log_status_workflow.sql" ]]; then
  HAS_137_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='137_phase3am_accounts_communication_log_status_workflow';" 2>/dev/null || echo 0)"
  if [[ "$HAS_137_MARK" -eq 0 ]]; then
    echo "Applying migration 137_phase3am_accounts_communication_log_status_workflow.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/137_phase3am_accounts_communication_log_status_workflow.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/138_phase4i_ai_report_draft_status_workflow.sql" ]]; then
  HAS_138_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='138_phase4i_ai_report_draft_status_workflow';" 2>/dev/null || echo 0)"
  if [[ "$HAS_138_MARK" -eq 0 ]]; then
    echo "Applying migration 138_phase4i_ai_report_draft_status_workflow.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/138_phase4i_ai_report_draft_status_workflow.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/139_phase3an_email_smtp_settings_status_workflow.sql" ]]; then
  HAS_139_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='139_phase3an_email_smtp_settings_status_workflow';" 2>/dev/null || echo 0)"
  if [[ "$HAS_139_MARK" -eq 0 ]]; then
    echo "Applying migration 139_phase3an_email_smtp_settings_status_workflow.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/139_phase3an_email_smtp_settings_status_workflow.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/140_phase3ao_backup_register_status_workflow.sql" ]]; then
  HAS_140_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='140_phase3ao_backup_register_status_workflow';" 2>/dev/null || echo 0)"
  if [[ "$HAS_140_MARK" -eq 0 ]]; then
    echo "Applying migration 140_phase3ao_backup_register_status_workflow.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/140_phase3ao_backup_register_status_workflow.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/141_phase3ap_developer_access_status_workflow.sql" ]]; then
  HAS_141_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='141_phase3ap_developer_access_status_workflow';" 2>/dev/null || echo 0)"
  if [[ "$HAS_141_MARK" -eq 0 ]]; then
    echo "Applying migration 141_phase3ap_developer_access_status_workflow.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/141_phase3ap_developer_access_status_workflow.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/142_phase1ao_tax_category_status_workflow.sql" ]]; then
  HAS_142_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='142_phase1ao_tax_category_status_workflow';" 2>/dev/null || echo 0)"
  if [[ "$HAS_142_MARK" -eq 0 ]]; then
    echo "Applying migration 142_phase1ao_tax_category_status_workflow.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/142_phase1ao_tax_category_status_workflow.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/143_phase1ap_qualification_checklist_status_workflow.sql" ]]; then
  HAS_143_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='143_phase1ap_qualification_checklist_status_workflow';" 2>/dev/null || echo 0)"
  if [[ "$HAS_143_MARK" -eq 0 ]]; then
    echo "Applying migration 143_phase1ap_qualification_checklist_status_workflow.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/143_phase1ap_qualification_checklist_status_workflow.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/144_phase3aq_premises_checks_site_sync.sql" ]]; then
  HAS_144_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='144_phase3aq_premises_checks_site_sync';" 2>/dev/null || echo 0)"
  if [[ "$HAS_144_MARK" -eq 0 ]]; then
    echo "Applying migration 144_phase3aq_premises_checks_site_sync.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/144_phase3aq_premises_checks_site_sync.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/145_phase3ar_legacy_invoice_status_workflow.sql" ]]; then
  HAS_145_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='145_phase3ar_legacy_invoice_status_workflow';" 2>/dev/null || echo 0)"
  if [[ "$HAS_145_MARK" -eq 0 ]]; then
    echo "Applying migration 145_phase3ar_legacy_invoice_status_workflow.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/145_phase3ar_legacy_invoice_status_workflow.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/146_phase1aq_emergency_contact_site_sync.sql" ]]; then
  HAS_146_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='146_phase1aq_emergency_contact_site_sync';" 2>/dev/null || echo 0)"
  if [[ "$HAS_146_MARK" -eq 0 ]]; then
    echo "Applying migration 146_phase1aq_emergency_contact_site_sync.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/146_phase1aq_emergency_contact_site_sync.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/147_phase2ae_training_matrix_site_sync.sql" ]]; then
  HAS_147_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='147_phase2ae_training_matrix_site_sync';" 2>/dev/null || echo 0)"
  if [[ "$HAS_147_MARK" -eq 0 ]]; then
    echo "Applying migration 147_phase2ae_training_matrix_site_sync.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/147_phase2ae_training_matrix_site_sync.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/148_phase1ar_site_contractor_freetext_clear.sql" ]]; then
  HAS_148_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='148_phase1ar_site_contractor_freetext_clear';" 2>/dev/null || echo 0)"
  if [[ "$HAS_148_MARK" -eq 0 ]]; then
    echo "Applying migration 148_phase1ar_site_contractor_freetext_clear.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/148_phase1ar_site_contractor_freetext_clear.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/149_phase4j_gap_item_status_changed_at.sql" ]]; then
  HAS_149_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='149_phase4j_gap_item_status_changed_at';" 2>/dev/null || echo 0)"
  if [[ "$HAS_149_MARK" -eq 0 ]]; then
    echo "Applying migration 149_phase4j_gap_item_status_changed_at.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/149_phase4j_gap_item_status_changed_at.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/150_phase1as_drop_site_pest_fire_freetext.sql" ]]; then
  HAS_150_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='150_phase1as_drop_site_pest_fire_freetext';" 2>/dev/null || echo 0)"
  if [[ "$HAS_150_MARK" -eq 0 ]]; then
    echo "Applying migration 150_phase1as_drop_site_pest_fire_freetext.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/150_phase1as_drop_site_pest_fire_freetext.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/151_phase3as_search_index_site_id.sql" ]]; then
  HAS_151_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='151_phase3as_search_index_site_id';" 2>/dev/null || echo 0)"
  if [[ "$HAS_151_MARK" -eq 0 ]]; then
    echo "Applying migration 151_phase3as_search_index_site_id.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/151_phase3as_search_index_site_id.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/152_phase3at_notification_soft_dismiss.sql" ]]; then
  HAS_152_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='152_phase3at_notification_soft_dismiss';" 2>/dev/null || echo 0)"
  if [[ "$HAS_152_MARK" -eq 0 ]]; then
    echo "Applying migration 152_phase3at_notification_soft_dismiss.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/152_phase3at_notification_soft_dismiss.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/153_phase4k_system_health_gdp_checks.sql" ]]; then
  HAS_153_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='153_phase4k_system_health_gdp_checks';" 2>/dev/null || echo 0)"
  if [[ "$HAS_153_MARK" -eq 0 ]]; then
    echo "Applying migration 153_phase4k_system_health_gdp_checks.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/153_phase4k_system_health_gdp_checks.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/154_phase4l_ai_assistant_thread_soft_void.sql" ]]; then
  HAS_154_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='154_phase4l_ai_assistant_thread_soft_void';" 2>/dev/null || echo 0)"
  if [[ "$HAS_154_MARK" -eq 0 ]]; then
    echo "Applying migration 154_phase4l_ai_assistant_thread_soft_void.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/154_phase4l_ai_assistant_thread_soft_void.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/155_phase3au_recall_finder_run_soft_void.sql" ]]; then
  HAS_155_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='155_phase3au_recall_finder_run_soft_void';" 2>/dev/null || echo 0)"
  if [[ "$HAS_155_MARK" -eq 0 ]]; then
    echo "Applying migration 155_phase3au_recall_finder_run_soft_void.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/155_phase3au_recall_finder_run_soft_void.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/156_phase4m_system_health_sop_site_rule.sql" ]]; then
  HAS_156_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='156_phase4m_system_health_sop_site_rule';" 2>/dev/null || echo 0)"
  if [[ "$HAS_156_MARK" -eq 0 ]]; then
    echo "Applying migration 156_phase4m_system_health_sop_site_rule.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/156_phase4m_system_health_sop_site_rule.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/157_phase3av_goods_receiving_site_id.sql" ]]; then
  HAS_157_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='157_phase3av_goods_receiving_site_id';" 2>/dev/null || echo 0)"
  if [[ "$HAS_157_MARK" -eq 0 ]]; then
    echo "Applying migration 157_phase3av_goods_receiving_site_id.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/157_phase3av_goods_receiving_site_id.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/158_phase3aw_dispatch_site_id.sql" ]]; then
  HAS_158_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='158_phase3aw_dispatch_site_id';" 2>/dev/null || echo 0)"
  if [[ "$HAS_158_MARK" -eq 0 ]]; then
    echo "Applying migration 158_phase3aw_dispatch_site_id.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/158_phase3aw_dispatch_site_id.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/159_phase4n_system_health_transfer_site_fks.sql" ]]; then
  HAS_159_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='159_phase4n_system_health_transfer_site_fks';" 2>/dev/null || echo 0)"
  if [[ "$HAS_159_MARK" -eq 0 ]]; then
    echo "Applying migration 159_phase4n_system_health_transfer_site_fks.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/159_phase4n_system_health_transfer_site_fks.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/160_phase3ax_qr_scan_log_soft_void.sql" ]]; then
  HAS_160_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='160_phase3ax_qr_scan_log_soft_void';" 2>/dev/null || echo 0)"
  if [[ "$HAS_160_MARK" -eq 0 ]]; then
    echo "Applying migration 160_phase3ax_qr_scan_log_soft_void.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/160_phase3ax_qr_scan_log_soft_void.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/161_phase3bc_drop_site_varchar_batch1.sql" ]]; then
  HAS_161_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='161_phase3bc_drop_site_varchar_batch1';" 2>/dev/null || echo 0)"
  if [[ "$HAS_161_MARK" -eq 0 ]]; then
    NULL161="$(mysql --socket="$SOCKET" -uroot -N -e "
      SELECT COALESCE((SELECT COUNT(*) FROM stock_batches WHERE site_id IS NULL),0)
           + COALESCE((SELECT COUNT(*) FROM temperature_excursions WHERE site_id IS NULL),0)
           + COALESCE((SELECT COUNT(*) FROM temperature_reviews WHERE site_id IS NULL),0)
           + COALESCE((SELECT COUNT(*) FROM non_saleable_stock WHERE site_id IS NULL),0)
           + COALESCE((SELECT COUNT(*) FROM premises_checks WHERE site_id IS NULL),0);" 2>/dev/null || echo 1)"
    if [[ "$NULL161" -eq 0 ]]; then
      echo "Applying migration 161_phase3bc_drop_site_varchar_batch1.sql..."
      mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/161_phase3bc_drop_site_varchar_batch1.sql" 2>/dev/null || true
    else
      echo "SKIP 161: $NULL161 row(s) with NULL site_id in batch-1 tables — backfill before DROP."
    fi
  else
    mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/161_phase3bc_drop_site_varchar_batch1.sql" 2>/dev/null || true
  fi
fi
if [[ -f "$ROOT/migrations/162_phase3bd_drop_site_varchar_batch2.sql" ]]; then
  HAS_162_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='162_phase3bd_drop_site_varchar_batch2';" 2>/dev/null || echo 0)"
  if [[ "$HAS_162_MARK" -eq 0 ]]; then
    NULL162="$(mysql --socket="$SOCKET" -uroot -N -e "
      SELECT COALESCE((SELECT COUNT(*) FROM training_matrix WHERE site_id IS NULL),0)
           + COALESCE((SELECT COUNT(*) FROM emergency_contacts WHERE site_id IS NULL),0)
           + COALESCE((SELECT COUNT(*) FROM mhra_inspections WHERE site_id IS NULL),0)
           + COALESCE((SELECT COUNT(*) FROM equipment_assets WHERE site_id IS NULL),0);" 2>/dev/null || echo 1)"
    if [[ "$NULL162" -eq 0 ]]; then
      echo "Applying migration 162_phase3bd_drop_site_varchar_batch2.sql..."
      mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/162_phase3bd_drop_site_varchar_batch2.sql" 2>/dev/null || true
    else
      echo "SKIP 162: $NULL162 row(s) with NULL site_id in batch-2 tables — backfill before DROP."
    fi
  else
    mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/162_phase3bd_drop_site_varchar_batch2.sql" 2>/dev/null || true
  fi
fi
if [[ -f "$ROOT/migrations/163_phase3be_drop_stock_transfer_site_varchars.sql" ]]; then
  HAS_163_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='163_phase3be_drop_stock_transfer_site_varchars';" 2>/dev/null || echo 0)"
  if [[ "$HAS_163_MARK" -eq 0 ]]; then
    NULL163="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM stock_transfers WHERE from_site_id IS NULL OR to_site_id IS NULL;" 2>/dev/null || echo 1)"
    if [[ "$NULL163" -eq 0 ]]; then
      echo "Applying migration 163_phase3be_drop_stock_transfer_site_varchars.sql..."
      mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/163_phase3be_drop_stock_transfer_site_varchars.sql" 2>/dev/null || true
    else
      echo "SKIP 163: $NULL163 row(s) with NULL from_site_id/to_site_id — backfill before DROP."
    fi
  else
    mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/163_phase3be_drop_stock_transfer_site_varchars.sql" 2>/dev/null || true
  fi
fi
if [[ -f "$ROOT/migrations/164_phase3ay_contractors_soft_void.sql" ]]; then
  HAS_164_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='164_phase3ay_contractors_soft_void';" 2>/dev/null || echo 0)"
  if [[ "$HAS_164_MARK" -eq 0 ]]; then
    echo "Applying migration 164_phase3ay_contractors_soft_void.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/164_phase3ay_contractors_soft_void.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/165_phase3az_calibration_certificates_soft_void.sql" ]]; then
  HAS_165_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='165_phase3az_calibration_certificates_soft_void';" 2>/dev/null || echo 0)"
  if [[ "$HAS_165_MARK" -eq 0 ]]; then
    echo "Applying migration 165_phase3az_calibration_certificates_soft_void.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/165_phase3az_calibration_certificates_soft_void.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/166_phase3ba_emergency_contacts_soft_void.sql" ]]; then
  HAS_166_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='166_phase3ba_emergency_contacts_soft_void';" 2>/dev/null || echo 0)"
  if [[ "$HAS_166_MARK" -eq 0 ]]; then
    echo "Applying migration 166_phase3ba_emergency_contacts_soft_void.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/166_phase3ba_emergency_contacts_soft_void.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/167_phase3bb_training_records_void_reason.sql" ]]; then
  HAS_167_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='167_phase3bb_training_records_void_reason';" 2>/dev/null || echo 0)"
  if [[ "$HAS_167_MARK" -eq 0 ]]; then
    echo "Applying migration 167_phase3bb_training_records_void_reason.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/167_phase3bb_training_records_void_reason.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/168_phase3bf_qualifications_soft_void.sql" ]]; then
  HAS_168_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='168_phase3bf_qualifications_soft_void';" 2>/dev/null || echo 0)"
  if [[ "$HAS_168_MARK" -eq 0 ]]; then
    echo "Applying migration 168_phase3bf_qualifications_soft_void.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/168_phase3bf_qualifications_soft_void.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/169_phase3bg_customer_invoices_soft_void.sql" ]]; then
  HAS_169_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='169_phase3bg_customer_invoices_soft_void';" 2>/dev/null || echo 0)"
  if [[ "$HAS_169_MARK" -eq 0 ]]; then
    echo "Applying migration 169_phase3bg_customer_invoices_soft_void.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/169_phase3bg_customer_invoices_soft_void.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/170_phase3bh_supplier_invoices_soft_void.sql" ]]; then
  HAS_170_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='170_phase3bh_supplier_invoices_soft_void';" 2>/dev/null || echo 0)"
  if [[ "$HAS_170_MARK" -eq 0 ]]; then
    echo "Applying migration 170_phase3bh_supplier_invoices_soft_void.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/170_phase3bh_supplier_invoices_soft_void.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/171_phase3bi_communication_logs_soft_void.sql" ]]; then
  HAS_171_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='171_phase3bi_communication_logs_soft_void';" 2>/dev/null || echo 0)"
  if [[ "$HAS_171_MARK" -eq 0 ]]; then
    echo "Applying migration 171_phase3bi_communication_logs_soft_void.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/171_phase3bi_communication_logs_soft_void.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/172_phase3bj_accounts_communication_log_soft_void.sql" ]]; then
  HAS_172_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='172_phase3bj_accounts_communication_log_soft_void';" 2>/dev/null || echo 0)"
  if [[ "$HAS_172_MARK" -eq 0 ]]; then
    echo "Applying migration 172_phase3bj_accounts_communication_log_soft_void.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/172_phase3bj_accounts_communication_log_soft_void.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/173_phase3bk_contractor_invoices_soft_void.sql" ]]; then
  HAS_173_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='173_phase3bk_contractor_invoices_soft_void';" 2>/dev/null || echo 0)"
  if [[ "$HAS_173_MARK" -eq 0 ]]; then
    echo "Applying migration 173_phase3bk_contractor_invoices_soft_void.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/173_phase3bk_contractor_invoices_soft_void.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/174_phase3bl_credit_notes_soft_void.sql" ]]; then
  HAS_174_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='174_phase3bl_credit_notes_soft_void';" 2>/dev/null || echo 0)"
  if [[ "$HAS_174_MARK" -eq 0 ]]; then
    echo "Applying migration 174_phase3bl_credit_notes_soft_void.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/174_phase3bl_credit_notes_soft_void.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/175_phase3bm_outbound_communications_soft_void.sql" ]]; then
  HAS_175_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='175_phase3bm_outbound_communications_soft_void';" 2>/dev/null || echo 0)"
  if [[ "$HAS_175_MARK" -eq 0 ]]; then
    echo "Applying migration 175_phase3bm_outbound_communications_soft_void.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/175_phase3bm_outbound_communications_soft_void.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/176_phase3bn_search_index_site_id_backfill.sql" ]]; then
  HAS_176_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='176_phase3bn_search_index_site_id_backfill';" 2>/dev/null || echo 0)"
  if [[ "$HAS_176_MARK" -eq 0 ]]; then
    echo "Applying migration 176_phase3bn_search_index_site_id_backfill.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/176_phase3bn_search_index_site_id_backfill.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/177_phase3bo_forms_templates_soft_void.sql" ]]; then
  HAS_177_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='177_phase3bo_forms_templates_soft_void';" 2>/dev/null || echo 0)"
  if [[ "$HAS_177_MARK" -eq 0 ]]; then
    echo "Applying migration 177_phase3bo_forms_templates_soft_void.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/177_phase3bo_forms_templates_soft_void.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/178_phase3bp_accounts_payments_soft_void.sql" ]]; then
  HAS_178_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='178_phase3bp_accounts_payments_soft_void';" 2>/dev/null || echo 0)"
  if [[ "$HAS_178_MARK" -eq 0 ]]; then
    echo "Applying migration 178_phase3bp_accounts_payments_soft_void.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/178_phase3bp_accounts_payments_soft_void.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/179_phase3br_goods_receiving_items_soft_void.sql" ]]; then
  HAS_179_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='179_phase3br_goods_receiving_items_soft_void';" 2>/dev/null || echo 0)"
  if [[ "$HAS_179_MARK" -eq 0 ]]; then
    echo "Applying migration 179_phase3br_goods_receiving_items_soft_void.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/179_phase3br_goods_receiving_items_soft_void.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/180_phase3bs_dispatch_items_soft_void.sql" ]]; then
  HAS_180_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='180_phase3bs_dispatch_items_soft_void';" 2>/dev/null || echo 0)"
  if [[ "$HAS_180_MARK" -eq 0 ]]; then
    echo "Applying migration 180_phase3bs_dispatch_items_soft_void.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/180_phase3bs_dispatch_items_soft_void.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/181_phase3bt_sales_order_items_soft_void.sql" ]]; then
  HAS_181_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='181_phase3bt_sales_order_items_soft_void';" 2>/dev/null || echo 0)"
  if [[ "$HAS_181_MARK" -eq 0 ]]; then
    echo "Applying migration 181_phase3bt_sales_order_items_soft_void.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/181_phase3bt_sales_order_items_soft_void.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/182_phase3bu_purchase_request_items_soft_void.sql" ]]; then
  HAS_182_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='182_phase3bu_purchase_request_items_soft_void';" 2>/dev/null || echo 0)"
  if [[ "$HAS_182_MARK" -eq 0 ]]; then
    echo "Applying migration 182_phase3bu_purchase_request_items_soft_void.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/182_phase3bu_purchase_request_items_soft_void.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/183_phase3bv_purchase_order_items_soft_void.sql" ]]; then
  HAS_183_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='183_phase3bv_purchase_order_items_soft_void';" 2>/dev/null || echo 0)"
  if [[ "$HAS_183_MARK" -eq 0 ]]; then
    echo "Applying migration 183_phase3bv_purchase_order_items_soft_void.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/183_phase3bv_purchase_order_items_soft_void.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/184_phase3bw_delivery_items_soft_void.sql" ]]; then
  HAS_184_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='184_phase3bw_delivery_items_soft_void';" 2>/dev/null || echo 0)"
  if [[ "$HAS_184_MARK" -eq 0 ]]; then
    echo "Applying migration 184_phase3bw_delivery_items_soft_void.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/184_phase3bw_delivery_items_soft_void.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/185_phase3bx_invoice_items_soft_void.sql" ]]; then
  HAS_185_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='185_phase3bx_invoice_items_soft_void';" 2>/dev/null || echo 0)"
  if [[ "$HAS_185_MARK" -eq 0 ]]; then
    echo "Applying migration 185_phase3bx_invoice_items_soft_void.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/185_phase3bx_invoice_items_soft_void.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/190_phase3cj_te_batches_soft_void.sql" ]]; then
  HAS_190_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='190_phase3cj_te_batches_soft_void';" 2>/dev/null || echo 0)"
  if [[ "$HAS_190_MARK" -eq 0 ]]; then
    echo "Applying migration 190_phase3cj_te_batches_soft_void.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/190_phase3cj_te_batches_soft_void.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/191_phase3ck_recall_contacts_soft_void.sql" ]]; then
  HAS_191_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='191_phase3ck_recall_contacts_soft_void';" 2>/dev/null || echo 0)"
  if [[ "$HAS_191_MARK" -eq 0 ]]; then
    echo "Applying migration 191_phase3ck_recall_contacts_soft_void.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/191_phase3ck_recall_contacts_soft_void.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/192_phase3cl_wda_licence_sites_soft_void.sql" ]]; then
  HAS_192_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='192_phase3cl_wda_licence_sites_soft_void';" 2>/dev/null || echo 0)"
  if [[ "$HAS_192_MARK" -eq 0 ]]; then
    echo "Applying migration 192_phase3cl_wda_licence_sites_soft_void.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/192_phase3cl_wda_licence_sites_soft_void.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/193_phase3cm_site_profile_activities_soft_void.sql" ]]; then
  HAS_193_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='193_phase3cm_site_profile_activities_soft_void';" 2>/dev/null || echo 0)"
  if [[ "$HAS_193_MARK" -eq 0 ]]; then
    echo "Applying migration 193_phase3cm_site_profile_activities_soft_void.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/193_phase3cm_site_profile_activities_soft_void.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/194_phase3cn_stock_batch_movements_soft_void.sql" ]]; then
  HAS_194_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='194_phase3cn_stock_batch_movements_soft_void';" 2>/dev/null || echo 0)"
  if [[ "$HAS_194_MARK" -eq 0 ]]; then
    echo "Applying migration 194_phase3cn_stock_batch_movements_soft_void.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/194_phase3cn_stock_batch_movements_soft_void.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/195_phase3co_approval_signatures_soft_void.sql" ]]; then
  HAS_195_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='195_phase3co_approval_signatures_soft_void';" 2>/dev/null || echo 0)"
  if [[ "$HAS_195_MARK" -eq 0 ]]; then
    echo "Applying migration 195_phase3co_approval_signatures_soft_void.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/195_phase3co_approval_signatures_soft_void.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/200_phase3bq_qms_void_reason_batch.sql" ]]; then
  HAS_200_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='200_phase3bq_qms_void_reason_batch';" 2>/dev/null || echo 0)"
  if [[ "$HAS_200_MARK" -eq 0 ]]; then
    echo "Applying migration 200_phase3bq_qms_void_reason_batch.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/200_phase3bq_qms_void_reason_batch.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/201_phase3cp_ta_responsibilities_soft_void.sql" ]]; then
  HAS_201_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='201_phase3cp_ta_responsibilities_soft_void';" 2>/dev/null || echo 0)"
  if [[ "$HAS_201_MARK" -eq 0 ]]; then
    echo "Applying migration 201_phase3cp_ta_responsibilities_soft_void.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/201_phase3cp_ta_responsibilities_soft_void.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/202_phase3cq_qual_checklist_items_soft_void.sql" ]]; then
  HAS_202_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='202_phase3cq_qual_checklist_items_soft_void';" 2>/dev/null || echo 0)"
  if [[ "$HAS_202_MARK" -eq 0 ]]; then
    echo "Applying migration 202_phase3cq_qual_checklist_items_soft_void.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/202_phase3cq_qual_checklist_items_soft_void.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/203_phase3cr_gap_analysis_items_soft_void.sql" ]]; then
  HAS_203_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='203_phase3cr_gap_analysis_items_soft_void';" 2>/dev/null || echo 0)"
  if [[ "$HAS_203_MARK" -eq 0 ]]; then
    echo "Applying migration 203_phase3cr_gap_analysis_items_soft_void.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/203_phase3cr_gap_analysis_items_soft_void.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/204_phase3cs_validation_pack_items_soft_void.sql" ]]; then
  HAS_204_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='204_phase3cs_validation_pack_items_soft_void';" 2>/dev/null || echo 0)"
  if [[ "$HAS_204_MARK" -eq 0 ]]; then
    echo "Applying migration 204_phase3cs_validation_pack_items_soft_void.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/204_phase3cs_validation_pack_items_soft_void.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/205_phase3ct_inspection_pack_items_soft_void.sql" ]]; then
  HAS_205_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='205_phase3ct_inspection_pack_items_soft_void';" 2>/dev/null || echo 0)"
  if [[ "$HAS_205_MARK" -eq 0 ]]; then
    echo "Applying migration 205_phase3ct_inspection_pack_items_soft_void.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/205_phase3ct_inspection_pack_items_soft_void.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/206_phase3cu_wda_licence_conditions_soft_void.sql" ]]; then
  HAS_206_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='206_phase3cu_wda_licence_conditions_soft_void';" 2>/dev/null || echo 0)"
  if [[ "$HAS_206_MARK" -eq 0 ]]; then
    echo "Applying migration 206_phase3cu_wda_licence_conditions_soft_void.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/206_phase3cu_wda_licence_conditions_soft_void.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/207_phase3cv_qual_licence_reviews_soft_void.sql" ]]; then
  HAS_207_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='207_phase3cv_qual_licence_reviews_soft_void';" 2>/dev/null || echo 0)"
  if [[ "$HAS_207_MARK" -eq 0 ]]; then
    echo "Applying migration 207_phase3cv_qual_licence_reviews_soft_void.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/207_phase3cv_qual_licence_reviews_soft_void.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/210_phase3cp_customer_category_map_soft_void.sql" ]]; then
  HAS_210_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='210_phase3cp_customer_category_map_soft_void';" 2>/dev/null || echo 0)"
  if [[ "$HAS_210_MARK" -eq 0 ]]; then
    echo "Applying migration 210_phase3cp_customer_category_map_soft_void.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/210_phase3cp_customer_category_map_soft_void.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/211_phase3cq_supplier_party_category_map_soft_void.sql" ]]; then
  HAS_211_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='211_phase3cq_supplier_party_category_map_soft_void';" 2>/dev/null || echo 0)"
  if [[ "$HAS_211_MARK" -eq 0 ]]; then
    echo "Applying migration 211_phase3cq_supplier_party_category_map_soft_void.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/211_phase3cq_supplier_party_category_map_soft_void.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/212_phase3cr_supplier_category_map_soft_void.sql" ]]; then
  HAS_212_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='212_phase3cr_supplier_category_map_soft_void';" 2>/dev/null || echo 0)"
  if [[ "$HAS_212_MARK" -eq 0 ]]; then
    echo "Applying migration 212_phase3cr_supplier_category_map_soft_void.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/212_phase3cr_supplier_category_map_soft_void.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/213_phase3cs_account_statement_lines_soft_void.sql" ]]; then
  HAS_213_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='213_phase3cs_account_statement_lines_soft_void';" 2>/dev/null || echo 0)"
  if [[ "$HAS_213_MARK" -eq 0 ]]; then
    echo "Applying migration 213_phase3cs_account_statement_lines_soft_void.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/213_phase3cs_account_statement_lines_soft_void.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/214_phase3ct_cold_chain_import_rows_soft_void.sql" ]]; then
  HAS_214_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='214_phase3ct_cold_chain_import_rows_soft_void';" 2>/dev/null || echo 0)"
  if [[ "$HAS_214_MARK" -eq 0 ]]; then
    echo "Applying migration 214_phase3ct_cold_chain_import_rows_soft_void.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/214_phase3ct_cold_chain_import_rows_soft_void.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/215_phase3cu_data_import_rows_soft_void.sql" ]]; then
  HAS_215_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='215_phase3cu_data_import_rows_soft_void';" 2>/dev/null || echo 0)"
  if [[ "$HAS_215_MARK" -eq 0 ]]; then
    echo "Applying migration 215_phase3cu_data_import_rows_soft_void.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/215_phase3cu_data_import_rows_soft_void.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/216_phase3cv_backup_register_soft_void.sql" ]]; then
  HAS_216_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='216_phase3cv_backup_register_soft_void';" 2>/dev/null || echo 0)"
  if [[ "$HAS_216_MARK" -eq 0 ]]; then
    echo "Applying migration 216_phase3cv_backup_register_soft_void.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/216_phase3cv_backup_register_soft_void.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/217_phase3cw_business_continuity_plans_soft_void.sql" ]]; then
  HAS_217_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='217_phase3cw_business_continuity_plans_soft_void';" 2>/dev/null || echo 0)"
  if [[ "$HAS_217_MARK" -eq 0 ]]; then
    echo "Applying migration 217_phase3cw_business_continuity_plans_soft_void.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/217_phase3cw_business_continuity_plans_soft_void.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/218_phase3cx_ai_assistant_messages_soft_void.sql" ]]; then
  HAS_218_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='218_phase3cx_ai_assistant_messages_soft_void';" 2>/dev/null || echo 0)"
  if [[ "$HAS_218_MARK" -eq 0 ]]; then
    echo "Applying migration 218_phase3cx_ai_assistant_messages_soft_void.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/218_phase3cx_ai_assistant_messages_soft_void.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/230_phase4o_report_dashboard_void_kpis.sql" ]]; then
  HAS_230_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='230_phase4o_report_dashboard_void_kpis';" 2>/dev/null || echo 0)"
  if [[ "$HAS_230_MARK" -eq 0 ]]; then
    echo "Applying migration 230_phase4o_report_dashboard_void_kpis.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/230_phase4o_report_dashboard_void_kpis.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/231_phase4p_system_health_site_scope_expand.sql" ]]; then
  HAS_231_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='231_phase4p_system_health_site_scope_expand';" 2>/dev/null || echo 0)"
  if [[ "$HAS_231_MARK" -eq 0 ]]; then
    echo "Applying migration 231_phase4p_system_health_site_scope_expand.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/231_phase4p_system_health_site_scope_expand.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/232_phase4q_permission_expected_modules_reconcile.sql" ]]; then
  HAS_232_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='232_phase4q_permission_expected_modules_reconcile';" 2>/dev/null || echo 0)"
  if [[ "$HAS_232_MARK" -eq 0 ]]; then
    echo "Applying migration 232_phase4q_permission_expected_modules_reconcile.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/232_phase4q_permission_expected_modules_reconcile.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/219_phase3cy_returns_site_id.sql" ]]; then
  HAS_219_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='219_phase3cy_returns_site_id';" 2>/dev/null || echo 0)"
  if [[ "$HAS_219_MARK" -eq 0 ]]; then
    echo "Applying migration 219_phase3cy_returns_site_id.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/219_phase3cy_returns_site_id.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/220_phase3cz_sales_orders_site_id.sql" ]]; then
  HAS_220_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='220_phase3cz_sales_orders_site_id';" 2>/dev/null || echo 0)"
  if [[ "$HAS_220_MARK" -eq 0 ]]; then
    echo "Applying migration 220_phase3cz_sales_orders_site_id.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/220_phase3cz_sales_orders_site_id.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/221_phase3da_purchase_requests_site_id.sql" ]]; then
  HAS_221_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='221_phase3da_purchase_requests_site_id';" 2>/dev/null || echo 0)"
  if [[ "$HAS_221_MARK" -eq 0 ]]; then
    echo "Applying migration 221_phase3da_purchase_requests_site_id.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/221_phase3da_purchase_requests_site_id.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/222_phase3db_temperature_logs_site_id.sql" ]]; then
  HAS_222_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='222_phase3db_temperature_logs_site_id';" 2>/dev/null || echo 0)"
  if [[ "$HAS_222_MARK" -eq 0 ]]; then
    echo "Applying migration 222_phase3db_temperature_logs_site_id.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/222_phase3db_temperature_logs_site_id.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/223_phase3dc_temperature_mappings_site_id.sql" ]]; then
  HAS_223_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='223_phase3dc_temperature_mappings_site_id';" 2>/dev/null || echo 0)"
  if [[ "$HAS_223_MARK" -eq 0 ]]; then
    echo "Applying migration 223_phase3dc_temperature_mappings_site_id.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/223_phase3dc_temperature_mappings_site_id.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/224_phase3cy_falsified_defective_site_id.sql" ]]; then
  HAS_224_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='224_phase3cy_falsified_defective_site_id';" 2>/dev/null || echo 0)"
  if [[ "$HAS_224_MARK" -eq 0 ]]; then
    echo "Applying migration 224_phase3cy_falsified_defective_site_id.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/224_phase3cy_falsified_defective_site_id.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/226_phase3dd_document_forms_site_id.sql" ]]; then
  HAS_226_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='226_phase3dd_document_forms_site_id';" 2>/dev/null || echo 0)"
  if [[ "$HAS_226_MARK" -eq 0 ]]; then
    echo "Applying migration 226_phase3dd_document_forms_site_id.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/226_phase3dd_document_forms_site_id.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/227_phase3de_qualification_ta_site_id.sql" ]]; then
  HAS_227_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='227_phase3de_qualification_ta_site_id';" 2>/dev/null || echo 0)"
  if [[ "$HAS_227_MARK" -eq 0 ]]; then
    echo "Applying migration 227_phase3de_qualification_ta_site_id.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/227_phase3de_qualification_ta_site_id.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/228_phase3df_gap_workflow_pr_site_backfill.sql" ]]; then
  HAS_228_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='228_phase3df_gap_workflow_pr_site_backfill';" 2>/dev/null || echo 0)"
  if [[ "$HAS_228_MARK" -eq 0 ]]; then
    echo "Applying migration 228_phase3df_gap_workflow_pr_site_backfill.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/228_phase3df_gap_workflow_pr_site_backfill.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/229_phase3dg_calibration_commercial_site_id.sql" ]]; then
  HAS_229_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='229_phase3dg_calibration_commercial_site_id';" 2>/dev/null || echo 0)"
  if [[ "$HAS_229_MARK" -eq 0 ]]; then
    echo "Applying migration 229_phase3dg_calibration_commercial_site_id.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/229_phase3dg_calibration_commercial_site_id.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/233_phase3dh_cold_chain_imports_site_id.sql" ]]; then
  HAS_233_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='233_phase3dh_cold_chain_imports_site_id';" 2>/dev/null || echo 0)"
  if [[ "$HAS_233_MARK" -eq 0 ]]; then
    echo "Applying migration 233_phase3dh_cold_chain_imports_site_id.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/233_phase3dh_cold_chain_imports_site_id.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/234_phase3di_inspection_report_packs_site_id.sql" ]]; then
  HAS_234_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='234_phase3di_inspection_report_packs_site_id';" 2>/dev/null || echo 0)"
  if [[ "$HAS_234_MARK" -eq 0 ]]; then
    echo "Applying migration 234_phase3di_inspection_report_packs_site_id.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/234_phase3di_inspection_report_packs_site_id.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/235_phase3dj_customer_invoices_site_id.sql" ]]; then
  HAS_235_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='235_phase3dj_customer_invoices_site_id';" 2>/dev/null || echo 0)"
  if [[ "$HAS_235_MARK" -eq 0 ]]; then
    echo "Applying migration 235_phase3dj_customer_invoices_site_id.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/235_phase3dj_customer_invoices_site_id.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/236_phase3dk_supplier_invoices_site_id.sql" ]]; then
  HAS_236_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='236_phase3dk_supplier_invoices_site_id';" 2>/dev/null || echo 0)"
  if [[ "$HAS_236_MARK" -eq 0 ]]; then
    echo "Applying migration 236_phase3dk_supplier_invoices_site_id.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/236_phase3dk_supplier_invoices_site_id.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/237_phase3dl_credit_notes_site_id.sql" ]]; then
  HAS_237_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='237_phase3dl_credit_notes_site_id';" 2>/dev/null || echo 0)"
  if [[ "$HAS_237_MARK" -eq 0 ]]; then
    echo "Applying migration 237_phase3dl_credit_notes_site_id.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/237_phase3dl_credit_notes_site_id.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/238_phase3dm_consignment_documents_site_id.sql" ]]; then
  HAS_238_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='238_phase3dm_consignment_documents_site_id';" 2>/dev/null || echo 0)"
  if [[ "$HAS_238_MARK" -eq 0 ]]; then
    echo "Applying migration 238_phase3dm_consignment_documents_site_id.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/238_phase3dm_consignment_documents_site_id.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/239_phase3dn_legacy_invoices_site_id.sql" ]]; then
  HAS_239_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='239_phase3dn_legacy_invoices_site_id';" 2>/dev/null || echo 0)"
  if [[ "$HAS_239_MARK" -eq 0 ]]; then
    echo "Applying migration 239_phase3dn_legacy_invoices_site_id.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/239_phase3dn_legacy_invoices_site_id.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/240_phase3do_validation_packs_site_id_harden.sql" ]]; then
  HAS_240_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='240_phase3do_validation_packs_site_id_harden';" 2>/dev/null || echo 0)"
  if [[ "$HAS_240_MARK" -eq 0 ]]; then
    echo "Applying migration 240_phase3do_validation_packs_site_id_harden.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/240_phase3do_validation_packs_site_id_harden.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/241_phase1ba_drop_products_current_stock.sql" ]]; then
  HAS_241_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='241_phase1ba_drop_products_current_stock';" 2>/dev/null || echo 0)"
  if [[ "$HAS_241_MARK" -eq 0 ]]; then
    echo "Applying migration 241_phase1ba_drop_products_current_stock.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/241_phase1ba_drop_products_current_stock.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/242_phase4r_settlement_handoff_marker.sql" ]]; then
  HAS_242_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='242_phase4r_settlement_handoff_marker';" 2>/dev/null || echo 0)"
  if [[ "$HAS_242_MARK" -eq 0 ]]; then
    echo "Applying migration 242_phase4r_settlement_handoff_marker.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/242_phase4r_settlement_handoff_marker.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/243_phase4s_system_health_floor_site_expand.sql" ]]; then
  HAS_243_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='243_phase4s_system_health_floor_site_expand';" 2>/dev/null || echo 0)"
  if [[ "$HAS_243_MARK" -eq 0 ]]; then
    echo "Applying migration 243_phase4s_system_health_floor_site_expand.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/243_phase4s_system_health_floor_site_expand.sql" 2>/dev/null || true
fi

if [[ -f "$ROOT/migrations/244_phase4t_install_sql_regenerated.sql" ]]; then
  HAS_244_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='244_phase4t_install_sql_regenerated';" 2>/dev/null || echo 0)"
  if [[ "$HAS_244_MARK" -eq 0 ]]; then
    echo "Applying migration 244_phase4t_install_sql_regenerated.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/244_phase4t_install_sql_regenerated.sql" 2>/dev/null || true
fi
if [[ -f "$ROOT/migrations/245_phase4u_ui_nav_analytics_polish.sql" ]]; then
  HAS_245_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='245_phase4u_ui_nav_analytics_polish';" 2>/dev/null || echo 0)"
  if [[ "$HAS_245_MARK" -eq 0 ]]; then
    echo "Applying migration 245_phase4u_ui_nav_analytics_polish.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/245_phase4u_ui_nav_analytics_polish.sql" 2>/dev/null || true
fi

if [[ -f "$ROOT/migrations/250_phase1bb_company_type.sql" ]]; then
  HAS_250_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='250_phase1bb_company_type';" 2>/dev/null || echo 0)"
  if [[ "$HAS_250_MARK" -eq 0 ]]; then
    echo "Applying migration 250_phase1bb_company_type.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/250_phase1bb_company_type.sql" 2>/dev/null || true
fi

if [[ -f "$ROOT/migrations/251_phase1bc_company_legal_fields.sql" ]]; then
  HAS_251_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='251_phase1bc_company_legal_fields';" 2>/dev/null || echo 0)"
  if [[ "$HAS_251_MARK" -eq 0 ]]; then
    echo "Applying migration 251_phase1bc_company_legal_fields.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/251_phase1bc_company_legal_fields.sql" 2>/dev/null || true
fi

if [[ -f "$ROOT/migrations/252_phase1bd_site_company_fk_harden.sql" ]]; then
  HAS_252_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='252_phase1bd_site_company_fk_harden';" 2>/dev/null || echo 0)"
  if [[ "$HAS_252_MARK" -eq 0 ]]; then
    echo "Applying migration 252_phase1bd_site_company_fk_harden.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/252_phase1bd_site_company_fk_harden.sql" 2>/dev/null || true
fi

if [[ -f "$ROOT/migrations/253_phase1be_contractor_assignment_scope.sql" ]]; then
  HAS_253_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='253_phase1be_contractor_assignment_scope';" 2>/dev/null || echo 0)"
  if [[ "$HAS_253_MARK" -eq 0 ]]; then
    echo "Applying migration 253_phase1be_contractor_assignment_scope.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/253_phase1be_contractor_assignment_scope.sql" 2>/dev/null || true
fi

if [[ -f "$ROOT/migrations/254_phase1bf_company_documents.sql" ]]; then
  HAS_254_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='254_phase1bf_company_documents';" 2>/dev/null || echo 0)"
  if [[ "$HAS_254_MARK" -eq 0 ]]; then
    echo "Applying migration 254_phase1bf_company_documents.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/254_phase1bf_company_documents.sql" 2>/dev/null || true
fi

if [[ -f "$ROOT/migrations/255_phase1bg_site_documents.sql" ]]; then
  HAS_255_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='255_phase1bg_site_documents';" 2>/dev/null || echo 0)"
  if [[ "$HAS_255_MARK" -eq 0 ]]; then
    echo "Applying migration 255_phase1bg_site_documents.sql..."
  fi
  mysql --socket="$SOCKET" -uroot aarjay_gdp < "$ROOT/migrations/255_phase1bg_site_documents.sql" 2>/dev/null || true
fi

# 256–278: TA/SOP/Comm + Forms/Reports + Expanded roles + RP/Inspector portals
for mig_key in \
  256_phase2ba_ta_direction_issue_path \
  257_phase2bb_ta_sites_coverage \
  258_phase2bc_ta_attachments \
  259_phase2bd_sop_obsolete_esign_flag \
  260_phase2be_sop_change_pack \
  261_phase2bf_sop_attachments \
  262_phase2bg_sop_signoff_acknowledge \
  263_phase2bh_communication_reason_catalog \
  264_phase2bi_communication_method_channels \
  265_phase2bj_ta_sop_comm_pack_marker \
  266_phase2bk_forms_templates_ops_categories \
  267_phase2bl_forms_templates_ops_seed \
  268_phase2bm_forms_template_issued_copies \
  269_phase2bn_gdp_reports_expansion \
  270_phase2bo_forms_reports_pack_marker \
  271_phase4v_expanded_user_roles \
  272_phase4w_inspector_access_until \
  273_phase4x_rp_inspector_portal_modules \
  274_phase4y_role_permission_presets_marker \
  275_phase4z_rp_portal_runtime_marker \
  276_phase4aa_inspector_portal_runtime_marker \
  277_phase4ab_user_perm_matrix_ui_marker \
  278_phase4ac_roles_portals_floor_278
do
  mig_file="$ROOT/migrations/${mig_key}.sql"
  if [[ -f "$mig_file" ]]; then
    HAS_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='${mig_key}';" 2>/dev/null || echo 0)"
    if [[ "$HAS_MARK" -eq 0 ]]; then
      echo "Applying migration ${mig_key}.sql..."
    fi
    mysql --socket="$SOCKET" -uroot aarjay_gdp < "$mig_file" 2>/dev/null || true
  fi
done

# 279–282: Customer/Supplier verification pack
for mig_key in \
  279_phase1bh_party_verification_status \
  280_phase1bi_party_verification_documents \
  281_phase1bj_party_verification_pack_ui \
  282_phase1bk_product_redesign_floor_282
do
  mig_file="$ROOT/migrations/${mig_key}.sql"
  if [[ -f "$mig_file" ]]; then
    HAS_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='${mig_key}';" 2>/dev/null || echo 0)"
    if [[ "$HAS_MARK" -eq 0 ]]; then
      echo "Applying migration ${mig_key}.sql..."
    fi
    mysql --socket="$SOCKET" -uroot aarjay_gdp < "$mig_file" 2>/dev/null || true
  fi
done

# 283–286: Remediation floor
if command -v php >/dev/null 2>&1 && [[ -f "$ROOT/scripts/run_migrations.php" ]]; then
  php "$ROOT/scripts/run_migrations.php" 2>&1 || echo "WARN: remediation migration runner reported errors (check output)."
else
  for mig_key in \
    283_phase5a_stock_ledger_idempotency \
    284_phase5b_esign_bind_trade_override \
    285_phase5c_authority_audit_storage \
    286_phase5e_mfa_delegation_audit_grants
  do
    mig_file="$ROOT/migrations/${mig_key}.sql"
    if [[ -f "$mig_file" ]]; then
      HAS_MARK="$(mysql --socket="$SOCKET" -uroot -N -e "SELECT COUNT(*) FROM aarjay_gdp.schema_migrations_applied WHERE migration_key='${mig_key}';" 2>/dev/null || echo 0)"
      if [[ "$HAS_MARK" -eq 0 ]]; then
        echo "Applying migration ${mig_key}.sql..."
        mysql --socket="$SOCKET" -uroot aarjay_gdp < "$mig_file" || echo "WARN: migration ${mig_key} failed"
      fi
    fi
  done
fi

for mig in "$ROOT"/migrations/001_*.sql "$ROOT"/migrations/002_*.sql; do
  if [[ -f "$mig" ]]; then
    mysql --socket="$SOCKET" -uroot aarjay_gdp < "$mig" 2>/dev/null || true
  fi
done

cat > "$ROOT/app/config.php" <<EOF
<?php
return [
    'database' => [
        'host' => '127.0.0.1',
        'port' => '$DBPORT',
        'name' => 'aarjay_gdp',
        'user' => 'root',
        'pass' => '',
    ],
    'app' => [
        'name'     => 'AARJAY GDP Portal',
        'url'      => 'http://127.0.0.1:$WEBPORT',
        'timezone' => 'Europe/London',
    ],
    'features' => [
        'experimental_ai' => false,
        'experimental_accounting' => false,
        'experimental_qr_labels' => false,
        'experimental_cold_chain_imports' => true,
    ],
];
EOF

touch "$ROOT/install.lock"
mkdir -p "$ROOT/uploads" "$ROOT/uploads/company_documents" "$ROOT/uploads/site_documents" "$ROOT/uploads/technical_agreements" "$ROOT/uploads/sops" "$ROOT/uploads/party_verification" "$ROOT/logs"

# Ensure documented local demo logins work (once per runtime, or when GDP_RESET_DEMO=1)
SEED_FLAG="$RUNTIME/.demo-seeded"
"$PHP_BIN" -r '
require "'"$ROOT"'/app/bootstrap.php";
$pdo = \App\Core\Database::connection();
try {
  $pdo->exec("ALTER TABLE users MODIFY COLUMN role enum(\"admin\",\"rp\",\"deputy_rp\",\"qa\",\"warehouse\",\"accounts\",\"viewer\",\"inspector\",\"manager\",\"staff\") NOT NULL DEFAULT \"staff\"");
} catch (Throwable $e) {}
try {
  $cols = $pdo->query("SHOW COLUMNS FROM users LIKE \"inspector_access_until\"")->fetchAll();
  if (!$cols) {
    $pdo->exec("ALTER TABLE users ADD COLUMN inspector_access_until date DEFAULT NULL AFTER role");
  }
} catch (Throwable $e) {}
try {
  $cols = $pdo->query("SHOW COLUMNS FROM users LIKE \"must_change_password\"")->fetchAll();
  if (!$cols) {
    $pdo->exec("ALTER TABLE users ADD COLUMN must_change_password tinyint(1) NOT NULL DEFAULT 0 AFTER status");
  }
} catch (Throwable $e) {}
$reset = getenv("GDP_RESET_DEMO") === "1" || !is_file("'"$SEED_FLAG"'");
$admin = password_hash("Admin@1234", PASSWORD_DEFAULT);
$staff = password_hash("Staff@1234", PASSWORD_DEFAULT);
if ($reset) {
  $upd = $pdo->prepare("UPDATE users SET password = ?, must_change_password = 1 WHERE email = ?");
  $upd->execute([$admin, "admin@pharma.com"]);
  foreach (["sarah@pharma.com","james@pharma.com","rp@pharma.com"] as $email) {
    $upd->execute([$staff, $email]);
  }
}
$exists = $pdo->prepare("SELECT id FROM users WHERE email = ?");
$exists->execute(["rp@pharma.com"]);
if (!$exists->fetch()) {
  $ins = $pdo->prepare("INSERT INTO users (name,email,password,role,status,must_change_password,created_at) VALUES (?,?,?,?,?,?,NOW())");
  $ins->execute(["Responsible Person","rp@pharma.com",$staff,"rp","active",1]);
}
try {
  \App\Services\PermissionSeeder::seedMissing();
  foreach ($pdo->query("SELECT id, role FROM users WHERE role IN (\"rp\",\"deputy_rp\",\"qa\",\"warehouse\",\"accounts\",\"viewer\",\"inspector\",\"manager\",\"staff\") AND status=\"active\"")->fetchAll() as $u) {
    \App\Services\PermissionSeeder::seedForUser((int)$u["id"], (string)$u["role"]);
  }
} catch (Throwable $e) {}
if ($reset) { @touch("'"$SEED_FLAG"'"); }
' >/dev/null 2>&1 || true

# Detect if PHP is already serving (do not require lsof — missing on some Macs)
ALREADY_UP=0
if curl -s -o /dev/null --connect-timeout 1 "http://127.0.0.1:$WEBPORT/login" 2>/dev/null; then
  ALREADY_UP=1
fi

if [[ "$ALREADY_UP" -eq 1 ]] && [[ -f "$PHPPID" ]] && kill -0 "$(cat "$PHPPID")" 2>/dev/null; then
  echo "Portal already running (pid $(cat "$PHPPID"))."
else
  # Free the port if something stale is bound (best-effort; lsof optional)
  if command -v lsof >/dev/null 2>&1; then
    lsof -ti:"$WEBPORT" | xargs kill -9 2>/dev/null || true
  fi
  if [[ -f "$PHPPID" ]]; then
    kill "$(cat "$PHPPID")" 2>/dev/null || true
    rm -f "$PHPPID"
  fi
  # Also kill any leftover php -S on this port
  pkill -f "php -S .*:$WEBPORT" 2>/dev/null || true
  sleep 0.5

  cd "$ROOT"
  # Bind 0.0.0.0 so both 127.0.0.1 and localhost work in browsers
  nohup "$PHP_BIN" -S "0.0.0.0:$WEBPORT" -t "$ROOT" "$ROOT/dev-router.php" \
    > "$RUNTIME/logs/php-server.log" 2>&1 < /dev/null &
  echo $! > "$PHPPID"
  disown 2>/dev/null || true
fi

sleep 1
if ! curl -s -o /dev/null --connect-timeout 2 "http://127.0.0.1:$WEBPORT/login"; then
  echo "ERROR: PHP server did not respond on port $WEBPORT. See $RUNTIME/logs/php-server.log"
  tail -20 "$RUNTIME/logs/php-server.log" || true
  exit 1
fi

echo ""
echo "============================================"
echo "  AARJAY GDP Portal is ready"
echo "  Open:  http://127.0.0.1:$WEBPORT"
echo "  Also try: http://localhost:$WEBPORT"
echo "  Admin: admin@pharma.com / Admin@1234"
echo "  RP:    rp@pharma.com / Staff@1234"
echo "  Change password on first login."
echo "============================================"
echo ""
echo "Keep this Terminal window open, or leave the"
echo "servers running in the background."
echo "Stop later with:  $ROOT/stop-portal.sh"
