-- Phase 2bl — Seed operational Forms & Templates (if category not already present)
-- Controlled blanks for warehouse/ops. Idempotent per category.
-- Requires 266 (expanded category enum + template_code + template_fields_json).

INSERT INTO forms_templates (
  form_number, template_code, form_name, category, version, applicable_module,
  file_path, linked_document_id, review_date, status, notes, template_fields_json, created_by, site_id
)
SELECT
  'FRM-OPS-0001', 'CN-BLANK', 'Consignment Note (Blank)', 'consignment_note', '1.0', 'consignment_documents',
  NULL, NULL, DATE_ADD(CURDATE(), INTERVAL 1 YEAR), 'effective',
  'Controlled blank consignment note for outbound/inbound handover evidence.',
  '{"fields":[{"key":"consignment_ref","label":"Consignment ref","type":"text"},{"key":"carrier","label":"Carrier / driver","type":"text"},{"key":"seal_ok","label":"Seal intact","type":"checkbox"}]}',
  1, NULL
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM forms_templates WHERE category='consignment_note' AND status<>'void' LIMIT 1)
  AND NOT EXISTS (SELECT 1 FROM forms_templates WHERE form_number='FRM-OPS-0001' LIMIT 1);

INSERT INTO forms_templates (
  form_number, template_code, form_name, category, version, applicable_module,
  file_path, linked_document_id, review_date, status, notes, template_fields_json, created_by, site_id
)
SELECT
  'FRM-OPS-0002', 'BC-BLANK', 'Box Count Sheet (Blank)', 'box_count', '1.0', 'goods_receivings',
  NULL, NULL, DATE_ADD(CURDATE(), INTERVAL 1 YEAR), 'effective',
  'Controlled blank box-count sheet for goods-in / goods-out verification.',
  '{"fields":[{"key":"expected_boxes","label":"Expected boxes","type":"number"},{"key":"actual_boxes","label":"Actual boxes","type":"number"},{"key":"match","label":"Count matches","type":"checkbox"}]}',
  1, NULL
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM forms_templates WHERE category='box_count' AND status<>'void' LIMIT 1)
  AND NOT EXISTS (SELECT 1 FROM forms_templates WHERE form_number='FRM-OPS-0002' LIMIT 1);

INSERT INTO forms_templates (
  form_number, template_code, form_name, category, version, applicable_module,
  file_path, linked_document_id, review_date, status, notes, template_fields_json, created_by, site_id
)
SELECT
  'FRM-OPS-0003', 'AMB-BLANK', 'Ambient-Only Goods Checklist', 'ambient_only_goods', '1.0', 'goods_receivings',
  NULL, NULL, DATE_ADD(CURDATE(), INTERVAL 1 YEAR), 'effective',
  'Checklist for ambient (non-refrigerated) goods receiving and put-away.',
  '{"fields":[{"key":"packaging_intact","label":"Packaging intact","type":"checkbox"},{"key":"label_ok","label":"Labels legible","type":"checkbox"},{"key":"storage_zone","label":"Storage zone confirmed ambient","type":"checkbox"}]}',
  1, NULL
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM forms_templates WHERE category='ambient_only_goods' AND status<>'void' LIMIT 1)
  AND NOT EXISTS (SELECT 1 FROM forms_templates WHERE form_number='FRM-OPS-0003' LIMIT 1);

INSERT INTO forms_templates (
  form_number, template_code, form_name, category, version, applicable_module,
  file_path, linked_document_id, review_date, status, notes, template_fields_json, created_by, site_id
)
SELECT
  'FRM-OPS-0004', 'FRG-BLANK', 'Fridge Goods Checklist', 'fridge_goods', '1.0', 'temperature_logs',
  NULL, NULL, DATE_ADD(CURDATE(), INTERVAL 1 YEAR), 'effective',
  'Cold-chain goods receiving checklist (2–8°C) including logger / temp confirmation.',
  '{"fields":[{"key":"temp_on_receipt","label":"Temp on receipt (°C)","type":"number"},{"key":"logger_ok","label":"Logger data acceptable","type":"checkbox"},{"key":"fridge_putaway","label":"Put away to fridge promptly","type":"checkbox"}]}',
  1, NULL
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM forms_templates WHERE category='fridge_goods' AND status<>'void' LIMIT 1)
  AND NOT EXISTS (SELECT 1 FROM forms_templates WHERE form_number='FRM-OPS-0004' LIMIT 1);

INSERT INTO forms_templates (
  form_number, template_code, form_name, category, version, applicable_module,
  file_path, linked_document_id, review_date, status, notes, template_fields_json, created_by, site_id
)
SELECT
  'FRM-OPS-0005', 'RET-CHK', 'Returns Checklist (Blank)', 'returns_checklist', '1.0', 'returns',
  NULL, NULL, DATE_ADD(CURDATE(), INTERVAL 1 YEAR), 'effective',
  'Returns goods-in checklist before quarantine / disposition.',
  '{"fields":[{"key":"authorisation","label":"Return authorised","type":"checkbox"},{"key":"condition","label":"Condition acceptable for assessment","type":"checkbox"},{"key":"quarantine","label":"Moved to quarantine","type":"checkbox"}]}',
  1, NULL
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM forms_templates WHERE category='returns_checklist' AND status<>'void' LIMIT 1)
  AND NOT EXISTS (SELECT 1 FROM forms_templates WHERE form_number='FRM-OPS-0005' LIMIT 1);

INSERT INTO forms_templates (
  form_number, template_code, form_name, category, version, applicable_module,
  file_path, linked_document_id, review_date, status, notes, template_fields_json, created_by, site_id
)
SELECT
  'FRM-OPS-0006', 'CLN-CHK', 'Cleaning Checklist (Blank)', 'cleaning_checklist', '1.0', 'cleaning_logs',
  NULL, NULL, DATE_ADD(CURDATE(), INTERVAL 1 YEAR), 'effective',
  'Premises cleaning checklist blank for scheduled / spot cleans.',
  '{"fields":[{"key":"area","label":"Area cleaned","type":"text"},{"key":"detergent","label":"Detergent / method","type":"text"},{"key":"signed","label":"Operator signed","type":"checkbox"}]}',
  1, NULL
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM forms_templates WHERE category='cleaning_checklist' AND status<>'void' LIMIT 1)
  AND NOT EXISTS (SELECT 1 FROM forms_templates WHERE form_number='FRM-OPS-0006' LIMIT 1);

INSERT INTO forms_templates (
  form_number, template_code, form_name, category, version, applicable_module,
  file_path, linked_document_id, review_date, status, notes, template_fields_json, created_by, site_id
)
SELECT
  'FRM-OPS-0007', 'GRN-CHK', 'Goods Receiving Checklist (Blank)', 'goods_receiving_checklist', '1.0', 'goods_receivings',
  NULL, NULL, DATE_ADD(CURDATE(), INTERVAL 1 YEAR), 'effective',
  'Standard goods-receiving checklist (identity, qty, damage, docs, cold chain).',
  '{"fields":[{"key":"po_match","label":"PO / delivery note match","type":"checkbox"},{"key":"qty_ok","label":"Quantity correct","type":"checkbox"},{"key":"damage_check","label":"No damage / tampering","type":"checkbox"},{"key":"docs_ok","label":"Documents complete","type":"checkbox"}]}',
  1, NULL
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM forms_templates WHERE category='goods_receiving_checklist' AND status<>'void' LIMIT 1)
  AND NOT EXISTS (SELECT 1 FROM forms_templates WHERE form_number='FRM-OPS-0007' LIMIT 1);

INSERT IGNORE INTO schema_migrations_applied (migration_key) VALUES ('267_phase2bl_forms_templates_ops_seed');
