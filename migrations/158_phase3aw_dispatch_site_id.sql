-- Phase 3aw — dispatches.site_id → site_profiles
-- Idempotent. SoftLifecycle / status workflow unchanged.

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='dispatches' AND COLUMN_NAME='site_id');
SET @sql := IF(@c=0,
  'ALTER TABLE `dispatches` ADD COLUMN `site_id` int unsigned DEFAULT NULL AFTER `created_by`, ADD KEY `idx_dispatch_site_id` (`site_id`)',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- Prefer site from first linked stock batch on dispatch lines
UPDATE dispatches d
SET d.site_id = (
  SELECT sb.site_id FROM dispatch_items di
  INNER JOIN stock_batches sb ON sb.id = di.batch_id
  WHERE di.dispatch_id = d.id AND sb.site_id IS NOT NULL
  ORDER BY di.id ASC LIMIT 1
)
WHERE d.site_id IS NULL
  AND EXISTS (
    SELECT 1 FROM dispatch_items di2
    INNER JOIN stock_batches sb2 ON sb2.id = di2.batch_id
    WHERE di2.dispatch_id = d.id AND sb2.site_id IS NOT NULL
  );

-- Creator primary site assignment
UPDATE dispatches d
SET d.site_id = (
  SELECT usa.site_id FROM user_site_assignments usa
  WHERE usa.user_id = d.created_by AND usa.status='active'
  ORDER BY usa.is_primary DESC, usa.id ASC LIMIT 1
)
WHERE d.site_id IS NULL AND d.created_by IS NOT NULL;

-- Picked-by primary site
UPDATE dispatches d
SET d.site_id = (
  SELECT usa.site_id FROM user_site_assignments usa
  WHERE usa.user_id = d.picked_by AND usa.status='active'
  ORDER BY usa.is_primary DESC, usa.id ASC LIMIT 1
)
WHERE d.site_id IS NULL AND d.picked_by IS NOT NULL;

-- Fallback: first active site_profiles
UPDATE dispatches d
SET d.site_id = (
  SELECT sp.id FROM site_profiles sp
  WHERE sp.status IN ('active','under_review') OR sp.status IS NULL OR sp.status=''
  ORDER BY sp.id ASC LIMIT 1
)
WHERE d.site_id IS NULL;

SET @orphans := (SELECT COUNT(*) FROM dispatches WHERE site_id IS NOT NULL AND site_id NOT IN (SELECT id FROM site_profiles));
SET @fk := (SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='dispatches' AND CONSTRAINT_NAME='fk_dispatches_site');
SET @sql := IF(@orphans=0 AND @fk=0,
  'ALTER TABLE `dispatches` ADD CONSTRAINT `fk_dispatches_site` FOREIGN KEY (`site_id`) REFERENCES `site_profiles` (`id`) ON DELETE SET NULL ON UPDATE CASCADE',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

INSERT IGNORE INTO schema_migrations_applied (migration_key) VALUES ('158_phase3aw_dispatch_site_id');
