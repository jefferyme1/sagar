-- Phase 4g — Validation Pack status_changed_at harden
-- validation_packs already has TRANSITIONS + advanceStatus UI; stamp timestamp on advance.
-- Idempotent.

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='validation_packs' AND COLUMN_NAME='status_changed_at');
SET @sql := IF(@c=0,
  'ALTER TABLE `validation_packs` ADD COLUMN `status_changed_at` datetime DEFAULT NULL AFTER `status`',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

INSERT IGNORE INTO schema_migrations_applied (migration_key) VALUES ('132_phase4g_validation_pack_status_changed_at');
