-- Phase 2t — MHRA Inspection status workflow engine
-- Adds status_changed_at. Transitions enforced in app (MhraInspection::TRANSITIONS).
-- Idempotent.

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='mhra_inspections' AND COLUMN_NAME='status_changed_at');
SET @sql := IF(@c=0,
  'ALTER TABLE `mhra_inspections` ADD COLUMN `status_changed_at` datetime DEFAULT NULL AFTER `status`',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

INSERT IGNORE INTO schema_migrations_applied (migration_key) VALUES ('065_phase2t_mhra_inspection_status_workflow');
