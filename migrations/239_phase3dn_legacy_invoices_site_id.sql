-- Phase 3dn / key 239 — legacy invoices.site_id → site_profiles
-- Backfill from creator primary site, then first active site.
-- SoftLifecycle / TRANSITIONS unchanged. Idempotent.

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='invoices' AND COLUMN_NAME='site_id');
SET @sql := IF(@c=0,
  'ALTER TABLE `invoices` ADD COLUMN `site_id` int unsigned DEFAULT NULL AFTER `created_by`, ADD KEY `idx_inv_site_id` (`site_id`)',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

UPDATE invoices i
SET i.site_id = (
  SELECT usa.site_id FROM user_site_assignments usa
  WHERE usa.user_id = i.created_by AND usa.status='active'
  ORDER BY usa.is_primary DESC, usa.id ASC LIMIT 1
)
WHERE i.site_id IS NULL AND i.created_by IS NOT NULL;

UPDATE invoices i
SET i.site_id = (
  SELECT sp.id FROM site_profiles sp
  WHERE sp.status IN ('active','under_review') OR sp.status IS NULL OR sp.status=''
  ORDER BY sp.id ASC LIMIT 1
)
WHERE i.site_id IS NULL;

SET @orphans := (SELECT COUNT(*) FROM invoices WHERE site_id IS NOT NULL AND site_id NOT IN (SELECT id FROM site_profiles));
SET @fk := (SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='invoices' AND CONSTRAINT_NAME='fk_invoices_site');
SET @sql := IF(@orphans=0 AND @fk=0,
  'ALTER TABLE `invoices` ADD CONSTRAINT `fk_invoices_site` FOREIGN KEY (`site_id`) REFERENCES `site_profiles` (`id`) ON DELETE SET NULL ON UPDATE CASCADE',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

INSERT IGNORE INTO schema_migrations_applied (migration_key) VALUES ('239_phase3dn_legacy_invoices_site_id');
