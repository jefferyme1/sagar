-- Phase 3bj — Accounts Communication Log SoftLifecycle soft void
-- Path remains open→waiting_response→closed; SoftLifecycle void (void not in TRANSITIONS).
-- Adds void to status enum + void_reason. Ensures status_changed_at. Idempotent.

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='accounts_communication_log' AND COLUMN_NAME='status');
SET @sql := IF(@c>0,
  'ALTER TABLE `accounts_communication_log` MODIFY COLUMN `status` enum(''open'',''waiting_response'',''closed'',''void'') NOT NULL DEFAULT ''open''',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='accounts_communication_log' AND COLUMN_NAME='status_changed_at');
SET @sql := IF(@c=0,
  'ALTER TABLE `accounts_communication_log` ADD COLUMN `status_changed_at` datetime DEFAULT NULL AFTER `status`',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='accounts_communication_log' AND COLUMN_NAME='void_reason');
SET @sql := IF(@c=0,
  'ALTER TABLE `accounts_communication_log` ADD COLUMN `void_reason` text DEFAULT NULL AFTER `status_changed_at`',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

INSERT IGNORE INTO schema_migrations_applied (migration_key) VALUES ('172_phase3bj_accounts_communication_log_soft_void');
