-- Phase 2be — SOP revision change pack fields (why / what / who / scope / training / CC link)
-- Stored on sops (version row carries the change pack for that revision).
-- Idempotent.

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='sops' AND COLUMN_NAME='why_change');
SET @sql := IF(@c=0,
  'ALTER TABLE `sops` ADD COLUMN `why_change` text DEFAULT NULL AFTER `change_history`',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='sops' AND COLUMN_NAME='what_changed');
SET @sql := IF(@c=0,
  'ALTER TABLE `sops` ADD COLUMN `what_changed` text DEFAULT NULL AFTER `why_change`',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='sops' AND COLUMN_NAME='who_affected');
SET @sql := IF(@c=0,
  'ALTER TABLE `sops` ADD COLUMN `who_affected` text DEFAULT NULL AFTER `what_changed`',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='sops' AND COLUMN_NAME='change_scope');
SET @sql := IF(@c=0,
  'ALTER TABLE `sops` ADD COLUMN `change_scope` enum(''version_only'',''bundle'') DEFAULT NULL AFTER `who_affected`',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='sops' AND COLUMN_NAME='training_impact');
SET @sql := IF(@c=0,
  'ALTER TABLE `sops` ADD COLUMN `training_impact` text DEFAULT NULL AFTER `change_scope`',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='sops' AND COLUMN_NAME='linked_change_control_id');
SET @sql := IF(@c=0,
  'ALTER TABLE `sops` ADD COLUMN `linked_change_control_id` int unsigned DEFAULT NULL AFTER `training_impact`, ADD KEY `idx_sop_linked_cc` (`linked_change_control_id`)',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

INSERT IGNORE INTO schema_migrations_applied (migration_key) VALUES ('260_phase2be_sop_change_pack');
