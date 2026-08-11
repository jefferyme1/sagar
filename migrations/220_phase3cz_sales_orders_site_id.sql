-- Phase 3cz — sales_orders.site_id → site_profiles
-- Backfill from creator primary site / first active site.
-- SoftLifecycle / TRANSITIONS unchanged. Idempotent.

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='sales_orders' AND COLUMN_NAME='site_id');
SET @sql := IF(@c=0,
  'ALTER TABLE `sales_orders` ADD COLUMN `site_id` int unsigned DEFAULT NULL AFTER `created_by`, ADD KEY `idx_so_site_id` (`site_id`)',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

UPDATE sales_orders so
SET so.site_id = (
  SELECT usa.site_id FROM user_site_assignments usa
  WHERE usa.user_id = so.created_by AND usa.status='active'
  ORDER BY usa.is_primary DESC, usa.id ASC LIMIT 1
)
WHERE so.site_id IS NULL AND so.created_by IS NOT NULL;

UPDATE sales_orders so
SET so.site_id = (
  SELECT sp.id FROM site_profiles sp
  WHERE sp.status IN ('active','under_review') OR sp.status IS NULL OR sp.status=''
  ORDER BY sp.id ASC LIMIT 1
)
WHERE so.site_id IS NULL;

SET @orphans := (SELECT COUNT(*) FROM sales_orders WHERE site_id IS NOT NULL AND site_id NOT IN (SELECT id FROM site_profiles));
SET @fk := (SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='sales_orders' AND CONSTRAINT_NAME='fk_sales_orders_site');
SET @sql := IF(@orphans=0 AND @fk=0,
  'ALTER TABLE `sales_orders` ADD CONSTRAINT `fk_sales_orders_site` FOREIGN KEY (`site_id`) REFERENCES `site_profiles` (`id`) ON DELETE SET NULL ON UPDATE CASCADE',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

INSERT IGNORE INTO schema_migrations_applied (migration_key) VALUES ('220_phase3cz_sales_orders_site_id');
