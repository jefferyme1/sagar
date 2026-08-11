-- Phase 0f+ — Soft void residual commercial: Purchase Requests, Contracts, legacy Invoices
-- Idempotent. Never hard-delete GDP/finance-critical procurement or contract records.

-- purchase_requests.status += void + void_reason
SET @has_void := (
  SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='purchase_requests' AND COLUMN_NAME='status' AND COLUMN_TYPE LIKE '%void%'
);
SET @s := IF(@has_void=0,
  'ALTER TABLE `purchase_requests` MODIFY COLUMN `status` enum(''draft'',''ordered'',''part_received'',''fully_received'',''cancelled'',''void'') NOT NULL DEFAULT ''draft''',
  'SELECT 1');
PREPARE stmt FROM @s; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='purchase_requests' AND COLUMN_NAME='void_reason');
SET @s := IF(@c=0,
  'ALTER TABLE `purchase_requests` ADD COLUMN `void_reason` text DEFAULT NULL AFTER `status`',
  'SELECT 1');
PREPARE stmt FROM @s; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- contracts.status += void + void_reason
SET @has_void := (
  SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='contracts' AND COLUMN_NAME='status' AND COLUMN_TYPE LIKE '%void%'
);
SET @s := IF(@has_void=0,
  'ALTER TABLE `contracts` MODIFY COLUMN `status` enum(''active'',''expired'',''renewed'',''terminated'',''draft'',''void'') NOT NULL DEFAULT ''draft''',
  'SELECT 1');
PREPARE stmt FROM @s; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='contracts' AND COLUMN_NAME='void_reason');
SET @s := IF(@c=0,
  'ALTER TABLE `contracts` ADD COLUMN `void_reason` text DEFAULT NULL AFTER `status`',
  'SELECT 1');
PREPARE stmt FROM @s; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- invoices.status += void + void_reason (legacy register)
SET @has_void := (
  SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='invoices' AND COLUMN_NAME='status' AND COLUMN_TYPE LIKE '%void%'
);
SET @s := IF(@has_void=0,
  'ALTER TABLE `invoices` MODIFY COLUMN `status` enum(''draft'',''pending'',''paid'',''overdue'',''void'') NOT NULL DEFAULT ''draft''',
  'SELECT 1');
PREPARE stmt FROM @s; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='invoices' AND COLUMN_NAME='void_reason');
SET @s := IF(@c=0,
  'ALTER TABLE `invoices` ADD COLUMN `void_reason` text DEFAULT NULL AFTER `status`',
  'SELECT 1');
PREPARE stmt FROM @s; EXECUTE stmt; DEALLOCATE PREPARE stmt;

INSERT IGNORE INTO schema_migrations_applied (migration_key) VALUES ('036_phase0f_pr_contract_invoice_void');
