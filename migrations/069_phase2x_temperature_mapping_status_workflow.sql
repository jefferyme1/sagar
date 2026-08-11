-- Phase 2x — Temperature Mapping status workflow engine
-- Adds status_changed_at. Transitions enforced in app (TemperatureMapping::TRANSITIONS).
-- Idempotent. Remapping interval remains risk/SOP-based (not a universal MHRA 6-month rule).

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='temperature_mappings' AND COLUMN_NAME='status_changed_at');
SET @sql := IF(@c=0,
  'ALTER TABLE `temperature_mappings` ADD COLUMN `status_changed_at` datetime DEFAULT NULL AFTER `status`',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

INSERT IGNORE INTO schema_migrations_applied (migration_key) VALUES ('069_phase2x_temperature_mapping_status_workflow');
