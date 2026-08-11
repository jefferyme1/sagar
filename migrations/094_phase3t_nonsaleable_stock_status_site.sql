-- Phase 3t — Non-saleable (Expired/Dead) Stock: status workflow + site_id FK
-- Statuses already on table. Transitions enforced in app (NonSaleableStock::TRANSITIONS).
-- SoftLifecycle void. E-sign on close/dispose. site snapshot synced like stock_batches 056.
-- Idempotent.

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='non_saleable_stock' AND COLUMN_NAME='site_id');
SET @sql := IF(@c=0,
  'ALTER TABLE `non_saleable_stock` ADD COLUMN `site_id` int unsigned DEFAULT NULL AFTER `site`, ADD KEY `idx_nss_site_id` (`site_id`)',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- Backfill by site_name / site_code match
UPDATE non_saleable_stock ns
INNER JOIN site_profiles sp ON (
  LOWER(TRIM(ns.site)) = LOWER(TRIM(sp.site_name))
  OR LOWER(TRIM(ns.site)) = LOWER(TRIM(COALESCE(sp.site_code,'')))
)
SET ns.site_id = sp.id
WHERE ns.site_id IS NULL AND ns.site IS NOT NULL AND TRIM(ns.site) <> '';

-- Prefer linked batch site_id when still unmatched
UPDATE non_saleable_stock ns
INNER JOIN stock_batches sb ON sb.id = ns.batch_id
SET ns.site_id = sb.site_id,
    ns.site = COALESCE(NULLIF(TRIM(sb.site), ''), ns.site)
WHERE ns.site_id IS NULL AND sb.site_id IS NOT NULL;

-- Sync snapshot names from profiles where linked
UPDATE non_saleable_stock ns
INNER JOIN site_profiles sp ON sp.id = ns.site_id
SET ns.site = sp.site_name
WHERE ns.site_id IS NOT NULL AND (ns.site IS NULL OR ns.site <> sp.site_name);

SET @orphans := (SELECT COUNT(*) FROM non_saleable_stock WHERE site_id IS NOT NULL AND site_id NOT IN (SELECT id FROM site_profiles));
SET @fk := (SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='non_saleable_stock' AND CONSTRAINT_NAME='fk_nss_site');
SET @sql := IF(@orphans=0 AND @fk=0,
  'ALTER TABLE `non_saleable_stock` ADD CONSTRAINT `fk_nss_site` FOREIGN KEY (`site_id`) REFERENCES `site_profiles` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='non_saleable_stock' AND COLUMN_NAME='status_changed_at');
SET @sql := IF(@c=0,
  'ALTER TABLE `non_saleable_stock` ADD COLUMN `status_changed_at` datetime DEFAULT NULL AFTER `status`',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='non_saleable_stock' AND COLUMN_NAME='void_reason');
SET @sql := IF(@c=0,
  'ALTER TABLE `non_saleable_stock` ADD COLUMN `void_reason` text DEFAULT NULL AFTER `status_changed_at`',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

INSERT IGNORE INTO schema_migrations_applied (migration_key) VALUES ('094_phase3t_nonsaleable_stock_status_site');
