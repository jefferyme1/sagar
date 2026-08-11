-- Phase 3u — temperature_excursions.site → site_id FK cutover
-- Keeps legacy `site` varchar as display snapshot synced from site_profiles.
-- Does not alter TE disposition / status workflow engines. Idempotent.

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='temperature_excursions' AND COLUMN_NAME='site_id');
SET @sql := IF(@c=0,
  'ALTER TABLE `temperature_excursions` ADD COLUMN `site_id` int unsigned DEFAULT NULL AFTER `site`, ADD KEY `idx_te_site_id` (`site_id`)',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

UPDATE temperature_excursions te
INNER JOIN site_profiles sp ON (
  LOWER(TRIM(te.site)) = LOWER(TRIM(sp.site_name))
  OR LOWER(TRIM(te.site)) = LOWER(TRIM(COALESCE(sp.site_code,'')))
)
SET te.site_id = sp.id
WHERE te.site_id IS NULL AND te.site IS NOT NULL AND TRIM(te.site) <> '';

UPDATE temperature_excursions te
INNER JOIN site_profiles sp ON sp.id = te.site_id
SET te.site = sp.site_name
WHERE te.site_id IS NOT NULL AND (te.site IS NULL OR te.site <> sp.site_name);

SET @orphans := (SELECT COUNT(*) FROM temperature_excursions WHERE site_id IS NOT NULL AND site_id NOT IN (SELECT id FROM site_profiles));
SET @fk := (SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='temperature_excursions' AND CONSTRAINT_NAME='fk_te_site');
SET @sql := IF(@orphans=0 AND @fk=0,
  'ALTER TABLE `temperature_excursions` ADD CONSTRAINT `fk_te_site` FOREIGN KEY (`site_id`) REFERENCES `site_profiles` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

INSERT IGNORE INTO schema_migrations_applied (migration_key) VALUES ('095_phase3u_temperature_excursion_site_fk');
