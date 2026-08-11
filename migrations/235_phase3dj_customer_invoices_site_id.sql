-- Phase 3dj / key 235 — customer_invoices.site_id → site_profiles
-- Backfill from sales_orders.site_id, creator primary, then first active site.
-- SoftLifecycle / TRANSITIONS unchanged. Idempotent.

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='customer_invoices' AND COLUMN_NAME='site_id');
SET @sql := IF(@c=0,
  'ALTER TABLE `customer_invoices` ADD COLUMN `site_id` int unsigned DEFAULT NULL AFTER `created_by`, ADD KEY `idx_cinv_site_id` (`site_id`)',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

UPDATE customer_invoices ci
INNER JOIN sales_orders so ON so.id = ci.sales_order_id AND so.site_id IS NOT NULL
SET ci.site_id = so.site_id
WHERE ci.site_id IS NULL AND ci.sales_order_id IS NOT NULL;

UPDATE customer_invoices ci
SET ci.site_id = (
  SELECT usa.site_id FROM user_site_assignments usa
  WHERE usa.user_id = ci.created_by AND usa.status='active'
  ORDER BY usa.is_primary DESC, usa.id ASC LIMIT 1
)
WHERE ci.site_id IS NULL AND ci.created_by IS NOT NULL;

UPDATE customer_invoices ci
SET ci.site_id = (
  SELECT sp.id FROM site_profiles sp
  WHERE sp.status IN ('active','under_review') OR sp.status IS NULL OR sp.status=''
  ORDER BY sp.id ASC LIMIT 1
)
WHERE ci.site_id IS NULL;

SET @orphans := (SELECT COUNT(*) FROM customer_invoices WHERE site_id IS NOT NULL AND site_id NOT IN (SELECT id FROM site_profiles));
SET @fk := (SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='customer_invoices' AND CONSTRAINT_NAME='fk_customer_invoices_site');
SET @sql := IF(@orphans=0 AND @fk=0,
  'ALTER TABLE `customer_invoices` ADD CONSTRAINT `fk_customer_invoices_site` FOREIGN KEY (`site_id`) REFERENCES `site_profiles` (`id`) ON DELETE SET NULL ON UPDATE CASCADE',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

INSERT IGNORE INTO schema_migrations_applied (migration_key) VALUES ('235_phase3dj_customer_invoices_site_id');
