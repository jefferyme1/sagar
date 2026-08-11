-- Phase 1aj — Customer status workflow engine
-- Path: account_status active↔inactive; SoftLifecycle void (Phase 0f/0h).
-- Adds inactive; keeps suspended/reopened/closed for Account Reopening compatibility.
-- Partner category maps untouched. Idempotent.

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='customers' AND COLUMN_NAME='account_status' AND COLUMN_TYPE LIKE '%inactive%');
SET @sql := IF(@c=0,
  'ALTER TABLE `customers` MODIFY COLUMN `account_status` enum(''active'',''inactive'',''suspended'',''reopened'',''closed'',''void'') NOT NULL DEFAULT ''active''',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='customers' AND COLUMN_NAME='status_changed_at');
SET @sql := IF(@c=0,
  'ALTER TABLE `customers` ADD COLUMN `status_changed_at` datetime DEFAULT NULL AFTER `account_status`',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='customers' AND COLUMN_NAME='void_reason');
SET @sql := IF(@c=0,
  'ALTER TABLE `customers` ADD COLUMN `void_reason` text DEFAULT NULL AFTER `status_changed_at`',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

INSERT IGNORE INTO schema_migrations_applied (migration_key) VALUES ('124_phase1aj_customer_status_workflow');
