-- Phase 4d — RP controlled production release gate
-- Idempotent.

CREATE TABLE IF NOT EXISTS `production_releases` (
  `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `release_number` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `title` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `system_name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'AARJAY GDP Compliance Portal',
  `target_environment` enum('staging','production','other') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'production',
  `version_label` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `validation_pack_id` int(10) UNSIGNED DEFAULT NULL,
  `gap_analysis_id` int(10) UNSIGNED DEFAULT NULL,
  `change_control_id` int(10) UNSIGNED DEFAULT NULL,
  `site_id` int(10) UNSIGNED DEFAULT NULL,
  `checklist_json` text COLLATE utf8mb4_unicode_ci,
  `release_notes` text COLLATE utf8mb4_unicode_ci,
  `known_limitations` text COLLATE utf8mb4_unicode_ci,
  `status` enum('draft','pending_rp','approved','rejected','released','void') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'draft',
  `requested_by` int(10) UNSIGNED DEFAULT NULL,
  `rp_user_id` int(10) UNSIGNED DEFAULT NULL,
  `rp_decision` enum('pending','approve','reject') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `rp_decision_at` datetime DEFAULT NULL,
  `rp_comments` text COLLATE utf8mb4_unicode_ci,
  `released_at` datetime DEFAULT NULL,
  `created_by` int(10) UNSIGNED DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_pr_number` (`release_number`),
  KEY `idx_pr_status` (`status`),
  KEY `idx_pr_val` (`validation_pack_id`),
  KEY `idx_pr_gap` (`gap_analysis_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `modules` (`name`, `slug`, `description`, `icon`, `sort_order`)
SELECT 'Production Releases', 'production_releases', 'RP-controlled production release gate', 'rocket-takeoff', 68
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM modules WHERE slug='production_releases');

INSERT INTO `production_releases`
  (`release_number`,`title`,`system_name`,`target_environment`,`version_label`,`validation_pack_id`,`release_notes`,`known_limitations`,`status`,`requested_by`,`created_by`,`checklist_json`)
SELECT 'REL-2026-0001',
       'GDP Portal — controlled production release request',
       'AARJAY GDP Compliance Portal',
       'staging',
       'local / Phase 4d',
       (SELECT id FROM validation_packs WHERE pack_number='VAL-2026-0001' LIMIT 1),
       'Seed release request for staging validation. Do not treat as live MHRA/production authorization.',
       'Feature flags, cold-chain live API, and site-scoped permissions may still be incomplete.',
       'draft',
       (SELECT id FROM users WHERE email='admin@pharma.com' LIMIT 1),
       (SELECT id FROM users WHERE email='admin@pharma.com' LIMIT 1),
       JSON_OBJECT(
         'validation_pack_approved', false,
         'gap_analysis_final', false,
         'system_health_ok', false,
         'backups_confirmed', false,
         'rollback_plan', false,
         'non_claim_acknowledged', false
       )
FROM DUAL
WHERE (SELECT COUNT(*) FROM production_releases) = 0
  AND EXISTS (SELECT 1 FROM users WHERE email='admin@pharma.com' LIMIT 1);

INSERT IGNORE INTO schema_migrations_applied (migration_key) VALUES ('026_phase4d_production_releases');
