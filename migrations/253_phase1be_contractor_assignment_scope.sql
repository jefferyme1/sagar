-- Phase 1be — Contractor assignment site scope.
-- scope_mode: all_sites | include_sites | exclude_sites (default include_sites).
-- Junction site_contractor_assignment_sites for multi-select. SoftLifecycle on junction.
-- Idempotent.

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='site_contractor_assignments' AND COLUMN_NAME='scope_mode');
SET @sql := IF(@c=0,
  'ALTER TABLE `site_contractor_assignments` ADD COLUMN `scope_mode` enum(''all_sites'',''include_sites'',''exclude_sites'') NOT NULL DEFAULT ''include_sites'' AFTER `scope`',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

CREATE TABLE IF NOT EXISTS `site_contractor_assignment_sites` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `assignment_id` int unsigned NOT NULL,
  `site_id` int unsigned NOT NULL,
  `status` enum('active','void') NOT NULL DEFAULT 'active',
  `status_changed_at` datetime DEFAULT NULL,
  `void_reason` text,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_sca_site` (`assignment_id`,`site_id`),
  KEY `idx_scas_site` (`site_id`),
  KEY `idx_scas_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Seed junction from existing assignment.site_id for include_sites rows missing a link
INSERT IGNORE INTO site_contractor_assignment_sites (assignment_id, site_id, status)
SELECT a.id, a.site_id, 'active'
FROM site_contractor_assignments a
WHERE a.site_id IS NOT NULL
  AND COALESCE(a.scope_mode, 'include_sites') = 'include_sites'
  AND NOT EXISTS (
    SELECT 1 FROM site_contractor_assignment_sites x
    WHERE x.assignment_id = a.id AND x.site_id = a.site_id AND COALESCE(x.status,'active') <> 'void'
  );

INSERT IGNORE INTO schema_migrations_applied (migration_key) VALUES ('253_phase1be_contractor_assignment_scope');
