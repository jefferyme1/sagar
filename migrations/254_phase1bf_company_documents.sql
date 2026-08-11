-- Phase 1bf — Company documents (multi-attach). SoftLifecycle active/void. No hard delete.
-- Idempotent.

CREATE TABLE IF NOT EXISTS `company_documents` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `company_id` int unsigned NOT NULL,
  `doc_type` enum('wda','floor_plan','insurance','policy','other') NOT NULL DEFAULT 'other',
  `title` varchar(255) NOT NULL,
  `file_path` varchar(255) NOT NULL,
  `original_filename` varchar(255) DEFAULT NULL,
  `file_size` int unsigned NOT NULL DEFAULT 0,
  `file_extension` varchar(20) DEFAULT NULL,
  `notes` text,
  `status` enum('active','void') NOT NULL DEFAULT 'active',
  `status_changed_at` datetime DEFAULT NULL,
  `void_reason` text,
  `uploaded_by` int unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_cd_company` (`company_id`),
  KEY `idx_cd_status` (`status`),
  KEY `idx_cd_type` (`doc_type`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO schema_migrations_applied (migration_key) VALUES ('254_phase1bf_company_documents');
