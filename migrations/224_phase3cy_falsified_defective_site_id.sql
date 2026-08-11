-- Phase 3cy — falsified_medicines + defective_stock site_id → site_profiles (single key 224)
-- Backfill from stock_batches.site_id via batch_id, then creator primary, then first active site.
-- SoftLifecycle / TRANSITIONS unchanged. Idempotent.
-- Note: both tables in one migration (224 only; 225+ left for parallel work).

-- ── falsified_medicines ─────────────────────────────────────────────
SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='falsified_medicines' AND COLUMN_NAME='site_id');
SET @sql := IF(@c=0,
  'ALTER TABLE `falsified_medicines` ADD COLUMN `site_id` int unsigned DEFAULT NULL AFTER `created_by`, ADD KEY `idx_fm_site_id` (`site_id`)',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

UPDATE falsified_medicines fm
INNER JOIN stock_batches sb ON sb.id = fm.batch_id AND sb.site_id IS NOT NULL
SET fm.site_id = sb.site_id
WHERE fm.site_id IS NULL AND fm.batch_id IS NOT NULL;

UPDATE falsified_medicines fm
SET fm.site_id = (
  SELECT usa.site_id FROM user_site_assignments usa
  WHERE usa.user_id = fm.created_by AND usa.status='active'
  ORDER BY usa.is_primary DESC, usa.id ASC LIMIT 1
)
WHERE fm.site_id IS NULL AND fm.created_by IS NOT NULL;

UPDATE falsified_medicines fm
SET fm.site_id = (
  SELECT sp.id FROM site_profiles sp
  WHERE sp.status IN ('active','under_review') OR sp.status IS NULL OR sp.status=''
  ORDER BY sp.id ASC LIMIT 1
)
WHERE fm.site_id IS NULL;

SET @orphans := (SELECT COUNT(*) FROM falsified_medicines WHERE site_id IS NOT NULL AND site_id NOT IN (SELECT id FROM site_profiles));
SET @fk := (SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='falsified_medicines' AND CONSTRAINT_NAME='fk_falsified_medicines_site');
SET @sql := IF(@orphans=0 AND @fk=0,
  'ALTER TABLE `falsified_medicines` ADD CONSTRAINT `fk_falsified_medicines_site` FOREIGN KEY (`site_id`) REFERENCES `site_profiles` (`id`) ON DELETE SET NULL ON UPDATE CASCADE',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- ── defective_stock ─────────────────────────────────────────────────
SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='defective_stock' AND COLUMN_NAME='site_id');
SET @sql := IF(@c=0,
  'ALTER TABLE `defective_stock` ADD COLUMN `site_id` int unsigned DEFAULT NULL AFTER `created_by`, ADD KEY `idx_ds_site_id` (`site_id`)',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

UPDATE defective_stock ds
INNER JOIN stock_batches sb ON sb.id = ds.batch_id AND sb.site_id IS NOT NULL
SET ds.site_id = sb.site_id
WHERE ds.site_id IS NULL AND ds.batch_id IS NOT NULL;

UPDATE defective_stock ds
SET ds.site_id = (
  SELECT usa.site_id FROM user_site_assignments usa
  WHERE usa.user_id = ds.created_by AND usa.status='active'
  ORDER BY usa.is_primary DESC, usa.id ASC LIMIT 1
)
WHERE ds.site_id IS NULL AND ds.created_by IS NOT NULL;

UPDATE defective_stock ds
SET ds.site_id = (
  SELECT sp.id FROM site_profiles sp
  WHERE sp.status IN ('active','under_review') OR sp.status IS NULL OR sp.status=''
  ORDER BY sp.id ASC LIMIT 1
)
WHERE ds.site_id IS NULL;

SET @orphans := (SELECT COUNT(*) FROM defective_stock WHERE site_id IS NOT NULL AND site_id NOT IN (SELECT id FROM site_profiles));
SET @fk := (SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='defective_stock' AND CONSTRAINT_NAME='fk_defective_stock_site');
SET @sql := IF(@orphans=0 AND @fk=0,
  'ALTER TABLE `defective_stock` ADD CONSTRAINT `fk_defective_stock_site` FOREIGN KEY (`site_id`) REFERENCES `site_profiles` (`id`) ON DELETE SET NULL ON UPDATE CASCADE',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

INSERT IGNORE INTO schema_migrations_applied (migration_key) VALUES ('224_phase3cy_falsified_defective_site_id');
