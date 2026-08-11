-- Phase 2bm — Forms & Templates issued blank-copy log
-- Records each "Issue blank copy" action for GDP traceability.
-- SoftLifecycle void on log rows. Idempotent.

CREATE TABLE IF NOT EXISTS `forms_template_issued_copies` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `form_template_id` int unsigned NOT NULL,
  `issued_code` varchar(80) NOT NULL,
  `issued_filename` varchar(255) DEFAULT NULL,
  `file_path` varchar(255) DEFAULT NULL,
  `issued_by` int unsigned DEFAULT NULL,
  `issued_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `notes` text DEFAULT NULL,
  `status` enum('active','void') NOT NULL DEFAULT 'active',
  `status_changed_at` datetime DEFAULT NULL,
  `void_reason` text DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_ftic_issued_code` (`issued_code`),
  KEY `idx_ftic_template` (`form_template_id`),
  KEY `idx_ftic_issued_at` (`issued_at`),
  KEY `idx_ftic_status` (`status`),
  KEY `idx_ftic_issued_by` (`issued_by`),
  CONSTRAINT `fk_ftic_template` FOREIGN KEY (`form_template_id`) REFERENCES `forms_templates` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_ftic_issued_by` FOREIGN KEY (`issued_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO schema_migrations_applied (migration_key) VALUES ('268_phase2bm_forms_template_issued_copies');
