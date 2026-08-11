-- Phase 1bb — Company type on company_profiles (wizard step 1).
-- Enum: wholesale, pharmacy, hospital, clinic, manufacturer, distributor, other.
-- Idempotent.

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='company_profiles' AND COLUMN_NAME='company_type');
SET @sql := IF(@c=0,
  'ALTER TABLE `company_profiles` ADD COLUMN `company_type` enum(''wholesale'',''pharmacy'',''hospital'',''clinic'',''manufacturer'',''distributor'',''other'') NOT NULL DEFAULT ''wholesale'' AFTER `company_name`',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

INSERT IGNORE INTO schema_migrations_applied (migration_key) VALUES ('250_phase1bb_company_type');
