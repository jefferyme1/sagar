-- Phase 3e — stock_batches.site → site_id FK cutover
-- Keeps legacy `site` varchar as display snapshot synced from site_profiles.
-- Idempotent.

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='stock_batches' AND COLUMN_NAME='site_id');
SET @sql := IF(@c=0,
  'ALTER TABLE `stock_batches` ADD COLUMN `site_id` int unsigned DEFAULT NULL AFTER `site`, ADD KEY `idx_stock_batches_site_id` (`site_id`)',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- Backfill by site_name / site_code match
UPDATE stock_batches sb
INNER JOIN site_profiles sp ON (
  LOWER(TRIM(sb.site)) = LOWER(TRIM(sp.site_name))
  OR LOWER(TRIM(sb.site)) = LOWER(TRIM(COALESCE(sp.site_code,'')))
)
SET sb.site_id = sp.id
WHERE sb.site_id IS NULL AND sb.site IS NOT NULL AND TRIM(sb.site) <> '';

-- Sync snapshot names from profiles where linked
UPDATE stock_batches sb
INNER JOIN site_profiles sp ON sp.id = sb.site_id
SET sb.site = sp.site_name
WHERE sb.site_id IS NOT NULL AND (sb.site IS NULL OR sb.site <> sp.site_name);

SET @orphans := (SELECT COUNT(*) FROM stock_batches WHERE site_id IS NOT NULL AND site_id NOT IN (SELECT id FROM site_profiles));
SET @fk := (SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='stock_batches' AND CONSTRAINT_NAME='fk_stock_batches_site');
SET @sql := IF(@orphans=0 AND @fk=0,
  'ALTER TABLE `stock_batches` ADD CONSTRAINT `fk_stock_batches_site` FOREIGN KEY (`site_id`) REFERENCES `site_profiles` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

INSERT IGNORE INTO schema_migrations_applied (migration_key) VALUES ('056_phase3e_stock_batch_site_fk');
