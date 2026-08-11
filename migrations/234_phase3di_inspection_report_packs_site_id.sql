-- Phase 3di / key 234 — inspection_report_packs.site_id → site_profiles
-- Backfill from mhra_inspections.site_id, creator primary, then first active site.
-- SoftLifecycle / TRANSITIONS unchanged. Idempotent.

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='inspection_report_packs' AND COLUMN_NAME='site_id');
SET @sql := IF(@c=0,
  'ALTER TABLE `inspection_report_packs` ADD COLUMN `site_id` int unsigned DEFAULT NULL AFTER `created_by`, ADD KEY `idx_irp_site_id` (`site_id`)',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

UPDATE inspection_report_packs ip
INNER JOIN mhra_inspections mi ON mi.id = ip.mhra_inspection_id AND mi.site_id IS NOT NULL
SET ip.site_id = mi.site_id
WHERE ip.site_id IS NULL AND ip.mhra_inspection_id IS NOT NULL;

UPDATE inspection_report_packs ip
SET ip.site_id = (
  SELECT usa.site_id FROM user_site_assignments usa
  WHERE usa.user_id = ip.created_by AND usa.status='active'
  ORDER BY usa.is_primary DESC, usa.id ASC LIMIT 1
)
WHERE ip.site_id IS NULL AND ip.created_by IS NOT NULL;

UPDATE inspection_report_packs ip
SET ip.site_id = (
  SELECT sp.id FROM site_profiles sp
  WHERE sp.status IN ('active','under_review') OR sp.status IS NULL OR sp.status=''
  ORDER BY sp.id ASC LIMIT 1
)
WHERE ip.site_id IS NULL;

SET @orphans := (SELECT COUNT(*) FROM inspection_report_packs WHERE site_id IS NOT NULL AND site_id NOT IN (SELECT id FROM site_profiles));
SET @fk := (SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='inspection_report_packs' AND CONSTRAINT_NAME='fk_inspection_report_packs_site');
SET @sql := IF(@orphans=0 AND @fk=0,
  'ALTER TABLE `inspection_report_packs` ADD CONSTRAINT `fk_inspection_report_packs_site` FOREIGN KEY (`site_id`) REFERENCES `site_profiles` (`id`) ON DELETE SET NULL ON UPDATE CASCADE',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

INSERT IGNORE INTO schema_migrations_applied (migration_key) VALUES ('234_phase3di_inspection_report_packs_site_id');
