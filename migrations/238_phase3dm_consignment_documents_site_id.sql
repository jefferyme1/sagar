-- Phase 3dm / key 238 — consignment_documents.site_id → site_profiles
-- Backfill from dispatches.site_id, issuer primary, then first active site.
-- SoftLifecycle / TRANSITIONS unchanged. Idempotent.

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='consignment_documents' AND COLUMN_NAME='site_id');
SET @sql := IF(@c=0,
  'ALTER TABLE `consignment_documents` ADD COLUMN `site_id` int unsigned DEFAULT NULL AFTER `issued_by`, ADD KEY `idx_cd_site_id` (`site_id`)',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

UPDATE consignment_documents cd
INNER JOIN dispatches d ON d.id = cd.dispatch_id AND d.site_id IS NOT NULL
SET cd.site_id = d.site_id
WHERE cd.site_id IS NULL;

UPDATE consignment_documents cd
SET cd.site_id = (
  SELECT usa.site_id FROM user_site_assignments usa
  WHERE usa.user_id = cd.issued_by AND usa.status='active'
  ORDER BY usa.is_primary DESC, usa.id ASC LIMIT 1
)
WHERE cd.site_id IS NULL AND cd.issued_by IS NOT NULL;

UPDATE consignment_documents cd
SET cd.site_id = (
  SELECT sp.id FROM site_profiles sp
  WHERE sp.status IN ('active','under_review') OR sp.status IS NULL OR sp.status=''
  ORDER BY sp.id ASC LIMIT 1
)
WHERE cd.site_id IS NULL;

SET @orphans := (SELECT COUNT(*) FROM consignment_documents WHERE site_id IS NOT NULL AND site_id NOT IN (SELECT id FROM site_profiles));
SET @fk := (SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='consignment_documents' AND CONSTRAINT_NAME='fk_consignment_documents_site');
SET @sql := IF(@orphans=0 AND @fk=0,
  'ALTER TABLE `consignment_documents` ADD CONSTRAINT `fk_consignment_documents_site` FOREIGN KEY (`site_id`) REFERENCES `site_profiles` (`id`) ON DELETE SET NULL ON UPDATE CASCADE',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

INSERT IGNORE INTO schema_migrations_applied (migration_key) VALUES ('238_phase3dm_consignment_documents_site_id');
