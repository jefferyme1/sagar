-- Phase 0e — Soft void for Temperature Logs + Stock Batches
-- Idempotent. Never hard-delete GDP temperature or batch evidence.

-- temperature_logs: status + void_reason
SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='temperature_logs' AND COLUMN_NAME='status');
SET @s := IF(@c=0,
  'ALTER TABLE `temperature_logs` ADD COLUMN `status` enum(''active'',''void'') NOT NULL DEFAULT ''active'' AFTER `deviation_notes`, ADD KEY `idx_tl_status` (`status`)',
  'SELECT 1');
PREPARE stmt FROM @s; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='temperature_logs' AND COLUMN_NAME='void_reason');
SET @s := IF(@c=0,
  'ALTER TABLE `temperature_logs` ADD COLUMN `void_reason` text DEFAULT NULL AFTER `status`',
  'SELECT 1');
PREPARE stmt FROM @s; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- stock_batches: add void to status enum + void_reason
SET @has_void := (
  SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='stock_batches' AND COLUMN_NAME='status'
    AND COLUMN_TYPE LIKE '%void%'
);
SET @s := IF(@has_void=0,
  'ALTER TABLE `stock_batches` MODIFY COLUMN `status` enum(''available'',''quarantined'',''sold'',''transferred'',''expired'',''damaged'',''dead_stock'',''recalled'',''void'') NOT NULL DEFAULT ''available''',
  'SELECT 1');
PREPARE stmt FROM @s; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='stock_batches' AND COLUMN_NAME='void_reason');
SET @s := IF(@c=0,
  'ALTER TABLE `stock_batches` ADD COLUMN `void_reason` text DEFAULT NULL AFTER `status_reason`',
  'SELECT 1');
PREPARE stmt FROM @s; EXECUTE stmt; DEALLOCATE PREPARE stmt;

INSERT IGNORE INTO schema_migrations_applied (migration_key) VALUES ('034_phase0e_temp_log_batch_void');
