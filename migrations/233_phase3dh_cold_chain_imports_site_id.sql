-- Phase 3dh / key 233 — cold_chain_imports.site_id → site_profiles
-- Backfill from equipment_assets.site_id, importer primary site, then first active site.
-- SoftLifecycle / TRANSITIONS unchanged. Idempotent.

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='cold_chain_imports' AND COLUMN_NAME='site_id');
SET @sql := IF(@c=0,
  'ALTER TABLE `cold_chain_imports` ADD COLUMN `site_id` int unsigned DEFAULT NULL AFTER `imported_by`, ADD KEY `idx_cci_site_id` (`site_id`)',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

UPDATE cold_chain_imports i
INNER JOIN equipment_assets e ON e.id = i.asset_id AND e.site_id IS NOT NULL
SET i.site_id = e.site_id
WHERE i.site_id IS NULL AND i.asset_id IS NOT NULL;

UPDATE cold_chain_imports i
SET i.site_id = (
  SELECT usa.site_id FROM user_site_assignments usa
  WHERE usa.user_id = i.imported_by AND usa.status='active'
  ORDER BY usa.is_primary DESC, usa.id ASC LIMIT 1
)
WHERE i.site_id IS NULL AND i.imported_by IS NOT NULL;

UPDATE cold_chain_imports i
SET i.site_id = (
  SELECT sp.id FROM site_profiles sp
  WHERE sp.status IN ('active','under_review') OR sp.status IS NULL OR sp.status=''
  ORDER BY sp.id ASC LIMIT 1
)
WHERE i.site_id IS NULL;

SET @orphans := (SELECT COUNT(*) FROM cold_chain_imports WHERE site_id IS NOT NULL AND site_id NOT IN (SELECT id FROM site_profiles));
SET @fk := (SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='cold_chain_imports' AND CONSTRAINT_NAME='fk_cold_chain_imports_site');
SET @sql := IF(@orphans=0 AND @fk=0,
  'ALTER TABLE `cold_chain_imports` ADD CONSTRAINT `fk_cold_chain_imports_site` FOREIGN KEY (`site_id`) REFERENCES `site_profiles` (`id`) ON DELETE SET NULL ON UPDATE CASCADE',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

INSERT IGNORE INTO schema_migrations_applied (migration_key) VALUES ('233_phase3dh_cold_chain_imports_site_id');
