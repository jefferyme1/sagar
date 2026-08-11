-- Phase 1ao — Tax Category status workflow
-- Path: active↔inactive; SoftLifecycle void. status_changed_at. Idempotent.
-- Note: tax_categories are accounting classification only — VAT calc uses line vat_rate.

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='tax_categories' AND COLUMN_NAME='status');
SET @sql := IF(@c=0,
  'ALTER TABLE `tax_categories` ADD COLUMN `status` enum(''active'',''inactive'',''void'') NOT NULL DEFAULT ''active'' AFTER `sort_order`',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='tax_categories' AND COLUMN_NAME='status' AND COLUMN_TYPE LIKE '%void%');
SET @sql := IF(@c=0,
  'ALTER TABLE `tax_categories` MODIFY COLUMN `status` enum(''active'',''inactive'',''void'') NOT NULL DEFAULT ''active''',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='tax_categories' AND COLUMN_NAME='status_changed_at');
SET @sql := IF(@c=0,
  'ALTER TABLE `tax_categories` ADD COLUMN `status_changed_at` datetime DEFAULT NULL AFTER `status`',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='tax_categories' AND COLUMN_NAME='void_reason');
SET @sql := IF(@c=0,
  'ALTER TABLE `tax_categories` ADD COLUMN `void_reason` text DEFAULT NULL AFTER `status_changed_at`',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

UPDATE tax_categories SET status='active' WHERE status IS NULL OR status='';

INSERT IGNORE INTO schema_migrations_applied (migration_key) VALUES ('142_phase1ao_tax_category_status_workflow');
