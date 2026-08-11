-- Phase 3db — temperature_logs.site_id → site_profiles
-- Backfill: location/location_label → site_profiles match OR equipment_assets OR first site.
-- Keep location / location_label as free-text location labels. SoftLifecycle unchanged. Idempotent.

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='temperature_logs' AND COLUMN_NAME='site_id');
SET @sql := IF(@c=0,
  'ALTER TABLE `temperature_logs` ADD COLUMN `site_id` int unsigned DEFAULT NULL AFTER `equipment_id`, ADD KEY `idx_tl_site_id` (`site_id`)',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- Match free-text location_label (or location) to site_profiles name/code
UPDATE temperature_logs tl
INNER JOIN site_profiles sp ON (
  LOWER(TRIM(COALESCE(tl.location_label,''))) = LOWER(TRIM(sp.site_name))
  OR LOWER(TRIM(COALESCE(tl.location_label,''))) = LOWER(TRIM(COALESCE(sp.site_code,'')))
  OR LOWER(TRIM(COALESCE(tl.location,''))) = LOWER(TRIM(sp.site_name))
  OR LOWER(TRIM(COALESCE(tl.location,''))) = LOWER(TRIM(COALESCE(sp.site_code,'')))
)
SET tl.site_id = sp.id
WHERE tl.site_id IS NULL
  AND (
    (tl.location_label IS NOT NULL AND TRIM(tl.location_label) <> '')
    OR (tl.location IS NOT NULL AND TRIM(tl.location) <> '')
  );

-- Match equipment_id text to equipment_assets.asset_tag / id → site_id
UPDATE temperature_logs tl
INNER JOIN equipment_assets ea ON (
  (tl.equipment_id REGEXP '^[0-9]+$' AND ea.id = CAST(tl.equipment_id AS UNSIGNED))
  OR LOWER(TRIM(tl.equipment_id)) = LOWER(TRIM(ea.asset_tag))
)
SET tl.site_id = ea.site_id
WHERE tl.site_id IS NULL
  AND tl.equipment_id IS NOT NULL AND TRIM(tl.equipment_id) <> ''
  AND ea.site_id IS NOT NULL;

-- Recorded-by primary site
UPDATE temperature_logs tl
SET tl.site_id = (
  SELECT usa.site_id FROM user_site_assignments usa
  WHERE usa.user_id = tl.recorded_by AND usa.status='active'
  ORDER BY usa.is_primary DESC, usa.id ASC LIMIT 1
)
WHERE tl.site_id IS NULL AND tl.recorded_by IS NOT NULL;

-- Fallback: first active site
UPDATE temperature_logs tl
SET tl.site_id = (
  SELECT sp.id FROM site_profiles sp
  WHERE sp.status IN ('active','under_review') OR sp.status IS NULL OR sp.status=''
  ORDER BY sp.id ASC LIMIT 1
)
WHERE tl.site_id IS NULL;

SET @orphans := (SELECT COUNT(*) FROM temperature_logs WHERE site_id IS NOT NULL AND site_id NOT IN (SELECT id FROM site_profiles));
SET @fk := (SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='temperature_logs' AND CONSTRAINT_NAME='fk_temperature_logs_site');
SET @sql := IF(@orphans=0 AND @fk=0,
  'ALTER TABLE `temperature_logs` ADD CONSTRAINT `fk_temperature_logs_site` FOREIGN KEY (`site_id`) REFERENCES `site_profiles` (`id`) ON DELETE SET NULL ON UPDATE CASCADE',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

INSERT IGNORE INTO schema_migrations_applied (migration_key) VALUES ('222_phase3db_temperature_logs_site_id');
