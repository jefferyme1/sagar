-- Commercial pricing on line items: list price, discount, rebate, net unit cost / margin
SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='purchase_request_items' AND COLUMN_NAME='list_price');
SET @sql := IF(@c=0,
  'ALTER TABLE `purchase_request_items`
    ADD COLUMN `list_price` decimal(12,2) NOT NULL DEFAULT 0.00 AFTER `quantity_received`,
    ADD COLUMN `discount_percent` decimal(5,2) NOT NULL DEFAULT 0.00 AFTER `unit_price`,
    ADD COLUMN `rebate_per_unit` decimal(12,4) NOT NULL DEFAULT 0.0000 AFTER `discount_percent`,
    ADD COLUMN `net_unit_cost` decimal(12,4) NOT NULL DEFAULT 0.0000 AFTER `rebate_per_unit`',
  'SELECT 1');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='sales_order_items' AND COLUMN_NAME='list_price');
SET @sql := IF(@c=0,
  'ALTER TABLE `sales_order_items`
    ADD COLUMN `list_price` decimal(12,2) NOT NULL DEFAULT 0.00 AFTER `quantity_dispatched`,
    ADD COLUMN `discount_percent` decimal(5,2) NOT NULL DEFAULT 0.00 AFTER `unit_price`,
    ADD COLUMN `rebate_per_unit` decimal(12,4) NOT NULL DEFAULT 0.0000 AFTER `discount_percent`,
    ADD COLUMN `cost_basis` decimal(12,4) NOT NULL DEFAULT 0.0000 AFTER `rebate_per_unit`,
    ADD COLUMN `net_unit_cost` decimal(12,4) NOT NULL DEFAULT 0.0000 AFTER `cost_basis`',
  'SELECT 1');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='invoice_items' AND COLUMN_NAME='list_price');
SET @sql := IF(@c=0,
  'ALTER TABLE `invoice_items`
    ADD COLUMN `list_price` decimal(12,2) NOT NULL DEFAULT 0.00 AFTER `quantity`,
    ADD COLUMN `discount_percent` decimal(5,2) NOT NULL DEFAULT 0.00 AFTER `unit_price`,
    ADD COLUMN `rebate_per_unit` decimal(12,4) NOT NULL DEFAULT 0.0000 AFTER `discount_percent`,
    ADD COLUMN `net_unit_cost` decimal(12,4) NOT NULL DEFAULT 0.0000 AFTER `rebate_per_unit`',
  'SELECT 1');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;
