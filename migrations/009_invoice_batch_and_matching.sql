-- Simplified trade invoice lines with optional/pending batch allocation.
SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='customer_invoice_items' AND COLUMN_NAME='batch_mode');
SET @sql := IF(@c=0,
  'ALTER TABLE `customer_invoice_items`
    ADD COLUMN `batch_mode` enum(''stock'',''manual'',''pending'') NOT NULL DEFAULT ''pending'' AFTER `product_name`,
    ADD COLUMN `stock_batch_id` int unsigned DEFAULT NULL AFTER `batch_mode`,
    ADD COLUMN `batch_number` varchar(100) DEFAULT NULL AFTER `stock_batch_id`,
    ADD COLUMN `expiry_date` date DEFAULT NULL AFTER `batch_number`,
    ADD COLUMN `discount_rebate_per_unit` decimal(12,4) NOT NULL DEFAULT 0 AFTER `discount_percent`,
    ADD COLUMN `vat_amount` decimal(12,2) NOT NULL DEFAULT 0 AFTER `vat_rate`,
    ADD COLUMN `gross_amount` decimal(12,2) NOT NULL DEFAULT 0 AFTER `line_total`,
    ADD KEY `idx_ci_items_batch` (`stock_batch_id`)',
  'SELECT 1');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='supplier_invoice_items' AND COLUMN_NAME='batch_mode');
SET @sql := IF(@c=0,
  'ALTER TABLE `supplier_invoice_items`
    ADD COLUMN `batch_mode` enum(''stock'',''manual'',''pending'') NOT NULL DEFAULT ''pending'' AFTER `product_name`,
    ADD COLUMN `stock_batch_id` int unsigned DEFAULT NULL AFTER `batch_mode`,
    ADD COLUMN `batch_number` varchar(100) DEFAULT NULL AFTER `stock_batch_id`,
    ADD COLUMN `expiry_date` date DEFAULT NULL AFTER `batch_number`,
    ADD COLUMN `discount_rebate_per_unit` decimal(12,4) NOT NULL DEFAULT 0 AFTER `discount_percent`,
    ADD COLUMN `vat_amount` decimal(12,2) NOT NULL DEFAULT 0 AFTER `vat_rate`,
    ADD COLUMN `gross_amount` decimal(12,2) NOT NULL DEFAULT 0 AFTER `line_total`,
    ADD KEY `idx_si_items_batch` (`stock_batch_id`)',
  'SELECT 1');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='customer_invoices' AND COLUMN_NAME='source_proforma_id');
SET @sql := IF(@c=0,
  'ALTER TABLE `customer_invoices`
    ADD COLUMN `source_proforma_id` int unsigned DEFAULT NULL AFTER `invoice_type`,
    ADD KEY `idx_customer_invoice_proforma` (`source_proforma_id`)',
  'SELECT 1');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='supplier_invoices' AND COLUMN_NAME='delivery_date');
SET @sql := IF(@c=0,
  'ALTER TABLE `supplier_invoices`
    ADD COLUMN `delivery_date` date DEFAULT NULL AFTER `invoice_date`,
    ADD COLUMN `match_status` enum(''unmatched'',''matched'',''variance'',''approved_variance'') NOT NULL DEFAULT ''unmatched'' AFTER `gross_amount`,
    ADD COLUMN `expected_net_amount` decimal(12,2) NOT NULL DEFAULT 0 AFTER `match_status`,
    ADD COLUMN `variance_amount` decimal(12,2) NOT NULL DEFAULT 0 AFTER `expected_net_amount`',
  'SELECT 1');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='supplier_invoices' AND COLUMN_NAME='goods_receiving_id');
SET @sql := IF(@c=0,
  'ALTER TABLE `supplier_invoices`
    ADD COLUMN `goods_receiving_id` int unsigned DEFAULT NULL AFTER `purchase_request_id`,
    ADD KEY `idx_supplier_invoice_grn` (`goods_receiving_id`)',
  'SELECT 1');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='credit_notes' AND COLUMN_NAME='customer_invoice_id');
SET @sql := IF(@c=0,
  'ALTER TABLE `credit_notes`
    ADD COLUMN `customer_invoice_id` int unsigned DEFAULT NULL AFTER `linked_invoice_reference`,
    ADD COLUMN `sales_order_id` int unsigned DEFAULT NULL AFTER `customer_invoice_id`,
    ADD COLUMN `dispatch_id` int unsigned DEFAULT NULL AFTER `sales_order_id`,
    ADD KEY `idx_credit_customer_invoice` (`customer_invoice_id`)',
  'SELECT 1');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;
