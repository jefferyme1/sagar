-- Phase 1bi — Signed verification pack attachments (SoftLifecycle active/void).
-- party_type customer|supplier; never hard delete. Idempotent.

CREATE TABLE IF NOT EXISTS `party_verification_documents` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `party_type` enum('customer','supplier') NOT NULL,
  `party_id` int unsigned NOT NULL,
  `title` varchar(255) NOT NULL DEFAULT 'Signed verification pack',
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
  KEY `idx_pvd_party` (`party_type`,`party_id`),
  KEY `idx_pvd_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO schema_migrations_applied (migration_key) VALUES ('280_phase1bi_party_verification_documents');
