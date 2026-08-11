#!/usr/bin/env python3
"""Static install.sql audit for release handoff.

Checks that important tables and module slugs are present in install.sql.
This does not replace importing install.sql into MySQL/MariaDB.
"""
from pathlib import Path
import re
import sys

ROOT = Path(__file__).resolve().parents[1]
sql_path = ROOT / 'install.sql'
sql = sql_path.read_text(errors='replace')

required_tables = [
    'search_index','users','modules','permissions','dashboard_analytics_snapshots','suppliers','customers','products','stock_batches','stock_batch_movements',
    'sales_orders','dispatches','transport_providers','transport_providers','stock_transfers','purchase_requests','goods_receivings','deviations','capas','change_controls',
    'sops','evidence_attachments','evidence_attachments','document_controls','forms_templates','risk_assessments','complaints','recall_finder_runs','recalls','recall_customer_contacts',
    'falsified_medicines','defective_stock','non_saleable_stock','audits','gdp_gap_analyses','gdp_gap_analysis_items',
    'electronic_signatures','approval_signatures','training_matrix','sop_signoffs','training_records','contractors','equipment_assets','calibration_certificates',
    'premises_checks','cleaning_logs','pest_control_logs','fire_safety_records','tax_categories','asset_purchase_register','customer_invoices','supplier_invoices','contractor_invoices',
    'account_statements','account_statement_lines','accounts_payments','asset_purchase_register','accounts_communication_log','credit_notes','communication_logs','data_import_jobs','data_import_rows','it_portal_settings','system_change_logs','developer_access_logs','backup_register','export_history','inspection_report_packs','inspection_report_pack_items','qr_scan_logs','ai_assistant_threads','ai_assistant_messages','ai_report_drafts',
    'secure_credentials','secure_credential_access_log','accounting_integrations','accounting_sync_logs','cold_chain_imports','cold_chain_import_rows',
    'technical_agreements','transport_providers','returns','qualifications','mhra_inspections','account_reopenings',
    'company_profiles','site_profiles','wda_licences','business_continuity_plans','emergency_contacts'
]
required_slugs = [
    'dashboard','search','dashboard_analytics','temperature_logs','contracts','deliveries','purchase_orders','reports','notifications','supplier_categories','suppliers','customers','stock_batches','stock_transfers','sales_orders','dispatches','transport_providers','transport_providers','stock_transfers','purchase_requests',
    'goods_receivings','deviations','capas','change_controls','sops','evidence_attachments','evidence_attachments','document_controls','forms_templates',
    'risk_assessments','complaints','recall_finder','recalls','falsified_medicines','defective_stock','non_saleable_stock','audits','gdp_gap_analysis',
    'electronic_signatures','electronic_signatures','training_matrix','sop_signoffs','training_records','premises_equipment','premises_checks','cleaning_logs',
    'pest_control_logs','fire_safety_records','accounts_finance','account_statements','tax_categories','asset_purchases','customer_invoices','supplier_invoices','contractor_invoices','credit_notes','contact_directory','communication_logs',
    'export_history','inspection_packs','ai_assistant','qr_trace','advanced_tools','it_portal_admin','secure_credentials','accounting_integrations','cold_chain_imports','technical_agreements','transport_providers','returns','qualifications',
    'mhra_inspections','account_reopenings','company_sites','system_health','data_imports','email_reminders'
]

created = set(re.findall(r"CREATE TABLE `([^`]+)`", sql))
missing_tables = [t for t in required_tables if t not in created]

ok = True
if missing_tables:
    ok = False
    print('FAIL missing CREATE TABLE entries:')
    for t in missing_tables: print('  -', t)
else:
    print(f'OK all {len(required_tables)} required tables are present')

missing_slugs = [slug for slug in required_slugs if f"'{slug}'" not in sql]
if missing_slugs:
    ok = False
    print('FAIL missing module slugs:')
    for slug in missing_slugs: print('  -', slug)
else:
    print(f'OK all {len(required_slugs)} required module slugs are present')

# Lightweight FK section sanity: ensure FK checks are disabled/enabled for import robustness.
if 'SET FOREIGN_KEY_CHECKS=0' in sql and 'SET FOREIGN_KEY_CHECKS=1' in sql:
    print('OK foreign key checks wrapper present')
else:
    ok = False
    print('FAIL missing SET FOREIGN_KEY_CHECKS wrapper')

print(f'INFO install.sql defines {len(created)} CREATE TABLE statements')
sys.exit(0 if ok else 1)