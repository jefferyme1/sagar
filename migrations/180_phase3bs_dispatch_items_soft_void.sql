-- Phase 3bs — dispatch_items line SoftLifecycle (active/void)
-- Soft-void removed lines on dispatch update; no hard DELETE wipe/replace.
-- Idempotent.

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='dispatch_items' AND COLUMN_NAME='status');
SET @sql := IF(@c=0,
  'ALTER TABLE `dispatch_items` ADD COLUMN `status` enum(''active'',''void'') NOT NULL DEFAULT ''active'' AFTER `notes`, ADD KEY `idx_di_status` (`status`)',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='dispatch_items' AND COLUMN_NAME='void_reason');
SET @sql := IF(@c=0,
  'ALTER TABLE `dispatch_items` ADD COLUMN `void_reason` text DEFAULT NULL AFTER `status`',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

INSERT IGNORE INTO schema_migrations_applied (migration_key) VALUES ('180_phase3bs_dispatch_items_soft_void');
