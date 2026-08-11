-- Phase 4c — Validation pack (URS / IQ / OQ / PQ-UAT evidence register)
-- Idempotent.

CREATE TABLE IF NOT EXISTS `validation_packs` (
  `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `pack_number` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `title` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `system_name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `validation_type` enum('computerized_system','process','premises','equipment','other') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'computerized_system',
  `scope` text COLLATE utf8mb4_unicode_ci,
  `version_under_test` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `period_start` date DEFAULT NULL,
  `period_end` date DEFAULT NULL,
  `site_id` int(10) UNSIGNED DEFAULT NULL,
  `change_control_id` int(10) UNSIGNED DEFAULT NULL,
  `prepared_by` int(10) UNSIGNED DEFAULT NULL,
  `approved_by` int(10) UNSIGNED DEFAULT NULL,
  `approved_at` datetime DEFAULT NULL,
  `status` enum('draft','in_progress','reviewed','approved','void') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'draft',
  `notes` text COLLATE utf8mb4_unicode_ci,
  `created_by` int(10) UNSIGNED DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_vp_number` (`pack_number`),
  KEY `idx_vp_status` (`status`),
  KEY `idx_vp_site` (`site_id`),
  KEY `idx_vp_cc` (`change_control_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `validation_pack_items` (
  `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `pack_id` int(10) UNSIGNED NOT NULL,
  `section_key` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `section_title` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `included` tinyint(1) NOT NULL DEFAULT 1,
  `result` enum('pending','pass','fail','na') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `evidence_summary` text COLLATE utf8mb4_unicode_ci,
  `source_route` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `sort_order` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_vpi_pack` (`pack_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `modules` (`name`, `slug`, `description`, `icon`, `sort_order`)
SELECT 'Validation Packs', 'validation_packs', 'URS / IQ / OQ / PQ-UAT validation evidence packs', 'shield-check', 67
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM modules WHERE slug='validation_packs');

INSERT INTO `validation_packs`
  (`pack_number`,`title`,`system_name`,`validation_type`,`scope`,`version_under_test`,`period_start`,`period_end`,`prepared_by`,`status`,`notes`,`created_by`)
SELECT 'VAL-2026-0001',
       'AARJAY GDP Portal — Validation Evidence Pack',
       'AARJAY GDP Compliance Portal',
       'computerized_system',
       'Internal computerized-system validation evidence register covering URS through UAT for the GDP portal. Not a claim of MHRA approval.',
       'v13 / local staging',
       CURDATE(),
       CURDATE(),
       (SELECT id FROM users WHERE email='admin@pharma.com' LIMIT 1),
       'draft',
       'Seed pack — complete section results and finalize before any production release gate.',
       (SELECT id FROM users WHERE email='admin@pharma.com' LIMIT 1)
FROM DUAL
WHERE (SELECT COUNT(*) FROM validation_packs) = 0
  AND EXISTS (SELECT 1 FROM users WHERE email='admin@pharma.com' LIMIT 1);

-- Seed items for pack 1 if empty
INSERT INTO validation_pack_items (pack_id, section_key, section_title, included, result, evidence_summary, source_route, sort_order)
SELECT vp.id, s.section_key, s.section_title, 1, 'pending', s.evidence_summary, s.source_route, s.sort_order
FROM validation_packs vp
CROSS JOIN (
  SELECT 'urs' AS section_key, 'URS — User Requirements' AS section_title, 'Document / link approved URS for the system under test.' AS evidence_summary, '/document-control' AS source_route, 10 AS sort_order
  UNION ALL SELECT 'risk', 'GxP / GDP risk assessment', 'Risk rating and controls for computerized system impact on GDP.', '/risk-assessment', 20
  UNION ALL SELECT 'iq', 'IQ — Installation Qualification', 'Environment, config, dependencies and install evidence.', '/system-health', 30
  UNION ALL SELECT 'oq', 'OQ — Operational Qualification', 'Functional tests of critical GDP workflows (QMS, stock, recall, e-sign).', '/gdp-gap-analysis', 40
  UNION ALL SELECT 'pq', 'PQ / UAT — Performance / User Acceptance', 'Business UAT scripts and sign-off evidence.', '/workflow-tasks', 50
  UNION ALL SELECT 'trace', 'Requirements traceability matrix', 'URS IDs mapped to OQ/UAT cases and evidence.', '/evidence-attachment', 60
  UNION ALL SELECT 'defects', 'Deviation / defect log', 'Open defects closed or accepted with rationale before approval.', '/deviation', 70
  UNION ALL SELECT 'training', 'Training / SOP impact', 'Affected SOPs updated and staff trained / signed.', '/training-matrix', 80
  UNION ALL SELECT 'rp', 'RP review / release recommendation', 'Responsible Person review of validation pack (internal).', '/mhra-inspection', 90
) s
WHERE vp.pack_number='VAL-2026-0001'
  AND NOT EXISTS (SELECT 1 FROM validation_pack_items WHERE pack_id=vp.id LIMIT 1);

INSERT IGNORE INTO schema_migrations_applied (migration_key) VALUES ('025_phase4c_validation_packs');
