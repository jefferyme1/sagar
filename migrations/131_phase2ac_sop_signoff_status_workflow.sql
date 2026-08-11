-- Phase 2ac — SOP Read & Sign status workflow engine
-- Statuses already: pending, completed, overdue, void.
-- Adds status_changed_at + void_reason. Transitions enforced in Training::SIGNOFF_TRANSITIONS.
-- SoftLifecycle void. Signature profile / e-sign rules unchanged. Idempotent.

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='sop_signoffs' AND COLUMN_NAME='status_changed_at');
SET @sql := IF(@c=0,
  'ALTER TABLE `sop_signoffs` ADD COLUMN `status_changed_at` datetime DEFAULT NULL AFTER `status`',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='sop_signoffs' AND COLUMN_NAME='void_reason');
SET @sql := IF(@c=0,
  'ALTER TABLE `sop_signoffs` ADD COLUMN `void_reason` text DEFAULT NULL AFTER `status_changed_at`',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

INSERT IGNORE INTO schema_migrations_applied (migration_key) VALUES ('131_phase2ac_sop_signoff_status_workflow');
