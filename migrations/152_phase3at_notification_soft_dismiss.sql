-- Phase 3at — Notification soft dismiss harden
-- Soft-delete via is_dismissed (no hard delete). Optional dismiss_reason.
-- Conceptual TRANSITIONS: unread→read (is_read/read_at); active→dismissed (is_dismissed/dismissed_at).
-- Idempotent.

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='notifications' AND COLUMN_NAME='dismissed_at');
SET @sql := IF(@c=0,
  'ALTER TABLE `notifications` ADD COLUMN `dismissed_at` datetime DEFAULT NULL AFTER `read_at`',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='notifications' AND COLUMN_NAME='dismiss_reason');
SET @sql := IF(@c=0,
  'ALTER TABLE `notifications` ADD COLUMN `dismiss_reason` text DEFAULT NULL AFTER `dismissed_at`',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

INSERT IGNORE INTO schema_migrations_applied (migration_key) VALUES ('152_phase3at_notification_soft_dismiss');
