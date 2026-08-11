-- Phase 3cm — site_profile_activities SoftLifecycle soft void
-- Surrogate id + status active/void; sync soft-voids removed codes (no hard DELETE).
-- Idempotent.

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='site_profile_activities' AND COLUMN_NAME='id');
SET @sql := IF(@c=0,
  'ALTER TABLE `site_profile_activities`
     ADD COLUMN `id` int unsigned NOT NULL AUTO_INCREMENT FIRST,
     DROP PRIMARY KEY,
     ADD PRIMARY KEY (`id`),
     ADD UNIQUE KEY `uq_spa_site_code` (`site_id`,`activity_code`)',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='site_profile_activities' AND COLUMN_NAME='status');
SET @sql := IF(@c=0,
  'ALTER TABLE `site_profile_activities` ADD COLUMN `status` enum(''active'',''void'') NOT NULL DEFAULT ''active'', ADD KEY `idx_spa_status` (`status`)',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='site_profile_activities' AND COLUMN_NAME='status_changed_at');
SET @sql := IF(@c=0,
  'ALTER TABLE `site_profile_activities` ADD COLUMN `status_changed_at` datetime DEFAULT NULL AFTER `status`',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='site_profile_activities' AND COLUMN_NAME='void_reason');
SET @sql := IF(@c=0,
  'ALTER TABLE `site_profile_activities` ADD COLUMN `void_reason` text DEFAULT NULL AFTER `status_changed_at`',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

INSERT IGNORE INTO schema_migrations_applied (migration_key) VALUES ('193_phase3cm_site_profile_activities_soft_void');
