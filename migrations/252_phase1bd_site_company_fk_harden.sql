-- Phase 1bd — Sites belong to company: ensure company_id column + index + FK.
-- Does not force NOT NULL (legacy rows may lack company). Idempotent.

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='site_profiles' AND COLUMN_NAME='company_id');
SET @sql := IF(@c=0,
  'ALTER TABLE `site_profiles` ADD COLUMN `company_id` int unsigned DEFAULT NULL AFTER `id`, ADD KEY `idx_site_company` (`company_id`)',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- Backfill orphan sites to first company when possible
UPDATE site_profiles sp
SET sp.company_id = (SELECT MIN(id) FROM company_profiles)
WHERE sp.company_id IS NULL
  AND EXISTS (SELECT 1 FROM company_profiles LIMIT 1);

-- Add FK if missing
SET @fk := (
  SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS
  WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='site_profiles'
    AND CONSTRAINT_TYPE='FOREIGN KEY' AND CONSTRAINT_NAME='fk_site_profiles_company'
);
SET @sql := IF(@fk=0,
  'ALTER TABLE `site_profiles` ADD CONSTRAINT `fk_site_profiles_company` FOREIGN KEY (`company_id`) REFERENCES `company_profiles` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

INSERT IGNORE INTO schema_migrations_applied (migration_key) VALUES ('252_phase1bd_site_company_fk_harden');
