-- Phase 3da — purchase_requests.site_id → site_profiles
-- Backfill from creator primary site / first active site.
-- SoftLifecycle / TRANSITIONS unchanged. Idempotent.

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='purchase_requests' AND COLUMN_NAME='site_id');
SET @sql := IF(@c=0,
  'ALTER TABLE `purchase_requests` ADD COLUMN `site_id` int unsigned DEFAULT NULL AFTER `created_by`, ADD KEY `idx_pr_site_id` (`site_id`)',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

UPDATE purchase_requests pr
SET pr.site_id = (
  SELECT usa.site_id FROM user_site_assignments usa
  WHERE usa.user_id = pr.created_by AND usa.status='active'
  ORDER BY usa.is_primary DESC, usa.id ASC LIMIT 1
)
WHERE pr.site_id IS NULL AND pr.created_by IS NOT NULL;

UPDATE purchase_requests pr
SET pr.site_id = (
  SELECT usa.site_id FROM user_site_assignments usa
  WHERE usa.user_id = pr.ordered_by AND usa.status='active'
  ORDER BY usa.is_primary DESC, usa.id ASC LIMIT 1
)
WHERE pr.site_id IS NULL AND pr.ordered_by IS NOT NULL;

UPDATE purchase_requests pr
SET pr.site_id = (
  SELECT sp.id FROM site_profiles sp
  WHERE sp.status IN ('active','under_review') OR sp.status IS NULL OR sp.status=''
  ORDER BY sp.id ASC LIMIT 1
)
WHERE pr.site_id IS NULL;

SET @orphans := (SELECT COUNT(*) FROM purchase_requests WHERE site_id IS NOT NULL AND site_id NOT IN (SELECT id FROM site_profiles));
SET @fk := (SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='purchase_requests' AND CONSTRAINT_NAME='fk_purchase_requests_site');
SET @sql := IF(@orphans=0 AND @fk=0,
  'ALTER TABLE `purchase_requests` ADD CONSTRAINT `fk_purchase_requests_site` FOREIGN KEY (`site_id`) REFERENCES `site_profiles` (`id`) ON DELETE SET NULL ON UPDATE CASCADE',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

INSERT IGNORE INTO schema_migrations_applied (migration_key) VALUES ('221_phase3da_purchase_requests_site_id');
