-- Phase 3dk / key 236 — supplier_invoices.site_id → site_profiles
-- Backfill from purchase_requests / goods_receivings, creator primary, then first active site.
-- SoftLifecycle / TRANSITIONS unchanged. Idempotent.

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='supplier_invoices' AND COLUMN_NAME='site_id');
SET @sql := IF(@c=0,
  'ALTER TABLE `supplier_invoices` ADD COLUMN `site_id` int unsigned DEFAULT NULL AFTER `created_by`, ADD KEY `idx_sinv_site_id` (`site_id`)',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

UPDATE supplier_invoices si
INNER JOIN purchase_requests pr ON pr.id = si.purchase_request_id AND pr.site_id IS NOT NULL
SET si.site_id = pr.site_id
WHERE si.site_id IS NULL AND si.purchase_request_id IS NOT NULL;

UPDATE supplier_invoices si
INNER JOIN goods_receivings gr ON gr.id = si.goods_receiving_id AND gr.site_id IS NOT NULL
SET si.site_id = gr.site_id
WHERE si.site_id IS NULL AND si.goods_receiving_id IS NOT NULL;

UPDATE supplier_invoices si
SET si.site_id = (
  SELECT usa.site_id FROM user_site_assignments usa
  WHERE usa.user_id = si.created_by AND usa.status='active'
  ORDER BY usa.is_primary DESC, usa.id ASC LIMIT 1
)
WHERE si.site_id IS NULL AND si.created_by IS NOT NULL;

UPDATE supplier_invoices si
SET si.site_id = (
  SELECT sp.id FROM site_profiles sp
  WHERE sp.status IN ('active','under_review') OR sp.status IS NULL OR sp.status=''
  ORDER BY sp.id ASC LIMIT 1
)
WHERE si.site_id IS NULL;

SET @orphans := (SELECT COUNT(*) FROM supplier_invoices WHERE site_id IS NOT NULL AND site_id NOT IN (SELECT id FROM site_profiles));
SET @fk := (SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='supplier_invoices' AND CONSTRAINT_NAME='fk_supplier_invoices_site');
SET @sql := IF(@orphans=0 AND @fk=0,
  'ALTER TABLE `supplier_invoices` ADD CONSTRAINT `fk_supplier_invoices_site` FOREIGN KEY (`site_id`) REFERENCES `site_profiles` (`id`) ON DELETE SET NULL ON UPDATE CASCADE',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

INSERT IGNORE INTO schema_migrations_applied (migration_key) VALUES ('236_phase3dk_supplier_invoices_site_id');
