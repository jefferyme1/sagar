-- Phase 3cv — backup_register SoftLifecycle soft void
-- status += void; void_reason; SoftLifecycle::void (no hard DELETE).
-- Idempotent. Skips if table missing.

SET @t := (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='backup_register');

SET @c := (
  SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='backup_register' AND COLUMN_NAME='status' AND COLUMN_TYPE LIKE '%void%'
);
SET @sql := IF(@t>0 AND @c=0,
  'ALTER TABLE `backup_register` MODIFY COLUMN `status` enum(''scheduled'',''completed'',''failed'',''verified'',''void'') NOT NULL DEFAULT ''completed''',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='backup_register' AND COLUMN_NAME='void_reason');
SET @sql := IF(@t>0 AND @c=0,
  'ALTER TABLE `backup_register` ADD COLUMN `void_reason` text DEFAULT NULL AFTER `status_changed_at`',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

INSERT IGNORE INTO schema_migrations_applied (migration_key) VALUES ('216_phase3cv_backup_register_soft_void');
