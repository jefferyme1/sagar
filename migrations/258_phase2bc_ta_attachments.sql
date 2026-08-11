-- Phase 2bc — Technical Agreement attachments SoftLifecycle (draft PDF, signed copy, emails)
-- signed_copy_file remains the controlled signed-path display field; attachments hold multiples.
-- Idempotent.

CREATE TABLE IF NOT EXISTS `technical_agreement_attachments` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `ta_id` int unsigned NOT NULL,
  `attachment_type` enum('draft_pdf','signed_copy','email','amendment','inbound_ta','other') NOT NULL DEFAULT 'other',
  `file_path` varchar(255) NOT NULL,
  `original_name` varchar(255) DEFAULT NULL,
  `notes` varchar(500) DEFAULT NULL,
  `status` enum('active','void') NOT NULL DEFAULT 'active',
  `status_changed_at` datetime DEFAULT NULL,
  `void_reason` text DEFAULT NULL,
  `uploaded_by` int unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_taa_ta` (`ta_id`),
  KEY `idx_taa_type` (`attachment_type`),
  KEY `idx_taa_status` (`status`),
  CONSTRAINT `fk_taa_ta` FOREIGN KEY (`ta_id`) REFERENCES `technical_agreements` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Seed existing signed_copy_file into attachments (non-destructive)
INSERT INTO technical_agreement_attachments (ta_id, attachment_type, file_path, notes, status, status_changed_at, uploaded_by)
SELECT id, 'signed_copy', signed_copy_file, 'Migrated from signed_copy_file', 'active', NOW(), created_by
FROM technical_agreements
WHERE signed_copy_file IS NOT NULL AND signed_copy_file <> ''
  AND NOT EXISTS (
    SELECT 1 FROM technical_agreement_attachments a
    WHERE a.ta_id = technical_agreements.id AND a.attachment_type = 'signed_copy' AND a.file_path = technical_agreements.signed_copy_file
  );

INSERT IGNORE INTO schema_migrations_applied (migration_key) VALUES ('258_phase2bc_ta_attachments');
