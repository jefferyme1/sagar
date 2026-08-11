-- Phase 2bf — SOP attachments SoftLifecycle (multiple files per SOP version)
-- Idempotent.

CREATE TABLE IF NOT EXISTS `sop_attachments` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `sop_id` int unsigned NOT NULL,
  `attachment_type` enum('controlled_copy','redline','approval','training_evidence','other') NOT NULL DEFAULT 'other',
  `file_path` varchar(255) NOT NULL,
  `original_name` varchar(255) DEFAULT NULL,
  `notes` varchar(500) DEFAULT NULL,
  `status` enum('active','void') NOT NULL DEFAULT 'active',
  `status_changed_at` datetime DEFAULT NULL,
  `void_reason` text DEFAULT NULL,
  `uploaded_by` int unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_sa_sop` (`sop_id`),
  KEY `idx_sa_type` (`attachment_type`),
  KEY `idx_sa_status` (`status`),
  CONSTRAINT `fk_sa_sop` FOREIGN KEY (`sop_id`) REFERENCES `sops` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Seed primary file_path into attachments where present
INSERT INTO sop_attachments (sop_id, attachment_type, file_path, notes, status, status_changed_at, uploaded_by)
SELECT id, 'controlled_copy', file_path, 'Migrated from sops.file_path', 'active', NOW(), created_by
FROM sops
WHERE file_path IS NOT NULL AND file_path <> ''
  AND NOT EXISTS (
    SELECT 1 FROM sop_attachments a
    WHERE a.sop_id = sops.id AND a.file_path = sops.file_path AND COALESCE(a.status,'active')<>'void'
  );

INSERT IGNORE INTO schema_migrations_applied (migration_key) VALUES ('261_phase2bf_sop_attachments');
