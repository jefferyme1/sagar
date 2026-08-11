#!/usr/bin/env bash
set -euo pipefail

cd "$(dirname "$0")/.."
fail=0

echo "Static preflight for AARJAY GDP Portal"
echo "Checking important files..."
for f in index.php .htaccess install.php install.sql app/routes.php app/routeMap.php RELEASE_CHECKLIST.md MODULE_REGISTRY.md CPANEL_DEPLOYMENT.md VERSION.txt; do
  if [[ -f "$f" ]]; then echo "OK   $f"; else echo "FAIL missing $f"; fail=1; fi
done

echo "Checking important directories..."
for d in app/Controllers app/Models app/Views assets uploads scripts; do
  if [[ -d "$d" ]]; then echo "OK   $d"; else echo "FAIL missing $d"; fail=1; fi
done

echo "Checking route/controller references for late-stage modules..."
for token in SystemHealthController ColdChainImportController AccountingIntegrationController AdvancedToolController ContactDirectoryController AccountsFinanceController PremisesEquipmentController TrainingController CompanySiteController AccountReopeningController MhraInspectionController QualificationController ReturnController TechnicalAgreementController; do
  if grep -q "$token" app/routes.php; then echo "OK   route uses $token"; else echo "WARN route missing $token"; fail=1; fi
done

echo "Checking install.sql module rows..."
for slug in system_health cold_chain_imports accounting_integrations advanced_tools contact_directory communication_logs accounts_finance premises_equipment training_matrix gdp_gap_analysis company_sites account_reopenings mhra_inspections qualifications returns technical_agreements; do
  if grep -q "'$slug'" install.sql; then echo "OK   module/table slug $slug present"; else echo "WARN slug $slug not found in install.sql"; fail=1; fi
done

if [[ "$fail" -ne 0 ]]; then
  echo "Static preflight found issues."
  exit 1
fi



echo "Running route map audit..."
if command -v python3 >/dev/null 2>&1; then
  python3 scripts/route_map_audit.py
else
  echo "WARN python3 not found; skipping route map audit"
fi


echo "Running install.sql audit..."
if command -v python3 >/dev/null 2>&1; then
  python3 scripts/install_sql_audit.py
else
  echo "WARN python3 not found; skipping install.sql audit"
fi

echo "Static preflight passed. This does not replace PHP/MySQL regression testing."
