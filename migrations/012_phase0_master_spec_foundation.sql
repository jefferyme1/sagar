-- Phase 0 / Master Spec foundation
-- Partner category remap, soft-lifecycle events, returns.contractor_id,
-- site↔contractor assignments, TA responsibility matrix skeleton.
-- Idempotent / safe to re-run.

-- 1) Soft lifecycle event log (immutable append-only style; no UPDATE of past events in app code)
CREATE TABLE IF NOT EXISTS `record_lifecycle_events` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `module` varchar(80) NOT NULL,
  `record_type` varchar(80) NOT NULL,
  `record_id` int UNSIGNED NOT NULL,
  `record_ref` varchar(100) DEFAULT NULL,
  `action` enum('void','cancel','supersede','obsolete','withdraw','suspend','archive','restore') NOT NULL,
  `from_status` varchar(50) DEFAULT NULL,
  `to_status` varchar(50) NOT NULL,
  `reason` text NOT NULL,
  `user_id` int UNSIGNED DEFAULT NULL,
  `user_role` varchar(50) DEFAULT NULL,
  `site_context` varchar(100) DEFAULT NULL,
  `evidence_id` int UNSIGNED DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_rle_record` (`record_type`,`record_id`),
  KEY `idx_rle_module` (`module`,`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2) Partner category: remap legacy supplier_category_map → supplier_party_category_map by slug
INSERT IGNORE INTO supplier_party_category_map (supplier_id, category_id)
SELECT scm.supplier_id, pc.id
FROM supplier_category_map scm
JOIN supplier_categories sc ON sc.id = scm.category_id
JOIN party_categories pc ON pc.slug = sc.slug;

-- 3) Returns: contractor FK
SET @col := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='returns' AND COLUMN_NAME='contractor_id');
SET @sql := IF(@col=0,
  'ALTER TABLE `returns` ADD COLUMN `contractor_id` int(10) UNSIGNED DEFAULT NULL AFTER `supplier_id`, ADD KEY `idx_returns_contractor` (`contractor_id`)',
  'SELECT 1');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

-- 4) Party categories: optional role applicability
SET @col2 := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='party_categories' AND COLUMN_NAME='applies_to');
SET @sql2 := IF(@col2=0,
  'ALTER TABLE `party_categories` ADD COLUMN `applies_to` enum(''customer'',''supplier'',''both'') NOT NULL DEFAULT ''both'' AFTER `status`',
  'SELECT 1');
PREPARE s2 FROM @sql2; EXECUTE s2; DEALLOCATE PREPARE s2;

-- 5) Site ↔ Contractor assignment (single contractor master, many sites)
CREATE TABLE IF NOT EXISTS `site_contractor_assignments` (
  `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `site_id` int(10) UNSIGNED NOT NULL,
  `contractor_id` int(10) UNSIGNED NOT NULL,
  `service_type` varchar(80) NOT NULL DEFAULT 'other',
  `scope` text,
  `contract_reference` varchar(150) DEFAULT NULL,
  `start_date` date DEFAULT NULL,
  `expiry_review_date` date DEFAULT NULL,
  `service_frequency` varchar(100) DEFAULT NULL,
  `emergency_contact` varchar(150) DEFAULT NULL,
  `emergency_phone` varchar(50) DEFAULT NULL,
  `insurance_status` enum('unknown','valid','expired','not_required') NOT NULL DEFAULT 'unknown',
  `approval_status` enum('draft','pending','approved','suspended','expired','terminated') NOT NULL DEFAULT 'draft',
  `last_service_date` date DEFAULT NULL,
  `next_due_date` date DEFAULT NULL,
  `internal_owner_id` int(10) UNSIGNED DEFAULT NULL,
  `sla_notes` text,
  `status` enum('active','suspended','expired','terminated','void') NOT NULL DEFAULT 'active',
  `notes` text,
  `created_by` int(10) UNSIGNED DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_site_contractor_service` (`site_id`,`contractor_id`,`service_type`),
  KEY `idx_sca_contractor` (`contractor_id`),
  KEY `idx_sca_next_due` (`next_due_date`),
  KEY `idx_sca_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6) Technical agreement responsibility matrix
CREATE TABLE IF NOT EXISTS `technical_agreement_responsibilities` (
  `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `technical_agreement_id` int(10) UNSIGNED NOT NULL,
  `responsibility_code` varchar(80) NOT NULL,
  `responsibility_label` varchar(255) NOT NULL,
  `responsible_party` enum('aarjay','counterparty','shared','not_applicable') NOT NULL DEFAULT 'not_applicable',
  `obligation_detail` text,
  `applicable_site_id` int(10) UNSIGNED DEFAULT NULL,
  `applicable_activity` varchar(150) DEFAULT NULL,
  `required_evidence` text,
  `sla_timescale` varchar(150) DEFAULT NULL,
  `escalation_contact` varchar(150) DEFAULT NULL,
  `audit_right` tinyint(1) NOT NULL DEFAULT 0,
  `acknowledged` tinyint(1) NOT NULL DEFAULT 0,
  `comments` text,
  `sort_order` int NOT NULL DEFAULT 0,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_ta_resp` (`technical_agreement_id`,`responsibility_code`),
  KEY `idx_tar_party` (`responsible_party`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Marker table so start-portal can detect application
CREATE TABLE IF NOT EXISTS `schema_migrations_applied` (
  `migration_key` varchar(100) NOT NULL,
  `applied_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`migration_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO schema_migrations_applied (migration_key) VALUES ('012_phase0_master_spec_foundation');
