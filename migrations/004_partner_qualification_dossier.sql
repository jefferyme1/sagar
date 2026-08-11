-- Phase: Partner Qualification Dossier
-- Checklist + documents + shared categories + partner link + licence reviews
-- Applied by start-portal.sh / install.php when missing.

CREATE TABLE IF NOT EXISTS `party_categories` (
  `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `slug` varchar(100) NOT NULL,
  `description` text,
  `color` varchar(20) DEFAULT '#0d6efd',
  `requires_licence` tinyint(1) NOT NULL DEFAULT 0,
  `licence_type` varchar(100) DEFAULT NULL,
  `sort_order` int NOT NULL DEFAULT 0,
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `customer_category_map` (
  `customer_id` int(10) UNSIGNED NOT NULL,
  `category_id` int(10) UNSIGNED NOT NULL,
  PRIMARY KEY (`customer_id`,`category_id`),
  KEY `idx_ccm_cat` (`category_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `supplier_party_category_map` (
  `supplier_id` int(10) UNSIGNED NOT NULL,
  `category_id` int(10) UNSIGNED NOT NULL,
  PRIMARY KEY (`supplier_id`,`category_id`),
  KEY `idx_scm_cat` (`category_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Partner cross-link (same legal entity as customer and supplier)
SET @col := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='customers' AND COLUMN_NAME='linked_supplier_id');
SET @sql := IF(@col=0, 'ALTER TABLE `customers` ADD COLUMN `linked_supplier_id` int(10) UNSIGNED DEFAULT NULL AFTER `notes`, ADD KEY `idx_cust_linked_supp` (`linked_supplier_id`)', 'SELECT 1');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

SET @col2 := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='suppliers' AND COLUMN_NAME='linked_customer_id');
SET @sql2 := IF(@col2=0, 'ALTER TABLE `suppliers` ADD COLUMN `linked_customer_id` int(10) UNSIGNED DEFAULT NULL AFTER `notes`, ADD KEY `idx_supp_linked_cust` (`linked_customer_id`)', 'SELECT 1');
PREPARE s2 FROM @sql2; EXECUTE s2; DEALLOCATE PREPARE s2;

-- Dossier header extras on qualifications
SET @col3 := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='qualifications' AND COLUMN_NAME='dossier_status');
SET @sql3 := IF(@col3=0, 'ALTER TABLE `qualifications`
  ADD COLUMN `dossier_status` enum(''draft'',''in_progress'',''pending_rp'',''approved'',''conditional'',''rejected'',''suspended'',''under_review'') NOT NULL DEFAULT ''draft'' AFTER `approval_decision`,
  ADD COLUMN `technical_agreement_id` int(10) UNSIGNED DEFAULT NULL AFTER `evidence_file`,
  ADD COLUMN `last_licence_review_date` date DEFAULT NULL AFTER `technical_agreement_id`,
  ADD COLUMN `next_licence_review_date` date DEFAULT NULL AFTER `last_licence_review_date`,
  ADD COLUMN `dossier_complete_pct` tinyint UNSIGNED NOT NULL DEFAULT 0 AFTER `next_licence_review_date`,
  ADD KEY `idx_qual_dossier` (`dossier_status`),
  ADD KEY `idx_qual_ta` (`technical_agreement_id`)', 'SELECT 1');
PREPARE s3 FROM @sql3; EXECUTE s3; DEALLOCATE PREPARE s3;

CREATE TABLE IF NOT EXISTS `qualification_checklist_items` (
  `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `qualification_id` int(10) UNSIGNED NOT NULL,
  `item_code` varchar(50) NOT NULL,
  `title` varchar(200) NOT NULL,
  `description` text,
  `is_required` tinyint(1) NOT NULL DEFAULT 1,
  `sort_order` int NOT NULL DEFAULT 0,
  `status` enum('not_started','received','verified','overdue','na') NOT NULL DEFAULT 'not_started',
  `notes` text,
  `verified_by` int(10) UNSIGNED DEFAULT NULL,
  `verified_at` datetime DEFAULT NULL,
  `due_date` date DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_qual_item` (`qualification_id`,`item_code`),
  KEY `idx_qci_status` (`status`),
  CONSTRAINT `fk_qci_qual` FOREIGN KEY (`qualification_id`) REFERENCES `qualifications` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `qualification_documents` (
  `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `qualification_id` int(10) UNSIGNED NOT NULL,
  `checklist_item_id` int(10) UNSIGNED DEFAULT NULL,
  `title` varchar(255) NOT NULL,
  `doc_type` varchar(50) NOT NULL DEFAULT 'evidence',
  `file_path` varchar(255) NOT NULL,
  `original_filename` varchar(255) DEFAULT NULL,
  `file_size` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `file_extension` varchar(20) DEFAULT NULL,
  `version` int(10) UNSIGNED NOT NULL DEFAULT 1,
  `status` enum('active','superseded','void') NOT NULL DEFAULT 'active',
  `notes` text,
  `uploaded_by` int(10) UNSIGNED DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_qd_qual` (`qualification_id`),
  KEY `idx_qd_item` (`checklist_item_id`),
  CONSTRAINT `fk_qd_qual` FOREIGN KEY (`qualification_id`) REFERENCES `qualifications` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `qualification_licence_reviews` (
  `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `qualification_id` int(10) UNSIGNED NOT NULL,
  `review_date` date NOT NULL,
  `review_type` enum('monthly_licence','annual','requalification','ad_hoc') NOT NULL DEFAULT 'monthly_licence',
  `licence_number` varchar(100) DEFAULT NULL,
  `licence_expiry` date DEFAULT NULL,
  `outcome` enum('satisfactory','concern','expired','suspended') NOT NULL DEFAULT 'satisfactory',
  `notes` text,
  `evidence_file` varchar(255) DEFAULT NULL,
  `reviewed_by` int(10) UNSIGNED DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_qlr_qual` (`qualification_id`),
  CONSTRAINT `fk_qlr_qual` FOREIGN KEY (`qualification_id`) REFERENCES `qualifications` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Seed shared categories (idempotent)
INSERT INTO `party_categories` (`name`,`slug`,`description`,`requires_licence`,`licence_type`,`sort_order`)
SELECT * FROM (
  SELECT 'Wholesaler' AS name, 'wholesaler' AS slug, 'Wholesale distribution' AS description, 1 AS requires_licence, 'WDA(H)' AS licence_type, 10 AS sort_order UNION ALL
  SELECT 'Pharmacy','pharmacy','Community / retail pharmacy',1,'GPhC / Pharmacy',20 UNION ALL
  SELECT 'Hospital / NHS','hospital','Hospital or NHS trust',1,'Hospital / NHS',30 UNION ALL
  SELECT 'Manufacturer','manufacturer','MAH / manufacturer',1,'MIA / Manufacturer',40 UNION ALL
  SELECT 'Specials','specials','Specials / unlicensed',1,'Specials',50 UNION ALL
  SELECT 'Healthcare Professional','hcp','Named HCP / clinic',0,NULL,60 UNION ALL
  SELECT 'Transport / 3PL','transport','Logistics / cold-chain carrier',0,NULL,70 UNION ALL
  SELECT 'Other','other','Other trading party',0,NULL,99
) x WHERE NOT EXISTS (SELECT 1 FROM party_categories pc WHERE pc.slug=x.slug);

-- Copy legacy supplier_categories into party_categories if present
INSERT INTO party_categories (name, slug, description, color, requires_licence, licence_type, sort_order)
SELECT sc.name, sc.slug, sc.description, sc.color, IFNULL(sc.requires_licence,0), sc.licence_type, IFNULL(sc.sort_order,0)
FROM supplier_categories sc
WHERE NOT EXISTS (SELECT 1 FROM party_categories pc WHERE pc.slug=sc.slug);
