-- Phase 3v — temperature_reviews.site → site_id FK cutover
-- Keeps legacy `site` varchar as display snapshot synced from site_profiles.
-- Does not alter Temperature Review status workflow. Idempotent.

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='temperature_reviews' AND COLUMN_NAME='site_id');
SET @sql := IF(@c=0,
  'ALTER TABLE `temperature_reviews` ADD COLUMN `site_id` int unsigned DEFAULT NULL AFTER `site`, ADD KEY `idx_trv_site_id` (`site_id`)',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

UPDATE temperature_reviews tr
INNER JOIN site_profiles sp ON (
  LOWER(TRIM(tr.site)) = LOWER(TRIM(sp.site_name))
  OR LOWER(TRIM(tr.site)) = LOWER(TRIM(COALESCE(sp.site_code,'')))
)
SET tr.site_id = sp.id
WHERE tr.site_id IS NULL AND tr.site IS NOT NULL AND TRIM(tr.site) <> '';

UPDATE temperature_reviews tr
INNER JOIN site_profiles sp ON sp.id = tr.site_id
SET tr.site = sp.site_name
WHERE tr.site_id IS NOT NULL AND (tr.site IS NULL OR tr.site <> sp.site_name);

SET @orphans := (SELECT COUNT(*) FROM temperature_reviews WHERE site_id IS NOT NULL AND site_id NOT IN (SELECT id FROM site_profiles));
SET @fk := (SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='temperature_reviews' AND CONSTRAINT_NAME='fk_trv_site');
SET @sql := IF(@orphans=0 AND @fk=0,
  'ALTER TABLE `temperature_reviews` ADD CONSTRAINT `fk_trv_site` FOREIGN KEY (`site_id`) REFERENCES `site_profiles` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

INSERT IGNORE INTO schema_migrations_applied (migration_key) VALUES ('096_phase3v_temperature_review_site_fk');
