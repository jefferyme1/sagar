-- Phase 1as — DROP legacy pest/fire free-text columns on site_profiles
-- Source of truth is site_contractor_assignments (Phase 1p/1ar). Idempotent.

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='site_profiles' AND COLUMN_NAME='pest_control_contractor');
SET @sql := IF(@c>0,
  'ALTER TABLE `site_profiles` DROP COLUMN `pest_control_contractor`',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='site_profiles' AND COLUMN_NAME='fire_safety_contractor');
SET @sql := IF(@c>0,
  'ALTER TABLE `site_profiles` DROP COLUMN `fire_safety_contractor`',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

INSERT IGNORE INTO schema_migrations_applied (migration_key) VALUES ('150_phase1as_drop_site_pest_fire_freetext');
