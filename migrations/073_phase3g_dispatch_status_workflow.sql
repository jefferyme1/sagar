-- Phase 3g — Dispatch status workflow engine
-- Adds status_changed_at. Transitions enforced in app (Dispatch::TRANSITIONS).
-- Idempotent.

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='dispatches' AND COLUMN_NAME='status_changed_at');
SET @sql := IF(@c=0,
  'ALTER TABLE `dispatches` ADD COLUMN `status_changed_at` datetime DEFAULT NULL AFTER `status`',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

INSERT IGNORE INTO schema_migrations_applied (migration_key) VALUES ('073_phase3g_dispatch_status_workflow');
