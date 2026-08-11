-- Phase 3ct — cold_chain_import_rows SoftLifecycle soft void
-- status active/void (separate from import_status); void on import SoftLifecycle cascade.
-- Idempotent. Skips if table missing.

SET @t := (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='cold_chain_import_rows');

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='cold_chain_import_rows' AND COLUMN_NAME='status');
SET @sql := IF(@t>0 AND @c=0,
  'ALTER TABLE `cold_chain_import_rows` ADD COLUMN `status` enum(''active'',''void'') NOT NULL DEFAULT ''active'' AFTER `error_message`, ADD KEY `idx_ccir_status` (`status`)',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='cold_chain_import_rows' AND COLUMN_NAME='status_changed_at');
SET @sql := IF(@t>0 AND @c=0,
  'ALTER TABLE `cold_chain_import_rows` ADD COLUMN `status_changed_at` datetime DEFAULT NULL AFTER `status`',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='cold_chain_import_rows' AND COLUMN_NAME='void_reason');
SET @sql := IF(@t>0 AND @c=0,
  'ALTER TABLE `cold_chain_import_rows` ADD COLUMN `void_reason` text DEFAULT NULL AFTER `status_changed_at`',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

INSERT IGNORE INTO schema_migrations_applied (migration_key) VALUES ('214_phase3ct_cold_chain_import_rows_soft_void');
