-- Phase 3bi — Communication Log SoftLifecycle soft void
-- Path remains open→waiting_response→closed; SoftLifecycle void (void not in TRANSITIONS).
-- Adds void to status enum + void_reason. status_changed_at already from 136. Idempotent.

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='communication_logs' AND COLUMN_NAME='status');
SET @sql := IF(@c>0,
  'ALTER TABLE `communication_logs` MODIFY COLUMN `status` enum(''open'',''waiting_response'',''closed'',''void'') NOT NULL DEFAULT ''open''',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='communication_logs' AND COLUMN_NAME='status_changed_at');
SET @sql := IF(@c=0,
  'ALTER TABLE `communication_logs` ADD COLUMN `status_changed_at` datetime DEFAULT NULL AFTER `status`',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='communication_logs' AND COLUMN_NAME='void_reason');
SET @sql := IF(@c=0,
  'ALTER TABLE `communication_logs` ADD COLUMN `void_reason` text DEFAULT NULL AFTER `status_changed_at`',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

INSERT IGNORE INTO schema_migrations_applied (migration_key) VALUES ('171_phase3bi_communication_logs_soft_void');
