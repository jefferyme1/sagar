-- Phase 3dl / key 237 — credit_notes.site_id → site_profiles
-- Backfill from customer_invoices / sales_orders, creator primary, then first active site.
-- SoftLifecycle / TRANSITIONS unchanged. Idempotent.

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='credit_notes' AND COLUMN_NAME='site_id');
SET @sql := IF(@c=0,
  'ALTER TABLE `credit_notes` ADD COLUMN `site_id` int unsigned DEFAULT NULL AFTER `created_by`, ADD KEY `idx_cn_site_id` (`site_id`)',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

UPDATE credit_notes cn
INNER JOIN customer_invoices ci ON ci.id = cn.customer_invoice_id AND ci.site_id IS NOT NULL
SET cn.site_id = ci.site_id
WHERE cn.site_id IS NULL AND cn.customer_invoice_id IS NOT NULL;

UPDATE credit_notes cn
INNER JOIN sales_orders so ON so.id = cn.sales_order_id AND so.site_id IS NOT NULL
SET cn.site_id = so.site_id
WHERE cn.site_id IS NULL AND cn.sales_order_id IS NOT NULL;

UPDATE credit_notes cn
SET cn.site_id = (
  SELECT usa.site_id FROM user_site_assignments usa
  WHERE usa.user_id = cn.created_by AND usa.status='active'
  ORDER BY usa.is_primary DESC, usa.id ASC LIMIT 1
)
WHERE cn.site_id IS NULL AND cn.created_by IS NOT NULL;

UPDATE credit_notes cn
SET cn.site_id = (
  SELECT sp.id FROM site_profiles sp
  WHERE sp.status IN ('active','under_review') OR sp.status IS NULL OR sp.status=''
  ORDER BY sp.id ASC LIMIT 1
)
WHERE cn.site_id IS NULL;

SET @orphans := (SELECT COUNT(*) FROM credit_notes WHERE site_id IS NOT NULL AND site_id NOT IN (SELECT id FROM site_profiles));
SET @fk := (SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='credit_notes' AND CONSTRAINT_NAME='fk_credit_notes_site');
SET @sql := IF(@orphans=0 AND @fk=0,
  'ALTER TABLE `credit_notes` ADD CONSTRAINT `fk_credit_notes_site` FOREIGN KEY (`site_id`) REFERENCES `site_profiles` (`id`) ON DELETE SET NULL ON UPDATE CASCADE',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

INSERT IGNORE INTO schema_migrations_applied (migration_key) VALUES ('237_phase3dl_credit_notes_site_id');
