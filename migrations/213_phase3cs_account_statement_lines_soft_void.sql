-- Phase 3cs — account_statement_lines SoftLifecycle soft void
-- status active/void; void with parent statement (no hard DELETE).
-- Idempotent. Skips if table missing.

SET @t := (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='account_statement_lines');

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='account_statement_lines' AND COLUMN_NAME='status');
SET @sql := IF(@t>0 AND @c=0,
  'ALTER TABLE `account_statement_lines` ADD COLUMN `status` enum(''active'',''void'') NOT NULL DEFAULT ''active'' AFTER `credit`, ADD KEY `idx_asl_status` (`status`)',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='account_statement_lines' AND COLUMN_NAME='status_changed_at');
SET @sql := IF(@t>0 AND @c=0,
  'ALTER TABLE `account_statement_lines` ADD COLUMN `status_changed_at` datetime DEFAULT NULL AFTER `status`',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='account_statement_lines' AND COLUMN_NAME='void_reason');
SET @sql := IF(@t>0 AND @c=0,
  'ALTER TABLE `account_statement_lines` ADD COLUMN `void_reason` text DEFAULT NULL AFTER `status_changed_at`',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

INSERT IGNORE INTO schema_migrations_applied (migration_key) VALUES ('213_phase3cs_account_statement_lines_soft_void');
