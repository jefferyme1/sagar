-- Phase 2bk — Forms & Templates: operational categories + template_code + template_fields_json
-- Expands category enum for warehouse/ops blank forms; optional JSON schema for future tick-box UI.
-- SoftLifecycle void path unchanged. Idempotent.

SET @c := (
  SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='forms_templates' AND COLUMN_NAME='category'
    AND COLUMN_TYPE LIKE '%consignment_note%'
);
SET @sql := IF(@c=0,
  'ALTER TABLE `forms_templates` MODIFY COLUMN `category` enum(
    ''account_opening'',''supplier_customer_questionnaire'',''technical_agreement'',
    ''deviation'',''capa'',''change_control'',''recall'',''returns'',''temperature'',
    ''cleaning'',''fire_safety'',''pest_control'',''audit'',''other'',
    ''consignment_note'',''box_count'',''ambient_only_goods'',''fridge_goods'',
    ''returns_checklist'',''cleaning_checklist'',''goods_receiving_checklist''
  ) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT ''other''',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='forms_templates' AND COLUMN_NAME='template_code');
SET @sql := IF(@c=0,
  'ALTER TABLE `forms_templates` ADD COLUMN `template_code` varchar(50) DEFAULT NULL AFTER `form_number`, ADD UNIQUE KEY `uq_ft_template_code` (`template_code`)',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='forms_templates' AND COLUMN_NAME='template_fields_json');
SET @sql := IF(@c=0,
  'ALTER TABLE `forms_templates` ADD COLUMN `template_fields_json` longtext DEFAULT NULL AFTER `notes`',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- Expand applicable_module for ops forms (goods receiving / consignments / cleaning logs)
SET @c := (
  SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='forms_templates' AND COLUMN_NAME='applicable_module'
    AND COLUMN_TYPE LIKE '%goods_receivings%'
);
SET @sql := IF(@c=0,
  'ALTER TABLE `forms_templates` MODIFY COLUMN `applicable_module` enum(
    ''suppliers'',''customers'',''contracts'',''deviations'',''capas'',''change_controls'',
    ''recalls'',''returns'',''temperature_logs'',''premises_equipment'',''audits'',
    ''document_controls'',''other'',''goods_receivings'',''consignment_documents'',''cleaning_logs''
  ) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT ''other''',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

INSERT IGNORE INTO schema_migrations_applied (migration_key) VALUES ('266_phase2bk_forms_templates_ops_categories');
