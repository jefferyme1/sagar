-- Phase 1aq — emergency_contacts.site → site_id sync (snapshot cutover)
-- site_id already present. Backfill null site_id from free-text site;
-- sync site snapshot from site_profiles. Optional FK when orphans=0.
-- No status column — SoftLifecycle void not applicable.
-- Idempotent.

UPDATE emergency_contacts ec
INNER JOIN site_profiles sp ON (
  LOWER(TRIM(ec.site)) = LOWER(TRIM(sp.site_name))
  OR LOWER(TRIM(ec.site)) = LOWER(TRIM(COALESCE(sp.site_code,'')))
)
SET ec.site_id = sp.id
WHERE ec.site_id IS NULL AND ec.site IS NOT NULL AND TRIM(ec.site) <> '';

UPDATE emergency_contacts ec
INNER JOIN site_profiles sp ON sp.id = ec.site_id
SET ec.site = sp.site_name
WHERE ec.site_id IS NOT NULL AND (ec.site IS NULL OR ec.site <> sp.site_name);

SET @orphans := (SELECT COUNT(*) FROM emergency_contacts WHERE site_id IS NOT NULL AND site_id NOT IN (SELECT id FROM site_profiles));
SET @fk := (SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='emergency_contacts' AND CONSTRAINT_NAME='fk_emergency_contacts_site');
SET @sql := IF(@orphans=0 AND @fk=0,
  'ALTER TABLE `emergency_contacts` ADD CONSTRAINT `fk_emergency_contacts_site` FOREIGN KEY (`site_id`) REFERENCES `site_profiles` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

INSERT IGNORE INTO schema_migrations_applied (migration_key) VALUES ('146_phase1aq_emergency_contact_site_sync');
