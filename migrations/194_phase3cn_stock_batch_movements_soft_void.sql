-- Phase 3cn — stock_batch_movements SoftLifecycle soft void
-- Append-only ledger: status active/void + void_reason; never hard DELETE.
-- Void of qty≠0 movements must create compensating reverse via recordMovement (app).
-- Idempotent.

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='stock_batch_movements' AND COLUMN_NAME='status');
SET @sql := IF(@c=0,
  'ALTER TABLE `stock_batch_movements` ADD COLUMN `status` enum(''active'',''void'') NOT NULL DEFAULT ''active'' AFTER `notes`, ADD KEY `idx_sbm_status` (`status`)',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='stock_batch_movements' AND COLUMN_NAME='status_changed_at');
SET @sql := IF(@c=0,
  'ALTER TABLE `stock_batch_movements` ADD COLUMN `status_changed_at` datetime DEFAULT NULL AFTER `status`',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='stock_batch_movements' AND COLUMN_NAME='void_reason');
SET @sql := IF(@c=0,
  'ALTER TABLE `stock_batch_movements` ADD COLUMN `void_reason` text DEFAULT NULL AFTER `status_changed_at`',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='stock_batch_movements' AND COLUMN_NAME='voided_by_movement_id');
SET @sql := IF(@c=0,
  'ALTER TABLE `stock_batch_movements` ADD COLUMN `voided_by_movement_id` int unsigned DEFAULT NULL AFTER `void_reason`, ADD KEY `idx_sbm_void_rev` (`voided_by_movement_id`)',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

INSERT IGNORE INTO schema_migrations_applied (migration_key) VALUES ('194_phase3cn_stock_batch_movements_soft_void');
