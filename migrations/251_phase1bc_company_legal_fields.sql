-- Phase 1bc — Company legal detail fields (wizard step 2).
-- legal_name, company_reg_number, vat_number. Idempotent.

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='company_profiles' AND COLUMN_NAME='legal_name');
SET @sql := IF(@c=0,
  'ALTER TABLE `company_profiles` ADD COLUMN `legal_name` varchar(200) DEFAULT NULL AFTER `company_type`',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='company_profiles' AND COLUMN_NAME='company_reg_number');
SET @sql := IF(@c=0,
  'ALTER TABLE `company_profiles` ADD COLUMN `company_reg_number` varchar(80) DEFAULT NULL AFTER `legal_name`',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='company_profiles' AND COLUMN_NAME='vat_number');
SET @sql := IF(@c=0,
  'ALTER TABLE `company_profiles` ADD COLUMN `vat_number` varchar(80) DEFAULT NULL AFTER `company_reg_number`',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- Backfill legal_name from company_name where empty
UPDATE company_profiles SET legal_name = company_name WHERE legal_name IS NULL OR legal_name = '';

INSERT IGNORE INTO schema_migrations_applied (migration_key) VALUES ('251_phase1bc_company_legal_fields');
