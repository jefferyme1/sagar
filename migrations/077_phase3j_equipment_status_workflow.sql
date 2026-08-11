-- Phase 3j — Premises Equipment (equipment_assets) status workflow engine
-- Adds status_changed_at. Transitions enforced in app (PremisesEquipment::TRANSITIONS).
-- No void enum — hard delete disabled; terminal statuses removed/sold/replaced. Idempotent.

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='equipment_assets' AND COLUMN_NAME='status_changed_at');
SET @sql := IF(@c=0,
  'ALTER TABLE `equipment_assets` ADD COLUMN `status_changed_at` datetime DEFAULT NULL AFTER `status`',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

INSERT IGNORE INTO schema_migrations_applied (migration_key) VALUES ('077_phase3j_equipment_status_workflow');
