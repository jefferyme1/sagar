-- Phase 3av — goods_receivings.site_id → site_profiles
-- Idempotent. SoftLifecycle / status workflow unchanged.

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='goods_receivings' AND COLUMN_NAME='site_id');
SET @sql := IF(@c=0,
  'ALTER TABLE `goods_receivings` ADD COLUMN `site_id` int unsigned DEFAULT NULL AFTER `created_by`, ADD KEY `idx_gr_site_id` (`site_id`)',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- Prefer site from stock_batches created by this GRN
UPDATE goods_receivings gr
SET gr.site_id = (
  SELECT sb.site_id FROM stock_batches sb
  WHERE sb.goods_receiving_id = gr.id AND sb.site_id IS NOT NULL
  ORDER BY sb.id ASC LIMIT 1
)
WHERE gr.site_id IS NULL
  AND EXISTS (
    SELECT 1 FROM stock_batches sb2
    WHERE sb2.goods_receiving_id = gr.id AND sb2.site_id IS NOT NULL
  );

-- Creator primary site assignment
UPDATE goods_receivings gr
SET gr.site_id = (
  SELECT usa.site_id FROM user_site_assignments usa
  WHERE usa.user_id = gr.created_by AND usa.status='active'
  ORDER BY usa.is_primary DESC, usa.id ASC LIMIT 1
)
WHERE gr.site_id IS NULL AND gr.created_by IS NOT NULL;

-- Received-by primary site
UPDATE goods_receivings gr
SET gr.site_id = (
  SELECT usa.site_id FROM user_site_assignments usa
  WHERE usa.user_id = gr.received_by AND usa.status='active'
  ORDER BY usa.is_primary DESC, usa.id ASC LIMIT 1
)
WHERE gr.site_id IS NULL AND gr.received_by IS NOT NULL;

-- Fallback: first active site_profiles
UPDATE goods_receivings gr
SET gr.site_id = (
  SELECT sp.id FROM site_profiles sp
  WHERE sp.status IN ('active','under_review') OR sp.status IS NULL OR sp.status=''
  ORDER BY sp.id ASC LIMIT 1
)
WHERE gr.site_id IS NULL;

SET @orphans := (SELECT COUNT(*) FROM goods_receivings WHERE site_id IS NOT NULL AND site_id NOT IN (SELECT id FROM site_profiles));
SET @fk := (SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='goods_receivings' AND CONSTRAINT_NAME='fk_goods_receivings_site');
SET @sql := IF(@orphans=0 AND @fk=0,
  'ALTER TABLE `goods_receivings` ADD CONSTRAINT `fk_goods_receivings_site` FOREIGN KEY (`site_id`) REFERENCES `site_profiles` (`id`) ON DELETE SET NULL ON UPDATE CASCADE',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

INSERT IGNORE INTO schema_migrations_applied (migration_key) VALUES ('157_phase3av_goods_receiving_site_id');
