-- Phase 3dc — temperature_mappings.site_id → site_profiles
-- Backfill from equipment_assets.site_id via asset_id, then first active site.
-- SoftLifecycle / TRANSITIONS unchanged. Idempotent.

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='temperature_mappings' AND COLUMN_NAME='site_id');
SET @sql := IF(@c=0,
  'ALTER TABLE `temperature_mappings` ADD COLUMN `site_id` int unsigned DEFAULT NULL AFTER `created_by`, ADD KEY `idx_tm_site_id` (`site_id`)',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

UPDATE temperature_mappings tm
INNER JOIN equipment_assets ea ON ea.id = tm.asset_id AND ea.site_id IS NOT NULL
SET tm.site_id = ea.site_id
WHERE tm.site_id IS NULL AND tm.asset_id IS NOT NULL;

UPDATE temperature_mappings tm
SET tm.site_id = (
  SELECT usa.site_id FROM user_site_assignments usa
  WHERE usa.user_id = tm.created_by AND usa.status='active'
  ORDER BY usa.is_primary DESC, usa.id ASC LIMIT 1
)
WHERE tm.site_id IS NULL AND tm.created_by IS NOT NULL;

UPDATE temperature_mappings tm
SET tm.site_id = (
  SELECT sp.id FROM site_profiles sp
  WHERE sp.status IN ('active','under_review') OR sp.status IS NULL OR sp.status=''
  ORDER BY sp.id ASC LIMIT 1
)
WHERE tm.site_id IS NULL;

SET @orphans := (SELECT COUNT(*) FROM temperature_mappings WHERE site_id IS NOT NULL AND site_id NOT IN (SELECT id FROM site_profiles));
SET @fk := (SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='temperature_mappings' AND CONSTRAINT_NAME='fk_temperature_mappings_site');
SET @sql := IF(@orphans=0 AND @fk=0,
  'ALTER TABLE `temperature_mappings` ADD CONSTRAINT `fk_temperature_mappings_site` FOREIGN KEY (`site_id`) REFERENCES `site_profiles` (`id`) ON DELETE SET NULL ON UPDATE CASCADE',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

INSERT IGNORE INTO schema_migrations_applied (migration_key) VALUES ('223_phase3dc_temperature_mappings_site_id');
