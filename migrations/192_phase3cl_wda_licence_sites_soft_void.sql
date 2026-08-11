-- Phase 3cl — wda_licence_sites SoftLifecycle soft void
-- Surrogate id + status active/void; sync soft-voids removed sites (no hard DELETE).
-- Idempotent.

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='wda_licence_sites' AND COLUMN_NAME='id');
SET @sql := IF(@c=0,
  'ALTER TABLE `wda_licence_sites`
     ADD COLUMN `id` int unsigned NOT NULL AUTO_INCREMENT FIRST,
     DROP PRIMARY KEY,
     ADD PRIMARY KEY (`id`),
     ADD UNIQUE KEY `uq_wda_lic_site` (`licence_id`,`site_id`)',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='wda_licence_sites' AND COLUMN_NAME='status');
SET @sql := IF(@c=0,
  'ALTER TABLE `wda_licence_sites` ADD COLUMN `status` enum(''active'',''void'') NOT NULL DEFAULT ''active'', ADD KEY `idx_wls_status` (`status`)',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='wda_licence_sites' AND COLUMN_NAME='status_changed_at');
SET @sql := IF(@c=0,
  'ALTER TABLE `wda_licence_sites` ADD COLUMN `status_changed_at` datetime DEFAULT NULL AFTER `status`',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='wda_licence_sites' AND COLUMN_NAME='void_reason');
SET @sql := IF(@c=0,
  'ALTER TABLE `wda_licence_sites` ADD COLUMN `void_reason` text DEFAULT NULL AFTER `status_changed_at`',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

INSERT IGNORE INTO schema_migrations_applied (migration_key) VALUES ('192_phase3cl_wda_licence_sites_soft_void');
