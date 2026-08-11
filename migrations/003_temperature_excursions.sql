-- Phase 1: Temperature Excursions + Batch↔GRN FK
-- Apply: mysql ... < migrations/003_temperature_excursions.sql
-- Also applied automatically by start-portal.sh when missing.

CREATE TABLE IF NOT EXISTS `temperature_excursions` (
  `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `excursion_number` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `site` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `area_equipment` varchar(200) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'Room/fridge/vehicle/shipment',
  `asset_id` int(10) UNSIGNED DEFAULT NULL,
  `logger_id` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `logger_serial` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `logger_calibrated` tinyint(1) NOT NULL DEFAULT 0,
  `storage_requirement` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '2-8C',
  `alarm_threshold_low` decimal(5,2) DEFAULT NULL,
  `alarm_threshold_high` decimal(5,2) DEFAULT NULL,
  `detected_at` datetime NOT NULL,
  `excursion_start` datetime NOT NULL,
  `excursion_end` datetime DEFAULT NULL,
  `duration_minutes` int(10) UNSIGNED DEFAULT NULL,
  `min_temp` decimal(5,2) NOT NULL,
  `max_temp` decimal(5,2) NOT NULL,
  `affected_readings` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `detection_method` enum('logger_alarm','manual','review','mapping','transport','other') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'manual',
  `recorded_by` int(10) UNSIGNED DEFAULT NULL,
  `immediate_action` text COLLATE utf8mb4_unicode_ci,
  `suspected_cause` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `root_cause` text COLLATE utf8mb4_unicode_ci,
  `manufacturer_contacted` tinyint(1) NOT NULL DEFAULT 0,
  `supplier_contacted` tinyint(1) NOT NULL DEFAULT 0,
  `stability_evidence` text COLLATE utf8mb4_unicode_ci,
  `quality_impact` text COLLATE utf8mb4_unicode_ci,
  `patient_safety_impact` text COLLATE utf8mb4_unicode_ci,
  `disposition` enum('pending','saleable','not_saleable','mixed','return_to_supplier','destroy') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `disposition_rationale` text COLLATE utf8mb4_unicode_ci,
  `disposition_by` int(10) UNSIGNED DEFAULT NULL,
  `disposition_at` datetime DEFAULT NULL,
  `quarantine_applied` tinyint(1) NOT NULL DEFAULT 0,
  `deviation_id` int(10) UNSIGNED DEFAULT NULL,
  `capa_id` int(10) UNSIGNED DEFAULT NULL,
  `temperature_review_id` int(10) UNSIGNED DEFAULT NULL,
  `status` enum('open','investigating','pending_rp','closed','void') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'open',
  `notes` text COLLATE utf8mb4_unicode_ci,
  `created_by` int(10) UNSIGNED DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `excursion_number` (`excursion_number`),
  KEY `idx_te_site` (`site`),
  KEY `idx_te_status` (`status`),
  KEY `idx_te_deviation` (`deviation_id`),
  KEY `idx_te_asset` (`asset_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `temperature_excursion_batches` (
  `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `excursion_id` int(10) UNSIGNED NOT NULL,
  `batch_id` int(10) UNSIGNED NOT NULL,
  `product_id` int(10) UNSIGNED DEFAULT NULL,
  `quantity_affected` decimal(12,2) NOT NULL DEFAULT 0.00,
  `storage_location` varchar(150) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `quarantine_location` varchar(150) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `quarantine_status` enum('pending','quarantined','released','destroyed','returned') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `notes` text COLLATE utf8mb4_unicode_ci,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_teb_excursion` (`excursion_id`),
  KEY `idx_teb_batch` (`batch_id`),
  CONSTRAINT `fk_teb_excursion` FOREIGN KEY (`excursion_id`) REFERENCES `temperature_excursions` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_teb_batch` FOREIGN KEY (`batch_id`) REFERENCES `stock_batches` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Link deviations back to excursions
SET @col := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME='deviations' AND COLUMN_NAME='temperature_excursion_id');
SET @sql := IF(@col=0, 'ALTER TABLE `deviations` ADD COLUMN `temperature_excursion_id` int(10) UNSIGNED DEFAULT NULL AFTER `temperature_log_id`, ADD KEY `idx_dev_excursion` (`temperature_excursion_id`)', 'SELECT 1');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

-- Batch ↔ GRN structured link (replaces notes LIKE matching)
SET @col2 := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME='stock_batches' AND COLUMN_NAME='goods_receiving_item_id');
SET @sql2 := IF(@col2=0, 'ALTER TABLE `stock_batches` ADD COLUMN `goods_receiving_item_id` int(10) UNSIGNED DEFAULT NULL AFTER `delivery_id`, ADD COLUMN `goods_receiving_id` int(10) UNSIGNED DEFAULT NULL AFTER `goods_receiving_item_id`, ADD KEY `idx_sb_grn_item` (`goods_receiving_item_id`), ADD KEY `idx_sb_grn` (`goods_receiving_id`)', 'SELECT 1');
PREPARE s2 FROM @sql2; EXECUTE s2; DEALLOCATE PREPARE s2;

INSERT INTO `modules` (`id`, `name`, `slug`, `description`, `icon`, `sort_order`)
SELECT 91, 'Temperature Excursions', 'temperature_excursions', 'GDP temperature excursion investigation, quarantine and RP disposition', 'thermometer-sun', 50
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM modules WHERE slug='temperature_excursions');
