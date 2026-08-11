-- Phase 3bd — DROP free-text `site` VARCHAR snapshots (batch 2)
-- Source of truth is site_id → site_profiles. Idempotent.
-- Does NOT touch search_index.site.

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='training_matrix' AND COLUMN_NAME='site');
SET @sql := IF(@c>0, 'ALTER TABLE `training_matrix` DROP COLUMN `site`', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='emergency_contacts' AND COLUMN_NAME='site');
SET @sql := IF(@c>0, 'ALTER TABLE `emergency_contacts` DROP COLUMN `site`', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='mhra_inspections' AND COLUMN_NAME='site');
SET @sql := IF(@c>0, 'ALTER TABLE `mhra_inspections` DROP COLUMN `site`', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='equipment_assets' AND COLUMN_NAME='site');
SET @sql := IF(@c>0, 'ALTER TABLE `equipment_assets` DROP COLUMN `site`', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

INSERT IGNORE INTO schema_migrations_applied (migration_key) VALUES ('162_phase3bd_drop_site_varchar_batch2');
