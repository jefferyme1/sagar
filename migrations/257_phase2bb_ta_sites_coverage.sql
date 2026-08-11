-- Phase 2bb — Technical Agreement multi-site coverage (One/Two/Both/All → site_profiles)
-- SoftLifecycle active/void on junction. Idempotent.

CREATE TABLE IF NOT EXISTS `technical_agreement_sites` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `ta_id` int unsigned NOT NULL,
  `site_id` int unsigned NOT NULL,
  `status` enum('active','void') NOT NULL DEFAULT 'active',
  `status_changed_at` datetime DEFAULT NULL,
  `void_reason` text DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_ta_site` (`ta_id`,`site_id`),
  KEY `idx_tas_ta` (`ta_id`),
  KEY `idx_tas_site` (`site_id`),
  KEY `idx_tas_status` (`status`),
  CONSTRAINT `fk_tas_ta` FOREIGN KEY (`ta_id`) REFERENCES `technical_agreements` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_tas_site` FOREIGN KEY (`site_id`) REFERENCES `site_profiles` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Backfill primary site_id onto junction where missing
INSERT IGNORE INTO technical_agreement_sites (ta_id, site_id, status, status_changed_at)
SELECT id, site_id, 'active', NOW()
FROM technical_agreements
WHERE site_id IS NOT NULL;

INSERT IGNORE INTO schema_migrations_applied (migration_key) VALUES ('257_phase2bb_ta_sites_coverage');
