-- Phase 1al — Transport / 3PL provider approval status workflow
-- Column is approval_status (not status). Path: pending→approved|conditional|rejected;
-- approved/conditional↔suspended; →inactive; SoftLifecycle void. Idempotent.

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='transport_providers' AND COLUMN_NAME='approval_status' AND COLUMN_TYPE LIKE '%void%');
SET @sql := IF(@c=0,
  'ALTER TABLE `transport_providers` MODIFY COLUMN `approval_status` enum(''pending'',''approved'',''conditional'',''suspended'',''rejected'',''inactive'',''void'') NOT NULL DEFAULT ''pending''',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='transport_providers' AND COLUMN_NAME='status_changed_at');
SET @sql := IF(@c=0,
  'ALTER TABLE `transport_providers` ADD COLUMN `status_changed_at` datetime DEFAULT NULL AFTER `approval_status`',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='transport_providers' AND COLUMN_NAME='void_reason');
SET @sql := IF(@c=0,
  'ALTER TABLE `transport_providers` ADD COLUMN `void_reason` text DEFAULT NULL AFTER `status_changed_at`',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

INSERT IGNORE INTO schema_migrations_applied (migration_key) VALUES ('130_phase1al_transport_provider_status_workflow');
