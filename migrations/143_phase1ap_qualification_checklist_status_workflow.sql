-- Phase 1ap — Qualification checklist item status workflow
-- Statuses already: not_started, received, verified, overdue, na.
-- Adds status_changed_at for advanceChecklistItemStatus. Idempotent.

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='qualification_checklist_items' AND COLUMN_NAME='status_changed_at');
SET @sql := IF(@c=0,
  'ALTER TABLE `qualification_checklist_items` ADD COLUMN `status_changed_at` datetime DEFAULT NULL AFTER `status`',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- Ensure enum includes full set (no-op if already present)
SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='qualification_checklist_items' AND COLUMN_NAME='status' AND COLUMN_TYPE LIKE '%overdue%' AND COLUMN_TYPE LIKE '%na%');
SET @sql := IF(@c=0,
  'ALTER TABLE `qualification_checklist_items` MODIFY COLUMN `status` enum(''not_started'',''received'',''verified'',''overdue'',''na'') NOT NULL DEFAULT ''not_started''',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

INSERT IGNORE INTO schema_migrations_applied (migration_key) VALUES ('143_phase1ap_qualification_checklist_status_workflow');
