-- Phase 1 — Core master data foundations
-- Site codes/company link, storage profiles, product↔profile FK.
-- Idempotent.

-- Site enrichment
SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='site_profiles' AND COLUMN_NAME='site_code');
SET @s := IF(@c=0, 'ALTER TABLE `site_profiles` ADD COLUMN `site_code` varchar(30) DEFAULT NULL AFTER `site_name`, ADD UNIQUE KEY `uq_site_code` (`site_code`)', 'SELECT 1');
PREPARE stmt FROM @s; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @c2 := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='site_profiles' AND COLUMN_NAME='company_id');
SET @s2 := IF(@c2=0, 'ALTER TABLE `site_profiles` ADD COLUMN `company_id` int(10) UNSIGNED DEFAULT NULL AFTER `id`, ADD KEY `idx_site_company` (`company_id`)', 'SELECT 1');
PREPARE stmt2 FROM @s2; EXECUTE stmt2; DEALLOCATE PREPARE stmt2;

SET @c3 := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='site_profiles' AND COLUMN_NAME='postcode');
SET @s3 := IF(@c3=0, 'ALTER TABLE `site_profiles` ADD COLUMN `postcode` varchar(20) DEFAULT NULL AFTER `address`', 'SELECT 1');
PREPARE stmt3 FROM @s3; EXECUTE stmt3; DEALLOCATE PREPARE stmt3;

-- Backfill site codes for existing sites
UPDATE site_profiles SET site_code = CONCAT('SITE-', LPAD(id, 3, '0')) WHERE site_code IS NULL OR site_code = '';

-- Link sites to first company if unset
UPDATE site_profiles sp
SET company_id = (SELECT id FROM company_profiles ORDER BY id LIMIT 1)
WHERE company_id IS NULL AND EXISTS (SELECT 1 FROM company_profiles);

-- Storage profiles (Product Master uses these; stock remains separate)
CREATE TABLE IF NOT EXISTS `storage_profiles` (
  `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `code` varchar(50) NOT NULL,
  `label` varchar(150) NOT NULL,
  `icon` varchar(50) NOT NULL DEFAULT 'thermometer-half',
  `colour` varchar(20) NOT NULL DEFAULT '#0d6efd',
  `min_temp_celsius` decimal(5,2) DEFAULT NULL,
  `max_temp_celsius` decimal(5,2) DEFAULT NULL,
  `alarm_low_celsius` decimal(5,2) DEFAULT NULL,
  `alarm_high_celsius` decimal(5,2) DEFAULT NULL,
  `special_instructions` text,
  `source_reference` varchar(255) DEFAULT NULL,
  `sort_order` int NOT NULL DEFAULT 0,
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_storage_code` (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO storage_profiles (code, label, icon, colour, min_temp_celsius, max_temp_celsius, alarm_low_celsius, alarm_high_celsius, special_instructions, source_reference, sort_order)
SELECT * FROM (
  SELECT 'ambient' c, 'Ambient' l, 'sun' i, '#6c757d' col, NULL mn, NULL mx, NULL al, NULL ah, 'Protect from extremes; follow labelled storage.' si, 'Company SOP / product SmPC' src, 10 so
  UNION ALL SELECT 'crt', 'Controlled Room Temperature', 'thermometer-half', '#198754', 15.00, 25.00, 14.00, 26.00, 'Monitor as CRT where required by product.', 'Product SmPC / GDP', 20
  UNION ALL SELECT 'cool', 'Cool', 'snow', '#0dcaf0', 8.00, 15.00, 7.00, 16.00, 'Cool storage band.', 'Product SmPC', 30
  UNION ALL SELECT 'refrigerated', 'Refrigerated (2–8 °C)', 'snow2', '#0d6efd', 2.00, 8.00, 1.50, 8.50, 'Cold chain; calibrated monitoring required.', 'GDP / product SmPC', 40
  UNION ALL SELECT 'frozen', 'Frozen', 'moisture', '#6610f2', -25.00, -15.00, -26.00, -14.00, 'Frozen storage; do not thaw/refreeze unless authorised.', 'Product SmPC', 50
  UNION ALL SELECT 'protect_light', 'Protect from light', 'brightness-high', '#ffc107', NULL, NULL, NULL, NULL, 'Keep in original packaging / protected from light.', 'Product SmPC', 60
  UNION ALL SELECT 'protect_moisture', 'Protect from moisture', 'droplet-half', '#20c997', NULL, NULL, NULL, NULL, 'Keep container tightly closed.', 'Product SmPC', 70
  UNION ALL SELECT 'do_not_freeze', 'Do not freeze', 'slash-circle', '#dc3545', NULL, NULL, NULL, NULL, 'Must not be frozen.', 'Product SmPC', 80
  UNION ALL SELECT 'product_specific', 'Product-specific', 'file-medical', '#fd7e14', NULL, NULL, NULL, NULL, 'Use limits from SmPC / MAH instruction only.', 'Product SmPC', 90
) x WHERE NOT EXISTS (SELECT 1 FROM storage_profiles sp WHERE sp.code = x.c);

SET @c4 := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='products' AND COLUMN_NAME='storage_profile_id');
SET @s4 := IF(@c4=0, 'ALTER TABLE `products` ADD COLUMN `storage_profile_id` int(10) UNSIGNED DEFAULT NULL AFTER `cold_chain_required`, ADD KEY `idx_prod_storage_profile` (`storage_profile_id`)', 'SELECT 1');
PREPARE stmt4 FROM @s4; EXECUTE stmt4; DEALLOCATE PREPARE stmt4;

-- Best-effort map existing products to profiles
UPDATE products SET storage_profile_id = (SELECT id FROM storage_profiles WHERE code='refrigerated' LIMIT 1)
WHERE storage_profile_id IS NULL AND (refrigeration_required=1 OR cold_chain_required=1 OR (min_temp_celsius IS NOT NULL AND max_temp_celsius IS NOT NULL AND max_temp_celsius <= 8));
UPDATE products SET storage_profile_id = (SELECT id FROM storage_profiles WHERE code='ambient' LIMIT 1)
WHERE storage_profile_id IS NULL;

-- Expand contractor service_type enum for Master Spec types (safe rewrite)
ALTER TABLE `contractors`
  MODIFY COLUMN `service_type` enum(
    'pest_control','fire_safety','cleaning','it_hosting','developer','hosting','insurance',
    'fridge_engineer','calibration','temperature_monitoring','security','alarm','waste',
    'transport','maintenance','other'
  ) NOT NULL DEFAULT 'other';

INSERT IGNORE INTO schema_migrations_applied (migration_key) VALUES ('013_phase1_core_masters');
