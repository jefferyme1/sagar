-- Phase 0k — Legacy supplier_categories status workflow engine
-- Path: active↔inactive; SoftLifecycle void (Phase 0i). Idempotent.

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='supplier_categories' AND COLUMN_NAME='status_changed_at');
SET @sql := IF(@c=0,
  'ALTER TABLE `supplier_categories` ADD COLUMN `status_changed_at` datetime DEFAULT NULL AFTER `status`',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='supplier_categories' AND COLUMN_NAME='status' AND COLUMN_TYPE LIKE '%void%');
SET @sql := IF(@c=0,
  'ALTER TABLE `supplier_categories` MODIFY COLUMN `status` enum(''active'',''inactive'',''void'') NOT NULL DEFAULT ''active''',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='supplier_categories' AND COLUMN_NAME='void_reason');
SET @sql := IF(@c=0,
  'ALTER TABLE `supplier_categories` ADD COLUMN `void_reason` text DEFAULT NULL AFTER `status_changed_at`',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

INSERT IGNORE INTO schema_migrations_applied (migration_key) VALUES ('126_phase0k_supplier_category_status_workflow');
