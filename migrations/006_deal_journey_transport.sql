-- Deal journey + transport arrangement (Customers / Suppliers / Sales Orders / PR link)
-- Applied by start-portal.sh

-- Customer transport defaults
SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='customers' AND COLUMN_NAME='transport_arrangement');
SET @s := IF(@c=0, 'ALTER TABLE `customers`
  ADD COLUMN `transport_arrangement` enum(''customer_own_vehicle'',''our_nominated_3pl'',''customer_nominated_carrier'',''per_order'') NOT NULL DEFAULT ''per_order'' AFTER `delivery_collection_contact`,
  ADD COLUMN `preferred_transport_provider_id` int(10) UNSIGNED DEFAULT NULL AFTER `transport_arrangement`,
  ADD COLUMN `transport_ta_id` int(10) UNSIGNED DEFAULT NULL AFTER `preferred_transport_provider_id`,
  ADD COLUMN `transport_notes` text AFTER `transport_ta_id`,
  ADD KEY `idx_cust_transport_prov` (`preferred_transport_provider_id`),
  ADD KEY `idx_cust_transport_ta` (`transport_ta_id`)', 'SELECT 1');
PREPARE p FROM @s; EXECUTE p; DEALLOCATE PREPARE p;

-- Supplier transport defaults (same fields — inbound / dual-role clarity)
SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='suppliers' AND COLUMN_NAME='transport_arrangement');
SET @s := IF(@c=0, 'ALTER TABLE `suppliers`
  ADD COLUMN `transport_arrangement` enum(''customer_own_vehicle'',''our_nominated_3pl'',''customer_nominated_carrier'',''per_order'') NOT NULL DEFAULT ''per_order'' AFTER `notes`,
  ADD COLUMN `preferred_transport_provider_id` int(10) UNSIGNED DEFAULT NULL AFTER `transport_arrangement`,
  ADD COLUMN `transport_ta_id` int(10) UNSIGNED DEFAULT NULL AFTER `preferred_transport_provider_id`,
  ADD COLUMN `transport_notes` text AFTER `transport_ta_id`', 'SELECT 1');
PREPARE p FROM @s; EXECUTE p; DEALLOCATE PREPARE p;

-- Sales order deal spine fields
SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='sales_orders' AND COLUMN_NAME='deal_path');
SET @s := IF(@c=0, 'ALTER TABLE `sales_orders`
  ADD COLUMN `deal_path` enum(''unset'',''stock_on_hand'',''buy_to_order'',''mixed'') NOT NULL DEFAULT ''unset'' AFTER `payment_status`,
  ADD COLUMN `terms_ok` tinyint(1) NOT NULL DEFAULT 0 AFTER `deal_path`,
  ADD COLUMN `payment_terms_note` varchar(255) DEFAULT NULL AFTER `terms_ok`,
  ADD COLUMN `transport_arrangement` enum(''customer_own_vehicle'',''our_nominated_3pl'',''customer_nominated_carrier'',''per_order'') DEFAULT NULL AFTER `transport_company`,
  ADD COLUMN `preferred_transport_provider_id` int(10) UNSIGNED DEFAULT NULL AFTER `transport_arrangement`,
  ADD KEY `idx_so_deal_path` (`deal_path`)', 'SELECT 1');
PREPARE p FROM @s; EXECUTE p; DEALLOCATE PREPARE p;

-- Link purchase requests back to the sales order (buy-to-order path)
SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='purchase_requests' AND COLUMN_NAME='sales_order_id');
SET @s := IF(@c=0, 'ALTER TABLE `purchase_requests` ADD COLUMN `sales_order_id` int(10) UNSIGNED DEFAULT NULL AFTER `supplier_id`, ADD KEY `idx_pr_sales_order` (`sales_order_id`)', 'SELECT 1');
PREPARE p FROM @s; EXECUTE p; DEALLOCATE PREPARE p;
