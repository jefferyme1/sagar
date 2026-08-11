-- Phase 3aj — Email Reminder status workflow engine
-- Path: queued→dry_run|sent|failed; dry_run→queued|sent|failed; failed→queued.
-- SoftLifecycle cancel (not void — cancelled is in enum). No SMTP send in this module.
-- Idempotent.

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='email_reminders' AND COLUMN_NAME='status_changed_at');
SET @sql := IF(@c=0,
  'ALTER TABLE `email_reminders` ADD COLUMN `status_changed_at` datetime DEFAULT NULL AFTER `status`',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

INSERT IGNORE INTO schema_migrations_applied (migration_key) VALUES ('127_phase3aj_email_reminder_status_workflow');
