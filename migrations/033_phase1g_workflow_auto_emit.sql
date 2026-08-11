-- Phase 1g+ — mark auto-emitted workflow tasks
-- Idempotent.

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='workflow_tasks' AND COLUMN_NAME='auto_emitted');
SET @s := IF(@c=0,
  'ALTER TABLE `workflow_tasks` ADD COLUMN `auto_emitted` tinyint(1) NOT NULL DEFAULT 0 AFTER `notes`, ADD KEY `idx_wt_auto` (`auto_emitted`)',
  'SELECT 1');
PREPARE stmt FROM @s; EXECUTE stmt; DEALLOCATE PREPARE stmt;

INSERT IGNORE INTO schema_migrations_applied (migration_key) VALUES ('033_phase1g_workflow_auto_emit');
