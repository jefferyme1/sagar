-- Phase 3cq — supplier_party_category_map SoftLifecycle soft void
-- Surrogate id + status active/void; sync soft-voids removed categories (no hard DELETE).
-- Idempotent. Skips if table missing.

SET @t := (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='supplier_party_category_map');

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='supplier_party_category_map' AND COLUMN_NAME='id');
SET @sql := IF(@t>0 AND @c=0,
  'ALTER TABLE `supplier_party_category_map`
     ADD COLUMN `id` int unsigned NOT NULL AUTO_INCREMENT FIRST,
     DROP PRIMARY KEY,
     ADD PRIMARY KEY (`id`),
     ADD UNIQUE KEY `uq_spcm_supp_cat` (`supplier_id`,`category_id`)',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='supplier_party_category_map' AND COLUMN_NAME='status');
SET @sql := IF(@t>0 AND @c=0,
  'ALTER TABLE `supplier_party_category_map` ADD COLUMN `status` enum(''active'',''void'') NOT NULL DEFAULT ''active'', ADD KEY `idx_spcm_status` (`status`)',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='supplier_party_category_map' AND COLUMN_NAME='status_changed_at');
SET @sql := IF(@t>0 AND @c=0,
  'ALTER TABLE `supplier_party_category_map` ADD COLUMN `status_changed_at` datetime DEFAULT NULL AFTER `status`',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='supplier_party_category_map' AND COLUMN_NAME='void_reason');
SET @sql := IF(@t>0 AND @c=0,
  'ALTER TABLE `supplier_party_category_map` ADD COLUMN `void_reason` text DEFAULT NULL AFTER `status_changed_at`',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

INSERT IGNORE INTO schema_migrations_applied (migration_key) VALUES ('211_phase3cq_supplier_party_category_map_soft_void');
