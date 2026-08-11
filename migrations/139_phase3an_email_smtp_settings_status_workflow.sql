-- Phase 3an — Email SMTP settings status workflow engine
-- Path: not_configured→configured↔disabled. No SoftLifecycle void (not in enum).
-- Passwords never stored/logged here (Secure Credentials). Idempotent.

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='email_smtp_settings' AND COLUMN_NAME='status_changed_at');
SET @sql := IF(@c=0,
  'ALTER TABLE `email_smtp_settings` ADD COLUMN `status_changed_at` datetime DEFAULT NULL AFTER `status`',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

INSERT IGNORE INTO schema_migrations_applied (migration_key) VALUES ('139_phase3an_email_smtp_settings_status_workflow');
