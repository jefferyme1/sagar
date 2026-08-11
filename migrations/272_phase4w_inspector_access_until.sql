-- Phase 4w — Time-boxed inspector portal access
-- Nullable date: when set and past, inspector role is blocked from Inspector Portal.
-- Idempotent.

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='users' AND COLUMN_NAME='inspector_access_until');
SET @sql := IF(@c=0,
  'ALTER TABLE `users` ADD COLUMN `inspector_access_until` date DEFAULT NULL COMMENT ''Optional end date for inspector portal access'' AFTER `role`',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

INSERT IGNORE INTO schema_migrations_applied (migration_key)
VALUES ('272_phase4w_inspector_access_until');
