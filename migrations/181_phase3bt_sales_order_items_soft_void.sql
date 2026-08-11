-- Phase 3bt — sales_order_items line SoftLifecycle (active/void)
-- Soft-void removed lines on SO update; no hard DELETE wipe/replace.
-- Idempotent.

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='sales_order_items' AND COLUMN_NAME='status');
SET @sql := IF(@c=0,
  'ALTER TABLE `sales_order_items` ADD COLUMN `status` enum(''active'',''void'') NOT NULL DEFAULT ''active'' AFTER `notes`, ADD KEY `idx_soi_status` (`status`)',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='sales_order_items' AND COLUMN_NAME='void_reason');
SET @sql := IF(@c=0,
  'ALTER TABLE `sales_order_items` ADD COLUMN `void_reason` text DEFAULT NULL AFTER `status`',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

INSERT IGNORE INTO schema_migrations_applied (migration_key) VALUES ('181_phase3bt_sales_order_items_soft_void');
