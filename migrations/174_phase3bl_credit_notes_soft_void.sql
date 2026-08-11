-- Phase 3bl — Credit Notes SoftLifecycle soft void harden
-- status already includes void (draft/issued/sent_to_accountant/void).
-- Ensures void_reason + status_changed_at (also from 082). No line-items table.
-- SoftLifecycle void; hard delete blocked in app. Idempotent.

SET @c := (
  SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='credit_notes' AND COLUMN_NAME='status' AND COLUMN_TYPE LIKE '%void%'
);
SET @sql := IF(@c=0,
  'ALTER TABLE `credit_notes` MODIFY COLUMN `status` enum(''draft'',''issued'',''sent_to_accountant'',''void'') NOT NULL DEFAULT ''draft''',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='credit_notes' AND COLUMN_NAME='status_changed_at');
SET @sql := IF(@c=0,
  'ALTER TABLE `credit_notes` ADD COLUMN `status_changed_at` datetime DEFAULT NULL AFTER `status`',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='credit_notes' AND COLUMN_NAME='void_reason');
SET @sql := IF(@c=0,
  'ALTER TABLE `credit_notes` ADD COLUMN `void_reason` text DEFAULT NULL AFTER `status_changed_at`',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

INSERT IGNORE INTO schema_migrations_applied (migration_key) VALUES ('174_phase3bl_credit_notes_soft_void');
