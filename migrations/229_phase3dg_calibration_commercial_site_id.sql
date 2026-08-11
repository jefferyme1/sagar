-- Phase 3dg / key 229 — calibration_certificates.site_id denormalized from equipment_assets;
-- optional purchase_orders / deliveries / contracts site_id if missing.
-- SoftLifecycle / TRANSITIONS unchanged. Idempotent.

-- ── calibration_certificates ────────────────────────────────────────
SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='calibration_certificates' AND COLUMN_NAME='site_id');
SET @sql := IF(@c=0,
  'ALTER TABLE `calibration_certificates` ADD COLUMN `site_id` int unsigned DEFAULT NULL AFTER `asset_id`, ADD KEY `idx_cal_site_id` (`site_id`)',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

UPDATE calibration_certificates cc
INNER JOIN equipment_assets e ON e.id = cc.asset_id AND e.site_id IS NOT NULL
SET cc.site_id = e.site_id
WHERE cc.site_id IS NULL;

UPDATE calibration_certificates cc
SET cc.site_id = (
  SELECT usa.site_id FROM user_site_assignments usa
  WHERE usa.user_id = cc.created_by AND usa.status='active'
  ORDER BY usa.is_primary DESC, usa.id ASC LIMIT 1
)
WHERE cc.site_id IS NULL AND cc.created_by IS NOT NULL;

UPDATE calibration_certificates cc
SET cc.site_id = (
  SELECT sp.id FROM site_profiles sp
  WHERE sp.status IN ('active','under_review') OR sp.status IS NULL OR sp.status=''
  ORDER BY sp.id ASC LIMIT 1
)
WHERE cc.site_id IS NULL;

SET @orphans := (SELECT COUNT(*) FROM calibration_certificates WHERE site_id IS NOT NULL AND site_id NOT IN (SELECT id FROM site_profiles));
SET @fk := (SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='calibration_certificates' AND CONSTRAINT_NAME='fk_calibration_certificates_site');
SET @sql := IF(@orphans=0 AND @fk=0,
  'ALTER TABLE `calibration_certificates` ADD CONSTRAINT `fk_calibration_certificates_site` FOREIGN KEY (`site_id`) REFERENCES `site_profiles` (`id`) ON DELETE SET NULL ON UPDATE CASCADE',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- ── purchase_orders (optional quick add) ────────────────────────────
SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='purchase_orders' AND COLUMN_NAME='site_id');
SET @sql := IF(@c=0,
  'ALTER TABLE `purchase_orders` ADD COLUMN `site_id` int unsigned DEFAULT NULL AFTER `ordered_by`, ADD KEY `idx_po_site_id` (`site_id`)',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

UPDATE purchase_orders po
SET po.site_id = (
  SELECT usa.site_id FROM user_site_assignments usa
  WHERE usa.user_id = po.ordered_by AND usa.status='active'
  ORDER BY usa.is_primary DESC, usa.id ASC LIMIT 1
)
WHERE po.site_id IS NULL AND po.ordered_by IS NOT NULL;

UPDATE purchase_orders po
SET po.site_id = (
  SELECT sp.id FROM site_profiles sp
  WHERE sp.status IN ('active','under_review') OR sp.status IS NULL OR sp.status=''
  ORDER BY sp.id ASC LIMIT 1
)
WHERE po.site_id IS NULL;

SET @orphans := (SELECT COUNT(*) FROM purchase_orders WHERE site_id IS NOT NULL AND site_id NOT IN (SELECT id FROM site_profiles));
SET @fk := (SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='purchase_orders' AND CONSTRAINT_NAME='fk_purchase_orders_site');
SET @sql := IF(@orphans=0 AND @fk=0,
  'ALTER TABLE `purchase_orders` ADD CONSTRAINT `fk_purchase_orders_site` FOREIGN KEY (`site_id`) REFERENCES `site_profiles` (`id`) ON DELETE SET NULL ON UPDATE CASCADE',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- ── deliveries (optional quick add) ─────────────────────────────────
SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='deliveries' AND COLUMN_NAME='site_id');
SET @sql := IF(@c=0,
  'ALTER TABLE `deliveries` ADD COLUMN `site_id` int unsigned DEFAULT NULL AFTER `received_by`, ADD KEY `idx_del_site_id` (`site_id`)',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

UPDATE deliveries d
SET d.site_id = (
  SELECT usa.site_id FROM user_site_assignments usa
  WHERE usa.user_id = d.received_by AND usa.status='active'
  ORDER BY usa.is_primary DESC, usa.id ASC LIMIT 1
)
WHERE d.site_id IS NULL AND d.received_by IS NOT NULL;

UPDATE deliveries d
SET d.site_id = (
  SELECT sp.id FROM site_profiles sp
  WHERE sp.status IN ('active','under_review') OR sp.status IS NULL OR sp.status=''
  ORDER BY sp.id ASC LIMIT 1
)
WHERE d.site_id IS NULL;

SET @orphans := (SELECT COUNT(*) FROM deliveries WHERE site_id IS NOT NULL AND site_id NOT IN (SELECT id FROM site_profiles));
SET @fk := (SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='deliveries' AND CONSTRAINT_NAME='fk_deliveries_site');
SET @sql := IF(@orphans=0 AND @fk=0,
  'ALTER TABLE `deliveries` ADD CONSTRAINT `fk_deliveries_site` FOREIGN KEY (`site_id`) REFERENCES `site_profiles` (`id`) ON DELETE SET NULL ON UPDATE CASCADE',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- ── contracts (optional quick add) ──────────────────────────────────
SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='contracts' AND COLUMN_NAME='site_id');
SET @sql := IF(@c=0,
  'ALTER TABLE `contracts` ADD COLUMN `site_id` int unsigned DEFAULT NULL AFTER `created_by`, ADD KEY `idx_contracts_site_id` (`site_id`)',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

UPDATE contracts c
SET c.site_id = (
  SELECT usa.site_id FROM user_site_assignments usa
  WHERE usa.user_id = c.created_by AND usa.status='active'
  ORDER BY usa.is_primary DESC, usa.id ASC LIMIT 1
)
WHERE c.site_id IS NULL AND c.created_by IS NOT NULL;

UPDATE contracts c
SET c.site_id = (
  SELECT sp.id FROM site_profiles sp
  WHERE sp.status IN ('active','under_review') OR sp.status IS NULL OR sp.status=''
  ORDER BY sp.id ASC LIMIT 1
)
WHERE c.site_id IS NULL;

SET @orphans := (SELECT COUNT(*) FROM contracts WHERE site_id IS NOT NULL AND site_id NOT IN (SELECT id FROM site_profiles));
SET @fk := (SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='contracts' AND CONSTRAINT_NAME='fk_contracts_site');
SET @sql := IF(@orphans=0 AND @fk=0,
  'ALTER TABLE `contracts` ADD CONSTRAINT `fk_contracts_site` FOREIGN KEY (`site_id`) REFERENCES `site_profiles` (`id`) ON DELETE SET NULL ON UPDATE CASCADE',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

INSERT IGNORE INTO schema_migrations_applied (migration_key) VALUES ('229_phase3dg_calibration_commercial_site_id');
