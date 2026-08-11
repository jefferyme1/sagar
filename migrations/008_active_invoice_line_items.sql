CREATE TABLE IF NOT EXISTS `customer_invoice_items` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `customer_invoice_id` int unsigned NOT NULL,
  `product_id` int unsigned DEFAULT NULL,
  `product_name` varchar(255) NOT NULL,
  `quantity` decimal(12,2) NOT NULL DEFAULT 1,
  `list_price` decimal(12,2) NOT NULL DEFAULT 0,
  `unit_price` decimal(12,2) NOT NULL DEFAULT 0,
  `discount_percent` decimal(5,2) NOT NULL DEFAULT 0,
  `rebate_per_unit` decimal(12,4) NOT NULL DEFAULT 0,
  `cost_basis` decimal(12,4) NOT NULL DEFAULT 0,
  `margin_per_unit` decimal(12,4) NOT NULL DEFAULT 0,
  `vat_rate` decimal(5,2) NOT NULL DEFAULT 20,
  `line_total` decimal(12,2) NOT NULL DEFAULT 0,
  `notes` varchar(500) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_ci_items_invoice` (`customer_invoice_id`),
  KEY `idx_ci_items_product` (`product_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `supplier_invoice_items` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `supplier_invoice_id` int unsigned NOT NULL,
  `product_id` int unsigned DEFAULT NULL,
  `product_name` varchar(255) NOT NULL,
  `quantity` decimal(12,2) NOT NULL DEFAULT 1,
  `list_price` decimal(12,2) NOT NULL DEFAULT 0,
  `unit_price` decimal(12,2) NOT NULL DEFAULT 0,
  `discount_percent` decimal(5,2) NOT NULL DEFAULT 0,
  `rebate_per_unit` decimal(12,4) NOT NULL DEFAULT 0,
  `net_unit_cost` decimal(12,4) NOT NULL DEFAULT 0,
  `vat_rate` decimal(5,2) NOT NULL DEFAULT 20,
  `line_total` decimal(12,2) NOT NULL DEFAULT 0,
  `notes` varchar(500) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_si_items_invoice` (`supplier_invoice_id`),
  KEY `idx_si_items_product` (`product_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
