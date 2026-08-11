-- Phase 2e — Training role × site matrix engine
-- Catalog of requirements + role/site rules that expand into training_matrix rows.
-- Idempotent.

CREATE TABLE IF NOT EXISTS `training_requirements` (
  `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `code` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `title` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `requirement_type` enum('sop','training','certificate') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'training',
  `sop_id` int(10) UNSIGNED DEFAULT NULL,
  `default_due_days` int(10) UNSIGNED NOT NULL DEFAULT 30,
  `refresher_days` int(10) UNSIGNED DEFAULT NULL,
  `status` enum('active','inactive','void') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `notes` text COLLATE utf8mb4_unicode_ci,
  `created_by` int(10) UNSIGNED DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_tr_req_code` (`code`),
  KEY `idx_tr_req_status` (`status`),
  KEY `idx_tr_req_sop` (`sop_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `training_role_site_rules` (
  `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `role_key` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'users.role value e.g. staff, rp, manager, admin',
  `site_id` int(10) UNSIGNED DEFAULT NULL COMMENT 'NULL = all sites for this role',
  `requirement_id` int(10) UNSIGNED NOT NULL,
  `status` enum('active','inactive','void') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `created_by` int(10) UNSIGNED DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_tr_rule_role_site_req` (`role_key`,`site_id`,`requirement_id`),
  KEY `idx_tr_rule_req` (`requirement_id`),
  KEY `idx_tr_rule_site` (`site_id`),
  KEY `idx_tr_rule_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Provenance on matrix rows
SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='training_matrix' AND COLUMN_NAME='requirement_id');
SET @s := IF(@c=0,
  'ALTER TABLE `training_matrix` ADD COLUMN `requirement_id` int(10) UNSIGNED DEFAULT NULL AFTER `sop_id`, ADD KEY `idx_tm_requirement` (`requirement_id`)',
  'SELECT 1');
PREPARE stmt FROM @s; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='training_matrix' AND COLUMN_NAME='source_rule_id');
SET @s := IF(@c=0,
  'ALTER TABLE `training_matrix` ADD COLUMN `source_rule_id` int(10) UNSIGNED DEFAULT NULL AFTER `requirement_id`, ADD KEY `idx_tm_source_rule` (`source_rule_id`)',
  'SELECT 1');
PREPARE stmt FROM @s; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- Seed a few GDP-oriented catalog rows (ignore if codes exist)
INSERT IGNORE INTO `training_requirements` (`code`,`title`,`requirement_type`,`default_due_days`,`refresher_days`,`status`,`notes`)
VALUES
 ('GDP-IND','GDP Induction Training','training',14,365,'active','Initial GDP awareness for all warehouse/office staff'),
 ('COLD-CHAIN','Cold Chain Handling Awareness','training',30,365,'active','Required where refrigerated/cold-chain product is handled'),
 ('SOP-READ','Assigned SOP Read & Sign','sop',14,NULL,'active','Link a specific SOP when creating the rule/matrix row');

INSERT IGNORE INTO schema_migrations_applied (migration_key) VALUES ('037_phase2e_training_role_site_matrix');
