-- Phase 3c — Site compliance site FKs + void_reason
-- Idempotent. Adds site_id to premises/cleaning/pest/fire; backfills from site_profiles.

-- premises_checks.site_id
SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='premises_checks' AND COLUMN_NAME='site_id');
SET @s := IF(@c=0, 'ALTER TABLE `premises_checks` ADD COLUMN `site_id` int(10) UNSIGNED DEFAULT NULL AFTER `site`, ADD KEY `idx_pc_site` (`site_id`)', 'SELECT 1');
PREPARE stmt FROM @s; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='premises_checks' AND COLUMN_NAME='void_reason');
SET @s := IF(@c=0, 'ALTER TABLE `premises_checks` ADD COLUMN `void_reason` text DEFAULT NULL AFTER `status`', 'SELECT 1');
PREPARE stmt FROM @s; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- cleaning_logs.site_id
SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='cleaning_logs' AND COLUMN_NAME='site_id');
SET @s := IF(@c=0, 'ALTER TABLE `cleaning_logs` ADD COLUMN `site_id` int(10) UNSIGNED DEFAULT NULL AFTER `log_number`, ADD KEY `idx_cl_site` (`site_id`)', 'SELECT 1');
PREPARE stmt FROM @s; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='cleaning_logs' AND COLUMN_NAME='void_reason');
SET @s := IF(@c=0, 'ALTER TABLE `cleaning_logs` ADD COLUMN `void_reason` text DEFAULT NULL AFTER `status`', 'SELECT 1');
PREPARE stmt FROM @s; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- pest_control_logs.site_id
SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='pest_control_logs' AND COLUMN_NAME='site_id');
SET @s := IF(@c=0, 'ALTER TABLE `pest_control_logs` ADD COLUMN `site_id` int(10) UNSIGNED DEFAULT NULL AFTER `log_number`, ADD KEY `idx_pcl_site` (`site_id`)', 'SELECT 1');
PREPARE stmt FROM @s; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='pest_control_logs' AND COLUMN_NAME='void_reason');
SET @s := IF(@c=0, 'ALTER TABLE `pest_control_logs` ADD COLUMN `void_reason` text DEFAULT NULL AFTER `status`', 'SELECT 1');
PREPARE stmt FROM @s; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- fire_safety_records.site_id
SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='fire_safety_records' AND COLUMN_NAME='site_id');
SET @s := IF(@c=0, 'ALTER TABLE `fire_safety_records` ADD COLUMN `site_id` int(10) UNSIGNED DEFAULT NULL AFTER `record_number`, ADD KEY `idx_fs_site` (`site_id`)', 'SELECT 1');
PREPARE stmt FROM @s; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='fire_safety_records' AND COLUMN_NAME='void_reason');
SET @s := IF(@c=0, 'ALTER TABLE `fire_safety_records` ADD COLUMN `void_reason` text DEFAULT NULL AFTER `status`', 'SELECT 1');
PREPARE stmt FROM @s; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- Backfill premises_checks from free-text site name
UPDATE premises_checks pc
JOIN site_profiles sp ON sp.site_name = pc.site
SET pc.site_id = sp.id
WHERE pc.site_id IS NULL AND pc.site IS NOT NULL AND pc.site <> '';

-- Default remaining rows to first site profile if only orphan text
UPDATE premises_checks
SET site_id = (SELECT id FROM site_profiles ORDER BY id LIMIT 1)
WHERE site_id IS NULL;

UPDATE cleaning_logs
SET site_id = (SELECT id FROM site_profiles ORDER BY id LIMIT 1)
WHERE site_id IS NULL;

UPDATE pest_control_logs
SET site_id = (SELECT id FROM site_profiles ORDER BY id LIMIT 1)
WHERE site_id IS NULL;

UPDATE fire_safety_records
SET site_id = (SELECT id FROM site_profiles ORDER BY id LIMIT 1)
WHERE site_id IS NULL;

-- Sync premises free-text snapshot from profile when site_id set
UPDATE premises_checks pc
JOIN site_profiles sp ON sp.id = pc.site_id
SET pc.site = sp.site_name
WHERE pc.site_id IS NOT NULL;

INSERT IGNORE INTO schema_migrations_applied (migration_key) VALUES ('018_phase3c_site_compliance_fks');
