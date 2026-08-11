-- Phase 3y — equipment_assets.site → site_id sync (snapshot cutover)
-- site_id already present (032). Backfill null site_id from site name/code;
-- sync site snapshot from site_profiles. Idempotent.

UPDATE equipment_assets e
INNER JOIN site_profiles sp ON (
  LOWER(TRIM(e.site)) = LOWER(TRIM(sp.site_name))
  OR LOWER(TRIM(e.site)) = LOWER(TRIM(COALESCE(sp.site_code,'')))
)
SET e.site_id = sp.id
WHERE e.site_id IS NULL AND e.site IS NOT NULL AND TRIM(e.site) <> '';

UPDATE equipment_assets e
INNER JOIN site_profiles sp ON sp.id = e.site_id
SET e.site = sp.site_name
WHERE e.site_id IS NOT NULL AND (e.site IS NULL OR e.site <> sp.site_name);

SET @orphans := (SELECT COUNT(*) FROM equipment_assets WHERE site_id IS NOT NULL AND site_id NOT IN (SELECT id FROM site_profiles));
SET @fk := (SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='equipment_assets' AND CONSTRAINT_NAME='fk_equipment_assets_site');
SET @sql := IF(@orphans=0 AND @fk=0,
  'ALTER TABLE `equipment_assets` ADD CONSTRAINT `fk_equipment_assets_site` FOREIGN KEY (`site_id`) REFERENCES `site_profiles` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

INSERT IGNORE INTO schema_migrations_applied (migration_key) VALUES ('103_phase3y_equipment_site_sync');
