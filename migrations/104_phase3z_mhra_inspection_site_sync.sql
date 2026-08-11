-- Phase 3z — mhra_inspections.site → site_id sync (snapshot cutover)
-- site_id already present (030). Backfill null site_id from site name/code;
-- sync site snapshot from site_profiles. Does not alter TRANSITIONS / e-sign close.
-- Idempotent.

UPDATE mhra_inspections m
INNER JOIN site_profiles sp ON (
  LOWER(TRIM(m.site)) = LOWER(TRIM(sp.site_name))
  OR LOWER(TRIM(m.site)) = LOWER(TRIM(COALESCE(sp.site_code,'')))
)
SET m.site_id = sp.id
WHERE m.site_id IS NULL AND m.site IS NOT NULL AND TRIM(m.site) <> '';

UPDATE mhra_inspections m
INNER JOIN site_profiles sp ON sp.id = m.site_id
SET m.site = sp.site_name
WHERE m.site_id IS NOT NULL AND (m.site IS NULL OR m.site <> sp.site_name);

SET @orphans := (SELECT COUNT(*) FROM mhra_inspections WHERE site_id IS NOT NULL AND site_id NOT IN (SELECT id FROM site_profiles));
SET @fk := (SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='mhra_inspections' AND CONSTRAINT_NAME='fk_mhra_inspections_site');
SET @sql := IF(@orphans=0 AND @fk=0,
  'ALTER TABLE `mhra_inspections` ADD CONSTRAINT `fk_mhra_inspections_site` FOREIGN KEY (`site_id`) REFERENCES `site_profiles` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

INSERT IGNORE INTO schema_migrations_applied (migration_key) VALUES ('104_phase3z_mhra_inspection_site_sync');
