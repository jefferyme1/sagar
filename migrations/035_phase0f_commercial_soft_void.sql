-- Phase 0f — Soft void for commercial masters + order/dispatch/GRN
-- Idempotent. Never hard-delete GDP/finance-critical commercial records.

-- products.status += void + void_reason
SET @has_void := (
  SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='products' AND COLUMN_NAME='status' AND COLUMN_TYPE LIKE '%void%'
);
SET @s := IF(@has_void=0,
  'ALTER TABLE `products` MODIFY COLUMN `status` enum(''active'',''inactive'',''discontinued'',''void'') NOT NULL DEFAULT ''active''',
  'SELECT 1');
PREPARE stmt FROM @s; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='products' AND COLUMN_NAME='void_reason');
SET @s := IF(@c=0,
  'ALTER TABLE `products` ADD COLUMN `void_reason` text DEFAULT NULL AFTER `status`',
  'SELECT 1');
PREPARE stmt FROM @s; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- customers.account_status += void + void_reason
SET @has_void := (
  SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='customers' AND COLUMN_NAME='account_status' AND COLUMN_TYPE LIKE '%void%'
);
SET @s := IF(@has_void=0,
  'ALTER TABLE `customers` MODIFY COLUMN `account_status` enum(''active'',''suspended'',''reopened'',''closed'',''void'') NOT NULL DEFAULT ''active''',
  'SELECT 1');
PREPARE stmt FROM @s; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='customers' AND COLUMN_NAME='void_reason');
SET @s := IF(@c=0,
  'ALTER TABLE `customers` ADD COLUMN `void_reason` text DEFAULT NULL AFTER `account_status`',
  'SELECT 1');
PREPARE stmt FROM @s; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- suppliers.status += void + void_reason
SET @has_void := (
  SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='suppliers' AND COLUMN_NAME='status' AND COLUMN_TYPE LIKE '%void%'
);
SET @s := IF(@has_void=0,
  'ALTER TABLE `suppliers` MODIFY COLUMN `status` enum(''active'',''inactive'',''void'') NOT NULL DEFAULT ''active''',
  'SELECT 1');
PREPARE stmt FROM @s; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='suppliers' AND COLUMN_NAME='void_reason');
SET @s := IF(@c=0,
  'ALTER TABLE `suppliers` ADD COLUMN `void_reason` text DEFAULT NULL AFTER `status`',
  'SELECT 1');
PREPARE stmt FROM @s; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- sales_orders.status += void + void_reason
SET @has_void := (
  SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='sales_orders' AND COLUMN_NAME='status' AND COLUMN_TYPE LIKE '%void%'
);
SET @s := IF(@has_void=0,
  'ALTER TABLE `sales_orders` MODIFY COLUMN `status` enum(''draft'',''confirmed'',''reserved'',''partially_dispatched'',''dispatched'',''invoiced'',''completed'',''cancelled'',''void'') NOT NULL DEFAULT ''draft''',
  'SELECT 1');
PREPARE stmt FROM @s; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='sales_orders' AND COLUMN_NAME='void_reason');
SET @s := IF(@c=0,
  'ALTER TABLE `sales_orders` ADD COLUMN `void_reason` text DEFAULT NULL AFTER `status`',
  'SELECT 1');
PREPARE stmt FROM @s; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- dispatches.status += void + void_reason
SET @has_void := (
  SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='dispatches' AND COLUMN_NAME='status' AND COLUMN_TYPE LIKE '%void%'
);
SET @s := IF(@has_void=0,
  'ALTER TABLE `dispatches` MODIFY COLUMN `status` enum(''draft'',''ready'',''dispatched'',''collected'',''delivered'',''cancelled'',''void'') NOT NULL DEFAULT ''draft''',
  'SELECT 1');
PREPARE stmt FROM @s; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='dispatches' AND COLUMN_NAME='void_reason');
SET @s := IF(@c=0,
  'ALTER TABLE `dispatches` ADD COLUMN `void_reason` text DEFAULT NULL AFTER `status`',
  'SELECT 1');
PREPARE stmt FROM @s; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- goods_receivings.status += void + void_reason
SET @has_void := (
  SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='goods_receivings' AND COLUMN_NAME='status' AND COLUMN_TYPE LIKE '%void%'
);
SET @s := IF(@has_void=0,
  'ALTER TABLE `goods_receivings` MODIFY COLUMN `status` enum(''draft'',''inspected'',''accepted'',''rejected'',''quarantined'',''void'') NOT NULL DEFAULT ''draft''',
  'SELECT 1');
PREPARE stmt FROM @s; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='goods_receivings' AND COLUMN_NAME='void_reason');
SET @s := IF(@c=0,
  'ALTER TABLE `goods_receivings` ADD COLUMN `void_reason` text DEFAULT NULL AFTER `status`',
  'SELECT 1');
PREPARE stmt FROM @s; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- purchase_orders.status += void + void_reason (legacy register; still retain)
SET @has_void := (
  SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='purchase_orders' AND COLUMN_NAME='status' AND COLUMN_TYPE LIKE '%void%'
);
SET @s := IF(@has_void=0,
  'ALTER TABLE `purchase_orders` MODIFY COLUMN `status` enum(''draft'',''submitted'',''acknowledged'',''partially_received'',''received'',''cancelled'',''void'') NOT NULL DEFAULT ''draft''',
  'SELECT 1');
PREPARE stmt FROM @s; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='purchase_orders' AND COLUMN_NAME='void_reason');
SET @s := IF(@c=0,
  'ALTER TABLE `purchase_orders` ADD COLUMN `void_reason` text DEFAULT NULL AFTER `status`',
  'SELECT 1');
PREPARE stmt FROM @s; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- deliveries.status += void + void_reason (legacy register; still retain)
SET @has_void := (
  SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='deliveries' AND COLUMN_NAME='status' AND COLUMN_TYPE LIKE '%void%'
);
SET @s := IF(@has_void=0,
  'ALTER TABLE `deliveries` MODIFY COLUMN `status` enum(''pending'',''in_transit'',''arrived'',''checked'',''accepted'',''rejected'',''partial'',''void'') NOT NULL DEFAULT ''pending''',
  'SELECT 1');
PREPARE stmt FROM @s; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='deliveries' AND COLUMN_NAME='void_reason');
SET @s := IF(@c=0,
  'ALTER TABLE `deliveries` ADD COLUMN `void_reason` text DEFAULT NULL AFTER `status`',
  'SELECT 1');
PREPARE stmt FROM @s; EXECUTE stmt; DEALLOCATE PREPARE stmt;

INSERT IGNORE INTO schema_migrations_applied (migration_key) VALUES ('035_phase0f_commercial_soft_void');
