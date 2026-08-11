-- Phase 1s — WDA licence conditions + site GDP activities
-- Idempotent.

-- Enrich wda_licences
SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='wda_licences' AND COLUMN_NAME='company_id');
SET @sql := IF(@c=0, 'ALTER TABLE `wda_licences` ADD COLUMN `company_id` int unsigned DEFAULT NULL AFTER `id`, ADD KEY `idx_wda_company` (`company_id`)', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='wda_licences' AND COLUMN_NAME='expiry_date');
SET @sql := IF(@c=0, 'ALTER TABLE `wda_licences` ADD COLUMN `expiry_date` date DEFAULT NULL AFTER `review_date`', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='wda_licences' AND COLUMN_NAME='issuing_authority');
SET @sql := IF(@c=0, 'ALTER TABLE `wda_licences` ADD COLUMN `issuing_authority` varchar(150) DEFAULT NULL AFTER `licence_holder`', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='wda_licences' AND COLUMN_NAME='named_rp');
SET @sql := IF(@c=0, 'ALTER TABLE `wda_licences` ADD COLUMN `named_rp` varchar(150) DEFAULT NULL AFTER `issuing_authority`', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='wda_licences' AND COLUMN_NAME='conditions_notes');
SET @sql := IF(@c=0, 'ALTER TABLE `wda_licences` ADD COLUMN `conditions_notes` text DEFAULT NULL AFTER `scope`', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='wda_licences' AND COLUMN_NAME='void_reason');
SET @sql := IF(@c=0, 'ALTER TABLE `wda_licences` ADD COLUMN `void_reason` text DEFAULT NULL AFTER `status`', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='wda_licences' AND COLUMN_NAME='status' AND COLUMN_TYPE LIKE '%void%');
SET @sql := IF(@c=0,
  'ALTER TABLE `wda_licences` MODIFY COLUMN `status` enum(''active'',''under_variation'',''suspended'',''expired'',''void'') NOT NULL DEFAULT ''active''',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

UPDATE wda_licences SET expiry_date = review_date WHERE expiry_date IS NULL AND review_date IS NOT NULL;
UPDATE wda_licences SET issuing_authority = 'MHRA' WHERE issuing_authority IS NULL OR issuing_authority = '';
UPDATE wda_licences w
JOIN company_profiles c ON c.company_name = w.licence_holder OR c.wda_licence_number = w.licence_number
SET w.company_id = c.id
WHERE w.company_id IS NULL;

CREATE TABLE IF NOT EXISTS `wda_licence_conditions` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `licence_id` int unsigned NOT NULL,
  `condition_code` varchar(60) NOT NULL,
  `condition_label` varchar(255) NOT NULL,
  `applies` tinyint(1) NOT NULL DEFAULT 0,
  `notes` text DEFAULT NULL,
  `sort_order` int NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_wda_cond` (`licence_id`,`condition_code`),
  KEY `idx_wda_cond_licence` (`licence_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `wda_licence_sites` (
  `licence_id` int unsigned NOT NULL,
  `site_id` int unsigned NOT NULL,
  PRIMARY KEY (`licence_id`,`site_id`),
  KEY `idx_wda_lic_site` (`site_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `site_profile_activities` (
  `site_id` int unsigned NOT NULL,
  `activity_code` varchar(60) NOT NULL,
  PRIMARY KEY (`site_id`,`activity_code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Seed default conditions for existing licences missing rows
INSERT IGNORE INTO wda_licence_conditions (licence_id, condition_code, condition_label, applies, sort_order)
SELECT w.id, c.code, c.label, 0, c.sort_order
FROM wda_licences w
CROSS JOIN (
  SELECT 'named_sites' AS code, 'Operations limited to named licensed sites' AS label, 10 AS sort_order UNION ALL
  SELECT 'named_rp', 'Named Responsible Person / Deputy RP on licence', 20 UNION ALL
  SELECT 'procurement', 'Procurement of medicinal products authorised', 30 UNION ALL
  SELECT 'holding', 'Holding / storage authorised', 40 UNION ALL
  SELECT 'supply', 'Supply / wholesale distribution authorised', 50 UNION ALL
  SELECT 'export', 'Export authorised (if applicable)', 60 UNION ALL
  SELECT 'import', 'Import authorised (if applicable)', 70 UNION ALL
  SELECT 'brokering', 'Brokering authorised (if applicable)', 80 UNION ALL
  SELECT 'cold_chain', 'Cold-chain / refrigerated storage covered', 90 UNION ALL
  SELECT 'transport', 'Transport arrangements under GDP control', 100 UNION ALL
  SELECT 'returns', 'Returns handling authorised', 110 UNION ALL
  SELECT 'documentation', 'Documentation / record-keeping conditions apply', 120
) c
WHERE NOT EXISTS (SELECT 1 FROM wda_licence_conditions x WHERE x.licence_id = w.id AND x.condition_code = c.code);

-- Link existing active sites to first active licence if none linked
INSERT IGNORE INTO wda_licence_sites (licence_id, site_id)
SELECT w.id, s.id
FROM wda_licences w
CROSS JOIN site_profiles s
WHERE w.status = 'active'
  AND s.status IN ('active','under_review')
  AND NOT EXISTS (SELECT 1 FROM wda_licence_sites x WHERE x.licence_id = w.id);

-- Default site activities for sites with none yet
INSERT IGNORE INTO site_profile_activities (site_id, activity_code)
SELECT s.id, a.code
FROM site_profiles s
CROSS JOIN (
  SELECT 'procurement' AS code UNION ALL SELECT 'holding' UNION ALL SELECT 'supply' UNION ALL SELECT 'cold_chain' UNION ALL SELECT 'returns'
) a
WHERE s.status IN ('active','under_review')
  AND NOT EXISTS (SELECT 1 FROM site_profile_activities x WHERE x.site_id = s.id);

INSERT IGNORE INTO schema_migrations_applied (migration_key) VALUES ('049_phase1s_wda_licence_site_activities');
