-- Phase 3aq — premises_checks.site → site_id sync (snapshot cutover)
-- site_id already present (018). Backfill null site_id from free-text site;
-- sync site snapshot from site_profiles. Cleaning/pest/fire already site_id-only.
-- Idempotent.

UPDATE premises_checks p
INNER JOIN site_profiles sp ON (
  LOWER(TRIM(p.site)) = LOWER(TRIM(sp.site_name))
  OR LOWER(TRIM(p.site)) = LOWER(TRIM(COALESCE(sp.site_code,'')))
)
SET p.site_id = sp.id
WHERE p.site_id IS NULL AND p.site IS NOT NULL AND TRIM(p.site) <> '';

UPDATE premises_checks p
INNER JOIN site_profiles sp ON sp.id = p.site_id
SET p.site = sp.site_name
WHERE p.site_id IS NOT NULL AND (p.site IS NULL OR p.site <> sp.site_name);

SET @orphans := (SELECT COUNT(*) FROM premises_checks WHERE site_id IS NOT NULL AND site_id NOT IN (SELECT id FROM site_profiles));
SET @fk := (SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='premises_checks' AND CONSTRAINT_NAME='fk_premises_checks_site');
SET @sql := IF(@orphans=0 AND @fk=0,
  'ALTER TABLE `premises_checks` ADD CONSTRAINT `fk_premises_checks_site` FOREIGN KEY (`site_id`) REFERENCES `site_profiles` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

INSERT IGNORE INTO schema_migrations_applied (migration_key) VALUES ('144_phase3aq_premises_checks_site_sync');
