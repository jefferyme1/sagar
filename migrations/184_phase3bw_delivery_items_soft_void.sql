-- Phase 3bw — delivery_items line SoftLifecycle (active/void)
-- Soft-void removed lines on delivery update; no hard DELETE wipe/replace.
-- Idempotent.

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='delivery_items' AND COLUMN_NAME='status');
SET @sql := IF(@c=0,
  'ALTER TABLE `delivery_items` ADD COLUMN `status` enum(''active'',''void'') NOT NULL DEFAULT ''active'' AFTER `temperature_on_arrival`, ADD KEY `idx_deli_status` (`status`)',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='delivery_items' AND COLUMN_NAME='void_reason');
SET @sql := IF(@c=0,
  'ALTER TABLE `delivery_items` ADD COLUMN `void_reason` text DEFAULT NULL AFTER `status`',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

INSERT IGNORE INTO schema_migrations_applied (migration_key) VALUES ('184_phase3bw_delivery_items_soft_void');
